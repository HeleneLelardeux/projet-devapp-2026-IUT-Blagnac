<?php
session_start();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcania - Gestion des Cookies</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <!-- CSS pour le header -->
    <link rel="stylesheet" href="CSS/header.css">

    <!-- CSS pour le footer -->
    <link rel="stylesheet" href="CSS/footer.css">

    <!-- CSS de cette page -->
    <link rel="stylesheet" href="CSS/juridique.css">

</head>

<body>
<?php include 'include/header.php'; ?>

<div class="container">
    <h1>Politique de gestion des cookies chez Arcania</h1>

    <!-- Bouton pour ouvrir le popup -->
    <div class="info-box">

        <!-- Image cookies qui s'affiche maintenant (plus rip) -->
        <?php 
        $image = "images/cookieJoli.jpg"; 
        $imagePath = __DIR__ . "/" . $image;
        if (file_exists($imagePath)) {
            echo '<img src="' . htmlspecialchars($image) . '" alt="Logo Arcania" class="img-responsive">';
        } else {
            echo '<p>Image non trouvée : ' . htmlspecialchars($image) . '</p>';
        }
        ?>
        </br>
        <button id="cookieSettingsBtn" class="btn-popup">Gérer mes cookies</button>
    </div>

    <!-- Modal popup -->
    <div id="cookieModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Paramètre des cookies et technologies similaires</h2>
            <p>Avec nos partenaires, nous utilisons des cookies et collectons des données pour améliorer votre expérience sur notre site. Vous pouvez choisir ici quelles catégories vous autorisez.</p>

            <!-- Formulaire de préférences -->
            <form id="cookiePreferencesForm">
                <h3>Gérer vos préférences</h3>
                <p>Vous pouvez activer ou désactiver certaines catégories de cookies. Les cookies nécessaires sont requis.</p>

                <label><input type="checkbox" name="necessary" disabled checked> Cookies nécessaires (Requis)</label><br>
                <label><input type="checkbox" name="ads"> Publicités personnalisées</label><br>
                <label><input type="checkbox" name="analytics"> Mesure d'audience et de performance</label><br>
                <label><input type="checkbox" name="personalization"> Personnalisation du contenu</label>

                <div class="modal-actions" style="margin-top:16px; display:flex; gap:8px; flex-wrap:wrap;">
                    <button type="button" id="acceptAllBtn" class="btn-popup">Tout accepter</button>
                    <button type="button" id="rejectAllBtn" class="btn-popup">Tout refuser</button>
                    <button type="button" id="savePreferencesBtn" class="btn-popup">Enregistrer</button>
                </div>
            </form>
            <p>À propos du stockage de vos choix : Gestion de la confidentialité par Arcania</p>
        </div>
    </div>

    <div class="info-box">
        <h2>1. C'est quoi un cookie ?</h2>
        <p>Un cookie est un outil qui nous aide à mieux comprendre votre utilisation de notre site afin d'améliorer l'expérience proposée.</p>
    </div>

    <div class="info-box">
        <h2>2. Les cookies nécessaires</h2>
        <p>Ces cookies sont indispensables pour le fonctionnement du site et ne peuvent pas être désactivés. Ils concernent notamment la gestion de session, le panier et la mode clair/obscur.</p>
    </div>

    <div class="info-box">
        <h2>3. Cookies liés au paiement</h2>
        <p>Pour faciliter le processus de paiement sécurisé, nous utilisons des cookies temporaires. Aucune donnée bancaire n'est stockée dans ces cookies.</p>
    </div>

    <div class="info-box">
        <h2>4. Tableau des cookies utilisés sur Arcania</h2>
        <table>
            <thead>
                <tr>
                    <th>Tag / Solution</th>
                    <th>Objectif</th>
                    <th>Nom du cookie</th>
                    <th>Durée de vie</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>ArcaniaSession</td>
                    <td>Gestion de session utilisateur (connexion, panier)</td>
                    <td>AR_SESSION</td>
                    <td>Session</td>
                </tr>
                <tr>
                    <td>ArcaniaDark</td>
                    <td>Sauvegarde du choix d'affichage</td>
                    <td>AR_STYLE</td>
                    <td>1 an</td>
                </tr>
                <tr>
                    <td>Paiement sécurisé</td>
                    <td>Faciliter le processus de paiement (cookies temporaires, aucune donnée bancaire stockée)</td>
                    <td>PAY_TMP_SESSION</td>
                    <td>Session</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="info-box">
        <h2>5. Gestion des cookies</h2>
        <p>Vous pouvez désactiver les cookies dans les paramètres de votre navigateur, mais cela pourrait affecter le bon fonctionnement du site.</p>
    </div>

    <div class="info-box">
        <h2>6. Sécurité et protection des données</h2>
        <p>Arcania respecte la confidentialité de vos données et ne stocke jamais d'informations bancaires sensibles dans les cookies. Tous les paiements sont sécurisés via notre passerelle conforme aux normes PCI DSS.</p>
    </div>

</div>
<script src="JS/GestionCookies.js"></script>
<?php include 'include/footer.php'; ?>

    <!-- Script du mode sombre -->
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
