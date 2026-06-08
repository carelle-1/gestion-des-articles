<?php
// upload_handler.php
require_once 'config.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'redacteur') {
    echo json_encode(['success' => false, 'error' => 'Non autorisé']);
    exit;
}

$response = ['success' => false, 'error' => ''];

try {
    // Vérifier si c'est un upload de vidéo
    if (isset($_FILES['videos']) && isset($_POST['article_id'])) {
        $article_id = (int)$_POST['article_id'];
        
        if ($article_id <= 0) {
            $response['error'] = 'ID article invalide';
            echo json_encode($response);
            exit;
        }
        
        // Traiter chaque vidéo
        $videos = $_FILES['videos'];
        
        for ($i = 0; $i < count($videos['name']); $i++) {
            if ($videos['error'][$i] === UPLOAD_ERR_OK) {
                // Appeler votre fonction uploadMedia
                require_once 'redacteur.php'; // Inclure les fonctions
                $result = uploadMedia($videos, $i, $article_id, 'video', $pdo);
                
                if ($result) {
                    $response['success'] = true;
                    $response['path'] = $result['path'];
                    $response['name'] = $result['name'];
                } else {
                    $response['error'] = 'Erreur lors de l\'upload';
                }
            }
        }
    }
} catch (Exception $e) {
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
?>