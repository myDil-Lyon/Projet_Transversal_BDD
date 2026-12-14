-- =====================================================================
-- 03 - Procédures stockées
-- =====================================================================
USE ecommerce;
SET NAMES utf8mb4;

-- Sécurité contre l'injection SQL : tous les paramètres sont typés, aucune
-- valeur n'est concaténée dans une requête, et PHP utilise des requêtes
-- préparées. Les erreurs métier sont levées avec SIGNAL SQLSTATE '45000'.

DELIMITER $$

-- ---------------------------------------------------------------------
-- ajouterProduit (demandée par le sujet)
-- ---------------------------------------------------------------------
CREATE PROCEDURE ajouterProduit(
  IN  p_id_categorie INT UNSIGNED,
  IN  p_nom          VARCHAR(150),
  IN  p_description  TEXT,
  IN  p_prix         DECIMAL(10,2),
  IN  p_stock        INT,
  IN  p_image_url    VARCHAR(255),
  OUT p_id_produit   INT UNSIGNED
)
BEGIN
  IF p_nom IS NULL OR TRIM(p_nom) = '' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le nom du produit est obligatoire';
  END IF;

  IF p_prix IS NULL OR p_prix < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le prix doit être positif';
  END IF;

  IF p_stock IS NULL OR p_stock < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le stock doit être positif';
  END IF;

  IF NOT EXISTS (SELECT 1 FROM categories WHERE id_categorie = p_id_categorie) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Catégorie inexistante';
  END IF;

  INSERT INTO produits (id_categorie, nom, description, prix, stock, image_url)
  VALUES (p_id_categorie, TRIM(p_nom), p_description, p_prix, p_stock, p_image_url);

  SET p_id_produit = LAST_INSERT_ID();
END$$

-- ---------------------------------------------------------------------
-- passerCommande (demandée par le sujet)
--   p_articles : ex. '[{"id_produit":3,"quantite":2}]'
--   Tout se fait dans une transaction : si un article manque, rien n'est
--   enregistré (ROLLBACK). Les triggers vérifient le stock, fixent le prix
--   payé, décrémentent le stock et calculent le total.
-- ---------------------------------------------------------------------
CREATE PROCEDURE passerCommande(
  IN  p_id_utilisateur INT UNSIGNED,
  IN  p_rue            VARCHAR(255),
  IN  p_code_postal    VARCHAR(10),
  IN  p_ville          VARCHAR(100),
  IN  p_articles       JSON,
  OUT p_id_commande    INT UNSIGNED
)
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;            -- renvoie l'erreur d'origine à PHP
  END;

  IF p_articles IS NULL OR JSON_TYPE(p_articles) <> 'ARRAY' OR JSON_LENGTH(p_articles) = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le panier est vide ou invalide';
  END IF;

  IF NOT EXISTS (SELECT 1 FROM utilisateurs
                  WHERE id_utilisateur = p_id_utilisateur AND actif = TRUE) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Utilisateur inconnu ou désactivé';
  END IF;

  IF TRIM(COALESCE(p_rue, '')) = '' OR TRIM(COALESCE(p_code_postal, '')) = ''
     OR TRIM(COALESCE(p_ville, '')) = '' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Adresse de livraison incomplète';
  END IF;

  START TRANSACTION;

  INSERT INTO commandes (id_utilisateur) VALUES (p_id_utilisateur);
  SET p_id_commande = LAST_INSERT_ID();

  -- une ligne par article du panier
  INSERT INTO details_commandes (id_commande, id_produit, quantite)
  SELECT p_id_commande, a.id_produit, a.quantite
    FROM JSON_TABLE(p_articles, '$[*]' COLUMNS (
           id_produit INT UNSIGNED PATH '$.id_produit' ERROR ON EMPTY,
           quantite   INT          PATH '$.quantite'   ERROR ON EMPTY
         )) AS a;

  INSERT INTO livraisons (id_commande, rue, code_postal, ville)
  VALUES (p_id_commande, TRIM(p_rue), TRIM(p_code_postal), TRIM(p_ville));

  COMMIT;
