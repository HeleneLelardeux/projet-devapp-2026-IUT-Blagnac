--noteMoyenneProduit
UPDATE PRODUIT p
SET noteMoyenne = COALESCE(ROUND((
    SELECT AVG(a.note)
    FROM AVIS a
    WHERE a.idProduit = p.idProduit
), 1), 0.0);


/* TRIGGER NOTE MOYENNE */
-- Par défaut, MySQL exécute chaque commande terminée par un point-virgule ;
-- DELIMITER $$ → dit à MySQL “jusqu’à nouvel ordre, la fin d’une commande est $$, pas ;”.
-- Utile pour triggers, procédures stockées, fonctions qui contiennent plusieurs ;.
-- DELIMITER ; → remet le séparateur normal à la fin.

DELIMITER $$

-- Trigger pour mettre à jour la note moyenne après un INSERT ou UPDATE
CREATE TRIGGER t_iu_avis_maj_noteMoyenne
AFTER INSERT ON Avis
FOR EACH ROW
BEGIN
    -- CAS INSERT : NEW.idProduit correspond au produit de l'avis inséré
    -- On calcule la moyenne de tous les avis pour ce produit
    UPDATE Produit
    SET noteMoyenne = ROUND((
        SELECT AVG(note)
        FROM Avis
        WHERE idProduit = NEW.idProduit
    ), 1)
    WHERE idProduit = NEW.idProduit;
END$$

DELIMITER ;


DELIMITER $$

-- Trigger pour mettre à jour la note moyenne après la suppression d'un avis
CREATE TRIGGER t_d_avis_maj_noteMoyenne
AFTER DELETE ON Avis
FOR EACH ROW
BEGIN
    -- CAS DELETE : OLD.idProduit correspond au produit de l'avis supprimé
    -- On calcule la moyenne de tous les avis restants pour ce produit
    UPDATE Produit
    SET noteMoyenne = ROUND((
        SELECT AVG(note)
        FROM Avis
        WHERE idProduit = OLD.idProduit
    ), 1)
    WHERE idProduit = OLD.idProduit;
END$$

DELIMITER ;


