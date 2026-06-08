<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/mail_config.php';
header('Content-Type: text/html; charset=UTF-8');

$pdo = getConnection();
$stageErrors = [];
$swalType = '';
$swalTitle = '';
$swalMessage = '';
$clearFormAfterSubmit = false;

$isLoggedInUser = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$currentUserEmail = (string)($_SESSION['user_email'] ?? '');
$existingStage = null;

function stageTrim(?string $value): string
{
    return trim((string)$value);
}

function stageRandomPassword(int $length = 12): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%*';
    $max = strlen($alphabet) - 1;
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $alphabet[random_int(0, $max)];
    }
    return $password;
}

function stageLoadMailerClasses(): void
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

function stageCreateMailer(): PHPMailer\PHPMailer\PHPMailer
{
    stageLoadMailerClasses();

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'carelledjeuwou@gmail.com';
    $mail->Password = 'opuo grux nqaq ayuy';
    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->CharSet = 'UTF-8';
    $mail->isHTML(true);
    $mail->Timeout = 20;

    // Utiliser la meme adresse que le compte SMTP ameliore la delivrabilite.
    $mail->setFrom('carelledjeuwou@gmail.com', 'Ghostroar');
    $mail->addReplyTo('carelledjeuwou@gmail.com', 'Ghostroar');

    return $mail;
}

if (!function_exists('sendStageAccountEmail')) {
    function sendStageAccountEmail(string $to, string $name, string $tempPassword): bool
    {
        try {
            $mail = stageCreateMailer();
            $mail->addAddress($to, $name);
            $mail->Subject = 'Votre compte stagiaire - Ghostroar';
            $mail->Body = "
                <div style='font-family: Arial, sans-serif; max-width: 640px; margin: 0 auto;'>
                    <h2 style='color:#0ea603;'>Bonjour {$name},</h2>
                    <p>Votre demande de stage a bien été enregistrée.</p>
                    <p>Vous recevrez une reponse via ce mail</p>
                    <p>Cordialement ,</p>
                    <strong>Equipe de Ghostroar Digital</strong>
                </div>
            ";
            $mail->AltBody = "Bonjour {$name}, votre demande de stage est enregistree. Un compte a ete cree. Mot de passe temporaire: {$tempPassword}";
                    // <p>Un compte a été créé pour vous.</p>
                    // <p><strong>Mot de passe temporaire :</strong> {$tempPassword}</p>
                    // <p>Merci de vous connecter puis de modifier votre mot de passe.</p>
            return $mail->send();
        } catch (Throwable $e) {
            error_log('sendStageAccountEmail error: ' . $e->getMessage());
            return false;
        }
    }
}

function sendStageSubmissionConfirmationEmail(string $to, string $name): bool
{
    try {
        $mail = stageCreateMailer();
        $mail->addAddress($to, $name);
        $mail->Subject = 'Confirmation de votre demande de stage - Ghostroar';
        $mail->Body = "
            <div style='font-family: Arial, sans-serif; max-width: 640px; margin: 0 auto;'>
                <h2 style='color:#0ea603;'>Bonjour {$name},</h2>
                <p>Votre demande de stage a bien été prise en compte.</p>
                <p>Merci de patienter. Vous recevrez la réponse via votre boîte email après étude de votre dossier.</p>
                <p>Merci pour votre confiance.</p>
                <p>Cordialement,<br><strong>Equipe de GHISTROAR DIGITAL</strong></p>
            </div>
        ";
        $mail->AltBody = "Bonjour {$name}, votre demande de stage a bien ete prise en compte. Merci de patienter: vous recevrez la reponse via votre boite email apres etude de votre dossier. Cordialement, Equipe de GHISTROAR DIGITAL.";

        return $mail->send();
    } catch (Throwable $e) {
        error_log('sendStageSubmissionConfirmationEmail error: ' . $e->getMessage());
        return false;
    }
}

function ensureStagiaireRoleInUsers(PDO $pdo): void
{
    $stmt = $pdo->query("
        SELECT DATA_TYPE, COLUMN_TYPE, IS_NULLABLE
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'utilisateurs'
          AND COLUMN_NAME = 'role'
        LIMIT 1
    ");
    $meta = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
    if (!$meta) {
        return;
    }

    $dataType = strtolower((string)$meta['DATA_TYPE']);
    $columnType = strtolower((string)$meta['COLUMN_TYPE']);
    $isNullable = strtoupper((string)$meta['IS_NULLABLE']) === 'YES';

    if ($dataType === 'enum' && strpos($columnType, "'stagiaire'") === false) {
        $nullSql = $isNullable ? 'NULL' : 'NOT NULL';
        $pdo->exec("
            ALTER TABLE utilisateurs
            MODIFY COLUMN role ENUM('visiteur','redacteur','admin','stagiaire') {$nullSql} DEFAULT 'visiteur'
        ");
    }
}

function stageUploadDocument(string $fieldName, ?string $existingPath = null): ?string
{
    if (!isset($_FILES[$fieldName]) || (int)$_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return $existingPath;
    }

    if ((int)$_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException("Erreur d'upload pour {$fieldName}.");
    }

    $size = (int)($_FILES[$fieldName]['size'] ?? 0);
    if ($size <= 0 || $size > 5 * 1024 * 1024) {
        throw new RuntimeException("Le fichier {$fieldName} doit faire au maximum 5MB.");
    }

    $originalName = (string)($_FILES[$fieldName]['name'] ?? '');
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExtensions = ['pdf', 'doc', 'docx'];
    if (!in_array($ext, $allowedExtensions, true)) {
        throw new RuntimeException("Le fichier {$fieldName} doit etre en format PDF, DOC ou DOCX.");
    }

    $tmp = (string)$_FILES[$fieldName]['tmp_name'];
    $mime = function_exists('mime_content_type') ? (string)mime_content_type($tmp) : '';
    $allowedMimes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/octet-stream',
        'application/zip'
    ];
    if ($mime !== '' && !in_array($mime, $allowedMimes, true)) {
        throw new RuntimeException("Le type MIME du fichier {$fieldName} n'est pas autorise.");
    }

    $targetDir = __DIR__ . '/uploads/stage_docs/';
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        throw new RuntimeException("Impossible de creer le dossier d'upload.");
    }

    $filename = $fieldName . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $targetPath = $targetDir . $filename;

    if (!move_uploaded_file($tmp, $targetPath)) {
        throw new RuntimeException("Impossible d'enregistrer le fichier {$fieldName}.");
    }

    return 'uploads/stage_docs/' . $filename;
}

