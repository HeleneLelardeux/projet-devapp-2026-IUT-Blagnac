<?php 
session_start();
include 'include/connect.inc.php';

if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// Vérifier si l'utilisateur est connecté et administrateur
if (!isset($_SESSION['acces']) || $_SESSION['acces'] !== 'oui' || $_SESSION['role'] !== 'administrateur') {
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Accès refusé. Veuillez vous connecter en tant qu'administrateur."));
    exit();
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcania - Console Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    
	<!-- CSS pour le header -->
	<link rel="stylesheet" href="CSS/general.css">
	
	<!-- CSS pour le header -->
	<link rel="stylesheet" href="CSS/header.css">
	
	<!-- CSS pour la page index -->
	<link rel="stylesheet" href="CSS/index.css">
	
	<!-- CSS de cette page -->
	<link rel="stylesheet" href="CSS/compte.css">
	<link rel="stylesheet" href="CSS/ConsoleAdmin.css">
	
	<script>
    (function() {
      var stored = null;
      try { stored = localStorage.getItem('darkMode'); } catch (e) { stored = null; }
      if (stored === 'true') {
        // Ajouter la classe immédiatement au chargement
        document.documentElement.setAttribute('data-dark-mode', 'true');
      }
    })();
    </script>

</head>
<body>
<?php include 'include/header.php'; ?>

    <!-- Account Page -->
    <div class="account-container">
        <h1 class="page-title">Console Administrateur</h1>

        <div class="account-grid">
            <!-- Profile Card -->
            <div class="profile-card">
                <div class="profile-avatar">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </div>
                <h2 class="profile-name"><?php echo isset($_SESSION["nom"]) ? htmlspecialchars($_SESSION["nom"]) : "Utilisateur"; ?></h2>
                <br><br>

                <!-- A retirer plus tard, c'est pour supprimer le cookie ET DEPLACER LE STYLE CSS -->
                <form method="POST" action="">
                    <button type="submit" name="logout" class="btn-edit-profile btn-logout">Déconnexion</button>
                </form>
                <?php
                if (isset($_POST['logout'])) {
                    session_destroy();
                    header("Location: index.php");
                    exit();
                }
                ?>

                
                <!-- Toggle Mode Sombre -->
                <div class="dark-toggle-container">
                    <div class="dark-toggle-title">Mode Sombre</div>
                    <div class="dark-toggle-row">
                        <label class="dark-toggle" title="Activer le mode sombre">
                            <input type="checkbox" id="darkModeCheckbox">
                            <span class="switch">
                                <span class="knob"></span>
                                <span class="state-label state-off">OFF</span>
                                <span class="state-label state-on">ON</span>
                            </span>
                        </label>
                    </div>
                </div>
                 
            </div>

            <!-- Account Sections -->
            <div class="account-sections">
                <!-- Produits Section -->
                <div class="account-section">
                    <div class="section-header">
                        <svg class="section-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                        <h2 class="section-title">Produits</h2>
                    </div>
                    <div class="settings-list">
                        <!-- Produits -->
                        <div class="settings-item">
                            <h3>Gestion des produits</h3>
                            <a href="gestionProduit.php" class="section-link">Gestion des produits</a>
                        </div>

                        <div class="settings-item">
                            <h3>Ajouter un produit</h3>
                            <a href="ajouterProduit.php" class="section-link">Ajouter un produit</a>
                        </div>

                        <!-- Packs -->
                        <div class="settings-item">
                            <h3>Gestion des packs</h3>
                            <a href="gestionPack.php" class="section-link">Gestion des packs</a>
                        </div>

                        <div class="settings-item">
                            <h3>Ajouter un pack</h3>
                            <a href="ajouterPack.php" class="section-link">Ajouter un pack</a>
                        </div>
                    </div>
                </div>

                <!-- Categories Section -->
                <div class="account-section">
                    <div class="section-header">
                        <svg class="section-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2" fill="none"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h8M12 8v8"/>
                        </svg>
                        <h2 class="section-title">Catégories</h2>
                    </div>

                    <div class="settings-list">
                        <div class="settings-item">
                            <h3>Gestion des catégories</h3>
                            <a href="gestionCategorie.php" class="section-link">Gestion des catégories</a>
                        </div>

                        <div class="settings-item">
                            <h3>Ajouter une catégorie</h3>
                            <a href="ajouterCategorie.php" class="section-link">Ajouter une catégorie</a>
                        </div>
                    </div>
                </div>

                <!-- Administrateur Section -->
                <div class="account-section">
                    <div class="section-header">
                        <svg class="section-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        <h2 class="section-title">Administrateurs</h2>
                    </div>

                    <div class="settings-list">
                        <div class="settings-item">
                            <h3>Gestion des administrateurs</h3>
                            <a href="gestionAdministrateur.php" class="section-link">Gestion des administrateurs</a>
                        </div>

                        <div class="settings-item">
                            <h3>Ajouter un administrateur</h3>
                            <a href="ajouterAdministrateur.php" class="section-link">Ajouter un administrateur</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var checkbox = document.getElementById('darkModeCheckbox');
        if (!checkbox) return;

        // Lecture de la préférence (string 'true' ou 'false')
        var stored = null;
        try { stored = localStorage.getItem('darkMode'); } catch (e) { stored = null; }
        var isDark = stored === 'true';

        // Initialiser la case à cocher et l'attribut data-dark-mode
        checkbox.checked = isDark;
        if (isDark) {
            document.documentElement.setAttribute('data-dark-mode', 'true');
        }

        // Gestionnaire de changement : basculer l'attribut data-dark-mode et persister
        checkbox.addEventListener('change', function() {
            var on = checkbox.checked;
            if (on) {
                document.documentElement.setAttribute('data-dark-mode', 'true');
            } else {
                document.documentElement.removeAttribute('data-dark-mode');
            }
            try { localStorage.setItem('darkMode', on); } catch (e) { /* ignorer */ }
        });
    });
    </script>

</body>

<link rel="stylesheet" href="CSS/footer.css">
<?php include 'include/footer.php'; ?>

</html>