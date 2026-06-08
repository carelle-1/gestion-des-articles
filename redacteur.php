<?php
// redacteur.php - Page du rédacteur complète avec éditeur WYSIWYG, pagination, recherche et système de notation
require_once 'config.php';

// Activer l'affichage des erreurs pour le débogage
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Vérifier que l'utilisateur est connecté et est un rédacteur
if (!isLoggedIn() || $_SESSION['user_role'] !== 'redacteur') {
    header('Location: login.php');
    exit();
}

$pdo = getConnection();

// ============================================
// GESTION DU PROFIL UTILISATEUR
// ============================================
$profile_message = '';
$profile_error = '';

// Récupérer les informations actuelles de l'utilisateur
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT id, nom, email, avatar, bio FROM utilisateurs WHERE id = ?");
$stmt->execute([$user_id]);
$current_user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    
    // Validation
    $validationErrors = [];
    
    if (empty($nom)) $validationErrors[] = "Le nom est obligatoire.";
    if (empty($email)) $validationErrors[] = "L'email est obligatoire.";
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $validationErrors[] = "L'email n'est pas valide.";
    
    if (!empty($validationErrors)) {
        $profile_error = implode('<br>', $validationErrors);
    } else {
        try {
            // Vérifier si l'email est déjà utilisé par un autre utilisateur
            $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user_id]);
            if ($stmt->fetch()) {
                $profile_error = "Cet email est déjà utilisé par un autre compte.";
            } else {
                // Mettre à jour les informations
                $stmt = $pdo->prepare("UPDATE utilisateurs SET nom = ?, email = ?, bio = ?, date_modification = NOW() WHERE id = ?");
                $stmt->execute([$nom, $email, $bio, $user_id]);
                
                // Mettre à jour la session
                $_SESSION['user_name'] = $nom;
                $_SESSION['user_email'] = $email;
                
                $profile_message = "✅ Profil mis à jour avec succès !";
                
                // Recharger les informations
                $stmt = $pdo->prepare("SELECT id, nom, email, avatar, bio FROM utilisateurs WHERE id = ?");
                $stmt->execute([$user_id]);
                $current_user = $stmt->fetch();
            }
        } catch(PDOException $e) {
            $profile_error = "❌ Erreur lors de la mise à jour : " . $e->getMessage();
        }
    }
}

// Gestion du changement de mot de passe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    $validationErrors = [];
    
    if (empty($current_password)) $validationErrors[] = "Le mot de passe actuel est obligatoire.";
    if (empty($new_password)) $validationErrors[] = "Le nouveau mot de passe est obligatoire.";
    if (empty($confirm_password)) $validationErrors[] = "La confirmation du mot de passe est obligatoire.";
    if ($new_password !== $confirm_password) $validationErrors[] = "Les nouveaux mots de passe ne correspondent pas.";
    if (strlen($new_password) < 6) $validationErrors[] = "Le nouveau mot de passe doit contenir au moins 6 caractères.";
    
    if (!empty($validationErrors)) {
        $profile_error = implode('<br>', $validationErrors);
    } else {
        try {
            // Vérifier le mot de passe actuel
            $stmt = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($current_password, $user['mot_de_passe'])) {
                // Mettre à jour le mot de passe
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ?, date_modification = NOW() WHERE id = ?");
                $stmt->execute([$hashed_password, $user_id]);
                
                $profile_message = "✅ Mot de passe changé avec succès !";
            } else {
                $profile_error = "❌ Le mot de passe actuel est incorrect.";
            }
        } catch(PDOException $e) {
            $profile_error = "❌ Erreur lors du changement de mot de passe : " . $e->getMessage();
        }
    }
}

