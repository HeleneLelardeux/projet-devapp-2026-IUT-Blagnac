<?php 
session_start();
include 'include/connect.inc.php'; // Inclure le fichier de connexion à la base de données

// Fonction pour valider et uploader l'image d'avis
function uploadImageAvis($idClient, $idProduit) {
    // Créer le dossier s'il n'existe pas
    $uploadDir = 'images/Arcania_Avis';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Si aucun fichier n'a été uploadé, retourner null
    if (!isset($_FILES['photoAvis']) || $_FILES['photoAvis']['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    
    $file = $_FILES['photoAvis'];
    $maxSize = 2 * 1024 * 1024; // 2 MB
    $allowedTypes = ['image/jpeg'];
    $allowedExtensions = ['jpg', 'jpeg'];
    
    // Validation du fichier
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    
    if ($file['size'] > $maxSize) {
        return false;
    }
    
    if (!in_array($file['type'], $allowedTypes)) {
        return false;
    }
    
    $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($fileExt, $allowedExtensions)) {
        return false;
    }
    
    // Générer le nom du fichier : idClient+IMG+idProduit.jpg
    $filename = $idClient . 'IMG' . $idProduit . '.jpg';
    $filepath = $uploadDir . '/' . $filename;
    
    // Supprimer l'ancienne image si elle existe
    if (file_exists($filepath)) {
        unlink($filepath);
    }
    
    // Déplacer le fichier
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return $filename;
    }
    
    return false;
}

// Traitement du POST pour la suppression d'avis
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['idProduit']) && isset($_POST['supprimer_avis'])) {
    $idProduit = (int)$_GET['idProduit'];
    
    // Récupérer l'idClient
    if (isset($_SESSION['nom'])) {
        $emailUser = $_SESSION['nom'];
        $sqlIdClient = "SELECT idClient FROM CLIENT WHERE idUser = (SELECT idUser FROM UTILISATEUR WHERE emailUser = :emailUser)";
        $stmtIdClient = $conn->prepare($sqlIdClient);
        $stmtIdClient->execute([':emailUser' => $emailUser]);
        $resultIdClient = $stmtIdClient->fetch(PDO::FETCH_ASSOC);
        
        if ($resultIdClient) {
            $idClient = $resultIdClient['idClient'];
            
            try {
                // Supprimer l'image si elle existe
                $filename = $idClient . 'IMG' . $idProduit . '.jpg';
                $filepath = 'images/Arcania_Avis/' . $filename;
                if (file_exists($filepath)) {
                    unlink($filepath);
                }
                
                // Supprimer l'avis
                $sqlDeleteAvis = "DELETE FROM AVIS WHERE idProduit = :idProduit AND idClient = :idClient";
                $stmtDeleteAvis = $conn->prepare($sqlDeleteAvis);
                $stmtDeleteAvis->execute([':idProduit' => $idProduit, ':idClient' => $idClient]);
                
                // Appel de la procédure pour mettre à jour la note moyenne
                $sqlUpdateMoyenne = "CALL UpdateNoteMoyenne(:idProduit)";
                $stmtUpdateMoyenne = $conn->prepare($sqlUpdateMoyenne);
                $stmtUpdateMoyenne->execute([':idProduit' => $idProduit]);
                
                // Redirection HTTP pour éviter la boucle infinie
                header("Location: DetailsProduit.php?idProduit=" . $idProduit);
                exit;
            } catch (Exception $e) {
                // Erreur capturée, on continue l'affichage de la page
            }
        }
    }
}

// Traitement du POST pour la suppression d'avis par un administrateur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['idProduit']) && isset($_POST['supprimer_avis_admin']) && isset($_SESSION['role']) && $_SESSION['role'] === 'administrateur') {
    $idProduit = (int)$_GET['idProduit'];
    $idAvis = isset($_POST['idAvis']) ? (int)$_POST['idAvis'] : 0;
    
    if ($idAvis > 0) {
        try {
            // Récupérer les informations de l'avis pour supprimer l'image
            $sqlGetAvis = "SELECT idClient FROM AVIS WHERE idAvis = :idAvis";
            $stmtGetAvis = $conn->prepare($sqlGetAvis);
            $stmtGetAvis->execute([':idAvis' => $idAvis]);
            $avisInfo = $stmtGetAvis->fetch(PDO::FETCH_ASSOC);
            
            if ($avisInfo) {
                // Supprimer l'image si elle existe
                $filename = $avisInfo['idClient'] . 'IMG' . $idProduit . '.jpg';
                $filepath = 'images/Arcania_Avis/' . $filename;
                if (file_exists($filepath)) {
                    unlink($filepath);
                }
                
                // Supprimer l'avis
                $sqlDeleteAvis = "DELETE FROM AVIS WHERE idAvis = :idAvis";
                $stmtDeleteAvis = $conn->prepare($sqlDeleteAvis);
                $stmtDeleteAvis->execute([':idAvis' => $idAvis]);
                
                // Appel de la procédure pour mettre à jour la note moyenne
                $sqlUpdateMoyenne = "CALL UpdateNoteMoyenne(:idProduit)";
                $stmtUpdateMoyenne = $conn->prepare($sqlUpdateMoyenne);
                $stmtUpdateMoyenne->execute([':idProduit' => $idProduit]);
            }
            
            // Redirection HTTP pour éviter la boucle infinie
            header("Location: DetailsProduit.php?idProduit=" . $idProduit);
            exit;
        } catch (Exception $e) {
            // Erreur capturée, on continue l'affichage de la page
        }
    }
}

