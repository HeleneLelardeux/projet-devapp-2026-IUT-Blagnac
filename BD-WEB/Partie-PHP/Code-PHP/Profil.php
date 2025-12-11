<?php 
session_start();
require_once './include/connect.inc.php';

// Vérification de la connexion et du rôle
if (!isset($_SESSION["acces"]) || $_SESSION["acces"] !== "oui" || $_SESSION["role"] !== "acheteur") {
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Accès refusé. Veuillez vous connecter en tant qu'acheteur."));
    exit();
}

// Récupération de l'idUser via l'email stocké en session
$idUser = null;
if (!empty($_SESSION["nom"])) {
    $sql = "SELECT idUser FROM UTILISATEUR WHERE emailUser = :email";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':email' => $_SESSION["nom"]]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $idUser = $row['idUser'];
    }
}
if (!$idUser) {
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Utilisateur non reconnu."));
    exit();
}

// --- Récupération des données existantes du client ---
$clientData = [];
$check = $conn->prepare("SELECT * FROM CLIENT WHERE idUser = :idUser");
$check->execute([':idUser' => $idUser]);
$clientData = $check->fetch(PDO::FETCH_ASSOC);

// --- Traitement du formulaire ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Vérifier si un client existe déjà pour cet idUser
        $check = $conn->prepare("SELECT idUser FROM CLIENT WHERE idUser = :idUser");
        $check->execute([':idUser' => $idUser]);
        $exists = $check->fetch(PDO::FETCH_ASSOC);

        if ($exists) {
            // UPDATE
            $sql = "UPDATE CLIENT 
                    SET CivilitéClient = :civilite,
                        NomClient = :nom,
                        PrenomClient = :prenom,
                        TelClient = :tel,
                        DatenClient = :dateNaissance,
                        NumAdrClient = :numAdr,
                        VoieAdrClient = :voieAdr,
                        CompAdrClient = :compAdr,
                        CodePosteAdrClient = :cp,
                        VilleClient = :ville
                        WHERE idUser = :idUser";
        } else {
         $msg = "Erreur : aucun profil client n'existe pour cet utilisateur.";
        }

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':civilite' => $_POST['CiviliteClient'] ?? null,
            ':nom' => $_POST['NomClient'] ?? null,
            ':prenom' => $_POST['PrenomClient'] ?? null,
            ':tel' => $_POST['TelClient'] ?? null,
            ':dateNaissance' => $_POST['DatenClient'] ?? null,
            ':numAdr' => $_POST['NumAdrClient'] ?? null,
            ':voieAdr' => $_POST['VoieAdrClient'] ?? null,
            ':compAdr' => $_POST['CompAdrClient'] ?? null,
            ':cp' => $_POST['CodePosteAdrClient'] ?? null,
            ':ville' => $_POST['VilleClient'] ?? null,
            ':idUser' => $idUser
        ]);

        $msg = $exists ? "Profil mis à jour avec succès." : "Profil créé avec succès.";
        // Mettre à jour $clientData pour réafficher les nouvelles valeurs
        $check->execute([':idUser' => $idUser]);
        $clientData = $check->fetch(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        $msg = "Erreur lors de l'enregistrement : " . htmlspecialchars($e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - Arcania</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="CSS/general.css">
    <link rel="stylesheet" href="CSS/header.css">
    <link rel="stylesheet" href="CSS/footer.css">
    <link rel="stylesheet" href="CSS/Profil.css?v=20251210">
</head>
<body>
<?php include 'include/header.php'; ?>

<div class="profil-container">
    <h2>Complétez votre profil</h2><br>
    <form method="POST" class="profil-form">
        <input type="hidden" name="idUser" value="<?php echo htmlspecialchars($idUser); ?>">

        <div class="form-group">
            <label for="civilite">Civilité</label>
            <input type="text" id="civilite" name="CiviliteClient" placeholder="Monsieur / Madame"
                   value="<?php echo htmlspecialchars($clientData['CivilitéClient'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="nom">Nom</label>
            <input type="text" id="nom" name="NomClient" required
                   value="<?php echo htmlspecialchars($clientData['NomClient'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="prenom">Prénom</label>
            <input type="text" id="prenom" name="PrenomClient" required
                   value="<?php echo htmlspecialchars($clientData['PrenomClient'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="tel">Téléphone</label>
            <input type="text" id="tel" name="TelClient"
                   value="<?php echo htmlspecialchars($clientData['TelClient'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="dateNaissance">Date de naissance</label>
            <input type="date" id="dateNaissance" name="DatenClient"
                   value="<?php echo htmlspecialchars($clientData['DatenClient'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="numAdr">Numéro d'adresse</label>
            <input type="number" id="numAdr" name="NumAdrClient"
                   value="<?php echo htmlspecialchars($clientData['NumAdrClient'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="voieAdr">Voie</label>
            <input type="text" id="voieAdr" name="VoieAdrClient"
                   value="<?php echo htmlspecialchars($clientData['VoieAdrClient'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="compAdr">Complément d'adresse</label>
            <input type="text" id="compAdr" name="CompAdrClient"
                   value="<?php echo htmlspecialchars($clientData['CompAdrClient'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="cp">Code postal</label>
            <input type="text" id="cp" name="CodePosteAdrClient"
                   value="<?php echo htmlspecialchars($clientData['CodePosteAdrClient'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="ville">Ville</label>
            <input type="text" id="ville" name="VilleClient"
                   value="<?php echo htmlspecialchars($clientData['VilleClient'] ?? ''); ?>">
        </div>

        <button type="submit" class="btn-submit">Enregistrer</button>
        <?php if (!empty($msg)) echo "<p style='color:green;text-align:center;margin-top:8px;'>$msg</p>"; ?>
    </form>
</div>
</body>
<?php include 'include/footer.php'; ?>
</html>
