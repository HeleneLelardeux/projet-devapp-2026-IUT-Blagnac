<?php
session_start();
include 'include/connect.inc.php';

// Vérifier que l'utilisateur est connecté
$emailUser = isset($_SESSION["nom"]) ? $_SESSION["nom"] : null;
if (!$emailUser) {
	header('Location: FormConnexion.php');
	exit;
}

// Récupérer les données de session pour préparer à faire la confirmation
if (!isset($_SESSION['panier']) || empty($_SESSION['panier']) || !isset($_SESSION['commande_data'])) {
	header('Location: Panier.php');
	exit;
}

$commandeData = $_SESSION['commande_data'];

// Récupérer le numéro de la dernière commande créée
$idCommande = isset($commandeData['idCommande']) ? $commandeData['idCommande'] : null;
$montantTotal = isset($commandeData['montantTotal']) ? $commandeData['montantTotal'] : 0;

// Nettoyer la session
unset($_SESSION['panier']);
unset($_SESSION['commande_data']);
unset($_SESSION['paypal_confirmed']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Arcania - Confirmation de commande</title>
	<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="CSS/confirmationCommande.css">

	<script>
		(function() {
			if (localStorage.getItem('darkMode') === 'true') {
				document.documentElement.classList.add('dark');
			}
		})();
	</script>
</head>
<body>
	<div class="confirmation-container">
		<div class="checkmark"></div>
		
		<h1>Commande confirmée !</h1>
		
		<p class="subtitle">
			Merci pour votre achat. </br> 
            Votre commande a été enregistrée avec succès.
		</p>

		<div class="order-details">
			<div class="detail-row">
				<span class="detail-label">Numéro de commande :</span>
				<span class="detail-value">#<?php echo $idCommande; ?></span>
			</div>
			<div class="detail-row">
				<span class="detail-label">Montant total :</span>
				<span class="detail-value"><?php echo number_format($montantTotal, 2, ',', ' '); ?> €</span>
			</div>
			<div class="detail-row">
				<span class="detail-label">Statut :</span>
				<span class="detail-value" style="color: #4CAF50;">Payé</span>
			</div>
		</div>

		<a href="index.php" class="btn-home">Retour à l'accueil</a>
	</div>
</body>
</html>
