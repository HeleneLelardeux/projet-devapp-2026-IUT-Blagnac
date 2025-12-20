<?php
session_start();
require_once './include/connect.inc.php';

if (!isset($_SESSION['acces']) || $_SESSION['acces'] !== 'oui' || $_SESSION['role'] !== 'administrateur') {
    header("Location: FormConnexion.php");
    exit();
}

$message = '';
$erreur = '';

// Gestion du tri
$orderBy = isset($_GET['orderBy']) ? $_GET['orderBy'] : 'idUser';
$orderDir = isset($_GET['orderDir']) ? $_GET['orderDir'] : 'ASC';
$allowedColumns = ['idUser', 'emailUser', 'roleUser', 'dateCreationUser'];
if (!in_array($orderBy, $allowedColumns)) $orderBy = 'idUser';
if (!in_array($orderDir, ['ASC', 'DESC'])) $orderDir = 'ASC';

// Récupérer uniquement les administrateurs
try {
    $sql = "SELECT idUser, emailUser, roleUser, dateCreationUser FROM UTILISATEUR WHERE roleUser = 'administrateur' ORDER BY $orderBy $orderDir";
    $stmt = $conn->query($sql);
    $utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $erreur = "Erreur lors de la récupération des administrateurs : " . htmlspecialchars($e->getMessage());
}

// Suppression
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer'])) {
    $idUser = intval($_POST['idUser']);
    if ($idUser <= 0) {
        $erreur = "ID utilisateur invalide.";
    } else {
        try {
            $sqlCheck = "SELECT emailUser FROM UTILISATEUR WHERE idUser = :idUser";
            $stmtCheck = $conn->prepare($sqlCheck);
            $stmtCheck->execute([':idUser' => $idUser]);
            $user = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            if (!$user) {
                $erreur = "Utilisateur introuvable.";
            } else {
                $sqlDelete = "DELETE FROM UTILISATEUR WHERE idUser = :idUser";
                $stmtDelete = $conn->prepare($sqlDelete);
                $stmtDelete->execute([':idUser' => $idUser]);
                $message = "L'utilisateur '" . htmlspecialchars($user['emailUser']) . "' a été supprimé avec succès !";
                $stmt = $conn->query($sql);
                $utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (PDOException $e) {
            $erreur = "Erreur lors de la suppression de l'utilisateur : " . htmlspecialchars($e->getMessage());
        }
    }
}

function getSortLink($column, $currentOrderBy, $currentOrderDir) {
    $newDir = 'ASC';
    if ($column === $currentOrderBy && $currentOrderDir === 'ASC') $newDir = 'DESC';
    return "?orderBy=" . urlencode($column) . "&orderDir=" . urlencode($newDir);
}
function getSortArrow($column, $currentOrderBy, $currentOrderDir) {
    if ($column === $currentOrderBy) return $currentOrderDir === 'ASC' ? ' ▲' : ' ▼';
    return ' ⇅';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcania - Gestion des Administrateurs</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">

    <!-- CSS général des pages -->
    <link rel="stylesheet" href="CSS/general.css">
    
    <!-- CSS pour le header -->
    <link rel="stylesheet" href="CSS/header.css">

    <style>
        .container { max-width: 1200px; margin: 20px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; margin-bottom: 10px; }
        .nav-links { margin-bottom: 20px; }
        .nav-links a { color: #007bff; text-decoration: none; margin-right: 15px; }
        .nav-links a:hover { text-decoration: underline; }
        .message { padding: 10px; margin-bottom: 20px; border-radius: 4px; }
        .message.success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .btn-add { background-color: #7FFF00; margin-bottom: 0.5rem; color: white; padding: 0.5rem 2rem; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; text-decoration: none; display: inline-block; }
        .btn-add:hover { background-color: #5dc701; }
        .btn-delete { background-color: #dc3545; color: white; padding: 0.5rem 1rem; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
        .btn-delete:hover { background-color: #c82333; }
        .btn-modifier { background-color: #007bff; margin-bottom: 0.5rem; color: white; padding: 0.5rem 1.45rem; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
        .btn-modifier:hover { background-color: #0069d9; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; table-layout: fixed; }
        th { background-color: #343a40; color: white; padding: 12px; text-align: left; font-weight: bold; cursor: pointer; user-select: none; }
        th:nth-child(1) { width: 10%; }
        th:nth-child(2) { width: 30%; }
        th:nth-child(3) { width: 20%; }
        th:nth-child(4) { width: 20%; }
        th:nth-child(5) { width: 20%; }
        th a { color: white; text-decoration: none; display: block; width: 100%; }
        th a:hover { background-color: #495057; }
        th .sort-arrow { font-size: 12px; margin-left: 5px; }
        td { padding: 12px; border-bottom: 1px solid #ddd; }
        tr:hover { background-color: #f8f9fa; }
        .no-users { text-align: center; padding: 40px; color: #666; }
        .user-count { color: #666; margin-bottom: 10px; font-style: italic; }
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
    </style>
</head>
<body>
    <?php include 'include/header.php'; ?>
    <div class="container">
        <h1>Gestion des administrateurs</h1>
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
            La suppression d'un utilisateur est définitive et ne peut pas être annulée. Assurez-vous que l'utilisateur n'est pas lié à des commandes ou d'autres données avant de le supprimer.
        </div>

        <?php if (count($utilisateurs) > 0): ?>
            <a href="ajouterUtilisateur.php" class="btn-add">Ajouter un administrateur</a>
            <p class="user-count">Nombre total d'administrateurs : <?= count($utilisateurs) ?></p>

            <table>
                <thead>
                    <tr>
                        <th><a href="<?= getSortLink('idUser', $orderBy, $orderDir) ?>">ID<span class="sort-arrow"><?= getSortArrow('idUser', $orderBy, $orderDir) ?></span></a></th>
                        <th><a href="<?= getSortLink('emailUser', $orderBy, $orderDir) ?>">Email<span class="sort-arrow"><?= getSortArrow('emailUser', $orderBy, $orderDir) ?></span></a></th>
                        <th>Rôle</th>
                        <th><a href="<?= getSortLink('dateCreationUser', $orderBy, $orderDir) ?>">Date création<span class="sort-arrow"><?= getSortArrow('dateCreationUser', $orderBy, $orderDir) ?></span></a></th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($utilisateurs as $user): ?>
                        <tr>
                            <td><?= htmlspecialchars($user['idUser']) ?></td>
                            <td><?= htmlspecialchars($user['emailUser']) ?></td>
                            <td><?= htmlspecialchars($user['roleUser']) ?></td>
                            <td><?= htmlspecialchars($user['dateCreationUser']) ?></td>
                            <td>
                                <a href="modifierUtilisateur.php?idUser=<?= $user['idUser'] ?>"><button type="button" class="btn-modifier">Modifier</button></a>
                                <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');">
                                    <input type="hidden" name="idUser" value="<?= $user['idUser'] ?>">
                                    <button type="submit" name="supprimer" class="btn-delete">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-users">
                <p>Aucun administrateur disponible.</p>
            </div>
        <?php endif; ?>
    </div>
</body>

<link rel="stylesheet" href="CSS/footer.css">
<?php include 'include/footer.php'; ?>

</html>
