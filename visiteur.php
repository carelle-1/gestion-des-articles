<?php
// visiteur.php
require_once 'config.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Si un rédacteur ou admin essaie d'accéder à cette page, rediriger
if ($_SESSION['user_role'] === 'redacteur') {
    header('Location: redacteur.php');
    exit();
} elseif ($_SESSION['user_role'] === 'admin') {
    header('Location: admin.php');
    exit();
}

$pdo = getConnection();

// Récupérer les articles publiés
$stmt = $pdo->prepare("
    SELECT a.*, u.nom as auteur_nom 
    FROM articles a 
    JOIN utilisateurs u ON a.id_redacteur = u.id 
    WHERE a.statut = 'publie' 
    ORDER BY a.date_publication_reelle DESC
");
$stmt->execute();
$articles = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Articles Publics</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background-color: #f0f2f5;
            color: #333;
        }
        
        .header {
            background-color: #27ae60;
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            font-size: 24px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .logout-btn {
            background-color: #c0392b;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .welcome-message {
            background-color: white;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .welcome-message h2 {
            color: #27ae60;
            margin-bottom: 10px;
        }
        
        .articles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .article-card {
            background-color: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .article-card:hover {
            transform: translateY(-5px);
        }
        
        .article-content {
            padding: 20px;
        }
        
        .article-category {
            display: inline-block;
            background-color: #e74c3c;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            margin-bottom: 10px;
        }
        
        .article-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
            color: #2c3e50;
        }
        
        .article-description {
            color: #666;
            font-size: 14px;
            line-height: 1.5;
            margin-bottom: 15px;
        }
        
        .article-meta {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: #7f8c8d;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }
        
        .empty-state {
            grid-column: 1 / -1;
            text-align: center;
            padding: 40px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Articles Publics</h1>
        <div class="user-info">
            <span>Bonjour, <?php echo htmlspecialchars($_SESSION['user_nom']); ?></span>
            <a href="logout.php" class="logout-btn">Déconnexion</a>
        </div>
    </div>
    
    <div class="container">
        <div class="welcome-message">
            <h2>Bienvenue sur notre plateforme d'articles</h2>
            <p>Découvrez les derniers articles publiés par nos rédacteurs.</p>
        </div>
        
        <div class="articles-grid">
            <?php if (empty($articles)): ?>
                <div class="empty-state">
                    <p>Aucun article publié pour le moment.</p>
                </div>
            <?php else: ?>
                <?php foreach ($articles as $article): ?>
                    <div class="article-card">
                        <div class="article-content">
                            <div class="article-category"><?php echo htmlspecialchars($article['categorie']); ?></div>
                            <div class="article-title"><?php echo htmlspecialchars($article['titre']); ?></div>
                            <div class="article-description">
                                <?php echo htmlspecialchars(substr($article['description'], 0, 150)); ?>...
                            </div>
                            <div class="article-meta">
                                <span>Par <?php echo htmlspecialchars($article['auteur_nom']); ?></span>
                                <span><?php echo date('d/m/Y', strtotime($article['date_publication_reelle'])); ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>