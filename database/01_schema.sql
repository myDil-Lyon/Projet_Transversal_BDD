-- =====================================================================
-- 01 - Schéma : tables, clés, contraintes
-- =====================================================================
USE ecommerce;
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- Utilisateurs (administrateurs et clients)
-- ---------------------------------------------------------------------
CREATE TABLE utilisateurs (
  id_utilisateur     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom                VARCHAR(100) NOT NULL,
  prenom             VARCHAR(100) NOT NULL,
  email              VARCHAR(255) NOT NULL,
  mot_de_passe_hash  VARCHAR(255) NOT NULL,          -- password_hash() côté PHP, jamais en clair
  telephone          VARCHAR(20)  NULL,
  role               ENUM('admin','client') NOT NULL DEFAULT 'client',
  actif              BOOLEAN NOT NULL DEFAULT TRUE,
  date_creation      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tentatives_echec   TINYINT UNSIGNED NOT NULL DEFAULT 0,   -- connexions ratées d'affilée (RG23)
  verrouille_jusqua  DATETIME NULL,                         -- compte bloqué jusqu'à cette date (RG23)
  CONSTRAINT uq_utilisateurs_email UNIQUE (email)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Adresses : une adresse existe indépendamment des clients.
-- Une même adresse peut être partagée par plusieurs clients (même foyer)
-- et rester sans client (elle reste référencée par d'anciennes commandes).
-- ---------------------------------------------------------------------
CREATE TABLE adresses (
  id_adresse      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  rue             VARCHAR(255) NOT NULL,
  code_postal     VARCHAR(10)  NOT NULL,
  ville           VARCHAR(100) NOT NULL,
  pays            VARCHAR(100) NOT NULL DEFAULT 'France',
  CONSTRAINT uq_adresses UNIQUE (rue, code_postal, ville, pays)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Carnet d'adresses : association n-n entre utilisateurs et adresses.
-- Le libellé et l'adresse par défaut dépendent du couple (client, adresse) :
-- la même adresse peut être « Domicile » pour l'un et « Parents » pour l'autre.
-- ---------------------------------------------------------------------
CREATE TABLE utilisateurs_adresses (
  id_utilisateur  INT UNSIGNED NOT NULL,
  id_adresse      INT UNSIGNED NOT NULL,
  libelle         VARCHAR(50)  NOT NULL DEFAULT 'Domicile',
  par_defaut      BOOLEAN NOT NULL DEFAULT FALSE,
  date_ajout      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_utilisateur, id_adresse),
  CONSTRAINT fk_ua_utilisateur FOREIGN KEY (id_utilisateur)
    REFERENCES utilisateurs (id_utilisateur) ON DELETE CASCADE,
  CONSTRAINT fk_ua_adresse FOREIGN KEY (id_adresse)
    REFERENCES adresses (id_adresse) ON DELETE RESTRICT,
  INDEX idx_ua_adresse (id_adresse)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Catégories
-- ---------------------------------------------------------------------
CREATE TABLE categories (
  id_categorie  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom           VARCHAR(100) NOT NULL,
  description   VARCHAR(500) NULL,
  CONSTRAINT uq_categories_nom UNIQUE (nom)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Produits
-- ---------------------------------------------------------------------
CREATE TABLE produits (
  id_produit    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_categorie  INT UNSIGNED NOT NULL,
  nom           VARCHAR(150) NOT NULL,
  description   TEXT NULL,
  prix          DECIMAL(10,2) NOT NULL,
  stock         INT NOT NULL DEFAULT 0,
  image_url     VARCHAR(255) NULL,
  actif         BOOLEAN NOT NULL DEFAULT TRUE,
  date_ajout    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_produits_categorie FOREIGN KEY (id_categorie)
    REFERENCES categories (id_categorie) ON DELETE RESTRICT,
  CONSTRAINT ck_produits_prix  CHECK (prix >= 0),
  CONSTRAINT ck_produits_stock CHECK (stock >= 0),
  INDEX idx_produits_categorie (id_categorie, actif)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Commandes
-- ---------------------------------------------------------------------
CREATE TABLE commandes (
  id_commande           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_utilisateur        INT UNSIGNED NOT NULL,
  id_adresse_livraison  INT UNSIGNED NOT NULL,
  date_commande         DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),  -- précision µs : sert à retrouver le prix à la date
  statut                ENUM('en_attente','payee','expediee','livree','annulee')
                          NOT NULL DEFAULT 'en_attente',
  montant_total         DECIMAL(10,2) NOT NULL DEFAULT 0,   -- tenu à jour par trigger
  CONSTRAINT fk_commandes_utilisateur FOREIGN KEY (id_utilisateur)
    REFERENCES utilisateurs (id_utilisateur) ON DELETE RESTRICT,
  CONSTRAINT fk_commandes_adresse FOREIGN KEY (id_adresse_livraison)
    REFERENCES adresses (id_adresse) ON DELETE RESTRICT,
  INDEX idx_commandes_date (date_commande),
  INDEX idx_commandes_statut (statut)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Détails des commandes (lignes)
-- ---------------------------------------------------------------------
CREATE TABLE details_commandes (
  id_commande    INT UNSIGNED NOT NULL,
  id_produit     INT UNSIGNED NOT NULL,
  quantite       INT NOT NULL,
  -- pas de prix ici : le prix est un attribut de PRODUIT. Le prix payé se
  -- retrouve avec prixALaDate(id_produit, date_commande), grâce à l'historique.
  CONSTRAINT fk_details_commande FOREIGN KEY (id_commande)
    REFERENCES commandes (id_commande) ON DELETE CASCADE,
  CONSTRAINT fk_details_produit FOREIGN KEY (id_produit)
    REFERENCES produits (id_produit) ON DELETE RESTRICT,
  INDEX idx_details_produit (id_produit),
  PRIMARY KEY (id_commande, id_produit),     -- clé issue de l'association CONTENIR
  CONSTRAINT ck_details_quantite CHECK (quantite > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Paiements (données sensibles : accès uniquement via vue)
-- On ne stocke JAMAIS le numéro de carte complet ni le CVV.
-- ---------------------------------------------------------------------
CREATE TABLE paiements (
  id_paiement        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_commande        INT UNSIGNED NOT NULL,
  montant            DECIMAL(10,2) NOT NULL,
  methode            ENUM('carte','paypal','virement') NOT NULL,
  statut             ENUM('en_attente','accepte','refuse','rembourse') NOT NULL DEFAULT 'en_attente',
  jeton_paiement     VARCHAR(255) NULL,     -- jeton fourni par le prestataire (Stripe, PayPal...)
  carte_4_derniers   CHAR(4) NULL,
  titulaire          VARCHAR(150) NULL,
  date_paiement      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_paiements_commande FOREIGN KEY (id_commande)
    REFERENCES commandes (id_commande) ON DELETE RESTRICT,
  CONSTRAINT uq_paiements_commande UNIQUE (id_commande)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Livraisons (suivi)
-- ---------------------------------------------------------------------
CREATE TABLE livraisons (
  id_livraison     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_commande      INT UNSIGNED NOT NULL,
  transporteur     VARCHAR(100) NULL,
  numero_suivi     VARCHAR(100) NULL,
  statut           ENUM('en_preparation','expediee','en_transit','livree')
                     NOT NULL DEFAULT 'en_preparation',
  date_expedition  DATETIME NULL,
  date_livraison   DATETIME NULL,
  CONSTRAINT fk_livraisons_commande FOREIGN KEY (id_commande)
    REFERENCES commandes (id_commande) ON DELETE CASCADE,
  CONSTRAINT uq_livraisons_commande UNIQUE (id_commande)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Historique des produits (alimenté par trigger) : une seule table pour
-- tous les changements de stock et de prix d'un produit.
-- ---------------------------------------------------------------------
CREATE TABLE historique_produits (
  id_historique      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_produit         INT UNSIGNED NOT NULL,
  type_modification  ENUM('stock','prix') NOT NULL,
  ancienne_valeur    DECIMAL(10,2) NOT NULL,
  nouvelle_valeur    DECIMAL(10,2) NOT NULL,
  motif              VARCHAR(255) NOT NULL,
  date_modification  DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  CONSTRAINT fk_historique_produit FOREIGN KEY (id_produit)
    REFERENCES produits (id_produit) ON DELETE CASCADE,
  INDEX idx_historique_produit (id_produit, type_modification, date_modification)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Avis clients : association n-n porteuse entre UTILISATEUR et PRODUIT.
-- Un client donne au plus un avis par produit (clé composée), et
-- seulement sur un produit qu'il a reçu (trg_avis_before_insert).
-- ---------------------------------------------------------------------
CREATE TABLE avis (
  id_utilisateur  INT UNSIGNED NOT NULL,
  id_produit      INT UNSIGNED NOT NULL,
  note            TINYINT UNSIGNED NOT NULL,
  commentaire     VARCHAR(1000) NULL,
  date_avis       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_utilisateur, id_produit),
  CONSTRAINT fk_avis_utilisateur FOREIGN KEY (id_utilisateur)
    REFERENCES utilisateurs (id_utilisateur) ON DELETE CASCADE,
  CONSTRAINT fk_avis_produit FOREIGN KEY (id_produit)
    REFERENCES produits (id_produit) ON DELETE CASCADE,
  CONSTRAINT chk_avis_note CHECK (note BETWEEN 1 AND 5),
  INDEX idx_avis_produit (id_produit, date_avis)
) ENGINE=InnoDB;
