<?php
// config.php - Fichier de configuration complet

// Démarrer la session seulement si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================
// CONFIGURATION DE LA BASE DE DONNÉES
// ============================================

// define('DB_HOST', 'localhost');
// define('DB_NAME', 'ghostroar_article');
// define('DB_USER', 'ghostroar_admin');
// define('DB_PASS', 'LgNSvQaz_@{Fo^B,');


define('DB_HOST', 'localhost');
define('DB_NAME', 'article_publication');
define('DB_USER', 'root');
define('DB_PASS', '');

// Chemin racine de l'application
define('ROOT_PATH', dirname(__FILE__));

// ============================================
// FONCTIONS DE BASE DE DONNÉES
// ============================================

/**
 * Connexion à la base de données
 * @return PDO Instance de connexion PDO
 */
function getConnection() {
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
        return $pdo;
    } catch(PDOException $e) {
        // En production, loguer l'erreur au lieu de l'afficher
        error_log("Erreur de connexion à la base de données: " . $e->getMessage());
        die("Erreur de connexion à la base de données. Veuillez réessayer plus tard.");
    }
}

// ============================================
// FONCTIONS D'AUTHENTIFICATION
// ============================================

/**
 * Vérifier si l'utilisateur est connecté
 * @return bool True si connecté, false sinon
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Vérifier si l'utilisateur a un rôle spécifique
 * @param string $requiredRole Rôle requis
 * @return bool True si l'utilisateur a le rôle, false sinon
 */
function hasRole($requiredRole) {
    return isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === $requiredRole;
}

/**
 * Vérifier le rôle et rediriger si nécessaire
 * @param string $requiredRole Rôle requis pour accéder à la page
 */
function checkRole($requiredRole) {
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header('Location: login.php');
        exit();
    }
    
    if (!hasRole($requiredRole)) {
        // Redirection selon le rôle
        $redirectUrl = 'login.php';
        
        if (isset($_SESSION['user_role'])) {
            switch($_SESSION['user_role']) {
                case 'redacteur':
                    $redirectUrl = 'redacteur.php';
                    break;
                case 'visiteur':
                    $redirectUrl = 'visiteur.php';
                    break;
                case 'admin':
                    $redirectUrl = 'admin.php';
                    break;
            }
        }
        
        $_SESSION['error_message'] = "Accès non autorisé. Vous n'avez pas les permissions nécessaires.";
        header("Location: $redirectUrl");
        exit();
    }
}

/**
 * Vérifier si l'utilisateur peut accéder à une page
 * @param array $allowedRoles Tableau des rôles autorisés
 * @return bool True si l'utilisateur peut accéder, false sinon
 */
function canAccess($allowedRoles) {
    if (!isLoggedIn()) {
        return false;
    }
    return in_array($_SESSION['user_role'], $allowedRoles);
}

/**
 * Rediriger l'utilisateur vers sa page d'accueil selon son rôle
 */
function redirectToHomePage() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
    
    $redirectUrl = 'login.php';
    
    switch($_SESSION['user_role']) {
        case 'redacteur':
            $redirectUrl = 'redacteur.php';
            break;
        case 'visiteur':
            $redirectUrl = 'visiteur.php';
            break;
        case 'admin':
            $redirectUrl = 'admin.php';
            break;
    }
    
    header("Location: $redirectUrl");
    exit();
}

/**
 * Connecter un utilisateur
 * @param array $user Données de l'utilisateur
 */