// Traitement du POST pour l'ajout ou la modification d'avis
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['idProduit'])) {
    if (isset($_POST['ajouter_avis']) || isset($_POST['modifier_avis'])) {
        $idProduit = (int)$_GET['idProduit'];
        $note = isset($_POST['note']) ? (int)$_POST['note'] : 0;
        $commentaire = isset($_POST['commentaire']) ? trim($_POST['commentaire']) : '';
        
        // Récupérer l'idClient
        if (isset($_SESSION['nom'])) {
            $emailUser = $_SESSION['nom'];
            $sqlIdClient = "SELECT idClient FROM CLIENT WHERE idUser = (SELECT idUser FROM UTILISATEUR WHERE emailUser = :emailUser)";
            $stmtIdClient = $conn->prepare($sqlIdClient);
            $stmtIdClient->execute([':emailUser' => $emailUser]);
            $resultIdClient = $stmtIdClient->fetch(PDO::FETCH_ASSOC);
            
            if ($resultIdClient) {
                $idClient = $resultIdClient['idClient'];
                
                // Vérifier si le client a une commande "A payé" contenant ce produit
                $sqlCheckPayedOrder = "SELECT COUNT(*) as count FROM LIGNE_COMMANDE lc 
                                       JOIN COMMANDE c ON lc.idCommande = c.idCommande 
                                       WHERE c.idClient = :idClient AND lc.idProduit = :idProduit 
                                       AND LOWER(TRIM(c.statutCommande)) = 'a payé'";
                $stmtCheckPayedOrder = $conn->prepare($sqlCheckPayedOrder);
                $stmtCheckPayedOrder->execute([':idClient' => $idClient, ':idProduit' => $idProduit]);
                $resultPayedOrder = $stmtCheckPayedOrder->fetch(PDO::FETCH_ASSOC);
                
                // Autoriser l'avis seulement si la commande n'est pas "A payé"
                if ($resultPayedOrder['count'] == 0) {
                    // Validation
                    if ($note >= 0 && $note <= 5 && !empty($commentaire)) {
                        try {
                            // Traiter l'upload de l'image
                            $imageUpload = uploadImageAvis($idClient, $idProduit);
                            if ($imageUpload === false) {
                                // Erreur lors de l'upload, on continue sans image
                                $imageUpload = null;
                            }
                            
                            // Vérifier si l'avis existe déjà
                            $sqlCheckAvis = "SELECT idAvis FROM AVIS WHERE idProduit = :idProduit AND idClient = :idClient";
                            $stmtCheckAvis = $conn->prepare($sqlCheckAvis);
                            $stmtCheckAvis->execute([':idProduit' => $idProduit, ':idClient' => $idClient]);
                            $existingAvis = $stmtCheckAvis->fetch(PDO::FETCH_ASSOC);
                            
                            if ($existingAvis) {
                                // Mettre à jour l'avis existant
                                $idAvis = $existingAvis['idAvis'];
                                $sqlUpdateAvis = "UPDATE AVIS SET note = :note, commentaire = :commentaire, dateAvis = CURDATE() WHERE idAvis = :idAvis";
                                $stmtUpdateAvis = $conn->prepare($sqlUpdateAvis);
                                $stmtUpdateAvis->execute([':note' => $note, ':commentaire' => $commentaire, ':idAvis' => $idAvis]);
                            } else {
                                // Insérer un nouvel avis
                                $sqlMaxAvis = "SELECT MAX(idAvis) as maxId FROM AVIS";
                                $stmtMaxAvis = $conn->prepare($sqlMaxAvis);
                                $stmtMaxAvis->execute();
                                $resultMaxAvis = $stmtMaxAvis->fetch(PDO::FETCH_ASSOC);
                                $idAvis = ($resultMaxAvis['maxId'] ?? 0) + 1;
                                
                                $sqlInsertAvis = "INSERT INTO AVIS (idAvis, note, commentaire, dateAvis, idProduit, idClient) VALUES (:idAvis, :note, :commentaire, CURDATE(), :idProduit, :idClient)";
                                $stmtInsertAvis = $conn->prepare($sqlInsertAvis);
                                $stmtInsertAvis->execute([':idAvis' => $idAvis, ':note' => $note, ':commentaire' => $commentaire, ':idProduit' => $idProduit, ':idClient' => $idClient]);
                            }
                            
                            // Appel de la procédure pour mettre à jour la note moyenne
                            $sqlUpdateMoyenne = "CALL UpdateNoteMoyenne(:idProduit)";
                            $stmtUpdateMoyenne = $conn->prepare($sqlUpdateMoyenne);
                            $stmtUpdateMoyenne->execute([':idProduit' => $idProduit]);
                            
                            // Redirection HTTP pour éviter la boucle infinie
                            header("Location: DetailsProduit.php?idProduit=" . $idProduit);
                            exit;
                        } catch (Exception $e) {
                            // Erreur capturée, on continue l'affichage de la page
                        }
                    }
                }
            }
        }
    }
}

// Traitement du POST pour ajouter/modifier une réponse (admin seulement)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter_reponse']) && isset($_SESSION['role']) && $_SESSION['role'] === 'administrateur') {
    $idAvis = isset($_POST['idAvis']) ? (int)$_POST['idAvis'] : 0;
    $reponse = isset($_POST['reponse']) ? trim($_POST['reponse']) : '';
    $idProduit = isset($_GET['idProduit']) ? (int)$_GET['idProduit'] : 0;
    
    if ($idAvis > 0 && !empty($reponse)) {
        try {
            // Mettre à jour la réponse (INSERT or UPDATE)
            $sqlUpdateReponse = "UPDATE AVIS SET reponse = :reponse, dateReponse = NOW() WHERE idAvis = :idAvis";
            $stmtUpdateReponse = $conn->prepare($sqlUpdateReponse);
            $stmtUpdateReponse->execute([':reponse' => $reponse, ':idAvis' => $idAvis]);
            
            header("Location: DetailsProduit.php?idProduit=" . $idProduit);
            exit;
        } catch (Exception $e) {
            // Erreur capturée
        }
    }
}

