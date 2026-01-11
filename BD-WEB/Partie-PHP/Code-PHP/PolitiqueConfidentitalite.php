<?php
session_start();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcania - Politique de confidentialité</title>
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

<main class="container">

    <h1>Politique de confidentialité</h1>

    <section>
        <h2>1. Responsable du traitement</h2>
        <p>
            Les données personnelles collectées sur le site <strong>Arcania</strong> sont traitées par :
        </p>
        <div class="info-box">
        <p>
            <strong>Arcania</strong><br>
            1 Rue des Cristaux<br>
            31000 Toulouse, France<br>
            Email : <a href="mailto:contact@arcania.fr">contact@arcania.fr</a>
        </p>
        </div>
    </section>

    <section>
        <h2>2. Données personnelles collectées</h2>
        <p>
            Dans le cadre de l’utilisation du site et des services proposés, Arcania collecte
            uniquement les données strictement nécessaires aux finalités poursuivies.
        </p>
        <div class="info-box">
            <ul>
                <li>Données d’identification : nom, prénom, genre, date de naissance</li>
                <li>Données de contact : adresse postale, adresse e-mail, numéro de téléphone</li>
                <li>Données de compte : identifiants de connexion, mot de passe (haché)</li>
                <li>Données de commande et de facturation</li>
                <li>Données de paiement : token bancaire, 4 derniers chiffres de la carte</li>
            </ul>
        </div>
    </section>

    <section>
        <h2>3. Finalités du traitement</h2>
        <p>
            Les données personnelles sont collectées et traitées afin de :
        </p>
        <div class="info-box">
            <ul>
                <li>Créer et gérer les comptes clients</li>
                <li>Traiter les commandes et assurer la livraison des produits</li>
                <li>Gérer le paiement et la facturation</li>
                <li>Assurer le service client et la communication avec les utilisateurs</li>
                <li>Respecter les obligations légales et comptables</li>
            </ul>
        </div>
    </section>

    <section>
        <h2>4. Base légale du traitement</h2>
        <p>
            Les traitements de données reposent principalement sur :
        </p>
            <ul>
                <li>l’exécution d’un contrat (vente de produits en ligne),</li>
                <li>le respect d’obligations légales,</li>
                <li>le consentement de l’utilisateur lorsque celui-ci est requis.</li>
            </ul>
    </section>

    <section>
        <h2>5. Destinataires des données</h2>
        <p>
            Les données personnelles sont accessibles uniquement aux personnes habilitées
            au sein d’Arcania et aux prestataires techniques nécessaires au fonctionnement
            du site (hébergement, paiement, livraison).
        </p>
    </section>

    <section>
        <h2>6. Durées de conservation</h2>
        <p>
            Les données sont conservées pour des durées limitées et proportionnées :
        </p>
        <div class="info-box">
        <ul>
            <li>Données de compte client : durée du compte + 3 ans d’inactivité</li>
            <li>Données de commande et de facturation : 10 ans (obligations légales)</li>
            <li>Données de paiement (token) : 1 an ou jusqu’au retrait du consentement</li>
            <li>Données issues du service client : durée nécessaire au traitement de la demande</li>
        </ul>
        </div>
    </section>

    <section>
        <h2>7. Sécurité des données</h2>
        <p>
            Arcania met en œuvre des mesures techniques et organisationnelles appropriées afin
            de garantir la sécurité et la confidentialité des données personnelles, notamment :
        </p>
        <ul>
            <li>chiffrement des communications (HTTPS),</li>
            <li>hachage des mots de passe,</li>
            <li>contrôle des accès et des droits utilisateurs,</li>
            <li>sauvegardes régulières des données.</li>
        </ul>
    </section>

    <section>
        <h2>8. Droits des personnes concernées</h2>
        <p>
            Conformément au RGPD, chaque utilisateur dispose des droits suivants :
        </p>
        <ul>
            <li>droit d’accès,</li>
            <li>droit de rectification,</li>
            <li>droit de suppression,</li>
            <li>droit d’opposition,</li>
            <li>droit à la portabilité des données.</li>
        </ul>
        <p>
            Ces droits peuvent être exercés à tout moment via l’espace client ou en
            contactant Arcania à l’adresse suivante : <a href="mailto:contact@arcania.fr">contact@arcania.fr</a>
        </p>
    </section>

    <section>
        <h2>9. Cookies</h2>
        <p>
            Le site Arcania utilise uniquement des cookies strictement nécessaires
            au fonctionnement du site et à la gestion des comptes utilisateurs.
        </p>
    </section>

    <section>
        <h2>10. Modification de la politique</h2>
        <p>
            Arcania se réserve le droit de modifier la présente politique de confidentialité
            à tout moment. La version applicable est celle en vigueur à la date de navigation.
        </p>
    </section>

    <div class="footer-text">
        <p><strong>Dernière mise à jour :</strong> 06 Janvier 2026</p>
        <p><strong>Numéro de licence :</strong> L-2024-001-MAG (Licence fictive pour produits magiques)</p>
    </div>
</main>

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
