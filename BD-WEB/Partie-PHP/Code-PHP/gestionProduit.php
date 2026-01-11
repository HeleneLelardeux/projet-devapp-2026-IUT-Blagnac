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
$produits = []; // Initialiser la variable

// Gestion du tri (doit être avant la réutilisation dans le réapprovisionnement)
$orderBy = isset($_GET['orderBy']) ? $_GET['orderBy'] : 'libelleProduit';
$orderDir = isset($_GET['orderDir']) ? $_GET['orderDir'] : 'ASC';

// Colonnes autorisées pour le tri
$allowedColumns = ['idProduit', 'libelleProduit', 'prixProduit', 'stockProduit', 'regionOrigine', 'libelleCate'];
if (!in_array($orderBy, $allowedColumns)) {
    $orderBy = 'libelleProduit';
}

// Direction autorisée
if (!in_array($orderDir, ['ASC', 'DESC'])) {
    $orderDir = 'ASC';
}

// Gestion du réapprovisionnement automatique
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reaprovisionnement_auto'])) {
    try {
        // Appeler la procédure stockée
        $stmt = $conn->prepare("CALL ReapproStockAuto()");
        $stmt->execute();
        
        // Récupérer le message de résultat (première ligne de résultat)
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($result && isset($result['resultat'])) {
            $message = $result['resultat'];
        }
        
        // Fermer le cursor pour libérer les résultats en attente
        $stmt->closeCursor();
        
    } catch (PDOException $e) {
        $erreur = "Erreur lors du réapprovisionnement automatique : " . htmlspecialchars($e->getMessage());
    }
}

// Récupérer tous les produits avec tri
try {
    $sql = "SELECT p.idProduit, p.libelleProduit, p.prixProduit, p.stockProduit, p.regionOrigine, c.libelleCate
            FROM PRODUIT p 
            LEFT JOIN CATEGORIE c ON p.idCategorie = c.idCategorie 
            ORDER BY " . $orderBy . " " . $orderDir;
    $stmt = $conn->query($sql);
    $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $erreur = "Erreur lors de la récupération des produits : " . htmlspecialchars($e->getMessage());
}

