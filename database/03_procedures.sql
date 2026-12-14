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

DELIMITER ;
