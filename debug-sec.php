<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'functions.php';

$page_type = 'sec';

echo "<h1>DEBUG Page SEC</h1>";

// Test direct de la fonction
echo "<h2>Test direct de getSectionContent()</h2>";
$pentest_content = getSectionContent('pentest_description', $page_type);
echo "<h3>Résultat pentest_description:</h3>";
echo "<pre>";
var_dump($pentest_content);
echo "</pre>";

echo "<h3>Résultat parental_description:</h3>";
$parental_content = getSectionContent('parental_description', $page_type);
echo "<pre>";
var_dump($parental_content);
echo "</pre>";

// Test direct de la base de données
echo "<h2>Test direct DB</h2>";
try {
    $pdo = getConnection();
    $stmt = $pdo->prepare("SELECT section_key, content, section_type FROM page_sections WHERE page_type = 'sec' AND section_key IN ('pentest_description', 'parental_description')");
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<pre>";
    print_r($results);
    echo "</pre>";
    
    // Vérifier le contenu exact
    echo "<h3>Contenu exact de pentest_description:</h3>";
    if (!empty($results[0]['content'])) {
        echo "Type: " . $results[0]['section_type'] . "<br>";
        echo "Contenu (raw): <br><textarea rows='10' cols='100'>" . htmlspecialchars($results[0]['content']) . "</textarea><br>";
        echo "Contenu affiché: " . $results[0]['content'];
    }
} catch (Exception $e) {
    echo "Erreur DB: " . $e->getMessage();
}

// Test avec l'ancien code statique pour comparaison
echo "<h2>Comparaison avec code statique</h2>";
$static_content = '<p>Une faille ou une défaillance de la sécurité de votre SI peut mettre en risque la continuité de votre activité. Pour éviter de vous retrouver face à un verrouillage ou un vol de données, pensez à réaliser régulièrement des audits de sécurité informatique car la prévention réduit fortement le risque. Qu\'il s\'agisse de gérer les risques internes (manque de sensibilisation des collaborateurs, erreurs et incidents, accès aux données critiques, malveillance, etc.) ou les risques externes (virus, intrusions, phishing, espionnage, etc.), la sécurité du système d\'information est désormais un enjeu de taille dans la gouvernance de toute structure.</p>';
echo "Contenu statique: " . $static_content;
?>