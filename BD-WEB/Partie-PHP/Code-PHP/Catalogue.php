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
                <!-- Menu déroulant Catégories avec sous-catégories imbriquées -->
                <div class="filter-row">
                    <label>Catégories</label>
                    <div class="dropdown-menu-categories">
                        <button type="button" class="dropdown-toggle" id="category-toggle">
                            <span id="category-label">Toutes les catégories</span>
                            <svg width="12" height="8" viewBox="0 0 12 8" fill="none">
                                <path d="M1 1L6 6L11 1" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                        </button>
                        <div class="dropdown-menu" id="category-menu">
                            <a href="#" class="menu-item" data-category="" data-subcategory="">
                                <span class="menu-label">Toutes les catégories</span>
                            </a>
                            <?php foreach ($categories as $c): ?>
                                <div class="menu-item-group">
                                    <a href="#" class="menu-item menu-parent" data-category="<?php echo htmlspecialchars($c['idCategorie']); ?>" data-subcategory="">
                                        <span class="menu-label"><?php echo htmlspecialchars($c['libelleCate']); ?></span>
                                        <svg width="6" height="10" viewBox="0 0 6 10" fill="none" class="arrow-icon">
                                            <path d="M1 1L5 5L1 9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                        </svg>
                                    </a>
                                    <?php
                                    // Récupérer les sous-catégories de cette catégorie
                                    $subStmt = $conn->prepare("SELECT idCategorie, libelleCate FROM CATEGORIE WHERE idCategorieParent = :parent ORDER BY libelleCate");
                                    $subStmt->execute([':parent' => $c['idCategorie']]);
                                    $subs = $subStmt->fetchAll(PDO::FETCH_ASSOC);
                                    if (!empty($subs)): ?>
                                        <div class="submenu">
                                            <?php foreach ($subs as $sub): ?>
                                                <div class="menu-item-group">
                                                    <a href="#" class="menu-item menu-subitem" data-category="" data-subcategory="<?php echo htmlspecialchars($sub['idCategorie']); ?>">
                                                        <span class="menu-label"><?php echo htmlspecialchars($sub['libelleCate']); ?></span>
                                                        <svg width="6" height="10" viewBox="0 0 6 10" fill="none" class="arrow-icon">
                                                            <path d="M1 1L5 5L1 9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                                        </svg>
                                                    </a>
                                                    <?php
                                                    // Récupérer les sous-sous-catégories
                                                    $subsubStmt = $conn->prepare("SELECT idCategorie, libelleCate FROM CATEGORIE WHERE idCategorieParent = :parent ORDER BY libelleCate");
                                                    $subsubStmt->execute([':parent' => $sub['idCategorie']]);
                                                    $subsubs = $subsubStmt->fetchAll(PDO::FETCH_ASSOC);
                                                    if (!empty($subsubs)): ?>
                                                        <div class="submenu">
                                                            <?php foreach ($subsubs as $subsub): ?>
                                                                <a href="#" class="menu-item menu-subsubitem" data-category="" data-subcategory="<?php echo htmlspecialchars($subsub['idCategorie']); ?>">
                                                                    <span class="menu-label"><?php echo htmlspecialchars($subsub['libelleCate']); ?></span>
                                                                </a>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <!-- Champs cachés pour stocker les valeurs sélectionnées -->
                    <input type="hidden" name="category" id="category-input" value="<?php echo htmlspecialchars($selCategory); ?>">
                    <input type="hidden" name="subcategory" id="subcategory-input" value="<?php echo htmlspecialchars($selSubcategory); ?>">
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
                    <label class="label-type">Type :</label>
                    <label>
                        <input type="checkbox" name="type_packs" value="1" id="type_packs" <?php if(isset($_GET['type_packs']) && $_GET['type_packs'] == '1') echo 'checked'; ?>>
                        Packs
                    </label>
                </div>
                <div class="filter-row buttons">
                    <!-- Le bouton Appliquer est masqué car la soumission est automatique -->
                    <button type="submit" class="btn-apply" style="display:none;">Appliquer</button>
                    <a href="Catalogue.php" class="btn-clear">Réinitialiser</a>
                </div>
            </form>
        </section>

        <script>
        (function(){
            const categoryToggle = document.getElementById('category-toggle');
            const categoryMenu = document.getElementById('category-menu');
            const categoryInput = document.getElementById('category-input');
            const subcategoryInput = document.getElementById('subcategory-input');
            const categoryLabel = document.getElementById('category-label');
            const filtersForm = document.getElementById('filters-form');

            // S'assurer que le menu est bien fermé au départ
            categoryMenu.classList.remove('active');
            categoryToggle.classList.remove('active');

            // Ouvrir/Fermer le menu déroulant
            categoryToggle.addEventListener('click', function(e) {
                e.preventDefault();
                categoryMenu.classList.toggle('active');
                categoryToggle.classList.toggle('active');
            });

            // Fermer le menu quand on clique en dehors
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.dropdown-menu-categories')) {
                    categoryMenu.classList.remove('active');
                    categoryToggle.classList.remove('active');
                }
            });

            // Gérer la sélection des items du menu
            const menuItems = categoryMenu.querySelectorAll('.menu-item');
            menuItems.forEach(function(item) {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    // Récupérer les valeurs
                    const category = this.getAttribute('data-category') || '';
                    const subcategory = this.getAttribute('data-subcategory') || '';
                    
                    // Mettre à jour les inputs cachés
                    categoryInput.value = category;
                    subcategoryInput.value = subcategory;
                    
                    // Mettre à jour le label du bouton
                    const label = this.querySelector('.menu-label').textContent;
                    categoryLabel.textContent = label;
                    
                    // Marquer l'élément comme sélectionné
                    menuItems.forEach(function(m) {
                        m.classList.remove('selected');
                    });
                    this.classList.add('selected');
                    
                    // Fermer le menu
                    categoryMenu.classList.remove('active');
                    categoryToggle.classList.remove('active');
                    
                    // Soumettre le formulaire
                    filtersForm.submit();
                });
            });

            // Marquer l'élément sélectionné au chargement de la page
            const currentCategory = categoryInput.value;
            const currentSubcategory = subcategoryInput.value;
            
            menuItems.forEach(function(item) {
                const itemCat = item.getAttribute('data-category') || '';
                const itemSubcat = item.getAttribute('data-subcategory') || '';
                
                if ((currentSubcategory && itemSubcat === currentSubcategory) || 
                    (currentCategory && itemCat === currentCategory && !currentSubcategory)) {
                    item.classList.add('selected');
                    const label = item.querySelector('.menu-label').textContent;
                    categoryLabel.textContent = label;
                }
            });

            // Soumission automatique du formulaire à chaque changement de filtre (pour les autres filtres)
            const otherInputs = filtersForm.querySelectorAll('select, input[type="number"], input[type="checkbox"]');
            otherInputs.forEach(function(input) {
                input.addEventListener('change', function() {
                    filtersForm.submit();
                });
            });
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
                // Inclure les produits de la sous-catégorie et de ses sous-sous-catégories
                $idsSousSous = [];
                $stmtSousSous = $conn->prepare("SELECT idCategorie FROM CATEGORIE WHERE idCategorieParent = :idSousCat");
                $stmtSousSous->execute([':idSousCat' => $selSubcategory]);
                while ($row = $stmtSousSous->fetch(PDO::FETCH_ASSOC)) {
                    $idsSousSous[] = $row['idCategorie'];
                }
                $ids = array_merge([$selSubcategory], $idsSousSous);
                // construire des placeholders nommés pour l'inclusion
                $placeholders = [];
                foreach ($ids as $i => $v) {
                    $ph = ':idSub_' . $i;
                    $placeholders[] = $ph;
                    $params[$ph] = $v;
                }
                $in = implode(',', $placeholders);
                $where[] = "p.idCategorie IN ($in)";
            } elseif ($selCategory !== '') {
                // Inclure les produits de la catégorie principale, de ses sous-catégories et de leurs sous-sous-catégories
                $idsSous = [];
                $stmtSous = $conn->prepare("SELECT idCategorie FROM CATEGORIE WHERE idCategorieParent = :idCat");
                $stmtSous->execute([':idCat' => $selCategory]);
                while ($row = $stmtSous->fetch(PDO::FETCH_ASSOC)) {
                    $idsSous[] = $row['idCategorie'];
                }
                $idsSousSous = [];
                if (count($idsSous) > 0) {
                    $inSous = implode(',', array_fill(0, count($idsSous), '?'));
                    $stmtSousSous = $conn->prepare("SELECT idCategorie FROM CATEGORIE WHERE idCategorieParent IN ($inSous)");
                    $stmtSousSous->execute($idsSous);
                    while ($row = $stmtSousSous->fetch(PDO::FETCH_ASSOC)) {
                        $idsSousSous[] = $row['idCategorie'];
                    }
                }
                $ids = array_merge([$selCategory], $idsSous, $idsSousSous);
                // utiliser des placeholders nommés pour l'IN afin de rester en paramètres nommés
                $placeholders = [];
                foreach ($ids as $i => $v) {
                    $ph = ':idCat_' . $i;
                    $placeholders[] = $ph;
                    $params[$ph] = $v;
                }
                $in = implode(',', $placeholders);
                $where[] = "(c.idCategorie IN ($in))";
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
            echo '<section class="products-section" id="catalogue"><h2>Catalogue (' . $nbAffiche . ' ' . $mot . ')</h2><br>';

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
                                <p>Note : ' . $noteAffichee . '/5</p>
                                <div class="product-rating">
                                    ' . $stars . '<span class="product-avis">(' . ($nbAvis) . ' avis)</span>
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

    <!-- Dark mode script -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var stored = null;
        try { stored = localStorage.getItem('darkMode'); } catch (e) { stored = null; }
        var isDark = stored === 'true';
        document.body.classList.toggle('dark', isDark);
    });
    </script>
</body>
    
    <!-- CSS catalogue chargé en dernier pour surcharger les autres styles -->
    <link rel="stylesheet" href="CSS/catalogue.css">
</html>
