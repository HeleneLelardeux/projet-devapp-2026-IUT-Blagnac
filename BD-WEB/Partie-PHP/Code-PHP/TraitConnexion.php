<?php

session_start();

// à retirer plus tard car c'est en dur là
$loginDefault = 'Arcania';
$passwordDefault = 'multipass';

$login = isset($_POST["login"]) ? trim($_POST["login"]) : '';
$password = isset($_POST["password"]) ? trim($_POST["password"]) : '';

if (isset($_POST['Envoi']) && $login === $loginDefault && $password === $passwordDefault) {
    $_SESSION["acces"] = 'oui';
    $_SESSION["nom"] = htmlspecialchars($login);
	
	if (!empty($_POST['SeSouvenir'])) {
        setcookie("CookieArcania", $_POST['login'], time() + 5 * 60);
    }

    header("Location: Compte.php");
    exit();
} else {
    $message = "erreur sur vos identifiants, veuillez réessayer.";
    header("Location: FormConnexion.php?msgErreur=" . urlencode($message));
    exit();
}

?>