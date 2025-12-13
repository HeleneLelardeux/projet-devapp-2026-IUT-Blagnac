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
      <div class="table-container">
        <table>
          <thead>
            <tr>
              <th>ID Commande</th>
              <th>Date</th>
              <th>Statut</th>
              <th>Mode Livraison</th>
              <th>Montant HT</th>
              <th>TVA</th>
              <th>Total</th>
              <th>Remise</th>
              <th>Paiement</th>
              <th>Date Paiement</th>
              <th>Livraison</th>
              <th>Transporteur</th>
              <th>Date Expédition</th>
              <th>Date Livraison Prévue</th>
              <th>Date Livraison Réelle</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($commandes as $commande): ?>
              <tr>
                <td><?= safe($commande['idCommande']) ?></td>
                <td><?= safe($commande['dateCommande']) ?></td>
                <td><?= safe($commande['statutCommande']) ?></td>
                <td><?= safe($commande['modeLivraison']) ?></td>
                <td><?= safe($commande['montantHT']) ?> €</td>
                <td><?= safe($commande['montantTVA']) ?> € (<?= safe($commande['tauxTVA']) ?>)</td>
                <td><strong><?= safe($commande['montantTotal']) ?> €</strong></td>
                <td><?= safe($commande['remise']) ?> €</td>
                <td><?= safe($commande['typePaiement']) ?> (<?= safe($commande['montantPaiement']) ?> €)</td>
                <td><?= safe($commande['datePaiement']) ?></td>
                <td><?= safe($commande['typeLivraison']) ?> - <?= safe($commande['statutLivraison']) ?></td>
                <td><?= safe($commande['transporteur']) ?></td>
                <td><?= safe($commande['dateExpedition']) ?></td>
                <td><?= safe($commande['dateLivraisonPrevue']) ?></td>
                <td><?= safe($commande['dateLivraisonReelle']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p>Données pas disponibles.</p>
    <?php endif; ?>
  </div>

  <?php include 'include/footer.php'; ?>

</body>
</html>
