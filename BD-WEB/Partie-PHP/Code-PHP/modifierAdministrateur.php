<?php
session_start();
require_once './include/connect.inc.php';

if (!isset($_SESSION['acces']) || $_SESSION['acces'] !== 'oui' || $_SESSION['role'] !== 'administrateur') {
    header("Location: FormConnexion.php");
    exit();
}

if (!isset($_GET['idUser']) || !is_numeric($_GET['idUser'])) {
    header("Location: gestionUtilisateur.php");
    exit();
}

$idUser = intval($_GET['idUser']);
$message = '';
$erreur = '';

// Récupérer l'utilisateur à modifier
try {
    $stmt = $conn->prepare("SELECT * FROM UTILISATEUR WHERE idUser = :idUser AND roleUser = 'administrateur'");
    $stmt->execute([':idUser' => $idUser]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        header("Location: gestionUtilisateur.php");
        exit();
    }
} catch (PDOException $e) {
    $erreur = "Erreur lors de la récupération : " . htmlspecialchars($e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailUser = trim($_POST['emailUser'] ?? '');
    $roleUser = 'administrateur';
    $mdpUser = $_POST['mdpUser'] ?? '';

    if ($emailUser === '') {
        $erreur = "L'email est obligatoire.";
    } else {
        try {
            // Vérifier si l'email est déjà utilisé par un autre utilisateur
            $sqlCheck = "SELECT idUser FROM UTILISATEUR WHERE emailUser = :emailUser AND idUser != :idUser";
            $stmtCheck = $conn->prepare($sqlCheck);
            $stmtCheck->execute([':emailUser' => $emailUser, ':idUser' => $idUser]);
            if ($stmtCheck->fetch()) {
                $erreur = "Cet email est déjà utilisé par un autre utilisateur.";
            } else {
                if ($mdpUser !== '') {
                    $hash = password_hash($mdpUser, PASSWORD_BCRYPT);
                    $sql = "UPDATE UTILISATEUR SET emailUser = :emailUser, mdpUser = :mdpUser, roleUser = :roleUser WHERE idUser = :idUser";
                    $stmt = $conn->prepare($sql);
                    $stmt->execute([
                        ':emailUser' => $emailUser,
                        ':mdpUser' => $hash,
                        ':roleUser' => $roleUser,
                        ':idUser' => $idUser
                    ]);
                } else {
                    $sql = "UPDATE UTILISATEUR SET emailUser = :emailUser, roleUser = :roleUser WHERE idUser = :idUser";
                    $stmt = $conn->prepare($sql);
                    $stmt->execute([
                        ':emailUser' => $emailUser,
                        ':roleUser' => $roleUser,
                        ':idUser' => $idUser
                    ]);
                }
                $message = "Administrateur modifié avec succès !";
                // Recharger l'administrateur
                $stmt = $conn->prepare("SELECT * FROM UTILISATEUR WHERE idUser = :idUser AND roleUser = 'administrateur'");
                $stmt->execute([':idUser' => $idUser]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            }
        } catch (PDOException $e) {
            $erreur = "Erreur lors de la modification : " . htmlspecialchars($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier un administrateur</title>
    <link rel="stylesheet" href="CSS/general.css">
    <link rel="stylesheet" href="CSS/header.css">
    <link rel="stylesheet" href="CSS/formulaire.css">
    <style>
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; margin-bottom: 10px; }
        .nav-links { margin-bottom: 20px; }
        .nav-links a { color: #007bff; text-decoration: none; margin-right: 15px; }
        .nav-links a:hover { text-decoration: underline; }
        .message { padding: 10px; margin-bottom: 20px; border-radius: 4px; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; color: #555; font-weight: bold; }
        input[type="text"], input[type="email"], input[type="password"], select {
            width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;
        }
        button { background-color: #007bff; color: white; padding: 12px 30px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        button:hover { background-color: #0056b3; }
        .required { color: red; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Modifier un administrateur</h1>
        <div class="nav-links">
            <a href="gestionUtilisateur.php">← Retour à la gestion des administrateurs</a>
        </div>
        <?php if ($message): ?>
            <div class="message success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        <?php if ($erreur): ?>
            <div class="message error"><?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label for="emailUser">Email <span class="required">*</span></label>
                <input type="email" name="emailUser" id="emailUser" required value="<?= htmlspecialchars($user['emailUser']) ?>">
            </div>
            <div class="form-group">
                <label for="mdpUser">Nouveau mot de passe (laisser vide pour ne pas changer)</label>
                <input type="password" name="mdpUser" id="mdpUser">
            </div>
            <input type="hidden" name="roleUser" value="administrateur">
            <button type="submit">Enregistrer</button>
        </form>
    </div>
</body>
</html>
