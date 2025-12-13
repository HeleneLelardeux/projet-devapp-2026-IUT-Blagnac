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
            // Préparer la requête SQL pour récupérer les 6 produits les mieux notés avec le nom de la catégorie
            $sql = "SELECT p.*, c.libelleCate,(SELECT COUNT(*) FROM AVIS WHERE idProduit = p.idProduit) AS nbAvis
                    FROM PRODUIT p
                    LEFT JOIN CATEGORIE c ON p.idCategorie = c.idCategorie
                    ORDER BY p.noteMoyenne DESC
                    LIMIT 6";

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
                $categorieProduit = htmlspecialchars($ligne['libelleCate']);
                $photoProduit = htmlspecialchars($ligne['photoProduit']);
                $noteMoyenne = $ligne['noteMoyenne'];
                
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

                // Affichage dynamique du produit
                echo '
                    <div class="product-card">
                        <a href="DetailsProduit.php?idProduit=' . $idProduit . '"><img src="' . $photoProduit . '" alt="Image ' . $libelleProduit . '" class="product-image"></a>
                        <a href="DetailsProduit.php?idProduit=' . $idProduit . '"><h3 class="product-name">' . $libelleProduit . '</h3></a>
                        <p class="product-price">' . $prixProduit . ' €</p>
                        <p class="product-category">Catégorie: ' . $categorieProduit . '</p>
                        <p class="product-description">' . $descriptionProduit . '</p>
                        <div class="product-rating">
                            ' . $stars . ' ('. ($nbAvis) .' avis)
                        </div>
                        <a href="#buy" class="btn-buy" data-id="' . $idProduit . '">Acheter</a>
                        <a href="DetailsProduit.php?idProduit=' . $idProduit . '" class="btn-details">Détails</a>
                    </div>';
            }
                echo '
                </div>';
        ?>
    </section>
</body>

<link rel="stylesheet" href="CSS/footer.css">
<?php include 'include/footer.php'; ?>

</html>

<script>
document.addEventListener('click', function(e){
    var btn = e.target.closest && e.target.closest('.products-gridI .btn-buy');
    if (!btn) return;
    e.preventDefault();
    var id = btn.getAttribute('data-id');
    if (!id) return;
    var form = document.createElement('form');
    form.method = 'POST';
    form.action = 'Panier.php';
    var fields = { action: 'ajouter', idProduit: id, quantite: '1' };
    for (var k in fields) {
        var inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = k;
        inp.value = fields[k];
        form.appendChild(inp);
    }
    document.body.appendChild(form);
    form.submit();
});
</script>