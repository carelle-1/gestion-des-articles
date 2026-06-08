<?php
// Demarrer la session si necessaire
session_start();

// Configuration de la base de donnees
require_once 'config.php';

function devisLoadMailerClasses(): void
{
    if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
        return;
    }

    $paths = [
        __DIR__ . '/vendor/phpmailer/phpmailer/src/Exception.php',
        __DIR__ . '/vendor/phpmailer/phpmailer/src/SMTP.php',
        __DIR__ . '/vendor/phpmailer/phpmailer/src/PHPMailer.php',
    ];

    foreach ($paths as $path) {
        if (!is_file($path)) {
            throw new RuntimeException('PHPMailer introuvable: ' . $path);
        }
        require_once $path;
    }
}

function sendDevisSubmissionEmail(string $to, string $name): bool
{
    try {
        devisLoadMailerClasses();

        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'carelledjeuwou@gmail.com';
        $mail->Password = 'opuo grux nqaq ayuy';
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';
        $mail->isHTML(true);
        $mail->Timeout = 20;

        $mail->setFrom('carelledjeuwou@gmail.com', 'GHOSTROAR DIGITAL');
        $mail->addReplyTo('carelledjeuwou@gmail.com', 'GHOSTROAR DIGITAL');
        $mail->addAddress($to, $name);

        $mail->Subject = 'Confirmation de votre devis - GHOSTROAR DIGITAL';
        $mail->Body = "
            <div style='font-family: Arial, sans-serif; max-width: 680px; margin: 0 auto; color: #1f2937;'>
                <div style='background:#0ea603; color:#fff; padding:16px 20px; border-radius:8px 8px 0 0;'>
                    <h2 style='margin:0; font-size:22px;'>GHOSTROAR DIGITAL</h2>
                    <p style='margin:6px 0 0 0; font-size:14px;'>Téléphone : (+237)6 51 39 55 04</p>
                </div>
                <div style='border:1px solid #e5e7eb; border-top:0; padding:18px 20px; border-radius:0 0 8px 8px;'>
                    <p>Bonjour {$name},</p>
                    <p>Nous avons le plaisir de vous informer que votre devis a été accepté.</p>
                    <p>Notre équipe prendra contact avec vous très prochainement afin de démarrer la réalisation du service demandé.</p>
                    <p>Merci pour votre confiance.</p>
                    <p>Cordialement,<br><strong>Equipe de GHOSTROAR DIGITAL</strong></p>
                </div>
            </div>
        ";
        $mail->AltBody = "GHOSTROAR DIGITAL - Tel: (+237)6 51 39 55 04\n\nBonjour {$name},\n\nNous avons le plaisir de vous informer que votre devis a ete accepte.\nNotre equipe prendra contact avec vous tres prochainement afin de demarrer la realisation du service demande.\nMerci pour votre confiance.\n\nCordialement,\nEquipe de GHISTROAR DIGITAL";

        return $mail->send();
    } catch (Throwable $e) {
        error_log('sendDevisSubmissionEmail error: ' . $e->getMessage());
        return false;
    }
}

// Variables pour les messages
$saveSuccess = '';
$saveError = '';
$showSuccessPopup = false;

