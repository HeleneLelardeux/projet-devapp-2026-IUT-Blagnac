<?php session_start(); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcania - Produits magiques</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
	
	
	<!-- CSS général des pages -->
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
    <?php include 'include/connect.inc.php'; ?>

	</br>

    <!-- Section Regroupement -->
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
    <?php
            // Préparer la requête SQL pour récupérer les 9 produits les mieux notés avec le nom de la catégorie
            $sql = "SELECT p.*, c.libelleCate,(SELECT COUNT(*) FROM AVIS WHERE idProduit = p.idProduit) AS nbAvis
                FROM PRODUIT p
                LEFT JOIN CATEGORIE c ON p.idCategorie = c.idCategorie
                ORDER BY p.noteMoyenne DESC, nbAvis DESC
                LIMIT 9";

            $pdostat = $conn->prepare($sql);
            $pdostat->execute();

            echo '
                    <div class="products-gridI">';

            // Boucler à travers les résultats
            while ($ligne = $pdostat->fetch()) {
                // Récupérer les données de la ligne
                $idProduit = $ligne['idProduit'];
                $libelleProduit = htmlspecialchars($ligne['libelleProduit']);
                $descriptionProduit = htmlspecialchars($ligne['descriptionProduit']);
                $prixProduit = number_format($ligne['prixProduit'], 2, ',', ' '); // Format prix avec deux décimales
                $nbAvis = $ligne['nbAvis'];
                $sousCategorieProduit = isset($ligne['libelleCate']) ? $ligne['libelleCate'] : '';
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

                // Affichage dynamique du produit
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
            echo '
            </div>';
        ?>
    </section>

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
</html>