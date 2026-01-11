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

// Gestion du tri
$orderBy = isset($_GET['orderBy']) ? $_GET['orderBy'] : 'libelleCate';
$orderDir = isset($_GET['orderDir']) ? $_GET['orderDir'] : 'ASC';

// Colonnes autorisées pour le tri
$allowedColumns = ['idCategorie', 'libelleCate', 'descriptionCate'];
if (!in_array($orderBy, $allowedColumns)) {
    $orderBy = 'libelleCate';
}

// Direction autorisée
if (!in_array($orderDir, ['ASC', 'DESC'])) {
    $orderDir = 'ASC';
}

// Récupérer toutes les catégories avec tri
try {
    $sql = "SELECT idCategorie, libelleCate, descriptionCate
            FROM CATEGORIE 
            ORDER BY " . $orderBy . " " . $orderDir;
    $stmt = $conn->query($sql);
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $erreur = "Erreur lors de la récupération des catégories : " . htmlspecialchars($e->getMessage());
}

// Traitement de la suppression
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer'])) {
    $idCategorie = intval($_POST['idCategorie']);
    
    if ($idCategorie <= 0) {
        $erreur = "ID de catégorie invalide.";
    } else {
        try {
            // Vérifier si la catégorie existe
            $sqlCheck = "SELECT libelleCate FROM CATEGORIE WHERE idCategorie = :idCategorie";
            $stmtCheck = $conn->prepare($sqlCheck);
            $stmtCheck->execute([':idCategorie' => $idCategorie]);
            $categorie = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            
            if (!$categorie) {
                $erreur = "Catégorie introuvable.";
            } else {
                // Supprimer la catégorie
                $sqlDelete = "DELETE FROM CATEGORIE WHERE idCategorie = :idCategorie";
                $stmtDelete = $conn->prepare($sqlDelete);
                $stmtDelete->execute([':idCategorie' => $idCategorie]);
                
                $message = "La catégorie '" . htmlspecialchars($categorie['libelleCate']) . "' a été supprimée avec succès !";
                
                // Recharger la liste des catégories
                $stmt = $conn->query($sql);
                $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (PDOException $e) {
            // Gérer les contraintes de clés étrangères
            if ($e->getCode() == 23000) {
                $erreur = "Impossible de supprimer cette catégorie car elle est liée à des produits.";
            } else {
                $erreur = "Erreur lors de la suppression de la catégorie : " . htmlspecialchars($e->getMessage());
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
    <title>Arcania - Gestion des Catégories</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <!-- CSS général des pages -->
    <link rel="stylesheet" href="CSS/general.css">
    
    <!-- CSS pour le header -->
    <link rel="stylesheet" href="CSS/header.css">
    
    <!-- CSS pour la gestion des catégories -->
    <link rel="stylesheet" href="CSS/gestionCategorie.css">
    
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
        <h1>Gestion des catégories</h1>
        <div class="nav-links">
            <a href="ConsoleAdmin.php">← Retour à la console</a>
        </div>

        <?php if ($message): ?>
            <div class="message success"><?= $message ?></div>
        <?php endif; ?>

        <?php if ($erreur): ?>
            <div class="message error"><?= $erreur ?></div>
        <?php endif; ?>

        <div class="warning-box">
            <strong>⚠️ Attention !</strong>
            La suppression d'une catégorie est définitive et ne peut pas être annulée. Assurez-vous que la catégorie n'est pas liée à des produits avant de la supprimer.
        </div>

        <?php if (count($categories) > 0): ?>
            <div class="btn-container">
                <a href="ajouterCategorie.php" class="btn-add">Ajouter une catégorie</a>
            </div>
            <p class="category-count">Nombre total de catégories : <?= count($categories) ?></p>
            
            <table>
                <thead>
                    <tr>
                        <th>
                            <a href="<?= getSortLink('idCategorie', $orderBy, $orderDir) ?>">
                                ID<span class="sort-arrow"><?= getSortArrow('idCategorie', $orderBy, $orderDir) ?></span>
                            </a>
                        </th>
                        <th>
                            <a href="<?= getSortLink('libelleCate', $orderBy, $orderDir) ?>">
                                Nom<span class="sort-arrow"><?= getSortArrow('libelleCate', $orderBy, $orderDir) ?></span>
                            </a>
                        </th>
                        <th>
                            <a href="<?= getSortLink('descriptionCate', $orderBy, $orderDir) ?>">
                                Description<span class="sort-arrow"><?= getSortArrow('descriptionCate', $orderBy, $orderDir) ?></span>
                            </a>
                        </th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $categorie): ?>
                        <tr>
                            <td><?= htmlspecialchars($categorie['idCategorie']) ?></td>
                            <td><?= htmlspecialchars($categorie['libelleCate']) ?></td>
                            <td class="description-cell" title="<?= htmlspecialchars($categorie['descriptionCate']) ?>">
                                <?= htmlspecialchars($categorie['descriptionCate']) ?>
                            </td>
                            <td>
                                <a href="modifierCategorie.php?idCategorie=<?= $categorie['idCategorie'] ?>"><button type="button" class="btn-modifier">Modifier</button></a>
                                <form method="POST" action="" style="display: inline;" 
                                      onsubmit="return confirmerSuppression('<?= htmlspecialchars($categorie['libelleCate'], ENT_QUOTES) ?>');">
                                    <input type="hidden" name="idCategorie" value="<?= $categorie['idCategorie'] ?>">
                                    <button type="submit" name="supprimer" class="btn-delete">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-categories">
                <p>Aucune catégorie disponible.</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function confirmerSuppression(nomCategorie) {
            return confirm("Êtes-vous sûr de vouloir supprimer la catégorie '" + nomCategorie + "' ?\n\nCette action est irréversible.");
        }
    </script>
</body>

<link rel="stylesheet" href="CSS/footer.css">
<?php include 'include/footer.php'; ?>

</html>
