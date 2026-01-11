<?php
session_start();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcania - Mentions Légales</title>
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
        <h1>Mentions Légales</h1>
        
        <h2>1. Éditeur du site</h2>
        <div class="info-box">
            <p><strong>Raison sociale :</strong> Arcania SARL</p>
            <p><strong>Capital social :</strong> 50 000 €</p>
            <p><strong>Numéro SIRET :</strong> 123 456 789 00012</p>
            <p><strong>Code APE :</strong> 4791B (Vente à distance sur catalogue spécialisé)</p>
            <p><strong>Numéro TVA intracommunautaire :</strong> FR12123456789</p>
            <p><strong>Adresse du siège social :</strong> 1 Rue des Cristaux, 31000 Toulouse, France</p>
            <p><strong>Email :</strong> contact@arcania-shop.fr</p>
        </div>
        
        <h2>2. Hébergement</h2>
        <p>Le site est hébergé par :</p>
        <div class="info-box">
            <p><strong>Hébergeur :</strong> IUT Blagnac</p>
            <p><strong>Adresse :</strong> 1 place Georges Brassens - 31700 Blagnac - France</p>
            <p><strong>Téléphone :</strong> 1007</p>
            <p><strong>Site web :</strong> <a href="https://www.iut-blagnac.fr/fr/" target="_blank" rel="noopener">www.iut-blagnac.fr</a></p>
        </div>
        
        <h2>3. Responsable de publication</h2>
        <p><strong>Directeur de publication :</strong> Hélène Lelardeux, Gérante</p>
        <p><strong>Responsable éditorial :</strong> Martin Guibert, Directeur Marketing</p>
        <p><strong>Webmaster :</strong> Jinhai-Andrei Feng, Développeur Web</p>
        
        <h2>4. Protection des données personnelles</h2>
        <p>Conformément au Règlement Général sur la Protection des Données (RGPD) et à la loi Informatique et Libertés, vous disposez de droits sur vos données personnelles.</p>
        
        <p><strong>Responsable du traitement :</strong> Arcania SARL</p>
        <p><strong>Délégué à la protection des données :</strong> Alexis Piquepé (dpo@arcania-shop.fr)</p>
        
        <p><strong>Vos droits :</strong></p>
        <ul style="margin-left: 30px; margin-bottom: 15px;">
            <li>Droit d'accès à vos données personnelles</li>
            <li>Droit de rectification des données inexactes</li>
            <li>Droit de suppression de vos données</li>
            <li>Droit d'opposition au traitement</li>
            <li>Droit à la portabilité de vos données</li>
            <li>Droit à la limitation du traitement</li>
        </ul>
        
        <p>Pour exercer vos droits ou pour toute question relative à la protection de vos données, contactez-nous à : <a href="mailto:dpo@arcania-shop.fr">dpo@arcania-shop.fr</a></p>
        
        <p>Consultez notre <a href="PolitiqueConfidentialite.php">Politique de confidentialité</a> pour plus de détails.</p>
        
        <h2>5. Propriété intellectuelle</h2>
        <p>L'ensemble du contenu de ce site (textes, images, graphismes, logos, vidéos, sons) est protégé par le droit d'auteur et appartient à Arcania SARL ou à ses partenaires. Toute reproduction, représentation, modification, publication, adaptation de tout ou partie des éléments du site, quel que soit le moyen ou le procédé utilisé, est interdite, sauf autorisation écrite préalable.</p>
        
        <p>Les marques "Arcania" et tous les logos figurant sur le site sont des marques déposées de Arcania SARL. Toute reproduction non autorisée de ces marques constitue une contrefaçon passible de sanctions pénales.</p>
        
        <h2>6. Cookies</h2>
        <p>Ce site utilise des cookies nécessaires à son bon fonctionnement et à la gestion des sessions utilisateurs. Nous utilisons également des cookies analytiques pour améliorer votre expérience de navigation. En naviguant sur ce site, vous acceptez leur utilisation conformément à notre politique de cookies.</p>
        
        <p>Vous pouvez désactiver les cookies dans les paramètres de votre navigateur, mais cela pourrait affecter le bon fonctionnement du site.</p>
        
        <h2>7. Limitation de responsabilité</h2>
        <p>Arcania SARL s'efforce d'assurer l'exactitude et la mise à jour des informations diffusées sur ce site, mais ne peut garantir l'absence d'erreurs, d'omissions ou de résultats obtenus par l'utilisation de ces informations.</p>
        
        <p>En aucun cas Arcania SARL ne pourra être tenue responsable de tout dommage direct ou indirect résultant de l'utilisation du site ou de l'impossibilité d'y accéder, y compris la perte de données ou de profits.</p>
        
        <p>Les informations et prix des produits sont donnés à titre indicatif et peuvent être modifiés à tout moment sans préavis.</p>
        
        <h2>8. Conditions d'utilisation</h2>
        <p>L'utilisation du site implique l'acceptation pleine et entière des conditions générales d'utilisation. Ces conditions d'utilisation sont susceptibles d'être modifiées ou complétées à tout moment.</p>
        
        <p>Les utilisateurs s'engagent à utiliser le site de manière loyale et à ne pas porter atteinte à l'ordre public et aux bonnes mœurs.</p>
        
        <h2>9. Droit applicable et juridiction</h2>
        <p>Les présentes mentions légales sont régies par le droit français. En cas de litige, et après recherche d'une solution amiable, les tribunaux de Toulouse seront seuls compétents.</p>
        
        <div class="footer-text">
            <p><strong>Dernière mise à jour :</strong> 06 Janvier 2026</p>
            <p><strong>Numéro de licence :</strong> L-2024-001-MAG (Licence fictive pour produits magiques)</p>
        </div>
    </div>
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