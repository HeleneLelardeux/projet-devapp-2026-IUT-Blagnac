<?php

session_start();
// Assurez-vous que ce chemin est correct
include 'include/connect.inc.php';

// Rediriger les administrateurs vers la connexion
if (isset($_SESSION['acces']) && $_SESSION['acces'] === 'oui' && isset($_SESSION['role']) && $_SESSION['role'] === 'administrateur') {
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Accès refusé. Veuillez vous connecter en tant qu'acheteur."));
    exit();
}

// Initialisation connexion utilisateur et commande courante
$idClient = null;
if (isset($_SESSION['nom'])) {
    $sqlClient = "SELECT idClient FROM CLIENT c INNER JOIN UTILISATEUR u ON c.idUser = u.idUser WHERE u.emailUser = :emailUser";
    $stmtClient = $conn->prepare($sqlClient);
    $stmtClient->execute([':emailUser' => $_SESSION['nom']]);
    $client = $stmtClient->fetch(PDO::FETCH_ASSOC);
    if ($client) $idClient = $client['idClient'];
}
$idCommande = null;
$utilisateurConnecte = ($idClient !== null);
if ($utilisateurConnecte) {
    $sqlCommande = "SELECT idCommande FROM COMMANDE WHERE idClient = :idClient AND statutCommande = 'A payé' ORDER BY idCommande DESC LIMIT 1";
    $stmtCommande = $conn->prepare($sqlCommande);
    $stmtCommande->execute([':idClient' => $idClient]);
    $commande = $stmtCommande->fetch(PDO::FETCH_ASSOC);
    if ($commande) {
        $idCommande = $commande['idCommande'];
    }
}

// Synchroniser le panier avec la BD si l'utilisateur est connecté et que le panier est vide
if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = array();
}

// Si le panier est vide et que l'utilisateur a une commande "A payé", charger les articles depuis la BD
if (empty($_SESSION['panier']) && $utilisateurConnecte && $idCommande) {
    try {
        $sqlLignes = "SELECT lc.idProduit, lc.quantite, lc.prixUnitaire, p.libelleProduit, p.photoProduit, p.idCategorie FROM LIGNE_COMMANDE lc INNER JOIN PRODUIT p ON lc.idProduit = p.idProduit WHERE lc.idCommande = :idCommande";
        $stmtLignes = $conn->prepare($sqlLignes);
        $stmtLignes->execute([':idCommande' => $idCommande]);
        $lignes = $stmtLignes->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($lignes as $ligne) {
            $idProduit = $ligne['idProduit'];
            // Déterminer la variante basée sur le prix (pour les Potions & Élixirs)
            $variant = 'standard';
            try {
                $sqlCat = "SELECT c2.libelleCate AS racine FROM CATEGORIE c1 LEFT JOIN CATEGORIE c2 ON c1.idCategorieParent = c2.idCategorie WHERE c1.idCategorie = :idCategorie";
                $stmtCat = $conn->prepare($sqlCat);
                $stmtCat->execute([':idCategorie' => $ligne['idCategorie']]);
                $rowCat = $stmtCat->fetch(PDO::FETCH_ASSOC);
                $categorieRacine = $rowCat && $rowCat['racine'] ? $rowCat['racine'] : '';
                
                if (!$categorieRacine) {
                    $sqlCat2 = "SELECT libelleCate FROM CATEGORIE WHERE idCategorie = :idCategorie";
                    $stmtCat2 = $conn->prepare($sqlCat2);
                    $stmtCat2->execute([':idCategorie' => $ligne['idCategorie']]);
                    $rowCat2 = $stmtCat2->fetch(PDO::FETCH_ASSOC);
                    $categorieRacine = $rowCat2 ? $rowCat2['libelleCate'] : '';
                }
                
                if ($categorieRacine === 'Potions & Élixirs') {
                    // Récupérer le prix de base pour déterminer la variante
                    $sqlPrixBase = "SELECT prixProduit FROM PRODUIT WHERE idProduit = :idProduit";
                    $stmtPrixBase = $conn->prepare($sqlPrixBase);
                    $stmtPrixBase->execute([':idProduit' => $idProduit]);
                    $rowPrixBase = $stmtPrixBase->fetch(PDO::FETCH_ASSOC);
                    $prixBase = $rowPrixBase ? $rowPrixBase['prixProduit'] : 0;
                    
                    $prixDeluxe = round($prixBase * 1.20, 2);
                    $prixPremium = round($prixBase * 1.10, 2);
                    
                    if (abs($ligne['prixUnitaire'] - $prixDeluxe) < 0.01) {
                        $variant = 'deluxe';
                    } elseif (abs($ligne['prixUnitaire'] - $prixPremium) < 0.01) {
                        $variant = 'premium';
                    }
                }
            } catch (PDOException $e) {}
            
            $panierKey = $idProduit . '|' . $variant;
            $_SESSION['panier'][$panierKey] = [
                'idProduit' => $idProduit,
                'quantite' => $ligne['quantite'],
                'libelleProduit' => $ligne['libelleProduit'],
                'prixProduit' => $ligne['prixUnitaire'],
                'photoProduit' => $ligne['photoProduit'],
                'variant' => $variant
            ];
        }
    } catch (PDOException $e) {}
}

// Gestion du bouton "Vider le panier"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vider_panier'])) {
    // Suppression des lignes de commande en base
    if (isset($_SESSION['nom'])) {
        // Récupérer l'id du client connecté
        $sqlClient = "SELECT idClient FROM CLIENT c INNER JOIN UTILISATEUR u ON c.idUser = u.idUser WHERE u.emailUser = :emailUser";
        $stmtClient = $conn->prepare($sqlClient);
        $stmtClient->execute([':emailUser' => $_SESSION['nom']]);
        $client = $stmtClient->fetch(PDO::FETCH_ASSOC);
        if ($client) {
            $idClient = $client['idClient'];
            // Récupérer la commande "A payé" du client
            $sqlCommande = "SELECT idCommande FROM COMMANDE WHERE idClient = :idClient AND statutCommande = 'A payé' ORDER BY idCommande DESC LIMIT 1";
            $stmtCommande = $conn->prepare($sqlCommande);
            $stmtCommande->execute([':idClient' => $idClient]);
            $commande = $stmtCommande->fetch(PDO::FETCH_ASSOC);
            if ($commande) {
                $idCommande = $commande['idCommande'];
                // Supprimer toutes les lignes de commande liées à cette commande
                $sqlDeleteLignes = "DELETE FROM LIGNE_COMMANDE WHERE idCommande = :idCommande";
                $stmtDeleteLignes = $conn->prepare($sqlDeleteLignes);
                $stmtDeleteLignes->execute([':idCommande' => $idCommande]);
                // Supprimer la commande elle-même
                $sqlDeleteCommande = "DELETE FROM COMMANDE WHERE idCommande = :idCommande";
                $stmtDeleteCommande = $conn->prepare($sqlDeleteCommande);
                $stmtDeleteCommande->execute([':idCommande' => $idCommande]);
            }
        }
    }
    $_SESSION['panier'] = array();
    header('Location: Panier.php');
    exit;
}

