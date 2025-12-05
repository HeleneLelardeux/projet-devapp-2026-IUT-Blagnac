<?php 
session_start();
include 'include/connect.inc.php'; // Inclure le fichier de connexion à la base de données

// Vérifier si l'ID du produit est passé dans l'URL
if (isset($_GET['idProduit'])) {
    $idProduit = $_GET['idProduit'];

    // Requête pour récupérer les détails du produit
    $sql = "SELECT p.*, c.libelleCate
            FROM PRODUIT p
            LEFT JOIN CATEGORIE c ON p.idCategorie = c.idCategorie
            WHERE p.idProduit = :idProduit";
    
    $pdostat = $conn->prepare($sql);
    $pdostat->bindParam(':idProduit', $idProduit, PDO::PARAM_INT);
    $pdostat->execute();

    // Vérifier si le produit existe
    if ($ligne = $pdostat->fetch()) {
        // Récupérer les informations du produit
        $libelleProduit = htmlspecialchars($ligne['libelleProduit']);
        $descriptionProduit = htmlspecialchars($ligne['descriptionProduit']);
        $prixProduit = number_format($ligne['prixProduit'], 2, ',', ' ');
        $stockProduit = $ligne['stockProduit'];
        $photoProduit = htmlspecialchars($ligne['photoProduit']);
        $noteMoyenne = $ligne['noteMoyenne'];
        $categorieProduit = htmlspecialchars($ligne['libelleCate']);
        $tailleProduit = htmlspecialchars($ligne['tailleProduit']);
        $poidsProduit = htmlspecialchars($ligne['poidsProduit']);
        $provenanceProduit = htmlspecialchars($ligne['regionOrigine']);
    } else {
        // Si le produit n'existe pas
        echo "<p>Produit non trouvé.</p>";
        exit;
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
    <title><?php echo $libelleProduit; ?> - Arcania</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <!-- CSS général des pages -->
    <link rel="stylesheet" href="CSS/general.css">
    
    <!-- CSS pour le header -->
    <link rel="stylesheet" href="CSS/header.css">
    
    <!-- CSS pour les détails -->
    <link rel="stylesheet" href="CSS/detailsProd.css">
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
                    <p class="product-category"><?php echo $categorieProduit; ?></p>
                </div>

                <div class="price-section">
                    <p class="price">Prix unitaire: <?php echo $prixProduit; ?> €</p>
                    <p class="stock-status <?php echo ($stockProduit > 0) ? 'in-stock' : 'out-of-stock'; ?>">
                        <?php echo ($stockProduit > 0) ? 'En stock' : 'Rupture de stock'; ?>
                    </p>
                </div>

                <div class="product-rating">
                    <?php
                    for ($i = 1; $i <= 5; $i++) {
                        if ($i <= $noteMoyenne) {
                            echo '<span class="star">★</span>';
                        } else {
                            echo '<span class="star-empty">★</span>';
                        }
                    }
                    ?>
                    <span class="rating-value">(<?php echo $noteMoyenne; ?>)</span>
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
                        <span class="spec-value"><?php echo $poidsProduit; ?></span>
                    </div>
                </div>
                <div class="variants-section"> 
                    <h3>Variantes disponibles:</h3>
                    <div class="variant-option">
                        <input type="radio" id="variant2" name="variant" value="standard" checked> 
                        <label for="variant1">Type 1 - Standard</label>
                    </div> 
                    <div class="variant-option"> 
                        <input type="radio" id="variant2" name="variant" value="premium"> 
                        <label for="variant2">Type 2 - Premium</label> 
                    </div> 
                    <div class="variant-option"> 
                        <input type="radio" id="variant3" name="variant" value="deluxe"> 
                        <label for="variant3">Type 3 - Deluxe</label> 
                    </div>
                </div>
                <div class="quantity-section">
                    <div class="quantity-selector">
                        <button class="quantity-btn">−</button>
                        <span class="quantity-value">1</span>
                        <button class="quantity-btn">+</button>
                    </div>

                    <div class="total-section">
                        <p>Total:</p>
                        <p class="total-price"><?php echo $prixProduit; ?> €</p>
                    </div>
                </div>

                <button class="btn-add-cart">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    Ajouter au panier
                </button>
            </div>
        </div>
    </div>
</body>

<link rel="stylesheet" href="CSS/footer.css">
<?php include 'include/footer.php'; ?>

</html>