<?php
// upload_media.php - Gestion des uploads de médias
require_once 'config.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Non autorisé']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || (!isset($_FILES['file']) && !isset($_FILES['upload']))) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Requête invalide']);
    exit;
}

$file = isset($_FILES['file']) ? $_FILES['file'] : $_FILES['upload'];
$fileType = explode('/', $file['type'])[0];

// Déterminer le type et le dossier
if ($fileType === 'image') {
    $uploadDir = 'uploads/images/';
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize = 5 * 1024 * 1024; // 5MB
} elseif ($fileType === 'video') {
    $uploadDir = 'uploads/videos/';
    $allowedTypes = ['video/mp4', 'video/webm', 'video/ogg', 'video/quicktime'];
    $maxSize = 50 * 1024 * 1024; // 50MB
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Type de fichier non supporté']);
    exit;
}

// Vérifier la taille
if ($file['size'] > $maxSize) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Fichier trop volumineux']);
    exit;
}

// Vérifier le type MIME
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, $allowedTypes)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Type de fichier non autorisé']);
    exit;
}

// Créer le dossier s'il n'existe pas
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Générer un nom unique
$fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$newFileName = uniqid() . '_' . time() . '.' . $fileExtension;
$destPath = $uploadDir . $newFileName;

// Déplacer le fichier
if (move_uploaded_file($file['tmp_name'], $destPath)) {
    chmod($destPath, 0644);
    
    // Récupérer l'URL de base
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $domain = $_SERVER['HTTP_HOST'];
    $base_url = $protocol . $domain . '/';
    
    echo json_encode([
        'success' => true,
        'url' => $base_url . $destPath,
        'path' => $destPath,
        'filename' => $newFileName
    ]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Erreur lors de l\'upload']);
}
?>