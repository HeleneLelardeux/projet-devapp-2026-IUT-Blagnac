<?php
session_start();
include 'include/connect.inc.php';

// Vérification de la connexion et du rôle
if (!isset($_SESSION["acces"]) || $_SESSION["acces"] !== "oui" || $_SESSION["role"] !== "acheteur") {
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Accès refusé. Veuillez vous connecter en tant qu'acheteur."));
    exit();
}

// Initialisation des variables globales ^^'
$emailUser = isset($_SESSION["nom"]) ? $_SESSION["nom"] : null;
$idClient = 0;
$pointsDisponibles = 0;
$carteBancaire = null;
$paypalDeja = false;
$adresseDomicile = null;
$adressePointRelais = null;

// Vérifier si PayPal a été confirmé dans la session (si on passe par verifPaypal ou pas)
if (isset($_SESSION['paypal_confirme']) && $_SESSION['paypal_confirme']) {
	$paypalDeja = true;
}

// Récup des donénes clients
if ($emailUser) {
	$sqlClient = "SELECT idClient, pointsFideliteClient, NumAdrClient, VoieAdrClient FROM CLIENT WHERE idUser = (SELECT idUser FROM UTILISATEUR WHERE emailUser = :emailUser)";
	$stmtClient = $conn->prepare($sqlClient);
	$stmtClient->execute([':emailUser' => $emailUser]);
	$client = $stmtClient->fetch(PDO::FETCH_ASSOC);
	
	if ($client) {
		$idClient = (int)$client['idClient'];
		$pointsDisponibles = (int)$client['pointsFideliteClient'];
		
		// infos dans la table CLIENT ?
		if (!empty($client['NumAdrClient']) && !empty($client['VoieAdrClient'])) {
			$adresseDomicile = ['type' => 'CLIENT', 'numAdr' => $client['NumAdrClient'], 'voie' => $client['VoieAdrClient']];
		}
		
		// Récup les adresses du client (domicile et point relais)
		$sqlAdr = "SELECT idAdresse, voie, pointRelais FROM ADRESSE_LIVRAISON WHERE idClient = :idClient ORDER BY idAdresse DESC";
		$stmtAdr = $conn->prepare($sqlAdr);
		$stmtAdr->execute([':idClient' => $idClient]);
		$adresses = $stmtAdr->fetchAll(PDO::FETCH_ASSOC);
		
		foreach ($adresses as $adr) {
			// Check une adresse de domicile (pas de pointRelais ou pointRelais vide)
			if (empty($adr['pointRelais']) && !$adresseDomicile) {
				$adresseDomicile = ['type' => 'ADRESSE_LIVRAISON', 'id' => $adr['idAdresse'], 'voie' => $adr['voie']];
			}

			// Check une adresse de point relais
			if (!empty($adr['pointRelais']) && !$adressePointRelais) {
				$adressePointRelais = ['type' => 'ADRESSE_LIVRAISON', 'id' => $adr['idAdresse'], 'pointRelais' => $adr['pointRelais'], 'voie' => $adr['voie']];
			}
		}
		
		// Récup la carte bancaire du client
		$sqlCarte = "SELECT idCarte, cardBrand, cardLast4, titulaireCarte, dateExp FROM CARTE_BANCAIRE WHERE idClient = :idClient AND isActive = 1 LIMIT 1";
		$stmtCarte = $conn->prepare($sqlCarte);
		$stmtCarte->execute([':idClient' => $idClient]);
		$carteBancaire = $stmtCarte->fetch(PDO::FETCH_ASSOC);
	}
}

// Si idProduit est fourni en GET, ajouter le produit au panier (normalement 100% des cas mais azy)
// PS : il faudra voir pour les pages d'erreurs plus tard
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

