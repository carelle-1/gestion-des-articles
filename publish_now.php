<?php
session_start();
require_once 'config.php';

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['article_id'])) {
    $article_id = intval($_POST['article_id']);
    
    try {
        $pdo = getConnection();
        
        // Vérifier si l'article existe et est programmé
        $stmt = $pdo->prepare("SELECT statut FROM articles WHERE id = ? AND id_redacteur = ?");
        $stmt->execute([$article_id, $_SESSION['user_id']]);
        $article = $stmt->fetch();
        
        if (!$article) {
            echo json_encode(['success' => false, 'message' => 'Article non trouvé']);
            exit();
        }
        
        if ($article['statut'] !== 'programme') {
            echo json_encode(['success' => false, 'message' => 'Cet article n\'est pas programmé']);
            exit();
        }
        
        // Publier l'article maintenant
        $stmt = $pdo->prepare("UPDATE articles SET 
            statut = 'publie', 
            date_publication_reelle = NOW(),
            date_publication_programmee = NULL,
            date_modification = NOW()
            WHERE id = ?");
        
        if ($stmt->execute([$article_id])) {
            echo json_encode(['success' => true, 'message' => 'Article publié avec succès']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Erreur lors de la publication']);
        }
        
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Requête invalide']);
}