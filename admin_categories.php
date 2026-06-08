<?php
require_once 'config.php';

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$pdo = getConnection();
$errors = [];
$success = '';

// Initialiser les variables du formulaire
$nom = $description = $slug = $couleur = $statut = '';
$id = null;
$is_edit = false;
$image_path = '';

// Traitement du formulaire d'ajout/modification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération des données
    $id = isset($_POST['id']) ? intval($_POST['id']) : null;
    $nom = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $couleur = trim($_POST['couleur'] ?? '#08e756');
    $statut = $_POST['statut'] ?? 'active';
    
    // Validation
    if (empty($nom)) {
        $errors[] = "Le nom de la catégorie est obligatoire.";
    }
    
    if (empty($slug)) {
        // Générer un slug automatiquement à partir du nom
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $nom)));
    }
    
    // Vérifier si le slug existe déjà (sauf en mode édition)
    if (!$id) {
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE slug = ?");
        $stmt->execute([$slug]);
        if ($stmt->fetch()) {
            $errors[] = "Ce slug existe déjà. Veuillez en choisir un autre.";
        }
    } else {
        // En mode édition, vérifier si un autre article a le même slug
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE slug = ? AND id != ?");
        $stmt->execute([$slug, $id]);
        if ($stmt->fetch()) {
            $errors[] = "Ce slug existe déjà. Veuillez en choisir un autre.";
        }
    }
    
    // Traitement de l'image
    $upload_dir = 'uploads/categories/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $file_type = mime_content_type($_FILES['image']['tmp_name']);
        
        if (in_array($file_type, $allowed_types)) {
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $file_name = $slug . '_' . time() . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $file_path)) {
                $image_path = $file_path;
                
                // Supprimer l'ancienne image si elle existe
                if ($id) {
                    $stmt = $pdo->prepare("SELECT image_path FROM categories WHERE id = ?");
                    $stmt->execute([$id]);
                    $old_image = $stmt->fetchColumn();
                    if ($old_image && file_exists($old_image) && $old_image !== $image_path) {
                        unlink($old_image);
                    }
                }
            } else {
                $errors[] = "Erreur lors du téléchargement de l'image.";
            }
        } else {
            $errors[] = "Format d'image non autorisé. Formats acceptés: JPG, PNG, GIF, WebP.";
        }
    } elseif ($id && empty($errors)) {
        // Garder l'image existante en mode édition si aucune nouvelle image n'est uploadée
        $stmt = $pdo->prepare("SELECT image_path FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        $image_path = $stmt->fetchColumn();
    }
    
    // Si pas d'erreurs, sauvegarder dans la base de données
    if (empty($errors)) {
        if ($id) {
            // Mode édition
            if ($image_path) {
                $stmt = $pdo->prepare("UPDATE categories SET nom = ?, description = ?, slug = ?, couleur = ?, image_path = ?, statut = ?, date_modification = NOW() WHERE id = ?");
                $stmt->execute([$nom, $description, $slug, $couleur, $image_path, $statut, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE categories SET nom = ?, description = ?, slug = ?, couleur = ?, statut = ?, date_modification = NOW() WHERE id = ?");
                $stmt->execute([$nom, $description, $slug, $couleur, $statut, $id]);
            }
            $success = "Catégorie modifiée avec succès!";
        } else {
            // Mode ajout
            $stmt = $pdo->prepare("INSERT INTO categories (nom, description, slug, couleur, image_path, statut, date_creation, date_modification) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())");
            $stmt->execute([$nom, $description, $slug, $couleur, $image_path, $statut]);
            $id = $pdo->lastInsertId();
            $success = "Catégorie ajoutée avec succès!";
            
            // Réinitialiser les champs après ajout réussi
            if (!isset($_GET['edit'])) {
                $nom = $description = $slug = $couleur = '';
                $statut = 'active';
                $image_path = '';
            }
        }
    }
}

// Traitement de la suppression
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    
    // Vérifier si la catégorie existe
    $stmt = $pdo->prepare("SELECT image_path FROM categories WHERE id = ?");
    $stmt->execute([$delete_id]);
    $image_to_delete = $stmt->fetchColumn();
    
    // Supprimer l'image du serveur si elle existe
    if ($image_to_delete && file_exists($image_to_delete)) {
        unlink($image_to_delete);
    }
    
    // Supprimer de la base de données
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    if ($stmt->execute([$delete_id])) {
        $success = "Catégorie supprimée avec succès!";
    } else {
        $errors[] = "Erreur lors de la suppression de la catégorie.";
    }
    
    // Redirection pour éviter la suppression multiple
    header("Location: admin_categories.php?success=" . urlencode($success));
    exit();
}

// Pré-remplir le formulaire en mode édition
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    $category = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($category) {
        $is_edit = true;
        $nom = $category['nom'];
        $description = $category['description'];
        $slug = $category['slug'];
        $couleur = $category['couleur'];
        $statut = $category['statut'];
        $image_path = $category['image_path'];
    } else {
        $errors[] = "Catégorie non trouvée.";
    }
}

// Récupérer toutes les catégories pour l'affichage
$stmt = $pdo->query("SELECT * FROM categories ORDER BY date_creation DESC");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer le nom d'utilisateur depuis la session
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Administrateur';

