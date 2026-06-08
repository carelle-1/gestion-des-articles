<?php
// articles_par_categorie.php - Affiche les 2 derniers articles par catégorie
// $host = 'localhost';
// $dbname = 'article_publication';
// $username = 'root';
// $password = '';
require_once 'conn.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Récupérer toutes les catégories actives
    $queryCategories = "SELECT * FROM categories WHERE statut = 'active' ORDER BY nom ASC";
    $stmtCategories = $pdo->prepare($queryCategories);
    $stmtCategories->execute();
    $categories = $stmtCategories->fetchAll();
    
    // Pour chaque catégorie, récupérer les 2 derniers articles publiés
    $articles_par_categorie = [];
    
    foreach ($categories as $categorie) {
        // Version corrigée sans la colonne est_principale
        $queryArticles = "
            SELECT 
                a.*,
                c.nom as categorie_nom,
                c.couleur as categorie_couleur,
                c.image_path as categorie_image,
                c.description as categorie_description,
                u.nom as redacteur_nom,
                u.avatar as redacteur_avatar,
                (SELECT COUNT(*) FROM commentaires com WHERE com.article_id = a.id AND com.statut = 'approuve') as nb_commentaires,
                (SELECT COUNT(*) FROM reactions r WHERE r.article_id = a.id AND r.type_reaction = 'like') as nb_likes,
                (SELECT COUNT(*) FROM vues WHERE article_id = a.id) as nb_vues,
                (SELECT chemin FROM medias m WHERE m.id_article = a.id AND m.type_media = 'image' ORDER BY m.id LIMIT 1) as image_principale
            FROM articles a
            LEFT JOIN categories c ON a.categorie_id = c.id
            LEFT JOIN utilisateurs u ON a.id_redacteur = u.id
            WHERE a.categorie_id = ? 
            AND a.statut = 'publié'
            AND (a.date_publication_reelle IS NULL OR a.date_publication_reelle <= NOW())
            ORDER BY COALESCE(a.date_publication_reelle, a.date_creation) DESC
            LIMIT 2
        ";
        
        $stmtArticles = $pdo->prepare($queryArticles);
        $stmtArticles->execute([$categorie['id']]);
        $articles = $stmtArticles->fetchAll();
        
        if (!empty($articles)) {
            $articles_par_categorie[] = [
                'categorie' => $categorie,
                'articles' => $articles
            ];
        }
    }
    
    // Récupérer les articles tendance (les plus vus) - version corrigée
    $queryTrending = "
        SELECT 
            a.*,
            c.nom as categorie_nom,
            c.couleur as categorie_couleur,
            u.nom as redacteur_nom,
            (SELECT COUNT(*) FROM vues WHERE article_id = a.id) as nb_vues,
            (SELECT chemin FROM medias m WHERE m.id_article = a.id AND m.type_media = 'image' ORDER BY m.id LIMIT 1) as image_principale
        FROM articles a
        LEFT JOIN categories c ON a.categorie_id = c.id
        LEFT JOIN utilisateurs u ON a.id_redacteur = u.id
        WHERE a.statut = 'publié'
        AND (a.date_publication_reelle IS NULL OR a.date_publication_reelle <= NOW())
        ORDER BY nb_vues DESC
        LIMIT 5
    ";
    
    $stmtTrending = $pdo->prepare($queryTrending);
    $stmtTrending->execute();
    $trendingArticles = $stmtTrending->fetchAll();
    
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Fonction pour formater la date relative
function formatRelativeDate($dateString) {
    if (empty($dateString)) return 'Date inconnue';
    
    try {
        $date = new DateTime($dateString);
        $now = new DateTime();
        $interval = $now->diff($date);
        
        if ($interval->y > 0) {
            return $interval->y . ' an' . ($interval->y > 1 ? 's' : '');
        } elseif ($interval->m > 0) {
            return $interval->m . ' mois';
        } elseif ($interval->d > 0) {
            if ($interval->d == 1) return 'Hier';
            if ($interval->d < 7) return $interval->d . ' jours';
            if ($interval->d < 30) return floor($interval->d / 7) . ' semaine' . (floor($interval->d / 7) > 1 ? 's' : '');
        } elseif ($interval->h > 0) {
            return $interval->h . ' heure' . ($interval->h > 1 ? 's' : '');
        } elseif ($interval->i > 0) {
            return $interval->i . ' minute' . ($interval->i > 1 ? 's' : '');
        }
        return 'À l\'instant';
    } catch (Exception $e) {
        return 'Date inconnue';
    }
}

