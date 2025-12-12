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
AFTER INSERT ON AVIS
FOR EACH ROW
BEGIN
    -- CAS INSERT : NEW.idProduit correspond au produit de l'avis inséré
    -- On calcule la moyenne de tous les avis pour ce produit
    UPDATE PRODUIT
    SET noteMoyenne = ROUND((
        SELECT AVG(note)
        FROM AVIS
        WHERE idProduit = NEW.idProduit
    ), 1)
    WHERE idProduit = NEW.idProduit;
END$$

DELIMITER ;


DELIMITER $$

-- Trigger pour mettre à jour la note moyenne après la suppression d'un avis
CREATE TRIGGER t_d_avis_maj_noteMoyenne
AFTER DELETE ON AVIS
FOR EACH ROW
BEGIN
    -- CAS DELETE : OLD.idProduit correspond au produit de l'avis supprimé
    -- On calcule la moyenne de tous les avis restants pour ce produit
    UPDATE PRODUIT
    SET noteMoyenne = ROUND((
        SELECT AVG(note)
        FROM AVIS
        WHERE idProduit = OLD.idProduit
    ), 1)
    WHERE idProduit = OLD.idProduit;
END$$

DELIMITER ;


/* TRIGGER REGROUPEMENT NOUVEAUTE */
DELIMITER $$

CREATE TRIGGER trg_update_nouveaute_6derniers
AFTER INSERT ON PRODUIT
FOR EACH ROW
BEGIN
    DECLARE limit_id BIGINT;

    -- 1️ Déterminer le 6e dernier idProduit
    SELECT idProduit INTO limit_id
    FROM PRODUIT
    ORDER BY idProduit DESC
    LIMIT 1 OFFSET 5;

    -- 2️ Ajouter le nouveau produit s’il fait partie des 6 derniers
    IF NEW.idProduit >= limit_id THEN
        INSERT IGNORE INTO REGROUPEMENT (idProduit, idRegroupement)
        VALUES (NEW.idProduit, 1); -- 1 = regroupement Nouveauté
    END IF;

    -- 3️ Supprimer tous les anciens produits qui ne font PLUS partie des 6 derniers
    DELETE FROM REGROUPEMENT
    WHERE idRegroupement = 1
      AND idProduit < limit_id;

END $$

DELIMITER ;


