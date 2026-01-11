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

// ...existing code...
if (!$idUser) {
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Utilisateur non reconnu."));
    exit();
}

// --- Récupération des données existantes du client ---
$clientData = [];
$check = $conn->prepare("SELECT * FROM CLIENT WHERE idUser = :idUser");
$check->execute([':idUser' => $idUser]);
$clientData = $check->fetch(PDO::FETCH_ASSOC);

// --- Gestion de la photo de profil ---
// Fonction pour charger les photos disponibles avec indices
function getAvailablePhotos() {
    $basePath = 'images/Photos_Profil/';
    $defaultPhoto = $basePath . 'default.jpg';
    $photos = [$defaultPhoto]; // indice 0
    
    $allPhotos = array_values(array_filter(glob($basePath . '*.jpg'), 'is_file'));
    sort($allPhotos); // pour avoir un ordre cohérent
    
    foreach ($allPhotos as $photo) {
        if ($photo !== $defaultPhoto) {
            $photos[] = $photo;
        }
    }
    return $photos;
}

$availablePhotos = getAvailablePhotos();

// Récupérer le numéro de la photo depuis la BD (0 par défaut)
$photoNum = isset($clientData['photo_profil']) ? (int)$clientData['photo_profil'] : 0;
if ($photoNum < 0 || $photoNum >= count($availablePhotos)) {
    $photoNum = 0;
}
$currentPhoto = $availablePhotos[$photoNum];


// --- Traitement du formulaire ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {

        // Gestion de la photo de profil
        if (isset($_POST['profile_picture'])) {
            $newPhotoNum = (int)$_POST['profile_picture'];
            if ($newPhotoNum >= 0 && $newPhotoNum < count($availablePhotos)) {
                // Mise à jour dans la BD
                $updatePhoto = $conn->prepare("UPDATE CLIENT SET photo_profil = :photoNum WHERE idUser = :idUser");
                $updatePhoto->execute([':photoNum' => $newPhotoNum, ':idUser' => $idUser]);
                
                $photoNum = $newPhotoNum;
                $currentPhoto = $availablePhotos[$photoNum];
                $msg = "Photo de profil mise à jour.";
                $msgType = 'photo';
            }
        } else {
            // Validation serveur : le code postal doit contenir exactement 5 chiffres (si fourni)
            $validationError = false;
            $postal = trim($_POST['CodePosteAdrClient'] ?? '');
            if ($postal !== '' && !preg_match('/^[0-9]{5}$/', $postal)) {
                $msg = "Le code postal doit contenir exactement 5 chiffres.";
                $msgType = 'error';
                $validationError = true;
            }

            // Validation serveur : le numéro de téléphone doit contenir au moins 10 chiffres (si fourni)
            $phone = trim($_POST['TelClient'] ?? '');
            if ($phone !== '' && !preg_match('/^[0-9]{10,}$/', $phone)) {
                $msg = "Le numéro de téléphone doit contenir au moins 10 chiffres.";
                $msgType = 'error';
                $validationError = true;
            }

            // Validation serveur : la date de naissance doit indiquer un âge d'au moins 18 ans (si fournie)
            $dateNaissanceInput = trim($_POST['DatenClient'] ?? '');
            $today = date('Y-m-d');
            $minDate = date('Y-m-d', strtotime('-18 years')); // date maximum sélectionnable pour avoir >= 18 ans
            if ($dateNaissanceInput !== '') {
                if (strtotime($dateNaissanceInput) > strtotime($today)) {
                    $msg = "La date de naissance ne peut pas être supérieure à la date d'aujourd'hui.";
                    $msgType = 'error';
                    $validationError = true;
                } elseif (strtotime($dateNaissanceInput) > strtotime($minDate)) {
                    $msg = "Vous devez avoir au moins 18 ans pour vous inscrire.";
                    $msgType = 'error';
                    $validationError = true;
                }
            }
            // Vérifier si un client existe déjà pour cet idUser
            $checkExist = $conn->prepare("SELECT idUser FROM CLIENT WHERE idUser = :idUser");
            $checkExist->execute([':idUser' => $idUser]);
            $exists = $checkExist->fetch(PDO::FETCH_ASSOC);

            if (!$validationError) {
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
                            VilleClient = :ville,
                            photo_profil = :photoNum
                        WHERE idUser = :idUser";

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
                    ':photoNum' => $photoNum,
                    ':idUser' => $idUser
                ]);

                    $msg = "Profil mis à jour avec succès.";
                    $msgType = 'success';
            } else {
                // INSERT (création du profil client si absent)
                $sql = "INSERT INTO CLIENT (idUser, CivilitéClient, NomClient, PrenomClient, TelClient, DatenClient, NumAdrClient, VoieAdrClient, CompAdrClient, CodePosteAdrClient, VilleClient, photo_profil)
                        VALUES (:idUser, :civilite, :nom, :prenom, :tel, :dateNaissance, :numAdr, :voieAdr, :compAdr, :cp, :ville, :photoNum)";

                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    ':idUser' => $idUser,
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
                    ':photoNum' => 0
                ]);

            $msg = "Profil créé avec succès.";
            $msgType = 'success';
            }

            // Recharger les données complètes du client depuis la BDD
            $refresh = $conn->prepare("SELECT * FROM CLIENT WHERE idUser = :idUser");
            $refresh->execute([':idUser' => $idUser]);
            $clientData = $refresh->fetch(PDO::FETCH_ASSOC);
        } // fin if validationError
        }

    } catch (PDOException $e) {
        $msg = "Erreur lors de l'enregistrement : " . htmlspecialchars($e->getMessage());
    }
}