// Gestion suppression d'un pack
if (isset($_POST['action']) && $_POST['action'] === 'supprimer_pack' && isset($_POST['packKey'])) {
    $packKey = $_POST['packKey'];
    if (isset($_SESSION['panier'][$packKey])) {
        $pack = $_SESSION['panier'][$packKey];
        unset($_SESSION['panier'][$packKey]);
        // Suppression en base si connecté
        if (isset($utilisateurConnecte) && $utilisateurConnecte && isset($idCommande) && $idCommande && isset($pack['idProduitParent']) && isset($pack['idProduitEnfant'])) {
            // Supprimer les deux lignes de commande associées au pack (même commande, idProduitParent et idProduitEnfant, prixUnitaire remisé)
            // Prix remisé -5%
            $prixParent = 0;
            $prixEnfant = 0;
            try {
                $sqlPrixParent = "SELECT prixProduit FROM PRODUIT WHERE idProduit = :idProduit";
                $stmtPrixParent = $conn->prepare($sqlPrixParent);
                $stmtPrixParent->bindParam(':idProduit', $pack['idProduitParent'], PDO::PARAM_INT);
                $stmtPrixParent->execute();
                if ($rowPrixParent = $stmtPrixParent->fetch(PDO::FETCH_ASSOC)) {
                    $prixParent = round($rowPrixParent['prixProduit'] * 0.95, 2);
                }
                $sqlPrixEnfant = "SELECT prixProduit FROM PRODUIT WHERE idProduit = :idProduit";
                $stmtPrixEnfant = $conn->prepare($sqlPrixEnfant);
                $stmtPrixEnfant->bindParam(':idProduit', $pack['idProduitEnfant'], PDO::PARAM_INT);
                $stmtPrixEnfant->execute();
                if ($rowPrixEnfant = $stmtPrixEnfant->fetch(PDO::FETCH_ASSOC)) {
                    $prixEnfant = round($rowPrixEnfant['prixProduit'] * 0.95, 2);
                }
            } catch (PDOException $e) {}
            // Supprimer les lignes de commande
            $sqlDeleteParent = "DELETE FROM LIGNE_COMMANDE WHERE idCommande = :idCommande AND idProduit = :idProduit AND prixUnitaire = :prixUnitaire";
            $conn->prepare($sqlDeleteParent)->execute([
                ':idCommande' => $idCommande,
                ':idProduit' => $pack['idProduitParent'],
                ':prixUnitaire' => $prixParent
            ]);
            $sqlDeleteEnfant = "DELETE FROM LIGNE_COMMANDE WHERE idCommande = :idCommande AND idProduit = :idProduit AND prixUnitaire = :prixUnitaire";
            $conn->prepare($sqlDeleteEnfant)->execute([
                ':idCommande' => $idCommande,
                ':idProduit' => $pack['idProduitEnfant'],
                ':prixUnitaire' => $prixEnfant
            ]);
        }
    }
    // Après suppression du pack, vérifier si la commande est vide et la supprimer si besoin
    if (isset($utilisateurConnecte) && $utilisateurConnecte && isset($idCommande) && $idCommande) {
        $sqlCheckLignes = "SELECT COUNT(*) AS nb FROM LIGNE_COMMANDE WHERE idCommande = :idCommande";
        $stmtCheckLignes = $conn->prepare($sqlCheckLignes);
        $stmtCheckLignes->execute([':idCommande' => $idCommande]);
        $rowCheck = $stmtCheckLignes->fetch(PDO::FETCH_ASSOC);
        if ($rowCheck && intval($rowCheck['nb']) === 0) {
            $sqlDeleteCommande = "DELETE FROM COMMANDE WHERE idCommande = :idCommande";
            $stmtDeleteCommande = $conn->prepare($sqlDeleteCommande);
            $stmtDeleteCommande->execute([':idCommande' => $idCommande]);
        }
    }
    header('Location: Panier.php');
    exit;
}

// Gestion modification quantité d'un pack
if (isset($_POST['action']) && $_POST['action'] === 'modifier_quantite_pack' && isset($_POST['packKey'])) {
    $packKey = $_POST['packKey'];
    $nouvelleQuantite = isset($_POST['quantite']) ? intval($_POST['quantite']) : 1;
    if (isset($_SESSION['panier'][$packKey])) {
        if ($nouvelleQuantite > 0) {
            $_SESSION['panier'][$packKey]['quantite'] = $nouvelleQuantite;
        } else {
            unset($_SESSION['panier'][$packKey]);
        }
        // Mise à jour en base si connecté
        if (isset($utilisateurConnecte) && $utilisateurConnecte && isset($idCommande) && $idCommande && isset($_SESSION['panier'][$packKey]['idProduitParent']) && isset($_SESSION['panier'][$packKey]['idProduitEnfant'])) {
            // On veut la quantité totale de chaque produit (parent et enfant) dans tous les packs du panier
            $idProduitParent = $_SESSION['panier'][$packKey]['idProduitParent'];
            $idProduitEnfant = $_SESSION['panier'][$packKey]['idProduitEnfant'];
            // Prix remisé -5%
            $prixParent = 0;
            $prixEnfant = 0;
            try {
                $sqlPrixParent = "SELECT prixProduit FROM PRODUIT WHERE idProduit = :idProduit";
                $stmtPrixParent = $conn->prepare($sqlPrixParent);
                $stmtPrixParent->bindParam(':idProduit', $idProduitParent, PDO::PARAM_INT);
                $stmtPrixParent->execute();
                if ($rowPrixParent = $stmtPrixParent->fetch(PDO::FETCH_ASSOC)) {
                    $prixParent = round($rowPrixParent['prixProduit'] * 0.95, 2);
                }
                $sqlPrixEnfant = "SELECT prixProduit FROM PRODUIT WHERE idProduit = :idProduit";
                $stmtPrixEnfant = $conn->prepare($sqlPrixEnfant);
                $stmtPrixEnfant->bindParam(':idProduit', $idProduitEnfant, PDO::PARAM_INT);
                $stmtPrixEnfant->execute();
                if ($rowPrixEnfant = $stmtPrixEnfant->fetch(PDO::FETCH_ASSOC)) {
                    $prixEnfant = round($rowPrixEnfant['prixProduit'] * 0.95, 2);
                }
            } catch (PDOException $e) {}
            // Calculer la quantité totale de chaque produit dans tous les packs du panier
            $quantiteTotaleParent = 0;
            $quantiteTotaleEnfant = 0;
            foreach ($_SESSION['panier'] as $item) {
                if (isset($item['idProduitParent']) && $item['idProduitParent'] == $idProduitParent) {
                    $quantiteTotaleParent += $item['quantite'];
                }
                if (isset($item['idProduitEnfant']) && $item['idProduitEnfant'] == $idProduitParent) {
                    $quantiteTotaleParent += $item['quantite'];
                }
                if (isset($item['idProduitParent']) && $item['idProduitParent'] == $idProduitEnfant) {
                    $quantiteTotaleEnfant += $item['quantite'];
                }
                if (isset($item['idProduitEnfant']) && $item['idProduitEnfant'] == $idProduitEnfant) {
                    $quantiteTotaleEnfant += $item['quantite'];
                }
            }
            // Mettre à jour la ligne de commande pour le parent
            if ($quantiteTotaleParent > 0) {
                $sqlUpdateParent = "UPDATE LIGNE_COMMANDE SET quantite = :quantite, sousTotal = :sousTotal WHERE idCommande = :idCommande AND idProduit = :idProduit AND prixUnitaire = :prixUnitaire";
                $conn->prepare($sqlUpdateParent)->execute([
                    ':quantite' => $quantiteTotaleParent,
                    ':sousTotal' => $prixParent * $quantiteTotaleParent,
                    ':idCommande' => $idCommande,
                    ':idProduit' => $idProduitParent,
                    ':prixUnitaire' => $prixParent
                ]);
            } else {
                $sqlDeleteParent = "DELETE FROM LIGNE_COMMANDE WHERE idCommande = :idCommande AND idProduit = :idProduit AND prixUnitaire = :prixUnitaire";
                $conn->prepare($sqlDeleteParent)->execute([
                    ':idCommande' => $idCommande,
                    ':idProduit' => $idProduitParent,
                    ':prixUnitaire' => $prixParent
                ]);
            }
            // Mettre à jour la ligne de commande pour l'enfant
            if ($quantiteTotaleEnfant > 0) {
                $sqlUpdateEnfant = "UPDATE LIGNE_COMMANDE SET quantite = :quantite, sousTotal = :sousTotal WHERE idCommande = :idCommande AND idProduit = :idProduit AND prixUnitaire = :prixUnitaire";
                $conn->prepare($sqlUpdateEnfant)->execute([
                    ':quantite' => $quantiteTotaleEnfant,
                    ':sousTotal' => $prixEnfant * $quantiteTotaleEnfant,
                    ':idCommande' => $idCommande,
                    ':idProduit' => $idProduitEnfant,
                    ':prixUnitaire' => $prixEnfant
                ]);
            } else {
                $sqlDeleteEnfant = "DELETE FROM LIGNE_COMMANDE WHERE idCommande = :idCommande AND idProduit = :idProduit AND prixUnitaire = :prixUnitaire";
                $conn->prepare($sqlDeleteEnfant)->execute([
                    ':idCommande' => $idCommande,
                    ':idProduit' => $idProduitEnfant,
                    ':prixUnitaire' => $prixEnfant
                ]);
            }
            // Après suppression éventuelle, vérifier si la commande est vide et la supprimer si besoin
            $sqlCheckLignes = "SELECT COUNT(*) AS nb FROM LIGNE_COMMANDE WHERE idCommande = :idCommande";
            $stmtCheckLignes = $conn->prepare($sqlCheckLignes);
            $stmtCheckLignes->execute([':idCommande' => $idCommande]);
            $rowCheck = $stmtCheckLignes->fetch(PDO::FETCH_ASSOC);
            if ($rowCheck && intval($rowCheck['nb']) === 0) {
                $sqlDeleteCommande = "DELETE FROM COMMANDE WHERE idCommande = :idCommande";
                $stmtDeleteCommande = $conn->prepare($sqlDeleteCommande);
                $stmtDeleteCommande->execute([':idCommande' => $idCommande]);
            }
        }
    }
    header('Location: Panier.php');
    exit;
}