function loginUser($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_nom'] = $user['nom'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['login_time'] = time();
    
    // Mettre à jour la dernière connexion en base de données
    try {
        $pdo = getConnection();
        $stmt = $pdo->prepare("UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
    } catch(PDOException $e) {
        error_log("Erreur mise à jour dernière connexion: " . $e->getMessage());
    }
}

// ============================================
// FONCTIONS DE VALIDATION
// ============================================

/**
 * Valider un email
 * @param string $email Email à valider
 * @return bool True si l'email est valide, false sinon
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Vérifier la force d'un mot de passe
 * @param string $password Mot de passe à vérifier
 * @return array Tableau avec score et message
 */
function checkPasswordStrength($password) {
    $score = 0;
    $messages = [];
    
    // Longueur minimale (8 caractères)
    if (strlen($password) >= 8) {
        $score++;
    } else {
        $messages[] = "Le mot de passe doit contenir au moins 8 caractères";
    }
    
    // Contient des majuscules
    if (preg_match('/[A-Z]/', $password)) {
        $score++;
    } else {
        $messages[] = "Ajoutez au moins une lettre majuscule";
    }
    
    // Contient des minuscules
    if (preg_match('/[a-z]/', $password)) {
        $score++;
    } else {
        $messages[] = "Ajoutez au moins une lettre minuscule";
    }
    
    // Contient des chiffres
    if (preg_match('/[0-9]/', $password)) {
        $score++;
    } else {
        $messages[] = "Ajoutez au moins un chiffre";
    }
    
    // Contient des caractères spéciaux
    if (preg_match('/[^A-Za-z0-9]/', $password)) {
        $score++;
    } else {
        $messages[] = "Ajoutez au moins un caractère spécial";
    }
    
    // Déterminer le niveau de force
    $strength = 'très faible';
    if ($score >= 4) {
        $strength = 'fort';
    } elseif ($score >= 3) {
        $strength = 'moyen';
    } elseif ($score >= 2) {
        $strength = 'faible';
    }
    
    return [
        'score' => $score,
        'max_score' => 5,
        'strength' => $strength,
        'messages' => $messages,
        'is_strong' => $score >= 4
    ];
}

/**
 * Nettoyer une chaîne de caractères
 * @param string $input Chaîne à nettoyer
 * @return string Chaîne nettoyée
 */
function cleanInput($input) {
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    return $input;
}

/**
 * Valider un nom
 * @param string $nom Nom à valider
 * @return array Tableau avec statut et message d'erreur
 */
function validateName($nom) {
    if (empty($nom)) {
        return ['valid' => false, 'message' => 'Le nom est obligatoire'];
    }
    
    if (strlen($nom) < 2) {
        return ['valid' => false, 'message' => 'Le nom doit contenir au moins 2 caractères'];
    }
    
    if (strlen($nom) > 100) {
        return ['valid' => false, 'message' => 'Le nom ne peut pas dépasser 100 caractères'];
    }
    
    if (!preg_match('/^[a-zA-ZÀ-ÿ\s\-\.\']+$/', $nom)) {
        return ['valid' => false, 'message' => 'Le nom contient des caractères non autorisés'];
    }
    
    return ['valid' => true, 'message' => ''];
}

// ============================================
// FONCTIONS DE SÉCURITÉ
// ============================================

/**
 * Générer un token sécurisé
 * @param int $length Longueur du token
 * @return string Token généré
 */
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Générer un token CSRF
 * @return string Token CSRF
 */
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Vérifier un token CSRF
 * @param string $token Token à vérifier
 * @return bool True si valide, false sinon
 */
function verifyCsrfToken($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Vérifier si une requête est AJAX
 * @return bool True si AJAX, false sinon
 */
function isAjaxRequest() {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

// ============================================
// FONCTIONS D'EMAIL (SIMULATION POUR DÉVELOPPEMENT)
// ============================================

/**
 * Envoyer un email de confirmation (version développement)
 * @param string $email Adresse email du destinataire
 * @param string $nom Nom du destinataire
 * @param string $token Token d'activation
 * @return bool True si l'email est envoyé, false sinon
 */
function sendConfirmationEmail($email, $nom, $token) {
    // En développement, on simule l'envoi d'email
    $subject = "Confirmation de votre compte - Plateforme d'Articles";
    $activationLink = "http://" . $_SERVER['HTTP_HOST'] . "/activate.php?token=" . $token;
    
    $message = "
    <html>
    <head>
        <title>Confirmation de votre compte</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background-color: #4CAF50; color: white; padding: 20px; text-align: center; }
            .content { padding: 30px; background-color: #f9f9f9; }
            .button { display: inline-block; padding: 12px 24px; background-color: #4CAF50; 
                      color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Confirmation de compte</h1>
            </div>
            <div class='content'>
                <h2>Bonjour $nom,</h2>
                <p>Merci de vous être inscrit sur notre plateforme de gestion d'articles.</p>
                <p>Pour activer votre compte, veuillez cliquer sur le bouton ci-dessous :</p>
                <p style='text-align: center;'>
                    <a href='$activationLink' class='button'>Activer mon compte</a>
                </p>
                <p>Si le bouton ne fonctionne pas, vous pouvez copier-coller le lien suivant dans votre navigateur :</p>
                <p style='background-color: #eee; padding: 10px; border-radius: 5px; word-break: break-all;'>
                    $activationLink
                </p>
                <p>Ce lien expirera dans 24 heures.</p>
                <p>Cordialement,<br>L'équipe de la plateforme d'articles</p>
            </div>
            <div class='footer'>
                <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // En développement, on enregistre l'email dans un fichier
    $logFile = ROOT_PATH . '/logs/emails/' . date('Y-m-d') . '.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logEntry = date('Y-m-d H:i:s') . " | To: $email | Subject: $subject\n";
    $logEntry .= "Activation Link: $activationLink\n";
    $logEntry .= str_repeat('-', 80) . "\n";
    
    file_put_contents($logFile, $logEntry, FILE_APPEND);
    
    return true;
}

// ============================================
// FONCTIONS UTILITAIRES
// ============================================

/**
 * Formater une date
 * @param string $date Date à formater
 * @param string $format Format de sortie
 * @return string Date formatée
 */
function formatDate($date, $format = 'd/m/Y H:i') {
    $timestamp = strtotime($date);
    return $timestamp ? date($format, $timestamp) : $date;
}

/**
 * Afficher un message flash
 * @param string $type Type de message (success, error, warning, info)
 * @param string $message Message à afficher
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash_messages'][] = [
        'type' => $type,
        'message' => $message,
        'time' => time()
    ];
}

/**
 * Récupérer et effacer les messages flash
 * @return array Tableau des messages flash
 */
function getFlashMessages() {
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

/**
 * Rediriger avec un message flash
 * @param string $url URL de redirection
 * @param string $type Type de message
 * @param string $message Message à afficher
 */
function redirectWithMessage($url, $type, $message) {
    setFlashMessage($type, $message);
    header("Location: $url");
    exit();
}

/**
 * Vérifier si un fichier est une image
 * @param string $file Chemin du fichier
 * @return bool True si c'est une image, false sinon
 */
function isImage($file) {
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file);
    finfo_close($finfo);
    return in_array($mime, $allowedTypes);
}

/**
 * Vérifier si un fichier est une vidéo
 * @param string $file Chemin du fichier
 * @return bool True si c'est une vidéo, false sinon
 */
function isVideo($file) {
    $allowedTypes = ['video/mp4', 'video/webm', 'video/ogg'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file);
    finfo_close($finfo);
    return in_array($mime, $allowedTypes);
}

/**
 * Télécharger un fichier de manière sécurisée
 * @param array $file Fichier uploadé ($_FILES['nom'])
 * @param string $targetDir Répertoire de destination
 * @param array $allowedTypes Types MIME autorisés
 * @return array Tableau avec statut et chemin du fichier
 */
function uploadFile($file, $targetDir, $allowedTypes = []) {
    $result = [
        'success' => false,
        'message' => '',
        'filepath' => ''
    ];
    
    // Vérifier les erreurs d'upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $result['message'] = "Erreur lors du téléchargement du fichier.";
        return $result;
    }
    
    // Vérifier la taille du fichier (max 5MB)
    $maxSize = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $maxSize) {
        $result['message'] = "Le fichier est trop volumineux (max 5MB).";
        return $result;
    }
    
    // Vérifier le type MIME si spécifié
    if (!empty($allowedTypes)) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mime, $allowedTypes)) {
            $result['message'] = "Type de fichier non autorisé.";
            return $result;
        }
    }
    
    // Créer le répertoire de destination s'il n'existe pas
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    
    // Générer un nom de fichier sécurisé
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $targetPath = $targetDir . '/' . $filename;
    
    // Déplacer le fichier
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        $result['success'] = true;
        $result['filepath'] = $targetPath;
        $result['filename'] = $filename;
    } else {
        $result['message'] = "Erreur lors du déplacement du fichier.";
    }
    
    return $result;
}

