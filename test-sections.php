<?php
// test-sections.php - Tester les sections d'une page
require_once 'functions.php';

$page_type = $_GET['page'] ?? 'host';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test des sections - <?php echo htmlspecialchars($page_type); ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .section { 
            margin: 10px 0; 
            padding: 15px; 
            border: 1px solid #ddd;
            border-radius: 5px;
            background: #f9f9f9;
        }
        .section-key { 
            font-weight: bold; 
            color: #0ea603;
            font-size: 1.2em;
        }
        .section-content { 
            margin: 10px 0;
            padding: 10px;
            background: white;
            border: 1px solid #eee;
        }
        .image-preview {
            max-width: 200px;
            max-height: 150px;
            border: 1px solid #ccc;
            margin: 10px 0;
        }
        .exists { color: green; }
        .missing { color: red; }
    </style>
</head>
<body>
    <h1>Test des sections - Page <?php echo htmlspecialchars($page_type); ?></h1>
    
    <div>
        <a href="?page=host">Host</a> | 
        <a href="?page=home">Home</a> | 
        <a href="?page=agency">Agency</a> | 
        <a href="?page=sec">Security</a>
    </div>
    
    <h2>Informations de base</h2>
    <div class="section">
        <div class="section-key">Page Title</div>
        <div class="section-content"><?php echo htmlspecialchars(getPageTitle($page_type)); ?></div>
    </div>
    
    <div class="section">
        <div class="section-key">Meta Description</div>
        <div class="section-content"><?php echo htmlspecialchars(getMetaDescription($page_type)); ?></div>
    </div>
    
    <h2>Toutes les sections</h2>
    <?php
    $sections = getAllSections($page_type);
    
    if (empty($sections)) {
        echo '<p>Aucune section trouvée. Utilisation du contenu par défaut.</p>';
        
        // Tester quelques sections clés
        $test_sections = [
            'banner_title',
            'banner_description',
            'service1_title',
            'pack1_name',
            'offer_title'
        ];
        
        foreach ($test_sections as $key) {
            echo '<div class="section">';
            echo '<div class="section-key">' . htmlspecialchars($key) . '</div>';
            echo '<div class="section-content">';
            $content = getSectionContent($key, $page_type);
            echo htmlspecialchars($content);
            
            $image = getImageSection($key, $page_type);
            if ($image && $image !== 'assets/images/logo/app.png') {
                echo '<div>Image : ' . htmlspecialchars($image) . '</div>';
                echo '<div>Existe : <span class="' . (file_exists($image) ? 'exists' : 'missing') . '">';
                echo (file_exists($image) ? '✓' : '✗') . '</span></div>';
                if (file_exists($image)) {
                    echo '<img src="' . htmlspecialchars($image) . '" class="image-preview" alt="Preview">';
                }
            }
            echo '</div>';
            echo '</div>';
        }
    } else {
        foreach ($sections as $section) {
            echo '<div class="section">';
            echo '<div class="section-key">' . htmlspecialchars($section['section_key']) . ' (' . htmlspecialchars($section['section_type']) . ')</div>';
            echo '<div class="section-content">';
            
            if ($section['section_type'] === 'image') {
                echo 'Chemin : ' . htmlspecialchars($section['content']) . '<br>';
                echo 'Existe : <span class="' . (file_exists($section['content']) ? 'exists' : 'missing') . '">';
                echo (file_exists($section['content']) ? '✓' : '✗') . '</span><br>';
                if (file_exists($section['content'])) {
                    echo '<img src="' . htmlspecialchars($section['content']) . '" class="image-preview" alt="Preview">';
                }
            } else {
                echo htmlspecialchars(substr($section['content'], 0, 200));
                if (strlen($section['content']) > 200) {
                    echo '...';
                }
            }
            echo '</div>';
            echo '</div>';
        }
    }
    ?>
    
    <h2>Test de fonctionnalités</h2>
    <div>
        <a href="index-<?php echo htmlspecialchars($page_type); ?>.php" class="btn">Voir la page complète</a>
        <a href="insert-host-data.php" class="btn">Insérer des données (Host)</a>
        <a href="admin-page-sections.php?page=<?php echo htmlspecialchars($page_type); ?>" class="btn">Gérer</a>
    </div>
</body>
</html>