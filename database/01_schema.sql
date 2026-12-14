-- =====================================================================
-- 01 - Schéma : 8 tables, clés et contraintes
-- =====================================================================
USE ecommerce;
SET NAMES utf8mb4;

-- Utilisateurs (administrateurs, clients et fournisseurs)
CREATE TABLE utilisateurs (
  id_utilisateur     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom                VARCHAR(100) NOT NULL,
  prenom             VARCHAR(100) NOT NULL,
  email              VARCHAR(255) NOT NULL,
  mot_de_passe_hash  VARCHAR(255) NOT NULL,          -- password_hash() côté PHP, jamais en clair
  role               ENUM('admin','client','fournisseur') NOT NULL DEFAULT 'client',
  actif              BOOLEAN NOT NULL DEFAULT TRUE,
  date_creation      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_utilisateurs_email UNIQUE (email)
) ENGINE=InnoDB;

CREATE TABLE fournisseurs (
  id_utilisateur     INT UNSIGNED PRIMARY KEY,        -- un compte = au plus une boutique
  nom_boutique       VARCHAR(150) NOT NULL,
  justification      VARCHAR(1000) NULL,              -- saisie à l'inscription en ligne
  statut             ENUM('en_attente','approuve','refuse') NOT NULL DEFAULT 'en_attente',
  date_demande       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  jeton_invitation   CHAR(64) NULL,                   -- empreinte SHA-256, jamais le jeton lui-même
  invitation_expire  DATETIME NULL,
  CONSTRAINT fk_fournisseurs_utilisateur FOREIGN KEY (id_utilisateur)
    REFERENCES utilisateurs (id_utilisateur) ON DELETE CASCADE,
  CONSTRAINT uq_fournisseurs_boutique UNIQUE (nom_boutique),
  CONSTRAINT uq_fournisseurs_jeton UNIQUE (jeton_invitation)
) ENGINE=InnoDB;

CREATE TABLE categories (
  id_categorie  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom           VARCHAR(100) NOT NULL,
  description   VARCHAR(500) NULL,
  CONSTRAINT uq_categories_nom UNIQUE (nom)
) ENGINE=InnoDB;

CREATE TABLE produits (
  id_produit    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_categorie  INT UNSIGNED NOT NULL,
  nom           VARCHAR(150) NOT NULL,
  description   TEXT NULL,
  prix          DECIMAL(10,2) NOT NULL,
  stock         INT NOT NULL DEFAULT 0,
  image_url     VARCHAR(255) NULL,
  actif         BOOLEAN NOT NULL DEFAULT TRUE,     -- FALSE : retiré de la vente
  id_fournisseur INT UNSIGNED NULL,                -- NULL : produit de Comptoir
  validation    ENUM('en_attente','valide','refuse') NOT NULL DEFAULT 'valide',
  motif_refus   VARCHAR(255) NULL,
  CONSTRAINT fk_produits_fournisseur FOREIGN KEY (id_fournisseur)
    REFERENCES fournisseurs (id_utilisateur) ON DELETE RESTRICT,
  CONSTRAINT fk_produits_categorie FOREIGN KEY (id_categorie)
    REFERENCES categories (id_categorie) ON DELETE RESTRICT,
  CONSTRAINT ck_produits_prix  CHECK (prix >= 0),
  CONSTRAINT ck_produits_stock CHECK (stock >= 0)
) ENGINE=InnoDB;

-- Un client passe 0 à n commandes ; une commande appartient à un seul client
CREATE TABLE commandes (
  id_commande     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_utilisateur  INT UNSIGNED NOT NULL,
  date_commande   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  statut          ENUM('en_attente','payee','expediee','livree','annulee')
                    NOT NULL DEFAULT 'en_attente',
  montant_total   DECIMAL(10,2) NOT NULL DEFAULT 0,   -- calculé par trigger
  CONSTRAINT fk_commandes_utilisateur FOREIGN KEY (id_utilisateur)
    REFERENCES utilisateurs (id_utilisateur) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Une commande contient 1 à n produits (association n-n : clé composée)
CREATE TABLE details_commandes (
  id_commande    INT UNSIGNED NOT NULL,
  id_produit     INT UNSIGNED NOT NULL,
  quantite       INT NOT NULL,
  prix_unitaire  DECIMAL(10,2) NOT NULL DEFAULT 0,   -- prix payé, recopié par trigger
  PRIMARY KEY (id_commande, id_produit),
  CONSTRAINT fk_details_commande FOREIGN KEY (id_commande)
    REFERENCES commandes (id_commande) ON DELETE CASCADE,
  CONSTRAINT fk_details_produit FOREIGN KEY (id_produit)
    REFERENCES produits (id_produit) ON DELETE RESTRICT,
  CONSTRAINT ck_details_quantite CHECK (quantite > 0)
) ENGINE=InnoDB;

-- Données sensibles : lues uniquement à travers la vue v_paiements_securises.
-- Ni numéro de carte complet ni CVV.
CREATE TABLE paiements (
  id_paiement       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_commande       INT UNSIGNED NOT NULL,
  montant           DECIMAL(10,2) NOT NULL,
  methode           ENUM('carte','paypal','virement') NOT NULL,
  statut            ENUM('accepte','rembourse') NOT NULL DEFAULT 'accepte',
  jeton_paiement    VARCHAR(255) NOT NULL,     -- référence donnée par le prestataire
  carte_4_derniers  CHAR(4) NULL,
  titulaire         VARCHAR(150) NOT NULL,
  date_paiement     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_paiements_commande FOREIGN KEY (id_commande)
    REFERENCES commandes (id_commande) ON DELETE RESTRICT,
  CONSTRAINT uq_paiements_commande UNIQUE (id_commande)
) ENGINE=InnoDB;

-- Suivi de livraison : une livraison par commande, avec son adresse
CREATE TABLE livraisons (
  id_livraison     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_commande      INT UNSIGNED NOT NULL,
  rue              VARCHAR(255) NOT NULL,
  code_postal      VARCHAR(10)  NOT NULL,
  ville            VARCHAR(100) NOT NULL,
  transporteur     VARCHAR(100) NULL,
  numero_suivi     VARCHAR(100) NULL,
  statut           ENUM('en_preparation','expediee','livree') NOT NULL DEFAULT 'en_preparation',
  date_expedition  DATETIME NULL,
  date_livraison   DATETIME NULL,
  CONSTRAINT fk_livraisons_commande FOREIGN KEY (id_commande)
    REFERENCES commandes (id_commande) ON DELETE CASCADE,
  CONSTRAINT uq_livraisons_commande UNIQUE (id_commande)
) ENGINE=InnoDB;
