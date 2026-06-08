<?php
// update_stage_data.php - Mise à jour directe des données Stage
session_start();
require_once 'config.php';

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$pdo = getConnection();
$message = '';

// Nouvelles données pour la page Stage
$new_data = [
    // Bannière
    'banner_title' => 'Nouveau Titre de Stage Professionnel',
    'banner_description' => 'Rejoignez notre équipe pour un stage enrichissant dans le domaine du digital. Développez vos compétences avec des projets concrets encadrés par des experts.',
    'banner_button_1' => 'Postuler maintenant',
    'banner_button_2' => 'Découvrir nos offres',
    
    // Métadonnées
    'meta_title' => 'Stages Professionnels | Nouveau Nom de Société',
    'meta_description' => 'Offres de stage dans le digital. Développez vos compétences avec des projets réels et une équipe d\'experts.',
    'meta_dc_title' => 'Stages | Nouveau Nom de Société',
    
    // Contact
    'contact_title' => 'Prêt à démarrer votre carrière ?',
    'contact_description' => 'Envoyez-nous votre candidature et rejoignez une équipe dynamique et innovante.',
    'email' => 'stages@nouveausociete.com',
    'address' => 'Nouvelle Adresse, Ville',
    'hours' => 'Lundi - Vendredi, 9h - 18h',
    
    // Documents requis
    'documents_title' => '📋 Dossier de candidature',
    'procedure_title' => 'Processus de candidature',
    'procedure_description' => 'Pour postuler à un stage dans notre entreprise, votre dossier doit comprendre les documents suivants :',
    'requirement_1' => 'Une lettre de motivation détaillée',
    'requirement_2' => 'Un CV actualisé',
    'requirement_3' => 'Les relevés de notes des deux dernières années',
    'requirement_4' => 'Une copie de la carte d\'identité',
    'requirement_5' => 'Une attestation d\'assurance (si stage à l\'étranger)',
    
    // Modes de dépôt
    'modes_title' => '📬 Comment postuler ?',
    'online_title' => 'Candidature en ligne',
    'online_description' => 'Envoyez votre dossier complet à l\'adresse email suivante :',
    'presentiel_title' => 'Dépôt physique',
    'presentiel_description' => 'Déposez votre dossier à notre siège social aux heures de bureau.',
    
    // Configuration
    'items_per_page' => '12',
    'show_filters' => '1',
    'show_stats' => '1',
    'stats_title' => 'Nos stagiaires en chiffres'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'preview') {
        // Afficher un aperçu des changements
        $message = "<h3>🔍 APERÇU DES CHANGEMENTS</h3>";
        $message .= "<table border='1' cellpadding='5' style='width:100%; margin-top:20px;'>";
        $message .= "<tr><th>Clé</th><th>Ancienne valeur</th><th>Nouvelle valeur</th></tr>";
        
        foreach ($new_data as $key => $new_value) {
            $stmt = $pdo->prepare("SELECT content FROM page_sections WHERE page_type = ? AND section_key = ?");
            $stmt->execute(['stage', $key]);
            $old = $stmt->fetch();
            $old_value = $old ? substr($old['content'], 0, 50) . '...' : 'Non trouvé';
            
            $message .= "<tr>";
            $message .= "<td><strong>$key</strong></td>";
            $message .= "<td style='color:#666;'>" . htmlspecialchars($old_value) . "</td>";
            $message .= "<td style='color:green;'>" . htmlspecialchars(substr($new_value, 0, 50)) . "...</td>";
            $message .= "</tr>";
        }
        $message .= "</table>";
        
    } elseif ($action === 'update') {
        // METTRE À JOUR les données
        $updated_count = 0;
        $errors = [];
        
        foreach ($new_data as $key => $value) {
            try {
                $stmt = $pdo->prepare("UPDATE page_sections SET content = ?, is_modified = 1, last_modified = NOW(), last_modified_by = ? WHERE page_type = ? AND section_key = ?");
                $stmt->execute([$value, $_SESSION['user_id'], 'stage', $key]);
                
                if ($stmt->rowCount() > 0) {
                    $updated_count++;
                }
            } catch(PDOException $e) {
                $errors[] = "Erreur pour $key: " . $e->getMessage();
            }
        }
        
        if (empty($errors)) {
            $message = "✅ SUCCÈS : $updated_count sections mises à jour avec les nouvelles informations !";
            $message .= "<br><br><strong>Instructions :</strong>";
            $message .= "<ol>";
            $message .= "<li>Allez sur <a href='page_manager.php?page=stage' target='_blank'>page_manager.php?page=stage</a></li>";
            $message .= "<li>Appuyez sur <strong>Ctrl+F5</strong> (Windows) ou <strong>Cmd+Shift+R</strong> (Mac) pour forcer le rechargement</li>";
            $message .= "<li>Les nouvelles informations devraient s'afficher</li>";
            $message .= "</ol>";
        } else {
            $message = "❌ ERREURS :<br>" . implode("<br>", $errors);
        }
    }
}

