<?php session_start(); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NOMPRODUIT - Arcania</title>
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
        <a href="Catalogue.php" class="back-link">← Retour au catalogue</a>

        <div class="product-grid">
            <!-- Image Gallery -->
            <div class="image-gallery">
                <img src="images/placeholder.jpg"
                     alt="Cristal d'Améthyste" class="main-image">
            </div>

            <!-- Product Info -->
            <div class="product-info">
                <div class="product-header">
                    <h1>Cristal d'Améthyste</h1>
                    <p class="product-category">Pierres précieuses</p>
                </div>

                <div class="price-section">
                    <p class="price">Prix unitaire: 49.99 €</p>
                    <p class="stock-status in-stock">En stock</p>
                </div>

                <div class="product-rating">
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star-empty">★</span>
                    <span class="rating-value">(4.5)</span>
                </div>

                <div class="description-section">
                    <h3>Description</h3>
                    <p class="description-text">
                        Magnifique cristal d'améthyste naturel de qualité supérieure. Parfait pour la méditation et la décoration. 
                        Cette pierre violette est réputée pour ses propriétés apaisantes et purifiantes.
                    </p>
                </div>

                <div class="specs-grid">
                    <div class="spec-item">
                        <span class="spec-label">Provenance</span>
                        <span class="spec-value">Monde magique</span>
                    </div>
                    <div class="spec-item">
                        <span class="spec-label">Taille/Volume</span>
                        <span class="spec-value">12 x 8 cm</span>
                    </div>
                    <div class="spec-item">
                        <span class="spec-label">Poids</span>
                        <span class="spec-value">450g</span>
                    </div>
                </div>

                <div class="variants-section">
                    <h3>Variantes disponibles:</h3>
                    <div class="variant-option">
                        <input type="radio" id="variant1" name="variant" value="standard" checked>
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
                        <p class="total-price">49.99 €</p>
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