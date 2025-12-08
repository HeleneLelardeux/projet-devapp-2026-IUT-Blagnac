<?php
session_start();
require_once(__DIR__ . "/include/connect.inc.php");




if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nom = trim($_POST['reg-fullname']);
    $prenom = trim($_POST['reg-username']);
    $email = trim($_POST['reg-email']);
    $motDePasse = $_POST['reg-password'];
    $confirmMdp = $_POST['reg-confirm'];

    // Vérification des mots de passe
    if ($motDePasse !== $confirmMdp) {
        header("Location: FormConnexion.php?msgErreur=Les mots de passe ne correspondent pas");
        exit();
    }

    // Hashage du mot de passe
    $hashMdp = password_hash($motDePasse, PASSWORD_DEFAULT);

    try {
        // Vérifier si l'email existe déjà
        $sqlCheck = "SELECT COUNT(*) FROM UTILISATEUR WHERE emailUser = :email";
        $stmtCheck = $conn->prepare($sqlCheck);
        $stmtCheck->execute([':email' => $email]);

        if ($stmtCheck->fetchColumn() > 0) {
            header("Location: FormConnexion.php?msgErreur=Adresse email déjà utilisée");
            exit();
        }

        // Calculer le prochain idUser même si la table est vide
        $sqlMax = "SELECT MAX(idUser) AS maxId FROM UTILISATEUR";
        $stmtMax = $conn->query($sqlMax);
        $row = $stmtMax->fetch();
        $nextId = (!empty($row['maxId'])) ? (int)$row['maxId'] + 1 : 1;

        // Insérer dans UTILISATEUR
        $sqlUser = "INSERT INTO UTILISATEUR (idUser, mdpUser, emailUser, roleUser, dateCreationUser) 
                    VALUES (:idUser, :mdpUser, :emailUser, :roleUser, CURDATE())";
        $stmtUser = $conn->prepare($sqlUser);
        $stmtUser->execute([
            ':idUser'    => $nextId,
            ':mdpUser'   => $hashMdp,
            ':emailUser' => $email,
            ':roleUser'  => 'acheteur'
        ]);

        // Calculer le prochain idClient
        $sqlMaxClient = "SELECT MAX(idClient) AS maxId FROM CLIENT";
        $stmtMaxClient = $conn->query($sqlMaxClient);
        $rowClient = $stmtMaxClient->fetch();
        $nextIdClient = (!empty($rowClient['maxId'])) ? (int)$rowClient['maxId'] + 1 : 1;

        // Insérer dans CLIENT
        $sqlClient = "INSERT INTO CLIENT (idClient, NomClient, PrenomClient, idUser) 
                      VALUES (:idClient, :nomClient, :prenomClient, :idUser)";
        $stmtClient = $conn->prepare($sqlClient);
        $stmtClient->execute([
            ':idClient'     => $nextIdClient,
            ':nomClient'    => $nom,
            ':prenomClient' => $prenom,
            ':idUser'       => $nextId
        ]);

        // Redirection après succès
        header("Location: index.php?msg=Compte créé avec succès");
        exit();

    } catch (PDOException $e) {
        header("Location: FormConnexion.php?msgErreur=Erreur SQL : " . htmlspecialchars($e->getMessage()));
        exit();
    }
} else {
    header("Location: FormConnexion.php?msgErreur=Formulaire non soumis");
    exit();
}
?>
