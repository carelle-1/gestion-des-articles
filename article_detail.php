<?php
// article_detail.php
session_start();
// $host = 'localhost';
// $dbname = 'article_publication';
// $username = 'root';
// $password = '';

require_once 'config.php';

// Vérifier si l'ID de l'article est présent
if (!isset($_GET['id'])) {
    header('Location: categories.php');
    exit();
}

$article_id = intval($_GET['id']);

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Récupérer l'article
    $queryArticle = "
        SELECT a.*, c.nom as categorie_nom, c.couleur as categorie_couleur,
               (SELECT COUNT(*) FROM commentaires com WHERE com.article_id = a.id AND com.statut = 'approuve') as nb_commentaires,
               (SELECT COUNT(*) FROM reactions r WHERE r.article_id = a.id AND r.type_reaction = 'like') as nb_likes,
               (SELECT COUNT(*) FROM reactions r WHERE r.article_id = a.id AND r.type_reaction = 'dislike') as nb_dislikes
        FROM articles a
        LEFT JOIN categories c ON a.categorie_id = c.id
        WHERE a.id = ? AND a.statut = 'publié'
    ";
    $stmtArticle = $pdo->prepare($queryArticle);
    $stmtArticle->execute([$article_id]);
    $article = $stmtArticle->fetch(PDO::FETCH_ASSOC);
    
    if (!$article) {
        header('Location: categories.php');
        exit();
    }
    
    // Récupérer les commentaires approuvés
    $queryComments = "
        SELECT c.* 
        FROM commentaires c 
        WHERE c.article_id = ? AND c.statut = 'approuve' AND c.parent_id IS NULL
        ORDER BY c.date_creation DESC
    ";
    $stmtComments = $pdo->prepare($queryComments);
    $stmtComments->execute([$article_id]);
    $comments = $stmtComments->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer les réponses aux commentaires
    $commentIds = array_column($comments, 'id');
    $replies = [];
    if (!empty($commentIds)) {
        $placeholders = implode(',', array_fill(0, count($commentIds), '?'));
        $queryReplies = "SELECT * FROM commentaires WHERE parent_id IN ($placeholders) AND statut = 'approuve' ORDER BY date_creation ASC";
        $stmtReplies = $pdo->prepare($queryReplies);
        $stmtReplies->execute($commentIds);
        $replies = $stmtReplies->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Gestion du formulaire de commentaire
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['action'])) {
            if ($_POST['action'] === 'add_comment') {
                $nom = trim($_POST['nom'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $contenu = trim($_POST['contenu'] ?? '');
                $parent_id = isset($_POST['parent_id']) ? intval($_POST['parent_id']) : null;
                
                if (!empty($nom) && !empty($contenu)) {
                    $queryInsert = "INSERT INTO commentaires (article_id, nom, email, contenu, parent_id) VALUES (?, ?, ?, ?, ?)";
                    $stmtInsert = $pdo->prepare($queryInsert);
                    $stmtInsert->execute([$article_id, $nom, $email, $contenu, $parent_id]);
                    
                    $_SESSION['message'] = 'Votre commentaire a été soumis avec succès. Il sera visible après modération.';
                    header('Location: article_detail.php?id=' . $article_id);
                    exit();
                }
            }
            
            // Gestion des likes/dislikes
            elseif ($_POST['action'] === 'react') {
                $type_reaction = $_POST['type'] === 'like' ? 'like' : 'dislike';
                $ip_address = $_SERVER['REMOTE_ADDR'];
                
                // Vérifier si l'utilisateur a déjà réagi
                $queryCheck = "SELECT id FROM reactions WHERE article_id = ? AND ip_address = ?";
                $stmtCheck = $pdo->prepare($queryCheck);
                $stmtCheck->execute([$article_id, $ip_address]);
                
                if ($stmtCheck->rowCount() > 0) {
                    // Mettre à jour la réaction existante
                    $queryUpdate = "UPDATE reactions SET type_reaction = ? WHERE article_id = ? AND ip_address = ?";
                    $stmtUpdate = $pdo->prepare($queryUpdate);
                    $stmtUpdate->execute([$type_reaction, $article_id, $ip_address]);
                } else {
                    // Ajouter une nouvelle réaction
                    $queryInsert = "INSERT INTO reactions (article_id, type_reaction, ip_address) VALUES (?, ?, ?)";
                    $stmtInsert = $pdo->prepare($queryInsert);
                    $stmtInsert->execute([$article_id, $type_reaction, $ip_address]);
                }
                
                header('Location: article_detail.php?id=' . $article_id);
                exit();
            }
        }
    }
    
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    <title><?php echo htmlspecialchars($article['titre']); ?> | Ghostroar</title>
    <style>
        /* Styles pour la page détail article */
        .article-detail-page {
            padding: 80px 0;
            background: #f8f9fa;
        }
        
        .article-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .article-header {
            padding: 40px;
            border-bottom: 1px solid #eee;
        }
        
        .article-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .article-category {
            display: inline-block;
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            color: white;
        }
        
        .article-date {
            color: #888;
            font-size: 14px;
        }
        
        .article-title {
            font-size: 36px;
            font-weight: 700;
            color: #333;
            line-height: 1.3;
            margin-bottom: 20px;
        }
        
        .article-description {
            font-size: 18px;
            color: #666;
            line-height: 1.6;
            margin-bottom: 30px;
            font-style: italic;
        }
        
        .article-content {
            padding: 40px;
            font-size: 16px;
            line-height: 1.8;
            color: #444;
        }
        
        .article-content p {
            margin-bottom: 20px;
        }
        
        .article-actions {
            padding: 30px 40px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .reactions {
            display: flex;
            gap: 20px;
        }
        
        .reaction-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 25px;
            border: none;
            background: #f8f9fa;
            color: #666;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .reaction-btn:hover {
            transform: translateY(-2px);
        }
        
        .like-btn:hover {
            background: #0ea603;
            color: white;
        }
        
        .dislike-btn:hover {
            background: #e74c3c;
            color: white;
        }
        
        .social-share-large {
            display: flex;
            gap: 10px;
        }
        
        .share-btn-large {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            font-size: 18px;
            transition: transform 0.3s ease;
        }
        
        .share-btn-large:hover {
            transform: scale(1.1);
            text-decoration: none;
            color: white;
        }
        
        /* Section commentaires */
        .comments-section {
            max-width: 800px;
            margin: 40px auto 0;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .comments-header {
            padding: 30px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .comments-title {
            font-size: 24px;
            font-weight: 700;
            color: #333;
        }
        
        .comments-count {
            background: #f8f9fa;
            color: #666;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
        }
        
        .comment-form {
            padding: 30px;
            border-bottom: 1px solid #eee;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #0ea603;
        }
        
        .form-textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        .submit-btn {
            background: linear-gradient(to right, #0ea603, #0cc20e);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .submit-btn:hover {
            background: linear-gradient(to right, #0cc20e, #0ea603);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(14, 166, 3, 0.3);
        }
        
        .comments-list {
            padding: 30px;
        }
        
        .comment-item {
            margin-bottom: 30px;
            padding-bottom: 30px;
            border-bottom: 1px solid #eee;
        }
        
        .comment-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        
        .comment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .comment-author {
            font-weight: 700;
            color: #333;
        }
        
        .comment-date {
            color: #888;
            font-size: 14px;
        }
        
        .comment-content {
            color: #444;
            line-height: 1.6;
            margin-bottom: 15px;
        }
        
        .comment-reply-btn {
            background: none;
            border: none;
            color: #0ea603;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .comment-replies {
            margin-top: 20px;
            padding-left: 20px;
            border-left: 2px solid #eee;
        }
        
        .reply-form {
            margin-top: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            display: none;
        }
        
        .reply-form.active {
            display: block;
        }
        
        /* Message de confirmation */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .article-detail-page {
                padding: 40px 0;
            }
            
            .article-header,
            .article-content,
            .article-actions {
                padding: 25px;
            }
            
            .article-title {
                font-size: 28px;
            }
            
            .article-description {
                font-size: 16px;
            }
            
            .article-actions {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .comments-header,
            .comment-form,
            .comments-list {
                padding: 20px;
            }
        }
        
        @media (max-width: 576px) {
            .article-title {
                font-size: 24px;
            }
            
            .reactions {
                flex-direction: column;
                width: 100%;
            }
            
            .reaction-btn {
                width: 100%;
                justify-content: center;
            }
            
            .social-share-large {
                justify-content: center;
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="article-detail-page">
        <div class="container">
            <?php if (isset($_SESSION['message'])): ?>
            <div class="alert">
                <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
            </div>
            <?php endif; ?>
            
            <div class="article-container">
                <div class="article-header">
                    <div class="article-meta">
                        <span class="article-category" style="background: <?php echo $article['categorie_couleur'] ?? '#0ea603'; ?>;">
                            <?php echo htmlspecialchars($article['categorie_nom']); ?>
                        </span>
                        <span class="article-date">
                            <i class="far fa-calendar"></i>
                            <?php 
                            if (!empty($article['date_publication_reelle'])) {
                                $date = new DateTime($article['date_publication_reelle']);
                                echo $date->format('d/m/Y à H:i');
                            }
                            ?>
                        </span>
                    </div>
                    
                    <h1 class="article-title"><?php echo htmlspecialchars($article['titre']); ?></h1>
                    
                    <?php if (!empty($article['description'])): ?>
                    <div class="article-description">
                        <?php echo htmlspecialchars($article['description']); ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="article-content">
                    <?php 
                    // Afficher le contenu de l'article
                    echo nl2br(htmlspecialchars($article['contenu']));
                    ?>
                </div>
                
                <div class="article-actions">
                    <div class="reactions">
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="react">
                            <input type="hidden" name="type" value="like">
                            <button type="submit" class="reaction-btn like-btn">
                                <i class="far fa-thumbs-up"></i>
                                <span> (<?php echo $article['nb_likes']; ?>)</span>
                            </button>
                        </form>
                        
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="react">
                            <input type="hidden" name="type" value="dislike">
                            <button type="submit" class="reaction-btn dislike-btn">
                                <i class="far fa-thumbs-down"></i>
                                <span>(<?php echo $article['nb_dislikes']; ?>)</span>
                            </button>
                        </form>
                    </div>
                    
                    <div class="social-share-large">
                        <a href="#" class="share-btn-large share-facebook" onclick="shareFacebook(<?php echo $article['id']; ?>, '<?php echo urlencode($article['titre']); ?>')">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="share-btn-large share-twitter" onclick="shareTwitter(<?php echo $article['id']; ?>, '<?php echo urlencode($article['titre']); ?>')">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="share-btn-large share-linkedin" onclick="shareLinkedin(<?php echo $article['id']; ?>, '<?php echo urlencode($article['titre']); ?>')">
                            <i class="fab fa-linkedin-in"></i>
                        </a>
                        <a href="#" class="share-btn-large share-whatsapp" onclick="shareWhatsapp(<?php echo $article['id']; ?>, '<?php echo urlencode($article['titre']); ?>')">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Section commentaires -->
            <div class="comments-section">
                <div class="comments-header">
                    <h3 class="comments-title">Commentaires</h3>
                    <span class="comments-count"><?php echo $article['nb_commentaires']; ?> commentaire(s)</span>
                </div>
                
                <!-- Formulaire d'ajout de commentaire -->
                <div class="comment-form">
                    <form method="POST" id="main-comment-form">
                        <input type="hidden" name="action" value="add_comment">
                        <input type="hidden" name="parent_id" id="parent_id" value="">
                        
                        <div class="form-group">
                            <label class="form-label" for="nom">Nom *</label>
                            <input type="text" class="form-control" id="nom" name="nom" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="email">Email</label>
                            <input type="email" class="form-control" id="email" name="email">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="contenu">Commentaire *</label>
                            <textarea class="form-control form-textarea" id="contenu" name="contenu" required></textarea>
                        </div>
                        
                        <button type="submit" class="submit-btn">Publier le commentaire</button>
                    </form>
                </div>
                
                <!-- Liste des commentaires -->
                <div class="comments-list">
                    <?php if (empty($comments)): ?>
                    <div style="text-align: center; padding: 40px 0; color: #888;">
                        <i class="far fa-comments" style="font-size: 60px; margin-bottom: 20px; opacity: 0.5;"></i>
                        <p>Soyez le premier à commenter cet article !</p>
                    </div>
                    <?php else: ?>
                        <?php 
                        function displayComment($comment, $replies, $level = 0) {
                            $hasReplies = false;
                            $commentReplies = [];
                            
                            foreach ($replies as $reply) {
                                if ($reply['parent_id'] == $comment['id']) {
                                    $hasReplies = true;
                                    $commentReplies[] = $reply;
                                }
                            }
                        ?>
                        <div class="comment-item" style="margin-left: <?php echo $level * 20; ?>px;">
                            <div class="comment-header">
                                <span class="comment-author"><?php echo htmlspecialchars($comment['nom']); ?></span>
                                <span class="comment-date">
                                    <?php 
                                    $date = new DateTime($comment['date_creation']);
                                    echo $date->format('d/m/Y à H:i');
                                    ?>
                                </span>
                            </div>
                            <div class="comment-content">
                                <?php echo nl2br(htmlspecialchars($comment['contenu'])); ?>
                            </div>
                            <button class="comment-reply-btn" onclick="showReplyForm(<?php echo $comment['id']; ?>)">
                                <i class="fas fa-reply"></i> Répondre
                            </button>
                            
                            <!-- Formulaire de réponse (caché par défaut) -->
                            <div class="reply-form" id="reply-form-<?php echo $comment['id']; ?>">
                                <form method="POST">
                                    <input type="hidden" name="action" value="add_comment">
                                    <input type="hidden" name="parent_id" value="<?php echo $comment['id']; ?>">
                                    
                                    <div class="form-group">
                                        <label class="form-label" for="nom-<?php echo $comment['id']; ?>">Nom *</label>
                                        <input type="text" class="form-control" id="nom-<?php echo $comment['id']; ?>" name="nom" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label" for="email-<?php echo $comment['id']; ?>">Email</label>
                                        <input type="email" class="form-control" id="email-<?php echo $comment['id']; ?>" name="email">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label" for="contenu-<?php echo $comment['id']; ?>">Réponse *</label>
                                        <textarea class="form-control form-textarea" id="contenu-<?php echo $comment['id']; ?>" name="contenu" required></textarea>
                                    </div>
                                    
                                    <button type="submit" class="submit-btn">Publier la réponse</button>
                                    <button type="button" class="submit-btn" style="background: #6c757d; margin-left: 10px;" onclick="hideReplyForm(<?php echo $comment['id']; ?>)">Annuler</button>
                                </form>
                            </div>
                            
                            <?php if ($hasReplies): ?>
                            <div class="comment-replies">
                                <?php foreach ($commentReplies as $reply): ?>
                                    <?php displayComment($reply, $replies, $level + 1); ?>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php } ?>
                        
                        <?php foreach ($comments as $comment): ?>
                            <?php displayComment($comment, $replies); ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // Fonctions pour le partage
    function shareFacebook(articleId, title) {
        const url = encodeURIComponent(window.location.origin + '/article_detail.php?id=' + articleId);
        const shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${url}&quote=${title}`;
        window.open(shareUrl, '_blank', 'width=600,height=400');
        return false;
    }
    
    function shareTwitter(articleId, title) {
        const url = encodeURIComponent(window.location.origin + '/article_detail.php?id=' + articleId);
        const shareUrl = `https://twitter.com/intent/tweet?url=${url}&text=${title}`;
        window.open(shareUrl, '_blank', 'width=600,height=400');
        return false;
    }
    
    function shareLinkedin(articleId, title) {
        const url = encodeURIComponent(window.location.origin + '/article_detail.php?id=' + articleId);
        const shareUrl = `https://www.linkedin.com/sharing/share-offsite/?url=${url}`;
        window.open(shareUrl, '_blank', 'width=600,height=400');
        return false;
    }
    
    function shareWhatsapp(articleId, title) {
        const url = encodeURIComponent(window.location.origin + '/article_detail.php?id=' + articleId);
        const shareUrl = `https://wa.me/?text=${title}%20${url}`;
        window.open(shareUrl, '_blank', 'width=600,height=400');
        return false;
    }
    
    // Gestion des formulaires de réponse
    let currentReplyForm = null;
    
    function showReplyForm(commentId) {
        // Masquer le formulaire précédent
        if (currentReplyForm) {
            currentReplyForm.classList.remove('active');
        }
        
        // Afficher le nouveau formulaire
        const form = document.getElementById('reply-form-' + commentId);
        form.classList.add('active');
        currentReplyForm = form;
        
        // Faire défiler jusqu'au formulaire
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    
    function hideReplyForm(commentId) {
        const form = document.getElementById('reply-form-' + commentId);
        form.classList.remove('active');
        currentReplyForm = null;
    }
    
    // Animation au chargement
    document.addEventListener('DOMContentLoaded', function() {
        // Animation des éléments
        const elements = document.querySelectorAll('.article-container, .comments-section');
        elements.forEach((element, index) => {
            element.style.opacity = '0';
            element.style.transform = 'translateY(20px)';
            element.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            
            setTimeout(() => {
                element.style.opacity = '1';
                element.style.transform = 'translateY(0)';
            }, index * 200);
        });
    });
    </script>
</body>
</html>