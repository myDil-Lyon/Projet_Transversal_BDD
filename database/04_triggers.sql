-- =====================================================================
-- 04 - Déclencheurs (3 triggers)
-- =====================================================================
USE ecommerce;
SET NAMES utf8mb4;

DELIMITER $$

-- Avant d'ajouter une ligne : produit en vente, stock suffisant, et recopie
-- du prix du catalogue (le navigateur ne peut donc pas choisir le prix)
CREATE TRIGGER trg_details_before_insert
BEFORE INSERT ON details_commandes
FOR EACH ROW
BEGIN
  DECLARE v_stock INT;
  DECLARE v_prix  DECIMAL(10,2);
  DECLARE v_actif BOOLEAN;
  DECLARE v_msg   VARCHAR(255);

  SELECT stock, prix, actif AND validation = 'valide' INTO v_stock, v_prix, v_actif
    FROM produits
   WHERE id_produit = NEW.id_produit
     FOR UPDATE;       -- verrou : deux clients ne peuvent pas acheter le même dernier article

  IF v_stock IS NULL OR v_actif = FALSE THEN
    SET v_msg = CONCAT('Produit #', NEW.id_produit, ' indisponible');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
  END IF;

  IF NEW.quantite > v_stock THEN
    SET v_msg = CONCAT('Stock insuffisant pour le produit #', NEW.id_produit,
                       ' (demandé : ', NEW.quantite, ', disponible : ', v_stock, ')');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
  END IF;

  SET NEW.prix_unitaire = v_prix;
END$$

-- Après l'ajout d'une ligne : mise à jour du stock (demandé par le sujet)
-- et du montant de la commande
CREATE TRIGGER trg_details_after_insert
AFTER INSERT ON details_commandes
FOR EACH ROW
BEGIN
  UPDATE produits SET stock = stock - NEW.quantite
   WHERE id_produit = NEW.id_produit;

  UPDATE commandes SET montant_total = totalCommande(NEW.id_commande)
   WHERE id_commande = NEW.id_commande;
END$$

-- Annulation : les produits reviennent en stock, le paiement est remboursé
CREATE TRIGGER trg_commandes_after_update
AFTER UPDATE ON commandes
FOR EACH ROW
BEGIN
  IF NEW.statut = 'annulee' AND OLD.statut <> 'annulee' THEN
    UPDATE produits p
      JOIN details_commandes d ON d.id_produit = p.id_produit
       SET p.stock = p.stock + d.quantite
     WHERE d.id_commande = NEW.id_commande;

    UPDATE paiements SET statut = 'rembourse'
     WHERE id_commande = NEW.id_commande;
  END IF;
END$$

DELIMITER ;
