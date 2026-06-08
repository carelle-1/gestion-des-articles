<?php
require_once 'functions.php';

$page_type = 'sec';

echo "<h1>Test de la page SEC</h1>";
echo "<h2>Test de connexion à la base de données</h2>";

$check = checkDatabaseConnection();
echo "<pre>";
print_r($check);
echo "</pre>";

echo "<h2>Test des sections 'sec'</h2>";

// Test de quelques sections clés
$sections_to_test = [
    'pentest_description',
    'pentest_section_title',
    'pentest_main_title',
    'parental_description',
    'services_main_title'
];

foreach ($sections_to_test as $section) {
    echo "<h3>Section: $section</h3>";
    
    // Test avec getSectionContent
    $content = getSectionContent($section, $page_type);
    echo "getSectionContent: <br>";
    echo htmlspecialchars($content) ?: "(vide)";
    echo "<br><br>";
    
    // Test avec getRawSectionContent
    $raw = getRawSectionContent($section, $page_type);
    echo "getRawSectionContent: <br>";
    echo htmlspecialchars($raw) ?: "(vide)";
    echo "<br><br>";
    
    // Vérifier dans la base
    try {
        $pdo = getConnection();
        $stmt = $pdo->prepare("SELECT * FROM page_sections WHERE section_key = ? AND page_type = ?");
        $stmt->execute([$section, $page_type]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "Dans DB: ";
        if ($result) {
            echo "<pre>";
            print_r($result);
            echo "</pre>";
        } else {
            echo "Section non trouvée en DB<br>";
        }
    } catch (Exception $e) {
        echo "Erreur DB: " . $e->getMessage() . "<br>";
    }
    
    echo "<hr>";
}

echo "<h2>Test du contenu par défaut</h2>";
echo "pentest_description (défaut): <br>";
echo htmlspecialchars(getDefaultContent('pentest_description', $page_type));
?>