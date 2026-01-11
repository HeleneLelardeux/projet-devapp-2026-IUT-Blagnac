<?php 
session_start();
include 'include/connect.inc.php'; // Connexion à la base de données

// Vérification de la connexion et du rôle
if (!isset($_SESSION["acces"]) || $_SESSION["acces"] !== "oui" || $_SESSION["role"] !== "acheteur") {
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Accès refusé. Veuillez vous connecter en tant qu'acheteur."));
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

// -------------------------
//  AJOUT : FILTRE STATUT
// -------------------------
$filtre = isset($_GET['filtre']) ? $_GET['filtre'] : '';
$conditionFiltre = "";

if ($filtre === "preparation") {
    $conditionFiltre = " AND LOWER(l.statutLivraison) LIKE '%préparation%'";
} elseif ($filtre === "livraison") {
    $conditionFiltre = " AND (LOWER(l.statutLivraison) LIKE '%livraison%' 
                           OR LOWER(l.statutLivraison) LIKE '%expédi%' 
                           OR LOWER(l.statutLivraison) LIKE '%expedie%')";
} elseif ($filtre === "livree") {
    $conditionFiltre = " AND (LOWER(l.statutLivraison) LIKE '%livrée%' 
                           OR LOWER(l.statutLivraison) LIKE '%livre%')";
}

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
            WHERE co.idClient = :idClient $conditionFiltre
            ORDER BY co.dateCommande DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute([':idClient' => $idClient]);
    $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fonction utilitaire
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
  <script>
  (function() {
    var stored = null;
    try { stored = localStorage.getItem('darkMode'); } catch (e) { stored = null; }
    if (stored === 'true') {
      document.documentElement.className = 'dark';
    }
  })();
  </script>
</head>
<body style="margin:0; display:flex; flex-direction:column; min-height:100vh;">

  <div style="flex:1;">
    <?php include 'include/header.php'; ?>
    <h1>Suivi des commandes</h1>

    <!-- AJOUT : MENU FILTRE -->
    <div class="filtre-container">
        <form method="GET">
            <label for="filtre">Filtrer par statut :</label>
            <select name="filtre" id="filtre" onchange="this.form.submit()">
                <option value="">Tous</option>
                <option value="preparation" <?= ($filtre=='preparation')?'selected':'' ?>>En préparation</option>
                <option value="livraison" <?= ($filtre=='livraison')?'selected':'' ?>>En cours de livraison</option>
                <option value="livree" <?= ($filtre=='livree')?'selected':'' ?>>Livrée</option>
            </select>
        </form>
    </div>

