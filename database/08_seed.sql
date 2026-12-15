-- =====================================================================
-- 08 - Jeu de données : 10 catégories, 100 produits, comptes de démo,
--      et quelques commandes passées avec les procédures (=> triggers testés)
--
-- Comptes de démonstration (mot de passe en clair pour les tests) :
--   admin@boutique.test      / Admin123!
--   alice.martin@mail.test   / Client123!
--   karim.benali@mail.test   / Client123!
--   sofia.martin@mail.test   / Client123!
-- =====================================================================
USE ecommerce;
SET NAMES utf8mb4;

INSERT INTO categories (id_categorie, nom, description) VALUES
 (1,  'Smartphones & Tablettes', 'Téléphones, tablettes et accessoires mobiles'),
 (2,  'Informatique',            'Ordinateurs portables, périphériques et stockage'),
 (3,  'Image & Son',             'Casques, enceintes, téléviseurs'),
 (4,  'Électroménager',          'Petit et gros électroménager'),
 (5,  'Maison & Déco',           'Mobilier, décoration et linge de maison'),
 (6,  'Mode Homme',              'Vêtements et accessoires pour homme'),
 (7,  'Mode Femme',              'Vêtements et accessoires pour femme'),
 (8,  'Sport & Loisirs',         'Équipement sportif et plein air'),
 (9,  'Beauté & Santé',          'Soins, parfums et bien-être'),
 (10, 'Livres & Jeux',           'Livres, jeux de société et jeux vidéo');