// Construire les valeurs à afficher dans le formulaire : priorité aux données postées, sinon valeurs en base
$formValues = [
    'CiviliteClient' => $_POST['CiviliteClient'] ?? ($clientData['CivilitéClient'] ?? ''),
    'NomClient' => $_POST['NomClient'] ?? ($clientData['NomClient'] ?? ''),
    'PrenomClient' => $_POST['PrenomClient'] ?? ($clientData['PrenomClient'] ?? ''),
    'DatenClient' => $_POST['DatenClient'] ?? ($clientData['DatenClient'] ?? ''),
    'TelClient' => $_POST['TelClient'] ?? ($clientData['TelClient'] ?? ''),
    'NumAdrClient' => $_POST['NumAdrClient'] ?? ($clientData['NumAdrClient'] ?? ''),
    'VoieAdrClient' => $_POST['VoieAdrClient'] ?? ($clientData['VoieAdrClient'] ?? ''),
    'CompAdrClient' => $_POST['CompAdrClient'] ?? ($clientData['CompAdrClient'] ?? ''),
    'CodePosteAdrClient' => $_POST['CodePosteAdrClient'] ?? ($clientData['CodePosteAdrClient'] ?? ''),
    'VilleClient' => $_POST['VilleClient'] ?? ($clientData['VilleClient'] ?? ''),
];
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
    <link rel="stylesheet" href="CSS/Profil.css?v=20251210">
</head>
<body>
<?php include 'include/header.php'; ?>

