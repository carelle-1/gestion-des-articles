<?php
// categorie_detail.php - Page détaillée d'une catégorie avec design responsive Facebook/YouTube
session_start();
require_once 'conn.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Récupérer la catégorie sélectionnée
    $categorie_id = isset($_GET['categorie']) ? intval($_GET['categorie']) : 0;
    
    if ($categorie_id === 0) {
        header('Location: categories.php');
        exit();
    }
    
    // Récupérer les informations de la catégorie avec le nombre d'articles
    $queryCategorie = "SELECT c.*, 
                              (SELECT COUNT(*) FROM articles a WHERE a.categorie_id = c.id AND a.statut = 'publié') as nb_articles_total
                       FROM categories c 
                       WHERE c.id = ? AND c.statut = 'active'";
    $stmtCategorie = $pdo->prepare($queryCategorie);
    $stmtCategorie->execute([$categorie_id]);
    $categorie = $stmtCategorie->fetch(PDO::FETCH_ASSOC);
    
    if (!$categorie) {
        header('Location: categories.php');
        exit();
    }
    
    // Récupérer automatiquement le dernier article de la catégorie
    $article_id = isset($_GET['article']) ? intval($_GET['article']) : 0;
    
    // Si aucun article spécifique n'est demandé, prendre le dernier article de la catégorie
    if ($article_id === 0 && !empty($categorie_id)) {
        $queryLastArticle = "
            SELECT id FROM articles 
            WHERE categorie_id = ? AND statut = 'publié'
            ORDER BY date_publication_reelle DESC 
            LIMIT 1
        ";
        $stmtLastArticle = $pdo->prepare($queryLastArticle);
        $stmtLastArticle->execute([$categorie_id]);
        $lastArticle = $stmtLastArticle->fetch(PDO::FETCH_ASSOC);
        if ($lastArticle) {
            $article_id = $lastArticle['id'];
        }
    }
    
    $article = null;
    $comments = [];
    $replies = [];
    $medias = [];
    $user_reaction = null;
    $article_content_parts = [];
    
    if ($article_id > 0) {
        // Récupérer l'article avec toutes les statistiques ET les informations du rédacteur
        $queryArticle = "
            SELECT a.*, c.nom as categorie_nom, c.couleur as categorie_couleur,
                   u.nom as redacteur_nom,
                   u.type_redacteur,
                   u.bio as redacteur_bio,
                   u.avatar as redacteur_avatar,
                   COALESCE((SELECT chemin FROM medias m WHERE m.id_article = ".$article_id." AND type_media='image' LIMIT 1), a.image_principale) as image_principal,
                   (SELECT COUNT(*) FROM commentaires com WHERE com.article_id = ".$article_id." AND com.statut = 'approuve') as nb_commentaires,
                   (SELECT COUNT(*) FROM reactions r WHERE r.article_id = ".$article_id." AND r.type_reaction = 'like') as nb_likes,
                   (SELECT COUNT(*) FROM shares s WHERE s.article_id = ".$article_id.") as nb_shares,
                   (SELECT COUNT(*) FROM vues WHERE article_id = ".$article_id.") as nb_vues
            FROM articles a
            LEFT JOIN categories c ON a.categorie_id = c.id
            LEFT JOIN utilisateurs u ON a.id_redacteur = u.id
            WHERE a.id = ? AND a.statut = 'publié'
        ";
        $stmtArticle = $pdo->prepare($queryArticle);
        $stmtArticle->execute([$article_id]);
        $article = $stmtArticle->fetch(PDO::FETCH_ASSOC);
        
        if ($article) {
            // Récupérer la réaction de l'utilisateur (s'il est connecté)
            if (isset($_SESSION['user_id'])) {
                $queryUserReaction = "
                    SELECT type_reaction FROM reactions 
                    WHERE article_id = ? AND ip_address = ?
                ";
                $stmtUserReaction = $pdo->prepare($queryUserReaction);
                $stmtUserReaction->execute([$article_id, $_SERVER['REMOTE_ADDR']]);
                $user_reaction_result = $stmtUserReaction->fetch(PDO::FETCH_ASSOC);
                $user_reaction = $user_reaction_result ? $user_reaction_result['type_reaction'] : null;
            }
            
            // ENREGISTRER LA VUE
            $ip_address = $_SERVER['REMOTE_ADDR'];
            $user_agent = $_SERVER['HTTP_USER_AGENT'];
            
            // Créer un identifiant unique pour éviter les doublons
            $view_hash = md5($ip_address . $user_agent . $article_id . date('Y-m-d H'));
            
            // Vérifier si une vue a été enregistrée aujourd'hui
            $queryCheckView = "SELECT id FROM vues WHERE article_id = ? AND view_hash = ? AND DATE(date_vue) = CURDATE()";
            $stmtCheckView = $pdo->prepare($queryCheckView);
            $stmtCheckView->execute([$article_id, $view_hash]);
            
            if (!$stmtCheckView->fetch()) {
                // Enregistrer la vue
                $queryAddView = "INSERT INTO vues (article_id, ip_address, user_agent, session_id, view_hash) VALUES (?, ?, ?, ?, ?)";
                $stmtAddView = $pdo->prepare($queryAddView);
                $stmtAddView->execute([$article_id, $ip_address, $user_agent, session_id(), $view_hash]);
                
                // Mettre à jour le compteur de vues de l'article
                $queryUpdateViews = "UPDATE articles SET nb_vues = nb_vues + 1 WHERE id = ?";
                $stmtUpdateViews = $pdo->prepare($queryUpdateViews);
                $stmtUpdateViews->execute([$article_id]);
                
                // Recharger les données de l'article
                $stmtArticle->execute([$article_id]);
                $article = $stmtArticle->fetch(PDO::FETCH_ASSOC);
            }

            // Récupérer les médias
            $queryMedias = "
                SELECT * FROM medias
                WHERE id_article = ?
                AND (type_media = 'image' OR type_media = 'video')
                ORDER BY type_media, date_upload ASC
            ";
            $stmtMedias = $pdo->prepare($queryMedias);
            $stmtMedias->execute([$article_id]);
            $medias = $stmtMedias->fetchAll(PDO::FETCH_ASSOC);

            // ANALYSE DU CONTENU POUR LA PAGINATION PAR CONTENU
            $article_content = $article['contenu'];

            // Paramètres de pagination
            $words_per_page = 300; // Nombre de mots par page (environ 1500-2000 caractères)
            $article_content_parts = [];

            // Ajouter la description comme première partie si elle existe
            if (!empty($article['description'])) {
                $article_content_parts[] = [
                    'type' => 'text',
                    'content' => '<div class="article-description">
                        <h4><i class="fas fa-info-circle"></i> Description</h4>
                        <p>' . nl2br(htmlspecialchars($article['description'])) . '</p>
                    </div>',
                    'part_number' => 1
                ];
            }

            // Fonction pour diviser le contenu HTML en parties équilibrées
            function splitHtmlContent($html, $maxWordsPerPage = 300) {
                // Convertir le HTML en texte pour compter les mots
                $textContent = strip_tags($html);
                $totalWords = str_word_count($textContent);

                // Si le contenu est court, pas besoin de diviser
                if ($totalWords <= $maxWordsPerPage) {
                    return [$html];
                }

                // Approche simplifiée : diviser par paragraphes et compter les mots
                $parts = [];
                $currentPart = '';
                $currentWordCount = 0;

                // Diviser le HTML en paragraphes en utilisant les balises de bloc comme séparateurs
                $paragraphs = preg_split('/<\/?(p|div|h[1-6]|blockquote|ul|ol|li|br)\b[^>]*>/i', $html, -1, PREG_SPLIT_DELIM_CAPTURE);

                foreach ($paragraphs as $paragraph) {
                    if (empty(trim($paragraph))) continue;

                    // Si c'est une balise, l'ajouter directement
                    if (preg_match('/^<\/?(p|div|h[1-6]|blockquote|ul|ol|li|br)\b/i', $paragraph)) {
                        $currentPart .= $paragraph;
                        continue;
                    }

                    // Compter les mots dans ce paragraphe
                    $paragraphWords = str_word_count(strip_tags($paragraph));

                    // Si ajouter ce paragraphe dépasse la limite et qu'on a déjà du contenu
                    if ($currentWordCount + $paragraphWords > $maxWordsPerPage && !empty($currentPart)) {
                        // Sauvegarder la partie actuelle
                        $parts[] = trim($currentPart);
                        $currentPart = '';
                        $currentWordCount = 0;
                    }

                    $currentPart .= $paragraph;
                    $currentWordCount += $paragraphWords;
                }

                // Ajouter la dernière partie si elle existe
                if (!empty(trim($currentPart))) {
                    $parts[] = trim($currentPart);
                }

                // Si aucune division n'a été faite, forcer une division par caractères
                if (count($parts) <= 1) {
                    $parts = [];
                    $words = str_word_count($textContent, 1);
                    $totalWords = count($words);
                    $wordsPerPart = ceil($totalWords / ceil($totalWords / $maxWordsPerPage));

                    for ($i = 0; $i < $totalWords; $i += $wordsPerPart) {
                        $partWords = array_slice($words, $i, $wordsPerPart);
                        $parts[] = implode(' ', $partWords);
                    }
                }

                return array_filter($parts, 'trim');
            }

            // Diviser le contenu en parties équilibrées
            $contentParts = splitHtmlContent($article_content, $words_per_page);

            // Créer les parties de contenu
            foreach ($contentParts as $index => $partContent) {
                $partNumber = count($article_content_parts) + 1;
                $article_content_parts[] = [
                    'type' => 'text',
                    'content' => $partContent,
                    'part_number' => $partNumber
                ];
            }

            // S'assurer qu'il y a au moins une partie
            if (empty($article_content_parts)) {
                $article_content_parts[] = [
                    'type' => 'text',
                    'content' => $article_content,
                    'part_number' => 1
                ];
            }

            // Préparer toutes les images pour le slide
            $all_slide_images = [];

            // Ajouter l'image principale de l'article si elle existe
            if (!empty($article['image_principale'])) {
                $all_slide_images[] = [
                    'src' => $article['image_principale'],
                    'alt' => $article['titre'],
                    'type' => 'article'
                ];
            }

            // Images de la base de données
            if (!empty($medias)) {
                foreach ($medias as $media) {
                    if ($media['type_media'] === 'image') {
                        $all_slide_images[] = [
                            'src' => $media['chemin'],
                            'alt' => $media['nom_fichier'],
                            'type' => 'database'
                        ];
                    }
                }
            }
            
            
            // Récupérer les commentaires
            $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
            $queryComments = "
                SELECT c.*, u.nom as user_nom, u.avatar,
                       (SELECT COUNT(*) FROM comment_likes cl WHERE cl.comment_id = c.id AND cl.type = 'like') as nb_likes_comment,
                       (SELECT COUNT(*) FROM comment_likes cl WHERE cl.comment_id = c.id AND cl.type = 'dislike') as nb_dislikes_comment
                FROM commentaires c 
                LEFT JOIN utilisateurs u ON c.user_id = u.id
                WHERE c.article_id = ? 
                AND (
                    c.statut = 'approuve' 
                    OR (c.statut = 'en_attente' AND c.user_id = ?)
                )
                AND c.parent_id IS NULL
                ORDER BY (nb_likes_comment - nb_dislikes_comment) DESC, c.date_creation DESC
                LIMIT 50
            ";
            $stmtComments = $pdo->prepare($queryComments);
            $stmtComments->execute([$article_id, $user_id]);
            $comments = $stmtComments->fetchAll(PDO::FETCH_ASSOC);
            
            // Récupérer les réponses
            if (!empty($comments)) {
                $commentIds = array_column($comments, 'id');
                $placeholders = implode(',', array_fill(0, count($commentIds), '?'));
                
                $queryReplies = "
                    SELECT c.*, u.nom as user_nom, u.avatar,
                           (SELECT COUNT(*) FROM comment_likes cl WHERE cl.comment_id = c.id AND cl.type = 'like') as nb_likes_comment,
                           (SELECT COUNT(*) FROM comment_likes cl WHERE cl.comment_id = c.id AND cl.type = 'dislike') as nb_dislikes_comment
                    FROM commentaires c 
                    LEFT JOIN utilisateurs u ON c.user_id = u.id
                    WHERE c.parent_id IN ($placeholders) 
                    AND (
                        c.statut = 'approuve' 
                        OR (c.statut = 'en_attente' AND c.user_id = ?)
                    )
                    ORDER BY c.date_creation ASC
                ";
                $stmtReplies = $pdo->prepare($queryReplies);
                $params = $commentIds;
                $params[] = $user_id;
                $stmtReplies->execute($params);
                $replies = $stmtReplies->fetchAll(PDO::FETCH_ASSOC);
            }
        }
    }
    
    // Variables pour la pagination et la recherche
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = 20;
    $offset = ($page - 1) * $limit;
    $recherche = isset($_GET['recherche']) ? trim($_GET['recherche']) : '';
    
    // Construire la requête pour les articles de la catégorie
    $queryBase = "
        SELECT a.*, c.nom as categorie_nom, c.couleur as categorie_couleur,
                COALESCE((SELECT COUNT(*) FROM commentaires com WHERE com.article_id = a.id AND com.statut = 'approuve'), 0) as nb_commentaires,
                COALESCE((SELECT COUNT(*) FROM reactions r WHERE r.article_id = a.id AND r.type_reaction = 'like'), 0) as nb_likes,
                COALESCE((SELECT COUNT(*) FROM reactions r WHERE r.article_id = a.id AND r.type_reaction = 'dislike'), 0) as nb_dislikes,
                COALESCE((SELECT COUNT(*) FROM vues WHERE article_id = a.id), 0) as nb_vues,
                COALESCE((SELECT COUNT(*) FROM shares s WHERE s.article_id = a.id), 0) as nb_shares,
                COALESCE((SELECT chemin FROM medias m WHERE m.id_article = a.id AND m.type_media = 'image' LIMIT 1), a.image_principale) as image_principale
        FROM articles a
        LEFT JOIN categories c ON a.categorie_id = c.id
        WHERE a.statut = 'publié'
        AND a.categorie_id = ?
    ";
    
    // Ajouter la condition pour les articles de la dernière semaine (première page seulement)
    if ($page == 1 && empty($recherche)) {
        $queryBase .= " AND a.date_publication_reelle >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    }
    
    // Ajouter la recherche si spécifiée
    if (!empty($recherche)) {
        $queryBase .= " AND (a.titre LIKE ? OR a.description LIKE ? OR a.contenu LIKE ?)";
    }
    
    // Requête pour le total (avant pagination)
    $queryCount = "
        SELECT COUNT(*) as total 
        FROM articles a 
        WHERE a.statut = 'publié' 
        AND a.categorie_id = ?
    ";
    
    // Ajouter les conditions de recherche au comptage
    if (!empty($recherche)) {
        $queryCount .= " AND (a.titre LIKE ? OR a.description LIKE ? OR a.contenu LIKE ?)";
    }
    
    $stmtCount = $pdo->prepare($queryCount);
    
    // Préparer les paramètres pour le comptage
    $countParams = [$categorie_id];
    if (!empty($recherche)) {
        $searchParam = "%" . $recherche . "%";
        array_push($countParams, $searchParam, $searchParam, $searchParam);
    }
    
    $stmtCount->execute($countParams);
    $totalResult = $stmtCount->fetch(PDO::FETCH_ASSOC);
    $totalArticles = $totalResult['total'] ?? 0;
    $totalPages = ceil($totalArticles / $limit);
    
    // Requête pour les articles (avec pagination)
    $articles_categorie = [];
    
    if ($totalArticles > 0) {
        $queryArticles = $queryBase . " ORDER BY a.date_publication_reelle DESC LIMIT " . intval($limit) . " OFFSET " . intval($offset);
        
        try {
            $stmtArticlesCategorie = $pdo->prepare($queryArticles);
            
            // Préparer les paramètres pour la requête principale
            $queryParams = [$categorie_id];
            
            if (!empty($recherche)) {
                $searchParam = "%" . $recherche . "%";
                array_push($queryParams, $searchParam, $searchParam, $searchParam);
            }
            
            if ($stmtArticlesCategorie && $stmtArticlesCategorie->execute($queryParams)) {
                $articles_categorie = $stmtArticlesCategorie->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (Exception $e) {
            error_log("Erreur lors de la récupération des articles: " . $e->getMessage());
            $articles_categorie = [];
        }
    }
    
    // Si nous n'avons pas d'article spécifique mais qu'il y a des articles dans la catégorie,
    // et que $article est toujours null, prenons le premier de la liste
    if ($article === null && !empty($articles_categorie) && $article_id === 0) {
        $firstArticle = reset($articles_categorie);
        $article_id = $firstArticle['id'];
        
        // Récupérer les informations complètes de l'article
        if ($article_id > 0) {
            $stmtArticle->execute([$article_id]);
            $article = $stmtArticle->fetch(PDO::FETCH_ASSOC);
            
            if ($article) {
                // Récupérer la réaction de l'utilisateur
                if (isset($_SESSION['user_id'])) {
                    $stmtUserReaction->execute([$article_id, $_SERVER['REMOTE_ADDR']]);
                    $user_reaction_result = $stmtUserReaction->fetch(PDO::FETCH_ASSOC);
                    $user_reaction = $user_reaction_result ? $user_reaction_result['type_reaction'] : null;
                }
                
                // ENREGISTRER LA VUE pour le premier article
                $ip_address = $_SERVER['REMOTE_ADDR'];
                $user_agent = $_SERVER['HTTP_USER_AGENT'];
                $view_hash = md5($ip_address . $user_agent . $article_id . date('Y-m-d H'));
                
                $queryCheckView = "SELECT id FROM vues WHERE article_id = ? AND view_hash = ? AND DATE(date_vue) = CURDATE()";
                $stmtCheckView = $pdo->prepare($queryCheckView);
                $stmtCheckView->execute([$article_id, $view_hash]);
                
                if (!$stmtCheckView->fetch()) {
                    $queryAddView = "INSERT INTO vues (article_id, ip_address, user_agent, session_id, view_hash) VALUES (?, ?, ?, ?, ?)";
                    $stmtAddView = $pdo->prepare($queryAddView);
                    $stmtAddView->execute([$article_id, $ip_address, $user_agent, session_id(), $view_hash]);
                    
                    $queryUpdateViews = "UPDATE articles SET nb_vues = nb_vues + 1 WHERE id = ?";
                    $stmtUpdateViews = $pdo->prepare($queryUpdateViews);
                    $stmtUpdateViews->execute([$article_id]);
                    
                    $stmtArticle->execute([$article_id]);
                    $article = $stmtArticle->fetch(PDO::FETCH_ASSOC);
                }
                
                
                // Récupérer les médias
                $stmtMedias->execute([$article_id]);
                $medias = $stmtMedias->fetchAll(PDO::FETCH_ASSOC);
                
                // Récupérer les commentaires
                $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
                $stmtComments->execute([$article_id, $user_id]);
                $comments = $stmtComments->fetchAll(PDO::FETCH_ASSOC);
                
                // Récupérer les réponses
                if (!empty($comments)) {
                    $commentIds = array_column($comments, 'id');
                    $placeholders = implode(',', array_fill(0, count($commentIds), '?'));
                    
                    $queryReplies = "
                        SELECT c.*, u.nom as user_nom, u.avatar,
                               (SELECT COUNT(*) FROM comment_likes cl WHERE cl.comment_id = c.id AND cl.type = 'like') as nb_likes_comment,
                               (SELECT COUNT(*) FROM comment_likes cl WHERE cl.comment_id = c.id AND cl.type = 'dislike') as nb_dislikes_comment
                        FROM commentaires c 
                        LEFT JOIN utilisateurs u ON c.user_id = u.id
                        WHERE c.parent_id IN ($placeholders) 
                        AND (
                            c.statut = 'approuve' 
                            OR (c.statut = 'en_attente' AND c.user_id = ?)
                        )
                        ORDER BY c.date_creation ASC
                    ";
                    $stmtReplies = $pdo->prepare($queryReplies);
                    $params = $commentIds;
                    $params[] = $user_id;
                    $stmtReplies->execute($params);
                    $replies = $stmtReplies->fetchAll(PDO::FETCH_ASSOC);
                }
            }
        }
    }
    
    // Récupérer les autres catégories AVEC leurs images et nombre d'articles
    $queryAutresCategories = "
        SELECT c.*, 
               COALESCE((SELECT COUNT(*) FROM articles a WHERE a.categorie_id = c.id AND a.statut = 'publié'), 0) as nb_articles
        FROM categories c 
        WHERE c.statut = 'active' 
        AND c.id != ?
        ORDER BY nb_articles DESC
        LIMIT 6
    ";
    $stmtAutresCategories = $pdo->prepare($queryAutresCategories);
    $stmtAutresCategories->execute([$categorie_id]);
    $autres_categories = $stmtAutresCategories->fetchAll(PDO::FETCH_ASSOC);
    
    // Gestion des formulaires
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add_comment':
                    if ($article_id > 0) {
                        $contenu = trim($_POST['contenu'] ?? '');
                        $parent_id = isset($_POST['parent_id']) && $_POST['parent_id'] != '' ? intval($_POST['parent_id']) : null;
                        
                        if (!empty($contenu)) {
                            if (isset($_SESSION['user_id'])) {
                                $user_id = $_SESSION['user_id'];
                                $queryUser = "SELECT nom FROM utilisateurs WHERE id = ?";
                                $stmtUser = $pdo->prepare($queryUser);
                                $stmtUser->execute([$user_id]);
                                $user = $stmtUser->fetch(PDO::FETCH_ASSOC);
                                
                                if ($user) {
                                    $nom = $user['nom'];
                                    $user_id_val = $user_id;
                                } else {
                                    $nom = 'Anonyme';
                                    $user_id_val = null;
                                }
                            } else {
                                $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
                                $_SESSION['message'] = 'Veuillez vous connecter pour commenter.';
                                header('Location: login.php');
                                exit();
                            }
                            
                            $statut = 'en_attente';
                            $queryInsert = "INSERT INTO commentaires (article_id, nom, contenu, parent_id, user_id, statut) VALUES (?, ?, ?, ?, ?, ?)";
                            $stmtInsert = $pdo->prepare($queryInsert);
                            $stmtInsert->execute([$article_id, $nom, $contenu, $parent_id, $user_id_val, $statut]);
                            
                            $_SESSION['message'] = 'Votre commentaire a été ajouté. Il sera visible après modération.';
                            header('Location: categorie_detail.php?categorie=' . $categorie_id . '&article=' . $article_id);
                            exit();
                        }
                    }
                    break;
                    
                case 'react':
                    if ($article_id > 0) {
                        $type_reaction = $_POST['type'] === 'like' ? 'like' : 'dislike';
                        $ip_address = $_SERVER['REMOTE_ADDR'];
                        
                        $queryCheck = "SELECT id, type_reaction FROM reactions WHERE article_id = ? AND ip_address = ?";
                        $stmtCheck = $pdo->prepare($queryCheck);
                        $stmtCheck->execute([$article_id, $ip_address]);
                        
                        if ($row = $stmtCheck->fetch()) {
                            if ($row['type_reaction'] === $type_reaction) {
                                $queryDelete = "DELETE FROM reactions WHERE id = ?";
                                $stmtDelete = $pdo->prepare($queryDelete);
                                $stmtDelete->execute([$row['id']]);
                                $message = "Votre réaction a été retirée.";
                            } else {
                                $queryUpdate = "UPDATE reactions SET type_reaction = ? WHERE id = ?";
                                $stmtUpdate = $pdo->prepare($queryUpdate);
                                $stmtUpdate->execute([$type_reaction, $row['id']]);
                                $message = "Votre réaction a été modifiée.";
                            }
                        } else {
                            $queryInsert = "INSERT INTO reactions (article_id, type_reaction, ip_address) VALUES (?, ?, ?)";
                            $stmtInsert = $pdo->prepare($queryInsert);
                            $stmtInsert->execute([$article_id, $type_reaction, $ip_address]);
                            $message = "Votre réaction a été enregistrée.";
                        }
                        
                        $queryStats = "
                            SELECT 
                                COALESCE((SELECT COUNT(*) FROM reactions WHERE article_id = ? AND type_reaction = 'like'), 0) as nb_likes,
                                COALESCE((SELECT COUNT(*) FROM reactions WHERE article_id = ? AND type_reaction = 'dislike'), 0) as nb_dislikes
                        ";
                        $stmtStats = $pdo->prepare($queryStats);
                        $stmtStats->execute([$article_id, $article_id]);
                        $stats = $stmtStats->fetch(PDO::FETCH_ASSOC);
                        
                        $queryCurrentReaction = "SELECT type_reaction FROM reactions WHERE article_id = ? AND ip_address = ?";
                        $stmtCurrentReaction = $pdo->prepare($queryCurrentReaction);
                        $stmtCurrentReaction->execute([$article_id, $ip_address]);
                        $currentReaction = $stmtCurrentReaction->fetch(PDO::FETCH_ASSOC);
                        
                        echo json_encode([
                            'success' => true,
                            'message' => $message,
                            'stats' => $stats,
                            'user_reaction' => $currentReaction ? $currentReaction['type_reaction'] : null
                        ]);
                        exit();
                    }
                    break;
                    
                case 'react_comment':
                    if (isset($_POST['comment_id'])) {
                        $comment_id = intval($_POST['comment_id']);
                        $type = $_POST['type'] === 'like' ? 'like' : 'dislike';
                        $ip_address = $_SERVER['REMOTE_ADDR'];
                        
                        $queryCheck = "SELECT id, type FROM comment_likes WHERE comment_id = ? AND ip_address = ?";
                        $stmtCheck = $pdo->prepare($queryCheck);
                        $stmtCheck->execute([$comment_id, $ip_address]);
                        
                        if ($row = $stmtCheck->fetch()) {
                            if ($row['type'] === $type) {
                                $queryDelete = "DELETE FROM comment_likes WHERE id = ?";
                                $stmtDelete = $pdo->prepare($queryDelete);
                                $stmtDelete->execute([$row['id']]);
                            } else {
                                $queryUpdate = "UPDATE comment_likes SET type = ? WHERE id = ?";
                                $stmtUpdate = $pdo->prepare($queryUpdate);
                                $stmtUpdate->execute([$type, $row['id']]);
                            }
                        } else {
                            $queryInsert = "INSERT INTO comment_likes (comment_id, type, ip_address) VALUES (?, ?, ?)";
                            $stmtInsert = $pdo->prepare($queryInsert);
                            $stmtInsert->execute([$comment_id, $type, $ip_address]);
                        }
                        
                        $queryCount = "
                            SELECT 
                                COALESCE((SELECT COUNT(*) FROM comment_likes WHERE comment_id = ? AND type = 'like'), 0) as nb_likes,
                                COALESCE((SELECT COUNT(*) FROM comment_likes WHERE comment_id = ? AND type = 'dislike'), 0) as nb_dislikes
                        ";
                        $stmtCount = $pdo->prepare($queryCount);
                        $stmtCount->execute([$comment_id, $comment_id]);
                        $counts = $stmtCount->fetch(PDO::FETCH_ASSOC);
                        
                        $queryCurrentReaction = "SELECT type FROM comment_likes WHERE comment_id = ? AND ip_address = ?";
                        $stmtCurrentReaction = $pdo->prepare($queryCurrentReaction);
                        $stmtCurrentReaction->execute([$comment_id, $ip_address]);
                        $currentReaction = $stmtCurrentReaction->fetch(PDO::FETCH_ASSOC);
                        
                        echo json_encode([
                            'counts' => $counts,
                            'user_reaction' => $currentReaction ? $currentReaction['type'] : null
                        ]);
                        exit();
                    }
                    break;
                    
                case 'share':
                    if ($article_id > 0) {
                        $platform = $_POST['platform'] ?? 'direct';
                        $ip_address = $_SERVER['REMOTE_ADDR'];
                        
                        $queryInsert = "INSERT INTO shares (article_id, platform, ip_address) VALUES (?, ?, ?)";
                        $stmtInsert = $pdo->prepare($queryInsert);
                        $stmtInsert->execute([$article_id, $platform, $ip_address]);
                        
                        echo json_encode(['success' => true]);
                        exit();
                    }
                    break;
                    
                case 'refresh_views':
                    if ($article_id > 0) {
                        $queryViews = "SELECT COALESCE(COUNT(*), 0) as nb_vues FROM vues WHERE article_id = ?";
                        $stmtViews = $pdo->prepare($queryViews);
                        $stmtViews->execute([$article_id]);
                        $views = $stmtViews->fetch(PDO::FETCH_ASSOC);
                        
                        echo json_encode(['nb_vues' => $views['nb_vues']]);
                        exit();
                    }
                    break;
                    
                case 'search_articles':
                    if ($categorie_id > 0 && isset($_POST['search_term'])) {
                        $search_term = '%' . trim($_POST['search_term']) . '%';
                        
                        $querySearch = "
                            SELECT a.*, c.nom as categorie_nom, c.couleur as categorie_couleur,
                                    COALESCE((SELECT COUNT(*) FROM commentaires com WHERE com.article_id = a.id AND com.statut = 'approuve'), 0) as nb_commentaires,
                                    COALESCE((SELECT COUNT(*) FROM reactions r WHERE r.article_id = a.id AND r.type_reaction = 'like'), 0) as nb_likes,
                                    COALESCE((SELECT COUNT(*) FROM shares s WHERE s.article_id = a.id), 0) as nb_shares,
                                    COALESCE((SELECT COUNT(*) FROM vues WHERE article_id = a.id), 0) as nb_vues,
                                    COALESCE((SELECT chemin FROM medias m WHERE m.id_article = a.id AND m.type_media = 'image' LIMIT 1), a.image_principale) as image_principale
                            FROM articles a
                            LEFT JOIN categories c ON a.categorie_id = c.id
                            WHERE a.statut = 'publié'
                            AND a.categorie_id = ?
                            AND (a.titre LIKE ? OR a.description LIKE ? OR a.contenu LIKE ?)
                            ORDER BY a.date_publication_reelle DESC
                            LIMIT 20
                        ";
                        $stmtSearch = $pdo->prepare($querySearch);
                        $stmtSearch->execute([$categorie_id, $search_term, $search_term, $search_term]);
                        $search_results = $stmtSearch->fetchAll(PDO::FETCH_ASSOC);
                        
                        echo json_encode($search_results);
                        exit();
                    }
                    break;
                    
                case 'check_reaction':
                    if ($article_id > 0) {
                        $ip_address = $_SERVER['REMOTE_ADDR'];
                        
                        $queryCheck = "SELECT type_reaction FROM reactions WHERE article_id = ? AND ip_address = ?";
                        $stmtCheck = $pdo->prepare($queryCheck);
                        $stmtCheck->execute([$article_id, $ip_address]);
                        $reaction = $stmtCheck->fetch(PDO::FETCH_ASSOC);
                        
                        echo json_encode([
                            'user_reaction' => $reaction ? $reaction['type_reaction'] : null
                        ]);
                        exit();
                    }
                    break;
            }
        }
    }
    
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Fonction pour afficher les commentaires
function displayComment($comment, $replies, $article, $categorie, $level = 0) {
    $commentReplies = array_filter($replies, function($reply) use ($comment) {
        return $reply['parent_id'] == $comment['id'];
    });
    
    $displayName = !empty($comment['user_nom']) ? $comment['user_nom'] : $comment['nom'];
    $isPending = ($comment['statut'] === 'en_attente');
    
    // Calculer correctement le temps écoulé
    $now = time();
    $commentTime = strtotime($comment['date_creation']);
    $timeDiff = $now - $commentTime;
    
    if ($timeDiff < 60) {
        $timeAgo = 'À l\'instant';
    } elseif ($timeDiff < 3600) {
        $minutes = floor($timeDiff / 60);
        $timeAgo = 'Il y a ' . $minutes . ' minute' . ($minutes > 1 ? 's' : '');
    } elseif ($timeDiff < 86400) {
        $hours = floor($timeDiff / 3600);
        $timeAgo = 'Il y a ' . $hours . ' heure' . ($hours > 1 ? 's' : '');
    } elseif ($timeDiff < 2592000) {
        $days = floor($timeDiff / 86400);
        $timeAgo = 'Il y a ' . $days . ' jour' . ($days > 1 ? 's' : '');
    } elseif ($timeDiff < 31536000) {
        $months = floor($timeDiff / 2592000);
        $timeAgo = 'Il y a ' . $months . ' mois';
    } else {
        $years = floor($timeDiff / 31536000);
        $timeAgo = 'Il y a ' . $years . ' an' . ($years > 1 ? 's' : '');
    }
    ?>
    <div class="comment-item" id="comment-<?php echo $comment['id']; ?>">
        <div class="comment-header">
            <div class="comment-avatar">
                <?php echo strtoupper(substr($displayName, 0, 1)); ?>
            </div>
            <div class="comment-info">
                <div class="comment-author">
                    <?php echo htmlspecialchars($displayName); ?>
                    <?php if ($isPending): ?>
                    <span class="pending-badge" title="En attente de modération">
                        <i class="fas fa-clock"></i> En attente
                    </span>
                    <?php elseif (!empty($comment['user_nom'])): ?>
                    <span class="verified-badge" title="Utilisateur vérifié">
                        <i class="fas fa-check-circle"></i>
                    </span>
                    <?php endif; ?>
                </div>
                <div class="comment-time" data-timestamp="<?php echo $commentTime; ?>">
                    <?php echo $timeAgo; ?>
                </div>
            </div>
        </div>
        
        <div class="comment-content">
            <?php echo nl2br(htmlspecialchars($comment['contenu'])); ?>
        </div>
        
        <?php if (!$isPending): ?>
        <div class="comment-actions">
            <form method="POST" class="comment-like-form" onsubmit="likeComment(event, <?php echo $comment['id']; ?>)">
                <input type="hidden" name="action" value="react_comment">
                <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                <input type="hidden" name="type" value="like">
                <button type="submit" class="comment-action like" 
                        title="J'aime"
                        id="comment-like-<?php echo $comment['id']; ?>">
                    <i class="far fa-thumbs-up"></i>
                    <span class="like-count" id="comment-like-count-<?php echo $comment['id']; ?>">
                        <?php echo $comment['nb_likes_comment']; ?>
                    </span>
                </button>
            </form>
            
            <form method="POST" class="comment-dislike-form" onsubmit="dislikeComment(event, <?php echo $comment['id']; ?>)">
                <input type="hidden" name="action" value="react_comment">
                <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                <input type="hidden" name="type" value="dislike">
                <button type="submit" class="comment-action dislike" 
                        title="Je n'aime pas"
                        id="comment-dislike-<?php echo $comment['id']; ?>">
                    <i class="far fa-thumbs-down"></i>
                    <span class="dislike-count" id="comment-dislike-count-<?php echo $comment['id']; ?>">
                        <?php echo $comment['nb_dislikes_comment']; ?>
                    </span>
                </button>
            </form>
            
            <?php if (isset($_SESSION['user_id'])): ?>
            <button type="button" class="comment-action reply" onclick="replyToComment(<?php echo $comment['id']; ?>)" title="Répondre">
                <i class="far fa-comment"></i>
            </button>
            <?php else: ?>
            <button type="button" class="comment-action reply" onclick="showLoginModal('reply')" title="Répondre">
                <i class="far fa-comment"></i>
            </button>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['user_id'])): ?>
        <div class="reply-form" id="reply-form-<?php echo $comment['id']; ?>" style="display: none;">
            <div class="comment-form reply-form-inner">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)); ?>
                </div>
                <form method="POST" class="comment-form-content" onsubmit="submitReply(event, <?php echo $comment['id']; ?>)">
                    <input type="hidden" name="action" value="add_comment">
                    <input type="hidden" name="parent_id" value="<?php echo $comment['id']; ?>">
                    <input type="hidden" name="article_id" value="<?php echo $article ? $article['id'] : 0; ?>">
                    
                    <textarea 
                        class="comment-input" 
                        name="contenu" 
                        placeholder="Écrire une réponse..." 
                        rows="1"
                        id="reply-input-<?php echo $comment['id']; ?>"
                        oninput="autoResize(this)"
                    ></textarea>
                    
                    <div class="comment-form-footer">
                        <button type="button" class="cancel-comment" onclick="cancelReply(<?php echo $comment['id']; ?>)">Annuler</button>
                        <button type="submit" class="submit-comment">Répondre</button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($commentReplies)): ?>
        <div class="replies-container">
            <?php if (count($commentReplies) > 2): ?>
            <button class="view-replies-btn" onclick="toggleReplies(this, <?php echo $comment['id']; ?>)">
                <i class="fas fa-chevron-down"></i>
                <span>Voir <?php echo count($commentReplies); ?> réponses</span>
            </button>
            
            <div class="replies-list" id="replies-<?php echo $comment['id']; ?>" style="display: none;">
                <?php foreach ($commentReplies as $reply): ?>
                    <div class="reply-item">
                        <?php displayComment($reply, [], $article, $categorie, $level + 1); ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
                <?php foreach ($commentReplies as $reply): ?>
                    <div class="reply-item">
                        <?php displayComment($reply, [], $article, $categorie, $level + 1); ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php
}

