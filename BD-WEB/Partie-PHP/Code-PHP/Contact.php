<?php 
session_start();

// Rediriger les administrateurs vers la connexion
if (isset($_SESSION['acces']) && $_SESSION['acces'] === 'oui' && isset($_SESSION['role']) && $_SESSION['role'] === 'administrateur') {
    header("Location: FormConnexion.php?msgErreur=" . urlencode("Accès refusé. Veuillez vous connecter en tant qu'acheteur."));
    exit();
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcania - Contact</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <!-- CSS général -->
	<link rel="stylesheet" href="CSS/general.css">
	
	<!-- CSS pour le header -->
	<link rel="stylesheet" href="CSS/header.css">

    <!-- CSS de cette page -->
	<link rel="stylesheet" href="CSS/contact.css">

</head>
<body>
<?php include 'include/header.php'; ?>

    <!-- Contact Page -->
    <div class="contact-container">
        <h1 class="page-title">Contactez-nous</h1>

        <div class="contact-grid">
            <!-- Left Column - Contact Info -->
            <div class="info-section">
                <!-- Contact Details Card -->
                <div class="info-card">
                    <h2>Nos coordonnées</h2>

                    <div class="contact-item">
                        <svg class="contact-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        <div class="contact-details">
                            <p class="contact-label">Email</p>
                            <p class="contact-value">
                                <a href="mailto:contact@arcania.fr">contact@arcania.fr</a>
                            </p>
                        </div>
                    </div>

                    <div class="contact-item">
                        <svg class="contact-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                        </svg>
                        <div class="contact-details">
                            <p class="contact-label">Téléphone</p>
                            <p class="contact-value">
                                <a href="tel:+33123456789">+33 1 23 45 67 89</a>
                            </p>
                        </div>
                    </div>

                    <div class="contact-item">
                        <svg class="contact-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <div class="contact-details">
                            <p class="contact-label">Adresse</p>
                            <p class="contact-value">
                                1 Rue des Cristaux<br>
                                31000 Toulouse, France
                            </p>
                        </div>
                    </div>

                    <div class="contact-item">
                        <svg class="contact-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <div class="contact-details">
                            <p class="contact-label">Horaires d'ouverture</p>
                            <p class="contact-value">
                                Lundi - Vendredi: 9h - 18h<br>
                                Samedi: 10h - 17h<br>
                                Dimanche: Fermé
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Help Banner -->
                <div class="help-banner">
                    <h3>Besoin d'aide ?</h3>
                    <p>
                        Notre équipe d'experts est à votre disposition pour répondre à toutes vos questions sur nos produits.
                    </p>
                    <p>
                        N'hésitez pas à nous contacter par email ou par téléphone.
                    </p>
                </div>
            </div>

            <!-- Right Column - Contact Form -->
            <div class="form-card">
                <h2>Envoyez-nous un message</h2>

                <form>
                    <div class="form-group">
                        <label for="name">Nom complet</label>
                        <input type="text" id="name" name="name" placeholder="Votre nom" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" placeholder="votre@email.fr" required>
                    </div>

                    <div class="form-group">
                        <label for="subject">Sujet</label>
                        <input type="text" id="subject" name="subject" placeholder="Objet de votre message" required>
                    </div>

                    <div class="form-group">
                        <label for="message">Message</label>
                        <textarea id="message" name="message" placeholder="Votre message..." required></textarea>
                    </div>

                    <button type="submit" class="btn-submit">Envoyer le message</button>
                </form>
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="CSS/footer.css">
    </br>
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