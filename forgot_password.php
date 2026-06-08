<?php
require_once 'config.php';

$message = '';
$error = '';
$email = '';
$reset_link = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = htmlspecialchars(trim($_POST['email']));
    
    if (empty($email)) {
        $error = "Veuillez entrer votre adresse email.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Adresse email invalide.";
    } else {
        try {
            // Vérifier si l'utilisateur existe
            $user = getUserByEmail($email);
            
            if ($user) {
                // Créer la demande de réinitialisation
                $result = createPasswordResetRequest($email);
                
                if ($result['success']) {
                    // Créer le lien de réinitialisation
                    $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $result['token'];
                    
                    $message = "Un lien de réinitialisation a été généré pour <strong>$email</strong>.";
                    $message .= "<br><br><strong>Lien de réinitialisation :</strong>";
                    
                    // Loguer pour le développement
                    $logFile = ROOT_PATH . '/logs/password_reset.log';
                    $logDir = dirname($logFile);
                    
                    if (!is_dir($logDir)) {
                        mkdir($logDir, 0755, true);
                    }
                    
                    $logEntry = date('Y-m-d H:i:s') . " | Email: $email | Token: " . $result['token'] . "\n";
                    $logEntry .= "Lien: $reset_link\n";
                    $logEntry .= str_repeat('-', 80) . "\n";
                    
                    file_put_contents($logFile, $logEntry, FILE_APPEND);
                    
                    // Vider le champ après envoi
                    $email = '';
                    
                } else {
                    $error = "Erreur lors de la création de la demande. Veuillez réessayer.";
                }
            } else {
                $error = "Aucun compte actif trouvé avec cette adresse email.";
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
    <title>Mot de passe oublié - Ghostroar</title>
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
        
        .back-button {
            display: inline-block;
            margin-bottom: 20px;
            color: #666;
            text-decoration: none;
            font-size: 14px;
            transition: color 0.3s ease;
        }
        
        .back-button:hover {
            color: #0ea603;
            text-decoration: underline;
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
        
        input[type="email"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
            background-color: #f9f9f9;
        }
        
        input[type="email"]:focus {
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
        
        .message {
            background-color: #e8f5e9;
            color: #2e7d32;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #2e7d32;
        }
        
        .message a {
            color: #0ea603;
            text-decoration: none;
            font-weight: bold;
        }
        
        .message a:hover {
            text-decoration: underline;
        }
        
        .error-message {
            background-color: #ffebee;
            color: #c62828;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #c62828;
        }
        
        .reset-link-box {
            margin-top: 15px;
            padding: 15px;
            background-color: #f0f8ff;
            border-radius: 8px;
            border: 1px solid #0ea603;
            word-break: break-all;
        }
        
        .reset-link-box a {
            color: #0ea603;
            text-decoration: none;
            font-weight: bold;
            display: block;
            margin-bottom: 10px;
        }
        
        .reset-link-box .info {
            color: #666;
            font-size: 12px;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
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
            
            .reset-link-box {
                font-size: 14px;
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="login.php" class="back-button">← Retour à la connexion</a>
        
        <div class="logo">
            <h1>Ghostroar</h1>
            <p>Réinitialisation de mot de passe</p>
        </div>
        
        <?php if ($message): ?>
            <div class="message">
                <?php echo $message; ?>
                <?php if ($reset_link): ?>
                    <div class="reset-link-box">
                        <a href="<?php echo htmlspecialchars($reset_link); ?>" target="_blank">
                            <?php echo htmlspecialchars($reset_link); ?>
                        </a>
                        <p class="info">
                            ✅ Cliquez sur le lien ci-dessus pour réinitialiser votre mot de passe.<br>
                            ⏱️ Ce lien expirera dans 1 heure.<br>
                            📝 Le lien a également été enregistré dans le fichier de log.
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!$message): ?>
            <form method="POST" action="" id="forgotForm">
                <div class="form-group">
                    <label for="email">Adresse email :</label>
                    <input type="email" id="email" name="email" required 
                           placeholder="votre@email.com"
                           value="<?php echo htmlspecialchars($email); ?>"
                           autofocus>
                </div>
                
                <button type="submit" class="btn">Générer le lien de réinitialisation</button>
            </form>
        <?php endif; ?>
        
        <div class="login-link">
            <p>Vous vous souvenez de votre mot de passe ? 
                <a href="login.php">Se connecter</a>
            </p>
        </div>
    </div>

    <script>
        // Validation du formulaire
        document.getElementById('forgotForm')?.addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (!email) {
                e.preventDefault();
                alert('Veuillez entrer votre adresse email.');
                return false;
            }
            
            if (!emailRegex.test(email)) {
                e.preventDefault();
                alert('Veuillez entrer une adresse email valide.');
                return false;
            }
            
            // Afficher un message de chargement
            const btn = this.querySelector('.btn');
            if (btn) {
                btn.innerHTML = 'Génération en cours...';
                btn.disabled = true;
            }
            
            return true;
        });

        // Auto-focus sur le champ email
        const emailInput = document.getElementById('email');
        if (emailInput) {
            emailInput.focus();
            
            // Gestion de "Enter" pour soumettre le formulaire
            emailInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    document.getElementById('forgotForm').submit();
                }
            });
        }
        
        // Copier le lien au clic
        document.querySelector('.reset-link-box a')?.addEventListener('click', function(e) {
            // Créer un champ de texte temporaire pour copier
            const tempInput = document.createElement('input');
            tempInput.value = this.href;
            document.body.appendChild(tempInput);
            tempInput.select();
            tempInput.setSelectionRange(0, 99999); // Pour mobile
            
            try {
                document.execCommand('copy');
                alert('Lien copié dans le presse-papier !');
            } catch (err) {
                console.error('Erreur lors de la copie:', err);
            }
            
            document.body.removeChild(tempInput);
        });
    </script>
</body>
</html>