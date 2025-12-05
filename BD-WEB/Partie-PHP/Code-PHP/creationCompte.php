<?php
// Inclusion de la connexion PDO
require_once './include/connect.inc.php';

// Vérifier si le formulaire est soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération des données du formulaire
    $nomComplet = trim($_POST['name']);
    $emailUser = trim($_POST['email']);
    $mdpUser = trim($_POST['password']);
    $confirm = trim($_POST['confirm']);


    if ($mdpUser !== $confirm) {
        $message = "? Les mots de passe ne correspondent pas.";
    } else {
        try {
            
            $mdpHash = password_hash($mdpUser, PASSWORD_DEFAULT);

           
            $sql = "INSERT INTO Utilisateur (mdpUser, emailUser, roleUser, dateCreationUser) 
                    VALUES (:mdpUser, :emailUser, :roleUser, CURDATE())";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':mdpUser' => $mdpHash,
                ':emailUser' => $emailUser,
                ':roleUser' => 'user' // rôle par défaut
            ]);

            $message = "? Compte créé avec succès !";
        } catch (PDOException $e) {
            $message = "Erreur lors de la création du compte : " . htmlspecialchars($e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Création de compte</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="register-container">
        <h1>Créer un compte</h1>

        <?php if (!empty($message)) : ?>
            <p style="color:red;"><?= $message ?></p>
        <?php endif; ?>

        <form method="post" action="creationCompte.php">
            <div class="form-group">
                <label for="name">Nom complet</label>
                <input type="text" id="name" name="name" required>
            </div>

            <div class="form-group">
                <label for="email">Identifiant (email)</label>
                <input type="email" id="email" name="email" required>
            </div>

            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required>
            </div>

            <div class="form-group">
                <label for="confirm">Confirmer le mot de passe</label>
                <input type="password" id="confirm" name="confirm" required>
            </div>

            <button type="submit">Créer mon compte</button>
        </form>

        <p><a href="index.php">? Retour à l'accueil</a></p>
    </div>
</body>
</html>