INSERT INTO produits (id_categorie, nom, description, prix, stock) VALUES
 -- 1. Smartphones & Tablettes
 (1, 'Smartphone Nova X 128 Go',      'Écran OLED 6,5", triple capteur photo',         599.00, 35),
 (1, 'Smartphone Nova Lite 64 Go',    'Écran 6,1", batterie 4500 mAh',                 249.00, 60),
 (1, 'Tablette Pad 10 pouces',        'Écran 10,4", 64 Go, Wi-Fi',                     329.00, 25),
 (1, 'Tablette Pad Mini',             'Écran 8", idéale pour la lecture',              199.00, 18),
 (1, 'Coque silicone universelle',    'Protection antichoc, plusieurs coloris',          14.90, 200),
 (1, 'Chargeur rapide USB-C 30 W',    'Compatible charge rapide PD',                     24.90, 150),
 (1, 'Verre trempé 9H',               'Protection d''écran, pose facile',                 9.90, 300),
 (1, 'Batterie externe 20000 mAh',    'Deux ports USB, affichage LED',                   34.90, 80),
 (1, 'Support voiture magnétique',    'Fixation grille d''aération',                     19.90, 7),
 (1, 'Stylet actif tablette',         'Pointe fine, rechargeable',                       39.90, 0),
 -- 2. Informatique
 (2, 'PC portable Studio 15',         'Intel Core i5, 16 Go RAM, SSD 512 Go',          749.00, 20),
 (2, 'PC portable Ultra 14',          'Ryzen 7, 16 Go RAM, SSD 1 To, 1,2 kg',          999.00, 12),
 (2, 'Écran 27" QHD',                 'Dalle IPS 75 Hz, HDMI/DisplayPort',             249.00, 30),
 (2, 'Clavier mécanique',             'Switchs rouges, rétroéclairage RGB',              79.90, 45),
 (2, 'Souris sans fil ergonomique',   'Capteur 4000 DPI, 6 boutons',                     34.90, 90),
 (2, 'SSD externe 1 To',              'USB 3.2, jusqu''à 1050 Mo/s',                     99.90, 40),
 (2, 'Clé USB 128 Go',                'USB 3.0, boîtier métal',                          15.90, 150),
 (2, 'Webcam Full HD',                '1080p, micro intégré',                            49.90, 5),
 (2, 'Hub USB-C 7-en-1',              'HDMI 4K, USB 3.0, lecteur SD',                    39.90, 60),
 (2, 'Imprimante jet d''encre Wi-Fi', 'Impression, copie, numérisation',                 89.00, 15),
 -- 3. Image & Son
 (3, 'Casque Bluetooth réduction de bruit', '30 h d''autonomie, ANC',                  179.00, 40),
 (3, 'Écouteurs sans fil',            'Boîtier de charge, IPX4',                         59.90, 120),
 (3, 'Enceinte portable étanche',     'IP67, 12 h d''autonomie',                         69.90, 55),
 (3, 'Barre de son 2.1',              'Caisson de basses sans fil, 300 W',              199.00, 14),
 (3, 'Téléviseur 50" 4K',             'HDR10, Smart TV',                                449.00, 10),
 (3, 'Téléviseur 65" 4K QLED',        'HDR10+, 120 Hz',                                 899.00, 6),
 (3, 'Platine vinyle',                'Entraînement par courroie, sortie USB',          149.00, 9),
 (3, 'Radio réveil FM',               'Double alarme, port USB',                         29.90, 35),
 (3, 'Micro USB streaming',           'Cardioïde, prise casque',                         69.00, 25),
 (3, 'Câble HDMI 2.1 2 m',            '8K, 48 Gb/s',                                     12.90, 200),
 -- 4. Électroménager
 (4, 'Robot cuiseur multifonction',   '12 programmes, bol 4,5 L',                       299.00, 15),
 (4, 'Machine à café expresso',       'Pompe 15 bars, buse vapeur',                     189.00, 20),
 (4, 'Bouilloire inox 1,7 L',         'Arrêt automatique',                               29.90, 70),
 (4, 'Grille-pain 2 fentes',          '7 niveaux de brunissage',                         24.90, 65),
 (4, 'Aspirateur balai sans fil',     '40 min d''autonomie',                            219.00, 22),
 (4, 'Friteuse sans huile 5 L',       'Écran tactile, 8 programmes',                     99.00, 40),
 (4, 'Micro-ondes 25 L',              '900 W, grill',                                   119.00, 18),
 (4, 'Mixeur plongeant',              '800 W, accessoires inclus',                       39.90, 50),
 (4, 'Fer à repasser vapeur',         '2600 W, semelle céramique',                       44.90, 8),
 (4, 'Robot aspirateur connecté',     'Cartographie laser, application mobile',         349.00, 4),
 -- 5. Maison & Déco
 (5, 'Lampe de bureau LED',           'Variateur, bras articulé',                        34.90, 60),
 (5, 'Coussin velours 45x45',         'Housse déhoussable',                              19.90, 120),
 (5, 'Plaid polaire 130x170',         'Doux et chaud',                                   24.90, 90),
 (5, 'Miroir rond 60 cm',             'Cadre métal noir',                                59.90, 20),
 (5, 'Étagère murale bois',           'Lot de 3, chêne clair',                           39.90, 35),
 (5, 'Parure de lit 240x220',         '100 % coton',                                     49.90, 40),
 (5, 'Bougie parfumée',               'Cire de soja, 40 h',                              14.90, 150),
 (5, 'Horloge murale',                'Mouvement silencieux, 30 cm',                     29.90, 3),
 (5, 'Tapis salon 160x230',           'Poils courts, gris',                              89.00, 12),
 (5, 'Set de 4 verres',               'Verre soufflé',                                   22.90, 80),
 -- 6. Mode Homme
 (6, 'T-shirt coton bio homme',       'Coupe droite, plusieurs couleurs',                19.90, 150),
 (6, 'Jean slim homme',               'Denim stretch',                                   49.90, 70),
 (6, 'Chemise oxford',                'Coton, manches longues',                          39.90, 50),
 (6, 'Pull col rond laine',           'Laine mérinos',                                   59.90, 30),
 (6, 'Veste imperméable',             'Capuche amovible',                                89.90, 25),
 (6, 'Sneakers cuir blanc',           'Semelle caoutchouc',                              79.90, 40),
 (6, 'Ceinture cuir',                 'Boucle métal',                                    29.90, 60),
 (6, 'Montre analogique',             'Bracelet cuir, étanche 50 m',                    119.00, 9),
 (6, 'Sweat à capuche',               'Molleton gratté',                                 44.90, 55),
 (6, 'Bonnet maille',                 'Taille unique',                                   14.90, 0),
 -- 7. Mode Femme
 (7, 'Robe fluide imprimée',          'Viscose, mi-longue',                              49.90, 45),
 (7, 'Jean taille haute',             'Coupe mom',                                       54.90, 60),
 (7, 'Blouse en lin',                 'Manches 3/4',                                     39.90, 40),
 (7, 'Pull oversize',                 'Maille douce',                                    44.90, 35),
 (7, 'Manteau long laine',            'Doublé, boutonnage simple',                      149.00, 15),
 (7, 'Bottines cuir',                 'Talon 5 cm',                                      99.90, 20),
 (7, 'Sac à main cuir',               'Bandoulière réglable',                           129.00, 12),
 (7, 'Foulard soie',                  '90x90 cm',                                        34.90, 50),
 (7, 'Legging sport',                 'Tissu respirant',                                 29.90, 80),
 (7, 'Lunettes de soleil',            'Protection UV400',                                39.90, 6),
 -- 8. Sport & Loisirs
 (8, 'Tapis de yoga',                 'Antidérapant, 6 mm',                              24.90, 90),
 (8, 'Haltères réglables 2x10 kg',    'Disques fonte',                                   69.90, 25),
 (8, 'Vélo d''appartement',           '8 niveaux de résistance',                        299.00, 8),
 (8, 'Ballon de football T5',         'Cousu machine',                                   19.90, 100),
 (8, 'Raquette de tennis',            'Cadre graphite, 280 g',                           89.00, 20),
 (8, 'Gourde isotherme 750 ml',       'Inox double paroi',                               19.90, 150),
 (8, 'Tente 2 places',                'Montage rapide, imperméable',                     79.90, 15),
 (8, 'Sac à dos randonnée 30 L',      'Dos ventilé',                                     49.90, 35),
 (8, 'Corde à sauter',                'Roulements à billes',                              9.90, 120),
 (8, 'Montre GPS sport',              'Cardio poignet, 14 jours d''autonomie',          199.00, 2),
 -- 9. Beauté & Santé
 (9, 'Sèche-cheveux ionique',         '2200 W, diffuseur',                               49.90, 40),
 (9, 'Lisseur céramique',             'Température réglable',                            39.90, 35),
 (9, 'Brosse à dents électrique',     '3 modes, minuteur',                               59.90, 50),
 (9, 'Tondeuse barbe',                '20 hauteurs de coupe',                            44.90, 30),
 (9, 'Crème hydratante visage 50 ml', 'Peaux sensibles',                                 19.90, 100),
 (9, 'Eau de parfum 100 ml',          'Notes boisées',                                   69.00, 25),
 (9, 'Coffret soins corps',           'Gel douche, lait, gommage',                       29.90, 40),
 (9, 'Balance connectée',             'Masse grasse, application',                       39.90, 20),
 (9, 'Tensiomètre poignet',           'Mémoire 2x60 mesures',                            34.90, 7),
 (9, 'Huile essentielle lavande',     'Bio, 10 ml',                                       8.90, 200),
 -- 10. Livres & Jeux
 (10, 'Roman policier poche',         'Best-seller de l''année',                          8.90, 120),
 (10, 'Bande dessinée tome 1',        'Série aventure',                                  14.50, 80),
 (10, 'Livre de cuisine',             '200 recettes du quotidien',                       24.90, 40),
 (10, 'Jeu de société stratégie',     '2 à 4 joueurs, 60 min',                           39.90, 30),
 (10, 'Jeu de cartes familial',       'Dès 7 ans',                                       12.90, 100),
 (10, 'Puzzle 1000 pièces',           'Paysage de montagne',                             17.90, 45),
 (10, 'Manette de jeu sans fil',      'Compatible PC et console',                        59.90, 30),
 (10, 'Jeu vidéo aventure',           'Console nouvelle génération',                     69.90, 25),
 (10, 'Casque gaming',                'Son surround 7.1, micro antibruit',               79.90, 18),
 (10, 'Dictionnaire français',        'Édition 2027',                                    29.90, 3);

