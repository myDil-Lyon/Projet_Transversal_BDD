-- =====================================================================
-- 06 - Vues
-- Les rôles applicatifs lisent les VUES, pas les tables : les colonnes
-- sensibles (hash des mots de passe, jeton de paiement...) ne sont
-- jamais exposées.
-- =====================================================================
USE ecommerce;
SET NAMES utf8mb4;

-- Catalogue public : produits actifs uniquement, avec leur note moyenne
CREATE OR REPLACE VIEW v_catalogue AS
SELECT p.id_produit, p.nom, p.description, p.prix, p.stock, p.image_url,
       c.id_categorie, c.nom AS categorie,
       ROUND(av.moyenne, 1) AS note_moyenne, COALESCE(av.nb_avis, 0) AS nb_avis
  FROM produits p
  JOIN categories c ON c.id_categorie = p.id_categorie
  LEFT JOIN (SELECT id_produit, AVG(note) AS moyenne, COUNT(*) AS nb_avis
               FROM avis GROUP BY id_produit) av ON av.id_produit = p.id_produit
 WHERE p.actif = TRUE;

CREATE OR REPLACE VIEW v_categories AS
SELECT c.id_categorie, c.nom, c.description,
       COUNT(p.id_produit) AS nb_produits
  FROM categories c
  LEFT JOIN produits p ON p.id_categorie = c.id_categorie AND p.actif = TRUE
 GROUP BY c.id_categorie, c.nom, c.description;

-- Utilisateurs sans le hash du mot de passe
CREATE OR REPLACE VIEW v_utilisateurs AS
SELECT id_utilisateur, nom, prenom, email, telephone, role, actif, date_creation
  FROM utilisateurs;

-- Paiements masqués : ni jeton, ni titulaire complet
CREATE OR REPLACE VIEW v_paiements_securises AS
SELECT id_paiement, id_commande, montant, methode, statut, date_paiement,
       CASE WHEN carte_4_derniers IS NULL THEN NULL
            ELSE CONCAT('**** **** **** ', carte_4_derniers) END AS carte_masquee
  FROM paiements;

-- Commandes avec client et suivi de livraison
CREATE OR REPLACE VIEW v_commandes AS
SELECT c.id_commande, c.id_utilisateur,
       CONCAT(u.prenom, ' ', u.nom) AS client,
       DATE_FORMAT(c.date_commande, '%Y-%m-%d %H:%i:%s') AS date_commande, c.statut, c.montant_total,
       l.statut AS statut_livraison, l.transporteur, l.numero_suivi,
       CONCAT(a.rue, ', ', a.code_postal, ' ', a.ville) AS adresse_livraison
  FROM commandes c
  JOIN utilisateurs u     ON u.id_utilisateur = c.id_utilisateur
  JOIN adresses a         ON a.id_adresse     = c.id_adresse_livraison
  LEFT JOIN livraisons l  ON l.id_commande    = c.id_commande;

-- Lignes de commande lisibles : le prix unitaire est CALCULÉ (prix du
-- produit à la date de la commande), il n'est pas stocké dans la ligne
CREATE OR REPLACE VIEW v_details_commandes AS
SELECT d.id_commande, d.id_produit, p.nom AS produit, d.quantite,
       prixALaDate(d.id_produit, c.date_commande) AS prix_unitaire,
       d.quantite * prixALaDate(d.id_produit, c.date_commande) AS sous_total
  FROM details_commandes d
  JOIN commandes c ON c.id_commande = d.id_commande
  JOIN produits  p ON p.id_produit  = d.id_produit;
