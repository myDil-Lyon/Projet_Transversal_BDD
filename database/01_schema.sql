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
  CONSTRAINT uq_utilisateurs_email UNIQUE (email)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Adresses (un utilisateur peut en avoir plusieurs)
-- ---------------------------------------------------------------------
CREATE TABLE adresses (
  id_adresse      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_utilisateur  INT UNSIGNED NOT NULL,
  libelle         VARCHAR(50)  NOT NULL DEFAULT 'Domicile',
  rue             VARCHAR(255) NOT NULL,
  code_postal     VARCHAR(10)  NOT NULL,
  ville           VARCHAR(100) NOT NULL,
  pays            VARCHAR(100) NOT NULL DEFAULT 'France',
  par_defaut      BOOLEAN NOT NULL DEFAULT FALSE,
  CONSTRAINT fk_adresses_utilisateur FOREIGN KEY (id_utilisateur)
    REFERENCES utilisateurs (id_utilisateur) ON DELETE CASCADE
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
  date_commande         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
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
  id_detail      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_commande    INT UNSIGNED NOT NULL,
  id_produit     INT UNSIGNED NOT NULL,
  quantite       INT NOT NULL,
  prix_unitaire  DECIMAL(10,2) NOT NULL,   -- prix figé au moment de l'achat (rempli par trigger)
  CONSTRAINT fk_details_commande FOREIGN KEY (id_commande)
    REFERENCES commandes (id_commande) ON DELETE CASCADE,
  CONSTRAINT fk_details_produit FOREIGN KEY (id_produit)
    REFERENCES produits (id_produit) ON DELETE RESTRICT,
  CONSTRAINT uq_details_commande_produit UNIQUE (id_commande, id_produit),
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
-- Tables d'audit (alimentées par triggers)
-- ---------------------------------------------------------------------
CREATE TABLE historique_stock (
  id_historique   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_produit      INT UNSIGNED NOT NULL,
  ancien_stock    INT NOT NULL,
  nouveau_stock   INT NOT NULL,
  motif           VARCHAR(255) NOT NULL,
  date_mouvement  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_historique_produit FOREIGN KEY (id_produit)
    REFERENCES produits (id_produit) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE journal_prix (
  id_journal         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_produit         INT UNSIGNED NOT NULL,
  ancien_prix        DECIMAL(10,2) NOT NULL,
  nouveau_prix       DECIMAL(10,2) NOT NULL,
  date_modification  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_journal_produit FOREIGN KEY (id_produit)
    REFERENCES produits (id_produit) ON DELETE CASCADE
) ENGINE=InnoDB;
