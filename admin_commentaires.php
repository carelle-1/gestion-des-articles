<?php
require_once 'config.php';

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$pdo = getConnection();
$errors = [];
$success = '';

// Traitement de l'approbation/rejet
if (isset($_GET['action'])) {
    $comment_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action === 'approve') {
        $stmt = $pdo->prepare("UPDATE commentaires SET statut = 'approuve' WHERE id = ?");
        if ($stmt->execute([$comment_id])) {
            $success = "Commentaire approuvé avec succès!";
        } else {
            $errors[] = "Erreur lors de l'approbation du commentaire.";
        }
    } elseif ($action === 'reject') {
        $stmt = $pdo->prepare("UPDATE commentaires SET statut = 'rejete' WHERE id = ?");
        if ($stmt->execute([$comment_id])) {
            $success = "Commentaire rejeté avec succès!";
        } else {
            $errors[] = "Erreur lors du rejet du commentaire.";
        }
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM commentaires WHERE id = ?");
        if ($stmt->execute([$comment_id])) {
            $success = "Commentaire supprimé avec succès!";
        } else {
            $errors[] = "Erreur lors de la suppression du commentaire.";
        }
    }
    
    // Redirection pour éviter la double soumission
    header("Location: admin_commentaires.php?success=" . urlencode($success));
    exit();
}

// Récupérer les commentaires avec les informations des articles et utilisateurs
$query = "
    SELECT 
        c.*,
        a.titre as article_titre,
        u.nom as utilisateur_nom,
        u.email as utilisateur_email
    FROM commentaires c
    LEFT JOIN articles a ON c.article_id = a.id
    LEFT JOIN utilisateurs u ON c.utilisateur_id = u.id
    ORDER BY c.date_creation DESC
";

$stmt = $pdo->query($query);
$commentaires = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compter les commentaires par statut
$stats = [
    'total' => 0,
    'approuves' => 0,
    'rejetes' => 0,
    'en_attente' => 0
];

foreach ($commentaires as $comment) {
    $stats['total']++;
    switch ($comment['statut']) {
        case 'approuve':
            $stats['approuves']++;
            break;
        case 'rejete':
            $stats['rejetes']++;
            break;
        default:
            $stats['en_attente']++;
    }
}

// Récupérer le nom d'utilisateur depuis la session
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Administrateur';

