<?php
// articles_publies.php - Page pour afficher tous les articles publiés
require_once 'config.php';

// Vérifier que l'utilisateur est connecté
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$pdo = getConnection();

// Récupérer tous les articles publiés (de tous les rédacteurs)
$stmt = $pdo->prepare("
    SELECT a.*, 
           c.nom as categorie_nom, 
           c.couleur as categorie_couleur,
           u.nom as redacteur_nom,
           u.prenom as redacteur_prenom
    FROM articles a 
    LEFT JOIN categories c ON a.categorie_id = c.id 
    LEFT JOIN utilisateurs u ON a.id_redacteur = u.id 
    WHERE a.statut = 'publie'
    ORDER BY a.date_publication_reelle DESC
");
$stmt->execute();
$articles = $stmt->fetchAll();

// Compter les articles par catégorie
$stmt = $pdo->prepare("
    SELECT c.nom, c.couleur, COUNT(a.id) as count
    FROM articles a
    LEFT JOIN categories c ON a.categorie_id = c.id
    WHERE a.statut = 'publie'
    GROUP BY c.id, c.nom, c.couleur
    ORDER BY count DESC
");
$stmt->execute();
$categoriesStats = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    <title>Articles Publiés - Espace Rédacteur</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            color: #333;
        }
        
        .header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            font-size: 24px;
            font-weight: 600;
        }
        
        .back-btn {
            background-color: #3498db;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .back-btn:hover {
            background-color: #2980b9;
            transform: translateY(-2px);
        }
        
        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        /* Dashboard de statistiques */
        .stats-dashboard {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background-color: white;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            border: 1px solid #eef1f5;
        }
        
        .stat-card h3 {
            font-size: 14px;
            color: #7f8c8d;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .stat-card .number {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .stat-articles .number { color: #2c3e50; }
        .stat-authors .number { color: #3498db; }
        .stat-categories .number { color: #9b59b6; }
        .stat-latest .number { color: #27ae60; }
        
        /* Catégories */
        .categories-filter {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 30px;
        }
        
        .category-filter-btn {
            padding: 10px 20px;
            border-radius: 20px;
            background-color: white;
            border: 2px solid #e0e0e0;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .category-filter-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        
        .category-filter-btn.active {
            color: white;
        }
        
        /* Grille des articles */
        .articles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
            margin-top: 20px;
        }
        
        .article-card {
            background-color: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            border: 1px solid #eef1f5;
            cursor: pointer;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .article-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 12px 25px rgba(0,0,0,0.1);
        }
        
        .article-image {
            height: 200px;
            width: 100%;
            background-color: #f0f0f0;
            overflow: hidden;
            position: relative;
        }
        
        .article-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .article-card:hover .article-image img {
            transform: scale(1.05);
        }
        
        .article-category {
            position: absolute;
            top: 15px;
            left: 15px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            color: white;
            z-index: 2;
        }
        
        .article-content {
            padding: 25px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        
        .article-title {
            font-size: 20px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 15px;
            line-height: 1.4;
        }
        
        .article-description {
            color: #666;
            font-size: 15px;
            line-height: 1.6;
            margin-bottom: 20px;
            flex-grow: 1;
        }
        
        .article-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: auto;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .article-author {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .author-avatar {
            width: 35px;
            height: 35px;
            background-color: #3498db;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
            color: white;
        }
        
        .author-name {
            font-size: 14px;
            color: #2c3e50;
            font-weight: 600;
        }
        
        .article-date {
            font-size: 13px;
            color: #95a5a6;
        }
        
        .read-more {
            background-color: #3498db;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            font-size: 14px;
        }
        
        .read-more:hover {
            background-color: #2980b9;
            transform: translateY(-2px);
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #95a5a6;
            grid-column: 1 / -1;
        }
        
        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.3;
        }
        
        .empty-state p {
            font-size: 18px;
            margin-bottom: 10px;
        }
        
        @media (max-width: 768px) {
            .articles-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
                gap: 20px;
            }
            
            .article-content {
                padding: 20px;
            }
            
            .article-title {
                font-size: 18px;
            }
        }
        
        @media (max-width: 480px) {
            .articles-grid {
                grid-template-columns: 1fr;
            }
            
            .header-content {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .stats-dashboard {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- En-tête -->
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-globe"></i> Articles Publiés</h1>
            <a href="redacteur.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Retour à l'espace rédacteur
            </a>
        </div>
    </div>
    
    <!-- Conteneur principal -->
    <div class="container">
        <!-- Dashboard de statistiques -->
        <div class="stats-dashboard">
            <div class="stat-card stat-articles">
                <h3>Total Articles</h3>
                <div class="number"><?php echo count($articles); ?></div>
                <div class="label">Articles publiés</div>
            </div>
            <div class="stat-card stat-authors">
                <h3>Auteurs</h3>
                <div class="number">
                    <?php 
                    $authors = array_unique(array_map(function($article) {
                        return $article['id_redacteur'];
                    }, $articles));
                    echo count($authors);
                    ?>
                </div>
                <div class="label">Rédacteurs actifs</div>
            </div>
            <div class="stat-card stat-categories">
                <h3>Catégories</h3>
                <div class="number"><?php echo count($categoriesStats); ?></div>
                <div class="label">Catégories utilisées</div>
            </div>
            <div class="stat-card stat-latest">
                <h3>Dernier Article</h3>
                <div class="number">
                    <?php echo !empty($articles) ? date('d/m', strtotime($articles[0]['date_publication_reelle'])) : '--/--'; ?>
                </div>
                <div class="label">Date de publication</div>
            </div>
        </div>
        
        <!-- Filtres par catégorie -->
        <?php if (!empty($categoriesStats)): ?>
            <div class="categories-filter">
                <button class="category-filter-btn active" onclick="filterArticles('all')">
                    <i class="fas fa-layer-group"></i> Toutes les catégories
                </button>
                <?php foreach ($categoriesStats as $category): ?>
                    <button class="category-filter-btn" 
                            onclick="filterArticles(<?php echo htmlspecialchars(json_encode($category['nom'])); ?>)"
                            style="background-color: <?php echo $category['couleur'] ?? '#3498db'; ?>22; 
                                   border-color: <?php echo $category['couleur'] ?? '#3498db'; ?>; 
                                   color: <?php echo $category['couleur'] ?? '#3498db'; ?>;">
                        <i class="fas fa-tag"></i> <?php echo htmlspecialchars($category['nom']); ?>
                        <span style="background-color: <?php echo $category['couleur'] ?? '#3498db'; ?>; 
                                     color: white; 
                                     padding: 2px 8px; 
                                     border-radius: 10px; 
                                     font-size: 12px;">
                            <?php echo $category['count']; ?>
                        </span>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <!-- Grille des articles -->
        <div class="articles-grid" id="articlesGrid">
            <?php if (empty($articles)): ?>
                <div class="empty-state">
                    <i class="fas fa-newspaper"></i>
                    <p>Aucun article publié pour le moment.</p>
                    <p>Soyez le premier à publier un article !</p>
                </div>
            <?php else: ?>
                <?php foreach ($articles as $article): 
                    // Récupérer la première image de l'article pour l'aperçu
                    $stmt = $pdo->prepare("SELECT chemin FROM medias WHERE id_article = ? AND type_media = 'image' LIMIT 1");
                    $stmt->execute([$article['id']]);
                    $image = $stmt->fetch();
                ?>
                    <div class="article-card" data-category="<?php echo htmlspecialchars($article['categorie_nom']); ?>">
                        <div class="article-image">
                            <?php if ($image): ?>
                                <img src="<?php echo $image['chemin']; ?>" alt="<?php echo htmlspecialchars($article['titre']); ?>">
                            <?php else: ?>
                                <div style="
                                    width: 100%; 
                                    height: 100%; 
                                    background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%); 
                                    display: flex; 
                                    align-items: center; 
                                    justify-content: center; 
                                    color: white; 
                                    font-size: 48px;
                                ">
                                    <i class="fas fa-newspaper"></i>
                                </div>
                            <?php endif; ?>
                            <span class="article-category" style="background-color: <?php echo $article['categorie_couleur'] ?? '#3498db'; ?>;">
                                <?php echo htmlspecialchars($article['categorie_nom']); ?>
                            </span>
                        </div>
                        
                        <div class="article-content">
                            <h3 class="article-title"><?php echo htmlspecialchars($article['titre']); ?></h3>
                            <p class="article-description">
                                <?php echo htmlspecialchars($article['description']); ?>
                            </p>
                            
                            <div class="article-meta">
                                <div class="article-author">
                                    <div class="author-avatar">
                                        <?php echo strtoupper(substr($article['redacteur_nom'], 0, 1)); ?>
                                    </div>
                                    <span class="author-name"><?php echo htmlspecialchars($article['redacteur_prenom'] . ' ' . $article['redacteur_nom']); ?></span>
                                </div>
                                <span class="article-date">
                                    <?php echo date('d/m/Y', strtotime($article['date_publication_reelle'])); ?>
                                </span>
                            </div>
                            
                            <a href="view_article.php?id=<?php echo $article['id']; ?>" class="read-more">
                                <i class="fas fa-book-open"></i> Lire l'article
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Filtrage des articles par catégorie
        function filterArticles(category) {
            const articles = document.querySelectorAll('.article-card');
            const filterButtons = document.querySelectorAll('.category-filter-btn');
            
            // Mettre à jour les boutons actifs
            filterButtons.forEach(btn => {
                btn.classList.remove('active');
                if (category === 'all' && btn.textContent.includes('Toutes les catégories')) {
                    btn.classList.add('active');
                }
            });
            
            // Filtrer les articles
            articles.forEach(article => {
                if (category === 'all' || article.dataset.category === category) {
                    article.style.display = 'block';
                } else {
                    article.style.display = 'none';
                }
            });
        }
        
        // Animation d'entrée des articles
        document.addEventListener('DOMContentLoaded', function() {
            const articles = document.querySelectorAll('.article-card');
            articles.forEach((article, index) => {
                article.style.opacity = '0';
                article.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    article.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                    article.style.opacity = '1';
                    article.style.transform = 'translateY(0)';
                }, index * 100);
            });
            
            // Animation des cartes de statistiques
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>