<?php
session_start();
include 'include/connect.inc.php';

// Si idProduit est fourni en GET, ajouter le produit au panier
if (isset($_GET['idProduit'])) {
	$idProduit = intval($_GET['idProduit']);
	
	if (!isset($_SESSION['panier'])) {
		$_SESSION['panier'] = array();
	}
	
	if ($idProduit > 0) {
		if (array_key_exists($idProduit, $_SESSION['panier'])) {
			$_SESSION['panier'][$idProduit]['quantite'] += 1;
		} else {
			try {
				$sql = "SELECT libelleProduit, prixProduit, photoProduit FROM PRODUIT WHERE idProduit = :idProduit";
				$pdostat = $conn->prepare($sql);
				$pdostat->bindParam(':idProduit', $idProduit, PDO::PARAM_INT);
				$pdostat->execute();
				
				if ($produit = $pdostat->fetch(PDO::FETCH_ASSOC)) {
					$_SESSION['panier'][$idProduit] = ['quantite' => 1, 'libelleProduit' => $produit['libelleProduit'], 'prixProduit' => $produit['prixProduit'], 'photoProduit' => $produit['photoProduit']];
				}
			} catch (PDOException $e) {
			}
		}
	}
}

// Traitement de la confirmation de commande
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmer_commande'])) {
	// Vérifier que l'utilisateur est connecté
	$emailUser = isset($_SESSION["nom"]) ? $_SESSION["nom"] : null;
	if (!$emailUser || empty($_SESSION['panier'])) {
		header('Location: FormConnexion.php');
		exit;
	}

	try {
		$conn->beginTransaction();

		// Récupérer l'idClient
		$sqlClient = "SELECT idClient, pointsFideliteClient FROM CLIENT WHERE idUser = (SELECT idUser FROM UTILISATEUR WHERE emailUser = :emailUser)";
		$stmtClient = $conn->prepare($sqlClient);
		$stmtClient->execute([':emailUser' => $emailUser]);
		$client = $stmtClient->fetch(PDO::FETCH_ASSOC);
		
		if (!$client) {
			throw new Exception('Client non trouvé');
		}

		$idClient = (int)$client['idClient'];
		$pointsUtilisesActuels = isset($_POST['points_utilises']) ? max(0, (int)$_POST['points_utilises']) : 0;
		$pointsUtilisesActuels = min($pointsUtilisesActuels, $client['pointsFideliteClient']);

		// Calculer les montants
		$totalHT = 0;
		foreach ($_SESSION['panier'] as $item) {
			$totalHT += $item['quantite'] * $item['prixProduit'];
		}

		$tvaRate = 0.2;
		$tvaMontant = $totalHT * $tvaRate;
		$rabaisPoints = $pointsUtilisesActuels * 0.1;
		$montantTotal = max(0, $totalHT + $tvaMontant - $rabaisPoints);

		$modeLivraison = isset($_POST['livraison']) ? $_POST['livraison'] : 'domicile';
		$modePaiement = isset($_POST['paiement']) ? $_POST['paiement'] : 'cb';

		// Récupérer le prochain idPaiement dans la bd
		$sqlMaxPaiement = "SELECT MAX(idPaiement) as maxId FROM PAIEMENT";
		$stmtMaxPaiement = $conn->prepare($sqlMaxPaiement);
		$stmtMaxPaiement->execute();
		$resultMaxPaiement = $stmtMaxPaiement->fetch(PDO::FETCH_ASSOC);
		$idPaiement = ($resultMaxPaiement['maxId'] ?? 0) + 1;

		// Créer le paiement lors de la confirmation de la commande
		$sqlInsertPaiement = "INSERT INTO PAIEMENT (idPaiement, typePaiement, montant, datePaiement) VALUES (:idPaiement, :typePaiement, :montant, CURDATE())";
		$stmtInsertPaiement = $conn->prepare($sqlInsertPaiement);
		$stmtInsertPaiement->execute([':idPaiement' => $idPaiement, ':typePaiement' => ucfirst($modePaiement) === 'Cb' ? 'Carte' : ucfirst($modePaiement), ':montant' => $montantTotal]);

		// Récupérer le prochain idCommande pour éviter un doublon dans la bd (et donc une erreur)
		$sqlMaxCommande = "SELECT MAX(idCommande) as maxId FROM COMMANDE";
		$stmtMaxCommande = $conn->prepare($sqlMaxCommande);
		$stmtMaxCommande->execute();
		$resultMaxCommande = $stmtMaxCommande->fetch(PDO::FETCH_ASSOC);
		$idCommande = ($resultMaxCommande['maxId'] ?? 0) + 1;

		// Créer la commande dans la bd
		$sqlInsertCommande = "INSERT INTO COMMANDE (idCommande, dateCommande, statutCommande, modeLivraison, montantHT, montantTVA, montantTotal, tauxTVA, remise, idClient, idPaiement) VALUES (:idCommande, CURDATE(), 'Payé', :modeLivraison, :montantHT, :montantTVA, :montantTotal, 0.20, :remise, :idClient, :idPaiement)";
		$stmtInsertCommande = $conn->prepare($sqlInsertCommande);
		$stmtInsertCommande->execute([':idCommande' => $idCommande, ':modeLivraison' => $modeLivraison === 'pointrelais' ? 'Point Relais' : 'Domicile', ':montantHT' => $totalHT, ':montantTVA' => $tvaMontant, ':montantTotal' => $montantTotal, ':remise' => $rabaisPoints, ':idClient' => $idClient, ':idPaiement' => $idPaiement]);

		// Récupérer le prochain idLigneCommande (pour encore éviter un doublon dans la bd)
		$sqlMaxLigneCommande = "SELECT MAX(idLigneCommande) as maxId FROM LIGNE_COMMANDE";
		$stmtMaxLigneCommande = $conn->prepare($sqlMaxLigneCommande);
		$stmtMaxLigneCommande->execute();
		$resultMaxLigneCommande = $stmtMaxLigneCommande->fetch(PDO::FETCH_ASSOC);
		$idLigneCommande = ($resultMaxLigneCommande['maxId'] ?? 0) + 1;

		// Créer les lignes de commande dans la bd
		$sqlInsertLigneCommande = "INSERT INTO LIGNE_COMMANDE (idLigneCommande, quantite, prixUnitaire, sousTotal, idCommande, idProduit) VALUES (:idLigneCommande, :quantite, :prixUnitaire, :sousTotal, :idCommande, :idProduit)";
		$stmtInsertLigneCommande = $conn->prepare($sqlInsertLigneCommande);

		foreach ($_SESSION['panier'] as $idProduit => $item) {
			$sousTotal = $item['quantite'] * $item['prixProduit'];
			$stmtInsertLigneCommande->execute([ ':idLigneCommande' => $idLigneCommande, ':quantite' => $item['quantite'], ':prixUnitaire' => $item['prixProduit'], ':sousTotal' => $sousTotal, ':idCommande' => $idCommande, ':idProduit' => $idProduit ]);
			$idLigneCommande++;
		}

		// Mettre à jour les points de fidélité
		if ($pointsUtilisesActuels > 0) {
			$sqlUpdatePoints = "UPDATE CLIENT SET pointsFideliteClient = pointsFideliteClient - :points WHERE idClient = :idClient";
			$stmtUpdatePoints = $conn->prepare($sqlUpdatePoints);
			$stmtUpdatePoints->execute([ ':points' => $pointsUtilisesActuels, ':idClient' => $idClient ]);
		}

		$conn->commit();

		// Stocker les données de la commande en session et rediriger
		$_SESSION['commande_data'] = [
			'idCommande' => $idCommande,
			'montantTotal' => $montantTotal
		];

		header('Location: confirmationCommande.php');
		exit;

	} catch (Exception $e) {
		if ($conn->inTransaction()) {
			$conn->rollBack();
		}
		// En cas d'erreur, on affiche un message mais on reste sur la page
		$erreur_commande = "Erreur lors de la création de la commande : " . $e->getMessage();
	}
}