// Fonction pour estimer le temps de lecture
function estimateReadingTime($content) {
    if (empty($content)) return '1 min';
    
    $word_count = str_word_count(strip_tags($content));
    $reading_time = ceil($word_count / 200);
    return $reading_time > 0 ? $reading_time . ' min' : '1 min';
}

// Fonction pour obtenir l'icône de catégorie
function getCategoryIcon($categoryName) {
    $nom = strtolower($categoryName);
    if (strpos($nom, 'techno') !== false) return 'fas fa-microchip';
    if (strpos($nom, 'santé') !== false || strpos($nom, 'sante') !== false) return 'fas fa-heart-pulse';
    if (strpos($nom, 'éduc') !== false || strpos($nom, 'educ') !== false) return 'fas fa-graduation-cap';
    if (strpos($nom, 'divert') !== false) return 'fas fa-film';
    if (strpos($nom, 'sport') !== false) return 'fas fa-futbol';
    if (strpos($nom, 'politique') !== false) return 'fas fa-landmark';
    if (strpos($nom, 'économie') !== false || strpos($nom, 'economie') !== false) return 'fas fa-chart-line';
    if (strpos($nom, 'culture') !== false) return 'fas fa-palette';
    if (strpos($nom, 'science') !== false) return 'fas fa-flask';
    if (strpos($nom, 'voyage') !== false) return 'fas fa-plane';
    if (strpos($nom, 'cuisine') !== false) return 'fas fa-utensils';
    if (strpos($nom, 'mode') !== false) return 'fas fa-tshirt';
    if (strpos($nom, 'musique') !== false) return 'fas fa-music';
    if (strpos($nom, 'jeu') !== false) return 'fas fa-gamepad';
    if (strpos($nom, 'auto') !== false) return 'fas fa-car';
    if (strpos($nom, 'immobilier') !== false) return 'fas fa-home';
    if (strpos($nom, 'finance') !== false) return 'fas fa-money-bill-wave';
    return 'fas fa-newspaper';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    <title>Découvrir | Articles par Catégorie</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
    <style>
        /* Design System Moderne */
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary: #7c3aed;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --dark: #1f2937;
            --light: #f9fafb;
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --gray-900: #111827;
            
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
            
            --radius-sm: 0.375rem;
            --radius: 0.5rem;
            --radius-md: 0.75rem;
            --radius-lg: 1rem;
            --radius-xl: 1.5rem;
            --radius-full: 9999px;
            
            --transition-fast: 150ms cubic-bezier(0.4, 0, 0.2, 1);
            --transition: 300ms cubic-bezier(0.4, 0, 0.2, 1);
            --transition-slow: 500ms cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            color: var(--gray-800);
            line-height: 1.6;
            min-height: 100vh;
        }
        
        /* Container principal */
        .platform-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 1rem;
            display: grid;
            grid-template-columns: 1fr;
            gap: 2rem;
        }
        
        @media (min-width: 1024px) {
            .platform-container {
                grid-template-columns: 300px 1fr;
                padding: 2rem;
            }
        }
        
        /* Header */
        .platform-header {
            background: white;
            border-radius: var(--radius-xl);
            padding: 2rem;
            box-shadow: var(--shadow-lg);
            grid-column: 1 / -1;
            position: relative;
            overflow: hidden;
        }
        
        .platform-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
        }
        
        .header-title {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }
        
        .header-subtitle {
            font-size: 1.125rem;
            color: var(--gray-600);
            max-width: 600px;
        }
        
        /* Sidebar */
        .platform-sidebar {
            background: white;
            border-radius: var(--radius-xl);
            padding: 1.5rem;
            box-shadow: var(--shadow-lg);
            height: fit-content;
            position: sticky;
            top: 2rem;
        }
        
        .sidebar-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--gray-800);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .sidebar-title i {
            color: var(--primary);
        }
        
        .trending-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .trending-item {
            display: flex;
            gap: 0.75rem;
            padding: 0.75rem;
            border-radius: var(--radius);
            transition: all var(--transition-fast);
            text-decoration: none;
            color: inherit;
            border: 1px solid transparent;
        }
        
        .trending-item:hover {
            background: var(--gray-50);
            border-color: var(--gray-200);
            transform: translateX(4px);
        }
        
        .trending-rank {
            font-size: 0.875rem;
            font-weight: 700;
            color: var(--gray-400);
            min-width: 24px;
        }
        
        .trending-content {
            flex: 1;
        }
        
        .trending-title {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--gray-800);
            margin-bottom: 0.25rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .trending-meta {
            font-size: 0.75rem;
            color: var(--gray-500);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .trending-views {
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        /* Main content */
        .platform-main {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }
        
        /* Category sections */
        .category-section {
            background: white;
            border-radius: var(--radius-xl);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            transition: transform var(--transition);
        }
        
        .category-section:hover {
            transform: translateY(-2px);
        }
        
        .category-header {
            padding: 1.5rem;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .category-header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 200px;
            height: 200px;
            background: linear-gradient(135deg, transparent 0%, rgba(255,255,255,0.1) 100%);
            transform: rotate(45deg);
            transform-origin: top right;
        }
        
        .category-header-content {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .category-icon {
            width: 64px;
            height: 64px;
            border-radius: var(--radius-lg);
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
        }
        
        .category-icon img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: inherit;
        }
        
        .category-info {
            flex: 1;
        }
        
        .category-name {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        
        .category-description {
            font-size: 0.875rem;
            opacity: 0.9;
        }
        
        .category-stats {
            display: flex;
            gap: 1rem;
            margin-top: 0.5rem;
        }
        
        .category-stat {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.75rem;
            opacity: 0.9;
        }
        
        .category-link {
            background: rgba(255,255,255,0.2);
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: var(--radius-full);
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all var(--transition-fast);
            backdrop-filter: blur(10px);
        }
        
        .category-link:hover {
            background: white;
            color: var(--primary);
            transform: translateY(-1px);
        }
        
        /* Articles grid */
        .articles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            padding: 1.5rem;
        }
        
        @media (max-width: 768px) {
            .articles-grid {
                grid-template-columns: 1fr;
                padding: 1rem;
            }
        }
        
        /* Article card */
        .article-card {
            background: white;
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: all var(--transition);
            text-decoration: none;
            color: inherit;
            display: block;
            border: 1px solid var(--gray-200);
        }
        
        .article-card:hover {
            box-shadow: var(--shadow-xl);
            transform: translateY(-4px);
        }
        
        .article-thumbnail {
            position: relative;
            padding-top: 56.25%;
            background: linear-gradient(135deg, var(--gray-100), var(--gray-200));
            overflow: hidden;
        }
        
        .article-thumbnail img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform var(--transition-slow);
        }
        
        .article-card:hover .article-thumbnail img {
            transform: scale(1.1);
        }
        
        .article-badge {
            position: absolute;
            top: 0.75rem;
            left: 0.75rem;
            background: var(--primary);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: var(--radius-full);
            font-size: 0.75rem;
            font-weight: 600;
            z-index: 2;
        }
        
        .reading-time {
            position: absolute;
            bottom: 0.75rem;
            right: 0.75rem;
            background: rgba(0,0,0,0.75);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: var(--radius-sm);
            font-size: 0.75rem;
            font-weight: 500;
            backdrop-filter: blur(4px);
        }
        
        .article-content {
            padding: 1.25rem;
        }
        
        .article-title {
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 0.75rem;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .article-excerpt {
            font-size: 0.875rem;
            color: var(--gray-600);
            margin-bottom: 1rem;
            line-height: 1.6;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .article-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 0.75rem;
            border-top: 1px solid var(--gray-200);
        }
        
        .article-author {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .author-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--gray-200);
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.875rem;
            color: var(--gray-600);
        }
        
        .author-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .author-name {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--gray-800);
        }
        
        .article-stats {
            display: flex;
            gap: 1rem;
        }
        
        .article-stat {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.75rem;
            color: var(--gray-500);
        }
        
        .article-stat i {
            font-size: 0.875rem;
        }
        
        .article-stat.likes i {
            color: var(--danger);
        }
        
        .article-stat.comments i {
            color: var(--primary);
        }
        
        .article-stat.views i {
            color: var(--success);
        }
        
        /* Empty state */
        .empty-state {
            background: white;
            border-radius: var(--radius-xl);
            padding: 4rem 2rem;
            text-align: center;
            box-shadow: var(--shadow-lg);
            grid-column: 1 / -1;
        }
        
        .empty-state-icon {
            font-size: 4rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1.5rem;
        }
        
        .empty-state-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--gray-800);
            margin-bottom: 0.5rem;
        }
        
        .empty-state-description {
            font-size: 1rem;
            color: var(--gray-600);
            max-width: 400px;
            margin: 0 auto 2rem;
        }
        
        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--radius-full);
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            transition: all var(--transition);
            cursor: pointer;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        /* Filters */
        .filters-bar {
            background: white;
            border-radius: var(--radius-lg);
            padding: 1rem;
            box-shadow: var(--shadow);
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            align-items: center;
            margin-top: 1.5rem;
        }
        
        .filter-btn {
            background: var(--gray-100);
            color: var(--gray-700);
            padding: 0.5rem 1rem;
            border: none;
            border-radius: var(--radius-full);
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all var(--transition-fast);
            display: flex;
            align-items: center;
            gap: 0.375rem;
        }
        
        .filter-btn.active {
            background: var(--primary);
            color: white;
        }
        
        .filter-btn:hover:not(.active) {
            background: var(--gray-200);
        }
        
        /* Floating action button */
        .fab {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            cursor: pointer;
            box-shadow: var(--shadow-xl);
            transition: all var(--transition);
            z-index: 1000;
        }
        
        .fab:hover {
            transform: scale(1.1) rotate(90deg);
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .platform-header {
                padding: 1.5rem 1rem;
            }
            
            .header-title {
                font-size: 2rem;
            }
            
            .header-subtitle {
                font-size: 1rem;
            }
            
            .category-header-content {
                flex-wrap: wrap;
            }
            
            .category-link {
                margin-top: 1rem;
                width: 100%;
                justify-content: center;
            }
        }
        
        @media (max-width: 480px) {
            .articles-grid {
                padding: 0.75rem;
                gap: 1rem;
            }
            
            .article-content {
                padding: 1rem;
            }
            
            .article-title {
                font-size: 1rem;
            }
            
            .article-excerpt {
                font-size: 0.8125rem;
            }
        }
    </style>