// Récupérer le nombre de catégories pour les statistiques
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM categories");
    $categories_count = $stmt->fetch()['count'];
} catch(PDOException $e) {
    $categories_count = 0;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Gestion des Catégories - Admin Ghostroar</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    <style>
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
            --shadow-light: 0 2px 4px rgba(0, 0, 0, 0.05);
            --border-radius: 12px;
            --border-radius-sm: 8px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        body {
            background-color: #f8fafc;
            color: #334155;
            overflow-x: hidden;
            font-size: 14px;
            line-height: 1.5;
            -webkit-tap-highlight-color: transparent;
        }

        /* Container principal */
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--primary-color), var(--primary-dark));
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: all var(--transition-speed);
            z-index: 1000;
            box-shadow: var(--shadow);
            -webkit-overflow-scrolling: touch;
        }

        .sidebar-header {
            padding: 20px 15px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            position: sticky;
            top: 0;
            background: inherit;
            z-index: 10;
        }

        .sidebar-header h2 {
            color: white;
            font-size: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 5px;
            font-weight: 700;
            transition: all var(--transition-speed);
        }

        .sidebar-menu {
            padding: 15px 0;
        }

        .sidebar-menu ul {
            list-style: none;
        }

        .sidebar-menu li {
            margin-bottom: 2px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            transition: all var(--transition-speed);
            border-left: 4px solid transparent;
            font-size: 14px;
            font-weight: 500;
            touch-action: manipulation;
        }

        .sidebar-menu a:hover, .sidebar-menu a:active {
            background-color: rgba(255, 255, 255, 0.08);
            border-left: 4px solid rgba(255, 255, 255, 0.6);
            padding-left: 24px;
            color: white;
        }

        .sidebar-menu a.active {
            background-color: rgba(255, 255, 255, 0.12);
            border-left: 4px solid white;
            color: white;
            font-weight: 600;
        }

        .sidebar-menu i {
            width: 20px;
            margin-right: 12px;
            font-size: 16px;
            text-align: center;
            flex-shrink: 0;
        }

        /* Mobile sidebar overlay */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 999;
            opacity: 0;
            transition: opacity var(--transition-speed);
        }

        .sidebar-overlay.active {
            display: block;
            opacity: 1;
        }

        /* Contenu principal */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            transition: margin-left var(--transition-speed);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            width: calc(100% - var(--sidebar-width));
        }

        /* Header */
        .header {
            background-color: white;
            height: var(--header-height);
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
            box-shadow: var(--shadow-light);
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 1px solid #e2e8f0;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
            flex: 1;
        }

        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            color: var(--primary-color);
            font-size: 20px;
            cursor: pointer;
            padding: 8px;
            border-radius: var(--border-radius-sm);
            transition: all var(--transition-speed);
            touch-action: manipulation;
        }

        .mobile-menu-btn:hover, .mobile-menu-btn:active {
            background-color: var(--primary-transparent);
        }

        .header-left h1 {
            color: #1e293b;
            font-size: 18px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .header-left h1::before {
            content: '';
            display: block;
            width: 4px;
            height: 20px;
            background-color: var(--primary-color);
            border-radius: 2px;
            flex-shrink: 0;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-shrink: 0;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            position: relative;
            padding: 5px;
            border-radius: var(--border-radius-sm);
            transition: background-color var(--transition-speed);
            touch-action: manipulation;
        }

        .user-profile:active {
            background-color: #f1f5f9;
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
            box-shadow: var(--shadow-light);
            flex-shrink: 0;
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 600;
            color: #1e293b;
            font-size: 13px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 150px;
        }

        /* Dropdown menu mobile optimisé */
        .dropdown-menu {
            position: absolute;
            top: 50px;
            right: 0;
            background-color: white;
            border-radius: var(--border-radius-sm);
            box-shadow: var(--shadow-hover);
            width: 180px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all var(--transition-speed);
            z-index: 1000;
            border: 1px solid #e2e8f0;
            overflow: hidden;
        }

        .user-profile:hover .dropdown-menu, .user-profile:focus-within .dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-menu a {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            color: #475569;
            text-decoration: none;
            transition: all var(--transition-speed);
            border-bottom: 1px solid #f1f5f9;
            font-size: 13px;
            gap: 10px;
            touch-action: manipulation;
        }

        .dropdown-menu a:active {
            background-color: #f8fafc;
        }

        .dropdown-menu a:last-child {
            border-bottom: none;
        }

        .dropdown-menu a:hover, .dropdown-menu a:focus {
            background-color: #f8fafc;
            color: var(--primary-color);
            padding-left: 20px;
        }

        .dropdown-menu i {
            width: 16px;
            font-size: 14px;
            flex-shrink: 0;
        }

        /* Contenu principal - Layout côte à côte */
        .categories-content {
            padding: 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 20px;
            overflow-x: hidden;
        }

        /* Messages d'alerte */
        .alert {
            padding: 14px 18px;
            border-radius: var(--border-radius-sm);
            display: flex;
            align-items: flex-start;
            gap: 12px;
            animation: slideIn 0.3s ease;
            border: 1px solid transparent;
            box-shadow: var(--shadow-light);
            margin-bottom: 5px;
            touch-action: manipulation;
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
            background-color: #f0fdf4;
            color: #166534;
            border-color: #bbf7d0;
            border-left: 4px solid var(--primary-color);
        }

        .alert-error {
            background-color: #fef2f2;
            color: #991b1b;
            border-color: #fecaca;
            border-left: 4px solid #ef4444;
        }

        .alert i {
            font-size: 18px;
            flex-shrink: 0;
            margin-top: 2px;
        }

        /* Layout principal côte à côte */
        .main-layout {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 20px;
            flex: 1;
            min-height: 0;
        }

        /* Carte de formulaire */
        .form-card {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 20px;
            box-shadow: var(--shadow);
            border: 1px solid #e2e8f0;
            height: fit-content;
            position: sticky;
            top: 90px;
            overflow: hidden;
            touch-action: manipulation;
        }

        .form-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
            gap: 10px;
            flex-wrap: wrap;
        }

        .form-title {
            color: #1e293b;
            font-size: 16px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 1;
            min-width: 0;
        }

        .form-title i {
            color: var(--primary-color);
            font-size: 18px;
            flex-shrink: 0;
        }

        .form-title span {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .edit-mode-badge {
            background-color: var(--primary-transparent);
            color: var(--primary-color);
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
            flex-shrink: 0;
        }

        /* Formulaire */
        .form-grid {
            display: grid;
            gap: 16px;
        }

        .form-group {
            margin-bottom: 0;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: #475569;
            font-size: 13px;
            touch-action: manipulation;
        }

        .form-group label.required::after {
            content: " *";
            color: #ef4444;
        }

        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: var(--border-radius-sm);
            font-size: 14px;
            transition: all var(--transition-speed);
            background-color: white;
            color: #334155;
            -webkit-appearance: none;
            appearance: none;
            touch-action: manipulation;
            min-height: 42px;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px var(--primary-transparent);
        }

        .form-control::placeholder {
            color: #94a3b8;
            opacity: 1;
        }

        .form-textarea {
            min-height: 100px;
            resize: vertical;
            line-height: 1.5;
            max-height: 200px;
        }

        /* Groupe couleur */
        .color-group {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .color-input-wrapper {
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 1;
            min-width: 0;
        }

        .color-picker {
            width: 36px;
            height: 36px;
            border: none;
            border-radius: var(--border-radius-sm);
            cursor: pointer;
            padding: 0;
            background: none;
            flex-shrink: 0;
            touch-action: manipulation;
        }

        .color-picker::-webkit-color-swatch-wrapper {
            padding: 0;
        }

        .color-picker::-webkit-color-swatch {
            border: none;
            border-radius: var(--border-radius-sm);
        }

        .color-preview {
            width: 36px;
            height: 36px;
            border-radius: var(--border-radius-sm);
            border: 2px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all var(--transition-speed);
            flex-shrink: 0;
            touch-action: manipulation;
        }

        .color-preview:active {
            transform: scale(0.95);
        }

        .color-preview i {
            color: white;
            font-size: 14px;
            text-shadow: 0 1px 2px rgba(0,0,0,0.2);
        }

        .color-hex {
            flex: 1;
            min-width: 120px;
        }

        /* Upload d'image */
        .image-upload-wrapper {
            border: 2px dashed #cbd5e1;
            border-radius: var(--border-radius-sm);
            padding: 16px;
            text-align: center;
            transition: all var(--transition-speed);
            cursor: pointer;
            position: relative;
            overflow: hidden;
            touch-action: manipulation;
        }

        .image-upload-wrapper:active {
            transform: scale(0.98);
        }

        .image-upload-wrapper.dragover {
            border-color: var(--primary-color);
            background-color: var(--primary-transparent);
        }

        .image-upload-content {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }

        .image-upload-icon {
            width: 50px;
            height: 50px;
            background-color: #f1f5f9;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            font-size: 20px;
            flex-shrink: 0;
        }

        .image-upload-text {
            width: 100%;
            min-width: 0;
        }

        .image-upload-text h4 {
            color: #475569;
            font-size: 13px;
            margin-bottom: 4px;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .image-upload-text p {
            color: #94a3b8;
            font-size: 11px;
            margin: 0;
        }

        .image-upload-btn {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: var(--border-radius-sm);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition-speed);
            display: inline-flex;
            align-items: center;
            gap: 6px;
            touch-action: manipulation;
        }

        .image-upload-btn:active {
            transform: scale(0.95);
        }

        .image-upload-wrapper input[type="file"] {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            opacity: 0;
            cursor: pointer;
            touch-action: manipulation;
        }

        .image-preview-container {
            margin-top: 12px;
        }

        .image-preview {
            width: 100%;
            max-width: 180px;
            margin: 0 auto;
            border-radius: var(--border-radius-sm);
            overflow: hidden;
            border: 1px solid #e2e8f0;
            box-shadow: var(--shadow-light);
        }

        .image-preview img {
            width: 100%;
            height: auto;
            display: block;
            max-height: 150px;
            object-fit: cover;
        }

        /* Radio group */
        .radio-group {
            display: flex;
            gap: 16px;
            margin-top: 6px;
            flex-wrap: wrap;
        }

        .radio-item {
            display: flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            touch-action: manipulation;
        }

        .radio-item input[type="radio"] {
            width: 16px;
            height: 16px;
            accent-color: var(--primary-color);
            flex-shrink: 0;
        }

        .radio-label {
            font-size: 13px;
            color: #475569;
            font-weight: 500;
        }

        .radio-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            transition: all var(--transition-speed);
            flex-shrink: 0;
        }

        .radio-item input[type="radio"]:checked ~ .radio-badge {
            background-color: var(--primary-transparent);
            color: var(--primary-color);
        }

        /* Actions du formulaire */
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid #f1f5f9;
            flex-wrap: wrap;
        }

        .btn {
            padding: 10px 20px;
            border-radius: var(--border-radius-sm);
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition-speed);
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            flex: 1;
            justify-content: center;
            min-height: 42px;
            touch-action: manipulation;
            -webkit-user-select: none;
            user-select: none;
        }

        .btn:active {
            transform: translateY(1px);
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
            box-shadow: var(--shadow-light);
        }

        .btn-primary:hover, .btn-primary:focus {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .btn-secondary {
            background-color: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }

        .btn-secondary:hover, .btn-secondary:focus {
            background-color: #e2e8f0;
            transform: translateY(-2px);
        }

        /* Carte de tableau */
        .table-card {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 20px;
            box-shadow: var(--shadow);
            border: 1px solid #e2e8f0;
            display: flex;
            flex-direction: column;
            height: 100%;
            min-height: 0;
            overflow: hidden;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
            gap: 10px;
            flex-wrap: wrap;
        }

        .table-title {
            color: #1e293b;
            font-size: 16px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 1;
            min-width: 0;
        }

        .table-title i {
            color: var(--primary-color);
            font-size: 18px;
            flex-shrink: 0;
        }

        .table-count {
            background-color: #f1f5f9;
            color: #64748b;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            flex-shrink: 0;
        }

        .table-controls {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
        }

        .search-box {
            position: relative;
            flex: 1;
            min-width: 0;
        }

        .search-box input {
            width: 100%;
            padding: 10px 12px 10px 36px;
            border: 1px solid #cbd5e1;
            border-radius: var(--border-radius-sm);
            font-size: 13px;
            transition: all var(--transition-speed);
            background-color: white;
            color: #334155;
            -webkit-appearance: none;
            appearance: none;
            touch-action: manipulation;
            min-height: 40px;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px var(--primary-transparent);
        }

        .search-box i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 13px;
        }

        .refresh-btn {
            background: none;
            border: none;
            color: #64748b;
            cursor: pointer;
            padding: 8px;
            border-radius: var(--border-radius-sm);
            transition: all var(--transition-speed);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            touch-action: manipulation;
        }

        .refresh-btn:active {
            transform: rotate(90deg);
        }

        /* Table */
        .table-container {
            flex: 1;
            overflow: auto;
            border-radius: var(--border-radius-sm);
            border: 1px solid #e2e8f0;
            -webkit-overflow-scrolling: touch;
            position: relative;
        }

        .categories-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            min-width: 800px;
        }

        .categories-table thead {
            background-color: #f8fafc;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .categories-table th {
            padding: 14px 16px;
            text-align: left;
            font-weight: 600;
            color: #475569;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #e2e8f0;
            white-space: nowrap;
            position: sticky;
            top: 0;
            background-color: #f8fafc;
        }

        .categories-table td {
            padding: 14px 16px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            color: #334155;
            min-width: 100px;
        }

        .categories-table tbody tr {
            transition: all var(--transition-speed);
        }

        .categories-table tbody tr:active {
            background-color: #f8fafc;
        }

        .category-name-cell {
            min-width: 180px;
            max-width: 200px;
        }

        .category-name {
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 4px;
            display: block;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .category-description {
            color: #64748b;
            font-size: 11px;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            word-break: break-word;
        }

        .category-slug {
            color: #475569;
            font-family: 'Monaco', 'Consolas', monospace;
            font-size: 11px;
            background-color: #f1f5f9;
            padding: 4px 6px;
            border-radius: 4px;
            display: inline-block;
            max-width: 150px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .category-color-cell {
            width: 60px;
        }

        .category-color {
            width: 28px;
            height: 28px;
            border-radius: var(--border-radius-sm);
            border: 2px solid white;
            box-shadow: var(--shadow-light);
            cursor: pointer;
            transition: transform var(--transition-speed);
            touch-action: manipulation;
        }

        .category-color:active {
            transform: scale(1.1);
        }

        .category-image-cell {
            width: 70px;
        }

        .category-image {
            width: 40px;
            height: 40px;
            border-radius: var(--border-radius-sm);
            overflow: hidden;
            background-color: #f1f5f9;
            border: 1px solid #e2e8f0;
            flex-shrink: 0;
        }

        .category-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .category-image-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #94a3b8;
            font-size: 16px;
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            white-space: nowrap;
        }

        .status-badge i {
            font-size: 9px;
        }

        .status-active {
            background-color: #dcfce7;
            color: #166534;
        }

        .status-inactive {
            background-color: #f1f5f9;
            color: #64748b;
        }

        .category-date {
            white-space: nowrap;
            min-width: 100px;
        }

        .category-date-main {
            font-weight: 500;
            color: #1e293b;
            display: block;
            margin-bottom: 2px;
            font-size: 12px;
        }

        .category-date-time {
            font-size: 10px;
            color: #94a3b8;
        }

        .action-buttons {
            display: flex;
            gap: 6px;
            opacity: 1;
            transition: opacity var(--transition-speed);
        }

        .categories-table tr:hover .action-buttons {
            opacity: 1;
        }

        .action-btn {
            width: 30px;
            height: 30px;
            border-radius: var(--border-radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all var(--transition-speed);
            border: none;
            font-size: 12px;
            touch-action: manipulation;
            -webkit-user-select: none;
            user-select: none;
        }

        .action-btn:active {
            transform: scale(0.95);
        }

        .action-edit {
            background-color: #f0fdf4;
            color: var(--primary-color);
            border: 1px solid #bbf7d0;
        }

        .action-edit:hover, .action-edit:focus {
            background-color: var(--primary-color);
            color: white;
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .action-delete {
            background-color: #fef2f2;
            color: #ef4444;
            border: 1px solid #fecaca;
        }

        .action-delete:hover, .action-delete:focus {
            background-color: #ef4444;
            color: white;
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        /* Aucune donnée */
        .no-data {
            padding: 40px 20px;
            text-align: center;
            color: #64748b;
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .no-data-icon {
            font-size: 40px;
            margin-bottom: 16px;
            color: #cbd5e1;
        }

        .no-data h3 {
            font-size: 15px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #475569;
        }

        .no-data p {
            font-size: 13px;
            max-width: 250px;
            margin: 0 auto;
            line-height: 1.5;
            color: #94a3b8;
        }

        /* Pagination */
        .table-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid #f1f5f9;
            flex-wrap: wrap;
            gap: 10px;
        }

        .table-info {
            font-size: 12px;
            color: #64748b;
            flex: 1;
            min-width: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .pagination {
            display: flex;
            gap: 4px;
            flex-shrink: 0;
        }

        .pagination-btn {
            width: 32px;
            height: 32px;
            border-radius: var(--border-radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: white;
            border: 1px solid #cbd5e1;
            color: #475569;
            cursor: pointer;
            transition: all var(--transition-speed);
            font-size: 12px;
            font-weight: 500;
            touch-action: manipulation;
            -webkit-user-select: none;
            user-select: none;
        }

        .pagination-btn:active {
            transform: scale(0.95);
        }

        .pagination-btn.active {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }

        .pagination-btn.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Badge de statistique */
        .stats-badge {
            position: fixed;
            bottom: 16px;
            right: 16px;
            background-color: var(--primary-color);
            color: white;
            padding: 8px 14px;
            border-radius: var(--border-radius);
            font-size: 12px;
            font-weight: 600;
            box-shadow: var(--shadow);
            z-index: 90;
            display: flex;
            align-items: center;
            gap: 6px;
            animation: fadeIn 0.3s ease;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            touch-action: manipulation;
        }

        /* Scrollbar personnalisée */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 3px;
        }

        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* Sélection de texte */
        ::selection {
            background-color: var(--primary-transparent);
            color: var(--primary-color);
        }

        /* Media Queries pour une meilleure responsivité */
        @media (max-width: 1400px) {
            .main-layout {
                grid-template-columns: 1fr 1.2fr;
                gap: 15px;
            }
        }

        @media (max-width: 1200px) {
            .main-layout {
                grid-template-columns: 1fr;
            }
            
            .form-card {
                position: static;
                margin-bottom: 0;
            }
        }

        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            .mobile-menu-btn {
                display: flex;
            }
            
            .categories-content {
                padding: 15px;
            }
            
            .header {
                padding: 0 15px;
            }
            
            .header-left h1 {
                font-size: 16px;
            }
            
            .user-name {
                max-width: 120px;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 260px;
            }
            
            .header {
                height: 60px;
                padding: 0 12px;
            }
            
            .user-avatar {
                width: 32px;
                height: 32px;
                font-size: 13px;
            }
            
            .mobile-menu-btn {
                font-size: 18px;
                padding: 6px;
            }
            
            .header-left h1 {
                font-size: 15px;
            }
            
            .header-left h1::before {
                height: 18px;
            }
            
            .categories-content {
                padding: 12px;
                gap: 15px;
            }
            
            .form-card, .table-card {
                padding: 16px;
                border-radius: 10px;
            }
            
            .main-layout {
                gap: 15px;
            }
            
            .form-header, .table-header {
                margin-bottom: 16px;
                padding-bottom: 12px;
            }
            
            .form-title, .table-title {
                font-size: 15px;
            }
            
            .form-grid {
                gap: 12px;
            }
            
            .form-control {
                padding: 8px 10px;
                font-size: 13px;
                min-height: 38px;
            }
            
            .image-upload-wrapper {
                padding: 12px;
            }
            
            .image-upload-icon {
                width: 40px;
                height: 40px;
                font-size: 18px;
            }
            
            .image-upload-text h4 {
                font-size: 12px;
            }
            
            .image-upload-text p {
                font-size: 10px;
            }
            
            .image-upload-btn {
                padding: 6px 12px;
                font-size: 11px;
            }
            
            .btn {
                padding: 8px 16px;
                font-size: 12px;
                min-height: 38px;
            }
            
            .form-actions {
                gap: 8px;
                margin-top: 16px;
                padding-top: 12px;
            }
            
            .table-controls {
                flex-direction: column;
                gap: 10px;
            }
            
            .search-box {
                width: 100%;
            }
            
            .search-box input {
                min-height: 38px;
            }
            
            .categories-table {
                font-size: 12px;
                min-width: 700px;
            }
            
            .categories-table th, .categories-table td {
                padding: 12px 14px;
            }
            
            .category-name {
                font-size: 13px;
            }
            
            .category-description {
                font-size: 10px;
            }
            
            .category-slug {
                font-size: 10px;
            }
            
            .status-badge {
                font-size: 10px;
                padding: 4px 8px;
            }
            
            .action-btn {
                width: 28px;
                height: 28px;
                font-size: 11px;
            }
            
            .category-image {
                width: 36px;
                height: 36px;
            }
            
            .category-color {
                width: 24px;
                height: 24px;
            }
            
            .table-footer {
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }
            
            .table-info {
                text-align: center;
            }
            
            .pagination {
                justify-content: center;
            }
            
            .stats-badge {
                bottom: 12px;
                right: 12px;
                padding: 6px 12px;
                font-size: 11px;
            }
        }

        @media (max-width: 576px) {
            .sidebar {
                width: 240px;
            }
            
            .categories-content {
                padding: 10px;
            }
            
            .form-card, .table-card {
                padding: 14px;
                border-radius: 8px;
            }
            
            .main-layout {
                gap: 12px;
            }
            
            .form-header, .table-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
            
            .form-title, .table-title {
                width: 100%;
            }
            
            .form-title span {
                flex: 1;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            
            .edit-mode-badge {
                align-self: flex-start;
            }
            
            .table-count {
                align-self: flex-start;
            }
            
            .radio-group {
                flex-direction: column;
                gap: 8px;
            }
            
            .color-group {
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }
            
            .color-input-wrapper {
                width: 100%;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
            
            .table-controls {
                flex-direction: column;
            }
            
            .search-box {
                order: 1;
            }
            
            .refresh-btn {
                order: 2;
                align-self: flex-start;
            }
            
            .categories-table {
                min-width: 600px;
            }
            
            .categories-table th, .categories-table td {
                padding: 10px 12px;
            }
            
            .category-name-cell {
                min-width: 150px;
            }
            
            .category-image-cell {
                width: 60px;
            }
            
            .category-color-cell {
                width: 50px;
            }
            
            .action-buttons {
                flex-direction: column;
                gap: 4px;
            }
            
            .action-btn {
                width: 26px;
                height: 26px;
            }
            
            .no-data {
                padding: 30px 15px;
            }
            
            .no-data-icon {
                font-size: 32px;
            }
            
            .no-data h3 {
                font-size: 14px;
            }
            
            .no-data p {
                font-size: 12px;
            }
            
            .stats-badge {
                display: none;
            }
        }

        @media (max-width: 400px) {
            .sidebar {
                width: 220px;
            }
            
            .header {
                padding: 0 10px;
            }
            
            .header-left h1 {
                font-size: 14px;
            }
            
            .user-name {
                display: none;
            }
            
            .categories-content {
                padding: 8px;
            }
            
            .form-card, .table-card {
                padding: 12px;
            }
            
            .image-upload-text h4 {
                font-size: 11px;
            }
            
            .image-upload-text p {
                display: none;
            }
            
            .form-title span, .table-title span {
                font-size: 14px;
            }
            
            .categories-table {
                min-width: 500px;
            }
        }

        /* Mode paysage mobile */
        @media (max-height: 500px) and (orientation: landscape) {
            .sidebar {
                overflow-y: auto;
                height: 100vh;
            }
            
            .header {
                height: 50px;
            }
            
            .form-card {
                position: static;
            }
            
            .categories-content {
                padding: 10px;
            }
            
            .main-layout {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }
        }

        /* Support tactile amélioré */
        @media (hover: none) and (pointer: coarse) {
            .sidebar-menu a:hover {
                background-color: transparent;
            }
            
            .sidebar-menu a:active {
                background-color: rgba(255, 255, 255, 0.08);
            }
            
            .btn:hover, .btn-primary:hover, .btn-secondary:hover,
            .action-btn:hover, .action-edit:hover, .action-delete:hover,
            .refresh-btn:hover, .pagination-btn:hover {
                transform: none;
            }
            
            .btn:active, .btn-primary:active, .btn-secondary:active,
            .action-btn:active, .action-edit:active, .action-delete:active,
            .refresh-btn:active, .pagination-btn:active {
                transform: scale(0.95);
            }
            
            .categories-table tbody tr:hover {
                background-color: transparent;
            }
            
            .categories-table tbody tr:active {
                background-color: #f8fafc;
            }
            
            .action-buttons {
                opacity: 1;
            }
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-card, .table-card {
            animation: fadeIn 0.4s ease;
        }

        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.7;
            }
        }

        .loading {
            animation: pulse 1.5s ease-in-out infinite;
        }

        /* Animation pour les éléments qui apparaissent */
        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        /* Amélioration de la lisibilité sur mobile */
        @media (max-width: 768px) {
            body {
                font-size: 16px;
                -webkit-text-size-adjust: 100%;
            }
            
            input, select, textarea, button {
                font-size: 16px;
            }
        }

        /* Support des navigateurs modernes */
        @supports (backdrop-filter: blur(10px)) {
            .header {
                background-color: rgba(255, 255, 255, 0.9);
            }
            
            .stats-badge {
                background-color: rgba(14, 166, 3, 0.9);
            }
        }
    </style>
</head>
<body>
    <!-- Overlay pour mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-ghost"></i> <span>Ghostroar</span></h2>
                <p>Administration</p>
            </div>
            
            <nav class="sidebar-menu">
                <ul>
                    <li><a href="admin.php"><i class="fas fa-tachometer-alt"></i> <span>Tableau de bord</span></a></li>
                    <li><a href="admin_categories.php" class="active"><i class="fas fa-folder"></i> <span>Catégories</span></a></li>
                    <li><a href="admin_commentaires.php"><i class="fas fa-comments"></i> <span>Commentaires</span></a></li>
                    <li><a href="admin_redacteurs.php"><i class="fas fa-edit"></i> <span>Rédacteurs</span></a></li>
                    <li><a href="admin_utilisateurs.php"><i class="fas fa-users"></i> <span>Tous les utilisateurs</span></a></li>
                    <li><a href="admin_popups.php"><i class="fas fa-window-maximize"></i> <span>Popups</span></a></li>
                    <li><a href="admin_articles.php"><i class="fas fa-newspaper"></i> <span>Tous les articles</span></a></li>
                    <li><a href="admin_stagiaires.php"><i class="fas fa-user-graduate"></i> <span>Stagiaires</span></a></li>
                    <li><a href="admin_ecrire_article.php"><i class="fas fa-pen"></i> <span>Écrire un article</span></a></li>
                    <li><a href="admin_pages.php"><i class="fas fa-file-alt"></i> <span>Gérer les pages</span></a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Déconnexion</span></a></li>
                </ul>
            </nav>
        </aside>

        <!-- Contenu principal -->
        <main class="main-content">
            <!-- Header -->
            <header class="header">
                <div class="header-left">
                    <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Ouvrir le menu">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1>Gestion des Catégories</h1>
                </div>
                
                <div class="header-right">
                    <div class="user-profile" tabindex="0" aria-label="Menu utilisateur">
                        <div class="user-avatar" aria-hidden="true">
                            <?php echo isset($user_name) ? strtoupper(substr($user_name, 0, 1)) : 'A'; ?>
                        </div>
                        <div class="user-info">
                            <span class="user-name"><?php echo htmlspecialchars($user_name); ?></span>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Contenu des catégories -->
            <div class="categories-content">
                <?php if (isset($_GET['success']) || $success): ?>
                    <div class="alert alert-success" role="alert">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo htmlspecialchars($_GET['success'] ?? $success); ?></span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error" role="alert">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div>
                            <?php foreach ($errors as $error): ?>
                                <p><?php echo htmlspecialchars($error); ?></p>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Layout principal côte à côte -->
                <div class="main-layout">
                    <!-- Formulaire à gauche -->
                    <div class="form-card">
                        <div class="form-header">
                            <h2 class="form-title">
                                <i class="fas fa-<?php echo $is_edit ? 'edit' : 'plus-circle'; ?>"></i>
                                <span><?php echo $is_edit ? 'Modifier Catégorie' : 'Nouvelle Catégorie'; ?></span>
                            </h2>
                            <?php if ($is_edit): ?>
                                <span class="edit-mode-badge">
                                    <i class="fas fa-pencil-alt"></i>
                                    Mode édition
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <form method="POST" enctype="multipart/form-data" id="categoryForm" aria-label="Formulaire de catégorie">
                            <?php if ($is_edit): ?>
                                <input type="hidden" name="id" value="<?php echo $id; ?>">
                            <?php endif; ?>
                            
                            <div class="form-grid">
                                <!-- Nom -->
                                <div class="form-group">
                                    <label for="nom" class="required">Nom de la catégorie</label>
                                    <input type="text" id="nom" name="nom" class="form-control" 
                                           value="<?php echo htmlspecialchars($nom); ?>" 
                                           placeholder="Ex: Technologie" required
                                           autocomplete="off" aria-required="true">
                                </div>
                                
                                <!-- Slug -->
                                <div class="form-group">
                                    <label for="slug">Slug (URL)</label>
                                    <input type="text" id="slug" name="slug" class="form-control" 
                                           value="<?php echo htmlspecialchars($slug); ?>" 
                                           placeholder="Ex: technologie"
                                           autocomplete="off">
                                    <small style="color: #64748b; font-size: 11px; margin-top: 4px; display: block;">
                                        Généré automatiquement si vide
                                    </small>
                                </div>
                                
                                <!-- Description -->
                                <div class="form-group">
                                    <label for="description">Description</label>
                                    <textarea id="description" name="description" class="form-control form-textarea" 
                                              placeholder="Description de la catégorie..." 
                                              aria-label="Description de la catégorie"><?php echo htmlspecialchars($description); ?></textarea>
                                </div>
                                
                                <!-- Couleur -->
                                <div class="form-group">
                                    <label for="couleur">Couleur</label>
                                    <div class="color-group">
                                        <div class="color-input-wrapper">
                                            <input type="color" id="couleur" name="couleur" 
                                                   value="<?php echo htmlspecialchars($couleur); ?>"
                                                   class="color-picker" aria-label="Sélecteur de couleur">
                                            <div class="color-preview" id="colorPreview" 
                                                 style="background-color: <?php echo htmlspecialchars($couleur); ?>"
                                                 role="button" tabindex="0" aria-label="Aperçu de la couleur">
                                                <i class="fas fa-palette"></i>
                                            </div>
                                            <input type="text" id="couleur_hex" 
                                                   class="form-control color-hex" 
                                                   value="<?php echo htmlspecialchars($couleur); ?>" 
                                                   placeholder="#08e756" aria-label="Code couleur hexadécimal">
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Image -->
                                <div class="form-group">
                                    <label for="image">Image de la catégorie</label>
                                    <div class="image-upload-wrapper" id="imageUploadWrapper" role="button" tabindex="0" aria-label="Zone de dépôt d'image">
                                        <div class="image-upload-content">
                                            <div class="image-upload-icon" aria-hidden="true">
                                                <i class="fas fa-cloud-upload-alt"></i>
                                            </div>
                                            <div class="image-upload-text">
                                                <h4>Glisser-déposer ou cliquer pour uploader</h4>
                                                <p>PNG, JPG, GIF ou WebP (max. 2MB)</p>
                                            </div>
                                            <button type="button" class="image-upload-btn" id="browseBtn" aria-label="Parcourir les fichiers">
                                                <i class="fas fa-search"></i> Parcourir
                                            </button>
                                            <input type="file" name="image" id="image" accept="image/*" aria-label="Sélectionner une image">
                                        </div>
                                    </div>
                                    
                                    <?php if ($image_path && file_exists($image_path)): ?>
                                        <div class="image-preview-container">
                                            <div class="image-preview">
                                                <img src="<?php echo htmlspecialchars($image_path); ?>" 
                                                     alt="Image actuelle de la catégorie" id="currentImage">
                                            </div>
                                            <small style="color: #64748b; font-size: 11px; margin-top: 4px; display: block; text-align: center;">
                                                Image actuelle
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div id="imagePreviewContainer" class="image-preview-container" style="display: none;">
                                        <div class="image-preview">
                                            <img src="" alt="Aperçu de l'image" id="imagePreview">
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Statut -->
                                <div class="form-group">
                                    <label>Statut</label>
                                    <div class="radio-group">
                                        <label class="radio-item">
                                            <input type="radio" name="statut" value="active" 
                                                   <?php echo $statut === 'active' ? 'checked' : ''; ?>
                                                   aria-label="Statut actif">
                                            <span class="radio-label">Actif</span>
                                            <span class="radio-badge">Active</span>
                                        </label>
                                        <label class="radio-item">
                                            <input type="radio" name="statut" value="inactive" 
                                                   <?php echo $statut === 'inactive' ? 'checked' : ''; ?>
                                                   aria-label="Statut inactif">
                                            <span class="radio-label">Inactif</span>
                                            <span class="radio-badge">Inactive</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Actions -->
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary" aria-label="<?php echo $is_edit ? 'Mettre à jour la catégorie' : 'Ajouter la catégorie'; ?>">
                                    <i class="fas fa-<?php echo $is_edit ? 'save' : 'plus'; ?>"></i>
                                    <?php echo $is_edit ? 'Mettre à jour' : 'Ajouter'; ?>
                                </button>
                                
                                <?php if ($is_edit): ?>
                                    <a href="admin_categories.php" class="btn btn-secondary" aria-label="Annuler les modifications">
                                        <i class="fas fa-times"></i> Annuler
                                    </a>
                                <?php else: ?>
                                    <button type="reset" class="btn btn-secondary" id="resetBtn" aria-label="Réinitialiser le formulaire">
                                        <i class="fas fa-redo"></i> Réinitialiser
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>

                    <!-- Tableau à droite -->
                    <div class="table-card">
                        <div class="table-header">
                            <h2 class="table-title">
                                <i class="fas fa-list"></i> 
                                <span>Toutes les Catégories</span>
                            </h2>
                            <span class="table-count" aria-label="Nombre de catégories"><?php echo count($categories); ?> catégorie(s)</span>
                            
                            <div class="table-controls">
                                <div class="search-box">
                                    <i class="fas fa-search" aria-hidden="true"></i>
                                    <input type="text" id="searchInput" placeholder="Rechercher..." aria-label="Rechercher une catégorie">
                                </div>
                                <button class="refresh-btn" title="Actualiser" onclick="refreshTable()" aria-label="Actualiser la liste">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                        </div>
                        
                        <?php if (empty($categories)): ?>
                            <div class="no-data" role="status" aria-live="polite">
                                <div class="no-data-icon" aria-hidden="true">
                                    <i class="fas fa-folder-open"></i>
                                </div>
                                <h3>Aucune catégorie trouvée</h3>
                                <p>Commencez par ajouter votre première catégorie avec le formulaire à gauche.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-container" role="region" aria-label="Liste des catégories" tabindex="0">
                                <table class="categories-table" role="grid" aria-label="Tableau des catégories">
                                    <thead>
                                        <tr role="row">
                                            <th role="columnheader" scope="col">Nom</th>
                                            <th role="columnheader" scope="col">Slug</th>
                                            <th class="category-color-cell" role="columnheader" scope="col">Couleur</th>
                                            <th class="category-image-cell" role="columnheader" scope="col">Image</th>
                                            <th role="columnheader" scope="col">Statut</th>
                                            <th role="columnheader" scope="col">Date</th>
                                            <th role="columnheader" scope="col">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="categoriesTableBody">
                                        <?php foreach ($categories as $index => $category): ?>
                                        <tr role="row" data-category-id="<?php echo $category['id']; ?>" aria-label="Catégorie <?php echo htmlspecialchars($category['nom']); ?>">
                                            <td class="category-name-cell" role="gridcell">
                                                <span class="category-name"><?php echo htmlspecialchars($category['nom']); ?></span>
                                                <?php if ($category['description']): ?>
                                                    <span class="category-description" aria-hidden="true">
                                                        <?php echo htmlspecialchars(substr($category['description'], 0, 80)); ?>
                                                        <?php echo strlen($category['description']) > 80 ? '...' : ''; ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td role="gridcell">
                                                <span class="category-slug" title="<?php echo htmlspecialchars($category['slug']); ?>">
                                                    <?php echo htmlspecialchars($category['slug']); ?>
                                                </span>
                                            </td>
                                            <td class="category-color-cell" role="gridcell">
                                                <div class="category-color" 
                                                     style="background-color: <?php echo htmlspecialchars($category['couleur']); ?>"
                                                     title="<?php echo htmlspecialchars($category['couleur']); ?>"
                                                     role="button" tabindex="0" aria-label="Copier la couleur <?php echo htmlspecialchars($category['couleur']); ?>"></div>
                                            </td>
                                            <td class="category-image-cell" role="gridcell">
                                                <?php if ($category['image_path'] && file_exists($category['image_path'])): ?>
                                                    <div class="category-image">
                                                        <img src="<?php echo htmlspecialchars($category['image_path']); ?>" 
                                                             alt="Image de la catégorie <?php echo htmlspecialchars($category['nom']); ?>"
                                                             loading="lazy">
                                                    </div>
                                                <?php else: ?>
                                                    <div class="category-image">
                                                        <div class="category-image-placeholder" aria-hidden="true">
                                                            <i class="fas fa-image"></i>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td role="gridcell">
                                                <span class="status-badge status-<?php echo $category['statut']; ?>" aria-label="Statut: <?php echo $category['statut'] === 'active' ? 'Actif' : 'Inactif'; ?>">
                                                    <i class="fas fa-circle"></i>
                                                    <?php echo $category['statut'] === 'active' ? 'Actif' : 'Inactif'; ?>
                                                </span>
                                            </td>
                                            <td class="category-date" role="gridcell">
                                                <span class="category-date-main" aria-label="Date de création">
                                                    <?php echo date('d/m/Y', strtotime($category['date_creation'])); ?>
                                                </span>
                                                <span class="category-date-time" aria-hidden="true">
                                                    <?php echo date('H:i', strtotime($category['date_creation'])); ?>
                                                </span>
                                            </td>
                                            <td role="gridcell">
                                                <div class="action-buttons">
                                                    <a href="admin_categories.php?edit=<?php echo $category['id']; ?>" 
                                                       class="action-btn action-edit" 
                                                       title="Modifier" 
                                                       aria-label="Modifier la catégorie <?php echo htmlspecialchars($category['nom']); ?>">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <button type="button" 
                                                            onclick="confirmDelete(<?php echo $category['id']; ?>, '<?php echo htmlspecialchars(addslashes($category['nom'])); ?>')" 
                                                            class="action-btn action-delete" 
                                                            title="Supprimer"
                                                            aria-label="Supprimer la catégorie <?php echo htmlspecialchars($category['nom']); ?>">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Pied de table -->
                            <div class="table-footer" role="navigation" aria-label="Pagination">
                                <div class="table-info" aria-label="Informations sur le tableau">
                                    Affichage de 1 à <?php echo count($categories); ?> sur <?php echo count($categories); ?> catégorie(s)
                                </div>
                                <div class="pagination">
                                    <button class="pagination-btn disabled" aria-label="Page précédente" disabled>
                                        <i class="fas fa-chevron-left"></i>
                                    </button>
                                    <button class="pagination-btn active" aria-label="Page 1, page actuelle" aria-current="page">1</button>
                                    <button class="pagination-btn" aria-label="Page suivante">
                                        <i class="fas fa-chevron-right"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Badge de statistique -->
                <div class="stats-badge" aria-label="Statistiques: <?php echo $categories_count; ?> catégories">
                    <i class="fas fa-folder" aria-hidden="true"></i>
                    <span><?php echo $categories_count; ?> catégories</span>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Configuration SweetAlert2
        const SwalConfig = {
            confirmButtonColor: '#0ea603',
            cancelButtonColor: '#6c757d',
            buttonsStyling: true,
            customClass: {
                confirmButton: 'swal2-confirm',
                cancelButton: 'swal2-cancel',
                popup: 'swal2-popup-custom'
            }
        };

        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            // Éléments DOM
            const sidebar = document.getElementById('sidebar');
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            const sidebarOverlay = document.getElementById('sidebarOverlay');
            const colorInput = document.getElementById('couleur');
            const colorHexInput = document.getElementById('couleur_hex');
            const colorPreview = document.getElementById('colorPreview');
            const imageUploadWrapper = document.getElementById('imageUploadWrapper');
            const imageInput = document.getElementById('image');
            const browseBtn = document.getElementById('browseBtn');
            const imagePreviewContainer = document.getElementById('imagePreviewContainer');
            const imagePreview = document.getElementById('imagePreview');
            const nomInput = document.getElementById('nom');
            const slugInput = document.getElementById('slug');
            const searchInput = document.getElementById('searchInput');
            const tableBody = document.getElementById('categoriesTableBody');
            const resetBtn = document.getElementById('resetBtn');
            const userProfile = document.querySelector('.user-profile');

            // Gestion du menu mobile
            function toggleSidebar() {
                sidebar.classList.toggle('active');
                sidebarOverlay.classList.toggle('active');
                document.body.style.overflow = sidebar.classList.contains('active') ? 'hidden' : '';
            }

            function closeSidebar() {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
                document.body.style.overflow = '';
            }

            if (mobileMenuBtn) {
                mobileMenuBtn.addEventListener('click', toggleSidebar);
            }

            if (sidebarOverlay) {
                sidebarOverlay.addEventListener('click', closeSidebar);
            }

            // Fermer le sidebar en cliquant sur un lien
            document.querySelectorAll('.sidebar-menu a').forEach(link => {
                link.addEventListener('click', () => {
                    if (window.innerWidth <= 992) {
                        closeSidebar();
                    }
                });
            });

            // Fermer le sidebar avec la touche Échap
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && sidebar.classList.contains('active')) {
                    closeSidebar();
                }
            });

            // Gestion de la couleur
            function updateColor(value) {
                if (/^#[0-9A-F]{6}$/i.test(value)) {
                    colorInput.value = value;
                    colorHexInput.value = value;
                    colorPreview.style.backgroundColor = value;
                }
            }

            if (colorInput && colorHexInput && colorPreview) {
                colorInput.addEventListener('input', function() {
                    updateColor(this.value);
                });

                colorHexInput.addEventListener('input', function() {
                    let value = this.value;
                    if (value && !value.startsWith('#')) {
                        value = '#' + value;
                    }
                    updateColor(value);
                });

                colorPreview.addEventListener('click', function() {
                    colorInput.click();
                });

                // Support tactile pour la prévisualisation
                colorPreview.addEventListener('touchstart', function(e) {
                    e.preventDefault();
                    colorInput.click();
                });
            }

            // Gestion de l'upload d'image
            if (imageUploadWrapper && imageInput && browseBtn) {
                // Déclencher le sélecteur de fichier
                browseBtn.addEventListener('click', () => imageInput.click());
                imageUploadWrapper.addEventListener('click', () => imageInput.click());

                // Drag and drop
                ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                    imageUploadWrapper.addEventListener(eventName, preventDefaults, false);
                });

                function preventDefaults(e) {
                    e.preventDefault();
                    e.stopPropagation();
                }

                ['dragenter', 'dragover'].forEach(eventName => {
                    imageUploadWrapper.addEventListener(eventName, highlight, false);
                });

                ['dragleave', 'drop'].forEach(eventName => {
                    imageUploadWrapper.addEventListener(eventName, unhighlight, false);
                });

                function highlight() {
                    imageUploadWrapper.classList.add('dragover');
                }

                function unhighlight() {
                    imageUploadWrapper.classList.remove('dragover');
                }

                imageUploadWrapper.addEventListener('drop', handleDrop, false);

                function handleDrop(e) {
                    const dt = e.dataTransfer;
                    const files = dt.files;
                    imageInput.files = files;
                    handleFiles(files);
                }

                imageInput.addEventListener('change', function() {
                    handleFiles(this.files);
                });

                function handleFiles(files) {
                    if (files.length > 0) {
                        const file = files[0];
                        
                        // Vérifier la taille (max 2MB)
                        if (file.size > 2 * 1024 * 1024) {
                            Swal.fire({
                                title: 'Fichier trop volumineux',
                                text: 'La taille maximale est de 2MB.',
                                icon: 'error',
                                confirmButtonText: 'OK',
                                ...SwalConfig
                            });
                            return;
                        }
                        
                        // Vérifier le type
                        const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                        if (!validTypes.includes(file.type)) {
                            Swal.fire({
                                title: 'Format non supporté',
                                text: 'Seuls les formats JPG, PNG, GIF et WebP sont acceptés.',
                                icon: 'error',
                                confirmButtonText: 'OK',
                                ...SwalConfig
                            });
                            return;
                        }
                        
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            imagePreview.src = e.target.result;
                            imagePreviewContainer.style.display = 'block';
                            
                            // Masquer l'image actuelle si elle existe
                            const currentImage = document.getElementById('currentImage');
                            if (currentImage) {
                                currentImage.parentElement.parentElement.style.display = 'none';
                            }
                        };
                        reader.readAsDataURL(file);
                    }
                }
            }

            // Génération du slug
            if (nomInput && slugInput) {
                nomInput.addEventListener('blur', function() {
                    if (!slugInput.value.trim()) {
                        generateSlug();
                    }
                });

                function generateSlug() {
                    let slug = nomInput.value
                        .toLowerCase()
                        .trim()
                        .normalize('NFD')
                        .replace(/[\u0300-\u036f]/g, '')
                        .replace(/[^a-z0-9\s-]/g, '')
                        .replace(/\s+/g, '-')
                        .replace(/-+/g, '-')
                        .replace(/^-+/, '')
                        .replace(/-+$/, '');
                    
                    slugInput.value = slug;
                }
            }

            // Recherche dans le tableau
            if (searchInput && tableBody) {
                searchInput.addEventListener('input', debounce(function() {
                    const searchTerm = this.value.toLowerCase().trim();
                    const rows = tableBody.querySelectorAll('tr');
                    let visibleCount = 0;
                    
                    rows.forEach(row => {
                        const text = row.textContent.toLowerCase();
                        const isVisible = text.includes(searchTerm);
                        row.style.display = isVisible ? '' : 'none';
                        if (isVisible) visibleCount++;
                    });
                    
                    // Mettre à jour le compteur
                    const tableCount = document.querySelector('.table-count');
                    if (tableCount) {
                        tableCount.textContent = `${visibleCount} catégorie(s)`;
                    }
                    
                    // Annoncer le résultat pour les lecteurs d'écran
                    const searchInfo = document.createElement('div');
                    searchInfo.className = 'sr-only';
                    searchInfo.setAttribute('aria-live', 'polite');
                    searchInfo.textContent = `${visibleCount} résultats trouvés pour la recherche "${searchTerm}"`;
                    document.body.appendChild(searchInfo);
                    setTimeout(() => searchInfo.remove(), 1000);
                    
                }, 300));

                // Focus sur la recherche avec Ctrl/Cmd + F
                document.addEventListener('keydown', (e) => {
                    if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                        e.preventDefault();
                        searchInput.focus();
                        searchInput.select();
                    }
                });
            }

            function debounce(func, wait) {
                let timeout;
                return function executedFunction(...args) {
                    const later = () => {
                        clearTimeout(timeout);
                        func(...args);
                    };
                    clearTimeout(timeout);
                    timeout = setTimeout(later, wait);
                };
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

            // Focus sur le premier champ
            <?php if (!$is_edit && isset($nomInput)): ?>
                if (nomInput) nomInput.focus();
            <?php endif; ?>

            // Animation des lignes du tableau
            const rows = document.querySelectorAll('.categories-table tbody tr');
            rows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.05}s`;
                row.style.opacity = '0';
                row.style.animation = 'fadeIn 0.3s ease forwards';
            });

            // Copier la couleur au clic
            document.querySelectorAll('.category-color').forEach(colorBox => {
                colorBox.addEventListener('click', function() {
                    const color = this.style.backgroundColor;
                    const hexColor = rgbToHex(color);
                    navigator.clipboard.writeText(hexColor).then(() => {
                        const originalHTML = this.innerHTML;
                        this.innerHTML = '<i class="fas fa-check"></i>';
                        this.style.color = 'white';
                        this.style.display = 'flex';
                        this.style.alignItems = 'center';
                        this.style.justifyContent = 'center';
                        this.style.fontSize = '12px';
                        
                        // Annoncer pour les lecteurs d'écran
                        const copyInfo = document.createElement('div');
                        copyInfo.className = 'sr-only';
                        copyInfo.setAttribute('aria-live', 'polite');
                        copyInfo.textContent = `Couleur ${hexColor} copiée dans le presse-papiers`;
                        document.body.appendChild(copyInfo);
                        
                        setTimeout(() => {
                            this.innerHTML = originalHTML;
                            this.style = '';
                            this.style.backgroundColor = color;
                            copyInfo.remove();
                        }, 1500);
                    });
                });

                // Support tactile
                colorBox.addEventListener('touchstart', function(e) {
                    e.preventDefault();
                    this.click();
                });
            });

            function rgbToHex(rgb) {
                if (rgb.startsWith('#')) return rgb;
                
                const result = rgb.match(/\d+/g);
                if (!result) return '#000000';
                
                const r = parseInt(result[0]);
                const g = parseInt(result[1]);
                const b = parseInt(result[2]);
                
                return "#" + ((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1);
            }

            // Réinitialisation du formulaire
            if (resetBtn) {
                resetBtn.addEventListener('click', function() {
                    document.getElementById('categoryForm').reset();
                    updateColor('#08e756');
                    imagePreviewContainer.style.display = 'none';
                    
                    // Réafficher l'image actuelle si elle existait
                    const currentImage = document.getElementById('currentImage');
                    if (currentImage) {
                        currentImage.parentElement.parentElement.style.display = 'block';
                    }
                    
                    if (nomInput) nomInput.focus();
                });
            }

            // Gestion du dropdown utilisateur sur mobile
            if (userProfile) {
                userProfile.addEventListener('click', function(e) {
                    if (window.innerWidth <= 768) {
                        e.stopPropagation();
                        const dropdown = this.querySelector('.dropdown-menu');
                        if (dropdown) {
                            dropdown.style.opacity = dropdown.style.opacity === '1' ? '0' : '1';
                            dropdown.style.visibility = dropdown.style.visibility === 'visible' ? 'hidden' : 'visible';
                            dropdown.style.transform = dropdown.style.transform === 'translateY(0px)' ? 'translateY(-10px)' : 'translateY(0)';
                        }
                    }
                });

                // Fermer le dropdown en cliquant ailleurs
                document.addEventListener('click', function() {
                    const dropdown = userProfile.querySelector('.dropdown-menu');
                    if (dropdown) {
                        dropdown.style.opacity = '0';
                        dropdown.style.visibility = 'hidden';
                        dropdown.style.transform = 'translateY(-10px)';
                    }
                });
            }

            // Amélioration de l'accessibilité du tableau
            const tableContainer = document.querySelector('.table-container');
            if (tableContainer) {
                tableContainer.addEventListener('scroll', function() {
                    const scrollLeft = this.scrollLeft;
                    const scrollWidth = this.scrollWidth;
                    const clientWidth = this.clientWidth;
                    
                    // Annoncer le défilement pour les lecteurs d'écran
                    if (scrollLeft > 0 || scrollLeft + clientWidth < scrollWidth) {
                        this.setAttribute('aria-label', 'Tableau défilable - utilisez les touches fléchées ou faites glisser pour naviguer');
                    }
                });
            }

            // Gestion du redimensionnement de la fenêtre
            let resizeTimeout;
            window.addEventListener('resize', function() {
                clearTimeout(resizeTimeout);
                resizeTimeout = setTimeout(() => {
                    if (window.innerWidth > 992 && sidebar.classList.contains('active')) {
                        closeSidebar();
                    }
                }, 250);
            });

            // Prévenir le zoom sur les champs de formulaire sur iOS
            if (/iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream) {
                document.addEventListener('touchstart', function() {
                    const viewport = document.querySelector('meta[name="viewport"]');
                    if (viewport) {
                        viewport.content = 'width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no';
                    }
                }, { passive: true });
            }
        });

        // Fonction de suppression
        function confirmDelete(id, name) {
            Swal.fire({
                title: 'Supprimer la catégorie',
                html: `<p>Êtes-vous sûr de vouloir supprimer la catégorie <strong>"${name}"</strong> ?</p>
                      <p style="color: #ef4444; font-size: 14px; margin-top: 10px;">
                          <i class="fas fa-exclamation-triangle"></i> Cette action est irréversible !
                      </p>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Oui, supprimer',
                cancelButtonText: 'Annuler',
                reverseButtons: true,
                background: '#f8fafc',
                color: '#334155',
                ...SwalConfig
            }).then((result) => {
                if (result.isConfirmed) {
                    // Afficher un loader
                    Swal.fire({
                        title: 'Suppression en cours...',
                        text: 'Veuillez patienter',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        },
                        background: '#f8fafc',
                        color: '#334155'
                    });
                    
                    // Redirection
                    setTimeout(() => {
                        window.location.href = `admin_categories.php?delete=${id}`;
                    }, 500);
                }
            });
        }

        // Rafraîchir le tableau
        function refreshTable() {
            const refreshBtn = document.querySelector('.refresh-btn i');
            if (refreshBtn) {
                refreshBtn.classList.add('fa-spin');
            }
            
            setTimeout(() => {
                window.location.reload();
            }, 500);
        }

        // Validation du formulaire
        document.getElementById('categoryForm')?.addEventListener('submit', function(e) {
            const nomInput = document.getElementById('nom');
            
            if (nomInput && !nomInput.value.trim()) {
                e.preventDefault();
                Swal.fire({
                    title: 'Champ requis',
                    text: 'Le nom de la catégorie est obligatoire.',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    background: '#f8fafc',
                    color: '#334155',
                    ...SwalConfig
                }).then(() => {
                    nomInput.focus();
                });
            }
        });

        // Vérification de session
        let sessionWarningTimeout;
        function checkSession() {
            sessionWarningTimeout = setTimeout(() => {
                Swal.fire({
                    title: 'Session expirée',
                    text: 'Votre session va expirer dans 5 minutes. Souhaitez-vous rester connecté ?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Rester connecté',
                    cancelButtonText: 'Se déconnecter',
                    background: '#f8fafc',
                    color: '#334155',
                    ...SwalConfig
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch('keepalive.php')
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    Swal.fire({
                                        title: 'Session mise à jour',
                                        text: 'Votre session a été prolongée.',
                                        icon: 'success',
                                        timer: 2000,
                                        showConfirmButton: false,
                                        background: '#f8fafc',
                                        color: '#334155'
                                    });
                                    checkSession();
                                }
                            });
                    } else {
                        window.location.href = 'logout.php';
                    }
                });
            }, 25 * 60 * 1000);
        }

        // Démarrer la vérification de session
        checkSession();

        // Nettoyer le timer
        window.addEventListener('beforeunload', function() {
            clearTimeout(sessionWarningTimeout);
        });

        // Gestion des erreurs réseau
        window.addEventListener('offline', function() {
            Swal.fire({
                title: 'Connexion perdue',
                text: 'Vérifiez votre connexion internet.',
                icon: 'warning',
                confirmButtonText: 'OK',
                background: '#f8fafc',
                color: '#334155',
                ...SwalConfig
            });
        });

        window.addEventListener('online', function() {
            Swal.fire({
                title: 'Connexion rétablie',
                text: 'Vous êtes de nouveau en ligne.',
                icon: 'success',
                timer: 2000,
                showConfirmButton: false,
                background: '#f8fafc',
                color: '#334155'
            });
        });

        // Message de bienvenue pour les nouveaux utilisateurs
        if (!localStorage.getItem('categoriesWelcomeShown')) {
            setTimeout(() => {
                Swal.fire({
                    title: 'Bienvenue dans la gestion des catégories',
                    html: `<p>Ici vous pouvez :</p>
                          <ul style="text-align: left; margin: 10px 0;">
                            <li>Ajouter de nouvelles catégories</li>
                            <li>Modifier les catégories existantes</li>
                            <li>Supprimer des catégories</li>
                            <li>Rechercher dans la liste</li>
                          </ul>`,
                    icon: 'info',
                    confirmButtonText: 'Compris',
                    background: '#f8fafc',
                    color: '#334155',
                    ...SwalConfig
                });
                localStorage.setItem('categoriesWelcomeShown', 'true');
            }, 1000);
        }

        // Cache CSS pour les lecteurs d'écran
        const style = document.createElement('style');
        style.textContent = `
            .sr-only {
                position: absolute;
                width: 1px;
                height: 1px;
                padding: 0;
                margin: -1px;
                overflow: hidden;
                clip: rect(0, 0, 0, 0);
                white-space: nowrap;
                border: 0;
            }
            
            @media (prefers-reduced-motion: reduce) {
                * {
                    animation-duration: 0.01ms !important;
                    animation-iteration-count: 1 !important;
                    transition-duration: 0.01ms !important;
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>