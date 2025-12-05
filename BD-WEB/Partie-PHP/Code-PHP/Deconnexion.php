<?php
session_start();

$_SESSION = array();

session_destroy();

$message = "Vous avez été déconnecté avec succès.";
header("Location: FormConnexion.php?msgErreur=" . urlencode($message));
exit();
?>