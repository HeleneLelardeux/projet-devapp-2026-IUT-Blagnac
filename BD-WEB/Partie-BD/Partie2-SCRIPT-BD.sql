--noteMoyenneProduit
UPDATE PRODUIT p
SET noteMoyenne = COALESCE(ROUND((
    SELECT AVG(a.note)
    FROM AVIS a
    WHERE a.idProduit = p.idProduit
), 1), 0.0);
