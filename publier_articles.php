<?php
// publier_articles.php - À exécuter via cron job
require_once 'config.php';

$pdo = getConnection();

// Récupérer les articles programmés dont la date est passée
$currentDateTime = date('Y-m-d H:i:s');
$stmt = $pdo->prepare("
    SELECT * FROM articles 
    WHERE statut = 'programme' 
    AND date_publication_programmee <= ? 
    AND date_publication_programmee IS NOT NULL
");
$stmt->execute([$currentDateTime]);
$articlesAPublier = $stmt->fetchAll();

// Publier chaque article
foreach ($articlesAPublier as $article) {
    try {
        $stmt = $pdo->prepare("
            UPDATE articles 
            SET statut = 'publie', 
                date_publication_reelle = ? 
            WHERE id = ?
        ");
        $stmt->execute([$currentDateTime, $article['id']]);
        
        // Log de la publication
        error_log("Article publié : " . $article['titre'] . " - " . $currentDateTime);
    } catch(PDOException $e) {
        error_log("Erreur publication article " . $article['id'] . " : " . $e->getMessage());
    }
}

echo count($articlesAPublier) . " article(s) publié(s) automatiquement.";
?>