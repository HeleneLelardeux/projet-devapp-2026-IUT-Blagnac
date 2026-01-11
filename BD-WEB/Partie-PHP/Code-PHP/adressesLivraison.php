<?php
session_start();
require_once './include/connect.inc.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['acces']) || $_SESSION['acces'] !== 'oui') {
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Accès refusé. Veuillez vous connecter en tant qu'acheteur."));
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
// tableau d'erreurs pour validation serveur
$errors = [];
// valeurs précédemment soumises (pour préserver les champs si erreur)
$old_add = [];
$old_mod = null;
if (isset($_POST['action'])) {

    // Validation serveur du code postal : obligatoire et 5 chiffres
    if (isset($_POST['codePostal'])) {
        $codePostalTrim = trim($_POST['codePostal']);
        if (!preg_match('/^\d{5}$/', $codePostalTrim)) {
            $errors[] = "Le code postal doit contenir exactement 5 chiffres.";
        } else {
            // normaliser la valeur
            $_POST['codePostal'] = $codePostalTrim;
        }
    } else {
        $errors[] = "Le code postal est requis.";
    }

    // Validation téléphone (optionnel) : au moins 10 chiffres
    if (isset($_POST['telephoneContact']) && trim($_POST['telephoneContact']) !== '') {
        $telDigits = preg_replace('/\D+/', '', $_POST['telephoneContact']);
        if (strlen($telDigits) < 10) {
            $errors[] = "Le numéro de téléphone doit contenir au moins 10 chiffres.";
        }
        // normaliser en ne gardant que les chiffres pour la sauvegarde
        $_POST['telephoneContact'] = $telDigits;
    }

    // Validation email (optionnel) : doit contenir @ et un point dans la partie domaine
    if (isset($_POST['emailContact']) && trim($_POST['emailContact']) !== '') {
        $emailTrim = trim($_POST['emailContact']);
        if (!filter_var($emailTrim, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "L'email n'est pas valide.";
        } else {
            $parts = explode('@', $emailTrim);
            if (count($parts) < 2 || strpos($parts[1], '.') === false) {
                $errors[] = "L'email doit contenir '@' et un point dans le domaine (ex: user@example.com).";
            }
        }
        // normaliser
        $_POST['emailContact'] = $emailTrim;
    }

    if (empty($errors)) {

        if ($_POST['action'] === 'ajouter') {
    // Récupérer le prochain idAdresse global (MAX + 1) — éviter les doublons en cas d'identifiants partagés entre clients
    $sqlProchainId = "SELECT COALESCE(MAX(idAdresse), 0) + 1 AS nextId FROM ADRESSE_LIVRAISON";
    $resultatProchainId = $conn->prepare($sqlProchainId);
    $resultatProchainId->execute();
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
    } else {
        // Préserver les valeurs soumises pour réaffichage
        $old_add = [
            'voie' => $_POST['voie'] ?? '',
            'ville' => $_POST['ville'] ?? '',
            'codePostal' => $_POST['codePostal'] ?? '',
            'complement' => $_POST['complement'] ?? '',
            'nomDestinataire' => $_POST['nomDestinataire'] ?? '',
            'telephoneContact' => $_POST['telephoneContact'] ?? '',
            'emailContact' => $_POST['emailContact'] ?? '',
            'pointRelais' => $_POST['pointRelais'] ?? '',
        ];

        if (isset($_POST['action']) && $_POST['action'] === 'modifier' && isset($_POST['idAdresse'])) {
            $old_mod = [
                'idAdresse' => $_POST['idAdresse'],
                'voie' => $_POST['voie'] ?? '',
                'ville' => $_POST['ville'] ?? '',
                'codePostal' => $_POST['codePostal'] ?? '',
                'complement' => $_POST['complement'] ?? '',
                'nomDestinataire' => $_POST['nomDestinataire'] ?? '',
                'telephoneContact' => $_POST['telephoneContact'] ?? '',
                'emailContact' => $_POST['emailContact'] ?? '',
                'pointRelais' => $_POST['pointRelais'] ?? '',
            ];
        }
    } // fin if empty(errors)
}

// --- Récupérer les adresses ---
$sqlAdresses = "SELECT * FROM ADRESSE_LIVRAISON WHERE idClient = :idClient";
$resultatAdresses = $conn->prepare($sqlAdresses);
$resultatAdresses->execute([':idClient' => $idClient]);
$adresses = $resultatAdresses->fetchAll(PDO::FETCH_ASSOC);

// Si une modification a échoué, remplacer l'entrée correspondante par les valeurs soumises
if (!empty($old_mod) && is_array($old_mod)) {
    foreach ($adresses as &$a) {
        if ((string)$a['idAdresse'] === (string)$old_mod['idAdresse']) {
            $a['voie'] = $old_mod['voie'];
            $a['ville'] = $old_mod['ville'];
            $a['codePostal'] = $old_mod['codePostal'];
            $a['complement'] = $old_mod['complement'];
            $a['nomDestinataire'] = $old_mod['nomDestinataire'];
            $a['telephoneContact'] = $old_mod['telephoneContact'];
            $a['emailContact'] = $old_mod['emailContact'];
            $a['pointRelais'] = $old_mod['pointRelais'];
            break;
        }
    }
    unset($a);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Arcania - Adresses de livraison</title>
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
                    <td><input type="text" name="codePostal" value="<?= $afficherValeur($adresse['codePostal']) ?>" pattern="\d{5}" maxlength="5" inputmode="numeric" title="5 chiffres (ex: 75001)"></td>
                    <td><input type="text" name="complement" value="<?= $afficherValeur($adresse['complement']) ?>"></td>
                    <td><input type="text" name="nomDestinataire" value="<?= $afficherValeur($adresse['nomDestinataire']) ?>"></td>
                    <td><input type="text" name="telephoneContact" value="<?= $afficherValeur($adresse['telephoneContact']) ?>"></td>
                    <td><input type="text" name="emailContact" value="<?= $afficherValeur($adresse['emailContact']) ?>"></td>
                    <td><input type="text" name="pointRelais" value="<?= $afficherValeur($adresse['pointRelais']) ?>"></td>
                    <td>
                        <input type="hidden" name="idAdresse" value="<?= $adresse['idAdresse'] ?>">
                        <button type="submit" name="action" value="modifier">Modifier</button>
                        <button type="submit" class="btn-delete" name="action" value="supprimer" onclick="return confirm('Supprimer cette adresse ?');">Supprimer</button>
                    </td>
                </form>
            </tr>
            <?php endforeach; ?>
        </table>
            </br>
        <h2>Ajouter une nouvelle adresse</h2>
        <?php if (!empty($errors)): ?>
            <div class="errors" style="color: #a94442; background: #f2dede; padding: 10px; margin-bottom: 10px; border-radius: 4px;">
                <?php foreach ($errors as $err): ?>
                    <p><?= htmlspecialchars($err) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="voie" placeholder="Voie" required value="<?= htmlspecialchars($old_add['voie'] ?? '') ?>">
            <input type="text" name="ville" placeholder="Ville" required value="<?= htmlspecialchars($old_add['ville'] ?? '') ?>">
            <input type="text" name="codePostal" placeholder="Code Postal" required pattern="\d{5}" maxlength="5" inputmode="numeric" title="5 chiffres (ex: 75001)" value="<?= htmlspecialchars($old_add['codePostal'] ?? '') ?>">
            <input type="text" name="complement" placeholder="Complément" value="<?= htmlspecialchars($old_add['complement'] ?? '') ?>">
            <input type="text" name="nomDestinataire" placeholder="Nom Destinataire" required value="<?= htmlspecialchars($old_add['nomDestinataire'] ?? '') ?>">
            <input type="text" name="telephoneContact" placeholder="Téléphone" value="<?= htmlspecialchars($old_add['telephoneContact'] ?? '') ?>">
            <input type="text" name="emailContact" placeholder="Email" value="<?= htmlspecialchars($old_add['emailContact'] ?? '') ?>">
            <input type="text" name="pointRelais" placeholder="Point Relais" value="<?= htmlspecialchars($old_add['pointRelais'] ?? '') ?>">
            </br>
            <button type="submit" name="action" value="ajouter">Ajouter</button>
        </form>
    </main>

    <?php include 'include/footer.php'; ?>

    <!-- Dark mode script -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var stored = null;
        try { stored = localStorage.getItem('darkMode'); } catch (e) { stored = null; }
        var isDark = stored === 'true';
        document.body.classList.toggle('dark', isDark);
    });
    </script>
</body>
</html>
