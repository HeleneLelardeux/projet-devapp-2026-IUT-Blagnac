<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcania - Produits magiques</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
	
	
	<!-- CSS pour le header -->
	<link rel="stylesheet" href="CSS/general.css">
	
	<!-- CSS pour le header -->
	<link rel="stylesheet" href="CSS/header.css">
	
	<!-- CSS pour la page index -->
	<link rel="stylesheet" href="CSS/index.css">
	
	<!-- CSS pour l'affichage des produits -->
	<link rel="stylesheet" href="CSS/produits.css">

</head>
<body>
	<?php include 'include/header.php'; ?>

	</br>

	<!-- Section Catalogue -->
    <section class="cta-section">
        <div class="cta-banner">
            <h2>Bienvenue chez Arcania</h2>
            <p>Découvrez notre collection exceptionnelle de pierres précieuses et semi-précieuses du monde entier</p>
            <a href="Catalogue.php" class="btn-cta">Découvrir le catalogue</a>
        </div>
    </section>

    <!-- Section Produits-->
    <section class="products-section" id="catalogue">
        <div class="section-header">
            <h2>Nos Produits Phares</h2>
            <a href="Catalogue.php">Voir tout le catalogue →</a>
        </div>

        <div class="products-grid">
            <!-- Product 1 -->
            <div class="product-card">
                <img src="images/placeholder.jpg" 
                     alt="Cristal d'Améthyste" class="product-image">
                <h3 class="product-name">Cristal d'Améthyste</h3>
                <p class="product-price">49.99 €</p>
                <p class="product-category">Catégorie: Cristaux</p>
                <p class="product-description">Magnifique cristal d'améthyste naturel de qualité supérieure. Parfait pour la méditation et la décoration.</p>
                <div class="product-rating">
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star-empty">★</span>
                </div>
                <a href="#buy" class="btn-buy">Acheter</a>
                <a href="Details.php" class="btn-details">Détails</a>
            </div>

            <!-- Product 2 -->
            <div class="product-card">
                <img src="https://images.unsplash.com/photo-1610701596007-11502861dcfa?w=400&h=400&fit=crop" 
                     alt="Pierre de Jade" class="product-image">
                <h3 class="product-name">Pierre de Jade</h3>
                <p class="product-price">35.50 €</p>
                <p class="product-category">Catégorie: Jade</p>
                <p class="product-description">Pierre de jade authentique aux nuances vertes profondes. Symbole de sagesse et de sérénité.</p>
                <div class="product-rating">
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star">★</span>
                </div>
                <a href="#buy" class="btn-buy">Acheter</a>
                <a href="Details.php" class="btn-details">Détails</a>
            </div>

            <!-- Product 3 -->
            <div class="product-card">
                <img src="images/placeholder.jpg"
                     alt="Quartz Rose" class="product-image">
                <h3 class="product-name">Quartz Rose</h3>
                <p class="product-price">28.90 €</p>
                <p class="product-category">Catégorie: Quartz</p>
                <p class="product-description">Quartz rose délicat, pierre de l'amour et de l'harmonie. Idéal pour créer une atmosphère apaisante.</p>
                <div class="product-rating">
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star-empty">★</span>
                </div>
                <a href="#buy" class="btn-buy">Acheter</a>
                <a href="Details.php" class="btn-details">Détails</a>
            </div>

            <!-- Product 4 - Out of Stock -->
            <div class="product-card">
                <div class="out-of-stock">
                    <img src="https://images.unsplash.com/photo-1611080626919-7cf5a9dbab5b?w=400&h=400&fit=crop" 
                         alt="Citrine Naturelle" class="product-image">
                </div>
                <h3 class="product-name">Citrine Naturelle</h3>
                <p class="product-price">55.00 €</p>
                <p class="product-category">Catégorie: Quartz</p>
                <p class="product-description">Citrine naturelle aux tons dorés éclatants. Pierre d'abondance et de prospérité.</p>
                <div class="product-rating">
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star">★</span>
                </div>
                <button class="btn-buy btn-unavailable" disabled>Non disponible</button>
                <a href="Details.php" class="btn-details">Détails</a>
            </div>

            <!-- Product 5 -->
            <div class="product-card">
                <img src="images/placeholder.jpg"
                     alt="Lapis Lazuli" class="product-image">
                <h3 class="product-name">Lapis Lazuli</h3>
                <p class="product-price">38.50 €</p>
                <p class="product-category">Catégorie: Lapis</p>
                <p class="product-description">Lapis lazuli d'un bleu profond parsemé de pyrite dorée. Pierre royale associée à la sagesse.</p>
                <div class="product-rating">
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star-empty">★</span>
                </div>
                <a href="#buy" class="btn-buy">Acheter</a>
                <a href="Details.php" class="btn-details">Détails</a>
            </div>

            <!-- Product 6 -->
            <div class="product-card">
                <img src="images/hum.jpeg"
                     alt="Agate Géode" class="product-image">
                <h3 class="product-name">Agate Géode</h3>
                <p class="product-price">62.00 €</p>
                <p class="product-category">Catégorie: Agate</p>
                <p class="product-description">Magnifique géode d'agate avec des cristaux intérieurs étincelants. Pièce unique de collection.</p>
                <div class="product-rating">
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star">★</span>
                    <span class="star">★</span>
                </div>
                <a href="#buy" class="btn-buy">Acheter</a>
                <a href="Details.php" class="btn-details">Détails</a>
            </div>
        </div>
    </section>
</body>

<link rel="stylesheet" href="CSS/footer.css">
<?php include 'include/footer.php'; ?>

</html>