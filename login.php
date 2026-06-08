<?php
// login.php
// session_start(); // AJOUTÉ: Démarrer la session (décommenté)
require_once 'config.php';

$error = '';
$redirect = isset($_GET['redirect']) ? urldecode($_GET['redirect']) : 'index.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = htmlspecialchars($_POST['email']);
    $password = $_POST['password'];
    
    try {
        $pdo = getConnection();
        
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ? AND statut = 'actif'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['mot_de_passe'])) {
            // Création de la session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['nom'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            
            // Mettre à jour la date de dernière connexion
            $stmt = $pdo->prepare("UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            // Redirection selon le rôle de l'utilisateur
            switch ($user['role']) {
                case 'admin':
                    $redirect_url = 'admin.php';
                    break;
                case 'redacteur':
                    $redirect_url = 'redacteur.php';
                    break;
                case 'visiteur':
                default:
                    $redirect_url = 'index.php';
                    break;
            }
            
            // Ajouter le paramètre loggedin pour afficher un message
            if (strpos($redirect_url, '?') !== false) {
                $redirect_url .= '&loggedin=true';
            } else {
                $redirect_url .= '?loggedin=true';
            }
            
            header('Location: ' . $redirect_url);
            exit();
        } else {
            $error = "Email ou mot de passe incorrect.";
        }
    } catch(PDOException $e) {
        $error = "Erreur de connexion : " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    <title>Connexion - Ghostroar</title>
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
        
        .login-container {
            background-color: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 450px;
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
        
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
            background-color: #f9f9f9;
        }
        
        input[type="email"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #0ea603;
            background-color: white;
            box-shadow: 0 0 0 3px rgba(14, 166, 3, 0.1);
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
        
        .btn-register {
            background: white;
            color: #0ea603;
            border: 2px solid #0ea603;
        }
        
        .btn-register:hover {
            background: #f0fff0;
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
        
        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 10px;
        }
        
        .remember {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
            color: #666;
        }
        
        .remember input[type="checkbox"] {
            width: auto;
        }
        
        .forgot-password {
            font-size: 14px;
            color: #0ea603;
            text-decoration: none;
        }
        
        .forgot-password:hover {
            text-decoration: underline;
        }
        
        .social-login {
            margin-top: 30px;
            text-align: center;
        }
        
        .social-login p {
            color: #666;
            margin-bottom: 15px;
            font-size: 14px;
            position: relative;
        }
        
        .social-login p:before,
        .social-login p:after {
            content: "";
            position: absolute;
            top: 50%;
            width: 30%;
            height: 1px;
            background-color: #e0e0e0;
        }
        
        .social-login p:before {
            left: 0;
        }
        
        .social-login p:after {
            right: 0;
        }
        
        .social-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 15px;
        }
        
        .social-btn {
            padding: 10px 20px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            background: white;
            color: #333;
            text-decoration: none;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        
        .social-btn:hover {
            background: #f5f5f5;
            transform: translateY(-2px);
        }
        
        @media (max-width: 480px) {
            .login-container {
                padding: 25px;
            }
            
            .social-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- <button class="back-button" onclick="goBack()">← Retour</button> -->
        
        <div class="logo">
            <!-- <h1>👻 Ghostroar</h1> -->
            <h1> Ghostroar</h1>
            <p>Connectez-vous à votre compte</p>
        </div>
        
        <?php if ($error): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <!-- <div class="form-header">
            <h2>Bienvenue à nouveau</h2>
            <p>Connectez-vous pour commenter et interagir</p>
        </div> -->
        
        <form method="POST" action="" id="loginForm">
            <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect); ?>">
            
            <div class="form-group">
                <label for="email">Adresse email :</label>
                <input type="email" id="email" name="email" required 
                       placeholder="votre@email.com" 
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                       autofocus>
            </div>
            
            <div class="form-group">
                <label for="password">Mot de passe :</label>
                <div class="password-toggle">
                    <input type="password" id="password" name="password" required 
                           placeholder="Votre mot de passe">
                    <button type="button" class="toggle-password" onclick="togglePassword('password')">
                        <!-- 👁 -->
                    </button>
                </div>
            </div>
            
            <div class="remember-forgot">
                <div class="remember">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember" style="display: inline; font-weight: normal;">Se souvenir de moi</label>
                </div>
                <!-- <a href="#" class="forgot-password">Mot de passe oublié ?</a> -->
                <a href="forgot_password.php" class="forgot-password">Mot de passe oublié ?</a>
            </div>
            
            <button type="submit" class="btn">Se connecter</button>
            
            <!-- <div class="social-login">
                <p>Ou connectez-vous avec</p>
                <div class="social-buttons">
                    <a href="#" class="social-btn">
                        <span>f</span> Facebook
                    </a>
                    <a href="#" class="social-btn">
                        <span>G</span> Google
                    </a>
                </div>
            </div> -->
            
            <div class="login-link">
                <p>Pas encore de compte ? 
                    <a href="register.php?redirect=<?php echo urlencode($redirect); ?>">Créer un compte</a>
                </p>
            </div>
            
            <!-- <div class="form-footer">
                <div class="security-info">
                    🔒 Connexion sécurisée
                </div>
                <div class="help">
                    <a href="#" style="color: #0ea603;">Aide</a>
                </div>
            </div> -->
        </form>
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

        // Validation du formulaire
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            
            if (!email || !password) {
                e.preventDefault();
                alert('Veuillez remplir tous les champs.');
                return false;
            }
            
            // Validation basique de l'email
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                alert('Veuillez entrer une adresse email valide.');
                return false;
            }
            
            return true;
        });

        // Auto-focus sur le champ email
        document.getElementById('email').focus();

        // Gestion du bouton retour
        function goBack() {
            const redirect = "<?php echo htmlspecialchars($redirect); ?>";
            if (redirect && redirect !== 'visiteur.php') {
                window.location.href = redirect;
            } else {
                window.history.back();
            }
        }

        // Animation d'entrée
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

        // Gestion de "Enter" pour soumettre le formulaire
        document.getElementById('password').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                document.getElementById('loginForm').submit();
            }
        });

        // Gestion du "Remember me"
        const rememberCheckbox = document.getElementById('remember');
        const emailInput = document.getElementById('email');
        
        // Charger l'email sauvegardé si "Se souvenir de moi" était coché
        const savedEmail = localStorage.getItem('rememberedEmail');
        if (savedEmail) {
            emailInput.value = savedEmail;
            rememberCheckbox.checked = true;
        }
        
        // Sauvegarder l'email si "Se souvenir de moi" est coché
        rememberCheckbox.addEventListener('change', function() {
            if (this.checked && emailInput.value) {
                localStorage.setItem('rememberedEmail', emailInput.value);
            } else {
                localStorage.removeItem('rememberedEmail');
            }
        });
    </script>
</body>
</html>