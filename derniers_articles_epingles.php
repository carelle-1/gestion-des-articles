<?php
// pinned_articles.php - Affiche les articles épinglés avec pagination
require_once 'conn.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Récupérer les paramètres de pagination
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = 6; // Nombre d'articles par page
    $offset = ($page - 1) * $limit;
    
    // Requête pour récupérer le nombre total d'articles épinglés publiés
    $queryTotal = "
        SELECT COUNT(*) as total 
        FROM articles 
        WHERE epingle = 1 
        AND statut = 'publié'
        AND (date_publication_reelle IS NOT NULL AND date_publication_reelle <= NOW())
    ";
    $stmtTotal = $pdo->prepare($queryTotal);
    $stmtTotal->execute();
    $totalResult = $stmtTotal->fetch(PDO::FETCH_ASSOC);
    $totalArticles = $totalResult['total'];
    $totalPages = ceil($totalArticles / $limit);
    
    // Vérifier s'il y a des articles épinglés
    if ($totalArticles > 0) {
        // Requête pour récupérer les articles épinglés avec pagination
        $queryArticles = "
            SELECT a.*,
                   c.nom as categorie_nom,
                   c.couleur as categorie_couleur,
                   c.id as categorie_id,
                   u.nom as redacteur_nom,
                   (SELECT COUNT(*) FROM commentaires com WHERE com.article_id = a.id AND com.statut = 'approuve') as nb_commentaires,
                   (SELECT COUNT(*) FROM reactions r WHERE r.article_id = a.id AND r.type_reaction = 'like') as nb_likes,
                   (SELECT COUNT(*) FROM vues WHERE article_id = a.id) as nb_vues,
                   COALESCE((SELECT chemin FROM medias m WHERE m.id_article = a.id AND m.type_media = 'image' LIMIT 1), a.image_principale) as image_principale
            FROM articles a
            LEFT JOIN categories c ON a.categorie_id = c.id
            LEFT JOIN utilisateurs u ON a.id_redacteur = u.id
            WHERE a.epingle = 1
            AND a.statut = 'publié'
            AND (a.date_publication_reelle IS NOT NULL AND a.date_publication_reelle <= NOW())
            ORDER BY a.date_publication_reelle DESC
            LIMIT :limit OFFSET :offset
        ";
        
        $stmtArticles = $pdo->prepare($queryArticles);
        $stmtArticles->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmtArticles->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmtArticles->execute();
        $articles = $stmtArticles->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $articles = array();
    }
    
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Si aucun article n'est épinglé, on affiche une page vide et on arrête l'exécution
if ($totalArticles == 0) {
    // Option 1: Afficher une page complètement vide
    // exit();
    
    // Option 2: Afficher une page avec un message minimal (décommentez pour utiliser)
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Aucun article épinglé | Ghostroar</title>
        <style>
            body {
                margin: 0;
                padding: 0;
                background-color: #f0f2f5;
                font-family: 'Roboto', sans-serif;
            }
            .empty-message {
                text-align: center;
                padding: 100px 20px;
                color: #65676b;
                font-size: 18px;
            }
        </style>
    </head>
    <body>
        <!-- <div class="empty-message">
            <i class="fas fa-thumbtack" style="font-size: 48px; margin-bottom: 20px;"></i>
            <p>Aucun article n'est actuellement épinglé.</p>
            <p>Revenez plus tard !</p>
        </div> -->
    </body>
    </html>
    <?php
    // exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Articles Épinglés | Ghostroar</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #0ea603;
            --secondary-color: #0cc20e;
            --text-primary: #050505;
            --text-secondary: #65676b;
            --text-tertiary: #8a8d91;
            --background-primary: #f0f2f5;
            --background-secondary: #ffffff;
            --border-color: #dddfe2;
            --hover-color: #f2f2f2;
            --shadow: 0 2px 12px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Roboto', sans-serif;
            background-color: var(--background-primary);
            color: var(--text-primary);
            line-height: 1.6;
            padding: 20px;
        }
        
        /* Main Container */
        .main-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* Page Header */
        .page-header {
            text-align: center;
            margin-bottom: 40px;
            padding: 20px;
            background: var(--background-secondary);
            border-radius: 10px;
            box-shadow: var(--shadow);
        }
        
        .page-title {
            color: var(--primary-color);
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .page-subtitle {
            color: var(--text-secondary);
            font-size: 1.1rem;
        }
        
        /* Pinned Badge */
        .pinned-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            z-index: 10;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        
        /* Articles Grid */
        .articles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        /* Article Card */
        .article-card {
            background: var(--background-secondary);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
        }
        
        .article-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
        
        .article-image {
            width: 100%;
            height: 200px;
            object-fit: contain;
            border-bottom: 1px solid var(--border-color);
        }
        
        .no-image {
            width: 100%;
            height: 200px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
        }
        
        .article-content {
            padding: 20px;
        }
        
        .article-category {
            display: inline-block;
            background: var(--hover-color);
            color: var(--text-secondary);
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 12px;
        }
        
        .article-title {
            font-size: 1.3rem;
            font-weight: 700;
            line-height: 1.3;
            margin-bottom: 10px;
            color: var(--text-primary);
        }
        
        .article-title a {
            color: inherit;
            text-decoration: none;
            transition: var(--transition);
        }
        
        .article-title a:hover {
            color: var(--primary-color);
        }
        
        .article-excerpt {
            color: var(--text-secondary);
            font-size: 0.95rem;
            line-height: 1.5;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .article-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid var(--border-color);
        }
        
        .article-info {
            display: flex;
            align-items: center;
            gap: 15px;
            color: var(--text-tertiary);
            font-size: 0.85rem;
        }
        
        .article-stat {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .article-stat i {
            font-size: 14px;
        }
        
        .read-more {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-block;
        }
        
        .read-more:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(14, 166, 3, 0.3);
            color: white;
            text-decoration: none;
        }
        
        /* Pagination */
        .pagination-container {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 15px;
            margin-top: 40px;
            padding: 20px;
            background: var(--background-secondary);
            border-radius: 10px;
            box-shadow: var(--shadow);
        }
        
        .pagination-btn {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .pagination-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(14, 166, 3, 0.3);
            color: white;
            text-decoration: none;
        }
        
        .pagination-btn:disabled {
            background: var(--text-tertiary);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .page-info {
            font-size: 16px;
            color: var(--text-secondary);
            font-weight: 600;
        }
        
        .view-all-btn {
            display: inline-block;
            background: var(--background-secondary);
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
            padding: 10px 25px;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            margin-left: 15px;
        }
        
        .view-all-btn:hover {
            background: var(--primary-color);
            color: white;
            text-decoration: none;
        }
        
        /* Back to Top Button */
        .back-to-top {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            cursor: pointer;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
            z-index: 1000;
            box-shadow: 0 4px 15px rgba(14, 166, 3, 0.3);
        }
        
        .back-to-top.visible {
            opacity: 1;
            visibility: visible;
        }
        
        .back-to-top:hover {
            transform: translateY(-5px);
        }
        
        /* Responsive Design */
        @media (max-width: 1200px) {
            .main-container {
                max-width: 1000px;
            }
            
            .articles-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            }
        }
        
        @media (max-width: 992px) {
            .main-container {
                max-width: 800px;
            }
            
            .page-title {
                font-size: 2rem;
            }
            
            .articles-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
                gap: 20px;
            }
        }
        
        @media (max-width: 768px) {
            body {
                padding: 15px;
            }
            
            .main-container {
                padding: 15px;
                margin: 0 auto;
            }
            
            .page-header {
                margin-bottom: 30px;
                padding: 15px;
            }
            
            .page-title {
                font-size: 1.8rem;
            }
            
            .articles-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .pagination-container {
                flex-direction: column;
                gap: 15px;
            }
            
            .article-card {
                margin-bottom: 0;
            }
            
            .article-image, .no-image {
                height: 180px;
            }
        }
        
        @media (max-width: 576px) {
            body {
                padding: 10px;
            }
            
            .page-title {
                font-size: 1.5rem;
            }
            
            .page-subtitle {
                font-size: 1rem;
            }
            
            .article-content {
                padding: 15px;
            }
            
            .article-title {
                font-size: 1.2rem;
            }
            
            .article-meta {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }
            
            .article-info {
                width: 100%;
                justify-content: space-between;
            }
            
            .read-more {
                width: 100%;
                text-align: center;
            }
            
            .pagination-btn {
                padding: 8px 16px;
                font-size: 13px;
            }
            
            .page-info {
                font-size: 14px;
            }
        }
        
        /* Loading Animation */
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(0,0,0,0.1);
            border-top-color: var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Animation for New Cards */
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
        
        .article-card {
            animation: fadeInUp 0.5s ease-out;
        }
        
        /* Staggered Animation */
        .article-card:nth-child(1) { animation-delay: 0.1s; }
        .article-card:nth-child(2) { animation-delay: 0.2s; }
        .article-card:nth-child(3) { animation-delay: 0.3s; }
        .article-card:nth-child(4) { animation-delay: 0.4s; }
        .article-card:nth-child(5) { animation-delay: 0.5s; }
        .article-card:nth-child(6) { animation-delay: 0.6s; }
    </style>
