-- =====================================================================
-- 03 - Procédures stockées
--
-- Sécurité contre l'injection SQL :
--   * tous les paramètres sont typés (INT, DECIMAL, DATE...) ;
--   * aucune concaténation de paramètre dans une requête dynamique :
--     le seul SQL dynamique (export CSV) utilise PREPARE + des marqueurs « ? » ;
--   * côté PHP, les procédures sont appelées avec des requêtes préparées PDO.
-- Les erreurs métier sont levées avec SIGNAL SQLSTATE '45000'.
-- =====================================================================
USE ecommerce;
SET NAMES utf8mb4;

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
-- rechercherProduits : recherche dans le catalogue (nom, description,
-- catégorie). Le terme est un simple paramètre de LIKE : pas d'injection.
-- ---------------------------------------------------------------------
CREATE PROCEDURE rechercherProduits(IN p_terme VARCHAR(100))
BEGIN
  DECLARE v_motif VARCHAR(102);

  IF p_terme IS NULL OR CHAR_LENGTH(TRIM(p_terme)) < 2 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La recherche doit contenir au moins 2 caractères';
  END IF;

  -- % et _ saisis par l'utilisateur sont recherchés tels quels
  SET v_motif = CONCAT('%', REPLACE(REPLACE(REPLACE(TRIM(p_terme), '\\', '\\\\'), '%', '\\%'), '_', '\\_'), '%');

  SELECT id_produit, nom, description, prix, stock, image_url, id_categorie, categorie
    FROM v_catalogue
   WHERE nom LIKE v_motif OR description LIKE v_motif OR categorie LIKE v_motif
   ORDER BY (nom LIKE v_motif) DESC, nom;
END$$

-- ---------------------------------------------------------------------
-- passerCommande (demandée par le sujet)
--   p_articles : tableau JSON, ex. '[{"id_produit":3,"quantite":2},{"id_produit":7,"quantite":1}]'
--   Tout se fait dans une transaction : si un article est en rupture,
--   la commande entière est annulée (ROLLBACK).
--   Le stock est décrémenté par le trigger trg_details_after_insert.
-- ---------------------------------------------------------------------
CREATE PROCEDURE passerCommande(
  IN  p_id_utilisateur INT UNSIGNED,
  IN  p_id_adresse     INT UNSIGNED,
  IN  p_articles       JSON,
  OUT p_id_commande    INT UNSIGNED
)
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    SET @motif_stock = NULL;
    ROLLBACK;
    RESIGNAL;            -- renvoie l'erreur d'origine à l'appelant (PHP)
  END;

  IF p_articles IS NULL OR JSON_TYPE(p_articles) <> 'ARRAY' OR JSON_LENGTH(p_articles) = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le panier est vide ou invalide';
  END IF;

  IF NOT EXISTS (SELECT 1 FROM utilisateurs
                  WHERE id_utilisateur = p_id_utilisateur AND actif = TRUE) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Utilisateur inconnu ou désactivé';
  END IF;

  IF NOT EXISTS (SELECT 1 FROM utilisateurs_adresses
                  WHERE id_adresse = p_id_adresse AND id_utilisateur = p_id_utilisateur) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Adresse de livraison invalide';
  END IF;

  START TRANSACTION;

  INSERT INTO commandes (id_utilisateur, id_adresse_livraison)
  VALUES (p_id_utilisateur, p_id_adresse);

  SET p_id_commande = LAST_INSERT_ID();
  SET @motif_stock  = CONCAT('Commande #', p_id_commande);

  -- Une ligne par article ; les triggers vérifient le stock et figent le prix
  INSERT INTO details_commandes (id_commande, id_produit, quantite)
  SELECT p_id_commande, a.id_produit, a.quantite
    FROM JSON_TABLE(p_articles, '$[*]' COLUMNS (
           id_produit INT UNSIGNED PATH '$.id_produit' ERROR ON EMPTY,
           quantite   INT          PATH '$.quantite'   ERROR ON EMPTY
         )) AS a;

  INSERT INTO livraisons (id_commande) VALUES (p_id_commande);

  SET @motif_stock = NULL;
  COMMIT;
END$$