// ============================================
// FONCTIONS SPÉCIFIQUES AU PROJET
// ============================================

/**
 * Créer un slug à partir d'une chaîne
 * @param string $string Chaîne à transformer en slug
 * @return string Slug généré
 */
if (!function_exists('createSlug')) {
    function createSlug($string) {
        // Convertir en minuscules
        $slug = strtolower($string);
        
        // Remplacer les caractères spéciaux et accents
        $slug = preg_replace('/[áàâäãå]/u', 'a', $slug);
        $slug = preg_replace('/[éèêë]/u', 'e', $slug);
        $slug = preg_replace('/[íìîï]/u', 'i', $slug);
        $slug = preg_replace('/[óòôöõ]/u', 'o', $slug);
        $slug = preg_replace('/[úùûü]/u', 'u', $slug);
        $slug = preg_replace('/[ç]/u', 'c', $slug);
        $slug = preg_replace('/[ñ]/u', 'n', $slug);
        
        // Remplacer les espaces et caractères non alphanumériques par des tirets
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        
        // Supprimer les tirets en début et fin
        $slug = trim($slug, '-');
        
        return $slug;
    }
}

/**
 * Récupérer toutes les catégories actives
 * @return array Tableau des catégories
 */
if (!function_exists('getAllCategories')) {
    function getAllCategories() {
        $pdo = getConnection();
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE statut = 'active' ORDER BY nom ASC");
        $stmt->execute();
        return $stmt->fetchAll();
    }
}

