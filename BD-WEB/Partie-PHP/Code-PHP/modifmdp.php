<?php
session_start();
require_once './include/connect.inc.php';

// Vérification de la connexion et du rôle
if (!isset($_SESSION["acces"]) || $_SESSION["acces"] !== "oui" || $_SESSION["role"] !== "acheteur") {
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Accès refusé. Veuillez vous connecter en tant qu'acheteur."));
    exit();
}

// Vérifier si l'utilisateur est connecté
if (empty($_SESSION["nom"])) {
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Vous devez être connecté pour modifier votre mot de passe."));
    exit();
}

if (isset($_POST['modifier'])) {
    $mdpActuel = isset($_POST['mdpActuel']) ? trim($_POST['mdpActuel']) : '';
    $newPassword = isset($_POST['newPassword']) ? trim($_POST['newPassword']) : '';
    $confirmPassword = isset($_POST['confirmPassword']) ? trim($_POST['confirmPassword']) : '';

    if (!empty($mdpActuel) && !empty($newPassword) && !empty($confirmPassword)) {
        if ($newPassword !== $confirmPassword) {
            $message = "Les nouveaux mots de passe ne correspondent pas.";
            header("Location: modifmdp.php?msg=" . urlencode($message));
            exit();
        }

        try {
            // === Bloc exact pour récupérer idUser ===
            $idUser = null;
            if (!empty($_SESSION["nom"])) {
                $sql = "SELECT idUser, mdpUser FROM UTILISATEUR WHERE emailUser = :email";
                $stmt = $conn->prepare($sql);
                $stmt->execute([':email' => $_SESSION["nom"]]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $idUser = $row['idUser'];
                    $mdpHash = $row['mdpUser'];
                }
            }
            // ========================================

            if ($idUser !== null) {
                // Vérifier que l'ancien mot de passe est correct
                if (password_verify($mdpActuel, $mdpHash)) {
                    // Hacher le nouveau mot de passe
                    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

                    // Mettre à jour le mot de passe
                    $updateSql = "UPDATE UTILISATEUR SET mdpUser = :mdpUser WHERE idUser = :idUser";
                    $updateStmt = $conn->prepare($updateSql);
                    $updateStmt->execute([
                        ':mdpUser' => $hashedPassword,
                        ':idUser' => $idUser
                    ]);

                    $message = "Mot de passe modifié avec succès.";
                    header("Location: modifmdp.php?msg=" . urlencode($message));
                    exit();
                } else {
                    $message = "Votre mot de passe actuel est incorrect.";
                    header("Location: modifmdp.php?msg=" . urlencode($message));
                    exit();
                }
            } else {
                $message = "Utilisateur introuvable.";
                header("Location: modifmdp.php?msg=" . urlencode($message));
                exit();
            }
        } catch (PDOException $e) {
            $message = "Erreur lors de la modification : " . htmlspecialchars($e->getMessage());
            header("Location: modifmdp.php?msg=" . urlencode($message));
            exit();
        }
    } else {
        $message = "Veuillez remplir tous les champs.";
        header("Location: modifmdp.php?msg=" . urlencode($message));
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Arcania - Modifier mot de passe</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="CSS/general.css">
    <link rel="stylesheet" href="CSS/header.css">
    <link rel="stylesheet" href="CSS/modifmdp.css">
    <link rel="stylesheet" href="CSS/footer.css">
</head>
<body>
<?php include 'include/header.php'; ?>

<section class="modifmdp-section">
    <div class="modifmdp-wrapper">
        <h2>Modifier mon mot de passe</h2>
        <?php
        if (isset($_GET['msg'])) {
            echo "<p class='msg'>" . htmlentities($_GET['msg']) . "</p>";
        }
        ?>
        <form method="POST" action="modifmdp.php" class="modifmdp-form">
            <div class="form-group">
                <label for="mdpActuel">Mot de passe actuel</label>
                <input type="password" id="mdpActuel" name="mdpActuel" required>
            </div>
            <div class="form-group">
                <label for="newPassword">Nouveau mot de passe</label>
                <input type="password" id="newPassword" name="newPassword" required
                       pattern="^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$"
                       title="Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule et un chiffre.">
            </div>
            <div class="form-group">
                <label for="confirmPassword">Confirmer le nouveau mot de passe</label>
                <input type="password" id="confirmPassword" name="confirmPassword" required>
            </div>
            <button type="submit" name="modifier" class="btn-submit">Modifier</button>
        </form>
        <p class="back-link">
            <a href="Compte.php">← Retour à mon compte</a>
        </p>
    </div>
</section>

<!-- Dark mode script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    var stored = null;
    try { stored = localStorage.getItem('darkMode'); } catch (e) { stored = null; }
    var isDark = stored === 'true';
    document.body.classList.toggle('dark', isDark);
});
</script>

<?php include 'include/footer.php'; ?>
</body>

<!-- Dark mode script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    var stored = null;
    try { stored = localStorage.getItem('darkMode'); } catch (e) { stored = null; }
    var isDark = stored === 'true';
    document.body.classList.toggle('dark', isDark);
});
</script>
</html>
