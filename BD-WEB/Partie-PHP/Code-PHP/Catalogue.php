<?php session_start(); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalogue - Arcania</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    
	<!-- CSS pour le header -->
	<link rel="stylesheet" href="CSS/general.css">
	
	<!-- CSS pour le header -->
	<link rel="stylesheet" href="CSS/header.css">
	
	<!-- CSS pour la page index -->
	<link rel="stylesheet" href="CSS/produits.css">
	
	
</head>
<body>
    <?php include 'include/header.php'; ?>
    <?php include 'include/connect.inc.php'; ?>

    <?php
        // Récupérer les catégories pour le filtre
        $catStmt = $conn->query("SELECT idCategorie, libelleCate FROM CATEGORIE ORDER BY libelleCate");
        $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

        // Récupérer les régions distinctes pour le filtre (adapter le nom de colonne si nécessaire)
        $regStmt = $conn->query("SELECT DISTINCT regionOrigine FROM PRODUIT WHERE regionOrigine IS NOT NULL AND regionOrigine <> '' ORDER BY regionOrigine");
        $regions = $regStmt->fetchAll(PDO::FETCH_COLUMN);

        // Valeurs actuelles des filtres (méthode GET)
        $selCategory = isset($_GET['category']) ? $_GET['category'] : '';
        $selRegion = isset($_GET['region']) ? $_GET['region'] : '';
        $priceMin = isset($_GET['price_min']) ? $_GET['price_min'] : '';
        $priceMax = isset($_GET['price_max']) ? $_GET['price_max'] : '';
        $noteOrder = isset($_GET['note_order']) ? $_GET['note_order'] : '';

    ?>

    <!-- Section filtres -->
    <section class="filters-section">
        <form method="get" id="filters-form" class="filters-form">
            <div class="filter-row">
                <label for="category">Catégorie</label>
                <select name="category" id="category">
                    <option value="">Toutes</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?php echo htmlspecialchars($c['idCategorie']); ?>" <?php echo ($selCategory == $c['idCategorie']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['libelleCate']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-row">
                <label for="region">Région d'origine</label>
                <select name="region" id="region">
                    <option value="">Toutes</option>
                    <?php foreach ($regions as $r): ?>
                        <option value="<?php echo htmlspecialchars($r); ?>" <?php echo ($selRegion == $r) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($r); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-row">
                <label for="price_min">Prix min (€)</label>
                <input type="number" step="0.01" name="price_min" id="price_min" value="<?php echo htmlspecialchars($priceMin); ?>">
            </div>

            <div class="filter-row">
                <label for="price_max">Prix max (€)</label>
                <input type="number" step="0.01" name="price_max" id="price_max" value="<?php echo htmlspecialchars($priceMax); ?>">
            </div>

            <div class="filter-row">
                <label for="note_order">Trier par note</label>
                <select name="note_order" id="note_order">
                    <option value="">Aucun</option>
                    <option value="desc" <?php echo ($noteOrder === 'desc') ? 'selected' : ''; ?>>Du plus élevé au plus faible</option>
                    <option value="asc" <?php echo ($noteOrder === 'asc') ? 'selected' : ''; ?>>Du plus faible au plus élevé</option>
                </select>
            </div>

            <div class="filter-row">
                <button type="submit" class="btn-apply">Appliquer les filtres</button>
                <a href="Catalogue.php" class="btn-clear">Réinitialiser</a>
            </div>
        </form>
    </section>

    <?php
        // Construction dynamique de la requête produits selon les filtres
        $sql = "SELECT p.*, c.libelleCate 
                FROM PRODUIT p
                LEFT JOIN CATEGORIE c ON p.idCategorie = c.idCategorie";
        $where = [];
        $params = [];

        if ($selCategory !== '') {
            $where[] = "p.idCategorie = :idCate";
            $params[':idCate'] = $selCategory;
        }
        if ($selRegion !== '') {
            $where[] = "p.regionOrigine = :region";
            $params[':region'] = $selRegion;
        }
        if ($priceMin !== '') {
            $where[] = "p.prixProduit >= :priceMin";
            $params[':priceMin'] = $priceMin;
        }
        if ($priceMax !== '') {
            $where[] = "p.prixProduit <= :priceMax";
            $params[':priceMax'] = $priceMax;
        }

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        // Tri par note si demandé (sécurité : n'utilise pas de param pour l'ordre)
        if ($noteOrder === 'desc') {
            $sql .= ' ORDER BY p.noteMoyenne DESC';
        } elseif ($noteOrder === 'asc') {
            $sql .= ' ORDER BY p.noteMoyenne ASC';
        }

        $pdostat = $conn->prepare($sql);
        $pdostat->execute($params);
        
        echo '
            <section class="products-section" id="catalogue">
                <div class="products-grid">';

        echo '
            <section class="products-section" id="catalogue">
                <div class="products-grid">';

        // Boucler à travers les résultats
        while ($ligne = $pdostat->fetch()) {
            // Récupérer les données de la ligne
            $idProduit = $ligne['idProduit'];
            $libelleProduit = htmlspecialchars($ligne['libelleProduit']);
            $descriptionProduit = htmlspecialchars($ligne['descriptionProduit']);
            $prixProduit = number_format($ligne['prixProduit'], 2, ',', ' '); // Format prix avec deux décimales
            $categorieProduit = htmlspecialchars($ligne['libelleCate']);
            $photoProduit = htmlspecialchars($ligne['photoProduit']);
            $noteMoyenne = $ligne['noteMoyenne'];
            
            // Calcul des étoiles de la note moyenne
            $stars = '';
            for ($i = 1; $i <= 5; $i++) {
                if ($i <= $noteMoyenne) {
                    $stars .= '<span class="star">★</span>';
                } else {
                    $stars .= '<span class="star-empty">★</span>';
                }
            }

            // Affichage dynamique du produit
            echo '
                <div class="product-card">
                    <a href="DetailsProduit.php?idProduit=' . $idProduit . '"><img src="' . $photoProduit . '" alt="Image ' . $libelleProduit . '" class="product-image"></a>
                    <a href="DetailsProduit.php?idProduit=' . $idProduit . '"><h3 class="product-name">' . $libelleProduit . '</h3></a>
                    <p class="product-price">' . $prixProduit . ' €</p>
                    <p class="product-category">Catégorie : ' . $categorieProduit . '</p>
                    <p class="product-description">' . $descriptionProduit . '</p>
                    <div class="product-rating">
                        ' . $stars . '
                    </div>
                    <a href="#buy" class="btn-buy">Acheter</a>
                    <a href="DetailsProduit.php?idProduit=' . $idProduit . '" class="btn-details">Détails</a>
                </div>';
        }
        echo '
            </div>
        </section>';
    ?>
</body>

<link rel="stylesheet" href="CSS/footer.css">
<?php include 'include/footer.php'; ?>

</html>