// ============================================
// FONCTION POUR CALCULER LA NOTE DU RÉDACTEUR
// ============================================
function calculerNoteRedacteur($user_id, $pdo) {
    $note = 0;
    $max_note = 20;
    $details = [];
    
    // 1. NOMBRE D'ARTICLES (max 4 points)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as nb_articles 
        FROM articles 
        WHERE id_redacteur = ? AND statut = 'publie'
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    $nb_articles = $result['nb_articles'];
    
    if ($nb_articles >= 20) {
        $points_articles = 4;
    } elseif ($nb_articles >= 15) {
        $points_articles = 3;
    } elseif ($nb_articles >= 10) {
        $points_articles = 2.5;
    } elseif ($nb_articles >= 5) {
        $points_articles = 2;
    } elseif ($nb_articles >= 3) {
        $points_articles = 1.5;
    } elseif ($nb_articles >= 1) {
        $points_articles = 1;
    } else {
        $points_articles = 0;
    }
    
    $note += $points_articles;
    $details[] = "📊 Articles publiés: $nb_articles article(s) = $points_articles/4 pts";
    
    // 2. LONGUEUR MOYENNE DES ARTICLES (max 4 points)
    $stmt = $pdo->prepare("
        SELECT AVG(LENGTH(contenu)) as longueur_moyenne 
        FROM articles 
        WHERE id_redacteur = ? AND statut = 'publie'
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    $longueur_moyenne = $result['longueur_moyenne'] ?: 0;
    
    if ($longueur_moyenne >= 5000) {
        $points_longueur = 4;
    } elseif ($longueur_moyenne >= 3000) {
        $points_longueur = 3;
    } elseif ($longueur_moyenne >= 2000) {
        $points_longueur = 2.5;
    } elseif ($longueur_moyenne >= 1000) {
        $points_longueur = 2;
    } elseif ($longueur_moyenne >= 500) {
        $points_longueur = 1;
    } else {
        $points_longueur = 0;
    }
    
    $note += $points_longueur;
    $longueur_moyenne_arrondie = round($longueur_moyenne);
    $details[] = "📝 Longueur moyenne: $longueur_moyenne_arrondie caractères = $points_longueur/4 pts";
    
    // 3. RÉGULARITÉ DE PUBLICATION (max 4 points)
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as nb_articles,
            DATEDIFF(MAX(date_publication_reelle), MIN(date_publication_reelle)) + 1 as jours_activite,
            AVG(nb_vues) as moy_vues,
            SUM(nb_vues) as total_vues
        FROM articles 
        WHERE id_redacteur = ? AND statut = 'publie' 
        AND date_publication_reelle IS NOT NULL
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    
    $nb_articles_reg = $result['nb_articles'];
    $jours_activite = $result['jours_activite'] ?: 1;
    $frequence = $jours_activite > 0 ? $nb_articles_reg / $jours_activite : 0;
    
    if ($frequence >= 0.5) { // 1 article tous les 2 jours
        $points_regularite = 4;
    } elseif ($frequence >= 0.3) { // 1 article tous les 3 jours
        $points_regularite = 3;
    } elseif ($frequence >= 0.2) { // 1 article tous les 5 jours
        $points_regularite = 2.5;
    } elseif ($frequence >= 0.1) { // 1 article tous les 10 jours
        $points_regularite = 2;
    } elseif ($frequence >= 0.05) { // 1 article tous les 20 jours
        $points_regularite = 1;
    } else {
        $points_regularite = 0;
    }
    
    $note += $points_regularite;
    $frequence_arrondie = round($frequence, 2);
    $details[] = "📅 Régularité: $frequence_arrondie article/jour = $points_regularite/4 pts";
    
    // 4. TAUX DE VALIDATION (max 4 points)
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN valide = 'approuve' THEN 1 ELSE 0 END) as approuves,
            SUM(CASE WHEN valide = 'rejete' THEN 1 ELSE 0 END) as rejetes
        FROM articles 
        WHERE id_redacteur = ?
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    
    $total_soumis = $result['total'] ?: 1;
    $approuves = $result['approuves'] ?: 0;
    $rejetes = $result['rejetes'] ?: 0;
    $taux_validation = $total_soumis > 0 ? ($approuves / $total_soumis) * 100 : 0;
    
    if ($taux_validation >= 90) {
        $points_validation = 4;
    } elseif ($taux_validation >= 80) {
        $points_validation = 3.5;
    } elseif ($taux_validation >= 70) {
        $points_validation = 3;
    } elseif ($taux_validation >= 60) {
        $points_validation = 2.5;
    } elseif ($taux_validation >= 50) {
        $points_validation = 2;
    } elseif ($taux_validation >= 40) {
        $points_validation = 1.5;
    } elseif ($taux_validation >= 30) {
        $points_validation = 1;
    } else {
        $points_validation = 0.5;
    }
    
    $note += $points_validation;
    $taux_validation_arrondi = round($taux_validation, 1);
    $details[] = "✅ Validation: $taux_validation_arrondi% ($approuves/$total_soumis) = $points_validation/4 pts";
    
    // 5. ENGAGEMENT (VUES ET COMMENTAIRES) (max 4 points)
    $stmt = $pdo->prepare("
        SELECT 
            SUM(nb_vues) as total_vues,
            AVG(nb_vues) as moy_vues_article
        FROM articles 
        WHERE id_redacteur = ? AND statut = 'publie'
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    
    $total_vues = $result['total_vues'] ?: 0;
    $moy_vues_article = $result['moy_vues_article'] ?: 0;
    
    // Pour les vues totales
    if ($total_vues >= 10000) {
        $points_vues = 2;
    } elseif ($total_vues >= 5000) {
        $points_vues = 1.8;
    } elseif ($total_vues >= 1000) {
        $points_vues = 1.5;
    } elseif ($total_vues >= 500) {
        $points_vues = 1.2;
    } elseif ($total_vues >= 100) {
        $points_vues = 1;
    } elseif ($total_vues >= 50) {
        $points_vues = 0.8;
    } elseif ($total_vues >= 10) {
        $points_vues = 0.5;
    } else {
        $points_vues = 0.2;
    }
    
    // Pour la moyenne de vues par article
    if ($moy_vues_article >= 500) {
        $points_moy_vues = 2;
    } elseif ($moy_vues_article >= 200) {
        $points_moy_vues = 1.5;
    } elseif ($moy_vues_article >= 100) {
        $points_moy_vues = 1.2;
    } elseif ($moy_vues_article >= 50) {
        $points_moy_vues = 1;
    } elseif ($moy_vues_article >= 20) {
        $points_moy_vues = 0.8;
    } elseif ($moy_vues_article >= 10) {
        $points_moy_vues = 0.5;
    } else {
        $points_moy_vues = 0.2;
    }
    
    $points_engagement = $points_vues + $points_moy_vues;
    $note += $points_engagement;
    
    $details[] = "👁️ Engagement: $total_vues vues totales (moy: " . round($moy_vues_article) . "/article) = $points_engagement/4 pts";
    
    // 6. BONUS: ARTICLES ÉPINGLÉS (max 0.5 points)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as nb_epingles 
        FROM articles 
        WHERE id_redacteur = ? AND epingle = 1 AND statut = 'publie'
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    $nb_epingles = $result['nb_epingles'] ?: 0;
    
    $points_epingles = min($nb_epingles * 0.1, 0.5);
    $note += $points_epingles;
    
    if ($nb_epingles > 0) {
        $details[] = "📌 Bonus articles épinglés: $nb_epingles article(s) = $points_epingles pts";
    }
    
    // Arrondir la note à 1 décimale et limiter à 20
    $note_finale = min(round($note, 1), $max_note);
    
    // Calculer la note sur 5 pour l'affichage
    $note_sur_5 = round(($note_finale / $max_note) * 5, 1);
    
    // Déterminer la mention
    if ($note_finale >= 18) {
        $mention = "Excellent";
        $couleur_note = "#27ae60"; // Vert
    } elseif ($note_finale >= 16) {
        $mention = "Très bon";
        $couleur_note = "#2ecc71"; // Vert clair
    } elseif ($note_finale >= 14) {
        $mention = "Bon";
        $couleur_note = "#f39c12"; // Orange
    } elseif ($note_finale >= 12) {
        $mention = "Assez bon";
        $couleur_note = "#e67e22"; // Orange foncé
    } elseif ($note_finale >= 10) {
        $mention = "Passable";
        $couleur_note = "#e74c3c"; // Rouge clair
    } else {
        $mention = "À améliorer";
        $couleur_note = "#c0392b"; // Rouge foncé
    }
    
    return [
        'note_sur_20' => $note_finale,
        'note_sur_5' => $note_sur_5,
        'mention' => $mention,
        'couleur_note' => $couleur_note,
        'details' => $details,
        'statistiques' => [
            'nb_articles' => $nb_articles,
            'longueur_moyenne' => round($longueur_moyenne),
            'frequence' => round($frequence, 2),
            'taux_validation' => round($taux_validation, 1),
            'total_vues' => $total_vues,
            'moy_vues_article' => round($moy_vues_article),
            'nb_epingles' => $nb_epingles
        ]
    ];
}

// Calculer la note du rédacteur connecté
$note_redacteur = calculerNoteRedacteur($_SESSION['user_id'], $pdo);

// ============================================
// PARAMÈTRES DE PAGINATION ET RECHERCHE
// ============================================
$items_per_page = 10;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($current_page < 1) $current_page = 1;
$offset = ($current_page - 1) * $items_per_page;

// Récupérer les paramètres de recherche
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_category = isset($_GET['search_category']) ? (int)$_GET['search_category'] : 0;
$search_status = isset($_GET['search_status']) ? $_GET['search_status'] : '';

// VÉRIFIER ET PUBLIER LES ARTICLES PROGRAMMÉS À CHAQUE CHARGEMENT
if (rand(1, 10) === 1) { // 10% de chance à chaque chargement
    $articlesPublished = publishScheduledArticles();
    if ($articlesPublished > 0) {
        error_log("Publication automatique: $articlesPublished article(s) publié(s) lors du chargement de la page");
    }
}

$success = '';
$error = '';
$article_id = null;

// ============================================
// GESTION DU CHANGEMENT D'ÉPINGLAGE
// ============================================
if (isset($_GET['toggle_pin'])) {
    $article_id = (int)$_GET['toggle_pin'];
    $page = isset($_GET['page']) ? (int)$_GET['page'] : $current_page;
    
    if ($article_id > 0) {
        try {
            // Vérifier que l'article appartient bien au rédacteur
            $stmt = $pdo->prepare("SELECT id, titre, epingle FROM articles WHERE id = ? AND id_redacteur = ?");
            $stmt->execute([$article_id, $_SESSION['user_id']]);
            $article = $stmt->fetch();
            
            if ($article) {
                // Inverser l'état d'épinglage
                $new_pinned_state = $article['epingle'] ? 0 : 1;
                
                // Mettre à jour le champ épinglé
                $stmt = $pdo->prepare("UPDATE articles SET epingle = ?, date_modification = NOW() WHERE id = ? AND id_redacteur = ?");
                $stmt->execute([$new_pinned_state, $article_id, $_SESSION['user_id']]);
                
                if ($stmt->rowCount() > 0) {
                    $action = $new_pinned_state ? 'épinglé' : 'désépinglé';
                    $success = "✅ Article \"" . htmlspecialchars($article['titre']) . "\" $action avec succès !";
                    
                    header("Location: redacteur.php?success=" . urlencode($success) . "&page=" . $page);
                    exit();
                }
            } else {
                $error = "❌ Vous n'êtes pas autorisé à modifier cet article.";
            }
        } catch(PDOException $e) {
            $error = "❌ Erreur lors de l'épinglage : " . $e->getMessage();
        }
    }
}

// ============================================
// GESTION DE L'AJOUT/MODIFICATION D'ARTICLE
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Détection du type d'action
    $action = '';
    if (isset($_POST['ajouter_article'])) {
        $action = 'ajouter';
        error_log("=== ACTION DÉTECTÉE: AJOUTER ARTICLE ===");
    } elseif (isset($_POST['modifier_article'])) {
        $action = 'modifier';
        error_log("=== ACTION DÉTECTÉE: MODIFIER ARTICLE ===");
    }
    
    // Récupération des données
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $contenu = trim($_POST['contenu'] ?? '');
    $categorie_id = isset($_POST['categorie_id']) ? (int)$_POST['categorie_id'] : 0;
    $date_publication = $_POST['date_publication'] ?? '';
    $heure_publication = $_POST['heure_publication'] ?? '';
    $article_id = isset($_POST['article_id']) ? (int)$_POST['article_id'] : 0;
    $action_type = $_POST['action_type'] ?? 'soumettre'; // 'soumettre' ou 'programmer'
    
    // Debug
    error_log("=== DONNÉES DU FORMULAIRE ===");
    error_log("Action: $action");
    error_log("Action Type: $action_type");
    error_log("Titre: $titre");
    error_log("Description: $description");
    error_log("Contenu (premiers 100 caractères): " . substr($contenu, 0, 100));
    error_log("Catégorie ID: $categorie_id");
    error_log("Date publication: $date_publication");
    error_log("Heure publication: $heure_publication");
    error_log("Article ID: $article_id");
    
    // Validation
    $validationErrors = [];
    
    if (empty($titre)) $validationErrors[] = "Le titre est obligatoire.";
    if (empty($description)) $validationErrors[] = "La description est obligatoire.";
    if (empty($contenu) || $contenu === '<p><br data-mce-bogus=\"1\"></p>') {
        $validationErrors[] = "Le contenu est obligatoire.";
    }
    if ($categorie_id <= 0) $validationErrors[] = "Veuillez sélectionner une catégorie.";
    
    // Validation spécifique pour la programmation
    if ($action_type === 'programmer' && (empty($date_publication) || empty($heure_publication))) {
        $validationErrors[] = "Pour programmer un article, veuillez spécifier une date et une heure.";
    }
    
    if (!empty($validationErrors)) {
        $error = implode('<br>', $validationErrors);
        error_log("Erreurs de validation: " . $error);
    } else {
        try {
            // Vérifier la structure de la table
            error_log("=== VÉRIFICATION DE LA TABLE ARTICLES ===");
            $stmt = $pdo->query("DESCRIBE articles");
            $columns = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
            error_log("Colonnes disponibles: " . implode(', ', $columns));
            
            // Déterminer le statut et les dates
            $statut = 'en_attente';
            $date_publication_programmee = null;
            $date_publication_reelle = null;
            
            // IMPORTANT: GESTION DES DATES - CORRECTION DU BUG
            if ($action_type === 'programmer') {
                // Publication programmée
                $date_publication_programmee = $date_publication . ' ' . $heure_publication . ':00';
                $statut = 'programme';
                
                // Pour les articles programmés, on remplit date_publication_reelle avec la date programmée
                $date_publication_reelle = $date_publication_programmee;
                
                // Vérifier que la date n'est pas dans le passé
                if (strtotime($date_publication_programmee) < time()) {
                    $error = "La date de publication programmée doit être dans le futur.";
                    error_log("Erreur: Date dans le passé: $date_publication_programmee");
                } else {
                    error_log("Mode: PUBLICATION PROGRAMMÉE - Date: $date_publication_programmee, Statut: $statut, Date réelle: $date_publication_reelle");
                }
            } else {
                // Publication immédiate (soumettre)
                // ICI EST LA CORRECTION: date_publication_reelle doit avoir la date actuelle
                $date_publication_reelle = date('Y-m-d H:i:s'); // Date actuelle
                $statut = 'en_attente';
                error_log("Mode: SOUMISSION IMMÉDIATE - Statut: $statut, Date réelle: $date_publication_reelle");
            }
            
            if (empty($error)) {
                $pdo->beginTransaction();
                
                if ($action === 'ajouter') {
                    // NOUVEL ARTICLE
                    error_log("=== CRÉATION D'UN NOUVEL ARTICLE ===");
                    
                    // Vérifier si la colonne valide existe
                    $hasValide = in_array('valide', $columns);
                    
                    if ($hasValide) {
                        $sql = "INSERT INTO articles 
                                (titre, description, contenu, categorie_id, id_redacteur, 
                                 date_creation, date_modification,
                                 date_publication_programmee, date_publication_reelle, statut, valide, epingle) 
                                VALUES (?, ?, ?, ?, ?, NOW(), NOW(), ?, ?, ?, 'en_attente', 0)";
                        $params = [$titre, $description, $contenu, $categorie_id, $_SESSION['user_id'],
                                  $date_publication_programmee, $date_publication_reelle, $statut];
                    } else {
                        $sql = "INSERT INTO articles 
                                (titre, description, contenu, categorie_id, id_redacteur, 
                                 date_creation, date_modification,
                                 date_publication_programmee, date_publication_reelle, statut, epingle) 
                                VALUES (?, ?, ?, ?, ?, NOW(), NOW(), ?, ?, ?, 0)";
                        $params = [$titre, $description, $contenu, $categorie_id, $_SESSION['user_id'],
                                  $date_publication_programmee, $date_publication_reelle, $statut];
                    }
                    
                    error_log("SQL d'insertion: $sql");
                    error_log("Params: " . print_r($params, true));
                    
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    
                    $article_id = $pdo->lastInsertId();
                    
                    // Message de succès personnalisé
                    if ($action_type === 'programmer') {
                        $success = "✅ Article programmé pour le " . date('d/m/Y à H:i', strtotime($date_publication_programmee)) . " !";
                    } else {
                        $success = "✅ Article soumis avec succès ! Il est maintenant en attente de validation.";
                    }
                    
                    error_log("SUCCÈS: Article créé avec ID: $article_id, Statut: $statut, Date programmée: $date_publication_programmee, Date réelle: $date_publication_reelle");
                    
                } elseif ($action === 'modifier') {
                    // MODIFICATION D'ARTICLE EXISTANT
                    error_log("=== MODIFICATION D'ARTICLE EXISTANT ===");
                    
                    // Vérifier que l'article appartient bien au rédacteur
                    $stmt = $pdo->prepare("SELECT id, statut, date_publication_reelle, date_publication_programmee, valide, epingle 
                                          FROM articles 
                                          WHERE id = ? AND id_redacteur = ?");
                    $stmt->execute([$article_id, $_SESSION['user_id']]);
                    $existingArticle = $stmt->fetch();
                    
                    if ($existingArticle) {
                        error_log("Article existant: ID={$existingArticle['id']}, Statut={$existingArticle['statut']}, Validé={$existingArticle['valide']}, Date réelle={$existingArticle['date_publication_reelle']}");
                        
                        // IMPORTANT: GESTION DES ARTICLES REJETÉS
                        if ($existingArticle['valide'] === 'rejete') {
                            error_log("Article rejeté détecté - Traitement spécial");
                            
                            // Déterminer le statut selon l'option choisie
                            if ($action_type === 'programmer') {
                                $statut = 'programme';
                                $date_publication_programmee = $date_publication . ' ' . $heure_publication . ':00';
                                $date_publication_reelle = $date_publication_programmee;
                                error_log("Article rejeté reprogrammé: Nouveau statut=programme, Date: $date_publication_programmee");
                            } else {
                                $statut = 'en_attente';
                                $date_publication_programmee = null;
                                // IMPORTANT: Pour les articles rejetés qui sont resoumis immédiatement
                                // On garde la date de publication réelle existante ou on met la date actuelle
                                if ($existingArticle['date_publication_reelle']) {
                                    $date_publication_reelle = $existingArticle['date_publication_reelle'];
                                } else {
                                    $date_publication_reelle = date('Y-m-d H:i:s');
                                }
                                error_log("Article rejeté resoumis: Nouveau statut=en_attente, Date réelle: $date_publication_reelle");
                            }
                        } else {
                            // Si l'article n'est pas rejeté, traitement normal
                            if ($action_type === 'programmer') {
                                $statut = 'programme';
                                $date_publication_programmee = $date_publication . ' ' . $heure_publication . ':00';
                                $date_publication_reelle = $date_publication_programmee;
                                error_log("Modification: Nouveau statut=programme (programmé)");
                            } else {
                                // Si c'est un article déjà publié, on garde son statut actuel
                                $current_statut = $existingArticle['statut'];
                                if ($current_statut === 'publie') {
                                    $statut = $current_statut;
                                    // Pour les articles déjà publiés, on garde la date de publication existante
                                    if ($existingArticle['date_publication_reelle']) {
                                        $date_publication_reelle = $existingArticle['date_publication_reelle'];
                                    }
                                    error_log("Article déjà publié: Garde statut=$statut, Date réelle: $date_publication_reelle");
                                } else {
                                    $statut = 'en_attente';
                                    // Pour les articles en attente, on met la date actuelle
                                    $date_publication_reelle = date('Y-m-d H:i:s');
                                    error_log("Article modifié: Nouveau statut=en_attente, Date réelle: $date_publication_reelle");
                                }
                            }
                        }
                        
                        // Si on passe d'un statut programmé à un statut non programmé
                        if ($existingArticle['statut'] === 'programme' && $action_type !== 'programmer' && $existingArticle['valide'] !== 'rejete') {
                            $date_publication_programmee = null;
                        }
                        
                        // Vérifier si la colonne date_modification existe
                        $hasDateModification = in_array('date_modification', $columns);
                        $hasValide = in_array('valide', $columns);
                        
                        // Gestion du champ valide
                        $valide_update = '';
                        $valide_value = '';
                        
                        if ($hasValide) {
                            // Si l'article est rejeté, on le passe en "en_attente" de validation
                            if ($existingArticle['valide'] === 'rejete') {
                                $valide_update = ", valide = 'en_attente'";
                                $valide_value = 'en_attente';
                                error_log("Article rejeté: valide passé de 'rejete' à 'en_attente'");
                            } elseif ($action_type === 'programmer' && $existingArticle['valide'] !== 'rejete') {
                                // Si on programme l'article, on met en attente de validation
                                $valide_update = ", valide = 'en_attente'";
                                $valide_value = 'en_attente';
                            } elseif ($statut === 'en_attente' && $existingArticle['valide'] !== 'rejete') {
                                // Si l'article passe en 'en_attente', on réinitialise la validation
                                $valide_update = ", valide = 'en_attente'";
                                $valide_value = 'en_attente';
                            }
                        }
                        
                        // Construction de la requête SQL de mise à jour
                        $update_fields = "titre = ?, description = ?, contenu = ?, categorie_id = ?, ";
                        
                        if ($hasDateModification) {
                            $update_fields .= "date_modification = NOW(), ";
                        }
                        
                        $update_fields .= "date_publication_programmee = ?, date_publication_reelle = ?, statut = ? $valide_update";
                        
                        $sql = "UPDATE articles SET $update_fields WHERE id = ? AND id_redacteur = ?";
                        
                        error_log("SQL de mise à jour: $sql");
                        error_log("Params de mise à jour: Statut=$statut, DateProg=" . ($date_publication_programmee ?: 'NULL') . 
                                 ", DateReelle=" . ($date_publication_reelle ?: 'NULL') . ", Valide=$valide_value");
                        
                        $stmt = $pdo->prepare($sql);
                        
                        // Préparer les paramètres
                        $update_params = [
                            $titre, 
                            $description, 
                            $contenu, 
                            $categorie_id,
                            $date_publication_programmee, 
                            $date_publication_reelle,
                            $statut,
                            $article_id,
                            $_SESSION['user_id']
                        ];
                        
                        $stmt->execute($update_params);
                        
                        $rowsAffected = $stmt->rowCount();
                        error_log("Lignes affectées par la mise à jour: $rowsAffected");
                        
                        if ($rowsAffected > 0) {
                            // Message de succès personnalisé
                            if ($action_type === 'programmer') {
                                $success = "✅ Article modifié et programmé pour le " . date('d/m/Y à H:i', strtotime($date_publication_programmee)) . " !";
                                if ($existingArticle['valide'] === 'rejete') {
                                    $success .= " L'article précédemment rejeté a été resoumis en attente de validation.";
                                }
                            } elseif ($existingArticle['valide'] === 'rejete') {
                                $success = "✅ Article précédemment rejeté a été modifié et resoumis en attente de validation !";
                            } else {
                                $success = "✅ Article modifié avec succès !";
                            }
                            
                            error_log("SUCCÈS: Article modifié avec ID: $article_id, Nouveau statut: $statut, Date programmée: $date_publication_programmee, Date réelle: $date_publication_reelle, Valide: $valide_value");
                        } else {
                            $error = "❌ Vous n'êtes pas autorisé à modifier cet article ou l'article n'existe pas.";
                            error_log("ERREUR: Aucune ligne affectée - article non trouvé ou non autorisé");
                        }
                        
                    } else {
                        $error = "❌ Vous n'êtes pas autorisé à modifier cet article.";
                        error_log("ERREUR: Article $article_id non trouvé ou n'appartient pas à l'utilisateur");
                    }
                }
                
                // GESTION DES MÉDIAS SUPPRIMÉS (uniquement si succès)
                if (empty($error) && $article_id > 0 && isset($_POST['medias_supprimes']) && !empty($_POST['medias_supprimes'])) {
                    $mediasSupprimes = explode(',', $_POST['medias_supprimes']);
                    error_log("Médias à supprimer: " . count($mediasSupprimes));
                    
                    foreach ($mediasSupprimes as $mediaId) {
                        $mediaId = (int)$mediaId;
                        if ($mediaId > 0) {
                            // Récupérer le chemin du fichier
                            $stmt = $pdo->prepare("SELECT chemin FROM medias WHERE id = ? AND id_article = ?");
                            $stmt->execute([$mediaId, $article_id]);
                            $media = $stmt->fetch();
                            
                            if ($media && file_exists($media['chemin'])) {
                                unlink($media['chemin']);
                                error_log("Fichier supprimé: " . $media['chemin']);
                            }
                            
                            // Supprimer de la base de données
                            $stmt = $pdo->prepare("DELETE FROM medias WHERE id = ? AND id_article = ?");
                            $stmt->execute([$mediaId, $article_id]);
                        }
                    }
                }
                
                // GESTION DE L'UPLOAD DES NOUVEAUX MÉDIAS (uniquement si succès)
                if (empty($error) && $article_id > 0) {
                    // Images
                    if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
                        $images = $_FILES['images'];
                        for ($i = 0; $i < count($images['name']); $i++) {
                            if ($images['error'][$i] === UPLOAD_ERR_OK) {
                                uploadMedia($images, $i, $article_id, 'image', $pdo);
                            }
                        }
                    }
                    
                    // Vidéos
                    if (isset($_FILES['videos']) && !empty($_FILES['videos']['name'][0])) {
                        $videos = $_FILES['videos'];
                        for ($i = 0; $i < count($videos['name']); $i++) {
                            if ($videos['error'][$i] === UPLOAD_ERR_OK) {
                                uploadMedia($videos, $i, $article_id, 'video', $pdo);
                            }
                        }
                    }
                }
                
                if (empty($error)) {
                    $pdo->commit();
                    
                    // Redirection pour éviter le rechargement du formulaire
                    if ($action === 'ajouter') {
                        header("Location: redacteur.php?success=" . urlencode($success));
                        exit();
                    } elseif ($success) {
                        header("Location: redacteur.php?editer_article=" . $article_id . "&success=" . urlencode($success));
                        exit();
                    }
                } else {
                    $pdo->rollBack();
                }
            }
            
        } catch(PDOException $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "❌ Erreur base de données : " . $e->getMessage();
            error_log("ERREUR PDO: " . $e->getMessage());
            error_log("Trace: " . $e->getTraceAsString());
        } catch(Exception $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "❌ Erreur : " . $e->getMessage();
            error_log("ERREUR: " . $e->getMessage());
        }
    }
}