END$$

-- ---------------------------------------------------------------------
-- enregistrerPaiement : un client paie une de SES commandes
-- ---------------------------------------------------------------------
CREATE PROCEDURE enregistrerPaiement(
  IN p_id_commande     INT UNSIGNED,
  IN p_methode         VARCHAR(20),
  IN p_jeton           VARCHAR(255),
  IN p_4_derniers      CHAR(4),
  IN p_titulaire       VARCHAR(150),
  IN p_id_utilisateur  INT UNSIGNED
)
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  UPDATE commandes SET statut = 'payee'
   WHERE id_commande = p_id_commande
     AND id_utilisateur = p_id_utilisateur
     AND statut = 'en_attente';
  IF ROW_COUNT() = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cette commande n''est pas en attente de paiement';
  END IF;

  INSERT INTO paiements (id_commande, montant, methode, jeton_paiement, carte_4_derniers, titulaire)
  VALUES (p_id_commande, totalCommande(p_id_commande), p_methode, p_jeton, p_4_derniers, p_titulaire);

  COMMIT;
END$$

-- ---------------------------------------------------------------------
-- annulerCommande : un client annule une de SES commandes non expédiées.
-- La remise en stock est faite par le trigger trg_commandes_after_update.
-- ---------------------------------------------------------------------
CREATE PROCEDURE annulerCommande(
  IN p_id_commande    INT UNSIGNED,
  IN p_id_utilisateur INT UNSIGNED
)
BEGIN
  UPDATE commandes SET statut = 'annulee'
   WHERE id_commande = p_id_commande
     AND id_utilisateur = p_id_utilisateur
     AND statut IN ('en_attente', 'payee');
  IF ROW_COUNT() = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cette commande ne peut pas être annulée';
  END IF;
END$$

-- ---------------------------------------------------------------------
-- Suivi client : un client ne lit que ses commandes
-- ---------------------------------------------------------------------
CREATE PROCEDURE mesCommandes(IN p_id_utilisateur INT UNSIGNED)
BEGIN
  SELECT * FROM v_commandes
   WHERE id_utilisateur = p_id_utilisateur
   ORDER BY id_commande DESC;
END$$

CREATE PROCEDURE detailCommande(
  IN p_id_commande    INT UNSIGNED,
  IN p_id_utilisateur INT UNSIGNED
)
BEGIN
  IF NOT EXISTS (SELECT 1 FROM commandes
                  WHERE id_commande = p_id_commande AND id_utilisateur = p_id_utilisateur) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Commande introuvable';
  END IF;

  SELECT * FROM v_details_commandes WHERE id_commande = p_id_commande;
END$$

-- ---------------------------------------------------------------------
-- Livraison (administrateur) : la commande et sa livraison changent
-- ensemble, dans une transaction
-- ---------------------------------------------------------------------
CREATE PROCEDURE expedierCommande(
  IN p_id_commande   INT UNSIGNED,
  IN p_transporteur  VARCHAR(100),
  IN p_numero_suivi  VARCHAR(100)
)
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  IF TRIM(COALESCE(p_transporteur, '')) = '' OR TRIM(COALESCE(p_numero_suivi, '')) = '' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le transporteur et le numéro de suivi sont obligatoires';
  END IF;

  START TRANSACTION;

  UPDATE commandes SET statut = 'expediee'
   WHERE id_commande = p_id_commande AND statut = 'payee';
  IF ROW_COUNT() = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Seule une commande payée peut être expédiée';
  END IF;

  UPDATE livraisons
     SET statut = 'expediee', transporteur = TRIM(p_transporteur),
         numero_suivi = TRIM(p_numero_suivi), date_expedition = NOW()
   WHERE id_commande = p_id_commande;

  COMMIT;
END$$

CREATE PROCEDURE confirmerLivraison(IN p_id_commande INT UNSIGNED)
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  UPDATE commandes SET statut = 'livree'
   WHERE id_commande = p_id_commande AND statut = 'expediee';
  IF ROW_COUNT() = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Seule une commande expédiée peut être livrée';
  END IF;

  UPDATE livraisons SET statut = 'livree', date_livraison = NOW()
   WHERE id_commande = p_id_commande;

  COMMIT;