-- ---------------------------------------------------------------------
-- enregistrerPaiement (bonus) : passe la commande au statut « payee »
-- ---------------------------------------------------------------------
CREATE PROCEDURE enregistrerPaiement(
  IN p_id_commande  INT UNSIGNED,
  IN p_methode      VARCHAR(20),
  IN p_jeton        VARCHAR(255),
  IN p_4_derniers   CHAR(4),
  IN p_titulaire    VARCHAR(150),
  IN p_id_utilisateur INT UNSIGNED     -- NULL pour un admin
)
BEGIN
  DECLARE v_statut VARCHAR(20);

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  -- un client ne peut payer que SES commandes
  IF p_id_utilisateur IS NULL AND SUBSTRING_INDEX(USER(), '@', 1) NOT IN ('app_admin', 'root') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Identifiant de client obligatoire';
  END IF;

  SELECT statut INTO v_statut FROM commandes
   WHERE id_commande = p_id_commande
     AND (p_id_utilisateur IS NULL OR id_utilisateur = p_id_utilisateur);

  IF v_statut IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Commande inexistante';
  ELSEIF v_statut <> 'en_attente' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cette commande n''est pas en attente de paiement';
  END IF;

  IF p_methode = 'carte' AND (p_4_derniers IS NULL OR p_4_derniers NOT REGEXP '^[0-9]{4}$') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Les 4 derniers chiffres de la carte sont invalides';
  END IF;

  START TRANSACTION;

  INSERT INTO paiements (id_commande, montant, methode, statut, jeton_paiement, carte_4_derniers, titulaire)
  VALUES (p_id_commande, totalCommande(p_id_commande), p_methode, 'accepte',
          p_jeton, p_4_derniers, p_titulaire);

  UPDATE commandes SET statut = 'payee' WHERE id_commande = p_id_commande;

  COMMIT;
END$$

-- ---------------------------------------------------------------------
-- annulerCommande (bonus)
--   p_id_utilisateur : NULL pour un admin, sinon l'id du client
--   (un client ne peut annuler que SES commandes).
--   La remise en stock est faite par le trigger trg_commandes_after_update.
-- ---------------------------------------------------------------------
CREATE PROCEDURE annulerCommande(
  IN p_id_commande    INT UNSIGNED,
  IN p_id_utilisateur INT UNSIGNED
)
BEGIN
  -- NULL (= toutes les commandes) est réservé à l'administration : un client
  -- qui appellerait la procédure directement ne doit pas agir sur les autres.
  IF p_id_utilisateur IS NULL AND SUBSTRING_INDEX(USER(), '@', 1) NOT IN ('app_admin', 'root') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Identifiant de client obligatoire';
  END IF;

  UPDATE commandes
     SET statut = 'annulee'
   WHERE id_commande = p_id_commande
     AND (p_id_utilisateur IS NULL OR id_utilisateur = p_id_utilisateur);

  -- aucune ligne modifiée : commande absente, ou déjà annulée
  IF ROW_COUNT() = 0 THEN
    IF EXISTS (SELECT 1 FROM commandes
                WHERE id_commande = p_id_commande
                  AND (p_id_utilisateur IS NULL OR id_utilisateur = p_id_utilisateur)) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cette commande est déjà annulée';
    END IF;
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Commande introuvable';
  END IF;
END$$

-- ---------------------------------------------------------------------
-- expedierCommande / confirmerLivraison (administrateur)
--   Mettent à jour la commande ET sa livraison dans la même transaction :
--   les deux statuts restent toujours cohérents (RG18, RG20).
--   Les transitions autorisées sont contrôlées par trg_commandes_before_update.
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

  UPDATE commandes SET statut = 'expediee' WHERE id_commande = p_id_commande;
  IF ROW_COUNT() = 0 THEN
    IF EXISTS (SELECT 1 FROM commandes WHERE id_commande = p_id_commande) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cette commande est déjà expédiée';
    END IF;
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Commande introuvable';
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

  UPDATE commandes SET statut = 'livree' WHERE id_commande = p_id_commande;
  IF ROW_COUNT() = 0 THEN
    IF EXISTS (SELECT 1 FROM commandes WHERE id_commande = p_id_commande) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cette commande est déjà livrée';
    END IF;
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Commande introuvable';
  END IF;

  UPDATE livraisons
     SET statut = 'livree', date_livraison = NOW()
   WHERE id_commande = p_id_commande;

  COMMIT;
END$$

