<?php
// backup_page.php - Sauvegarde et restauration du contenu
require_once 'config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$pdo = getConnection();

// Sauvegarde
if (isset($_GET['backup'])) {
    $stmt = $pdo->prepare("SELECT * FROM page_sections");
    $stmt->execute();
    $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("SELECT * FROM page_stats");
    $stmt->execute();
    $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $backup = [
        'date' => date('Y-m-d H:i:s'),
        'sections' => $sections,
        'stats' => $stats
    ];
    
    $filename = 'backup_page_' . date('Y-m-d_H-i-s') . '.json';
    file_put_contents($filename, json_encode($backup, JSON_PRETTY_PRINT));
    
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    readfile($filename);
    unlink($filename);
    exit();
}

// Restauration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['backup_file'])) {
    $file = $_FILES['backup_file']['tmp_name'];
    $content = file_get_contents($file);
    $backup = json_decode($content, true);
    
    if ($backup) {
        // Démarrer une transaction
        $pdo->beginTransaction();
        
        try {
            // Supprimer les données existantes
            $pdo->exec("DELETE FROM page_sections");
            $pdo->exec("DELETE FROM page_stats");
            
            // Restaurer les sections
            foreach ($backup['sections'] as $section) {
                $stmt = $pdo->prepare("
                    INSERT INTO page_sections 
                    (section_key, section_type, content, original_content, is_modified, last_modified, last_modified_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $section['section_key'],
                    $section['section_type'],
                    $section['content'],
                    $section['original_content'],
                    $section['is_modified'],
                    $section['last_modified'],
                    $section['last_modified_by']
                ]);
            }
            
            // Restaurer les statistiques
            foreach ($backup['stats'] as $stat) {
                $stmt = $pdo->prepare("
                    INSERT INTO page_stats (stat_key, stat_value, stat_label, display_order) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([
                    $stat['stat_key'],
                    $stat['stat_value'],
                    $stat['stat_label'],
                    $stat['display_order']
                ]);
            }
            
            $pdo->commit();
            $_SESSION['success'] = "Sauvegarde restaurée avec succès !";
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Erreur lors de la restauration : " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Fichier de sauvegarde invalide.";
    }
    
    header('Location: page_manager.php');
    exit();
}
?>