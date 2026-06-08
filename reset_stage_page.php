<?php
// reset_stage_page.php - Réinitialisation de la page Stage
session_start();
require_once 'config.php';

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$pdo = getConnection();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'delete') {
        // SUPPRESSION des anciennes données
        try {
            $stmt = $pdo->prepare("DELETE FROM page_sections WHERE page_type = ?");
            $stmt->execute(['stage']);
            $deleted_sections = $stmt->rowCount();
            
            // Supprimer aussi les statistiques si elles existent
            $stmt = $pdo->prepare("DELETE FROM page_stats WHERE page_type = ?");
            $stmt->execute(['stage']);
            $deleted_stats = $stmt->rowCount();
            
            $message = "✅ SUCCÈS : $deleted_sections sections et $deleted_stats statistiques supprimées.";
            
        } catch(PDOException $e) {
            $message = "❌ ERREUR : " . $e->getMessage();
        }
        
    } elseif ($action === 'reset_to_default') {
        // RÉINITIALISATION avec des données par défaut
        try {
            // 1. D'abord supprimer les anciennes
            $pdo->prepare("DELETE FROM page_sections WHERE page_type = ?")->execute(['stage']);
            
            // 2. Insérer les données par défaut (exemple)
            $default_sections = [
                ['banner_title', 'Nouveau Titre de Stage', 'text', 'stage'],
                ['banner_description', 'Nouvelle description pour les stages...', 'text', 'stage'],
                ['banner_button_1', 'Postuler maintenant', 'text', 'stage'],
                ['banner_button_2', 'Voir nos stagiaires', 'text', 'stage'],
                ['contact_title', 'Prêt à rejoindre notre équipe ?', 'text', 'stage'],
                ['contact_description', 'Nouvelle description de contact...', 'text', 'stage'],
                ['email', 'stage@votresociete.com', 'text', 'stage'],
                ['address', 'Nouvelle adresse', 'text', 'stage'],
                // Ajoutez d'autres sections selon vos besoins
            ];
            
            $insert_count = 0;
            foreach ($default_sections as $section) {
                $stmt = $pdo->prepare("INSERT INTO page_sections (section_key, content, section_type, page_type, created_at) VALUES (?, ?, ?, ?, NOW())");
                $stmt->execute($section);
                $insert_count++;
            }
            
            $message = "✅ SUCCÈS : Page 'stage' réinitialisée avec $insert_count sections par défaut.";
            
        } catch(PDOException $e) {
            $message = "❌ ERREUR : " . $e->getMessage();
        }
    }
}

// Compter ce qui existe actuellement
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM page_sections WHERE page_type = ?");
$stmt->execute(['stage']);
$current_count = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Réinitialisation de la page Stage</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 2px solid #4CAF50; padding-bottom: 10px; }
        .warning { background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .info { background: #d1ecf1; border: 1px solid #bee5eb; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .btn { display: inline-block; padding: 12px 24px; margin: 10px 5px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; text-decoration: none; }
        .btn-delete { background: #dc3545; color: white; }
        .btn-reset { background: #28a745; color: white; }
        .btn-back { background: #6c757d; color: white; }
        .btn:hover { opacity: 0.9; }
        .message { padding: 15px; margin: 20px 0; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔄 Réinitialisation de la page "Stage"</h1>
        
        <?php if ($message): ?>
            <div class="message <?php echo strpos($message, '✅') !== false ? 'success' : 'error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <div class="info">
            <h3>📊 État actuel :</h3>
            <p>Il y a actuellement <strong><?php echo $current_count; ?> sections</strong> pour la page "stage" dans la base de données.</p>
        </div>
        
        <div class="warning">
            <h3>⚠️ ATTENTION : Actions irréversibles</h3>
            <p>Ces actions supprimeront définitivement les données actuelles de la page "stage".</p>
            <p><strong>Recommandation :</strong> Avant de supprimer, assurez-vous d'avoir fait une sauvegarde si nécessaire.</p>
        </div>
        
        <form method="POST" action="" onsubmit="return confirm('Êtes-vous ABSOLUMENT SÛR ? Cette action est irréversible.');">
            <div style="margin: 30px 0;">
                <h3>Option 1 : Supprimer complètement</h3>
                <p>Supprime toutes les sections de la page "stage". Vous devrez ensuite recréer manuellement chaque section via l'interface admin.</p>
                <button type="submit" name="action" value="delete" class="btn btn-delete">
                    🗑️ SUPPRIMER TOUTES LES SECTIONS
                </button>
            </div>
            
            <div style="margin: 30px 0;">
                <h3>Option 2 : Réinitialiser avec valeurs par défaut</h3>
                <p>Supprime les anciennes données et insère une structure de base avec des textes par défaut.</p>
                <button type="submit" name="action" value="reset_to_default" class="btn btn-reset">
                    🔄 RÉINITIALISER AVEC VALEURS PAR DÉFAUT
                </button>
            </div>
        </form>
        
        <div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #ddd;">
            <a href="page_manager.php?page=stage" class="btn btn-back">← Retour au gestionnaire de page</a>
            <a href="admin.php" class="btn btn-back">📊 Tableau de bord admin</a>
        </div>
        
        <div style="margin-top: 30px; font-size: 14px; color: #666;">
            <p><strong>Note :</strong> Après cette opération, rechargez la page <code>page_manager.php?page=stage</code> et faites un <strong>Ctrl+F5</strong> pour vider le cache.</p>
        </div>
    </div>
</body>
</html>