</head>
<body>
    <!-- Main Content -->
    <div class="main-container">
        <!-- Page Header -->
        <!-- <div class="page-header">
            <h1 class="page-title">📌 Articles Épinglés</h1>
            <p class="page-subtitle">Découvrez nos articles mis en avant</p>
            <div class="mt-3">
                <span style="background: var(--primary-color); color: white; padding: 5px 15px; border-radius: 20px; font-size: 14px; font-weight: 600;">
                    <?php echo $totalArticles; ?> article<?php echo $totalArticles > 1 ? 's' : ''; ?> épinglé<?php echo $totalArticles > 1 ? 's' : ''; ?>
                </span>
            </div>
        </div> -->

        <!-- Articles Grid -->
        <div class="articles-grid" id="articles-container">
            <?php foreach ($articles as $article): ?>
                <div class="article-card">
                    <!-- Pinned Badge -->
                    <div class="pinned-badge">
                        <i class="fas fa-thumbtack"></i> Épinglé
                    </div>
                    
                    <!-- Article Image -->
                    <img src="<?php echo htmlspecialchars($article['image_principale']); ?>"
                         alt="<?php echo htmlspecialchars($article['titre']); ?>"
                         class="article-image"
                         loading="lazy">
                    
                    <!-- Article Content -->
                    <div class="article-content">
                        <!-- Category -->
                        <?php if (!empty($article['categorie_nom'])): ?>
                            <span class="article-category" style="background-color: <?php echo $article['categorie_couleur']; ?>20; color: <?php echo $article['categorie_couleur']; ?>;">
                                <?php echo htmlspecialchars($article['categorie_nom']); ?>
                            </span>
                        <?php endif; ?>
                        
                        <!-- Title -->
                        <h3 class="article-title">
                            <a href="categorie_detail.php?categorie=<?php echo $article['categorie_id']; ?>&article=<?php echo $article['id']; ?>">
                                <?php echo htmlspecialchars($article['titre']); ?>
                            </a>
                        </h3>
                        
                        <!-- Excerpt -->
                        <?php if (!empty($article['description'])): ?>
                            <p class="article-excerpt">
                                <?php 
                                $description = strip_tags($article['description']);
                                if (strlen($description) > 150) {
                                    echo htmlspecialchars(substr($description, 0, 150)) . '...';
                                } else {
                                    echo htmlspecialchars($description);
                                }
                                ?>
                            </p>
                        <?php endif; ?>
                        
                        <!-- Meta Information -->
                        <div class="article-meta">
                            <div class="article-info">
                                <div class="article-stat" title="Vues">
                                    <i class="far fa-eye"></i>
                                    <span><?php echo $article['nb_vues'] ?? 0; ?></span>
                                </div>
                                <div class="article-stat" title="Commentaires">
                                    <i class="far fa-comment"></i>
                                    <span><?php echo $article['nb_commentaires'] ?? 0; ?></span>
                                </div>
                                <div class="article-stat" title="Likes">
                                    <i class="far fa-thumbs-up"></i>
                                    <span><?php echo $article['nb_likes'] ?? 0; ?></span>
                                </div>
                            </div>
                            
                            <!-- Read More Button - Redirige vers categorie_detail.php -->
                            <a href="categorie_detail.php?categorie=<?php echo $article['categorie_id']; ?>&article=<?php echo $article['id']; ?>" class="read-more">
                                Lire l'article
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination-container">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>" class="pagination-btn">
                        <i class="fas fa-chevron-left"></i>
                        <span>Page précédente</span>
                    </a>
                <?php else: ?>
                    <button class="pagination-btn" disabled>
                        <i class="fas fa-chevron-left"></i>
                        <span>Page précédente</span>
                    </button>
                <?php endif; ?>
                
                <div class="page-info">
                    Page <?php echo $page; ?> sur <?php echo $totalPages; ?>
                </div>
                
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page + 1; ?>" class="pagination-btn">
                        <span>Page suivante</span>
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php else: ?>
                    <button class="pagination-btn" disabled>
                        <span>Page suivante</span>
                        <i class="fas fa-chevron-right"></i>
                    </button>
                <?php endif; ?>
            </div>
            
            <!-- View All Button -->
            <div class="text-center mt-3">
                <a href="?page=1" class="view-all-btn">
                    <i class="fas fa-list"></i> Voir tous les articles épinglés
                </a>
            </div>
        <?php elseif ($totalArticles > $limit): ?>
            <!-- Show "Voir plus" button for AJAX loading -->
            <div class="text-center" id="load-more-container">
                <button class="view-all-btn" id="load-more-btn">
                    <i class="fas fa-plus"></i> Charger plus d'articles
                </button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Back to Top Button -->
    <!-- <div class="back-to-top" id="back-to-top">
        <i class="fas fa-arrow-up"></i>
    </div> -->

    <script>
        // Back to Top Button
        const backToTopButton = document.getElementById('back-to-top');
        
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 300) {
                backToTopButton.classList.add('visible');
            } else {
                backToTopButton.classList.remove('visible');
            }
        });
        
        backToTopButton.addEventListener('click', function() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
        
        // Load More Articles with AJAX
        const loadMoreBtn = document.getElementById('load-more-btn');
        const articlesContainer = document.getElementById('articles-container');
        let currentPage = <?php echo $page; ?>;
        const totalPages = <?php echo $totalPages; ?>;
        
        if (loadMoreBtn) {
            loadMoreBtn.addEventListener('click', function() {
                if (currentPage >= totalPages) {
                    loadMoreBtn.disabled = true;
                    loadMoreBtn.innerHTML = '<i class="fas fa-check"></i> Tous les articles chargés';
                    return;
                }
                
                currentPage++;
                loadMoreBtn.innerHTML = '<span class="loading-spinner"></span> Chargement...';
                loadMoreBtn.disabled = true;
                
                // AJAX request to load more articles
                fetch(`?page=${currentPage}`)
                    .then(response => response.text())
                    .then(data => {
                        // Parse the response
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(data, 'text/html');
                        const newArticles = doc.querySelectorAll('.article-card');
                        
                        // Add new articles to the container with animation
                        newArticles.forEach((article, index) => {
                            // Add animation delay
                            article.style.animationDelay = `${(index + 1) * 0.1}s`;
                            
                            // Clone and append the article
                            const clonedArticle = article.cloneNode(true);
                            articlesContainer.appendChild(clonedArticle);
                        });
                        
                        // Update button state
                        if (currentPage >= totalPages) {
                            loadMoreBtn.innerHTML = '<i class="fas fa-check"></i> Tous les articles chargés';
                            loadMoreBtn.disabled = true;
                        } else {
                            loadMoreBtn.innerHTML = '<i class="fas fa-plus"></i> Charger plus d\'articles';
                            loadMoreBtn.disabled = false;
                        }
                        
                        // Smooth scroll to new articles
                        const newArticlesCount = newArticles.length;
                        if (newArticlesCount > 0) {
                            const lastArticle = articlesContainer.lastElementChild;
                            lastArticle.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        }
                    })
                    .catch(error => {
                        console.error('Error loading more articles:', error);
                        loadMoreBtn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Erreur de chargement';
                        loadMoreBtn.disabled = false;
                    });
            });
        }
        
        // Add hover effects to article cards
        document.addEventListener('DOMContentLoaded', function() {
            const articleCards = document.querySelectorAll('.article-card');
            
            articleCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                    this.style.boxShadow = '0 8px 25px rgba(0, 0, 0, 0.15)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = 'var(--shadow)';
                });
            });
            
            // Add click effect to cards
            articleCards.forEach(card => {
                card.addEventListener('click', function(e) {
                    // Don't trigger if clicking on buttons or links inside the card
                    if (!e.target.closest('a') && !e.target.closest('button')) {
                        const link = this.querySelector('a.article-title');
                        if (link) {
                            window.location.href = link.href;
                        }
                    }
                });
            });
        });
        
        // Keyboard navigation
        document.addEventListener('keydown', function(e) {
            const articles = document.querySelectorAll('.article-card');
            const currentIndex = Array.from(articles).findIndex(card => 
                card === document.activeElement || card.contains(document.activeElement)
            );
            
            switch(e.key) {
                case 'ArrowRight':
                case 'ArrowDown':
                    e.preventDefault();
                    if (currentIndex < articles.length - 1) {
                        const nextArticle = articles[currentIndex + 1];
                        nextArticle.focus();
                        nextArticle.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                    break;
                    
                case 'ArrowLeft':
                case 'ArrowUp':
                    e.preventDefault();
                    if (currentIndex > 0) {
                        const prevArticle = articles[currentIndex - 1];
                        prevArticle.focus();
                        prevArticle.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                    break;
                    
                case 'Enter':
                    if (document.activeElement.classList.contains('article-card')) {
                        const link = document.activeElement.querySelector('a.article-title');
                        if (link) {
                            window.location.href = link.href;
                        }
                    }
                    break;
            }
        });
        
        // Make article cards focusable
        document.addEventListener('DOMContentLoaded', function() {
            const articleCards = document.querySelectorAll('.article-card');
            articleCards.forEach(card => {
                card.setAttribute('tabindex', '0');
            });
        });
        
        // Image lazy loading
        document.addEventListener('DOMContentLoaded', function() {
            const images = document.querySelectorAll('.article-image');
            
            const imageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        const src = img.getAttribute('data-src') || img.src;
                        
                        // Preload image
                        const preloadImage = new Image();
                        preloadImage.src = src;
                        preloadImage.onload = function() {
                            img.src = src;
                            img.classList.add('loaded');
                        };
                        
                        observer.unobserve(img);
                    }
                });
            }, {
                rootMargin: '50px 0px',
                threshold: 0.1
            });
            
            images.forEach(img => {
                if (!img.classList.contains('loaded')) {
                    const originalSrc = img.src;
                    img.src = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 200"%3E%3Crect width="400" height="200" fill="%23f0f2f5"/%3E%3C/svg%3E';
                    img.setAttribute('data-src', originalSrc);
                    imageObserver.observe(img);
                }
            });
        });
    </script>
</body>
</html>