<!-- partie contenu principal -->
<main role="main" class="col-md-9 ms-sm-auto col-lg-10 px-4">
	
<?php

	$accueilDef = "";
	
	if (isset($_GET['msgErreur']) ) {
		echo "<br> </br>";
		echo "<center><h2>".htmlentities($_GET['msgErreur'])."</h2></center>" ; }
	else { 
		echo "<br> </br>";
		echo "<h2> <center>";
		echo $accueilDef;
		echo "<br>"; 
		echo "</br>";
		echo "</center> </h2>";
	}

?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Arcania</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .login-container {
            width: 100%;
            max-width: 28rem;
        }

        .login-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }

        /* Header */
        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 2rem;
            text-align: center;
            color: white;
        }
		
		.logo {
            height: 8rem;
            font-size: 1.5rem;
            font-weight: 600;
            color: #87CEEB;
        }
		
		.logo img {
            height: 2em;
			width: auto;
        }

        .login-header h1 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }

        .login-header p {
            opacity: 0.9;
            font-size: 0.875rem;
        }

        /* Form */
        .login-form {
            padding: 2rem;
        }

        .form-tabs {
            display: flex;
            gap: 0;
            margin-bottom: 2rem;
            border-bottom: 2px solid #e5e7eb;
        }

        .tab-btn {
            flex: 1;
            background: none;
            border: none;
            padding: 0.75rem 1rem;
            font-size: 1rem;
            font-weight: 500;
            color: #6b7280;
            cursor: pointer;
            transition: all 0.3s;
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
            font-family: 'Montserrat', sans-serif;
        }

        .tab-btn.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
            color: #374151;
        }

        .form-group input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 0.5rem;
            font-size: 1rem;
            outline: none;
            transition: all 0.3s;
            font-family: 'Montserrat', sans-serif;
        }

        .form-group input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .password-wrapper {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #6b7280;
            cursor: pointer;
            padding: 0.25rem;
        }

        .toggle-password:hover {
            color: #374151;
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .remember-me input {
            width: 1rem;
            height: 1rem;
            cursor: pointer;
        }

        .remember-me label {
            cursor: pointer;
            color: #4b5563;
        }

        .forgot-password {
            color: #667eea;
            text-decoration: none;
            transition: color 0.3s;
        }

        .forgot-password:hover {
            color: #5568d3;
        }

        .btn-submit {
            width: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.875rem 1.5rem;
            border: none;
            border-radius: 0.5rem;
            font-weight: 500;
            font-size: 1rem;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            font-family: 'Montserrat', sans-serif;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        /* Divider */
        .divider {
            display: flex;
            align-items: center;
            margin: 1.5rem 0;
            color: #6b7280;
            font-size: 0.875rem;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e5e7eb;
        }

        .divider span {
            padding: 0 1rem;
        }

        /* Social Login */
        .social-login {
            display: flex;
            gap: 1rem;
        }

        .social-btn {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem;
            border: 2px solid #e5e7eb;
            border-radius: 0.5rem;
            background: white;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            color: #374151;
            font-weight: 500;
        }

        .social-btn:hover {
            border-color: #667eea;
            background: #f9fafb;
        }

        .social-icon {
            width: 1.25rem;
            height: 1.25rem;
        }

        /* Footer */
        .login-footer {
            padding: 1.5rem 2rem;
            background: #f9fafb;
            text-align: center;
            font-size: 0.875rem;
            color: #6b7280;
        }

        .login-footer a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .login-footer a:hover {
            color: #5568d3;
        }

        /* Register Form (hidden by default) */
        .register-form {
            display: none;
        }

        /* Responsive */
        @media (max-width: 640px) {
            .login-header {
                padding: 1.5rem;
            }

            .login-header h1 {
                font-size: 1.25rem;
            }

            .login-form {
                padding: 1.5rem;
            }

            .social-login {
                flex-direction: column;
            }
        }

        /* SVG Icons */
        svg {
            width: 1.25rem;
            height: 1.25rem;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <!-- Header -->
            <div class="login-header">
                <img src="images/Arcania.png" alt="Logo Arcania" class="logo">
                <h1>Bienvenue</h1>
                <p>Connectez-vous pour accéder à votre compte</p>
            </div>

            <!-- Form -->
            <div class="login-form">
                <!-- Tabs -->
                <div class="form-tabs">
                    <button class="tab-btn active">Connexion</button>
                    <button class="tab-btn">Inscription</button>
                </div>

                <!-- Login Form -->
                <form class="signin-form">
                    <div class="form-group">
                        <label for="id">Identifiant</label>
                        <input type="id" id="email" name="id" placeholder="identifiant" required>
                    </div>

                    <div class="form-group">
                        <label for="password">Mot de passe</label>
                        <div class="password-wrapper">
                            <input type="password" id="password" name="password" placeholder="mot de passe" required>
                            <button type="button" class="toggle-password">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-options">
                        <div class="remember-me">
                            <input type="checkbox" id="remember" name="remember">
                            <label for="remember">Se souvenir de moi</label>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">Se connecter</button>
                </form>

                <!-- Register Form (hidden) -->
                <form class="register-form" style="display: none;">
                    <div class="form-group">
                        <label for="reg-name">Nom complet</label>
                        <input type="text" id="reg-name" name="name" placeholder="Votre nom" required>
                    </div>

                    <div class="form-group">
                        <label for="reg-email">Identifiant</label>
                        <input type="e" id="reg-email" name="email" placeholder="identifiant" required>
                    </div>

                    <div class="form-group">
                        <label for="reg-password">Mot de passe</label>
                        <div class="password-wrapper">
                            <input type="password" id="reg-password" name="password" placeholder="mot de passe" required>
                            <button type="button" class="toggle-password">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="reg-confirm">Confirmer le mot de passe</label>
                        <div class="password-wrapper">
                            <input type="password" id="reg-confirm" name="confirm" placeholder="mot de passe" required>
                            <button type="button" class="toggle-password">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Footer -->
            <div class="login-footer">
                <p style="margin-top: 0.5rem;">
                    <a href="index.php">← Retour à l'accueil</a>
                </p>
            </div>
        </div>
    </div>
</body>

<br>
<a href="Compte.php">chemin rapide vers compte

</html>