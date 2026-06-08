<?php
// tous_articles.php - Liste de tous les articles publies
require_once 'conn.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = 12;
    $offset = ($page - 1) * $limit;

    $queryTotal = "
        SELECT COUNT(*) as total
        FROM articles
        WHERE statut = 'publié'
        AND (date_publication_reelle IS NOT NULL AND date_publication_reelle <= NOW())
    ";
    $stmtTotal = $pdo->prepare($queryTotal);
    $stmtTotal->execute();
    $totalResult = $stmtTotal->fetch(PDO::FETCH_ASSOC);
    $totalArticles = $totalResult['total'] ?? 0;
    $totalPages = max(1, ceil($totalArticles / $limit));

    $queryArticles = "
        SELECT a.*,
               c.nom as categorie_nom,
               c.couleur as categorie_couleur,
               c.id as categorie_id,
               u.nom as redacteur_nom,
               (SELECT COUNT(*) FROM commentaires com WHERE com.article_id = a.id AND com.statut = 'approuve') as nb_commentaires,
               (SELECT COUNT(*) FROM reactions r WHERE r.article_id = a.id AND r.type_reaction = 'like') as nb_likes,
               (SELECT COUNT(*) FROM vues WHERE article_id = a.id) as nb_vues,
               COALESCE(
                   a.image_epingle,
                   a.image_principale,
                   (SELECT chemin FROM medias m WHERE m.id_article = a.id AND m.type_media = 'image' LIMIT 1)
               ) as image_article
        FROM articles a
        LEFT JOIN categories c ON a.categorie_id = c.id
        LEFT JOIN utilisateurs u ON a.id_redacteur = u.id
        WHERE a.statut = 'publié'
        AND (a.date_publication_reelle IS NOT NULL AND a.date_publication_reelle <= NOW())
        ORDER BY a.date_publication_reelle DESC
        LIMIT :limit OFFSET :offset
    ";

    $stmtArticles = $pdo->prepare($queryArticles);
    $stmtArticles->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmtArticles->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmtArticles->execute();
    $articles = $stmtArticles->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

function imageExists($imagePath) {
    if (empty($imagePath)) {
        return false;
    }

    $possiblePaths = [
        $imagePath,
        'uploads/images/' . $imagePath,
        '../uploads/images/' . $imagePath,
        './uploads/images/' . $imagePath,
        'uploads/' . $imagePath,
        '../uploads/' . $imagePath,
        './uploads/' . $imagePath
    ];

    foreach ($possiblePaths as $path) {
        $path = str_replace('//', '/', $path);
        if (file_exists($path)) {
            return $path;
        }
    }

    return false;
}

function getCorrectImagePath($imagePath) {
    $correctPath = imageExists($imagePath);
    if ($correctPath) {
        return $correctPath;
    }

    return false;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tous les articles</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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

        .main-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .page-header {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: var(--background-secondary);
            border-radius: 10px;
            box-shadow: var(--shadow);
        }

        .page-title {
            color: var(--primary-color);
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .page-subtitle {
            color: var(--text-secondary);
            font-size: 1rem;
        }

        .articles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
            /* margin-bottom: 30px; */
            margin-top: 122px;
        }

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

        .article-image-container {
            width: 100%;
            height: 200px;
            overflow: hidden;
            position: relative;
            border-bottom: 1px solid var(--border-color);
        }

        .article-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .article-card:hover .article-image {
            transform: scale(1.05);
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
            position: relative;
        }

        .no-image i {
            opacity: 0.7;
        }

        .no-image-text {
            position: absolute;
            bottom: 10px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 14px;
            color: rgba(255, 255, 255, 0.9);
            padding: 0 10px;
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

        .pagination-container {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 15px;
            margin-top: 20px;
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

        @media (max-width: 768px) {
            body {
                padding: 15px;
            }

            .main-container {
                padding: 15px;
            }

            .articles-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .article-image-container,
            .no-image {
                height: 180px;
            }
        }
    </style>
</head>
<body>

    <div class="main-container">
        <!-- <div class="page-header">
            <h1 class="page-title">Tous les articles</h1>
            <p class="page-subtitle">Decouvrez les articles les plus recents</p>
        </div> -->

        <div class="articles-grid">
            <?php if (empty($articles)): ?>
                <p>Aucun article pour le moment.</p>
            <?php else: ?>
                <?php foreach ($articles as $article): ?>
                    <?php
                    $imagePath = getCorrectImagePath($article['image_article']);
                    $hasImage = $imagePath !== false;
                    ?>
                    <div class="article-card">
                        <div class="article-image-container">
                            <?php if ($hasImage): ?>
                                <img src="<?php echo htmlspecialchars($imagePath); ?>"
                                     alt="<?php echo htmlspecialchars($article['titre']); ?>"
                                     class="article-image"
                                     loading="lazy">
                            <?php else: ?>
                                <div class="no-image">
                                    <i class="fas fa-newspaper"></i>
                                    <div class="no-image-text">
                                        <?php echo htmlspecialchars($article['titre']); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="article-content">
                            <?php if (!empty($article['categorie_nom'])): ?>
                                <span class="article-category" style="background-color: <?php echo $article['categorie_couleur']; ?>20; color: <?php echo $article['categorie_couleur']; ?>;">
                                    <?php echo htmlspecialchars($article['categorie_nom']); ?>
                                </span>
                            <?php endif; ?>

                            <h3 class="article-title">
                                <a href="categorie_detail.php?categorie=<?php echo $article['categorie_id']; ?>&article=<?php echo $article['id']; ?>">
                                    <?php echo htmlspecialchars($article['titre']); ?>
                                </a>
                            </h3>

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

                                <a href="categorie_detail.php?categorie=<?php echo $article['categorie_id']; ?>&article=<?php echo $article['id']; ?>" class="read-more">
                                    Lire l'article
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="pagination-container">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>" class="pagination-btn">
                        <i class="fas fa-chevron-left"></i>
                        <span>Page precedente</span>
                    </a>
                <?php else: ?>
                    <button class="pagination-btn" disabled>
                        <i class="fas fa-chevron-left"></i>
                        <span>Page precedente</span>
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
        <?php endif; ?>
    </div>
</body>
</html>
