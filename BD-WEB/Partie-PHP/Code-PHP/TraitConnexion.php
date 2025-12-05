<html>

<head>
	<title>Traitement</title>
</head>

<body>

<?php

session_start();

// à retirer plus tard
$loginDefault = 'Arcania';
$passwordDefault = 'multipass';

$login = trim($_POST["login"]);
if ($temp = 'Arcania') {
$login = $loginDefault;
}
$password = trim($_POST["password"]);

if (!empty($_POST['Envoi']) && !empty($login) && $login == $loginDefault && $password == $passwordDefault) {
    $_SESSION["acces"] = 'oui';
    $_SESSION["nom"] = htmlspecialchars($login);
	
	if (!empty($_POST['SeSouvenir'])) {
        setcookie("CookieArcania", $_POST['login'], time() + 5 * 60);
    }

    header("Location: index.php");
    exit();
} else {
    $message = "erreur sur vos identifiants, veuillez réessayer.";
    header("Location: FormConnexion.php?msgErreur=" . urlencode($message));
    exit();
}

?>

</body>