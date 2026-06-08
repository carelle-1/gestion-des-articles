<?php
/**
 * Script de publication automatique des articles programmés
 * Ce script doit être exécuté régulièrement (via cron job ou appelé sur chaque page)
 */

require_once 'config.php';

/**
 * Publier automatiquement les articles programmés dont la date est dépassée
 * @return array Résultat de l'opération avec le nombre d'articles publiés
 */
function autoPublishScheduledArticles() {
    try {
        $pdo = getConnection();
        
        // Rechercher les articles programmés dont la date de publication est passée
        $stmt = $pdo->prepare("
            SELECT id, titre, date_publication_programmee 
            FROM articles 
            WHERE statut = 'programme' 
            AND date_publication_programmee <= NOW()
        ");
        $stmt->execute();
        $articlesToPublish = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $publishedCount = 0;
        
        if (!empty($articlesToPublish)) {
            $pdo->beginTransaction();
            
            foreach ($articlesToPublish as $article) {
                // Mettre à jour l'article pour le publier
                $updateStmt = $pdo->prepare("
                    UPDATE articles 
                    SET statut = 'publie', 
                        date_publication_reelle = date_publication_programmee,
                        date_publication_programmee = NULL,
                        date_modification = NOW()
                    WHERE id = ?
                ");
                
                if ($updateStmt->execute([$article['id']])) {
                    $publishedCount++;
                    
                    // Logger la publication automatique
                    error_log("Article publié automatiquement: ID={$article['id']}, Titre=\"{$article['titre']}\", Date programmée={$article['date_publication_programmee']}");
                }
            }
            
            $pdo->commit();
            
            // Logger le résultat global
            if ($publishedCount > 0) {
                error_log("Publication automatique: {$publishedCount} article(s) publié(s)");
            }
        }
        
        return [
            'success' => true,
            'published_count' => $publishedCount,
            'message' => "{$publishedCount} article(s) publié(s) automatiquement"
        ];
        
    } catch(PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        error_log("Erreur lors de la publication automatique des articles: " . $e->getMessage());
        
        return [
            'success' => false,
            'published_count' => 0,
            'message' => 'Erreur: ' . $e->getMessage()
        ];
    }
}

/**
 * Archiver automatiquement les articles publiés après une certaine période
 * @param int $daysAfterPublication Nombre de jours après publication avant archivage (par défaut 30 jours)
 * @return array Résultat de l'opération avec le nombre d'articles archivés
 */
function autoArchiveOldArticles($daysAfterPublication = 30) {
    try {
        $pdo = getConnection();
        
        // Rechercher les articles publiés depuis plus de X jours
        $stmt = $pdo->prepare("
            SELECT id, titre, date_publication_reelle 
            FROM articles 
            WHERE statut = 'publie' 
            AND date_publication_reelle <= DATE_SUB(NOW(), INTERVAL ? DAY)
        ");
        $stmt->execute([$daysAfterPublication]);
        $articlesToArchive = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $archivedCount = 0;
        
        if (!empty($articlesToArchive)) {
            $pdo->beginTransaction();
            
            foreach ($articlesToArchive as $article) {
                // Mettre à jour l'article pour l'archiver
                $updateStmt = $pdo->prepare("
                    UPDATE articles 
                    SET statut = 'archive',
                        date_modification = NOW()
                    WHERE id = ?
                ");
                
                if ($updateStmt->execute([$article['id']])) {
                    $archivedCount++;
                    
                    // Logger l'archivage automatique
                    error_log("Article archivé automatiquement: ID={$article['id']}, Titre=\"{$article['titre']}\", Date publication={$article['date_publication_reelle']}");
                }
            }
            
            $pdo->commit();
            
            // Logger le résultat global
            if ($archivedCount > 0) {
                error_log("Archivage automatique: {$archivedCount} article(s) archivé(s)");
            }
        }
        
        return [
            'success' => true,
            'archived_count' => $archivedCount,
            'message' => "{$archivedCount} article(s) archivé(s) automatiquement"
        ];
        
    } catch(PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        error_log("Erreur lors de l'archivage automatique des articles: " . $e->getMessage());
        
        return [
            'success' => false,
            'archived_count' => 0,
            'message' => 'Erreur: ' . $e->getMessage()
        ];
    }
}

// Si le script est appelé directement (via cron ou URL)
if (basename($_SERVER['PHP_SELF']) === 'auto_publish_articles.php') {
    // Exécuter la publication automatique
    $publishResult = autoPublishScheduledArticles();
    
    // Exécuter l'archivage automatique (articles publiés depuis plus de 30 jours)
    $archiveResult = autoArchiveOldArticles(30);
    
    // Retourner le résultat en JSON
    echo json_encode([
        'publish' => $publishResult,
        'archive' => $archiveResult,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>