<?php if (!empty($commandes)): ?>
  <div class="commandes-container">
    <?php foreach ($commandes as $commande): ?>
        <?php if (strtolower(trim($commande['statutCommande'])) === 'a payé') continue; ?>
        <div class="commande-card" style="cursor:pointer;" onclick="toggleRecap('recap-<?= $commande['idCommande'] ?>')">
          <div class="commande-header">
             <h3>Commande #<?= safe($commande['idCommande']) ?></h3>
              <?php
              $statutLivraison = strtolower(trim($commande['statutLivraison']));
              $classStatut = '';
              if (strpos($statutLivraison, 'préparation') !== false || strpos($statutLivraison, 'preparation') !== false) {
                $classStatut = 'livraison-preparation';
              } elseif (strpos($statutLivraison, 'livraison') !== false || strpos($statutLivraison, 'expediee') !== false || strpos($statutLivraison, 'expédié') !== false || strpos($statutLivraison, 'expedie') !== false) {
                $classStatut = 'livraison-expediee';
              } elseif (strpos($statutLivraison, 'livrée') !== false || strpos($statutLivraison, 'livree') !== false || strpos($statutLivraison, 'livré') !== false || strpos($statutLivraison, 'livre') !== false) {
                $classStatut = 'livraison-livree';
              }
              ?>
              <span class="statut <?= $classStatut ?>"><?= safe($commande['statutLivraison']) ?></span>
          </div>

          <div class="commande-body">
            <p><strong>Date :</strong> <?= safe($commande['dateCommande']) ?></p>
            <p><strong>Mode de livraison :</strong> <?= safe($commande['modeLivraison']) ?></p>
            <p><strong>Transporteur :</strong> <?= safe($commande['transporteur']) ?></p>
            <?php if ($classStatut !== 'livraison-preparation'): ?>
              <p><strong>Date expédition :</strong> <?= safe($commande['dateExpedition']) ?></p>
            <?php endif; ?>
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
        <section id="recap-<?= $commande['idCommande'] ?>" class="commande-recap" style="display:none; margin-bottom:24px; width:100%; margin-left:auto; margin-right:auto; box-sizing:border-box; background:#faf8f4; border-radius:12px; box-shadow:0 2px 12px #0001; padding:18px;">
          <h4 style="margin-top:0;margin-bottom:18px;font-size:1.15em;font-weight:600;color:#212121;">Récapitulatif de la commande #<?= safe($commande['idCommande']) ?></h4>
          <?php
          // Récupérer les lignes de commande pour cette commande
          $sqlLignes = "SELECT lc.*, p.libelleProduit, p.photoProduit FROM LIGNE_COMMANDE lc INNER JOIN PRODUIT p ON lc.idProduit = p.idProduit WHERE lc.idCommande = :idCommande";
          $stmtLignes = $conn->prepare($sqlLignes);
          $stmtLignes->execute([':idCommande' => $commande['idCommande']]);
          $lignes = $stmtLignes->fetchAll(PDO::FETCH_ASSOC);
          foreach ($lignes as $ligne):
            $nomProduit = htmlspecialchars($ligne['libelleProduit']);
            // Comparer le prix unitaire de la ligne de commande avec celui du produit (prix catalogue)
            $sqlPrixProduit = "SELECT prixProduit FROM PRODUIT WHERE idProduit = :idProduit";
            $stmtPrixProduit = $conn->prepare($sqlPrixProduit);
            $stmtPrixProduit->execute([':idProduit' => $ligne['idProduit']]);
            $prixCatalogue = $stmtPrixProduit->fetchColumn();
            if ($prixCatalogue !== false && $ligne['prixUnitaire'] < $prixCatalogue) {
              $nomProduit .= ' <span style="color:#888;font-size:0.95em;">(Via un pack)</span>';
            }
          ?>
            <div class="recap-item" style="display:flex;align-items:center;gap:16px;margin-bottom:12px;border-bottom:1px solid #eee;padding-bottom:8px;">
              <a href="DetailsProduit.php?idProduit=<?= $ligne['idProduit'] ?>" style="text-decoration:none;">
                <img src="<?= htmlspecialchars($ligne['photoProduit']) ?>" alt="<?= htmlspecialchars($ligne['libelleProduit']) ?>" style="width:60px;height:60px;object-fit:cover;border-radius:8px;box-shadow:0 2px 8px #0002;border:1px solid #000; cursor:pointer;">
              </a>
              <div style="flex:1;">
                <div style="font-weight:600;"><a href="DetailsProduit.php?idProduit=<?= $ligne['idProduit'] ?>" style="color:inherit;text-decoration:none;cursor:pointer;" onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'"><?= $nomProduit ?></a></div>
                <div style="font-size:0.95em;color:#888;">Quantité : <?= $ligne['quantite'] ?></div>
              </div>
              <div style="font-weight:500;">Prix unitaire : <?= number_format($ligne['prixUnitaire'], 2, ',', ' ') ?> €</div>
              <div style="font-weight:500;">Total : <?= number_format($ligne['sousTotal'], 2, ',', ' ') ?> €</div>
            </div>
          <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
  </div>
<script>
function toggleRecap(id) {
  var el = document.getElementById(id);
  if (el) {
    el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'block' : 'none';
  }
}
</script>


<?php else: ?>
  <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 50vh;">
    <!-- Illustration SVG d'un colis réaliste -->
    <svg width="220" height="220" viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
      <g>
        <polygon points="20,50 60,30 100,50 60,70" fill="#e0b97a" stroke="#b48a4a" stroke-width="2"/>
        <polygon points="20,50 20,90 60,110 60,70" fill="#f5d7a1" stroke="#b48a4a" stroke-width="2"/>
        <polygon points="100,50 100,90 60,110 60,70" fill="#eac282" stroke="#b48a4a" stroke-width="2"/>
        <polygon points="20,50 60,70 100,50 60,30" fill="#f7e1b5" stroke="#b48a4a" stroke-width="2" opacity="0.5"/>
        <rect x="55" y="35" width="10" height="20" fill="#fff" opacity="0.7" rx="2"/>
        <rect x="55" y="80" width="10" height="20" fill="#fff" opacity="0.3" rx="2"/>
        <rect x="70" y="60" width="20" height="6" fill="#b48a4a" opacity="0.2" rx="2"/>
      </g>
    </svg>
    <p style="margin-top: 24px; font-size: 1.2em; color: #555; text-align: center;">Vous n'avez aucune commande en cours pour le moment.<br>Revenez plus tard ou découvrez notre <a href="Catalogue.php" style="color: #004080; text-decoration: underline;">catalogue</a> !</p>
  </div>
<?php endif; ?>

  </div>

  <?php include 'include/footer.php'; ?>

</body>
</html>
