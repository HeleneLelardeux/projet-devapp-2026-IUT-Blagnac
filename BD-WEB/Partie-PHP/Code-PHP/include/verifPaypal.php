<?php
session_start();
include 'connect.inc.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION["nom"])) {
	header("Location: ../FormConnexion.php");
	exit;
}

$emailUser = $_SESSION["nom"];

// Récupérer l'ID client
$sqlClient = "SELECT idClient FROM CLIENT WHERE idUser = (SELECT idUser FROM UTILISATEUR WHERE emailUser = :emailUser)";
$stmtClient = $conn->prepare($sqlClient);
$stmtClient->execute([':emailUser' => $emailUser]);
$client = $stmtClient->fetch(PDO::FETCH_ASSOC);

if (!$client) {
	header("Location: ../FormConnexion.php");
	exit;
}

$idClient = $client['idClient'];

// Vérifier si le client a déjà utilisé PayPal
$sqlPaypal = "SELECT COUNT(*) as count FROM PAIEMENT p 
              JOIN COMMANDE c ON p.idPaiement = c.idPaiement 
              WHERE c.idClient = :idClient AND p.typePaiement = 'PayPal'";
$stmtPaypal = $conn->prepare($sqlPaypal);
$stmtPaypal->execute([':idClient' => $idClient]);
$paypalResult = $stmtPaypal->fetch(PDO::FETCH_ASSOC);
$isFirstTimePaypal = $paypalResult['count'] == 0;

// Si ce n'est pas la première fois, rediriger directement vers GestionPanier
if (!$isFirstTimePaypal) {
	$_SESSION['paypal_confirme'] = true;
	header("Location: ../GestionPanier.php");
	exit;
}

// Traiter le bouton de confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_paypal'])) {
	// Marquer PayPal comme confirmé dans la session
	$_SESSION['paypal_confirme'] = true;
	// Rediriger vers GestionPanier.php
	header("Location: ../GestionPanier.php");
	exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<base href="../"> <!-- c'est pour avoir le logo dans le header #nah i'd win -->
	<title>Arcania - Configuration PayPal</title>
	<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    
	<link rel="stylesheet" href="CSS/general.css">
	<link rel="stylesheet" href="CSS/header.css">
	<link rel="stylesheet" href="CSS/footer.css">
	<link rel="stylesheet" href="CSS/verifPaypal.css">
    
	<script>
		(function() {
			if (localStorage.getItem('darkMode') === 'true') {
				document.documentElement.classList.add('dark');
			}
		})();
	</script>
</head>
<body>
	<?php include 'header.php'; ?>

	<main>
		<div class="paypal-container">
			<div class="paypal-box">
				<div class="paypal-icon"><img src="images/Paypal.png" alt="PayPal"></div>
				<h1 class="paypal-title">Première utilisation PayPal</h1>
				
				<div class="info-box">
					<strong>Bienvenue !</strong><br><br>
					Vous utilisez PayPal pour la première fois sur Arcania. </br>
                    Confirmez ci-dessous pour continuer votre commande et utiliser PayPal comme moyen de paiement.
				</div>

				<p class="paypal-message">
					Vous serez redirigé à nouveau vers notre plateforme de paiement pour finaliser votre commande avec PayPal.
				</p>

				<form method="POST" action="">
					<div class="form-buttons">
						<button type="submit" name="confirm_paypal" class="btn-confirm">Confirmer et continuer</button>
						<a href="GestionPanier.php" class="btn-cancel">Annuler</a>
					</div>
				</form>
			</div>
		</div>
	</main>

	<?php include 'footer.php'; ?>
</body>
</html>
