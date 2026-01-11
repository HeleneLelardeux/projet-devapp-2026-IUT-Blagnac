<?php
session_start();
require_once './include/connect.inc.php';

// Vérifier si l'utilisateur est connecté et est administrateur
if (!isset($_SESSION['acces']) || $_SESSION['acces'] !== 'oui' || $_SESSION['role'] !== 'administrateur') {
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Accès refusé. Veuillez vous connecter en tant qu'administrateur."));
    exit();
}

$message = '';
$erreur = '';
$packs = []; // Initialiser la variable

// Gestion du tri (doit être avant la réutilisation dans le réapprovisionnement)
$orderBy = isset($_GET['orderBy']) ? $_GET['orderBy'] : 'cp.idComposition';
$orderDir = isset($_GET['orderDir']) ? $_GET['orderDir'] : 'ASC';

// Colonnes autorisées pour le tri
$allowedColumns = ['cp.idProduitParent', 'pp.libelleProduit', 'pe.libelleProduit', 'pp.prixProduit', 'pe.prixProduit'];
if (!in_array($orderBy, $allowedColumns)) {
    $orderBy = 'cp.idProduitParent';
}

// Direction autorisée
if (!in_array($orderDir, ['ASC', 'DESC'])) {
    $orderDir = 'ASC';
}

// Récupérer tous les packs avec tri
try {
    $sql = "SELECT cp.idProduitParent, cp.idProduitEnfant,
            pp.libelleProduit AS libelleProduitParent, pp.prixProduit AS prixParent,
            pe.libelleProduit AS libelleProduitEnfant, pe.prixProduit AS prixEnfant
            FROM COMPOSITION_PRODUIT cp
            LEFT JOIN PRODUIT pp ON cp.idProduitParent = pp.idProduit
            LEFT JOIN PRODUIT pe ON cp.idProduitEnfant = pe.idProduit
            ORDER BY " . $orderBy . " " . $orderDir;
    $stmt = $conn->query($sql);
    $packs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $erreur = "Erreur lors de la récupération des packs : " . htmlspecialchars($e->getMessage());
}

