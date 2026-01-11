<?php
session_start();

// Vérification de la connexion et du rôle
if (!isset($_SESSION["acces"]) || $_SESSION["acces"] !== "oui" || $_SESSION["role"] !== "acheteur") {
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Accès refusé. Veuillez vous connecter en tant qu'acheteur."));
    exit();
}

// Récupérer l'historique des produits consultés depuis la session
$historique = isset($_SESSION['historique_produits']) ? $_SESSION['historique_produits'] : [];

include 'include/connect.inc.php';

function getProduitDetails($conn, $idProduit) {
    $sql = "SELECT libelleProduit, photoProduit, prixProduit FROM PRODUIT WHERE idProduit = :idProduit";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':idProduit', $idProduit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function timeAgoMinutes($index, $total) {
    // Le plus récent est à l'index 0
    $minutes = $index * 5;
    if ($minutes < 1) return "À l'instant";
    if ($minutes < 60) return "Il y a $minutes minute" . ($minutes > 1 ? "s" : "");
    $heures = floor($minutes / 60);
    $reste = $minutes % 60;
    $txt = "Il y a $heures heure" . ($heures > 1 ? "s" : "");
    if ($reste > 0) $txt .= " et $reste minute" . ($reste > 1 ? "s" : "");
    return $txt;
}

function timeAgoReal($timestamp) {
    $diff = time() - $timestamp;
    if ($diff < 60) return "À l'instant";
    if ($diff < 3600) return "Il y a " . intval($diff/60) . " minute" . (intval($diff/60)>1 ? "s" : "");
    $heures = floor($diff / 3600);
    $reste = $diff % 3600;
    $minutes = floor($reste / 60);
    $txt = "Il y a $heures heure" . ($heures > 1 ? "s" : "");
    if ($minutes > 0) $txt .= " et $minutes minute" . ($minutes > 1 ? "s" : "");
    return $txt;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcania - Historique de consultation</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="CSS/general.css">
    <link rel="stylesheet" href="CSS/header.css">
    <link rel="stylesheet" href="CSS/detailsProd.css">
    <link rel="stylesheet" href="CSS/Historique.css">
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
<body>
<?php include 'include/header.php'; ?>
<main>
    <div class="container">
        <h2 class="history-title">Historique de consultation des produits</h2>
        <form method="get" style="text-align:center; margin-bottom: 24px;">
            <label for="tri" class="history-label" style="font-weight:500; margin-right:8px;">Trier :</label>
            <select name="tri" id="tri" class="history-sort" onchange="this.form.submit()" style="padding:6px 12px; border-radius:6px; border:1px solid #ccc;">
                <option value="recent" <?= (!isset($_GET['tri']) || $_GET['tri']==='recent') ? 'selected' : '' ?>>Du plus récent au moins récent</option>
                <option value="ancien" <?= (isset($_GET['tri']) && $_GET['tri']==='ancien') ? 'selected' : '' ?>>Du moins récent au plus récent</option>
            </select>
        </form>
        <?php
        $produits = $historique;
        if (isset($_GET['tri']) && $_GET['tri'] === 'ancien') {
            // Du moins récent au plus récent
            $produits = $historique;
        } else {
            // Par défaut ou "recent" : du plus récent au moins récent
            $produits = array_reverse($historique);
        }
        ?>
        <?php if (empty($historique)): ?>
            <div class="no-history">Aucun produit consulté durant cette session.</div>
        <?php else: ?>
            <div class="products-grid">
                <?php
                foreach ($produits as $item) {
                    $idProduit = is_array($item) ? $item['id'] : $item;
                    $timestamp = is_array($item) && isset($item['time']) ? $item['time'] : null;
                    $details = getProduitDetails($conn, $idProduit);
                    if ($details):
                ?>
                <div class="product-card">
                    <a href="DetailsProduit.php?idProduit=<?= $idProduit ?>" style="text-decoration:none; color:inherit;">
                        <img src="<?= htmlspecialchars($details['photoProduit']) ?>" alt="<?= htmlspecialchars($details['libelleProduit']) ?>" class="product-image">
                        <h3><?= htmlspecialchars($details['libelleProduit']) ?></h3>
                        <p><?= number_format($details['prixProduit'], 2, ',', ' ') ?> €</p>
                        <p style="color:#888; font-size:0.95rem; margin-top:2px; margin-bottom:0;">
                            <?= $timestamp ? timeAgoReal($timestamp) : '' ?>
                        </p>
                    </a>
                </div>
                <?php
                    endif;
                }
                ?>
            </div>
        <?php endif; ?>
    </div>
</main>
<link rel="stylesheet" href="CSS/footer.css">

    <?php include 'include/footer.php'; ?>
</body>
</html>
