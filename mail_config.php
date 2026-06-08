<?php
// mail_config.php - Configuration pour l'envoi d'emails
function sendResetEmail($to, $name, $reset_link) {
    // Pour PHPMailer (recommandé)
    require_once 'PHPMailer/PHPMailer.php';
    require_once 'PHPMailer/SMTP.php';
    
    $mail = new PHPMailer\PHPMailer\PHPMailer();
    
    try {
        // Configuration SMTP
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com'; // Ou votre serveur SMTP
        $mail->SMTPAuth = true;
        $mail->Username = 'carelledjeuwou@gmail.com';
        $mail->Password = 'opuo grux nqaq ayuy';
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        
        // Destinataires
        $mail->setFrom('noreply@ghostroar.com', 'Ghostroar');
        $mail->addAddress($to, $name);
        
        // Contenu
        $mail->isHTML(true);
        $mail->Subject = 'Réinitialisation de votre mot de passe - Ghostroar';
        
        $message = "
        <html>
        <body style='font-family: Arial, sans-serif;'>
            <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
                <h2 style='color: #0ea603;'>Réinitialisation de mot de passe</h2>
                <p>Bonjour $name,</p>
                <p>Cliquez sur le bouton ci-dessous pour réinitialiser votre mot de passe :</p>
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='$reset_link' style='background-color: #0ea603; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px;'>
                        Réinitialiser mon mot de passe
                    </a>
                </div>
                <p>Ce lien expirera dans 1 heure.</p>
                <p>Si vous n'avez pas demandé cette réinitialisation, ignorez cet email.</p>
            </div>
        </body>
        </html>
        ";
        
        $mail->Body = $message;
        $mail->AltBody = "Bonjour $name,\n\nPour réinitialiser votre mot de passe, cliquez sur : $reset_link\n\nCe lien expirera dans 1 heure.";
        
        return $mail->send();
        
    } catch (Exception $e) {
        error_log("Erreur d'envoi d'email : " . $mail->ErrorInfo);
        return false;
    }
}
?>