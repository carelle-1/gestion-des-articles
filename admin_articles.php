<?php
session_start();
require_once 'config.php';

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$pdo = getConnection();
$errors = [];
$success = '';
$current_article = null;

// Traitement de la modification d'un article
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_article'])) {
    $id = intval($_POST['id'] ?? 0);
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $contenu = trim($_POST['contenu'] ?? '');
    $categorie_id = intval($_POST['categorie_id'] ?? 0);
    $statut = $_POST['statut'] ?? '';
    $valide = $_POST['valide'] ?? '';
    $epingle = isset($_POST['epingle']) ? 1 : 0;
    
    // Gestion de l'image principale
    $image_principale = null;
    
    // DEBUG: Activer en cas de besoin seulement
    // error_log("POST - Statut: '$statut', Validation: '$valide'");
    
    // Validation
    $validation_errors = [];
    
    if (empty($titre)) {
        $validation_errors[] = "Le titre est obligatoire.";
    }
    
    if (empty($description)) {
        $validation_errors[] = "La description est obligatoire.";
    }
    
    if (empty($contenu)) {
        $validation_errors[] = "Le contenu est obligatoire.";
    }
    
    if (empty($categorie_id)) {
        $validation_errors[] = "La catégorie est obligatoire.";
    }
    
    if (empty($statut)) {
        $validation_errors[] = "Le statut est obligatoire.";
    }
    
    if (empty($valide)) {
        $validation_errors[] = "La validation est obligatoire.";
    }
    
    // CORRECTION: Vérifier les valeurs valides pour statut et validation
    $statuts_valides = ['publie', 'brouillon', 'programme'];
    $validations_valides = ['approuve', 'en_attente', 'rejete'];
    
    if (!empty($statut) && !in_array($statut, $statuts_valides)) {
        $validation_errors[] = "Statut invalide. Valeurs acceptées: " . implode(', ', $statuts_valides);
    }
    
    if (!empty($valide) && !in_array($valide, $validations_valides)) {
        $validation_errors[] = "Validation invalide. Valeurs acceptées: " . implode(', ', $validations_valides);
    }
    
    // Traitement du téléchargement de l'image
    if (isset($_FILES['image_principale']) && $_FILES['image_principale']['error'] === UPLOAD_ERR_OK) {
        $image = $_FILES['image_principale'];
        
        // Vérifier le type de fichier
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $image['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mime_type, $allowed_types)) {
            $validation_errors[] = "Format d'image non supporté. Formats acceptés: JPEG, PNG, GIF, WebP";
        }
        
        // Vérifier la taille (max 5MB)
        $max_size = 5 * 1024 * 1024; // 5MB
        if ($image['size'] > $max_size) {
            $validation_errors[] = "L'image est trop volumineuse. Taille maximum: 5MB";
        }
        
        // Si pas d'erreur, traiter l'image
        if (empty($validation_errors)) {
            // Créer le dossier s'il n'existe pas
            $upload_dir = 'uploads/articles/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Générer un nom unique pour l'image
            $extension = pathinfo($image['name'], PATHINFO_EXTENSION);
            $filename = uniqid('article_', true) . '.' . $extension;
            $destination = $upload_dir . $filename;
            
            // Déplacer le fichier
            if (move_uploaded_file($image['tmp_name'], $destination)) {
                // Redimensionner l'image si nécessaire
                $image_principale = $filename;
                
                // Récupérer l'ancienne image pour la supprimer plus tard
                $stmt = $pdo->prepare("SELECT image_principale FROM articles WHERE id = ?");
                $stmt->execute([$id]);
                $old_image = $stmt->fetchColumn();
                
                // Supprimer l'ancienne image si elle existe
                if ($old_image && file_exists($upload_dir . $old_image)) {
                    unlink($upload_dir . $old_image);
                }
            } else {
                $validation_errors[] = "Erreur lors du téléchargement de l'image.";
            }
        }
    }
    
    // Vérifier s'il y a une checkbox pour supprimer l'image existante
    if (isset($_POST['supprimer_image']) && $_POST['supprimer_image'] == 1) {
        // Récupérer l'ancienne image pour la supprimer
        $stmt = $pdo->prepare("SELECT image_principale FROM articles WHERE id = ?");
        $stmt->execute([$id]);
        $old_image = $stmt->fetchColumn();
        
        // Supprimer l'image du serveur
        if ($old_image) {
            $upload_dir = 'uploads/articles/';
            if (file_exists($upload_dir . $old_image)) {
                unlink($upload_dir . $old_image);
            }
        }
        $image_principale = NULL; // Mettre à NULL dans la base
    }
    
    if (empty($validation_errors)) {
        try {
            // Vérifier si l'article existe
            $stmt = $pdo->prepare("SELECT id FROM articles WHERE id = ?");
            $stmt->execute([$id]);
            
            if ($stmt->fetch()) {
                // Construire la requête en fonction de la présence d'une nouvelle image
                if ($image_principale !== null) {
                    // Si l'article est publié, mettre à jour la date de publication réelle
                    if ($statut === 'publie') {
                        $stmt = $pdo->prepare("UPDATE articles SET 
                            titre = ?, 
                            description = ?, 
                            contenu = ?, 
                            categorie_id = ?, 
                            statut = ?, 
                            valide = ?, 
                            epingle = ?, 
                            image_principale = ?,
                            date_publication_reelle = COALESCE(date_publication_reelle, NOW()),
                            date_modification = NOW() 
                            WHERE id = ?");
                        
                        $params = [$titre, $description, $contenu, $categorie_id, $statut, $valide, $epingle, $image_principale, $id];
                    } else {
                        $stmt = $pdo->prepare("UPDATE articles SET 
                            titre = ?, 
                            description = ?, 
                            contenu = ?, 
                            categorie_id = ?, 
                            statut = ?, 
                            valide = ?, 
                            epingle = ?, 
                            image_principale = ?,
                            date_modification = NOW() 
                            WHERE id = ?");
                        
                        $params = [$titre, $description, $contenu, $categorie_id, $statut, $valide, $epingle, $image_principale, $id];
                    }
                } else {
                    // Si pas de nouvelle image, ne pas modifier le champ image_principale
                    if ($statut === 'publie') {
                        $stmt = $pdo->prepare("UPDATE articles SET 
                            titre = ?, 
                            description = ?, 
                            contenu = ?, 
                            categorie_id = ?, 
                            statut = ?, 
                            valide = ?, 
                            epingle = ?,
                            date_publication_reelle = COALESCE(date_publication_reelle, NOW()),
                            date_modification = NOW() 
                            WHERE id = ?");
                        
                        $params = [$titre, $description, $contenu, $categorie_id, $statut, $valide, $epingle, $id];
                    } else {
                        $stmt = $pdo->prepare("UPDATE articles SET 
                            titre = ?, 
                            description = ?, 
                            contenu = ?, 
                            categorie_id = ?, 
                            statut = ?, 
                            valide = ?, 
                            epingle = ?,
                            date_modification = NOW() 
                            WHERE id = ?");
                        
                        $params = [$titre, $description, $contenu, $categorie_id, $statut, $valide, $epingle, $id];
                    }
                }
                
                if ($stmt->execute($params)) {
                    $success = "Article modifié avec succès !";
                    // Stocker le message dans la session
                    $_SESSION['success_message'] = $success;
                    header("Location: admin_articles.php");
                    exit();
                } else {
                    $errors[] = "Erreur lors de la modification de l'article.";
                }
            } else {
                $errors[] = "Article non trouvé.";
            }
        } catch (PDOException $e) {
            $errors[] = "Erreur : " . $e->getMessage();
        }
    } else {
        // Ajouter les erreurs de validation
        $errors = array_merge($errors, $validation_errors);
        // Stocker les données du formulaire pour les réafficher
        $_SESSION['form_data'] = [
            'titre' => $titre,
            'description' => $description,
            'contenu' => $contenu,
            'categorie_id' => $categorie_id,
            'statut' => $statut,
            'valide' => $valide,
            'epingle' => $epingle
        ];
        $_SESSION['form_errors'] = $validation_errors;
        // Rediriger vers la page d'édition
        header("Location: admin_articles.php?edit=" . $id);
        exit();
    }
}

// Traitement de la suppression d'un article
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id'] ?? 0);
    
    if ($id > 0) {
        try {
            // Vérifier si l'article existe
            $stmt = $pdo->prepare("SELECT id, image_principale FROM articles WHERE id = ?");
            $stmt->execute([$id]);
            $article = $stmt->fetch();
            
            if ($article) {
                // Supprimer l'image associée si elle existe
                if ($article['image_principale']) {
                    $upload_dir = 'uploads/articles/';
                    if (file_exists($upload_dir . $article['image_principale'])) {
                        unlink($upload_dir . $article['image_principale']);
                    }
                }
                
                // D'abord supprimer les commentaires associés
                try {
                    // Vérifier la structure de la table commentaires
                    $stmt_check = $pdo->query("SHOW TABLES LIKE 'commentaires'");
                    if ($stmt_check->rowCount() > 0) {
                        // Vérifier les colonnes possibles
                        $stmt_cols = $pdo->query("SHOW COLUMNS FROM commentaires");
                        $columns = $stmt_cols->fetchAll(PDO::FETCH_COLUMN);
                        
                        if (in_array('id_article', $columns)) {
                            $stmt = $pdo->prepare("DELETE FROM commentaires WHERE id_article = ?");
                            $stmt->execute([$id]);
                        } elseif (in_array('article_id', $columns)) {
                            $stmt = $pdo->prepare("DELETE FROM commentaires WHERE article_id = ?");
                            $stmt->execute([$id]);
                        }
                    }
                } catch (PDOException $e) {
                    // Ignorer l'erreur si la table n'existe pas ou si la colonne est différente
                    error_log("Note: Impossible de supprimer les commentaires: " . $e->getMessage());
                }
                
                // Puis supprimer l'article
                $stmt = $pdo->prepare("DELETE FROM articles WHERE id = ?");
                if ($stmt->execute([$id])) {
                    $_SESSION['success_message'] = "Article supprimé avec succès !";
                } else {
                    $_SESSION['error_message'] = "Erreur lors de la suppression de l'article.";
                }
            } else {
                $_SESSION['error_message'] = "Article non trouvé.";
            }
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur SQL : " . $e->getMessage();
        }
    } else {
        $_SESSION['error_message'] = "ID d'article invalide.";
    }
    
    header("Location: admin_articles.php");
    exit();
}

// Traitement du changement de statut d'épinglage
if (isset($_GET['action']) && $_GET['action'] === 'toggle_pin' && isset($_GET['id'])) {
    $id = intval($_GET['id'] ?? 0);
    
    if ($id > 0) {
        try {
            // Récupérer l'état actuel
            $stmt = $pdo->prepare("SELECT epingle FROM articles WHERE id = ?");
            $stmt->execute([$id]);
            $article = $stmt->fetch();
            
            if ($article) {
                $new_pin = $article['epingle'] ? 0 : 1;
                $stmt = $pdo->prepare("UPDATE articles SET epingle = ?, date_modification = NOW() WHERE id = ?");
                if ($stmt->execute([$new_pin, $id])) {
                    $pin_text = $new_pin ? 'épinglé' : 'désépinglé';
                    $_SESSION['success_message'] = "Article $pin_text avec succès !";
                }
            } else {
                $_SESSION['error_message'] = "Article non trouvé.";
            }
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur : " . $e->getMessage();
        }
    } else {
        $_SESSION['error_message'] = "ID d'article invalide.";
    }
    
    header("Location: admin_articles.php");
    exit();
}

// Récupérer les messages de session
if (isset($_SESSION['success_message'])) {
    $success = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

if (isset($_SESSION['error_message'])) {
    $errors[] = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// Récupérer les données du formulaire en cas d'erreur
$form_data = [];
if (isset($_SESSION['form_data'])) {
    $form_data = $_SESSION['form_data'];
    unset($_SESSION['form_data']);
}

if (isset($_SESSION['form_errors'])) {
    $errors = array_merge($errors, $_SESSION['form_errors']);
    unset($_SESSION['form_errors']);
}

// Récupérer un article spécifique pour modification
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $id = intval($_GET['edit']);
    if ($id > 0) {
        $stmt = $pdo->prepare("SELECT a.*, u.nom as redacteur_nom, c.nom as categorie_nom 
                              FROM articles a 
                              LEFT JOIN utilisateurs u ON a.id_redacteur = u.id 
                              LEFT JOIN categories c ON a.categorie_id = c.id 
                              WHERE a.id = ?");
        $stmt->execute([$id]);
        $current_article = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$current_article) {
            $errors[] = "Article non trouvé.";
        } elseif (!empty($form_data)) {
            // Si on a des données de formulaire (en cas d'erreur), les utiliser
            $current_article['titre'] = $form_data['titre'] ?? $current_article['titre'];
            $current_article['description'] = $form_data['description'] ?? $current_article['description'];
            $current_article['contenu'] = $form_data['contenu'] ?? $current_article['contenu'];
            $current_article['categorie_id'] = $form_data['categorie_id'] ?? $current_article['categorie_id'];
            $current_article['statut'] = $form_data['statut'] ?? $current_article['statut'];
            $current_article['valide'] = $form_data['valide'] ?? $current_article['valide'];
            $current_article['epingle'] = isset($form_data['epingle']) ? 1 : ($current_article['epingle'] ?? 0);
        }
    }
}

// Récupérer les filtres
$filtre_redacteur = $_GET['redacteur'] ?? '';
$filtre_statut = $_GET['statut'] ?? '';
$filtre_periode = $_GET['periode'] ?? '';
$filtre_validation = $_GET['validation'] ?? '';

// Construire la requête avec filtres
$query = "SELECT a.*, u.nom as redacteur_nom, c.nom as categorie_nom 
          FROM articles a 
          LEFT JOIN utilisateurs u ON a.id_redacteur = u.id 
          LEFT JOIN categories c ON a.categorie_id = c.id 
          WHERE 1=1";

$params = [];

// Filtrer par rédacteur
if (!empty($filtre_redacteur)) {
    $query .= " AND u.id = ?";
    $params[] = $filtre_redacteur;
}

// Filtrer par statut
if (!empty($filtre_statut)) {
    $query .= " AND a.statut = ?";
    $params[] = $filtre_statut;
}

// Filtrer par validation
if (!empty($filtre_validation)) {
    $query .= " AND a.valide = ?";
    $params[] = $filtre_validation;
}

// Filtrer par période
if (!empty($filtre_periode)) {
    switch($filtre_periode) {
        case 'today':
            $query .= " AND DATE(a.date_publication_reelle) = CURDATE()";
            break;
        case 'week':
            $query .= " AND a.date_publication_reelle >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
            break;
        case 'month':
            $query .= " AND a.date_publication_reelle >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
            break;
        case 'year':
            $query .= " AND a.date_publication_reelle >= DATE_SUB(CURDATE(), INTERVAL 365 DAY)";
            break;
    }
}

$query .= " ORDER BY a.epingle DESC, a.date_publication_reelle DESC, a.date_creation DESC";

// Exécuter la requête
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer la liste des rédacteurs pour le filtre
$redacteurs = $pdo->query("SELECT id, nom FROM utilisateurs WHERE role = 'redacteur' ORDER BY nom")->fetchAll();

// Récupérer la liste des catégories
$categories = $pdo->query("SELECT id, nom FROM categories ORDER BY nom")->fetchAll();

// Compter les articles par statut
$stats = [
    'total' => 0,
    'publie' => 0,
    'brouillon' => 0,
    'programme' => 0,
    'approuve' => 0,
    'en_attente' => 0,
    'rejete' => 0,
    'epingle' => 0,
    'vues_total' => 0
];

foreach ($articles as $article) {
    $stats['total']++;
    $stats['vues_total'] += intval($article['nb_vues'] ?? 0);
    
    // Compter par statut
    $statut = strtolower($article['statut']);
    if (in_array($statut, ['publié', 'publie'])) {
        $stats['publie']++;
    } elseif ($statut === 'brouillon') {
        $stats['brouillon']++;
    } elseif (in_array($statut, ['programmé', 'programme'])) {
        $stats['programme']++;
    }
    
    // Compter par validation
    $valide = strtolower($article['valide'] ?? '');
    if ($valide === 'approuve') {
        $stats['approuve']++;
    } elseif ($valide === 'en_attente') {
        $stats['en_attente']++;
    } elseif ($valide === 'rejete') {
        $stats['rejete']++;
    }
    
    // Compter les épinglés
    if ($article['epingle']) {
        $stats['epingle']++;
    }
}

// Récupérer le nom d'utilisateur depuis la session
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Administrateur';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Tous les Articles - Admin Ghostroar</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    <!-- CKEditor 5 Classic Build with plugins -->
    <script src="https://cdn.ckeditor.com/ckeditor5/39.0.0/classic/ckeditor.js"></script>
    <script src="https://cdn.ckeditor.com/ckeditor5/39.0.0/classic/translations/fr.js"></script>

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
            flex-direction: column;
        }

        /* Sidebar - Version Mobile First */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 60px;
            background: linear-gradient(180deg, var(--primary-color), var(--primary-dark));
            color: white;
            z-index: 1000;
            box-shadow: var(--shadow);
            transition: all var(--transition-speed);
            overflow: hidden;
        }

        .sidebar.show {
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            height: 60px;
        }

        .sidebar-header h2 {
            color: white;
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-header p {
            font-size: 12px;
            opacity: 0.8;
            display: none;
        }

        .menu-toggle {
            background: none;
            border: none;
            color: white;
            font-size: 20px;
            cursor: pointer;
            padding: 5px;
        }

        .sidebar-menu {
            padding: 10px 0;
            max-height: 0;
            overflow: hidden;
            transition: max-height var(--transition-speed);
        }

        .sidebar.show .sidebar-menu {
            max-height: calc(100vh - 60px);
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
            padding: 15px 20px;
            color: white;
            text-decoration: none;
            transition: all var(--transition-speed);
            border-left: 4px solid transparent;
        }

        .sidebar-menu a:hover {
            background-color: rgba(255, 255, 255, 0.1);
            border-left: 4px solid white;
            padding-left: 25px;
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
            min-width: 25px;
        }

        .sidebar-menu span {
            white-space: nowrap;
        }

        /* Contenu principal */
        .main-content {
            flex: 1;
            margin-top: 60px;
            width: 100%;
        }

        /* Header */
        .header {
            display: none;
        }

        /* Header Mobile */
        .header-mobile {
            position: fixed;
            top: 60px;
            left: 0;
            width: 100%;
            background-color: white;
            height: 50px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 15px;
            box-shadow: var(--shadow);
            z-index: 999;
        }

        .header-left h1 {
            color: var(--primary-color);
            font-size: 18px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .user-profile-mobile {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar-mobile {
            width: 35px;
            height: 35px;
            background-color: var(--primary-color);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 16px;
        }

        /* Contenu principal */
        .articles-content {
            padding: 70px 15px 30px 15px;
        }

        /* Messages d'alerte */
        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            animation: slideIn 0.5s ease;
            font-size: 14px;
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
            font-size: 18px;
            flex-shrink: 0;
        }

        /* Statistiques */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 20px;
        }

        .stat-card {
            background-color: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 12px;
            transition: transform var(--transition-speed);
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }

        .stat-icon {
            width: 45px;
            height: 45px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
            flex-shrink: 0;
        }

        .stat-icon.total { background-color: #6c757d; }
        .stat-icon.publie { background-color: var(--primary-color); }
        .stat-icon.brouillon { background-color: #ffc107; }
        .stat-icon.programme { background-color: #17a2b8; }
        .stat-icon.approuve { background-color: #28a745; }
        .stat-icon.en_attente { background-color: #6c757d; }
        .stat-icon.rejete { background-color: #dc3545; }
        .stat-icon.epingle { background-color: #6610f2; }
        .stat-icon.vues { background-color: #20c997; }

        .stat-info h3 {
            font-size: 10px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
        }

        .stat-number {
            font-size: 20px;
            font-weight: bold;
            color: #333;
        }

        /* Section principale */
        .main-section {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: var(--shadow);
            margin-bottom: 25px;
        }

        .section-title {
            color: var(--primary-color);
            font-size: 18px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Filtres */
        .filters {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-bottom: 20px;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
            width: 100%;
        }

        .filter-group label {
            font-weight: 600;
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .filter-select {
            padding: 10px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            color: #333;
            cursor: pointer;
            transition: all var(--transition-speed);
            background-color: white;
            width: 100%;
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .filter-actions {
            display: flex;
            gap: 10px;
            width: 100%;
        }

        .btn {
            padding: 10px 15px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition-speed);
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            flex: 1;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
        }

        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background-color: #5a6268;
        }

        .btn-danger {
            background-color: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background-color: #c82333;
        }

        /* Table des articles */
        .table-container {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-top: 15px;
            border-radius: 8px;
            border: 1px solid #eee;
        }

        .articles-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        .articles-table th {
            background-color: #f8f9fa;
            padding: 12px 10px;
            text-align: left;
            font-weight: 600;
            color: #666;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #eee;
            white-space: nowrap;
        }

        .articles-table td {
            padding: 12px 10px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
            font-size: 14px;
        }

        .articles-table tr:hover {
            background-color: #f8f9fa;
        }

        .article-title {
            font-weight: 600;
            color: #333;
            font-size: 14px;
            line-height: 1.4;
        }

        .article-description {
            font-size: 12px;
            color: #666;
            margin-top: 3px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            line-height: 1.4;
        }

        /* Badges */
        .statut-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }

        .statut-publie {
            background-color: rgba(14, 166, 3, 0.1);
            color: var(--primary-color);
        }

        .statut-brouillon {
            background-color: rgba(255, 193, 7, 0.1);
            color: #ffc107;
        }

        .statut-programme {
            background-color: rgba(23, 162, 184, 0.1);
            color: #17a2b8;
        }

        .validation-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }

        .validation-approuve {
            background-color: rgba(40, 167, 69, 0.1);
            color: #28a745;
        }

        .validation-en_attente {
            background-color: rgba(108, 117, 125, 0.1);
            color: #6c757d;
        }

        .validation-rejete {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }

        .epingle-badge {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all var(--transition-speed);
            flex-shrink: 0;
        }

        .epingle-active {
            background-color: rgba(102, 16, 242, 0.1);
            color: #6610f2;
        }

        .epingle-inactive {
            background-color: rgba(233, 236, 239, 0.1);
            color: #adb5bd;
        }

        .epingle-active:hover {
            background-color: rgba(102, 16, 242, 0.2);
        }

        /* Statistiques de vues */
        .stats-views {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            color: #666;
            white-space: nowrap;
        }

        .stats-views i {
            color: var(--primary-color);
            font-size: 12px;
        }

        /* Actions */
        .action-dropdown {
            position: relative;
            display: inline-block;
        }

        .action-dropdown-toggle {
            padding: 6px;
            border-radius: 6px;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all var(--transition-speed);
            text-decoration: none;
            border: none;
            font-weight: 600;
            background-color: rgba(14, 166, 3, 0.1);
            color: var(--primary-color);
            width: 30px;
            height: 30px;
        }

        .action-dropdown-toggle:hover {
            background-color: var(--primary-color);
            color: white;
        }

        .action-dropdown-menu {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background-color: white;
            border-radius: 12px 12px 0 0;
            box-shadow: 0 -5px 20px rgba(0, 0, 0, 0.15);
            z-index: 1001;
            display: none;
            flex-direction: column;
            padding: 10px 0;
            transform: translateY(100%);
            transition: transform 0.3s ease;
        }

        .action-dropdown-menu.show {
            display: flex;
            transform: translateY(0);
        }

        .action-dropdown-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 15px 20px;
            color: #333;
            text-decoration: none;
            transition: all var(--transition-speed);
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            font-size: 15px;
        }

        .action-dropdown-item:last-child {
            border-bottom: none;
        }

        .action-dropdown-item:hover {
            background-color: #f8f9fa;
        }

        .action-dropdown-item i {
            width: 20px;
            font-size: 16px;
            text-align: center;
        }

        .action-dropdown-item.edit {
            color: var(--primary-color);
        }

        .action-dropdown-item.edit:hover {
            background-color: rgba(14, 166, 3, 0.1);
        }

        .action-dropdown-item.delete {
            color: #dc3545;
        }

        .action-dropdown-item.delete:hover {
            background-color: rgba(220, 53, 69, 0.1);
        }

        /* Modal pour modification */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1001;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease;
            padding: 15px;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background-color: white;
            border-radius: 12px;
            width: 100%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--shadow-hover);
            animation: modalSlideIn 0.3s ease;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-header {
            padding: 18px 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            background-color: white;
            z-index: 1;
        }

        .modal-header h3 {
            color: #333;
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .modal-body {
            padding: 20px;
        }

        .modal-footer {
            padding: 18px 20px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            position: sticky;
            bottom: 0;
            background-color: white;
            z-index: 1;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 22px;
            color: #666;
            cursor: pointer;
            transition: color var(--transition-speed);
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .close-modal:hover {
            color: #dc3545;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
            color: #333;
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all var(--transition-speed);
            background-color: #f9f9f9;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            background-color: white;
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        .form-row {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            flex-shrink: 0;
        }

        /* Aucun article */
        .no-articles {
            text-align: center;
            padding: 40px 15px;
            color: #666;
        }

        .no-articles i {
            font-size: 40px;
            margin-bottom: 15px;
            color: #ddd;
        }

        .no-articles h3 {
            font-size: 16px;
            margin-bottom: 8px;
            color: #333;
        }

        /* Style pour les champs invalides */
        .form-control.invalid {
            border-color: #dc3545;
            background-color: rgba(220, 53, 69, 0.05);
        }
        
        .error-message {
            color: #dc3545;
            font-size: 12px;
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        /* Nouveaux styles pour l'image */
        .article-image-container {
            width: 50px;
            height: 50px;
            border-radius: 6px;
            overflow: hidden;
            background-color: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            cursor: pointer;
            transition: all var(--transition-speed);
            flex-shrink: 0;
        }

        .article-image-container:hover {
            transform: scale(1.05);
            box-shadow: var(--shadow);
        }

        .article-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .no-image {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #e9ecef;
            color: #6c757d;
            font-size: 18px;
        }

        .image-preview {
            max-width: 100%;
            max-height: 200px;
            border-radius: 8px;
            margin-top: 10px;
            display: none;
        }

        .image-preview.show {
            display: block;
        }

        .current-image-section {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .current-image-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 15px;
            margin-top: 10px;
        }

        .current-image {
            max-width: 100%;
            max-height: 150px;
            border-radius: 8px;
            object-fit: cover;
        }

        .image-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
            width: 100%;
        }

        .remove-image-btn {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background-color var(--transition-speed);
            width: 100%;
        }

        .remove-image-btn:hover {
            background-color: #c82333;
        }

        .image-upload-container {
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            padding: 25px 15px;
            text-align: center;
            cursor: pointer;
            transition: all var(--transition-speed);
            margin-top: 15px;
        }

        .image-upload-container:hover {
            border-color: var(--primary-color);
            background-color: rgba(14, 166, 3, 0.05);
        }

        .image-upload-container i {
            font-size: 40px;
            color: #6c757d;
            margin-bottom: 10px;
        }

        .image-upload-text {
            color: #6c757d;
            font-size: 14px;
            margin-bottom: 5px;
        }

        .image-upload-hint {
            color: #adb5bd;
            font-size: 12px;
        }

        .image-upload-input {
            display: none;
        }

        .file-info {
            margin-top: 10px;
            font-size: 12px;
            color: #28a745;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        /* Ajustement de la table pour mobile */
        .articles-table td:nth-child(3), /* Rédacteur */
        .articles-table td:nth-child(5), /* Date publication */
        .articles-table td:nth-child(6) { /* Statistiques */
            display: none;
        }

        .articles-table th:nth-child(3),
        .articles-table th:nth-child(5),
        .articles-table th:nth-child(6) {
            display: none;
        }

        /* Version tablette */
        @media (min-width: 768px) {
            .dashboard-container {
                flex-direction: row;
            }

            .sidebar {
                width: 70px;
                height: 100vh;
                position: fixed;
                overflow-y: auto;
            }

            .sidebar-header {
                padding: 25px 10px;
                flex-direction: column;
                justify-content: center;
                height: auto;
            }

            .sidebar-header h2 {
                flex-direction: column;
                font-size: 16px;
                text-align: center;
            }

            .sidebar-header h2 span {
                display: none;
            }

            .menu-toggle {
                display: none;
            }

            .sidebar-menu {
                max-height: none;
                padding: 20px 0;
            }

            .sidebar-menu a {
                justify-content: center;
                padding: 15px 10px;
            }

            .sidebar-menu i {
                margin-right: 0;
                font-size: 20px;
            }

            .sidebar-menu span {
                display: none;
            }

            .main-content {
                margin-left: 70px;
                margin-top: 0;
            }

            .header-mobile {
                display: none;
            }

            .header {
                display: flex;
                background-color: white;
                height: var(--header-height);
                justify-content: space-between;
                align-items: center;
                padding: 0 25px;
                box-shadow: var(--shadow);
                position: sticky;
                top: 0;
                z-index: 100;
            }

            .header-left h1 {
                color: var(--primary-color);
                font-size: 22px;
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

            .articles-content {
                padding: 30px;
            }

            .stats-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 15px;
            }

            .filters {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
            }

            .filter-actions {
                grid-column: span 2;
                display: flex;
                justify-content: flex-end;
                gap: 10px;
            }

            .btn {
                flex: none;
                width: auto;
            }

            .articles-table td:nth-child(3),
            .articles-table td:nth-child(5),
            .articles-table td:nth-child(6) {
                display: table-cell;
            }

            .articles-table th:nth-child(3),
            .articles-table th:nth-child(5),
            .articles-table th:nth-child(6) {
                display: table-cell;
            }

            .action-dropdown-menu {
                position: absolute;
                bottom: auto;
                left: auto;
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
                padding: 5px 0;
                display: block;
            }

            .action-dropdown-menu.show {
                opacity: 1;
                visibility: visible;
                transform: translateY(0);
                display: block;
            }

            .action-dropdown-item {
                padding: 10px 15px;
                font-size: 13px;
            }

            .modal-content {
                max-width: 700px;
            }

            .form-row {
                flex-direction: row;
            }

            .form-row > .form-group {
                flex: 1;
            }

            .current-image-container {
                flex-direction: row;
                align-items: flex-start;
            }

            .image-actions {
                width: auto;
            }

            .remove-image-btn {
                width: auto;
                justify-content: flex-start;
            }
        }

        /* Version desktop */
        @media (min-width: 992px) {
            .sidebar {
                width: var(--sidebar-width);
            }

            .sidebar-header {
                padding: 25px 20px;
            }

            .sidebar-header h2 {
                flex-direction: row;
                font-size: 20px;
            }

            .sidebar-header h2 span {
                display: inline;
            }

            .sidebar-header p {
                display: block;
            }

            .sidebar-menu a {
                justify-content: flex-start;
                padding: 15px 25px;
            }

            .sidebar-menu i {
                margin-right: 15px;
            }

            .sidebar-menu span {
                display: inline;
            }

            .main-content {
                margin-left: var(--sidebar-width);
            }

            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }

            .filters {
                grid-template-columns: repeat(4, 1fr);
            }

            .filter-actions {
                grid-column: span 1;
                justify-content: flex-end;
            }

            .articles-table {
                min-width: 100%;
            }

            .modal-content {
                max-width: 800px;
            }
        }

        /* Version très grands écrans */
        @media (min-width: 1200px) {
            .articles-content {
                padding: 30px 40px;
            }
        }

        /* Améliorations pour très petits écrans */
        @media (max-width: 360px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .stat-card {
                padding: 12px;
            }
            
            .articles-content {
                padding: 60px 10px 20px 10px;
            }
            
            .modal {
                padding: 10px;
            }
            
            .modal-content {
                max-height: 85vh;
            }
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

        .stat-card, .main-section {
            animation: fadeInUp 0.5s ease;
        }
        
        /* Overlay pour mobile */
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }

        .overlay.show {
            display: block;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Overlay pour fermer le menu -->
        <div class="overlay" id="overlay" onclick="toggleMenu()"></div>
        
        <!-- Sidebar Mobile -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-ghost"></i> <span>Ghostroar</span></h2>
                <button class="menu-toggle" onclick="toggleMenu()">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
            
            <nav class="sidebar-menu">
                <ul>
                    <li><a href="admin.php"><i class="fas fa-tachometer-alt"></i> <span>Tableau de bord</span></a></li>
                    <li><a href="admin_categories.php"><i class="fas fa-folder"></i> <span>Catégories</span></a></li>
                    <li><a href="admin_commentaires.php"><i class="fas fa-comments"></i> <span>Commentaires</span></a></li>
                    <li><a href="admin_redacteurs.php"><i class="fas fa-edit"></i> <span>Rédacteurs</span></a></li>
                    <li><a href="admin_utilisateurs.php"><i class="fas fa-users"></i> <span>Tous les utilisateurs</span></a></li>
                    <li><a href="admin_popups.php"><i class="fas fa-window-maximize"></i> <span>Popups</span></a></li>
                    <li><a href="admin_articles.php" class="active"><i class="fas fa-newspaper"></i> <span>Tous les articles</span></a></li>
                    <li><a href="admin_stagiaires.php"><i class="fas fa-user-graduate"></i> <span>Stagiaires</span></a></li>
                    <li><a href="admin_ecrire_article.php"><i class="fas fa-pen"></i> <span>Écrire un article</span></a></li>
                    <li><a href="admin_pages.php"><i class="fas fa-file-alt"></i> <span>Gérer les pages</span></a></li>
                </ul>
            </nav>
        </aside>

        <!-- Contenu principal -->
        <main class="main-content">
            <!-- Header Desktop -->
            <header class="header">
                <div class="header-left">
                    <h1>Tous les Articles</h1>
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

            <!-- Header Mobile -->
            <div class="header-mobile">
                <div class="header-left">
                    <h1>Tous les Articles</h1>
                </div>
                
                <div class="user-profile-mobile">
                    <div class="user-avatar-mobile">
                        <?php echo isset($user_name) ? strtoupper(substr($user_name, 0, 1)) : 'A'; ?>
                    </div>
                </div>
            </div>

            <!-- Contenu principal -->
            <div class="articles-content">
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo $success; ?></span>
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
                            <i class="fas fa-newspaper"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Total</h3>
                            <div class="stat-number"><?php echo $stats['total']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon publie">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Publiés</h3>
                            <div class="stat-number"><?php echo $stats['publie']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon brouillon">
                            <i class="fas fa-edit"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Brouillons</h3>
                            <div class="stat-number"><?php echo $stats['brouillon']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon programme">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Programmés</h3>
                            <div class="stat-number"><?php echo $stats['programme']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon approuve">
                            <i class="fas fa-thumbs-up"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Approuvés</h3>
                            <div class="stat-number"><?php echo $stats['approuve']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon en_attente">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-info">
                            <h3>En attente</h3>
                            <div class="stat-number"><?php echo $stats['en_attente']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon rejete">
                            <i class="fas fa-thumbs-down"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Rejetés</h3>
                            <div class="stat-number"><?php echo $stats['rejete']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon epingle">
                            <i class="fas fa-thumbtack"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Épinglés</h3>
                            <div class="stat-number"><?php echo $stats['epingle']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon vues">
                            <i class="fas fa-eye"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Vues totales</h3>
                            <div class="stat-number"><?php echo $stats['vues_total']; ?></div>
                        </div>
                    </div>
                </section>

                <!-- Filtres -->
                <section class="main-section">
                    <h2 class="section-title">
                        <i class="fas fa-filter"></i> Filtres
                    </h2>
                    
                    <form method="GET" action="" class="filters">
                        <div class="filter-group">
                            <label for="redacteur">Rédacteur</label>
                            <select id="redacteur" name="redacteur" class="filter-select">
                                <option value="">Tous les rédacteurs</option>
                                <?php foreach ($redacteurs as $redacteur): ?>
                                <option value="<?php echo $redacteur['id']; ?>" <?php echo $filtre_redacteur == $redacteur['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($redacteur['nom'], ENT_QUOTES); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="statut">Statut</label>
                            <select id="statut" name="statut" class="filter-select">
                                <option value="">Tous les statuts</option>
                                <option value="publie" <?php echo $filtre_statut == 'publie' ? 'selected' : ''; ?>>Publié</option>
                                <option value="brouillon" <?php echo $filtre_statut == 'brouillon' ? 'selected' : ''; ?>>Brouillon</option>
                                <option value="programme" <?php echo $filtre_statut == 'programme' ? 'selected' : ''; ?>>Programmé</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="periode">Période de publication</label>
                            <select id="periode" name="periode" class="filter-select">
                                <option value="">Toutes les périodes</option>
                                <option value="today" <?php echo $filtre_periode == 'today' ? 'selected' : ''; ?>>Aujourd'hui</option>
                                <option value="week" <?php echo $filtre_periode == 'week' ? 'selected' : ''; ?>>Cette semaine</option>
                                <option value="month" <?php echo $filtre_periode == 'month' ? 'selected' : ''; ?>>Ce mois</option>
                                <option value="year" <?php echo $filtre_periode == 'year' ? 'selected' : ''; ?>>Cette année</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="validation">Validation</label>
                            <select id="validation" name="validation" class="filter-select">
                                <option value="">Toutes les validations</option>
                                <option value="approuve" <?php echo $filtre_validation == 'approuve' ? 'selected' : ''; ?>>Approuvé</option>
                                <option value="en_attente" <?php echo $filtre_validation == 'en_attente' ? 'selected' : ''; ?>>En attente</option>
                                <option value="rejete" <?php echo $filtre_validation == 'rejete' ? 'selected' : ''; ?>>Rejeté</option>
                            </select>
                        </div>
                        
                        <div class="filter-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Filtrer
                            </button>
                            <a href="admin_articles.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Réinitialiser
                            </a>
                        </div>
                    </form>
                    
                    <!-- Liste des articles -->
                    <div class="table-container">
                        <table class="articles-table">
                            <thead>
                                <tr>
                                    <th>Image</th>
                                    <th>Titre</th>
                                    <th>Rédacteur</th>
                                    <th>Catégorie</th>
                                    <th>Date</th>
                                    <th>Stats</th>
                                    <th>Statut</th>
                                    <th>Validation</th>
                                    <th>Épinglage</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($articles)): ?>
                                    <tr>
                                        <td colspan="10" style="text-align: center; padding: 40px 15px;">
                                            <div class="no-articles">
                                                <i class="fas fa-newspaper"></i>
                                                <h3>Aucun article trouvé</h3>
                                                <p><?php echo ($filtre_redacteur || $filtre_statut || $filtre_periode || $filtre_validation) ? 'Essayez avec d\'autres filtres' : 'Créez votre premier article'; ?></p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($articles as $article): 
                                        $date_publication = !empty($article['date_publication_reelle']) ? 
                                            new DateTime($article['date_publication_reelle']) : 
                                            (!empty($article['date_publication_programmee']) ? 
                                                new DateTime($article['date_publication_programmee']) : 
                                                new DateTime($article['date_creation']));
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="article-image-container"
                                                onclick="showImagePreview(this, '<?php echo !empty($article['image_principale']) ? 'uploads/articles/' . rawurlencode($article['image_principale']) : ''; ?>')"
                                                title="<?php echo !empty($article['image_principale']) ? 'Cliquer pour agrandir' : 'Aucune image'; ?>">

                                                <?php if (!empty($article['image_principale'])): ?>

                                                    <img src="uploads/articles/<?php echo rawurlencode($article['image_principale']); ?>"
                                                        alt="<?php echo htmlspecialchars($article['titre'], ENT_QUOTES, 'UTF-8'); ?>"
                                                        class="article-image"
                                                        onerror="this.style.display='none'; this.parentElement.innerHTML = '<div class=&quot;no-image&quot;><i class=&quot;fas fa-image&quot;></i></div>';"
                                                    />

                                                <?php else: ?>

                                                    <div class="no-image">
                                                        <i class="fas fa-image"></i>
                                                    </div>

                                                <?php endif; ?>

                                            </div>
                                        </td>
                                        <td>
                                            <div class="article-title">
                                                <?php echo htmlspecialchars($article['titre'], ENT_QUOTES); ?>
                                                <?php if ($article['epingle']): ?>
                                                    <i class="fas fa-thumbtack" style="color: #6610f2; font-size: 12px; margin-left: 5px;"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div class="article-description">
                                                <?php echo htmlspecialchars(substr($article['description'], 0, 100), ENT_QUOTES); ?>
                                                <?php echo strlen($article['description']) > 100 ? '...' : ''; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($article['redacteur_nom'] ?? 'Non assigné', ENT_QUOTES); ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($article['categorie_nom'] ?? 'Non catégorisé', ENT_QUOTES); ?>
                                        </td>
                                        <td>
                                            <?php echo $date_publication->format('d/m/Y H:i'); ?>
                                        </td>
                                        <td>
                                            <div class="stats-views">
                                                <i class="fas fa-eye"></i>
                                                <span><?php echo $article['nb_vues'] ?? 0; ?> vues</span>
                                            </div>
                                        </td>
                                        <td>
                                            <?php 
                                            $statut_class = '';
                                            $statut_text = '';
                                            $statut_lower = strtolower($article['statut']);
                                            if (in_array($statut_lower, ['publié', 'publie'])) {
                                                $statut_class = 'statut-publie';
                                                $statut_text = 'Publié';
                                            } elseif ($statut_lower === 'brouillon') {
                                                $statut_class = 'statut-brouillon';
                                                $statut_text = 'Brouillon';
                                            } elseif (in_array($statut_lower, ['programmé', 'programme'])) {
                                                $statut_class = 'statut-programme';
                                                $statut_text = 'Programmé';
                                            } else {
                                                $statut_class = 'statut-brouillon';
                                                $statut_text = htmlspecialchars($article['statut']);
                                            }
                                            ?>
                                            <span class="statut-badge <?php echo $statut_class; ?>">
                                                <?php echo $statut_text; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php 
                                            $validation_class = '';
                                            $validation_text = '';
                                            $valide_lower = strtolower($article['valide'] ?? '');
                                            if ($valide_lower === 'approuve') {
                                                $validation_class = 'validation-approuve';
                                                $validation_text = 'Approuvé';
                                            } elseif ($valide_lower === 'en_attente') {
                                                $validation_class = 'validation-en_attente';
                                                $validation_text = 'En attente';
                                            } elseif ($valide_lower === 'rejete') {
                                                $validation_class = 'validation-rejete';
                                                $validation_text = 'Rejeté';
                                            } else {
                                                $validation_class = 'validation-en_attente';
                                                $validation_text = 'En attente';
                                            }
                                            ?>
                                            <span class="validation-badge <?php echo $validation_class; ?>">
                                                <?php echo $validation_text; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="epingle-badge <?php echo $article['epingle'] ? 'epingle-active' : 'epingle-inactive'; ?>"
                                                 onclick="togglePin(<?php echo $article['id']; ?>, <?php echo $article['epingle'] ? 'true' : 'false'; ?>)"
                                                 title="<?php echo $article['epingle'] ? 'Désépingler' : 'Épingler'; ?>">
                                                <i class="fas fa-thumbtack"></i>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="action-dropdown">
                                                <button type="button" class="action-dropdown-toggle" title="Actions" onclick="toggleActionMenu(this)">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <div class="action-dropdown-menu">
                                                    <a href="admin_articles.php?edit=<?php echo $article['id']; ?>" class="action-dropdown-item edit" onclick="closeActionMenu()">
                                                        <i class="fas fa-edit"></i>
                                                        <span>Modifier</span>
                                                    </a>
                                                    <!-- <div class="action-dropdown-item delete"
                                                         onclick="confirmDelete(<?php echo $article['id']; ?>, <?php echo json_encode($article['titre']); ?>); closeActionMenu();">
                                                        <i class="fas fa-trash"></i>
                                                        <span>Supprimer</span>
                                                    </div> -->
                                                    <a href="admin_articles.php?action=delete&id=<?= $article['id'] ?>"
   onclick="return confirmDelete(event, this.href)"
   style="
       color:#e53935;
       text-decoration:none;
       font-weight:600;
       display:inline-flex;
       align-items:center;
       gap:6px;
       padding:4px 8px;
       border-radius:4px;
       transition:0.2s;
   "
   onmouseover="this.style.background='#fdeaea'"
   onmouseout="this.style.background='transparent'"
>
   <i class="fa-solid fa-trash"></i>
   Supprimer
</a>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- Modal pour modification d'article -->
    <?php if ($current_article): ?>
    <div id="editArticleModal" class="modal" style="display: flex;">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Modifier l'article</h3>
                <button class="close-modal" onclick="closeEditModal()">&times;</button>
            </div>
            <form id="editArticleForm" method="POST" action="" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="id" value="<?php echo $current_article['id']; ?>">
                    <input type="hidden" name="edit_article" value="1">
                    <input type="hidden" name="supprimer_image" id="supprimer_image" value="0">
                    
                    <!-- Section image actuelle -->
                    <div class="current-image-section">
                        <label style="font-weight: 600; color: #333; margin-bottom: 10px; display: block;">
                            Image actuelle
                        </label>
                        
                        <?php if (!empty($current_article['image_principale'])): ?>
                            <div class="current-image-container">
                                <img src="uploads/articles/<?php echo urlencode($current_article['image_principale']); ?>"
                                     alt="Image actuelle"
                                     class="current-image"
                                     onerror="this.style.display='none'; document.getElementById('no-image-message').style.display='block';">
                                <div class="image-actions">
                                    <button type="button" class="remove-image-btn" onclick="removeCurrentImage()">
                                        <i class="fas fa-trash"></i> Supprimer cette image
                                    </button>
                                    <small style="color: #6c757d; font-size: 12px; max-width: 200px;">
                                        Supprimer cette image la remplacera par une nouvelle image si vous en téléchargez une.
                                    </small>
                                </div>
                            </div>
                        <?php else: ?>
                            <div id="no-image-message" style="color: #6c757d; font-style: italic;">
                                <i class="fas fa-info-circle"></i> Aucune image définie pour cet article
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Section upload nouvelle image -->
                    <div class="form-group">
                        <label for="image_principale">Nouvelle image principale</label>
                        <div class="image-upload-container" onclick="document.getElementById('image_principale').click()">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <div class="image-upload-text">
                                Cliquez pour télécharger une image
                            </div>
                            <div class="image-upload-hint">
                                Formats acceptés: JPG, PNG, GIF, WebP (max 5MB)
                            </div>
                            <input type="file" 
                                   id="image_principale" 
                                   name="image_principale" 
                                   class="image-upload-input" 
                                   accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                                   onchange="previewImage(event)">
                        </div>
                        <div id="file-info" class="file-info" style="display: none;">
                            <i class="fas fa-check-circle"></i>
                            <span id="file-name"></span>
                        </div>
                        <img id="image-preview" class="image-preview" alt="Aperçu de l'image">
                    </div>
                    
                    <div class="form-group">
                        <label for="titre">Titre *</label>
                        <input type="text"
                               id="titre"
                               name="titre"
                               class="form-control <?php echo in_array('Le titre est obligatoire.', $errors) ? 'invalid' : ''; ?>"
                               value="<?php echo htmlspecialchars($current_article['titre'], ENT_QUOTES); ?>"
                               required>
                        <?php if (in_array('Le titre est obligatoire.', $errors)): ?>
                            <div class="error-message">
                                <i class="fas fa-exclamation-circle"></i>
                                Le titre est obligatoire.
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description"
                                  name="description"
                                  class="form-control <?php echo in_array('La description est obligatoire.', $errors) ? 'invalid' : ''; ?>"
                                  required
                                  rows="3"><?php echo htmlspecialchars($current_article['description'], ENT_QUOTES); ?></textarea>
                        <?php if (in_array('La description est obligatoire.', $errors)): ?>
                            <div class="error-message">
                                <i class="fas fa-exclamation-circle"></i>
                                La description est obligatoire.
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="contenu">Contenu *</label>
                        <textarea id="contenu"
                                  name="contenu"
                                  class="form-control <?php echo in_array('Le contenu est obligatoire.', $errors) ? 'invalid' : ''; ?>"
                                  required
                                  rows="10"><?php echo htmlspecialchars($current_article['contenu'], ENT_QUOTES); ?></textarea>
                        <?php if (in_array('Le contenu est obligatoire.', $errors)): ?>
                            <div class="error-message">
                                <i class="fas fa-exclamation-circle"></i>
                                Le contenu est obligatoire.
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="categorie_id">Catégorie *</label>
                            <select id="categorie_id" 
                                    name="categorie_id" 
                                    class="form-control <?php echo in_array('La catégorie est obligatoire.', $errors) ? 'invalid' : ''; ?>" 
                                    required>
                                <option value="">Sélectionnez une catégorie</option>
                                <?php foreach ($categories as $categorie): ?>
                                <option value="<?php echo $categorie['id']; ?>"
                                        <?php echo $current_article['categorie_id'] == $categorie['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($categorie['nom'], ENT_QUOTES); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (in_array('La catégorie est obligatoire.', $errors)): ?>
                                <div class="error-message">
                                    <i class="fas fa-exclamation-circle"></i>
                                    La catégorie est obligatoire.
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="statut">Statut *</label>
                            <select id="statut" 
                                    name="statut" 
                                    class="form-control <?php echo in_array('Le statut est obligatoire.', $errors) ? 'invalid' : ''; ?>" 
                                    required>
                                <option value="">Sélectionnez un statut</option>
                                <option value="publie" <?php echo in_array(strtolower($current_article['statut']), ['publie', 'publié']) ? 'selected' : ''; ?>>Publié</option>
                                <option value="brouillon" <?php echo strtolower($current_article['statut']) == 'brouillon' ? 'selected' : ''; ?>>Brouillon</option>
                                <option value="programme" <?php echo in_array(strtolower($current_article['statut']), ['programme', 'programmé']) ? 'selected' : ''; ?>>Programmé</option>
                            </select>
                            <?php if (in_array('Le statut est obligatoire.', $errors)): ?>
                                <div class="error-message">
                                    <i class="fas fa-exclamation-circle"></i>
                                    Le statut est obligatoire.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="valide">Validation *</label>
                            <select id="valide" 
                                    name="valide" 
                                    class="form-control <?php echo in_array('La validation est obligatoire.', $errors) ? 'invalid' : ''; ?>" 
                                    required>
                                <option value="">Sélectionnez une validation</option>
                                <option value="approuve" <?php echo strtolower($current_article['valide']) == 'approuve' ? 'selected' : ''; ?>>Approuvé</option>
                                <option value="en_attente" <?php echo strtolower($current_article['valide']) == 'en_attente' ? 'selected' : ''; ?>>En attente</option>
                                <option value="rejete" <?php echo strtolower($current_article['valide']) == 'rejete' ? 'selected' : ''; ?>>Rejeté</option>
                            </select>
                            <?php if (in_array('La validation est obligatoire.', $errors)): ?>
                                <div class="error-message">
                                    <i class="fas fa-exclamation-circle"></i>
                                    La validation est obligatoire.
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label style="margin-bottom: 10px; display: block;">Épinglage</label>
                            <div class="checkbox-group">
                                <input type="checkbox" 
                                       id="epingle" 
                                       name="epingle" 
                                       <?php echo $current_article['epingle'] ? 'checked' : ''; ?>>
                                <label for="epingle" style="margin: 0; cursor: pointer;">Épingler cet article</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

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

        // Variables globales
        let editor;
        let currentActionMenu = null;

        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            // Initialiser CKEditor
            if (document.getElementById('contenu')) {
                ClassicEditor
                    .create(document.querySelector('#contenu'), {
                        language: 'fr',
                        toolbar: [
                            'heading', '|',
                            'bold', 'italic', 'underline', 'strikethrough', '|',
                            'link', '|',
                            'bulletedList', 'numberedList', '|',
                            'blockQuote', '|',
                            'insertTable', '|',
                            'imageUpload', 'mediaEmbed', '|',
                            'undo', 'redo'
                        ],
                        image: {
                            toolbar: [
                                'imageTextAlternative',
                                'imageStyle:full',
                                'imageStyle:side'
                            ]
                        },
                        simpleUpload: {
                            uploadUrl: 'upload_media.php',
                            headers: {
                                'X-CSRF-TOKEN': 'your-csrf-token'
                            }
                        },
                        mediaEmbed: {
                            previewsInData: true
                        }
                    })
                    .then(newEditor => {
                        editor = newEditor;
                        console.log('CKEditor initialisé');
                    })
                    .catch(error => {
                        console.error('Erreur lors de l\'initialisation de CKEditor:', error);
                    });
            }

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
            
            // Vérifier s'il y a des erreurs dans le formulaire de modification
            <?php if (!empty($errors) && $current_article): ?>
                const modal = document.getElementById('editArticleModal');
                if (modal) {
                    modal.style.display = 'flex';
                    
                    // Mettre en évidence les champs avec erreur
                    const errorFields = [
                        'Le titre est obligatoire.' => 'titre',
                        'La description est obligatoire.' => 'description',
                        'Le contenu est obligatoire.' => 'contenu',
                        'La catégorie est obligatoire.' => 'categorie_id',
                        'Le statut est obligatoire.' => 'statut',
                        'La validation est obligatoire.' => 'valide'
                    ];
                    
                    <?php foreach ($errors as $error): ?>
                        if (errorFields["<?php echo $error; ?>"]) {
                            const fieldId = errorFields["<?php echo $error; ?>"];
                            const field = document.getElementById(fieldId);
                            if (field) {
                                field.classList.add('invalid');
                                // Faire défiler jusqu'au champ
                                field.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            }
                        }
                    <?php endforeach; ?>
                }
            <?php endif; ?>
            
            // Validation en temps réel
            const form = document.getElementById('editArticleForm');
            if (form) {
                const fields = form.querySelectorAll('[required]');
                fields.forEach(field => {
                    field.addEventListener('blur', function() {
                        validateField(this);
                    });
                    
                    field.addEventListener('input', function() {
                        if (this.classList.contains('invalid')) {
                            this.classList.remove('invalid');
                            const errorMsg = this.nextElementSibling;
                            if (errorMsg && errorMsg.classList.contains('error-message')) {
                                errorMsg.remove();
                            }
                        }
                    });
                });
            }
            
            // Fermer les menus déroulants au clic ailleurs
            document.addEventListener('click', function(event) {
                if (!event.target.closest('.action-dropdown')) {
                    closeAllActionMenus();
                }
                
                // Fermer le menu sidebar si on clique sur l'overlay
                if (event.target.id === 'overlay') {
                    toggleMenu();
                }
            });
            
            // Fermer avec la touche Échap
            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    closeAllActionMenus();
                    closeEditModal();
                }
            });
            
            // Initialiser le menu mobile
            initMobileMenu();
        });

        // Fonction pour basculer le menu mobile
        function toggleMenu() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            const isOpen = sidebar.classList.contains('show');
            
            if (isOpen) {
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
                document.body.style.overflow = 'auto';
            } else {
                sidebar.classList.add('show');
                overlay.classList.add('show');
                document.body.style.overflow = 'hidden';
            }
        }

        // Initialisation du menu mobile
        function initMobileMenu() {
            // Fermer le menu au clic sur un lien
            const menuLinks = document.querySelectorAll('.sidebar-menu a');
            menuLinks.forEach(link => {
                link.addEventListener('click', function() {
                    if (window.innerWidth < 768) {
                        toggleMenu();
                    }
                });
            });
        }

        // Fonction pour afficher un aperçu de l'image
        function previewImage(event) {
            const input = event.target;
            const fileInfo = document.getElementById('file-info');
            const fileName = document.getElementById('file-name');
            const preview = document.getElementById('image-preview');
            
            if (input.files && input.files[0]) {
                const file = input.files[0];
                
                // Vérifier la taille du fichier (max 5MB)
                if (file.size > 5 * 1024 * 1024) {
                    Swal.fire({
                        title: 'Fichier trop volumineux',
                        text: 'La taille maximum est de 5MB',
                        icon: 'error',
                        confirmButtonText: 'OK',
                        ...SwalConfig
                    });
                    input.value = '';
                    return;
                }
                
                // Vérifier le type de fichier
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                if (!allowedTypes.includes(file.type)) {
                    Swal.fire({
                        title: 'Format non supporté',
                        text: 'Formats acceptés: JPG, PNG, GIF, WebP',
                        icon: 'error',
                        confirmButtonText: 'OK',
                        ...SwalConfig
                    });
                    input.value = '';
                    return;
                }
                
                // Afficher le nom du fichier
                fileName.textContent = file.name;
                fileInfo.style.display = 'flex';
                
                // Afficher l'aperçu
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.classList.add('show');
                };
                reader.readAsDataURL(file);
            }
        }

        // Fonction pour supprimer l'image actuelle
        function removeCurrentImage() {
            Swal.fire({
                title: 'Supprimer l\'image',
                text: 'Êtes-vous sûr de vouloir supprimer cette image ?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Oui, supprimer',
                cancelButtonText: 'Annuler',
                ...SwalConfig
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('supprimer_image').value = '1';
                    
                    // Cacher l'image actuelle
                    const currentImage = document.querySelector('.current-image');
                    if (currentImage) {
                        currentImage.style.display = 'none';
                    }
                    
                    // Afficher un message
                    const noImageMessage = document.getElementById('no-image-message');
                    if (!noImageMessage) {
                        const container = document.querySelector('.current-image-container');
                        if (container) {
                            container.innerHTML = `
                                <div id="no-image-message" style="color: #6c757d; font-style: italic; padding: 20px; text-align: center;">
                                    <i class="fas fa-info-circle"></i> L'image sera supprimée après l'enregistrement
                                </div>
                            `;
                        }
                    }
                    
                    Swal.fire({
                        title: 'Image marquée pour suppression',
                        text: 'L\'image sera supprimée lorsque vous enregistrerez les modifications.',
                        icon: 'info',
                        confirmButtonText: 'OK',
                        ...SwalConfig
                    });
                }
            });
        }

        // Fonction pour afficher l'aperçu de l'image dans la table
        function showImagePreview(element, imageUrl) {
            if (!imageUrl) return;
            
            Swal.fire({
                imageUrl: imageUrl,
                imageAlt: 'Image de l\'article',
                showConfirmButton: false,
                showCloseButton: true,
                background: '#f5f7fa',
                width: window.innerWidth < 768 ? '95%' : '80%',
                padding: '20px'
            });
        }

        // Fonction de validation d'un champ
        function validateField(field) {
            if (field.hasAttribute('required') && !field.value.trim()) {
                field.classList.add('invalid');
                if (!field.nextElementSibling || !field.nextElementSibling.classList.contains('error-message')) {
                    const errorMsg = document.createElement('div');
                    errorMsg.className = 'error-message';
                    errorMsg.innerHTML = `<i class="fas fa-exclamation-circle"></i> Ce champ est obligatoire.`;
                    field.parentNode.appendChild(errorMsg);
                }
                return false;
            }
            return true;
        }

        // Fonction pour fermer le modal
        function closeEditModal() {
            window.location.href = 'admin_articles.php';
        }

        // Fonction pour basculer le menu des actions
        function toggleActionMenu(button) {
            const menu = button.nextElementSibling;
            
            // Fermer tous les autres menus d'abord
            closeAllActionMenus();
            
            // Ouvrir le menu actuel
            if (menu) {
                menu.classList.add('show');
                currentActionMenu = menu;
                
                // Sur mobile, ajouter un bouton de fermeture
                if (window.innerWidth < 768) {
                    const closeBtn = document.createElement('div');
                    closeBtn.className = 'action-dropdown-item close-menu';
                    closeBtn.innerHTML = '<i class="fas fa-times"></i> <span>Fermer</span>';
                    closeBtn.onclick = closeAllActionMenus;
                    
                    // Vérifier si le bouton de fermeture existe déjà
                    if (!menu.querySelector('.close-menu')) {
                        menu.appendChild(closeBtn);
                    }
                }
            }
        }

        // Fonction pour fermer le menu des actions
        function closeActionMenu() {
            if (currentActionMenu) {
                currentActionMenu.classList.remove('show');
                currentActionMenu = null;
            }
        }

        // Fonction pour fermer tous les menus d'actions
        function closeAllActionMenus() {
            document.querySelectorAll('.action-dropdown-menu.show').forEach(menu => {
                menu.classList.remove('show');
            });
            currentActionMenu = null;
        }

        // Fonction pour basculer l'épinglage
        function togglePin(articleId, isPinned) {
            const action = isPinned ? 'désépingler' : 'épingler';
            
            Swal.fire({
                title: `${action.charAt(0).toUpperCase() + action.slice(1)} l'article`,
                text: `Êtes-vous sûr de vouloir ${action} cet article ?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: `Oui, ${action}`,
                cancelButtonText: 'Annuler',
                background: '#f5f7fa',
                color: '#333',
                ...SwalConfig
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `admin_articles.php?action=toggle_pin&id=${articleId}`;
                }
            });
        }

        // Fonction pour confirmer la suppression
        function confirmDelete(event, url) {
    event.preventDefault();

    Swal.fire({
        title: "Supprimer cet article ?",
        text: "Cette action est irréversible !",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#d33",
        cancelButtonColor: "#3085d6",
        confirmButtonText: "Oui, supprimer",
        cancelButtonText: "Annuler"
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = url;
        }
    });

    return false;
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
                    window.location.href = 'logout.php';
                }
            });
        }

        // Validation du formulaire de modification
        const editForm = document.getElementById('editArticleForm');
        if (editForm) {
            editForm.addEventListener('submit', function(e) {
                e.preventDefault();

                // Mettre à jour le contenu du textarea avec les données de l'éditeur
                if (editor) {
                    document.getElementById('contenu').value = editor.getData();
                }

                let isValid = true;
                const fields = [
                    { id: 'titre', name: 'titre' },
                    { id: 'description', name: 'description' },
                    { id: 'contenu', name: 'contenu' },
                    { id: 'categorie_id', name: 'categorie_id' },
                    { id: 'statut', name: 'statut' },
                    { id: 'valide', name: 'valide' }
                ];

                // Valider tous les champs
                fields.forEach(fieldInfo => {
                    const field = document.getElementById(fieldInfo.id);
                    if (!validateField(field)) {
                        isValid = false;
                    }
                });
                
                // Valider l'image si un fichier a été sélectionné
                const imageInput = document.getElementById('image_principale');
                if (imageInput.files && imageInput.files[0]) {
                    const file = imageInput.files[0];
                    const maxSize = 5 * 1024 * 1024; // 5MB
                    
                    if (file.size > maxSize) {
                        Swal.fire({
                            title: 'Erreur de validation',
                            html: 'L\'image est trop volumineuse. Taille maximum: 5MB',
                            icon: 'error',
                            confirmButtonText: 'OK',
                            ...SwalConfig
                        });
                        isValid = false;
                    }
                }
                
                if (isValid) {
                    // Afficher un loader
                    Swal.fire({
                        title: 'Modification en cours...',
                        text: 'Veuillez patienter',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    // Soumettre le formulaire
                    setTimeout(() => {
                        editForm.submit();
                    }, 500);
                } else {
                    // Afficher un message d'erreur général
                    Swal.fire({
                        title: 'Erreur de validation',
                        text: 'Veuillez corriger les erreurs dans le formulaire.',
                        icon: 'error',
                        confirmButtonText: 'OK',
                        background: '#f5f7fa',
                        color: '#333',
                        ...SwalConfig
                    });
                }
            });
        }

        // Fermer le modal en cliquant à l'extérieur
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('editArticleModal');
            if (event.target === modal) {
                closeEditModal();
            }
        });
        
        // Gérer la touche Échap pour fermer le modal
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeEditModal();
            }
        });
        
        // Adapter l'interface au redimensionnement
        window.addEventListener('resize', function() {
            // Fermer automatiquement le menu sidebar sur desktop
            if (window.innerWidth >= 768) {
                const sidebar = document.getElementById('sidebar');
                const overlay = document.getElementById('overlay');
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
                document.body.style.overflow = 'auto';
            }
            
            // Fermer les menus d'actions
            closeAllActionMenus();
        });
    </script>
</body>
</html>