<div class="profil-container">
    <h2>Modifiez votre profil</h2><br>

    <div class="profil-wrapper">
        <!-- FORMULAIRE À GAUCHE -->
        <form method="POST" class="profil-form">
            <input type="hidden" name="idUser" value="<?php echo htmlspecialchars($idUser); ?>">

            <div class="form-grid">
                <!-- COLONNE 1 : Informations personnelles -->
                <div class="form-column">
                    <div class="form-group">
                        <label for="civilite">Civilité</label>
                        <input type="text" id="civilite" name="CiviliteClient" placeholder="Monsieur / Madame"
                            value="<?php echo htmlspecialchars($formValues['CiviliteClient'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="nom">Nom</label>
                        <input type="text" id="nom" name="NomClient" required
                            value="<?php echo htmlspecialchars($formValues['NomClient'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="prenom">Prénom</label>
                        <input type="text" id="prenom" name="PrenomClient" required
                            value="<?php echo htmlspecialchars($formValues['PrenomClient'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="dateNaissance">Date de naissance</label>
                        <input type="date" id="dateNaissance" name="DatenClient"
                            value="<?php echo htmlspecialchars($formValues['DatenClient'] ?? ''); ?>" max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>">
                    </div>

                    <div class="form-group">
                        <label for="tel">Téléphone</label>
                        <input type="text" id="tel" name="TelClient"
                            value="<?php echo htmlspecialchars($formValues['TelClient'] ?? ''); ?>">
                    </div>
                </div>

                <!-- COLONNE 2 : Adresse -->
                <div class="form-column">
                    <div class="form-group">
                        <label for="numAdr">Numéro d'adresse</label>
                        <input type="number" id="numAdr" name="NumAdrClient"
                            value="<?php echo htmlspecialchars($formValues['NumAdrClient'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="voieAdr">Voie</label>
                        <input type="text" id="voieAdr" name="VoieAdrClient"
                            value="<?php echo htmlspecialchars($formValues['VoieAdrClient'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="compAdr">Complément d'adresse</label>
                        <input type="text" id="compAdr" name="CompAdrClient"
                            value="<?php echo htmlspecialchars($formValues['CompAdrClient'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="cp">Code postal</label>
                        <input type="text" id="cp" name="CodePosteAdrClient"
                            value="<?php echo htmlspecialchars($formValues['CodePosteAdrClient'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="ville">Ville</label>
                        <input type="text" id="ville" name="VilleClient"
                            value="<?php echo htmlspecialchars($formValues['VilleClient'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-submit">Enregistrer</button>
            <?php if (!empty($msg) && ($msgType ?? '') === 'success') : ?>
                <p style='color:green;text-align:center;margin-top:8px;'><?= htmlspecialchars($msg) ?></p>
            <?php elseif (!empty($msg) && ($msgType ?? '') === 'error') : ?>
                <p style='color:red;text-align:center;margin-top:8px;'><?= htmlspecialchars($msg) ?></p>
            <?php endif; ?>
        </form>

        <!-- PHOTO DE PROFIL À DROITE -->
        <div class="profil-photo-section">
            <img src="<?= htmlspecialchars($currentPhoto) ?>" alt="Photo de profil" class="profil-photo">
            <button type="button" id="btn-change-photo" class="btn-change-photo">Changer ma photo de profil</button>
            <?php if (!empty($msg) && strpos($msg, "Photo") !== false) : ?><p class="flash-success"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
            
            <form id="photo-picker" method="post" style="display:none;">
                <div class="photo-grid">
                    <?php foreach ($availablePhotos as $index => $path): 
                        $isCurrent = ($index === $photoNum); 
                    ?>
                        <label class="photo-choice <?= $isCurrent ? 'active' : '' ?>">
                            <input type="radio" name="profile_picture" value="<?= $index ?>" <?= $isCurrent ? 'checked' : '' ?> />
                            <img src="<?= htmlspecialchars($path) ?>" alt="Photo disponible <?= $index ?>">
                            <?php if ($isCurrent): ?><span class="check">✔</span><?php endif; ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <button type="submit" class="btn-submit">Enregistrer</button>
            </form>
        </div>
    </div>
</div>

<script>
const btn = document.getElementById('btn-change-photo');
const picker = document.getElementById('photo-picker');

if (btn && picker) {
    btn.addEventListener('click', () => {
        picker.style.display = picker.style.display === 'none' ? 'block' : 'none';
    });
}

document.querySelectorAll('#photo-picker input[type=radio]').forEach(input => {
    input.addEventListener('change', e => {
        document.querySelectorAll('.photo-choice').forEach(c => c.classList.remove('active'));
        e.target.closest('.photo-choice').classList.add('active');
    });
});
</script>

<!-- Dark mode script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    var stored = null;
    try { stored = localStorage.getItem('darkMode'); } catch (e) { stored = null; }
    var isDark = stored === 'true';
    document.body.classList.toggle('dark', isDark);
});
</script>

<?php include 'include/footer.php'; ?>

<!-- l'unique solution en vrai... -->
<link rel="stylesheet" href="CSS/Footer_Bas.css">

</body>
</html>