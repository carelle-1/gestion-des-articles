<?php
// Script pour corriger les noms de fichiers dans la base
// $host = 'localhost';
// $dbname = 'article_publication';
// $username = 'root';
// $password = '';

require_once 'conn.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo '<!DOCTYPE html>
    <html>
    <head>
        <title>Correction Base Images</title>
        <style>
            body { font-family: Arial; padding: 20px; }
            table { border-collapse: collapse; width: 100%; margin: 20px 0; }
            th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
            th { background: #f5f5f5; }
            .success { color: green; }
            .error { color: red; }
            .warning { color: orange; }
            button { padding: 10px 20px; background: #0ea603; color: white; border: none; cursor: pointer; }
            button:hover { background: #0d9502; }
        </style>
    </head>
    <body>
    <h1>Correction des noms de fichiers dans la base</h1>';
    
    // 1. Lister tous les fichiers dans uploads/images
    $uploadDir = 'uploads/images/';
    $fichiersExistants = [];
    
    if (is_dir($uploadDir)) {
        $files = scandir($uploadDir);
        foreach ($files as $file) {
            if ($file != '.' && $file != '..') {
                $fichiersExistants[] = $file;
            }
        }
    }
    
    echo "<p><strong>Fichiers trouvés dans $uploadDir :</strong> " . count($fichiersExistants) . "</p>";
    
    // 2. Récupérer tous les articles avec leurs médias
    $query = "
        SELECT 
            a.id as article_id,
            a.titre,
            a.date_publication_reelle,
            m.id as media_id,
            m.nom_fichier as nom_actuel
        FROM articles a
        LEFT JOIN medias m ON a.id = m.id_article
        WHERE a.statut = 'publié'
        ORDER BY a.date_publication_reelle DESC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo '<form method="POST" action="">';
    echo '<input type="hidden" name="action" value="corriger">';
    echo '<table>';
    echo '<tr>
            <th>Article ID</th>
            <th>Titre</th>
            <th>Date Publication</th>
            <th>Media ID</th>
            <th>Nom actuel (base)</th>
            <th>Fichiers disponibles</th>
            <th>Sélectionner</th>
          </tr>';
    
    foreach ($articles as $article) {
        echo '<tr>';
        echo '<td>' . $article['article_id'] . '</td>';
        echo '<td>' . htmlspecialchars($article['titre']) . '</td>';
        echo '<td>' . $article['date_publication_reelle'] . '</td>';
        echo '<td>' . $article['media_id'] . '</td>';
        echo '<td class="' . (empty($article['nom_actuel']) ? 'error' : '') . '">' 
             . htmlspecialchars($article['nom_actuel']) . '</td>';
        
        echo '<td>';
        echo '<select name="nouveau_fichier[' . $article['media_id'] . ']" style="width:100%">';
        echo '<option value="">-- Sélectionner un fichier --</option>';
        
        // Afficher les fichiers disponibles
        foreach ($fichiersExistants as $fichier) {
            $selected = '';
            // Essayer de faire correspondre par date/timestamp
            $articleTimestamp = strtotime($article['date_publication_reelle']);
            
            // Extraire le timestamp du nom de fichier (ex: 692d7b4eed5a4_1764588366.jpg)
            if (preg_match('/_(\d{10})\./', $fichier, $matches)) {
                $fileTimestamp = $matches[1];
                // Si les timestamps sont proches (±2 jours), pré-sélectionner
                if (abs($fileTimestamp - $articleTimestamp) < 172800) {
                    $selected = 'selected';
                }
            }
            
            echo '<option value="' . $fichier . '" ' . $selected . '>' . $fichier . '</option>';
        }
        echo '</select>';
        echo '</td>';
        
        echo '<td><input type="checkbox" name="corriger[]" value="' . $article['media_id'] . '"></td>';
        echo '</tr>';
    }
    
    echo '</table>';
    echo '<br><button type="submit">Mettre à jour les sélections</button>';
    echo '</form>';
    
    // 3. Traiter la mise à jour
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'corriger') {
        if (isset($_POST['corriger']) && isset($_POST['nouveau_fichier'])) {
            $updated = 0;
            $errors = 0;
            
            foreach ($_POST['corriger'] as $mediaId) {
                if (!empty($_POST['nouveau_fichier'][$mediaId])) {
                    $nouveauNom = $_POST['nouveau_fichier'][$mediaId];
                    
                    // Vérifier que le fichier existe
                    if (file_exists($uploadDir . $nouveauNom)) {
                        $updateQuery = "UPDATE medias SET nom_fichier = :nouveau_nom WHERE id = :id";
                        $updateStmt = $pdo->prepare($updateQuery);
                        $updateStmt->execute([
                            ':nouveau_nom' => $nouveauNom,
                            ':id' => $mediaId
                        ]);
                        
                        if ($updateStmt->rowCount() > 0) {
                            echo '<p class="success">✓ Media ID ' . $mediaId . ' mis à jour : ' . $nouveauNom . '</p>';
                            $updated++;
                        } else {
                            echo '<p class="error">✗ Erreur mise à jour Media ID ' . $mediaId . '</p>';
                            $errors++;
                        }
                    } else {
                        echo '<p class="error">✗ Fichier non trouvé : ' . $nouveauNom . '</p>';
                        $errors++;
                    }
                }
            }
            
            echo '<h2 class="success">Résultat : ' . $updated . ' fichiers mis à jour, ' . $errors . ' erreurs</h2>';
        }
    }
    
    echo '</body></html>';
    
} catch(PDOException $e) {
    echo "Erreur : " . $e->getMessage();
}
?>