</head>
<body>
    <!-- Platform Container -->
    <div class="platform-container">
        <!-- Header -->
        <header class="platform-header">
            <h1 class="header-title">
                <i class="fas fa-compass"></i> Découvrir
            </h1>
            <p class="header-subtitle">
                Explorez les derniers articles par catégorie. Restez informé avec notre sélection de contenu frais et pertinent.
            </p>
        </header>
        
        <!-- Sidebar with Trending Articles -->
        <?php if (!empty($trendingArticles)): ?>
        <aside class="platform-sidebar">
            <h3 class="sidebar-title">
                <i class="fas fa-chart-line"></i> Tendances
            </h3>
            <div class="trending-list">
                <?php foreach ($trendingArticles as $index => $article): ?>
                <a href="article.php?id=<?php echo $article['id']; ?>" class="trending-item">
                    <span class="trending-rank"><?php echo $index + 1; ?></span>
                    <div class="trending-content">
                        <h4 class="trending-title"><?php echo htmlspecialchars($article['titre']); ?></h4>
                        <div class="trending-meta">
                            <span><?php echo htmlspecialchars($article['categorie_nom']); ?></span>
                            <span class="trending-views">
                                <i class="fas fa-eye"></i>
                                <?php echo $article['nb_vues'] ?? 0; ?>
                            </span>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
            
            <!-- Quick Stats -->
            <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--gray-200);">
                <h3 class="sidebar-title" style="margin-bottom: 1rem;">
                    <i class="fas fa-chart-bar"></i> Statistiques
                </h3>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div style="text-align: center; padding: 0.75rem; background: var(--gray-50); border-radius: var(--radius);">
                        <div style="font-size: 1.5rem; font-weight: 700; color: var(--primary);">
                            <?php echo count($articles_par_categorie); ?>
                        </div>
                        <div style="font-size: 0.75rem; color: var(--gray-600);">Catégories actives</div>
                    </div>
                    <div style="text-align: center; padding: 0.75rem; background: var(--gray-50); border-radius: var(--radius);">
                        <div style="font-size: 1.5rem; font-weight: 700; color: var(--secondary);">
                            <?php 
                            $totalArticles = 0;
                            foreach ($articles_par_categorie as $cat) {
                                $totalArticles += count($cat['articles']);
                            }
                            echo $totalArticles;
                            ?>
                        </div>
                        <div style="font-size: 0.75rem; color: var(--gray-600);">Articles récents</div>
                    </div>
                </div>
            </div>
        </aside>
        <?php endif; ?>
        
        <!-- Main Content -->
        <main class="platform-main">
            <?php if (empty($articles_par_categorie)): ?>
                <!-- Empty State -->
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-newspaper"></i>
                    </div>
                    <h2 class="empty-state-title">Aucun article publié</h2>
                    <p class="empty-state-description">
                        Les articles seront affichés ici dès qu'ils seront publiés dans les différentes catégories.
                    </p>
                    <a href="index.php" class="btn-primary">
                        <i class="fas fa-arrow-left"></i> Retour à l'accueil
                    </a>
                </div>
            <?php else: ?>
                <!-- Categories Sections -->
                <?php foreach ($articles_par_categorie as $cat_index => $categorie_data): 
                    $categorie = $categorie_data['categorie'];
                    $articles = $categorie_data['articles'];
                    $categoryIcon = getCategoryIcon($categorie['nom']);
                    $categoryColor = $categorie['couleur'] ?? '#2563eb';
                ?>
                <section class="category-section" style="animation: fadeInUp 0.5s ease <?php echo $cat_index * 0.1; ?>s both;">
                    <!-- Category Header -->
                    <div class="category-header" style="background: linear-gradient(135deg, <?php echo $categoryColor; ?> 0%, <?php echo $categoryColor; ?>80 100%);">
                        <div class="category-header-content">
                            <div class="category-icon">
                                <?php if (!empty($categorie['image_path'])): ?>
                                    <img src="<?php echo htmlspecialchars($categorie['image_path']); ?>" 
                                         alt="<?php echo htmlspecialchars($categorie['nom']); ?>"
                                         loading="lazy"
                                         onerror="this.style.display='none';">
                                <?php endif; ?>
                                <?php if (empty($categorie['image_path'])): ?>
                                    <i class="<?php echo $categoryIcon; ?>"></i>
                                <?php endif; ?>
                            </div>
                            
                            <div class="category-info">
                                <h2 class="category-name"><?php echo htmlspecialchars($categorie['nom']); ?></h2>
                                <?php if (!empty($categorie['description'])): ?>
                                <p class="category-description"><?php echo htmlspecialchars($categorie['description']); ?></p>
                                <?php endif; ?>
                                
                                <div class="category-stats">
                                    <span class="category-stat">
                                        <i class="fas fa-file-alt"></i>
                                        <?php echo count($articles); ?> article<?php echo count($articles) > 1 ? 's' : ''; ?> récent<?php echo count($articles) > 1 ? 's' : ''; ?>
                                    </span>
                                </div>
                            </div>
                            
                            <a href="categorie_detail.php?id=<?php echo $categorie['id']; ?>" class="category-link">
                                <i class="fas fa-arrow-right"></i> Voir tous
                            </a>
                        </div>
                    </div>
                    
                    <!-- Articles Grid -->
                    <div class="articles-grid">
                        <?php foreach ($articles as $art_index => $article): 
                            $date_publication = !empty($article['date_publication_reelle']) ? 
                                $article['date_publication_reelle'] : $article['date_creation'];
                            $reading_time = estimateReadingTime($article['contenu']);
                            $excerpt = strip_tags($article['description'] ?? $article['contenu'] ?? '');
                        ?>
                        <a href="article.php?id=<?php echo $article['id']; ?>" 
                           class="article-card"
                           style="animation: fadeInUp 0.5s ease <?php echo $cat_index * 0.1 + ($art_index * 0.1) + 0.3; ?>s both;">
                            
                            <!-- Article Thumbnail -->
                            <div class="article-thumbnail">
                                <?php if (!empty($article['image_principale'])): ?>
                                    <img src="<?php echo htmlspecialchars($article['image_principale']); ?>" 
                                         alt="<?php echo htmlspecialchars($article['titre']); ?>"
                                         loading="lazy"
                                         onerror="this.style.display='none';">
                                <?php endif; ?>
                                
                                <?php if (empty($article['image_principale'])): ?>
                                    <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; 
                                                background: linear-gradient(135deg, <?php echo $categoryColor; ?>20, <?php echo $categoryColor; ?>40); 
                                                display: flex; align-items: center; justify-content: center;">
                                        <i class="<?php echo $categoryIcon; ?>" style="font-size: 3rem; color: <?php echo $categoryColor; ?>;"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <span class="article-badge" style="background: <?php echo $categoryColor; ?>;">
                                    <?php echo htmlspecialchars($article['categorie_nom']); ?>
                                </span>
                                
                                <span class="reading-time">
                                    <i class="far fa-clock"></i> <?php echo $reading_time; ?>
                                </span>
                            </div>
                            
                            <!-- Article Content -->
                            <div class="article-content">
                                <h3 class="article-title">
                                    <?php echo htmlspecialchars($article['titre']); ?>
                                </h3>
                                
                                <?php if (!empty($excerpt)): ?>
                                <p class="article-excerpt">
                                    <?php echo htmlspecialchars(mb_substr($excerpt, 0, 120)); ?>
                                    <?php if (mb_strlen($excerpt) > 120): ?>...<?php endif; ?>
                                </p>
                                <?php endif; ?>
                                
                                <div class="article-meta">
                                    <div class="article-author">
                                        <?php if (!empty($article['redacteur_avatar'])): ?>
                                        <div class="author-avatar">
                                            <img src="<?php echo htmlspecialchars($article['redacteur_avatar']); ?>" 
                                                 alt="<?php echo htmlspecialchars($article['redacteur_nom']); ?>"
                                                 loading="lazy"
                                                 onerror="this.style.display='none'; this.parentElement.innerHTML='<i class=\"fas fa-user\"></i>';">
                                        </div>
                                        <?php else: ?>
                                        <div class="author-avatar">
                                            <i class="fas fa-user"></i>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <div>
                                            <div class="author-name">
                                                <?php echo htmlspecialchars($article['redacteur_nom'] ?? 'Auteur'); ?>
                                            </div>
                                            <div style="font-size: 0.75rem; color: var(--gray-500);">
                                                <?php echo formatRelativeDate($date_publication); ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="article-stats">
                                        <span class="article-stat likes" title="J'aime">
                                            <i class="fas fa-heart"></i>
                                            <?php echo $article['nb_likes'] ?? 0; ?>
                                        </span>
                                        <span class="article-stat comments" title="Commentaires">
                                            <i class="far fa-comment"></i>
                                            <?php echo $article['nb_commentaires'] ?? 0; ?>
                                        </span>
                                        <span class="article-stat views" title="Vues">
                                            <i class="far fa-eye"></i>
                                            <?php echo $article['nb_vues'] ?? 0; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </section>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>
    
    <!-- Floating Action Button -->
    <button class="fab" title="Nouvel article" onclick="window.location.href='nouvel_article.php';">
        <i class="fas fa-plus"></i>
    </button>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Animation au scroll
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '50px'
        });
        
        // Observer les sections et cartes
        document.querySelectorAll('.category-section, .article-card').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            observer.observe(el);
        });
        
        // Gestion des erreurs d'images
        document.querySelectorAll('img').forEach(img => {
            img.addEventListener('error', function() {
                this.style.display = 'none';
                
                // Pour les images d'articles
                if (this.parentElement.classList.contains('article-thumbnail')) {
                    const thumbnailDiv = this.parentElement;
                    const iconDiv = thumbnailDiv.querySelector('div[style*="background: linear-gradient"]');
                    if (iconDiv) {
                        iconDiv.style.display = 'flex';
                    }
                }
                
                // Pour les avatars
                if (this.parentElement.classList.contains('author-avatar')) {
                    this.parentElement.innerHTML = '<i class="fas fa-user"></i>';
                }
            });
        });
        
        // Effet de survol sur les cartes
        document.querySelectorAll('.article-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                const img = this.querySelector('.article-thumbnail img');
                if (img) {
                    img.style.transform = 'scale(1.1)';
                }
            });
            
            card.addEventListener('mouseleave', function() {
                const img = this.querySelector('.article-thumbnail img');
                if (img) {
                    img.style.transform = 'scale(1)';
                }
            });
        });
        
        // Scroll to top
        const scrollBtn = document.createElement('button');
        scrollBtn.innerHTML = '<i class="fas fa-chevron-up"></i>';
        scrollBtn.style.cssText = `
            position: fixed;
            bottom: 5rem;
            right: 2rem;
            width: 40px;
            height: 40px;
            background: white;
            color: var(--primary);
            border: none;
            border-radius: 50%;
            box-shadow: var(--shadow-lg);
            display: none;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 999;
            transition: all 0.3s ease;
        `;
        
        document.body.appendChild(scrollBtn);
        
        window.addEventListener('scroll', () => {
            if (window.scrollY > 300) {
                scrollBtn.style.display = 'flex';
            } else {
                scrollBtn.style.display = 'none';
            }
        });
        
        scrollBtn.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
        
        // Responsive sidebar
        if (window.innerWidth < 1024) {
            const sidebar = document.querySelector('.platform-sidebar');
            if (sidebar) {
                const toggleBtn = document.createElement('button');
                toggleBtn.innerHTML = '<i class="fas fa-bars"></i> Tendances';
                toggleBtn.style.cssText = `
                    position: fixed;
                    top: 1rem;
                    left: 1rem;
                    background: white;
                    color: var(--primary);
                    border: none;
                    padding: 0.5rem 1rem;
                    border-radius: var(--radius);
                    box-shadow: var(--shadow);
                    z-index: 1001;
                    display: flex;
                    align-items: center;
                    gap: 0.5rem;
                    cursor: pointer;
                `;
                
                document.body.appendChild(toggleBtn);
                sidebar.style.display = 'none';
                
                toggleBtn.addEventListener('click', () => {
                    sidebar.style.display = sidebar.style.display === 'none' ? 'block' : 'none';
                });
                
                // Fermer la sidebar en cliquant à l'extérieur
                document.addEventListener('click', (e) => {
                    if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target) && window.innerWidth < 1024) {
                        sidebar.style.display = 'none';
                    }
                });
            }
        }
        
        // Ajustement responsive
        function handleResize() {
            const articlesGrids = document.querySelectorAll('.articles-grid');
            
            if (window.innerWidth < 768) {
                articlesGrids.forEach(grid => {
                    grid.style.gridTemplateColumns = '1fr';
                });
            } else if (window.innerWidth < 1024) {
                articlesGrids.forEach(grid => {
                    grid.style.gridTemplateColumns = 'repeat(2, 1fr)';
                });
            } else {
                articlesGrids.forEach(grid => {
                    grid.style.gridTemplateColumns = 'repeat(auto-fill, minmax(300px, 1fr))';
                });
            }
        }
        
        window.addEventListener('resize', handleResize);
        handleResize(); // Initial call
    });
    </script>
</body>
</html>