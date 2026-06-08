<?php
// article.php - Page de lecture d'article
require_once 'config.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: visiteur.php');
    exit();
}

$article_id = (int)$_GET['id'];
$pdo = getConnection();

try {
    // Récupérer l'article avec les informations de l'auteur et de la catégorie
    $stmt = $pdo->prepare("
        SELECT a.*, 
               u.nom as auteur_nom,
               c.nom as categorie_nom,
               c.couleur as categorie_couleur
        FROM articles a 
        LEFT JOIN utilisateurs u ON a.id_redacteur = u.id
        LEFT JOIN categories c ON a.categorie_id = c.id
        WHERE a.id = ? AND a.statut = 'publie'
    ");
    $stmt->execute([$article_id]);
    $article = $stmt->fetch();
    
    if (!$article) {
        header('Location: visiteur.php');
        exit();
    }
    
    // Récupérer les médias de l'article
    $stmt = $pdo->prepare("SELECT * FROM medias WHERE id_article = ? ORDER BY type_media, id");
    $stmt->execute([$article_id]);
    $medias = $stmt->fetchAll();
    
} catch(PDOException $e) {
    die("Erreur de chargement de l'article : " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    <title><?php echo htmlspecialchars($article['titre']); ?> - Plateforme d'Articles</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Georgia', serif;
            line-height: 1.6;
            color: #333;
            background-color: #f9f9f9;
        }
        
        .header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 24px;
            font-weight: bold;
            text-decoration: none;
            color: white;
        }
        
        .nav-links a {
            color: white;
            text-decoration: none;
            margin-left: 20px;
            font-size: 16px;
        }
        
        .nav-links a:hover {
            text-decoration: underline;
        }
        
        .article-container {
            max-width: 800px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .article-header {
            margin-bottom: 40px;
        }
        
        .article-title {
            font-size: 42px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 20px;
            line-height: 1.2;
        }
        
        .article-meta {
            display: flex;
            align-items: center;
            gap: 20px;
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        
        .category-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 600;
            color: white;
        }
        
        .article-description {
            font-size: 20px;
            color: #555;
            font-style: italic;
            margin-bottom: 40px;
            line-height: 1.6;
            padding: 20px;
            background-color: #f0f7ff;
            border-left: 4px solid #3498db;
            border-radius: 5px;
        }
        
        .article-content {
            font-size: 18px;
            line-height: 1.8;
            color: #333;
        }
        
        .article-content img {
            max-width: 100%;
            height: auto;
            border-radius: 10px;
            margin: 30px 0;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .article-content video {
            max-width: 100%;
            border-radius: 10px;
            margin: 30px 0;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .article-content p {
            margin-bottom: 25px;
        }
        
        .article-content h2, .article-content h3 {
            color: #2c3e50;
            margin: 40px 0 20px 0;
        }
        
        .article-content blockquote {
            border-left: 4px solid #3498db;
            padding-left: 20px;
            margin: 30px 0;
            font-style: italic;
            color: #555;
        }
        
        .media-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin: 40px 0;
        }
        
        .media-item {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .media-item:hover {
            transform: translateY(-5px);
        }
        
        .media-item img, .media-item video {
            width: 100%;
            height: 200px;
            object-fit: cover;
            display: block;
        }
        
        .back-button {
            display: inline-block;
            margin-top: 40px;
            padding: 12px 25px;
            background-color: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 600;
            transition: background-color 0.3s;
        }
        
        .back-button:hover {
            background-color: #2980b9;
        }
        
        .footer {
            background-color: #2c3e50;
            color: white;
            padding: 40px 0;
            margin-top: 60px;
            text-align: center;
        }
        
        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        @media (max-width: 768px) {
            .article-title {
                font-size: 32px;
            }
            
            .article-description {
                font-size: 18px;
            }
            
            .article-content {
                font-size: 16px;
            }
            
            .media-gallery {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            }
        }
        
        @media (max-width: 480px) {
            .article-title {
                font-size: 28px;
            }
            
            .media-gallery {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- En-tête -->
    <div class="header">
        <div class="header-content">
            <a href="visiteur.php" class="logo">
                <i class="fas fa-newspaper"></i> Plateforme d'Articles
            </a>
            <div class="nav-links">
                <a href="visiteur.php">
                    <i class="fas fa-home"></i> Accueil
                </a>
                <?php if (isLoggedIn()): ?>
                    <a href="logout.php">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </a>
                <?php else: ?>
                    <a href="login.php">
                        <i class="fas fa-sign-in-alt"></i> Connexion
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Contenu de l'article -->
    <div class="article-container">
        <div class="article-header">
            <h1 class="article-title"><?php echo htmlspecialchars($article['titre']); ?></h1>
            
            <div class="article-meta">
                <?php if ($article['categorie_nom']): ?>
                    <span class="category-badge" style="background-color: <?php echo $article['categorie_couleur'] ?? '#3498db'; ?>">
                        <i class="fas fa-tag"></i> <?php echo htmlspecialchars($article['categorie_nom']); ?>
                    </span>
                <?php endif; ?>
                
                <span><i class="fas fa-user"></i> Par <?php echo htmlspecialchars($article['auteur_nom']); ?></span>
                
                <?php if ($article['date_publication_reelle']): ?>
                    <span><i class="far fa-calendar"></i> Publié le <?php echo date('d/m/Y à H:i', strtotime($article['date_publication_reelle'])); ?></span>
                <?php endif; ?>
            </div>
            
            <div class="article-description">
                <?php echo htmlspecialchars($article['description']); ?>
            </div>
        </div>
        
        <!-- Galerie des médias -->
        <?php if (!empty($medias)): ?>
            <div class="media-gallery">
                <?php foreach ($medias as $media): ?>
                    <div class="media-item">
                        <?php if ($media['type_media'] === 'image'): ?>
                            <img src="<?php echo $media['chemin']; ?>" 
                                 alt="<?php echo htmlspecialchars($media['nom_fichier']); ?>"
                                 title="<?php echo htmlspecialchars($media['nom_fichier']); ?>">
                        <?php else: ?>
                            <video controls>
                                <source src="<?php echo $media['chemin']; ?>" type="video/mp4">
                                Votre navigateur ne supporte pas la lecture de vidéos.
                            </video>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <!-- Contenu de l'article -->
        <div class="article-content">
            <?php echo $article['contenu']; ?>
        </div>
        
        <!-- Bouton retour -->
        <a href="visiteur.php" class="back-button">
            <i class="fas fa-arrow-left"></i> Retour aux articles
        </a>
    </div>
    
    <!-- Pied de page -->
    <div class="footer">
        <div class="footer-content">
            <p>© <?php echo date('Y'); ?> Plateforme de Gestion d'Articles - Tous droits réservés</p>
            <p style="margin-top: 10px; opacity: 0.8;">
                <i class="fas fa-heart" style="color: #e74c3c;"></i>
                Propulsé par notre équipe de rédacteurs passionnés
            </p>
        </div>
    </div>
</body>
</html>