// Traitement de la suppression
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer'])) {
    $idProduit = intval($_POST['idProduit']);
    
    if ($idProduit <= 0) {
        $erreur = "ID de produit invalide.";
    } else {
        try {
            // Vérifier si le produit existe
            $sqlCheck = "SELECT libelleProduit FROM PRODUIT WHERE idProduit = :idProduit";
            $stmtCheck = $conn->prepare($sqlCheck);
            $stmtCheck->execute([':idProduit' => $idProduit]);
            $produit = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            
            if (!$produit) {
                $erreur = "Produit introuvable.";
            } else {
                // Supprimer le produit
                $sqlDelete = "DELETE FROM PRODUIT WHERE idProduit = :idProduit";
                $stmtDelete = $conn->prepare($sqlDelete);
                $stmtDelete->execute([':idProduit' => $idProduit]);
                
                $message = "Le produit '" . htmlspecialchars($produit['libelleProduit']) . "' a été supprimé avec succès !";
                
                // Recharger la liste des produits
                $stmt = $conn->query($sql);
                $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (PDOException $e) {
            // Gérer les contraintes de clés étrangères
            if ($e->getCode() == 23000) {
                $erreur = "Impossible de supprimer ce produit car il est lié à d'autres données (commandes, avis, etc.).";
            } else {
                $erreur = "Erreur lors de la suppression du produit : " . htmlspecialchars($e->getMessage());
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
    <title>Arcania - Gestion des Produits</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <!-- CSS général des pages -->
    <link rel="stylesheet" href="CSS/general.css">
    
    <!-- CSS pour le header -->
    <link rel="stylesheet" href="CSS/header.css">
    
    <!-- CSS pour la gestion des produits -->
    <link rel="stylesheet" href="CSS/gestionProduit.css">
    
    <script>
    (function() {
      var stored = null;
      try { stored = localStorage.getItem('darkMode'); } catch (e) { stored = null; }
      if (stored === 'true') {
        document.documentElement.setAttribute('data-dark-mode', 'true');
      }
    })();
    </script>
    
</head>
<body>
    <?php include 'include/header.php'; ?>

    <div class="container">
        <h1>Gestion des produits</h1>
        
        <div class="nav-links" style="display: flex; justify-content: space-between;">
            <a href="ConsoleAdmin.php">← Retour à la console</a>
            <a href="gestionPack.php">Gestion des packs →</a>
        </div>

        <?php if ($message): ?>
            <div class="message success"><?= $message ?></div>
        <?php endif; ?>

        <?php if ($erreur): ?>
            <div class="message error"><?= $erreur ?></div>
        <?php endif; ?>

        <div class="warning-box">
            <strong>⚠️ Attention !</strong>
            La suppression d'un produit est définitive et ne peut pas être annulée. Assurez-vous que le produit n'est pas lié à des commandes ou d'autres données avant de le supprimer.
        </div>

        <?php if (count($produits) > 0): ?>
            <div class="btn-container">
                <a href="ajouterProduit.php" class="btn-add">Ajouter un produit</a>
                <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir lancer le réapprovisionnement automatique ?');">
                    <button type="submit" name="reaprovisionnement_auto" class="btn-reaprovisionnement">Réapprovisionnement auto</button>
                </form>
            </div>
            <p class="product-count">Nombre total de produits : <?= count($produits) ?></p>
            
            <table>
                <thead>
                    <tr>
                        <th>
                            <a href="<?= getSortLink('idProduit', $orderBy, $orderDir) ?>">
                                ID<span class="sort-arrow"><?= getSortArrow('idProduit', $orderBy, $orderDir) ?></span>
                            </a>
                        </th>
                        <th>
                            <a href="<?= getSortLink('libelleProduit', $orderBy, $orderDir) ?>">
                                Nom du produit<span class="sort-arrow"><?= getSortArrow('libelleProduit', $orderBy, $orderDir) ?></span>
                            </a>
                        </th>
                        <th>
                            <a href="<?= getSortLink('prixProduit', $orderBy, $orderDir) ?>">
                                Prix<span class="sort-arrow"><?= getSortArrow('prixProduit', $orderBy, $orderDir) ?></span>
                            </a>
                        </th>
                        <th>
                            <a href="<?= getSortLink('stockProduit', $orderBy, $orderDir) ?>">
                                Stock<span class="sort-arrow"><?= getSortArrow('stockProduit', $orderBy, $orderDir) ?></span>
                            </a>
                        </th>
                        <th>
                            <a href="<?= getSortLink('regionOrigine', $orderBy, $orderDir) ?>">
                                Région<span class="sort-arrow"><?= getSortArrow('regionOrigine', $orderBy, $orderDir) ?></span>
                            </a>
                        </th>
                        <th>
                            <a href="<?= getSortLink('libelleCate', $orderBy, $orderDir) ?>">
                                Catégorie<span class="sort-arrow"><?= getSortArrow('libelleCate', $orderBy, $orderDir) ?></span>
                            </a>
                        </th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($produits as $produit): ?>
                        <tr>
                            <td><?= htmlspecialchars($produit['idProduit']) ?></td>
                            <td><?= htmlspecialchars($produit['libelleProduit']) ?></td>
                            <td><?= number_format($produit['prixProduit'], 2, ',', ' ') ?> €</td>
                            <td><?= htmlspecialchars($produit['stockProduit']) ?></td>
                            <td><?= htmlspecialchars($produit['regionOrigine']) ?></td>
                            <td><?= htmlspecialchars($produit['libelleCate']) ?></td>
                            <td>
                                <a href="modifierProduit.php?idProduit=<?= $produit['idProduit'] ?>"><button type="button" class="btn-modifier">Modifier</button></a>
                                <form method="POST" action="" style="display: inline;" 
                                      onsubmit="return confirmerSuppression('<?= htmlspecialchars($produit['libelleProduit'], ENT_QUOTES) ?>');">
                                    <input type="hidden" name="idProduit" value="<?= $produit['idProduit'] ?>">
                                    <button type="submit" name="supprimer" class="btn-delete">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-products">
                <p>Aucun produit disponible.</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function confirmerSuppression(nomProduit) {
            return confirm("Êtes-vous sûr de vouloir supprimer le produit '" + nomProduit + "' ?\n\nCette action est irréversible.");
        }
    </script>
</body>

<link rel="stylesheet" href="CSS/footer.css">
<?php include 'include/footer.php'; ?>

</html>