// Traitement de l'ajout de carte bancaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$rawInput = file_get_contents('php://input');
	$input = json_decode($rawInput, true);
	if (isset($input['action']) && $input['action'] === 'ajouter_carte') {
		header('Content-Type: application/json; charset=utf-8');
		
		// Validation des données
		$cardNumber = isset($input['cardNumber']) ? preg_replace('/\D/', '', $input['cardNumber']) : '';
		$titulaire = isset($input['titulaire']) ? trim($input['titulaire']) : '';
		$dateExp = isset($input['dateExp']) ? trim($input['dateExp']) : '';
		$cvv = isset($input['cvv']) ? preg_replace('/\D/', '', $input['cvv']) : '';
		$idClient = isset($input['idClient']) ? (int)$input['idClient'] : 0;

		if (!$cardNumber || !$titulaire || !$dateExp || !$cvv || !$idClient) {
			echo json_encode(['success' => false, 'message' => 'Données incomplètes']);
			exit;
		}

		// Validation du numéro de carte (13-19 chiffres)
		if (strlen($cardNumber) < 13 || strlen($cardNumber) > 19) {
			echo json_encode(['success' => false, 'message' => 'Numéro de carte invalide']);
			exit;
		}

		// Validation de la date (MM/YY)
		if (!preg_match('/^\d{2}\/\d{2}$/', $dateExp)) {
			echo json_encode(['success' => false, 'message' => 'Format de date invalide']);
			exit;
		}

		// Validation du CVV (3 chiffres)
		if (strlen($cvv) !== 3) {
			echo json_encode(['success' => false, 'message' => 'CVV invalide']);
			exit;
		}

		// Déterminer la marque de la carte selon le premier chiffre
		$firstDigit = $cardNumber[0];
		$cardBrand = 'Carte Bancaire';
		if ($firstDigit == '1' || $firstDigit == '2') {
			$cardBrand = 'VISA';
		} elseif ($firstDigit == '3' || $firstDigit == '4') {
			$cardBrand = 'MasterCard';
		} elseif ($firstDigit == '5' || $firstDigit == '6' || $firstDigit == '7') {
			$cardBrand = 'Banque en ligne';
		} elseif ($firstDigit == '8' || $firstDigit == '9') {
			$cardBrand = 'American Express';
		}

		// Récupérer les 4 derniers chiffres
		$cardLast4 = substr($cardNumber, -4);

		// Créer un token au format tok_xxxxxxxx
		$randomBytes = bin2hex(random_bytes(4));
		$cardToken = 'tok_' . $randomBytes;

		// Vérifier si la carte est active (dateAjout < dateExp)
		$today = date('Y-m-d');
		$dateExpParts = explode('/', $dateExp);
		$expMonth = $dateExpParts[0];
		$expYear = '20' . $dateExpParts[1];
		// La date d'expiration est le dernier jour du mois
		$expirationDate = date('Y-m-t', strtotime("$expYear-$expMonth-01"));
		
		$isActive = ($today <= $expirationDate) ? 1 : 0;

		try {
			// Récupérer le prochain idCarte
			$sqlMaxCarte = "SELECT MAX(idCarte) as maxId FROM CARTE_BANCAIRE";
			$stmtMaxCarte = $conn->prepare($sqlMaxCarte);
			$stmtMaxCarte->execute();
			$resultMaxCarte = $stmtMaxCarte->fetch(PDO::FETCH_ASSOC);
			$idCarte = ($resultMaxCarte['maxId'] ?? 0) + 1;

			// Insérer la carte dans la base de données
			$dateAjout = date('Y/m/d');
			$sqlInsert = "INSERT INTO `CARTE_BANCAIRE`(`idCarte`, `cardToken`, `cardLast4`, `cardBrand`, `titulaireCarte`, `dateExp`, `idClient`, `dateAjout`, `isActive`) VALUES (:idCarte, :token, :last4, :brand, :titulaire, :dateExp, :idClient, :dateAjout, :isActive)";
			$stmtInsert = $conn->prepare($sqlInsert);
			$stmtInsert->execute([':idCarte' => $idCarte, ':token' => $cardToken, ':last4' => $cardLast4, ':brand' => $cardBrand, ':titulaire' => $titulaire, ':dateExp' => $dateExp, ':idClient' => $idClient, ':dateAjout' => $dateAjout, ':isActive' => $isActive]);

			echo json_encode(['success' => true, 'message' => 'Carte ajoutée avec succès']);
		} catch (Exception $e) {
			echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
		}
		exit;
	}
}