// ============================================
// FONCTION D'UPLOAD DES MÉDIAS
// ============================================
function uploadMedia($fileArray, $index, $article_id, $type, $pdo) {
    $fileTmpPath = $fileArray['tmp_name'][$index];
    $fileName = $fileArray['name'][$index];
    $fileSize = $fileArray['size'][$index];
    $fileError = $fileArray['error'][$index];
    
    if ($fileError !== UPLOAD_ERR_OK) {
        error_log("Erreur upload fichier $fileName: $fileError");
        return false;
    }
    
    // Vérifier les types autorisés
    if ($type === 'image') {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/jpg'];
        $uploadDir = 'uploads/images/';
        $maxSize = 5 * 1024 * 1024;
    } else {
        $allowedTypes = ['video/mp4', 'video/webm', 'video/ogg'];
        $uploadDir = 'uploads/videos/';
        $maxSize = 20 * 1024 * 1024;
    }
    
    // Vérifier la taille
    if ($fileSize > $maxSize) {
        error_log("Fichier trop volumineux: $fileName");
        return false;
    }
    
    // Vérifier le type MIME
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $fileTmpPath);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedTypes)) {
        error_log("Type de fichier non autorisé: $mimeType");
        return false;
    }
    
    // Créer le dossier s'il n'existe pas
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Générer un nom unique
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $newFileName = uniqid() . '_' . time() . '.' . $fileExtension;
    $destPath = $uploadDir . $newFileName;
    
    // Déplacer le fichier
    if (move_uploaded_file($fileTmpPath, $destPath)) {
        chmod($destPath, 0644);
        
        // Enregistrer dans la base de données
        $stmt = $pdo->prepare("
            INSERT INTO medias 
            (id_article, nom_fichier, type_media, chemin, taille, date_upload) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([$article_id, $fileName, $type, $destPath, $fileSize]);
        
        return true;
    }
    
    return false;
}

// ============================================
// GESTION DE LA SUPPRESSION D'ARTICLE
// ============================================
if (isset($_GET['supprimer_article'])) {
    $article_id = (int)$_GET['supprimer_article'];
    $page = isset($_GET['page']) ? (int)$_GET['page'] : $current_page;
    
    if ($article_id > 0) {
        try {
            // Vérifier que l'article appartient bien au rédacteur
            $stmt = $pdo->prepare("SELECT id FROM articles WHERE id = ? AND id_redacteur = ?");
            $stmt->execute([$article_id, $_SESSION['user_id']]);
            
            if ($stmt->fetch()) {
                // Supprimer les médias associés
                $stmt = $pdo->prepare("SELECT chemin FROM medias WHERE id_article = ?");
                $stmt->execute([$article_id]);
                $medias = $stmt->fetchAll();
                
                foreach ($medias as $media) {
                    if (file_exists($media['chemin'])) {
                        unlink($media['chemin']);
                    }
                }
                
                // Supprimer les enregistrements de médias
                $stmt = $pdo->prepare("DELETE FROM medias WHERE id_article = ?");
                $stmt->execute([$article_id]);
                
                // Supprimer l'article
                $stmt = $pdo->prepare("DELETE FROM articles WHERE id = ? AND id_redacteur = ?");
                $stmt->execute([$article_id, $_SESSION['user_id']]);
                
                $success = "✅ Article supprimé avec succès !";
                
                header("Location: redacteur.php?success=" . urlencode($success) . "&page=" . $page);
                exit();
            } else {
                $error = "❌ Vous n'êtes pas autorisé à supprimer cet article.";
            }
        } catch(PDOException $e) {
            $error = "❌ Erreur lors de la suppression : " . $e->getMessage();
        }
    }
//     $from_admin_tab = isset($_GET['from_admin_tab']) ? (int)$_GET['from_admin_tab'] : 0;

// // Dans la redirection après suppression, ajoutez :
// if ($from_admin_tab) {
//     header("Location: admin.php?tab=create_article");
//     exit();
// }
}