// Traitement de la suppression
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer'])) {
    $idProduitParent = intval($_POST['idProduitParent']);
    $idProduitEnfant = intval($_POST['idProduitEnfant']);
    
    if ($idProduitParent <= 0 || $idProduitEnfant <= 0) {
        $erreur = "Données de pack invalides.";
    } else {
        try {
            // Vérifier si le pack existe
            $sqlCheck = "SELECT idProduitParent FROM COMPOSITION_PRODUIT WHERE idProduitParent = :idParent AND idProduitEnfant = :idEnfant";
            $stmtCheck = $conn->prepare($sqlCheck);
            $stmtCheck->execute([':idParent' => $idProduitParent, ':idEnfant' => $idProduitEnfant]);
            $pack = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            
            if (!$pack) {
                $erreur = "Pack introuvable.";
            } else {
                // Supprimer le pack
                $sqlDelete = "DELETE FROM COMPOSITION_PRODUIT WHERE idProduitParent = :idParent AND idProduitEnfant = :idEnfant";
                $stmtDelete = $conn->prepare($sqlDelete);
                $stmtDelete->execute([':idParent' => $idProduitParent, ':idEnfant' => $idProduitEnfant]);
                
                $message = "Le pack a été supprimé avec succès !";
                
                // Recharger la liste des packs
                $stmt = $conn->query($sql);
                $packs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (PDOException $e) {
            // Gérer les contraintes de clés étrangères
            if ($e->getCode() == 23000) {
                $erreur = "Impossible de supprimer ce pack car il est lié à d'autres données (commandes, paniers, etc.).";
            } else {
                $erreur = "Erreur lors de la suppression du pack : " . htmlspecialchars($e->getMessage());
            }
        }
    }
}

// Fonction pour générer le lien de tri
function getSortLink($column, $currentOrderBy, $currentOrderDir) {
    $newDir = 'ASC';
    if ($column === $currentOrderBy && $currentOrderDir === 'ASC') {
        $newDir = 'DESC';
    }
    return "?orderBy=" . urlencode($column) . "&orderDir=" . urlencode($newDir);
}

// Fonction pour afficher la flèche de tri
function getSortArrow($column, $currentOrderBy, $currentOrderDir) {
    if ($column === $currentOrderBy) {
        return $currentOrderDir === 'ASC' ? ' ▲' : ' ▼';
    }
    return ' ⇅';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcania - Gestion des Packs</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <!-- CSS général des pages -->
    <link rel="stylesheet" href="CSS/general.css">
    
    <!-- CSS pour le header -->
    <link rel="stylesheet" href="CSS/header.css">
    
    <!-- CSS pour la gestion des produits (réutilisable) -->
    <link rel="stylesheet" href="CSS/gestionProduit.css">
    
    <!-- CSS pour la gestion des packs -->
    <link rel="stylesheet" href="CSS/gestionPack.css">
    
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
    <?php include 'include/header.php'; ?>

    <div class="container">
        <h1>Gestion des packs</h1>
        <div class="nav-links" style="display: flex; justify-content: space-between;">
            <a href="ConsoleAdmin.php">← Retour à la console</a>
            <a href="gestionProduit.php">Gestion des produits →</a>
        </div>

        <?php if ($message): ?>
            <div class="message success"><?= $message ?></div>
        <?php endif; ?>

        <?php if ($erreur): ?>
            <div class="message error"><?= $erreur ?></div>
        <?php endif; ?>

        <div class="warning-box">
            <strong>⚠️ Attention !</strong>
            La suppression d'un pack est définitive et ne peut pas être annulée. Assurez-vous que le pack n'est pas lié à des commandes ou d'autres données avant de le supprimer.
        </div>

        <?php if (count($packs) > 0): ?>
            <div class="btn-container">
                <a href="ajouterPack.php" class="btn-add">Ajouter un pack</a>
            </div>
            <p class="product-count">Nombre total de packs : <?= count($packs) ?></p>
            
            <table>
                <thead>
                    <tr>
                        <th>
                            <a href="<?= getSortLink('cp.idProduitParent', $orderBy, $orderDir) ?>">
                                ID P1<span class="sort-arrow"><?= getSortArrow('cp.idProduitParent', $orderBy, $orderDir) ?></span>
                            </a>
                        </th>
                        <th>
                            <a href="<?= getSortLink('pp.libelleProduit', $orderBy, $orderDir) ?>">
                                Produit 1<span class="sort-arrow"><?= getSortArrow('pp.libelleProduit', $orderBy, $orderDir) ?></span>
                            </a>
                        </th>
                        <th>
                            <a href="<?= getSortLink('pp.prixProduit', $orderBy, $orderDir) ?>">
                                Prix P1<span class="sort-arrow"><?= getSortArrow('pp.prixProduit', $orderBy, $orderDir) ?></span>
                            </a>
                        </th>
                        <th>
                            <a href="<?= getSortLink('pe.libelleProduit', $orderBy, $orderDir) ?>">
                                Produit 2<span class="sort-arrow"><?= getSortArrow('pe.libelleProduit', $orderBy, $orderDir) ?></span>
                            </a>
                        </th>
                        <th>
                            <a href="<?= getSortLink('pe.prixProduit', $orderBy, $orderDir) ?>">
                                Prix P2<span class="sort-arrow"><?= getSortArrow('pe.prixProduit', $orderBy, $orderDir) ?></span>
                            </a>
                        </th>
                        <th>Prix pack</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($packs as $pack): ?>
                        <?php
                            $prixParent = floatval($pack['prixParent'] ?? 0);
                            $prixEnfant = floatval($pack['prixEnfant'] ?? 0);
                            $prixParentRemise = round($prixParent * 0.95, 2);
                            $prixEnfantRemise = round($prixEnfant * 0.95, 2);
                            $prixPackTotal = $prixParentRemise + $prixEnfantRemise;
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($pack['idProduitParent']) ?></td>
                            <td><?= htmlspecialchars($pack['libelleProduitParent'] ?? 'N/A') ?></td>
                            <td><?= $prixParent > 0 ? number_format($prixParent, 2, ',', ' ') . ' €' : 'N/A' ?></td>
                            <td><?= htmlspecialchars($pack['libelleProduitEnfant'] ?? 'N/A') ?></td>
                            <td><?= $prixEnfant > 0 ? number_format($prixEnfant, 2, ',', ' ') . ' €' : 'N/A' ?></td>
                            <td><strong><?= number_format($prixPackTotal, 2, ',', ' ') ?> €</strong></td>
                            <td>
                                <a href="modifierPack.php?idParent=<?= $pack['idProduitParent'] ?>&idEnfant=<?= $pack['idProduitEnfant'] ?>"><button type="button" class="btn-modifier">Modifier</button></a>
                                <form method="POST" action="" style="display: inline;" 
                                      onsubmit="return confirmerSuppression('<?= htmlspecialchars($pack['libelleProduitParent'], ENT_QUOTES) ?> + <?= htmlspecialchars($pack['libelleProduitEnfant'], ENT_QUOTES) ?>');">
                                    <input type="hidden" name="idProduitParent" value="<?= $pack['idProduitParent'] ?>">
                                    <input type="hidden" name="idProduitEnfant" value="<?= $pack['idProduitEnfant'] ?>">
                                    <button type="submit" name="supprimer" class="btn-delete">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-products">
                <p>Aucun pack disponible.</p>
                <a href="ajouterPack.php"><button type="button" class="btn-add">Ajouter un pack</button></a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function confirmerSuppression(nomPack) {
            return confirm("Êtes-vous sûr de vouloir supprimer le pack '" + nomPack + "' ?\n\nCette action est irréversible.");
        }
    </script>
</body>

<link rel="stylesheet" href="CSS/footer.css">
<?php include 'include/footer.php'; ?>

</html>
