<?php
// import_stagiaires.php - Extraction des données stagiaires depuis le HTML
session_start();
require_once 'config.php';

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$pdo = getConnection();
$message = '';

// Données HTML des stagiaires (extraites de votre code)
$html_stagiaires = '
<div class="card" style="width: 25.6rem;">
    <div class="d-flex mb-2">
        <img class="col-3" src="assets/images/Stagiaire/1.jpg" class="card-img-top" alt="...">
        <h5 class="card-title">Lowe Yakoua Mael Dylan</h5>
    </div>
    <div class="card-body">
        <div class="d-flex mb-3">
            <div class="col-4">
                <span class="text-capitalize">Ecole </span>:
            </div>
            <div class="col-8">
                ISTAG (Institut de Technologies Aplliquées et de Gestion)
            </div>
        </div>
        <div class="d-flex mb-3">
            <div class="col-4">
                <span class="text-capitalize">Statut </span>:
            </div>
            <div class="col-8">
                Stage terminé
            </div>
        </div>
        <div class="d-flex mb-3">
            <div class="col-4">
                <span class="text-capitalize">Période </span>:
            </div>
            <div class="col-9">
                12-06-2024 | 12-09-2024
            </div>
        </div>
        <div class="d-flex mb-0">
            <div class="col-6">
                <span class="text-capitalize">Performances </span>:
            </div>
            <div class="col-7 text-capitalize">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" color="#fffc3d" class="bi bi-star-fill" viewBox="0 0 16 16">
                    <path d="M3.612 15.443c-.386.198-.824-.149-.746-.592l.83-4.73L.173 6.765c-.329-.314-.158-.888.283-.95l4.898-.696L7.538.792c.197-.39.73-.39.927 0l2.184 4.327 4.898.696c.441.062.612.636.282.95l-3.522 3.356.83 4.73c.078.443-.36.79-.746.592L8 13.187l-4.389 2.256z"/>
                </svg>
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" color="#fffc3d" class="bi bi-star-fill" viewBox="0 0 16 16">
                    <path d="M3.612 15.443c-.386.198-.824-.149-.746-.592l.83-4.73L.173 6.765c-.329-.314-.158-.888.283-.95l4.898-.696L7.538.792c.197-.39.73-.39.927 0l2.184 4.327 4.898.696c.441.062.612.636.282.95l-3.522 3.356.83 4.73c.078.443-.36.79-.746.592L8 13.187l-4.389 2.256z"/>
                </svg>
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" color="#fffc3d" class="bi bi-star-fill" viewBox="0 0 16 16">
                    <path d="M3.612 15.443c-.386.198-.824-.149-.746-.592l.83-4.73L.173 6.765c-.329-.314-.158-.888.283-.95l4.898-.696L7.538.792c.197-.39.73-.39.927 0l2.184 4.327 4.898.696c.441.062.612.636.282.95l-3.522 3.356.83 4.73c.078.443-.36.79-.746.592L8 13.187l-4.389 2.256z"/>
                </svg>
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" color="#fffc3d" class="bi bi-star-fill" viewBox="0 0 16 16">
                    <path d="M3.612 15.443c-.386.198-.824-.149-.746-.592l.83-4.73L.173 6.765c-.329-.314-.158-.888.283-.95l4.898-.696L7.538.792c.197-.39.73-.39.927 0l2.184 4.327 4.898.696c.441.062.612.636.282.95l-3.522 3.356.83 4.73c.078.443-.36.79-.746.592L8 13.187l-4.389 2.256z"/>
                </svg>
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" color="#fffc3d" class="bi bi-star" viewBox="0 0 16 16">
                    <path d="M2.866 14.85c-.078.444.36.791.746.593l4.39-2.256 4.389 2.256c.386.198.824-.149.746-.592l-.83-4.73 3.522-3.356c.33-.314.16-.888-.282-.95l-4.898-.696L8.465.792a.513.513 0 0 0-.927 0L5.354 5.12l-4.898.696c-.441.062-.612.636-.283.95l3.523 3.356-.83 4.73zm4.905-2.767-3.686 1.894.694-3.957a.56.56 0 0 0-.163-.505L1.71 6.745l4.052-.576a.53.53 0 0 0 .393-.288L8 2.223l1.847 3.658a.53.53 0 0 0 .393.288l4.052.575-2.906 2.77a.56.56 0 0 0-.163.506l.694 3.957-3.686-1.894a.5.5 0 0 0-.461 0z"/>
                </svg>
            </div>
        </div>
    </div>