// ============================================
// PRÉPARATION POUR L'ÉDITION D'ARTICLE
// ============================================
$articleToEdit = null;
$mediasArticle = [];
if (isset($_GET['editer_article'])) {
    $article_id = (int)$_GET['editer_article'];
    
    if ($article_id > 0) {
        try {
            // Récupérer l'article
            $stmt = $pdo->prepare("
                SELECT a.*, c.nom as categorie_nom 
                FROM articles a 
                LEFT JOIN categories c ON a.categorie_id = c.id 
                WHERE a.id = ? AND a.id_redacteur = ?
            ");
            $stmt->execute([$article_id, $_SESSION['user_id']]);
            $articleToEdit = $stmt->fetch();
            
            // Récupérer les médias de l'article
            if ($articleToEdit) {
                $stmt = $pdo->prepare("SELECT * FROM medias WHERE id_article = ? ORDER BY type_media, id");
                $stmt->execute([$article_id]);
                $mediasArticle = $stmt->fetchAll();
            }
        } catch(PDOException $e) {
            $error = "❌ Erreur lors du chargement de l'article : " . $e->getMessage();
        }
    }
}

// Récupérer le message de succès depuis l'URL si redirection
if (isset($_GET['success'])) {
    $success = htmlspecialchars(urldecode($_GET['success']));
}

// ============================================
// RÉCUPÉRATION DES DONNÉES AVEC PAGINATION ET RECHERCHE
// ============================================

// Récupérer les catégories actives
$stmt = $pdo->prepare("SELECT id, nom, couleur FROM categories WHERE statut = 'active' ORDER BY nom ASC");
$stmt->execute();
$categories = $stmt->fetchAll();

// Préparer les conditions de recherche
$search_conditions = ["a.id_redacteur = ?"];
$search_params = [$_SESSION['user_id']];
$search_sql = "";

if (!empty($search_query)) {
    $search_conditions[] = "(a.titre LIKE ? OR a.description LIKE ? OR a.contenu LIKE ?)";
    $search_param = "%" . $search_query . "%";
    $search_params[] = $search_param;
    $search_params[] = $search_param;
    $search_params[] = $search_param;
}

if ($search_category > 0) {
    $search_conditions[] = "a.categorie_id = ?";
    $search_params[] = $search_category;
}

if (!empty($search_status)) {
    if ($search_status === 'rejete') {
        // Pour les articles rejetés, on vérifie le champ valide
        $search_conditions[] = "a.valide = 'rejete'";
    } else {
        $search_conditions[] = "a.statut = ?";
        $search_params[] = $search_status;
    }
}

// Construire la requête SQL de recherche
if (!empty($search_conditions)) {
    $search_sql = " WHERE " . implode(" AND ", $search_conditions);
}

// Récupérer le nombre total d'articles du rédacteur (pour la pagination)
$count_sql = "SELECT COUNT(*) as total FROM articles a" . $search_sql;
$stmt = $pdo->prepare($count_sql);
$stmt->execute($search_params);
$total_articles_result = $stmt->fetch();
$total_articles = $total_articles_result['total'];
$total_pages = ceil($total_articles / $items_per_page);

// Vérifier que la page courante est valide
if ($current_page > $total_pages && $total_pages > 0) {
    $current_page = $total_pages;
}

// Récupérer les articles du rédacteur avec pagination et recherche
$order_sql = "ORDER BY 
        CASE a.statut 
            WHEN 'publie' THEN 1
            WHEN 'programme' THEN 2
            WHEN 'en_attente' THEN 3
            ELSE 4
        END,
        a.date_creation DESC";
        
$articles_sql = "
    SELECT a.*, c.nom as categorie_nom, c.couleur as categorie_couleur 
    FROM articles a 
    LEFT JOIN categories c ON a.categorie_id = c.id 
    $search_sql 
    $order_sql
    LIMIT ? OFFSET ?
";

// Ajouter les paramètres de pagination
$articles_params = array_merge($search_params, [$items_per_page, $offset]);

$stmt = $pdo->prepare($articles_sql);
$stmt->execute($articles_params);
$articles = $stmt->fetchAll();

// Récupérer TOUS les articles pour les statistiques
$stats_sql = "SELECT statut, valide FROM articles WHERE id_redacteur = ?";
$stmt = $pdo->prepare($stats_sql);
$stmt->execute([$_SESSION['user_id']]);
$all_articles = $stmt->fetchAll();

// Récupérer les statistiques des articles
$stats = [
    'total' => $total_articles,
    'en_attente' => 0,
    'programme' => 0,
    'publie' => 0,
    'rejete' => 0,
    'epingle' => 0
];

// Compter les statistiques correctement
foreach ($all_articles as $article) {
    $statut = $article['statut'];
    $valide = $article['valide'];
    
    // Compter les articles rejetés (basé sur le champ valide)
    if ($valide === 'rejete') {
        $stats['rejete']++;
    }
    
    // Compter les autres statuts
    if ($statut === 'en_attente') {
        $stats['en_attente']++;
    } elseif ($statut === 'programme') {
        $stats['programme']++;
    } elseif ($statut === 'publie') {
        $stats['publie']++;
    }
    
    // Compter les articles épinglés
    // $stats['epingle'] sera mis à jour plus tard
}

// Compter les articles épinglés séparément
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM articles WHERE id_redacteur = ? AND epingle = 1");
$stmt->execute([$_SESSION['user_id']]);
$epingle_result = $stmt->fetch();
$stats['epingle'] = $epingle_result['count'];

// Fonction pour générer la pagination avec recherche
function generatePagination($current_page, $total_pages, $search_params = []) {
    if ($total_pages <= 1) return '';
    
    // Construire les paramètres de recherche
    $param_string = '';
    if (!empty($search_params)) {
        $params = [];
        foreach ($search_params as $key => $value) {
            if (!empty($value)) {
                $params[] = $key . '=' . urlencode($value);
            }
        }
        if (!empty($params)) {
            $param_string = '&' . implode('&', $params);
        }
    }
    
    $pagination_html = '<div class="pagination">';
    
    // Lien Précédent
    if ($current_page > 1) {
        $pagination_html .= '<a href="?page=' . ($current_page - 1) . $param_string . '" class="pagination-btn"><i class="fas fa-chevron-left"></i> Précédent</a>';
    } else {
        $pagination_html .= '<span class="pagination-btn disabled"><i class="fas fa-chevron-left"></i> Précédent</span>';
    }
    
    // Numéros de page
    $start_page = max(1, $current_page - 2);
    $end_page = min($total_pages, $start_page + 4);
    
    if ($start_page > 1) {
        $pagination_html .= '<a href="?page=1' . $param_string . '" class="pagination-page">1</a>';
        if ($start_page > 2) {
            $pagination_html .= '<span class="pagination-dots">...</span>';
        }
    }
    
    for ($i = $start_page; $i <= $end_page; $i++) {
        if ($i == $current_page) {
            $pagination_html .= '<span class="pagination-page active">' . $i . '</span>';
        } else {
            $pagination_html .= '<a href="?page=' . $i . $param_string . '" class="pagination-page">' . $i . '</a>';
        }
    }
    
    if ($end_page < $total_pages) {
        if ($end_page < $total_pages - 1) {
            $pagination_html .= '<span class="pagination-dots">...</span>';
        }
        $pagination_html .= '<a href="?page=' . $total_pages . $param_string . '" class="pagination-page">' . $total_pages . '</a>';
    }
    
    // Lien Suivant
    if ($current_page < $total_pages) {
        $pagination_html .= '<a href="?page=' . ($current_page + 1) . $param_string . '" class="pagination-btn">Suivant <i class="fas fa-chevron-right"></i></a>';
    } else {
        $pagination_html .= '<span class="pagination-btn disabled">Suivant <i class="fas fa-chevron-right"></i></span>';
    }
    
    $pagination_html .= '</div>';
    
    return $pagination_html;
}

// Déterminer si on est en mode édition
$isEditMode = ($articleToEdit !== null);

// Construire les paramètres de recherche pour la pagination
$search_pagination_params = [
    'search' => $search_query,
    'search_category' => $search_category,
    'search_status' => $search_status,
    'editer_article' => isset($_GET['editer_article']) ? $_GET['editer_article'] : ''
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $isEditMode ? 'Modifier Article' : 'Nouvel Article'; ?> - Espace Rédacteur</title>
    <!-- TinyMCE pour l'éditeur de texte -->
    <script src="https://cdn.tiny.cloud/1/qftcal7nla15747e2yzon27k3rwkr4uvirs5c5pjnurxc5hu/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Century Gothic;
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
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-welcome {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 16px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background-color: #3498db;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
        }
        
        .nav-links {
            display: flex;
            gap: 15px;
            margin-left: 30px;
        }
        
        .nav-link {
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
            transition: background-color 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .nav-link:hover {
            background-color: rgba(255,255,255,0.1);
        }
        
        .nav-link.active {
            background-color: #3498db;
        }
        
        .logout-btn {
            background-color: #e74c3c;
            color: white;
            border: none;
            padding: 8px 15px;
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
        
        .logout-btn:hover {
            background-color: #c0392b;
            transform: translateY(-2px);
        }
        
        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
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
            cursor: pointer;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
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
        
        .stat-total .number { color: #2c3e50; }
        .stat-en_attente .number { color: #f39c12; }
        .stat-programme .number { color: #3498db; }
        .stat-publie .number { color: #2ecc71; }
        .stat-rejete .number { color: #e74c3c; }
        .stat-epingle .number { color: #9b59b6; }
        
        .main-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-top: 20px;
        }
        
        @media (max-width: 1024px) {
            .main-content {
                grid-template-columns: 1fr;
            }
        }
        
        .card {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            border: 1px solid #eef1f5;
        }
        
        .card h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .card h2 i {
            color: #3498db;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 600;
            font-size: 14px;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e6ed;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
            background-color: #f8f9fa;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #3498db;
            background-color: white;
            box-shadow: 0 0 0 4px rgba(52, 152, 219, 0.1);
        }
        
        textarea.form-control {
            min-height: 100px;
            resize: vertical;
            font-family: inherit;
        }
        
        .tox-tinymce {
            border-radius: 8px !important;
            border: 2px solid #e0e6ed !important;
            margin-top: 5px;
        }
        
        .media-upload-section {
            margin: 20px 0;
            padding: 20px;
            background-color: #f8f9fa;
            border-radius: 8px;
            border: 2px dashed #3498db;
        }
        
        .media-preview {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .media-item {
            position: relative;
            border-radius: 8px;
            overflow: hidden;
            background-color: white;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .media-item:hover {
            transform: translateY(-5px);
        }
        
        .media-item img, .media-item video {
            width: 100%;
            height: 150px;
            object-fit: cover;
            display: block;
        }
        
        .media-info {
            padding: 10px;
            font-size: 12px;
            color: #666;
            word-break: break-all;
        }
        
        .remove-media {
            position: absolute;
            top: 5px;
            right: 5px;
            background-color: #e74c3c;
            color: white;
            border: none;
            width: 25px;
            height: 25px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
        }
        
        .remove-media:hover {
            background-color: #c0392b;
        }
        
        .file-upload {
            margin-top: 15px;
        }
        
        .file-upload label {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            background-color: white;
            border: 2px solid #3498db;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            justify-content: center;
            color: #3498db;
            font-weight: 600;
        }
        
        .file-upload label:hover {
            background-color: #e3f2fd;
        }
        
        .file-upload input[type="file"] {
            display: none;
        }
        
        .file-list {
            margin-top: 10px;
            font-size: 14px;
            color: #666;
        }
        
        .publish-options {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }
        
        .datetime-group {
            display: flex;
            gap: 15px;
            margin-top: 10px;
        }
        
        .datetime-group .form-control {
            flex: 1;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        
        .action-buttons-group {
            display: flex;
            gap: 10px;
            flex: 1;
        }
        
        .btn {
            padding: 15px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border: none;
            flex: 1;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 7px 14px rgba(0,0,0,0.1);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
        }
        
        .btn-success {
            background: linear-gradient(135deg, #27ae60 0%, #219653 100%);
            color: white;
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%);
            color: white;
        }
        
        .btn-warning {
            background: linear-gradient(135deg, #f39c12 0%, #d68910 100%);
            color: white;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
        }
        
        .btn-small {
            padding: 10px 15px;
            font-size: 14px;
            flex: 0;
        }
        
        .articles-list {
            max-height: 700px;
            overflow-y: auto;
            padding-right: 10px;
        }
        
        .articles-list::-webkit-scrollbar {
            width: 6px;
        }
        
        .articles-list::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        .articles-list::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 10px;
        }
        
        .article-item {
            padding: 20px;
            border-bottom: 1px solid #eef1f5;
            transition: all 0.3s ease;
            border-radius: 8px;
            margin-bottom: 10px;
            background-color: #f8f9fa;
            cursor: pointer;
        }
        
        .article-item:hover {
            background-color: white;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        
        .article-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        
        .article-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }
        
        .article-titre {
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
            flex: 1;
        }
        
        .article-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .action-btn {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            text-decoration: none;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: white;
        }
        
        .view-btn {
            background-color: #3498db;
        }
        
        .view-btn:hover {
            background-color: #2980b9;
        }
        
        .edit-btn {
            background-color: #f39c12;
        }
        
        .edit-btn:hover {
            background-color: #d68910;
        }
        
        .delete-btn {
            background-color: #e74c3c;
        }
        
        .delete-btn:hover {
            background-color: #c0392b;
        }
        
        .pin-btn {
            background-color: #9b59b6;
        }
        
        .pin-btn:hover {
            background-color: #8e44ad;
        }
        
        .unpin-btn {
            background-color: #95a5a6;
        }
        
        .unpin-btn:hover {
            background-color: #7f8c8d;
        }
        
        .article-meta {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 10px;
            font-size: 13px;
            color: #7f8c8d;
        }
        
        .category-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            color: white;
        }
        
        .article-description {
            color: #666;
            font-size: 14px;
            line-height: 1.5;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .article-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .article-statut {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .statut-en_attente { 
            background-color: rgba(243, 156, 18, 0.1); 
            color: #f39c12; 
            border: 1px solid rgba(243, 156, 18, 0.2);
        }
        
        .statut-programme { 
            background-color: rgba(52, 152, 219, 0.1); 
            color: #3498db; 
            border: 1px solid rgba(52, 152, 219, 0.2);
        }
        
        .statut-publie { 
            background-color: rgba(46, 204, 113, 0.1); 
            color: #2ecc71; 
            border: 1px solid rgba(46, 204, 113, 0.2);
        }
        
        .statut-rejete { 
            background-color: rgba(231, 76, 60, 0.1); 
            color: #e74c3c; 
            border: 1px solid rgba(231, 76, 60, 0.2);
        }
        
        .article-date {
            font-size: 12px;
            color: #95a5a6;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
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
            background-color: rgba(39, 174, 96, 0.1);
            color: #27ae60;
            border: 1px solid rgba(39, 174, 96, 0.2);
        }
        
        .alert-error {
            background-color: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
            border: 1px solid rgba(231, 76, 60, 0.2);
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #95a5a6;
        }
        
        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.3;
        }
        
        .empty-state p {
            font-size: 16px;
            margin-bottom: 10px;
        }
        
        .tabs {
            display: flex;
            border-bottom: 2px solid #e0e0e0;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .tab {
            padding: 12px 24px;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            font-weight: 600;
            color: #666;
            transition: all 0.3s ease;
        }
        
        .tab.active {
            color: #3498db;
            border-bottom-color: #3498db;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        /* PAGINATION STYLES */
        .pagination {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
            flex-wrap: wrap;
        }
        
        .pagination-btn {
            padding: 8px 16px;
            background-color: #3498db;
            color: white;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .pagination-btn:hover {
            background-color: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .pagination-btn.disabled {
            background-color: #e0e0e0;
            color: #999;
            cursor: not-allowed;
        }
        
        .pagination-btn.disabled:hover {
            transform: none;
            background-color: #e0e0e0;
            box-shadow: none;
        }
        
        .pagination-page {
            padding: 8px 12px;
            min-width: 40px;
            text-align: center;
            border-radius: 5px;
            text-decoration: none;
            color: #495057;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .pagination-page:hover {
            background-color: #e9ecef;
            border-color: #dee2e6;
        }
        
        .pagination-page.active {
            background-color: #3498db;
            color: white;
            border-color: #3498db;
        }
        
        .pagination-dots {
            padding: 8px 12px;
            color: #6c757d;
        }
        
        .pagination-info {
            text-align: center;
            color: #6c757d;
            font-size: 14px;
            margin-top: 10px;
            padding: 5px;
            background-color: #f8f9fa;
            border-radius: 5px;
        }
        
        .published-article-link {
            display: block;
            text-decoration: none;
            color: inherit;
            cursor: pointer;
        }
        
        .published-article-link:hover .article-item {
            background-color: white;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .published-article-link:hover .article-titre {
            color: #3498db;
        }
        
        /* SEARCH BAR STYLES */
        .search-bar {
            background-color: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            border: 1px solid #eef1f5;
        }
        
        .search-form {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto;
            gap: 15px;
            align-items: end;
        }
        
        @media (max-width: 768px) {
            .search-form {
                grid-template-columns: 1fr;
            }
        }
        
        .search-group {
            display: flex;
            flex-direction: column;
        }
        
        .search-group label {
            margin-bottom: 8px;
            font-size: 14px;
            color: #2c3e50;
            font-weight: 600;
        }
        
        .search-input {
            padding: 12px 15px;
            border: 2px solid #e0e6ed;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
            background-color: #f8f9fa;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #3498db;
            background-color: white;
            box-shadow: 0 0 0 4px rgba(52, 152, 219, 0.1);
        }
        
        .search-btn {
            padding: 12px 25px;
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            height: 46px;
        }
        
        .search-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 7px 14px rgba(0,0,0,0.1);
        }
        
        .clear-btn {
            padding: 12px 25px;
            background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            height: 46px;
            text-decoration: none;
        }
        
        .clear-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 7px 14px rgba(0,0,0,0.1);
        }
        
        .search-results-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding: 10px 15px;
            background-color: #e3f2fd;
            border-radius: 8px;
            border-left: 4px solid #3498db;
        }
        
        .search-active {
            font-weight: 600;
            color: #3498db;
        }
        
        /* Mise en forme avancée pour les champs de texte */
        .rich-text-field {
            min-height: 100px;
            border: 2px solid #e0e6ed;
            border-radius: 8px;
            padding: 12px 15px;
            background-color: #f8f9fa;
            transition: all 0.3s ease;
        }
        
        .rich-text-field:focus {
            outline: none;
            border-color: #3498db;
            background-color: white;
            box-shadow: 0 0 0 4px rgba(52, 152, 219, 0.1);
        }
        
        /* .rich-text-field[contenteditable="true"] {
            font-family: inherit;
            font-size: 16px;
            line-height: 1.5;
        } */

        /* Règle pour forcer les retours à la ligne dans les champs contenteditable */
.rich-text-field[contenteditable="true"] {
    word-wrap: break-word; /* Force le retour à la ligne */
    overflow-wrap: break-word; /* Alternative moderne */
    white-space: pre-wrap; /* Conserve les espaces et les sauts de ligne */
    word-break: break-word; /* Force la césure des mots longs */
    overflow-y: auto; /* Ajoute une barre de défilement si nécessaire */
    min-height: 100px; /* Hauteur minimale */
    max-height: 200px; /* Hauteur maximale pour éviter l'expansion excessive */
}
        
        .rich-text-field[contenteditable="true"]:empty:before {
            content: attr(placeholder);
            color: #95a5a6;
        }
        
        .toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-bottom: 10px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #e0e6ed;
        }
        
        .toolbar-btn {
            padding: 8px 12px;
            background-color: white;
            border: 1px solid #ddd;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.2s ease;
        }
        
        .toolbar-btn:hover {
            background-color: #f0f0f0;
        }
        
        .toolbar-btn.active {
            background-color: #3498db;
            color: white;
            border-color: #3498db;
        }
        
        /* STYLES POUR L'ÉPINGLAGE */
        .pin-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            margin-top: 5px;
        }
        
        .pin-badge.pinned {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        .pin-badge.not-pinned {
            background-color: #f8f9fa;
            color: #6c757d;
            border: 1px solid #e9ecef;
        }
        
        /* STYLES POUR LA NOTE DU RÉDACTEUR */
        .note-redacteur-container {
            background-color: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            border: 1px solid #eef1f5;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .note-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .note-chiffre {
            font-size: 48px;
            font-weight: 800;
            line-height: 1;
        }
        
        .note-sur-20 {
            font-size: 24px;
            font-weight: 700;
            color: #2c3e50;
        }
        
        .note-sur-5 {
            font-size: 32px;
            font-weight: 700;
        }
        
        .note-mention {
            font-size: 18px;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 20px;
        }
        
        .note-details-btn {
            background-color: #3498db;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        
        .note-details-btn:hover {
            background-color: #2980b9;
            transform: translateY(-2px);
        }
        
        .note-details-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }
        
        .note-details-content {
            background-color: white;
            border-radius: 12px;
            padding: 30px;
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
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
        
        .note-details-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .note-details-header h3 {
            color: #2c3e50;
            font-size: 20px;
        }
        
        .close-modal-btn {
            background: none;
            border: none;
            font-size: 24px;
            color: #7f8c8d;
            cursor: pointer;
            transition: color 0.3s ease;
        }
        
        .close-modal-btn:hover {
            color: #e74c3c;
        }
        
        .critere-item {
            padding: 15px;
            margin-bottom: 10px;
            background-color: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #3498db;
        }
        
        .critere-item h4 {
            color: #2c3e50;
            margin-bottom: 5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .critere-points {
            font-weight: 600;
            color: #27ae60;
        }
        
        .critere-description {
            color: #666;
            font-size: 14px;
            margin-bottom: 8px;
        }
        
        .critere-stat {
            color: #3498db;
            font-size: 13px;
            font-weight: 600;
        }
        
        .note-summary {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid #f0f0f0;
            text-align: center;
        }
        
        .note-total {
            font-size: 24px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        .note-max {
            color: #7f8c8d;
            font-size: 14px;
        }
        
        .note-help {
            margin-top: 15px;
            padding: 12px;
            background-color: #e3f2fd;
            border-radius: 8px;
            font-size: 13px;
            color: #3498db;
        }
        
        /* STYLES POUR LE PROFIL */
        .profile-tab {
            cursor: pointer;
            padding: 10px 20px;
            background-color: #f8f9fa;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }
        
        .profile-tab:hover {
            background-color: #e9ecef;
        }
        
        .profile-tab.active {
            background-color: #3498db;
            color: white;
        }
        
        .profile-section {
            display: none;
        }
        
        .profile-section.active {
            display: block;
        }
        
        .profile-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .profile-avatar {
            width: 80px;
            height: 80px;
            background-color: #3498db;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            font-weight: bold;
            color: white;
        }
        
        .profile-info h3 {
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .profile-info p {
            color: #7f8c8d;
            font-size: 14px;
        }
        
        .password-strength {
            height: 5px;
            background-color: #e0e0e0;
            border-radius: 3px;
            margin-top: 5px;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0%;
            transition: width 0.3s ease;
        }
        
        .strength-weak {
            background-color: #e74c3c;
        }
        
        .strength-medium {
            background-color: #f39c12;
        }
        
        .strength-strong {
            background-color: #2ecc71;
        }
        
        .password-hint {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 5px;
        }
        
        .profile-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .profile-stat {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }
        
        .profile-stat .number {
            font-size: 24px;
            font-weight: 700;
            color: #3498db;
            margin-bottom: 5px;
        }
        
        .profile-stat .label {
            font-size: 12px;
            color: #7f8c8d;
            text-transform: uppercase;
        }
        
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .user-info {
                flex-direction: column;
                gap: 10px;
            }
            
            .user-welcome {
                flex-direction: column;
                text-align: center;
            }
            
            .nav-links {
                margin-left: 0;
                justify-content: center;
            }
            
            .stats-dashboard {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .article-header {
                flex-direction: column;
                gap: 10px;
            }
            
            .article-actions {
                align-self: flex-start;
            }
            
            .datetime-group {
                flex-direction: column;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .media-preview {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .pagination {
                gap: 5px;
            }
            
            .pagination-btn, .pagination-page {
                padding: 6px 10px;
                font-size: 13px;
            }
            
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
        }
        
        @media (max-width: 480px) {
            .stats-dashboard {
                grid-template-columns: 1fr;
            }
            
            .card {
                padding: 15px;
            }
            
            .media-preview {
                grid-template-columns: 1fr;
            }
            
            .pagination {
                flex-direction: column;
                align-items: stretch;
            }
            
            .pagination-btn, .pagination-page {
                width: 100%;
                text-align: center;
            }
        }
        
        .programmation-info {
            background-color: #e3f2fd;
            border-left: 4px solid #3498db;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        
        .programmation-info h4 {
            color: #3498db;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .programmation-options {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 15px;
        }
        
        .programmation-option {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            border-radius: 5px;
            background-color: white;
            border: 1px solid #e0e6ed;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .programmation-option:hover {
            background-color: #f8f9fa;
        }
        
        .programmation-option.selected {
            background-color: #e3f2fd;
            border-color: #3498db;
        }
        
        .programmation-option input[type="radio"] {
            margin: 0;
        }
        
        .programmation-option label {
            margin: 0;
            font-weight: normal;
            flex: 1;
        }
        
        /* Style pour les articles rejetés */
        .rejected-article {
            opacity: 0.7;
            border-left: 4px solid #e74c3c;
        }
        
        .rejected-note {
            background-color: rgba(231, 76, 60, 0.1);
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
            border: 1px solid rgba(231, 76, 60, 0.2);
            font-size: 13px;
            color: #e74c3c;
        }
        
        /* Style pour les articles épinglés */
        .pinned-article {
            border-left: 4px solid #9b59b6;
            background-color: rgba(155, 89, 182, 0.05);
        }
        
        .pinned-badge {
            background-color: #9b59b6;
            color: white;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 600;
            margin-left: 5px;
        }
    </style>
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- En-tête -->
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-edit"></i> Espace Rédacteur</h1>
            <div class="user-info">
                <!-- Dans la section navigation, modifier le lien du profil -->
                <div class="nav-links">
                    <a href="redacteur.php" class="nav-link <?php echo !$isEditMode ? 'active' : ''; ?>">
                        <i class="fas fa-plus-circle"></i> Nouvel Article
                    </a>
                    <a href="#articles-list" class="nav-link" onclick="showArticlesList(event)">
                        <i class="fas fa-newspaper"></i> Mes Articles
                    </a>
                    <a href="view_article.php" class="nav-link">
                        <i class="fas fa-globe"></i> Articles Publiés
                    </a>
                    <a href="#" class="nav-link" onclick="showProfile(event)">
                        <i class="fas fa-user"></i> Mon Profil
                    </a>
                </div>
                <div class="user-welcome">
                    <div class="user-avatar">
                        <?php echo isset($_SESSION['user_name']) ? strtoupper(substr($_SESSION['user_name'], 0, 1)) : 'R'; ?>
                    </div>
                    <div>
                        <strong>Bonjour, <?php echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : 'Rédacteur'; ?></strong>
                        <div style="font-size: 12px; opacity: 0.8;">Rédacteur (Note: <?php echo $note_redacteur['note_sur_5']; ?>/5)</div>
                    </div>
                </div>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </div>
    </div>
    
    <!-- Conteneur principal -->
    <div class="container">
        <!-- Messages d'alerte -->
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle fa-2x"></i>
                <div><?php echo $success; ?></div>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle fa-2x"></i>
                <div><?php echo $error; ?></div>
            </div>
        <?php endif; ?>
        
        <?php if ($profile_message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle fa-2x"></i>
                <div><?php echo $profile_message; ?></div>
            </div>
        <?php endif; ?>
        
        <?php if ($profile_error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle fa-2x"></i>
                <div><?php echo $profile_error; ?></div>
            </div>
        <?php endif; ?>
        
        <!-- Affichage de la note du rédacteur -->
        <div class="note-redacteur-container">
            <div class="note-info">
                <div class="note-chiffre" style="color: <?php echo $note_redacteur['couleur_note']; ?>;">
                    <?php echo $note_redacteur['note_sur_5']; ?>
                </div>
                <div>
                    <div class="note-sur-20"><?php echo $note_redacteur['note_sur_20']; ?>/20</div>
                    <div class="note-mention" style="color: <?php echo $note_redacteur['couleur_note']; ?>;">
                        <?php echo $note_redacteur['mention']; ?>
                    </div>
                </div>
            </div>
            <button class="note-details-btn" onclick="showNoteDetails()">
                <i class="fas fa-chart-line"></i> Voir les détails de la note
            </button>
        </div>
        
        <!-- Dashboard de statistiques -->
        <div class="stats-dashboard">
            <div class="stat-card stat-total" onclick="location.href='#articles-list'">
                <h3>Total Articles</h3>
                <div class="number"><?php echo $stats['total']; ?></div>
                <div class="label">Articles créés</div>
            </div>
            <?php if ($stats['en_attente'] > 0): ?>
            <div class="stat-card stat-en_attente" onclick="filterArticles('en_attente')">
                <h3>En attente</h3>
                <div class="number"><?php echo $stats['en_attente']; ?></div>
                <div class="label">En validation</div>
            </div>
            <?php endif; ?>
            
            <?php if ($stats['programme'] > 0): ?>
            <div class="stat-card stat-programme" onclick="filterArticles('programme')">
                <h3>Programmés</h3>
                <div class="number"><?php echo $stats['programme']; ?></div>
                <div class="label">Validation future</div>
            </div>
            <?php endif; ?>
            
            <?php if ($stats['publie'] > 0): ?>
            <div class="stat-card stat-publie" onclick="filterArticles('publie')">
                <h3>Publiés</h3>
                <div class="number"><?php echo $stats['publie']; ?></div>
                <div>En ligne</div>
            </div>
            <?php endif; ?>
            
            <?php if ($stats['rejete'] > 0): ?>
            <div class="stat-card stat-rejete" onclick="filterArticles('rejete')">
                <h3>Rejetés</h3>
                <div class="number"><?php echo $stats['rejete']; ?></div>
                <div>À corriger</div>
            </div>
            <?php endif; ?>
            
            <?php if ($stats['epingle'] > 0): ?>
            <div class="stat-card stat-epingle" onclick="showPinnedArticles()">
                <h3>Épinglés</h3>
                <div class="number"><?php echo $stats['epingle']; ?></div>
                <div>Articles en vedette</div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Barre de recherche -->
        <div class="search-bar">
            <form method="GET" action="" class="search-form" id="searchForm">
                <input type="hidden" name="page" value="1">
                <?php if (isset($_GET['editer_article'])): ?>
                    <input type="hidden" name="editer_article" value="<?php echo $_GET['editer_article']; ?>">
                <?php endif; ?>
                
                <div class="search-group">
                    <label for="search"><i class="fas fa-search"></i> Rechercher</label>
                    <input type="text" id="search" name="search" class="search-input" 
                           placeholder="Rechercher par titre, description ou contenu..."
                           value="<?php echo htmlspecialchars($search_query); ?>">
                </div>
                
                <div class="search-group">
                    <label for="search_category"><i class="fas fa-tag"></i> Catégorie</label>
                    <select id="search_category" name="search_category" class="search-input">
                        <option value="">Toutes les catégories</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>" 
                                <?php echo $search_category == $category['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($category['nom']); ?>
                            </option>
                        <?php endforeach; ?>
                        </select>
                </div>
                
                <div class="search-group">
                    <label for="search_status"><i class="fas fa-filter"></i> Statut</label>
                    <select id="search_status" name="search_status" class="search-input">
                        <option value="">Tous les statuts</option>
                        <option value="en_attente" <?php echo $search_status == 'en_attente' ? 'selected' : ''; ?>>En attente</option>
                        <option value="programme" <?php echo $search_status == 'programme' ? 'selected' : ''; ?>>Programmé</option>
                        <option value="publie" <?php echo $search_status == 'publie' ? 'selected' : ''; ?>>Publié</option>
                        <option value="rejete" <?php echo $search_status == 'rejete' ? 'selected' : ''; ?>>Rejeté</option>
                    </select>
                </div>
                
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="search-btn">
                        <i class="fas fa-search"></i> Rechercher
                    </button>
                    <?php if (!empty($search_query) || $search_category > 0 || !empty($search_status)): ?>
                        <a href="redacteur.php<?php echo isset($_GET['editer_article']) ? '?editer_article=' . $_GET['editer_article'] : ''; ?>" class="clear-btn">
                            <i class="fas fa-times"></i> Effacer
                        </a>
                    <?php endif; ?>
                </div>
            </form>
            
            <?php if (!empty($search_query) || $search_category > 0 || !empty($search_status)): ?>
                <div class="search-results-info">
                    <div>
                        <span class="search-active">
                            <i class="fas fa-filter"></i> Filtres actifs:
                        </span>
                        <?php if (!empty($search_query)): ?>
                            <span style="margin-left: 10px;">Recherche: "<strong><?php echo htmlspecialchars($search_query); ?></strong>"</span>
                        <?php endif; ?>
                        <?php if ($search_category > 0): ?>
                            <?php 
                            $category_name = '';
                            foreach ($categories as $cat) {
                                if ($cat['id'] == $search_category) {
                                    $category_name = $cat['nom'];
                                    break;
                                }
                            }
                            ?>
                            <span style="margin-left: 10px;">Catégorie: <strong><?php echo htmlspecialchars($category_name); ?></strong></span>
                        <?php endif; ?>
                        <?php if (!empty($search_status)): ?>
                            <span style="margin-left: 10px;">Statut: <strong><?php echo ucfirst($search_status); ?></strong></span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <span><?php echo $total_articles; ?> article(s) trouvé(s)</span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Modal pour les détails de la note -->
        <div class="note-details-modal" id="noteDetailsModal">
            <div class="note-details-content">
                <div class="note-details-header">
                    <h3><i class="fas fa-chart-line"></i> Détails de votre note</h3>
                    <button class="close-modal-btn" onclick="hideNoteDetails()">×</button>
                </div>
                
                <div class="note-summary">
                    <div class="note-total" style="color: <?php echo $note_redacteur['couleur_note']; ?>;">
                        <?php echo $note_redacteur['note_sur_20']; ?>/20
                    </div>
                    <div class="note-sur-5" style="color: <?php echo $note_redacteur['couleur_note']; ?>;">
                        <?php echo $note_redacteur['note_sur_5']; ?>/5
                    </div>
                    <div class="note-mention" style="color: <?php echo $note_redacteur['couleur_note']; ?>; display: inline-block; margin-top: 10px;">
                        <?php echo $note_redacteur['mention']; ?>
                    </div>
                </div>
                
                <h4 style="margin: 20px 0 15px 0; color: #2c3e50;">Critères d'évaluation :</h4>
                
                <?php foreach ($note_redacteur['details'] as $detail): ?>
                    <div class="critere-item">
                        <?php 
                        // Extraire les points de la chaîne
                        preg_match('/= ([0-9.]+)\/([0-9]+) pts/', $detail, $matches);
                        $points = isset($matches[1]) ? $matches[1] : '0';
                        $max = isset($matches[2]) ? $matches[2] : '4';
                        
                        // Extraire le texte avant les points
                        $texte = preg_replace('/= [0-9.]+\/[0-9]+ pts/', '', $detail);
                        ?>
                        <h4>
                            <span><?php echo trim($texte); ?></span>
                            <span class="critere-points"><?php echo $points; ?>/<?php echo $max; ?> pts</span>
                        </h4>
                        <div class="critere-description">
                            <?php
                            // Ajouter une description selon le critère
                            if (strpos($detail, 'Articles publiés') !== false) {
                                echo "Quantité d'articles publiés sur votre compte.";
                            } elseif (strpos($detail, 'Longueur moyenne') !== false) {
                                echo "Longueur moyenne de vos articles (nombre de caractères).";
                            } elseif (strpos($detail, 'Régularité') !== false) {
                                echo "Fréquence de publication de vos articles.";
                            } elseif (strpos($detail, 'Validation') !== false) {
                                echo "Taux d'articles approuvés par rapport au total soumis.";
                            } elseif (strpos($detail, 'Engagement') !== false) {
                                echo "Nombre total et moyen de vues sur vos articles.";
                            } elseif (strpos($detail, 'Bonus articles épinglés') !== false) {
                                echo "Bonus pour les articles mis en avant (épinglés).";
                            }
                            ?>
                        </div>
                        <div class="critere-stat">
                            <?php
                            // Afficher des statistiques détaillées
                            if (strpos($detail, 'Articles publiés') !== false) {
                                echo "Stat: " . $note_redacteur['statistiques']['nb_articles'] . " articles publiés";
                            } elseif (strpos($detail, 'Longueur moyenne') !== false) {
                                echo "Stat: " . $note_redacteur['statistiques']['longueur_moyenne'] . " caractères en moyenne";
                            } elseif (strpos($detail, 'Régularité') !== false) {
                                echo "Stat: " . $note_redacteur['statistiques']['frequence'] . " article(s) par jour";
                            } elseif (strpos($detail, 'Validation') !== false) {
                                echo "Stat: " . $note_redacteur['statistiques']['taux_validation'] . "% d'articles approuvés";
                            } elseif (strpos($detail, 'Engagement') !== false) {
                                echo "Stat: " . $note_redacteur['statistiques']['total_vues'] . " vues totales (" . $note_redacteur['statistiques']['moy_vues_article'] . " vues/article)";
                            } elseif (strpos($detail, 'Bonus articles épinglés') !== false) {
                                echo "Stat: " . $note_redacteur['statistiques']['nb_epingles'] . " article(s) épinglé(s)";
                            }
                            ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <div class="note-help">
                    <i class="fas fa-lightbulb"></i> <strong>Comment améliorer votre note ?</strong><br>
                    • Publiez régulièrement des articles de qualité<br>
                    • Rédigez des articles complets (minimum 1000 caractères)<br>
                    • Vérifiez votre orthographe avant soumission<br>
                    • Partagez vos articles pour augmenter les vues<br>
                    • Respectez les délais et consignes de publication
                </div>
            </div>
        </div>
        
        <!-- Contenu principal -->
        <div class="main-content">
            <!-- Formulaire d'article -->
            <div class="card" id="article-form-section">
                <h2>
                    <i class="fas <?php echo $isEditMode ? 'fa-edit' : 'fa-plus-circle'; ?>"></i>
                    <?php echo $isEditMode ? 'Modifier l\'Article' : 'Nouvel Article'; ?>
                </h2>
                
                <form method="POST" action="" enctype="multipart/form-data" id="articleForm">
                    <input type="hidden" id="article_id" name="article_id" value="<?php echo $isEditMode ? ($articleToEdit['id'] ?? '') : ''; ?>">
                    <input type="hidden" id="medias_supprimes" name="medias_supprimes" value="">
                    <input type="hidden" id="action_type" name="action_type" value="soumettre">
                    
                    <div class="form-group">
                        <label for="titre">Titre de l'article :</label>
                        <div class="toolbar" id="titreToolbar">
                            <button type="button" class="toolbar-btn" onclick="formatText('titre', 'bold')" title="Gras">
                                <i class="fas fa-bold"></i>
                            </button>
                            <button type="button" class="toolbar-btn" onclick="formatText('titre', 'italic')" title="Italique">
                                <i class="fas fa-italic"></i>
                            </button>
                            <button type="button" class="toolbar-btn" onclick="formatText('titre', 'underline')" title="Souligner">
                                <i class="fas fa-underline"></i>
                            </button>
                            <button type="button" class="toolbar-btn" onclick="clearFormat('titre')" title="Effacer la mise en forme">
                                <i class="fas fa-eraser"></i>
                            </button>
                        </div>
                        <div id="titre" class="rich-text-field" contenteditable="true" 
                             placeholder="Donnez un titre accrocheur à votre article"
                             oninput="updateHiddenTitre()">
                            <?php echo $isEditMode ? ($articleToEdit['titre'] ?? '') : (isset($_POST['titre']) ? $_POST['titre'] : ''); ?>
                        </div>
                        <input type="hidden" id="titre_hidden" name="titre" 
                               value="<?php echo $isEditMode ? htmlspecialchars($articleToEdit['titre'] ?? '') : (isset($_POST['titre']) ? htmlspecialchars($_POST['titre']) : ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="categorie_id">Catégorie :</label>
                        <select id="categorie_id" name="categorie_id" class="form-control" required>
                            <option value="">Sélectionnez une catégorie</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>" 
                                    <?php echo ($isEditMode && isset($articleToEdit['categorie_id']) && $articleToEdit['categorie_id'] == $category['id']) || (isset($_POST['categorie_id']) && $_POST['categorie_id'] == $category['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['nom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description :</label>
                        <div class="toolbar" id="descriptionToolbar">
                            <button type="button" class="toolbar-btn" onclick="formatText('description', 'bold')" title="Gras">
                                <i class="fas fa-bold"></i>
                            </button>
                            <button type="button" class="toolbar-btn" onclick="formatText('description', 'italic')" title="Italique">
                                <i class="fas fa-italic"></i>
                            </button>
                            <button type="button" class="toolbar-btn" onclick="formatText('description', 'underline')" title="Souligner">
                                <i class="fas fa-underline"></i>
                            </button>
                            <button type="button" class="toolbar-btn" onclick="clearFormat('description')" title="Effacer la mise en forme">
                                <i class="fas fa-eraser"></i>
                            </button>
                        </div>
                        <div id="description" class="rich-text-field" contenteditable="true" 
                            placeholder="Résumez brièvement le contenu de votre article (max 200 caractères)"
                            oninput="updateHiddenDescription()"
                            style="overflow-y: auto; word-wrap: break-word; white-space: pre-wrap;">
                            <?php echo $isEditMode ? ($articleToEdit['description'] ?? '') : (isset($_POST['description']) ? $_POST['description'] : ''); ?>
                        </div>
                        <input type="hidden" id="description_hidden" name="description" 
                               value="<?php echo $isEditMode ? htmlspecialchars($articleToEdit['description'] ?? '') : (isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''); ?>">
                        <div style="text-align: right; font-size: 12px; color: #95a5a6; margin-top: 5px;">
                            <span id="descriptionCount"><?php echo $isEditMode ? strlen($articleToEdit['description'] ?? '') : (isset($_POST['description']) ? strlen($_POST['description']) : 0); ?></span>/200 caractères
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="contenu">Contenu :</label>
                        <textarea id="contenu" name="contenu" class="form-control" 
                                  placeholder="Rédigez le contenu complet de votre article ici..."
                                  rows="10" required><?php echo $isEditMode ? ($articleToEdit['contenu'] ?? '') : (isset($_POST['contenu']) ? $_POST['contenu'] : ''); ?></textarea>
                    </div>
                    
                    <!-- Section des médias existants -->
                    <?php if ($isEditMode && !empty($mediasArticle)): ?>
                        <div class="media-upload-section">
                            <h3 style="margin-bottom: 15px; color: #2c3e50;">
                                <i class="fas fa-images"></i> Médias existants
                            </h3>
                            <div class="media-preview" id="existingMediaPreview">
                                <?php foreach ($mediasArticle as $media): ?>
                                    <div class="media-item" data-media-id="<?php echo $media['id']; ?>">
                                        <?php if ($media['type_media'] === 'image'): ?>
                                            <img src="<?php echo $media['chemin']; ?>" alt="<?php echo htmlspecialchars($media['nom_fichier']); ?>">
                                        <?php else: ?>
                                            <video controls>
                                                <source src="<?php echo $media['chemin']; ?>" type="video/mp4">
                                                Votre navigateur ne supporte pas la lecture de vidéos.
                                            </video>
                                        <?php endif; ?>
                                        <div class="media-info">
                                            <div><strong><?php echo htmlspecialchars($media['nom_fichier']); ?></strong></div>
                                            <div><?php echo round($media['taille'] / 1024, 2); ?> KB</div>
                                        </div>
                                        <button type="button" class="remove-media" onclick="removeExistingMedia(<?php echo $media['id']; ?>)">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Upload de nouveaux médias -->
                    <div class="media-upload-section">
                        <h3 style="margin-bottom: 15px; color: #2c3e50;">
                            <i class="fas fa-upload"></i> Ajouter des médias
                        </h3>
                        
                        <!-- Upload d'images -->
                        <div class="form-group file-upload">
                            <label for="images">
                                <i class="fas fa-image"></i>
                                <span>Ajouter des images (JPEG, PNG, GIF, WEBP - max 5MB)</span>
                            </label>
                            <input type="file" id="images" name="images[]" multiple accept="image/*" onchange="handleFileSelect(this, 'image')">
                            <div class="file-list" id="imageList"></div>
                        </div>
                        
                        <!-- Upload de vidéos -->
                        <div class="form-group file-upload">
                            <label for="videos">
                                <i class="fas fa-video"></i>
                                <span>Ajouter des vidéos (MP4, WebM, OGG - max 20MB)</span>
                            </label>
                            <input type="file" id="videos" name="videos[]" multiple accept="video/*" onchange="handleFileSelect(this, 'video')">
                            <div class="file-list" id="videoList"></div>
                        </div>
                        
                        <!-- Aperçu des nouveaux médias -->
                        <div class="media-preview" id="newMediaPreview"></div>
                    </div>
                    
                    <!-- Options de publication -->
                    <div class="publish-options">
                        <h3 style="margin-bottom: 15px; color: #2c3e50;">
                            <i class="fas fa-paper-plane"></i> Options de publication
                        </h3>
                        
                        <div class="programmation-info">
                            <h4><i class="fas fa-info-circle"></i> Choisissez comment soumettre votre article :</h4>
                            
                            <div class="programmation-options">
                                <div class="programmation-option" onclick="selectOption('soumettre')">
                                    <input type="radio" id="option_soumettre" name="publication_option" value="soumettre" checked>
                                    <label for="option_soumettre">
                                        <strong><i class="fas fa-clock"></i> Soumettre immédiatement</strong>
                                        <p style="font-size: 13px; color: #666; margin-top: 5px;">
                                            L'article sera soumis pour validation (statut: en_attente).
                                            <br><strong>NOTE IMPORTANTE:</strong> La date actuelle sera utilisée comme date de publication réelle.
                                        </p>
                                    </label>
                                </div>
                                
                                <div class="programmation-option" onclick="selectOption('programmer')">
                                    <input type="radio" id="option_programmer" name="publication_option" value="programmer">
                                    <label for="option_programmer">
                                        <strong><i class="fas fa-calendar-alt"></i> Programmer la soumission</strong>
                                        <p style="font-size: 13px; color: #666; margin-top: 5px;">
                                            L'article sera programmé pour validation à la date et heure choisies (statut: programme).
                                            <br><strong>IMPORTANT:</strong> La date programmée sera utilisée comme date de publication réelle.
                                        </p>
                                    </label>
                                </div>
                            </div>
                            
                            <!-- Champs de date/heure (cachés par défaut) -->
                            <div id="datetimeFields" style="display: none; margin-top: 15px; padding-top: 15px; border-top: 1px solid #ddd;">
                                <label for="date_publication">Date de soumission :</label>
                                <div class="datetime-group">
                                    <input type="date" id="date_publication" name="date_publication" class="form-control" 
                                           value="<?php echo $isEditMode && isset($articleToEdit['date_publication_programmee']) && $articleToEdit['date_publication_programmee'] ? date('Y-m-d', strtotime($articleToEdit['date_publication_programmee'])) : (isset($_POST['date_publication']) ? $_POST['date_publication'] : ''); ?>"
                                           min="<?php echo date('Y-m-d'); ?>">
                                    <input type="time" id="heure_publication" name="heure_publication" class="form-control" 
                                           value="<?php echo $isEditMode && isset($articleToEdit['date_publication_programmee']) && $articleToEdit['date_publication_programmee'] ? date('H:i', strtotime($articleToEdit['date_publication_programmee'])) : (isset($_POST['heure_publication']) ? $_POST['heure_publication'] : ''); ?>">
                                </div>
                                <small style="color: #7f8c8d; display: block; margin-top: 5px;">
                                    <i class="fas fa-lightbulb"></i> L'article sera automatiquement soumis pour validation à cette date et heure.
                                    <br><strong>NOTE:</strong> Cette date sera utilisée comme date de publication réelle.
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Note pour les articles rejetés -->
                    <?php if ($isEditMode && isset($articleToEdit['valide']) && $articleToEdit['valide'] === 'rejete'): ?>
                        <div class="rejected-note">
                            <i class="fas fa-exclamation-triangle"></i> <strong>Cet article a été rejeté.</strong> 
                            Veuillez apporter les modifications nécessaires et choisir une option de soumission ci-dessus.
                            <br><em>Après modification, l'article sera resoumis en attente de validation.</em>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Boutons d'action -->
                    <div class="action-buttons">
                        <div class="action-buttons-group">
                            <?php if ($isEditMode): ?>
                                <button type="submit" name="modifier_article" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Mettre à jour et Resoumettre
                                </button>
                            <?php else: ?>
                                <button type="submit" name="ajouter_article" class="btn btn-primary">
                                    <i class="fas fa-paper-plane"></i> Soumettre
                                </button>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($isEditMode): ?>
                            <a href="redacteur.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Annuler
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            
            <!-- Section du profil utilisateur (initialement cachée) -->
            <div class="card" id="profile-section" style="display: none;">
                <h2><i class="fas fa-user"></i> Mon Profil</h2>
                
                <div class="profile-header">
                    <div class="profile-avatar">
                        <?php echo isset($current_user['nom']) ? strtoupper(substr($current_user['nom'], 0, 1)) : 'R'; ?>
                    </div>
                    <div class="profile-info">
                        <h3><?php echo htmlspecialchars($current_user['nom'] ?? 'Rédacteur'); ?></h3>
                        <p><?php echo htmlspecialchars($current_user['email'] ?? ''); ?></p>
                        <p>Rédacteur • Membre depuis <?php echo isset($_SESSION['user_inscription']) ? date('d/m/Y', strtotime($_SESSION['user_inscription'])) : date('d/m/Y'); ?></p>
                    </div>
                </div>
                
                <div class="profile-tab active" onclick="showProfileTab('infos')">
                    <i class="fas fa-user-circle"></i> Informations personnelles
                </div>
                
                <div class="profile-tab" onclick="showProfileTab('password')">
                    <i class="fas fa-key"></i> Changer le mot de passe
                </div>
                
                <div class="profile-tab" onclick="showProfileTab('stats')">
                    <i class="fas fa-chart-bar"></i> Statistiques
                </div>
                
                <!-- Section informations personnelles -->
                <div class="profile-section active" id="profile-infos">
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="nom">Nom complet :</label>
                            <input type="text" id="nom" name="nom" class="form-control" 
                                   value="<?php echo htmlspecialchars($current_user['nom'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Adresse email :</label>
                            <input type="email" id="email" name="email" class="form-control" 
                                   value="<?php echo htmlspecialchars($current_user['email'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="bio">Bio (optionnel) :</label>
                            <textarea id="bio" name="bio" class="form-control" 
                                      placeholder="Présentez-vous en quelques mots..."
                                      rows="4"><?php echo htmlspecialchars($current_user['bio'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="action-buttons">
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer les modifications
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Section changement de mot de passe -->
                <div class="profile-section" id="profile-password">
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="current_password">Mot de passe actuel :</label>
                            <input type="password" id="current_password" name="current_password" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">Nouveau mot de passe :</label>
                            <input type="password" id="new_password" name="new_password" class="form-control" 
                                   oninput="checkPasswordStrength(this.value)" required>
                            <div class="password-strength">
                                <div class="password-strength-bar" id="passwordStrengthBar"></div>
                            </div>
                            <div class="password-hint" id="passwordHint">
                                Le mot de passe doit contenir au moins 6 caractères
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirmer le nouveau mot de passe :</label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                            <div class="password-hint" id="passwordMatchHint"></div>
                        </div>
                        
                        <div class="action-buttons">
                            <button type="submit" name="change_password" class="btn btn-primary">
                                <i class="fas fa-key"></i> Changer le mot de passe
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Section statistiques -->
                <div class="profile-section" id="profile-stats">
                    <div class="profile-stats">
                        <div class="profile-stat">
                            <div class="number"><?php echo $stats['total']; ?></div>
                            <div class="label">Articles créés</div>
                        </div>
                        <div class="profile-stat">
                            <div class="number"><?php echo $stats['publie']; ?></div>
                            <div class="label">Articles publiés</div>
                        </div>
                        <div class="profile-stat">
                            <div class="number"><?php echo $note_redacteur['note_sur_5']; ?>/5</div>
                            <div class="label">Note moyenne</div>
                        </div>
                        <div class="profile-stat">
                            <div class="number"><?php echo $note_redacteur['statistiques']['total_vues']; ?></div>
                            <div class="label">Vues totales</div>
                        </div>
                    </div>
                    
                    <div style="margin-top: 20px; padding: 15px; background-color: #f8f9fa; border-radius: 8px;">
                        <h4 style="color: #2c3e50; margin-bottom: 10px;">
                            <i class="fas fa-info-circle"></i> Informations du compte
                        </h4>
                        <p><strong>Date d'inscription :</strong> <?php 
                            $stmt = $pdo->prepare("SELECT date_inscription FROM utilisateurs WHERE id = ?");
                            $stmt->execute([$_SESSION['user_id']]);
                            $user_info = $stmt->fetch();
                            echo $user_info ? date('d/m/Y', strtotime($user_info['date_inscription'])) : 'N/A';
                        ?></p>
                        <p><strong>Dernière connexion :</strong> <?php 
                            $stmt = $pdo->prepare("SELECT derniere_connexion FROM utilisateurs WHERE id = ?");
                            $stmt->execute([$_SESSION['user_id']]);
                            $user_info = $stmt->fetch();
                            echo $user_info && $user_info['derniere_connexion'] ? date('d/m/Y H:i', strtotime($user_info['derniere_connexion'])) : 'Jamais';
                        ?></p>
                        <p><strong>Statut :</strong> <span style="color: #2ecc71; font-weight: 600;">Actif</span></p>
                    </div>
                </div>
            </div>
            
            <!-- Liste des articles -->
            <div class="card" id="articles-list-section">
                <div class="tabs">
                    <div class="tab active" onclick="switchTab('all')">Tous (<?php echo $stats['total']; ?>)</div>
                    <div class="tab" onclick="switchTab('en_attente')">En attente (<?php echo $stats['en_attente']; ?>)</div>
                    <div class="tab" onclick="switchTab('programme')">Programmés (<?php echo $stats['programme']; ?>)</div>
                    <div class="tab" onclick="switchTab('publie')">Publiés (<?php echo $stats['publie']; ?>)</div>
                    <div class="tab" onclick="switchTab('rejete')">Rejetés (<?php echo $stats['rejete']; ?>)</div>
                </div>
                
                <div id="articles-list" class="tab-content active">
                    <h2><i class="fas fa-newspaper"></i> Mes Articles</h2>
                    
                    <!-- Information de pagination -->
                    <div class="pagination-info">
                        Page <?php echo $current_page; ?> sur <?php echo $total_pages; ?> 
                        | Affichage des articles <?php echo $offset + 1; ?> à <?php echo min($offset + $items_per_page, $total_articles); ?> sur <?php echo $total_articles; ?>
                    </div>
                    
                    <div class="articles-list" id="articlesContainer">
                        <?php if (empty($articles)): ?>
                            <div class="empty-state">
                                <i class="fas fa-newspaper"></i>
                                <p>Vous n'avez pas encore créé d'articles.</p>
                                <p>Commencez par rédiger votre premier article !</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($articles as $article): ?>
                                <?php 
                                $isRejected = (isset($article['valide']) && $article['valide'] === 'rejete');
                                $isPinned = (isset($article['epingle']) && $article['epingle'] == 1);
                                $articleClass = 'article-item';
                                if ($isRejected) $articleClass .= ' rejected-article';
                                if ($isPinned) $articleClass .= ' pinned-article';
                                ?>
                                
                                <?php if ($article['statut'] === 'publie'): ?>
                                    <a href="view_article.php?id=<?php echo $article['id']; ?>" class="published-article-link" target="_blank">
                                <?php endif; ?>
                                
                                <div class="<?php echo $articleClass; ?>" data-status="<?php echo $article['statut']; ?>">
                                    <div class="article-header">
                                        <div class="article-titre">
                                            <?php echo $article['titre']; ?>
                                            <?php if ($isPinned): ?>
                                                <span class="pinned-badge">Épinglé</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="article-actions">
                                            <?php if ($article['statut'] === 'publie'): ?>
                                                <span class="action-btn view-btn">
                                                    <i class="fas fa-eye"></i> Voir
                                                </span>
                                            <?php endif; ?>
                                            <a href="?editer_article=<?php echo $article['id']; ?>&page=<?php echo $current_page; ?><?php echo !empty($search_query) ? '&search=' . urlencode($search_query) : ''; ?><?php echo $search_category > 0 ? '&search_category=' . $search_category : ''; ?><?php echo !empty($search_status) ? '&search_status=' . $search_status : ''; ?>" class="action-btn edit-btn">
                                                <i class="fas fa-edit"></i> Éditer
                                            </a>
                                            <?php if ($isPinned): ?>
                                                <a href="?toggle_pin=<?php echo $article['id']; ?>&page=<?php echo $current_page; ?><?php echo !empty($search_query) ? '&search=' . urlencode($search_query) : ''; ?><?php echo $search_category > 0 ? '&search_category=' . $search_category : ''; ?><?php echo !empty($search_status) ? '&search_status=' . $search_status : ''; ?>" 
                                                   class="action-btn unpin-btn"
                                                   onclick="return confirm('Êtes-vous sûr de vouloir désépingler cet article ?')">
                                                    <i class="fas fa-thumbtack"></i> Désépingler
                                                </a>
                                            <?php else: ?>
                                                <a href="?toggle_pin=<?php echo $article['id']; ?>&page=<?php echo $current_page; ?><?php echo !empty($search_query) ? '&search=' . urlencode($search_query) : ''; ?><?php echo $search_category > 0 ? '&search_category=' . $search_category : ''; ?><?php echo !empty($search_status) ? '&search_status=' . $search_status : ''; ?>" 
                                                   class="action-btn pin-btn"
                                                   onclick="return confirm('Êtes-vous sûr de vouloir épingler cet article ?')">
                                                    <i class="fas fa-thumbtack"></i> Épingler
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($article['statut'] !== 'publie' && !$isRejected): ?>
                                                <a href="?supprimer_article=<?php echo $article['id']; ?>&page=<?php echo $current_page; ?><?php echo !empty($search_query) ? '&search=' . urlencode($search_query) : ''; ?><?php echo $search_category > 0 ? '&search_category=' . $search_category : ''; ?><?php echo !empty($search_status) ? '&search_status=' . $search_status : ''; ?>" 
                                                   class="action-btn delete-btn"
                                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet article ? Cette action est irréversible.')">
                                                    <i class="fas fa-trash"></i> Supprimer
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="article-meta">
                                        <?php if ($article['categorie_nom']): ?>
                                            <span class="category-badge" style="background-color: <?php echo $article['categorie_couleur'] ?? '#3498db'; ?>">
                                                <i class="fas fa-tag"></i> <?php echo htmlspecialchars($article['categorie_nom']); ?>
                                            </span>
                                        <?php endif; ?>
                                        <span><i class="far fa-calendar"></i> <?php echo date('d/m/Y', strtotime($article['date_creation'])); ?></span>
                                    </div>
                                    
                                    <div class="article-description">
                                        <?php echo $article['description']; ?>
                                    </div>
                                    
                                    <?php if ($isRejected): ?>
                                        <div class="rejected-note">
                                            <i class="fas fa-exclamation-triangle"></i> 
                                            Cet article a été rejeté. Veuillez le modifier et le soumettre à nouveau.
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="article-footer">
                                        <span class="article-statut statut-<?php echo $isRejected ? 'rejete' : $article['statut']; ?>">
                                            <i class="fas fa-circle"></i> 
                                            <?php 
                                            $statut_labels = [
                                                'en_attente' => 'En attente',
                                                'programme' => 'Programmé',
                                                'publie' => 'Publié',
                                                'rejete' => 'Rejeté'
                                            ];
                                            echo $isRejected ? 'Rejeté' : ($statut_labels[$article['statut']] ?? ucfirst($article['statut']));
                                            ?>
                                        </span>
                                        
                                        <?php if ($article['date_publication_programmee'] && $article['statut'] === 'programme'): ?>
                                            <span class="article-date">
                                                <i class="far fa-clock"></i> Soumission programmée: <?php echo date('d/m/Y à H:i', strtotime($article['date_publication_programmee'])); ?>
                                            </span>
                                        <?php elseif ($article['date_publication_reelle'] && $article['statut'] === 'publie'): ?>
                                            <span class="article-date">
                                                <i class="fas fa-check-circle"></i> Publié le: <?php echo date('d/m/Y à H:i', strtotime($article['date_publication_reelle'])); ?>
                                            </span>
                                        <?php elseif ($article['statut'] === 'en_attente'): ?>
                                            <span class="article-date">
                                                <i class="fas fa-clock"></i> En attente de validation
                                            </span>
                                        <?php elseif ($isRejected): ?>
                                            <span class="article-date">
                                                <i class="fas fa-times-circle"></i> Rejeté
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <?php if ($article['statut'] === 'publie'): ?>
                                    </a>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <?php echo generatePagination($current_page, $total_pages, $search_pagination_params); ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Initialisation de TinyMCE pour le contenu uniquement
    tinymce.init({
        selector: '#contenu',
        height: 400,
        menubar: true,
        plugins: [
            'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
            'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
            'insertdatetime', 'media', 'table', 'code', 'help', 'wordcount'
        ],
        toolbar: 'undo redo | blocks | ' +
            'bold italic forecolor | alignleft aligncenter ' +
            'alignright alignjustify | bullist numlist outdent indent | ' +
            'removeformat | help | link image media',
        content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:16px }',
        relative_urls: false,
        remove_script_host: false,
        paste_data_images: true,
        setup: function(editor) {
            editor.on('change', function() {
                tinymce.triggerSave();
            });
        }
    });


    // ============================================
// FONCTIONS DE LIMITATION DE MOTS
// ============================================

// Configuration des limites
const LIMIT_CONFIG = {
    titre: {
        maxMots: 15, // Limite de 15 mots pour le titre
        elementId: 'titre',
        hiddenId: 'titre_hidden',
        counterId: 'titreCounter'
    },
    description: {
        maxMots: 50, // Limite de 50 mots pour la description
        elementId: 'description',
        hiddenId: 'description_hidden',
        counterId: 'descriptionCount'
    }
};

// Fonction pour compter les mots
function countWords(text) {
    if (!text || text.trim() === '') return 0;
    
    // Supprimer les balises HTML et compter les mots
    const tempDiv = document.createElement('div');
    tempDiv.innerHTML = text;
    const plainText = tempDiv.textContent || tempDiv.innerText || '';
    
    // Diviser en mots et filtrer les chaînes vides
    const words = plainText.trim().split(/\s+/);
    return words.filter(word => word.length > 0).length;
}

// Fonction pour limiter l'entrée en fonction du nombre de mots
function limitWords(field) {
    const config = LIMIT_CONFIG[field];
    if (!config) return;
    
    const element = document.getElementById(config.elementId);
    const currentHTML = element.innerHTML;
    const wordCount = countWords(currentHTML);
    
    // Afficher le compteur
    let counterElement = document.getElementById(config.counterId);
    if (!counterElement) {
        counterElement = document.createElement('div');
        counterElement.id = config.counterId;
        counterElement.style.cssText = 'text-align: right; font-size: 12px; color: #95a5a6; margin-top: 5px;';
        element.parentNode.appendChild(counterElement);
    }
    counterElement.textContent = `${wordCount}/${config.maxMots} mots`;
    
    // Changer la couleur quand on approche de la limite
    if (wordCount >= config.maxMots) {
        counterElement.style.color = '#e74c3c';
    } else if (wordCount >= config.maxMots * 0.8) {
        counterElement.style.color = '#f39c12';
    } else {
        counterElement.style.color = '#95a5a6';
    }
    
    return wordCount;
}

// Fonction pour valider et limiter en temps réel
function validateWordLimit(field, event) {
    const config = LIMIT_CONFIG[field];
    if (!config) return true;
    
    const element = document.getElementById(config.elementId);
    const wordCount = limitWords(field);
    
    // Si on a atteint la limite, empêcher l'écriture
    if (wordCount >= config.maxMots) {
        // Vérifier si l'utilisateur essaie d'ajouter du texte
        if (event.type === 'input') {
            // Récupérer le texte avant l'événement
            const originalText = element.getAttribute('data-last-valid') || '';
            
            // Si le nouveau texte a plus de mots, restaurer l'ancien
            const currentWordCount = countWords(element.innerHTML);
            if (currentWordCount > config.maxMots) {
                element.innerHTML = originalText;
                
                // Déplacer le curseur à la fin
                const range = document.createRange();
                const selection = window.getSelection();
                range.selectNodeContents(element);
                range.collapse(false);
                selection.removeAllRanges();
                selection.addRange(range);
                
                // Mettre à jour le champ caché
                updateHiddenField(field);
            }
        }
        
        // Empêcher l'ajout de caractères pour certains événements
        if (event.type === 'beforeinput') {
            const inputTypesToBlock = ['insertText', 'insertParagraph', 'insertLineBreak', 'formatSetBlockTextDirection'];
            if (inputTypesToBlock.includes(event.inputType)) {
                event.preventDefault();
                return false;
            }
        }
        
        if (event.type === 'keypress') {
            // Permettre seulement certaines touches de contrôle
            const allowedKeys = [
                8,  // Backspace
                13, // Enter
                46, // Delete
                37, // Flèche gauche
                38, // Flèche haut
                39, // Flèche droite
                40  // Flèche bas
            ];
            
            if (!allowedKeys.includes(event.keyCode)) {
                event.preventDefault();
                return false;
            }
        }
    }
    
    // Sauvegarder l'état valide
    element.setAttribute('data-last-valid', element.innerHTML);
    
    return true;
}

// Fonction pour mettre à jour le champ caché
function updateHiddenField(field) {
    const config = LIMIT_CONFIG[field];
    if (!config) return;
    
    const element = document.getElementById(config.elementId);
    const hiddenElement = document.getElementById(config.hiddenId);
    
    if (element && hiddenElement) {
        hiddenElement.value = element.innerHTML;
    }
}

// Fonction pour initialiser la limitation de mots
function initWordLimits() {
    Object.keys(LIMIT_CONFIG).forEach(field => {
        const config = LIMIT_CONFIG[field];
        const element = document.getElementById(config.elementId);
        
        if (element) {
            // Ajouter les événements
            element.addEventListener('input', (e) => {
                validateWordLimit(field, e);
                updateHiddenField(field);
                
                // Pour la description, mettre à jour aussi le compteur de caractères
                if (field === 'description') {
                    updateDescriptionCount();
                }
            });
            
            element.addEventListener('keypress', (e) => {
                validateWordLimit(field, e);
            });
            
            element.addEventListener('beforeinput', (e) => {
                validateWordLimit(field, e);
            });
            
            element.addEventListener('paste', (e) => {
                // Gérer le collage
                e.preventDefault();
                
                // Récupérer le texte collé
                const clipboardData = e.clipboardData || window.clipboardData;
                const pastedText = clipboardData.getData('text/plain');
                
                if (!pastedText) return;
                
                // Insérer le texte au point d'insertion
                const selection = window.getSelection();
                if (selection.rangeCount) {
                    const range = selection.getRangeAt(0);
                    range.deleteContents();
                    
                    // Créer un nœud de texte avec le contenu collé
                    const textNode = document.createTextNode(pastedText);
                    range.insertNode(textNode);
                    range.setStartAfter(textNode);
                    selection.removeAllRanges();
                    selection.addRange(range);
                }
                
                // Valider après collage
                setTimeout(() => {
                    validateWordLimit(field, { type: 'input' });
                    updateHiddenField(field);
                }, 0);
            });
            
            // Initialiser le compteur
            limitWords(field);
            updateHiddenField(field);
        }
    });
}

// Modification de la fonction updateHiddenTitre pour inclure la limitation
function updateHiddenTitre() {
    const titreDiv = document.getElementById('titre');
    const titreHidden = document.getElementById('titre_hidden');
    
    // Limiter les mots avant de sauvegarder
    limitWords('titre');
    
    // Sauvegarder seulement si dans la limite
    const wordCount = countWords(titreDiv.innerHTML);
    if (wordCount <= LIMIT_CONFIG.titre.maxMots) {
        titreHidden.value = titreDiv.innerHTML;
    }
    
    // Mettre à jour le compteur de description aussi
    updateDescriptionCount();
}

// Modification de la fonction updateHiddenDescription pour inclure la limitation
function updateHiddenDescription() {
    const descriptionDiv = document.getElementById('description');
    const descriptionHidden = document.getElementById('description_hidden');
    
    // Limiter les mots avant de sauvegarder
    limitWords('description');
    
    // Sauvegarder seulement si dans la limite
    const wordCount = countWords(descriptionDiv.innerHTML);
    if (wordCount <= LIMIT_CONFIG.description.maxMots) {
        descriptionHidden.value = descriptionDiv.innerHTML;
    }
    
    // Mettre à jour le compteur de caractères
    updateDescriptionCount();
}


    // ============================================
    // FONCTIONS DE NAVIGATION
    // ============================================

    // Fonction pour afficher le profil
    function showProfile(event) {
        if (event) event.preventDefault();
        
        // Masquer les autres sections
        document.getElementById('article-form-section').style.display = 'none';
        document.getElementById('articles-list-section').style.display = 'none';
        
        // Afficher la section profil
        const profileSection = document.getElementById('profile-section');
        profileSection.style.display = 'block';
        
        // Mettre à jour le menu de navigation
        document.querySelectorAll('.nav-link').forEach(link => {
            link.classList.remove('active');
        });
        
        // Ajouter la classe active au lien profil
        const profileLink = document.querySelector('.nav-link[onclick*="showProfile"]');
        if (profileLink) profileLink.classList.add('active');
        
        // Défiler vers la section profil
        setTimeout(() => {
            profileSection.scrollIntoView({ behavior: 'smooth' });
        }, 100);
        
        // Mettre à jour l'URL sans recharger la page
        const url = new URL(window.location);
        url.searchParams.set('show_profile', '1');
        url.searchParams.delete('editer_article');
        history.replaceState(null, null, url.toString());
        
        return false;
    }

    // Fonction pour afficher la liste des articles
    function showArticlesList(event) {
        if (event) event.preventDefault();
        
        // Afficher les sections articles
        document.getElementById('article-form-section').style.display = 'block';
        document.getElementById('articles-list-section').style.display = 'block';
        
        // Masquer la section profil
        document.getElementById('profile-section').style.display = 'none';
        
        // Mettre à jour le menu de navigation
        document.querySelectorAll('.nav-link').forEach(link => {
            link.classList.remove('active');
        });
        
        // Ajouter la classe active au lien articles
        const articlesLink = document.querySelector('.nav-link[onclick*="showArticlesList"]');
        if (articlesLink) articlesLink.classList.add('active');
        
        // Défiler vers la section articles
        setTimeout(() => {
            document.getElementById('articles-list-section').scrollIntoView({ behavior: 'smooth' });
        }, 100);
        
        // Mettre à jour l'URL
        const url = new URL(window.location);
        url.searchParams.delete('show_profile');
        url.searchParams.delete('editer_article');
        history.replaceState(null, null, url.toString());
        
        return false;
    }

    // Fonction pour afficher le formulaire d'article
    function showArticleForm(event) {
        if (event) event.preventDefault();
        
        // Afficher les sections articles
        document.getElementById('article-form-section').style.display = 'block';
        document.getElementById('articles-list-section').style.display = 'block';
        
        // Masquer la section profil
        document.getElementById('profile-section').style.display = 'none';
        
        // Mettre à jour le menu de navigation
        document.querySelectorAll('.nav-link').forEach(link => {
            link.classList.remove('active');
        });
        
        // Ajouter la classe active au lien nouvel article
        const newArticleLink = document.querySelector('.nav-link[href="redacteur.php"]');
        if (newArticleLink) newArticleLink.classList.add('active');
        
        // Défiler vers le formulaire si en mode édition
        if (document.getElementById('article_id') && document.getElementById('article_id').value) {
            setTimeout(() => {
                document.getElementById('article-form-section').scrollIntoView({ behavior: 'smooth' });
            }, 100);
        }
        
        // Mettre à jour l'URL
        const url = new URL(window.location);
        url.searchParams.delete('show_profile');
        history.replaceState(null, null, url.toString());
        
        if (event) return false;
    }

    // ============================================
    // FONCTIONS DE GESTION DU CONTENU
    // ============================================

    // Mise à jour des champs cachés pour le titre et la description
    function updateHiddenTitre() {
        const titreDiv = document.getElementById('titre');
        const titreHidden = document.getElementById('titre_hidden');
        titreHidden.value = titreDiv.innerHTML;
        
        // Mise à jour du compteur pour la description
        updateDescriptionCount();
    }
    
    function updateHiddenDescription() {
        const descriptionDiv = document.getElementById('description');
        const descriptionHidden = document.getElementById('description_hidden');
        
        // Enlever les balises HTML pour compter seulement le texte
        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = descriptionDiv.innerHTML;
        const plainText = tempDiv.textContent || tempDiv.innerText || '';
        
        descriptionHidden.value = descriptionDiv.innerHTML;
        
        // Mettre à jour le compteur
        const count = plainText.length;
        document.getElementById('descriptionCount').textContent = count;
        
        // Tronquer si nécessaire
        if (count > 200) {
            // Tronquer le HTML (approximation simple)
            descriptionDiv.innerHTML = descriptionDiv.innerHTML.substring(0, 300);
            updateHiddenDescription(); // Mettre à jour à nouveau
        }
    }
    
    function updateDescriptionCount() {
        const descriptionDiv = document.getElementById('description');
        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = descriptionDiv.innerHTML;
        const plainText = tempDiv.textContent || tempDiv.innerText || '';
        document.getElementById('descriptionCount').textContent = plainText.length;

        // Mettre à jour le compteur de mots pour la description
        limitWords('description');

        document.getElementById('descriptionCount').textContent = plainText.length + ' caractères';
    }


    // Fonction pour forcer les retours à la ligne dans les champs contenteditable
function forceLineBreaks(element) {
    element.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            
            // Insérer un saut de ligne dans le HTML
            const selection = window.getSelection();
            if (selection.rangeCount) {
                const range = selection.getRangeAt(0);
                const br = document.createElement('br');
                range.deleteContents();
                range.insertNode(br);
                
                // Déplacer le curseur après le <br>
                range.setStartAfter(br);
                range.collapse(true);
                selection.removeAllRanges();
                selection.addRange(range);
            }
        }
    });
    
    // Gérer le collage pour éviter les problèmes
    element.addEventListener('paste', function(e) {
        e.preventDefault();
        const text = (e.clipboardData || window.clipboardData).getData('text/plain');
        document.execCommand('insertText', false, text);
    });
}

// Fonction pour corriger l'affichage multi-lignes existant
function fixExistingContent(element) {
    if (element.innerHTML) {
        // Remplacer les retours à la ligne par des balises <br>
        let html = element.innerHTML;
        html = html.replace(/\n/g, '<br>');
        html = html.replace(/<div>/g, '<br>');
        html = html.replace(/<\/div>/g, '');
        html = html.replace(/<p>/g, '');
        html = html.replace(/<\/p>/g, '<br>');
        element.innerHTML = html;
    }
}

    // Gestion du profil
    function showProfileTab(tabId) {
        // Mettre à jour les onglets
        document.querySelectorAll('.profile-tab').forEach(tab => {
            tab.classList.remove('active');
        });
        document.querySelector(`.profile-tab[onclick="showProfileTab('${tabId}')"]`).classList.add('active');
        
        // Afficher la section correspondante
        document.querySelectorAll('.profile-section').forEach(section => {
            section.classList.remove('active');
        });
        document.getElementById(`profile-${tabId}`).classList.add('active');
    }

    // ============================================
    // FONCTIONS DE GESTION DES MÉDIAS
    // ============================================

    // Gestion des médias existants à supprimer
    let mediasToRemove = [];
    
    function removeExistingMedia(mediaId) {
        if (!mediasToRemove.includes(mediaId)) {
            mediasToRemove.push(mediaId);
            document.getElementById('medias_supprimes').value = mediasToRemove.join(',');
            
            const mediaElement = document.querySelector(`.media-item[data-media-id="${mediaId}"]`);
            if (mediaElement) {
                mediaElement.style.display = 'none';
            }
        }
    }

    // Gestion des nouveaux fichiers
    function handleFileSelect(input, type) {
        const files = input.files;
        const fileList = document.getElementById(type === 'image' ? 'imageList' : 'videoList');
        const previewContainer = document.getElementById('newMediaPreview');
        
        fileList.innerHTML = '';
        
        for (let i = 0; i < files.length; i++) {
            const file = files[i];
            const fileId = 'media-' + Date.now() + '-' + i;
            
            fileList.innerHTML += `<div>• ${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)</div>`;
            
            if (type === 'image') {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const mediaItem = document.createElement('div');
                    mediaItem.className = 'media-item';
                    mediaItem.id = fileId;
                    mediaItem.innerHTML = `
                        <img src="${e.target.result}" alt="${file.name}">
                        <div class="media-info">
                            <div><strong>${file.name}</strong></div>
                            <div>${(file.size / 1024).toFixed(2)} KB</div>
                        </div>
                        <button type="button" class="remove-media" onclick="removeNewMedia('${fileId}')">
                            <i class="fas fa-times"></i>
                        </button>
                    `;
                    previewContainer.appendChild(mediaItem);
                };
                reader.readAsDataURL(file);
            } else {
                const mediaItem = document.createElement('div');
                mediaItem.className = 'media-item';
                mediaItem.id = fileId;
                mediaItem.innerHTML = `
                    <div style="height: 150px; background: #f0f0f0; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-video fa-3x" style="color: #666;"></i>
                    </div>
                    <div class="media-info">
                        <div><strong>${file.name}</strong></div>
                        <div>${(file.size / 1024 / 1024).toFixed(2)} MB</div>
                    </div>
                    <button type="button" class="remove-media" onclick="removeNewMedia('${fileId}')">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                previewContainer.appendChild(mediaItem);
            }
        }
    }

    function removeNewMedia(elementId) {
        const element = document.getElementById(elementId);
        if (element) {
            element.remove();
        }
    }

    // ============================================
    // FONCTIONS DE GESTION DE LA PUBLICATION
    // ============================================

    // Gestion des options de publication
    function selectOption(option) {
        document.getElementById('action_type').value = option;
        
        // Mettre à jour l'apparence des options
        document.querySelectorAll('.programmation-option').forEach(el => {
            el.classList.remove('selected');
        });
        
        const selectedOption = document.querySelector(`.programmation-option[onclick="selectOption('${option}')"]`);
        if (selectedOption) {
            selectedOption.classList.add('selected');
        }
        
        // Gérer les champs de date/heure
        const datetimeFields = document.getElementById('datetimeFields');
        if (option === 'programmer') {
            datetimeFields.style.display = 'block';
        } else {
            datetimeFields.style.display = 'none';
        }
    }

    // ============================================
    // FONCTIONS DE FILTRAGE ET AFFICHAGE
    // ============================================

    // Filtrage des articles
    function filterArticles(status) {
        const articleItems = document.querySelectorAll('.article-item');
        articleItems.forEach(item => {
            if (status === 'all') {
                item.style.display = 'block';
            } else if (status === 'rejete') {
                // Pour les articles rejetés, on vérifie la classe CSS
                if (item.classList.contains('rejected-article')) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            } else if (item.dataset.status === status) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
        
        document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
        if (status === 'all') {
            document.querySelector('.tab.active').classList.add('active');
        } else {
            document.querySelector(`.tab[onclick*="${status}"]`).classList.add('active');
        }
    }

    function showPinnedArticles() {
        const articleItems = document.querySelectorAll('.article-item');
        articleItems.forEach(item => {
            if (item.classList.contains('pinned-article')) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
        
        document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
        // On n'a pas d'onglet pour les épinglés, donc on ne change pas l'onglet actif
    }

    function switchTab(tabName) {
        filterArticles(tabName);
    }

    // ============================================
    // FONCTIONS DE VALIDATION
    // ============================================

    // Validation du formulaire d'article
    document.getElementById('articleForm').addEventListener('submit', function(e) {
        tinymce.triggerSave();
        
        // Récupérer les valeurs des champs cachés
        const titre = document.getElementById('titre_hidden').value.trim();
        const categorie = document.getElementById('categorie_id').value;
        const description = document.getElementById('description_hidden').value.trim();
        const contenu = document.getElementById('contenu').value.trim();
        const actionType = document.getElementById('action_type').value;
        const datePub = document.getElementById('date_publication').value;
        const heurePub = document.getElementById('heure_publication').value;
        
        if (!titre || titre === '<br>') {
            e.preventDefault();
            alert('Le titre est obligatoire.');
            return false;
        }
        
        if (!categorie) {
            e.preventDefault();
            alert('Veuillez sélectionner une catégorie.');
            return false;
        }
        
        if (!description || description === '<br>') {
            e.preventDefault();
            alert('La description est obligatoire.');
            return false;
        }
        
        if (!contenu || contenu === '<p><br data-mce-bogus="1"></p>') {
            e.preventDefault();
            alert('Le contenu est obligatoire.');
            return false;
        }
        
        if (actionType === 'programmer') {
            if (!datePub || !heurePub) {
                e.preventDefault();
                alert('Pour programmer un article, veuillez spécifier une date et une heure.');
                return false;
            }
            
            const selectedDate = new Date(datePub + 'T' + heurePub + ':00');
            const now = new Date();
            
            if (selectedDate <= now) {
                e.preventDefault();
                alert('La date de soumission doit être dans le futur.');
                return false;
            }
        }
        
        return true;
    });

    // Vérification de la force du mot de passe
    function checkPasswordStrength(password) {
        const strengthBar = document.getElementById('passwordStrengthBar');
        const hint = document.getElementById('passwordHint');
        
        // Réinitialiser
        strengthBar.style.width = '0%';
        strengthBar.className = 'password-strength-bar';
        
        if (password.length === 0) {
            hint.textContent = 'Le mot de passe doit contenir au moins 6 caractères';
            return;
        }
        
        if (password.length < 6) {
            strengthBar.style.width = '20%';
            strengthBar.classList.add('strength-weak');
            hint.textContent = 'Mot de passe trop court (minimum 6 caractères)';
            return;
        }
        
        // Calculer la force
        let strength = 0;
        
        // Longueur
        if (password.length >= 8) strength += 1;
        if (password.length >= 12) strength += 1;
        
        // Complexité
        if (/[A-Z]/.test(password)) strength += 1; // Majuscule
        if (/[0-9]/.test(password)) strength += 1; // Chiffre
        if (/[^A-Za-z0-9]/.test(password)) strength += 1; // Caractère spécial
        
        // Déterminer la force
        let width, colorClass, message;
        
        if (strength <= 2) {
            width = '40%';
            colorClass = 'strength-weak';
            message = 'Mot de passe faible';
        } else if (strength <= 4) {
            width = '70%';
            colorClass = 'strength-medium';
            message = 'Mot de passe moyen';
        } else {
            width = '100%';
            colorClass = 'strength-strong';
            message = 'Mot de passe fort';
        }
        
        // Mettre à jour l'affichage
        strengthBar.style.width = width;
        strengthBar.classList.add(colorClass);
        hint.textContent = message;
        
        // Vérifier la correspondance des mots de passe
        checkPasswordMatch();
    }

    // Vérification de la correspondance des mots de passe
    function checkPasswordMatch() {
        const newPassword = document.getElementById('new_password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        const hint = document.getElementById('passwordMatchHint');
        
        if (confirmPassword.length === 0) {
            hint.textContent = '';
            return;
        }
        
        if (newPassword === confirmPassword) {
            hint.textContent = '✓ Les mots de passe correspondent';
            hint.style.color = '#2ecc71';
        } else {
            hint.textContent = '✗ Les mots de passe ne correspondent pas';
            hint.style.color = '#e74c3c';
        }
    }

    // Validation du formulaire de changement de mot de passe
    const passwordForm = document.querySelector('form[name="change_password"]');
    if (passwordForm) {
        passwordForm.addEventListener('submit', function(e) {
            const currentPassword = document.getElementById('current_password').value;
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (!currentPassword) {
                e.preventDefault();
                alert('Veuillez entrer votre mot de passe actuel.');
                return false;
            }
            
            if (!newPassword) {
                e.preventDefault();
                alert('Veuillez entrer un nouveau mot de passe.');
                return false;
            }
            
            if (newPassword.length < 6) {
                e.preventDefault();
                alert('Le nouveau mot de passe doit contenir au moins 6 caractères.');
                return false;
            }
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('Les nouveaux mots de passe ne correspondent pas.');
                return false;
            }
            
            return true;
        });
    }

    // ============================================
    // FONCTIONS D'INTERFACE UTILISATEUR
    // ============================================

    // Fonctions de mise en forme pour le titre et la description
    function formatText(field, command) {
        const element = document.getElementById(field);
        
        // Sauvegarder la sélection
        const selection = window.getSelection();
        const range = selection.getRangeAt(0);
        
        // Appliquer la commande
        document.execCommand(command, false, null);
        
        // Mettre à jour le champ caché
        if (field === 'titre') {
            updateHiddenTitre();
        } else if (field === 'description') {
            updateHiddenDescription();
        }
    }
    
    function clearFormat(field) {
        const element = document.getElementById(field);
        
        // Sauvegarder le HTML
        let html = element.innerHTML;
        
        // Supprimer les balises de formatage simples
        html = html.replace(/<\/?(b|strong|i|em|u|span)[^>]*>/gi, '');
        
        // Remplacer les balises de mise en forme par leur contenu
        element.innerHTML = html;
        
        // Mettre à jour le champ caché
        if (field === 'titre') {
            updateHiddenTitre();
        } else if (field === 'description') {
            updateHiddenDescription();
        }
    }

    // Gestion de la modal des détails de la note
    function showNoteDetails() {
        document.getElementById('noteDetailsModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    
    function hideNoteDetails() {
        document.getElementById('noteDetailsModal').style.display = 'none';
        document.body.style.overflow = 'auto';
    }

    // ============================================
    // ÉVÉNEMENTS ET INITIALISATION
    // ============================================

    // Gestion du compteur de caractères pour la description
    const descriptionInput = document.getElementById('description');
    if (descriptionInput) {
        descriptionInput.addEventListener('input', function() {
            updateDescriptionCount();
        });
        
        updateDescriptionCount();
    }

    // Date minimum pour le champ date
    const dateInput = document.getElementById('date_publication');
    if (dateInput) {
        const today = new Date().toISOString().split('T')[0];
        dateInput.min = today;
    }

    // Recherche automatique avec délai
    let searchTimeout;
    const searchInput = document.getElementById('search');
    
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function() {
                document.getElementById('searchForm').submit();
            }, 800); // 800ms de délai
        });
    }

    // Recherche automatique lors du changement des filtres
    const searchCategory = document.getElementById('search_category');
    const searchStatus = document.getElementById('search_status');
    
    if (searchCategory) {
        searchCategory.addEventListener('change', function() {
            document.getElementById('searchForm').submit();
        });
    }
    
    if (searchStatus) {
        searchStatus.addEventListener('change', function() {
            document.getElementById('searchForm').submit();
        });
    }

    // Gestion des boutons de la barre d'outils
    document.querySelectorAll('.toolbar-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            // Enlever la classe active de tous les boutons du même groupe
            const toolbar = this.closest('.toolbar');
            toolbar.querySelectorAll('.toolbar-btn').forEach(b => {
                b.classList.remove('active');
            });
            
            // Ajouter la classe active au bouton cliqué
            this.classList.add('active');
        });
    });

    // Ajouter les événements pour la vérification des mots de passe
    document.getElementById('new_password').addEventListener('input', function() {
        checkPasswordStrength(this.value);
    });
    
    document.getElementById('confirm_password').addEventListener('input', checkPasswordMatch);

    // Confirmation avant suppression
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!confirm('Êtes-vous sûr de vouloir supprimer cet article ? Cette action est irréversible.')) {
                e.preventDefault();
            }
        });
    });

    // Confirmation pour l'épinglage/désépinglage
    document.querySelectorAll('.pin-btn, .unpin-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            const action = this.classList.contains('pin-btn') ? 'épingler' : 'désépingler';
            if (!confirm(`Êtes-vous sûr de vouloir ${action} cet article ?`)) {
                e.preventDefault();
            }
        });
    });

    // Fermer la modal en cliquant en dehors
    document.getElementById('noteDetailsModal').addEventListener('click', function(e) {
        if (e.target === this) {
            hideNoteDetails();
        }
    });
    
    // Fermer la modal avec la touche Echap
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && document.getElementById('noteDetailsModal').style.display === 'flex') {
            hideNoteDetails();
        }
    });

    // Vérification automatique des validations
    function checkAutoValidation() {
        setTimeout(() => {
            fetch('check_validation.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.published > 0) {
                        location.reload();
                    }
                })
                .catch(error => console.error('Erreur vérification validation:', error));
            
            checkAutoValidation();
        }, 300000);
    }

    // ============================================
    // INITIALISATION PRINCIPALE
    // ============================================

    document.addEventListener('DOMContentLoaded', function() {
        // Initialiser les champs cachés
        updateHiddenTitre();
        updateHiddenDescription();

         // Initialiser les limites de mots
        initWordLimits();
        
        // Initialiser les champs cachés
        updateHiddenTitre();
        updateHiddenDescription();
        
        // Si on est en mode édition et que l'article est programmé, sélectionner l'option "programmer"
        <?php if ($isEditMode && isset($articleToEdit['statut']) && $articleToEdit['statut'] === 'programme'): ?>
            selectOption('programmer');
            document.getElementById('option_programmer').checked = true;
        <?php else: ?>
            selectOption('soumettre');
            document.getElementById('option_soumettre').checked = true;
        <?php endif; ?>
        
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
        
        // Définir la navigation initiale
        const urlParams = new URLSearchParams(window.location.search);
        
        if (urlParams.has('show_profile')) {
            showProfile();
        } else if (urlParams.has('editer_article')) {
            // Mode édition d'article - afficher le formulaire
            showArticleForm();
            // Défiler vers le formulaire
            setTimeout(() => {
                document.getElementById('article-form-section').scrollIntoView({ behavior: 'smooth' });
            }, 100);
        } else {
            // Par défaut, afficher le formulaire d'article
            showArticleForm();
        }
        
        // Gestion du lien "Nouvel Article"
        const newArticleLink = document.querySelector('.nav-link[href="redacteur.php"]');
        if (newArticleLink) {
            newArticleLink.addEventListener('click', function(e) {
                if (window.location.href.includes('redacteur.php')) {
                    e.preventDefault();
                    showArticleForm(e);
                }
            });
        }
        
        // Démarrage de la vérification automatique
        checkAutoValidation();
    });
</script>
</body>
</html>