if (isset($_SESSION['devis_flash_success']) && is_string($_SESSION['devis_flash_success'])) {
    $saveSuccess = $_SESSION['devis_flash_success'];
    $showSuccessPopup = true;
    unset($_SESSION['devis_flash_success']);
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $entreprise = trim($_POST['entreprise'] ?? '');
    $serviceType = trim($_POST['service_type'] ?? '');

    $butPrincipal = trim($_POST['but_principal'] ?? '');
    $problemeResolu = trim($_POST['probleme_resolu'] ?? '');
    $utilisateursCibles = trim($_POST['utilisateurs_cibles'] ?? '');
    $budgetFcfa = trim($_POST['budget_fcfa'] ?? '');
    $besoinPour = trim($_POST['besoin_pour'] ?? '');

    if ($nom === '' || $email === '' || $telephone === '' || $serviceType === '' || $butPrincipal === '' || $problemeResolu === '' || $utilisateursCibles === '' || $budgetFcfa === '' || $besoinPour === '') {
        $saveError = 'Veuillez remplir tous les champs obligatoires.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $saveError = 'Adresse email invalide.';
    } else {
        if ($serviceType === 'mobile' && trim($_POST['mobile_plateforme'] ?? '') === '') {
            $saveError = 'Veuillez préciser la plateforme mobile (iOS, Android ou les deux).';
        }
        if ($serviceType === 'application_web' && (trim($_POST['domain_existant'] ?? '') === '' || trim($_POST['hebergement_existant'] ?? '') === '' || trim($_POST['deploiement_prise_en_charge'] ?? '') === '')) {
            $saveError = 'Veuillez remplir les informations web (domaine, hébergement, déploiement).';
        }
        if ($serviceType === 'site_vitrine' && (trim($_POST['entreprise_nom'] ?? '') === '' || trim($_POST['services_offerts'] ?? '') === '' || trim($_POST['nb_pages'] ?? '') === '')) {
            $saveError = 'Veuillez remplir les informations du site vitrine (entreprise, services, nombre de pages).';
        }
    }

    if ($saveError === '') {
        try {
            $pdo = getConnection();

            $pdo->exec("CREATE TABLE IF NOT EXISTS demandes_devis (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nom VARCHAR(150) NOT NULL,
                email VARCHAR(180) NOT NULL,
                telephone VARCHAR(60) NOT NULL,
                entreprise VARCHAR(180) NULL,
                service_type VARCHAR(50) NOT NULL,
                objectif VARCHAR(190) NOT NULL,
                budget VARCHAR(120) NOT NULL,
                delai VARCHAR(120) NOT NULL,
                users_count INT NULL,
                description TEXT NOT NULL,
                notes TEXT NULL,
                details_service LONGTEXT NULL,
                cahier_fichier VARCHAR(255) NULL,
                statut VARCHAR(30) NOT NULL DEFAULT 'nouveau',
                ip_address VARCHAR(45) NULL,
                user_agent VARCHAR(255) NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $uploadedFilePath = null;
            if (isset($_FILES['cahier_fichier']) && $_FILES['cahier_fichier']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'devis';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $originalName = $_FILES['cahier_fichier']['name'];
                $tmpName = $_FILES['cahier_fichier']['tmp_name'];
                $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                $allowed = ['pdf', 'doc', 'docx', 'xlsx'];

                if (in_array($extension, $allowed, true)) {
                    $safeName = 'devis_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
                    $destPath = $uploadDir . DIRECTORY_SEPARATOR . $safeName;
                    if (move_uploaded_file($tmpName, $destPath)) {
                        $uploadedFilePath = 'uploads/devis/' . $safeName;
                    }
                }
            }

            $details = [
                'creation_compte' => trim($_POST['creation_compte'] ?? ''),
                'mode_connexion' => trim($_POST['mode_connexion'] ?? ''),
                'paiement_en_ligne' => trim($_POST['paiement_en_ligne'] ?? ''),
                'notifications_push' => trim($_POST['notifications_push'] ?? ''),
                'chat' => trim($_POST['chat'] ?? ''),
                'geolocalisation' => trim($_POST['geolocalisation'] ?? ''),
                'logo_existant' => trim($_POST['logo_existant'] ?? ''),
                'maquette_existant' => trim($_POST['maquette_existant'] ?? ''),
                'couleurs_souhaitees' => trim($_POST['couleurs_souhaitees'] ?? ''),
                'style_design' => trim($_POST['style_design'] ?? ''),
                'mobile_plateforme' => trim($_POST['mobile_plateforme'] ?? ''),
                'domain_existant' => trim($_POST['domain_existant'] ?? ''),
                'nom_domaine' => trim($_POST['nom_domaine'] ?? ''),
                'hebergement_existant' => trim($_POST['hebergement_existant'] ?? ''),
                'deploiement_prise_en_charge' => trim($_POST['deploiement_prise_en_charge'] ?? ''),
                'entreprise_nom' => trim($_POST['entreprise_nom'] ?? ''),
                'services_offerts' => trim($_POST['services_offerts'] ?? ''),
                'logo_disponible' => trim($_POST['logo_disponible'] ?? ''),
                'images_disponibles' => trim($_POST['images_disponibles'] ?? ''),
                'texte_presentation_disponible' => trim($_POST['texte_presentation_disponible'] ?? ''),
                'formulaire_contact' => trim($_POST['formulaire_contact'] ?? ''),
                'whatsapp_integration' => trim($_POST['whatsapp_integration'] ?? ''),
                'nb_pages' => trim($_POST['nb_pages'] ?? ''),
                'pages_souhaitees' => isset($_POST['pages_souhaitees']) && is_array($_POST['pages_souhaitees']) ? array_values($_POST['pages_souhaitees']) : []
            ];

            $stmt = $pdo->prepare("INSERT INTO demandes_devis
                (nom, email, telephone, entreprise, service_type, objectif, budget, delai, users_count, description, notes, details_service, cahier_fichier, ip_address, user_agent)
                VALUES
                (:nom, :email, :telephone, :entreprise, :service_type, :objectif, :budget, :delai, :users_count, :description, :notes, :details_service, :cahier_fichier, :ip_address, :user_agent)");

            $stmt->execute([
                ':nom' => $nom,
                ':email' => $email,
                ':telephone' => $telephone,
                ':entreprise' => $entreprise !== '' ? $entreprise : null,
                ':service_type' => $serviceType,
                ':objectif' => $butPrincipal,
                ':budget' => $budgetFcfa . ' FCFA',
                ':delai' => $besoinPour,
                ':users_count' => null,
                ':description' => $problemeResolu,
                ':notes' => null,
                ':details_service' => json_encode($details, JSON_UNESCAPED_UNICODE),
                ':cahier_fichier' => $uploadedFilePath,
                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                ':user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? substr($_SERVER['HTTP_USER_AGENT'], 0, 255) : null
            ]);

            $mailSent = sendDevisSubmissionEmail($email, $nom);
            $saveSuccess = 'Votre demande de devis a ete enregistree avec succes.';
            if ($mailSent) {
                $saveSuccess .= ' Un email de confirmation vous a ete envoye.';
            } else {
                $saveSuccess .= " Cependant, l'email de confirmation n'a pas pu etre envoye pour le moment.";
            }
            $_SESSION['devis_flash_success'] = $saveSuccess;
            header('Location: devi.php');
            exit;
        } catch (Throwable $e) {
            $saveError = "Erreur lors de l'enregistrement: " . $e->getMessage();
        }
    }
}
?>

<!doctype html>
<html lang="fr">
<head>
    <!-- Google Analytics -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-S9LJ2MPT2J"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'G-S9LJ2MPT2J');
    </script>

    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="manifest" href="/ghostroar.webmanifest"> 
    <meta name="dc.title" content="Développement d'applications Professionnelles et natives au Cameroun"/>
    <meta http-equiv="Content-Language" content="fr-FR">
    <meta name="author" content="Ghostroar Digital">
    <meta name="keywords" content="application, site web, Developpement, hebergement web, professionnelles, natives, referencement, android, ios, cameroun, yaounde, informatique, developpeur, developpement logiciel, programmation, langage de programmation, apps, codage, analyses de donnees, automatisation, systemes informatiques, systemes d'exploitation, reseaux informatiques, cloud computing, bases de donnees, comptabilite informatique, web developpement, internet des objets, intelligence artificielle.">
    <meta name="dc.description" content="GHOSTROAR DIGITAL est une entreprise specialisee dans le developpement d'applications (iOS, Android, Windows & Web), dans la securite informatique, l'hebergement web, le service Cloud, le Community Management, le referencement et la redaction web SEO."/>
    <meta name="dc.relation" content="https://www.ghostroar.com/index.php"/>
    <meta name="dc.source" content="https://www.ghostroar.com/"/>
    <meta name="dc.language" content="fr_FR"/>
    <meta name="description" content="GHOSTROAR DIGITAL est une entreprise specialisee dans le developpement d'applications (iOS, Android, Windows & Web), dans la securite informatique, l'hebergement web, le service Cloud, le Community Management, le referencement et la redaction web SEO."/>
    <meta name="robots" content="index, follow"/>
    <meta name="googlebot" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1"/>
    <meta name="bingbot" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1"/>
    <link rel="canonical" href="https://www.ghostroar.com/index.php"/>
    <meta property="og:url" content="https://www.ghostroar.com/index.php"/>
    <meta property="og:site_name" content="Ghostroar Digital"/>
    <meta property="og:locale" content="fr_FR"/>
    <meta property="og:type" content="article"/>
    <meta property="og:title" content="Développement d'applications Professionnelles et natives au Cameroun"/>
    <meta property="og:description" content="GHOSTROAR DIGITAL est une entreprise specialisee dans le developpement d'applications (iOS, Android, Windows & Web)."/>
    <meta property="og:image" content="https://ghostroar.com/assets/images/service/app_service2.jpg"/>
    <meta property="og:image:secure_url" content="https://ghostroar.com/assets/images/service/app_service2.jpg"/>
    <meta property="og:image:width" content="1024"/>
    <meta property="og:image:height" content="547"/>
    <meta name="twitter:card" content="summary"/>
    <meta name="twitter:title" content="Développement d'applications Professionnelles et natives au Cameroun"/>
    <meta name="twitter:description" content="GHOSTROAR DIGITAL est une entreprise specialisee dans le developpement d'applications."/>
    <meta name="twitter:image" content="https://ghostroar.com/assets/images/service/app_service2.jpg"/>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css?family=Roboto&display=swap" rel="stylesheet">
    
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="assets/css/all.min.css">
    
    <!-- Animate CSS -->
    <link rel="stylesheet" href="assets/css/animate.css">
    
    <!-- Lightcase CSS -->
    <link rel="stylesheet" href="assets/css/lightcase.css">
    
    <!-- Swiper CSS -->
    <link rel="stylesheet" href="assets/css/swiper.min.css">
    
    <!-- Favicon -->
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    
    <!-- Main Style CSS -->
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        :root {
            --devis-primary: #0ea603;
            --devis-primary-dark: #0a8202;
            --devis-surface: #ffffff;
            --devis-surface-soft: #f4fbf2;
            --devis-text: #1c2a1a;
            --devis-muted: #63755f;
            --devis-border: #d7e8d2;
            --bg: #127733;
            --bg2: #1f9f4a;
            --brand: #16843a;
            --brand2: #1f9f4a;
            --line: #d3e9d9;
            --txt: #14291f;
            --card: #fff;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body, input, select, textarea, button, label, .btn {
            font-family: "Century Gothic", "Apple Gothic", "Segoe UI", sans-serif !important;
        }

        /* Scrollbar verte - seulement pour la page */
        html, body {
            scrollbar-width: thin;
            scrollbar-color: var(--devis-primary) #e8f5e9;
            background: linear-gradient(180deg, #f6fbf4 0%, #ffffff 60%);
        }

        html::-webkit-scrollbar,
        body::-webkit-scrollbar {
            width: 10px;
        }

        html::-webkit-scrollbar-track,
        body::-webkit-scrollbar-track {
            background: #e8f5e9;
        }

        html::-webkit-scrollbar-thumb,
        body::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, #12b104, #0a8f03);
            border-radius: 10px;
            border: 2px solid #e8f5e9;
        }

        html::-webkit-scrollbar-thumb:hover,
        body::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(180deg, #0a8f03, #067402);
        }

        /* ===== FORMULAIRE DEVIS ===== */
        .devis-wrapper {
            max-width: 1400px;
            margin: 20px auto 30px;
            padding: 0 20px;
        }

        .devis-hero {
            background: linear-gradient(135deg, #ffffff, #f7fcf5);
            border: 1px solid var(--devis-border);
            border-radius: 18px;
            padding: 20px 25px;
            box-shadow: 0 18px 45px rgba(17, 46, 9, 0.08);
            margin-bottom: 20px;
        }

        .devis-hero h2 {
            margin: 0 0 5px;
            color: var(--devis-text);
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: -0.02em;
        }

        .devis-hero p {
            margin: 0;
            color: var(--devis-muted);
            font-size: 1rem;
        }

        /* Structure avec barre de defilement */
        .devis-container {
            display: flex;
            flex-direction: row;
            gap: 20px;
            background: linear-gradient(140deg, var(--bg), var(--bg2));
            padding: 20px;
            border-radius: 24px;
            box-shadow: 0 15px 35px rgba(12,40,12,.15);
        }

        /* Panneau gauche */
        .devis-panel {
            flex: 0 0 320px;
            background: #ffffff;
            border: 1px solid #d8e8d5;
            border-radius: 20px;
            padding: 20px;
            color: #1f3020;
            height: fit-content;
            position: sticky;
            top: 20px;
        }

        /* Formulaire principal - avec barre de defilement */
        .devis-form-card {
            flex: 1;
            background: #ffffff;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(12,40,12,.12);
            display: flex;
            flex-direction: column;
            height: 800px; /* Hauteur fixe pour permettre le defilement */
        }

        /* Zone defilante pour le formulaire */
        .devis-form-scroll {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            scrollbar-width: thin;
            scrollbar-color: var(--devis-primary) #e8f5e9;
        }

        .devis-form-scroll::-webkit-scrollbar {
            width: 8px;
        }

        .devis-form-scroll::-webkit-scrollbar-track {
            background: #e8f5e9;
            border-radius: 10px;
        }

        .devis-form-scroll::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, #12b104, #0a8f03);
            border-radius: 10px;
        }

        .devis-form-scroll::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(180deg, #0a8f03, #067402);
        }

        .devis-panel h3 {
            font-size: 1.3rem;
            margin-bottom: 12px;
            color: var(--devis-text);
            border-bottom: 2px solid var(--devis-primary);
            padding-bottom: 8px;
        }

        .devis-panel p {
            font-size: .9rem;
            margin-bottom: 15px;
            color: #5f6f61;
            line-height: 1.4;
        }

        .devis-panel .field {
            margin-bottom: 12px;
        }

        .devis-panel input,
        .devis-panel select {
            padding: 8px 10px;
            height: 38px;
            font-size: 0.9rem;
        }

        .devis-panel label {
            font-size: 0.8rem;
            margin-bottom: 2px;
        }

        .devis-panel .info-item {
            margin: 10px 0 5px;
            padding: 8px 10px;
            background: var(--devis-surface-soft);
            border-radius: 8px;
            border-left: 4px solid var(--devis-primary);
            font-size: 0.85rem;
        }

        .devis-panel .info-item i {
            color: var(--devis-primary);
            margin-right: 8px;
            width: 18px;
            font-size: 0.9rem;
        }

        .head {
            background: linear-gradient(135deg, var(--brand), var(--brand2));
            color: #fff;
            padding: 12px 20px;
            font-weight: 700;
            font-size: 1.1rem;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .quote-grid {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            align-items: start;
        }

        .quote-grid > .field {
            display: flex;
            flex-direction: column;
            gap: 4px;
            position: static !important;
            float: none !important;
            width: 100% !important;
            min-width: 0;
        }

        .quote-grid .full {
            grid-column: 1 / -1;
        }

        label {
            font-size: .85rem;
            font-weight: 600;
            color: var(--devis-text);
        }

        input, select, textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1.5px solid var(--line);
            border-radius: 10px;
            font: inherit;
            outline: none;
            background: #fff;
            color: #1a2a18;
            transition: all 0.2s ease;
            box-shadow: 0 1px 2px rgba(12,35,7,.05);
            font-size: 0.95rem;
        }

        input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
        select {
            height: 42px;
        }

        input[type="file"] {
            height: 42px;
            padding: 6px 8px;
            background: #f8fcf7;
            border-style: dashed;
            border-color: #b7d7b5;
            cursor: pointer;
        }

        input[type="file"]::file-selector-button {
            border: none;
            background: linear-gradient(135deg, var(--brand), var(--brand2));
            color: #fff;
            border-radius: 6px;
            padding: 6px 12px;
            margin-right: 12px;
            font-weight: 600;
            font-size: .85rem;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(22,132,58,.25);
            transition: all 0.2s ease;
        }

        input[type="file"]::file-selector-button:hover {
            transform: translateY(-1px);
            box-shadow: 0 7px 14px rgba(22,132,58,.35);
        }

        select {
            appearance: none;
            background-image: linear-gradient(45deg,transparent 50%,#3f6e36 50%),linear-gradient(135deg,#3f6e36 50%,transparent 50%);
            background-position: calc(100% - 15px) calc(50% - 2px),calc(100% - 10px) calc(50% - 2px);
            background-size: 5px 5px,5px 5px;
            background-repeat: no-repeat;
            padding-right: 35px;
        }

        textarea {
            min-height: 70px;
            resize: vertical;
        }

        input:hover, select:hover, textarea:hover {
            border-color: #a8cfaf;
            box-shadow: 0 3px 8px rgba(16,68,13,.08);
        }

        input:focus, select:focus, textarea:focus {
            border-color: var(--brand);
            box-shadow: 0 0 0 3px rgba(22,132,58,.14);
            transform: translateY(-1px);
        }

        .req {
            color: #c62828;
            font-size: 1rem;
            margin-left: 2px;
        }

        .form-alert {
            padding: 10px 12px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: .9rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-alert i {
            font-size: 1.1rem;
        }

        .form-alert.success {
            background: #e9f8ee;
            border: 1px solid #b9e2c4;
            color: #1f6b39;
        }

        .form-alert.error {
            background: #fdeeee;
            border: 1px solid #f2c7c7;
            color: #a23030;
        }

        .devis-popup-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            padding: 20px;
        }

        .devis-popup-backdrop.show {
            display: flex;
        }

        .devis-popup-card {
            width: 100%;
            max-width: 520px;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
            overflow: hidden;
        }

        .devis-popup-head {
            background: linear-gradient(135deg, #0ea603, #0a8202);
            color: #fff;
            padding: 16px 20px;
            font-weight: 700;
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .devis-popup-body {
            padding: 20px;
            color: #1f2937;
            line-height: 1.6;
        }

        .devis-popup-actions {
            padding: 0 20px 20px;
            text-align: right;
        }

        .devis-popup-btn {
            border: 0;
            border-radius: 8px;
            padding: 10px 18px;
            background: #0ea603;
            color: #fff;
            font-weight: 700;
            cursor: pointer;
        }

        .radial-fab {
            position: fixed;
            right: 24px;
            bottom: 24px;
            z-index: 9999;
            --fab-ease: cubic-bezier(0.2, 0.9, 0.2, 1.15);
        }

        .radial-fab-toggle {
            width: 62px;
            height: 62px;
            border: none;
            border-radius: 50%;
            background: linear-gradient(135deg, #0ea603 0%, #0a7d02 100%);
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            box-shadow: 0 14px 26px rgba(10, 125, 2, 0.35);
            cursor: pointer;
            transition: transform 0.28s ease, box-shadow 0.28s ease;
        }

        .radial-fab-toggle:hover { transform: translateY(-3px) scale(1.03); }
        .radial-fab.open .radial-fab-toggle { transform: rotate(45deg); }

        .radial-fab-item {
            position: absolute;
            right: 8px;
            bottom: 8px;
            min-width: 132px;
            height: 46px;
            padding: 0 16px;
            border-radius: 999px;
            text-decoration: none;
            color: #0f172a;
            background: #fff;
            border: 1px solid #dbe5f0;
            display: inline-flex;
            align-items: center;
            gap: 9px;
            font-weight: 700;
            font-size: 13px;
            box-shadow: 0 10px 24px rgba(2, 6, 23, 0.18);
            opacity: 0;
            pointer-events: none;
            transform: translate(0, 0) scale(0.45);
            transform-origin: right bottom;
            transition: transform 0.44s var(--fab-ease), opacity 0.26s ease, box-shadow 0.22s ease;
        }

        .radial-fab-item.shop,
        .radial-fab-item.devis,
        .radial-fab-item.stage {
            width: 46px;
            min-width: 46px;
            height: 46px;
            padding: 0;
            border-radius: 50%;
            justify-content: center;
            gap: 0;
        }

        .radial-fab-item span {
            max-width: 0;
            opacity: 0;
            overflow: hidden;
            white-space: nowrap;
            transition: max-width 0.2s ease, opacity 0.2s ease, margin-left 0.2s ease;
            margin-left: 0;
        }

        .radial-fab-item.shop:hover,
        .radial-fab-item.devis:hover,
        .radial-fab-item.stage:hover {
            width: auto;
            padding: 0 16px;
            border-radius: 999px;
            justify-content: flex-start;
        }

        .radial-fab-item.shop:hover { min-width: 132px; }
        .radial-fab-item.devis:hover { min-width: 200px; }
        .radial-fab-item.stage:hover { min-width: 210px; }

        .radial-fab-item:hover span {
            max-width: 160px;
            opacity: 1;
            margin-left: 8px;
        }

        .radial-fab-shop-icon,
        .radial-fab-devis-icon,
        .radial-fab-stage-icon {
            width: 18px;
            height: 18px;
            object-fit: contain;
            display: block;
        }

        .radial-fab.open .radial-fab-item {
            opacity: 1;
            pointer-events: auto;
            z-index: 1;
        }

        .radial-fab.open .radial-fab-item.shop { transform: translate(-22px, -74px) scale(1); z-index: 4; }
        .radial-fab.open .radial-fab-item.devis { transform: translate(-86px, -46px) scale(1); z-index: 3; }
        .radial-fab.open .radial-fab-item.stage { transform: translate(-112px, 0) scale(1); z-index: 2; }

        .service-block {
            display: none;
            border: 1px solid #d2e5d7;
            background: #f5faf6;
            border-radius: 10px;
            padding: 12px;
            margin-top: 15px;
            margin-bottom: 10px;
            animation: fadeIn 0.3s ease;
            position: static !important;
            width: 100%;
            clear: both;
            overflow: visible;
            z-index: 1;
        }

        .service-block.active {
            display: block;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-5px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .service-block h4 {
            font-size: 1rem;
            margin-bottom: 12px;
            color: var(--devis-primary);
            font-weight: 600;
        }

        /* Bouton de soumission repositionne */
        .actions {
            display: flex;
            justify-content: flex-end;
            padding: 15px 20px;
            border-top: 1px solid var(--devis-border);
            background: #fff;
            flex-shrink: 0;
        }

        .btn-submit {
            border: none;
            border-radius: 10px;
            padding: 12px 35px;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            background: linear-gradient(135deg, var(--brand), var(--brand2));
            color: #fff;
            letter-spacing: .01em;
            box-shadow: 0 8px 18px rgba(22,132,58,.25);
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-submit i {
            font-size: 1.1rem;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 22px rgba(22,132,58,.33);
            filter: saturate(1.1);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        .green-header-bar {
            width: 100%;
            height: 100px;
            background: linear-gradient(135deg, #0ea603 0%, #0cc20e 100%);
            box-shadow: 0 6px 20px rgba(14, 166, 3, 0.25);
        }

        /* Petite note pour le format */
        .file-hint {
            color: #666;
            font-size: 0.8rem;
            margin-top: 4px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .file-hint i {
            color: var(--devis-primary);
        }

        /* ===== RESPONSIVE DESIGN ===== */
        
        @media (max-width: 1200px) {
            .devis-panel {
                flex: 0 0 300px;
            }
        }
        
        @media (max-width: 992px) {
            .devis-container {
                flex-direction: column;
                padding: 15px;
            }
            
            .devis-panel {
                flex: 1 1 auto;
                width: 100%;
                position: static;
            }
            
            .devis-form-card {
                height: 600px;
            }
            
            .devis-hero h2 {
                font-size: 1.8rem;
            }
        }
        
        @media (max-width: 768px) {
            .devis-wrapper {
                padding: 0 12px;
                margin: 15px auto 20px;
            }
            
            .devis-hero {
                padding: 15px;
            }
            
            .devis-hero h2 {
                font-size: 1.4rem;
            }
            
            .devis-hero p {
                font-size: 0.9rem;
            }
            
            .devis-container {
                padding: 12px;
                gap: 12px;
            }
            
            .devis-panel {
                padding: 12px;
            }
            
            .devis-panel h3 {
                font-size: 1.2rem;
            }
            
            .devis-form-card {
                height: 550px;
            }
            
            .devis-form-scroll {
                padding: 15px;
            }
            
            .quote-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }
            
            .head {
                padding: 10px 15px;
                font-size: 1rem;
            }
            
            input, select, textarea {
                padding: 8px 10px;
                font-size: 15px;
            }
            
            input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
            select {
                height: 40px;
            }
            
            .btn-submit {
                width: 100%;
                padding: 10px 20px;
                font-size: 0.95rem;
                justify-content: center;
            }
            
            .actions {
                justify-content: center;
            }
        }
        
        @media (max-width: 480px) {
            .devis-hero {
                padding: 12px;
            }
            
            .devis-hero h2 {
                font-size: 1.2rem;
            }
            
            .devis-container {
                padding: 8px;
            }
            
            .devis-panel {
                padding: 10px;
            }
            
            .devis-panel h3 {
                font-size: 1.1rem;
            }
            
            .devis-form-card {
                height: 500px;
            }
            
            .devis-form-scroll {
                padding: 12px;
            }
            
            label {
                font-size: 0.8rem;
            }
            
            input[type="file"] {
                padding: 4px;
            }
            
            input[type="file"]::file-selector-button {
                padding: 5px 8px;
                font-size: 0.8rem;
            }
            
            .service-block {
                padding: 10px;
            }
        }
    </style>

    <title>Ghostroar | Demande de Devis</title>
    <meta name="google-site-verification" content="CmeFnTO5ScUF8xPDNfstg8Ofj-0GPRs5je3p5MM-yIY" />
</head>
<body data-spy="scroll" class="p-0 style-1">

<div class="green-header-bar" aria-hidden="true"></div>

<!-- Preloader -->
<div class="preloader">
    <div class="preloader-inner">
        <div class="preloader-icon">
            <span></span>
            <span></span>
        </div>
    </div>
</div>

<!-- Cookies Popup Script -->
<script>
"use strict";

var btz_cookie_popup_html = `
<div id="btz-cookie-popup">
  <div class="btz-cookie-popup__c-p-card btz-cookie-popup__card">
    <div class="btz-cookie-popup__c-p-close btz-cookie-popup--close"></div>
    <div class="btz-cookie-popup__content">
      <img class="img-fluid" src="assets/images/logo/app.png" width="50" alt="Ghostroar">
      <h3>Nous utilisons des Cookies</h3>
      <p>Pour vous assurer toujours une meilleure experience sur notre plateforme.</p>
      <button class="btz-cookie-popup__c-p-button">Okay</button>
    </div>
  </div>
</div>
`;

var btz_cookie_popup_css = document.createElement("style");
btz_cookie_popup_css.type = "text/css";
btz_cookie_popup_css.innerHTML = `
#btz-cookie-popup *, #btz-cookie-popup *:after, #btz-cookie-popup *:before {
  box-sizing: inherit !important;
}

#btz-cookie-popup {
  position: fixed !important;
  bottom: 10vh !important;
  left: 1px !important;
  z-index: 9999 !important;
  font-family: "Open Sans", HelveticaNeue, "Helvetica Neue", Helvetica, Arial, sans-serif !important;
}

#btz-cookie-popup .btz-cookie-popup__card {
  background: rgba(14,166,3,0.9) !important;
  border-radius:20px;
  -webkit-box-shadow: 10px 10px 15px -8px rgba(0,0,0,0.75);
  -moz-box-shadow: 10px 10px 15px -8px rgba(0,0,0,0.75);
  box-shadow: 10px 10px 15px -8px rgba(0,0,0,0.75);
  display: flex !important;
  flex-wrap: wrap !important;
  height: 175px !important;
  max-width: 100% !important;
  position: relative !important;
  width: 300px !important;
  line-height: 1.5 !important;
}

#btz-cookie-popup .btz-cookie-popup--closed {
  -webkit-animation: btz-cookie-popup--close 0.4s ease-in-out forwards !important;
          animation: btz-cookie-popup--close 0.4s ease-in-out forwards !important;
}

#btz-cookie-popup .btz-cookie-popup--opened {
  -webkit-animation: btz-cookie-popup--open 0.4s ease-in-out forwards !important;
          animation: btz-cookie-popup--open 0.4s ease-in-out forwards !important;
}

#btz-cookie-popup .btz-cookie-popup__content {
  padding: 15px 15px !important;
  text-align: center !important;
}

#btz-cookie-popup .btz-cookie-popup__content--text-bold {
  font-weight: 600 !important;
}

#btz-cookie-popup h3 {
  font-family: "Open Sans", HelveticaNeue, "Helvetica Neue", Helvetica, Arial, sans-serif !important;
  color: #fff !important;
  font-size: 18px !important;
  font-weight: 600 !important;
  margin: 0 0 0.5px !important;
}

#btz-cookie-popup p {
  font-family: "Open Sans","Century gothic", HelveticaNeue, "Helvetica Neue", Helvetica, Arial, sans-serif !important;
  font-size: 14px !important;
  color: #fff !important;
  margin: 10px 0 !important;
}

#btz-cookie-popup a {
  font-family: "Open Sans", HelveticaNeue, "Helvetica Neue/", Helvetica, Arial, sans-serif !important;
  font-size: 14px !important;
  color: #fff !important;
  text-decoration: underline !important;
}

#btz-cookie-popup button {
  font-family: "Open Sans", HelveticaNeue, "Helvetica Neue", Helvetica, Arial, sans-serif !important;
  background-image: linear-gradient(to bottom right, #ffffff, #ffffff) !important; border-radius: 12px;
  border: 2px solid #0ea603 !important;
  box-shadow: 0 5px 10px rgba(14,166,3, 0.7);
  color: #000 !important;
  cursor: pointer !important;
  font-size: 14px !important;
  height: 3em !important;
  line-height: 3em !important;
  padding: 0 3em !important;
  transition: box-shadow 0.3s ease !important;
  outline: none !important;
}
#btz-cookie-popup button:hover {
  box-shadow: 0 4px 5px 0 rgba(0, 0, 0, 0.14), 0 1px 10px 0 rgba(0, 0, 0, 0.12), 0 2px 4px -1px rgba(0, 0, 0, 0.3) !important;
}

#btz-cookie-popup .btz-cookie-popup--close:after {
  color: #fff !important;
  content: "X" !important;
  cursor: pointer !important;
  font-size: 14px !important;
  font-weight: 600 !important;
  position: absolute !important;
  right: 0.8em !important;
  top: 0.5em !important;
  -webkit-transform: scaleX(1.25) !important;
          transform: scaleX(1.25) !important;
  transition: color 0.3s ease !important;
  -webkit-user-select: none !important;
     -moz-user-select: none !important;
      -ms-user-select: none !important;
          user-select: none !important;
}
#btz-cookie-popup .btz-cookie-popup--close:hover:after {
  color: #212121 !important;
}

@-webkit-keyframes btz-cookie-popup--close {
  0% {
    opacity: 1;
    -webkit-transform: scale(1);
            transform: scale(1);
  }
  20% {
    -webkit-transform: scale(0.9, 1.1);
            transform: scale(0.9, 1.1);
  }
  100% {
    opacity: 0;
    -webkit-transform: scale(0);
            transform: scale(0);
  }
}

@keyframes btz-cookie-popup--close {
  0% {
    opacity: 1;
    -webkit-transform: scale(1);
            transform: scale(1);
  }
  20% {
    -webkit-transform: scale(0.9, 1.1);
            transform: scale(0.9, 1.1);
  }
  100% {
    opacity: 0;
    -webkit-transform: scale(0);
            transform: scale(0);
  }
}
@-webkit-keyframes btz-cookie-popup--open {
  0% {
    opacity: 0;
    -webkit-transform: scale(0);
            transform: scale(0);
  }
  80% {
    -webkit-transform: scale(0.9, 1.1);
            transform: scale(0.9, 1.1);
  }
  100% {
    opacity: 1;
    -webkit-transform: scale(1);
            transform: scale(1);
  }
}
@keyframes btz-cookie-popup__open {
  0% {
    opacity: 0;
    -webkit-transform: scale(0);
            transform: scale(0);
  }
  80% {
    -webkit-transform: scale(0.9, 1.1);
            transform: scale(0.9, 1.1);
  }
  100% {
    opacity: 1;
    -webkit-transform: scale(1);
            transform: scale(1);
  }
}
`;

function btzSetCookie(cname,cvalue,exdays) {
    var d = new Date();
    d.setTime(d.getTime() + (exdays*24*60*60*1000));
    var expires = "expires=" + d.toGMTString();
    document.cookie = cname + "=" + cvalue + ";" + expires + ";path=/";
}

function btzGetCookie(cname) {
    var name = cname + "=";
    var decodedCookie = decodeURIComponent(document.cookie);
    var ca = decodedCookie.split(';');
    for(var i = 0; i < ca.length; i++) {
        var c = ca[i];
        while (c.charAt(0) == ' ') {
            c = c.substring(1);
        }
        if (c.indexOf(name) == 0) {
            return c.substring(name.length, c.length);
        }
    }
    return "";
}

function btzCheckCookie() {
    var btz_cookie_popup_visited=btzGetCookie("cookie_pop_visited");
    if (btz_cookie_popup_visited != "") {
      console.log("Cookie popup visited: " + btz_cookie_popup_visited);
    } else {
      setTimeout(function () {
        
        var btz_cookie_popup_span = document.createElement('span');
        btz_cookie_popup_span.innerHTML = btz_cookie_popup_html;
        document.body.appendChild(btz_cookie_popup_span);
        document.body.appendChild(btz_cookie_popup_css);
                    
        var close = document.getElementsByClassName('btz-cookie-popup__c-p-close')[0];
        var card = document.getElementsByClassName('btz-cookie-popup__c-p-card')[0];
        var button = document.getElementsByClassName('btz-cookie-popup__c-p-button')[0];

        card.classList.add('btz-cookie-popup--opened');
        card.classList.remove('btz-cookie-popup--closed');

        card.addEventListener('click', function (e) {
          if (e.target === close | e.target === button) {
            card.classList.remove('btz-cookie-popup--opened');
            card.classList.add('btz-cookie-popup--closed');
            btzSetCookie("cookie_pop_visited", true, 365);
          }
        });
      }, 1000);
    }
};

setTimeout(function () {
  btzCheckCookie();
}, 1000); // 1 sec
</script>

<!-- Header -->
<?php include 'include/header.php'; ?>

<!-- Section Hero Devis -->
<div class="devis-wrapper">
    <section class="devis-hero">
        <h2>Demande de Devis</h2>
        <p>Renseignez vos besoins en quelques minutes pour recevoir une estimation claire et adaptee a votre projet.</p>
    </section>

    <!-- Formulaire de Devis -->
    <form id="quoteForm" class="devis-container" method="POST" enctype="multipart/form-data" novalidate>
        <!-- Panneau d'information -->
        <aside class="devis-panel">
            <h3><i class="fas fa-clipboard-list" aria-hidden="true"></i> Information personnelle</h3>
            <p>Renseignez vos coordonnees et le type de service.</p>

            <div class="field">
                <label>Nom complet <span class="req">*</span></label>
                <input type="text" name="nom" required placeholder="Votre nom" value="<?php echo isset($_POST['nom']) ? htmlspecialchars($_POST['nom']) : ''; ?>">
            </div>

            <div class="field">
                <label>Email <span class="req">*</span></label>
                <input type="email" name="email" required placeholder="exemple@email.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>

            <div class="field">
                <label>Téléphone <span class="req">*</span></label>
                <input type="tel" name="telephone" required placeholder="6XXXXXXXX" value="<?php echo isset($_POST['telephone']) ? htmlspecialchars($_POST['telephone']) : ''; ?>">
            </div>

            <div class="field">
                <label>Entreprise (optionnel)</label>
                <input type="text" name="entreprise" placeholder="Nom de l'entreprise" value="<?php echo isset($_POST['entreprise']) ? htmlspecialchars($_POST['entreprise']) : ''; ?>">
            </div>

            <div class="field">
                <label>Type de service <span class="req">*</span></label>
                <select id="service_type" name="service_type" required>
                    <option value="" <?php echo !isset($_POST['service_type']) ? 'selected' : ''; ?> disabled>Sélectionner</option>
                    <option value="mobile" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] === 'mobile') ? 'selected' : ''; ?>>Application mobile</option>
                    <option value="application_web" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] === 'application_web') ? 'selected' : ''; ?>>Application web</option>
                    <option value="site_vitrine" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] === 'site_vitrine') ? 'selected' : ''; ?>>Site vitrine</option>
                    <option value="site_web_dynamique" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] === 'site_web_dynamique') ? 'selected' : ''; ?>>Site web dynamique</option>
                    <option value="plateforme_gestion_entreprise" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] === 'plateforme_gestion_entreprise') ? 'selected' : ''; ?>>Plateforme de gestion d'entreprise</option>
                    <option value="elearning" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] === 'elearning') ? 'selected' : ''; ?>>E-learning</option>
                    <option value="ecommerce" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] === 'ecommerce') ? 'selected' : ''; ?>>E-commerce</option>
                    <option value="reseau_social" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] === 'reseau_social') ? 'selected' : ''; ?>>Reseau social</option>
                </select>
            </div>

            <div class="info-item">
                <i class="fas fa-clock"></i> Délai de réponse : 24-48h
            </div>
            <div class="info-item">
                <i class="fas fa-lock"></i> Données sécurisées
            </div>
            <div class="info-item">
                <i class="fas fa-headset"></i> Support inclus
            </div>
        </aside>

        <!-- Carte principale du formulaire - Avec barre de defilement -->
        <section class="devis-form-card">
            <div class="head">
                <i class="fas fa-file-signature"></i> Nouvelle demande de devis
            </div>
            
            <div class="devis-form-scroll">
                <?php if ($saveSuccess !== ''): ?>
                    <div class="form-alert success">
                        <i class="fas fa-check-circle"></i> 
                        <?php echo htmlspecialchars($saveSuccess); ?>
                    </div>
                <?php endif; ?>
                <?php if ($saveError !== ''): ?>
                    <div class="form-alert error">
                        <i class="fas fa-exclamation-circle"></i> 
                        <?php echo htmlspecialchars($saveError); ?>
                    </div>
                <?php endif; ?>

                <div class="quote-grid">
                    <div class="field full">
                        <label>But principal de l'application ? <span class="req">*</span></label>
                        <textarea name="but_principal" required placeholder="Décrivez l'objectif principal..."><?php echo isset($_POST['but_principal']) ? htmlspecialchars($_POST['but_principal']) : ''; ?></textarea>
                    </div>

                    <div class="field full">
                        <label>Problème à résoudre ? <span class="req">*</span></label>
                        <textarea name="probleme_resolu" required placeholder="Quel problème votre application va-t-elle résoudre ?"><?php echo isset($_POST['probleme_resolu']) ? htmlspecialchars($_POST['probleme_resolu']) : ''; ?></textarea>
                    </div>

                    <div class="field full">
                        <label>Utilisateurs cibles ? <span class="req">*</span></label>
                        <input type="text" name="utilisateurs_cibles" required placeholder="Ex: Professionnels, Particuliers, Étudiants..." value="<?php echo isset($_POST['utilisateurs_cibles']) ? htmlspecialchars($_POST['utilisateurs_cibles']) : ''; ?>">
                    </div>

                    <div class="field">
                        <label>Logo existant ?</label>
                        <select name="logo_existant">
                            <option value="">Choisir</option>
                            <option value="oui" <?php echo (isset($_POST['logo_existant']) && $_POST['logo_existant'] === 'oui') ? 'selected' : ''; ?>>Oui</option>
                            <option value="non" <?php echo (isset($_POST['logo_existant']) && $_POST['logo_existant'] === 'non') ? 'selected' : ''; ?>>Non</option>
                        </select>
                    </div>

                    <div class="field">
                        <label>Maquette existante ?</label>
                        <select name="maquette_existant">
                            <option value="">Choisir</option>
                            <option value="oui" <?php echo (isset($_POST['maquette_existant']) && $_POST['maquette_existant'] === 'oui') ? 'selected' : ''; ?>>Oui</option>
                            <option value="non" <?php echo (isset($_POST['maquette_existant']) && $_POST['maquette_existant'] === 'non') ? 'selected' : ''; ?>>Non</option>
                        </select>
                    </div>

                    <div class="field">
                        <label>Couleurs souhaitees</label>
                        <input type="text" name="couleurs_souhaitees" placeholder="Ex: bleu, vert..." value="<?php echo isset($_POST['couleurs_souhaitees']) ? htmlspecialchars($_POST['couleurs_souhaitees']) : ''; ?>">
                    </div>

                    <div class="field">
                        <label>Budget (FCFA) <span class="req">*</span></label>
                        <input type="number" name="budget_fcfa" min="15000" required placeholder="Ex: 500000" value="<?php echo isset($_POST['budget_fcfa']) ? htmlspecialchars($_POST['budget_fcfa']) : ''; ?>">
                    </div>

                    <div class="field">
                        <label>Date souhaitee <span class="req">*</span></label>
                        <input type="date" name="besoin_pour" required value="<?php echo isset($_POST['besoin_pour']) ? htmlspecialchars($_POST['besoin_pour']) : ''; ?>">
                    </div>

                    <div class="field full">
                        <label>Cahier des charges (optionnel)</label>
                        <input type="file" name="cahier_fichier" accept=".pdf,.doc,.docx,.xlsx">
                        <div class="file-hint">
                            <i class="fas fa-info-circle"></i> Formats acceptes : PDF, DOC, DOCX, XLSX
                        </div>
                    </div>
                </div>

                <!-- Blocs specifiques au service - places ici, juste apres le champ cahier des charges -->
                <div class="service-block" id="block_mobile">
                    <h4><i class="fas fa-mobile-alt" aria-hidden="true"></i> Details application mobile</h4>
                    <div class="quote-grid">
                        <div class="field">
                            <label>Type d'application ? <span class="req">*</span></label>
                            <select name="mobile_plateforme" data-required-for="mobile">
                                <option value="">Choisir</option>
                                <option value="ios" <?php echo (isset($_POST['mobile_plateforme']) && $_POST['mobile_plateforme'] === 'ios') ? 'selected' : ''; ?>>iOS</option>
                                <option value="android" <?php echo (isset($_POST['mobile_plateforme']) && $_POST['mobile_plateforme'] === 'android') ? 'selected' : ''; ?>>Android</option>
                                <option value="les_deux" <?php echo (isset($_POST['mobile_plateforme']) && $_POST['mobile_plateforme'] === 'les_deux') ? 'selected' : ''; ?>>Les deux</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="service-block" id="block_application_web">
                    <h4><i class="fas fa-laptop-code" aria-hidden="true"></i> Details application web</h4>
                    <div class="quote-grid">
                        <div class="field">
                            <label>Nom de domaine ? <span class="req">*</span></label>
                            <select name="domain_existant" data-required-for="application_web">
                                <option value="">Choisir</option>
                                <option value="oui" <?php echo (isset($_POST['domain_existant']) && $_POST['domain_existant'] === 'oui') ? 'selected' : ''; ?>>Oui, j'en ai un</option>
                                <option value="non" <?php echo (isset($_POST['domain_existant']) && $_POST['domain_existant'] === 'non') ? 'selected' : ''; ?>>Non, besoin d'aide</option>
                            </select>
                        </div>
                        <div class="field">
                            <label>Hebergement ? <span class="req">*</span></label>
                            <select name="hebergement_existant" data-required-for="application_web">
                                <option value="">Choisir</option>
                                <option value="cpanel" <?php echo (isset($_POST['hebergement_existant']) && $_POST['hebergement_existant'] === 'cpanel') ? 'selected' : ''; ?>>cPanel</option>
                                <option value="vps" <?php echo (isset($_POST['hebergement_existant']) && $_POST['hebergement_existant'] === 'vps') ? 'selected' : ''; ?>>VPS</option>
                                <option value="non" <?php echo (isset($_POST['hebergement_existant']) && $_POST['hebergement_existant'] === 'non') ? 'selected' : ''; ?>>Non</option>
                            </select>
                        </div>
                        <div class="field">
                            <label>Aide deploiement ? <span class="req">*</span></label>
                            <select name="deploiement_prise_en_charge" data-required-for="application_web">
                                <option value="">Choisir</option>
                                <option value="oui" <?php echo (isset($_POST['deploiement_prise_en_charge']) && $_POST['deploiement_prise_en_charge'] === 'oui') ? 'selected' : ''; ?>>Oui</option>
                                <option value="non" <?php echo (isset($_POST['deploiement_prise_en_charge']) && $_POST['deploiement_prise_en_charge'] === 'non') ? 'selected' : ''; ?>>Non</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="service-block" id="block_site_vitrine">
                    <h4><i class="fas fa-globe" aria-hidden="true"></i> Details site vitrine</h4>
                    <div class="quote-grid">
                        <div class="field">
                            <label>Nom de l'entreprise <span class="req">*</span></label>
                            <input type="text" name="entreprise_nom" data-required-for="site_vitrine" placeholder="Nom de votre entreprise" value="<?php echo isset($_POST['entreprise_nom']) ? htmlspecialchars($_POST['entreprise_nom']) : ''; ?>">
                        </div>
                        <div class="field full">
                            <label>Services proposes <span class="req">*</span></label>
                            <textarea name="services_offerts" data-required-for="site_vitrine" placeholder="Decrivez vos services..."><?php echo isset($_POST['services_offerts']) ? htmlspecialchars($_POST['services_offerts']) : ''; ?></textarea>
                        </div>
                        <div class="field">
                            <label>Logo disponible ?</label>
                            <select name="logo_disponible">
                                <option value="">Choisir</option>
                                <option value="oui" <?php echo (isset($_POST['logo_disponible']) && $_POST['logo_disponible'] === 'oui') ? 'selected' : ''; ?>>Oui</option>
                                <option value="non" <?php echo (isset($_POST['logo_disponible']) && $_POST['logo_disponible'] === 'non') ? 'selected' : ''; ?>>Non</option>
                            </select>
                        </div>
                        <div class="field">
                            <label>Images disponibles ?</label>
                            <select name="images_disponibles">
                                <option value="">Choisir</option>
                                <option value="oui" <?php echo (isset($_POST['images_disponibles']) && $_POST['images_disponibles'] === 'oui') ? 'selected' : ''; ?>>Oui</option>
                                <option value="non" <?php echo (isset($_POST['images_disponibles']) && $_POST['images_disponibles'] === 'non') ? 'selected' : ''; ?>>Non</option>
                            </select>
                        </div>
                        <div class="field">
                            <label>Texte de presentation ?</label>
                            <select name="texte_presentation_disponible">
                                <option value="">Choisir</option>
                                <option value="oui" <?php echo (isset($_POST['texte_presentation_disponible']) && $_POST['texte_presentation_disponible'] === 'oui') ? 'selected' : ''; ?>>Oui</option>
                                <option value="non" <?php echo (isset($_POST['texte_presentation_disponible']) && $_POST['texte_presentation_disponible'] === 'non') ? 'selected' : ''; ?>>Non</option>
                            </select>
                        </div>
                        <div class="field">
                            <label>Formulaire de contact ?</label>
                            <select name="formulaire_contact">
                                <option value="">Choisir</option>
                                <option value="oui" <?php echo (isset($_POST['formulaire_contact']) && $_POST['formulaire_contact'] === 'oui') ? 'selected' : ''; ?>>Oui</option>
                                <option value="non" <?php echo (isset($_POST['formulaire_contact']) && $_POST['formulaire_contact'] === 'non') ? 'selected' : ''; ?>>Non</option>
                            </select>
                        </div>
                        <div class="field">
                            <label>Integration WhatsApp ?</label>
                            <select name="whatsapp_integration">
                                <option value="">Choisir</option>
                                <option value="oui" <?php echo (isset($_POST['whatsapp_integration']) && $_POST['whatsapp_integration'] === 'oui') ? 'selected' : ''; ?>>Oui</option>
                                <option value="non" <?php echo (isset($_POST['whatsapp_integration']) && $_POST['whatsapp_integration'] === 'non') ? 'selected' : ''; ?>>Non</option>
                            </select>
                        </div>
                        <div class="field">
                            <label>Nombre de pages <span class="req">*</span></label>
                            <input type="number" name="nb_pages" min="1" data-required-for="site_vitrine" placeholder="Ex: 5" value="<?php echo isset($_POST['nb_pages']) ? htmlspecialchars($_POST['nb_pages']) : ''; ?>">
                        </div>
                    </div>
                </div>

            </div>

            <!-- Bouton d'envoi en bas du formulaire -->
            <div class="actions">
                <button class="btn-submit" type="submit">
                    <i class="fas fa-paper-plane"></i>
                    Demander un devis
                </button>
            </div>
        </section>
    </form>
