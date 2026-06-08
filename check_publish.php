<?php
// check_publish.php - Vérifier et publier les articles programmés via AJAX
require_once 'config.php';

$response = ['success' => false, 'message' => '', 'published' => 0];

try {
    // Vérifier et publier les articles programmés
    $publishedCount = publishScheduledArticles();
    
    if ($publishedCount > 0) {
        $response['success'] = true;
        $response['published'] = $publishedCount;
        $response['message'] = "$publishedCount article(s) publié(s) automatiquement.";
    } else {
        $response['success'] = true;
        $response['message'] = "Aucun article à publier.";
    }
    
} catch(Exception $e) {
    $response['message'] = "Erreur: " . $e->getMessage();
}

header('Content-Type: application/json');
echo json_encode($response);
?>