-- ---------------------------------------------------------------------
-- Comptes : utilisées par l'application, qui n'a pas accès à la table
-- utilisateurs directement (cf. 07_roles_grants.sql)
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

CREATE PROCEDURE obtenirUtilisateurParEmail(IN p_email VARCHAR(255))
BEGIN
  SELECT id_utilisateur, nom, prenom, email, mot_de_passe_hash, role, tentatives_echec,
         -- minutes de blocage restantes (0 si le compte n'est pas bloqué)
         IF(verrouille_jusqua IS NULL OR verrouille_jusqua <= NOW(), 0,
            CEIL(TIMESTAMPDIFF(SECOND, NOW(), verrouille_jusqua) / 60)) AS minutes_blocage
    FROM utilisateurs
   WHERE email = LOWER(TRIM(p_email))
     AND actif = TRUE;
END$$

-- ---------------------------------------------------------------------
-- Blocage après 5 connexions ratées (RG23)
--   enregistrerEchecConnexion : à appeler quand le mot de passe est faux.
--     Au 5e échec d'affilée, le compte est bloqué 15 minutes. Si un blocage
--     précédent est terminé, le compteur repart de 1.
--   reinitialiserEchecsConnexion : à appeler après une connexion réussie.
--   Aucune erreur si l'e-mail est inconnu. Limite connue : le site annonce
--   le blocage, ce qui n'arrive que pour un compte existant (choix fait pour
--   que le client légitime sache pourquoi il ne peut plus se connecter).
-- ---------------------------------------------------------------------
CREATE PROCEDURE enregistrerEchecConnexion(IN p_email VARCHAR(255))
BEGIN
  -- dans un UPDATE, les affectations sont évaluées de gauche à droite :
  -- la 2e ligne voit déjà le nouveau compteur
  UPDATE utilisateurs
     SET tentatives_echec  = IF(verrouille_jusqua IS NOT NULL AND verrouille_jusqua <= NOW(),
                                1, LEAST(tentatives_echec + 1, 250)),
         verrouille_jusqua = IF(tentatives_echec >= 5, NOW() + INTERVAL 15 MINUTE, NULL)
   WHERE email = LOWER(TRIM(p_email))
     AND actif = TRUE;
END$$

CREATE PROCEDURE reinitialiserEchecsConnexion(IN p_id_utilisateur INT UNSIGNED)
BEGIN
  UPDATE utilisateurs
     SET tentatives_echec = 0, verrouille_jusqua = NULL
   WHERE id_utilisateur = p_id_utilisateur;
END$$

