<?php
// cleanup_tokens.php - À exécuter périodiquement via cron
require_once 'config.php';

try {
    $stmt = $pdo->prepare("DELETE FROM password_resets WHERE expires_at < NOW()");
    $stmt->execute();
    
    $deleted = $stmt->rowCount();
    error_log("Tokens expirés nettoyés : " . $deleted);
    
} catch (PDOException $e) {
    error_log("Erreur lors du nettoyage des tokens : " . $e->getMessage());
}
?>