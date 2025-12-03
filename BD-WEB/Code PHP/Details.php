<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cristal d'Améthyste - Arcania</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background-color: #f3f4f6;
            color: #1f2937;
        }

        /* Header */
        header {
            background: white;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .header-container {
            max-width: 80rem;
            margin: 0 auto;
            padding: 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
            flex-wrap: wrap;
        }

        .logo {
            height: 3rem;
            font-size: 1.5rem;
            font-weight: 600;
            color: #87CEEB;
            text-decoration: none;
        }

        nav {
            display: flex;
            gap: 2rem;
        }

        nav a {
            color: #4b5563;
            text-decoration: none;
            transition: color 0.3s;
        }

        nav a:hover {
            color: #87CEEB;
        }

        .search-bar {
            flex: 1;
            max-width: 50rem;
        }

        .search-bar input {
            width: 100%;
            background: #f3f4f6;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 0.5rem;
            outline: none;
        }

        .header-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .btn-cart {
			display: inline-flex;
			align-items: center; 
			gap: 0.5rem;
            background: #e5e7eb;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            text-decoration: none;
            color: #1f2937;
            transition: background 0.3s;
        }

		.btn-cart .icon-cart {
			width: 1.2rem;
			height: 1.2rem;
		}		

        .btn-cart:hover {
            background: #d1d5db;
        }

        .user-avatar {
            width: 2.5rem;
            height: 2.5rem;
            background: #FF8C42;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 500;
        }

        /* Product Detail Page */
        .product-container {
            max-width: 80rem;
            margin: 0 auto;
            padding: 3rem 1rem;
        }

        .back-link {
            color: #2563eb;
            text-decoration: none;
            margin-bottom: 1.5rem;
            display: inline-block;
            transition: color 0.3s;
        }

        .back-link:hover {
            color: #1d4ed8;
        }

        .product-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
        }

        /* Image Gallery */
        .image-gallery {
            position: sticky;
            top: 6rem;
            align-self: start;
        }

        .main-image {
            width: 100%;
            aspect-ratio: 1;
            object-fit: cover;
            border-radius: 0.5rem;
            background: #f3f4f6;
            margin-bottom: 1rem;
        }

        .thumbnail {
            width: 100%;
            aspect-ratio: 1;
            object-fit: cover;
            border-radius: 0.5rem;
            border: 2px solid transparent;
            cursor: pointer;
            transition: border-color 0.3s;
        }

        .thumbnail:hover {
            border-color: #2563eb;
        }

        /* Product Info */
        .product-info {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .product-header h1 {
            font-size: 1.875rem;
            margin-bottom: 0.5rem;
        }

        .product-category {
            font-size: 1.25rem;
            color: #6b7280;
        }

        .price-section {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .price {
            font-size: 1.5rem;
            font-weight: 500;
        }

        .stock-status {
            font-size: 1.25rem;
        }

        .in-stock {
            color: #16a34a;
        }

        .out-of-stock {
            color: #dc2626;
        }

        .product-rating {
            display: flex;
            gap: 0.25rem;
            align-items: center;
        }

        .star {
            color: #fbbf24;
            font-size: 1.25rem;
        }

        .star-empty {
            color: #d1d5db;
            font-size: 1.25rem;
        }

        .rating-value {
            color: #6b7280;
            margin-left: 0.5rem;
        }

        .description-section h3 {
            margin-bottom: 0.5rem;
        }

        .description-text {
            color: #4b5563;
            line-height: 1.6;
        }

        .specs-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            background: #f3f4f6;
            padding: 1rem;
            border-radius: 0.5rem;
        }

        .spec-item {
            display: flex;
            flex-direction: column;
        }

        .spec-label {
            font-size: 0.875rem;
            color: #6b7280;
            margin-bottom: 0.25rem;
        }

        .spec-value {
            font-weight: 500;
        }

        /* Variants */
        .variants-section {
            border: 1px solid #e5e7eb;
            border-radius: 0.5rem;
            padding: 1rem;
        }

        .variants-section h3 {
            margin-bottom: 0.75rem;
        }

        .variant-option {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 0;
        }

        .variant-option input[type="radio"] {
            width: 1rem;
            height: 1rem;
            cursor: pointer;
        }

        .variant-option label {
            cursor: pointer;
        }

        /* Quantity Selector */
        .quantity-section {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: #f3f4f6;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
        }

        .quantity-btn {
            background: none;
            border: none;
            font-size: 1.25rem;
            cursor: pointer;
            color: #4b5563;
            padding: 0.25rem;
            transition: color 0.3s;
        }

        .quantity-btn:hover {
            color: #2563eb;
        }

        .quantity-value {
            font-size: 1.25rem;
            min-width: 3rem;
            text-align: center;
        }

        .total-section p {
            font-size: 0.875rem;
            color: #6b7280;
            margin-bottom: 0.25rem;
        }

        .total-price {
            font-size: 1.5rem;
            font-weight: 500;
        }

        /* Add to Cart Button */
        .btn-add-cart {
            width: 100%;
            background: #7FFF00;
            color: white;
            padding: 1rem 1.5rem;
            border: none;
            border-radius: 0.5rem;
            font-weight: 500;
            font-size: 1.125rem;
            cursor: pointer;
            transition: background 0.3s;
            font-family: 'Montserrat', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
        }

        .btn-add-cart:hover {
            background: #6FEF00;
        }

        .btn-unavailable {
            background: #d1d5db;
            color: #6b7280;
            cursor: not-allowed;
        }

        .btn-unavailable:hover {
            background: #d1d5db;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .product-grid {
                grid-template-columns: 1fr;
            }

            .image-gallery {
                position: relative;
                top: 0;
            }
        }

        @media (max-width: 768px) {
            nav {
                display: none;
            }

            .search-bar {
                order: 1;
                width: 100%;
                max-width: 100%;
            }

            .product-header h1 {
                font-size: 1.5rem;
            }

            .specs-grid {
                grid-template-columns: 1fr;
            }

            .thumbnail-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }

        /* SVG Icons */
        svg {
            width: 1.5rem;
            height: 1.5rem;
        }
    </style>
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