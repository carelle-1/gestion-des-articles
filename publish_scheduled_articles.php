<?php
// publish_scheduled_articles.php
require_once 'config.php';

$pdo = getConnection();

// Récupérer les articles programmés dont la date est passée et qui sont validés
$stmt = $pdo->prepare("
    SELECT id, titre, statut, date_publication_programmee, valide 
    FROM articles 
    WHERE statut = 'programme' 
    AND valide = 'approuve'
    AND date_publication_programmee <= NOW()
    AND (date_publication_reelle IS NULL OR date_publication_reelle > date_publication_programmee)
");

$stmt->execute();
$articles = $stmt->fetchAll();

foreach ($articles as $article) {
    // Publier l'article
    $stmt = $pdo->prepare("
        UPDATE articles 
        SET statut = 'publié', 
            date_publication_reelle = NOW(),
            date_modification = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$article['id']]);
    
    // Log de l'action
    error_log("Article publié automatiquement: " . $article['titre'] . " (ID: " . $article['id'] . ")");
}

echo count($articles) . " article(s) publié(s) automatiquement.";