if (!isset($_SESSION['panier'])) {
	$_SESSION['panier'] = array();
}

// Récupération de l'email de l'utilisateur en session
$emailUser = isset($_SESSION["nom"]) ? $_SESSION["nom"] : null;
$idClient = 0;
$erreur_commande = null;

// Récupération de l'idClient et des points de fidélité depuis la BD
$pointsDisponibles = 0;
$carteBancaire = null;
$paypalDeja = false;

if ($emailUser) {
	$sqlClient = "SELECT idClient, pointsFideliteClient FROM CLIENT WHERE idUser = (SELECT idUser FROM UTILISATEUR WHERE emailUser = :emailUser)";
	$stmtClient = $conn->prepare($sqlClient);
	$stmtClient->execute([':emailUser' => $emailUser]);
	$client = $stmtClient->fetch(PDO::FETCH_ASSOC);
	
	if ($client) {
		$idClient = (int)$client['idClient'];
		$pointsDisponibles = (int)$client['pointsFideliteClient'];
		
		// Récupérer la carte bancaire du client
		$sqlCarte = "SELECT idCarte, cardBrand, cardLast4, titulaireCarte, dateExp FROM CARTE_BANCAIRE WHERE idClient = :idClient AND isActive = 1 LIMIT 1";
		$stmtCarte = $conn->prepare($sqlCarte);
		$stmtCarte->execute([':idClient' => $idClient]);
		$carteBancaire = $stmtCarte->fetch(PDO::FETCH_ASSOC);
		
		// Vérifier si le client a déjà payé avec PayPal OU si PayPal a été confirmé dans cette session
		if (isset($_SESSION['paypal_confirmed']) && $_SESSION['paypal_confirmed']) {
			$paypalDeja = true;
		} else {
			// Vérifier les paiements antérieurs avec PayPal
			$sqlPaypal = "SELECT COUNT(*) as count FROM COMMANDE WHERE idClient = :idClient AND idPaiement IN (SELECT idPaiement FROM PAIEMENT WHERE typePaiement = 'paypal')";
			$stmtPaypal = $conn->prepare($sqlPaypal);
			$stmtPaypal->execute([':idClient' => $idClient]);
			$resultPaypal = $stmtPaypal->fetch(PDO::FETCH_ASSOC);
			$paypalDeja = $resultPaypal['count'] > 0;
		}
	}
}

