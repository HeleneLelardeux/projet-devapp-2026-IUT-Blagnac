<?php session_start(); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcania - Catalogue</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <!-- CSS pour le header -->
    <link rel="stylesheet" href="CSS/general.css">
    <link rel="stylesheet" href="CSS/header.css">
    <link rel="stylesheet" href="CSS/produits.css">
    <link rel="stylesheet" href="CSS/footer.css">

    <style>
        html, body { height: 100%; margin: 0; }
        body { display: flex; flex-direction: column; min-height: 100vh; }
        .page-content { flex: 1; }
    </style>
</head>
<body>
    <?php include 'include/header.php'; ?>
    <?php include 'include/connect.inc.php'; ?>

    <!-- Section Regroupement (barre nouveautés, objets de collection, équipements) -->
    <section class="groupement-section">
        <div class="groupement-list">
            <?php
            // Préparer la requête SQL pour récupérer les regroupements
            $sql_groupement = "SELECT * FROM REGROUPEMENT";
            $pdostat_groupement = $conn->prepare($sql_groupement);
            $pdostat_groupement->execute();

            // Afficher les regroupements dans un menu
            while ($regroupement = $pdostat_groupement->fetch()) {
                $idRegroupement = $regroupement['idRegroupement'];
                $libelleRegroupement = htmlspecialchars($regroupement['libelleRegroup']);
                echo '<a href="Catalogue.php?idRegroupement=' . $idRegroupement . '" class="groupement-link">' . $libelleRegroupement . '</a>';
            }
            ?>
        </div>
    </section>

    <div class="page-content">
        <?php
            // Récupérer les régions distinctes pour le filtre (toujours disponible)
            $regStmt = $conn->query("SELECT DISTINCT regionOrigine FROM PRODUIT WHERE regionOrigine IS NOT NULL AND regionOrigine <> '' ORDER BY regionOrigine");
            $regions = $regStmt->fetchAll(PDO::FETCH_COLUMN);

            // Valeurs actuelles des filtres (méthode GET) — cast en int pour sécurité
            $selCategory = isset($_GET['category']) && $_GET['category'] !== '' ? intval($_GET['category']) : '';
            $selSubcategory = isset($_GET['subcategory']) && $_GET['subcategory'] !== '' ? intval($_GET['subcategory']) : '';
            $selRegion = isset($_GET['region']) ? $_GET['region'] : '';
            $priceMin = isset($_GET['price_min']) ? $_GET['price_min'] : '';
            $priceMax = isset($_GET['price_max']) ? $_GET['price_max'] : '';
            $noteOrder = isset($_GET['note_order']) ? $_GET['note_order'] : '';
            $priceOrder = isset($_GET['price_order']) ? $_GET['price_order'] : '';

            // Terme de recherche par nom de produit
            $q = isset($_GET['q']) ? trim($_GET['q']) : '';

            // Récupérer les catégories top-level (parents)
            $catStmt = $conn->query("SELECT idCategorie, libelleCate FROM CATEGORIE WHERE idCategorieParent IS NULL ORDER BY libelleCate");
            $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

            // Récupérer toutes les sous-catégories (utilisé côté client pour filtrage dynamique)
            $allSubStmt = $conn->query("SELECT idCategorie, libelleCate, idCategorieParent FROM CATEGORIE WHERE idCategorieParent IS NOT NULL ORDER BY libelleCate");
            $allSubcategories = $allSubStmt->fetchAll(PDO::FETCH_ASSOC);

            // Si une sous-catégorie est fournie mais pas la catégorie, récupérer son parent pour pré-sélection
            if ($selSubcategory !== '' && $selCategory === '') {
                $parentStmt = $conn->prepare("SELECT idCategorieParent FROM CATEGORIE WHERE idCategorie = :id");
                $parentStmt->execute([':id' => $selSubcategory]);
                $parentId = $parentStmt->fetchColumn();
                if ($parentId !== false && $parentId !== null) {
                    $selCategory = intval($parentId);
                }
            }

            // Récupérer les sous-catégories selon la catégorie sélectionnée (sinon afficher toutes les sous-catégories)
            if ($selCategory !== '') {
                $subStmt = $conn->prepare("SELECT idCategorie, libelleCate FROM CATEGORIE WHERE idCategorieParent = :parent ORDER BY libelleCate");
                $subStmt->execute([':parent' => $selCategory]);
                $subcategories = $subStmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                // Pas de catégorie sélectionnée : afficher toutes les sous-catégories
                $subStmt = $conn->query("SELECT idCategorie, libelleCate, idCategorieParent FROM CATEGORIE WHERE idCategorieParent IS NOT NULL ORDER BY libelleCate");
                $subcategories = $subStmt->fetchAll(PDO::FETCH_ASSOC);
            }
        ?>

        <!-- Section filtres -->
        <section class="filters-section">
            <form method="get" id="filters-form" class="filters-form">
                <div class="filter-row">
                    <label for="category">Catégorie</label>
                    <select name="category" id="category" class="filter-select">
                        <option value="">Toutes</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?php echo htmlspecialchars($c['idCategorie']); ?>" <?php echo ($selCategory !== '' && $selCategory == $c['idCategorie']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['libelleCate']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-row">
                    <label for="subcategory">Sous-catégorie</label>
                    <select name="subcategory" id="subcategory" class="filter-select">
                        <option value="">Toutes</option>
                        <?php foreach ($subcategories as $sc): ?>
                            <option value="<?php echo htmlspecialchars($sc['idCategorie']); ?>" <?php echo ($selSubcategory !== '' && $selSubcategory == $sc['idCategorie']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($sc['libelleCate']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-row">
                    <label for="region">Région d'origine</label>
                    <select name="region" id="region" class="filter-select">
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
                    <input type="number" step="1.00" name="price_min" id="price_min" value="<?php echo htmlspecialchars($priceMin); ?>" class="filter-input">
                </div>

                <div class="filter-row">
                    <label for="price_max">Prix max (€)</label>
                    <input type="number" step="1.00" name="price_max" id="price_max" value="<?php echo htmlspecialchars($priceMax); ?>" class="filter-input">
                </div>

                <div class="filter-row">
                    <label for="note_order">Trier par note</label>
                    <select name="note_order" id="note_order" class="filter-select">
                        <option value="">Aucun</option>
                        <option value="desc" <?php echo ($noteOrder === 'desc') ? 'selected' : ''; ?>>Du plus élevé au plus faible</option>
                        <option value="asc" <?php echo ($noteOrder === 'asc') ? 'selected' : ''; ?>>Du plus faible au plus élevé</option>
                    </select>
                </div>

                <div class="filter-row">
                    <label for="price_order">Trier par prix</label>
                    <select name="price_order" id="price_order" class="filter-select">
                        <option value="">Aucun</option>
                        <option value="asc" <?php echo ($priceOrder === 'asc') ? 'selected' : ''; ?>>Prix croissant</option>
                        <option value="desc" <?php echo ($priceOrder === 'desc') ? 'selected' : ''; ?>>Prix décroissant</option>
                    </select>
                </div>

                <div class="filter-row buttons">
                <div class="filter-row">
                    <label>Type :</label>
                    <label>
                        <input type="checkbox" name="type_packs" value="1" id="type_packs" <?php if(isset($_GET['type_packs']) && $_GET['type_packs'] == '1') echo 'checked'; ?>>
                        Packs
                    </label>
                </div>
                
                <div class="filter-row buttons">
                    <button type="submit" class="btn-apply">Appliquer</button>
                    <a href="Catalogue.php" class="btn-clear">Réinitialiser</a>
                </div>
            </form>
        </section>

        <script>
        (function(){
            const allSubcats = <?php echo json_encode(isset($allSubcategories) ? $allSubcategories : []); ?>;
            const categorySelect = document.getElementById('category');
            const subSelect = document.getElementById('subcategory');
            function clearSubOptions(){
                subSelect.innerHTML = '<option value="">Toutes</option>';
            }
            function populateSubOptions(subs, selectedId){
                clearSubOptions();
                subs.forEach(function(s){
                    var opt = document.createElement('option');
                    opt.value = s.idCategorie;
                    opt.textContent = s.libelleCate;
                    if (selectedId !== '' && String(selectedId) === String(s.idCategorie)) opt.selected = true;
                    subSelect.appendChild(opt);
                });
            }
            function onCategoryChange(){
                var cat = categorySelect.value;
                var filtered = (cat === '') ? allSubcats : allSubcats.filter(function(s){ return String(s.idCategorieParent) === String(cat); });
                populateSubOptions(filtered, subSelect.value);
            }
            categorySelect.addEventListener('change', onCategoryChange);
            onCategoryChange();
        })();
        </script>

        <?php
            // Construction dynamique de la requête produits selon les filtres
            $sql = "SELECT p.*, c.libelleCate AS sousLibelleCate, pc.libelleCate AS parentLibelleCate,
                    (SELECT COUNT(*) FROM AVIS WHERE idProduit = p.idProduit) AS nbAvis,
                    p.stockProduit
                    FROM PRODUIT p
                    LEFT JOIN CATEGORIE c ON p.idCategorie = c.idCategorie
                    LEFT JOIN CATEGORIE pc ON c.idCategorieParent = pc.idCategorie";
            $where = [];
            $params = [];

            // Filtrage par regroupement
            if (isset($_GET['idRegroupement'])) {
                $idRegroupement = $_GET['idRegroupement'];
                $where[] = "p.idRegroupement = :idRegroupement";
                $params[':idRegroupement'] = $idRegroupement;
            }

            // Autres filtres (catégorie, sous-catégorie, région, prix, recherche texte, etc.)
            if ($selSubcategory !== '') {
                $where[] = "p.idCategorie = :idSubCate";
                $params[':idSubCate'] = $selSubcategory;
            } elseif ($selCategory !== '') {
                $where[] = "(c.idCategorie = :idCate OR c.idCategorieParent = :idCate)";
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
            if ($q !== '') {
                $where[] = "p.libelleProduit LIKE :q";
                $params[':q'] = "%$q%";
            }

            if (!empty($where)) {
                $sql .= ' WHERE ' . implode(' AND ', $where);
            }

            // Tri
            if ($priceOrder === 'desc') {
                $sql .= ' ORDER BY p.prixProduit DESC';
            } elseif ($priceOrder === 'asc') {
                $sql .= ' ORDER BY p.prixProduit ASC';
            } elseif ($noteOrder === 'desc') {
                $sql .= ' ORDER BY p.noteMoyenne DESC';
            } elseif ($noteOrder === 'asc') {
                $sql .= ' ORDER BY p.noteMoyenne ASC';
            }

            $pdostat = $conn->prepare($sql);
            $pdostat->execute($params);

            // Affichage des produits
            $results = $pdostat->fetchAll(PDO::FETCH_ASSOC);
            $nbProduits = count($results);
            // Affichage du nombre de produits trouvés dans le titre principal
            $nbAffiche = $nbProduits;
            $mot = 'produit' . ($nbAffiche > 1 ? 's' : '');
            if (isset($_GET['type_packs']) && $_GET['type_packs'] == '1') {
                $sqlPacksCount = "SELECT COUNT(*) FROM COMPOSITION_PRODUIT";
                $nbPacks = $conn->query($sqlPacksCount)->fetchColumn();
                $nbAffiche = $nbPacks;
                $mot = 'pack' . ($nbAffiche > 1 ? 's' : '');
            }
            echo '<section class="products-section" id="catalogue"><h2>Catalogue (' . $nbAffiche . ' ' . $mot . ')</h2>';

            if (empty($results) && (!isset($_GET['type_packs']) || $_GET['type_packs'] != '1')) {
                echo '<div class="products-empty" style="padding:20px;text-align:center;">
                        <p>Aucun produit ne correspond aux filtres sélectionnés.</p>
                      </div>';
            } else {
                echo '<div class="products-grid">';
                foreach ($results as $ligne) {
                    $idProduit = $ligne['idProduit'];
                    $libelleProduit = htmlspecialchars($ligne['libelleProduit']);
                    $descriptionProduit = htmlspecialchars($ligne['descriptionProduit']);
                    $prixProduit = number_format($ligne['prixProduit'], 2, ',', ' '); 
                    $nbAvis = $ligne['nbAvis'];
                    $sousCategorieProduit = isset($ligne['sousLibelleCate']) ? $ligne['sousLibelleCate'] : '';
                    $categorieProduit = '';
                    // Remonter jusqu'à la catégorie racine pour chaque produit
                    $idCategorieCourante = $ligne['idCategorie'];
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
                    $photoProduit = htmlspecialchars($ligne['photoProduit']);
                    $noteMoyenne = $ligne['noteMoyenne'];
                    $stockProduit = $ligne['stockProduit'];

                    $stars = '';
                    for ($i = 1; $i <= 5; $i++) {
                        if ($i <= $noteMoyenne) {
                            $stars .= ($i - 0.5 <= $noteMoyenne && $noteMoyenne < $i) ? '<span class="star-half">★</span>' : '<span class="star">★</span>';
                        } else {
                            $stars .= '<span class="star-empty">★</span>';
                        }
                    }
                    // Afficher les produits si la checkbox des packs n'est PAS cochée (paramètre absent ou différent de '1')
                    if (!isset($_GET['type_packs']) || $_GET['type_packs'] != '1') {
                        echo '
                            <div class="product-card">
                                <a href="DetailsProduit.php?idProduit=' . $idProduit . '">
                                    <div class="product-image-wrapper ' . ($stockProduit <= 0 ? 'out-of-stock' : '') . '">
                                        <img src="' . $photoProduit . '" alt="Image ' . $libelleProduit . '" class="product-image">
                                    </div>
                                </a>
                                <a href="DetailsProduit.php?idProduit=' . $idProduit . '"><h3 class="product-name">' . $libelleProduit . '</h3></a>
                                <p class="product-price">' . $prixProduit . ' €</p>
                                <p class="product-category">Catégorie : ' . $categorieProduit . '</p>
                                <p class="product-description">' . $descriptionProduit . '</p>
                                <div class="product-rating">
                                    ' . $stars . ' (' . ($nbAvis) . ' avis)
                                </div>
                                ' . ((isset($_SESSION["role"]) && $_SESSION["role"] === "administrateur")
                                    ? ''
                                    : ($stockProduit > 0 
                                        ? '<form method="post" action="Panier.php" style="display:inline;margin:0;padding:0;">
                                                <input type="hidden" name="action" value="ajouter">
                                                <input type="hidden" name="idProduit" value="' . $idProduit . '">
                                                <input type="hidden" name="quantite" value="1">
                                                <button type="submit" class="btn-buy">Acheter</button>
                                           </form>' 
                                        : '<button class="btn-buy btn-unavailable" disabled>Indisponible</button>')) . '
                                <a href="DetailsProduit.php?idProduit=' . $idProduit . '" class="btn-details">Détails</a>
                            </div>';
                    }
    
                }
                    if (isset($_GET['type_packs']) && $_GET['type_packs'] == '1') {
                        // --- AFFICHAGE DES PACKS ---
                        // Récupérer tous les packs (COMPOSITION_PRODUIT)
                        $sqlPacks = "SELECT cp.idProduitParent, cp.idProduitEnfant, p1.libelleProduit AS nomParent, p2.libelleProduit AS nomEnfant, p1.prixProduit AS prixParent, p2.prixProduit AS prixEnfant, p1.stockProduit AS stockParent, p2.stockProduit AS stockEnfant
                                    FROM COMPOSITION_PRODUIT cp
                                    JOIN PRODUIT p1 ON cp.idProduitParent = p1.idProduit
                                    JOIN PRODUIT p2 ON cp.idProduitEnfant = p2.idProduit";
                        $packs = $conn->query($sqlPacks)->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($packs as $pack) {
                            $nomPack = 'Pack ' . htmlspecialchars($pack['nomParent']) . ' - ' . htmlspecialchars($pack['nomEnfant']);
                            $prixPack = ($pack['prixParent'] * 0.95 + $pack['prixEnfant']) * 0.95;
                            $prixPackAff = number_format($prixPack, 2, ',', ' ');
                            $stockPack = min($pack['stockParent'], $pack['stockEnfant']);
                            // Récupérer les images des deux produits du pack
                            $imgParent = $conn->query("SELECT photoProduit FROM PRODUIT WHERE idProduit = " . intval($pack['idProduitParent']))->fetchColumn();
                            $imgEnfant = $conn->query("SELECT photoProduit FROM PRODUIT WHERE idProduit = " . intval($pack['idProduitEnfant']))->fetchColumn();
                            echo '<div class="product-card">';
                            echo '<div class="pack-images-superpose" style="position:relative;width:180px;height:180px;margin:auto;margin-bottom:10px;">';
                            echo '<img src="' . htmlspecialchars($imgParent) . '" alt="Image parent" style="width:140px;height:140px;object-fit:cover;position:absolute;left:-30px;top:40px;z-index:1;border-radius:10px;box-shadow:0 2px 8px #0002;border:1px solid #000;">';
                            echo '<img src="' . htmlspecialchars($imgEnfant) . '" alt="Image enfant" style="width:140px;height:140px;object-fit:cover;position:absolute;left:70px;top:0;z-index:2;border-radius:10px;box-shadow:0 2px 8px #0002;border:1px solid #000;">';
                            echo '</div>';
                            echo '<h3 class="product-name">' . $nomPack . '</h3>';
                            echo '<p class="product-price">' . $prixPackAff . ' €</p>';
                            // Calcul du prix remisé pour chaque produit (5% de réduction)
                            $prixParentRemise = round($pack['prixParent'] * 0.95, 2);
                            $prixEnfantRemise = round($pack['prixEnfant'] * 0.95, 2);
                            if ($stockPack > 0) {
                                echo '<form method="post" action="Panier.php" style="display:inline;margin:0;padding:0;">';
                                echo '<input type="hidden" name="action" value="ajouter_pack">';
                                echo '<input type="hidden" name="idProduitParent" value="' . $pack['idProduitParent'] . '">';
                                echo '<input type="hidden" name="idProduitEnfant" value="' . $pack['idProduitEnfant'] . '">';
                                echo '<input type="hidden" name="nomPack" value="' . htmlspecialchars($nomPack) . '">';
                                echo '<input type="hidden" name="prixPack" value="' . $prixPack . '">';
                                echo '<input type="hidden" name="quantite" value="1">';
                                echo '<button type="submit" class="btn-buy">Acheter le pack</button>';
                                echo '</form>';
                            } else {
                                echo '<button class="btn-buy btn-unavailable" disabled>Indisponible</button>';
                            }
                            echo '</div>';
                        }
                    }
                echo '</div>';
            }
            echo '</section>';
        ?>
    </div>

    <?php include 'include/footer.php'; ?>
</body>
</html>