</div>

<div id="devisSuccessPopup" class="devis-popup-backdrop" role="dialog" aria-modal="true" aria-labelledby="devisSuccessTitle">
    <div class="devis-popup-card">
        <div class="devis-popup-head">
            <i class="fas fa-check-circle" aria-hidden="true"></i>
            <span id="devisSuccessTitle">Demande envoyee</span>
        </div>
        <div class="devis-popup-body">
            Votre demande de devis a bien ete prise en compte.
        </div>
        <div class="devis-popup-actions">
            <button type="button" id="closeDevisSuccessPopup" class="devis-popup-btn">OK</button>
        </div>
    </div>
</div>

<div class="radial-fab" id="radialFab">
    <a href="https://shop.ghostroar.com" target="_blank" rel="noopener noreferrer" class="radial-fab-item shop" aria-label="Shop">
        <img src="icons/3916598.png" alt="Shop" class="radial-fab-shop-icon">
        <span>Shop</span>
    </a>
    <a href="devi.php" class="radial-fab-item devis" aria-label="Devis">
        <img src="icons/3917361.png" alt="Devis" class="radial-fab-devis-icon">
        <span>Demander un Devis</span>
    </a>
    <a href="demande_de_stage.php" class="radial-fab-item stage" aria-label="Demander un stage">
        <img src="icons/3917385.png" alt="Demander un stage" class="radial-fab-stage-icon">
        <span>Demander un Stage</span>
    </a>
    <button type="button" class="radial-fab-toggle" id="radialFabToggle" aria-label="Ouvrir les actions rapides" aria-expanded="false">
        <i class="fas fa-plus"></i>
    </button>