</div>
<!-- Répétez pour les 9 autres stagiaires... -->
';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'parse_html') {
        // Fonction pour parser le HTML et extraire les données
        function parseStagiaireHTML($html) {
            $stagiaires = [];
            
            // Pattern pour trouver chaque carte de stagiaire
            preg_match_all('/<div class="card"[^>]*>.*?<h5 class="card-title">(.*?)<\/h5>.*?Ecole.*?<div class="col-8">\s*(.*?)\s*<\/div>.*?Statut.*?<div class="col-8">\s*(.*?)\s*<\/div>.*?Période.*?<div class="col-[\d]+">\s*(.*?)\s*<\/div>.*?Performances.*?<div class="col-[\d]+ text-capitalize">(.*?)<\/div>/s', $html, $matches, PREG_SET_ORDER);
            
            foreach ($matches as $index => $match) {
                // Calculer la note à partir des étoiles
                $stars_html = $match[5];
                $full_stars = substr_count($stars_html, 'bi-star-fill');
                $half_stars = substr_count($stars_html, 'bi-star-half');
                $note = $full_stars + ($half_stars * 0.5);
                
                $stagiaires[] = [
                    'id' => $index + 1,
                    'nom' => trim($match[1]),
                    'ecole' => trim($match[2]),
                    'statut' => trim($match[3]),
                    'periode' => trim($match[4]),
                    'note' => $note,
                    'photo' => 'assets/images/Stagiaire/' . ($index + 1) . '.jpg'
                ];
            }
            
            return $stagiaires;
        }
        
        // Parser le HTML
        $stagiaires_data = parseStagiaireHTML($html_stagiaires);
        
        if (!empty($stagiaires_data)) {
            $message = "✅ Données extraites avec succès !<br>";
            $message .= "Nombre de stagiaires trouvés : " . count($stagiaires_data);
        } else {
            $message = "❌ Aucune donnée trouvée dans le HTML.";
        }
        
    } elseif ($action === 'create_table') {
        // Créer la table stagiaires si elle n'existe pas
        try {
            $sql = "CREATE TABLE IF NOT EXISTS stagiaires (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nom VARCHAR(255) NOT NULL,
                ecole VARCHAR(255) NOT NULL,
                statut VARCHAR(100) NOT NULL,
                date_debut DATE,
                date_fin DATE,
                periode VARCHAR(100),
                note DECIMAL(2,1),
                photo VARCHAR(255),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )";
            
            $pdo->exec($sql);
            $message = "✅ Table 'stagiaires' créée avec succès !";
            
        } catch(PDOException $e) {
            $message = "❌ Erreur création table: " . $e->getMessage();
        }
        
    } elseif ($action === 'import_data') {
        // Données complètes des 10 stagiaires (extrait manuellement depuis votre HTML)
        $stagiaires_complets = [
            [
                'nom' => 'Lowe Yakoua Mael Dylan',
                'ecole' => 'ISTAG (Institut de Technologies Aplliquées et de Gestion)',
                'statut' => 'Stage terminé',
                'date_debut' => '2024-06-12',
                'date_fin' => '2024-09-12',
                'periode' => '12-06-2024 | 12-09-2024',
                'note' => 4.0,
                'photo' => 'assets/images/Stagiaire/1.jpg'
            ],
            [
                'nom' => 'Alain',
                'ecole' => 'ISTAG (Institut de Technologies Aplliquées et de Gestion)',
                'statut' => 'Stage terminé',
                'date_debut' => '2024-07-28',
                'date_fin' => '2024-09-28',
                'periode' => '28-07-2024 | 28-09-2024',
                'note' => 2.5,
                'photo' => 'assets/images/Stagiaire/2.jpg'
            ],
            [
                'nom' => 'Kongne Ndetseh Menguienji Bridneydelle',
                'ecole' => 'College of Technology / University of BUEA',
                'statut' => 'Stage terminé',
                'date_debut' => '2024-07-22',
                'date_fin' => '2024-09-22',
                'periode' => '22-07-2024 | 22-09-2024',
                'note' => 3.5,
                'photo' => 'assets/images/Stagiaire/3.jpg'
            ],
            [
                'nom' => 'Onana Bossiomo Frederic Renel Magloire',
                'ecole' => 'ISH (Institut Supérieure Hintel)',
                'statut' => 'Stage terminé',
                'date_debut' => '2023-07-01',
                'date_fin' => '2023-09-01',
                'periode' => '01-07-2023 | 01-09-2023',
                'note' => 3.5,
                'photo' => 'assets/images/Stagiaire/4.jpg'
            ],
            [
                'nom' => 'Sagang Tidjon Prestone',
                'ecole' => 'IUSTY (Institut Universitaire des Sciences et des Techniques de Yaoundé)',
                'statut' => 'Stage terminé',
                'date_debut' => '2024-07-17',
                'date_fin' => '2024-10-17',
                'periode' => '17-07-2024 | 17-10-2024',
                'note' => 4.5,
                'photo' => 'assets/images/Stagiaire/5.jpg'
            ],
            [
                'nom' => 'Digol Josias',
                'ecole' => 'IUSTY (Institut Universitaire des Sciences et des Techniques de Yaoundé)',
                'statut' => 'Stage terminé',
                'date_debut' => '2024-07-15',
                'date_fin' => '2024-09-15',
                'periode' => '15-07-2024 | 15-09-2024',
                'note' => 5.0,
                'photo' => 'assets/images/Stagiaire/6.jpg'
            ],
            [
                'nom' => 'Ibrahim Yaya',
                'ecole' => 'ISH (Institut Supérieure Hintel)',
                'statut' => 'Stage terminé',
                'date_debut' => '2023-07-01',
                'date_fin' => '2023-09-01',
                'periode' => '01-07-2023 | 01-09-2023',
                'note' => 3.5,
                'photo' => 'assets/images/Stagiaire/7.jpg'
            ],
            [
                'nom' => 'Foffe lili fideline',
                'ecole' => 'College of Technology / University of BUEA',
                'statut' => 'Stage terminé',
                'date_debut' => '2024-07-22',
                'date_fin' => '2024-09-22',
                'periode' => '22-07-2024 | 22-09-2024',
                'note' => 3.5,
                'photo' => 'assets/images/Stagiaire/8.jpg'
            ],
            [
                'nom' => 'Kenmoe Tekou Ange Forlane',
                'ecole' => 'IUSTY (Institut Universitaire des Sciences et des Techniques de Yaoundé)',
                'statut' => 'Stage terminé',
                'date_debut' => '2024-07-15',
                'date_fin' => '2024-09-15',
                'periode' => '15-07-2024 | 15-09-2024',
                'note' => 3.5,
                'photo' => 'assets/images/Stagiaire/9.jpg'
            ],
            [
                'nom' => 'Bassa Bologo Laeticia',
                'ecole' => 'Institut Supérieure Azimut',
                'statut' => 'Stage terminé',
                'date_debut' => '2024-07-15',
                'date_fin' => '2024-09-15',
                'periode' => '15-07-2024 | 15-09-2024',
                'note' => 3.5,
                'photo' => 'assets/images/Stagiaire/10.jpg'
            ]
        ];
        
        // Insérer les données dans la base
        $imported = 0;
        $errors = [];
        
        foreach ($stagiaires_complets as $stagiaire) {
            try {
                $stmt = $pdo->prepare("INSERT INTO stagiaires (nom, ecole, statut, date_debut, date_fin, periode, note, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $stagiaire['nom'],
                    $stagiaire['ecole'],
                    $stagiaire['statut'],
                    $stagiaire['date_debut'],
                    $stagiaire['date_fin'],
                    $stagiaire['periode'],
                    $stagiaire['note'],
                    $stagiaire['photo']
                ]);
                $imported++;
            } catch(PDOException $e) {
                $errors[] = $stagiaire['nom'] . ": " . $e->getMessage();
            }
        }
        
        if (empty($errors)) {
            $message = "✅ SUCCÈS : $imported stagiaires importés dans la base de données !";
        } else {
            $message = "⚠️ Résultat partiel : $imported stagiaires importés, erreurs :<br>" . implode("<br>", $errors);
        }
    }
}

