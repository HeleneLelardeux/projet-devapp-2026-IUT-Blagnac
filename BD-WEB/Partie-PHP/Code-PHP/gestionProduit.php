<?php
session_start();
require_once './include/connect.inc.php';

// Vérifier si l'utilisateur est connecté et est administrateur
if (!isset($_SESSION['acces']) || $_SESSION['acces'] !== 'oui' || $_SESSION['role'] !== 'administrateur') {
    header("Location: FormConnexion.php");
    exit();
}

$message = '';
$erreur = '';

// Gestion du tri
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
    
    <style>
        .container {
            max-width: 1200px;
            margin: 20px auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            margin-bottom: 10px;
        }
        .nav-links {
            margin-bottom: 20px;
        }
        .nav-links a {
            color: #007bff;
            text-decoration: none;
            margin-right: 15px;
        }
        .nav-links a:hover {
            text-decoration: underline;
        }
        .message {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .warning-box {
            background-color: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 4px;
            border: 1px solid #ffeaa7;
            margin-bottom: 20px;
        }
        .warning-box strong {
            display: block;
            margin-bottom: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            table-layout: fixed;
        }
        th {
            background-color: #343a40;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: bold;
            cursor: pointer;
            user-select: none;
        }
        th:nth-child(1) { width: 7%; }  /* ID */
        th:nth-child(2) { width: 23%; } /* Nom du produit */
        th:nth-child(3) { width: 12%; } /* Prix */
        th:nth-child(4) { width: 8%; }  /* Stock */
        th:nth-child(5) { width: 15%; } /* Région */
        th:nth-child(6) { width: 15%; } /* Catégorie */
        th:nth-child(7) { width: 20%; } /* Action */
        th a {
            color: white;
            text-decoration: none;
            display: block;
            width: 100%;
        }
        th a:hover {
            background-color: #495057;
        }
        th .sort-arrow {
            font-size: 12px;
            margin-left: 5px;
        }
        td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }
        tr:hover {
            background-color: #f8f9fa;
        }
        .btn-delete {
            background-color: #dc3545;
            color: white;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
        .btn-delete:hover {
            background-color: #c82333;
        }
        .btn-modifier {
            background-color: #007bff;
            margin-bottom: 0.5rem;
            color: white;
            padding: 0.5rem 1.45rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
        .btn-modifier:hover {
            background-color: #0069d9;
        }
        .btn-add {
            background-color: #7FFF00;
            margin-bottom: 0.5rem;
            color: white;
            padding: 0.5rem 2rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-add:hover {
            background-color: #5dc701;
        }
        .no-products {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        .product-count {
            color: #666;
            margin-bottom: 10px;
            font-style: italic;
        }
    </style>
</head>
<body>
    <?php include 'include/header.php'; ?>

    <br>

    <div class="container">
        <h1>Gestion des produits</h1>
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
            La suppression d'un produit est définitive et ne peut pas être annulée. Assurez-vous que le produit n'est pas lié à des commandes ou d'autres données avant de le supprimer.
        </div>

        <?php if (count($produits) > 0): ?>
            <a href="ajouterProduit.php" class="btn-add">Ajouter un produit</a>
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