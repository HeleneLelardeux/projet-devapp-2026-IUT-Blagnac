<?php 
session_start();
include 'include/connect.inc.php'; // Inclure le fichier de connexion à la base de données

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
                        if (isset($produitSimilaire['parentLibelleCate']) && $produitSimilaire['parentLibelleCate'] !== null && $produitSimilaire['parentLibelleCate'] !== '') {
                            $categorieProduit = $produitSimilaire['parentLibelleCate'];
                        } else {
                            $categorieProduit = $sousCategorieProduit;
                        }
                        $categorieProduit = htmlspecialchars($categorieProduit);
                        $sousCategorieProduit = htmlspecialchars($sousCategorieProduit);
                        $photoProduit = htmlspecialchars($produitSimilaire['photoProduit']);
                        $noteMoyenne = $produitSimilaire['noteMoyenne'] ?? 0;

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
                            <a href="DetailsProduit.php?idProduit=' . $idProduitSim . '"><img src="' . $photoProduit . '" alt="Image ' . $libelleProduit . '" class="product-image"></a>
                            <a href="DetailsProduit.php?idProduit=' . $idProduitSim . '"><h3 class="product-name">' . $libelleProduit . '</h3></a>
                            <p class="product-price">' . $prixProduit . ' €</p>
                            <p class="product-category">Catégorie : ' . $categorieProduit . '</p>
                            <p class="product-category">Sous-catégorie : ' . $sousCategorieProduit . '</p>
                            <p class="product-description">' . $descriptionProduit . '</p>
                            <div class="product-rating">
                                ' . $stars . ' (' . $nbAvis . ' avis)
                            </div>
                            <a href="#buy" class="btn-buy">Acheter</a>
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
            <h3>Avis Clients</h3>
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
