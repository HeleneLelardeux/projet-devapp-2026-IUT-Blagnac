<?php 
session_start();
include 'include/connect.inc.php'; // Inclure le fichier de connexion à la base de données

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
                
                // Validation
                if ($note >= 0 && $note <= 5 && !empty($commentaire)) {
                    try {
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

// Vérifier si l'ID du produit est passé dans l'URL
if (isset($_GET['idProduit'])) {
    $idProduit = $_GET['idProduit'];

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
        $sousCategorieProduit = isset($ligne['sousLibelleCate']) ? $ligne['sousLibelleCate'] : '';
        // Conserver une version brute (non échappée) pour la logique/les comparaisons
        if (isset($ligne['parentLibelleCate']) && $ligne['parentLibelleCate'] !== null && $ligne['parentLibelleCate'] !== '') {
            $categorieProduitRaw = $ligne['parentLibelleCate'];
        } else {
            // Si pas de parent, utiliser la catégorie courante
            $categorieProduitRaw = $sousCategorieProduit;
        }
        // Version échappée pour l'affichage dans le HTML
        $categorieProduit = htmlspecialchars($categorieProduitRaw);
        $sousCategorieProduit = htmlspecialchars($sousCategorieProduit);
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
        
        // Vérifier si ce client a une commande contenant ce produit
        $sqlVerifProduit = "SELECT COUNT(*) as count FROM LIGNE_COMMANDE lc JOIN COMMANDE c ON lc.idCommande = c.idCommande WHERE c.idClient = :idClient AND lc.idProduit = :idProduit";
        $stmtVerifProduit = $conn->prepare($sqlVerifProduit);
        $stmtVerifProduit->execute([':idClient' => $idClient, ':idProduit' => $idProduit]);
        $resultVerif = $stmtVerifProduit->fetch(PDO::FETCH_ASSOC);
        
        if ($resultVerif['count'] > 0) {
            $aCommandeProduit = true;
            
            // Vérifier si le client a déjà un avis pour ce produit
            $sqlAvisExistant = "SELECT * FROM AVIS WHERE idProduit = :idProduit AND idClient = :idClient";
            $stmtAvisExistant = $conn->prepare($sqlAvisExistant);
            $stmtAvisExistant->execute([':idProduit' => $idProduit, ':idClient' => $idClient]);
            $avisExistant = $stmtAvisExistant->fetch(PDO::FETCH_ASSOC);
        }
    }
} else {
    // Si l'ID n'est pas défini dans l'URL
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
                    <p class="product-category"><?php echo $categorieProduit; ?> - <?php echo $sousCategorieProduit; ?></p>
                </div>

                <div class="price-section">
                    <p class="price">Prix unitaire : <span id="unit-price"><?php echo number_format($prixUnitaire, 2, ',', ' '); ?></span> €</p>
                    <p class="stock-status <?php echo ($stockProduit > 0) ? 'in-stock' : 'out-of-stock'; ?>">
                        <?php echo ($stockProduit > 0) ? 'En stock' : 'Rupture de stock'; ?>
                    </p>
                </div>

                <div class="product-rating">
                    <?php
                    for ($i = 1; $i <= 5; $i++) {
                        if ($i <= $noteMoyenne) {
                            if ($i - 0.5 <= $noteMoyenne && $noteMoyenne < $i) {
                               echo '<span class="star-half">★</span>';
                            } else {
                                echo '<span class="star">★</span>';
                            }
                        } else {
                            echo '<span class="star-empty">★</span>';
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
                <?php if (isset($categorieProduitRaw) && $categorieProduitRaw === 'Potions & Élixirs') { ?>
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
                        $stars = '';
                        for ($i = 1; $i <= 5; $i++) {
                            if ($i <= $noteMoyenne) {
                                if ($i - 0.5 <= $noteMoyenne && $noteMoyenne < $i) {
                                    $stars .= '<span class="star-half">★</span>';
                                } else {
                                    $stars .= '<span class="star">★</span>';
                                }
                            } else {
                                $stars .= '<span class="star-empty">★</span>';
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
                            <div class="product-rating">
                                ' . $stars . ' (' . ($nbAvis) . ' avis)
                            </div>
                            ' . ((isset($_SESSION["role"]) && $_SESSION["role"] === "administrateur")
                                ? ''
                                : ($stockProduit > 0 
                                    ? '<a href="#buy" class="btn-buy" data-id="' . $idProduitSim . '">Acheter</a>' 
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
            
            <?php if ($aCommandeProduit): ?>
                <div class="review-form" style="background: #f9f9f9; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
                    <?php if ($avisExistant): ?>
                        <h4 style="margin-top: 0;">Modifier votre avis</h4>
                    <?php else: ?>
                        <h4 style="margin-top: 0;">Ajouter votre avis</h4>
                    <?php endif; ?>
                    </br>
                    <form method="POST" action="">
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
                            <textarea id="commentaire" name="commentaire" required placeholder="Partagez votre avis..." style="width: 100%; min-height: 120px; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-family: inherit;"><?php echo $avisExistant ? htmlspecialchars($avisExistant['commentaire']) : ''; ?></textarea>
                        </div>
                        
                        <?php if ($avisExistant): ?>
                            <button type="submit" name="modifier_avis" class="btn-details">Mettre à jour mon avis</button>
                        <?php else: ?>
                            <button type="submit" name="ajouter_avis" class="btn-details">Publier mon avis</button>
                        <?php endif; ?>
                    </form>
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

                        echo '<div class="review-item">';
                        echo '<div class="review-header">';
                        echo '<span class="review-client-name">' . $NomClient . '</span>';
                        echo '<span class="review-date">' . $dateAvis . '</span>';
                        echo '</div>';
                        echo '<div class="review-rating">';
                        // Affichage des étoiles en fonction de la note
                        for ($i = 1; $i <= 5; $i++) {
                            if ($i <= $noteAvis) {
                                if ($i - 0.5 <= $noteAvis && $noteAvis < $i) {
                                echo '<span class="star-half">★</span>';
                                } else {
                                    echo '<span class="star">★</span>';
                                }
                            } else {
                                echo '<span class="star-empty">★</span>';
                            }
                        }
                        echo '</div><br>';
                        echo '<p class="review-comment">' . $commentaireAvis . '</p>';
                        echo '</div>';
                    }
                } else {
                    echo '<p>Aucun avis pour ce produit.</p>';
                }
                ?>
            </div>
        </div>
    </div>
    <script>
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
