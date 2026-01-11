<?php
session_start();
// Récupérer les données du formulaire depuis la session si présentes
$formData = isset($_SESSION['form_data']) ? $_SESSION['form_data'] : [];
$formError = isset($_SESSION['form_error']) ? $_SESSION['form_error'] : '';
// Nettoyer la session après récupération
unset($_SESSION['form_data']);
unset($_SESSION['form_error']);
?>

<!-- partie contenu principal -->
<main role="main" class="col-md-9 ms-sm-auto col-lg-10 px-4">

<?php
    if (isset($_GET['msgErreur']) ) {
        echo "<h2>".htmlentities($_GET['msgErreur'])."</h2>";
    }
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arcania - Connexion</title>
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
                    <input type="hidden" name="redirect" value="<?php echo isset($_GET['redirect']) ? htmlspecialchars($_GET['redirect']) : ''; ?>">
                    <div class="form-group">
                        <label for="login">Email</label>
                        <input type="email" id="login" name="login" placeholder="Email" value="sae@gmail.com" required>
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
                                        <input type="text" id="reg-fullname" name="reg-fullname" placeholder="Votre nom" required maxlength="50" pattern="^.{1,50}$" title="Le nom ne doit pas dépasser 50 caractères." value="<?php echo isset($formData['reg-fullname']) ? htmlspecialchars($formData['reg-fullname']) : ''; ?>">
                                        <small class="input-hint" id="hint-reg-fullname" aria-live="polite"></small>
                    </div>

                    <div class="form-group">
                        <label for="reg-username">Prenom</label>
                        <input type="text" id="reg-username" name="reg-username" placeholder="Votre prenom" required maxlength="50" pattern="^.{1,50}$" title="Le prénom ne doit pas dépasser 50 caractères." value="<?php echo isset($formData['reg-username']) ? htmlspecialchars($formData['reg-username']) : ''; ?>">
                        <small class="input-hint" id="hint-reg-username" aria-live="polite"></small>
                    </div>

                    <div class="form-group">
                        <label for="reg-email">Adresse email</label>
                        <input type="email" id="reg-email" name="reg-email" placeholder="Adresse email" required pattern="^[^@\s]+@[^@\s]+\.[^@\s]+$" title="L'adresse email doit contenir un '@' et un '.'." value="<?php echo isset($formData['reg-email']) ? htmlspecialchars($formData['reg-email']) : ''; ?>">
                        <small class="input-hint" id="hint-reg-email" aria-live="polite"></small>
                    </div>
                    

                    <div class="form-group">
                        <label for="reg-password">Mot de passe</label>
                        <div class="password-wrapper">
                            <input type="password" 
                                    id="reg-password" 
                                    name="reg-password" 
                                    placeholder="Mot de passe" 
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
                            <input type="password" id="reg-confirm" name="reg-confirm" placeholder="Mot de passe" required>
                            <button type="button" class="toggle-password">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                        <?php if ($formError === 'mdp_mismatch'): ?>
                            <small class="input-hint" style="color: #d32f2f;">Les mots de passe ne correspondent pas</small>
                        <?php endif; ?>
                    </div>

                    <div class="form-group" style="margin-top: 1.5rem;">
                        <div class="terms-checkbox">
                            <input type="checkbox" id="reg-terms" name="reg-terms" required>
                            <label for="reg-terms">
                                J'accepte les <a href="ConditionsGenerales.php?modal=1" target="_blank" style="text-decoration: underline; color: inherit;">conditions générales</a>
                            </label>
                        </div>
                        <?php if ($formError === 'terms_not_accepted'): ?>
                            <small class="input-hint" style="color: #d32f2f;">Vous devez accepter les conditions d'utilisation</small>
                        <?php endif; ?>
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

        // Afficher l'onglet inscription s'il y a une erreur
        <?php if ($formError === 'mdp_mismatch'): ?>
            btnInscription.classList.add('active');
            btnConnexion.classList.remove('active');
            formInscription.style.display = 'block';
            formConnexion.style.display = 'none';
            // Scroller vers le champ de confirmation pour montrer l'erreur
            setTimeout(() => {
                document.getElementById('reg-confirm').focus();
                document.getElementById('reg-confirm').scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 100);
        <?php endif; ?>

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
    <!-- Script pour afficher le nombre de caractères restants et messages personnalisés -->
    <script>
        (function() {
            const fields = [
                { id: 'reg-fullname', hintId: 'hint-reg-fullname', max: 50, label: 'nom' },
                { id: 'reg-username', hintId: 'hint-reg-username', max: 50, label: 'prénom' }
            ];

            fields.forEach(f => {
                const input = document.getElementById(f.id);
                const hint = document.getElementById(f.hintId);
                if (!input || !hint) return;

                const update = () => {
                    const remaining = f.max - input.value.length;
                    if (remaining >= 0) {
                        hint.textContent = remaining === f.max ? '' : `${remaining} caractères restants`;
                        input.setCustomValidity('');
                    } else {
                        hint.textContent = `0 caractères restants (trop long)`;
                        input.setCustomValidity(`Le ${f.label} ne doit pas dépasser ${f.max} caractères.`);
                    }
                };

                input.addEventListener('input', update);
                input.addEventListener('invalid', function() {
                    if (input.validity.tooLong || input.validity.patternMismatch) {
                        input.setCustomValidity(`Le ${f.label} ne doit pas dépasser ${f.max} caractères.`);
                    }
                });

                // initialisation
                update();
            });

            // validation spécifique pour l'email : doit contenir @ et .
            (function(){
                const email = document.getElementById('reg-email');
                const emailHint = document.getElementById('hint-reg-email');
                if (!email || !emailHint) return;

                const re = /^[^@\s]+@[^@\s]+\.[^@\s]+$/;

                const updateEmail = () => {
                    const val = email.value;
                    if (!val) {
                        emailHint.textContent = '';
                        email.setCustomValidity('');
                        return;
                    }
                    if (re.test(val)) {
                        emailHint.textContent = '';
                        email.setCustomValidity('');
                    } else {
                        emailHint.textContent = "L'adresse doit contenir un '@' et un '.'";
                        email.setCustomValidity("L'adresse email doit contenir un '@' et un '.'.");
                    }
                };

                email.addEventListener('input', updateEmail);
                email.addEventListener('invalid', function() {
                    if (email.validity.patternMismatch || email.validity.typeMismatch) {
                        email.setCustomValidity("L'adresse email doit contenir un '@' et un '.'.");
                    }
                });

                updateEmail();
            })();
        })();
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
