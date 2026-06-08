<?php

require_once 'config.php';
require_once 'conn.php';

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$pdo = getConnection();
$errors = [];
$success = '';




// Récupérer le nom d'utilisateur depuis la session
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Administrateur';

// Fonction pour mettre à jour les statistiques admin
function updateAdminStats($pdo) {
    $stats = [
        ['key' => 'categories', 'label' => 'Catégories', 'query' => "SELECT COUNT(*) as count FROM categories", 'order' => 1],
        ['key' => 'commentaires', 'label' => 'Commentaires', 'query' => "SELECT COUNT(*) as count FROM commentaires", 'order' => 2],
        ['key' => 'redacteurs', 'label' => 'Rédacteurs', 'query' => "SELECT COUNT(*) as count FROM utilisateurs WHERE role = 'redacteur'", 'order' => 3],
        ['key' => 'utilisateurs', 'label' => 'Utilisateurs', 'query' => "SELECT COUNT(*) as count FROM utilisateurs", 'order' => 4],
        ['key' => 'popups', 'label' => 'Popups', 'query' => "SELECT COUNT(*) as count FROM popups", 'order' => 5],
        ['key' => 'articles', 'label' => 'Articles', 'query' => "SELECT COUNT(*) as count FROM articles", 'order' => 6],
        ['key' => 'stagiaires', 'label' => 'Stagiaires', 'query' => "SELECT COUNT(*) as count FROM stagiaires", 'order' => 7],
        ['key' => 'pages', 'label' => 'Pages', 'query' => "SELECT COUNT(DISTINCT page_type) as count FROM page_stats", 'order' => 8],
    ];

    foreach ($stats as $stat) {
        try {
            $stmt = $pdo->query($stat['query']);
            $count = $stmt->fetch()['count'];
            $insert = $pdo->prepare("INSERT INTO page_stats (stat_key, stat_value, stat_label, display_order, page_type) VALUES (?, ?, ?, ?, 'admin') ON DUPLICATE KEY UPDATE stat_value = VALUES(stat_value), stat_label = VALUES(stat_label)");
            $insert->execute([$stat['key'], $count, $stat['label'], $stat['order']]);
        } catch(PDOException $e) {
            error_log("Erreur lors de la mise à jour de la statistique {$stat['key']}: " . $e->getMessage());
        }
    }
}

// Mettre à jour les statistiques automatiquement
updateAdminStats($pdo);

// Récupérer les statistiques depuis page_stats
$admin_stats = [];
try {
    $stmt = $pdo->prepare("SELECT stat_key, stat_value FROM page_stats WHERE page_type = 'admin' ORDER BY display_order");
    $stmt->execute();
    while ($row = $stmt->fetch()) {
        $admin_stats[$row['stat_key']] = $row['stat_value'];
    }
} catch(PDOException $e) {
    error_log("Erreur lors de la récupération des statistiques depuis page_stats: " . $e->getMessage());
}

// Assigner les variables des statistiques
$categories_count = $admin_stats['categories'] ?? 0;
$commentaires_count = $admin_stats['commentaires'] ?? 0;
$redacteurs_count = $admin_stats['redacteurs'] ?? 0;
$utilisateurs_count = $admin_stats['utilisateurs'] ?? 0;
$popups_count = $admin_stats['popups'] ?? 0;
$articles_count = $admin_stats['articles'] ?? 0;
$stagiaires_count = $admin_stats['stagiaires'] ?? 0;
$pages_count = $admin_stats['pages'] ?? 0;

