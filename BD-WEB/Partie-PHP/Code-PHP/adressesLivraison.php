<?php
session_start();
require_once './include/connect.inc.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['acces']) || $_SESSION['acces'] !== 'oui') {
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Veuillez vous connecter."));
    exit();
}

// Récupérer idUser à partir de l'email en session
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
    die("Impossible de récupérer l'utilisateur connecté.");
}

// Récupérer l'idClient lié à l'idUser
$sqlClient = "SELECT idClient FROM CLIENT WHERE idUser = :idUser";
$stmtClient = $conn->prepare($sqlClient);
$stmtClient->execute([':idUser' => $idUser]);
$client = $stmtClient->fetch(PDO::FETCH_ASSOC);

if (!$client) {
    die("Aucun client trouvé pour cet utilisateur.");
}
$idClient = $client['idClient'];

// --- Gestion des actions ---
if (isset($_POST['action'])) {
    if ($_POST['action'] === 'ajouter') {
    // Récupérer le prochain idAdresse pour ce client (MAX + 1)
    $sqlNextId = "SELECT COALESCE(MAX(idAdresse), 0) + 1 AS nextId
                  FROM ADRESSE_LIVRAISON
                  WHERE idClient = :idClient";
    $stmtNext = $conn->prepare($sqlNextId);
    $stmtNext->execute([':idClient' => $idClient]);
    $nextId = $stmtNext->fetch(PDO::FETCH_ASSOC)['nextId'];

    // Insérer avec l'idAdresse calculé
    $sql = "INSERT INTO ADRESSE_LIVRAISON 
            (idAdresse, voie, ville, codePostal, complement, nomDestinataire, telephoneContact, emailContact, pointRelais, idClient)
            VALUES 
            (:idAdresse, :voie, :ville, :codePostal, :complement, :nomDestinataire, :telephoneContact, :emailContact, :pointRelais, :idClient)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':idAdresse' => $nextId,
        ':voie' => $_POST['voie'],
        ':ville' => $_POST['ville'],
        ':codePostal' => $_POST['codePostal'],
        ':complement' => $_POST['complement'] ?? null,
        ':nomDestinataire' => $_POST['nomDestinataire'],
        ':telephoneContact' => $_POST['telephoneContact'] ?? null,
        ':emailContact' => $_POST['emailContact'] ?? null,
        ':pointRelais' => $_POST['pointRelais'] ?? null,
        ':idClient' => $idClient
    ]);
} elseif ($_POST['action'] === 'modifier') {
        $sql = "UPDATE ADRESSE_LIVRAISON SET voie=:voie, ville=:ville, codePostal=:codePostal, complement=:complement,
                nomDestinataire=:nomDestinataire, telephoneContact=:telephoneContact, emailContact=:emailContact, pointRelais=:pointRelais
                WHERE idAdresse=:idAdresse AND idClient=:idClient";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':voie' => $_POST['voie'],
            ':ville' => $_POST['ville'],
            ':codePostal' => $_POST['codePostal'],
            ':complement' => $_POST['complement'],
            ':nomDestinataire' => $_POST['nomDestinataire'],
            ':telephoneContact' => $_POST['telephoneContact'],
            ':emailContact' => $_POST['emailContact'],
            ':pointRelais' => $_POST['pointRelais'],
            ':idAdresse' => $_POST['idAdresse'],
            ':idClient' => $idClient
        ]);
    } elseif ($_POST['action'] === 'supprimer') {
        $sql = "DELETE FROM ADRESSE_LIVRAISON WHERE idAdresse=:idAdresse AND idClient=:idClient";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':idAdresse' => $_POST['idAdresse'],
            ':idClient' => $idClient
        ]);
    }
}

// --- Récupérer les adresses ---
$sqlAdr = "SELECT * FROM ADRESSE_LIVRAISON WHERE idClient = :idClient";
$stmtAdr = $conn->prepare($sqlAdr);
$stmtAdr->execute([':idClient' => $idClient]);
$adresses = $stmtAdr->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mes adresses de livraison</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="CSS/general.css">
    <link rel="stylesheet" href="CSS/header.css">
    <link rel="stylesheet" href="CSS/footer.css">
    <link rel="stylesheet" href="CSS/adresse.css?v=20251210">
    <style>
        /* Ajout minimal ici, sans toucher aux autres fichiers */
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        main {
            flex: 1;
            padding: 20px;
        }
    </style>
</head>
<body>
    <?php include 'include/header.php'; ?>

    <main>
        <h1>Mes adresses de livraison</h1>

        <table border="1" cellpadding="8">
            <tr>
                <th>Voie</th><th>Ville</th><th>Code Postal</th><th>Complément</th>
                <th>Nom Destinataire</th><th>Téléphone</th><th>Email</th><th>Point Relais</th><th>Actions</th>
            </tr>
            <?php foreach ($adresses as $adr): ?>
            <tr>
                <form method="POST">
                    <td><input type="text" name="voie" value="<?= htmlspecialchars($adr['voie']) ?>"></td>
                    <td><input type="text" name="ville" value="<?= htmlspecialchars($adr['ville']) ?>"></td>
                    <td><input type="text" name="codePostal" value="<?= htmlspecialchars($adr['codePostal']) ?>"></td>
                    <td><input type="text" name="complement" value="<?= htmlspecialchars($adr['complement']) ?>"></td>
                    <td><input type="text" name="nomDestinataire" value="<?= htmlspecialchars($adr['nomDestinataire']) ?>"></td>
                    <td><input type="text" name="telephoneContact" value="<?= htmlspecialchars($adr['telephoneContact']) ?>"></td>
                    <td><input type="text" name="emailContact" value="<?= htmlspecialchars($adr['emailContact']) ?>"></td>
                    <td><input type="text" name="pointRelais" value="<?= htmlspecialchars($adr['pointRelais']) ?>"></td>
                    <td>
                        <input type="hidden" name="idAdresse" value="<?= $adr['idAdresse'] ?>">
                        <button type="submit" name="action" value="modifier">Modifier</button>
                        <button type="submit" name="action" value="supprimer" onclick="return confirm('Supprimer cette adresse ?');">Supprimer</button>
                    </td>
                </form>
            </tr>
            <?php endforeach; ?>
        </table>

        <h2>Ajouter une nouvelle adresse</h2>
        <form method="POST">
            <input type="text" name="voie" placeholder="Voie" required>
            <input type="text" name="ville" placeholder="Ville" required>
            <input type="text" name="codePostal" placeholder="Code Postal" required>
            <input type="text" name="complement" placeholder="Complément">
            <input type="text" name="nomDestinataire" placeholder="Nom Destinataire" required>
            <input type="text" name="telephoneContact" placeholder="Téléphone">
            <input type="text" name="emailContact" placeholder="Email">
            <input type="text" name="pointRelais" placeholder="Point Relais">
            <button type="submit" name="action" value="ajouter">Ajouter</button>
        </form>
    </main>

    <?php include 'include/footer.php'; ?>
</body>
</html>