// Récupérer le nombre total de commentaires
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM commentaires");
    $commentaires_count = $stmt->fetch()['count'];
} catch(PDOException $e) {
    $commentaires_count = 0;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Commentaires - Admin Ghostroar</title>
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

        /* Contenu des commentaires */
        .comments-content {
            padding: 30px;
        }

        /* Messages d'alerte */
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.5s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border-left: 5px solid var(--primary-color);
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border-left: 5px solid #dc3545;
        }

        .alert i {
            font-size: 20px;
        }

        /* Statistiques */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background-color: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 15px;
            transition: transform var(--transition-speed);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: white;
        }

        .stat-icon.total { background-color: #6c757d; }
        .stat-icon.approved { background-color: var(--primary-color); }
        .stat-icon.rejected { background-color: #dc3545; }
        .stat-icon.pending { background-color: #ffc107; }

        .stat-info h3 {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }

        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: #333;
        }

        /* Filtres */
        .filters-section {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .section-title {
            color: var(--primary-color);
            font-size: 20px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .filter-group label {
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }

        .filter-select {
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            background-color: #f9f9f9;
            transition: all var(--transition-speed);
            cursor: pointer;
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--primary-color);
            background-color: white;
        }

        .search-box {
            position: relative;
            width: 100%;
        }

        .search-box input {
            width: 100%;
            padding: 10px 15px 10px 45px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all var(--transition-speed);
            background-color: #f9f9f9;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--primary-color);
            background-color: white;
        }

        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
        }

        /* Table des commentaires */
        .table-section {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--shadow);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .table-title {
            color: var(--primary-color);
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .comments-table {
            width: 100%;
            border-collapse: collapse;
            overflow: hidden;
            border-radius: 8px;
            box-shadow: 0 0 0 1px #f0f0f0;
        }

        .comments-table th {
            background-color: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #666;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-bottom: 2px solid #eee;
        }

        .comments-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            vertical-align: top;
        }

        .comments-table tr:hover {
            background-color: #f8f9fa;
        }

        .comment-content {
            max-width: 300px;
            line-height: 1.5;
        }

        .comment-content p {
            margin: 0 0 10px 0;
        }

        .comment-content p:last-child {
            margin-bottom: 0;
        }

        .comment-author {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .author-name {
            font-weight: 600;
            color: #333;
        }

        .author-email {
            font-size: 12px;
            color: #666;
            word-break: break-all;
        }

        .article-link {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            display: block;
            margin-bottom: 5px;
            transition: color var(--transition-speed);
        }

        .article-link:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        .article-info {
            font-size: 12px;
            color: #666;
        }

        .comment-date {
            white-space: nowrap;
        }

        .date-main {
            font-weight: 500;
            color: #333;
            display: block;
            margin-bottom: 2px;
        }

        .date-time {
            font-size: 12px;
            color: #999;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .status-approved {
            background-color: rgba(16, 196, 8, 0.1);
            color: #10c408;
        }

        .status-rejected {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }

        .status-pending {
            background-color: rgba(255, 193, 7, 0.1);
            color: #ffc107;
        }

        /* Styles pour le menu déroulant des actions */
        .action-dropdown {
            position: relative;
            display: inline-block;
        }

        .action-dropdown-toggle {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            transition: all var(--transition-speed);
            text-decoration: none;
            border: none;
            font-weight: 600;
            background-color: rgba(14, 166, 3, 0.1);
            color: var(--primary-color);
            width: 40px;
            height: 32px;
            justify-content: center;
        }

        .action-dropdown-toggle:hover {
            background-color: var(--primary-color);
            color: white;
        }

        .action-dropdown-menu {
            position: absolute;
            right: 0;
            top: 100%;
            background-color: white;
            border-radius: 8px;
            box-shadow: var(--shadow-hover);
            min-width: 180px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all var(--transition-speed);
            z-index: 1000;
            margin-top: 5px;
            border: 1px solid #eee;
        }

        .action-dropdown:hover .action-dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .action-dropdown-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 15px;
            color: #333;
            text-decoration: none;
            transition: all var(--transition-speed);
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            font-size: 13px;
        }

        .action-dropdown-item:last-child {
            border-bottom: none;
        }

        .action-dropdown-item:hover {
            background-color: #f8f9fa;
        }

        .action-dropdown-item i {
            width: 16px;
            font-size: 14px;
        }

        .action-dropdown-item.approve {
            color: #10c408;
        }

        .action-dropdown-item.approve:hover {
            background-color: rgba(16, 196, 8, 0.1);
        }

        .action-dropdown-item.reject {
            color: #dc3545;
        }

        .action-dropdown-item.reject:hover {
            background-color: rgba(220, 53, 69, 0.1);
        }

        .action-dropdown-item.delete {
            color: #6c757d;
        }

        .action-dropdown-item.delete:hover {
            background-color: rgba(108, 117, 125, 0.1);
        }

        .action-dropdown-item.view {
            color: var(--primary-color);
        }

        .action-dropdown-item.view:hover {
            background-color: rgba(14, 166, 3, 0.1);
        }

        .btn-view {
            background-color: rgba(14, 166, 3, 0.1);
            color: var(--primary-color);
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
            transition: all var(--transition-speed);
        }

        .btn-view:hover {
            background-color: var(--primary-color);
            color: white;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin-top: 30px;
        }

        .pagination a, .pagination span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background-color: #f8f9fa;
            color: #333;
            text-decoration: none;
            font-weight: 600;
            transition: all var(--transition-speed);
        }

        .pagination a:hover {
            background-color: var(--primary-color);
            color: white;
        }

        .pagination .active {
            background-color: var(--primary-color);
            color: white;
        }

        /* Aucun commentaire */
        .no-comments {
            text-align: center;
            padding: 50px 20px;
            color: #666;
        }

        .no-comments i {
            font-size: 48px;
            margin-bottom: 20px;
            color: #ddd;
        }

        .no-comments h3 {
            font-size: 18px;
            margin-bottom: 10px;
            color: #333;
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
            
            .header {
                padding: 0 15px;
            }
            
            .header-left h1 {
                font-size: 20px;
            }
            
            .user-info {
                display: none;
            }
            
            .comments-content {
                padding: 20px 15px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .filters-grid {
                grid-template-columns: 1fr;
            }
            
            .comments-table {
                display: block;
                overflow-x: auto;
            }
            
            .table-header {
                flex-direction: column;
                align-items: stretch;
                gap: 15px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-btn {
                width: 100%;
                justify-content: center;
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
            
            .comments-content {
                padding: 15px;
            }
            
            .filters-section,
            .table-section {
                padding: 20px;
            }
            
            .comment-content {
                max-width: 200px;
            }
            
            .action-dropdown-menu {
                position: fixed;
                right: 15px;
                left: 15px;
                top: auto;
                bottom: 15px;
                transform: translateY(0);
                opacity: 1;
                visibility: visible;
                display: none;
                z-index: 1001;
            }
            
            .action-dropdown-menu.show {
                display: block;
            }
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .stat-card, .filters-section, .table-section {
            animation: fadeIn 0.5s ease;
        }

        /* Mode sombre optionnel */
        @media (prefers-color-scheme: dark) {
            body {
                background-color: #1a1a1a;
                color: #fff;
            }
            
            .filters-section, .table-section, .stat-card, .header {
                background-color: #2d2d2d;
            }
            
            .filter-select, .search-box input {
                background-color: #3d3d3d;
                border-color: #4d4d4d;
                color: #fff;
            }
            
            .comments-table th {
                background-color: #3d3d3d;
                color: #ccc;
            }
            
            .comments-table tr:hover {
                background-color: #3d3d3d;
            }
            
            .stat-info h3, .author-email, .article-info, .date-time {
                color: #aaa;
            }
            
            .author-name, .date-main, .stat-number {
                color: #fff;
            }
            
            .action-dropdown-menu {
                background-color: #2d2d2d;
                border-color: #4d4d4d;
            }
            
            .action-dropdown-item {
                color: #ccc;
                border-color: #4d4d4d;
            }
            
            .action-dropdown-item:hover {
                background-color: #3d3d3d;
            }
        }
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
                    <li><a href="admin.php"><i class="fas fa-tachometer-alt"></i> <span>Tableau de bord</span></a></li>
                    <li><a href="admin_categories.php"><i class="fas fa-folder"></i> <span>Catégories</span></a></li>
                    <li><a href="admin_commentaires.php" class="active"><i class="fas fa-comments"></i> <span>Commentaires</span></a></li>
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
                    <h1>Gestion des Commentaires</h1>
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
                    </div>
                    
                    <button class="logout-btn" onclick="confirmLogout()">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </button>
                </div>
            </header>

            <!-- Contenu des commentaires -->
            <div class="comments-content">
                <?php if (isset($_GET['success']) || $success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo htmlspecialchars($_GET['success'] ?? $success); ?></span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div>
                            <?php foreach ($errors as $error): ?>
                                <p><?php echo htmlspecialchars($error); ?></p>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Statistiques -->
                <section class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon total">
                            <i class="fas fa-comments"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Total</h3>
                            <div class="stat-number"><?php echo $stats['total']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon approved">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Approuvés</h3>
                            <div class="stat-number"><?php echo $stats['approuves']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon rejected">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Rejetés</h3>
                            <div class="stat-number"><?php echo $stats['rejetes']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon pending">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-info">
                            <h3>En attente</h3>
                            <div class="stat-number"><?php echo $stats['en_attente']; ?></div>
                        </div>
                    </div>
                </section>

                <!-- Filtres -->
                <section class="filters-section">
                    <h2 class="section-title">
                        <i class="fas fa-filter"></i> Filtres
                    </h2>
                    
                    <div class="filters-grid">
                        <div class="filter-group">
                            <label for="filterStatus">Statut</label>
                            <select id="filterStatus" class="filter-select">
                                <option value="all">Tous les statuts</option>
                                <option value="approuve">Approuvés</option>
                                <option value="rejete">Rejetés</option>
                                <option value="pending">En attente</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="filterArticle">Article</label>
                            <select id="filterArticle" class="filter-select">
                                <option value="all">Tous les articles</option>
                                <?php 
                                // Récupérer la liste des articles uniques
                                $articles_list = [];
                                foreach ($commentaires as $comment) {
                                    if ($comment['article_titre']) {
                                        $articles_list[$comment['article_id']] = $comment['article_titre'];
                                    }
                                }
                                foreach ($articles_list as $article_id => $article_titre): 
                                ?>
                                    <option value="<?php echo $article_id; ?>"><?php echo htmlspecialchars($article_titre); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="searchInput">Recherche</label>
                            <div class="search-box">
                                <i class="fas fa-search"></i>
                                <input type="text" id="searchInput" placeholder="Rechercher un commentaire...">
                            </div>
                        </div>
                        
                        <div class="filter-group">
                            <label for="sortBy">Trier par</label>
                            <select id="sortBy" class="filter-select">
                                <option value="date_desc">Date (plus récent)</option>
                                <option value="date_asc">Date (plus ancien)</option>
                                <option value="author">Auteur (A-Z)</option>
                                <option value="article">Article (A-Z)</option>
                            </select>
                        </div>
                    </div>
                </section>

                <!-- Table des commentaires -->
                <section class="table-section">
                    <div class="table-header">
                        <h2 class="table-title">
                            <i class="fas fa-list"></i> Liste des Commentaires
                        </h2>
                    </div>
                    
                    <?php if (empty($commentaires)): ?>
                        <div class="no-comments">
                            <i class="fas fa-comment-slash"></i>
                            <h3>Aucun commentaire trouvé</h3>
                            <p>Il n'y a pas encore de commentaires à afficher.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="comments-table">
                                <thead>
                                    <tr>
                                        <th>Commentaire</th>
                                        <th>Auteur</th>
                                        <th>Article</th>
                                        <th>Date</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="commentsTableBody">
                                    <?php foreach ($commentaires as $comment): 
                                        // Déterminer le nom de l'auteur
                                        $author_name = $comment['utilisateur_nom'] ?: $comment['nom'];
                                        $author_email = $comment['utilisateur_email'] ?: $comment['email'];
                                        
                                        // Déterminer le statut
                                        $status_class = '';
                                        $status_text = '';
                                        switch ($comment['statut']) {
                                            case 'approuve':
                                                $status_class = 'status-approved';
                                                $status_text = 'Approuvé';
                                                break;
                                            case 'rejete':
                                                $status_class = 'status-rejected';
                                                $status_text = 'Rejeté';
                                                break;
                                            default:
                                                $status_class = 'status-pending';
                                                $status_text = 'En attente';
                                        }
                                    ?>
                                    <tr data-comment-id="<?php echo $comment['id']; ?>" 
                                        data-status="<?php echo $comment['statut']; ?>"
                                        data-article-id="<?php echo $comment['article_id']; ?>">
                                        <td>
                                            <div class="comment-content">
                                                <p><?php echo nl2br(htmlspecialchars($comment['contenu'])); ?></p>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="comment-author">
                                                <span class="author-name"><?php echo htmlspecialchars($author_name); ?></span>
                                                <?php if ($author_email): ?>
                                                    <span class="author-email"><?php echo htmlspecialchars($author_email); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($comment['article_titre']): ?>
                                                <a href="#" class="article-link" onclick="viewArticle(<?php echo $comment['article_id']; ?>)">
                                                    <?php echo htmlspecialchars($comment['article_titre']); ?>
                                                </a>
                                                <div class="article-info">
                                                    ID: <?php echo $comment['article_id']; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="article-info">Article supprimé</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="comment-date">
                                            <span class="date-main">
                                                <?php echo date('d/m/Y', strtotime($comment['date_creation'])); ?>
                                            </span>
                                            <span class="date-time">
                                                <?php echo date('H:i', strtotime($comment['date_creation'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status-badge <?php echo $status_class; ?>">
                                                <i class="fas fa-circle"></i>
                                                <?php echo $status_text; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <div class="action-dropdown">
                                                    <button type="button" class="action-dropdown-toggle" title="Actions">
                                                        <i class="fas fa-ellipsis-v"></i>
                                                    </button>
                                                    <div class="action-dropdown-menu">
                                                        <?php if ($comment['statut'] !== 'approuve'): ?>
                                                            <div class="action-dropdown-item approve" 
                                                                 onclick="approveComment(<?php echo $comment['id']; ?>, '<?php echo htmlspecialchars(addslashes($comment['contenu'])); ?>')">
                                                                <i class="fas fa-check"></i>
                                                                <span>Approuver</span>
                                                            </div>
                                                        <?php endif; ?>
                                                        
                                                        <?php if ($comment['statut'] !== 'rejete'): ?>
                                                            <div class="action-dropdown-item reject" 
                                                                 onclick="rejectComment(<?php echo $comment['id']; ?>, '<?php echo htmlspecialchars(addslashes($comment['contenu'])); ?>')">
                                                                <i class="fas fa-times"></i>
                                                                <span>Rejeter</span>
                                                            </div>
                                                        <?php endif; ?>
                                                        
                                                        <div class="action-dropdown-item delete" 
                                                             onclick="confirmDelete(<?php echo $comment['id']; ?>, '<?php echo htmlspecialchars(addslashes($comment['contenu'])); ?>')">
                                                            <i class="fas fa-trash"></i>
                                                            <span>Supprimer</span>
                                                        </div>
                                                        
                                                        <?php if ($comment['article_id']): ?>
                                                            <a href="admin_articles.php?view=<?php echo $comment['article_id']; ?>" 
                                                               class="action-dropdown-item view">
                                                                <i class="fas fa-external-link-alt"></i>
                                                                <span>Voir l'article</span>
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <div class="pagination">
                            <a href="#"><i class="fas fa-chevron-left"></i></a>
                            <a href="#" class="active">1</a>
                            <a href="#">2</a>
                            <a href="#">3</a>
                            <a href="#"><i class="fas fa-chevron-right"></i></a>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Configuration SweetAlert2
        const SwalConfig = {
            confirmButtonColor: '#0ea603',
            cancelButtonColor: '#6c757d',
            buttonsStyling: true,
            customClass: {
                confirmButton: 'swal2-confirm',
                cancelButton: 'swal2-cancel'
            }
        };

        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            // Gestion du menu mobile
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
            
            // Filtrage des commentaires
            const filterStatus = document.getElementById('filterStatus');
            const filterArticle = document.getElementById('filterArticle');
            const searchInput = document.getElementById('searchInput');
            const sortBy = document.getElementById('sortBy');
            const tableBody = document.getElementById('commentsTableBody');
            
            function filterComments() {
                const statusFilter = filterStatus.value;
                const articleFilter = filterArticle.value;
                const searchTerm = searchInput.value.toLowerCase().trim();
                const sortValue = sortBy.value;
                
                const rows = tableBody.querySelectorAll('tr');
                let visibleRows = [];
                
                rows.forEach(row => {
                    const status = row.getAttribute('data-status');
                    const articleId = row.getAttribute('data-article-id');
                    const text = row.textContent.toLowerCase();
                    
                    // Filtre par statut
                    let statusMatch = true;
                    if (statusFilter !== 'all') {
                        if (statusFilter === 'pending') {
                            statusMatch = status !== 'approuve' && status !== 'rejete';
                        } else {
                            statusMatch = status === statusFilter;
                        }
                    }
                    
                    // Filtre par article
                    let articleMatch = true;
                    if (articleFilter !== 'all') {
                        articleMatch = articleId === articleFilter;
                    }
                    
                    // Filtre par recherche
                    let searchMatch = true;
                    if (searchTerm) {
                        searchMatch = text.includes(searchTerm);
                    }
                    
                    // Afficher ou masquer la ligne
                    if (statusMatch && articleMatch && searchMatch) {
                        row.style.display = '';
                        visibleRows.push(row);
                    } else {
                        row.style.display = 'none';
                    }
                });
                
                // Trier les lignes visibles
                sortRows(visibleRows, sortValue);
                
                // Réorganiser le tbody avec les lignes triées
                visibleRows.forEach(row => {
                    tableBody.appendChild(row);
                });
            }
            
            function sortRows(rows, sortValue) {
                rows.sort((a, b) => {
                    switch(sortValue) {
                        case 'date_desc':
                            // Récupérer les dates (format déjà trié par date de création DESC)
                            return 0;
                        case 'date_asc':
                            // Inverser l'ordre
                            return 1;
                        case 'author':
                            const authorA = a.querySelector('.author-name').textContent.toLowerCase();
                            const authorB = b.querySelector('.author-name').textContent.toLowerCase();
                            return authorA.localeCompare(authorB);
                        case 'article':
                            const articleA = a.querySelector('.article-link')?.textContent.toLowerCase() || '';
                            const articleB = b.querySelector('.article-link')?.textContent.toLowerCase() || '';
                            return articleA.localeCompare(articleB);
                        default:
                            return 0;
                    }
                });
            }
            
            // Écouter les changements de filtres
            if (filterStatus) filterStatus.addEventListener('change', filterComments);
            if (filterArticle) filterArticle.addEventListener('change', filterComments);
            if (searchInput) searchInput.addEventListener('input', filterComments);
            if (sortBy) sortBy.addEventListener('change', filterComments);
            
            // Auto-suppression des messages d'alerte
            setTimeout(() => {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(alert => {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-10px)';
                    setTimeout(() => {
                        alert.style.display = 'none';
                    }, 300);
                });
            }, 5000);
            
            // Animation des lignes du tableau
            const rows = document.querySelectorAll('.comments-table tbody tr');
            rows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.05}s`;
                row.style.opacity = '0';
                row.style.animation = 'fadeIn 0.3s ease forwards';
            });
            
            // Gestion des menus déroulants sur mobile
            if (window.innerWidth <= 480) {
                document.addEventListener('click', function(e) {
                    const dropdownToggles = document.querySelectorAll('.action-dropdown-toggle');
                    dropdownToggles.forEach(toggle => {
                        const menu = toggle.nextElementSibling;
                        if (toggle.contains(e.target)) {
                            // Fermer tous les autres menus
                            document.querySelectorAll('.action-dropdown-menu.show').forEach(m => {
                                if (m !== menu) m.classList.remove('show');
                            });
                            menu.classList.toggle('show');
                        } else if (!menu.contains(e.target)) {
                            menu.classList.remove('show');
                        }
                    });
                });
            }
        });

        // Fonction pour approuver un commentaire
        function approveComment(id, content) {
            closeAllDropdowns();
            Swal.fire({
                title: 'Approuver le commentaire',
                html: `<p>Êtes-vous sûr de vouloir approuver ce commentaire ?</p>
                      <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 10px;">
                          <p style="font-style: italic; color: #666;">"${content.substring(0, 100)}${content.length > 100 ? '...' : ''}"</p>
                      </div>`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Oui, approuver',
                cancelButtonText: 'Annuler',
                reverseButtons: true,
                background: '#f5f7fa',
                color: '#333',
                ...SwalConfig
            }).then((result) => {
                if (result.isConfirmed) {
                    // Afficher un loader
                    Swal.fire({
                        title: 'Approvision en cours...',
                        text: 'Veuillez patienter',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    // Redirection
                    setTimeout(() => {
                        window.location.href = `admin_commentaires.php?action=approve&id=${id}`;
                    }, 500);
                }
            });
        }

        // Fonction pour rejeter un commentaire
        function rejectComment(id, content) {
            closeAllDropdowns();
            Swal.fire({
                title: 'Rejeter le commentaire',
                html: `<p>Êtes-vous sûr de vouloir rejeter ce commentaire ?</p>
                      <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 10px;">
                          <p style="font-style: italic; color: #666;">"${content.substring(0, 100)}${content.length > 100 ? '...' : ''}"</p>
                      </div>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Oui, rejeter',
                cancelButtonText: 'Annuler',
                reverseButtons: true,
                background: '#f5f7fa',
                color: '#333',
                ...SwalConfig
            }).then((result) => {
                if (result.isConfirmed) {
                    // Afficher un loader
                    Swal.fire({
                        title: 'Rejet en cours...',
                        text: 'Veuillez patienter',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    // Redirection
                    setTimeout(() => {
                        window.location.href = `admin_commentaires.php?action=reject&id=${id}`;
                    }, 500);
                }
            });
        }

        // Fonction pour supprimer un commentaire
        function confirmDelete(id, content) {
            closeAllDropdowns();
            Swal.fire({
                title: 'Supprimer le commentaire',
                html: `<p>Êtes-vous sûr de vouloir supprimer ce commentaire ?</p>
                      <p style="color: #dc3545; font-size: 14px; margin-top: 10px;">
                          <i class="fas fa-exclamation-triangle"></i> Cette action est irréversible !
                      </p>
                      <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 10px;">
                          <p style="font-style: italic; color: #666;">"${content.substring(0, 100)}${content.length > 100 ? '...' : ''}"</p>
                      </div>`,
                icon: 'error',
                showCancelButton: true,
                confirmButtonText: 'Oui, supprimer',
                cancelButtonText: 'Annuler',
                reverseButtons: true,
                background: '#f5f7fa',
                color: '#333',
                ...SwalConfig
            }).then((result) => {
                if (result.isConfirmed) {
                    // Afficher un loader
                    Swal.fire({
                        title: 'Suppression en cours...',
                        text: 'Veuillez patienter',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    // Redirection
                    setTimeout(() => {
                        window.location.href = `admin_commentaires.php?action=delete&id=${id}`;
                    }, 500);
                }
            });
        }

        // Fonction pour voir un article
        function viewArticle(articleId) {
            closeAllDropdowns();
            Swal.fire({
                title: 'Redirection',
                text: 'Vous allez être redirigé vers la page de l\'article.',
                icon: 'info',
                showCancelButton: true,
                confirmButtonText: 'Continuer',
                cancelButtonText: 'Annuler',
                background: '#f5f7fa',
                color: '#333',
                ...SwalConfig
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `admin_articles.php?view=${articleId}`;
                }
            });
        }

        // Fonction de déconnexion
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
                    Swal.fire({
                        title: 'Déconnexion en cours...',
                        text: 'Veuillez patienter',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    setTimeout(() => {
                        window.location.href = 'logout.php';
                    }, 1000);
                }
            });
        }

        // Fonction pour fermer tous les menus déroulants
        function closeAllDropdowns() {
            document.querySelectorAll('.action-dropdown-menu.show').forEach(menu => {
                menu.classList.remove('show');
            });
        }

        // Vérification de session
        let sessionWarningTimeout;
        function checkSession() {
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
                                    checkSession();
                                }
                            });
                    } else {
                        confirmLogout();
                    }
                });
            }, 25 * 60 * 1000);
        }

        // Démarrer la vérification de session
        checkSession();

        // Nettoyer le timer
        window.addEventListener('unload', function() {
            clearTimeout(sessionWarningTimeout);
        });
    </script>
</body>
</html>