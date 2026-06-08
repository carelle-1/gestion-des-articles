<?php
// cron_publish.php - Script à exécuter régulièrement via CRON
require_once 'config.php';

// Désactiver l'affichage des erreurs pour CRON
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

// Vérification de sécurité - Seulement accessible via CLI ou avec une clé secrète
$isCli = (php_sapi_name() === 'cli');
$hasValidKey = isset($_GET['key']) && $_GET['key'] === 'VOTRE_CLE_SECRETE'; // Changez cette clé

if (!$isCli && !$hasValidKey) {
    header('HTTP/1.0 403 Forbidden');
    die('Accès interdit');
}

try {
    // Démarrer le log
    $logFile = dirname(__FILE__) . '/logs/cron_' . date('Y-m-d') . '.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logMessage = date('Y-m-d H:i:s') . " - Début de l'exécution du CRON\n";
    
    // Vérifier et publier les articles programmés
    $publishedCount = publishScheduledArticles();
    
    $logMessage .= date('Y-m-d H:i:s') . " - Articles publiés automatiquement: $publishedCount\n";
    
    // Vérifier et archiver les articles publiés depuis plus de 30 jours (optionnel)
    $archivedCount = 0; // Vous pouvez implémenter cette fonction si besoin
    
    $logMessage .= date('Y-m-d H:i:s') . " - Articles archivés: $archivedCount\n";
    
    // Fin du log
    $logMessage .= date('Y-m-d H:i:s') . " - Fin de l'exécution du CRON\n";
    $logMessage .= str_repeat('-', 80) . "\n";
    
    file_put_contents($logFile, $logMessage, FILE_APPEND);
    
    // Afficher le résultat si exécuté via navigateur
    if (!$isCli) {
        echo "<pre>$logMessage</pre>";
    } else {
        echo $logMessage;
    }
    
} catch(Exception $e) {
    $errorMessage = date('Y-m-d H:i:s') . " - ERREUR: " . $e->getMessage() . "\n";
    if (isset($logFile)) {
        file_put_contents($logFile, $errorMessage, FILE_APPEND);
    }
    echo $errorMessage;
}
?>