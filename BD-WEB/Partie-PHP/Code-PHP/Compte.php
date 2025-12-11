<?php 
session_start();
include 'include/connect.inc.php';

// A retirer plus tard, c'est pour supprimer le cookie
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

/*
// Vérification de la connexion et du rôle
if (!isset($_SESSION["acces"]) || $_SESSION["acces"] !== "oui" || $_SESSION["role"] !== "acheteur") {
    // Redirection si non connecté ou mauvais rôle
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Veuillez vous connecter."));
    exit(); 
}*/

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcania - Mon Compte</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    
	<!-- CSS pour le header -->
	<link rel="stylesheet" href="CSS/general.css">
	
	<!-- CSS pour le header -->
	<link rel="stylesheet" href="CSS/header.css">
	
	<!-- CSS pour la page index -->
	<link rel="stylesheet" href="CSS/index.css">
	
	<!-- CSS de cette page -->
	<link rel="stylesheet" href="CSS/compte.css">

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
                <a href="Profil.php" class="btn-edit-profile">Modifier le profil</a>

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
                            <h2 class="section-title">Mes dernières commandes</h2>
                        </div>

                        <?php
                        $idClient = null;
                        
                        if (isset($_SESSION['nom'])) {
                            $emailUtilisateur = $_SESSION['nom'];
                            
                            // en gros c'était chiant de passer par idUser, autant prendre direct l'email (sinon faut faire une jointure)
                            $requeteIdClient = "SELECT c.idClient FROM CLIENT c, UTILISATEUR u WHERE c.idUser = u.idUser AND u.emailUser = :emailUser";
                            $statementClient = $conn->prepare($requeteIdClient);
                            $statementClient->execute([':emailUser' => $emailUtilisateur]);
                            $donneesClient = $statementClient->fetch(PDO::FETCH_ASSOC);
                            $idClient = $donneesClient ? $donneesClient['idClient'] : null;
                        }

                        $commandes = [];
                        if ($idClient) {
                            // A voir plus tard mais je met une limite de 2 commandes sinon la page s'étire et c'est meh
                            $requeteCommandes = "SELECT idCommande, dateCommande, montantTotal FROM COMMANDE WHERE idClient = :idClient ORDER BY dateCommande DESC LIMIT 2";
                            $stmtCommandes = $conn->prepare($requeteCommandes);
                            $stmtCommandes->execute([':idClient' => $idClient]);
                            $toutesCommandes = $stmtCommandes->fetchAll(PDO::FETCH_ASSOC);

                            // Recup les articles des commandes
                            foreach ($toutesCommandes as $commande) {
                                $idCommande = $commande['idCommande'];
                                $commandes[$idCommande] = [
                                    'date' => $commande['dateCommande'],
                                    'montantTotal' => $commande['montantTotal'],
                                    'articles' => []
                                ];
                                
                                // Pour faire la liste des articles
                                $requeteArticles = "SELECT p.libelleProduit, lc.quantite FROM LIGNE_COMMANDE lc, PRODUIT p WHERE lc.idCommande = :idCommande AND p.idProduit = lc.idProduit";
                                $stmtArticles = $conn->prepare($requeteArticles);
                                $stmtArticles->execute([':idCommande' => $idCommande]);
                                $articles = $stmtArticles->fetchAll(PDO::FETCH_ASSOC);
                                
                                $commandes[$idCommande]['articles'] = $articles;
                            }
                        }?>

                        <?php if (!empty($commandes)): 
                             foreach ($commandes as $idCommande => $commande): ?>
                                <div class="order-card">
                                    <strong>Commande #<?= htmlspecialchars($idCommande) ?></strong>
                                    <div class="order-date">Date : <?= htmlspecialchars($commande['date']) ?></div>
                                    <div class="montant-total">Montant total : <?= htmlspecialchars($commande['montantTotal']) ?> €</div>
                                    <ul class="order-items">
                                        <?php foreach ($commande['articles'] as $article): ?>
                                            <li>- <?= htmlspecialchars($article['libelleProduit']) ?> (x<?= htmlspecialchars($article['quantite']) ?>)</li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endforeach; ?>
                            <a href="SuiviCommande.php" class="section-link">Suivre toutes mes commandes</a>
                            
                            <!-- Si le client n'a pas d'historique -->
                            <?php else: ?>
                            <p class="section-content">Vous n'avez pas encore passé de commande avec ce compte.</p>
                            <a href="Catalogue.php" class="section-link">Découvrir nos produits</a>
                        <?php endif; ?>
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
                            <a href="Profil.php" class="section-link">Modifier mes informations</a>
                        </div>

                        <div class="settings-item">
                            <h3>Adresses de livraison</h3>
                            <a href="adressesLivraison.php" class="section-link">Gérer mes adresses</a>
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