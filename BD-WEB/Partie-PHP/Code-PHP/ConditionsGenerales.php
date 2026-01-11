<?php
session_start();
$isModal = isset($_GET['modal']) && $_GET['modal'] === '1';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcania - Conditions Générales</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
	
	<!-- CSS pour le header -->
	<link rel="stylesheet" href="CSS/header.css">

    <!-- CSS pour le footer -->
    <link rel="stylesheet" href="CSS/footer.css">

    <!-- CSS de cette page -->
    <link rel="stylesheet" href="CSS/juridique.css">

</head>
<body>

<?php if (!$isModal) include 'include/header.php'; ?>

<main class="container">

    <h1>Conditions Générales d’Utilisation et de Vente</h1>

    <section>
        <h2>1. Objet</h2>
        <p>
            Les présentes Conditions Générales d’Utilisation et de Vente (ci-après « CG »)
            ont pour objet de définir les modalités d’accès, d’utilisation et de vente
            des produits proposés sur le site <strong>Arcania</strong>.
        </p>
        <p>
            Toute utilisation du site et toute commande impliquent l’acceptation sans réserve
            des présentes CG.
        </p>
    </section>

    <section>
        <h2>2. Identification de l’éditeur</h2>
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
        <h2>3. Accès au site</h2>
        <p>
            Le site est accessible à toute personne disposant d’un accès à Internet.
            L’accès et la création d’un compte sont strictement réservés aux personnes
            majeures (18 ans et plus).
        </p>
    </section>

    <section>
        <h2>4. Compte client</h2>
        <p>
            La création d’un compte client est obligatoire pour passer commande.
            Le client peut modifier ses informations depuis son espace personnel.
        </p>
        <p>
            En cas d’inactivité prolongée, le compte pourra être supprimé automatiquement
            conformément à la politique de conservation des données.
        </p>
    </section>

    <section>
        <h2>5. Produits</h2>
        <p>
            Arcania propose la vente de produits physiques liés à un univers fantasy.
            Les caractéristiques essentielles des produits sont présentées sur le site.
        </p>
    </section>

    <section>
        <h2>6. Commandes</h2>
        <p>
            Toute commande passée sur le site constitue un engagement ferme du client.
            Une confirmation de commande est envoyée par email.
        </p>
    </section>

    <section>
        <h2>7. Prix et paiement</h2>
        <p>
            Les prix sont indiqués en euros toutes taxes comprises (TTC).
            Les moyens de paiement acceptés sont la carte bancaire, PayPal et le virement bancaire.
        </p>
        <p>
            Les paiements sont effectués en une seule fois. Les données bancaires ne sont
            pas conservées par Arcania ; seul un token peut être enregistré avec le consentement
            explicite du client.
        </p>
    </section>

    <section>
        <h2>8. Livraison</h2>
        <p>
            Les produits sont livrés à domicile ou en point relais, en France et à l’international.
            Les délais de livraison sont indiqués à titre purement indicatif.
        </p>
    </section>

    <section>
        <h2>9. Droit de rétractation et retours</h2>
        <p>
            Conformément à la loi, le client dispose d’un délai de 14 jours pour exercer son droit
            de rétractation. Les frais de retour sont pris en charge par Arcania.
        </p>
        <p>
            Le remboursement pourra être total ou partiel selon l’état du produit retourné.
        </p>
    </section>

    <section>
        <h2>10. Responsabilité</h2>
        <p>
            La responsabilité d’Arcania est limitée au montant de la commande concernée.
            Arcania ne saurait être tenue responsable des dommages indirects.
        </p>
    </section>

    <section>
        <h2>11. Données personnelles</h2>
        <p>
            Les données personnelles sont traitées conformément au RGPD.
            Le client dispose des droits d’accès, de rectification, de suppression et d’opposition.
        </p>
    </section>

    <section>
        <h2>12. Médiation et litiges</h2>
        <p>
            En cas de litige, une solution amiable sera recherchée avant toute action judiciaire.
            À défaut, les tribunaux français seront seuls compétents.
        </p>
    </section>

    <section>
        <h2>13. Droit applicable</h2>
        <p>
            Les présentes conditions générales sont soumises au droit français.
        </p>
    </section>

    <div class="footer-text">
        <p><strong>Dernière mise à jour :</strong> 06 Janvier 2026</p>
        <p><strong>Numéro de licence :</strong> L-2024-001-MAG (Licence fictive pour produits magiques)</p>
    </div>

</main>

<?php if (!$isModal) include 'include/footer.php'; ?>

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