// Traitement du POST pour supprimer une réponse (admin seulement)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer_reponse']) && isset($_SESSION['role']) && $_SESSION['role'] === 'administrateur') {
    $idAvis = isset($_POST['idAvis']) ? (int)$_POST['idAvis'] : 0;
    $idProduit = isset($_GET['idProduit']) ? (int)$_GET['idProduit'] : 0;
    
    if ($idAvis > 0) {
        try {
            $sqlDeleteReponse = "UPDATE AVIS SET reponse = NULL, dateReponse = NULL WHERE idAvis = :idAvis";
            $stmtDeleteReponse = $conn->prepare($sqlDeleteReponse);
            $stmtDeleteReponse->execute([':idAvis' => $idAvis]);
            
            header("Location: DetailsProduit.php?idProduit=" . $idProduit);
            exit;
        } catch (Exception $e) {
            // Erreur capturée
        }
    }
}

// Vérifier si l'ID du produit est passé dans l'URL
if (isset($_GET['idProduit'])) {
    $idProduit = $_GET['idProduit'];
    // Historique de consultation : stocker l'ID du produit et l'heure dans la session
    if (!isset($_SESSION['historique_produits'])) {
        $_SESSION['historique_produits'] = [];
    }
    // On évite les doublons consécutifs
    if (empty($_SESSION['historique_produits']) || end($_SESSION['historique_produits'])['id'] != $idProduit) {
        $_SESSION['historique_produits'][] = [
            'id' => $idProduit,
            'time' => time()
        ];
    }

    // Requête pour récupérer les détails du produit et le nombre d'avis
    $sql = "SELECT p.*, 
                   c.libelleCate AS sousLibelleCate, 
                   pc.libelleCate AS parentLibelleCate,
                   (SELECT COUNT(*) FROM AVIS a WHERE a.idProduit = p.idProduit) AS nombreAvis
            FROM PRODUIT p
            LEFT JOIN CATEGORIE c ON p.idCategorie = c.idCategorie
            LEFT JOIN CATEGORIE pc ON c.idCategorieParent = pc.idCategorie
            WHERE p.idProduit = :idProduit";
    
    $pdostat = $conn->prepare($sql);
    $pdostat->bindParam(':idProduit', $idProduit, PDO::PARAM_INT);
    $pdostat->execute();

    // Vérifier si le produit existe
    if ($ligne = $pdostat->fetch()) {
        // Récupérer les informations du produit
        $libelleProduit = htmlspecialchars($ligne['libelleProduit']);
        $descriptionProduit = htmlspecialchars($ligne['descriptionProduit']);
        $prixUnitaire = $ligne['prixProduit']; // prix brut non formaté
        $sousTotal = $prixUnitaire * 1; // quantité par défaut = 1
        $sousTotal = number_format($sousTotal, 2, ',', ' ');
        $stockProduit = $ligne['stockProduit'];
        $photoProduit = htmlspecialchars($ligne['photoProduit']);
        $noteMoyenne = $ligne['noteMoyenne'];
        $nombreAvis = $ligne['nombreAvis']; // Récupérer le nombre d'avis

        // Récupérer toute la hiérarchie de catégories
        $idCategorieCourante = $ligne['idCategorie'];
        $categoriesHierarchy = [];
        $sqlCat = "SELECT idCategorie, libelleCate, idCategorieParent FROM CATEGORIE WHERE idCategorie = :idCategorie";
        while ($idCategorieCourante) {
            $stmtCat = $conn->prepare($sqlCat);
            $stmtCat->execute([':idCategorie' => $idCategorieCourante]);
            $cat = $stmtCat->fetch(PDO::FETCH_ASSOC);
            if ($cat) {
                array_unshift($categoriesHierarchy, htmlspecialchars($cat['libelleCate']));
                $idCategorieCourante = $cat['idCategorieParent'];
            } else {
                break;
            }
        }
        $categoriesHierarchyStr = implode(' > ', $categoriesHierarchy);

        $tailleProduit = htmlspecialchars($ligne['tailleProduit']);
        $poidsProduit = htmlspecialchars($ligne['poidsProduit']);
        $provenanceProduit = htmlspecialchars($ligne['regionOrigine']);
    } else {
        // Si le produit n'existe pas
        echo "<p>Produit non trouvé.</p>";
        exit;
    }
}

// Vérifier si le client a déjà commandé ce produit
$aCommandeProduit = false;
$commandeAPaye = false;
$avisExistant = null;
if (isset($_SESSION['nom'])) {
    $emailUser = $_SESSION['nom'];
    
    // Récupérer l'idClient
    $sqlIdClient = "SELECT idClient FROM CLIENT WHERE idUser = (SELECT idUser FROM UTILISATEUR WHERE emailUser = :emailUser)";
    $stmtIdClient = $conn->prepare($sqlIdClient);
    $stmtIdClient->execute([':emailUser' => $emailUser]);
    $resultIdClient = $stmtIdClient->fetch(PDO::FETCH_ASSOC);
    
    if ($resultIdClient) {
        $idClient = $resultIdClient['idClient'];
        
        // Vérifier si ce client a une commande payée (autres que "A payé") contenant ce produit
        $sqlVerifProduit = "SELECT COUNT(*) as count FROM LIGNE_COMMANDE lc JOIN COMMANDE c ON lc.idCommande = c.idCommande WHERE c.idClient = :idClient AND lc.idProduit = :idProduit AND LOWER(TRIM(c.statutCommande)) != 'a payé'";
        $stmtVerifProduit = $conn->prepare($sqlVerifProduit);
        $stmtVerifProduit->execute([':idClient' => $idClient, ':idProduit' => $idProduit]);
        $resultVerif = $stmtVerifProduit->fetch(PDO::FETCH_ASSOC);
        
        // Vérifier si le client a une commande "A payé" contenant ce produit
        $sqlVerifPayedOrder = "SELECT COUNT(*) as count FROM LIGNE_COMMANDE lc JOIN COMMANDE c ON lc.idCommande = c.idCommande WHERE c.idClient = :idClient AND lc.idProduit = :idProduit AND LOWER(TRIM(c.statutCommande)) = 'a payé'";
        $stmtVerifPayedOrder = $conn->prepare($sqlVerifPayedOrder);
        $stmtVerifPayedOrder->execute([':idClient' => $idClient, ':idProduit' => $idProduit]);
        $resultPayedOrder = $stmtVerifPayedOrder->fetch(PDO::FETCH_ASSOC);
        
        if ($resultVerif['count'] > 0) {
            $aCommandeProduit = true;
            
            // Vérifier si le client a déjà un avis pour ce produit
            $sqlAvisExistant = "SELECT * FROM AVIS WHERE idProduit = :idProduit AND idClient = :idClient";
            $stmtAvisExistant = $conn->prepare($sqlAvisExistant);
            $stmtAvisExistant->execute([':idProduit' => $idProduit, ':idClient' => $idClient]);
            $avisExistant = $stmtAvisExistant->fetch(PDO::FETCH_ASSOC);
        }
        
        // Vérifier si la commande est "A payé"
        if ($resultPayedOrder['count'] > 0) {
            $commandeAPaye = true;
        }
    }
}

