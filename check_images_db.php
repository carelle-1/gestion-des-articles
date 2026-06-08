<?php
require_once 'conn.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Check articles table
    echo "<h2>Articles with image_principale:</h2>";
    $stmt = $pdo->query("SELECT id, titre, image_principale FROM articles WHERE image_principale IS NOT NULL AND image_principale != '' LIMIT 10");
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($articles as $article) {
        echo "<p><strong>{$article['titre']}</strong>: {$article['image_principale']}</p>";
        $path = $article['image_principale'];
        if (file_exists($path)) {
            echo "<span style='color: green;'>✓ Exists</span><br>";
        } else {
            echo "<span style='color: red;'>✗ Not found</span><br>";
        }
    }

    // Check medias table
    echo "<h2>Medias:</h2>";
    $stmt = $pdo->query("SELECT id_article, nom_fichier, chemin, type_media FROM medias LIMIT 10");
    $medias = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($medias as $media) {
        echo "<p>Article {$media['id_article']}: {$media['nom_fichier']} -> {$media['chemin']}</p>";
        if (file_exists($media['chemin'])) {
            echo "<span style='color: green;'>✓ Exists</span><br>";
        } else {
            echo "<span style='color: red;'>✗ Not found</span><br>";
        }
    }

} catch(PDOException $e) {
    echo "Erreur : " . $e->getMessage();
}
?>