// Synchronisation panier <-> base de données
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    // Gestion spéciale pour l'ajout d'un pack
    if ($action === 'ajouter_pack') {
        $idProduitParent = isset($_POST['idProduitParent']) ? intval($_POST['idProduitParent']) : 0;
        $idProduitEnfant = isset($_POST['idProduitEnfant']) ? intval($_POST['idProduitEnfant']) : 0;
        $nomPack = isset($_POST['nomPack']) ? $_POST['nomPack'] : '';
        $prixPack = isset($_POST['prixPack']) ? floatval($_POST['prixPack']) : 0;
        $quantite = isset($_POST['quantite']) ? intval($_POST['quantite']) : 1;
        // On utilise une clé spéciale pour le pack
        $panierKey = 'pack_' . $idProduitParent . '_' . $idProduitEnfant;
        $_SESSION['panier'][$panierKey] = [
            'idProduitParent' => $idProduitParent,
            'idProduitEnfant' => $idProduitEnfant,
            'libelleProduit' => $nomPack,
            'prixProduit' => $prixPack,
            'quantite' => $quantite,
            'photoParent' => '', // Optionnel : à améliorer si besoin
            'photoEnfant' => '',
            'variant' => ''
        ];
        // Récupérer les images des deux produits du pack
        $photoParent = '';
        $photoEnfant = '';
        try {
            $sqlPhotoParent = "SELECT photoProduit FROM PRODUIT WHERE idProduit = :idProduit";
            $stmtPhotoParent = $conn->prepare($sqlPhotoParent);
            $stmtPhotoParent->bindParam(':idProduit', $idProduitParent, PDO::PARAM_INT);
            $stmtPhotoParent->execute();
            $photoParent = $stmtPhotoParent->fetchColumn();
            $sqlPhotoEnfant = "SELECT photoProduit FROM PRODUIT WHERE idProduit = :idProduit";
            $stmtPhotoEnfant = $conn->prepare($sqlPhotoEnfant);
            $stmtPhotoEnfant->bindParam(':idProduit', $idProduitEnfant, PDO::PARAM_INT);
            $stmtPhotoEnfant->execute();
            $photoEnfant = $stmtPhotoEnfant->fetchColumn();
        } catch (PDOException $e) {}
        $_SESSION['panier'][$panierKey] = [
            'idProduitParent' => $idProduitParent,
            'idProduitEnfant' => $idProduitEnfant,
            'libelleProduit' => $nomPack,
            'prixProduit' => $prixPack,
            'quantite' => $quantite,
            'photoParent' => $photoParent,
            'photoEnfant' => $photoEnfant,
            'variant' => ''
        ];

        // Synchronisation avec la base si connecté
        $idClient = null;
        if (isset($_SESSION['nom'])) {
            $sqlClient = "SELECT idClient FROM CLIENT c INNER JOIN UTILISATEUR u ON c.idUser = u.idUser WHERE u.emailUser = :emailUser";
            $stmtClient = $conn->prepare($sqlClient);
            $stmtClient->execute([':emailUser' => $_SESSION['nom']]);
            $client = $stmtClient->fetch(PDO::FETCH_ASSOC);
            if ($client) $idClient = $client['idClient'];
        }
        $idCommande = null;
        $utilisateurConnecte = ($idClient !== null);
        if ($utilisateurConnecte) {
            $sqlCommande = "SELECT idCommande FROM COMMANDE WHERE idClient = :idClient AND statutCommande = 'A payé' ORDER BY idCommande DESC LIMIT 1";
            $stmtCommande = $conn->prepare($sqlCommande);
            $stmtCommande->execute([':idClient' => $idClient]);
            $commande = $stmtCommande->fetch(PDO::FETCH_ASSOC);
            if ($commande) {
                $idCommande = $commande['idCommande'];
            } else {
                // Générer le prochain idCommande
                $sqlMaxCommande = "SELECT MAX(idCommande) as maxId FROM COMMANDE";
                $stmtMaxCommande = $conn->prepare($sqlMaxCommande);
                $stmtMaxCommande->execute();
                $rowMaxCommande = $stmtMaxCommande->fetch(PDO::FETCH_ASSOC);
                $newIdCommande = ($rowMaxCommande && $rowMaxCommande['maxId']) ? $rowMaxCommande['maxId'] + 1 : 1;
                // Créer la commande avec idCommande explicite
                $sqlInsertCommande = "INSERT INTO COMMANDE (idCommande, dateCommande, statutCommande, modeLivraison, montantHT, montantTVA, montantTotal, tauxTVA, idClient) VALUES (:idCommande, NOW(), 'A payé', :modeLivraison, :montantHT, :montantTVA, :montantTotal, :tauxTVA, :idClient)";
                $stmtInsertCommande = $conn->prepare($sqlInsertCommande);
                $stmtInsertCommande->execute([
                    ':idCommande' => $newIdCommande,
                    ':modeLivraison' => 'Domicile',
                    ':montantHT' => 0,
                    ':montantTVA' => 0,
                    ':montantTotal' => 0,
                    ':tauxTVA' => 0.20,
                    ':idClient' => $idClient
                ]);
                $idCommande = $newIdCommande;
            }
            // Récupérer le prix unitaire réel de chaque produit et appliquer -5%
            $prixParent = 0;
            $prixEnfant = 0;
            try {
                $sqlPrixParent = "SELECT prixProduit FROM PRODUIT WHERE idProduit = :idProduit";
                $stmtPrixParent = $conn->prepare($sqlPrixParent);
                $stmtPrixParent->bindParam(':idProduit', $idProduitParent, PDO::PARAM_INT);
                $stmtPrixParent->execute();
                if ($rowPrixParent = $stmtPrixParent->fetch(PDO::FETCH_ASSOC)) {
                    $prixParent = round($rowPrixParent['prixProduit'] * 0.95, 2);
                }
                $sqlPrixEnfant = "SELECT prixProduit FROM PRODUIT WHERE idProduit = :idProduit";
                $stmtPrixEnfant = $conn->prepare($sqlPrixEnfant);
                $stmtPrixEnfant->bindParam(':idProduit', $idProduitEnfant, PDO::PARAM_INT);
                $stmtPrixEnfant->execute();
                if ($rowPrixEnfant = $stmtPrixEnfant->fetch(PDO::FETCH_ASSOC)) {
                    $prixEnfant = round($rowPrixEnfant['prixProduit'] * 0.95, 2);
                }
            } catch (PDOException $e) {}
            // Pour chaque produit du pack (parent et enfant), fusionner la ligne si elle existe déjà dans la commande
            $produitsPack = [
                [
                    'idProduit' => $idProduitParent,
                    'prixUnitaire' => $prixParent,
                    'quantite' => $quantite
                ],
                [
                    'idProduit' => $idProduitEnfant,
                    'prixUnitaire' => $prixEnfant,
                    'quantite' => $quantite
                ]
            ];
            foreach ($produitsPack as $prod) {
                // Chercher si une ligne existe déjà pour ce produit/prix dans la commande
                $sqlLigne = "SELECT idLigneCommande, quantite FROM LIGNE_COMMANDE WHERE idCommande = :idCommande AND idProduit = :idProduit AND prixUnitaire = :prixUnitaire";
                $stmtLigne = $conn->prepare($sqlLigne);
                $stmtLigne->execute([
                    ':idCommande' => $idCommande,
                    ':idProduit' => $prod['idProduit'],
                    ':prixUnitaire' => $prod['prixUnitaire']
                ]);
                $ligne = $stmtLigne->fetch(PDO::FETCH_ASSOC);
                if ($ligne) {
                    // Mettre à jour la quantité et le sousTotal
                    $nouvelleQuantite = $ligne['quantite'] + $prod['quantite'];
                    $nouveauSousTotal = $prod['prixUnitaire'] * $nouvelleQuantite;
                    $sqlUpdate = "UPDATE LIGNE_COMMANDE SET quantite = :quantite, sousTotal = :sousTotal WHERE idLigneCommande = :idLigneCommande";
                    $conn->prepare($sqlUpdate)->execute([
                        ':quantite' => $nouvelleQuantite,
                        ':sousTotal' => $nouveauSousTotal,
                        ':idLigneCommande' => $ligne['idLigneCommande']
                    ]);
                } else {
                    // Insérer une nouvelle ligne
                    $sqlMax = "SELECT MAX(idLigneCommande) AS maxId FROM LIGNE_COMMANDE";
                    $stmtMax = $conn->query($sqlMax);
                    $rowMax = $stmtMax->fetch(PDO::FETCH_ASSOC);
                    $nextId = ($rowMax && $rowMax['maxId']) ? $rowMax['maxId'] + 1 : 1;
                    $sqlInsert = "INSERT INTO LIGNE_COMMANDE (idLigneCommande, idCommande, idProduit, quantite, prixUnitaire, sousTotal) VALUES (:idLigneCommande, :idCommande, :idProduit, :quantite, :prixUnitaire, :sousTotal)";
                    $conn->prepare($sqlInsert)->execute([
                        ':idLigneCommande' => $nextId,
                        ':idCommande' => $idCommande,
                        ':idProduit' => $prod['idProduit'],
                        ':quantite' => $prod['quantite'],
                        ':prixUnitaire' => $prod['prixUnitaire'],
                        ':sousTotal' => $prod['prixUnitaire'] * $prod['quantite']
                    ]);
                }
            }
        }
        header('Location: Panier.php');
        exit;
    }
    $idProduit = isset($_POST['idProduit']) ? intval($_POST['idProduit']) : 0;
    $variant = isset($_POST['variant']) ? $_POST['variant'] : 'standard';
    $quantite = isset($_POST['quantite']) ? intval($_POST['quantite']) : 1;
    $panierKey = $idProduit . '|' . $variant;

    // Récupérer l'id du client connecté
    $idClient = null;
    if (isset($_SESSION['nom'])) {
        $sqlClient = "SELECT idClient FROM CLIENT c INNER JOIN UTILISATEUR u ON c.idUser = u.idUser WHERE u.emailUser = :emailUser";
        $stmtClient = $conn->prepare($sqlClient);
        $stmtClient->execute([':emailUser' => $_SESSION['nom']]);
        $client = $stmtClient->fetch(PDO::FETCH_ASSOC);
        if ($client) $idClient = $client['idClient'];
    }

    // Récupérer ou créer la commande "A payé" pour ce client uniquement si connecté
    $idCommande = null;
    $utilisateurConnecte = ($idClient !== null);
    if ($utilisateurConnecte) {
        $sqlCommande = "SELECT idCommande FROM COMMANDE WHERE idClient = :idClient AND statutCommande = 'A payé' ORDER BY idCommande DESC LIMIT 1";
        $stmtCommande = $conn->prepare($sqlCommande);
        $stmtCommande->execute([':idClient' => $idClient]);
        $commande = $stmtCommande->fetch(PDO::FETCH_ASSOC);
        if ($commande) {
            $idCommande = $commande['idCommande'];
        } else {
            // Générer le prochain idCommande
            $sqlMaxCommande = "SELECT MAX(idCommande) as maxId FROM COMMANDE";
            $stmtMaxCommande = $conn->prepare($sqlMaxCommande);
            $stmtMaxCommande->execute();
            $rowMaxCommande = $stmtMaxCommande->fetch(PDO::FETCH_ASSOC);
            $newIdCommande = ($rowMaxCommande && $rowMaxCommande['maxId']) ? $rowMaxCommande['maxId'] + 1 : 1;
            // Créer la commande avec idCommande explicite
            $sqlInsertCommande = "INSERT INTO COMMANDE (idCommande, dateCommande, statutCommande, modeLivraison, montantHT, montantTVA, montantTotal, tauxTVA, idClient) VALUES (:idCommande, NOW(), 'A payé', :modeLivraison, :montantHT, :montantTVA, :montantTotal, :tauxTVA, :idClient)";
            $stmtInsertCommande = $conn->prepare($sqlInsertCommande);
            $stmtInsertCommande->execute([
                ':idCommande' => $newIdCommande,
                ':modeLivraison' => 'Domicile',
                ':montantHT' => 0,
                ':montantTVA' => 0,
                ':montantTotal' => 0,
                ':tauxTVA' => 0.20,
                ':idClient' => $idClient
            ]);
            $idCommande = $newIdCommande;
        }
    }

    switch ($action) {
        case 'ajouter':
            if ($idProduit > 0 && $quantite > 0) {
                // Ajout ou update en session
                if (array_key_exists($panierKey, $_SESSION['panier'])) {
                    $_SESSION['panier'][$panierKey]['quantite'] += $quantite;
                } else {
                    try {
                        $sql = "SELECT libelleProduit, prixProduit, photoProduit, idCategorie FROM PRODUIT WHERE idProduit = :idProduit";
                        $pdostat = $conn->prepare($sql);
                        $pdostat->bindParam(':idProduit', $idProduit, PDO::PARAM_INT);
                        $pdostat->execute();
                        if ($produit = $pdostat->fetch(PDO::FETCH_ASSOC)) {
                            $prix = $produit['prixProduit'];
                            // Vérifier si la catégorie racine est 'Potions & Élixirs'
                            $isPotion = false;
                            try {
                                $sqlCat = "SELECT c2.libelleCate AS racine FROM CATEGORIE c1 LEFT JOIN CATEGORIE c2 ON c1.idCategorieParent = c2.idCategorie WHERE c1.idCategorie = :idCategorie";
                                $stmtCat = $conn->prepare($sqlCat);
                                $stmtCat->bindParam(':idCategorie', $produit['idCategorie'], PDO::PARAM_INT);
                                $stmtCat->execute();
                                if ($rowCat = $stmtCat->fetch(PDO::FETCH_ASSOC)) {
                                    $categorieRacine = $rowCat['racine'] ? $rowCat['racine'] : '';
                                } else {
                                    $categorieRacine = '';
                                }
                                if (!$categorieRacine) {
                                    // Si pas de parent, prendre la catégorie courante
                                    $sqlCat2 = "SELECT libelleCate FROM CATEGORIE WHERE idCategorie = :idCategorie";
                                    $stmtCat2 = $conn->prepare($sqlCat2);
                                    $stmtCat2->bindParam(':idCategorie', $produit['idCategorie'], PDO::PARAM_INT);
                                    $stmtCat2->execute();
                                    if ($rowCat2 = $stmtCat2->fetch(PDO::FETCH_ASSOC)) {
                                        $categorieRacine = $rowCat2['libelleCate'];
                                    }
                                }
                                if ($categorieRacine === 'Potions & Élixirs') {
                                    $isPotion = true;
                                }
                            } catch (PDOException $e) {}
                            // Appliquer le multiplicateur si besoin
                            if ($isPotion) {
                                if ($variant === 'premium') {
                                    $prix = round($prix * 1.10, 2);
                                } elseif ($variant === 'deluxe') {
                                    $prix = round($prix * 1.20, 2);
                                }
                            }
                            $_SESSION['panier'][$panierKey] = [
                                'idProduit' => $idProduit,
                                'quantite' => $quantite,
                                'libelleProduit' => $produit['libelleProduit'],
                                'prixProduit' => $prix,
                                'photoProduit' => $produit['photoProduit'],
                                'variant' => $variant
                            ];
                        }
                    } catch (PDOException $e) {}
                }
                // Si connecté, synchroniser avec la base
                if ($utilisateurConnecte && $idCommande) {
                    // Ajout ou update en base (avec gestion du prix selon la variante pour Potions & Élixirs)
                    $sqlLigne = "SELECT idLigneCommande, quantite FROM LIGNE_COMMANDE WHERE idCommande = :idCommande AND idProduit = :idProduit AND prixUnitaire = :prixUnitaire";
                    $stmtLigne = $conn->prepare($sqlLigne);
                    $stmtLigne->execute([':idCommande' => $idCommande, ':idProduit' => $idProduit, ':prixUnitaire' => $prixUnitaire]);
                    $ligne = $stmtLigne->fetch(PDO::FETCH_ASSOC);
                    // Récupérer la catégorie racine pour savoir si c'est une potion
                    $isPotion = false;
                    $idCategorieProduit = null;
                    try {
                        $sqlCatId = "SELECT idCategorie FROM PRODUIT WHERE idProduit = :idProduit";
                        $stmtCatId = $conn->prepare($sqlCatId);
                        $stmtCatId->bindParam(':idProduit', $idProduit, PDO::PARAM_INT);
                        $stmtCatId->execute();
                        if ($rowCatId = $stmtCatId->fetch(PDO::FETCH_ASSOC)) {
                            $idCategorieProduit = $rowCatId['idCategorie'];
                        }
                        $categorieRacine = '';
                        if ($idCategorieProduit) {
                            $sqlCat = "SELECT c2.libelleCate AS racine FROM CATEGORIE c1 LEFT JOIN CATEGORIE c2 ON c1.idCategorieParent = c2.idCategorie WHERE c1.idCategorie = :idCategorie";
                            $stmtCat = $conn->prepare($sqlCat);
                            $stmtCat->bindParam(':idCategorie', $idCategorieProduit, PDO::PARAM_INT);
                            $stmtCat->execute();
                            if ($rowCat = $stmtCat->fetch(PDO::FETCH_ASSOC)) {
                                $categorieRacine = $rowCat['racine'] ? $rowCat['racine'] : '';
                            }
                            if (!$categorieRacine) {
                                $sqlCat2 = "SELECT libelleCate FROM CATEGORIE WHERE idCategorie = :idCategorie";
                                $stmtCat2 = $conn->prepare($sqlCat2);
                                $stmtCat2->bindParam(':idCategorie', $idCategorieProduit, PDO::PARAM_INT);
                                $stmtCat2->execute();
                                if ($rowCat2 = $stmtCat2->fetch(PDO::FETCH_ASSOC)) {
                                    $categorieRacine = $rowCat2['libelleCate'];
                                }
                            }
                            if ($categorieRacine === 'Potions & Élixirs') {
                                $isPotion = true;
                            }
                        }
                    } catch (PDOException $e) {}
                    // Récupérer le prix de base
                    $prixUnitaire = 0;
                    try {
                        $sqlPrix = "SELECT prixProduit FROM PRODUIT WHERE idProduit = :idProduit";
                        $stmtPrix = $conn->prepare($sqlPrix);
                        $stmtPrix->bindParam(':idProduit', $idProduit, PDO::PARAM_INT);
                        $stmtPrix->execute();
                        if ($rowPrix = $stmtPrix->fetch(PDO::FETCH_ASSOC)) {
                            $prixUnitaire = $rowPrix['prixProduit'];
                        }
                    } catch (PDOException $e) {}
                    // Appliquer le multiplicateur si besoin
                    if ($isPotion) {
                        if ($variant === 'premium') {
                            $prixUnitaire = round($prixUnitaire * 1.10, 2);
                        } elseif ($variant === 'deluxe') {
                            $prixUnitaire = round($prixUnitaire * 1.20, 2);
                        }
                    }
                    if ($ligne) {
                        // Mettre à jour la quantité ET recalculer le sousTotal
                        $nouvelleQuantite = $ligne['quantite'] + $quantite;
                        $nouveauSousTotal = $prixUnitaire * $nouvelleQuantite;
                        $sqlUpdateLigne = "UPDATE LIGNE_COMMANDE SET quantite = :quantite, sousTotal = :sousTotal WHERE idLigneCommande = :idLigneCommande";
                        $conn->prepare($sqlUpdateLigne)->execute([
                            ':quantite' => $nouvelleQuantite,
                            ':sousTotal' => $nouveauSousTotal,
                            ':idLigneCommande' => $ligne['idLigneCommande']
                        ]);
                    } else {
                        // Calculer la prochaine valeur pour idLigneCommande
                        $sqlMax = "SELECT MAX(idLigneCommande) AS maxId FROM LIGNE_COMMANDE";
                        $stmtMax = $conn->query($sqlMax);
                        $rowMax = $stmtMax->fetch(PDO::FETCH_ASSOC);
                        $nextId = ($rowMax && $rowMax['maxId']) ? $rowMax['maxId'] + 1 : 1;
                        $sousTotal = $prixUnitaire * $quantite;
                        $sqlInsertLigne = "INSERT INTO LIGNE_COMMANDE (idLigneCommande, idCommande, idProduit, quantite, prixUnitaire, sousTotal) VALUES (:idLigneCommande, :idCommande, :idProduit, :quantite, :prixUnitaire, :sousTotal)";
                        $conn->prepare($sqlInsertLigne)->execute([
                            ':idLigneCommande' => $nextId,
                            ':idCommande' => $idCommande,
                            ':idProduit' => $idProduit,
                            ':quantite' => $quantite,
                            ':prixUnitaire' => $prixUnitaire,
                            ':sousTotal' => $sousTotal
                        ]);
                    }
                }
                header('Location: Panier.php');
                exit;
            }
            break;

        case 'supprimer':
                $panierKey = $idProduit . '|' . (isset($_POST['variant']) ? $_POST['variant'] : 'standard');
                $prixUnitaire = isset($_SESSION['panier'][$panierKey]) ? $_SESSION['panier'][$panierKey]['prixProduit'] : null;
                if (array_key_exists($panierKey, $_SESSION['panier'])) {
                    unset($_SESSION['panier'][$panierKey]);
                }
                // Si connecté, suppression en base
                if ($utilisateurConnecte && $idCommande && $prixUnitaire !== null) {
                    $sqlDeleteLigne = "DELETE FROM LIGNE_COMMANDE WHERE idCommande = :idCommande AND idProduit = :idProduit AND prixUnitaire = :prixUnitaire";
                    $stmtDelete = $conn->prepare($sqlDeleteLigne);
                    $stmtDelete->execute([
                        ':idCommande' => $idCommande,
                        ':idProduit' => $idProduit,
                        ':prixUnitaire' => $prixUnitaire
                    ]);
                    // Si le panier est vide après suppression, supprimer la commande
                    if (empty($_SESSION['panier'])) {
                        $sqlDeleteCommande = "DELETE FROM COMMANDE WHERE idCommande = :idCommande";
                        $stmtDeleteCommande = $conn->prepare($sqlDeleteCommande);
                        $stmtDeleteCommande->execute([':idCommande' => $idCommande]);
                    }
                }
                header('Location: Panier.php');
                exit;
                break;

        case 'modifier_quantite':
            $nouvelleQuantite = isset($_POST['quantite']) ? intval($_POST['quantite']) : 1;
            $panierKey = $idProduit . '|' . (isset($_POST['variant']) ? $_POST['variant'] : 'standard');
            $prixUnitaire = isset($_SESSION['panier'][$panierKey]) ? $_SESSION['panier'][$panierKey]['prixProduit'] : null;
            if (array_key_exists($panierKey, $_SESSION['panier'])) {
                if ($nouvelleQuantite > 0) {
                    $_SESSION['panier'][$panierKey]['quantite'] = $nouvelleQuantite;
                } else {
                    unset($_SESSION['panier'][$panierKey]);
                }
            }
            // Si connecté, synchroniser en base
            if ($utilisateurConnecte && $idCommande && $prixUnitaire !== null) {
                if ($nouvelleQuantite > 0) {
                    $nouveauSousTotal = $prixUnitaire * $nouvelleQuantite;
                    $sqlUpdateLigne = "UPDATE LIGNE_COMMANDE SET quantite = :quantite, sousTotal = :sousTotal WHERE idCommande = :idCommande AND idProduit = :idProduit AND prixUnitaire = :prixUnitaire";
                    $conn->prepare($sqlUpdateLigne)->execute([
                        ':quantite' => $nouvelleQuantite,
                        ':sousTotal' => $nouveauSousTotal,
                        ':idCommande' => $idCommande,
                        ':idProduit' => $idProduit,
                        ':prixUnitaire' => $prixUnitaire
                    ]);
                } else {
                    $sqlDeleteLigne = "DELETE FROM LIGNE_COMMANDE WHERE idCommande = :idCommande AND idProduit = :idProduit AND prixUnitaire = :prixUnitaire";
                    $conn->prepare($sqlDeleteLigne)->execute([
                        ':idCommande' => $idCommande,
                        ':idProduit' => $idProduit,
                        ':prixUnitaire' => $prixUnitaire
                    ]);
                }
            }
            header('Location: Panier.php');
            exit;
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcania - Mon Panier</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="CSS/general.css">
	<link rel="stylesheet" href="CSS/header.css">
    <link rel="stylesheet" href="CSS/footer.css">
    <link rel="stylesheet" href="CSS/panier.css">
    
    <script>
    (function() {
      var stored = null;
      try { stored = localStorage.getItem('darkMode'); } catch (e) { stored = null; }
      if (stored === 'true') {
        document.documentElement.className = 'dark';
      }
    })();
    </script>

    <style>
        .pack-product-item:hover {
            background: #f5f5f5;
            border-color: #7cbfda;
            box-shadow: 0 3px 8px rgba(124, 191, 218, 0.15);
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <?php include 'include/header.php'; ?>
    
    <div class="cart-container">
        <?php if (empty($_SESSION['panier'])): ?>
            <h1 class="empty-cart-title">Votre Panier</h1>
        <?php else: ?>
            <h1>Votre Panier</h1>
        <?php endif; ?>

        <?php if (empty($_SESSION['panier'])): ?>
            <div class="empty-cart-container">
                <div class="empty-cart-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="250" height="250" fill="none" viewBox="0 0 24 24" stroke="#bbb" stroke-width="1.5">
                        <circle cx="9" cy="21" r="1.5"/>
                        <circle cx="19" cy="21" r="1.5"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 3h2.25l2.4 12.09A2 2 0 009.1 17h7.32a2 2 0 001.97-1.64l1.36-7.36H6.16"/>
                    </svg>
                </div>
                <div class="empty-cart-text">
                    <p>Votre panier est vide.</p>
                    <a href="Catalogue.php" class="empty-cart-link">Parcourir le catalogue</a>
                </div>
            </div>
        <?php else: ?>
            <div class="cart-list">
                <?php
                $totalGlobal = 0;
                foreach ($_SESSION['panier'] as $idProduit => $item):
                    $sousTotal = $item['quantite'] * $item['prixProduit'];
                    // Affichage du nom avec la qualité entre parenthèses UNIQUEMENT si la catégorie racine est "Potions & Élixirs"
                    $afficheLibelle = $item['libelleProduit'];
                    // Récupérer la catégorie racine du produit
                    $categorieRacine = '';
                    try {
                        $sqlCat = "SELECT c2.libelleCate AS racine FROM CATEGORIE c1 LEFT JOIN CATEGORIE c2 ON c1.idCategorieParent = c2.idCategorie WHERE c1.idCategorie = (SELECT idCategorie FROM PRODUIT WHERE idProduit = :idProduit)";
                        $stmtCat = $conn->prepare($sqlCat);
                        $stmtCat->bindParam(':idProduit', $item['idProduit'], PDO::PARAM_INT);
                        $stmtCat->execute();
                        if ($rowCat = $stmtCat->fetch(PDO::FETCH_ASSOC)) {
                            $categorieRacine = $rowCat['racine'] ? $rowCat['racine'] : '';
                        }
                        // Si pas de parent, prendre la catégorie courante
                        if (!$categorieRacine) {
                            $sqlCat2 = "SELECT libelleCate FROM CATEGORIE WHERE idCategorie = (SELECT idCategorie FROM PRODUIT WHERE idProduit = :idProduit)";
                            $stmtCat2 = $conn->prepare($sqlCat2);
                            $stmtCat2->bindParam(':idProduit', $item['idProduit'], PDO::PARAM_INT);
                            $stmtCat2->execute();
                            if ($rowCat2 = $stmtCat2->fetch(PDO::FETCH_ASSOC)) {
                                $categorieRacine = $rowCat2['libelleCate'];
                            }
                        }
                    } catch (PDOException $e) {}
                    if ($categorieRacine === 'Potions & Élixirs' && isset($item['variant']) && $item['variant']) {
                        $qualite = '';
                        if ($item['variant'] === 'standard') $qualite = 'Standard';
                        elseif ($item['variant'] === 'premium') $qualite = 'Premium';
                        elseif ($item['variant'] === 'deluxe') $qualite = 'Deluxe';
                        else $qualite = ucfirst($item['variant']);
                        $afficheLibelle .= ' (' . $qualite . ')';
                    }
                    // Récupérer le stock du produit
                    $stockDispo = 99;
                    try {
                        $sqlStock = "SELECT stockProduit FROM PRODUIT WHERE idProduit = :idProduit";
                        $pdostatStock = $conn->prepare($sqlStock);
                        $pdostatStock->bindParam(':idProduit', $item['idProduit'], PDO::PARAM_INT);
                        $pdostatStock->execute();
                        if ($rowStock = $pdostatStock->fetch(PDO::FETCH_ASSOC)) {
                            $stockDispo = intval($rowStock['stockProduit']);
                        }
                    } catch (PDOException $e) {}
                    $totalGlobal += $sousTotal;
                ?>
                    <div class="cart-item">
                        <?php if (isset($item['idProduitParent']) && isset($item['idProduitEnfant'])): // PACK ?>
                            <div style="display: flex; align-items: center; width: 100%; flex-direction: column; gap: 15px;">
                                <div style="display: flex; align-items: center; gap: 15px; width: 100%;">
                                    <div class="pack-images-superpose" style="position:relative;width:100px;height:100px;flex-shrink:0;">
                                        <img src="<?php echo htmlspecialchars($item['photoParent']); ?>" alt="Image parent" style="width:70px;height:70px;object-fit:cover;position:absolute;left:-15px;top:30px;z-index:1;border-radius:8px;box-shadow:0 2px 8px #0002;border:1px solid #000;">
                                        <img src="<?php echo htmlspecialchars($item['photoEnfant']); ?>" alt="Image enfant" style="width:70px;height:70px;object-fit:cover;position:absolute;left:35px;top:10px;z-index:2;border-radius:8px;box-shadow:0 2px 8px #0002;border:1px solid #000;">
                                    </div>
                                    <div class="item-details" style="flex-grow: 1;">
                                        <div style="display: flex; align-items: center; justify-content: space-between; cursor: pointer;" class="pack-header" data-pack-id="<?php echo $idProduit; ?>">
                                            <div>
                                                <h3 style="margin: 0; display: flex; align-items: center; gap: 10px;">
                                                    <?php echo htmlspecialchars($afficheLibelle); ?>
                                                    <span class="pack-toggle-icon" style="display: inline-block; transition: transform 0.3s; font-size: 1.2em;">▼</span>
                                                </h3>
                                                <div style="font-size:0.95em;color:#888;">Pack de produits</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="item-price"><span class="price-label">Prix pack </span><span class="price-value"><?php echo number_format($item['prixProduit'], 2, ',', ' '); ?> €</span></div>
                                    <form method="post" action="Panier.php" class="item-quantity">
                                        <input type="hidden" name="action" value="modifier_quantite_pack">
                                        <input type="hidden" name="packKey" value="<?php echo $idProduit; ?>">
                                        <input type="number" name="quantite" value="<?php echo $item['quantite']; ?>" min="1" style="width: 50px; text-align: center;" onchange="this.form.submit()">
                                    </form>
                                    <div class="item-total"><span class="price-label">Prix total</span><span class="price-value"><?php echo number_format($item['prixProduit'] * $item['quantite'], 2, ',', ' '); ?> €</span></div>
                                    <form method="post" action="Panier.php">
                                        <input type="hidden" name="action" value="supprimer_pack">
                                        <input type="hidden" name="packKey" value="<?php echo $idProduit; ?>">
                                        <button type="submit" class="btn-remove" title="Supprimer le pack">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 24px; height: 24px;">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                        </button>
                                    </form>
                                </div>
                                <div class="pack-products" id="pack-<?php echo $idProduit; ?>" style="display: none; width: 100%; background: #f9f9f9; border: 1px solid #eee; border-radius: 8px; padding: 15px; margin-top: 10px;">
                                    <h4 style="margin-top: 0; color: #333; font-size: 1em; font-weight: 600;">Produits inclus dans le pack :</h4>
                                    <div style="display: flex; flex-direction: column; gap: 10px;">
                                        <?php
                                        // Récupérer les détails du produit parent
                                        try {
                                            $sqlParent = "SELECT libelleProduit, prixProduit, photoProduit FROM PRODUIT WHERE idProduit = :idProduit";
                                            $stmtParent = $conn->prepare($sqlParent);
                                            $stmtParent->execute([':idProduit' => $item['idProduitParent']]);
                                            if ($rowParent = $stmtParent->fetch(PDO::FETCH_ASSOC)) {
                                        ?>
                                                <a href="DetailsProduit.php?idProduit=<?php echo $item['idProduitParent']; ?>" style="text-decoration: none; color: inherit;">
                                                    <div class="pack-product-item" style="display: flex; gap: 12px; align-items: center; padding: 12px; background: white; border-radius: 6px; cursor: pointer; transition: all 0.3s ease; border: 1px solid #e0e0e0; box-shadow: 0 1px 3px rgba(0,0,0,0.08);">
                                                        <img src="<?php echo htmlspecialchars($rowParent['photoProduit']); ?>" alt="<?php echo htmlspecialchars($rowParent['libelleProduit']); ?>" style="width: 60px; height: 60px; object-fit: cover; border-radius: 6px; border: 1px solid #ddd; flex-shrink: 0;">
                                                        <div style="flex-grow: 1;">
                                                            <div style="font-weight: 600; color: #212121; font-size: 0.95em; margin-bottom: 4px;"><?php echo htmlspecialchars($rowParent['libelleProduit']); ?></div>
                                                            <div style="font-size: 0.85em; color: #7cbfda; font-weight: 500;">Prix unitaire : <?php echo number_format($rowParent['prixProduit'], 2, ',', ' '); ?> €</div>
                                                        </div>
                                                        <div style="color: #999; font-size: 1.2em;">→</div>
                                                    </div>
                                                </a>
                                        <?php
                                            }
                                        } catch (PDOException $e) {}
                                        
                                        // Récupérer les détails du produit enfant
                                        try {
                                            $sqlEnfant = "SELECT libelleProduit, prixProduit, photoProduit FROM PRODUIT WHERE idProduit = :idProduit";
                                            $stmtEnfant = $conn->prepare($sqlEnfant);
                                            $stmtEnfant->execute([':idProduit' => $item['idProduitEnfant']]);
                                            if ($rowEnfant = $stmtEnfant->fetch(PDO::FETCH_ASSOC)) {
                                        ?>
                                                <a href="DetailsProduit.php?idProduit=<?php echo $item['idProduitEnfant']; ?>" style="text-decoration: none; color: inherit;">
                                                    <div class="pack-product-item" style="display: flex; gap: 12px; align-items: center; padding: 12px; background: white; border-radius: 6px; cursor: pointer; transition: all 0.3s ease; border: 1px solid #e0e0e0; box-shadow: 0 1px 3px rgba(0,0,0,0.08);">
                                                        <img src="<?php echo htmlspecialchars($rowEnfant['photoProduit']); ?>" alt="<?php echo htmlspecialchars($rowEnfant['libelleProduit']); ?>" style="width: 60px; height: 60px; object-fit: cover; border-radius: 6px; border: 1px solid #ddd; flex-shrink: 0;">
                                                        <div style="flex-grow: 1;">
                                                            <div style="font-weight: 600; color: #212121; font-size: 0.95em; margin-bottom: 4px;"><?php echo htmlspecialchars($rowEnfant['libelleProduit']); ?></div>
                                                            <div style="font-size: 0.85em; color: #7cbfda; font-weight: 500;">Prix unitaire : <?php echo number_format($rowEnfant['prixProduit'], 2, ',', ' '); ?> €</div>
                                                        </div>
                                                        <div style="color: #999; font-size: 1.2em;">→</div>
                                                    </div>
                                                </a>
                                        <?php
                                            }
                                        } catch (PDOException $e) {}
                                        ?>
                                    </div>
                                    <div style="margin-top: 12px; padding-top: 12px; border-top: 1px solid #e0e0e0; font-size: 0.85em; color: #666;">
                                        <strong style="color: #2d8659;">✓ Remise pack :</strong> -5% sur chaque article
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <a href="DetailsProduit.php?idProduit=<?php echo $idProduit; ?>">
                                <img src="<?php echo $item['photoProduit']; ?>" alt="Image <?php echo $item['libelleProduit']; ?>">
                            </a>
                            <div class="item-details">
                                <h3><a href="DetailsProduit.php?idProduit=<?php echo (isset($item['idProduit']) ? $item['idProduit'] : $idProduit); ?>" style="text-decoration: none; color: inherit;"><?php echo htmlspecialchars($afficheLibelle); ?></a></h3>
                            </div>
                            <div class="item-price"><span class="price-label">Prix unitaire </span><span class="price-value"><?php echo number_format($item['prixProduit'], 2, ',', ' '); ?> €</span></div>
                            <form method="post" action="Panier.php" class="item-quantity">
                                <input type="hidden" name="action" value="modifier_quantite">
                                <input type="hidden" name="idProduit" value="<?php echo $item['idProduit']; ?>">
                                <input type="hidden" name="variant" value="<?php echo isset($item['variant']) ? htmlspecialchars($item['variant']) : 'standard'; ?>">
                                <input type="number" name="quantite" value="<?php echo $item['quantite']; ?>" min="1" max="<?php echo $stockDispo; ?>" style="width: 50px; text-align: center;" onchange="this.form.submit()">
                            </form>
                            <div class="item-total"><span class="price-label">Prix total</span><span class="price-value"><?php echo number_format($sousTotal, 2, ',', ' '); ?> €</span></div>
                            <form method="post" action="Panier.php">
                                <input type="hidden" name="action" value="supprimer">
                                <input type="hidden" name="idProduit" value="<?php echo $item['idProduit']; ?>">
                                <input type="hidden" name="variant" value="<?php echo isset($item['variant']) ? htmlspecialchars($item['variant']) : 'standard'; ?>">
                                <button type="submit" class="btn-remove" title="Supprimer l'article">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 24px; height: 24px;">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                </svg>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="cart-summary">
                <p><strong>Total</strong> (Montant TTC) : <strong><?php echo number_format($totalGlobal, 2, ',', ' '); ?> €</strong></p>
                </br>
                <div style="display:flex;gap:10px;align-items:center;">
                    <form method="post" action="Panier.php" style="margin:0;padding:0;">
                        <button type="submit" name="vider_panier" class="btn-empty-cart" onclick="return confirm('Voulez-vous vraiment vider tout le panier ?');">Vider le panier</button>
                    </form>
                    <?php if ($utilisateurConnecte): ?>
                        <a class="btn-checkout" href="GestionPanier.php">Passer la commande</a>
                    <?php else: ?>
                        <a class="btn-checkout" href="FormConnexion.php?redirect=gestionPanier">Passer la commande</a>
                    <?php endif; ?>
                </div>
                </br></br></br></br>
                <a href="Catalogue.php">Continuer mes achats →</a>
            </div>
        <?php endif; ?>
    </div>

</body>

<script>
// Confirmation unique pour la suppression d'un article du panier
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form').forEach(function(form) {
        var actionInput = form.querySelector('input[name="action"][value="supprimer"]');
        var actionInputPack = form.querySelector('input[name="action"][value="supprimer_pack"]');
        
        if (!actionInput && !actionInputPack) return;
        
        form.addEventListener('submit', function (e) {
            var message = 'Voulez-vous vraiment supprimer cet article du panier ?';
            if (actionInputPack) {
                message = 'Voulez-vous vraiment supprimer ce pack du panier ?';
            }
            
            if (!window.__panierSuppressionConfirme) {
                if (!confirm(message)) {
                    e.preventDefault();
                } else {
                    window.__panierSuppressionConfirme = true;
                }
            } else {
                window.__panierSuppressionConfirme = false;
            }
        });
    });
});

// Gestion du déroulant des produits du pack
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.pack-header').forEach(function(header) {
        header.addEventListener('click', function(e) {
            e.preventDefault();
            var packId = this.dataset.packId;
            var packProducts = document.getElementById('pack-' + packId);
            var toggleIcon = this.querySelector('.pack-toggle-icon');
            
            if (packProducts) {
                packProducts.style.display = packProducts.style.display === 'none' ? 'block' : 'none';
                toggleIcon.style.transform = packProducts.style.display === 'none' ? 'rotate(0deg)' : 'rotate(-180deg)';
            }
        });
    });
});
</script>
<?php include 'include/footer.php'; ?>

</html>
