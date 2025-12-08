<?php 
session_start();
require_once './include/connect.inc.php';

// Vérification de la connexion et du rôle
if (!isset($_SESSION["acces"]) || $_SESSION["acces"] !== "oui" || $_SESSION["role"] !== "acheteur") {
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Accès refusé. Veuillez vous connecter en tant qu'acheteur."));
    exit();
}

$idUser = $_SESSION["idUser"] ?? null;
if (!$idUser) {
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Utilisateur non reconnu."));
    exit();
}

// --- Traitement du formulaire ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $sql = "INSERT INTO Client (CivilitéClient, NomClient, PrenomClient, TelClient, DatenClient, NumAdrClient, VoieAdrClient, CompAdrClient, CodePosteAdrClient, VilleClient, idUser)
                VALUES (:civilite, :nom, :prenom, :tel, :dateNaissance, :numAdr, :voieAdr, :compAdr, :cp, :ville, :idUser)
                ON DUPLICATE KEY UPDATE 
                    CivilitéClient = VALUES(CivilitéClient),
                    NomClient = VALUES(NomClient),
                    PrenomClient = VALUES(PrenomClient),
                    TelClient = VALUES(TelClient),
                    DatenClient = VALUES(DatenClient),
                    NumAdrClient = VALUES(NumAdrClient),
                    VoieAdrClient = VALUES(VoieAdrClient),
                    CompAdrClient = VALUES(CompAdrClient),
                    CodePosteAdrClient = VALUES(CodePosteAdrClient),
                    VilleClient = VALUES(VilleClient)";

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

        $msg = "Profil enregistré avec succès.";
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
    <title>Arcania - Profil</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="CSS/general.css">
    <link rel="stylesheet" href="CSS/header.css">
    <link rel="stylesheet" href="CSS/footer.css">
    <link rel="stylesheet" href="CSS/Profil.css">
</head>
<body>
<?php include 'include/header.php'; ?>

<div class="profil-container">
    <h1>Complétez votre profil</h1>
    <?php if (!empty($msg)) echo "<p style='color:green;text-align:center;'>$msg</p>"; ?>
    <form method="POST" class="profil-form">
        <input type="hidden" name="idUser" value="<?php echo htmlspecialchars($idUser); ?>">

        <div class="form-group">
            <label for="civilite">Civilité</label>
            <input type="text" id="civilite" name="CiviliteClient" placeholder="Monsieur / Madame">
        </div>

        <div class="form-group">
            <label for="nom">Nom</label>
            <input type="text" id="nom" name="NomClient" required>
        </div>

        <div class="form-group">
            <label for="prenom">Prénom</label>
            <input type="text" id="prenom" name="PrenomClient" required>
        </div>

        <div class="form-group">
            <label for="tel">Téléphone</label>
            <input type="text" id="tel" name="TelClient">
        </div>

        <div class="form-group">
            <label for="dateNaissance">Date de naissance</label>
            <input type="date" id="dateNaissance" name="DatenClient">
        </div>

        <div class="form-group">
            <label for="numAdr">Numéro d'adresse</label>
            <input type="number" id="numAdr" name="NumAdrClient">
        </div>

        <div class="form-group">
            <label for="voieAdr">Voie</label>
            <input type="text" id="voieAdr" name="VoieAdrClient">
        </div>

        <div class="form-group">
            <label for="compAdr">Complément d'adresse</label>
            <input type="text" id="compAdr" name="CompAdrClient">
        </div>

        <div class="form-group">
            <label for="cp">Code postal</label>
            <input type="text" id="cp" name="CodePosteAdrClient">
        </div>

        <div class="form-group">
            <label for="ville">Ville</label>
            <input type="text" id="ville" name="VilleClient">
        </div>

        <button type="submit" class="btn-submit">Enregistrer</button>
    </form>
</div>

<?php include 'include/footer.php'; ?>
</body>
</html>