// Si l'ID du produit n'est pas passé dans l'URL
if (!isset($_GET['idProduit'])) {
    echo "<p>Produit non défini.</p>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcania - <?php echo $libelleProduit; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <!-- CSS général des pages -->
    <link rel="stylesheet" href="CSS/general.css">
    
    <!-- CSS pour le header -->
    <link rel="stylesheet" href="CSS/header.css">
    
    <!-- CSS pour les détails -->
    <link rel="stylesheet" href="CSS/detailsProd.css">
    
    <!-- CSS pour les avis -->
    <link rel="stylesheet" href="CSS/DetailsAvis.css">
    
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
        html {
            scroll-behavior: smooth;
        }
    </style>

</head>
<body>
<?php include 'include/header.php'; ?>

    <!-- Product Detail -->
    <div class="product-container">
        <a href="javascript:history.back()" class="back-link">← Retour</a>

        <div class="product-grid">
            <!-- Image Gallery -->
            <div class="image-gallery">
                <img src="<?php echo $photoProduit; ?>" alt="<?php echo $libelleProduit; ?>" class="main-image">
            </div>

            <!-- Product Info -->
            <div class="product-info">
                <div class="product-header">
                    <h1><?php echo $libelleProduit; ?></h1>
                    <p class="product-category"><?php echo $categoriesHierarchyStr; ?></p>
                </div>

                <div class="price-section">
                    <p class="price">Prix unitaire : <span id="unit-price"><?php echo number_format($prixUnitaire, 2, ',', ' '); ?></span> € <span style="font-size: 0.9em; color: #666;">(TTC)</span></p>
                    <p class="stock-status <?php echo ($stockProduit > 0) ? 'in-stock' : 'out-of-stock'; ?>">
                        <?php echo ($stockProduit > 0) ? 'En stock' : 'Rupture de stock'; ?>
                    </p>
                </div>

                <?php $noteAffichee = number_format($noteMoyenne, 1, ',', '');?>
                <p>Note : <?php echo $noteAffichee; ?>/5</p>
                <div class="product-rating">
                    <?php
                    // Calcul des étoiles de la note moyenne

                    for ($i = 1; $i <= 5; $i++) {
                        if ($i <= floor($noteMoyenne)) {
                            // Étoile pleine
                            echo '<span class="star star-full">★</span>';
                        } elseif ($i == floor($noteMoyenne) + 1 && ($noteMoyenne - floor($noteMoyenne)) >= 0.5) {
                            // Demi-étoile
                            echo '<span class="star star-half">★</span>';
                        } else {
                            // Étoile vide
                            echo '<span class="star star-empty">★</span>';
                        }
                    }
                    ?>
                    <!-- Affiche le nombre d'avis au lieu de la note moyenne -->
                    <span class="rating-value">(<?php echo $nombreAvis; ?> avis)</span>
                </div>

                <div class="description-section">
                    <h3>Description</h3>
                    <p class="description-text">
                        <?php echo $descriptionProduit; ?>
                    </p>
                </div>

                <div class="specs-grid">
                    <div class="spec-item">
                        <span class="spec-label">Provenance</span>
                        <span class="spec-value"><?php echo $provenanceProduit; ?></span>
                    </div>
                    <div class="spec-item">
                        <span class="spec-label">Taille/Volume</span>
                        <span class="spec-value"><?php echo $tailleProduit; ?></span>
                    </div>
                    <div class="spec-item">
                        <span class="spec-label">Poids</span>
                        <span class="spec-value"><?php echo $poidsProduit . ' kg'; ?></span>
                    </div>
                </div>

                <!-- Visible que pour "Potions et Élixirs" -->
                <?php if (isset($ligne['parentLibelleCate']) && $ligne['parentLibelleCate'] === 'Potions & Élixirs') { ?>
                    <div class="variants-section"> 
                        <h3>Variantes disponibles:</h3>
                        <div class="variant-option">
                            <input type="radio" id="variant1" name="variant" value="standard" checked> 
                            <label for="variant1">Standard - Mineur</label>
                        </div> 
                        <div class="variant-option"> 
                            <input type="radio" id="variant2" name="variant" value="premium"> 
                            <label for="variant2">Premium - Majeur</label> 
                        </div> 
                        <div class="variant-option"> 
                            <input type="radio" id="variant3" name="variant" value="deluxe"> 
                            <label for="variant3">Deluxe - Suprême</label> 
                        </div>
                    </div>
                <?php } ?>
                
                <form method="post" action="Panier.php">
                    <input type="hidden" name="action" value="ajouter">
                    <input type="hidden" name="idProduit" value="<?php echo $idProduit; ?>"> 
                    <!-- Variant selection will be sent via this hidden input (radios may be outside the form) -->
                    <input type="hidden" name="variant" id="selected-variant" value="standard">

                    <div class="quantity-section">
                        <div class="quantity-selector">
                            <input type="number" name="quantite" value="1" min="1" max="<?php echo $stockProduit; ?>" class="quantity-input" style="width: 50px; text-align: center;">
                        </div>

                        <div class="total-section">
                            <p>Sous-total: <span class="total-price"><?php echo $sousTotal; ?> €</span></p>
                        </div>
                    </div>
                    
                    <?php if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "administrateur"): ?>
                        <button type="submit" class="btn-add-cart <?php echo $stockProduit <= 0 ? 'btn-unavailable' : ''; ?>"
                            <?php echo $stockProduit <= 0 ? 'disabled' : ''; ?>>
                                
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 000-4z">
                                </path>
                            </svg>

                            <?php echo $stockProduit <= 0 ? 'Produit indisponible' : 'Ajouter au panier'; ?>
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($aCommandeProduit): ?>
                        <a href="#avis-section" class="btn-details" onclick="document.getElementById('avis-section').scrollIntoView({behavior: 'smooth'}); return false;">
                            <img src="images/Etoiles.gif" alt="Donner un avis" style="width: 20px; height: 20px; margin-right: 8px;">
                            Donner un avis
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Produits Similaires Section -->
        <div class="similar-products-section">
            <h3>Produits similaires</h3><br>
            <div class="similar-products-grid">
                <?php
                // Requête pour récupérer les produits similaires (symétrique)
                $sqlSimilaires = "SELECT p.*, c.libelleCate AS sousLibelleCate, pc.libelleCate AS parentLibelleCate,
                                (SELECT COUNT(*) FROM AVIS WHERE idProduit = p.idProduit) AS nbAvis,
                                (SELECT AVG(note) FROM AVIS WHERE idProduit = p.idProduit) AS noteMoyenne
                                FROM PRODUIT p
                                LEFT JOIN CATEGORIE c ON p.idCategorie = c.idCategorie
                                LEFT JOIN CATEGORIE pc ON c.idCategorieParent = pc.idCategorie
                                INNER JOIN PRODUITS_APPARENTES ps ON 
                                    (ps.idProduit1 = :idProduit AND p.idProduit = ps.idProduit2)
                                    OR (ps.idProduit2 = :idProduit AND p.idProduit = ps.idProduit1)
                                LIMIT 4";
                
                $pdostatSimilaires = $conn->prepare($sqlSimilaires);
                $pdostatSimilaires->bindParam(':idProduit', $idProduit, PDO::PARAM_INT);
                $pdostatSimilaires->execute();

                echo '<div class="products-grid">';
                
                if ($pdostatSimilaires->rowCount() > 0) {
                    while ($produitSimilaire = $pdostatSimilaires->fetch()) {
                        $idProduitSim = $produitSimilaire['idProduit'];
                        $libelleProduit = htmlspecialchars($produitSimilaire['libelleProduit']);
                        $descriptionProduit = htmlspecialchars($produitSimilaire['descriptionProduit']);
                        $prixProduit = number_format($produitSimilaire['prixProduit'], 2, ',', ' ');
                        $nbAvis = $produitSimilaire['nbAvis'];
                        $sousCategorieProduit = isset($produitSimilaire['sousLibelleCate']) ? $produitSimilaire['sousLibelleCate'] : '';
                        $categorieProduit = '';
                        // Remonter jusqu'à la catégorie racine pour chaque produit similaire
                        $idCategorieCourante = $produitSimilaire['idCategorie'];
                        $libelleCategorieRacine = $sousCategorieProduit;
                        while (true) {
                            $sqlParent = "SELECT idCategorie, libelleCate, idCategorieParent FROM CATEGORIE WHERE idCategorie = (SELECT idCategorieParent FROM CATEGORIE WHERE idCategorie = :idCategorie)";
                            $stmtParent = $conn->prepare($sqlParent);
                            $stmtParent->bindParam(':idCategorie', $idCategorieCourante, PDO::PARAM_INT);
                            $stmtParent->execute();
                            $parent = $stmtParent->fetch(PDO::FETCH_ASSOC);
                            if ($parent && $parent['idCategorie'] !== null) {
                                $idCategorieCourante = $parent['idCategorie'];
                                $libelleCategorieRacine = $parent['libelleCate'];
                            } else {
                                break;
                            }
                        }
                        $categorieProduit = htmlspecialchars($libelleCategorieRacine);
                        $photoProduit = htmlspecialchars($produitSimilaire['photoProduit']);
                        $noteMoyenne = $produitSimilaire['noteMoyenne'] ?? 0;
                        $stockProduit = $produitSimilaire['stockProduit'];

                        // Calcul des étoiles de la note moyenne
                        $noteAffichee = number_format($noteMoyenne, 1, ',', '');

                        $stars = '';
                        for ($i = 1; $i <= 5; $i++) {
                            if ($i <= floor($noteMoyenne)) {
                                // Étoile pleine
                                $stars .= '<span class="star star-full">★</span>';
                            } elseif ($i == floor($noteMoyenne) + 1 && ($noteMoyenne - floor($noteMoyenne)) >= 0.5) {
                                // Demi-étoile
                                $stars .= '<span class="star star-half">★</span>';
                            } else {
                                // Étoile vide
                                $stars .= '<span class="star star-empty">★</span>';
                            }
                        }

                        echo '
                        <div class="product-card">
                            <a href="DetailsProduit.php?idProduit=' . $idProduitSim . '">
                                <div class="product-image-wrapper ' . ($stockProduit <= 0 ? 'out-of-stock' : '') . '">
                                    <img src="' . $photoProduit . '" alt="Image ' . $libelleProduit . '" class="product-image">
                                </div>
                            </a>
                            <a href="DetailsProduit.php?idProduit=' . $idProduitSim . '"><h3 class="product-name">' . $libelleProduit . '</h3></a>
                            <p class="product-price">' . $prixProduit . ' €</p>
                            <p class="product-category">Catégorie : ' . $categorieProduit . '</p>
                            <p class="product-description">' . $descriptionProduit . '</p>
                            <p>Note : ' . $noteAffichee . '/5</p>
                            <div class="product-rating">
                                ' . $stars . ' (' . ($nbAvis) . ' avis)
                            </div>
                            ' . ((isset($_SESSION["role"]) && $_SESSION["role"] === "administrateur")
                                ? ''
                                : ($stockProduit > 0 
                                    ? '<form method="post" action="Panier.php" style="display:inline;margin:0;padding:0;">
                                        <input type="hidden" name="action" value="ajouter">
                                        <input type="hidden" name="idProduit" value="' . $idProduitSim . '">
                                        <input type="hidden" name="quantite" value="1">
                                        <button type="submit" class="btn-buy">Acheter</button>
                                    </form>' 
                                    : '<button class="btn-buy btn-unavailable" disabled>Indisponible</button>')) . '
                            <a href="DetailsProduit.php?idProduit=' . $idProduitSim . '" class="btn-details">Détails</a>
                        </div>';
                    }
                } else {
                    echo '<p>Aucun produit similaire disponible.</p>';
                }

                echo '</div>';
                ?>
            </div>
        </div>

        <!-- Product Reviews Section -->
        <div class="reviews-section">
            <h3 id="avis-section">Avis Clients</h3>
            
            <?php if ($aCommandeProduit && !$commandeAPaye): ?>
                <div class="review-form" style="background: #f9f9f9; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
                    <?php if ($avisExistant): ?>
                        <h4 style="margin-top: 0;">Modifier votre avis</h4>
                    <?php else: ?>
                        <h4 style="margin-top: 0;">Ajouter votre avis</h4>
                    <?php endif; ?>
                    </br>
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div style="margin-bottom: 15px;">
                            <label for="note" style="display: block; margin-bottom: 8px; font-weight: 500;">Note:</label>
                            <select id="note" name="note" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                                <option value="">Sélectionner une note</option>
                                <option value="0" <?php echo $avisExistant && $avisExistant['note'] == 0 ? 'selected' : ''; ?>>0 - Très mauvais</option>
                                <option value="1" <?php echo $avisExistant && $avisExistant['note'] == 1 ? 'selected' : ''; ?>>1 - Mauvais</option>
                                <option value="2" <?php echo $avisExistant && $avisExistant['note'] == 2 ? 'selected' : ''; ?>>2 - Moyen</option>
                                <option value="3" <?php echo $avisExistant && $avisExistant['note'] == 3 ? 'selected' : ''; ?>>3 - Bon</option>
                                <option value="4" <?php echo $avisExistant && $avisExistant['note'] == 4 ? 'selected' : ''; ?>>4 - Très bon</option>
                                <option value="5" <?php echo $avisExistant && $avisExistant['note'] == 5 ? 'selected' : ''; ?>>5 - Excellent</option>
                            </select>
                        </div>
                        
                        <div style="margin-bottom: 15px;">
                            <label for="commentaire" style="display: block; margin-bottom: 8px; font-weight: 500;">Commentaire:</label>
                            <textarea id="commentaire" name="commentaire" required placeholder="Partagez votre avis..." maxlength="384" style="width: 100%; min-height: 120px; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-family: inherit;"><?php echo $avisExistant ? htmlspecialchars($avisExistant['commentaire']) : ''; ?></textarea>
                            <small style="color: #666; display: block; margin-top: 5px;">Maximum 384 caractères</small>
                        </div>
                        
                        <div style="margin-bottom: 15px;">
                            <label for="photoAvis" style="display: block; margin-bottom: 8px; font-weight: 500;">Ajouter une image (optionnel) :</label>
                            <input type="file" id="photoAvis" name="photoAvis" accept=".jpg,.jpeg" style="display: block; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                            <small style="color: #666; display: block; margin-top: 5px;">Format: JPG/JPEG | Taille max: 2 MB</small>
                        </div>
                        
                        <?php if ($avisExistant): ?>
                            <div class="avis-buttons-container">
                                <button type="submit" name="modifier_avis" class="btn-details btn-update">Mettre à jour mon avis</button>
                                <button type="submit" name="supprimer_avis" class="btn-details btn-delete">Supprimer l'avis</button>
                            </div>
                        <?php else: ?>
                            <button type="submit" name="ajouter_avis" class="btn-details">Publier mon avis</button>
                        <?php endif; ?>
                    </form>
                </div>
            <?php elseif ($commandeAPaye): ?>
                <div class="alert-message" style="background: #fff3cd; padding: 15px; border-radius: 8px; margin-bottom: 30px; border-left: 4px solid #ffc107;">
                    <p style="margin: 0; color: #856404;"><strong>Commande en attente de paiement</strong></p>
                    <p style="margin: 8px 0 0 0; color: #856404;">Vous ne pouvez pas ajouter d'avis pour ce produit tant que votre commande n'est pas payée. Veuillez financer votre commande pour pouvoir partager votre avis.</p>
                </div>
            <?php endif; ?>
            
            <div class="reviews-list">
                <?php
                // Requête pour récupérer les avis clients pour ce produit
                $sqlAvis = "SELECT a.*, c.NomClient FROM AVIS a
                            LEFT JOIN CLIENT c ON a.idClient = c.idClient
                            WHERE a.idProduit = :idProduit ORDER BY a.dateAvis DESC";

                $pdostatAvis = $conn->prepare($sqlAvis);
                $pdostatAvis->bindParam(':idProduit', $idProduit, PDO::PARAM_INT);
                $pdostatAvis->execute();

                // Vérifier s'il y a des avis
                if ($pdostatAvis->rowCount() > 0) {
                    // Affichage des avis
                    while ($avis = $pdostatAvis->fetch()) {
                        $noteAvis = $avis['note'];
                        $commentaireAvis = htmlspecialchars($avis['commentaire']);
                        $dateAvis = date("d/m/Y", strtotime($avis['dateAvis']));
                        $NomClient = htmlspecialchars($avis['NomClient']);
                        $idClientAvis = $avis['idClient'];
                        
                        // Déterminer l'image à afficher
                        $filenameImage = $idClientAvis . 'IMG' . $idProduit . '.jpg';
                        $filepathImage = 'images/Arcania_Avis/' . $filenameImage;
                        $imageExists = file_exists($filepathImage);

                        echo '<div class="review-item" style="display: grid; grid-template-columns: 1fr auto; grid-template-rows: auto auto; gap: 15px; margin-left:0.5%; margin-right:0.5%;">';
                        
                        // Header avec nom et date
                        echo '<div class="review-header" style="grid-column: 1 / -1; display: flex; justify-content: space-between; align-items: center;">';
                        echo '<span class="review-client-name">' . $NomClient . '</span>';
                        echo '<span class="review-date">' . $dateAvis . '</span>';
                        echo '</div>';
                        
                        // Contenu à gauche
                        echo '<div style="grid-column: 1; display: flex; flex-direction: column;">';
                        echo '<div class="review-rating">';
                        // Affichage des étoiles en fonction de la note
                        
                        for ($i = 1; $i <= 5; $i++) {
                            if ($i <= floor($noteAvis)) {
                                // Étoile pleine
                                echo '<span class="star star-full">★</span>';
                            } elseif ($i == floor($noteAvis) + 1 && ($noteAvis - floor($noteAvis)) >= 0.5) {
                                // Demi-étoile
                                echo '<span class="star star-half">★</span>';
                            } else {
                                // Étoile vide
                                echo '<span class="star star-empty">★</span>';
                            }
                        }
                        echo '</div><br>';
                        echo '<p class="review-comment" style="margin-top: 8px;">' . $commentaireAvis . '</p>';
                        
                        // Afficher la réponse si elle existe
                        if (!empty($avis['reponse'])) {
                            echo '<div class="review-response" style="margin-top: 15px; padding: 12px; background-color: #f5f5f5; border-left: 3px solid #667eea; border-radius: 4px;">';
                            echo '<div style="flex: 1;">';
                            echo '<p style="margin: 0 0 8px 0; font-weight: 500; color: #667eea;" class="vendor-response-title">Réponse du vendeur :</p>';
                            echo '<p style="margin: 0; color: #374151;" class="vendor-response-text">' . htmlspecialchars($avis['reponse']) . '</p>';
                            if (!empty($avis['dateReponse'])) {
                                echo '<p style="margin: 8px 0 0 0; font-size: 0.875rem; color: #9ca3af;">' . date("d/m/Y", strtotime($avis['dateReponse'])) . '</p>';
                            }
                            echo '</div>';
                            
                            // Boutons modifier et supprimer la réponse pour admin (en dessous à gauche)
                            if (isset($_SESSION['role']) && $_SESSION['role'] === 'administrateur') {
                                echo '<div style="display: flex; gap: 8px; margin-top: 12px;">';
                                echo '<button type="button" class="btn-modifier-reponse" data-id-avis="' . $avis['idAvis'] . '" style="background-color: #28a745; color: white; padding: 6px 10px; border: none; border-radius: 4px; cursor: pointer; font-size: 0.75rem;">Modifier</button>';
                                echo '<form method="POST" action="" style="display: inline; margin: 0;">';
                                echo '<input type="hidden" name="idAvis" value="' . $avis['idAvis'] . '">';
                                echo '<button type="submit" name="supprimer_reponse" class="btn-delete" style="background-color: #dc3545; color: white; padding: 6px 10px; border: none; border-radius: 4px; cursor: pointer; font-size: 0.75rem;">Supprimer</button>';
                                echo '</form>';
                                echo '</div>';
                            }
                            echo '</div>';
                            
                            // Formulaire caché pour modifier la réponse
                            if (isset($_SESSION['role']) && $_SESSION['role'] === 'administrateur') {
                                echo '<form method="POST" action="" id="form-modifier-reponse-' . $avis['idAvis'] . '" style="display: none; margin-top: 15px; padding: 15px; background: #f9f9f9; border-radius: 8px;">';
                                echo '<label style="display: block; margin-bottom: 10px; font-weight: 500;">Modifier votre réponse :</label>';
                                echo '<textarea name="reponse" required placeholder="Votre réponse..." maxlength="384" style="width: 100%; min-height: 100px; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-family: inherit;">' . htmlspecialchars($avis['reponse']) . '</textarea>';
                                echo '<small style="color: #666; display: block; margin-top: 5px;">Maximum 384 caractères</small>';
                                echo '<input type="hidden" name="idAvis" value="' . $avis['idAvis'] . '">';
                                echo '<button type="submit" name="ajouter_reponse" class="btn-details" style="margin-top: 10px; background-color: #28a745; color: white; padding: 8px 12px; border: none; border-radius: 4px; cursor: pointer;">Mettre à jour la réponse</button>';
                                echo '</form>';
                            }
                        } else if (isset($_SESSION['role']) && $_SESSION['role'] === 'administrateur') {
                            // Bouton répondre si pas de réponse
                            echo '<button type="button" class="btn-repondre" data-id-avis="' . $avis['idAvis'] . '" style="margin-top: 15px; background-color: #667eea; color: white; padding: 6px 10px; border: none; border-radius: 4px; cursor: pointer; font-size: 0.8rem; width: fit-content;">Répondre</button>';
                            
                            // Formulaire caché pour ajouter une réponse
                            echo '<form method="POST" action="" id="form-reponse-' . $avis['idAvis'] . '" style="display: none; margin-top: 15px; padding: 15px; background: #f9f9f9; border-radius: 8px;">';
                            echo '<label style="display: block; margin-bottom: 10px; font-weight: 500;">Ajouter votre réponse :</label>';
                            echo '<textarea name="reponse" required placeholder="Votre réponse..." maxlength="384" style="width: 100%; min-height: 100px; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-family: inherit;"></textarea>';
                            echo '<small style="color: #666; display: block; margin-top: 5px;">Maximum 384 caractères</small>';
                            echo '<input type="hidden" name="idAvis" value="' . $avis['idAvis'] . '">';
                            echo '<button type="submit" name="ajouter_reponse" class="btn-details" style="margin-top: 10px; background-color: #667eea; color: white; padding: 8px 12px; border: none; border-radius: 4px; cursor: pointer;">Envoyer la réponse</button>';
                            echo '</form>';
                        }
                        // Bouton pour afficher l'image si elle existe
                        if ($imageExists) {
                            echo '<button type="button" class="btn-toggle-image" data-review-id="' . $avis['idAvis'] . '">Voir l\'image ↓</button>';
                        }
                        
                        echo '</div>'; // Fermeture du contenu gauche
                        
                        // Bouton de suppression pour les administrateurs (en bas à droite)
                        if (isset($_SESSION['role']) && $_SESSION['role'] === 'administrateur') {
                            echo '<form method="POST" action="" style="grid-column: 2; grid-row: 2; align-self: flex-end; margin: 0;">';
                            echo '<input type="hidden" name="idAvis" value="' . $avis['idAvis'] . '">';
                            echo '<button type="submit" name="supprimer_avis_admin" class="btn-delete" style="background-color: #dc3545; color: white; padding: 8px 12px; border: none; border-radius: 4px; cursor: pointer; font-size: 0.875rem; white-space: nowrap;">Supprimer l\'avis</button>';
                            echo '</form>';
                        }
                        
                        echo '</div>'; // Fermeture du review-item
                        
                        // Modal caché pour afficher l'image en plein écran
                        if ($imageExists) {
                            echo '<div class="image-modal" data-review-id="' . $avis['idAvis'] . '">';
                            echo '  <div class="image-modal-content">';
                            echo '    <img src="' . htmlspecialchars($filepathImage) . '" alt="Avis de ' . $NomClient . '">';
                            echo '  </div>';
                            echo '</div>';
                        }
                    }
                } else {
                    echo '<p>Aucun avis pour ce produit.</p>';
                }
                ?>
            </div>
        </div>
    </div>
    <script>
        // Gestion du modal pour afficher l'image en plein écran
        document.querySelectorAll('.btn-toggle-image').forEach(btn => {
            btn.addEventListener('click', function() {
                const reviewId = this.getAttribute('data-review-id');
                const modal = document.querySelector('.image-modal[data-review-id="' + reviewId + '"]');
                
                if (modal) {
                    modal.classList.add('active');
                }
            });
        });
        
        // Fermer le modal en cliquant sur le backdrop (arrière-plan)
        document.querySelectorAll('.image-modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                }
            });
        });
        
        // Gestion du bouton "Répondre"
        document.querySelectorAll('.btn-repondre').forEach(btn => {
            btn.addEventListener('click', function() {
                const idAvis = this.getAttribute('data-id-avis');
                const form = document.getElementById('form-reponse-' + idAvis);
                if (form) {
                    form.style.display = form.style.display === 'none' ? 'block' : 'none';
                }
            });
        });
        
        // Gestion du bouton "Modifier" (réponse)
        document.querySelectorAll('.btn-modifier-reponse').forEach(btn => {
            btn.addEventListener('click', function() {
                const idAvis = this.getAttribute('data-id-avis');
                const form = document.getElementById('form-modifier-reponse-' + idAvis);
                if (form) {
                    form.style.display = form.style.display === 'none' ? 'block' : 'none';
                }
            });
        });

        
        
        // Fermer le modal en appuyant sur Échap
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.image-modal.active').forEach(modal => {
                    modal.classList.remove('active');
                });
            }
        });
        
        // Éléments DOM
        const quantiteInput = document.querySelector('.quantity-input');
        const totalSpan = document.querySelector('.total-price');
        const unitPriceSpan = document.getElementById('unit-price');
        const variantHiddenInput = document.getElementById('selected-variant');
        const variantRadios = document.querySelectorAll('input[name="variant"]');

        // prix brut NON formaté (nombre réel)
        const basePrice = <?php echo $ligne['prixProduit']; ?>;

        // Retourne le multiplicateur selon la variante
        function getMultiplier(variant) {
            if (variant === 'premium') return 1.10; // +10%
            if (variant === 'deluxe') return 1.20;  // +20%
            return 1.0; // standard
        }

        // Format FR pour l'affichage (2 décimales, virgule)
        function formatPriceFR(value) {
            return Number(value).toFixed(2).replace('.', ',');
        }

        function updatePrices() {
            const selectedVariant = (document.querySelector('input[name="variant"]:checked') || {}).value || 'standard';
            // Mettre à jour champ caché pour l'envoi au panier
            if (variantHiddenInput) variantHiddenInput.value = selectedVariant;

            const multiplier = getMultiplier(selectedVariant);
            const unit = basePrice * multiplier;

            // Mettre à jour prix unitaire affiché
            if (unitPriceSpan) unitPriceSpan.textContent = formatPriceFR(unit);

            // Quantité
            let qte = parseInt(quantiteInput.value);
            if (!qte || qte < 1) qte = 1;

            const total = unit * qte;
            if (totalSpan) totalSpan.textContent = formatPriceFR(total) + ' €';
        }

        // Écouteurs
        if (quantiteInput) quantiteInput.addEventListener('input', updatePrices);
        variantRadios.forEach(r => r.addEventListener('change', updatePrices));

        // Initialisation au chargement
        document.addEventListener('DOMContentLoaded', updatePrices);
        // Exécuter une fois directement au cas où DOMContentLoaded a déjà eu lieu
        updatePrices();
    </script>

</body>

<link rel="stylesheet" href="CSS/footer.css">
<?php include 'include/footer.php'; ?>

</html>