// Vérifier si la table existe
$table_exists = false;
try {
    $result = $pdo->query("SHOW TABLES LIKE 'stagiaires'");
    $table_exists = $result->rowCount() > 0;
} catch(Exception $e) {
    $table_exists = false;
}

// Compter les stagiaires si la table existe
$count_stagiaires = 0;
if ($table_exists) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM stagiaires");
        $count_stagiaires = $stmt->fetch()['total'];
    } catch(Exception $e) {
        $count_stagiaires = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Importation des Stagiaires</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 2px solid #4CAF50; padding-bottom: 10px; }
        h2 { color: #555; margin-top: 30px; }
        .info-box { background: #e8f4fd; border: 1px solid #b6dfff; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .success-box { background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin: 20px 0; color: #155724; }
        .warning-box { background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .btn { display: inline-block; padding: 12px 24px; margin: 10px 5px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; text-decoration: none; }
        .btn-primary { background: #007bff; color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn-warning { background: #ffc107; color: black; }
        .btn-back { background: #6c757d; color: white; }
        .btn:hover { opacity: 0.9; }
        .stagiaires-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; margin: 20px 0; }
        .stagiaire-card { border: 1px solid #ddd; border-radius: 8px; padding: 15px; background: #f9f9f9; }
        .stagiaire-photo { width: 100px; height: 100px; object-fit: cover; border-radius: 50%; margin-right: 15px; float: left; }
        .stagiaire-info { overflow: hidden; }
        .stagiaire-nom { font-weight: bold; font-size: 1.1em; margin-bottom: 5px; }
        .stagiaire-detail { margin: 3px 0; font-size: 0.9em; }
        .stars { color: #ffc107; margin: 5px 0; }
        .form-group { margin: 20px 0; }
        .action-buttons { margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; }
        .instructions { background: #f8f9fa; padding: 20px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #007bff; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📊 Importation des Données des Stagiaires</h1>
        
        <?php if ($message): ?>
            <div class="<?php echo strpos($message, '✅') !== false ? 'success-box' : (strpos($message, '⚠️') !== false ? 'warning-box' : 'info-box'); ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <div class="info-box">
            <h3>État actuel de la base de données :</h3>
            <p><strong>Table 'stagiaires' :</strong> <?php echo $table_exists ? '✅ Existe' : '❌ N\'existe pas'; ?></p>
            <p><strong>Nombre de stagiaires enregistrés :</strong> <?php echo $count_stagiaires; ?></p>
            <p><strong>Données disponibles :</strong> 10 stagiaires prêts à être importés</p>
        </div>
        
        <div class="instructions">
            <h3>📋 Procédure d'importation :</h3>
            <ol>
                <li><strong>Étape 1 :</strong> Créer la table 'stagiaires' (si elle n'existe pas)</li>
                <li><strong>Étape 2 :</strong> Importer les 10 stagiaires dans la base de données</li>
                <li><strong>Étape 3 :</strong> Vérifier que les données sont correctement importées</li>
                <li><strong>Étape 4 :</strong> Modifier la page stage.php pour afficher les données dynamiquement</li>
            </ol>
        </div>
        
        <h2>Prévisualisation des stagiaires :</h2>
        <div class="stagiaires-grid">
            <?php 
            // Afficher un aperçu des stagiaires
            $sample_stagiaires = [
                ['nom' => 'Lowe Yakoua Mael Dylan', 'ecole' => 'ISTAG', 'periode' => '12-06-2024 | 12-09-2024', 'note' => 4.0, 'photo' => '1.jpg'],
                ['nom' => 'Alain', 'ecole' => 'ISTAG', 'periode' => '28-07-2024 | 28-09-2024', 'note' => 2.5, 'photo' => '2.jpg'],
                ['nom' => 'Sagang Tidjon Prestone', 'ecole' => 'IUSTY', 'periode' => '17-07-2024 | 17-10-2024', 'note' => 4.5, 'photo' => '5.jpg'],
            ];
            
            foreach ($sample_stagiaires as $stagiaire): 
            ?>
            <div class="stagiaire-card">
                <img src="../assets/images/Stagiaire/<?php echo $stagiaire['photo']; ?>" 
                     class="stagiaire-photo" 
                     alt="<?php echo htmlspecialchars($stagiaire['nom']); ?>"
                     onerror="this.src='../assets/images/default-avatar.jpg'">
                <div class="stagiaire-info">
                    <div class="stagiaire-nom"><?php echo htmlspecialchars($stagiaire['nom']); ?></div>
                    <div class="stagiaire-detail"><strong>École :</strong> <?php echo htmlspecialchars($stagiaire['ecole']); ?></div>
                    <div class="stagiaire-detail"><strong>Période :</strong> <?php echo htmlspecialchars($stagiaire['periode']); ?></div>
                    <div class="stars">
                        <?php 
                        $note = $stagiaire['note'];
                        for ($i = 1; $i <= 5; $i++): 
                            if ($i <= floor($note)) {
                                echo '★'; // Étoile pleine
                            } elseif ($i - 0.5 <= $note) {
                                echo '½'; // Demi-étoile
                            } else {
                                echo '☆'; // Étoile vide
                            }
                        endfor; 
                        ?>
                        (<?php echo $note; ?>/5)
                    </div>
                </div>
                <div style="clear: both;"></div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <form method="POST" action="">
            <div class="action-buttons">
                <?php if (!$table_exists): ?>
                    <button type="submit" name="action" value="create_table" class="btn btn-primary">
                        🗃️ Étape 1 : Créer la table 'stagiaires'
                    </button>
                <?php endif; ?>
                
                <?php if ($table_exists && $count_stagiaires == 0): ?>
                    <button type="submit" name="action" value="import_data" class="btn btn-success"
                            onclick="return confirm('Importer les 10 stagiaires dans la base de données ?')">
                        📥 Étape 2 : Importer les stagiaires
                    </button>
                <?php elseif ($table_exists && $count_stagiaires > 0): ?>
                    <button type="submit" name="action" value="import_data" class="btn btn-warning"
                            onclick="return confirm('ATTENTION : Cela va ajouter des doublons. Voulez-vous continuer ?')">
                        📥 Ajouter à nouveau les stagiaires
                    </button>
                <?php endif; ?>
                
                <button type="submit" name="action" value="parse_html" class="btn btn-primary">
                    🔍 Analyser le code HTML
                </button>
                
                <a href="page_manager.php?page=stage" class="btn btn-back">
                    ← Retour au gestionnaire
                </a>
            </div>
        </form>
        
        <?php if ($table_exists && $count_stagiaires > 0): ?>
        <div class="info-box" style="margin-top: 30px;">
            <h3>✅ Base de données prête !</h3>
            <p>Vous avez maintenant <?php echo $count_stagiaires; ?> stagiaires dans votre base de données.</p>
            <p><strong>Prochaine étape :</strong> Modifiez votre fichier <code>stage.php</code> pour qu'il affiche les stagiaires dynamiquement depuis la base de données.</p>
            
            <h4>Exemple de code pour stage.php :</h4>
            <pre style="background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto;">
&lt;?php
// En haut de stage.php, ajoutez :
require_once 'config.php';
$pdo = getConnection();

// Récupérer les stagiaires
$stmt = $pdo->query("SELECT * FROM stagiaires ORDER BY date_debut DESC");
$stagiaires = $stmt->fetchAll(PDO::FETCH_ASSOC);
?&gt;

&lt;!-- Dans la section tableau, remplacez le HTML statique par : --&gt;
&lt;div class="row justify-content-between mb-5"&gt;
    &lt;?php foreach ($stagiaires as $stagiaire): ?&gt;
        &lt;div class="card" style="width: 25.6rem;"&gt;
            &lt;div class="d-flex mb-2"&gt;
                &lt;img class="col-3" src="&lt;?php echo $stagiaire['photo']; ?&gt;" alt="&lt;?php echo htmlspecialchars($stagiaire['nom']); ?&gt;"&gt;
                &lt;h5 class="card-title"&gt;&lt;?php echo htmlspecialchars($stagiaire['nom']); ?&gt;&lt;/h5&gt;
            &lt;/div&gt;
            &lt;!-- ... autres détails dynamiques ... --&gt;
        &lt;/div&gt;
    &lt;?php endforeach; ?&gt;
&lt;/div&gt;
            </pre>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>