try {
    ensureStagiaireRoleInUsers($pdo);

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS demandes_stage (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL UNIQUE,
            nom_prenom VARCHAR(150) NOT NULL,
            email VARCHAR(150) NOT NULL,
            telephone VARCHAR(40) DEFAULT NULL,
            date_naissance DATE DEFAULT NULL,
            lieu_naissance VARCHAR(120) DEFAULT NULL,
            adresse VARCHAR(255) DEFAULT NULL,
            etablissement VARCHAR(180) DEFAULT NULL,
            filiere VARCHAR(180) DEFAULT NULL,
            niveau VARCHAR(80) DEFAULT NULL,
            type_stage VARCHAR(30) DEFAULT NULL,
            stage_debut DATE DEFAULT NULL,
            stage_fin DATE DEFAULT NULL,
            duree_semaines INT DEFAULT NULL,
            domaine VARCHAR(120) DEFAULT NULL,
            lettre_motivation TEXT,
            cv_path VARCHAR(255) DEFAULT NULL,
            reco_path VARCHAR(255) DEFAULT NULL,
            intro_path VARCHAR(255) DEFAULT NULL,
            statut VARCHAR(30) NOT NULL DEFAULT 'soumis',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            last_submitted_at DATETIME DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    try {
        $pdo->exec("ALTER TABLE demandes_stage ADD COLUMN type_stage VARCHAR(30) DEFAULT NULL");
    } catch (Throwable $e) {
        // Colonne deja existante.
    }
} catch (Throwable $e) {
    $stageErrors[] = "Erreur d'initialisation de la table demandes_stage.";
    error_log('demande_de_stage init error: ' . $e->getMessage());
}

if ($isLoggedInUser) {
    $stmt = $pdo->prepare("SELECT * FROM demandes_stage WHERE user_id = ? LIMIT 1");
    $stmt->execute([$currentUserId]);
    $existingStage = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['stage_action'] ?? '') === 'submit_stage') {
    $nomPrenom = stageTrim($_POST['nom_prenom'] ?? '');
    $dateNaissance = stageTrim($_POST['date_naissance'] ?? '');
    $telephone = stageTrim($_POST['telephone'] ?? '');
    $email = stageTrim($_POST['email'] ?? '');
    $etablissement = stageTrim($_POST['etablissement'] ?? '');
    $filiere = stageTrim($_POST['filiere'] ?? '');
    $niveau = stageTrim($_POST['niveau'] ?? '');
    $typeStage = stageTrim($_POST['type_stage'] ?? '');
    $domaine = stageTrim($_POST['domaine'] ?? '');
    $dateDebut = stageTrim($_POST['date_debut'] ?? '');
    $dateFin = stageTrim($_POST['date_fin'] ?? '');

    if ($nomPrenom === '') {
        $stageErrors[] = "Le nom et prenom est obligatoire.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stageErrors[] = "L'adresse email est invalide.";
    }
    if (!in_array($typeStage, ['academique', 'professionnel'], true)) {
        $stageErrors[] = "Le type de stage est obligatoire.";
    }
    if ($dateDebut !== '' && $dateFin !== '' && strtotime($dateDebut) > strtotime($dateFin)) {
        $stageErrors[] = "La date de fin doit etre apres la date de debut.";
    }

    $targetUserId = $currentUserId;
    $tempPassword = null;
    $isNewUser = false;

    if (empty($stageErrors)) {
        try {
            $pdo->beginTransaction();

            if (!$isLoggedInUser) {
                $checkUser = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ? LIMIT 1");
                $checkUser->execute([$email]);
                $existingUser = $checkUser->fetch(PDO::FETCH_ASSOC);
                if ($existingUser) {
                    throw new RuntimeException("Un compte existe deja avec cet email. Connectez-vous puis soumettez votre demande.");
                }

                $tempPassword = stageRandomPassword(12);
                $passwordHash = password_hash($tempPassword, PASSWORD_DEFAULT);
                $insertUser = $pdo->prepare("
                    INSERT INTO utilisateurs (nom, email, mot_de_passe, role, date_inscription, statut)
                    VALUES (?, ?, ?, 'stagiaire', NOW(), 'actif')
                ");
                $insertUser->execute([$nomPrenom, $email, $passwordHash]);
                $targetUserId = (int)$pdo->lastInsertId();
                $isNewUser = true;
            } else {
                if (strtolower($email) !== strtolower($currentUserEmail)) {
                    throw new RuntimeException("Vous devez utiliser l'email de votre compte connecte.");
                }

                $roleStmt = $pdo->prepare("SELECT role FROM utilisateurs WHERE id = ? LIMIT 1");
                $roleStmt->execute([$targetUserId]);
                $currentRole = (string)($roleStmt->fetchColumn() ?: '');
                if (!in_array($currentRole, ['admin', 'redacteur', 'stagiaire'], true)) {
                    $setRoleStmt = $pdo->prepare("UPDATE utilisateurs SET role = 'stagiaire', date_modification = NOW() WHERE id = ?");
                    $setRoleStmt->execute([$targetUserId]);
                    $_SESSION['user_role'] = 'stagiaire';
                }
            }

            $checkStage = $pdo->prepare("SELECT * FROM demandes_stage WHERE user_id = ? LIMIT 1");
            $checkStage->execute([$targetUserId]);
            $stageRow = $checkStage->fetch(PDO::FETCH_ASSOC) ?: null;

            $lettrePath = stageUploadDocument('lettre_motivation', $stageRow['lettre_motivation'] ?? null);
            $cvPath = stageUploadDocument('cv', $stageRow['cv_path'] ?? null);
            $recoPath = stageUploadDocument('lettre_recommandation', $stageRow['reco_path'] ?? null);

            if ($lettrePath === null || $cvPath === null || $recoPath === null) {
                throw new RuntimeException("Les trois documents (lettre de motivation, CV et lettre de recommandation) sont obligatoires.");
            }

            $dureeSemaines = null;
            if ($dateDebut !== '' && $dateFin !== '') {
                $seconds = strtotime($dateFin) - strtotime($dateDebut);
                if ($seconds > 0) {
                    $dureeSemaines = (int)ceil($seconds / 604800);
                }
            }

            if ($stageRow) {
                $updateStage = $pdo->prepare("
                    UPDATE demandes_stage
                    SET nom_prenom = ?, email = ?, telephone = ?, date_naissance = ?,
                        etablissement = ?, filiere = ?, niveau = ?, type_stage = ?, stage_debut = ?, stage_fin = ?,
                        duree_semaines = ?, domaine = ?, lettre_motivation = ?, cv_path = ?, reco_path = ?,
                        statut = 'mis_a_jour', last_submitted_at = NOW()
                    WHERE user_id = ?
                ");
                $updateStage->execute([
                    $nomPrenom,
                    $email,
                    $telephone !== '' ? $telephone : null,
                    $dateNaissance !== '' ? $dateNaissance : null,
                    $etablissement !== '' ? $etablissement : null,
                    $filiere !== '' ? $filiere : null,
                    $niveau !== '' ? $niveau : null,
                    $typeStage !== '' ? $typeStage : null,
                    $dateDebut !== '' ? $dateDebut : null,
                    $dateFin !== '' ? $dateFin : null,
                    $dureeSemaines,
                    $domaine !== '' ? $domaine : null,
                    $lettrePath,
                    $cvPath,
                    $recoPath,
                    $targetUserId
                ]);
            } else {
                $insertStage = $pdo->prepare("
                    INSERT INTO demandes_stage (
                        user_id, nom_prenom, email, telephone, date_naissance,
                        etablissement, filiere, niveau, type_stage, stage_debut, stage_fin,
                        duree_semaines, domaine, lettre_motivation, cv_path, reco_path,
                        statut, last_submitted_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'soumis', NOW())
                ");
                $insertStage->execute([
                    $targetUserId,
                    $nomPrenom,
                    $email,
                    $telephone !== '' ? $telephone : null,
                    $dateNaissance !== '' ? $dateNaissance : null,
                    $etablissement !== '' ? $etablissement : null,
                    $filiere !== '' ? $filiere : null,
                    $niveau !== '' ? $niveau : null,
                    $typeStage !== '' ? $typeStage : null,
                    $dateDebut !== '' ? $dateDebut : null,
                    $dateFin !== '' ? $dateFin : null,
                    $dureeSemaines,
                    $domaine !== '' ? $domaine : null,
                    $lettrePath,
                    $cvPath,
                    $recoPath
                ]);
            }

            $pdo->commit();

            $confirmationEmailSent = sendStageSubmissionConfirmationEmail($email, $nomPrenom);

            if ($isNewUser && $tempPassword !== null) {
                sendStageAccountEmail($email, $nomPrenom, $tempPassword);
            }

            $swalType = 'success';
            $swalTitle = 'Demande prise en compte';
            $swalMessage = "Votre demande de stage a bien ete prise en compte. Vous recevrez un email de confirmation.";
            if (!$confirmationEmailSent) {
                error_log('demande_de_stage: confirmation email not sent for ' . $email);
                $swalType = 'warning';
                $swalTitle = 'Demande enregistree';
                $swalMessage = "Votre demande est enregistree, mais l'email de confirmation n'a pas pu etre envoye pour le moment.";
            }

            $clearFormAfterSubmit = true;
            $existingStage = null;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $stageErrors[] = $e->getMessage();
            error_log('demande_de_stage submit error: ' . $e->getMessage());
        }
    }
} 

if (!empty($stageErrors)) {
    $swalType = 'error';
    $swalTitle = 'Erreur';
    $swalMessage = implode("\n", $stageErrors);
}

$prefill = $clearFormAfterSubmit
    ? [
        'nom_prenom' => '',
        'date_naissance' => '',
        'telephone' => '',
        'email' => $isLoggedInUser ? $currentUserEmail : '',
        'etablissement' => '',
        'filiere' => '',
        'niveau' => '',
        'type_stage' => '',
        'domaine' => '',
        'date_debut' => '',
        'date_fin' => ''
    ]
    : [
        'nom_prenom' => $existingStage['nom_prenom'] ?? ($_POST['nom_prenom'] ?? ''),
        'date_naissance' => $existingStage['date_naissance'] ?? ($_POST['date_naissance'] ?? ''),
        'telephone' => $existingStage['telephone'] ?? ($_POST['telephone'] ?? ''),
        'email' => $existingStage['email'] ?? ($currentUserEmail !== '' ? $currentUserEmail : ($_POST['email'] ?? '')),
        'etablissement' => $existingStage['etablissement'] ?? ($_POST['etablissement'] ?? ''),
        'filiere' => $existingStage['filiere'] ?? ($_POST['filiere'] ?? ''),
        'niveau' => $existingStage['niveau'] ?? ($_POST['niveau'] ?? ''),
        'type_stage' => $existingStage['type_stage'] ?? ($_POST['type_stage'] ?? ''),
        'domaine' => $existingStage['domaine'] ?? ($_POST['domaine'] ?? ''),
        'date_debut' => $existingStage['stage_debut'] ?? ($_POST['date_debut'] ?? ''),
        'date_fin' => $existingStage['stage_fin'] ?? ($_POST['date_fin'] ?? '')
    ];
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="UTF-8">
      <!-- Global site tag (gtag.js) - Google Analytics -->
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
<meta name="keywords" content="application, site web, Developpement, hebergement web, professionnelles, natives, referencement, android, ios, cameroun, yaoundÃƒÂ©,  informatique, dÃƒÂ©veloppeur, dÃƒÂ©veloppement logiciel, programmation, langage de programmation, apps, codage, analyses de donnÃƒÂ©es, automatisation, systÃƒÂ¨mes informatiques, systÃƒÂ¨mes d'exploitation, rÃƒÂ©seaux informatiques, cloud computing, bases de donnÃƒÂ©es, comptabilitÃƒÂ© informatique, web dÃƒÂ©veloppement, internet des objets, intelligence artificielle.">
<meta name="dc.description" content="GHOSTROAR DIGITAL est une entreprise spécialisé dans le dÃƒÂ©veloppement d'applications (iOS, Android, Windows & Web), dans la sÃƒÂ©curitÃƒÂ© informatique, l'hÃƒÂ©bergement web, le service Cloud, le Community Management, le referencement et la redaction web SEO."/>
<meta name="dc.relation" content="https://www.ghostroar.com/index.php
"/>
<meta name="dc.source" content="https://www.ghostroar.com/"/>
<meta name="dc.language" content="fr_FR"/>
<meta name="description" content="GHOSTROAR DIGITAL est une entreprise spécialisé dans le développement d'applications (iOS, Android, Windows & Web), dans la sÃƒÂ©curitÃƒÂ© informatique, l'hÃƒÂ©bergement web, le service Cloud, le Community Management, le referencement et la redaction web SEO.
DÃƒÂ©veloppement informatique Ã¢â‚¬â€œ Notre ÃƒÂ©quipe fournit des solutions informatiques innovantes et rentables ÃƒÂ  des entreprises et des individus du monde entier. Notre groupe d'experts spÃƒÂ©cialistes de l'ingÃƒÂ©nierie logicielle et de l'informatique vise ÃƒÂ  amÃƒÂ©liorer votre productivitÃƒÂ© et ÃƒÂ  vous offrir les derniÃƒÂ¨res technologies pour vous aider ÃƒÂ  rÃƒÂ©ussir."/>
<meta name="robots" content="index, follow"/>
<meta name="googlebot" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1"/>
<meta name="bingbot" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1"/>
<link rel="canonical" href="https://www.ghostroar.com/index.php"/>
<meta property="og:url" content="https://www.ghostroar.com/index.php"/><meta property="og:site_name" content="Ghostroar Digital"/>
<meta property="og:locale" content="fr_FR"/>
<meta property="og:type" content="article"/>
<meta property="og:title" content="DÃƒÂ©veloppement d'applications Professionnelles et natives au Cameroun"/>
<meta property="og:description" content="GHOSTROAR DIGITAL est une entreprise spécialisé dans le dÃƒÂ©veloppement d'applications (iOS, Android, Windows & Web), dans la sÃƒÂ©curitÃƒÂ© informatique, l'hÃƒÂ©bergement web, le service Cloud, le Community Management, le referencement et la redaction web SEO."/>
<meta property="og:image" content="https://ghostroar.com/assets/images/service/app_service2.jpg"/>
<meta property="og:image:secure_url" content="https://ghostroar.com/assets/images/service/app_service2.jpg"/>
<meta property="og:image:width" content="1024"/>
<meta property="og:image:height" content="547"/>
<meta name="twitter:card" content="summary"/>
<meta name="twitter:title" content="Développement d'applications Professionnelles et natives au Cameroun"/>
<meta name="twitter:description" content="GHOSTROAR DIGITAL est une entreprise spÃƒÂ©cialisÃƒÂ© dans le dÃƒÂ©veloppement d'applications (iOS, Android, Windows & Web), dans la sÃƒÂ©curitÃƒÂ© informatique, l'hÃƒÂ©bergement web, le service Cloud, le Community Management, le referencement et la redaction web SEO."/>
<meta name="twitter:image" content="https://ghostroar.com/assets/images/service/app_service2.jpg"/>
    
	<!---google fonts hear-->
	<link href="https://fonts.googleapis.com/css?family=Roboto&display=swap" rel="stylesheet">
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <!--font awesome css-->
	<link rel="stylesheet" href="assets/css/all.min.css">
	<!--animate css hear-->
	<link rel="stylesheet" href="assets/css/animate.css">
	<!-- light_case css -->
	<link rel="stylesheet" href="assets/css/lightcase.css">
	<!--swiper css-->
	<link rel="stylesheet" href="assets/css/swiper.min.css">
	<!-- shortcut image png is loaded -->
	<link rel="shortcut icon" href="assets/images/logo/app.png">
	<!-- style CSS is loaded -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Styles CSS pour le slider -->
    <style>
        .articles-slider {
            padding: 80px 0;
            background: #f8f9fa;
        }
        
        .articles-slider .section-title {
            text-align: center;
            margin-bottom: 50px;
        }
        
        .articles-slider .section-title h2 {
            font-size: 36px;
            font-weight: 700;
            color: #333;
            margin-bottom: 15px;
        }
        
        .articles-slider .section-title p {
            color: #666;
            font-size: 18px;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .article-slide {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 100%;
        }
        
        .article-slide:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }
        
        .article-image {
            height: 250px;
            overflow: hidden;
        }
        
        .article-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .article-slide:hover .article-image img {
            transform: scale(1.05);
        }
        
        .article-content {
            padding: 25px;
        }
        
        .article-category {
            display: inline-block;
            background: linear-gradient(to right, #0ea603, #0cc20e);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 15px;
            text-transform: uppercase;
        }
        
        .article-title {
            font-size: 20px;
            font-weight: 700;
            color: #333;
            margin-bottom: 15px;
            line-height: 1.4;
        }
        
        .article-excerpt {
            color: #666;
            font-size: 15px;
            line-height: 1.6;
            margin-bottom: 20px;
        }
        
        .article-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 20px;
            border-top: 1px solid #eee;
            margin-top: 20px;
        }
        
        .article-date {
            color: #888;
            font-size: 14px;
        }
        
        .article-date i {
            margin-right: 5px;
            color: #0ea603;
        }
        
        .read-more-btn {
            background: linear-gradient(to right, #0ea603, #0cc20e);
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 25px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }
        
        .read-more-btn:hover {
            background: linear-gradient(to right, #0cc20e, #0ea603);
            color: white;
            text-decoration: none;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(14, 166, 3, 0.3);
        }
        
        .articles-slider-container {
            position: relative;
        }
        
        .swiper-button-next,
        .swiper-button-prev {
            background: white;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .swiper-button-next:after,
        .swiper-button-prev:after {
            font-size: 20px;
            color: #0ea603;
        }
        
        .swiper-button-next:hover,
        .swiper-button-prev:hover {
            background: #0ea603;
            transform: scale(1.1);
        }
        
        .swiper-button-next:hover:after,
        .swiper-button-prev:hover:after {
            color: white;
        }
        
        .swiper-pagination-bullet {
            width: 12px;
            height: 12px;
            background: #ddd;
            opacity: 1;
        }
        
        .swiper-pagination-bullet-active {
            background: #0ea603;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .articles-slider {
                padding: 60px 0;
            }
            
            .articles-slider .section-title h2 {
                font-size: 28px;
            }
            
            .articles-slider .section-title p {
                font-size: 16px;
            }
            
            .article-title {
                font-size: 18px;
            }
            
            .article-excerpt {
                font-size: 14px;
            }
            
            .swiper-button-next,
            .swiper-button-prev {
                display: none;
            }
        }
        
        @media (max-width: 576px) {
            .articles-slider {
                padding: 40px 0;
            }
            
            .articles-slider .section-title h2 {
                font-size: 24px;
            }
            
            .article-content {
                padding: 20px;
            }
            
            .article-image {
                height: 200px;
            }
        }
    </style>

	<title>Ghostroar | DÃƒÂ©veloppement d'Applications</title>
	<meta name="google-site-verification" content="CmeFnTO5ScUF8xPDNfstg8Ofj-0GPRs5je3p5MM-yIY" />
    <style>
      .radial-fab {
        position: fixed;
        right: 24px;
        bottom: 24px;
        z-index: 9999;
        --fab-ease: cubic-bezier(0.2, 0.9, 0.2, 1.15);
      }

      .scroll-top.style-2 {
        right: 24px !important;
        bottom: 10px !important;
        z-index: 9998 !important;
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

      .radial-fab-toggle:hover {
        transform: translateY(-3px) scale(1.03);
        box-shadow: 0 20px 36px rgba(10, 125, 2, 0.44);
      }

      .radial-fab.open .radial-fab-toggle {
        transform: rotate(45deg);
      }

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
        transition:
          transform 0.44s var(--fab-ease),
          opacity 0.26s ease,
          box-shadow 0.22s ease;
      }

      .radial-fab-item:hover {
        box-shadow: 0 14px 30px rgba(2, 6, 23, 0.24);
      }

      .radial-fab-item i {
        color: #0ea603;
        font-size: 14px;
      }

      .radial-fab-shop-icon {
        width: 18px;
        height: 18px;
        object-fit: contain;
        display: block;
      }

      .radial-fab-devis-icon {
        width: 18px;
        height: 18px;
        object-fit: contain;
        display: block;
      }

      .radial-fab-stage-icon {
        width: 18px;
        height: 18px;
        object-fit: contain;
        display: block;
      }

      .radial-fab-item.shop {
        width: 46px;
        min-width: 46px;
        height: 46px;
        padding: 0;
        border-radius: 50%;
        justify-content: center;
        gap: 0;
      }

      .radial-fab-item.shop span {
        max-width: 0;
        opacity: 0;
        overflow: hidden;
        white-space: nowrap;
        transition: max-width 0.2s ease, opacity 0.2s ease, margin-left 0.2s ease;
        margin-left: 0;
      }

      .radial-fab-item.shop:hover {
        min-width: 132px;
        width: auto;
        padding: 0 16px;
        border-radius: 999px;
        justify-content: flex-start;
      }

      .radial-fab-item.shop:hover span {
        max-width: 64px;
        opacity: 1;
        margin-left: 8px;
      }

      .radial-fab-item.devis {
        width: 46px;
        min-width: 46px;
        height: 46px;
        padding: 0;
        border-radius: 50%;
        justify-content: center;
        gap: 0;
      }

      .radial-fab-item.devis span {
        max-width: 0;
        opacity: 0;
        overflow: hidden;
        white-space: nowrap;
        transition: max-width 0.2s ease, opacity 0.2s ease, margin-left 0.2s ease;
        margin-left: 0;
      }

      .radial-fab-item.devis:hover {
        min-width: 132px;
        width: auto;
        padding: 0 16px;
        border-radius: 999px;
        justify-content: flex-start;
      }

      .radial-fab-item.devis:hover span {
        max-width: 64px;
        opacity: 1;
        margin-left: 8px;
      }

      .radial-fab-item.stage {
        width: 46px;
        min-width: 46px;
        height: 46px;
        padding: 0;
        border-radius: 50%;
        justify-content: center;
        gap: 0;
      }

      .radial-fab-item.stage span {
        max-width: 0;
        opacity: 0;
        overflow: hidden;
        white-space: nowrap;
        transition: max-width 0.2s ease, opacity 0.2s ease, margin-left 0.2s ease;
        margin-left: 0;
      }

      .radial-fab-item.stage:hover {
        min-width: 210px;
        width: auto;
        padding: 0 16px;
        border-radius: 999px;
        justify-content: flex-start;
      }

      .radial-fab-item.stage:hover span {
        max-width: 150px;
        opacity: 1;
        margin-left: 8px;
      }

      .radial-fab.open .radial-fab-item {
        opacity: 1;
        pointer-events: auto;
        animation: radialFabPop 0.42s var(--fab-ease) both;
        z-index: 1;
      }

      .radial-fab.open .radial-fab-item.stage { z-index: 2; }
      .radial-fab.open .radial-fab-item.devis { z-index: 3; }
      .radial-fab.open .radial-fab-item.shop { z-index: 4; }

      .radial-fab.open .radial-fab-item:hover,
      .radial-fab.open .radial-fab-item:focus-visible {
        z-index: 20;
      }

      .radial-fab.open .radial-fab-item.shop {
        transform: translate(-22px, -74px) scale(1);
        transition-delay: 0.02s;
        animation-delay: 0.02s;
      }

      .radial-fab.open .radial-fab-item.devis {
        transform: translate(-86px, -46px) scale(1);
        transition-delay: 0.06s;
        animation-delay: 0.06s;
      }

      .radial-fab.open .radial-fab-item.stage {
        transform: translate(-112px, 0) scale(1);
        transition-delay: 0.1s;
        animation-delay: 0.1s;
      }

      @keyframes radialFabPop {
        0% {
          opacity: 0;
          transform: translate(0, 0) scale(0.4);
        }
        70% {
          opacity: 1;
        }
        78% {
          transform: translate(var(--tx, 0), var(--ty, 0)) scale(1.06);
        }
        100% {
          transform: translate(var(--tx, 0), var(--ty, 0)) scale(1);
        }
      }

      .radial-fab.open .radial-fab-item.shop { --tx: -22px; --ty: -66px; }
      .radial-fab.open .radial-fab-item.devis { --tx: -86px; --ty: -46px; }
      .radial-fab.open .radial-fab-item.stage { --tx: -112px; --ty: 0; }

      @media (max-width: 768px) {
        .radial-fab {
          right: 16px;
          bottom: 16px;
        }

        .scroll-top.style-2 {
          right: 16px !important;
          bottom: 8px !important;
        }

        .radial-fab-toggle {
          width: 56px;
          height: 56px;
        }

        .radial-fab-item {
          min-width: 118px;
          height: 42px;
          font-size: 12px;
        }

        .radial-fab-item.shop {
          width: 42px;
          min-width: 42px;
          height: 42px;
        }

        .radial-fab-item.shop:hover {
          min-width: 118px;
          padding: 0 14px;
        }

        .radial-fab-item.devis {
          width: 42px;
          min-width: 42px;
          height: 42px;
        }

        .radial-fab-item.devis:hover {
          min-width: 118px;
          padding: 0 14px;
        }

        .radial-fab-item.stage {
          width: 42px;
          min-width: 42px;
          height: 42px;
        }

        .radial-fab-item.stage:hover {
          min-width: 170px;
          padding: 0 14px;
        }

        .radial-fab.open .radial-fab-item.shop {
          transform: translate(-16px, -66px) scale(1);
          --tx: -16px;
          --ty: -66px;
        }

        .radial-fab.open .radial-fab-item.devis {
          transform: translate(-70px, -38px) scale(1);
          --tx: -70px;
          --ty: -38px;
        }

        .radial-fab.open .radial-fab-item.stage {
          transform: translate(-95px, 0) scale(1);
          --tx: -95px;
          --ty: 0;
        }
      }
    </style>
  </head>
  <body data-spy="scroll" class="p-0 style-1 overflow-auto">
	 <style>
                        @keyframes blink {
                          0% {opacity:1;}
                          50% {opacity: 0;}}
                        .blink{animation: blink 5s infinite;}

                        @keyframes blink2 {
                          0% {opacity:1;}
                          50% {opacity: 0;}}
                        .blink2{animation: blink 1s infinite;}


    /* Bouton Shop Fixe */
.shop-fixed-button {
    position: fixed;
    left: 20px;
    top: 50%;
    transform: translateY(-50%);
    z-index: 9998;
    background: linear-gradient(135deg, #0ea603 0%, #0cc20e 100%);
    color: white;
    border: none;
    padding: 15px 20px;
    border-radius: 50px;
    font-weight: 700;
    font-size: 16px;
    text-transform: uppercase;
    cursor: pointer;
    box-shadow: 0 10px 30px rgba(14, 166, 3, 0.3);
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    animation: pulse 2s infinite;
}

.shop-fixed-button:hover {
    background: linear-gradient(135deg, #0cc20e 0%, #0ea603 100%);
    transform: translateY(-50%) scale(1.05);
    box-shadow: 0 15px 40px rgba(14, 166, 3, 0.4);
    color: white;
    text-decoration: none;
}

.shop-fixed-button:active {
    transform: translateY(-50%) scale(0.95);
}

.shop-fixed-button i {
    font-size: 20px;
}

/* Animation pulse */
@keyframes pulse {
    0% {
        box-shadow: 0 10px 30px rgba(14, 166, 3, 0.3);
    }
    50% {
        box-shadow: 0 10px 30px rgba(14, 166, 3, 0.6);
    }
    100% {
        box-shadow: 0 10px 30px rgba(14, 166, 3, 0.3);
    }
}

/* Badge pour nouvelles promotions (optionnel) */
.shop-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #ff4757;
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    font-size: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    animation: bounce 2s infinite;
}

@keyframes bounce {
    0%, 100% {
        transform: scale(1);
    }
    50% {
        transform: scale(1.1);
    }
}

/* Version mobile */
@media (max-width: 768px) {
    .shop-fixed-button {
        left: 10px;
        padding: 12px 15px;
        font-size: 14px;
        gap: 8px;
    }
    
    .shop-fixed-button span {
        display: none; /* Cacher le texte sur mobile si vous voulez juste l'icÃƒÂ´ne */
    }
    
    .shop-fixed-button i {
        font-size: 18px;
    }
    
    /* Alternative: Montrer le texte sous forme de badge */
    .shop-fixed-button.mobile-version {
        flex-direction: column;
        padding: 10px 12px;
        gap: 5px;
    }
    
    .shop-fixed-button.mobile-version span {
        display: block;
        font-size: 10px;
    }
}

/* Pour les ÃƒÂ©crans trÃƒÂ¨s petits */
@media (max-width: 480px) {
    .shop-fixed-button {
        padding: 10px;
        left: 5px;
    }
    
    .shop-fixed-button i {
        font-size: 16px;
    }
}



/* Version alternative avec icÃƒÂ´ne animÃƒÂ©e */
.shop-fixed-button-alt {
    position: fixed;
    left: 20px;
    bottom: 20px;  /* Ã¢â€ Â NOUVEAU : positionnÃƒÂ© ÃƒÂ  20px du bas */
    top: auto;     /* Ã¢â€ Â ANNULE la propriÃƒÂ©tÃƒÂ© top */
    transform: none; /* Ã¢â€ Â PLUS besoin de centrage vertical */
    z-index: 9998;
    background: linear-gradient(135deg, #0ea603 0%, #0cc20e 100%);
    color: white;
    border: none;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    cursor: pointer;
    box-shadow: 0 10px 30px rgba(14, 166, 3, 0.3);
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    animation: float 3s ease-in-out infinite;
}

@keyframes float {
    0% {
        transform: translateY(0px);
    }
    50% {
        transform: translateY(-10px);
    }
    100% {
        transform: translateY(0px);
    }
}

.shop-fixed-button-alt:hover {
    background: linear-gradient(135deg, #0cc20e 0%, #0ea603 100%);
    width: 180px;
    border-radius: 50px;
    box-shadow: 0 15px 40px rgba(14, 166, 3, 0.4);
    /* transform: translateY(-50%) scale(1.05); Ã¢â€ Â Ãƒâ‚¬ RETIRER */
}

.shop-fixed-button-alt:hover .cart-icon {
    margin-right: 10px;
}

.shop-fixed-button-alt:hover .shop-label {
    opacity: 1;
    transform: translateX(0);
    width: auto;
}

.cart-icon {
    font-size: 24px;
    transition: all 0.3s ease;
}

.shop-label {
    opacity: 0;
    width: 0;
    overflow: hidden;
    font-weight: 700;
    font-size: 16px;
    text-transform: uppercase;
    transition: all 0.3s ease;
    transform: translateX(-10px);
    white-space: nowrap;
}

/* Badge de notification */
.notification-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #ff4757;
    color: white;
    border-radius: 50%;
    width: 25px;
    height: 25px;
    font-size: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    animation: pulse 1.5s infinite;
}

@media (max-width: 768px) {
    .shop-fixed-button-alt {
        left: 10px;
        width: 50px;
        height: 50px;
    }
    
    .cart-icon {
        font-size: 20px;
    }
}
</style>



	<!-- preloader start here -->
	<div class="preloader">
		<div class="preloader-inner">
			<div class="preloader-icon">
				<span></span>
				<span></span>
			</div>
		</div>
	</div>









	<!-- preloader ending here -->
	
<!--  cookies start -->
<script>
/*
* The JS file - shows a cookie pop up on the website in 1 sec. And then write a cookie about visiting the website.
*/
"use strict";

var btz_cookie_popup_html = `
<div id="btz-cookie-popup">
  <div class="btz-cookie-popup__c-p-card btz-cookie-popup__card">
    <div class="btz-cookie-popup__c-p-close btz-cookie-popup--close"></div>
    <div class="btz-cookie-popup__content">
      <img class="img-fluid" src="assets/images/logo/app.png" width="50" alt="Ghostroar">
      <h3>Nous utilisons des Cookies</h3>
      <p>Pour vous assurer toujours une meilleure expÃƒÂ©rience sur notre plateforme.</p>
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
<!--  cookies end -->
	
<?php
include 'include/header.php';
?>

<header class="stage-empty-header" aria-hidden="true"></header>

<section class="stage-request py-5">
  <div class="container">
    <div class="text-center mb-5">
      <h2 class="mb-3">Demande de stage</h2>
      <!-- <p class="mb-0">Veuillez renseigner toutes les informations demandées.</p> -->
    </div>

    <form action="" method="post" enctype="multipart/form-data" id="stageRequestForm">
      <input type="hidden" name="stage_action" value="submit_stage">
      <div class="row justify-content-center stage-steps-row" id="stageStepsRow">
        <div class="col-lg-4 col-md-6 mb-4 stage-step-card is-visible" data-step="1">
          <div class="card shadow-sm w-100 border-0">
            <div class="card-body">
              <h5 class="card-title mb-4">Informations personnelles</h5>

              <div class="form-group mb-3">
                <label for="nom_prenom">Nom et prénom</label>
                <input type="text" class="form-control" id="nom_prenom" name="nom_prenom" placeholder="Ex: Jean Dupont" value="<?php echo htmlspecialchars((string)$prefill['nom_prenom'], ENT_QUOTES, 'UTF-8'); ?>" required>
              </div>

              <div class="form-group mb-3">
                <label for="date_naissance">Date de naissance</label>
                <input type="date" class="form-control" id="date_naissance" name="date_naissance" value="<?php echo htmlspecialchars((string)$prefill['date_naissance'], ENT_QUOTES, 'UTF-8'); ?>" required>
              </div>

              <div class="form-group mb-3">
                <label for="telephone">Numéro de téléphone</label>
                <input type="tel" class="form-control" id="telephone" name="telephone" placeholder="Ex: +237 6XX XX XX XX" value="<?php echo htmlspecialchars((string)$prefill['telephone'], ENT_QUOTES, 'UTF-8'); ?>" required>
              </div>

              <div class="form-group mb-0">
                <label for="email">Email</label>
                <input type="email" class="form-control" id="email" name="email" placeholder="Ex: nom@email.com" value="<?php echo htmlspecialchars((string)$prefill['email'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo $isLoggedInUser ? 'readonly' : ''; ?> required>
              </div>

              <div class="stage-step-actions">
                <button type="button" class="btn btn-success px-4 py-2 stage-next-btn" data-current-step="1" data-next-step="2">Suivant</button>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-4 col-md-6 mb-4 stage-step-card" data-step="2">
          <div class="card shadow-sm w-100 border-0">
            <div class="card-body">
              <h5 class="card-title mb-4">Informations académiques</h5>

              <div class="form-group mb-3">
                <label for="etablissement">Nom de l'établissement</label>
                <input type="text" class="form-control" id="etablissement" name="etablissement" value="<?php echo htmlspecialchars((string)$prefill['etablissement'], ENT_QUOTES, 'UTF-8'); ?>" required>
              </div>

              <div class="form-group mb-3">
                <label for="filiere">Filière</label>
                <input type="text" class="form-control" id="filiere" name="filiere" value="<?php echo htmlspecialchars((string)$prefill['filiere'], ENT_QUOTES, 'UTF-8'); ?>" required>
              </div>

              <div class="form-group mb-3">
                <label for="niveau">Niveau</label>
                <input type="text" class="form-control" id="niveau" name="niveau" placeholder="Ex: Licence 3" value="<?php echo htmlspecialchars((string)$prefill['niveau'], ENT_QUOTES, 'UTF-8'); ?>" required>
              </div>

              <div class="form-group mb-3">
                <label for="type_stage">Type de stage</label>
                <select class="form-control" id="type_stage" name="type_stage" required>
                  <option value="" <?php echo ((string)$prefill['type_stage'] === '') ? 'selected' : ''; ?> disabled>Sélectionner</option>
                  <option value="academique" <?php echo ((string)$prefill['type_stage'] === 'academique') ? 'selected' : ''; ?>>Stage académique</option>
                  <option value="professionnel" <?php echo ((string)$prefill['type_stage'] === 'professionnel') ? 'selected' : ''; ?>>Stage professionnel</option>
                </select>
              </div>

              <div class="form-group mb-0">
                <label for="domaine">Domaine</label>
                <input type="text" class="form-control" id="domaine" name="domaine" placeholder="Ex: Développement Web" value="<?php echo htmlspecialchars((string)$prefill['domaine'], ENT_QUOTES, 'UTF-8'); ?>" required>
              </div>

              <div class="stage-step-actions">
                <button type="button" class="btn btn-success px-4 py-2 stage-next-btn" data-current-step="2" data-next-step="3">Suivant</button>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-4 col-md-12 mb-4 stage-step-card" data-step="3">
          <div class="card shadow-sm w-100 border-0">
            <div class="card-body">
              <h5 class="card-title mb-4">Informations de stage et documents</h5>

              <div class="form-group mb-3">
                <label for="date_debut">Date de début de stage</label>
                <input type="date" class="form-control" id="date_debut" name="date_debut" value="<?php echo htmlspecialchars((string)$prefill['date_debut'], ENT_QUOTES, 'UTF-8'); ?>" required>
              </div>

              <div class="form-group mb-3">
                <label for="date_fin">Date de fin de stage</label>
                <input type="date" class="form-control" id="date_fin" name="date_fin" value="<?php echo htmlspecialchars((string)$prefill['date_fin'], ENT_QUOTES, 'UTF-8'); ?>" required>
              </div>

              <div class="form-group mb-3">
                <label for="lettre_motivation">Lettre de motivation</label>
                <div class="stage-file-upload">
                  <input type="file" class="stage-file-input" id="lettre_motivation" name="lettre_motivation" accept=".pdf,.doc,.docx" required>
                  <label for="lettre_motivation" class="stage-file-button">
                    <i class="fas fa-upload"></i> Choisir un fichier
                  </label>
                  <span class="stage-file-name" id="lettre_motivation_name">Aucun fichier sélectionné</span>
                </div>
              </div>

              <div class="form-group mb-3">
                <label for="cv">CV</label>
                <div class="stage-file-upload">
                  <input type="file" class="stage-file-input" id="cv" name="cv" accept=".pdf,.doc,.docx" required>
                  <label for="cv" class="stage-file-button">
                    <i class="fas fa-upload"></i> Choisir un fichier
                  </label>
                  <span class="stage-file-name" id="cv_name">Aucun fichier sélectionné</span>
                </div>
              </div>

              <div class="form-group mb-0">
                <label for="lettre_recommandation">Lettre de recommandation de l'établissement</label>
                <div class="stage-file-upload">
                  <input type="file" class="stage-file-input" id="lettre_recommandation" name="lettre_recommandation" accept=".pdf,.doc,.docx" required>
                  <label for="lettre_recommandation" class="stage-file-button">
                    <i class="fas fa-upload"></i> Choisir un fichier
                  </label>
                  <span class="stage-file-name" id="lettre_recommandation_name">Aucun fichier sélectionné</span>
                </div>
              </div>

              <div class="stage-step-actions">
                <button type="submit" class="btn btn-success px-4 py-2">Soumettre le formulaire</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </form>
  </div>
</section>

<style>
  .stage-empty-header {
    width: 100%;
    height: 100px;
    background: #0ea603;
    position: absolute;
    top: 0;
    left: 0;
    z-index: 0;
    pointer-events: none;
  }

  .stage-request {
    background: #f8f9fa;
    margin-top: 100px;
    position: relative;
    z-index: 1;
  }

  .stage-request .card {
    border-radius: 14px;
  }

  .stage-step-card {
    display: none !important;
  }

  .stage-step-card.is-visible {
    display: flex !important;
  }

  .stage-step-card.is-zoom-in {
    animation: stageZoomIn 0.55s ease both;
  }

  .stage-step-card.is-drop-in {
    animation: stageDropIn 0.65s cubic-bezier(0.2, 0.8, 0.2, 1) both;
  }

  @keyframes stageZoomIn {
    0% {
      opacity: 0;
      transform: scale(0.75);
    }
    100% {
      opacity: 1;
      transform: scale(1);
    }
  }

  @keyframes stageDropIn {
    0% {
      opacity: 0;
      transform: translateY(-40px);
    }
    100% {
      opacity: 1;
      transform: translateY(0);
    }
  }

  .stage-request .card-title {
    font-weight: 700;
    color: #0ea603;
  }

  .stage-request label {
    font-weight: 600;
    font-size: 14px;
    color: #333;
  }

  .stage-request .form-control {
    border-radius: 10px;
    min-height: 42px;
  }

  .stage-file-upload {
    border: 1px solid #d8e2ea;
    border-radius: 12px;
    background: #ffffff;
    padding: 10px;
    display: flex;
    align-items: center;
    gap: 10px;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
  }

  .stage-file-upload:focus-within {
    border-color: #0ea603;
    box-shadow: 0 0 0 3px rgba(14, 166, 3, 0.15);
  }

  .stage-file-input {
    position: absolute;
    opacity: 0;
    width: 0.1px;
    height: 0.1px;
    overflow: hidden;
  }

  .stage-file-button {
    margin: 0;
    background: #0ea603;
    color: #ffffff !important;
    border-radius: 999px;
    padding: 8px 14px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    transition: background 0.2s ease, transform 0.2s ease;
  }

  .stage-file-button:hover {
    background: #0b8702;
    color: #ffffff !important;
    transform: translateY(-1px);
  }

  .stage-file-button:focus,
  .stage-file-button:active,
  .stage-file-button i {
    color: #ffffff !important;
  }

  .stage-file-name {
    font-size: 13px;
    color: #6b7280;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    flex: 1;
  }

  .stage-file-name.has-file {
    color: #1f2937;
    font-weight: 600;
  }

  .stage-request .btn-success {
    background: #0ea603;
    border-color: #0ea603;
    border-radius: 999px;
    font-weight: 600;
  }

  .stage-request .btn-success:hover {
    background: #0b8702;
    border-color: #0b8702;
  }

  .stage-step-actions {
    margin-top: 18px;
    padding-top: 14px;
    border-top: 1px solid #eef2f6;
    text-align: right;
  }

  .stage-step-card.is-completed .stage-next-btn {
    display: none !important;
  }

  @media (max-width: 768px) {
    .stage-empty-header {
      height: 340px;
    }

    .stage-request {
      margin-top: 250px;
    }

    .stage-file-upload {
      flex-direction: column;
      align-items: stretch;
    }

    .stage-file-name {
      white-space: normal;
      word-break: break-word;
    }

    .stage-step-actions {
      text-align: center;
    }
  }
</style>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    var fileInputs = document.querySelectorAll('.stage-file-input');

    fileInputs.forEach(function (input) {
      input.addEventListener('change', function () {
        var targetName = document.getElementById(input.id + '_name');
        if (!targetName) return;

        if (input.files && input.files.length > 0) {
          targetName.textContent = input.files[0].name;
          targetName.classList.add('has-file');
        } else {
          targetName.textContent = 'Aucun fichier sélectionné';
          targetName.classList.remove('has-file');
        }
      });
    });

    var stepsRow = document.getElementById('stageStepsRow');
    var nextButtons = document.querySelectorAll('.stage-next-btn');

    function animateStep(stepCard, animationClass) {
      stepCard.classList.remove('is-zoom-in', 'is-drop-in');
      void stepCard.offsetWidth;
      stepCard.classList.add(animationClass);
    }

    function validateStep(currentStep) {
      var currentCard = document.querySelector('.stage-step-card[data-step="' + currentStep + '"]');
      if (!currentCard) return false;

      var requiredFields = currentCard.querySelectorAll('[required]');
      for (var i = 0; i < requiredFields.length; i++) {
        var field = requiredFields[i];
        if (!field.checkValidity()) {
          field.reportValidity();
          field.focus();
          return false;
        }
      }
      return true;
    }

    nextButtons.forEach(function (button) {
      button.addEventListener('click', function () {
        var currentStep = button.getAttribute('data-current-step');
        var nextStep = button.getAttribute('data-next-step');
        var currentCard = document.querySelector('.stage-step-card[data-step="' + currentStep + '"]');

        if (!validateStep(currentStep)) return;

        var nextCard = document.querySelector('.stage-step-card[data-step="' + nextStep + '"]');
        if (!nextCard || nextCard.classList.contains('is-visible')) return;

        if (currentCard) {
          currentCard.classList.add('is-completed');
        }

        nextCard.classList.add('is-visible');

        if (nextStep === '2') {
          animateStep(nextCard, 'is-zoom-in');
        } else if (nextStep === '3') {
          animateStep(nextCard, 'is-drop-in');
        }

        if (window.innerWidth >= 992 && stepsRow) {
          stepsRow.classList.remove('justify-content-center');
        }
      });
    });
  });
</script>

<?php
include 'include/footer.php';
?>
	<!--scroll up-->
	<div class="scroll-top style-2">
		<div class="scrollToTop active">
			<span>
				<i class="fas fa-arrow-up"></i>
			</span>
		</div>
	</div>
	<!--scroll up-->

    <div class="radial-fab" id="radialFab">
      <a href="https://shop.ghostroar.com" target="_blank" rel="noopener noreferrer" class="radial-fab-item shop" aria-label="Shop">
        <img src="icons/3916598.png" alt="Shop" class="radial-fab-shop-icon">
        <span>Shop</span>
      </a>
      <a href="devis.php" class="radial-fab-item devis" aria-label="Devis">
        <img src="icons/3917361.png" alt="Devis" class="radial-fab-devis-icon">
        <span>Devis</span>
      </a>
      <a href="demande_stage.php" class="radial-fab-item stage" aria-label="Demander un stage">
        <img src="icons/3917385.png" alt="Demander un stage" class="radial-fab-stage-icon">
        <span>Demander un stage</span>
      </a>
      <button type="button" class="radial-fab-toggle" id="radialFabToggle" aria-label="Ouvrir les actions rapides" aria-expanded="false">
        <i class="fas fa-plus"></i>
      </button>
    </div>

	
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
	<script src="/script.js"></script>
	<script src="/sw.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

	<?php if ($swalType !== '' && $swalTitle !== '' && $swalMessage !== ''): ?>
	<script>
	  document.addEventListener('DOMContentLoaded', function () {
	    Swal.fire({
	      icon: <?php echo json_encode($swalType); ?>,
	      title: <?php echo json_encode($swalTitle); ?>,
	      text: <?php echo json_encode($swalMessage); ?>,
	      confirmButtonColor: '#0ea603'
	    });
	  });
	</script>
	<?php endif; ?>
    
    <!-- Script pour initialiser le slider -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialiser le slider Swiper
            var articleSwiper = new Swiper('.article-swiper', {
                slidesPerView: 1,
                spaceBetween: 30,
                loop: true,
                autoplay: {
                    delay: 5000,
                    disableOnInteraction: false,
                },
                pagination: {
                    el: '.swiper-pagination',
                    clickable: true,
                },
                navigation: {
                    nextEl: '.swiper-button-next',
                    prevEl: '.swiper-button-prev',
                },
                breakpoints: {
                    640: {
                        slidesPerView: 1,
                        spaceBetween: 20,
                    },
                    768: {
                        slidesPerView: 2,
                        spaceBetween: 30,
                    },
                    1024: {
                        slidesPerView: 3,
                        spaceBetween: 30,
                    },
                }
            });
            
            // Animation au chargement
            setTimeout(function() {
                document.querySelectorAll('.article-slide').forEach(function(slide, index) {
                    setTimeout(function() {
                        slide.style.opacity = '1';
                        slide.style.transform = 'translateY(0)';
                    }, index * 200);
                });
            }, 500);
        });
        
        // Ajouter des styles d'animation pour les slides
        document.querySelectorAll('.article-slide').forEach(function(slide) {
            slide.style.opacity = '0';
            slide.style.transform = 'translateY(20px)';
            slide.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        });
    </script>
    <script>
      (function () {
        var fab = document.getElementById('radialFab');
        var fabToggle = document.getElementById('radialFabToggle');
        if (!fab || !fabToggle) return;

        function closeFab() {
          fab.classList.remove('open');
          fabToggle.setAttribute('aria-expanded', 'false');
        }

        fabToggle.addEventListener('click', function (e) {
          e.stopPropagation();
          var isOpen = fab.classList.toggle('open');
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