// Confirmation de la commande (HAHAHAHAHAHAHAHAH.....)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmer_commande'])) {
	
	// Question de sécurité / Autant le mettre ici (il était ligne 1 à la base)
	$emailUser = isset($_SESSION["nom"]) ? $_SESSION["nom"] : null;
	if (!$emailUser || empty($_SESSION['panier'])) {
		header('Location: FormConnexion.php');
		exit;
	}

	try {
		$conn->beginTransaction();

		// Récup l'idClient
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

		// Les montants (les prix sont déjà TTC)
		$totalTTC = 0;
		foreach ($_SESSION['panier'] as $item) {
			$totalTTC += $item['quantite'] * $item['prixProduit'];
		}
		// TVA incluse dans le prix TTC (20% = TTC / 6)
		$tvaMontant = $totalTTC / 6;
		$totalHT = $totalTTC - $tvaMontant;
		$rabaisPoints = $pointsUtilisesActuels * 0.5;
		$montantTotal = max(0, $totalTTC - $rabaisPoints);

		$modeLivraison = isset($_POST['livraison']) ? $_POST['livraison'] : 'domicile';
		$modePaiement = isset($_POST['paiement']) ? $_POST['paiement'] : 'cb';

		// Récup le idPaiement dans la bd et mettre un + 1 (pour éviter un doublon et tout casser)
		$sqlMaxPaiement = "SELECT MAX(idPaiement) as maxId FROM PAIEMENT";
		$stmtMaxPaiement = $conn->prepare($sqlMaxPaiement);
		$stmtMaxPaiement->execute();
		$resultMaxPaiement = $stmtMaxPaiement->fetch(PDO::FETCH_ASSOC);
		$idPaiement = ($resultMaxPaiement['maxId'] ?? 0) + 1;

		// Ajouter le paiement dans la bd
		$sqlInsertPaiement = "INSERT INTO PAIEMENT (idPaiement, typePaiement, montant, datePaiement) VALUES (:idPaiement, :typePaiement, :montant, CURDATE())";
		$stmtInsertPaiement = $conn->prepare($sqlInsertPaiement);
		$stmtInsertPaiement->execute([':idPaiement' => $idPaiement, ':typePaiement' => ucfirst($modePaiement) === 'Cb' ? 'Carte' : ucfirst($modePaiement), ':montant' => $montantTotal]);

		// Récup la commande existante "À payé" du client (au lieu de créer une nouvelle)
		$sqlExistingCommande = "SELECT idCommande FROM COMMANDE WHERE idClient = :idClient AND statutCommande = 'A payé' ORDER BY idCommande DESC LIMIT 1";
		$stmtExistingCommande = $conn->prepare($sqlExistingCommande);
		$stmtExistingCommande->execute([':idClient' => $idClient]);
		$existingCommande = $stmtExistingCommande->fetch(PDO::FETCH_ASSOC);
		
		if (!$existingCommande) {
			throw new Exception('Aucune commande en cours trouvée');
		}

		$idCommande = (int)$existingCommande['idCommande'];

		// Mettre à jour la commande existante
		$sqlUpdateCommande = "UPDATE COMMANDE SET dateCommande = CURDATE(), statutCommande = 'Payé', modeLivraison = :modeLivraison, montantHT = :montantHT, montantTVA = :montantTVA, montantTotal = :montantTotal, tauxTVA = 0.20, remise = :remise, idPaiement = :idPaiement WHERE idCommande = :idCommande";
		$stmtUpdateCommande = $conn->prepare($sqlUpdateCommande);
		$stmtUpdateCommande->execute([':modeLivraison' => $modeLivraison === 'pointrelais' ? 'Point Relais' : 'Domicile', ':montantHT' => $totalHT, ':montantTVA' => $tvaMontant, ':montantTotal' => $montantTotal, ':remise' => $rabaisPoints, ':idCommande' => $idCommande, ':idPaiement' => $idPaiement]);

		// Retirer les produits du stock
		$sqlLignesCommande = "SELECT idProduit, quantite FROM LIGNE_COMMANDE WHERE idCommande = :idCommande";
		$stmtLignesCommande = $conn->prepare($sqlLignesCommande);
		$stmtLignesCommande->execute([':idCommande' => $idCommande]);
		$lignesCommande = $stmtLignesCommande->fetchAll(PDO::FETCH_ASSOC);

		foreach ($lignesCommande as $ligne) {
			$sqlUpdateStock = "UPDATE PRODUIT SET stockProduit = stockProduit - :quantite WHERE idProduit = :idProduit";
			$stmtUpdateStock = $conn->prepare($sqlUpdateStock);
			$stmtUpdateStock->execute([':quantite' => $ligne['quantite'], ':idProduit' => $ligne['idProduit']]);
		}

		// Mettre à jour les points de fidélité (absolute cinema)
		if ($pointsUtilisesActuels > 0) {
			$sqlUpdatePoints = "UPDATE CLIENT SET pointsFideliteClient = pointsFideliteClient - :points WHERE idClient = :idClient";
			$stmtUpdatePoints = $conn->prepare($sqlUpdatePoints);
			$stmtUpdatePoints->execute([ ':points' => $pointsUtilisesActuels, ':idClient' => $idClient ]);
		}

		// Les livraisons
		$transporteurs = ['La Poste', 'UPS', 'Fedex', 'DHL'];
		$transporteur = $transporteurs[array_rand($transporteurs)];
		$datePaiement = date('Y-m-d');
		$dateExpedition = date('Y-m-d', strtotime($datePaiement . ' + 1 day')); // merci de ne pas me demander comment...
		$dateLivraisonPrevue = date('Y-m-d', strtotime($dateExpedition . ' + 4 days')); // ...nous sachons.
		
		// Récup le Type de livraison
		$typeLivraison = ($modeLivraison === 'pointrelais') ? 'PointRelais' : 'Domicile';
		
		// Récup l'idAdresse par rapport au mode de livraison
		$idAdresse = 0;
		if ($modeLivraison === 'pointrelais') {
			// Si point relais : adresse avec pointRelais
			if ($adressePointRelais && isset($adressePointRelais['id'])) {
				$idAdresse = (int)$adressePointRelais['id'];
			}
		} else {
			// Si domicile : adresse de domicile
			if ($adresseDomicile) {
				// Si l'adresse domicile a un id, l'utiliser directement (version rapide)
				if (isset($adresseDomicile['id'])) {
					$idAdresse = (int)$adresseDomicile['id'];
				} else if ($adresseDomicile['type'] === 'CLIENT') {
					// Si l'adresse domicile vient de la table CLIENT, chercher ou créer dans ADRESSE_LIVRAISON (version souffrance [+0,03s de latence btw #cringe])
					$voieComplete = $adresseDomicile['numAdr'] . ' ' . $adresseDomicile['voie'];
					$sqlCheckAdr = "SELECT idAdresse FROM ADRESSE_LIVRAISON WHERE idClient = :idClient AND voie = :voie AND pointRelais IS NULL LIMIT 1";
					$stmtCheckAdr = $conn->prepare($sqlCheckAdr);
					$stmtCheckAdr->execute([':idClient' => $idClient, ':voie' => $voieComplete]);
					$existingAdr = $stmtCheckAdr->fetch(PDO::FETCH_ASSOC);
					
					if ($existingAdr) {
						// Adresse existe déjà dans ADRESSE_LIVRAISON : génial
						$idAdresse = (int)$existingAdr['idAdresse'];
					} else {
						// Adresse n'existe pas dans ADRESSE_LIVRAISON : pas génial, faut la créer
						$sqlMaxAdr = "SELECT MAX(idAdresse) as maxId FROM ADRESSE_LIVRAISON";
						$stmtMaxAdr = $conn->prepare($sqlMaxAdr);
						$stmtMaxAdr->execute();
						$resultMaxAdr = $stmtMaxAdr->fetch(PDO::FETCH_ASSOC);
						$idAdresse = ($resultMaxAdr['maxId'] ?? 0) + 1;
						
						// Récup les données du client
						$sqlClientData = "SELECT NomClient, PrenomClient, CompAdrClient, CodePosteAdrClient, VilleClient, TelClient FROM CLIENT WHERE idClient = :idClient";
						$stmtClientData = $conn->prepare($sqlClientData);
						$stmtClientData->execute([':idClient' => $idClient]);
						$clientData = $stmtClientData->fetch(PDO::FETCH_ASSOC);
						
						$nomDestinataire = ($clientData['PrenomClient'] ?? '') . ' ' . ($clientData['NomClient'] ?? '');
						$complementAdr = $clientData['CompAdrClient'] ?? null;
						$codePostal = $clientData['CodePosteAdrClient'] ?? null;
						$ville = $clientData['VilleClient'] ?? null;
						$telephone = $clientData['TelClient'] ?? null;
						
						// Créer l'adresse dans ADRESSE_LIVRAISON
						$sqlInsertAdrFromClient = "INSERT INTO ADRESSE_LIVRAISON (idAdresse, voie, ville, codePostal, complement, nomDestinataire, telephoneContact, pointRelais, idClient, emailContact) VALUES (:idAdresse, :voie, :ville, :codePostal, :complement, :nomDestinataire, :telephoneContact, NULL, :idClient, :emailContact)";
						$stmtInsertAdrFromClient = $conn->prepare($sqlInsertAdrFromClient);
						$stmtInsertAdrFromClient->execute([':idAdresse' => $idAdresse, ':voie' => $voieComplete, ':ville' => $ville, ':codePostal' => $codePostal, ':complement' => $complementAdr, ':nomDestinataire' => trim($nomDestinataire), ':telephoneContact' => $telephone, ':idClient' => $idClient, ':emailContact' => $emailUser]);
					}
				}
			}
		}
		
		// Si aucune adresse trouvée, créer une erreur (je pense qu'on pourra retirer ça plus tard)
		if ($idAdresse === 0) {
			throw new Exception('Aucune adresse de livraison valide trouvée. Veuillez ajouter une adresse.');
		}
		
		// Récup idLivraison et incrémenter + 1
		$sqlMaxLivraison = "SELECT MAX(idLivraison) as maxId FROM LIVRAISON";
		$stmtMaxLivraison = $conn->prepare($sqlMaxLivraison);
		$stmtMaxLivraison->execute();
		$resultMaxLivraison = $stmtMaxLivraison->fetch(PDO::FETCH_ASSOC);
		$idLivraison = ($resultMaxLivraison['maxId'] ?? 0) + 1;
		
		// Ajouter la livraison dans la bd
		$sqlInsertLivraison = "INSERT INTO LIVRAISON (idLivraison, typeLivraison, statutLivraison, transporteur, dateExpedition, dateLivraisonPrevue, dateLivraisonReelle, idCommande, idAdresse) VALUES (:idLivraison, :typeLivraison, 'En préparation', :transporteur, :dateExpedition, :dateLivraisonPrevue, NULL, :idCommande, :idAdresse)";
		$stmtInsertLivraison = $conn->prepare($sqlInsertLivraison);
		$stmtInsertLivraison->execute([':idLivraison' => $idLivraison, ':typeLivraison' => $typeLivraison, ':transporteur' => $transporteur, ':dateExpedition' => $dateExpedition, ':dateLivraisonPrevue' => $dateLivraisonPrevue, ':idCommande' => $idCommande, ':idAdresse' => $idAdresse]);
		$conn->commit();

		// Procédure pour attribuer les points de fidélité
		$sqlAttribuerPoints = "CALL AttribuerPointsFidelite(:idClient, :idCommande)";
		$stmtAttribuerPoints = $conn->prepare($sqlAttribuerPoints);
		$stmtAttribuerPoints->execute([':idClient' => $idClient, ':idCommande' => $idCommande]);

		// Stocker les données de la commande en session et rediriger (en théorie la commande est ok ici)
		$_SESSION['commande_data'] = ['idCommande' => $idCommande, 'montantTotal' => $montantTotal];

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

// Traitement de l'ajout d'adresse de livraison (domicile ou point relais)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$rawInput = file_get_contents('php://input');
	$input = json_decode($rawInput, true);
	
	if (isset($input['action']) && $input['action'] === 'ajouter_adresse') {
		header('Content-Type: application/json; charset=utf-8');
		
		// Récup l'idClient depuis la session (c'est explicite ici)
		$emailUser = isset($_SESSION["nom"]) ? $_SESSION["nom"] : null;
		if (!$emailUser) {
			echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté']);
			exit;
		}
		
		// Récupérer l'idClient, nom, prénom et téléphone de l'utilisateur
		$sqlClient = "SELECT idClient, NomClient, PrenomClient, TelClient FROM CLIENT WHERE idUser = (SELECT idUser FROM UTILISATEUR WHERE emailUser = :emailUser)";
		$stmtClient = $conn->prepare($sqlClient);
		$stmtClient->execute([':emailUser' => $emailUser]);
		$clientData = $stmtClient->fetch(PDO::FETCH_ASSOC);
		
		if (!$clientData) {
			echo json_encode(['success' => false, 'message' => 'Client non trouvé']);
			exit;
		}
		
		$idClient = (int)$clientData['idClient'];
		$nomDestinataire = $clientData['PrenomClient'] . ' ' . $clientData['NomClient'];
		$telClient = $clientData['TelClient'] ?? null;
		
		$type = isset($input['type']) ? trim($input['type']) : '';
		$num = isset($input['num']) ? trim($input['num']) : '';
		$voie = isset($input['voie']) ? trim($input['voie']) : '';
		$ville = isset($input['ville']) ? trim($input['ville']) : '';
		$codePostal = isset($input['codePostal']) ? trim($input['codePostal']) : '';
		$complement = isset($input['complement']) ? trim($input['complement']) : '';
		$pointRelais = isset($input['pointRelais']) ? trim($input['pointRelais']) : '';
		
		// Construire la voie complète pour le point relais entre autre
		$voieComplete = $num . ' ' . $voie;
		
		if (!$num || !$voie || !$ville || !$codePostal || ($type === 'relais' && !$pointRelais)) {
			echo json_encode(['success' => false, 'message' => 'Données incomplètes']);
			exit;
		}

		// Validation côté serveur pour le mode DOMICILE
		if ($type === 'domicile') {
			// Numéro : uniquement chiffres, maximum 10
			if (!preg_match('/^\d{1,10}$/', $num)) {
				echo json_encode(['success' => false, 'message' => 'Numéro de rue invalide — uniquement des chiffres, maximum 10 caractères.']);
				exit;
			}

			// Voie : uniquement lettres (y compris accents) et espaces, maximum 50
			if (!preg_match('/^[\p{L} ]{1,50}$/u', $voie)) {
				echo json_encode(['success' => false, 'message' => 'Voie invalide — uniquement des lettres et espaces autorisés, maximum 50 caractères.']);
				exit;
			}

			// Complément : optionnel, n'accepte pas les caractères spéciaux
			if ($complement !== '' && !preg_match('/^[\p{L}0-9\s\-\'\.,]{0,50}$/u', $complement)) {
				echo json_encode(['success' => false, 'message' => 'Complément invalide — pas de caractères spéciaux. Autorisé : lettres, chiffres, espaces, - , "\' , . , ,']);
				exit;
			}

			// Code postal : uniquement chiffres, exactement 5
			if (!preg_match('/^\d{5}$/', $codePostal)) {
				echo json_encode(['success' => false, 'message' => 'Code postal invalide — uniquement des chiffres, exactement 5 caractères.']);
				exit;
			}

			// Ville : uniquement lettres (y compris accents) et espaces, maximum 50
			if (!preg_match('/^[\p{L} ]{1,50}$/u', $ville)) {
				echo json_encode(['success' => false, 'message' => 'Ville invalide — uniquement des lettres et espaces autorisés, maximum 50 caractères.']);
				exit;
			}
		}

		// Validation pour le mode RELAIS
		if ($type === 'relais') {
			// Nom du point relais : uniquement lettres, apostrophes, tirets et espaces, max 50
			if (!preg_match('/^[\p{L}\'\- ]{1,50}$/u', $pointRelais)) {
				echo json_encode(['success' => false, 'message' => 'Nom du point relais invalide — uniquement des lettres, apostrophes, tirets et espaces autorisés, maximum 50 caractères.']);
				exit;
			}

			// Numéro : uniquement chiffres, maximum 10
			if (!preg_match('/^\d{1,10}$/', $num)) {
				echo json_encode(['success' => false, 'message' => 'Numéro de rue invalide — uniquement des chiffres, maximum 10 caractères.']);
				exit;
			}

			// Voie : uniquement lettres et espaces, maximum 50
			if (!preg_match('/^[\p{L} ]{1,50}$/u', $voie)) {
				echo json_encode(['success' => false, 'message' => 'Voie invalide — uniquement des lettres et espaces autorisés, maximum 50 caractères.']);
				exit;
			}

			// Code postal : uniquement chiffres, exactement 5
			if (!preg_match('/^\d{5}$/', $codePostal)) {
				echo json_encode(['success' => false, 'message' => 'Code postal invalide — uniquement des chiffres, exactement 5 caractères.']);
				exit;
			}

			// Ville : uniquement lettres et espaces, maximum 50
			if (!preg_match('/^[\p{L} ]{1,50}$/u', $ville)) {
				echo json_encode(['success' => false, 'message' => 'Ville invalide — uniquement des lettres et espaces autorisés, maximum 50 caractères.']);
				exit;
			}
		}
		
		try {
			// Récup idAdresse et incrémenter + 1 (encore)
			$sqlMaxAdr = "SELECT MAX(idAdresse) as maxId FROM ADRESSE_LIVRAISON";
			$stmtMaxAdr = $conn->prepare($sqlMaxAdr);
			$stmtMaxAdr->execute();
			$resultMaxAdr = $stmtMaxAdr->fetch(PDO::FETCH_ASSOC);
			$idAdresse = ($resultMaxAdr['maxId'] ?? 0) + 1;
			
			// Ajouter l'adresse de livraison
			$sqlInsertAdr = "INSERT INTO ADRESSE_LIVRAISON (idAdresse, voie, ville, codePostal, complement, nomDestinataire, telephoneContact, pointRelais, idClient, emailContact) VALUES (:idAdresse, :voie, :ville, :codePostal, :complement, :nomDestinataire, :telephoneContact, :pointRelais, :idClient, :emailContact)";
			$stmtInsertAdr = $conn->prepare($sqlInsertAdr);
			
			// Déterminer complement et telephoneContact selon le type (90% ce sera null donc whatever)
			$complementValue = ($type === 'domicile') ? $complement : null;
			$telephoneValue = ($type === 'relais') ? $telClient : null;
			
			$stmtInsertAdr->execute([':idAdresse' => $idAdresse, ':voie' => $voieComplete, ':ville' => $ville, ':codePostal' => $codePostal, ':complement' => $complementValue, ':nomDestinataire' => $nomDestinataire, ':telephoneContact' => $telephoneValue, ':pointRelais' => ($type === 'relais' ? $pointRelais : null), ':idClient' => $idClient, ':emailContact' => $emailUser]);
			
			// Si c'est une adresse de domicile, mettre à jour la table CLIENT (c'est logique si une personne déménage etc)
			if ($type === 'domicile') {
				$sqlUpdateClient = "UPDATE CLIENT SET NumAdrClient = :num, VoieAdrClient = :voie, CompAdrClient = :complement, CodePosteAdrClient = :codePostal, VilleClient = :ville WHERE idClient = :idClient";
				$stmtUpdateClient = $conn->prepare($sqlUpdateClient);
			$stmtUpdateClient->execute([':num' => (int)$num, ':voie' => $voie, ':complement' => $complement, ':codePostal' => $codePostal, ':ville' => $ville, ':idClient' => $idClient]);
			}
			
			echo json_encode(['success' => true, 'message' => 'Adresse ajoutée avec succès', 'idAdresse' => $idAdresse]);
		} catch (Exception $e) {
			echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
		}
		exit;
	}
}

