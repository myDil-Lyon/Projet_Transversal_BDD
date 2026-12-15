-- =====================================================================
-- 06 - Vues
-- =====================================================================
USE ecommerce;
SET NAMES utf8mb4;

-- Les rôles de l'application lisent les vues, pas les tables.

-- Catalogue public : produits en vente seulement
CREATE OR REPLACE VIEW v_catalogue AS
SELECT p.id_produit, p.nom, p.description, p.prix, p.stock, p.image_url,
       c.id_categorie, c.nom AS categorie, f.nom_boutique AS boutique
  FROM produits p
  JOIN categories c ON c.id_categorie = p.id_categorie
  LEFT JOIN fournisseurs f ON f.id_utilisateur = p.id_fournisseur
 WHERE p.actif = TRUE AND p.validation = 'valide';

CREATE OR REPLACE VIEW v_categories AS
SELECT c.id_categorie, c.nom, c.description,
       COUNT(p.id_produit) AS nb_produits
  FROM categories c
  LEFT JOIN produits p ON p.id_categorie = c.id_categorie AND p.actif = TRUE AND p.validation = 'valide'
 GROUP BY c.id_categorie, c.nom, c.description;

-- Commandes avec le nom du client et le suivi de livraison
-- (une commande annulée n'a plus de livraison en cours)
CREATE OR REPLACE VIEW v_commandes AS
SELECT c.id_commande, c.id_utilisateur,
       CONCAT(u.prenom, ' ', u.nom) AS client,
       c.date_commande, c.statut, c.montant_total,
       IF(c.statut = 'annulee', 'annulee', l.statut) AS statut_livraison, l.transporteur, l.numero_suivi,
       CONCAT(l.rue, ', ', l.code_postal, ' ', l.ville) AS adresse_livraison
  FROM commandes c
  JOIN utilisateurs u ON u.id_utilisateur = c.id_utilisateur
  JOIN livraisons l   ON l.id_commande    = c.id_commande;

CREATE OR REPLACE VIEW v_details_commandes AS
SELECT d.id_commande, d.id_produit, p.nom AS produit, d.quantite, d.prix_unitaire,
       d.quantite * d.prix_unitaire AS sous_total
  FROM details_commandes d
  JOIN produits p ON p.id_produit = d.id_produit;

-- Données de paiement masquées : ni jeton, ni titulaire, ni numéro
CREATE OR REPLACE VIEW v_paiements_securises AS
SELECT id_paiement, id_commande, montant, methode, statut, date_paiement,
       CASE WHEN carte_4_derniers IS NULL THEN NULL
            ELSE CONCAT('**** **** **** ', carte_4_derniers) END AS carte_masquee
  FROM paiements;

-- Fournisseurs vus par l'administrateur : ni mot de passe ni jeton
CREATE OR REPLACE VIEW v_fournisseurs AS
SELECT f.id_utilisateur, f.nom_boutique, u.prenom, u.nom, u.email, f.justification,
       f.statut, f.date_demande, u.mot_de_passe_hash = '!' AS invitation_en_attente,
       piecesManquantes(f.id_utilisateur) AS pieces_manquantes
  FROM fournisseurs f
  JOIN utilisateurs u ON u.id_utilisateur = f.id_utilisateur;

-- Pièces justificatives sans leur contenu : la liste seulement
CREATE OR REPLACE VIEW v_justificatifs AS
SELECT id_justificatif, id_fournisseur, type, nom_fichier, type_mime, taille, empreinte, date_depot
  FROM justificatifs;

-- Journal d'audit en lecture seule pour l'administrateur
CREATE OR REPLACE VIEW v_journal_audit AS
SELECT id_audit, date_evenement, compte, action, cible, id_cible, details
  FROM journal_audit;
