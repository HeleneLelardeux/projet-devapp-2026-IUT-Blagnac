<?php
session_start();
require_once './include/connect.inc.php';

if (!isset($_SESSION['acces']) || $_SESSION['acces'] !== 'oui' || $_SESSION['role'] !== 'administrateur') {
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Accès refusé. Veuillez vous connecter en tant qu'administrateur."));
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
    <!-- CSS pour les formulaires -->
    <link rel="stylesheet" href="CSS/fonctionAdmin.css">
    
    <script>
    (function() {
      var stored = null;
      try { stored = localStorage.getItem('darkMode'); } catch (e) { stored = null; }
      if (stored === 'true') {
        document.documentElement.classList.add('dark');
      }
    })();
    </script>
    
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
        .password-wrapper { position: relative; }
        .toggle-password { position: absolute !important; right: 1rem !important; top: 50% !important; transform: translateY(-50%) !important; background: none !important; border: none !important; color: #6b7280 !important; cursor: pointer !important; padding: 0.25rem !important; font-size: unset !important; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Modifier un administrateur</h1>
        <div class="nav-links">
            <a href="gestionAdministrateur.php">← Retour à la gestion des administrateurs</a>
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
                <div class="password-wrapper">
                    <input type="password" name="mdpUser" id="mdpUser">
                    <button type="button" class="toggle-password">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                    </button>
                </div>
            </div>
            <input type="hidden" name="roleUser" value="administrateur">
            <button type="submit">Enregistrer</button>
        </form>
    </div>
    <script>
        document.querySelectorAll('.toggle-password').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const input = btn.parentElement.querySelector('input');
                if (input.type === 'password') {
                    input.type = 'text';
                } else {
                    input.type = 'password';
                }
            });
        });
    </script>
</body>
</html>