// Ajout de la carte bancaire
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

		// Mon micmac secret pour définir la marque de la carte (spoiler : selon le premier chiffre)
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

		// Récup les 4 derniers chiffres
		$cardLast4 = substr($cardNumber, -4);

		// Token pour caché la carte dans la base de données (ex : tok_xxxxxxxx)
		$randomBytes = bin2hex(random_bytes(4));
		$cardToken = 'tok_' . $randomBytes;

		// Vérif si la carte est active (dateAjout < dateExp)
		$today = date('Y-m-d');
		$dateExpParts = explode('/', $dateExp);
		$expMonth = $dateExpParts[0];
		$expYear = '20' . $dateExpParts[1];

		$expirationDate = date('Y-m-t', strtotime("$expYear-$expMonth-01"));
		$isActive = ($today <= $expirationDate) ? 1 : 0;

		try {
			// Récup idCarte et ... suspens ... incrémenter + 1 (encore et toujours)
			$sqlMaxCarte = "SELECT MAX(idCarte) as maxId FROM CARTE_BANCAIRE";
			$stmtMaxCarte = $conn->prepare($sqlMaxCarte);
			$stmtMaxCarte->execute();
			$resultMaxCarte = $stmtMaxCarte->fetch(PDO::FETCH_ASSOC);
			$idCarte = ($resultMaxCarte['maxId'] ?? 0) + 1;

			// Ajouter la carte dans la base de données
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

// Récup l'email de l'utilisateur en session
$emailUser = isset($_SESSION["nom"]) ? $_SESSION["nom"] : null;
$erreur_commande = null;

$totalTTC = 0;
foreach ($_SESSION['panier'] as $item) {
	$totalTTC += $item['quantite'] * $item['prixProduit'];
}

// TVA incluse dans le prix TTC (20% = TTC / 5)
$tvaMontant = $totalTTC / 5;
$totalHT = $totalTTC - $tvaMontant;

// Livraison: Domicile ou Point Relais
$livraisonOptions = ['domicile', 'pointrelais'];

$livraisonChoisie = (isset($_GET['livraison']) && in_array($_GET['livraison'], $livraisonOptions)) ? $_GET['livraison'] : ((isset($_POST['livraison']) && in_array($_POST['livraison'], $livraisonOptions)) ? $_POST['livraison'] : 'domicile');

// Conversion des points: 1 pt = 0,5 € (d'ailleurs : " ctrl + alt + e = € ")
$pointsDemandes = isset($_POST['points_utilises']) ? max(0, (int)$_POST['points_utilises']) : 0;
$pointsUtilises = min($pointsDemandes, $pointsDisponibles);
$rabaisPoints = $pointsUtilises * 0.5;

// Déterminer le mode de paiement par défaut
// Si on vient de verifPaypal.php, sélectionner PayPal
if (isset($_SESSION['paypal_confirme']) && $_SESSION['paypal_confirme']) {
	$modePaiement = isset($_POST['paiement']) ? $_POST['paiement'] : 'paypal';
	// Nettoyer la session après utilisation
	unset($_SESSION['paypal_confirme']);
} else {
	$modePaiement = isset($_POST['paiement']) ? $_POST['paiement'] : 'cb';
}

$totalAPayer = max(0, $totalTTC - $rabaisPoints);
?>

<!-- et maintenant la partie HTML -->
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Arcania - Confirmation du panier</title>
	<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">

	<!-- Les CSS -->
	<link rel="stylesheet" href="CSS/general.css">
	<link rel="stylesheet" href="CSS/header.css">
	<link rel="stylesheet" href="CSS/footer.css">
	<link rel="stylesheet" href="CSS/index.css">
	<link rel="stylesheet" href="CSS/produits.css">

	<link rel="stylesheet" href="CSS/gestionPanier.css">
	
	<script>
	(function() {
	  var stored = null;
	  try { stored = localStorage.getItem('darkMode'); } catch (e) { stored = null; }
	  if (stored === 'true') {
	    document.documentElement.classList.add('dark');
	  }
	})();
	</script>
</head>
<body>
	<form method="post" action="" id="checkout-form">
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
								<span> <!-- Ajoute entre parenthèse l'adresse si elle existe -->
									Domicile 
									<?php if ($adresseDomicile): ?>
										(<?php echo htmlspecialchars($adresseDomicile['numAdr'], ENT_QUOTES, 'UTF-8'); ?> <?php echo htmlspecialchars($adresseDomicile['voie'], ENT_QUOTES, 'UTF-8'); ?>)
									<?php endif; ?>
								</span>
								<input type="radio" name="livraison" value="domicile" data-price="0" <?php echo $livraisonChoisie === 'domicile' ? 'checked' : ''; ?>>
							</label>
							
							<!-- Formulaire pour l'ajout de l'adresse -->
							<?php if (!$adresseDomicile): ?>
								<div id="form-domicile" class="form-adresse" style="display: block;">
									<div class="form-group-row">
										<div class="form-group">
											<label>Numéro</label>
											<input type="text" id="dom-num" placeholder="789" maxlength="10" pattern="\d{1,10}" inputmode="numeric" title="Uniquement des chiffres, maximum 10 caractères">
										</div>
										<div class="form-group">
											<label>Voie</label>
											<input type="text" id="dom-voie" placeholder="Rue de la Ruine" maxlength="50" pattern="[A-Za-zÀ-ÖØ-öø-ÿ ]{1,50}" title="Uniquement des lettres et espaces autorisés, maximum 50 caractères">
										</div>
									</div>
									<div class="form-group">
										<label>Complément (optionnel)</label>
										<input type="text" id="dom-complement" placeholder="Appartement, Étage..." maxlength="50">
									</div>
									<div class="form-group-row">
										<div class="form-group">
											<label>Code postal</label>
											<input type="text" id="dom-codepostal" placeholder="31000" maxlength="5" pattern="\d{5}" inputmode="numeric" title="Uniquement des chiffres, exactement 5 caractères">
										</div>
										<div class="form-group">
											<label>Ville</label>
											<input type="text" id="dom-ville" placeholder="Toulouse" maxlength="50" pattern="[A-Za-zÀ-ÖØ-öø-ÿ ]{1,50}" title="Uniquement des lettres et espaces autorisés, maximum 50 caractères">
										</div>
									</div>
									<button type="button" class="btn-ajouter-adresse" data-type="domicile">Ajouter cette adresse</button>
								</div>
							<?php endif; ?>
							
							<label class="option-line">
								<span><!-- Ajoute entre parenthèse le nom du relais s'il existe -->
									Point Relais
									<?php if ($adressePointRelais): ?>
										(<?php echo htmlspecialchars($adressePointRelais['pointRelais'], ENT_QUOTES, 'UTF-8'); ?>)
									<?php endif; ?>
								</span>
								<input type="radio" name="livraison" value="pointrelais" data-price="0" <?php echo $livraisonChoisie === 'pointrelais' ? 'checked' : ''; ?>>
							</label>
							
							<!-- Formulaire pour l'ajout de l'adresse de point relais -->
							<?php if (!$adressePointRelais): ?>
								<div id="form-pointrelais" class="form-adresse" style="display: none;">
									<div class="form-group">
										<label>Nom du Point Relais</label>
										<input type="text" id="pr-pointrelais" placeholder="Relais Colis - Toulouse" maxlength="50" pattern="[A-Za-zÀ-ÖØ-öø-ÿ'\- ]{1,50}" title="Uniquement des lettres, apostrophes, tirets et espaces autorisés, maximum 50 caractères">
									</div>
									<div class="form-group-row">
										<div class="form-group">
											<label>Numéro</label>
											<input type="text" id="pr-num" placeholder="789" maxlength="10" pattern="\d{1,10}" inputmode="numeric" title="Uniquement des chiffres, maximum 10 caractères">
										</div>
										<div class="form-group">
											<label>Voie</label>
											<input type="text" id="pr-voie" placeholder="Rue de la Ruine" maxlength="50" pattern="[A-Za-zÀ-ÖØ-öø-ÿ ]{1,50}" title="Uniquement des lettres et espaces autorisés, maximum 50 caractères">
										</div>
									</div>
									<div class="form-group-row">
										<div class="form-group">
											<label>Code postal</label>
											<input type="text" id="pr-codepostal" placeholder="31000" maxlength="5" pattern="\d{5}" inputmode="numeric" title="Uniquement des chiffres, exactement 5 caractères">
										</div>
										<div class="form-group">
											<label>Ville</label>
											<input type="text" id="pr-ville" placeholder="Toulouse" maxlength="50" pattern="[A-Za-zÀ-ÖØ-öø-ÿ ]{1,50}" title="Uniquement des lettres et espaces autorisés, maximum 50 caractères">
										</div>
									</div>
									<button type="button" class="btn-ajouter-adresse" data-type="relais">Ajouter cette adresse</button>
								</div>
							<?php endif; ?>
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
								<!-- Formulaire pour ajouter une carte -->
								<div id="form-carte" class="form-carte">
									<div class="form-group">
										<label>Numéro de carte</label>
										<input type="text" id="carte-numero" name="carte_numero" placeholder="1234 5678 9012 3456" maxlength="19" class="input-carte-numero">
									</div>
									<div class="form-group">
										<label>Titulaire</label>
										<input type="text" id="carte-titulaire" name="carte_titulaire" placeholder="Nom Prénom" class="input-carte-titulaire">
									</div>
									<div class="form-group-row">
										<div class="form-group">
											<label>Date d'expiration</label>
											<input type="text" id="carte-date" name="carte_date" placeholder="MM/YY" maxlength="5" class="input-carte-date">
										</div>
										<div class="form-group">
											<label>CVV</label>
											<input type="text" id="carte-cvv" name="carte_cvv" placeholder="123" maxlength="4" class="input-carte-cvv">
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
					<input class="points-input" type="number" name="points_utilises" id="points-input" min="0" max="<?php echo $pointsDisponibles; ?>" value="0" onkeypress="if(event.key==='Enter'){event.preventDefault(); document.querySelector('.btn-update').click();}">
						<button type="button" class="btn-update">Mettre à jour le total</button>
					</div>
					<p class="muted">1 point = 0,50 € déduit</p>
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
					<span>Montant TTC</span>
					<strong id="summary-subtotal"><?php echo number_format($totalTTC, 2, ',', ' '); ?> €</strong>
				</div>
				<div class="summary-line">
					<span>Dont TVA (20%)</span>
					<strong id="summary-tva"><?php echo number_format($tvaMontant, 2, ',', ' '); ?> €</strong>
				</div>
				<div class="summary-line">
					<span>Remise</span>
					<strong id="summary-points">- <?php echo number_format($rabaisPoints, 2, ',', ' '); ?> €</strong>
				</div>
				<div class="spacing-separator"></div>
				<div class="summary-total" id="summary-total">
					Total à payer : <?php echo number_format($totalAPayer, 2, ',', ' '); ?> €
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