-- ---------------------------------------------------------------------
-- Comptes (hash bcrypt générés avec password_hash() en PHP)
-- ---------------------------------------------------------------------
INSERT INTO utilisateurs (id_utilisateur, nom, prenom, email, mot_de_passe_hash, role) VALUES
 (1, 'Admin',  'Boutique', 'admin@boutique.test',    '$2y$12$LMqekYioiZkYHmtUG28aFuIqVcL/eYP9zfejanxKW3IJ6mJty7gZ6', 'admin'),
 (2, 'Martin', 'Alice',    'alice.martin@mail.test', '$2y$12$R3BLl.8yBGU/0u1nmfADQeEvSKGZY2nkqMJfqUnPYb.0rNGAr5Tj.', 'client'),
 (3, 'Benali', 'Karim',    'karim.benali@mail.test', '$2y$12$R3BLl.8yBGU/0u1nmfADQeEvSKGZY2nkqMJfqUnPYb.0rNGAr5Tj.', 'client'),
 (4, 'Martin', 'Sofia',    'sofia.martin@mail.test', '$2y$12$R3BLl.8yBGU/0u1nmfADQeEvSKGZY2nkqMJfqUnPYb.0rNGAr5Tj.', 'client'),
 (5, 'Durand', 'Nadia',    'nadia.durand@mail.test', '$2y$12$R3BLl.8yBGU/0u1nmfADQeEvSKGZY2nkqMJfqUnPYb.0rNGAr5Tj.', 'fournisseur'),
 (6, 'Petit',  'Hugo',     'hugo.petit@mail.test',   '$2y$12$R3BLl.8yBGU/0u1nmfADQeEvSKGZY2nkqMJfqUnPYb.0rNGAr5Tj.', 'fournisseur');

