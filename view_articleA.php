<?php
// view_article.php - Page pour afficher un article spécifique d'un rédacteur (Design Facebook/YouTube)
require_once 'config.php';

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$pdo = getConnection();
$article = null;
$redactor = null;
$errors = [];
$success = '';

$article_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$redactor_id = isset($_GET['redactor_id']) ? (int)$_GET['redactor_id'] : 0;

if ($article_id <= 0) {
    header('Location: admin.php');
    exit();
}

try {
    // Récupérer l'article avec toutes les informations
    $stmt = $pdo->prepare("
        SELECT 
            a.*,
            c.nom as categorie_nom,
            c.couleur as categorie_couleur,
            c.image_path as categorie_image,
            u.nom as redacteur_nom,
            u.email as redacteur_email,
            (SELECT COUNT(*) FROM commentaires com WHERE com.article_id = a.id AND com.statut = 'approuve') as nb_commentaires,
            (SELECT COUNT(*) FROM vues v WHERE v.article_id = a.id) as nb_vues
        FROM articles a
        LEFT JOIN categories c ON a.categorie_id = c.id
        LEFT JOIN utilisateurs u ON a.id_redacteur = u.id
        WHERE a.id = ?
    ");
    $stmt->execute([$article_id]);
    $article = $stmt->fetch();
    
    if (!$article) {
        $errors[] = "Article non trouvé.";
    } else {
        // Si le redactor_id n'est pas fourni, le récupérer depuis l'article
        if ($redactor_id <= 0) {
            $redactor_id = $article['id_redacteur'];
        }
        
        // Récupérer les informations du rédacteur
        $stmt = $pdo->prepare("SELECT id, nom, email, role FROM utilisateurs WHERE id = ?");
        $stmt->execute([$redactor_id]);
        $redactor = $stmt->fetch();
        
        // Récupérer les médias de l'article
        $stmt = $pdo->prepare("SELECT * FROM medias WHERE id_article = ? ORDER BY type_media, id");
        $stmt->execute([$article_id]);
        $medias = $stmt->fetchAll();
    }
} catch(PDOException $e) {
    $errors[] = "Erreur de base de données : " . $e->getMessage();
}

// Gestion du changement de statut
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_status'])) {
    $new_status = $_POST['new_status'] ?? '';
    $valid_statuses = ['brouillon', 'en_attente', 'publié', 'rejeté', 'archivé', 'programme'];
    
    if (!in_array($new_status, $valid_statuses)) {
        $errors[] = "Statut invalide.";
    } else {
        try {
            // Vérifier que l'article existe
            $stmt = $pdo->prepare("SELECT id, titre, statut FROM articles WHERE id = ?");
            $stmt->execute([$article_id]);
            $existingArticle = $stmt->fetch();
            
            if ($existingArticle) {
                // Si on passe à "publié" et que c'était programmé
                if ($new_status === 'publié' && $existingArticle['statut'] === 'programme') {
                    $updateSql = "UPDATE articles SET statut = ?, date_modification = NOW(), date_publication_reelle = NOW(), date_publication_programmee = NULL WHERE id = ?";
                } 
                // Si on passe à "programme"
                elseif ($new_status === 'programme') {
                    $date_programmee = $_POST['date_publication'] ?? '';
                    $heure_programmee = $_POST['heure_publication'] ?? '';
                    
                    if (!empty($date_programmee) && !empty($heure_programmee)) {
                        $date_publication_programmee = $date_programmee . ' ' . $heure_programmee . ':00';
                        $updateSql = "UPDATE articles SET statut = ?, date_modification = NOW(), date_publication_programmee = ? WHERE id = ?";
                        $stmt = $pdo->prepare($updateSql);
                        $stmt->execute([$new_status, $date_publication_programmee, $article_id]);
                    } else {
                        $errors[] = "Pour programmer un article, veuillez spécifier une date et une heure.";
                    }
                }
                // Autres statuts
                else {
                    $updateSql = "UPDATE articles SET statut = ?, date_modification = NOW() WHERE id = ?";
                    $stmt = $pdo->prepare($updateSql);
                    $stmt->execute([$new_status, $article_id]);
                }
                
                if (empty($errors)) {
                    $success = "✅ Statut de l'article mis à jour avec succès !";
                    // Recharger les données de l'article
                    header("Location: view_article.php?id=" . $article_id . "&redactor_id=" . $redactor_id . "&success=" . urlencode($success));
                    exit();
                }
            } else {
                $errors[] = "Article non trouvé.";
            }
        } catch(PDOException $e) {
            $errors[] = "Erreur de base de données : " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($article['titre'] ?? 'Article'); ?> - Administration</title>
    <style>
        :root {
            --primary-color: #1877f2; /* Bleu Facebook */
            --secondary-color: #f0f2f5; /* Gris clair Facebook */
            --danger-color: #ff4444; /* Rouge YouTube */
            --success-color: #28a745; /* Vert succès */
            --warning-color: #ffc107; /* Jaune avertissement */
            --dark-color: #1c1e21; /* Noir Facebook */
            --light-color: #ffffff; /* Blanc */
            --border-color: #dddfe2; /* Bordure grise */
            --text-primary: #050505; /* Texte principal */
            --text-secondary: #65676b; /* Texte secondaire */
            --shadow: 0 1px 2px rgba(0, 0, 0, 0.1); /* Ombre légère */
            --shadow-lg: 0 2px 12px rgba(0, 0, 0, 0.1); /* Grande ombre */
            --radius: 8px; /* Rayon des coins */
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); /* Transition douce */
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: var(--secondary-color);
            color: var(--text-primary);
            line-height: 1.6;
            font-size: 14px;
        }

        /* Header Style Facebook */
        .admin-header {
            background-color: var(--light-color);
            box-shadow: var(--shadow);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            border-bottom: 1px solid var(--border-color);
        }

        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 16px;
            height: 56px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .logo {
            font-size: 24px;
            font-weight: bold;
            color: var(--primary-color);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-back {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--text-secondary);
            text-decoration: none;
            padding: 8px 12px;
            border-radius: var(--radius);
            transition: var(--transition);
        }

        .nav-back:hover {
            background-color: var(--secondary-color);
            color: var(--primary-color);
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .admin-badge {
            background-color: var(--primary-color);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .logout-btn {
            background-color: var(--danger-color);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: var(--transition);
        }

        .logout-btn:hover {
            background-color: #cc0000;
            transform: translateY(-1px);
        }

        /* Main Content Container */
        .main-container {
            max-width: 1200px;
            margin: 76px auto 20px;
            padding: 0 16px;
            display: grid;
            grid-template-columns: 1fr 320px;
            gap: 20px;
        }

        /* Alert Messages */
        .alert {
            padding: 12px 16px;
            border-radius: var(--radius);
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.3s ease;
        }

        .alert-success {
            background-color: #e7f5e9;
            color: #2e7d32;
            border-left: 4px solid var(--success-color);
        }

        .alert-error {
            background-color: #ffebee;
            color: #c62828;
            border-left: 4px solid var(--danger-color);
        }

        /* Article Container - Style YouTube/Facebook */
        .article-container {
            background-color: var(--light-color);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 20px;
        }

        .article-header {
            padding: 20px;
            border-bottom: 1px solid var(--border-color);
            position: relative;
        }

        .article-title {
            font-size: 24px;
            font-weight: 700;
            line-height: 1.3;
            margin-bottom: 12px;
            color: var(--text-primary);
        }

        .article-meta {
            display: flex;
            align-items: center;
            gap: 16px;
            color: var(--text-secondary);
            font-size: 13px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .category-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            background-color: var(--secondary-color);
            border-radius: 16px;
            font-size: 13px;
            font-weight: 500;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 16px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .status-draft { background-color: #fff3cd; color: #856404; }
        .status-pending { background-color: #cce5ff; color: #004085; }
        .status-published { background-color: #d4edda; color: #155724; }
        .status-rejected { background-color: #f8d7da; color: #721c24; }
        .status-archived { background-color: #e2e3e5; color: #383d41; }
        .status-programme { background-color: #d1ecf1; color: #0c5460; }

        /* Content Area */
        .article-content-wrapper {
            padding: 20px;
        }

        .article-description {
            font-size: 16px;
            color: var(--text-primary);
            line-height: 1.6;
            margin-bottom: 20px;
            padding: 16px;
            background-color: var(--secondary-color);
            border-radius: var(--radius);
            border-left: 4px solid var(--primary-color);
        }

        .article-content {
            font-size: 15px;
            line-height: 1.8;
            color: var(--text-primary);
        }

        .article-content h2, .article-content h3 {
            margin: 24px 0 12px;
            color: var(--text-primary);
            font-weight: 600;
        }

        .article-content p {
            margin-bottom: 16px;
        }

        .article-content img {
            max-width: 100%;
            height: auto;
            border-radius: var(--radius);
            margin: 16px 0;
            box-shadow: var(--shadow);
        }

        /* Media Gallery - Style Instagram */
        .media-section {
            margin: 30px 0;
        }

        .media-section h3 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 16px;
            padding-bottom: 8px;
            border-bottom: 2px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .media-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 12px;
        }

        .media-item {
            position: relative;
            border-radius: var(--radius);
            overflow: hidden;
            background-color: var(--secondary-color);
            cursor: pointer;
            transition: var(--transition);
            aspect-ratio: 1;
        }

        .media-item:hover {
            transform: scale(1.02);
            box-shadow: var(--shadow-lg);
        }

        .media-item img, .media-item video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .media-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(transparent, rgba(0,0,0,0.7));
            padding: 8px;
            color: white;
            font-size: 11px;
            opacity: 0;
            transition: var(--transition);
        }

        .media-item:hover .media-overlay {
            opacity: 1;
        }

        /* Sidebar - Style Facebook */
        .sidebar {
            position: sticky;
            top: 76px;
            height: calc(100vh - 96px);
            overflow-y: auto;
        }

        .sidebar-card {
            background-color: var(--light-color);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 20px;
            margin-bottom: 20px;
        }

        .sidebar-card h3 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Redactor Info Card */
        .redactor-card {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            background-color: var(--secondary-color);
            border-radius: var(--radius);
            margin-bottom: 12px;
            transition: var(--transition);
            text-decoration: none;
            color: inherit;
        }

        .redactor-card:hover {
            background-color: var(--border-color);
        }

        .redactor-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(45deg, var(--primary-color), #42b72a);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 16px;
        }

        .redactor-info h4 {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .redactor-info p {
            font-size: 12px;
            color: var(--text-secondary);
        }

        /* Stats Grid - Style YouTube Analytics */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 20px;
        }

        .stat-card {
            background-color: var(--secondary-color);
            padding: 16px;
            border-radius: var(--radius);
            text-align: center;
            transition: var(--transition);
            cursor: pointer;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .stat-card .number {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 4px;
            color: var(--primary-color);
        }

        .stat-card .label {
            font-size: 12px;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Status Form - Style Facebook Forms */
        .status-form {
            margin-top: 20px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 14px;
            color: var(--text-primary);
        }

        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            font-size: 14px;
            background-color: var(--light-color);
            transition: var(--transition);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(24, 119, 242, 0.2);
        }

        .datetime-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        /* Action Buttons - Style YouTube/Facebook */
        .action-buttons {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 8px;
            margin-top: 20px;
        }

        .btn {
            padding: 10px 16px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: none;
            text-decoration: none;
            color: white;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow);
        }

        .btn-primary {
            background-color: var(--primary-color);
        }

        .btn-primary:hover {
            background-color: #166fe5;
        }

        .btn-secondary {
            background-color: #65676b;
        }

        .btn-secondary:hover {
            background-color: #5c5e62;
        }

        .btn-danger {
            background-color: var(--danger-color);
        }

        .btn-danger:hover {
            background-color: #cc0000;
        }

        .btn-success {
            background-color: var(--success-color);
        }

        .btn-success:hover {
            background-color: #218838;
        }

        .btn-warning {
            background-color: var(--warning-color);
            color: #212529;
        }

        .btn-warning:hover {
            background-color: #e0a800;
        }

        /* Modal for Media Preview */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.9);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            max-width: 90%;
            max-height: 90%;
            position: relative;
        }

        .modal-content img, .modal-content video {
            width: 100%;
            height: auto;
            max-height: 80vh;
            border-radius: var(--radius);
        }

        .close-modal {
            position: absolute;
            top: -40px;
            right: 0;
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
        }

        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid var(--border-color);
            border-top-color: var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .main-container {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                position: static;
                height: auto;
            }
        }

        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                height: auto;
                padding: 12px 16px;
                gap: 12px;
            }
            
            .main-container {
                margin-top: 120px;
            }
            
            .article-title {
                font-size: 20px;
            }
            
            .action-buttons {
                grid-template-columns: 1fr;
            }
            
            .media-grid {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            }
        }

        @media (max-width: 480px) {
            .article-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .datetime-group {
                grid-template-columns: 1fr;
            }
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--secondary-color);
        }

        ::-webkit-scrollbar-thumb {
            background: #bcc0c4;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #8a8d91;
        }

        /* Utility Classes */
        .text-center { text-align: center; }
        .text-muted { color: var(--text-secondary); }
        .mb-3 { margin-bottom: 16px; }
        .mt-3 { margin-top: 16px; }
        .py-3 { padding-top: 16px; padding-bottom: 16px; }
        .px-3 { padding-left: 16px; padding-right: 16px; }
        .d-flex { display: flex; }
        .align-items-center { align-items: center; }
        .justify-content-between { justify-content: space-between; }
        .gap-2 { gap: 8px; }
        .gap-3 { gap: 12px; }
        .w-100 { width: 100%; }
    </style>
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Header Style Facebook -->
    <header class="admin-header">
        <div class="header-container">
            <div class="header-left">
                <a href="admin.php" class="logo">
                    <i class="fas fa-cogs"></i> Admin
                </a>
                <a href="admin.php?view_articles=<?php echo $redactor_id; ?>" class="nav-back">
                    <i class="fas fa-arrow-left"></i>
                    <span>Retour aux articles</span>
                </a>
            </div>
            <div class="header-right">
                <div class="admin-badge">
                    <i class="fas fa-crown"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                </div>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </div>
    </header>

    <div class="main-container">
        <!-- Main Content Area -->
        <main>
            <!-- Alert Messages -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        <strong>Erreur :</strong>
                        <?php foreach ($errors as $error): ?>
                            <div><?php echo htmlspecialchars($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <div><?php echo htmlspecialchars($success); ?></div>
                </div>
            <?php endif; ?>

            <?php if ($article && $redactor): ?>
                <!-- Article Container -->
                <div class="article-container">
                    <!-- Article Header -->
                    <div class="article-header">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <h1 class="article-title"><?php echo htmlspecialchars($article['titre']); ?></h1>
                                <div class="article-meta">
                                    <div class="meta-item">
                                        <i class="far fa-calendar"></i>
                                        <span>Créé le <?php echo date('d/m/Y à H:i', strtotime($article['date_creation'])); ?></span>
                                    </div>
                                    
                                    <?php if ($article['date_modification']): ?>
                                    <div class="meta-item">
                                        <i class="fas fa-edit"></i>
                                        <span>Modifié le <?php echo date('d/m/Y à H:i', strtotime($article['date_modification'])); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($article['date_publication_reelle']): ?>
                                    <div class="meta-item">
                                        <i class="fas fa-check-circle"></i>
                                        <span>Publié le <?php echo date('d/m/Y à H:i', strtotime($article['date_publication_reelle'])); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($article['date_publication_programmee']): ?>
                                    <div class="meta-item">
                                        <i class="far fa-clock"></i>
                                        <span>Programmé pour le <?php echo date('d/m/Y à H:i', strtotime($article['date_publication_programmee'])); ?></span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <?php if ($article['categorie_nom']): ?>
                                <div class="category-chip">
                                    <i class="fas fa-tag"></i>
                                    <?php echo htmlspecialchars($article['categorie_nom']); ?>
                                </div>
                                <?php endif; ?>
                                
                                <?php
                                $status_class = '';
                                $status_text = '';
                                switch($article['statut']) {
                                    case 'brouillon':
                                        $status_class = 'status-draft';
                                        $status_text = 'Brouillon';
                                        break;
                                    case 'en_attente':
                                        $status_class = 'status-pending';
                                        $status_text = 'En attente';
                                        break;
                                    case 'publié':
                                        $status_class = 'status-published';
                                        $status_text = 'Publié';
                                        break;
                                    case 'rejeté':
                                        $status_class = 'status-rejected';
                                        $status_text = 'Rejeté';
                                        break;
                                    case 'archivé':
                                        $status_class = 'status-archived';
                                        $status_text = 'Archivé';
                                        break;
                                    case 'programme':
                                        $status_class = 'status-programme';
                                        $status_text = 'Programmé';
                                        break;
                                    default:
                                        $status_class = 'status-draft';
                                        $status_text = $article['statut'];
                                }
                                ?>
                                <div class="status-badge <?php echo $status_class; ?>">
                                    <i class="fas fa-circle"></i> <?php echo $status_text; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Article Content -->
                    <div class="article-content-wrapper">
                        <!-- Description -->
                        <div class="article-description">
                            <strong>Description :</strong> <?php echo htmlspecialchars($article['description']); ?>
                        </div>

                        <!-- Main Content -->
                        <div class="article-content">
                            <?php echo htmlspecialchars_decode($article['contenu']); ?>
                        </div>

                        <!-- Media Gallery -->
                        <?php if (!empty($medias)): ?>
                        <div class="media-section">
                            <h3><i class="fas fa-images"></i> Médias associés</h3>
                            <div class="media-grid" id="mediaGallery">
                                <?php foreach ($medias as $index => $media): ?>
                                <div class="media-item" onclick="openMediaModal(<?php echo $index; ?>)">
                                    <?php if ($media['type_media'] === 'image'): ?>
                                        <img src="<?php echo htmlspecialchars($media['chemin']); ?>" 
                                             alt="<?php echo htmlspecialchars($media['nom_fichier']); ?>"
                                             loading="lazy"
                                             data-media-index="<?php echo $index; ?>">
                                    <?php else: ?>
                                        <video 
                                            data-media-index="<?php echo $index; ?>"
                                            poster="<?php echo htmlspecialchars($media['chemin']); ?>">
                                            <source src="<?php echo htmlspecialchars($media['chemin']); ?>" type="video/mp4">
                                        </video>
                                    <?php endif; ?>
                                    <div class="media-overlay">
                                        <div><?php echo htmlspecialchars($media['nom_fichier']); ?></div>
                                        <div><?php echo round($media['taille'] / 1024, 2); ?> KB</div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Status Change Form -->
                        <div class="status-form">
                            <h3><i class="fas fa-exchange-alt"></i> Modifier le statut</h3>
                            <form method="POST" action="" id="statusForm">
                                <div class="form-group">
                                    <label for="new_status">Nouveau statut :</label>
                                    <select id="new_status" name="new_status" class="form-control" required>
                                        <option value="brouillon" <?php echo ($article['statut'] === 'brouillon') ? 'selected' : ''; ?>>Brouillon</option>
                                        <option value="en_attente" <?php echo ($article['statut'] === 'en_attente') ? 'selected' : ''; ?>>En attente</option>
                                        <option value="publié" <?php echo ($article['statut'] === 'publié') ? 'selected' : ''; ?>>Publié</option>
                                        <option value="rejeté" <?php echo ($article['statut'] === 'rejeté') ? 'selected' : ''; ?>>Rejeté</option>
                                        <option value="archivé" <?php echo ($article['statut'] === 'archivé') ? 'selected' : ''; ?>>Archivé</option>
                                        <option value="programme" <?php echo ($article['statut'] === 'programme') ? 'selected' : ''; ?>>Programmé</option>
                                    </select>
                                </div>
                                
                                <div id="programmingOptions" style="display: <?php echo ($article['statut'] === 'programme') ? 'block' : 'none'; ?>;">
                                    <div class="form-group">
                                        <label>Date de publication programmée :</label>
                                        <div class="datetime-group">
                                            <input type="date" id="date_publication" name="date_publication" 
                                                   class="form-control"
                                                   value="<?php echo !empty($article['date_publication_programmee']) ? date('Y-m-d', strtotime($article['date_publication_programmee'])) : ''; ?>"
                                                   min="<?php echo date('Y-m-d'); ?>">
                                            <input type="time" id="heure_publication" name="heure_publication" 
                                                   class="form-control"
                                                   value="<?php echo !empty($article['date_publication_programmee']) ? date('H:i', strtotime($article['date_publication_programmee'])) : ''; ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <button type="submit" name="change_status" class="btn btn-primary w-100">
                                    <i class="fas fa-save"></i> Mettre à jour
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="edit_article.php?id=<?php echo $article_id; ?>&redactor_id=<?php echo $redactor_id; ?>" 
                       class="btn btn-primary">
                        <i class="fas fa-edit"></i> Modifier
                    </a>
                    
                    <?php if ($article['statut'] === 'publié'): ?>
                    <a href="categorie_detail.php?article=<?php echo $article_id; ?>" 
                       class="btn btn-success" target="_blank">
                        <i class="fas fa-eye"></i> Voir public
                    </a>
                    <?php endif; ?>
                    
                    <button onclick="window.print()" class="btn btn-secondary">
                        <i class="fas fa-print"></i> Imprimer
                    </button>
                    
                    <a href="admin.php?delete_article=<?php echo $article_id; ?>&redactor_id=<?php echo $redactor_id; ?>" 
                       class="btn btn-danger"
                       onclick="return confirmDelete()">
                        <i class="fas fa-trash"></i> Supprimer
                    </a>
                </div>

            <?php else: ?>
                <!-- Article Not Found -->
                <div class="article-container text-center py-3 px-3">
                    <i class="fas fa-exclamation-triangle" style="font-size: 64px; color: var(--danger-color); margin-bottom: 20px;"></i>
                    <h2>Article non trouvé</h2>
                    <p class="text-muted">L'article que vous recherchez n'existe pas ou vous n'avez pas les permissions nécessaires.</p>
                    <a href="admin.php" class="btn btn-primary mt-3">
                        <i class="fas fa-arrow-left"></i> Retour à l'administration
                    </a>
                </div>
            <?php endif; ?>
        </main>

        <!-- Sidebar -->
        <aside class="sidebar">
            <!-- Redactor Info Card -->
            <div class="sidebar-card">
                <h3><i class="fas fa-user-edit"></i> Rédacteur</h3>
                <a href="admin.php?view_articles=<?php echo $redactor_id; ?>" class="redactor-card">
                    <div class="redactor-avatar">
                        <?php echo strtoupper(substr($redactor['nom'], 0, 1)); ?>
                    </div>
                    <div class="redactor-info">
                        <h4><?php echo htmlspecialchars($redactor['nom']); ?></h4>
                        <p><?php echo htmlspecialchars($redactor['email']); ?></p>
                        <p><small class="text-muted">Rédacteur</small></p>
                    </div>
                </a>
            </div>

            <!-- Statistics Card -->
            <div class="sidebar-card">
                <h3><i class="fas fa-chart-line"></i> Statistiques</h3>
                <div class="stats-grid">
                    <div class="stat-card" onclick="location.href='#comments'">
                        <div class="number"><?php echo $article['nb_vues'] ?? 0; ?></div>
                        <div class="label">Vues</div>
                    </div>
                    <div class="stat-card" onclick="location.href='#comments'">
                        <div class="number"><?php echo $article['nb_commentaires'] ?? 0; ?></div>
                        <div class="label">Commentaires</div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions Card -->
            <div class="sidebar-card">
                <h3><i class="fas fa-bolt"></i> Actions rapides</h3>
                <div class="action-buttons">
                    <a href="admin.php?change_article_status=<?php echo $article_id; ?>&new_status=publié&redactor_id=<?php echo $redactor_id; ?>" 
                       class="btn btn-success" onclick="return confirm('Publier cet article maintenant ?')">
                        <i class="fas fa-paper-plane"></i> Publier
                    </a>
                    
                    <a href="admin.php?change_article_status=<?php echo $article_id; ?>&new_status=archivé&redactor_id=<?php echo $redactor_id; ?>" 
                       class="btn btn-warning" onclick="return confirm('Archiver cet article ?')">
                        <i class="fas fa-archive"></i> Archiver
                    </a>
                </div>
            </div>

            <!-- Article Details Card -->
            <div class="sidebar-card">
                <h3><i class="fas fa-info-circle"></i> Détails</h3>
                <div class="text-muted mb-3">
                    <div><strong>ID :</strong> <?php echo $article_id; ?></div>
                    <div><strong>Rédacteur ID :</strong> <?php echo $redactor_id; ?></div>
                    <div><strong>Catégorie ID :</strong> <?php echo $article['categorie_id'] ?? 'Non défini'; ?></div>
                    <div><strong>Dernière modification :</strong> <?php echo $article['date_modification'] ? date('d/m/Y H:i', strtotime($article['date_modification'])) : 'Jamais'; ?></div>
                </div>
            </div>
        </aside>
    </div>

    <!-- Media Modal -->
    <div class="modal" id="mediaModal">
        <div class="modal-content">
            <button class="close-modal" onclick="closeMediaModal()">
                <i class="fas fa-times"></i>
            </button>
            <div id="modalMediaContent"></div>
            <div class="d-flex justify-content-between align-items-center mt-3">
                <button onclick="prevMedia()" class="btn btn-secondary">
                    <i class="fas fa-chevron-left"></i> Précédent
                </button>
                <span id="mediaCounter" class="text-muted"></span>
                <button onclick="nextMedia()" class="btn btn-secondary">
                    Suivant <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </div>
    </div>

    <script>
        // Gestion de la modal des médias
        let currentMediaIndex = 0;
        const mediaItems = document.querySelectorAll('.media-item');
        const mediaModal = document.getElementById('mediaModal');
        const modalContent = document.getElementById('modalMediaContent');
        const mediaCounter = document.getElementById('mediaCounter');

        function openMediaModal(index) {
            currentMediaIndex = index;
            updateMediaModal();
            mediaModal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeMediaModal() {
            mediaModal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        function prevMedia() {
            currentMediaIndex = (currentMediaIndex - 1 + mediaItems.length) % mediaItems.length;
            updateMediaModal();
        }

        function nextMedia() {
            currentMediaIndex = (currentMediaIndex + 1) % mediaItems.length;
            updateMediaModal();
        }

        function updateMediaModal() {
            const mediaItem = mediaItems[currentMediaIndex];
            const mediaElement = mediaItem.querySelector('img, video');
            
            if (mediaElement.tagName === 'IMG') {
                modalContent.innerHTML = `<img src="${mediaElement.src}" alt="${mediaElement.alt}" style="max-width: 100%; max-height: 70vh; border-radius: 8px;">`;
            } else {
                modalContent.innerHTML = `
                    <video controls autoplay style="max-width: 100%; max-height: 70vh; border-radius: 8px;">
                        <source src="${mediaElement.querySelector('source').src}" type="video/mp4">
                        Votre navigateur ne supporte pas la lecture de vidéos.
                    </video>
                `;
            }
            
            mediaCounter.textContent = `${currentMediaIndex + 1} / ${mediaItems.length}`;
        }

        // Fermer la modal avec ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeMediaModal();
            } else if (e.key === 'ArrowLeft') {
                prevMedia();
            } else if (e.key === 'ArrowRight') {
                nextMedia();
            }
        });

        // Gestion du formulaire de statut
        document.getElementById('new_status').addEventListener('change', function() {
            const programmingOptions = document.getElementById('programmingOptions');
            if (this.value === 'programme') {
                programmingOptions.style.display = 'block';
            } else {
                programmingOptions.style.display = 'none';
            }
        });

        // Validation du formulaire
        document.getElementById('statusForm').addEventListener('submit', function(e) {
            const status = document.getElementById('new_status').value;
            const datePub = document.getElementById('date_publication');
            const heurePub = document.getElementById('heure_publication');
            
            if (status === 'programme') {
                if (!datePub.value || !heurePub.value) {
                    e.preventDefault();
                    alert('Veuillez remplir la date et l\'heure pour programmer la publication.');
                    return false;
                }
                
                const selectedDate = new Date(datePub.value + 'T' + heurePub.value + ':00');
                const now = new Date();
                
                if (selectedDate <= now) {
                    e.preventDefault();
                    alert('La date de publication doit être dans le futur.');
                    return false;
                }
            }
            
            return true;
        });

        // Confirmation de suppression
        function confirmDelete() {
            return confirm('Êtes-vous sûr de vouloir supprimer définitivement cet article ?\n\nCette action est irréversible et supprimera également tous les commentaires et médias associés.');
        }

        // Date minimum pour le champ date
        document.getElementById('date_publication').min = new Date().toISOString().split('T')[0];

        // Animation d'apparition
        document.addEventListener('DOMContentLoaded', function() {
            const elements = document.querySelectorAll('.article-container, .sidebar-card');
            elements.forEach((element, index) => {
                element.style.opacity = '0';
                element.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    element.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }, index * 100);
            });

            // Scroll smooth vers les ancres
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        e.preventDefault();
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });
        });

        // Lazy loading pour les images
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.src = img.dataset.src;
                        img.classList.add('loaded');
                        imageObserver.unobserve(img);
                    }
                });
            });

            document.querySelectorAll('img[data-src]').forEach(img => {
                imageObserver.observe(img);
            });
        }

        // Gestion du clic en dehors de la modal pour la fermer
        mediaModal.addEventListener('click', function(e) {
            if (e.target === mediaModal) {
                closeMediaModal();
            }
        });
    </script>
</body>
</html>