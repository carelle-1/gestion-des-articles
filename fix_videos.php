<?php
require_once 'config.php';

$pdo = getConnection();

// Récupérer tous les articles
$stmt = $pdo->query("SELECT id, contenu FROM articles");
$articles = $stmt->fetchAll();

foreach ($articles as $article) {
    $fixedContent = fixVideoDisplayInContent($article['contenu']);
    
    if ($fixedContent !== $article['contenu']) {
        $updateStmt = $pdo->prepare("UPDATE articles SET contenu = ? WHERE id = ?");
        $updateStmt->execute([$fixedContent, $article['id']]);
        echo "Article #{$article['id']} corrigé<br>";
    }
}

echo "Correction terminée !";
?>