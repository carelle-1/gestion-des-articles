<?php
// register.php - Version modifiée pour rediriger vers login.php
// session_start();
require_once 'config.php';

$errors = [];
$success = '';
$redirect = isset($_GET['redirect']) ? urldecode($_GET['redirect']) : 'index.php';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération et validation des données
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation du nom
    if (empty($nom)) {
        $errors[] = "Le nom est obligatoire.";
    } elseif (strlen($nom) < 2) {
        $errors[] = "Le nom doit contenir au moins 2 caractères.";
    } elseif (strlen($nom) > 100) {
        $errors[] = "Le nom ne peut pas dépasser 100 caractères.";
    }
    
    // Validation de l'email
    if (empty($email)) {
        $errors[] = "L'email est obligatoire.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'email n'est pas valide.";
    } elseif (strlen($email) > 100) {
        $errors[] = "L'email ne peut pas dépasser 100 caractères.";
    }
    
    // Validation du mot de passe
    if (empty($password)) {
        $errors[] = "Le mot de passe est obligatoire.";
    } elseif (strlen($password) < 6) {
        $errors[] = "Le mot de passe doit contenir au moins 6 caractères.";
    } elseif (strlen($password) > 50) {
        $errors[] = "Le mot de passe ne peut pas dépasser 50 caractères.";
    }
    
    // Validation de la confirmation du mot de passe
    if ($password !== $confirm_password) {
        $errors[] = "Les mots de passe ne correspondent pas.";
    }
    
    // Validation des conditions d'utilisation
    if (!isset($_POST['terms']) || $_POST['terms'] !== 'on') {
        $errors[] = "Vous devez accepter les conditions d'utilisation.";
    }
    
    // Si aucune erreur, procéder à l'inscription
    if (empty($errors)) {
        try {
            $pdo = getConnection();
            
            // Vérifier si l'email existe déjà
            $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                $errors[] = "Cet email est déjà utilisé. Veuillez en choisir un autre.";
            } else {
                // Hachage du mot de passe
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                
                // Insertion dans la base de données
                $stmt = $pdo->prepare("
                    INSERT INTO utilisateurs (nom, email, mot_de_passe, role, date_inscription, statut) 
                    VALUES (?, ?, ?, 'visiteur', NOW(), 'actif')
                ");
                
                $result = $stmt->execute([$nom, $email, $password_hash]);
                
                if ($result) {
                    // Stocker un message de succès dans la session
                    $_SESSION['registration_success'] = true;
                    $_SESSION['registration_email'] = $email;
                    
                    // Rediriger vers login.php avec message de succès
                    $login_url = "login.php?registered=true&email=" . urlencode($email) . "&redirect=" . urlencode($_POST['redirect'] ?? $redirect);
                    header("Location: " . $login_url);
                    exit();
                } else {
                    $errors[] = "Une erreur est survenue lors de l'inscription. Veuillez réessayer.";
                }
            }
        } catch(PDOException $e) {
            $errors[] = "Erreur de base de données : " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Ghostroar</title>
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Century Gothic;
        }
        
        body {
            /* font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; */
            background: linear-gradient(135deg, #0ea603 0%, #0cc20e 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        
        .register-container {
            background-color: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 500px;
            position: relative;
        }
        
        .back-button {
            position: absolute;
            top: 20px;
            left: 20px;
            background: none;
            border: none;
            color: #666;
            font-size: 20px;
            cursor: pointer;
        }
        
        .back-button:hover {
            color: #0ea603;
        }
        
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo h1 {
            color: #0ea603;
            font-size: 32px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .logo p {
            color: #666;
            font-size: 14px;
        }
        
        .form-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .form-header h2 {
            color: #333;
            font-size: 24px;
            margin-bottom: 10px;
        }
        
        .form-header p {
            color: #666;
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
            font-size: 14px;
        }
        
        input[type="text"],
        input[type="email"],
        input[type="password"],
        select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
            background-color: #f9f9f9;
        }
        
        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="password"]:focus,
        select:focus {
            outline: none;
            border-color: #0ea603;
            background-color: white;
            box-shadow: 0 0 0 3px rgba(14, 166, 3, 0.1);
        }
        
        .password-strength {
            margin-top: 5px;
            height: 4px;
            background-color: #e0e0e0;
            border-radius: 2px;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0%;
            transition: width 0.3s ease, background-color 0.3s ease;
        }
        
        .btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #0ea603 0%, #0cc20e 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 7px 14px rgba(14, 166, 3, 0.2);
        }
        
        .btn:active {
            transform: translateY(0);
        }
        
        .error-message {
            background-color: #ffebee;
            color: #c62828;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #c62828;
            animation: shake 0.5s ease;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
            20%, 40%, 60%, 80% { transform: translateX(5px); }
        }
        
        .error-list {
            list-style-type: none;
        }
        
        .error-list li {
            margin-bottom: 5px;
            padding-left: 20px;
            position: relative;
        }
        
        .error-list li:before {
            content: "⚠";
            position: absolute;
            left: 0;
        }
        
        .login-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }
        
        .login-link a {
            color: #0ea603;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }
        
        .login-link a:hover {
            color: #0cc20e;
            text-decoration: underline;
        }
        
        .form-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            font-size: 14px;
            color: #666;
        }
        
        .terms {
            display: flex;
            align-items: center;
            gap: 5px;
            margin-top: 10px;
        }
        
        .terms input[type="checkbox"] {
            width: auto;
        }
        
        .terms label {
            display: inline;
            font-weight: normal;
            font-size: 14px;
        }
        
        .password-toggle {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
            font-size: 14px;
        }
        
        .requirement {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        
        @media (max-width: 480px) {
            .register-container {
                padding: 25px;
            }
        }
        
        /* Styles pour le message de confirmation */
        .confirmation-message {
            text-align: center;
            padding: 20px;
            background-color: #e8f5e8;
            border: 1px solid #c1e7c1;
            border-radius: 8px;
            margin-bottom: 20px;
            color: #2e7d32;
            font-size: 16px;
            animation: fadeIn 0.5s ease;
        }
        
        .confirmation-message i {
            font-size: 24px;
            margin-bottom: 10px;
            color: #4caf50;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .countdown {
            font-size: 14px;
            color: #666;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="logo">
            <h1>Ghostroar</h1>
        </div>
        
        <div class="form-header">
            <h2>Créer un compte</h2>
        </div>
        
        <?php if (!empty($errors)): ?>
            <div class="error-message">
                <ul class="error-list">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="registerForm">
            <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect); ?>">
            
            <div class="form-group">
                <label for="nom">Nom complet :</label>
                <input type="text" id="nom" name="nom" 
                       value="<?php echo isset($_POST['nom']) ? htmlspecialchars($_POST['nom']) : ''; ?>"
                       placeholder="Votre nom et prénom" 
                       required
                       autofocus>
            </div>
            
            <div class="form-group">
                <label for="email">Adresse email :</label>
                <input type="email" id="email" name="email" 
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                       placeholder="exemple@email.com" 
                       required>
            </div>
            
            <div class="form-group">
                <label for="password">Mot de passe :</label>
                <div class="password-toggle">
                    <input type="password" id="password" name="password" 
                           placeholder="Créez un mot de passe sécurisé" 
                           required
                           minlength="6">
                    <button type="button" class="toggle-password" onclick="togglePassword('password')">
                        <!-- 👁 -->
                    </button>
                </div>
                <div class="password-strength">
                    <div class="password-strength-bar" id="passwordStrengthBar"></div>
                </div>
                <div class="requirement" id="passwordRequirement">
                    Le mot de passe doit contenir au moins 6 caractères
                </div>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirmer le mot de passe :</label>
                <div class="password-toggle">
                    <input type="password" id="confirm_password" name="confirm_password" 
                           placeholder="Répétez votre mot de passe" 
                           required>
                    <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">
                        <!-- 👁 -->
                    </button>
                </div>
                <div class="requirement" id="passwordMatch"></div>
            </div>
            
            <div class="form-group">
                <div class="terms">
                    <input type="checkbox" id="terms" name="terms" required>
                    <label for="terms">
                        J'accepte les <a href="#" style="color: #0ea603;">conditions d'utilisation</a> 
                        et la <a href="#" style="color: #0ea603;">politique de confidentialité</a>
                    </label>
                </div>
            </div>
            
            <button type="submit" class="btn">Créer mon compte</button>
        </form>
        
        <div class="login-link">
            <p>Déjà un compte ? 
                <a href="login.php?redirect=<?php echo urlencode($redirect); ?>">Se connecter</a>
            </p>
        </div>
    </div>

    <script>
        // Fonction pour basculer l'affichage du mot de passe
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const type = field.getAttribute('type') === 'password' ? 'text' : 'password';
            field.setAttribute('type', type);
            
            // Changer l'icône
            const button = field.nextElementSibling;
            if (type === 'text') {
                button.textContent = '🙈';
            } else {
                button.textContent = '👁';
            }
        }

        // Validation en temps réel du mot de passe
        document.getElementById('password').addEventListener('input', function(e) {
            const password = e.target.value;
            const strengthBar = document.getElementById('passwordStrengthBar');
            const requirement = document.getElementById('passwordRequirement');
            
            // Calcul de la force du mot de passe
            let strength = 0;
            let color = '#e0e0e0';
            let message = 'Le mot de passe doit contenir au moins 6 caractères';
            
            if (password.length >= 6) strength += 25;
            if (/[A-Z]/.test(password)) strength += 25;
            if (/[0-9]/.test(password)) strength += 25;
            if (/[^A-Za-z0-9]/.test(password)) strength += 25;
            
            // Mise à jour de la barre et du message
            strengthBar.style.width = strength + '%';
            
            if (strength < 25) {
                color = '#ff4444';
                message = 'Très faible';
            } else if (strength < 50) {
                color = '#ffbb33';
                message = 'Faible';
            } else if (strength < 75) {
                color = '#00C851';
                message = 'Moyen';
            } else {
                color = '#007E33';
                message = 'Fort';
            }
            
            strengthBar.style.backgroundColor = color;
            requirement.textContent = message;
            requirement.style.color = color;
        });

        // Vérification de la correspondance des mots de passe
        document.getElementById('confirm_password').addEventListener('input', function(e) {
            const password = document.getElementById('password').value;
            const confirm = e.target.value;
            const matchDiv = document.getElementById('passwordMatch');
            
            if (confirm.length === 0) {
                matchDiv.textContent = '';
            } else if (password === confirm) {
                matchDiv.textContent = '✓ Les mots de passe correspondent';
                matchDiv.style.color = '#00C851';
            } else {
                matchDiv.textContent = '✗ Les mots de passe ne correspondent pas';
                matchDiv.style.color = '#ff4444';
            }
        });

        // Validation du formulaire avant soumission
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            const terms = document.getElementById('terms').checked;
            
            // Vérifier la correspondance des mots de passe
            if (password !== confirm) {
                e.preventDefault();
                alert('Les mots de passe ne correspondent pas.');
                return false;
            }
            
            // Vérifier les conditions d'utilisation
            if (!terms) {
                e.preventDefault();
                alert('Vous devez accepter les conditions d\'utilisation.');
                return false;
            }
            
            // Vérifier la longueur du mot de passe
            if (password.length < 6) {
                e.preventDefault();
                alert('Le mot de passe doit contenir au moins 6 caractères.');
                return false;
            }
            
            return true;
        });

        // Gestion du bouton retour
        function goBack() {
            const redirect = "<?php echo htmlspecialchars($redirect); ?>";
            if (redirect && redirect !== 'visiteur.php') {
                window.location.href = redirect;
            } else {
                window.history.back();
            }
        }

        // Animation d'entrée pour les champs
        const inputs = document.querySelectorAll('input');
        inputs.forEach((input, index) => {
            input.style.opacity = '0';
            input.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                input.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                input.style.opacity = '1';
                input.style.transform = 'translateY(0)';
            }, index * 100);
        });

        // Gestion de "Enter" pour passer au champ suivant
        document.getElementById('nom').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                document.getElementById('email').focus();
            }
        });
        
        document.getElementById('email').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                document.getElementById('password').focus();
            }
        });
        
        document.getElementById('password').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                document.getElementById('confirm_password').focus();
            }
        });
        
        document.getElementById('confirm_password').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                document.getElementById('registerForm').submit();
            }
        });

        // Fonction pour générer un mot de passe sécurisé (optionnel)
        function generatePassword() {
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*';
            let password = '';
            for (let i = 0; i < 12; i++) {
                password += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            return password;
        }

        // Option pour générer un mot de passe sécurisé (optionnel)
        const generateBtn = document.createElement('button');
        generateBtn.type = 'button';
        generateBtn.textContent = 'Générer un mot de passe sécurisé';
        generateBtn.style.cssText = `
            background: #f0f0f0;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 5px 10px;
            font-size: 12px;
            cursor: pointer;
            margin-top: 5px;
            color: #666;
        `;
        generateBtn.onclick = function() {
            const password = generatePassword();
            document.getElementById('password').value = password;
            document.getElementById('confirm_password').value = password;
            
            // Déclencher les événements input pour mettre à jour les indicateurs
            document.getElementById('password').dispatchEvent(new Event('input'));
            document.getElementById('confirm_password').dispatchEvent(new Event('input'));
            
            alert('Mot de passe généré ! N\'oubliez pas de le sauvegarder dans un endroit sûr.');
        };
        
        document.querySelector('.form-group:nth-child(3)').appendChild(generateBtn);
        
        // Vérifier si l'utilisateur vient d'être redirigé après une connexion
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('registered')) {
            // Afficher un message de succès
            const successMessage = document.createElement('div');
            successMessage.className = 'confirmation-message';
            successMessage.innerHTML = `
                <i class="fas fa-check-circle"></i>
                <h3>Compte créé avec succès !</h3>
                <p>Vous allez être redirigé vers la page de connexion...</p>
                <div class="countdown" id="countdown">Redirection dans 3 secondes</div>
            `;
            
            document.querySelector('.form-header').after(successMessage);
            
            // Redirection automatique vers login.php
            let countdown = 3;
            const countdownElement = document.getElementById('countdown');
            const countdownInterval = setInterval(() => {
                countdown--;
                countdownElement.textContent = `Redirection dans ${countdown} seconde${countdown > 1 ? 's' : ''}`;
                
                if (countdown <= 0) {
                    clearInterval(countdownInterval);
                    const email = urlParams.get('email') || '';
                    const redirect = urlParams.get('redirect') || 'index.php';
                    window.location.href = `login.php?registered=true&email=${encodeURIComponent(email)}&redirect=${encodeURIComponent(redirect)}`;
                }
            }, 1000);
        }
    </script>
</body>
</html>