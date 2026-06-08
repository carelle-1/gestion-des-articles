<?php
require_once 'config.php';

$message = '';
$error = '';
$valid_token = false;
$email = '';
$token = '';

// Vérifier le token
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    try {
        // Vérifier si le token est valide
        $reset_request = verifyPasswordResetToken($token);
        
        if ($reset_request) {
            $email = $reset_request['email'];
            $valid_token = true;
        } else {
            $error = "Le lien de réinitialisation est invalide ou a expiré.";
        }
    } catch (Exception $e) {
        $error = "Erreur technique : " . $e->getMessage();
    }
} else {
    $error = "Lien de réinitialisation invalide.";
}

// Traitement du formulaire de réinitialisation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['token'])) {
    $token = $_POST['token'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($password) || empty($confirm_password)) {
        $error = "Veuillez remplir tous les champs.";
    } elseif (strlen($password) < 8) {
        $error = "Le mot de passe doit contenir au moins 8 caractères.";
    } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $error = "Le mot de passe doit contenir au moins une majuscule, une minuscule et un chiffre.";
    } elseif ($password !== $confirm_password) {
        $error = "Les mots de passe ne correspondent pas.";
    } else {
        try {
            // Vérifier à nouveau le token
            $reset_request = verifyPasswordResetToken($token);
            
            if ($reset_request) {
                $email = $reset_request['email'];
                
                // Réinitialiser le mot de passe
                $success = resetUserPassword($email, $password);
                
                if ($success) {
                    $message = "✅ Votre mot de passe a été réinitialisé avec succès.<br>Vous pouvez maintenant vous connecter avec votre nouveau mot de passe.";
                    $valid_token = false;
                } else {
                    $error = "Erreur lors de la réinitialisation du mot de passe. Veuillez réessayer.";
                }
                
            } else {
                $error = "Le lien de réinitialisation a expiré. Veuillez en demander un nouveau.";
            }
            
        } catch (Exception $e) {
            $error = "Erreur technique : " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    <title>Nouveau mot de passe - Ghostroar</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0ea603 0%, #0cc20e 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            background-color: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 500px;
        }
        
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo h1 {
            color: #0ea603;
            font-size: 32px;
            margin-bottom: 10px;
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
            line-height: 1.5;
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
        
        input[type="password"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
            background-color: #f9f9f9;
        }
        
        input[type="password"]:focus {
            outline: none;
            border-color: #0ea603;
            background-color: white;
            box-shadow: 0 0 0 3px rgba(14, 166, 3, 0.1);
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
        
        .password-strength {
            margin-top: 5px;
            font-size: 12px;
            display: flex;
            align-items: center;
        }
        
        .strength-bar {
            flex-grow: 1;
            height: 5px;
            background-color: #e0e0e0;
            border-radius: 3px;
            margin-left: 10px;
            overflow: hidden;
        }
        
        .strength-fill {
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
        
        .btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 7px 14px rgba(14, 166, 3, 0.2);
        }
        
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .message {
            background-color: #e8f5e9;
            color: #2e7d32;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #2e7d32;
            text-align: center;
        }
        
        .message a {
            display: inline-block;
            background-color: #0ea603;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 15px;
            transition: all 0.3s ease;
        }
        
        .message a:hover {
            background-color: #0cc20e;
            transform: translateY(-2px);
        }
        
        .error-message {
            background-color: #ffebee;
            color: #c62828;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #c62828;
            text-align: center;
        }
        
        .error-message a {
            display: inline-block;
            background-color: #0ea603;
            color: white;
            padding: 8px 16px;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 10px;
        }
        
        .requirements {
            background-color: #fff3e0;
            color: #ef6c00;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
        }
        
        .requirements ul {
            margin-left: 20px;
            margin-top: 5px;
        }
        
        .requirements li {
            margin-bottom: 3px;
            transition: color 0.3s ease;
        }
        
        .requirements li.valid {
            color: #2e7d32;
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
        }
        
        .login-link a:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 25px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <h1>Ghostroar</h1>
            <p>Réinitialisation de mot de passe</p>
        </div>
        
        <?php if ($message): ?>
            <div class="message">
                <?php echo $message; ?>
                <div style="margin-top: 15px;">
                    <a href="login.php">Se connecter</a>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($error); ?>
                <div style="margin-top: 15px;">
                    <a href="forgot_password.php">Demander un nouveau lien</a>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($valid_token && !$message && !$error): ?>
            <div class="form-header">
                <h2>Nouveau mot de passe</h2>
                <p>Créez un nouveau mot de passe pour : <strong><?php echo htmlspecialchars($email); ?></strong></p>
            </div>
            
            <div class="requirements">
                <strong>Exigences de sécurité :</strong>
                <ul>
                    <li id="req-length">Au moins 8 caractères</li>
                    <li id="req-uppercase">Une lettre majuscule</li>
                    <li id="req-lowercase">Une lettre minuscule</li>
                    <li id="req-number">Un chiffre</li>
                </ul>
            </div>
            
            <form method="POST" action="" id="resetForm">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                
                <div class="form-group">
                    <label for="password">Nouveau mot de passe :</label>
                    <div class="password-toggle">
                        <input type="password" id="password" name="password" required 
                               placeholder="Votre nouveau mot de passe"
                               oninput="checkPasswordStrength()">
                        <button type="button" class="toggle-password" onclick="togglePassword('password')">
                            👁
                        </button>
                    </div>
                    <div class="password-strength">
                        <span id="strength-text">Force du mot de passe</span>
                        <div class="strength-bar">
                            <div class="strength-fill" id="strength-bar"></div>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirmer le mot de passe :</label>
                    <div class="password-toggle">
                        <input type="password" id="confirm_password" name="confirm_password" required 
                               placeholder="Confirmer le mot de passe">
                        <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">
                            👁
                        </button>
                    </div>
                    <div id="password-match" style="font-size: 12px; margin-top: 5px;"></div>
                </div>
                
                <button type="submit" class="btn" id="submitBtn" disabled>
                    <span id="btnText">Réinitialiser le mot de passe</span>
                </button>
            </form>
        <?php endif; ?>
        
        <div class="login-link">
            <p>
                <a href="login.php">← Retour à la connexion</a>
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
            const button = field.parentElement.querySelector('.toggle-password');
            if (type === 'text') {
                button.textContent = '🙈';
            } else {
                button.textContent = '👁';
            }
        }

        // Vérification de la force du mot de passe
        function checkPasswordStrength() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const strengthBar = document.getElementById('strength-bar');
            const strengthText = document.getElementById('strength-text');
            const submitBtn = document.getElementById('submitBtn');
            const matchDiv = document.getElementById('password-match');
            
            // Critères de validation
            const hasLength = password.length >= 8;
            const hasUpperCase = /[A-Z]/.test(password);
            const hasLowerCase = /[a-z]/.test(password);
            const hasNumber = /[0-9]/.test(password);
            
            // Mettre à jour les indicateurs visuels
            document.getElementById('req-length').className = hasLength ? 'valid' : '';
            document.getElementById('req-uppercase').className = hasUpperCase ? 'valid' : '';
            document.getElementById('req-lowercase').className = hasLowerCase ? 'valid' : '';
            document.getElementById('req-number').className = hasNumber ? 'valid' : '';
            
            // Calculer la force
            let strength = 0;
            let color = '#e0e0e0';
            let text = 'Faible';
            
            if (hasLength) strength += 25;
            if (hasUpperCase) strength += 25;
            if (hasLowerCase) strength += 25;
            if (hasNumber) strength += 25;
            
            // Définir la couleur et le texte
            if (strength >= 100) {
                color = '#0ea603';
                text = 'Très fort';
            } else if (strength >= 75) {
                color = '#4caf50';
                text = 'Fort';
            } else if (strength >= 50) {
                color = '#ff9800';
                text = 'Moyen';
            } else if (strength >= 25) {
                color = '#f44336';
                text = 'Faible';
            }
            
            // Mettre à jour la barre et le texte
            if (strengthBar) {
                strengthBar.style.width = strength + '%';
                strengthBar.style.backgroundColor = color;
                strengthText.textContent = 'Force : ' + text;
            }
            
            // Vérifier si les mots de passe correspondent
            if (matchDiv) {
                if (confirmPassword) {
                    if (password === confirmPassword) {
                        matchDiv.innerHTML = '<span style="color: #0ea603;">✓ Les mots de passe correspondent</span>';
                    } else {
                        matchDiv.innerHTML = '<span style="color: #f44336;">✗ Les mots de passe ne correspondent pas</span>';
                    }
                } else {
                    matchDiv.innerHTML = '';
                }
            }
            
            // Activer/désactiver le bouton
            if (submitBtn) {
                const isValid = hasLength && hasUpperCase && hasLowerCase && hasNumber && 
                               (password === confirmPassword || confirmPassword === '');
                submitBtn.disabled = !isValid;
                submitBtn.style.opacity = isValid ? '1' : '0.5';
                submitBtn.style.cursor = isValid ? 'pointer' : 'not-allowed';
            }
        }

        // Écouter les changements dans le champ de confirmation
        const confirmPasswordInput = document.getElementById('confirm_password');
        if (confirmPasswordInput) {
            confirmPasswordInput.addEventListener('input', checkPasswordStrength);
        }

        // Validation du formulaire
        const resetForm = document.getElementById('resetForm');
        const submitBtn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        
        if (resetForm) {
            resetForm.addEventListener('submit', function(e) {
                const password = document.getElementById('password').value;
                const confirmPassword = document.getElementById('confirm_password').value;
                
                // Vérifications de base
                if (!password || !confirmPassword) {
                    e.preventDefault();
                    alert('Veuillez remplir tous les champs.');
                    return false;
                }
                
                if (password !== confirmPassword) {
                    e.preventDefault();
                    alert('Les mots de passe ne correspondent pas.');
                    return false;
                }
                
                // Afficher le loader
                btnText.textContent = 'Réinitialisation en cours...';
                submitBtn.disabled = true;
                
                return true;
            });
        }

        // Initialiser la vérification
        if (document.getElementById('password')) {
            checkPasswordStrength();
        }
    </script>
</body>
</html>