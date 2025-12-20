<?php
session_start();
?>

<!-- partie contenu principal -->
<main role="main" class="col-md-9 ms-sm-auto col-lg-10 px-4">

<?php
    $accueilDef = "";
    
    if (isset($_GET['msgErreur']) ) {
        echo "<br> </br>";
        echo "<center><h2>".htmlentities($_GET['msgErreur'])."</h2></center>" ; }
    else { 
        echo "<h2> <center>";
        echo $accueilDef;
        echo "</center> </h2>";
    }
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Arcania</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <!-- CSS de cette page -->
    <link rel="stylesheet" href="CSS/formulaire.css">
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
                    <button class="tab-btn active" id="btn-connexion">Connexion</button>
                    <button class="tab-btn" id="btn-inscription">Inscription</button>
                </div>

                <!-- Login Form -->
                <form class="signin-form" method="POST" action="TraitConnexion.php">
                    <div class="form-group">
                        <label for="login">Identifiant</label>
                        <input type="text" id="login" name="login" placeholder="Identifiant" value="sae@gmail.com" required>
                    </div>

                    <div class="form-group">
                        <label for="password">Mot de passe</label>
                        <div class="password-wrapper">
                            <input type="password" id="password" name="password" placeholder="Mot de passe" value="SAE123sae" required>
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
                            <input type="checkbox" id="remember" name="SeSouvenir">
                            <label for="remember">Se souvenir de moi</label>
                        </div>
                    </div>

                    <button type="submit" name="Envoi" class="btn-submit">Se connecter</button>
                </form>

                <!-- Register Form -->
                <form class="register-form" method="POST" action="TraitCreation.php" style="display: none;">
                    <div class="form-group">
                        <label for="reg-fullname">Nom</label>
                        <input type="text" id="reg-fullname" name="reg-fullname" placeholder="Votre nom" required>
                    </div>

                    <div class="form-group">
                        <label for="reg-username">Prenom</label>
                        <input type="text" id="reg-username" name="reg-username" placeholder="Votre prenom" required>
                    </div>

                    <div class="form-group">
                        <label for="reg-email">Adresse email</label>
                        <input type="text" id="reg-email" name="reg-email" placeholder="Adresse email" required>
                    </div>
                    

                       <div class="form-group">
                                  <label for="reg-password">Mot de passe</label>
                                  <div class="password-wrapper">
                                      <input type="password" 
                                             id="reg-password" 
                                             name="reg-password" 
                                             placeholder="mot de passe" 
                                             required
                                             pattern="^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$"
                                             title="Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule et un chiffre.">
                                      <button type="button" class="toggle-password">
                                          <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                          </svg>
                                      </button>
                                  </div>
                              </div>


                    <div class="form-group">
                        <label for="reg-confirm">Confirmer le mot de passe</label>
                        <div class="password-wrapper">
                            <input type="password" id="reg-confirm" name="reg-confirm" placeholder="mot de passe" required>
                            <button type="button" class="toggle-password">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">Créer un compte</button>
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

    <!-- Script pour basculer entre Connexion et Inscription -->
    <script>
        const btnConnexion = document.getElementById('btn-connexion');
        const btnInscription = document.getElementById('btn-inscription');
        const formConnexion = document.querySelector('.signin-form');
        const formInscription = document.querySelector('.register-form');

        btnConnexion.addEventListener('click', () => {
            btnConnexion.classList.add('active');
            btnInscription.classList.remove('active');
            formConnexion.style.display = 'block';
            formInscription.style.display = 'none';
        });

        btnInscription.addEventListener('click', () => {
            btnInscription.classList.add('active');
            btnConnexion.classList.remove('active');
            formInscription.style.display = 'block';
            formConnexion.style.display = 'none';
        });
    </script>
    
    <!-- Script pour afficher/masquer le mot de passe -->
    <script>
        document.querySelectorAll('.toggle-password').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const input = btn.parentElement.querySelector('input');
                if (input.type === 'password') {
                    input.type = 'text';
                } else {
                    input.type = 'password';
                }
            });
        });
    </script>
</body>

</html>