/**
 * Récupérer une catégorie par son ID
 * @param int $id ID de la catégorie
 * @return array|null Données de la catégorie ou null
 */
if (!function_exists('getCategoryById')) {
    function getCategoryById($id) {
        $pdo = getConnection();
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
}

/**
 * Récupérer une catégorie par son slug
 * @param string $slug Slug de la catégorie
 * @return array|null Données de la catégorie ou null
 */
if (!function_exists('getCategoryBySlug')) {
    function getCategoryBySlug($slug) {
        $pdo = getConnection();
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ? AND statut = 'active'");
        $stmt->execute([$slug]);
        return $stmt->fetch();
    }
}

// ============================================
// FONCTION DE PUBLICATION AUTOMATIQUE DES ARTICLES PROGRAMMÉS
// ============================================

/**
 * Vérifier et publier les articles programmés dont la date est passée
 * @return int Nombre d'articles publiés
 */
function publishScheduledArticles() {
    $pdo = getConnection();
    $publishedCount = 0;
    
    try {
        // Rechercher les articles programmés dont la date est passée
        $stmt = $pdo->prepare("
            SELECT id, titre, date_publication_programmee 
            FROM articles 
            WHERE statut = 'programme' 
            AND date_publication_programmee <= NOW()
        ");
        $stmt->execute();
        $articlesToPublish = $stmt->fetchAll();
        
        if (!empty($articlesToPublish)) {
            $pdo->beginTransaction();
            
            foreach ($articlesToPublish as $article) {
                // Mettre à jour l'article pour le publier
                $stmt = $pdo->prepare("
                    UPDATE articles 
                    SET statut = 'publie', 
                        date_publication_reelle = date_publication_programmee,
                        date_publication_programmee = NULL,
                        date_modification = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$article['id']]);
                
                $publishedCount++;
                
                // Loguer la publication automatique
                error_log("Article publié automatiquement: ID={$article['id']}, Titre=\"{$article['titre']}\", Date programmée={$article['date_publication_programmee']}");
            }
            
            $pdo->commit();
            
            // Si des articles ont été publiés, loguer le résultat
            if ($publishedCount > 0) {
                error_log("Publication automatique: {$publishedCount} article(s) publié(s)");
            }
        }
        
    } catch(PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Erreur lors de la publication automatique des articles: " . $e->getMessage());
    }
    
    return $publishedCount;
}

// ============================================
// INITIALISATION DES VARIABLES GLOBALES
// ============================================

// Initialiser les messages flash s'ils n'existent pas
if (!isset($_SESSION['flash_messages'])) {
    $_SESSION['flash_messages'] = [];
}

// Générer un token CSRF pour les formulaires
if (empty($_SESSION['csrf_token'])) {
    generateCsrfToken();
}

// Définir le fuseau horaire
date_default_timezone_set('Europe/Paris');

// Désactiver l'affichage des erreurs en production
if (isset($_SERVER['APP_ENV']) && $_SERVER['APP_ENV'] === 'production') {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(0);
} else {
    // En développement, afficher toutes les erreurs
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
}

// ============================================
// CONSTANTES DE L'APPLICATION
// ============================================

// Chemins des répertoires
define('UPLOAD_DIR', ROOT_PATH . '/uploads');
define('LOGS_DIR', ROOT_PATH . '/logs');

// Configuration des articles
define('ARTICLES_PER_PAGE', 10);

// Statuts des articles
define('ARTICLE_STATUS_DRAFT', 'brouillon');
define('ARTICLE_STATUS_SCHEDULED', 'programme');
define('ARTICLE_STATUS_PUBLISHED', 'publie');
define('ARTICLE_STATUS_ARCHIVED', 'archive');

// Rôles utilisateurs
define('ROLE_VISITOR', 'visiteur');
define('ROLE_REDACTOR', 'redacteur');
define('ROLE_ADMIN', 'admin');

// ============================================
// FONCTIONS DE DÉBOGAGE (DÉVELOPPEMENT SEULEMENT)
// ============================================

/**
 * Fonction de débogage (développement seulement)
 * @param mixed $data Données à afficher
 * @param bool $die Arrêter l'exécution après affichage
 */
if (!function_exists('debug')) {
    function debug($data, $die = false) {
        if (isset($_SERVER['APP_ENV']) && $_SERVER['APP_ENV'] === 'production') {
            return;
        }
        
        echo '<pre>';
        var_dump($data);
        echo '</pre>';
        
        if ($die) {
            die();
        }
    }
}

/**
 * Loguer une erreur
 * @param string $message Message d'erreur
 * @param array $context Contexte additionnel
 */
if (!function_exists('logError')) {
    function logError($message, $context = []) {
        $logFile = LOGS_DIR . '/errors/' . date('Y-m-d') . '.log';
        $logDir = dirname($logFile);
        
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        $logEntry = date('Y-m-d H:i:s') . " | ERROR: $message";
        if (!empty($context)) {
            $logEntry .= " | Context: " . json_encode($context);
        }
        $logEntry .= "\n";
        
        file_put_contents($logFile, $logEntry, FILE_APPEND);
    }
}

// ============================================
// FONCTION DE SÉCURITÉ CONTRE LES ATTAQUES XSS
// ============================================

/**
 * Échapper les données pour l'affichage HTML
 * @param string $data Données à échapper
 * @return string Données échappées
 */
if (!function_exists('escape')) {
    function escape($data) {
        return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Vérifier si la requête provient du même site (protection CSRF)
 * @return bool True si la requête est valide, false sinon
 */
if (!function_exists('isSameOrigin')) {
    function isSameOrigin() {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        
        if (empty($origin)) {
            return true; // Pas d'origine spécifiée (requête directe)
        }
        
        $parsedOrigin = parse_url($origin);
        $parsedHost = parse_url('http://' . $host);
        
        return ($parsedOrigin['host'] ?? '') === ($parsedHost['host'] ?? '');
    }
}










// ============================================
// FONCTIONS POUR MOT DE PASSE OUBLIÉ
// ============================================

/**
 * Envoyer un email de réinitialisation avec PHPMailer
 * @param string $email Email du destinataire
 * @param string $nom Nom du destinataire
 * @param string $token Token de réinitialisation
 * @return bool True si succès, false sinon
 */
function sendPasswordResetEmailPHPMailer($email, $nom, $token) {
    // Créer le lien de réinitialisation
    $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $token;
    
    try {
        // Charger PHPMailer
        require_once ROOT_PATH . '/PHPMailer/src/Exception.php';
        require_once ROOT_PATH . '/PHPMailer/src/PHPMailer.php';
        require_once ROOT_PATH . '/PHPMailer/src/SMTP.php';
        
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        // Configuration SMTP
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com'; // Serveur SMTP Gmail
        $mail->SMTPAuth = true;
        $mail->Username = 'carelledjeuwou@gmail.com'; // Remplacez par votre email Gmail
        $mail->Password = 'opuo grux nqaq ayuy'; // Remplacez par votre mot de passe d'application
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS; // SSL
        $mail->Port = 465; // Port pour SSL
        
        // Expéditeur et destinataire
        $mail->setFrom('carelledjeuwou@gmail.com', 'Ghostroar');
        $mail->addAddress($email, $nom);
        
        // Contenu
        $mail->isHTML(true);
        $mail->Subject = 'Réinitialisation de votre mot de passe - Ghostroar';
        
        $message = "
        <html>
        <head>
            <title>Réinitialisation de mot de passe</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background-color: #0ea603; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { padding: 30px; background-color: #f9f9f9; }
                .button { display: inline-block; background-color: #0ea603; color: white; 
                          padding: 12px 24px; text-decoration: none; border-radius: 5px; 
                          margin: 20px 0; font-weight: bold; }
                .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
                .link-box { background-color: #eee; padding: 10px; border-radius: 5px; 
                            margin: 20px 0; word-break: break-all; font-family: monospace; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Ghostroar</h1>
                    <h2>Réinitialisation de mot de passe</h2>
                </div>
                <div class='content'>
                    <h3>Bonjour " . htmlspecialchars($nom) . ",</h3>
                    <p>Vous avez demandé à réinitialiser votre mot de passe. Cliquez sur le bouton ci-dessous pour procéder :</p>
                    
                    <div style='text-align: center;'>
                        <a href='$reset_link' class='button'>
                            Réinitialiser mon mot de passe
                        </a>
                    </div>
                    
                    <p>Si le bouton ne fonctionne pas, vous pouvez copier-coller le lien suivant dans votre navigateur :</p>
                    
                    <div class='link-box'>
                        $reset_link
                    </div>
                    
                    <p><strong>Important :</strong> Ce lien expirera dans 1 heure.</p>
                    <p>Si vous n'avez pas demandé cette réinitialisation, veuillez ignorer cet email.</p>
                    
                    <p>Cordialement,<br>
                    <strong>L'équipe Ghostroar</strong></p>
                </div>
                <div class='footer'>
                    <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                    <p>© " . date('Y') . " Ghostroar. Tous droits réservés.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $mail->Body = $message;
        $mail->AltBody = "Bonjour $nom,\n\nPour réinitialiser votre mot de passe, cliquez sur : $reset_link\n\nCe lien expirera dans 1 heure.\n\nCordialement,\nL'équipe Ghostroar";
        
        $mail->send();
        
        // Loguer en développement
        if (in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1'])) {
            $logFile = ROOT_PATH . '/logs/password_reset_emails/' . date('Y-m-d') . '.log';
            $logDir = dirname($logFile);
            
            if (!is_dir($logDir)) {
                mkdir($logDir, 0755, true);
            }
            
            $logEntry = date('Y-m-d H:i:s') . " | To: $email | Nom: $nom\n";
            $logEntry .= "Reset Link: $reset_link\n";
            $logEntry .= "Token: $token\n";
            $logEntry .= "Status: Sent via PHPMailer\n";
            $logEntry .= str_repeat('-', 80) . "\n\n";
            
            file_put_contents($logFile, $logEntry, FILE_APPEND);
            
            // Afficher le lien en développement
            echo "<div style='background-color: #f0f8ff; padding: 15px; border-radius: 5px; margin-top: 10px;'>";
            echo "<strong style='color: #0ea603;'>Mode développement - Lien de réinitialisation :</strong><br>";
            echo "<a href='$reset_link' style='color: #0ea603; word-break: break-all;'>$reset_link</a>";
            echo "</div>";
        }
        
        return true;
        
    } catch (Exception $e) {
        // Loguer l'erreur
        error_log("Erreur PHPMailer: " . $mail->ErrorInfo);
        
        // En développement, afficher le lien
        if (in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1'])) {
            echo "<div style='background-color: #fff3e0; padding: 15px; border-radius: 5px; margin-top: 10px;'>";
            echo "<strong style='color: #f57c00;'>Erreur PHPMailer - Lien de secours :</strong><br>";
            echo "<a href='$reset_link' style='color: #0ea603; word-break: break-all;'>$reset_link</a>";
            echo "<p style='color: #666; font-size: 12px;'>Erreur: " . $mail->ErrorInfo . "</p>";
            echo "</div>";
        }
        
        return false;
    }
}


// ============================================
// FONCTIONS POUR MOT DE PASSE OUBLIÉ
// ============================================

/**
 * Créer une demande de réinitialisation de mot de passe
 * @param string $email Email de l'utilisateur
 * @return array Tableau avec token et date d'expiration
 */
function createPasswordResetRequest($email) {
    $pdo = getConnection();
    
    try {
        // Générer un token unique
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Vérifier si la table existe, sinon la créer
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS password_resets (
                id INT PRIMARY KEY AUTO_INCREMENT,
                email VARCHAR(255) NOT NULL,
                token VARCHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_email (email),
                INDEX idx_token (token),
                INDEX idx_expires_at (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
        
        // Supprimer les anciennes demandes pour cet email
        $stmt = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
        $stmt->execute([$email]);
        
        // Insérer la nouvelle demande
        $stmt = $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
        $stmt->execute([$email, $token, $expires_at]);
        
        return [
            'success' => true,
            'token' => $token,
            'expires_at' => $expires_at
        ];
        
    } catch(PDOException $e) {
        error_log("Erreur création reset password: " . $e->getMessage());
        return [
            'success' => false,
            'error' => "Erreur technique"
        ];
    }
}

/**
 * Vérifier si un token de réinitialisation est valide
 * @param string $token Token à vérifier
 * @return array|null Données de la demande ou null si invalide
 */
function verifyPasswordResetToken($token) {
    $pdo = getConnection();
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW()");
        $stmt->execute([$token]);
        return $stmt->fetch();
        
    } catch(PDOException $e) {
        error_log("Erreur vérification token: " . $e->getMessage());
        return null;
    }
}

/**
 * Réinitialiser le mot de passe d'un utilisateur
 * @param string $email Email de l'utilisateur
 * @param string $newPassword Nouveau mot de passe
 * @return bool True si succès, false sinon
 */
function resetUserPassword($email, $newPassword) {
    $pdo = getConnection();
    
    try {
        // Hasher le nouveau mot de passe
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        // Mettre à jour le mot de passe
        $stmt = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ? WHERE email = ?");
        $stmt->execute([$hashedPassword, $email]);
        
        // Supprimer toutes les demandes de réinitialisation pour cet email
        $stmt = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
        $stmt->execute([$email]);
        
        return true;
        
    } catch(PDOException $e) {
        error_log("Erreur réinitialisation password: " . $e->getMessage());
        return false;
    }
}

/**
 * Vérifier si l'utilisateur existe et est actif
 * @param string $email Email de l'utilisateur
 * @return array|null Données de l'utilisateur ou null
 */
function getUserByEmail($email) {
    $pdo = getConnection();
    
    try {
        $stmt = $pdo->prepare("SELECT id, nom, email FROM utilisateurs WHERE email = ? AND statut = 'actif'");
        $stmt->execute([$email]);
        return $stmt->fetch();
        
    } catch(PDOException $e) {
        error_log("Erreur récupération utilisateur: " . $e->getMessage());
        return null;
    }
}



// stage


$content = [
    // Bannière
    'banner_title' => 'Développement D\'Applications',
    'banner_description' => 'Rejoignez Ghostroar Digital pour une expérience de stage enrichissante dans le domaine du digital. Développez vos compétences avec des projets concrets et des mentors expérimentés.',
    'banner_button_1' => 'Postuler maintenant',
    'banner_button_2' => 'Voir nos stagiaires',
    
    // Métadonnées
    'meta_title' => 'Stages Académiques et Professionnels | Ghostroar Digital',
    'meta_description' => 'Rejoignez Ghostroar Digital pour une expérience de stage enrichissante. Développez vos compétences avec des projets concrets et des mentors expérimentés.',
    
    // Procédure
    'procedure_title' => 'Comment postuler ?',
    'procedure_description' => 'Pour postuler à un stage chez Ghostroar Digital, votre dossier doit comprendre :',
    'documents_title' => '📋 Documents requis',
    
    // Exigences
    'requirement_1' => 'D\'une demande écrite ou saisie adressée au Directeur Général',
    'requirement_2' => 'D\'une photocopie de votre CNI (Carte Nationale d\'Identité)',
    'requirement_3' => 'D\'un certificat de scolarité pour les stages académiques',
    'requirement_4' => 'D\'une lettre de recommandation ou de motivation',
    'requirement_5' => 'Et enfin d\'un CV (Curriculum Vitae)',
    
    // Modes de dépôt
    'modes_title' => '📬 Modes de dépôt',
    'online_title' => 'En ligne',
    'online_description' => 'Envoyez votre dossier complet par email à :',
    'presentiel_title' => 'En présentiel',
    'presentiel_description' => 'Déposez votre dossier à notre siège :',
    
    // Contact
    'address' => 'Yaoundé, Cameroon',
    'email' => 'stage@ghostroar.com',
    'hours' => 'Lundi - Vendredi, 8h - 17h',
    'contact_title' => 'Prêt à rejoindre notre équipe ?',
    'contact_description' => 'Envoyez votre candidature dès maintenant et commencez votre parcours chez Ghostroar Digital.',
    
    // Statistiques
    'stats_title' => 'Nos stagiaires en chiffres',
    'show_stats' => '1',
    'show_filters' => '1',
    
    // Pagination
    'items_per_page' => '9'
];

// Fonction pour sécuriser l'affichage
function safeDisplay($key, $default = '') {
    global $content;
    return isset($content[$key]) ? htmlspecialchars($content[$key]) : $default;
}

// Récupération des données depuis la base de données (exemple)
try {
    // $pdo = new PDO('mysql:host=localhost;dbname=votre_db', 'username', 'password');
    // $stmt = $pdo->query("SELECT * FROM page_contents WHERE page = 'stage'");
    // $dbContent = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // if ($dbContent) {
    //     $content = array_merge($content, $dbContent);
    // }
} catch (Exception $e) {
    // Log l'erreur mais continue avec les valeurs par défaut
    error_log('Erreur DB: ' . $e->getMessage());
}



// ============================================
// CONFIGURATION PHP POUR UPLOAD DE VIDÉOS
// ============================================
function configureUploadSettings() {
    // Augmenter les limites pour les vidéos
    ini_set('upload_max_filesize', '500M');
    ini_set('post_max_size', '510M');
    ini_set('max_execution_time', '300');
    ini_set('max_input_time', '300');
    ini_set('memory_limit', '512M');
    
    // Activer les logs d'upload
    ini_set('file_uploads', 'On');
    ini_set('upload_tmp_dir', sys_get_temp_dir());
    
    error_log("=== CONFIG UPLOAD ===");
    error_log("upload_max_filesize: " . ini_get('upload_max_filesize'));
    error_log("post_max_size: " . ini_get('post_max_size'));
    error_log("max_execution_time: " . ini_get('max_execution_time'));
    error_log("memory_limit: " . ini_get('memory_limit'));
    error_log("upload_tmp_dir: " . ini_get('upload_tmp_dir'));
    error_log("=== FIN CONFIG UPLOAD ===");
}

// Appeler la fonction au début de votre script
configureUploadSettings();
?>