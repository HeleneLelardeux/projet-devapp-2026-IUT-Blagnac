<?php 
session_start();

// A retirer plus tard, c'est pour supprimer le cookie
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Compte - Arcania</title>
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

        /* Account Page */
        .account-container {
            max-width: 80rem;
            margin: 0 auto;
            padding: 3rem 1rem;
        }

        .page-title {
            font-size: 1.875rem;
            margin-bottom: 2rem;
        }

        .account-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 2rem;
        }

        /* Profile Card */
        .profile-card {
            background: white;
            border-radius: 0.5rem;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .profile-avatar {
            width: 6rem;
            height: 6rem;
            background: #fbbf24;
            border-radius: 50%;
            margin: 0 auto 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
        }

        .profile-name {
            font-size: 1.25rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        .profile-email {
            color: #6b7280;
            margin-bottom: 1rem;
        }

        .btn-edit-profile {
            color: #2563eb;
            text-decoration: none;
            transition: color 0.3s;
        }

        .btn-edit-profile:hover {
            color: #1d4ed8;
        }

        /* Account Sections */
        .account-sections {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .account-section {
            background: white;
            border-radius: 0.5rem;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .section-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .section-icon {
            width: 1.5rem;
            height: 1.5rem;
            color: #2563eb;
        }

        .section-title {
            font-size: 1.25rem;
            font-weight: 500;
        }

        .section-content {
            color: #6b7280;
            margin-bottom: 1rem;
        }

        .section-link {
            color: #2563eb;
            text-decoration: none;
            font-size: 0.875rem;
            transition: color 0.3s;
        }

        .section-link:hover {
            color: #1d4ed8;
        }

        .section-link::after {
            content: ' →';
        }

        /* Settings Section */
        .settings-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .settings-item {
            padding-top: 1rem;
            border-top: 1px solid #e5e7eb;
        }

        .settings-item:first-child {
            padding-top: 0;
            border-top: none;
        }

        .settings-item h3 {
            font-size: 1rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
            margin-top: 0.5rem;
            cursor: pointer;
        }

        .checkbox-label input {
            width: 1rem;
            height: 1rem;
            cursor: pointer;
        }

        /* Responsive */
        @media (max-width: 768px) {
            nav {
                display: none;
            }

            .search-bar {
                order: 1;
                width: 100%;
                max-width: 100%;
            }

            .account-grid {
                grid-template-columns: 1fr;
            }

            .page-title {
                font-size: 1.5rem;
            }
        }

        /* SVG Icons (inline) */
        svg {
            width: 1.5rem;
            height: 1.5rem;
        }
    </style>
</head>
<body>
<?php include 'include/header.php'; ?>

    <!-- Account Page -->
    <div class="account-container">
        <h1 class="page-title">Mon Compte</h1>

        <div class="account-grid">
            <!-- Profile Card -->
            <div class="profile-card">
                <div class="profile-avatar">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </div>
                <h2 class="profile-name"><?php echo isset($_SESSION["nom"]) ? htmlspecialchars($_SESSION["nom"]) : "Utilisateur"; ?></h2>
                <p class="profile-email"><?php echo isset($_SESSION["nom"]) ? htmlspecialchars($_SESSION["nom"]) . "@arcania.fr" : "user@arcania.fr"; ?></p>
                <a href="#edit" class="btn-edit-profile">Modifier le profil</a>

                <br><br>

                <!-- A retirer plus tard, c'est pour supprimer le cookie ET DEPLACER LE STYLE CSS -->
                <form method="POST" action="">
                    <button type="submit" name="logout" class="btn-edit-profile" style="color: #dc2626; font-weight: bold;">Déconnexion</button>
                </form>
                <?php
                if (isset($_POST['logout'])) {
                    session_destroy();
                    header("Location: index.php");
                    exit();
                }
                ?>
                <!-- A retirer plus tard, c'est pour supprimer le cookie -->
                 
            </div>

            <!-- Account Sections -->
            <div class="account-sections">
                <!-- Orders Section -->
                <div class="account-section">
                    <div class="section-header">
                        <svg class="section-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                        <h2 class="section-title">Mes commandes</h2>
                    </div>
                    <p class="section-content">Vous n'avez pas encore passé de commande.</p>
                    <a href="Catalogue.php" class="section-link">Découvrir nos produits</a>
                </div>

                <!-- Wishlist Section -->
                <div class="account-section">
                    <div class="section-header">
                        <svg class="section-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                        </svg>
                        <h2 class="section-title">Ma liste de souhaits</h2>
                    </div>
                    <p class="section-content">Votre liste de souhaits est vide.</p>
                </div>

                <!-- Settings Section -->
                <div class="account-section">
                    <div class="section-header">
                        <svg class="section-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <h2 class="section-title">Paramètres</h2>
                    </div>

                    <div class="settings-list">
                        <div class="settings-item">
                            <h3>Informations personnelles</h3>
                            <a href="#edit-info" class="section-link">Modifier mes informations</a>
                        </div>

                        <div class="settings-item">
                            <h3>Adresses de livraison</h3>
                            <a href="#addresses" class="section-link">Gérer mes adresses</a>
                        </div>

                        <div class="settings-item">
                            <h3>Préférences de communication</h3>
                            <label class="checkbox-label">
                                <input type="checkbox" checked>
                                <span>Recevoir les newsletters</span>
                            </label>
                            <label class="checkbox-label">
                                <input type="checkbox" checked>
                                <span>Recevoir les offres promotionnelles</span>
                            </label>
                        </div>

                        <div class="settings-item">
                            <h3>Sécurité</h3>
                            <a href="#password" class="section-link">Modifier mon mot de passe</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

<link rel="stylesheet" href="CSS/footer.css">
<?php include 'include/footer.php'; ?>

</html>