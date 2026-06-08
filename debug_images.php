<?php
// Connexion à la base de données
// $host = 'localhost';
// $dbname = 'article_publication';
// $username = 'root';
// $password = '';

require_once 'conn.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Récupérer les images
    $query = "SELECT nom_fichier FROM medias LIMIT 5";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $medias = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    echo "Erreur de connexion : " . $e->getMessage();
    $medias = [];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Débogage Images</title>
</head>
<body>
    <h1>Débogage des chemins d'images</h1>
    
    <?php if (!empty($medias)): ?>
        <h2>Images trouvées dans la base :</h2>
        <ul>
            <?php foreach ($medias as $media): ?>
                <li><?php echo htmlspecialchars($media['nom_fichier']); ?></li>
                
                <?php 
                $possiblePaths = [
                    'uploads/' . $media['nom_fichier'],
                    'assets/images/' . $media['nom_fichier'],
                    'assets/images/articles/' . $media['nom_fichier'],
                    'images/' . $media['nom_fichier'],
                    'uploads/images/' . $media['nom_fichier'],
                    '../uploads/' . $media['nom_fichier'],
                    '../assets/images/' . $media['nom_fichier']
                ];
                ?>
                
                <ul>
                    <?php foreach ($possiblePaths as $path): ?>
                        <li>
                            <?php echo $path; ?> - 
                            <?php if (file_exists($path)): ?>
                                <span style="color: green;">✓ Existe</span>
                                <br>
                                <img src="<?php echo $path; ?>" style="max-width: 100px; max-height: 100px;">
                            <?php else: ?>
                                <span style="color: red;">✗ N'existe pas</span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <hr>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>Aucune image trouvée dans la base.</p>
    <?php endif; ?>
    
    <h2>Structure du dossier :</h2>
    <pre>
    <?php
    function listDirectory($dir, $depth = 0) {
        $indent = str_repeat('  ', $depth);
        if (is_dir($dir)) {
            $files = scandir($dir);
            foreach ($files as $file) {
                if ($file != '.' && $file != '..') {
                    $path = $dir . '/' . $file;
                    echo $indent . $file . "\n";
                    if (is_dir($path) && $depth < 3) {
                        listDirectory($path, $depth + 1);
                    }
                }
            }
        }
    }
    
    listDirectory('.');
    ?>
    </pre>
</body>
</html>