// Compter les sections actuelles
$stmt = $pdo->prepare("SELECT section_key, content FROM page_sections WHERE page_type = ?");
$stmt->execute(['stage']);
$current_sections = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mise à jour des données Stage</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 2px solid #4CAF50; padding-bottom: 10px; }
        h2 { color: #555; margin-top: 30px; }
        .info-box { background: #e8f4fd; border: 1px solid #b6dfff; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .warning-box { background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .success-box { background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin: 20px 0; color: #155724; }
        .btn { display: inline-block; padding: 12px 24px; margin: 10px 5px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; text-decoration: none; }
        .btn-preview { background: #17a2b8; color: white; }
        .btn-update { background: #28a745; color: white; }
        .btn-back { background: #6c757d; color: white; }
        .btn:hover { opacity: 0.9; }
        .section-list { margin: 20px 0; }
        .section-item { padding: 10px; border-bottom: 1px solid #eee; }
        .section-key { font-weight: bold; color: #333; }
        .section-value { color: #666; margin-left: 10px; font-size: 0.9em; }
        .form-group { margin: 20px 0; }
        .action-buttons { margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; }
        .current-data { max-height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 15px; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔄 Mise à jour des données "Stage"</h1>
        
        <?php if ($message): ?>
            <div class="<?php echo strpos($message, '✅') !== false ? 'success-box' : 'info-box'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <div class="info-box">
            <h3>📊 État actuel :</h3>
            <p>La page "stage" contient actuellement <strong><?php echo count($current_sections); ?> sections</strong>.</p>
            <p>Ce script va remplacer les valeurs existantes par de nouvelles informations.</p>
        </div>
        
        <div class="current-data">
            <h4>Données actuelles (échantillon) :</h4>
            <?php 
            $sample = array_slice($current_sections, 0, 10, true);
            foreach ($sample as $key => $value): 
            ?>
                <div class="section-item">
                    <span class="section-key"><?php echo htmlspecialchars($key); ?> :</span>
                    <span class="section-value"><?php echo htmlspecialchars(substr($value, 0, 80)); ?>...</span>
                </div>
            <?php endforeach; ?>
            <?php if (count($current_sections) > 10): ?>
                <p>... et <?php echo count($current_sections) - 10; ?> autres sections</p>
            <?php endif; ?>
        </div>
        
        <div class="warning-box">
            <h3>⚠️ Attention</h3>
            <p>Cette action va <strong>remplacer définitivement</strong> les données actuelles par les nouvelles valeurs.</p>
            <p>Il est recommandé de :</p>
            <ol>
                <li>D'abord faire un aperçu des changements</li>
                <li>Vérifier que les nouvelles données vous conviennent</li>
                <li>Ensuite seulement procéder à la mise à jour</li>
            </ol>
        </div>
        
        <div class="section-list">
            <h3>Données qui seront mises à jour :</h3>
            <ul>
                <?php foreach ($new_data as $key => $value): ?>
                    <li><strong><?php echo htmlspecialchars($key); ?></strong> : <?php echo htmlspecialchars(substr($value, 0, 60)); ?>...</li>
                <?php endforeach; ?>
            </ul>
            <p><em>Total : <?php echo count($new_data); ?> sections seront mises à jour</em></p>
        </div>
        
        <form method="POST" action="">
            <div class="form-group">
                <label>
                    <input type="checkbox" name="confirm_backup" required>
                    J'ai bien sauvegardé les données actuelles (optionnel mais recommandé)
                </label>
            </div>
            
            <div class="action-buttons">
                <button type="submit" name="action" value="preview" class="btn btn-preview">
                    👁️ Aperçu des changements
                </button>
                
                <button type="submit" name="action" value="update" class="btn btn-update"
                        onclick="return confirm('Êtes-vous ABSOLUMENT SÛR de vouloir remplacer toutes les données actuelles ?')">
                    🚀 Mettre à jour les données
                </button>
                
                <a href="page_manager.php?page=stage" class="btn btn-back">
                    ← Retour au gestionnaire
                </a>
            </div>
        </form>
        
        <div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #ddd; font-size: 14px; color: #666;">
            <h4>Instructions après mise à jour :</h4>
            <ol>
                <li>Après la mise à jour, allez sur <code>page_manager.php?page=stage</code></li>
                <li><strong>Forcez le rechargement</strong> de la page avec Ctrl+F5 (Windows) ou Cmd+Shift+R (Mac)</li>
                <li>Si les anciennes données s'affichent encore, videz le cache de votre navigateur</li>
                <li>Vérifiez aussi la page publique <code>../stage.php</code> pour voir les changements</li>
            </ol>
            
            <p><strong>Note :</strong> Si vous voulez modifier manuellement certaines valeurs, vous pouvez éditer le tableau <code>$new_data</code> dans ce script avant de l'exécuter.</p>
        </div>
    </div>
</body>
</html>