// Récupérer les articles récents
$articles_recents = [];
try {
    // Note: Correction de 'auteur_id' à 'id_redacteur' si c'est le bon nom de colonne
    $stmt = $pdo->query("SELECT a.*, u.nom as auteur_nom FROM articles a 
                         LEFT JOIN utilisateurs u ON a.id_redacteur = u.id 
                         ORDER BY a.date_publication_reelle DESC LIMIT 5");
    $articles_recents = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Ne rien faire si erreur
    error_log("Erreur lors de la récupération des articles récents: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Ghostroar</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Century Gothic', sans-serif;
        }

        :root {
            --primary-color: #0ea603;
            --primary-dark: #0a7d02;
            --primary-light: #10c408;
            --primary-transparent: rgba(14, 166, 3, 0.1);
            --sidebar-width: 250px;
            --header-height: 70px;
            --transition-speed: 0.3s;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --shadow-hover: 0 10px 15px rgba(0, 0, 0, 0.1);
        }

        body {
            background-color: #f5f7fa;
            color: #333;
            overflow-x: hidden;
        }

        /* Container principal */
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--primary-color), var(--primary-dark));
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: width var(--transition-speed);
            z-index: 1000;
            box-shadow: var(--shadow);
        }

        .sidebar-header {
            padding: 25px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-header h2 {
            color: white;
            font-size: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 5px;
        }

        .sidebar-header p {
            font-size: 12px;
            opacity: 0.8;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .sidebar-menu ul {
            list-style: none;
        }

        .sidebar-menu li {
            margin-bottom: 5px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 15px 25px;
            color: white;
            text-decoration: none;
            transition: all var(--transition-speed);
            border-left: 4px solid transparent;
        }

        .sidebar-menu a:hover {
            background-color: rgba(255, 255, 255, 0.1);
            border-left: 4px solid white;
            padding-left: 30px;
        }

        .sidebar-menu a.active {
            background-color: rgba(255, 255, 255, 0.2);
            border-left: 4px solid white;
            font-weight: bold;
        }

        .sidebar-menu i {
            width: 25px;
            margin-right: 15px;
            font-size: 18px;
        }

        /* Contenu principal */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            transition: margin-left var(--transition-speed);
        }

        /* Header */
        .header {
            background-color: white;
            height: var(--header-height);
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 30px;
            box-shadow: var(--shadow);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-left h1 {
            color: var(--primary-color);
            font-size: 24px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            position: relative;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background-color: var(--primary-color);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: bold;
            color: #333;
        }

        .user-role {
            font-size: 12px;
            color: #666;
            background-color: var(--primary-transparent);
            padding: 2px 8px;
            border-radius: 10px;
            text-align: center;
        }

        .logout-btn {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color var(--transition-speed);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .logout-btn:hover {
            background-color: var(--primary-dark);
        }

        /* Dropdown menu */
        .dropdown-menu {
            position: absolute;
            top: 60px;
            right: 0;
            background-color: white;
            border-radius: 8px;
            box-shadow: var(--shadow-hover);
            width: 200px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all var(--transition-speed);
            z-index: 1000;
        }

        .user-profile:hover .dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-menu a {
            display: block;
            padding: 15px 20px;
            color: #333;
            text-decoration: none;
            transition: background-color var(--transition-speed);
            border-bottom: 1px solid #eee;
        }

        .dropdown-menu a:last-child {
            border-bottom: none;
        }

        .dropdown-menu a:hover {
            background-color: #f5f5f5;
            color: var(--primary-color);
        }

        /* Contenu du dashboard */
        .dashboard-content {
            padding: 30px;
        }

        .welcome-section {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }

        .welcome-section h2 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background-color: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--shadow);
            transition: transform var(--transition-speed), box-shadow var(--transition-speed);
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }
        a {
            text-decoration: none;
        }

        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-hover);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background-color: var(--primary-color);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background-color: var(--primary-transparent);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }

        .stat-icon i {
            font-size: 28px;
            color: var(--primary-color);
        }

        .stat-info h3 {
            font-size: 14px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }

        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }

        /* Table des articles récents */
        .recent-section {
            background-color: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: var(--shadow);
            margin-bottom: 40px;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .section-header h2 {
            color: #333;
            font-size: 22px;
        }

        .view-all {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .view-all:hover {
            text-decoration: underline;
        }

        .recent-table {
            width: 100%;
            border-collapse: collapse;
        }

        .recent-table th {
            background-color: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #666;
            border-bottom: 2px solid #eee;
        }

        .recent-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }

        .recent-table tr:hover {
            background-color: #f8f9fa;
        }

        .article-title {
            font-weight: 600;
            color: #333;
            text-decoration: none;
        }

        .article-title:hover {
            color: var(--primary-color);
        }

        .status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status.published {
            background-color: rgba(16, 196, 8, 0.1);
            color: #10c408;
        }

        .status.draft {
            background-color: rgba(255, 193, 7, 0.1);
            color: #ffc107;
        }

        /* Quick actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
        }

        .action-btn {
            background-color: white;
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
            padding: 20px;
            border-radius: 15px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 15px;
            cursor: pointer;
            transition: all var(--transition-speed);
            text-decoration: none;
            text-align: center;
        }

        .action-btn:hover {
            background-color: var(--primary-color);
            color: white;
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        .action-btn i {
            font-size: 30px;
        }

        /* Message d'erreur si non admin */
        .error-message {
            background-color: #ffebee;
            color: #c62828;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #c62828;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar-header h2 span,
            .sidebar-menu a span {
                display: none;
            }
            
            .sidebar-header h2 {
                justify-content: center;
            }
            
            .sidebar-menu a {
                justify-content: center;
                padding: 15px;
            }
            
            .sidebar-menu i {
                margin-right: 0;
                font-size: 20px;
            }
            
            .main-content {
                margin-left: 70px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .header {
                padding: 0 15px;
            }
            
            .user-info {
                display: none;
            }
            
            .dashboard-content {
                padding: 20px 15px;
            }
        }

        @media (max-width: 480px) {
            .sidebar {
                width: 0;
                overflow: hidden;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .mobile-menu-toggle {
                display: block;
                background: none;
                border: none;
                font-size: 24px;
                color: var(--primary-color);
                cursor: pointer;
                margin-right: 15px;
            }
            
            .mobile-menu-toggle i {
                font-size: 24px;
            }
        }

        /* Animation pour les cartes */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .stat-card {
            animation: fadeInUp 0.5s ease forwards;
        }

        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }
        .stat-card:nth-child(5) { animation-delay: 0.5s; }
        .stat-card:nth-child(6) { animation-delay: 0.6s; }
        .stat-card:nth-child(7) { animation-delay: 0.7s; }
        .stat-card:nth-child(8) { animation-delay: 0.8s; }
        .stat-card:nth-child(9) { animation-delay: 0.9s; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-ghost"></i> <span>Ghostroar</span></h2>
                <p>Administration</p>
            </div>
            
            <nav class="sidebar-menu">
                <ul>
                    <li><a href="admin.php" class="active"><i class="fas fa-tachometer-alt"></i> <span>Tableau de bord</span></a></li>
                    <li><a href="admin_categories.php"><i class="fas fa-folder"></i> <span>Catégories</span></a></li>
                    <li><a href="admin_commentaires.php"><i class="fas fa-comments"></i> <span>Commentaires</span></a></li>
                    <li><a href="admin_redacteurs.php"><i class="fas fa-edit"></i> <span>Rédacteurs</span></a></li>
                    <li><a href="admin_utilisateurs.php"><i class="fas fa-users"></i> <span>Tous les utilisateurs</span></a></li>
                    <li><a href="admin_popups.php"><i class="fas fa-window-maximize"></i> <span>Popups</span></a></li>
                    <li><a href="admin_articles.php"><i class="fas fa-newspaper"></i> <span>Tous les articles</span></a></li>
                    <li><a href="admin_stagiaires.php"><i class="fas fa-user-graduate"></i> <span>Stagiaires</span></a></li>
                    <li><a href="admin_ecrire_article.php"><i class="fas fa-pen"></i> <span>Écrire un article</span></a></li>
                    <li><a href="admin_pages.php"><i class="fas fa-file-alt"></i> <span>Gérer les pages</span></a></li>
                </ul>
            </nav>
        </aside>

        <!-- Contenu principal -->
        <main class="main-content">
            <!-- Header -->
            <header class="header">
                <div class="header-left">
                    <button class="mobile-menu-toggle" style="display: none;">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1>Dashboard Admin</h1>
                </div>
                
                <div class="header-right">
                    <div class="user-profile">
                        <div class="user-avatar">
                            <?php echo isset($user_name) ? strtoupper(substr($user_name, 0, 1)) : 'A'; ?>
                        </div>
                        <div class="user-info">
                            <span class="user-name"><?php echo htmlspecialchars($user_name); ?></span>
                            <span class="user-role">Administrateur</span>
                        </div>
                        
                        <!-- <div class="dropdown-menu">
                            <a href="admin_profile.php"><i class="fas fa-user"></i> Mon profil</a>
                            <a href="admin_settings.php"><i class="fas fa-cog"></i> Paramètres</a>
                            <a href="#" onclick="confirmLogout()"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
                        </div> -->
                    </div>
                    
                    <button class="logout-btn" onclick="confirmLogout()">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </button>
                </div>
            </header>

            <!-- Contenu du dashboard -->
            <div class="dashboard-content">

                <!-- Cartes de statistiques -->
                <section class="stats-grid">
                    <a href="admin_categories.php" class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-folder"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Catégories</h3>
                            <div class="stat-number"><?php echo $categories_count; ?></div>
                        </div>
                    </a>
                    
                    <a href="admin_commentaires.php" class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Commentaires</h3>
                            <div class="stat-number"><?php echo $commentaires_count; ?></div>
                        </div>
                    </a>
                    
                    <a href="admin_redacteurs.php" class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-edit"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Rédacteurs</h3>
                            <div class="stat-number"><?php echo $redacteurs_count; ?></div>
                        </div>
                    </a>
                    
                    <a href="admin_utilisateurs.php" class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Utilisateurs</h3>
                            <div class="stat-number"><?php echo $utilisateurs_count; ?></div>
                        </div>
                    </a>
                    
                    <a href="admin_popups.php" class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-window-maximize"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Popups</h3>
                            <div class="stat-number"><?php echo $popups_count; ?></div>
                        </div>
                    </a>
                    
                    <a href="admin_articles.php" class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-newspaper"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Articles</h3>
                            <div class="stat-number"><?php echo $articles_count; ?></div>
                        </div>
                    </a>
                    
                    <a href="admin_stagiaires.php" class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Stagiaires</h3>
                            <div class="stat-number"><?php echo $stagiaires_count; ?></div>
                        </div>
                    </a>
                    
                    <a href="admin_pages.php" class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Pages</h3>
                            <div class="stat-number"><?php echo $pages_count; ?></div>
                        </div>
                    </a>
                </section>

                <!-- Articles récents -->
                <section class="recent-section">
                    <div class="section-header">
                        <h2>Articles récents</h2>
                        <a href="admin_articles.php" class="view-all">
                            Voir tout <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                    
                    <table class="recent-table">
                        <thead>
                            <tr>
                                <th>Titre</th>
                                <th>Auteur</th>
                                <th>Date</th>
                                <th>Statut</th>
                                <th>Vues</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($articles_recents)): ?>
                                <?php foreach ($articles_recents as $article): ?>
                                <tr>
                                    <td>
                                        <a href="#" class="article-title" onclick="showArticleDetails(<?php echo $article['id']; ?>)">
                                            <?php echo htmlspecialchars(substr($article['titre'], 0, 50)); ?>
                                            <?php echo strlen($article['titre']) > 50 ? '...' : ''; ?>
                                        </a>
                                    </td>
                                    <td><?php echo htmlspecialchars($article['auteur_nom']); ?></td>
                                    <td><?php echo !empty($article['date_publication_reelle']) ? date('d/m/Y', strtotime($article['date_publication_reelle'])) : 'N/A'; ?></td>
                                    <td>
                                        <?php 
                                        $status = isset($article['statut']) ? $article['statut'] : '';
                                        $status_class = '';
                                        $status_text = '';
                                        
                                        switch($status) {
                                            case 'publie':
                                            case 'publié':
                                                $status_class = 'published';
                                                $status_text = 'Publié';
                                                break;
                                            case 'brouillon':
                                                $status_class = 'draft';
                                                $status_text = 'Brouillon';
                                                break;
                                            case 'programme':
                                                $status_class = 'published';
                                                $status_text = 'Programmé';
                                                break;
                                            default:
                                                $status_class = 'draft';
                                                $status_text = 'Inconnu';
                                        }
                                        ?>
                                        <span class="status <?php echo $status_class; ?>">
                                            <?php echo $status_text; ?>
                                        </span>
                                    </td>
                                    <td><?php echo isset($article['vues']) ? $article['vues'] : 0; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 30px;">
                                        Aucun article trouvé.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </section>

                <!-- Actions rapides -->
                <section class="recent-section">
                    <div class="section-header">
                        <h2>Actions rapides</h2>
                    </div>
                    
                    <div class="quick-actions">
                        <a href="admin_ecrire_article.php" class="action-btn">
                            <i class="fas fa-pen"></i>
                            <span>Écrire un article</span>
                        </a>
                        
                        <a href="admin_utilisateurs.php" class="action-btn">
                            <i class="fas fa-user-plus"></i>
                            <span>Ajouter un utilisateur</span>
                        </a>
                        
                        <a href="admin_categories.php" class="action-btn">
                            <i class="fas fa-plus-circle"></i>
                            <span>Créer une catégorie</span>
                        </a>
                        
                        <a href="admin_popups.php" class="action-btn">
                            <i class="fas fa-plus-square"></i>
                            <span>Ajouter un popup</span>
                        </a>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Initialisation de SweetAlert2 avec des paramètres par défaut
        const SwalConfig = {
            confirmButtonColor: '#0ea603',
            cancelButtonColor: '#6c757d',
            buttonsStyling: true,
            customClass: {
                confirmButton: 'swal2-confirm',
                cancelButton: 'swal2-cancel'
            }
        };

        // Gestion du menu mobile
        document.addEventListener('DOMContentLoaded', function() {
            // Animation pour les cartes
            const cards = document.querySelectorAll('.stat-card');
            cards.forEach(card => {
                card.style.opacity = '0';
            });
            
            // Toggle sidebar sur mobile
            const createMobileToggle = () => {
                if (window.innerWidth <= 480) {
                    const headerLeft = document.querySelector('.header-left');
                    if (!document.querySelector('.mobile-menu-toggle')) {
                        const toggleBtn = document.createElement('button');
                        toggleBtn.className = 'mobile-menu-toggle';
                        toggleBtn.innerHTML = '<i class="fas fa-bars"></i>';
                        toggleBtn.onclick = () => {
                            document.querySelector('.sidebar').classList.toggle('mobile-open');
                        };
                        headerLeft.prepend(toggleBtn);
                        
                        // Ajouter style pour sidebar mobile
                        const style = document.createElement('style');
                        style.textContent = `
                            .sidebar.mobile-open {
                                width: 250px !important;
                            }
                            .sidebar.mobile-open .sidebar-header h2 span,
                            .sidebar.mobile-open .sidebar-menu a span {
                                display: inline !important;
                            }
                            .sidebar.mobile-open .sidebar-menu a {
                                justify-content: flex-start !important;
                                padding: 15px 25px !important;
                            }
                            .sidebar.mobile-open .sidebar-menu i {
                                margin-right: 15px !important;
                            }
                        `;
                        document.head.appendChild(style);
                    }
                }
            };
            
            createMobileToggle();
            window.addEventListener('resize', createMobileToggle);
            
            // Affichage dynamique des statistiques
            const statNumbers = document.querySelectorAll('.stat-number');
            statNumbers.forEach(stat => {
                const target = parseInt(stat.textContent);
                let current = 0;
                const increment = target / 50;
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= target) {
                        current = target;
                        clearInterval(timer);
                    }
                    stat.textContent = Math.floor(current);
                }, 20);
            });
            
            // Notification de bienvenue si paramètre loggedin
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('loggedin')) {
                setTimeout(() => {
                    Swal.fire({
                        title: 'Connexion réussie !',
                        text: `Bienvenue ${'<?php echo htmlspecialchars($user_name); ?>'} 👋`,
                        icon: 'success',
                        timer: 3000,
                        timerProgressBar: true,
                        showConfirmButton: false,
                        background: '#f5f7fa',
                        color: '#333'
                    });
                }, 500);
            }
            
            // Message d'erreur si non admin
            if (window.location.search.includes('error=not_admin')) {
                Swal.fire({
                    title: 'Accès refusé',
                    text: 'Cette section est réservée aux administrateurs.',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    background: '#f5f7fa',
                    color: '#333'
                }).then(() => {
                    window.location.href = 'login.php';
                });
            }
        });

        // Fonction de déconnexion avec SweetAlert
        function confirmLogout() {
            Swal.fire({
                title: 'Déconnexion',
                text: 'Êtes-vous sûr de vouloir vous déconnecter ?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Oui, se déconnecter',
                cancelButtonText: 'Annuler',
                reverseButtons: true,
                background: '#f5f7fa',
                color: '#333',
                ...SwalConfig
            }).then((result) => {
                if (result.isConfirmed) {
                    // Afficher un loader pendant la déconnexion
                    Swal.fire({
                        title: 'Déconnexion en cours...',
                        text: 'Veuillez patienter',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    // Redirection vers logout.php
                    setTimeout(() => {
                        window.location.href = 'logout.php';
                    }, 1000);
                }
            });
        }

        // Fonction pour afficher les détails d'un article
        function showArticleDetails(articleId) {
            Swal.fire({
                title: 'Détails de l\'article',
                html: `
                    <div style="text-align: left;">
                        <p><strong>ID:</strong> ${articleId}</p>
                        <p><strong>Action:</strong> Redirection vers la gestion des articles</p>
                    </div>
                `,
                icon: 'info',
                showCancelButton: true,
                confirmButtonText: 'Voir l\'article',
                cancelButtonText: 'Fermer',
                background: '#f5f7fa',
                color: '#333',
                ...SwalConfig
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `admin_articles.php?article=${articleId}`;
                }
            });
        }

        // Gestion des clics sur les cartes avec SweetAlert
        document.querySelectorAll('.stat-card').forEach(card => {
            card.addEventListener('click', function(e) {
                if (!this.getAttribute('href')) {
                    e.preventDefault();
                    const title = this.querySelector('h3').textContent;
                    const count = this.querySelector('.stat-number').textContent;
                    
                    Swal.fire({
                        title: `Statistique: ${title}`,
                        text: `Nombre total: ${count}`,
                        icon: 'info',
                        background: '#f5f7fa',
                        color: '#333',
                        confirmButtonText: 'OK',
                        ...SwalConfig
                    });
                }
            });
        });

        // Prévenir la fermeture accidentelle de la session
        let warningShown = false;
        window.addEventListener('beforeunload', function (e) {
            if (!warningShown) {
                // Ne pas afficher l'alerte par défaut du navigateur
                return;
            }
        });

        // Vérification de session expirée
        let sessionWarningTimeout;
        function checkSession() {
            // Vérifier toutes les 5 minutes
            sessionWarningTimeout = setTimeout(() => {
                Swal.fire({
                    title: 'Session expirée',
                    text: 'Votre session va expirer dans 5 minutes. Souhaitez-vous rester connecté ?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Rester connecté',
                    cancelButtonText: 'Se déconnecter',
                    background: '#f5f7fa',
                    color: '#333',
                    ...SwalConfig
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Rafraîchir la session
                        fetch('keepalive.php')
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    Swal.fire({
                                        title: 'Session mise à jour',
                                        text: 'Votre session a été prolongée.',
                                        icon: 'success',
                                        timer: 2000,
                                        showConfirmButton: false,
                                        background: '#f5f7fa',
                                        color: '#333'
                                    });
                                    checkSession(); // Redémarrer le timer
                                }
                            });
                    } else {
                        confirmLogout();
                    }
                });
            }, 25 * 60 * 1000); // 25 minutes
        }

        // Démarrer la vérification de session
        checkSession();

        // Nettoyer le timer quand la page se ferme
        window.addEventListener('unload', function() {
            clearTimeout(sessionWarningTimeout);
        });
    </script>
</body>
</html>