-- =====================================================================
-- 04 - Déclencheurs (triggers)
--
--  details_commandes  BEFORE INSERT : commande modifiable, produit actif, stock suffisant
--  details_commandes  AFTER  INSERT : MAJ du stock (demandé) + MAJ du total
--  commandes          BEFORE UPDATE : transitions de statut autorisées
--  commandes          AFTER  UPDATE : annulation => remise en stock + remboursement
--  produits           AFTER  UPDATE : historique unique (stock et prix)
--  produits           BEFORE DELETE : interdit si le produit a déjà été commandé
--  avis               BEFORE INSERT : avis seulement sur un produit reçu
-- =====================================================================
USE ecommerce;
SET NAMES utf8mb4;

DELIMITER $$

-- ---------------------------------------------------------------------
-- Avant l'ajout d'une ligne : commande encore modifiable, produit actif,
-- stock suffisant. Le prix n'est pas recopié : il reste dans PRODUIT.
-- ---------------------------------------------------------------------
CREATE TRIGGER trg_details_before_insert
BEFORE INSERT ON details_commandes
FOR EACH ROW
BEGIN
  DECLARE v_stock  INT;
  DECLARE v_actif  BOOLEAN;
  DECLARE v_statut VARCHAR(20);
  DECLARE v_msg    VARCHAR(255);

  SELECT statut INTO v_statut FROM commandes WHERE id_commande = NEW.id_commande;
  IF v_statut <> 'en_attente' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La commande n''est plus modifiable';
  END IF;

  SELECT stock, actif INTO v_stock, v_actif
    FROM produits
   WHERE id_produit = NEW.id_produit
     FOR UPDATE;                         -- verrou : évite la survente en cas d'achats simultanés

  IF v_stock IS NULL OR v_actif = FALSE THEN
    SET v_msg = CONCAT('Produit #', NEW.id_produit, ' indisponible');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
  END IF;

  IF NEW.quantite > v_stock THEN
    SET v_msg = CONCAT('Stock insuffisant pour le produit #', NEW.id_produit,
                       ' (demandé : ', NEW.quantite, ', disponible : ', v_stock, ')');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
  END IF;
END$$

-- ---------------------------------------------------------------------
-- Après l'ajout d'une ligne : décrémente le stock (trigger demandé par
-- le sujet) et recalcule le montant de la commande.
-- ---------------------------------------------------------------------
CREATE TRIGGER trg_details_after_insert
AFTER INSERT ON details_commandes
FOR EACH ROW
BEGIN
  UPDATE produits
     SET stock = stock - NEW.quantite
   WHERE id_produit = NEW.id_produit;

  UPDATE commandes
     SET montant_total = totalCommande(NEW.id_commande)
   WHERE id_commande = NEW.id_commande;
END$$

-- ---------------------------------------------------------------------
-- Cycle de vie d'une commande :
--   en_attente -> payee -> expediee -> livree
--   annulation possible seulement depuis en_attente ou payee
-- ---------------------------------------------------------------------
CREATE TRIGGER trg_commandes_before_update
BEFORE UPDATE ON commandes
FOR EACH ROW
BEGIN
  DECLARE v_msg VARCHAR(255);

  IF NEW.statut <> OLD.statut THEN
    IF OLD.statut IN ('annulee', 'livree') THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Une commande annulée ou livrée ne peut plus changer de statut';
    END IF;

    IF NEW.statut = 'annulee' AND OLD.statut NOT IN ('en_attente', 'payee') THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Une commande expédiée ne peut plus être annulée';
    END IF;

    -- toute autre transition doit suivre le cycle en_attente → payee → expediee → livree
    IF NOT ( (OLD.statut = 'en_attente' AND NEW.statut IN ('payee', 'annulee'))
          OR (OLD.statut = 'payee'      AND NEW.statut IN ('expediee', 'annulee'))
          OR (OLD.statut = 'expediee'   AND NEW.statut = 'livree') ) THEN
      SET v_msg = CONCAT('Transition de statut interdite : ', OLD.statut, ' → ', NEW.statut);
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
  END IF;
END$$

-- ---------------------------------------------------------------------
-- Annulation : remet les produits en stock et rembourse le paiement
-- ---------------------------------------------------------------------
CREATE TRIGGER trg_commandes_after_update
AFTER UPDATE ON commandes
FOR EACH ROW
BEGIN
  IF NEW.statut = 'annulee' AND OLD.statut <> 'annulee' THEN
    SET @motif_stock = CONCAT('Annulation commande #', NEW.id_commande);

    UPDATE produits p
      JOIN details_commandes d ON d.id_produit = p.id_produit
       SET p.stock = p.stock + d.quantite
     WHERE d.id_commande = NEW.id_commande;

    UPDATE paiements
       SET statut = 'rembourse'
     WHERE id_commande = NEW.id_commande
       AND statut = 'accepte';

    SET @motif_stock = NULL;
  END IF;
END$$

-- ---------------------------------------------------------------------
-- Traçabilité : chaque changement de stock ou de prix est enregistré dans
-- la table unique historique_produits. Le motif d'un mouvement de stock
-- vient de la variable de session @motif_stock, positionnée par les
-- procédures et triggers ci-dessus.
-- ---------------------------------------------------------------------
CREATE TRIGGER trg_produits_after_update
AFTER UPDATE ON produits
FOR EACH ROW
BEGIN
  IF NEW.stock <> OLD.stock THEN
    INSERT INTO historique_produits (id_produit, type_modification, ancienne_valeur, nouvelle_valeur, motif)
    VALUES (NEW.id_produit, 'stock', OLD.stock, NEW.stock, COALESCE(@motif_stock, 'Ajustement manuel'));
  END IF;

  IF NEW.prix <> OLD.prix THEN
    INSERT INTO historique_produits (id_produit, type_modification, ancienne_valeur, nouvelle_valeur, motif)
    VALUES (NEW.id_produit, 'prix', OLD.prix, NEW.prix, 'Changement de prix');
  END IF;
END$$

-- ---------------------------------------------------------------------
-- Un produit déjà commandé ne doit pas être supprimé (on le désactive)
-- ---------------------------------------------------------------------
CREATE TRIGGER trg_produits_before_delete
BEFORE DELETE ON produits
FOR EACH ROW
BEGIN
  IF EXISTS (SELECT 1 FROM details_commandes WHERE id_produit = OLD.id_produit) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Produit déjà commandé : désactivez-le (actif = FALSE) au lieu de le supprimer';
  END IF;
END$$

-- ---------------------------------------------------------------------
-- Un client ne peut donner un avis que sur un produit qu'il a reçu
-- (commande livrée qui contient ce produit)
-- ---------------------------------------------------------------------
CREATE TRIGGER trg_avis_before_insert
BEFORE INSERT ON avis
FOR EACH ROW
BEGIN
  IF NOT EXISTS (SELECT 1
                   FROM commandes c
                   JOIN details_commandes d ON d.id_commande = c.id_commande
                  WHERE c.id_utilisateur = NEW.id_utilisateur
                    AND d.id_produit     = NEW.id_produit
                    AND c.statut         = 'livree') THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Vous ne pouvez donner un avis que sur un produit que vous avez reçu';
  END IF;
END$$

DELIMITER ;
