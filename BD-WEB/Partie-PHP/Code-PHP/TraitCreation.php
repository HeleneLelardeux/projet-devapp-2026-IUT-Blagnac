<?php
session_start();
require_once(__DIR__ . "/include/connect.inc.php");




if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Récupération les données fu formulaire
    $nom = isset($_POST['reg-fullname']) ? trim($_POST['reg-fullname']) : '';
    $prenom  = isset($_POST['reg-username']) ? trim($_POST['reg-username']) : '';
    $identifiant  = trim($_POST['reg-email']);
    $motDePasse   = $_POST['reg-password'];
    $confirmMdp   = $_POST['reg-confirm'];
    $acceptTerms = isset($_POST['reg-terms']) && $_POST['reg-terms'] === 'on';

    // Vérifier si les conditions d'utilisation sont acceptées
    if (!$acceptTerms) {
        $_SESSION['form_data'] = [
            'reg-fullname' => $nom,
            'reg-username' => $prenom,
            'reg-email' => $identifiant
        ];
        $_SESSION['form_error'] = 'terms_not_accepted';
        header("Location: FormConnexion.php");
        exit();
    }

    // Vérif du mdp
    if ($motDePasse !== $confirmMdp) {
        // Stocker les données en session pour les récupérer dans le formulaire
        $_SESSION['form_data'] = [
            'reg-fullname' => $nom,
            'reg-username' => $prenom,
            'reg-email' => $identifiant
        ];
        $_SESSION['form_error'] = 'mdp_mismatch';
        header("Location: FormConnexion.php");
        
        exit();
    }

    // Hashage du mot de passe
    $hashMdp = password_hash($motDePasse, PASSWORD_DEFAULT);

    try {
        // Vérifier si l'email existe déjà
        $sqlCheck = "SELECT COUNT(*) FROM UTILISATEUR WHERE emailUser = :email";
        $stmtCheck = $conn->prepare($sqlCheck);
        $stmtCheck->execute([':email' => $identifiant]);

        if ($stmtCheck->fetchColumn() > 0) {
            header("Location: FormConnexion.php?msgErreur=Identifiant déjà utilisé");
            exit();
        }


        // Calculer le prochain idUser même si la table est vide
        $sqlMax = "SELECT MAX(idUser) AS maxId FROM UTILISATEUR";
        $stmtMax = $conn->query($sqlMax);
        $row = $stmtMax->fetch();
        $nextId = (!empty($row['maxId'])) ? (int)$row['maxId'] + 1 : 1;


        $conn->beginTransaction();

        $sql = "INSERT INTO UTILISATEUR (idUser, mdpUser, emailUser, roleUser, dateCreationUser) VALUES (:idUser, :mdpUser, :emailUser, :roleUser, CURDATE())";
        $stmt = $conn->prepare($sql);

        $stmt->execute([':idUser' => $nextId, ':mdpUser' => $hashMdp, ':emailUser' => $identifiant, ':roleUser' => 'acheteur']);

        $sqlClient = "INSERT INTO CLIENT (idClient, NomClient, PrenomClient, photo_profil, idUser) VALUES (:idClient, :nom, :prenom, 0, :idUser)";
        $stmtClient = $conn->prepare($sqlClient);
        $stmtClient->execute([':idClient' => $nextId, ':nom' => $nom, ':prenom' => $prenom, ':idUser' => $nextId]);

        // Commit transaction
        $conn->commit();

        // Connecter l'utilisateur automatiquement
        $_SESSION["nom"] = $identifiant;
        $_SESSION["acces"] = "oui";
        $_SESSION["role"] = "acheteur";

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
