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
  IN p_titulaire    VARCHAR(150)
)
BEGIN
  DECLARE v_statut VARCHAR(20);

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  SELECT statut INTO v_statut FROM commandes WHERE id_commande = p_id_commande;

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
  UPDATE commandes
     SET statut = 'annulee'
   WHERE id_commande = p_id_commande
     AND (p_id_utilisateur IS NULL OR id_utilisateur = p_id_utilisateur);

  IF ROW_COUNT() = 0 THEN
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
  SELECT id_utilisateur, nom, prenom, email, mot_de_passe_hash, role
    FROM utilisateurs
   WHERE email = LOWER(TRIM(p_email))
     AND actif = TRUE;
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

  IF NOT EXISTS (SELECT 1 FROM utilisateurs WHERE id_utilisateur = p_id_utilisateur) THEN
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
  IF NOT EXISTS (SELECT 1 FROM commandes
                  WHERE id_commande = p_id_commande
                    AND (p_id_utilisateur IS NULL OR id_utilisateur = p_id_utilisateur)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Commande introuvable';
  END IF;

  SELECT produit, quantite, prix_unitaire, sous_total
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

DELIMITER ;
