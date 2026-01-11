<!-- icone de page -->
<link rel="icon" type="image/x-icon" href="/~R2025SAE3011/images/favicon.ico?v=2">

<!-- Header -->
<header>
    <div class="header-container">
        <div class ="logo">
            <a href="index.php">
                <img src="images/Arcania.png" alt="Logo Arcania" class="logo" id="logo-img">
            </a>
        </div>

        <nav>
            <a href="Catalogue.php">Catalogue</a>
        </nav>

        <div class="search-bar">
            <form action="Catalogue.php" method="get" class="search-form">
                <input type="text" name="q" placeholder="Rechercher un produit..." value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
            </form>
        </div>

        <?php if (isset($_SESSION["role"]) && $_SESSION["role"] === "administrateur"): ?>
            <nav>
                <a href="gestionProduit.php">Gestion des produits</a>
                <a href="gestionCategorie.php">Gestion des catégories</a>
                <a href="gestionAdministrateur.php">Gestion des administrateurs</a>
            </nav>

            <div class="header-actions">
        <?php else: ?>
            <nav>
                <a href="Contact.php">Contacts</a>
                <a href="SuiviCommande.php">Suivis des commandes</a>
            </nav>

            <div class="header-actions">
                <a href="Panier.php" class="btn-cart">
                    <img src="images/panier.png" alt="Panier" class="icon-cart">
                    Accéder au panier
                </a>
            <?php
            // Récupération des points de fidélité si connecté
            $pointsFideliteHeader = null;
            if (isset($_SESSION["nom"])) {
                include_once __DIR__ . '/connect.inc.php';
                $sqlPoints = "SELECT c.pointsFideliteClient FROM CLIENT c INNER JOIN UTILISATEUR u ON c.idUser = u.idUser WHERE u.emailUser = :emailUser";
                $stmtPoints = $conn->prepare($sqlPoints);
                $stmtPoints->execute([':emailUser' => $_SESSION['nom']]);
                $rowPoints = $stmtPoints->fetch(PDO::FETCH_ASSOC);
                if ($rowPoints) {
                    $pointsFideliteHeader = (int)$rowPoints['pointsFideliteClient'];
                }
            }
            ?>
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
                // Zone points fidélité à gauche de l'avatar
                if ($pointsFideliteHeader !== null) {
                    echo '<span style="background:#f5e7c0;color:#b48a4a;padding:4px 10px;border-radius:16px;font-weight:600;font-size:1em;display:inline-block;min-width:60px;text-align:center;margin-right:10px;">';
                    echo '⭐ ' . $pointsFideliteHeader . ' pts';
                    echo '</span>';
                }
                
                // Photo de profil depuis la BD
                $photoProfil = 'images/Photos_Profil/default.jpg';
                if (isset($_SESSION["nom"])) {
                    include_once __DIR__ . '/connect.inc.php';
                    
                    // Récupérer idUser
                    $sqlUserId = "SELECT idUser FROM UTILISATEUR WHERE emailUser = :email";
                    $stmtUserId = $conn->prepare($sqlUserId);
                    $stmtUserId->execute([':email' => $_SESSION["nom"]]);
                    $rowUserId = $stmtUserId->fetch(PDO::FETCH_ASSOC);
                    
                    if ($rowUserId) {
                        $idUser = $rowUserId['idUser'];
                        
                        // Fonction pour charger les photos disponibles
                        function getAvailablePhotosHeader() {
                            $basePath = 'images/Photos_Profil/';
                            $defaultPhoto = $basePath . 'default.jpg';
                            $photos = [$defaultPhoto];
                            
                            $allPhotos = array_values(array_filter(glob($basePath . '*.jpg'), 'is_file'));
                            sort($allPhotos);
                            
                            foreach ($allPhotos as $photo) {
                                if ($photo !== $defaultPhoto) {
                                    $photos[] = $photo;
                                }
                            }
                            return $photos;
                        }
                        
                        $availablePhotosHeader = getAvailablePhotosHeader();
                        
                        // Récupérer le numéro de photo depuis CLIENT
                        $sqlPhoto = "SELECT photo_profil FROM CLIENT WHERE idUser = :idUser";
                        $stmtPhoto = $conn->prepare($sqlPhoto);
                        $stmtPhoto->execute([':idUser' => $idUser]);
                        $rowPhoto = $stmtPhoto->fetch(PDO::FETCH_ASSOC);
                        
                        if ($rowPhoto) {
                            $photoNum = (int)$rowPhoto['photo_profil'];
                            if ($photoNum >= 0 && $photoNum < count($availablePhotosHeader)) {
                                $photoProfil = $availablePhotosHeader[$photoNum];
                            }
                        }
                    }
                }
                
                echo '<a href="Compte.php" class="header-profile-link">';
                echo '<div class="header-profile-pic">';
                echo '<img src="' . htmlspecialchars($photoProfil) . '" alt="Photo de profil" class="header-photo">';
                echo '</div>';
                echo '</a>';
            }
            ?>
		</div>
    </div>
</header>

<script>
// Change logo based on dark mode state
function updateLogoForDarkMode() {
    var logoImg = document.getElementById('logo-img');
    if (logoImg) {
        var isDark = document.documentElement.classList.contains('dark') || 
                     document.body.classList.contains('dark') ||
                     document.documentElement.getAttribute('data-dark-mode') === 'true';
        logoImg.src = isDark ? 'images/ArcaniaSombre.png' : 'images/Arcania.png';
    }
}

// Update logo on page load
document.addEventListener('DOMContentLoaded', updateLogoForDarkMode);

// Also update when dark mode is toggled
const observer = new MutationObserver(function(mutations) {
    mutations.forEach(function(mutation) {
        if (mutation.attributeName === 'class' || mutation.attributeName === 'data-dark-mode') {
            updateLogoForDarkMode();
        }
    });
});

observer.observe(document.documentElement, { attributes: true });
observer.observe(document.body, { attributes: true });

// Initial call in case dark mode is already set
updateLogoForDarkMode();
</script>