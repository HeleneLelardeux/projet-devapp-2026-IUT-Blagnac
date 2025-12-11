<?php
session_start();
require_once './include/connect.inc.php';

// Récup les données du form
$login = isset($_POST["login"]) ? trim($_POST["login"]) : '';
$password = isset($_POST["password"]) ? trim($_POST["password"]) : '';

if (isset($_POST['Envoi'])) {
    try {
        // Vérif si le client existe dans la BD
        $sql = "SELECT idUser, mdpUser, emailUser, roleUser FROM UTILISATEUR WHERE emailUser = :emailUser";
        $stmt = $conn->prepare($sql);
        $stmt->execute([':emailUser' => $login]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['mdpUser'])) {
            
            $_SESSION["acces"] = 'oui';
            $_SESSION["nom"] = htmlspecialchars($user['emailUser']);
            $_SESSION["role"] = $user['roleUser'];

            if (!empty($_POST['SeSouvenir'])) {
                setcookie("CookieArcania", $user['emailUser'], time() + 5 * 60);
            }

            if ($user['roleUser'] === 'administrateur') {
                header("Location: ConsoleAdmin.php");
            } else {
                header("Location: Compte.php");
            }
            exit();
        } else {
            $message = "Erreur sur vos identifiants, veuillez réessayer.";
            header("Location: FormConnexion.php?msgErreur=" . urlencode($message));
            exit();
        }
    } catch (PDOException $e) {
        $message = "Erreur lors de la connexion : " . htmlspecialchars($e->getMessage());
        header("Location: FormConnexion.php?msgErreur=" . urlencode($message));
        exit();
    }
} else {
    header("Location: FormConnexion.php");
    exit();
}