END$$

-- ---------------------------------------------------------------------
-- Comptes : le site n'a aucun droit sur la table utilisateurs
-- ---------------------------------------------------------------------
CREATE PROCEDURE inscrireUtilisateur(
  IN  p_nom            VARCHAR(100),
  IN  p_prenom         VARCHAR(100),
  IN  p_email          VARCHAR(255),
  IN  p_hash           VARCHAR(255),   -- calculé par password_hash() en PHP
  OUT p_id_utilisateur INT UNSIGNED
)
BEGIN
  IF p_email NOT REGEXP '^[^@[:space:]]+@[^@[:space:]]+\\.[^@[:space:]]+$' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Adresse e-mail invalide';
  END IF;

  IF EXISTS (SELECT 1 FROM utilisateurs WHERE email = LOWER(p_email)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cette adresse e-mail est déjà utilisée';
  END IF;

  INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe_hash, role)
  VALUES (TRIM(p_nom), TRIM(p_prenom), LOWER(TRIM(p_email)), p_hash, 'client');

  SET p_id_utilisateur = LAST_INSERT_ID();
END$$

-- renvoie le compte et son hash : PHP compare avec password_verify
CREATE PROCEDURE obtenirUtilisateurParEmail(IN p_email VARCHAR(255))
BEGIN
  SELECT id_utilisateur, nom, prenom, email, mot_de_passe_hash, role
    FROM utilisateurs
   WHERE email = LOWER(TRIM(p_email)) AND actif = TRUE;
END$$