-- ---------------------------------------------------------------------
-- Espace client : un client ne lit QUE ses propres données
-- (l'id vient de la session PHP, jamais d'un paramètre d'URL)
-- ---------------------------------------------------------------------
-- ajouterAdresse : une adresse identique déjà connue (même rue, code postal,
-- ville, pays) est réutilisée au lieu d'être dupliquée ; on crée seulement
-- le lien avec le client. La première adresse d'un client devient sa
-- adresse par défaut.
CREATE PROCEDURE ajouterAdresse(
  IN  p_id_utilisateur INT UNSIGNED,
  IN  p_libelle        VARCHAR(50),
  IN  p_rue            VARCHAR(255),
  IN  p_code_postal    VARCHAR(10),
  IN  p_ville          VARCHAR(100),
  IN  p_pays           VARCHAR(100),
  OUT p_id_adresse     INT UNSIGNED
)
BEGIN
  DECLARE v_premiere BOOLEAN;
  DECLARE v_pays     VARCHAR(100) DEFAULT COALESCE(NULLIF(TRIM(p_pays), ''), 'France');

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  IF TRIM(COALESCE(p_rue, '')) = '' OR TRIM(COALESCE(p_ville, '')) = ''
     OR TRIM(COALESCE(p_code_postal, '')) = '' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Adresse incomplète';
  END IF;

  IF NOT EXISTS (SELECT 1 FROM utilisateurs WHERE id_utilisateur = p_id_utilisateur AND actif = TRUE) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Utilisateur inconnu ou désactivé';
  END IF;

  START TRANSACTION;

  SET p_id_adresse = NULL;
  SELECT id_adresse INTO p_id_adresse
    FROM adresses
   WHERE rue = TRIM(p_rue) AND code_postal = TRIM(p_code_postal)
     AND ville = TRIM(p_ville) AND pays = v_pays;

  IF p_id_adresse IS NULL THEN
    INSERT INTO adresses (rue, code_postal, ville, pays)
    VALUES (TRIM(p_rue), TRIM(p_code_postal), TRIM(p_ville), v_pays);
    SET p_id_adresse = LAST_INSERT_ID();
  ELSEIF EXISTS (SELECT 1 FROM utilisateurs_adresses
                  WHERE id_utilisateur = p_id_utilisateur AND id_adresse = p_id_adresse) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cette adresse est déjà dans votre carnet';
  END IF;

  SET v_premiere = NOT EXISTS (SELECT 1 FROM utilisateurs_adresses WHERE id_utilisateur = p_id_utilisateur);

  INSERT INTO utilisateurs_adresses (id_utilisateur, id_adresse, libelle, par_defaut)
  VALUES (p_id_utilisateur, p_id_adresse, COALESCE(NULLIF(TRIM(p_libelle), ''), 'Domicile'), v_premiere);

  COMMIT;
END$$

-- retirerAdresse : retire l'adresse du carnet du client. L'adresse elle-même
-- est conservée (elle peut être partagée ou référencée par des commandes) :
-- elle peut donc se retrouver sans aucun client.
CREATE PROCEDURE retirerAdresse(
  IN p_id_utilisateur INT UNSIGNED,
  IN p_id_adresse     INT UNSIGNED
)
BEGIN
  DECLARE v_etait_defaut BOOLEAN;

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  SELECT par_defaut INTO v_etait_defaut
    FROM utilisateurs_adresses
   WHERE id_utilisateur = p_id_utilisateur AND id_adresse = p_id_adresse;

  IF v_etait_defaut IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Adresse introuvable';
  END IF;

  START TRANSACTION;

  DELETE FROM utilisateurs_adresses
   WHERE id_utilisateur = p_id_utilisateur AND id_adresse = p_id_adresse;

  -- l'adresse la plus ancienne restante devient l'adresse par défaut
  IF v_etait_defaut THEN
    UPDATE utilisateurs_adresses
       SET par_defaut = TRUE
     WHERE id_utilisateur = p_id_utilisateur
     ORDER BY date_ajout, id_adresse
     LIMIT 1;
  END IF;

  COMMIT;
END$$

CREATE PROCEDURE mesAdresses(IN p_id_utilisateur INT UNSIGNED)
BEGIN
  SELECT a.id_adresse, ua.libelle, a.rue, a.code_postal, a.ville, a.pays, ua.par_defaut
    FROM utilisateurs_adresses ua
    JOIN adresses a ON a.id_adresse = ua.id_adresse
   WHERE ua.id_utilisateur = p_id_utilisateur
   ORDER BY ua.par_defaut DESC, ua.date_ajout, a.id_adresse;
END$$

CREATE PROCEDURE mesCommandes(IN p_id_utilisateur INT UNSIGNED)
BEGIN
  SELECT id_commande, date_commande, statut, montant_total,
         statut_livraison, transporteur, numero_suivi, adresse_livraison
    FROM v_commandes
   WHERE id_utilisateur = p_id_utilisateur
   ORDER BY date_commande DESC;
END$$

CREATE PROCEDURE detailCommande(
  IN p_id_commande    INT UNSIGNED,
  IN p_id_utilisateur INT UNSIGNED     -- NULL pour un admin
)
BEGIN
  -- NULL (= toutes les commandes) est réservé à l'administration : un client
  -- qui appellerait la procédure directement ne doit pas agir sur les autres.
  IF p_id_utilisateur IS NULL AND SUBSTRING_INDEX(USER(), '@', 1) NOT IN ('app_admin', 'root') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Identifiant de client obligatoire';
  END IF;

  IF NOT EXISTS (SELECT 1 FROM commandes
                  WHERE id_commande = p_id_commande
                    AND (p_id_utilisateur IS NULL OR id_utilisateur = p_id_utilisateur)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Commande introuvable';
  END IF;

  SELECT id_produit, produit, quantite, prix_unitaire, sous_total
    FROM v_details_commandes
   WHERE id_commande = p_id_commande;
END$$

-- ---------------------------------------------------------------------
-- Export CSV (étape 9)
--
-- Version 1 : fichier écrit par le serveur MySQL (SELECT ... INTO OUTFILE)
--   dans le dossier autorisé par secure_file_priv (/var/lib/mysql-files/).
--   Le nom du fichier est construit par la procédure (jamais par l'utilisateur)
--   et les dates passent par des marqueurs « ? » : pas d'injection possible.
-- ---------------------------------------------------------------------
CREATE PROCEDURE exporterCommandesCSV(
  IN p_date_debut DATE,
  IN p_date_fin   DATE
)
BEGIN
  DECLARE v_fichier VARCHAR(255);

  IF p_date_debut IS NULL OR p_date_fin IS NULL OR p_date_debut > p_date_fin THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Période invalide';
  END IF;

  SET v_fichier = CONCAT('/var/lib/mysql-files/commandes_',
                         DATE_FORMAT(NOW(), '%Y%m%d_%H%i%s'), '.csv');

  SET @debut = p_date_debut;
  SET @fin   = DATE_ADD(p_date_fin, INTERVAL 1 DAY);

  SET @sql = CONCAT(
    'SELECT ''id_commande'',''date_commande'',''client'',''email'',''statut'',',
    '''produit'',''categorie'',''quantite'',''prix_unitaire'',''sous_total'' ',
    'UNION ALL ',
    'SELECT c.id_commande, DATE_FORMAT(c.date_commande, ''%Y-%m-%d %H:%i:%s''), CONCAT(u.prenom, '' '', u.nom), u.email, c.statut, ',
    '       p.nom, cat.nom, d.quantite, prixALaDate(d.id_produit, c.date_commande), ',
    '       d.quantite * prixALaDate(d.id_produit, c.date_commande) ',
    '  FROM commandes c ',
    '  JOIN utilisateurs u        ON u.id_utilisateur = c.id_utilisateur ',
    '  JOIN details_commandes d   ON d.id_commande    = c.id_commande ',
    '  JOIN produits p            ON p.id_produit     = d.id_produit ',
    '  JOIN categories cat        ON cat.id_categorie = p.id_categorie ',
    ' WHERE c.date_commande >= ? AND c.date_commande < ? ',
    'INTO OUTFILE ''', v_fichier, ''' ',
    'CHARACTER SET utf8mb4 ',
    'FIELDS TERMINATED BY '';'' ENCLOSED BY ''"'' ',
    'LINES TERMINATED BY ''\\n''');

  PREPARE stmt FROM @sql;
  EXECUTE stmt USING @debut, @fin;
  DEALLOCATE PREPARE stmt;

  SELECT v_fichier AS fichier_genere;
END$$

-- Version 2 : renvoie les lignes ; c'est PHP qui écrit le CSV et le propose
-- au téléchargement (utile si l'hébergeur bloque INTO OUTFILE).
CREATE PROCEDURE rapportDetailsCommandes(
  IN p_date_debut DATE,
  IN p_date_fin   DATE
)
BEGIN
  SELECT c.id_commande, DATE_FORMAT(c.date_commande, '%Y-%m-%d %H:%i:%s') AS date_commande,
         CONCAT(u.prenom, ' ', u.nom) AS client, u.email, c.statut,
         p.nom AS produit, cat.nom AS categorie,
         d.quantite, prixALaDate(d.id_produit, c.date_commande) AS prix_unitaire,
         d.quantite * prixALaDate(d.id_produit, c.date_commande) AS sous_total
    FROM commandes c
    JOIN utilisateurs u      ON u.id_utilisateur = c.id_utilisateur
    JOIN details_commandes d ON d.id_commande    = c.id_commande
    JOIN produits p          ON p.id_produit     = d.id_produit
    JOIN categories cat      ON cat.id_categorie = p.id_categorie
   WHERE c.date_commande >= p_date_debut
     AND c.date_commande <  DATE_ADD(p_date_fin, INTERVAL 1 DAY)
   ORDER BY c.id_commande, d.id_produit;
END$$

-- =====================================================================
-- Espace client : profil, mot de passe, adresse par défaut
-- (le compte client n'a aucun droit sur les tables : tout passe par ici)
-- =====================================================================
-- monProfil : données affichées dans « Mon compte » (jamais le hash)
CREATE PROCEDURE monProfil(IN p_id_utilisateur INT UNSIGNED)
BEGIN
  SELECT id_utilisateur, nom, prenom, email, telephone, role, date_creation
    FROM utilisateurs
   WHERE id_utilisateur = p_id_utilisateur AND actif = TRUE;
END$$

CREATE PROCEDURE modifierProfil(
  IN p_id_utilisateur INT UNSIGNED,
  IN p_nom            VARCHAR(100),
  IN p_prenom         VARCHAR(100),
  IN p_telephone      VARCHAR(20)
)
BEGIN
  IF TRIM(COALESCE(p_nom, '')) = '' OR TRIM(COALESCE(p_prenom, '')) = '' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le nom et le prénom sont obligatoires';
  END IF;

  IF NULLIF(TRIM(p_telephone), '') IS NOT NULL
     AND TRIM(p_telephone) NOT REGEXP '^\\+?[0-9 .-]{6,20}$' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Numéro de téléphone invalide';
  END IF;

  UPDATE utilisateurs
     SET nom = TRIM(p_nom), prenom = TRIM(p_prenom),
         telephone = NULLIF(TRIM(p_telephone), '')
   WHERE id_utilisateur = p_id_utilisateur AND actif = TRUE;

  IF ROW_COUNT() = 0 AND NOT EXISTS (SELECT 1 FROM utilisateurs
                                      WHERE id_utilisateur = p_id_utilisateur AND actif = TRUE) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Utilisateur inconnu ou désactivé';
  END IF;
END$$

-- changerMotDePasse : PHP vérifie l'ancien mot de passe (password_verify),
-- puis envoie le NOUVEAU hash (password_hash). La base ne voit jamais de
-- mot de passe en clair.
CREATE PROCEDURE changerMotDePasse(
  IN p_id_utilisateur INT UNSIGNED,
  IN p_nouveau_hash   VARCHAR(255)
)
BEGIN
  -- un hash bcrypt ou argon2 commence toujours par « $ » et fait au moins 60 caractères
  IF p_nouveau_hash IS NULL OR LEFT(p_nouveau_hash, 1) <> '$' OR CHAR_LENGTH(p_nouveau_hash) < 60 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le mot de passe doit être envoyé haché';
  END IF;

  UPDATE utilisateurs
     SET mot_de_passe_hash = p_nouveau_hash
   WHERE id_utilisateur = p_id_utilisateur AND actif = TRUE;

  IF ROW_COUNT() = 0 AND NOT EXISTS (SELECT 1 FROM utilisateurs
                                      WHERE id_utilisateur = p_id_utilisateur AND actif = TRUE) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Utilisateur inconnu ou désactivé';
  END IF;
END$$

CREATE PROCEDURE definirAdresseParDefaut(
  IN p_id_utilisateur INT UNSIGNED,
  IN p_id_adresse     INT UNSIGNED
)
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  IF NOT EXISTS (SELECT 1 FROM utilisateurs_adresses
                  WHERE id_utilisateur = p_id_utilisateur AND id_adresse = p_id_adresse) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Adresse introuvable';
  END IF;

  START TRANSACTION;
  -- une seule adresse par défaut par client
  UPDATE utilisateurs_adresses
     SET par_defaut = (id_adresse = p_id_adresse)
   WHERE id_utilisateur = p_id_utilisateur;
  COMMIT;
END$$

-- =====================================================================
-- Administration du catalogue : stock et prix modifiés par procédure,
-- pour contrôler les valeurs et tracer un vrai motif dans l'historique
-- =====================================================================
CREATE PROCEDURE reapprovisionnerProduit(
  IN p_id_produit INT UNSIGNED,
  IN p_quantite   INT,
  IN p_motif      VARCHAR(255)
)
BEGIN
  DECLARE v_nb INT;

  IF p_quantite IS NULL OR p_quantite <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La quantité doit être strictement positive';
  END IF;

  SET @motif_stock = COALESCE(NULLIF(TRIM(p_motif), ''), 'Réapprovisionnement');
  UPDATE produits SET stock = stock + p_quantite WHERE id_produit = p_id_produit;
  SET v_nb = ROW_COUNT();
  SET @motif_stock = NULL;

  IF v_nb = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Produit introuvable';
  END IF;
END$$

CREATE PROCEDURE modifierPrix(
  IN p_id_produit   INT UNSIGNED,
  IN p_nouveau_prix DECIMAL(10,2)
)
BEGIN
  IF p_nouveau_prix IS NULL OR p_nouveau_prix < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le prix doit être positif';
  END IF;

  IF NOT EXISTS (SELECT 1 FROM produits WHERE id_produit = p_id_produit) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Produit introuvable';
  END IF;

  -- l'ancien prix est conservé dans historique_produits par trigger :
  -- les commandes déjà passées gardent leur prix (prixALaDate)
  UPDATE produits SET prix = p_nouveau_prix WHERE id_produit = p_id_produit;
END$$

-- tableauDeBord : indicateurs de la page d'accueil de l'administration
CREATE PROCEDURE tableauDeBord()
BEGIN
  SELECT
    (SELECT COALESCE(SUM(montant_total), 0) FROM commandes
      WHERE statut IN ('payee','expediee','livree') AND DATE(date_commande) = CURDATE())          AS ca_jour,
    (SELECT COALESCE(SUM(montant_total), 0) FROM commandes
      WHERE statut IN ('payee','expediee','livree')
        AND date_commande >= DATE_FORMAT(CURDATE(), '%Y-%m-01'))                                 AS ca_mois,
    (SELECT COUNT(*) FROM commandes WHERE statut = 'en_attente')                                 AS commandes_en_attente,
    (SELECT COUNT(*) FROM commandes WHERE statut = 'payee')                                      AS commandes_a_expedier,
    (SELECT COUNT(*) FROM commandes WHERE statut = 'expediee')                                   AS commandes_en_livraison,
    (SELECT COUNT(*) FROM produits WHERE actif = TRUE AND stock = 0)                             AS produits_en_rupture,
    (SELECT COUNT(*) FROM produits WHERE actif = TRUE AND stock BETWEEN 1 AND 9)                 AS produits_stock_faible,
    (SELECT COUNT(*) FROM utilisateurs WHERE role = 'client' AND actif = TRUE)                   AS clients_actifs,
    (SELECT COUNT(*) FROM avis)                                                                  AS nb_avis;
END$$

-- =====================================================================
-- Avis clients
-- =====================================================================
-- donnerAvis : crée l'avis, ou le remplace si le client en a déjà donné un.
-- La règle « seulement sur un produit reçu » est contrôlée par le trigger
-- trg_avis_before_insert (elle s'applique donc aussi hors procédure).
CREATE PROCEDURE donnerAvis(
  IN p_id_utilisateur INT UNSIGNED,
  IN p_id_produit     INT UNSIGNED,
  IN p_note           TINYINT,
  IN p_commentaire    VARCHAR(1000)
)
BEGIN
  IF p_note IS NULL OR p_note NOT BETWEEN 1 AND 5 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La note doit être comprise entre 1 et 5';
  END IF;

  INSERT INTO avis (id_utilisateur, id_produit, note, commentaire)
  VALUES (p_id_utilisateur, p_id_produit, p_note, NULLIF(TRIM(p_commentaire), '')) AS nouvel
  ON DUPLICATE KEY UPDATE note = nouvel.note, commentaire = nouvel.commentaire, date_avis = NOW();
END$$

-- avisProduit : avis publics d'un produit. Le nom de l'auteur est réduit
-- au prénom et à l'initiale du nom (données personnelles).
CREATE PROCEDURE avisProduit(IN p_id_produit INT UNSIGNED)
BEGIN
  SELECT CONCAT(u.prenom, ' ', LEFT(u.nom, 1), '.') AS auteur,
         a.note, a.commentaire, DATE_FORMAT(a.date_avis, '%Y-%m-%d') AS date_avis
    FROM avis a
    JOIN utilisateurs u ON u.id_utilisateur = a.id_utilisateur
   WHERE a.id_produit = p_id_produit
   ORDER BY a.date_avis DESC;
END$$

-- =====================================================================
-- Annulation automatique des commandes jamais payées
-- (appelée chaque heure par l'événement evt_annuler_commandes_impayees)
-- La remise en stock est faite par trg_commandes_after_update.
-- =====================================================================
CREATE PROCEDURE annulerCommandesImpayees(IN p_delai_heures INT)
BEGIN
  IF p_delai_heures IS NULL OR p_delai_heures < 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le délai doit être d''au moins 1 heure';
  END IF;

  UPDATE commandes
     SET statut = 'annulee'
   WHERE statut = 'en_attente'
     AND date_commande < NOW(6) - INTERVAL p_delai_heures HOUR;

  SELECT ROW_COUNT() AS commandes_annulees;
END$$

DELIMITER ;
