<?php
session_start();
require_once './include/connect.inc.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['acces']) || $_SESSION['acces'] !== 'oui') {
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Veuillez vous connecter."));
    exit();
}

// Récupérer idUtilisateur à partir de l'email en session
$idUtilisateur = null;
if (!empty($_SESSION["nom"])) {
    $sql = "SELECT idUser FROM UTILISATEUR WHERE emailUser = :email";
    $resultat = $conn->prepare($sql);
    $resultat->execute([':email' => $_SESSION["nom"]]);
    $ligne = $resultat->fetch(PDO::FETCH_ASSOC);
    if ($ligne) {
        $idUtilisateur = $ligne['idUser'];
    }
}
if (!$idUtilisateur) {
    die("Impossible de récupérer l'utilisateur connecté.");
}

// Récupérer l'idClient lié à l'idUtilisateur
$sqlClient = "SELECT idClient FROM CLIENT WHERE idUser = :idUtilisateur";
$resultatClient = $conn->prepare($sqlClient);
$resultatClient->execute([':idUtilisateur' => $idUtilisateur]);
$client = $resultatClient->fetch(PDO::FETCH_ASSOC);

if (!$client) {
    die("Aucun client trouvé pour cet utilisateur.");
}
$idClient = $client['idClient'];

// Fonction pour convertir les valeurs vides ou "non fourni" en null (pour la base de données)
$affichageFrauduleux = function($valeur) {
    if (empty($valeur) || $valeur === 'non fourni') {
        return null;
    }
    return $valeur;
};

// Fonction pour afficher "non fourni" si la valeur est null
$afficherValeur = function($valeur) {
    return htmlspecialchars($valeur ?? 'non fourni');
};

// --- Gestion des actions ---
if (isset($_POST['action'])) {
    
    if ($_POST['action'] === 'ajouter') {
    // Récupérer le prochain idAdresse pour ce client (MAX + 1)
    $sqlProchainId = "SELECT COALESCE(MAX(idAdresse), 0) + 1 AS nextId FROM ADRESSE_LIVRAISON WHERE idClient = :idClient";
    $resultatProchainId = $conn->prepare($sqlProchainId);
    $resultatProchainId->execute([':idClient' => $idClient]);
    $prochainId = $resultatProchainId->fetch(PDO::FETCH_ASSOC)['nextId'];

    // Insérer avec l'idAdresse calculé
    $sql = "INSERT INTO ADRESSE_LIVRAISON 
            (idAdresse, voie, ville, codePostal, complement, nomDestinataire, telephoneContact, emailContact, pointRelais, idClient)
            VALUES 
            (:idAdresse, :voie, :ville, :codePostal, :complement, :nomDestinataire, :telephoneContact, :emailContact, :pointRelais, :idClient)";
    $resultat = $conn->prepare($sql);
    $resultat->execute([
        ':idAdresse' => $prochainId,
        ':voie' => $_POST['voie'],
        ':ville' => $_POST['ville'],
        ':codePostal' => $_POST['codePostal'],
        ':complement' => $affichageFrauduleux($_POST['complement'] ?? ''),
        ':nomDestinataire' => $_POST['nomDestinataire'],
        ':telephoneContact' => $affichageFrauduleux($_POST['telephoneContact'] ?? ''),
        ':emailContact' => $affichageFrauduleux($_POST['emailContact'] ?? ''),
        ':pointRelais' => $affichageFrauduleux($_POST['pointRelais'] ?? ''),
        ':idClient' => $idClient
    ]);
} elseif ($_POST['action'] === 'modifier') {
        $sql = "UPDATE ADRESSE_LIVRAISON SET voie=:voie, ville=:ville, codePostal=:codePostal, complement=:complement,
                nomDestinataire=:nomDestinataire, telephoneContact=:telephoneContact, emailContact=:emailContact, pointRelais=:pointRelais
                WHERE idAdresse=:idAdresse AND idClient=:idClient";
        $resultat = $conn->prepare($sql);
        $resultat->execute([
            ':voie' => $_POST['voie'],
            ':ville' => $_POST['ville'],
            ':codePostal' => $_POST['codePostal'],
            ':complement' => $affichageFrauduleux($_POST['complement'] ?? ''),
            ':nomDestinataire' => $_POST['nomDestinataire'],
            ':telephoneContact' => $affichageFrauduleux($_POST['telephoneContact'] ?? ''),
            ':emailContact' => $affichageFrauduleux($_POST['emailContact'] ?? ''),
            ':pointRelais' => $affichageFrauduleux($_POST['pointRelais'] ?? ''),
            ':idAdresse' => $_POST['idAdresse'],
            ':idClient' => $idClient
        ]);
    } elseif ($_POST['action'] === 'supprimer') {
        $sql = "DELETE FROM ADRESSE_LIVRAISON WHERE idAdresse=:idAdresse AND idClient=:idClient";
        $resultat = $conn->prepare($sql);
        $resultat->execute([
            ':idAdresse' => $_POST['idAdresse'],
            ':idClient' => $idClient
        ]);
    }
}

// --- Récupérer les adresses ---
$sqlAdresses = "SELECT * FROM ADRESSE_LIVRAISON WHERE idClient = :idClient";
$resultatAdresses = $conn->prepare($sqlAdresses);
$resultatAdresses->execute([':idClient' => $idClient]);
$adresses = $resultatAdresses->fetchAll(PDO::FETCH_ASSOC);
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
    <link rel="stylesheet" href="CSS/adresse.css">
</head>
<body>
    <?php include 'include/header.php'; ?>

    <main>
        <h1>Mes adresses de livraison</h1>
            </br>
        <table border="1" cellpadding="8">
            <tr>
                <th>Voie</th><th>Ville</th><th>Code Postal</th><th>Complément</th>
                <th>Nom Destinataire</th><th>Téléphone</th><th>Email</th><th>Point Relais</th><th>Actions</th>
            </tr>
            <?php foreach ($adresses as $adresse): ?>
            <tr>
                <form method="POST">
                    <td><input type="text" name="voie" value="<?= $afficherValeur($adresse['voie']) ?>"></td>
                    <td><input type="text" name="ville" value="<?= $afficherValeur($adresse['ville']) ?>"></td>
                    <td><input type="text" name="codePostal" value="<?= $afficherValeur($adresse['codePostal']) ?>"></td>
                    <td><input type="text" name="complement" value="<?= $afficherValeur($adresse['complement']) ?>"></td>
                    <td><input type="text" name="nomDestinataire" value="<?= $afficherValeur($adresse['nomDestinataire']) ?>"></td>
                    <td><input type="text" name="telephoneContact" value="<?= $afficherValeur($adresse['telephoneContact']) ?>"></td>
                    <td><input type="text" name="emailContact" value="<?= $afficherValeur($adresse['emailContact']) ?>"></td>
                    <td><input type="text" name="pointRelais" value="<?= $afficherValeur($adresse['pointRelais']) ?>"></td>
                    <td>
                        <input type="hidden" name="idAdresse" value="<?= $adresse['idAdresse'] ?>">
                        <button type="submit" name="action" value="modifier">Modifier</button>
                        <button type="submit" name="action" value="supprimer" onclick="return confirm('Supprimer cette adresse ?');">Supprimer</button>
                    </td>
                </form>
            </tr>
            <?php endforeach; ?>
        </table>
            </br>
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
            </br>
            <button type="submit" name="action" value="ajouter">Ajouter</button>
        </form>
    </main>

    <?php include 'include/footer.php'; ?>
</body>
</html>