-- ---------------------------------------------------------------------
-- exporterCommandesCSV (étape 9) : produit le CSV ligne par ligne
--   (en-tête puis une ligne par article). Le texte est entre guillemets ;
--   une cellule commençant par = + - @ est préfixée d'une apostrophe, pour
--   qu'un tableur ne l'exécute pas comme une formule.
-- ---------------------------------------------------------------------
CREATE PROCEDURE exporterCommandesCSV(
  IN p_date_debut DATE,
  IN p_date_fin   DATE
)
BEGIN
  IF p_date_debut IS NULL OR p_date_fin IS NULL OR p_date_debut > p_date_fin THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Période invalide';
  END IF;

  SELECT ligne
    FROM (
      SELECT 0 AS id_commande, 0 AS id_produit,
             'id_commande;date_commande;client;statut;produit;quantite;prix_unitaire;sous_total' AS ligne
      UNION ALL
      SELECT c.id_commande, d.id_produit,
             CONCAT_WS(';',
               c.id_commande,
               c.date_commande,
               CONCAT('"', IF(LEFT(c.client, 1) IN ('=', '+', '-', '@'), '''', ''),
                      REPLACE(c.client, '"', '""'), '"'),
               c.statut,
               CONCAT('"', IF(LEFT(d.produit, 1) IN ('=', '+', '-', '@'), '''', ''),
                      REPLACE(d.produit, '"', '""'), '"'),
               d.quantite,
               d.prix_unitaire,
               d.sous_total)
        FROM v_commandes c
        JOIN v_details_commandes d ON d.id_commande = c.id_commande
       WHERE DATE(c.date_commande) BETWEEN p_date_debut AND p_date_fin
    ) AS export
   ORDER BY id_commande, id_produit;
END$$

-- ---------------------------------------------------------------------
-- Fournisseurs : deux entrées possibles
--   1. inscription en ligne, puis décision de l'administrateur ;
--   2. compte créé par l'administrateur, activé par une invitation.
-- ---------------------------------------------------------------------
CREATE PROCEDURE creerCompteFournisseur(
  IN  p_nom            VARCHAR(100),
  IN  p_prenom         VARCHAR(100),
  IN  p_email          VARCHAR(255),
  IN  p_hash           VARCHAR(255),
  IN  p_boutique       VARCHAR(150),
  OUT p_id_utilisateur INT UNSIGNED
)
BEGIN
  IF TRIM(COALESCE(p_nom, '')) = '' OR TRIM(COALESCE(p_prenom, '')) = ''
     OR TRIM(COALESCE(p_boutique, '')) = '' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le nom, le prénom et la boutique sont obligatoires';
  END IF;

  IF p_email NOT REGEXP '^[^@[:space:]]+@[^@[:space:]]+\\.[^@[:space:]]+$' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Adresse e-mail invalide';
  END IF;

  IF EXISTS (SELECT 1 FROM utilisateurs WHERE email = LOWER(TRIM(p_email))) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cette adresse e-mail est déjà utilisée';
  END IF;

  IF EXISTS (SELECT 1 FROM fournisseurs WHERE nom_boutique = TRIM(p_boutique)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ce nom de boutique est déjà pris';
  END IF;

  INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe_hash, role)
  VALUES (TRIM(p_nom), TRIM(p_prenom), LOWER(TRIM(p_email)), p_hash, 'fournisseur');

  SET p_id_utilisateur = LAST_INSERT_ID();
END$$

CREATE PROCEDURE inscrireFournisseur(
  IN  p_nom            VARCHAR(100),
  IN  p_prenom         VARCHAR(100),
  IN  p_email          VARCHAR(255),
  IN  p_hash           VARCHAR(255),
  IN  p_boutique       VARCHAR(150),
  IN  p_justification  VARCHAR(1000),
  OUT p_id_utilisateur INT UNSIGNED
)
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  IF CHAR_LENGTH(TRIM(COALESCE(p_justification, ''))) < 20 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Présentez votre activité (20 caractères au moins)';
  END IF;

  START TRANSACTION;
  CALL creerCompteFournisseur(p_nom, p_prenom, p_email, p_hash, p_boutique, p_id_utilisateur);
  INSERT INTO fournisseurs (id_utilisateur, nom_boutique, justification)
  VALUES (p_id_utilisateur, TRIM(p_boutique), TRIM(p_justification));
  COMMIT;
END$$

-- Compte créé par l'administrateur : approuvé d'office, sans mot de passe
-- utilisable ('!' ne correspond à aucun) tant que l'invitation n'est pas suivie
CREATE PROCEDURE inviterFournisseur(
  IN  p_nom            VARCHAR(100),
  IN  p_prenom         VARCHAR(100),
  IN  p_email          VARCHAR(255),
  IN  p_boutique       VARCHAR(150),
  IN  p_empreinte      CHAR(64),
  OUT p_id_utilisateur INT UNSIGNED
)
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;
  CALL creerCompteFournisseur(p_nom, p_prenom, p_email, '!', p_boutique, p_id_utilisateur);
  INSERT INTO fournisseurs (id_utilisateur, nom_boutique, statut, jeton_invitation, invitation_expire)
  VALUES (p_id_utilisateur, TRIM(p_boutique), 'approuve', p_empreinte, NOW() + INTERVAL 7 DAY);
  COMMIT;
END$$

CREATE PROCEDURE renouvelerInvitation(IN p_id_utilisateur INT UNSIGNED, IN p_empreinte CHAR(64))
BEGIN
  UPDATE fournisseurs f
    JOIN utilisateurs u ON u.id_utilisateur = f.id_utilisateur
     SET f.jeton_invitation = p_empreinte, f.invitation_expire = NOW() + INTERVAL 7 DAY
   WHERE f.id_utilisateur = p_id_utilisateur AND u.mot_de_passe_hash = '!';
  IF ROW_COUNT() = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ce compte a déjà été activé';
  END IF;
END$$

-- L'invité choisit son mot de passe : le jeton ne sert qu'une fois
CREATE PROCEDURE activerInvitation(
  IN  p_empreinte      CHAR(64),
  IN  p_hash           VARCHAR(255),
  OUT p_email          VARCHAR(255)
)
BEGIN
  DECLARE v_id INT UNSIGNED;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;
  SELECT MAX(id_utilisateur) INTO v_id FROM fournisseurs
   WHERE jeton_invitation = p_empreinte AND invitation_expire > NOW();
  IF v_id IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invitation invalide ou expirée';
  END IF;

  UPDATE utilisateurs SET mot_de_passe_hash = p_hash WHERE id_utilisateur = v_id;
  UPDATE fournisseurs SET jeton_invitation = NULL, invitation_expire = NULL WHERE id_utilisateur = v_id;
  SELECT email INTO p_email FROM utilisateurs WHERE id_utilisateur = v_id;
  COMMIT;
END$$

CREATE PROCEDURE deciderFournisseur(IN p_id_utilisateur INT UNSIGNED, IN p_approuve BOOLEAN)
BEGIN
  UPDATE fournisseurs SET statut = IF(p_approuve, 'approuve', 'refuse')
   WHERE id_utilisateur = p_id_utilisateur AND statut = 'en_attente';
  IF ROW_COUNT() = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cette demande n''est plus en attente';
  END IF;
END$$

-- ---------------------------------------------------------------------
-- Espace fournisseur : un fournisseur ne voit et ne modifie que SES produits
-- ---------------------------------------------------------------------
CREATE PROCEDURE maBoutique(IN p_id_fournisseur INT UNSIGNED)
BEGIN
  SELECT nom_boutique, statut FROM fournisseurs WHERE id_utilisateur = p_id_fournisseur;
END$$

CREATE PROCEDURE produitsFournisseur(IN p_id_fournisseur INT UNSIGNED)
BEGIN
  SELECT p.id_produit, p.nom, p.description, p.prix, p.stock, p.image_url, p.actif,
         p.validation, p.motif_refus, c.id_categorie, c.nom AS categorie
    FROM produits p
    JOIN categories c ON c.id_categorie = p.id_categorie
   WHERE p.id_fournisseur = p_id_fournisseur
   ORDER BY p.nom;
END$$

-- Le produit est créé « en attente » dans la même transaction : il n'est
-- jamais visible avant la décision de l'administrateur
CREATE PROCEDURE ajouterProduitFournisseur(
  IN  p_id_fournisseur INT UNSIGNED,
  IN  p_id_categorie   INT UNSIGNED,
  IN  p_nom            VARCHAR(150),
  IN  p_description    TEXT,
  IN  p_prix           DECIMAL(10,2),
  IN  p_stock          INT,
  IN  p_image_url      VARCHAR(255),
  OUT p_id_produit     INT UNSIGNED
)
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  IF NOT EXISTS (SELECT 1 FROM fournisseurs
                  WHERE id_utilisateur = p_id_fournisseur AND statut = 'approuve') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Votre boutique n''est pas encore approuvée';
  END IF;

  START TRANSACTION;
  CALL ajouterProduit(p_id_categorie, p_nom, p_description, p_prix, p_stock, p_image_url, p_id_produit);
  UPDATE produits SET id_fournisseur = p_id_fournisseur, validation = 'en_attente'
   WHERE id_produit = p_id_produit;
  COMMIT;
END$$

-- Changer la fiche ou le prix renvoie le produit en validation ;
-- changer seulement le stock ne le retire pas du catalogue
CREATE PROCEDURE modifierProduitFournisseur(
  IN p_id_fournisseur INT UNSIGNED,
  IN p_id_produit     INT UNSIGNED,
  IN p_id_categorie   INT UNSIGNED,
  IN p_nom            VARCHAR(150),
  IN p_description    TEXT,
  IN p_prix           DECIMAL(10,2),
  IN p_stock          INT,
  IN p_image_url      VARCHAR(255)
)
BEGIN
  IF NOT EXISTS (SELECT 1 FROM produits p
                   JOIN fournisseurs f ON f.id_utilisateur = p.id_fournisseur
                  WHERE p.id_produit = p_id_produit AND p.id_fournisseur = p_id_fournisseur
                    AND f.statut = 'approuve') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Produit introuvable';
  END IF;

  IF TRIM(COALESCE(p_nom, '')) = '' OR p_prix IS NULL OR p_prix < 0
     OR p_stock IS NULL OR p_stock < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Nom obligatoire, prix et stock positifs';
  END IF;

  -- validation est affectée en premier : la comparaison lit les anciennes valeurs
  UPDATE produits
     SET validation = IF(id_categorie <=> p_id_categorie AND nom <=> TRIM(p_nom)
                         AND description <=> p_description AND prix <=> p_prix
                         AND image_url <=> p_image_url, validation, 'en_attente'),
         motif_refus = IF(validation = 'en_attente', NULL, motif_refus),
         id_categorie = p_id_categorie, nom = TRIM(p_nom), description = p_description,
         prix = p_prix, stock = p_stock, image_url = p_image_url
   WHERE id_produit = p_id_produit;
END$$

-- Décision de l'administrateur sur un produit
CREATE PROCEDURE validerProduit(
  IN p_id_produit INT UNSIGNED,
  IN p_accepte    BOOLEAN,
  IN p_motif      VARCHAR(255)
)
BEGIN
  IF NOT p_accepte AND TRIM(COALESCE(p_motif, '')) = '' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Indiquez le motif du refus';
  END IF;

  UPDATE produits
     SET validation  = IF(p_accepte, 'valide', 'refuse'),
         motif_refus = IF(p_accepte, NULL, TRIM(p_motif))
   WHERE id_produit = p_id_produit AND validation = 'en_attente';
  IF ROW_COUNT() = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ce produit n''est pas en attente de validation';
  END IF;
END$$

-- ---------------------------------------------------------------------
-- Paramètres du compte. PHP transmet l'identifiant de la session et
-- n'appelle ces procédures qu'après avoir vérifié le mot de passe actuel.
-- ---------------------------------------------------------------------
CREATE PROCEDURE modifierProfil(
  IN p_id_utilisateur INT UNSIGNED,
  IN p_nom            VARCHAR(100),
  IN p_prenom         VARCHAR(100),
  IN p_email          VARCHAR(255)
)
BEGIN
  IF TRIM(COALESCE(p_nom, '')) = '' OR TRIM(COALESCE(p_prenom, '')) = '' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le nom et le prénom sont obligatoires';
  END IF;

  IF p_email NOT REGEXP '^[^@[:space:]]+@[^@[:space:]]+\\.[^@[:space:]]+$' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Adresse e-mail invalide';
  END IF;

  IF EXISTS (SELECT 1 FROM utilisateurs
              WHERE email = LOWER(TRIM(p_email)) AND id_utilisateur <> p_id_utilisateur) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cette adresse e-mail est déjà utilisée';
  END IF;

  UPDATE utilisateurs
     SET nom = TRIM(p_nom), prenom = TRIM(p_prenom), email = LOWER(TRIM(p_email))
   WHERE id_utilisateur = p_id_utilisateur AND actif = TRUE;
END$$

CREATE PROCEDURE modifierMotDePasse(IN p_id_utilisateur INT UNSIGNED, IN p_hash VARCHAR(255))
BEGIN
  UPDATE utilisateurs SET mot_de_passe_hash = p_hash
   WHERE id_utilisateur = p_id_utilisateur AND actif = TRUE;
END$$

CREATE PROCEDURE renommerBoutique(IN p_id_fournisseur INT UNSIGNED, IN p_boutique VARCHAR(150))
BEGIN
  IF TRIM(COALESCE(p_boutique, '')) = '' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le nom de la boutique est obligatoire';
  END IF;

  IF EXISTS (SELECT 1 FROM fournisseurs
              WHERE nom_boutique = TRIM(p_boutique) AND id_utilisateur <> p_id_fournisseur) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ce nom de boutique est déjà pris';
  END IF;

  -- seule une boutique approuvée change de nom : une demande en attente
  -- reste telle que l'administrateur l'examine
  UPDATE fournisseurs SET nom_boutique = TRIM(p_boutique)
   WHERE id_utilisateur = p_id_fournisseur AND statut = 'approuve';
END$$

DELIMITER ;