// Fonction pour obtenir l'icône du type de rédacteur
function getRedacteurIcon($type_redacteur) {
    switch ($type_redacteur) {
        case 'certifie':
            return '<span class="certified-icon-rounded"><i class="fas fa-check-circle"></i></span>';
        case 'expert':
            return '<i class="fas fa-user-graduate"></i>';
        case 'simple':
            return '<i class="fas fa-user-edit"></i>';
        default:
            return '<i class="fas fa-user"></i>';
    }
}

// Fonction pour obtenir la couleur du badge du type de rédacteur
function getRedacteurBadgeColor($type_redacteur) {
    switch ($type_redacteur) {
        case 'certifie':
            return 'hsla(0, 13%, 94%, 1.00)';
        case 'expert':
            return '#FF9800';
        case 'simple':
            return '#4CAF50';
        default:
            return '#9E9E9E';
    }
}

// Fonction pour obtenir le texte du type de rédacteur
function getRedacteurTypeText($type_redacteur) {
    switch ($type_redacteur) {
        case 'certifie':
            return '';
        case 'expert':
            return 'Expert';
        case 'simple':
            return 'Rédacteur';
        default:
            return 'Utilisateur';
    }
}

?>

<!doctype html>
<html lang="fr">
  <head>
    <!-- Global site tag (gtag.js) - Google Analytics -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-S9LJ2MPT2J"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());

      gtag('config', 'G-S9LJ2MPT2J');
    </script>

    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="manifest" href="/ghostroar.webmanifest"> 
    <meta name="dc.title" content="<?php echo $article ? htmlspecialchars($article['titre']) : htmlspecialchars($categorie['nom']); ?> | Ghostroar"/>
    <meta http-equiv="Content-Language" content="fr-FR">
    <meta name="author" content="Ghostroar Digital">
    <meta name="keywords" content="<?php echo htmlspecialchars($categorie['nom']); ?>, articles, blog, actualités, Ghostroar, <?php echo $article ? htmlspecialchars($article['titre']) : ''; ?>"/>
    <meta name="dc.description" content="<?php echo $article ? htmlspecialchars(substr(strip_tags($article['description']), 0, 160)) : htmlspecialchars($categorie['description']); ?>"/>
    <meta name="dc.relation" content="https://www.ghostroar.com/categorie_detail.php?categorie=<?php echo $categorie_id; ?>"/>
    <meta name="dc.source" content="https://www.ghostroar.com/"/>
    <meta name="dc.language" content="fr_FR"/>
    <meta name="description" content="<?php echo $article ? htmlspecialchars(substr(strip_tags($article['description']), 0, 160)) : htmlspecialchars($categorie['description']); ?>"/>
    <meta name="robots" content="index, follow"/>
    <meta name="googlebot" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1"/>
    <meta name="bingbot" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1"/>
    <link rel="canonical" href="https://www.ghostroar.com/categorie_detail.php?categorie=<?php echo $categorie_id; ?>&article=<?php echo $article_id; ?>"/>
    <meta property="og:url" content="https://www.ghostroar.com/categorie_detail.php?categorie=<?php echo $categorie_id; ?>&article=<?php echo $article_id; ?>"/>
    <meta property="og:site_name" content="Ghostroar Digital"/>
    <meta property="og:locale" content="fr_FR"/>
    <meta property="og:type" content="article"/>
    <meta property="og:title" content="<?php echo $article ? htmlspecialchars($article['titre']) : htmlspecialchars($categorie['nom']); ?> | Ghostroar"/>
    <meta property="og:description" content="<?php echo $article ? htmlspecialchars(substr(strip_tags($article['description']), 0, 160)) : htmlspecialchars($categorie['description']); ?>"/>
    <?php if ($article && !empty($article['image_principal'])):  ?>
    <meta property="og:image" content="https://ghostroar.com/<?php echo htmlspecialchars($article['image_principal']); ?>"/>
    <meta property="og:image:secure_url" content="https://ghostroar.com/<?php echo htmlspecialchars($article['image_principal']); ?>"/>
    <?php else: ?>
    <meta property="og:image" content="https://ghostroar.com/assets/images/logo/app.png"/>
    <meta property="og:image:secure_url" content="https://ghostroar.com/assets/images/logo/app.png"/>
    <?php endif; ?>
    <meta property="og:image:width" content="1200"/>
    <meta property="og:image:height" content="630"/>
    <meta name="twitter:card" content="summary_large_image"/>
    <meta name="twitter:title" content="<?php echo $article ? htmlspecialchars($article['titre']) : htmlspecialchars($categorie['nom']); ?> | Ghostroar"/>
    <meta name="twitter:description" content="<?php echo $article ? htmlspecialchars(substr(strip_tags($article['description']), 0, 160)) : htmlspecialchars($categorie['description']); ?>"/>
    <?php if ($article && !empty($article['image_principal'])): ?>
    <meta name="twitter:image" content="https://ghostroar.com/<?php echo htmlspecialchars($article['image_principal']); ?>"/>
    <?php else: ?>
    <meta name="twitter:image" content="https://ghostroar.com/assets/images/logo/app.png"/>
    <?php endif; ?>

    <!---google fonts hear-->
    <link href="https://fonts.googleapis.com/css?family=Roboto&display=swap" rel="stylesheet">
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <!--font awesome css-->
    <link rel="stylesheet" href="assets/css/all.min.css">
    <!--animate css hear-->
    <link rel="stylesheet" href="assets/css/animate.css">
    <!-- light_case css -->
    <link rel="stylesheet" href="assets/css/lightcase.css">
    <!--swiper css-->
    <link rel="stylesheet" href="assets/css/swiper.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@8/swiper-bundle.min.css">
    <!-- shortcut image png is loaded -->
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    <!-- style CSS is loaded -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Styles CSS pour l'interface Facebook/YouTube -->
    <style>
        :root {
            --primary-color: #0ea603;
            --secondary-color: #0cc20e;
            --facebook-blue: #1877f2;
            --facebook-hover: #166fe5;
            --youtube-red: #ff0000;
            --text-primary: #050505;
            --text-secondary: #65676b;
            --text-tertiary: #8a8d91;
            --background-primary: #f0f2f5;
            --background-secondary: #ffffff;
            --border-color: #dddfe2;
            --hover-color: #f2f2f2;
            --heart-color: #e74c3c;
            --comment-color: #1877f2;
            --share-color: #45bd62;
            --comment-bg: #f0f2f5;
        }
        
        /* Reset et styles de base */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Century Gothic;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
            background-color: var(--background-primary);
            color: var(--text-primary);
            line-height: 1.34;
            padding-top: 80px;
        }
        
        .custom-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)) !important;
            box-shadow: 0 2px 12px rgba(14, 166, 3, 0.2);
            position: absolute;
            top: 0;
            height: 95px;
            left: 0;
            right: 0;
            z-index: 1000;
            padding: 10px 0;
        }
        
        .header-content-spacing {
            margin-top: 20px;
        }
        
        .container-fluid {
            max-width: 1400px;
            margin: 0 auto;
            padding: 100px 20px;
        }
        
        .main-layout {
            display: grid;
            grid-template-columns: 360px 1fr 360px;
            gap: 20px;
            padding: 20px 0;
            min-height: calc(100vh - 160px);
        }
        
        @media (max-width: 1200px) {
            .main-layout {
                grid-template-columns: 280px 1fr 280px;
            }
        }
        
        @media (max-width: 992px) {
            .main-layout {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .left-sidebar, .right-sidebar {
                display: block !important;
                position: static !important;
                margin-top: 20px;
            }
            
            .main-content {
                width: 100%;
            }
            
            .sidebar-card {
                margin-bottom: 20px;
            }
        }
        
        @media (max-width: 768px) {
            .main-layout {
                padding: 12px 0;
            }
            
            .container-fluid {
                padding: 0 8px;
            }
        }
        
        .left-sidebar {
            position: sticky;
            top: 100px;
            height: fit-content;
        }
        
        .sidebar-card {
            background: var(--background-secondary);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        .category-info-card {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid var(--border-color);
        }
        
        .category-icon-large {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            color: white;
            font-size: 32px;
        }
        
        .category-name-large {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--text-primary);
        }
        
        .category-description-small {
            font-size: 14px;
            color: var(--text-secondary);
            line-height: 1.4;
            margin-bottom: 15px;
        }
        
        .category-stats {
            display: flex;
            justify-content: center;
            gap: 20px;
            font-size: 12px;
            color: var(--text-tertiary);
            background: var(--hover-color);
            padding: 10px;
            border-radius: 10px;
            margin-top: 10px;
        }
        
        .stat-item {
            text-align: center;
            flex: 1;
            padding: 8px;
            border-radius: 6px;
            background: var(--background-secondary);
            transition: all 0.3s ease;
        }
        
        .stat-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .stat-number {
            display: block;
            font-size: 18px;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 4px;
        }
        
        .stat-label {
            font-size: 11px;
            color: var(--text-tertiary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .main-content {
            min-width: 0;
        }
        
        .article-card {
            background: var(--background-secondary);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            margin-top: 10px;
        }
        
        .media-container {
            position: relative;
            background: #000;
            width: 100%;
            padding-top: 56.25%;
            overflow: hidden;
        }
        
        .media-container .swiper {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }
        
        .media-slide {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .media-image {
            width: 100%;
            height: 100%;
            object-fit: contain;
            background: #000;
        }
        
        .media-video {
            width: 100%;
            height: 100%;
            object-fit: contain;
            background: #000;
        }
        
        .no-media {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            text-align: center;
            padding: 20px;
        }
        
        .article-header {
            padding: 16px;
            border-bottom: 1px solid var(--border-color);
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
            font-size: 20px;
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
        
        .article-stat {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        .article-stat i {
            font-size: 14px;
        }
        
        .author-info {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            border-bottom: 1px solid var(--border-color);
            background: var(--hover-color);
        }
        
        .author-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 16px;
        }
        
        .author-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
        }
        
        .author-details {
            flex: 1;
        }
        
        .author-name {
            font-weight: 600;
            font-size: 15px;
            color: var(--text-primary);
            margin-bottom: 4px;
        }
        
        .publish-time {
            font-size: 13px;
            color: var(--text-secondary);
        }
        
        /* Styles pour le type de rédacteur */
        .author-type {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 8px;
            vertical-align: middle;
            color: white;
        }
        
        .author-bio {
            font-size: 13px;
            color: var(--text-secondary);
            margin-top: 4px;
            line-height: 1.4;
            font-style: italic;
            padding-left: 8px;
            border-left: 2px solid var(--border-color);
        }
        
        /* Styles pour la pagination du contenu */
        .content-container {
            padding: 16px;
            position: relative;
            min-height: 300px;
        }

        .content-part {
            display: none;
            opacity: 0;
            transform: translateY(10px);
            transition: opacity 0.5s ease, transform 0.5s ease;
        }

        .content-part.active {
            display: block;
            opacity: 1;
            transform: translateY(0);
        }

        .content-navigation {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 16px;
            border-top: 1px solid var(--border-color);
            background: var(--background-secondary);
        }

        .content-nav-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .content-nav-btn:hover {
            opacity: 0.9;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(14, 166, 3, 0.2);
        }

        .content-nav-btn:disabled {
            background: var(--text-tertiary);
            cursor: not-allowed;
            opacity: 0.6;
            transform: none;
            box-shadow: none;
        }

        .content-nav-btn:disabled:hover {
            opacity: 0.6;
            transform: none;
        }

        .content-progress {
            font-size: 14px;
            color: var(--text-secondary);
            font-weight: 600;
            background: var(--hover-color);
            padding: 8px 16px;
            border-radius: 20px;
        }

        .content-part-indicators {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 16px;
            flex-wrap: wrap;
        }

        .content-part-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: var(--border-color);
            cursor: pointer;
            transition: all 0.2s;
        }

        .content-part-indicator.active {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            transform: scale(1.2);
        }

        .content-part-indicator:hover {
            background: var(--text-secondary);
        }
        
        .article-description {
            background: #f0f9ff;
            border-left: 3px solid var(--facebook-blue);
            padding: 12px 16px;
            margin-bottom: 20px;
            border-radius: 0 4px 4px 0;
        }
        
        .article-description h4 {
            color: var(--facebook-blue);
            font-size: 14px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        /* Actions bar - Style TikTok/Facebook/WhatsApp */
        .actions-bar {
            padding: 0;
            background: var(--background-secondary);
            border-top: 1px solid var(--border-color);
            border-bottom: 1px solid var(--border-color);
        }
        
        .actions-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            height: 60px;
            padding: 0 16px;
        }
        .actions-container
        
        .action-btn {
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: center;
            gap: 6px;
            background: none;
            border: none;
            color: var(--text-secondary);
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            position: relative;
            padding: 8px 12px;
            border-radius: 8px;
            min-width: 80px;
        }
        
        .action-btn:hover {
            background: rgba(14, 166, 3, 0.1);
            color: var(--primary-color);
            transform: translateY(-1px);
        }
        
        .action-btn.active {
            color: var(--heart-color);
        }
        
        .action-btn .action-icon {
            font-size: 20px;
            transition: all 0.3s ease;
            position: relative;
            color: #45bd62;
        }
        
        .action-btn:hover .action-icon {
            transform: scale(1.1);
        }
        
        .action-btn.active .action-icon {
            animation: heartBeat 0.8s ease;
            color: var(--heart-color);
        }
        
        .action-btn .action-count {
            font-size: 13px;
            font-weight: 700;
            color: var(--text-primary);
            background: rgba(14, 166, 3, 0.1);
            border-radius: 12px;
            padding: 2px 8px;
            min-width: 24px;
            height: 24px;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }
        
        .action-btn:hover .action-count {
            background: rgba(14, 166, 3, 0.2);
        }
        
        .action-btn.active .action-count {
            color: var(--heart-color);
            background: rgba(231, 76, 60, 0.1);
        }
        
        /* Effet de pulsation pour le cœur */
        @keyframes heartBeat {
            0% { transform: scale(1); }
            25% { transform: scale(1.3); }
            50% { transform: scale(1); }
            75% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }
        
        /* Effet de particules pour le like */
        .heart-particle {
            position: absolute;
            width: 8px;
            height: 8px;
            background: var(--heart-color);
            border-radius: 50%;
            pointer-events: none;
            opacity: 0;
        }
        
        @keyframes particleFly {
            0% {
                opacity: 1;
                transform: translate(0, 0) scale(1);
            }
            100% {
                opacity: 0;
                transform: translate(var(--tx), var(--ty)) scale(0);
            }
        }
        
        @media (max-width: 768px) {
            .actions-container {
                height: 70px;
                padding: 0 8px;
            }
            
            .action-btn {
                min-width: 70px;
                padding: 6px;
                gap: 4px;
            }
            
            .action-btn .action-icon {
                font-size: 18px;
            }
            
            .action-btn .action-count {
                font-size: 12px;
                padding: 1px 6px;
                min-width: 20px;
                height: 20px;
            }
        }
        
        @media (max-width: 576px) {
            .actions-container {
                height: 65px;
            }
            
            .action-btn {
                min-width: 65px;
                padding: 4px;
                gap: 3px;
                font-size: 12px;
            }
            
            .action-btn .action-icon {
                font-size: 16px;
            }
            
            .action-btn .action-count {
                font-size: 11px;
                padding: 1px 4px;
                min-width: 18px;
                height: 18px;
            }
        }
        
        @media (max-width: 480px) {
            .actions-container {
                height: 60px;
            }
            
            .action-btn {
                min-width: 60px;
                font-size: 11px;
                padding: 3px;
                gap: 2px;
            }
            
            .action-btn .action-icon {
                font-size: 14px;
            }
            
            .action-btn .action-count {
                font-size: 10px;
                padding: 1px 3px;
                min-width: 16px;
                height: 16px;
            }
        }
        
        .comments-section {
            padding: 16px;
        }
        
        .comments-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .comments-title {
            font-size: 17px;
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .comments-count {
            background: #0ea603;
            color: #f0f9ff;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
        }
        .comment-actions .fa-thumbs-up:before{
            color: #1da1f2;
        }
        
        .comment-form-container {
            display: flex;
            gap: 12px;
            padding: 16px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .user-avatar-small {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 14px;
            flex-shrink: 0;
        }
        
        .comment-form {
            flex: 1;
        }
        
        .comment-input-container {
            position: relative;
        }
        
        .comment-input {
            width: 100%;
            min-height: 40px;
            max-height: 200px;
            padding: 8px 12px;
            border: 1px solid var(--border-color);
            border-radius: 20px;
            background: var(--comment-bg);
            font-size: 15px;
            color: var(--text-primary);
            resize: none;
            outline: none;
            transition: all 0.2s;
            cursor: pointer;
        }
        
        .comment-input:focus {
            background: var(--background-secondary);
            border-color: var(--facebook-blue);
            cursor: text;
        }
        
        .comment-input::placeholder {
            color: var(--text-tertiary);
        }
        
        .comment-form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-top: 8px;
            display: none;
        }
        
        .comment-form-actions.active {
            display: flex;
        }
        
        .cancel-comment-btn {
            padding: 6px 16px;
            background: none;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            color: var(--text-secondary);
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        
        .submit-comment-btn {
            padding: 6px 20px;
            background: var(--facebook-blue);
            border: none;
            border-radius: 6px;
            color: white;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        
        .submit-comment-btn:hover {
            background: var(--facebook-hover);
        }
        
        .comments-list {
            padding-top: 16px;
        }
        
        .comment-item {
            padding: 12px 0;
            border-bottom: 1px solid var(--border-color);
        }
        
        .comment-item:last-child {
            border-bottom: none;
        }
        
        .comment-header {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin-bottom: 8px;
        }
        
        .comment-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 14px;
            flex-shrink: 0;
        }
        
        .comment-info {
            flex: 1;
        }
        
        .comment-author {
            font-weight: 600;
            font-size: 13px;
            color: var(--text-primary);
            margin-bottom: 2px;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        .verified-badge {
            color: var(--primary-color);
            font-size: 12px;
        }
        
        .pending-badge {
            background: #ffc107;
            color: #000;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 600;
            margin-left: 4px;
        }
        
        .comment-time {
            font-size: 12px;
            color: var(--text-tertiary);
        }
        
        .comment-content {
            font-size: 15px;
            line-height: 1.4;
            color: var(--text-primary);
            margin-bottom: 8px;
            padding-left: 40px;
        }
        
        .comment-actions {
            display: flex;
            align-items: center;
            gap: 16px;
            padding-left: 40px;
        }
        
        .comment-action {
            display: flex;
            align-items: center;
            gap: 4px;
            background: none;
            border: none;
            color: var(--text-secondary);
            font-size: 12px;
            cursor: pointer;
            padding: 2px 6px;
            border-radius: 2px;
        }
        .comment-action  .fa-thumbs-down:before{
            color: #000;
        }
        .comment-action  .fa-comment:before{
            color: green;
        }
        
        .comment-action:hover {
            background: var(--hover-color);
        }
        
        .comment-action.like.active {
            color: var(--heart-color);
        }
        
        .comment-action.dislike.active {
            color: var(--dislike-color);
        }
        
        .comment-action.disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .comment-action.disabled:hover {
            background: none;
            color: var(--text-secondary);
        }
        
        .reply-form {
            margin-top: 8px;
            margin-left: 40px;
        }
        
        .reply-form-inner {
            display: flex;
            gap: 8px;
            align-items: flex-start;
        }
        
        .reply-form .user-avatar {
            width: 24px;
            height: 24px;
            font-size: 12px;
        }
        
        .reply-form .comment-input {
            min-height: 32px;
            font-size: 14px;
        }
        
        .reply-form .comment-form-footer {
            margin-top: 4px;
        }
        
        .replies-container {
            margin-left: 40px;
            margin-top: 8px;
        }
        
        .view-replies-btn {
            background: none;
            border: none;
            color: var(--facebook-blue);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            padding: 4px 0;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        .view-replies-btn:hover {
            text-decoration: underline;
        }
        
        .replies-list {
            margin-top: 8px;
        }
        
        .reply-item {
            margin-bottom: 8px;
        }
        
        .right-sidebar {
            position: sticky;
            top: 100px;
            height: fit-content;
        }
        
        .sidebar-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 16px;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .search-container {
            background: var(--background-secondary);
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 16px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
        }
        
        .search-box {
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .search-input {
            width: 100%;
            padding: 10px 16px 10px 40px;
            border: 1px solid var(--border-color);
            border-radius: 20px;
            background: var(--comment-bg);
            font-size: 14px;
            color: var(--text-primary);
            outline: none;
            transition: all 0.2s;
        }
        
        .search-input:focus {
            background: var(--background-secondary);
            border-color: var(--primary-color);
        }
        
        .search-icon {
            position: absolute;
            left: 12px;
            color: var(--text-tertiary);
            font-size: 16px;
        }
        
        .search-results {
            margin-top: 12px;
            max-height: 400px;
            overflow-y: auto;
            display: none;
        }
        
        .search-results.active {
            display: block;
        }
        
        .search-result-item {
            display: flex;
            gap: 12px;
            padding: 12px;
            margin-bottom: 8px;
            background: var(--background-secondary);
            border-radius: 8px;
            text-decoration: none;
            color: inherit;
            transition: all 0.2s;
            border: 1px solid var(--border-color);
        }
        
        .search-result-item:hover {
            background: var(--hover-color);
            border-color: var(--primary-color);
            text-decoration: none;
            color: inherit;
        }
        
        .search-result-thumbnail {
            width: 80px;
            height: 60px;
            border-radius: 4px;
            overflow: hidden;
            flex-shrink: 0;
        }
        
        .search-result-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .search-result-thumbnail .no-thumb {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        
        .search-result-info {
            flex: 1;
            min-width: 0;
        }
        
        .search-result-title {
            font-size: 14px;
            font-weight: 600;
            line-height: 1.4;
            color: var(--text-primary);
            margin-bottom: 4px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .search-result-meta {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 11px;
            color: var(--text-tertiary);
        }
        
        .no-results {
            text-align: center;
            padding: 20px;
            color: var(--text-secondary);
        }
        
        .pagination-container {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-top: 16px;
            padding: 12px;
            background: var(--background-secondary);
            border-radius: 8px;
        }
        
        .pagination-btn {
            padding: 8px 16px;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .pagination-btn:hover {
            background: var(--secondary-color);
            text-decoration: none;
            color: white;
        }
        
        .pagination-btn:disabled {
            background: var(--text-tertiary);
            cursor: not-allowed;
            opacity: 0.6;
        }
        
        .page-info {
            font-size: 14px;
            color: var(--text-secondary);
            margin: 0 12px;
        }
        
        .recent-badge {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            margin-left: 8px;
        }
        
        .article-sidebar-item {
            display: flex;
            gap: 12px;
            padding: 12px;
            margin-bottom: 8px;
            background: var(--background-secondary);
            border-radius: 8px;
            text-decoration: none;
            color: inherit;
            transition: all 0.2s;
            border: 1px solid transparent;
        }
        
        .article-sidebar-item:hover {
            background: var(--hover-color);
            border-color: var(--border-color);
            text-decoration: none;
            color: inherit;
        }
        
        .article-sidebar-item.active {
            background: var(--hover-color);
            border-color: var(--facebook-blue);
        }
        
        .article-thumbnail {
            width: 120px;
            height: 68px;
            border-radius: 4px;
            overflow: hidden;
            flex-shrink: 0;
            position: relative;
        }
        
        .article-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        
        .article-sidebar-item:hover .article-thumbnail img {
            transform: scale(1.05);
        }
        
        .article-thumbnail .no-thumb {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        
        .article-info-small {
            flex: 1;
            min-width: 0;
        }
        
        .article-title-small {
            font-size: 14px;
            font-weight: 600;
            line-height: 1.4;
            margin-bottom: 4px;
            color: var(--text-primary);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .article-description-small {
            font-size: 12px;
            /* color: var(--text-tertiary); */
            color: #0077b5;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            margin-bottom: 4px;
        }
        
        .article-meta-small {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 11px;
            color: green;
        }
        .article-meta-small .fa-heart{
            color: #ff0000
        }
        .article-meta-small .fa-comment:before{
            color: cornflowerblue;
        }
        
        .category-sidebar-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            margin-bottom: 8px;
            background: var(--background-secondary);
            border-radius: 8px;
            text-decoration: none;
            color: inherit;
            transition: all 0.2s;
        }
        
        .category-sidebar-item:hover {
            background: var(--hover-color);
            text-decoration: none;
            color: inherit;
        }
        
        .category-icon-small {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
            flex-shrink: 0;
            overflow: hidden;
            position: relative;
        }
        
        .category-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
        }
        
        .category-info-small {
            flex: 1;
        }
        
        .category-name-small {
            font-size: 14px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 2px;
        }
        
        .category-count {
            font-size: 12px;
            color: var(--text-tertiary);
        }
        
        .login-modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 10001;
            padding: 20px;
        }
        
        .login-modal-overlay.active {
            display: flex;
        }
        
        .login-modal {
            background: var(--background-secondary);
            border-radius: 8px;
            width: 100%;
            max-width: 400px;
            max-height: 90vh;
            overflow: hidden;
            animation: modalFadeIn 0.3s ease;
        }
        
        .login-modal-header {
            padding: 16px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        }
        
        .login-modal-title {
            font-size: 20px;
            font-weight: 700;
            color: white;
        }
        
        .login-modal-close {
            background: none;
            border: none;
            font-size: 24px;
            color: white;
            cursor: pointer;
            padding: 0;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }
        
        .login-modal-close:hover {
            background: rgba(255,255,255,0.1);
        }
        
        .login-modal-content {
            padding: 24px;
        }
        
        .login-modal-message {
            text-align: center;
            margin-bottom: 20px;
            color: var(--text-secondary);
            font-size: 15px;
            line-height: 1.5;
        }
        
        .login-buttons {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .login-button {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 12px;
            border: none;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            color: white;
        }
        
        .login-button.login {
            background: var(--facebook-blue);
        }
        
        .login-button.login:hover {
            background: var(--facebook-hover);
        }
        
        .login-button.register {
            background: var(--primary-color);
        }
        
        .login-button.register:hover {
            background: var(--secondary-color);
        }
        
        .login-button i {
            font-size: 18px;
        }
        
        .share-modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            padding: 20px;
        }
        
        .share-modal-overlay.active {
            display: flex;
        }
        
        .share-modal {
            background: var(--background-secondary);
            border-radius: 8px;
            width: 100%;
            max-width: 500px;
            max-height: 90vh;
            overflow: hidden;
            animation: modalFadeIn 0.3s ease;
        }
        
        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .share-modal-header {
            padding: 16px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .share-modal-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-primary);
        }
        
        .share-modal-close {
            background: none;
            border: none;
            font-size: 24px;
            color: var(--text-secondary);
            cursor: pointer;
            padding: 0;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }
        
        .share-modal-close:hover {
            background: var(--hover-color);
        }
        
        .share-options-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            padding: 20px;
        }
        
        @media (max-width: 576px) {
            .share-options-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        .share-option {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            padding: 16px;
            background: none;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .share-option:hover {
            background: var(--hover-color);
            border-color: var(--text-secondary);
        }
        
        .share-icon {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }
        
        .facebook-icon { background: #1877f2; }
        .twitter-icon { background: #1da1f2; }
        .whatsapp-icon { background: #25d366; }
        .linkedin-icon { background: #0077b5; }
        .copy-icon { background: var(--primary-color); }
        .email-icon { background: #ea4335; }
        
        .share-option-name {
            font-size: 14px;
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .alert-message {
            position: fixed;
            top: 120px;
            right: 20px;
            background: var(--background-secondary);
            border-left: 4px solid var(--primary-color);
            padding: 16px;
            border-radius: 4px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.1);
            z-index: 1000;
            animation: slideIn 0.3s ease;
            max-width: 300px;
        }
        
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        .mobile-nav {
            display: none;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-bottom: 1px solid var(--border-color);
            padding: 12px 16px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
        }
        
        .mobile-nav-title {
            font-size: 18px;
            font-weight: 700;
            color: white;
            text-align: center;
        }
        
        .mobile-nav-back {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: white;
            font-size: 20px;
            cursor: pointer;
        }
        
        @media (max-width: 768px) {
            body {
                padding-top: 60px;
            }
            
            .container-fluid {
                padding: 0 8px;
            }
            
            .main-layout {
                padding: 12px 0;
            }
            
            .mobile-nav {
                display: block;
            }
            
            .article-title {
                font-size: 18px;
            }
            
            .media-container {
                padding-top: 56.25%;
            }
            
            .article-content {
                font-size: 14px;
            }
            
            .comment-form-container {
                padding: 12px;
            }
            
            .comments-section {
                padding: 12px;
            }
            
            .alert-message {
                top: 80px;
            }
            
            .login-modal {
                max-width: 90%;
            }
            
            .article-thumbnail {
                width: 100px;
                height: 56px;
            }
            
            .article-title-small {
                font-size: 13px;
            }
            
            .article-description-small {
                font-size: 11px;
            }
            
            .search-result-thumbnail {
                width: 60px;
                height: 45px;
            }
            
            .search-result-title {
                font-size: 12px;
            }
            
            .pagination-btn {
                padding: 6px 12px;
                font-size: 12px;
            }
        }
        
        @media (max-width: 576px) {
            .category-stats {
                flex-direction: column;
                gap: 8px;
            }
            
            .article-meta {
                flex-wrap: wrap;
                gap: 8px;
            }
            
            .comment-content {
                padding-left: 0;
            }
            
            .comment-actions {
                padding-left: 0;
            }
            
            .replies-container {
                margin-left: 0;
            }
            
            .reply-form {
                margin-left: 0;
            }
            
            .login-buttons {
                gap: 8px;
            }
            
            .login-button {
                padding: 10px;
                font-size: 14px;
            }
            
            .article-sidebar-item {
                flex-direction: column;
                gap: 8px;
            }
            
            .article-thumbnail {
                width: 100%;
                height: 120px;
            }
            
            .article-info-small {
                width: 100%;
            }
            
            .search-box {
                flex-direction: column;
                gap: 8px;
            }
            
            .search-input {
                padding-left: 16px;
            }
            
            .search-icon {
                position: relative;
                left: 0;
                align-self: flex-start;
            }
            
            .pagination-container {
                flex-direction: column;
                gap: 12px;
            }
            
            .page-info {
                margin: 0;
            }
        }
        
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid var(--border-color);
            border-top-color: var(--facebook-blue);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .view-counter {
            transition: color 0.3s ease;
        }
        
        .view-counter.updating {
            color: var(--primary-color);
            animation: pulse 0.5s ease;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        .search-loading {
            text-align: center;
            padding: 20px;
        }
        
        .search-loading .loading-spinner {
            margin: 0 auto;
            display: block;
        }
        
        .view-more-btn {
            display: block;
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-align: center;
            margin-top: 16px;
        }
        
        .view-more-btn:hover {
            opacity: 0.9;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(14, 166, 3, 0.2);
        }
        
        .view-more-btn:active {
            transform: translateY(0);
        }
        
        .time-ago {
            font-style: italic;
        }

        .certified-icon-rounded {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 18px;
            height: 18px;
            background: linear-gradient(135deg, #177ef5ff, #0559d6ff);
            color: white;
            border-radius: 50%;
            font-size: 10px;
            margin-left: -18px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
    </style>

    <title><?php echo $article ? htmlspecialchars($article['titre']) : htmlspecialchars($categorie['nom']); ?> | Ghostroar</title>
    <meta name="google-site-verification" content="CmeFnTO5ScUF8xPDNfstg8Ofj-0GPRs5je3p5MM-yIY" />
  </head>
  <body data-spy="scroll" class="p-0 style-1 overflow-auto">
    <style>
        @keyframes blink {
            0% {opacity:1;}
            50% {opacity: 0;}
        }
        .blink{animation: blink 5s infinite;}
        
        @keyframes blink2 {
            0% {opacity:1;}
            50% {opacity: 0;}
        }
        .blink2{animation: blink 1s infinite;}
    </style>

    <!-- preloader start here -->
    <div class="preloader">
        <div class="preloader-inner">
            <div class="preloader-icon">
                <span></span>
                <span></span>
            </div>
        </div>
    </div>
    <!-- preloader ending here -->
    
    <!-- cookies start -->
    <script>
        /*
        * The JS file - shows a cookie pop up on the website in 1 sec. And then write a cookie about visiting the website.
        */
        "use strict";

        var btz_cookie_popup_html = `
        <div id="btz-cookie-popup">
          <div class="btz-cookie-popup__c-p-card btz-cookie-popup__card">
            <div class="btz-cookie-popup__c-p-close btz-cookie-popup--close"></div>
            <div class="btz-cookie-popup__content">
              <img class="img-fluid" src="assets/images/logo/app.png" width="50" alt="Ghostroar">
              <h3>Nous utilisons des Cookies</h3>
              <p>Pour vous assurer toujours une meilleure expérience sur notre plateforme.</p>
              <button class="btz-cookie-popup__c-p-button">Okay</button>
            </div>
          </div>
        </div>
        `;

        var btz_cookie_popup_css = document.createElement("style");
        btz_cookie_popup_css.type = "text/css";
        btz_cookie_popup_css.innerHTML = `
        #btz-cookie-popup *, #btz-cookie-popup *:after, #btz-cookie-popup *:before {
          box-sizing: inherit !important;
        }

        #btz-cookie-popup {
          position: fixed !important;
          bottom: 10vh !important;
          left: 1px !important;
          z-index: 9999 !important;
          font-family: "Open Sans", HelveticaNeue, "Helvetica Neue", Helvetica, Arial, sans-serif !important;
          
        }

        #btz-cookie-popup .btz-cookie-popup__card {
          background: rgba(14,166,3,0.9) !important;
          border-radius:20px;

         -webkit-box-shadow: 10px 10px 15px -8px rgba(0,0,0,0.75);
        -moz-box-shadow: 10px 10px 15px -8px rgba(0,0,0,0.75);
        box-shadow: 10px 10px 15px -8px rgba(0,0,0,0.75);

          display: flex !important;
          flex-wrap: wrap !important;
          height: 175px !important;
          max-width: 100% !important;
          position: relative !important;
          width: 300px !important;
          line-height: 1.5 !important;
        }

        #btz-cookie-popup .btz-cookie-popup--closed {
          -webkit-animation: btz-cookie-popup--close 0.4s ease-in-out forwards !important;
                  animation: btz-cookie-popup--close 0.4s ease-in-out forwards !important;
        }

        #btz-cookie-popup .btz-cookie-popup--opened {
          -webkit-animation: btz-cookie-popup--open 0.4s ease-in-out forwards !important;
                  animation: btz-cookie-popup--open 0.4s ease-in-out forwards !important;
        }

        #btz-cookie-popup .btz-cookie-popup__content {
          padding: 15px 15px !important;
          text-align: center !important;
        }

        #btz-cookie-popup .btz-cookie-popup__content--text-bold {
          font-weight: 600 !important;
        }

        #btz-cookie-popup h3 {
          font-family: "Open Sans", HelveticaNeue, "Helvetica Neue", Helvetica, Arial, sans-serif !important;
          color: #fff !important;
          font-size: 18px !important;
          font-weight: 600 !important;
          margin: 0 0 0.5px !important;
        }

        #btz-cookie-popup p {
          font-family: "Open Sans","Century gothic", HelveticaNeue, "Helvetica Neue", Helvetica, Arial, sans-serif !important;
          font-size: 14px !important;
          color: #fff !important;
          margin: 10px 0 !important;
        }

        #btz-cookie-popup a {
          font-family: "Open Sans", HelveticaNeue, "Helvetica Neue/", Helvetica, Arial, sans-serif !important;
          font-size: 14px !important;
          color: #fff !important;
          text-decoration: underline !important;
        }

        #btz-cookie-popup button {
          font-family: "Open Sans", HelveticaNeue, "Helvetica Neue", Helvetica, Arial, sans-serif !important;
          background-image: linear-gradient(to bottom right, #ffffff, #ffffff) !important; border-radius: 12px;
          border: 2px solid #0ea603 !important;
          box-shadow: 0 5px 10px rgba(14,166,3, 0.7);
          color: #000 !important;
          cursor: pointer !important;
          font-size: 14px !important;
          height: 3em !important;
          line-height: 3em !important;
          padding: 0 3em !important;
          transition: box-shadow 0.3s ease !important;
          outline: none !important;
        }
        #btz-cookie-popup button:hover {
          box-shadow: 0 4px 5px 0 rgba(0, 0, 0, 0.14), 0 1px 10px 0 rgba(0, 0, 0, 0.12), 0 2px 4px -1px rgba(0, 0, 0, 0.3) !important;
        }

        #btz-cookie-popup .btz-cookie-popup--close:after {
          color: #fff !important;
          content: "X" !important;
          cursor: pointer !important;
          font-size: 14px !important;
          font-weight: 600 !important;
          position: absolute !important;
          right: 0.8em !important;
          top: 0.5em !important;
          -webkit-transform: scaleX(1.25) !important;
                  transform: scaleX(1.25) !important;
          transition: color 0.3s ease !important;
          -webkit-user-select: none !important;
             -moz-user-select: none !important;
              -ms-user-select: none !important;
                  user-select: none !important;
        }
        #btz-cookie-popup .btz-cookie-popup--close:hover:after {
          color: #212121 !important;
        }

        @-webkit-keyframes btz-cookie-popup--close {
          0% {
            opacity: 1;
            -webkit-transform: scale(1);
                    transform: scale(1);
          }
          20% {
            -webkit-transform: scale(0.9, 1.1);
                    transform: scale(0.9, 1.1);
          }
          100% {
            opacity: 0;
            -webkit-transform: scale(0);
                    transform: scale(0);
          }
        }

        @keyframes btz-cookie-popup--close {
          0% {
            opacity: 1;
            -webkit-transform: scale(1);
                    transform: scale(1);
          }
          20% {
            -webkit-transform: scale(0.9, 1.1);
                    transform: scale(0.9, 1.1);
          }
          100% {
            opacity: 0;
            -webkit-transform: scale(0);
                    transform: scale(0);
          }
        }
        @-webkit-keyframes btz-cookie-popup--open {
          0% {
            opacity: 0;
            -webkit-transform: scale(0);
                    transform: scale(0);
          }
          80% {
            -webkit-transform: scale(0.9, 1.1);
                    transform: scale(0.9, 1.1);
          }
          100% {
            opacity: 1;
            -webkit-transform: scale(1);
                    transform: scale(1);
          }
        }
        @keyframes btz-cookie-popup__open {
          0% {
            opacity: 0;
            -webkit-transform: scale(0);
                    transform: scale(0);
          }
          80% {
            -webkit-transform: scale(0.9, 1.1);
                    transform: scale(0.9, 1.1);
          }
          100% {
            opacity: 1;
            -webkit-transform: scale(1);
                    transform: scale(1);
          }
        }
        `;

        function btzSetCookie(cname,cvalue,exdays) {
            var d = new Date();
            d.setTime(d.getTime() + (exdays*24*60*60*1000));
            var expires = "expires=" + d.toGMTString();
            document.cookie = cname + "=" + cvalue + ";" + expires + ";path=/";
        }

        function btzGetCookie(cname) {
            var name = cname + "=";
            var decodedCookie = decodeURIComponent(document.cookie);
            var ca = decodedCookie.split(';');
            for(var i = 0; i < ca.length; i++) {
                var c = ca[i];
                while (c.charAt(0) == ' ') {
                    c = c.substring(1);
                }
                if (c.indexOf(name) == 0) {
                    return c.substring(name.length, c.length);
                }
            }
            return "";
        }

        function btzCheckCookie() {
            var btz_cookie_popup_visited=btzGetCookie("cookie_pop_visited");
            if (btz_cookie_popup_visited != "") {
              console.log("Cookie popup visited: " + btz_cookie_popup_visited);
            } else {
              setTimeout(function () {
                
                var btz_cookie_popup_span = document.createElement('span');
                btz_cookie_popup_span.innerHTML = btz_cookie_popup_html;
                document.body.appendChild(btz_cookie_popup_span);
                document.body.appendChild(btz_cookie_popup_css);
                            
                var close = document.getElementsByClassName('btz-cookie-popup__c-p-close')[0];
                var card = document.getElementsByClassName('btz-cookie-popup__c-p-card')[0];
                var button = document.getElementsByClassName('btz-cookie-popup__c-p-button')[0];

                card.classList.add('btz-cookie-popup--opened');
                card.classList.remove('btz-cookie-popup--closed');

                card.addEventListener('click', function (e) {
                  if (e.target === close | e.target === button) {
                    card.classList.remove('btz-cookie-popup--opened');
                    card.classList.add('btz-cookie-popup--closed');
                    btzSetCookie("cookie_pop_visited", true, 365);
                  }
                });
              }, 1000);
            }
        };

        setTimeout(function () {
          btzCheckCookie();
        }, 1000); // 1 sec
    </script>
    <!-- cookies end -->
    
    <!-- Modal de connexion -->
    <div class="login-modal-overlay" id="login-modal">
        <div class="login-modal">
            <div class="login-modal-header">
                <div class="login-modal-title">Connexion requise</div>
                <button class="login-modal-close" onclick="closeLoginModal()">&times;</button>
            </div>
            
            <div class="login-modal-content">
                <div class="login-modal-message">
                    <p>Vous devez être connecté pour commenter cet article.</p>
                    <p>Connectez-vous ou créez un compte gratuitement.</p>
                </div>
                
                <div class="login-buttons">
                    <a href="login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="login-button login">
                        <i class="fas fa-sign-in-alt"></i>
                        <span>Se connecter</span>
                    </a>
                    
                    <a href="register.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="login-button register">
                        <i class="fas fa-user-plus"></i>
                        <span>Créer un compte</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Header personnalisé avec couleur verte -->
    <header class="custom-header">
        <?php include 'include/header.php'; ?>
    </header>

    <!-- Navigation mobile -->
    <div class="mobile-nav">
        <button class="mobile-nav-back" onclick="window.history.back()">
            <i class="fas fa-arrow-left"></i>
        </button>
        <div class="mobile-nav-title">
            <?php echo htmlspecialchars($categorie['nom']); ?>
        </div>
    </div>

    <div class="container-fluid">
        <?php if (isset($_SESSION['message'])): ?>
        <div class="alert-message" id="success-message">
            <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
        </div>
        <?php endif; ?>
        
        <div class="main-layout">
            <!-- Sidebar gauche -->
            <div class="left-sidebar">
                <div class="sidebar-card">
                    <div class="category-info-card">
                        <div class="category-icon-large" style="background: <?php echo $categorie['couleur']; ?>;">
                            <?php 
                            if (!empty($categorie['image_path'])): ?>
                                <img src="<?php echo htmlspecialchars($categorie['image_path']); ?>" 
                                     alt="<?php echo htmlspecialchars($categorie['nom']); ?>"
                                     style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                            <?php else: ?>
                                <?php 
                                $icon = 'fas fa-newspaper';
                                $nom = strtolower($categorie['nom']);
                                if (strpos($nom, 'technologie') !== false) $icon = 'fas fa-laptop-code';
                                elseif (strpos($nom, 'santé') !== false) $icon = 'fas fa-heartbeat';
                                elseif (strpos($nom, 'éducation') !== false) $icon = 'fas fa-graduation-cap';
                                elseif (strpos($nom, 'divertissement') !== false) $icon = 'fas fa-film';
                                elseif (strpos($nom, 'sport') !== false) $icon = 'fas fa-running';
                                ?>
                                <i class="<?php echo $icon; ?>"></i>
                            <?php endif; ?>
                        </div>
                        <h2 class="category-name-large"><?php echo htmlspecialchars($categorie['nom']); ?></h2>
                        <p class="category-description-small"><?php echo htmlspecialchars($categorie['description']); ?></p>
                        <div class="category-stats">
                            <div class="stat-item">
                                <span class="stat-number"><?php echo $categorie['nb_articles_total']; ?></span>
                                <span class="stat-label">Articles</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-number">
                                    <?php 
                                    // Calculer le total des vues de tous les articles de la catégorie
                                    $queryTotalVues = "SELECT COALESCE(SUM(nb_vues), 0) as total_vues FROM articles WHERE categorie_id = ? AND statut = 'publié'";
                                    $stmtTotalVues = $pdo->prepare($queryTotalVues);
                                    $stmtTotalVues->execute([$categorie_id]);
                                    $totalVues = $stmtTotalVues->fetch(PDO::FETCH_ASSOC);
                                    echo $totalVues['total_vues'];
                                    ?>
                                </span>
                                <span class="stat-label">Vues</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Autres catégories -->
                    <?php if (!empty($autres_categories)): ?>
                    <div style="padding: 16px;">
                        <h3 class="sidebar-title">Autres catégories</h3>
                        <?php foreach ($autres_categories as $autre_categorie): ?>
                        <a href="categorie_detail.php?categorie=<?php echo $autre_categorie['id']; ?>" class="category-sidebar-item">
                            <div class="category-icon-small" style="background: <?php echo $autre_categorie['couleur']; ?>;">
                                <?php 
                                if (!empty($autre_categorie['image_path'])): ?>
                                    <img src="<?php echo htmlspecialchars($autre_categorie['image_path']); ?>" 
                                         alt="<?php echo htmlspecialchars($autre_categorie['nom']); ?>"
                                         class="category-image"
                                         loading="lazy">
                                <?php else: ?>
                                    <?php 
                                    $icon = 'fas fa-newspaper';
                                    $nom = strtolower($autre_categorie['nom']);
                                    if (strpos($nom, 'technologie') !== false) $icon = 'fas fa-laptop-code';
                                    elseif (strpos($nom, 'santé') !== false) $icon = 'fas fa-heartbeat';
                                    elseif (strpos($nom, 'éducation') !== false) $icon = 'fas fa-graduation-cap';
                                    elseif (strpos($nom, 'divertissement') !== false) $icon = 'fas fa-film';
                                    elseif (strpos($nom, 'sport') !== false) $icon = 'fas fa-running';
                                    ?>
                                    <i class="<?php echo $icon; ?>"></i>
                                <?php endif; ?>
                            </div>
                            <div class="category-info-small">
                                <div class="category-name-small"><?php echo htmlspecialchars($autre_categorie['nom']); ?></div>
                                <div class="category-count"><?php echo $autre_categorie['nb_articles']; ?> articles</div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Contenu principal -->
            <div class="main-content">
                <?php if ($article): ?>
                <!-- Article principal -->
                <div class="article-card">
                    <!-- Médias -->
                    <div class="media-container">
                        <?php if (!empty($all_slide_images)): ?>
                        <div class="swiper">
                            <div class="swiper-wrapper">
                                <?php foreach ($all_slide_images as $index => $image): ?>
                                <div class="swiper-slide media-slide">
                                    <img src="<?php echo htmlspecialchars($image['src']); ?>"
                                          alt="<?php echo htmlspecialchars($image['alt']); ?>"
                                          class="media-image"
                                          loading="lazy">
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if (count($all_slide_images) > 1): ?>
                            <div class="swiper-button-next"></div>
                            <div class="swiper-button-prev"></div>
                            <div class="swiper-pagination"></div>
                            <?php endif; ?>
                        </div>
                        <?php else: ?>
                        <div class="no-media">
                            <i class="fas fa-newspaper"></i>
                            <h3><?php echo htmlspecialchars($article['titre']); ?></h3>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- En-tête de l'article -->
                    <div class="article-header">
                        <span class="article-category"><?php echo htmlspecialchars($article['categorie_nom']); ?></span>
                        <h1 class="article-title"><?php echo htmlspecialchars($article['titre']); ?></h1>
                        <div class="article-meta">
                            <div class="article-stat">
                                <i class="far fa-eye"></i>
                                <span class="view-counter" id="view-counter"><?php echo $article['nb_vues']; ?> vues</span>
                            </div>
                            <div class="article-stat">
                                <i class="far fa-comment"></i>
                                <span><?php echo $article['nb_commentaires']; ?> commentaires</span>
                            </div>
                            <div class="article-stat">
                                <i class="far fa-clock"></i>
                                <span class="time-ago" data-timestamp="<?php echo strtotime($article['date_publication_reelle']); ?>">
                                    <?php 
                                    $now = time();
                                    $articleTime = strtotime($article['date_publication_reelle']);
                                    $timeDiff = $now - $articleTime;
                                    
                                    if ($timeDiff < 60) {
                                        echo 'À l\'instant';
                                    } elseif ($timeDiff < 3600) {
                                        $minutes = floor($timeDiff / 60);
                                        echo 'Il y a ' . $minutes . ' minute' . ($minutes > 1 ? 's' : '');
                                    } elseif ($timeDiff < 86400) {
                                        $hours = floor($timeDiff / 3600);
                                        echo 'Il y a ' . $hours . ' heure' . ($hours > 1 ? 's' : '');
                                    } elseif ($timeDiff < 2592000) {
                                        $days = floor($timeDiff / 86400);
                                        echo 'Il y a ' . $days . ' jour' . ($days > 1 ? 's' : '');
                                    } elseif ($timeDiff < 31536000) {
                                        $months = floor($timeDiff / 2592000);
                                        echo 'Il y a ' . $months . ' mois';
                                    } else {
                                        $years = floor($timeDiff / 31536000);
                                        echo 'Il y a ' . $years . ' an' . ($years > 1 ? 's' : '');
                                    }
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Auteur -->
                    <?php if (!empty($article['redacteur_nom'])): ?>
                    <div class="author-info">
                        <div class="author-avatar">
                            <?php if (!empty($article['redacteur_avatar'])): ?>
                                <img src="<?php echo htmlspecialchars($article['redacteur_avatar']); ?>" alt="<?php echo htmlspecialchars($article['redacteur_nom']); ?>">
                            <?php else: ?>
                                <?php echo strtoupper(substr($article['redacteur_nom'], 0, 1)); ?>
                            <?php endif; ?>
                        </div>
                        <div class="author-details">
                            <div class="author-name">
                                <?php echo htmlspecialchars($article['redacteur_nom']); ?>
                                <?php if (!empty($article['type_redacteur'])): ?>
                                    <span class="author-type" style="background: <?php echo getRedacteurBadgeColor($article['type_redacteur']); ?>;">
                                        <?php echo getRedacteurIcon($article['type_redacteur']); ?>
                                        <?php echo getRedacteurTypeText($article['type_redacteur']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="publish-time">
                                Publié le <?php echo date('d/m/Y à H:i', strtotime($article['date_publication_reelle'])); ?>
                            </div>
                            <?php if (!empty($article['redacteur_bio'])): ?>
                            <div class="author-bio">
                                <?php echo htmlspecialchars($article['redacteur_bio']); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Contenu avec pagination -->
                    <div class="content-container" id="content-container">
                        <?php
                        $totalContentParts = count($article_content_parts);
                        $currentContentPart = isset($_GET['content_part']) ? max(1, min(intval($_GET['content_part']), $totalContentParts)) : 1;

                        if ($totalContentParts <= 1) {
                            // Afficher tout le contenu sans pagination
                            foreach ($article_content_parts as $part) {
                                echo $part['content'];
                            }
                        } else {
                            // Afficher la partie actuelle avec pagination
                            foreach ($article_content_parts as $part) {
                                $isActive = $part['part_number'] == $currentContentPart;
                                $displayClass = $isActive ? 'content-part active' : 'content-part';
                                echo '<div class="' . $displayClass . '" id="content-part-' . $part['part_number'] . '">';
                                echo $part['content'];
                                echo '</div>';
                            }
                        }
                        ?>

                        <?php if ($totalContentParts > 1): ?>
                        <div class="content-part-indicators">
                            <?php for ($i = 1; $i <= $totalContentParts; $i++): ?>
                                <div class="content-part-indicator <?php echo $i == $currentContentPart ? 'active' : ''; ?>"
                                     data-part="<?php echo $i; ?>"
                                     onclick="goToContentPart(<?php echo $i; ?>)"></div>
                            <?php endfor; ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Navigation du contenu -->
                    <?php if ($totalContentParts > 1): ?>
                    <div class="content-navigation">
                        <button class="content-nav-btn prev"
                                onclick="prevContentPart()"
                                <?php echo $currentContentPart <= 1 ? 'disabled' : ''; ?>>
                            <i class="fas fa-chevron-left"></i>
                            <span>Précédent</span>
                        </button>

                        <div class="content-progress">
                            Page <?php echo $currentContentPart; ?> sur <?php echo $totalContentParts; ?>
                        </div>

                        <button class="content-nav-btn next"
                                onclick="nextContentPart()"
                                <?php echo $currentContentPart >= $totalContentParts ? 'disabled' : ''; ?>>
                            <span>Suivant</span>
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Actions bar - Style TikTok/Facebook/WhatsApp -->
                    <div class="actions-bar">
                        <div class="actions-container">
                            <!-- Like avec cœur -->
                            <form method="POST" class="action-form">
                                <input type="hidden" name="action" value="react">
                                <input type="hidden" name="type" value="like">
                                <button type="submit" 
                                        class="action-btn <?php echo $user_reaction === 'like' ? 'active' : ''; ?>" 
                                        title="J'aime"
                                        id="like-btn">
                                    <i class="fas fa-heart action-icon"></i>
                                    <span class="action-count" id="like-count"><?php echo $article['nb_likes']; ?></span>
                                </button>
                            </form>
                            
                            <!-- Commentaire -->
                            <button type="button" class="action-btn" onclick="focusComment()" title="Commenter">
                                <i class="fas fa-comment action-icon"></i>
                                <span class="action-count" id="comment-count"><?php echo $article['nb_commentaires']; ?></span>
                            </button>
                            
                            <!-- Partager -->
                            <button type="button" class="action-btn" onclick="openShareModal()" title="Partager">
                                <i class="fas fa-share-alt action-icon"></i>
                                <span class="action-count" id="share-count"><?php echo $article['nb_shares']; ?></span>
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Section commentaires -->
                <div class="article-card">
                    <div class="comments-section">
                        <div class="comments-header">
                            <div class="comments-title">Commentaires</div>
                            <div class="comments-count"><?php echo $article['nb_commentaires']; ?></div>
                        </div>
                        
                        <!-- Formulaire de commentaire -->
                        <div class="comment-form-container">
                            <div class="user-avatar-small">
                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)); ?>
                                <?php else: ?>
                                    <i class="fas fa-user"></i>
                                <?php endif; ?>
                            </div>
                            <div class="comment-form">
                                <?php if (isset($_SESSION['user_id'])): ?>
                                <form method="POST" id="main-comment-form">
                                    <input type="hidden" name="action" value="add_comment">
                                    <input type="hidden" name="parent_id" id="parent_id" value="">
                                    <input type="hidden" name="article_id" value="<?php echo $article_id; ?>">
                                    
                                    <div class="comment-input-container">
                                        <textarea 
                                            class="comment-input" 
                                            name="contenu" 
                                            placeholder="Écrire un commentaire..." 
                                            rows="1"
                                            id="main-comment-input"
                                            oninput="autoResize(this)"
                                            onfocus="showCommentButtons()"
                                        ></textarea>
                                    </div>
                                    
                                    <div class="comment-form-actions" id="comment-buttons">
                                        <button type="button" class="cancel-comment-btn" onclick="cancelComment()">Annuler</button>
                                        <button type="submit" class="submit-comment-btn">Commenter</button>
                                    </div>
                                </form>
                                <?php else: ?>
                                <div class="comment-input-container">
                                    <textarea 
                                        class="comment-input" 
                                        placeholder="Connectez-vous pour commenter..." 
                                        rows="1"
                                        readonly
                                        onclick="showLoginModal('comment')"
                                    ></textarea>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Liste des commentaires -->
                        <div class="comments-list">
                            <?php if (empty($comments)): ?>
                            <div style="text-align: center; padding: 40px 20px; color: var(--text-secondary);">
                                <i class="far fa-comments" style="font-size: 48px; margin-bottom: 16px; color: var(--text-tertiary);"></i>
                                <p>Soyez le premier à commenter cet article !</p>
                            </div>
                            <?php else: ?>
                                <?php foreach ($comments as $comment): ?>
                                    <?php displayComment($comment, $replies, $article, $categorie); ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php elseif ($totalArticles > 0): ?>
                <!-- Aucun article sélectionné mais il y a des articles dans la catégorie -->
                <div class="article-card" style="text-align: center; padding: 60px 20px;">
                    <div style="font-size: 64px; color: var(--text-tertiary); margin-bottom: 20px;">
                        <i class="fas fa-newspaper"></i>
                    </div>
                    <h2 style="margin-bottom: 16px; color: var(--text-primary);">Sélectionnez un article</h2>
                    <p style="color: var(--text-secondary);">
                        Cliquez sur un article dans la barre latérale droite pour le lire.
                    </p>
                </div>
                <?php else: ?>
                <!-- Aucun article disponible dans la catégorie -->
                <div class="article-card" style="text-align: center; padding: 60px 20px;">
                    <div style="font-size: 64px; color: var(--text-tertiary); margin-bottom: 20px;">
                        <i class="fas fa-folder-open"></i>
                    </div>
                    <h2 style="margin-bottom: 16px; color: var(--text-primary);">Aucun article disponible</h2>
                    <p style="color: var(--text-secondary);">
                        Cette catégorie ne contient pas encore d'articles publiés.
                    </p>
                    <div style="margin-top: 20px;">
                        <a href="categories.php" class="btn" style="background: <?php echo $categorie['couleur']; ?>; color: white; padding: 10px 20px; border-radius: 6px; text-decoration: none;">
                            <i class="fas fa-arrow-left"></i> Retour aux catégories
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Sidebar droite -->
            <div class="right-sidebar">
                <?php if ($totalArticles > 0): ?>
                <div class="sidebar-card">
                    <div style="padding: 16px;">
                        <!-- Barre de recherche -->
                        <div class="search-container">
                            <div class="search-box">
                                <i class="fas fa-search search-icon"></i>
                                <input type="text" 
                                       class="search-input" 
                                       id="search-input" 
                                       placeholder="Rechercher des articles..."
                                       value="<?php echo htmlspecialchars($recherche); ?>">
                            </div>
                            <div class="search-results" id="search-results">
                                <!-- Les résultats de recherche seront chargés ici dynamiquement -->
                            </div>
                        </div>
                        
                        <h3 class="sidebar-title">
                            <?php if ($page == 1 && empty($recherche)): ?>
                                Articles de la semaine
                            <?php elseif (!empty($recherche)): ?>
                                Résultats de recherche (<?php echo count($articles_categorie); ?>)
                            <?php else: ?>
                                Tous les articles (Page <?php echo $page; ?>)
                            <?php endif; ?>
                        </h3>
                        
                        <?php if (empty($articles_categorie)): ?>
                            <div class="no-results">
                                <i class="fas fa-search" style="font-size: 48px; color: var(--text-tertiary); margin-bottom: 16px;"></i>
                                <p>Aucun article trouvé.</p>
                                <?php if (!empty($recherche)): ?>
                                <p style="font-size: 14px; margin-top: 8px;">Essayez avec d'autres mots-clés.</p>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <?php foreach ($articles_categorie as $sidebar_article): 
                                $isRecent = false;
                                if ($page == 1 && empty($recherche)) {
                                    $articleDate = strtotime($sidebar_article['date_publication_reelle']);
                                    $now = time();
                                    $timeDiff = $now - $articleDate;
                                    $isRecent = $timeDiff <= 604800; // 7 jours en secondes
                                }
                            ?>
                            <a href="categorie_detail.php?categorie=<?php echo $categorie_id; ?>&article=<?php echo $sidebar_article['id']; ?>" 
                               class="article-sidebar-item <?php echo ($article && $sidebar_article['id'] == $article['id']) ? 'active' : ''; ?>">
                                <div class="article-thumbnail">
                                    <?php if (!empty($sidebar_article['image_principale'])): ?>
                                        <img src="<?php echo htmlspecialchars($sidebar_article['image_principale']); ?>" 
                                             alt="<?php echo htmlspecialchars($sidebar_article['titre']); ?>"
                                             loading="lazy">
                                    <?php else: ?>
                                        <div class="no-thumb">
                                            <i class="fas fa-newspaper"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="article-info-small">
                                    <h4 class="article-title-small">
                                        <?php echo htmlspecialchars($sidebar_article['titre']); ?>
                                        <?php if ($isRecent): ?>
                                            <span class="recent-badge">Nouveau</span>
                                        <?php endif; ?>
                                    </h4>
                                    
                                    <?php if (!empty($sidebar_article['description'])): ?>
                                    <div class="article-description-small">
                                        <?php 
                                        $description = strip_tags($sidebar_article['description']);
                                        if (strlen($description) > 100) {
                                            echo htmlspecialchars(substr($description, 0, 100)) . '...';
                                        } else {
                                            echo htmlspecialchars($description);
                                        }
                                        ?>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="article-meta-small">
                                        <span><i class="far fa-eye"></i> <?php echo $sidebar_article['nb_vues']; ?></span>
                                        <span><i class="fas fa-heart"></i> <?php echo $sidebar_article['nb_likes']; ?></span>
                                        <span><i class="far fa-comment"></i> <?php echo $sidebar_article['nb_commentaires']; ?></span>
                                    </div>
                                </div>
                            </a>
                            <?php endforeach; ?>
                            
                            <!-- Pagination -->
                            <div class="pagination-container">
                                <?php if ($page > 1): ?>
                                <a href="categorie_detail.php?categorie=<?php echo $categorie_id; ?>&page=<?php echo $page - 1; ?><?php echo !empty($recherche) ? '&recherche=' . urlencode($recherche) : ''; ?>" 
                                   class="pagination-btn">
                                    <i class="fas fa-chevron-left"></i>
                                    <span>Page précédente</span>
                                </a>
                                <?php endif; ?>
                                
                                <div class="page-info">
                                    Page <?php echo $page; ?> sur <?php echo $totalPages; ?>
                                </div>
                                
                                <?php if ($page < $totalPages): ?>
                                <a href="categorie_detail.php?categorie=<?php echo $categorie_id; ?>&page=<?php echo $page + 1; ?><?php echo !empty($recherche) ? '&recherche=' . urlencode($recherche) : ''; ?>" 
                                   class="pagination-btn">
                                    <span>Page suivante</span>
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Bouton "Voir plus" pour les articles plus anciens -->
                            <?php if ($page == 1 && empty($recherche) && $totalPages > 1): ?>
                            <a href="categorie_detail.php?categorie=<?php echo $categorie_id; ?>&page=2" class="view-more-btn">
                                <i class="fas fa-history"></i>
                                <span>Voir les articles plus anciens</span>
                            </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal de partage -->
    <div class="share-modal-overlay" id="share-modal">
        <div class="share-modal">
            <div class="share-modal-header">
                <div class="share-modal-title">Partager cet article</div>
                <button class="share-modal-close" onclick="closeShareModal()">&times;</button>
            </div>
            
            <div class="share-options-grid">
                <button class="share-option" onclick="shareOnPlatform('facebook')">
                    <div class="share-icon facebook-icon">
                        <i class="fab fa-facebook-f"></i>
                    </div>
                    <span class="share-option-name">Facebook</span>
                </button>
                
                <button class="share-option" onclick="shareOnPlatform('twitter')">
                    <div class="share-icon twitter-icon">
                        <i class="fab fa-twitter"></i>
                    </div>
                    <span class="share-option-name">Twitter</span>
                </button>
                
                <button class="share-option" onclick="shareOnPlatform('whatsapp')">
                    <div class="share-icon whatsapp-icon">
                        <i class="fab fa-whatsapp"></i>
                    </div>
                    <span class="share-option-name">WhatsApp</span>
                </button>
                
                <button class="share-option" onclick="shareOnPlatform('linkedin')">
                    <div class="share-icon linkedin-icon">
                        <i class="fab fa-linkedin-in"></i>
                    </div>
                    <span class="share-option-name">LinkedIn</span>
                </button>
                
                <button class="share-option" onclick="copyLink()">
                    <div class="share-icon copy-icon">
                        <i class="fas fa-copy"></i>
                    </div>
                    <span class="share-option-name">Copier le lien</span>
                </button>
                
                <button class="share-option" onclick="shareEmail()">
                    <div class="share-icon email-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <span class="share-option-name">Email</span>
                </button>
            </div>
        </div>
    </div>

    <!-- product app area ends -->
    <?php
    include 'include/footer.php';
    ?>
    
    <!--scroll up-->
    <div class="scroll-top style-2">
        <div class="scrollToTop active">
            <span>
                <i class="fas fa-arrow-up"></i>
            </span>
        </div>
    </div>
    <!--scroll up-->

    <!-- Swiper JS -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@8/swiper-bundle.min.js"></script>

    <script>
        // Initialiser Swiper pour les médias
        <?php if (!empty($all_slide_images)): ?>
        const mediaSwiper = new Swiper('.swiper', {
            direction: 'horizontal',
            loop: <?php echo count($all_slide_images) > 1 ? 'true' : 'false'; ?>,
            pagination: {
                el: '.swiper-pagination',
                clickable: true,
            },
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev',
            },
            autoplay: <?php echo count($all_slide_images) > 1 ? 'true' : 'false'; ?>,
            effect: 'fade',
            fadeEffect: {
                crossFade: true
            }
        });
        <?php endif; ?>

        // Variables globales
        let currentReplyId = null;
        let isSubmitting = false;
        let searchTimeout = null;
        let isSearching = false;
        let timeUpdateInterval = null;
        let currentContentPart = <?php echo isset($currentContentPart) ? $currentContentPart : 1; ?>;
        const totalContentParts = <?php echo isset($totalContentParts) ? $totalContentParts : 1; ?>;

        // Fonctions pour la pagination du contenu
        function updateContentNavigation() {
            const prevBtn = document.querySelector('.content-nav-btn.prev');
            const nextBtn = document.querySelector('.content-nav-btn.next');
            const progress = document.querySelector('.content-progress');
            const indicators = document.querySelectorAll('.content-part-indicator');

            if (prevBtn) {
                prevBtn.disabled = currentContentPart <= 1;
            }
            if (nextBtn) {
                nextBtn.disabled = currentContentPart >= totalContentParts;
            }
            if (progress) {
                progress.textContent = `Page ${currentContentPart} sur ${totalContentParts}`;
            }

            indicators.forEach(indicator => {
                const part = parseInt(indicator.getAttribute('data-part'));
                if (part === currentContentPart) {
                    indicator.classList.add('active');
                } else {
                    indicator.classList.remove('active');
                }
            });

            // Mettre à jour l'URL sans recharger la page
            const url = new URL(window.location);
            url.searchParams.set('content_part', currentContentPart);
            window.history.replaceState({}, '', url);
        }

        function showContentPart(partNumber) {
            if (partNumber < 1 || partNumber > totalContentParts) return;

            // Masquer la partie actuelle
            const currentPart = document.getElementById(`content-part-${currentContentPart}`);
            if (currentPart) {
                currentPart.classList.remove('active');
            }

            // Afficher la nouvelle partie
            currentContentPart = partNumber;
            const newPart = document.getElementById(`content-part-${currentContentPart}`);
            if (newPart) {
                newPart.classList.add('active');
            }

            updateContentNavigation();

            // Faire défiler vers le haut du contenu
            document.getElementById('content-container').scrollIntoView({ behavior: 'smooth' });
        }

        function prevContentPart() {
            if (currentContentPart > 1) {
                showContentPart(currentContentPart - 1);
            }
        }

        function nextContentPart() {
            if (currentContentPart < totalContentParts) {
                showContentPart(currentContentPart + 1);
            }
        }

        function goToContentPart(partNumber) {
            showContentPart(partNumber);
        }

        // Navigation au clavier
        document.addEventListener('keydown', function(e) {
            if (totalContentParts > 1) {
                if (e.key === 'ArrowLeft') {
                    prevContentPart();
                } else if (e.key === 'ArrowRight') {
                    nextContentPart();
                }
            }
        });

        // Fonction pour créer l'effet de particules
        function createHeartParticles(button) {
            const rect = button.getBoundingClientRect();
            const heartIcon = button.querySelector('.action-icon');
            
            // Créer 8 particules
            for (let i = 0; i < 8; i++) {
                const particle = document.createElement('div');
                particle.className = 'heart-particle';
                
                // Position initiale au centre du bouton
                particle.style.left = (rect.width / 2 - 4) + 'px';
                particle.style.top = (rect.height / 2 - 4) + 'px';
                
                // Directions aléatoires
                const angle = (Math.PI * 2 * i) / 8;
                const distance = 20 + Math.random() * 30;
                const tx = Math.cos(angle) * distance;
                const ty = Math.sin(angle) * distance;
                
                particle.style.setProperty('--tx', tx + 'px');
                particle.style.setProperty('--ty', ty + 'px');
                
                button.style.position = 'relative';
                button.appendChild(particle);
                
                // Animation
                particle.style.animation = 'particleFly 0.8s ease forwards';
                
                // Supprimer après l'animation
                setTimeout(() => {
                    if (particle.parentNode === button) {
                        button.removeChild(particle);
                    }
                }, 800);
            }
        }
        
        function updateTimeAgo() {
            document.querySelectorAll('.time-ago, .comment-time').forEach(element => {
                const timestamp = parseInt(element.getAttribute('data-timestamp'));
                if (!timestamp) return;
                
                const now = Math.floor(Date.now() / 1000);
                const diff = now - timestamp;
                
                let text = '';
                
                if (diff < 60) {
                    text = 'À l\'instant';
                } else if (diff < 3600) {
                    const minutes = Math.floor(diff / 60);
                    text = 'Il y a ' + minutes + ' minute' + (minutes > 1 ? 's' : '');
                } else if (diff < 86400) {
                    const hours = Math.floor(diff / 3600);
                    text = 'Il y a ' + hours + ' heure' + (hours > 1 ? 's' : '');
                } else if (diff < 2592000) {
                    const days = Math.floor(diff / 86400);
                    text = 'Il y a ' + days + ' jour' + (days > 1 ? 's' : '');
                } else if (diff < 31536000) {
                    const months = Math.floor(diff / 2592000);
                    text = 'Il y a ' + months + ' mois';
                } else {
                    const years = Math.floor(diff / 31536000);
                    text = 'Il y a ' + years + ' an' + (years > 1 ? 's' : '');
                }
                
                element.textContent = text;
            });
        }
        
        function initSearch() {
            const searchInput = document.getElementById('search-input');
            const searchResults = document.getElementById('search-results');
            
            if (!searchInput || !searchResults) return;
            
            searchInput.addEventListener('input', function() {
                const searchTerm = this.value.trim();
                
                clearTimeout(searchTimeout);
                
                if (searchTerm === '') {
                    searchResults.classList.remove('active');
                    searchResults.innerHTML = '';
                    return;
                }
                
                searchTimeout = setTimeout(() => {
                    performSearch(searchTerm);
                }, 500);
            });
            
            const initialSearchTerm = searchInput.value.trim();
            if (initialSearchTerm !== '') {
                performSearch(initialSearchTerm);
            }
        }
        
        function performSearch(searchTerm) {
            const searchResults = document.getElementById('search-results');
            
            if (!searchResults || isSearching) return;
            
            isSearching = true;
            
            searchResults.classList.add('active');
            searchResults.innerHTML = `
                <div class="search-loading">
                    <div class="loading-spinner"></div>
                    <p style="margin-top: 8px; color: var(--text-tertiary);">Recherche en cours...</p>
                </div>
            `;
            
            const formData = new FormData();
            formData.append('action', 'search_articles');
            formData.append('search_term', searchTerm);
            formData.append('categorie_id', <?php echo $categorie_id; ?>);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                isSearching = false;
                displaySearchResults(data, searchTerm);
            })
            .catch(error => {
                isSearching = false;
                console.error('Error:', error);
                searchResults.innerHTML = `
                    <div class="no-results">
                        <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: #dc3545; margin-bottom: 16px;"></i>
                        <p>Une erreur est survenue lors de la recherche.</p>
                    </div>
                `;
            });
        }
        
        function displaySearchResults(results, searchTerm) {
            const searchResults = document.getElementById('search-results');
            
            if (!results || results.length === 0) {
                searchResults.innerHTML = `
                    <div class="no-results">
                        <i class="fas fa-search" style="font-size: 48px; color: var(--text-tertiary); margin-bottom: 16px;"></i>
                        <p>Aucun résultat trouvé pour "<strong>${searchTerm}</strong>"</p>
                        <p style="font-size: 14px; margin-top: 8px;">Essayez avec d'autres mots-clés.</p>
                    </div>
                `;
                return;
            }
            
            let html = '';
            
            results.forEach(article => {
                const description = article.description ? article.description.replace(/(<([^>]+)>)/gi, '').substring(0, 80) + '...' : '';
                
                html += `
                    <a href="categorie_detail.php?categorie=<?php echo $categorie_id; ?>&article=${article.id}" 
                       class="search-result-item">
                        <div class="search-result-thumbnail">
                            ${article.image_principale ? 
                                `<img src="${article.image_principale}" alt="${article.titre}" loading="lazy">` :
                                `<div class="no-thumb"><i class="fas fa-newspaper"></i></div>`
                            }
                        </div>
                        <div class="search-result-info">
                            <h4 class="search-result-title">${article.titre}</h4>
                            <div class="search-result-meta">
                                <span><i class="far fa-eye"></i> ${article.nb_vues || 0}</span>
                                <span><i class="fas fa-heart"></i> ${article.nb_likes || 0}</span>
                                <span><i class="far fa-comment"></i> ${article.nb_commentaires || 0}</span>
                            </div>
                        </div>
                    </a>
                `;
            });
            
            html += `
                <div style="text-align: center; margin-top: 12px;">
                    <a href="categorie_detail.php?categorie=<?php echo $categorie_id; ?>&recherche=${encodeURIComponent(searchTerm)}" 
                       class="pagination-btn" style="display: inline-flex;">
                        <i class="fas fa-external-link-alt"></i>
                        <span>Voir tous les résultats</span>
                    </a>
                </div>
            `;
            
            searchResults.innerHTML = html;
        }
        
        function handleHeartReaction(e) {
            e.preventDefault();
            
            const form = e.target.closest('.action-form');
            if (!form) return;
            
            const formData = new FormData(form);
            const likeBtn = document.getElementById('like-btn');
            const likeCount = document.getElementById('like-count');
            
            // Créer l'effet de particules
            createHeartParticles(likeBtn);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (likeCount && data.stats.nb_likes !== undefined) {
                        likeCount.textContent = data.stats.nb_likes;
                    }
                    
                    if (data.user_reaction === 'like') {
                        likeBtn.classList.add('active');
                    } else {
                        likeBtn.classList.remove('active');
                    }
                    
                    if (data.message) {
                        showAlert(data.message, 'success');
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('Une erreur est survenue.', 'error');
            });
        }
        
        function likeComment(e, commentId) {
            e.preventDefault();
            
            const form = e.target.closest('.comment-like-form');
            const formData = new FormData(form);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const likeCount = document.getElementById('comment-like-count-' + commentId);
                const dislikeCount = document.getElementById('comment-dislike-count-' + commentId);
                const likeBtn = document.getElementById('comment-like-' + commentId);
                const dislikeBtn = document.getElementById('comment-dislike-' + commentId);
                
                if (likeCount && data.counts.nb_likes !== undefined) {
                    likeCount.textContent = data.counts.nb_likes;
                }
                if (dislikeCount && data.counts.nb_dislikes !== undefined) {
                    dislikeCount.textContent = data.counts.nb_dislikes;
                }
                
                if (data.user_reaction === 'like') {
                    likeBtn.classList.add('active');
                    dislikeBtn.classList.remove('active');
                } else if (data.user_reaction === 'dislike') {
                    likeBtn.classList.remove('active');
                    dislikeBtn.classList.add('active');
                } else {
                    likeBtn.classList.remove('active');
                    dislikeBtn.classList.remove('active');
                }
            })
            .catch(error => console.error('Error:', error));
        }
        
        function dislikeComment(e, commentId) {
            e.preventDefault();
            
            const form = e.target.closest('.comment-dislike-form');
            const formData = new FormData(form);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const likeCount = document.getElementById('comment-like-count-' + commentId);
                const dislikeCount = document.getElementById('comment-dislike-count-' + commentId);
                const likeBtn = document.getElementById('comment-like-' + commentId);
                const dislikeBtn = document.getElementById('comment-dislike-' + commentId);
                
                if (likeCount && data.counts.nb_likes !== undefined) {
                    likeCount.textContent = data.counts.nb_likes;
                }
                if (dislikeCount && data.counts.nb_dislikes !== undefined) {
                    dislikeCount.textContent = data.counts.nb_dislikes;
                }
                
                if (data.user_reaction === 'like') {
                    likeBtn.classList.add('active');
                    dislikeBtn.classList.remove('active');
                } else if (data.user_reaction === 'dislike') {
                    likeBtn.classList.remove('active');
                    dislikeBtn.classList.add('active');
                } else {
                    likeBtn.classList.remove('active');
                    dislikeBtn.classList.remove('active');
                }
            })
            .catch(error => console.error('Error:', error));
        }
        
        function updateViewsCounter() {
            const viewCounter = document.getElementById('view-counter');
            if (!viewCounter) return;
            
            const currentCount = parseInt(viewCounter.textContent) || 0;
            
            viewCounter.classList.add('updating');
            
            let newCount = currentCount + 1;
            viewCounter.textContent = newCount + ' vues';
            
            fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=refresh_views&article_id=<?php echo $article ? $article['id'] : 0; ?>'
            })
            .then(response => response.json())
            .then(data => {
                if (data.nb_vues) {
                    viewCounter.textContent = data.nb_vues + ' vues';
                }
                
                setTimeout(() => {
                    viewCounter.classList.remove('updating');
                }, 500);
            })
            .catch(error => {
                console.error('Error updating views:', error);
                viewCounter.classList.remove('updating');
            });
        }
        
        function showLoginModal(context = 'comment') {
            document.getElementById('login-modal').classList.add('active');
            document.body.style.overflow = 'hidden';
            
            if (context === 'reply' && currentReplyId) {
                sessionStorage.setItem('replyTo', currentReplyId);
            }
        }
        
        function closeLoginModal() {
            document.getElementById('login-modal').classList.remove('active');
            document.body.style.overflow = 'auto';
        }
        
        function autoResize(textarea) {
            textarea.style.height = 'auto';
            textarea.style.height = Math.min(textarea.scrollHeight, 200) + 'px';
        }
        
        function showCommentButtons() {
            const buttons = document.getElementById('comment-buttons');
            if (buttons) buttons.classList.add('active');
        }
        
        function cancelComment() {
            const textarea = document.getElementById('main-comment-input');
            if (textarea) {
                textarea.value = '';
                textarea.style.height = 'auto';
            }
            const buttons = document.getElementById('comment-buttons');
            if (buttons) buttons.classList.remove('active');
            const parentId = document.getElementById('parent_id');
            if (parentId) parentId.value = '';
        }
        
        function focusComment() {
            <?php if (!isset($_SESSION['user_id'])): ?>
            showLoginModal('comment');
            <?php else: ?>
            const textarea = document.getElementById('main-comment-input');
            if (textarea) {
                textarea.focus();
                showCommentButtons();
            }
            <?php endif; ?>
        }
        
        function replyToComment(commentId) {
            <?php if (!isset($_SESSION['user_id'])): ?>
            showLoginModal('reply');
            return;
            <?php endif; ?>
            
            if (currentReplyId && currentReplyId !== commentId) {
                const oldForm = document.getElementById('reply-form-' + currentReplyId);
                if (oldForm) oldForm.style.display = 'none';
            }
            
            currentReplyId = commentId;
            const form = document.getElementById('reply-form-' + commentId);
            const textarea = document.getElementById('reply-input-' + commentId);
            
            if (form) {
                form.style.display = 'block';
                if (textarea) {
                    textarea.focus();
                    autoResize(textarea);
                }
            }
        }
        
        function cancelReply(commentId) {
            const form = document.getElementById('reply-form-' + commentId);
            const textarea = document.getElementById('reply-input-' + commentId);
            
            if (textarea) {
                textarea.value = '';
                textarea.style.height = 'auto';
            }
            if (form) {
                form.style.display = 'none';
            }
            currentReplyId = null;
        }
        
        function submitReply(e, commentId) {
            e.preventDefault();
            
            if (isSubmitting) return;
            isSubmitting = true;
            
            const form = e.target;
            const formData = new FormData(form);
            const submitBtn = form.querySelector('.submit-comment');
            const originalText = submitBtn.innerHTML;
            
            submitBtn.innerHTML = '<span class="loading-spinner"></span>';
            submitBtn.disabled = true;
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                isSubmitting = false;
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                
                if (response.ok) {
                    window.location.reload();
                } else {
                    throw new Error('Network response was not ok');
                }
            })
            .catch(error => {
                isSubmitting = false;
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                console.error('Error:', error);
                alert('Une erreur est survenue lors de l\'envoi du commentaire.');
            });
        }
        
        function toggleReplies(button, commentId) {
            const repliesList = document.getElementById('replies-' + commentId);
            const icon = button.querySelector('i');
            
            if (repliesList.style.display === 'none') {
                repliesList.style.display = 'block';
                icon.className = 'fas fa-chevron-up';
                button.querySelector('span').textContent = 'Masquer les réponses';
            } else {
                repliesList.style.display = 'none';
                icon.className = 'fas fa-chevron-down';
                button.querySelector('span').textContent = 'Voir les réponses';
            }
        }
        
        function openShareModal() {
            document.getElementById('share-modal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeShareModal() {
            document.getElementById('share-modal').classList.remove('active');
            document.body.style.overflow = 'auto';
        }
        
        function shareOnPlatform(platform) {
            const url = encodeURIComponent(window.location.href);
            const title = encodeURIComponent("<?php echo $article ? addslashes($article['titre']) : ''; ?>");
            const text = encodeURIComponent("Découvrez cet article intéressant sur Ghostroar !");
            
            let shareUrl = '';
            
            switch(platform) {
                case 'facebook':
                    shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${url}&quote=${title}`;
                    break;
                case 'twitter':
                    shareUrl = `https://twitter.com/intent/tweet?url=${url}&text=${title}`;
                    break;
                case 'whatsapp':
                    shareUrl = `https://wa.me/?text=${title}%0A%0A${url}`;
                    break;
                case 'linkedin':
                    shareUrl = `https://www.linkedin.com/sharing/share-offsite/?url=${url}`;
                    break;
            }
            
            if (shareUrl) {
                window.open(shareUrl, '_blank', 'width=600,height=400');
                recordShare(platform);
            }
            
            closeShareModal();
        }
        
        function copyLink() {
            const url = window.location.href;
            
            navigator.clipboard.writeText(url)
                .then(() => {
                    showAlert('Lien copié dans le presse-papier !');
                    recordShare('copy');
                })
                .catch(err => {
                    console.error('Erreur lors de la copie : ', err);
                    const textArea = document.createElement('textarea');
                    textArea.value = url;
                    document.body.appendChild(textArea);
                    textArea.select();
                    document.execCommand('copy');
                    document.body.removeChild(textArea);
                    showAlert('Lien copié dans le presse-papier !');
                    recordShare('copy');
                });
            
            closeShareModal();
        }
        
        function shareEmail() {
            const url = encodeURIComponent(window.location.href);
            const title = encodeURIComponent("<?php echo $article ? addslashes($article['titre']) : ''; ?>");
            const subject = encodeURIComponent("Article intéressant : <?php echo $article ? addslashes($article['titre']) : ''; ?>");
            const body = encodeURIComponent(`Bonjour,

Je vous partage cet article intéressant :

"${title}"

${url}

Bonne lecture !`);

            window.location.href = `mailto:?subject=${subject}&body=${body}`;
            recordShare('email');
            closeShareModal();
        }
        
        function recordShare(platform) {
            const formData = new FormData();
            formData.append('action', 'share');
            formData.append('platform', platform);
            formData.append('article_id', '<?php echo $article ? $article['id'] : 0; ?>');
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const shareCount = document.getElementById('share-count');
                if (shareCount) {
                    const currentCount = parseInt(shareCount.textContent) || 0;
                    shareCount.textContent = currentCount + 1;
                }
            })
            .catch(error => console.error('Error:', error));
        }
        
        function showAlert(message, type = 'success') {
            const alert = document.createElement('div');
            alert.className = 'alert-message';
            alert.style.borderLeftColor = type === 'success' ? 'var(--primary-color)' : '#dc3545';
            alert.textContent = message;
            document.body.appendChild(alert);
            
            setTimeout(() => {
                alert.remove();
            }, 3000);
        }
        
        document.addEventListener('click', function(e) {
            const loginModal = document.getElementById('login-modal');
            const loginModalContent = document.querySelector('.login-modal');
            const shareModal = document.getElementById('share-modal');
            const shareModalContent = document.querySelector('.share-modal');
            
            if (loginModal.classList.contains('active') && !loginModalContent.contains(e.target) && !e.target.closest('.comment-input[readonly]')) {
                closeLoginModal();
            }
            
            if (shareModal.classList.contains('active') && !shareModalContent.contains(e.target) && !e.target.closest('.action-btn')) {
                closeShareModal();
            }
            
            const searchInput = document.getElementById('search-input');
            const searchResults = document.getElementById('search-results');
            
            if (searchResults && searchResults.classList.contains('active') && 
                !searchResults.contains(e.target) && 
                !searchInput.contains(e.target)) {
                searchResults.classList.remove('active');
            }
        });
        
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeLoginModal();
                closeShareModal();
                
                const searchResults = document.getElementById('search-results');
                if (searchResults && searchResults.classList.contains('active')) {
                    searchResults.classList.remove('active');
                }
                
                const successMessage = document.getElementById('success-message');
                if (successMessage) successMessage.remove();
            }
        });
        
        document.addEventListener('DOMContentLoaded', function() {
            updateTimeAgo();
            timeUpdateInterval = setInterval(updateTimeAgo, 60000);
            
            initSearch();
            
            const heartForm = document.querySelector('#like-btn').closest('.action-form');
            
            if (heartForm) {
                heartForm.addEventListener('submit', function(e) {
                    handleHeartReaction(e);
                });
            }
            
            const mainForm = document.getElementById('main-comment-form');
            if (mainForm) {
                mainForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    if (isSubmitting) return;
                    isSubmitting = true;
                    
                    const formData = new FormData(this);
                    const submitBtn = this.querySelector('.submit-comment-btn');
                    const originalText = submitBtn.innerHTML;
                    
                    submitBtn.innerHTML = '<span class="loading-spinner"></span>';
                    submitBtn.disabled = true;
                    
                    fetch('', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => {
                        isSubmitting = false;
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                        
                        if (response.ok) {
                            window.location.reload();
                        } else {
                            throw new Error('Network response was not ok');
                        }
                    })
                    .catch(error => {
                        isSubmitting = false;
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                        console.error('Error:', error);
                        alert('Une erreur est survenue lors de l\'envoi du commentaire.');
                    });
                });
            }
            
            const successMessage = document.getElementById('success-message');
            if (successMessage) {
                setTimeout(() => {
                    successMessage.remove();
                }, 5000);
            }
            
            document.querySelectorAll('.comment-input').forEach(textarea => {
                if (!textarea.readOnly) {
                    autoResize(textarea);
                    textarea.addEventListener('input', function() {
                        autoResize(this);
                    });
                }
            });
            
            const articles = document.querySelectorAll('.article-sidebar-item, .category-sidebar-item');
            articles.forEach((article, index) => {
                article.style.opacity = '0';
                article.style.transform = 'translateY(10px)';
                article.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                
                setTimeout(() => {
                    article.style.opacity = '1';
                    article.style.transform = 'translateY(0)';
                }, index * 50);
            });
            
            const mobileBackBtn = document.querySelector('.mobile-nav-back');
            if (mobileBackBtn && window.history.length <= 1) {
                mobileBackBtn.style.display = 'none';
            }
            
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('loggedin')) {
                showAlert('Connexion réussie ! Vous pouvez maintenant commenter.', 'success');
                
                const newUrl = window.location.pathname + window.location.search.replace('&loggedin=true', '').replace('?loggedin=true', '');
                window.history.replaceState({}, document.title, newUrl);
            }
            
            <?php if ($article): ?>
            setTimeout(() => {
                updateViewsCounter();
            }, 1000);
            
            setInterval(() => {
                updateViewsCounter();
            }, 30000);
            <?php endif; ?>
            
            // Animer les statistiques de la catégorie
            const statNumbers = document.querySelectorAll('.stat-number');
            statNumbers.forEach(stat => {
                const finalNumber = parseInt(stat.textContent);
                let currentNumber = 0;
                const increment = Math.ceil(finalNumber / 50);
                const interval = setInterval(() => {
                    currentNumber += increment;
                    if (currentNumber >= finalNumber) {
                        currentNumber = finalNumber;
                        clearInterval(interval);
                    }
                    stat.textContent = currentNumber;
                }, 30);
            });
        });
        
        window.addEventListener('resize', function() {
            document.querySelectorAll('.comment-input').forEach(textarea => {
                if (!textarea.readOnly) {
                    autoResize(textarea);
                }
            });
        });
        
        window.addEventListener('beforeunload', function() {
            if (timeUpdateInterval) {
                clearInterval(timeUpdateInterval);
            }
        });
    </script>
    
    <!-- Scripts du site -->
    <script src="assets/js/jquery.js"></script>
    <script src="assets/js/bootstrap.min.js"></script>
    <script src="assets/js/fontawesome.min.js"></script>
    <script src="assets/js/jquery.waypoints.min.js"></script>
    <script src="assets/js/imagesloaded.pkgd.min.js"></script>
    <script src="assets/js/jquery.counterup.min.js"></script>
    <script src="assets/js/count-down.js"></script>
    <script src="assets/js/isotope-min.js"></script>
    <script src="assets/js/lightcase.js"></script>
    <script src="assets/js/swiper.min.js"></script>
    <script src="assets/js/theia-sticky-sidebar.js"></script>
    <script src="assets/js/wow.min.js"></script>
    <script src="assets/js/active.js"></script>
    <script src="/script.js"></script>
    <script src="/sw.js"></script>
  </body>
</html>
