<?php 
session_start();
include 'include/connect.inc.php'; // Connexion à la base de données

// Vérification de la connexion et du rôle
if (!isset($_SESSION["acces"]) || $_SESSION["acces"] !== "oui" || $_SESSION["role"] !== "acheteur") {
    // Redirection si non connecté ou mauvais rôle
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Veuillez vous connecter."));
    exit(); 
}

// Récupérer l'identifiant du client connecté
$emailUser = $_SESSION["nom"]; 

// Récupérer l'idClient correspondant à l'utilisateur
$sqlClient = "SELECT idClient FROM CLIENT c 
              INNER JOIN UTILISATEUR u ON c.idUser = u.idUser 
              WHERE u.emailUser = :emailUser";
$stmtClient = $conn->prepare($sqlClient);
$stmtClient->execute([':emailUser' => $emailUser]);
$client = $stmtClient->fetch(PDO::FETCH_ASSOC);

$idClient = $client ? $client['idClient'] : null;

$commandes = [];
if ($idClient) {
    // Récupérer les commandes du client avec détails
    $sql = "SELECT co.idCommande, co.dateCommande, co.statutCommande, co.modeLivraison,
                   co.montantHT, co.montantTVA, co.montantTotal, co.tauxTVA, co.remise,
                   p.typePaiement, p.montant AS montantPaiement, p.datePaiement,
                   l.typeLivraison, l.statutLivraison, l.transporteur, l.dateExpedition, l.dateLivraisonPrevue, l.dateLivraisonReelle
            FROM COMMANDE co
            LEFT JOIN PAIEMENT p ON co.idPaiement = p.idPaiement
            LEFT JOIN LIVRAISON l ON co.idCommande = l.idCommande
            WHERE co.idClient = :idClient
            ORDER BY co.dateCommande DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':idClient' => $idClient]);
    $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fonction utilitaire pour éviter les warnings quand valeur = NULL
function safe($value) {
    return $value !== null ? htmlspecialchars($value) : "Donnée non disponible";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Arcania - Suivi des commandes</title>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="CSS/general.css">
  <link rel="stylesheet" href="CSS/header.css">
  <link rel="stylesheet" href="CSS/suivicommande.css">
  <link rel="stylesheet" href="CSS/footer.css">
</head>
<body style="margin:0; display:flex; flex-direction:column; min-height:100vh;">

  <div style="flex:1;">
    <?php include 'include/header.php'; ?>
    <h2>Suivi de mes commandes</h2>
<?php if (!empty($commandes)): ?>
  <div class="commandes-container">
    <?php foreach ($commandes as $commande): ?>
      <div class="commande-card">
        <div class="commande-header">
          <h3>Commande </h3>
          <span class="statut"><?= safe($commande['statutCommande']) ?></span>
        </div>
        <div class="commande-body">
          <p><strong>Date :</strong> <?= safe($commande['dateCommande']) ?></p>
          <p><strong>Mode de livraison :</strong> <?= safe($commande['modeLivraison']) ?></p>
          <p><strong>Transporteur :</strong> <?= safe($commande['transporteur']) ?></p>
          <p><strong>Livraison :</strong> <?= safe($commande['typeLivraison']) ?> - <?= safe($commande['statutLivraison']) ?></p>
          <p><strong>Date expédition :</strong> <?= safe($commande['dateExpedition']) ?></p>
          <p><strong>Livraison prévue :</strong> <?= safe($commande['dateLivraisonPrevue']) ?></p>
          <p><strong>Livraison réelle :</strong> <?= safe($commande['dateLivraisonReelle']) ?></p>
        </div>
        <div class="commande-footer">
          <p><strong>Montant HT :</strong> <?= safe($commande['montantHT']) ?> €</p>
          <p><strong>TVA :</strong> <?= safe($commande['montantTVA']) ?> € (<?= safe($commande['tauxTVA']) ?>)</p>
          <p><strong>Total :</strong> <span class="total"><?= safe($commande['montantTotal']) ?> €</span></p>
          <p><strong>Remise :</strong> <?= safe($commande['remise']) ?> €</p>
          <p><strong>Paiement :</strong> <?= safe($commande['typePaiement']) ?> (<?= safe($commande['montantPaiement']) ?> €)</p>
          <p><strong>Date paiement :</strong> <?= safe($commande['datePaiement']) ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <p>Aucune commande disponible.</p>
<?php endif; ?>

  </div>

  <?php include 'include/footer.php'; ?>

</body>
</html>
