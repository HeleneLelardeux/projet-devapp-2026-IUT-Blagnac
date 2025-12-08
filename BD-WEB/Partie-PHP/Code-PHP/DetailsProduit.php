<?php 
session_start();
include 'include/connect.inc.php'; // Inclure le fichier de connexion à la base de données

// Vérifier si l'ID du produit est passé dans l'URL
if (isset($_GET['idProduit'])) {
    $idProduit = $_GET['idProduit'];

    // Requête pour récupérer les détails du produit
    $sql = "SELECT p.*, c.libelleCate AS sousLibelleCate, pc.libelleCate AS parentLibelleCate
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
        $sousCategorieProduit = isset($ligne['sousLibelleCate']) ? $ligne['sousLibelleCate'] : '';
        $categorieProduit = '';
        if (isset($ligne['parentLibelleCate']) && $ligne['parentLibelleCate'] !== null && $ligne['parentLibelleCate'] !== '') {
            $categorieProduit = $ligne['parentLibelleCate'];
        } else {
            // Si pas de parent, utiliser la catégorie courante
            $categorieProduit = $sousCategorieProduit;
        }
        $categorieProduit = htmlspecialchars($categorieProduit);
        $sousCategorieProduit = htmlspecialchars($sousCategorieProduit);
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
    <title>Arcania - <?php echo $libelleProduit; ?></title>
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
                    <p class="product-category"><?php echo $categorieProduit; ?> - <?php echo $sousCategorieProduit; ?></p>
                </div>

                <div class="price-section">
                    <p class="price">Prix unitaire : <?php echo $prixUnitaire; ?> €</p>
                    <p class="stock-status <?php echo ($stockProduit > 0) ? 'in-stock' : 'out-of-stock'; ?>">
                        <?php echo ($stockProduit > 0) ? 'En stock' : 'Rupture de stock'; ?>
                    </p>
                </div>

                <div class="product-rating">
                    <?php
                    for ($i = 1; $i <= 5; $i++) {
                        if ($i <= $noteMoyenne * 5) {
                            if ($i - 0.5 <= $noteMoyenne * 5 && $noteMoyenne * 5 < $i) {
                               echo '<span class="star-half">★</span>';
                            } else {
                                echo '<span class="star">★</span>';
                            }
                        } else {
                            echo '<span class="star-empty">★</span>';
                        }
                    }
                    ?>
                    <span class="rating-value">(<?php echo $noteMoyenne*5; ?>)</span>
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

                <!-- Visible que pour "Potions et Élixirs" -->
                <?php if ($categorieProduit === 'Potions et Élixirs') { ?>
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

                    <div class="quantity-section">
                        <div class="quantity-selector">
                            <input type="number" name="quantite" value="1" min="1" max="<?php echo $stockProduit; ?>" class="quantity-input" style="width: 50px; text-align: center;">
                        </div>

                        <div class="total-section">
                            <p>Sous-total: <span class="total-price"><?php echo $sousTotal; ?> €</span></p>
                        </div>
                    </div>

                    <button type="submit" class="btn-add-cart">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 000-4z"></path>
                        </svg>
                        Ajouter au panier
                    </button>
                </form>
            </div>
        </div>
    </div>
    <script>
        const quantiteInput = document.querySelector('.quantity-input');
        const totalSpan = document.querySelector('.total-price');

        // prix brut NON formaté (nombre réel)
        const prixUnitaire = <?php echo $ligne['prixProduit']; ?>;

        quantiteInput.addEventListener('input', () => {
            let qte = parseInt(quantiteInput.value);
            if (!qte || qte < 1) qte = 1;

            let total = (prixUnitaire * qte).toFixed(2);
            total = total.replace('.', ','); // format français

            totalSpan.textContent = total + " €";
        });
    </script>
</body>

<link rel="stylesheet" href="CSS/footer.css">
<?php include 'include/footer.php'; ?>

</html>
