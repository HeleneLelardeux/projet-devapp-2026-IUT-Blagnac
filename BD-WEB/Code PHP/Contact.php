<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - Arcania</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background-color: #f3f4f6;
            color: #1f2937;
        }

        /* Header */
        header {
            background: white;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .header-container {
            max-width: 80rem;
            margin: 0 auto;
            padding: 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
            flex-wrap: wrap;
        }

        .logo {
            height: 3rem;
            font-size: 1.5rem;
            font-weight: 600;
            color: #87CEEB;
            text-decoration: none;
        }

        nav {
            display: flex;
            gap: 2rem;
        }

        nav a {
            color: #4b5563;
            text-decoration: none;
            transition: color 0.3s;
        }

        nav a:hover {
            color: #87CEEB;
        }

        .search-bar {
            flex: 1;
            max-width: 50rem;
        }

        .search-bar input {
            width: 100%;
            background: #f3f4f6;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 0.5rem;
            outline: none;
        }

        .header-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .btn-cart {
			display: inline-flex;
			align-items: center; 
			gap: 0.5rem;
            background: #e5e7eb;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            text-decoration: none;
            color: #1f2937;
            transition: background 0.3s;
        }

		.btn-cart .icon-cart {
			width: 1.2rem;
			height: 1.2rem;
		}

        .btn-cart:hover {
            background: #d1d5db;
        }

        .user-avatar {
            width: 2.5rem;
            height: 2.5rem;
            background: #FF8C42;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 500;
        }

        /* Contact Page */
        .contact-container {
            max-width: 80rem;
            margin: 0 auto;
            padding: 3rem 1rem;
        }

        .page-title {
            font-size: 1.875rem;
            margin-bottom: 2rem;
        }

        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }

        /* Info Cards */
        .info-section {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .info-card {
            background: white;
            border-radius: 0.5rem;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .info-card h2 {
            font-size: 1.25rem;
            margin-bottom: 1.5rem;
        }

        .contact-item {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .contact-item:last-child {
            margin-bottom: 0;
        }

        .contact-icon {
            width: 1.5rem;
            height: 1.5rem;
            color: #2563eb;
            flex-shrink: 0;
            margin-top: 0.25rem;
        }

        .contact-details {
            flex: 1;
        }

        .contact-label {
            font-size: 0.875rem;
            color: #6b7280;
            margin-bottom: 0.25rem;
        }

        .contact-value {
            color: #1f2937;
        }

        .contact-value a {
            color: #2563eb;
            text-decoration: none;
            transition: color 0.3s;
        }

        .contact-value a:hover {
            color: #1d4ed8;
        }

        /* Help Banner */
        .help-banner {
            background: linear-gradient(135deg, #2563eb 0%, #7c3aed 100%);
            color: white;
            border-radius: 0.5rem;
            padding: 1.5rem;
        }

        .help-banner h3 {
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
        }

        .help-banner p {
            line-height: 1.6;
            margin-bottom: 0.5rem;
        }

        /* Contact Form */
        .form-card {
            background: white;
            border-radius: 0.5rem;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .form-card h2 {
            font-size: 1.25rem;
            margin-bottom: 1.5rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            background: #f3f4f6;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 0.5rem;
            outline: none;
            font-family: 'Montserrat', sans-serif;
            transition: box-shadow 0.3s;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            box-shadow: 0 0 0 2px #2563eb;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 150px;
        }

        .btn-submit {
            width: 100%;
            background: #87CEEB;
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 0.5rem;
            font-weight: 500;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.3s;
            font-family: 'Montserrat', sans-serif;
        }

        .btn-submit:hover {
            background: #77BFDB;
        }

        /* Responsive */
        @media (max-width: 768px) {
            nav {
                display: none;
            }

            .search-bar {
                order: 1;
                width: 100%;
                max-width: 100%;
            }

            .contact-grid {
                grid-template-columns: 1fr;
            }

            .page-title {
                font-size: 1.5rem;
            }
        }

        /* SVG Icons */
        svg {
            width: 1.5rem;
            height: 1.5rem;
        }
    </style>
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
                                123 Rue des Cristaux<br>
                                75001 Paris, France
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
</body>

<link rel="stylesheet" href="CSS/footer.css">
<?php include 'include/footer.php'; ?>

</html>