-- Une boutique approuvée (3 produits du catalogue) et une demande en attente
INSERT INTO fournisseurs (id_utilisateur, nom_boutique, justification, statut) VALUES
 (5, 'Atelier Nadia', 'Accessoires fabriqués à Lyon depuis 2022.',            'approuve'),
 (6, 'Hugo Sport',    'Je revends du matériel de sport, avec facture et SAV.', 'en_attente');
UPDATE produits SET id_fournisseur = 5 WHERE id_produit IN (11, 12, 13);

-- Pièces justificatives de démonstration (une image de 1 pixel, pas de vrais documents) :
-- dossier complet pour Nadia ; Hugo n'a déposé que son Kbis, donc sera relancé par e-mail
CALL deposerJustificatif(5, 'kbis',     'kbis_exemple.png',     'image/png', 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
CALL deposerJustificatif(5, 'identite', 'identite_exemple.png', 'image/png', 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
CALL deposerJustificatif(6, 'kbis',     'kbis_exemple.png',     'image/png', 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');

-- ---------------------------------------------------------------------
-- Commandes de démonstration, passées via les procédures
-- (prix payé, stock et total sont gérés par les triggers)
-- ---------------------------------------------------------------------
CALL passerCommande(2, '12 rue de la République', '69002', 'Lyon', '[{"id_produit": 1, "quantite": 1}, {"id_produit": 5, "quantite": 2}]', @c1);
CALL enregistrerPaiement(@c1, 'carte', 'tok_demo_0001', '4242', 'Alice Martin', 2);

CALL passerCommande(3, '48 avenue Jean Jaurès', '69007', 'Lyon', '[{"id_produit": 21, "quantite": 1}, {"id_produit": 71, "quantite": 1}, {"id_produit": 76, "quantite": 3}]', @c2);
CALL enregistrerPaiement(@c2, 'paypal', 'pp_demo_0002', NULL, 'Karim Benali', 3);
CALL expedierCommande(@c2, 'Colissimo', '6A12345678901');   -- commande ET livraison passent à « expediee »

CALL passerCommande(2, '5 place Bellecour', '69002', 'Lyon', '[{"id_produit": 11, "quantite": 1}]', @c3);
CALL annulerCommande(@c3, 2);   -- => le PC est remis en stock par trigger

CALL passerCommande(2, '12 rue de la République', '69002', 'Lyon', '[{"id_produit": 3, "quantite": 1}]', @c4);
CALL enregistrerPaiement(@c4, 'carte', 'tok_demo_0004', '4242', 'Alice Martin', 2);
CALL expedierCommande(@c4, 'Chronopost', 'XY987654321FR');
CALL confirmerLivraison(@c4);
