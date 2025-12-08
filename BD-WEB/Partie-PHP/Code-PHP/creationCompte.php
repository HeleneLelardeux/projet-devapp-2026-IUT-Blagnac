<?php
// Inclusion de la connexion PDO
require_once './include/connect.inc.php';

// Vérifier si le formulaire est soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération des données du formulaire
    $nom = trim($_POST['fullname']);
    $prenom = trim($_POST['username']);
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
                ':roleUser' => 'acheteur' // rôle par défaut
            ]);

            $message = "? Compte créé avec succès !";
        } catch (PDOException $e) {
            $message = "Erreur lors de la création du compte : " . htmlspecialchars($e->getMessage());
        }
    }
}
?>