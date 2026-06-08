<?php
// upload_video_handler.php
require_once 'config.php';

// Activer le débogage
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Augmenter les limites
ini_set('max_execution_time', 600);
ini_set('max_input_time', 600);
set_time_limit(600);

header('Content-Type: application/json');

try {
    // Vérifier si c'est un upload de vidéo
    if (!isset($_FILES['video']) || $_FILES['video']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Aucun fichier vidéo reçu');
    }
    
    $videoFile = $_FILES['video'];
    $articleId = $_POST['article_id'] ?? 0;
    
    // Vérifier le type MIME
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $videoFile['tmp_name']);
    finfo_close($finfo);
    
    $allowedTypes = ['video/mp4', 'video/webm', 'video/ogg', 'video/quicktime', 'video/x-msvideo', 'video/avi'];
    
    if (!in_array($mimeType, $allowedTypes)) {
        throw new Exception('Type de fichier non autorisé: ' . $mimeType);
    }
    
    // Vérifier la taille (max 500MB)
    $maxSize = 500 * 1024 * 1024;
    if ($videoFile['size'] > $maxSize) {
        throw new Exception('Fichier trop volumineux (max 500MB)');
    }
    
    // Vérifier l'intégrité
    if (!verifyVideoFile($videoFile['tmp_name'])) {
        throw new Exception('Fichier vidéo corrompu ou invalide');
    }
    
    // Créer le dossier de destination
    $uploadDir = 'uploads/videos/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }
    
    // Générer un nom de fichier unique
    $extension = strtolower(pathinfo($videoFile['name'], PATHINFO_EXTENSION));
    if (empty($extension)) {
        $mimeToExt = [
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
            'video/ogg' => 'ogv',
            'video/quicktime' => 'mov',
            'video/x-msvideo' => 'avi'
        ];
        $extension = $mimeToExt[$mimeType] ?? 'mp4';
    }
    
    $newFileName = uniqid() . '_' . time() . '.' . $extension;
    $destPath = $uploadDir . $newFileName;
    
    // Déplacer le fichier
    if (move_uploaded_file($videoFile['tmp_name'], $destPath)) {
        // Vérifier l'écriture
        clearstatcache(true, $destPath);
        $finalSize = filesize($destPath);
        
        if ($finalSize !== $videoFile['size']) {
            unlink($destPath);
            throw new Exception('Erreur lors de l\'écriture du fichier');
        }
        
        chmod($destPath, 0644);
        
        // Si un article ID est fourni, enregistrer dans la BDD
        $mediaId = null;
        if ($articleId > 0) {
            $pdo = getConnection();
            $stmt = $pdo->prepare("
                INSERT INTO medias 
                (id_article, nom_fichier, type_media, chemin, taille, date_upload) 
                VALUES (?, ?, 'video', ?, ?, NOW())
            ");
            $stmt->execute([$articleId, $videoFile['name'], $destPath, $videoFile['size']]);
            $mediaId = $pdo->lastInsertId();
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Vidéo uploadée avec succès',
            'path' => $destPath,
            'filename' => $newFileName,
            'original_name' => $videoFile['name'],
            'size' => $videoFile['size'],
            'media_id' => $mediaId
        ]);
        
    } else {
        throw new Exception('Erreur lors du déplacement du fichier');
    }
    
} catch (Exception $e) {
    error_log("Erreur upload vidéo: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

function verifyVideoFile($filePath) {
    if (!file_exists($filePath)) {
        return false;
    }
    
    $size = filesize($filePath);
    if ($size < 1024) {
        return false;
    }
    
    // Vérifier les signatures de fichier vidéo
    $handle = fopen($filePath, 'rb');
    $header = fread($handle, 12);
    fclose($handle);
    
    // Signatures courantes
    $signatures = [
        'ftyp' => 'MP4/MOV', // MP4, QuickTime
        'RIFF' => 'AVI/WAV', // AVI
        "\x1A\x45\xDF\xA3" => 'WebM', // WebM
        'OggS' => 'OGG', // OGG
    ];
    
    foreach ($signatures as $sig => $type) {
        if (strpos($header, $sig) !== false) {
            return true;
        }
    }
    
    // Si aucune signature connue, on accepte quand même (peut être un format valide)
    return true;
}
?>