$totalHT = 0;
foreach ($_SESSION['panier'] as $item) {
	$totalHT += $item['quantite'] * $item['prixProduit'];
}

$tvaRate = 0.2;
$tvaMontant = $totalHT * $tvaRate;

// Livraison: Domicile ou Point Relais
$livraisonOptions = ['domicile', 'pointrelais'];

$livraisonChoisie = (isset($_POST['livraison']) && in_array($_POST['livraison'], $livraisonOptions)) ? $_POST['livraison'] : 'domicile';

// Conversion des points: 1 pt = 0,1 €
$pointsDemandes = isset($_POST['points_utilises']) ? max(0, (int)$_POST['points_utilises']) : 0;
$pointsUtilises = min($pointsDemandes, $pointsDisponibles);
$rabaisPoints = $pointsUtilises * 0.1;

$modePaiement = isset($_POST['paiement']) ? $_POST['paiement'] : 'cb';

$totalTTC = max(0, $totalHT + $tvaMontant - $rabaisPoints);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Arcania - Confirmation du panier</title>
	<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">

	<link rel="stylesheet" href="CSS/general.css">
	<link rel="stylesheet" href="CSS/header.css">
	<link rel="stylesheet" href="CSS/footer.css">
	<link rel="stylesheet" href="CSS/index.css">
	<link rel="stylesheet" href="CSS/produits.css">

