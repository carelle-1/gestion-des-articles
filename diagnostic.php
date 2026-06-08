<?php
// diagnostic.php - Script pour diagnostiquer les problèmes d'images
// $host = 'localhost';
// $dbname = 'article_publication';
// $username = 'root';
// $password = '';


require_once 'conn.php';

echo "<h1>Diagnostic des Images</h1>";

// 1. Test de connexion à la base de données
echo "<h2>1. Test de connexion à la base</h2>";
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p style='color:green;'>✓ Connexion à la base de données réussie</p>";
    
    // Récupérer des articles
    $query = "SELECT a.id, a.titre, m.nom_fichier FROM articles a LEFT JOIN medias m ON a.id = m.id_article LIMIT 5";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>" . count($results) . " articles trouvés</p>";
    
} catch(PDOException $e) {
    echo "<p style='color:red;'>✗ Erreur de connexion : " . $e->getMessage() . "</p>";
    exit;
}

// 2. Vérifier le dossier uploads/images
echo "<h2>2. Vérification du dossier uploads/images</h2>";
$uploadPath = 'uploads/images/';
$absolutePath = $_SERVER['DOCUMENT_ROOT'] . '/uploads/images/';

echo "<p>Chemin relatif : $uploadPath</p>";
echo "<p>Chemin absolu : $absolutePath</p>";

if (is_dir($uploadPath)) {
    echo "<p style='color:green;'>✓ Le dossier existe (chemin relatif)</p>";
} elseif (is_dir($absolutePath)) {
    echo "<p style='color:green;'>✓ Le dossier existe (chemin absolu)</p>";
    $uploadPath = $absolutePath;
} else {
    echo "<p style='color:red;'>✗ Le dossier n'existe pas</p>";
    
    // Essayer de créer le dossier
    if (mkdir('uploads/images/', 0777, true)) {
        echo "<p style='color:green;'>✓ Dossier créé avec succès</p>";
    } else {
        echo "<p style='color:red;'>✗ Impossible de créer le dossier</p>";
    }
}

// 3. Lister les fichiers dans uploads/images
echo "<h2>3. Contenu du dossier uploads/images</h2>";
if (is_dir($uploadPath)) {
    $files = scandir($uploadPath);
    $imageFiles = array_filter($files, function($file) {
        return $file != '.' && $file != '..' && preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $file);
    });
    
    if (count($imageFiles) > 0) {
        echo "<p style='color:green;'>✓ " . count($imageFiles) . " images trouvées</p>";
        echo "<ul>";
        foreach ($imageFiles as $file) {
            $filePath = 'uploads/images/' . $file;
            $exists = file_exists($filePath);
            $color = $exists ? 'green' : 'red';
            echo "<li style='color:$color;'>$file - " . ($exists ? 'Existe' : 'N\'existe pas') . "</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color:orange;'>⚠ Aucune image trouvée dans le dossier</p>";
    }
}

// 4. Vérifier les permissions
echo "<h2>4. Vérification des permissions</h2>";
if (is_dir('uploads/images/')) {
    $perms = substr(sprintf('%o', fileperms('uploads/images/')), -4);
    echo "<p>Permissions du dossier : $perms</p>";
    
    if ($perms >= '0755') {
        echo "<p style='color:green;'>✓ Permissions correctes</p>";
    } else {
        echo "<p style='color:red;'>✗ Permissions insuffisantes (nécessite 0755 ou 0777)</p>";
    }
}

// 5. Tester l'accès à une image
echo "<h2>5. Test d'accès aux images</h2>";
if (isset($results[0]['nom_fichier']) && !empty($results[0]['nom_fichier'])) {
    $testFile = $results[0]['nom_fichier'];
    $testPaths = [
        'uploads/images/' . $testFile,
        'uploads\\images\\' . $testFile,
        '../uploads/images/' . $testFile,
        './uploads/images/' . $testFile
    ];
    
    foreach ($testPaths as $path) {
        $exists = file_exists($path);
        $color = $exists ? 'green' : 'red';
        echo "<p style='color:$color;'>$path - " . ($exists ? '✓ Existe' : '✗ N\'existe pas') . "</p>";
        
        if ($exists) {
            // Tester l'accès via URL
            $url = 'http://' . $_SERVER['HTTP_HOST'] . '/' . $path;
            echo "<p>Test URL : <a href='$url' target='_blank'>$url</a></p>";
            
            // Afficher l'image
            echo "<p>Aperçu :</p>";
            echo "<img src='$path' style='max-width:200px;border:1px solid #ccc;' onerror='this.style.display=\"none\";'>";
        }
    }
}

// 6. Vérifier la configuration serveur
echo "<h2>6. Configuration serveur</h2>";
echo "<p>Document Root : " . $_SERVER['DOCUMENT_ROOT'] . "</p>";
echo "<p>Script courant : " . __FILE__ . "</p>";
echo "<p>URL courante : http://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'] . "</p>";

// 7. Solution rapide - créer un lien symbolique si nécessaire
echo "<h2>7. Solution rapide</h2>";
echo "<p>Si vos images sont ailleurs, créez un lien :</p>";
echo "<pre>";
echo "// Dans le terminal :\n";
echo "mkdir -p uploads/images\n";
echo "// Copiez vos images dans uploads/images/\n";
echo "</pre>";

?>
<h2>Instructions pour résoudre le problème :</h2>
<ol>
    <li>Vérifiez que vos images sont bien dans <code>uploads/images/</code></li>
    <li>Vérifiez les noms de fichiers (respect de la casse, pas d'espaces)</li>
    <li>Vérifiez les permissions : <code>chmod 755 uploads/images/</code></li>
    <li>Testez directement une image : <a href="uploads/images/" target="_blank">Ouvrir le dossier</a></li>
</ol>