</div>

<!-- Footer -->
<?php include 'include/footer.php'; ?>

<!-- Scroll up -->
<!-- <div class="scroll-top style-2">
    <div class="scrollToTop active">
        <span>
            <i class="fas fa-arrow-up"></i>
        </span>
    </div>
</div> -->

<!-- Scripts -->
<script src="assets/js/jquery.js"></script>
<script src="assets/js/bootstrap.min.js"></script>
<script src="assets/js/fontawesome.min.js"></script>
<script src="assets/js/jquery.waypoints.min.js"></script>
<script src="assets/js/imagesloaded.pkgd.min.js"></script>
<script src="assets/js/jquery.counterup.min.js"></script>
<script src="assets/js/count-down.js"></script>
<script src="assets/js/isotope-min.js"></script>
<script src="assets/js/lightcase.js"></script>
<script src="assets/js/swiper.min.js"></script>
<script src="assets/js/theia-sticky-sidebar.js"></script>
<script src="assets/js/wow.min.js"></script>
<script src="assets/js/active.js"></script>

<script>
    // Gestion des blocs de service
    const serviceSelect = document.getElementById('service_type');
    const blocks = {
        mobile: document.getElementById('block_mobile'),
        application_web: document.getElementById('block_application_web'),
        site_vitrine: document.getElementById('block_site_vitrine')
    };

    function updateServiceBlocks() {
        const service = serviceSelect.value || '';

        Object.values(blocks).forEach(block => {
            if (block) block.classList.remove('active');
        });
        
        document.querySelectorAll('[data-required-for]').forEach(el => {
            el.required = false;
        });

        if (service && blocks[service]) {
            blocks[service].classList.add('active');
            document.querySelectorAll(`[data-required-for="${service}"]`).forEach(el => {
                el.required = true;
            });
        }
    }

    if (serviceSelect) {
        serviceSelect.addEventListener('change', updateServiceBlocks);
        updateServiceBlocks();
    }

    const isDevisSuccess = <?php echo $showSuccessPopup ? 'true' : 'false'; ?>;
    const devisSuccessPopup = document.getElementById('devisSuccessPopup');
    const closeDevisSuccessPopup = document.getElementById('closeDevisSuccessPopup');

    function hideDevisPopup() {
        if (devisSuccessPopup) {
            devisSuccessPopup.classList.remove('show');
        }
    }

    if (isDevisSuccess && devisSuccessPopup) {
        devisSuccessPopup.classList.add('show');
    }

    if (closeDevisSuccessPopup) {
        closeDevisSuccessPopup.addEventListener('click', hideDevisPopup);
    }

    if (devisSuccessPopup) {
        devisSuccessPopup.addEventListener('click', function (e) {
            if (e.target === devisSuccessPopup) {
                hideDevisPopup();
            }
        });
    }

    (function () {
        const fab = document.getElementById('radialFab');
        const fabToggle = document.getElementById('radialFabToggle');
        if (!fab || !fabToggle) return;

        function closeFab() {
            fab.classList.remove('open');
            fabToggle.setAttribute('aria-expanded', 'false');
        }

        fabToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = fab.classList.toggle('open');
            fabToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        document.addEventListener('click', function (e) {
            if (!fab.contains(e.target)) {
                closeFab();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeFab();
        });
    })();
</script>

</body>
</html>
