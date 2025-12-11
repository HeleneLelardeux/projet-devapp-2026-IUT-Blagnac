<!-- icone de page -->
<link rel="icon" type="image/png" href="../images/ArcLogo.png">

<!-- Header -->
<header>
    <div class="header-container">
        <?php if (isset($_SESSION["role"]) && $_SESSION["role"] === "administrateur"): ?>
            <div class ="logo">
				<img src="images/Arcania.png" alt="Logo Arcania" class="logo">
		    </div>
            <nav>
                <a href="gestionProduit.php">Gestion des produits</a>
                <a href="???.php">???</a>
                <a href="???.php">???</a>
            </nav>

            <div class="header-actions">
        <?php else: ?>
            <div class ="logo">
                <a href="index.php">
                    <img src="images/Arcania.png" alt="Logo Arcania" class="logo">
                </a>
            </div>
            <nav>
                <a href="Catalogue.php">Catalogue</a>
            </nav>

            <div class="search-bar">
                <form action="Catalogue.php" method="get" class="search-form">
                    <input type="text" name="q" placeholder="Rechercher..." value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
                </form>
            </div>

            <nav>
                <a href="Contact.php">Contacts</a>
                <a href="SuiviCommande.php">Suivis des commandes</a>
            </nav>

            <div class="header-actions">
                <a href="Panier.php" class="btn-cart">
                    <img src="images/panier.png" alt="Panier" class="icon-cart">
                    Accéder au panier
                </a>
        <?php endif; ?>
            <?php
            if (!isset($_SESSION["nom"])) {
                // Pas connecté donc bouton de connexion
                echo '<a href="FormConnexion.php" class="btn-cart">';
                echo '<img src="images/compte.png" alt="Connexion" class="icon-cart">';
                echo 'Connexion</a>';
            } else if (isset($_SESSION["role"]) && $_SESSION["role"] === "administrateur") {
                echo '<a href="ConsoleAdmin.php" class="user-avatar btn-cart">Ad</a>';
            } else {
                // Session active - vers la page compte
                echo '<a href="Compte.php" class="user-avatar btn-cart"></a>';
            }
            ?>
		</div>
    </div>
</header>