<?php
// cron_publish_articles.php
require_once 'config.php';

$pdo = getConnection();

// Trouver tous les articles programmés dont l'heure est passée
$stmt = $pdo->prepare("
    SELECT id, titre, date_publication_programmee 
    FROM articles 
    WHERE statut = 'programme' 
    AND date_publication_programmee IS NOT NULL 
    AND date_publication_programmee <= NOW()
    AND valide = 'approuve'
");

$stmt->execute();
$articles = $stmt->fetchAll();

foreach ($articles as $article) {
    // Publier l'article
    $stmt = $pdo->prepare("
        UPDATE articles 
        SET statut = 'publié', 
            date_publication_reelle = date_publication_programmee,
            date_publication_programmee = NULL,
            date_modification = NOW()
        WHERE id = ?
    ");
    
    $stmt->execute([$article['id']]);
    
    echo "Article ID {$article['id']} publié à {$article['date_publication_programmee']}\n";
}