<link rel="stylesheet" href="CSS/gestionPanier.css">
</head>
<body>
	<form method="post" action="GestionPanier.php" id="checkout-form">
		<div class="checkout-container">
			<div class="checkout-wrapper">
				<div class="checkout-column">
					<h1 class="checkout-title">Finaliser ma commande</h1>

					<?php if (isset($erreur_commande)): ?>
						<div style="background: #fee; color: #c33; padding: 12px; border-radius: 6px; margin-bottom: 16px; border-left: 4px solid #c33;">
							<?php echo htmlspecialchars($erreur_commande, ENT_QUOTES, 'UTF-8'); ?>
						</div>
					<?php endif; ?>

					<div class="checkout-section">
						<div class="section-title">Mode de livraison</div>
						<div class="option-group">
							<label class="option-line">
								<span>Domicile</span>
								<input type="radio" name="livraison" value="domicile" data-price="0" <?php echo $livraisonChoisie === 'domicile' ? 'checked' : ''; ?>>
							</label>
							<label class="option-line">
								<span>Point Relais</span>
								<input type="radio" name="livraison" value="pointrelais" data-price="0" <?php echo $livraisonChoisie === 'pointrelais' ? 'checked' : ''; ?>>
							</label>
						</div>
				</div>
				<div class="checkout-section">
					<div class="section-title">Moyen de paiement</div>
					<div class="option-group">
						<label class="option-line">
							<span>Carte bancaire</span>
							<input type="radio" name="paiement" value="cb" <?php echo $modePaiement === 'cb' ? 'checked' : ''; ?>>
						</label>
						
						<!-- Affichage de la carte bancaire ou du formulaire d'ajout -->
						<div id="carte-section" class="carte-section" style="<?php echo $modePaiement === 'cb' ? '' : 'display: none;'; ?>">
							<?php if ($carteBancaire): ?>
								<!-- Carte bancaire existante -->
								<div class="carte-info">
									<p class="carte-brand"><?php echo htmlspecialchars($carteBancaire['cardBrand'], ENT_QUOTES, 'UTF-8'); ?></p>
									<p class="carte-number">**** **** **** <?php echo htmlspecialchars($carteBancaire['cardLast4'], ENT_QUOTES, 'UTF-8'); ?></p>
									<p class="carte-details">
											<span><?php echo htmlspecialchars($carteBancaire['titulaireCarte'], ENT_QUOTES, 'UTF-8'); ?></span>
											<span><?php echo htmlspecialchars($carteBancaire['dateExp'], ENT_QUOTES, 'UTF-8'); ?></span>
									</p>
								</div>
							<?php else: ?>
								<!-- Formulaire d'ajout de carte -->
								<div id="form-carte" class="form-carte">
									<div class="form-group">
										<label>Numéro de carte</label>
										<input type="text" id="carte-numero" name="carte_numero" placeholder="1234 5678 9012 3456" maxlength="19" class="input-carte-numero" required>
									</div>
									<div class="form-group">
										<label>Titulaire</label>
										<input type="text" id="carte-titulaire" name="carte_titulaire" placeholder="Nom Prénom" class="input-carte-titulaire" required>
									</div>
									<div class="form-group-row">
										<div class="form-group">
											<label>Date d'expiration</label>
											<input type="text" id="carte-date" name="carte_date" placeholder="MM/YY" maxlength="5" class="input-carte-date" required>
										</div>
										<div class="form-group">
											<label>CVV</label>
											<input type="text" id="carte-cvv" name="carte_cvv" placeholder="123" maxlength="4" class="input-carte-cvv" required>
										</div>
									</div>
									<button type="button" class="btn-ajouter-carte" id="btn-submit-carte">Ajouter cette carte</button>
								</div>
							<?php endif; ?>
						</div>
						
						<label class="option-line">
							<span>PayPal</span>
							<input type="radio" name="paiement" value="paypal" <?php echo $modePaiement === 'paypal' ? 'checked' : ''; ?>>
						</label>
						
						<!-- Affichage de l'email ou redirection PayPal -->
						<div id="paypal-section" class="paypal-section" style="<?php echo $modePaiement === 'paypal' ? '' : 'display: none;'; ?>">
							<?php if ($paypalDeja): ?>
								<p class="paypal-email">Email : <strong><?php echo htmlspecialchars($emailUser, ENT_QUOTES, 'UTF-8'); ?></strong></p>
							<?php else: ?>
								<p class="paypal-message">Vous serez redirigé vers PayPal pour configurer votre paiement.</p>
							<?php endif; ?>
						</div>
						
						<label class="option-line">
							<span>Virement</span>
							<input type="radio" name="paiement" value="virement" <?php echo $modePaiement === 'virement' ? 'checked' : ''; ?>>
						</label>
					</div>
				</div>
				<div class="checkout-section">
					<div class="section-title">Points de fidélité</div>
					<p class="muted">Disponible: <?php echo $pointsDisponibles; ?> points</p>
					<div class="points-line">
					<input class="points-input" type="number" name="points_utilises" id="points-input" min="0" max="<?php echo $pointsDisponibles; ?>" value="<?php echo $pointsDisponibles; ?>">
						<button type="button" class="btn-update">Mettre à jour le total</button>
					</div>
					<p class="muted">1 point = 0,10 € déduit</p>
				</div>
				<a class="btn-back" href="Panier.php">Retour au panier</a>
			</div>
			<div class="separator-black"></div>
			<div class="checkout-column">
				<h2 class="checkout-title">Récapitulatif</h2>

				<div class="items-mini">
					<?php foreach ($_SESSION['panier'] as $idProduit => $item): ?>
						<div class="items-mini-row">
							<span><?php echo htmlspecialchars($item['libelleProduit'], ENT_QUOTES, 'UTF-8'); ?> × <?php echo $item['quantite']; ?></span>
							<span><?php echo number_format($item['quantite'] * $item['prixProduit'], 2, ',', ' '); ?> €</span>
						</div>
					<?php endforeach; ?>
				</div>
				<div class="summary-line">
					<span>Sous-total</span>
					<strong id="summary-subtotal"><?php echo number_format($totalHT, 2, ',', ' '); ?> €</strong>
				</div>
				<div class="summary-line">
					<span>TVA (20%)</span>
					<strong id="summary-tva"><?php echo number_format($tvaMontant, 2, ',', ' '); ?> €</strong>
				</div>
				<div class="summary-line">
					<span>Points de réduction</span>
					<strong id="summary-points">- <?php echo number_format($rabaisPoints, 2, ',', ' '); ?> €</strong>
				</div>
				<div class="spacing-separator"></div>
				<div class="summary-total" id="summary-total">
					Total à payer : <?php echo number_format($totalTTC, 2, ',', ' '); ?> €
				</div>
				<button type="submit" name="confirmer_commande" value="1" class="btn-confirm">Confirmer la commande</button>
			</div>
		</div>
	</div>

	<!-- Données pour le JavaScript -->
	<input type="hidden" name="idClient" value="<?php echo $idClient; ?>">
	<input type="hidden" name="paypalDeja" value="<?php echo $paypalDeja ? '1' : '0'; ?>">
</form>

	<?php include 'include/footer.php'; ?>
	<script src="include/gestionPanier.js"></script>
</body>
</html>