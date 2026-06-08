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
$current_popup = null;

// Traitement de l'ajout d'un popup
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_popup'])) {
    $titre = trim($_POST['titre'] ?? '');
    $contenu = trim($_POST['contenu'] ?? '');
    $type = $_POST['type'] ?? '';
    $statut = $_POST['statut'] ?? '';
    $date_debut = $_POST['date_debut'] ?? '';
    $date_fin = $_POST['date_fin'] ?? '';
    $image_url = trim($_POST['image_url'] ?? '');
    
    // Validation
    if (empty($titre)) {
        $errors[] = "Le titre est obligatoire.";
    }
    
    if (empty($contenu)) {
        $errors[] = "Le contenu est obligatoire.";
    }
    
    if (empty($type)) {
        $errors[] = "Le type est obligatoire.";
    }
    
    if (empty($statut)) {
        $errors[] = "Le statut est obligatoire.";
    }
    
    // Validation des dates
    if (!empty($date_debut) && !empty($date_fin)) {
        $dateDebut = DateTime::createFromFormat('Y-m-d', $date_debut);
        $dateFin = DateTime::createFromFormat('Y-m-d', $date_fin);
        
        if (!$dateDebut || !$dateFin) {
            $errors[] = "Format de date invalide. Utilisez YYYY-MM-DD.";
        } elseif ($dateFin < $dateDebut) {
            $errors[] = "La date de fin ne peut pas être antérieure à la date de début.";
        }
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO popups (titre, contenu, image_url, type, statut, date_debut, date_fin, date_creation) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            
            $date_debut = empty($date_debut) ? null : $date_debut;
            $date_fin = empty($date_fin) ? null : $date_fin;
            
            if ($stmt->execute([$titre, $contenu, $image_url, $type, $statut, $date_debut, $date_fin])) {
                $success = "Popup ajouté avec succès !";
            } else {
                $errors[] = "Erreur lors de l'ajout du popup.";
            }
        } catch (PDOException $e) {
            $errors[] = "Erreur : " . $e->getMessage();
        }
    }
}

// Traitement de la modification d'un popup
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_popup'])) {
    $id = intval($_POST['id'] ?? 0);
    $titre = trim($_POST['titre'] ?? '');
    $contenu = trim($_POST['contenu'] ?? '');
    $type = $_POST['type'] ?? '';
    $statut = $_POST['statut'] ?? '';
    $date_debut = $_POST['date_debut'] ?? '';
    $date_fin = $_POST['date_fin'] ?? '';
    $image_url = trim($_POST['image_url'] ?? '');

    // Gestion de l'upload d'image
    $uploaded_image_url = '';
    if (isset($_FILES['image_upload']) && $_FILES['image_upload']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'assets/images/uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $file_name = basename($_FILES['image_upload']['name']);
        $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (in_array($file_extension, $allowed_extensions)) {
            // Générer un nom de fichier unique
            $new_file_name = 'popup_' . time() . '_' . uniqid() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_file_name;

            if (move_uploaded_file($_FILES['image_upload']['tmp_name'], $upload_path)) {
                $uploaded_image_url = $upload_path;
            } else {
                $errors[] = "Erreur lors de l'upload de l'image.";
            }
        } else {
            $errors[] = "Type de fichier non autorisé. Utilisez JPG, PNG, GIF ou WebP.";
        }
    }

    // Priorité à l'image uploadée si elle existe
    if (!empty($uploaded_image_url)) {
        $image_url = $uploaded_image_url;
    }
    
    // Validation
    if (empty($titre)) {
        $errors[] = "Le titre est obligatoire.";
    }
    
    if (empty($contenu)) {
        $errors[] = "Le contenu est obligatoire.";
    }
    
    if (empty($type)) {
        $errors[] = "Le type est obligatoire.";
    }
    
    if (empty($statut)) {
        $errors[] = "Le statut est obligatoire.";
    }
    
    // Validation des dates
    if (!empty($date_debut) && !empty($date_fin)) {
        $dateDebut = DateTime::createFromFormat('Y-m-d', $date_debut);
        $dateFin = DateTime::createFromFormat('Y-m-d', $date_fin);
        
        if (!$dateDebut || !$dateFin) {
            $errors[] = "Format de date invalide. Utilisez YYYY-MM-DD.";
        } elseif ($dateFin < $dateDebut) {
            $errors[] = "La date de fin ne peut pas être antérieure à la date de début.";
        }
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE popups SET titre = ?, contenu = ?, image_url = ?, type = ?, statut = ?, 
                                  date_debut = ?, date_fin = ?, date_modification = NOW() WHERE id = ?");
            
            $date_debut = empty($date_debut) ? null : $date_debut;
            $date_fin = empty($date_fin) ? null : $date_fin;
            
            if ($stmt->execute([$titre, $contenu, $image_url, $type, $statut, $date_debut, $date_fin, $id])) {
                $success = "Popup modifié avec succès !";
            } else {
                $errors[] = "Erreur lors de la modification du popup.";
            }
        } catch (PDOException $e) {
            $errors[] = "Erreur : " . $e->getMessage();
        }
    }
}

// Traitement de la suppression d'un popup
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id'] ?? 0);
    
    try {
        $stmt = $pdo->prepare("DELETE FROM popups WHERE id = ?");
        if ($stmt->execute([$id])) {
            $success = "Popup supprimé avec succès !";
        } else {
            $errors[] = "Erreur lors de la suppression du popup.";
        }
    } catch (PDOException $e) {
        $errors[] = "Erreur : " . $e->getMessage();
    }
    
    // Redirection pour éviter la double soumission
    header("Location: admin_popups.php");
    exit();
}

// Récupérer un popup spécifique pour modification
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM popups WHERE id = ?");
    $stmt->execute([$id]);
    $current_popup = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$current_popup) {
        $errors[] = "Popup non trouvé.";
    }
}

// Récupérer tous les popups
$query = "SELECT * FROM popups ORDER BY date_creation DESC";
$stmt = $pdo->query($query);
$popups = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compter les popups par type et statut
$stats = [
    'total' => 0,
    'promotion' => 0,
    'information' => 0,
    'alerte' => 0,
    'active' => 0,
    'inactive' => 0,
    'avec_image' => 0,
    'sans_image' => 0
];

foreach ($popups as $popup) {
    $stats['total']++;
    
    // Compter par type
    switch($popup['type']) {
        case 'promotion':
            $stats['promotion']++;
            break;
        case 'information':
            $stats['information']++;
            break;
        case 'alerte':
            $stats['alerte']++;
            break;
    }
    
    // Compter par statut
    if ($popup['statut'] === 'active') {
        $stats['active']++;
    } else {
        $stats['inactive']++;
    }
    
    // Compter par image
    if (!empty($popup['image_url'])) {
        $stats['avec_image']++;
    } else {
        $stats['sans_image']++;
    }
}

// Récupérer le nom d'utilisateur depuis la session
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Administrateur';

// Fonction pour récupérer les images disponibles
function getAvailableImages($directory = 'assets/images') {
    $images = [];
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];

    if (is_dir($directory)) {
        $files = scandir($directory);
        foreach ($files as $file) {
            if ($file !== '.' && $file !== '..') {
                $filePath = $directory . '/' . $file;
                $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

                if (is_file($filePath) && in_array($extension, $allowedExtensions)) {
                    $images[] = [
                        'name' => $file,
                        'path' => $filePath,
                        'url' => $filePath,
                        'size' => filesize($filePath),
                        'modified' => filemtime($filePath)
                    ];
                } elseif (is_dir($filePath) && $file !== 'cache' && $file !== 'temp') {
                    // Récupérer les images des sous-dossiers
                    $subImages = getAvailableImages($filePath);
                    $images = array_merge($images, $subImages);
                }
            }
        }
    }

    // Trier par date de modification (plus récent en premier)
    usort($images, function($a, $b) {
        return $b['modified'] - $a['modified'];
    });

    return $images;
}

// Récupérer les images disponibles
$available_images = getAvailableImages();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Popups - Admin Ghostroar</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="shortcut icon" href="assets/images/logo/app.png">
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
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--primary-color), var(--primary-dark));
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: width var(--transition-speed);
            z-index: 1000;
            box-shadow: var(--shadow);
        }

        .sidebar-header {
            padding: 25px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-header h2 {
            color: white;
            font-size: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 5px;
        }

        .sidebar-header p {
            font-size: 12px;
            opacity: 0.8;
        }

        .sidebar-menu {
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
            padding: 15px 25px;
            color: white;
            text-decoration: none;
            transition: all var(--transition-speed);
            border-left: 4px solid transparent;
        }

        .sidebar-menu a:hover {
            background-color: rgba(255, 255, 255, 0.1);
            border-left: 4px solid white;
            padding-left: 30px;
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
        }

        /* Contenu principal */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            transition: margin-left var(--transition-speed);
            width: calc(100% - var(--sidebar-width));
        }

        /* Header */
        .header {
            background-color: white;
            height: var(--header-height);
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 30px;
            box-shadow: var(--shadow);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-left h1 {
            color: var(--primary-color);
            font-size: 24px;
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

        .logout-btn:hover {
            background-color: var(--primary-dark);
        }

        /* Dropdown menu */
        .dropdown-menu {
            position: absolute;
            top: 60px;
            right: 0;
            background-color: white;
            border-radius: 8px;
            box-shadow: var(--shadow-hover);
            width: 200px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all var(--transition-speed);
            z-index: 1000;
        }

        .user-profile:hover .dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-menu a {
            display: block;
            padding: 15px 20px;
            color: #333;
            text-decoration: none;
            transition: background-color var(--transition-speed);
            border-bottom: 1px solid #eee;
        }

        .dropdown-menu a:last-child {
            border-bottom: none;
        }

        .dropdown-menu a:hover {
            background-color: #f5f5f5;
            color: var(--primary-color);
        }

        /* Contenu principal */
        .popups-content {
            padding: 30px;
            width: 100%;
        }

        /* Messages d'alerte */
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.5s ease;
            width: 100%;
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
            font-size: 20px;
        }

        /* Statistiques */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
            width: 100%;
        }

        .stat-card {
            background-color: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 15px;
            transition: transform var(--transition-speed);
            width: 100%;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: white;
            flex-shrink: 0;
        }

        .stat-icon.total { background-color: #6c757d; }
        .stat-icon.promotion { background-color: var(--primary-color); }
        .stat-icon.information { background-color: #17a2b8; }
        .stat-icon.alerte { background-color: #ffc107; }
        .stat-icon.active { background-color: #28a745; }
        .stat-icon.inactive { background-color: #dc3545; }
        .stat-icon.avec_image { background-color: #6610f2; }
        .stat-icon.sans_image { background-color: #20c997; }

        .stat-info {
            flex: 1;
            min-width: 0;
        }

        .stat-info h3 {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }

        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: #333;
        }

        /* Layout principal avec deux colonnes */
        .main-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            width: 100%;
        }

        /* Section formulaire */
        .form-section {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--shadow);
            width: 100%;
        }

        .section-title {
            color: var(--primary-color);
            font-size: 20px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-group {
            margin-bottom: 20px;
            width: 100%;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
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

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            width: 100%;
        }

        textarea.form-control {
            min-height: 100px;
            resize: vertical;
            width: 100%;
        }

        select.form-control {
            cursor: pointer;
            width: 100%;
        }

        /* Section liste avec UNE SEULE BARRE DE DÉFILEMENT */
        .list-section {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--shadow);
            width: 100%;
            display: flex;
            flex-direction: column;
        }

        /* Conteneur de la table avec scroll */
        .table-container {
            flex: 1;
            overflow-y: auto;
            max-height: 500px;
            margin-top: 10px;
            padding-right: 5px;
        }

        /* Style de la barre de défilement */
        .table-container::-webkit-scrollbar {
            width: 6px;
        }

        .table-container::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }

        .table-container::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 3px;
        }

        .table-container::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }

        /* Pour Firefox */
        .table-container {
            scrollbar-width: thin;
            scrollbar-color: #c1c1c1 #f1f1f1;
        }

        /* Table des popups */
        .popups-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .popups-table th {
            background-color: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #666;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-bottom: 2px solid #eee;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .popups-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }

        .popups-table tr:hover {
            background-color: #f8f9fa;
        }

        /* Badges */
        .type-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .type-promotion {
            background-color: rgba(14, 166, 3, 0.1);
            color: var(--primary-color);
        }

        .type-information {
            background-color: rgba(23, 162, 184, 0.1);
            color: #17a2b8;
        }

        .type-alerte {
            background-color: rgba(255, 193, 7, 0.1);
            color: #ffc107;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .status-active {
            background-color: rgba(40, 167, 69, 0.1);
            color: #28a745;
        }

        .status-inactive {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }

        /* Boutons */
        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition-speed);
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            white-space: nowrap;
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

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        .btn-block {
            width: 100%;
            justify-content: center;
        }

        /* Styles pour le menu déroulant des actions */
        .action-dropdown {
            position: relative;
            display: inline-block;
        }

        .action-dropdown-toggle {
            padding: 6px 12px;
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
            width: 32px;
            height: 32px;
        }

        .action-dropdown-toggle:hover {
            background-color: var(--primary-color);
            color: white;
        }

        .action-dropdown-menu {
            position: absolute;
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
        }

        .action-dropdown:hover .action-dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .action-dropdown-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 15px;
            color: #333;
            text-decoration: none;
            transition: all var(--transition-speed);
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            font-size: 13px;
            width: 100%;
        }

        .action-dropdown-item:last-child {
            border-bottom: none;
        }

        .action-dropdown-item:hover {
            background-color: #f8f9fa;
        }

        .action-dropdown-item i {
            width: 16px;
            font-size: 14px;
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

        /* Prévisualisation du contenu */
        .contenu-preview {
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: #666;
            font-size: 13px;
        }

        .contenu-preview:hover {
            white-space: normal;
            overflow: visible;
            background-color: white;
            padding: 5px;
            border-radius: 5px;
            box-shadow: var(--shadow);
            position: absolute;
            z-index: 100;
            max-width: 400px;
        }

        /* Aucun popup */
        .no-popups {
            text-align: center;
            padding: 50px 20px;
            color: #666;
            width: 100%;
        }

        .no-popups i {
            font-size: 48px;
            margin-bottom: 20px;
            color: #ddd;
        }

        .no-popups h3 {
            font-size: 18px;
            margin-bottom: 10px;
            color: #333;
        }

        /* Styles pour le sélecteur d'images */
        .image-selector-modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.7);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            padding: 20px;
        }

        .image-selector-modal-overlay.active {
            display: flex;
        }

        .image-selector-modal {
            background-color: white;
            border-radius: 12px;
            width: 100%;
            max-width: 900px;
            max-height: 80vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            animation: modalFadeIn 0.3s ease;
        }

        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .image-selector-modal-header {
            padding: 20px 25px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border-radius: 12px 12px 0 0;
        }

        .image-selector-modal-title {
            font-size: 18px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .image-selector-modal-close {
            background: none;
            border: none;
            font-size: 24px;
            color: white;
            cursor: pointer;
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: background-color var(--transition-speed);
        }

        .image-selector-modal-close:hover {
            background-color: rgba(255, 255, 255, 0.2);
        }

        .image-selector-content {
            padding: 20px;
            overflow-y: auto;
            flex: 1;
            width: 100%;
        }

        .image-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            width: 100%;
        }

        .image-item {
            background-color: #f8f9fa;
            border: 2px solid transparent;
            border-radius: 8px;
            padding: 10px;
            cursor: pointer;
            transition: all var(--transition-speed);
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 100%;
        }

        .image-item:hover {
            border-color: var(--primary-color);
            background-color: white;
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .image-preview {
            width: 100%;
            height: 100px;
            border-radius: 6px;
            overflow: hidden;
            margin-bottom: 8px;
            background-color: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .image-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .image-info {
            text-align: center;
            width: 100%;
        }

        .image-name {
            font-size: 12px;
            font-weight: 600;
            color: #333;
            margin-bottom: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }

        .image-size {
            font-size: 11px;
            color: #666;
        }

        .image-selector-footer {
            padding: 15px 25px;
            border-top: 1px solid #eee;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background-color: #f8f9fa;
            border-radius: 0 0 12px 12px;
            width: 100%;
        }

        .no-images {
            text-align: center;
            padding: 50px 20px;
            color: #666;
            width: 100%;
        }

        .no-images i {
            font-size: 48px;
            margin-bottom: 20px;
            color: #ddd;
        }

        .no-images h3 {
            font-size: 18px;
            margin-bottom: 10px;
            color: #333;
        }

        /* Menu hamburger pour mobile */
        .mobile-menu-toggle {
            display: none;
            background: none;
            border: none;
            color: var(--primary-color);
            font-size: 24px;
            cursor: pointer;
            padding: 5px;
            margin-right: 15px;
        }

        .mobile-header-title {
            display: none;
            font-size: 18px;
            color: var(--primary-color);
            font-weight: bold;
        }

        /* RESPONSIVE STYLES - MISE À JOUR COMPLÈTE */

        /* Tablettes (768px à 1199px) */
        @media (max-width: 1199px) {
            .main-layout {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 15px;
            }
            
            .sidebar {
                width: 70px;
                transition: width var(--transition-speed);
            }
            
            .sidebar-header h2 span,
            .sidebar-menu a span {
                display: none;
            }
            
            .sidebar-header h2 {
                justify-content: center;
                padding: 10px 0;
            }
            
            .sidebar-header h2 i {
                font-size: 24px;
                margin-right: 0;
            }
            
            .sidebar-menu a {
                justify-content: center;
                padding: 15px 10px;
                text-align: center;
            }
            
            .sidebar-menu i {
                margin-right: 0;
                font-size: 20px;
                width: auto;
            }
            
            .main-content {
                margin-left: 70px;
                width: calc(100% - 70px);
            }
            
            .header {
                padding: 0 20px;
            }
            
            .header-left h1 {
                font-size: 20px;
            }
            
            .user-info {
                display: none;
            }
            
            .popups-content {
                padding: 20px;
            }
            
            .form-section,
            .list-section {
                padding: 20px;
            }
            
            .table-container {
                max-height: 400px;
            }
            
            .popups-table {
                display: block;
                overflow-x: auto;
            }
            
            .popups-table th,
            .popups-table td {
                min-width: 120px;
            }
            
            .mobile-header-title {
                display: block;
                margin-right: auto;
            }
            
            .header-left {
                display: none;
            }
        }

        /* Tablettes plus petites (600px à 767px) */
        @media (max-width: 767px) {
            .dashboard-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                display: none;
            }
            
            .sidebar.active {
                display: block;
            }
            
            .sidebar-header {
                padding: 15px;
            }
            
            .sidebar-menu {
                max-height: 300px;
                overflow-y: auto;
                padding: 10px 0;
            }
            
            .sidebar-menu ul {
                display: flex;
                flex-direction: column;
            }
            
            .sidebar-menu li {
                margin-bottom: 0;
            }
            
            .sidebar-menu a {
                padding: 12px 15px;
                justify-content: flex-start;
            }
            
            .sidebar-menu a span {
                display: inline;
            }
            
            .sidebar-menu i {
                margin-right: 15px;
                font-size: 18px;
                width: 25px;
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            .header {
                padding: 0 15px;
                height: 60px;
                position: relative;
                z-index: 1000;
            }
            
            .mobile-menu-toggle {
                display: block;
                order: 1;
            }
            
            .mobile-header-title {
                display: block;
                order: 2;
                flex: 1;
                text-align: center;
                margin: 0 15px;
            }
            
            .header-right {
                order: 3;
                gap: 10px;
            }
            
            .user-profile {
                gap: 8px;
            }
            
            .user-avatar {
                width: 35px;
                height: 35px;
                font-size: 16px;
            }
            
            .logout-btn {
                padding: 6px 12px;
                font-size: 13px;
            }
            
            .logout-btn span {
                display: none;
            }
            
            .logout-btn i {
                margin-right: 0;
            }
            
            .popups-content {
                padding: 15px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }
            
            .stat-card {
                padding: 15px;
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }
            
            .stat-icon {
                width: 40px;
                height: 40px;
                font-size: 18px;
            }
            
            .stat-number {
                font-size: 20px;
            }
            
            .stat-info h3 {
                font-size: 11px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            
            .section-title {
                font-size: 18px;
            }
            
            .btn {
                padding: 8px 15px;
                font-size: 13px;
            }
            
            .btn-block {
                width: 100%;
            }
            
            .alert {
                padding: 12px 15px;
                flex-direction: column;
                text-align: center;
                gap: 8px;
            }
            
            .alert i {
                font-size: 24px;
            }
            
            .table-container {
                max-height: 350px;
            }
            
            .image-grid {
                grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
                gap: 10px;
            }
            
            .image-preview {
                height: 80px;
            }
            
            .image-selector-modal {
                max-width: 95%;
                max-height: 85vh;
            }
            
            .image-selector-modal-header,
            .image-selector-content,
            .image-selector-footer {
                padding: 15px;
            }
            
            .dropdown-menu {
                position: fixed;
                top: 60px;
                left: 50%;
                transform: translateX(-50%);
                width: 90%;
                z-index: 1001;
            }
        }

        /* Téléphones (480px à 599px) */
        @media (max-width: 599px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .header {
                padding: 0 10px;
            }
            
            .popups-content {
                padding: 12px;
            }
            
            .form-section,
            .list-section {
                padding: 15px;
            }
            
            .section-title {
                font-size: 16px;
                flex-direction: column;
                gap: 5px;
                text-align: center;
            }
            
            .form-group label {
                font-size: 13px;
            }
            
            .form-control {
                padding: 10px 12px;
                font-size: 13px;
            }
            
            .table-container {
                max-height: 300px;
            }
            
            .image-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .image-preview {
                height: 70px;
            }
            
            .popups-table {
                font-size: 12px;
            }
            
            .popups-table th,
            .popups-table td {
                padding: 10px 8px;
                min-width: 100px;
            }
            
            .type-badge,
            .status-badge {
                font-size: 11px;
                padding: 4px 8px;
            }
            
            .action-dropdown-toggle {
                width: 28px;
                height: 28px;
                font-size: 11px;
            }
            
            .contenu-preview {
                max-width: 150px;
                font-size: 11px;
            }
            
            .user-avatar {
                width: 30px;
                height: 30px;
                font-size: 14px;
            }
            
            .mobile-header-title {
                font-size: 16px;
            }
            
            .mobile-menu-toggle {
                font-size: 20px;
            }
        }

        /* Petits téléphones (moins de 480px) */
        @media (max-width: 479px) {
            .dashboard-container {
                min-height: auto;
            }
            
            .sidebar-header h2 {
                font-size: 20px;
            }
            
            .sidebar-menu a {
                padding: 10px 12px;
                font-size: 14px;
            }
            
            .sidebar-menu i {
                font-size: 16px;
                margin-right: 10px;
            }
            
            .header {
                height: 55px;
            }
            
            .mobile-header-title {
                font-size: 14px;
            }
            
            .logout-btn {
                padding: 5px 8px;
            }
            
            .logout-btn i {
                font-size: 16px;
            }
            
            .popups-content {
                padding: 10px;
            }
            
            .stats-grid {
                gap: 10px;
            }
            
            .stat-card {
                padding: 12px;
            }
            
            .stat-icon {
                width: 35px;
                height: 35px;
                font-size: 16px;
            }
            
            .stat-number {
                font-size: 18px;
            }
            
            .form-section,
            .list-section {
                padding: 12px;
                border-radius: 8px;
            }
            
            .main-layout {
                gap: 15px;
            }
            
            .table-container {
                max-height: 250px;
            }
            
            .image-grid {
                grid-template-columns: 1fr;
                gap: 8px;
            }
            
            .image-preview {
                height: 60px;
            }
            
            .popups-table {
                font-size: 11px;
            }
            
            .popups-table th,
            .popups-table td {
                padding: 8px 6px;
                min-width: 80px;
            }
            
            .action-dropdown-menu {
                min-width: 150px;
                right: -50px;
            }
            
            .action-dropdown-item {
                padding: 8px 12px;
                font-size: 12px;
            }
            
            .no-popups {
                padding: 30px 15px;
            }
            
            .no-popups i {
                font-size: 36px;
            }
            
            .no-popups h3 {
                font-size: 16px;
            }
            
            .image-selector-modal {
                max-width: 98%;
                max-height: 90vh;
                margin: 5px;
            }
            
            .image-selector-content {
                padding: 10px;
            }
            
            .image-selector-modal-header {
                padding: 12px 15px;
            }
            
            .image-selector-modal-title {
                font-size: 16px;
            }
            
            .image-selector-modal-close {
                width: 25px;
                height: 25px;
                font-size: 20px;
            }
            
            .image-selector-footer {
                padding: 12px 15px;
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
            
            .image-selector-footer .btn {
                width: 100%;
            }
        }

        /* Très petits écrans (moins de 360px) */
        @media (max-width: 359px) {
            .mobile-header-title {
                font-size: 13px;
                margin: 0 5px;
            }
            
            .mobile-menu-toggle {
                margin-right: 5px;
            }
            
            .user-avatar {
                width: 25px;
                height: 25px;
                font-size: 12px;
            }
            
            .logout-btn {
                padding: 4px 6px;
            }
            
            .logout-btn i {
                font-size: 14px;
            }
            
            .popups-content {
                padding: 8px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .stat-card {
                padding: 10px;
                flex-direction: row;
                text-align: left;
            }
            
            .stat-icon {
                width: 30px;
                height: 30px;
                font-size: 14px;
            }
            
            .stat-number {
                font-size: 16px;
            }
            
            .stat-info h3 {
                font-size: 10px;
            }
            
            .form-section,
            .list-section {
                padding: 10px;
            }
            
            .form-control {
                padding: 8px 10px;
                font-size: 12px;
            }
            
            .btn {
                padding: 6px 10px;
                font-size: 12px;
            }
            
            .btn i {
                font-size: 12px;
            }
            
            .popups-table th,
            .popups-table td {
                padding: 6px 4px;
                font-size: 10px;
            }
            
            .type-badge,
            .status-badge {
                font-size: 10px;
                padding: 3px 6px;
            }
            
            .contenu-preview {
                font-size: 10px;
                max-width: 100px;
            }
        }

        /* Orientation paysage */
        @media (max-height: 600px) and (orientation: landscape) {
            .sidebar {
                height: 100vh;
                overflow-y: auto;
            }
            
            .sidebar-menu {
                max-height: calc(100vh - 100px);
                overflow-y: auto;
            }
            
            .popups-content {
                padding: 15px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 10px;
                margin-bottom: 15px;
            }
            
            .stat-card {
                padding: 10px;
            }
            
            .table-container {
                max-height: 350px;
            }
        }

        /* Impressions */
        @media print {
            .sidebar,
            .header,
            .btn,
            .action-dropdown,
            .mobile-menu-toggle {
                display: none !important;
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            .popups-content {
                padding: 0;
            }
            
            .alert,
            .image-selector-modal-overlay {
                display: none !important;
            }
            
            .stats-grid {
                page-break-inside: avoid;
            }
            
            .main-layout {
                display: block;
            }
            
            .form-section,
            .list-section {
                box-shadow: none;
                border: 1px solid #ddd;
                margin-bottom: 20px;
                page-break-inside: avoid;
            }
            
            .table-container {
                max-height: none !important;
                overflow: visible !important;
            }
        }

        /* Accessibilité et améliorations UX */
        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }

        @media (prefers-color-scheme: dark) {
            body {
                background-color: #1a1a1a;
                color: #e0e0e0;
            }
            
            .form-section,
            .list-section,
            .stat-card,
            .alert-success,
            .alert-error {
                background-color: #2d2d2d;
                color: #e0e0e0;
            }
            
            .form-control {
                background-color: #3d3d3d;
                border-color: #4d4d4d;
                color: #e0e0e0;
            }
            
            .form-control:focus {
                background-color: #4d4d4d;
            }
            
            .popups-table th {
                background-color: #3d3d3d;
                color: #e0e0e0;
            }
            
            .popups-table tr:hover {
                background-color: #3d3d3d;
            }
            
            .contenu-preview {
                color: #b0b0b0;
            }
            
            .table-container::-webkit-scrollbar-track {
                background: #2d2d2d;
            }
            
            .table-container::-webkit-scrollbar-thumb {
                background: #555;
            }
            
            .table-container::-webkit-scrollbar-thumb:hover {
                background: #666;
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

        .stat-card, .form-section, .list-section {
            animation: fadeInUp 0.5s ease;
        }

        /* Classes utilitaires pour le responsive */
        .d-none {
            display: none !important;
        }

        .d-block {
            display: block !important;
        }

        .d-flex {
            display: flex !important;
        }

        .d-inline {
            display: inline !important;
        }

        .d-inline-block {
            display: inline-block !important;
        }

        /* Classes d'affichage conditionnel */
        @media (max-width: 767px) {
            .d-sm-none {
                display: none !important;
            }
            
            .d-sm-block {
                display: block !important;
            }
            
            .d-sm-flex {
                display: flex !important;
            }
            
            .d-sm-inline {
                display: inline !important;
            }
            
            .d-sm-inline-block {
                display: inline-block !important;
            }
        }

        @media (max-width: 479px) {
            .d-xs-none {
                display: none !important;
            }
            
            .d-xs-block {
                display: block !important;
            }
            
            .d-xs-flex {
                display: flex !important;
            }
            
            .d-xs-inline {
                display: inline !important;
            }
            
            .d-xs-inline-block {
                display: inline-block !important;
            }
        }
    </style>
</head>
<body>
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
                    <li><a href="admin_categories.php"><i class="fas fa-folder"></i> <span>Catégories</span></a></li>
                    <li><a href="admin_commentaires.php"><i class="fas fa-comments"></i> <span>Commentaires</span></a></li>
                    <li><a href="admin_redacteurs.php"><i class="fas fa-edit"></i> <span>Rédacteurs</span></a></li>
                    <li><a href="admin_utilisateurs.php"><i class="fas fa-users"></i> <span>Tous les utilisateurs</span></a></li>
                    <li><a href="admin_popups.php" class="active"><i class="fas fa-window-maximize"></i> <span>Popups</span></a></li>
                    <li><a href="admin_articles.php"><i class="fas fa-newspaper"></i> <span>Tous les articles</span></a></li>
                    <li><a href="admin_stagiaires.php"><i class="fas fa-user-graduate"></i> <span>Stagiaires</span></a></li>
                    <li><a href="admin_ecrire_article.php"><i class="fas fa-pen"></i> <span>Écrire un article</span></a></li>
                    <li><a href="admin_pages.php"><i class="fas fa-file-alt"></i> <span>Gérer les pages</span></a></li>
                </ul>
            </nav>
        </aside>

        <!-- Contenu principal -->
        <main class="main-content">
            <!-- Header -->
            <header class="header">
                <button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Menu">
                    <i class="fas fa-bars"></i>
                </button>
                
                <div class="mobile-header-title">
                    Gestion des Popups
                </div>
                
                <div class="header-left">
                    <h1>Gestion des Popups</h1>
                </div>
                
                <div class="header-right">
                    <div class="user-profile">
                        <div class="user-avatar">
                            <?php echo isset($user_name) ? strtoupper(substr($user_name, 0, 1)) : 'A'; ?>
                        </div>
                        <div class="user-info d-none d-sm-flex">
                            <span class="user-name"><?php echo htmlspecialchars($user_name); ?></span>
                            <span class="user-role">Administrateur</span>
                        </div>
                    </div>
                    
                    <button class="logout-btn" onclick="confirmLogout()">
                        <i class="fas fa-sign-out-alt"></i>
                        <span class="d-none d-sm-inline">Déconnexion</span>
                    </button>
                </div>
            </header>

            <!-- Contenu principal -->
            <div class="popups-content">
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
                            <i class="fas fa-window-maximize"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Total</h3>
                            <div class="stat-number"><?php echo $stats['total']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon promotion">
                            <i class="fas fa-tag"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Promotions</h3>
                            <div class="stat-number"><?php echo $stats['promotion']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon information">
                            <i class="fas fa-info-circle"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Informations</h3>
                            <div class="stat-number"><?php echo $stats['information']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon alerte">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Alertes</h3>
                            <div class="stat-number"><?php echo $stats['alerte']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon active">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Actifs</h3>
                            <div class="stat-number"><?php echo $stats['active']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon inactive">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Inactifs</h3>
                            <div class="stat-number"><?php echo $stats['inactive']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon avec_image">
                            <i class="fas fa-image"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Avec image</h3>
                            <div class="stat-number"><?php echo $stats['avec_image']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon sans_image">
                            <i class="fas fa-font"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Sans image</h3>
                            <div class="stat-number"><?php echo $stats['sans_image']; ?></div>
                        </div>
                    </div>
                </section>

                <!-- Layout principal avec formulaire et liste -->
                <div class="main-layout">
                    <!-- Formulaire d'ajout/modification -->
                    <section class="form-section">
                        <h2 class="section-title">
                            <i class="fas fa-<?php echo $current_popup ? 'edit' : 'plus'; ?>"></i>
                            <?php echo $current_popup ? 'Modifier un Popup' : 'Ajouter un Popup'; ?>
                        </h2>
                        
                        <form method="POST" action="" enctype="multipart/form-data">
                            <?php if ($current_popup): ?>
                                <input type="hidden" name="id" value="<?php echo $current_popup['id']; ?>">
                                <input type="hidden" name="edit_popup" value="1">
                            <?php else: ?>
                                <input type="hidden" name="add_popup" value="1">
                            <?php endif; ?>
                            
                            <div class="form-group">
                                <label for="titre">Titre *</label>
                                <input type="text" 
                                       id="titre" 
                                       name="titre" 
                                       class="form-control" 
                                       value="<?php echo $current_popup ? htmlspecialchars($current_popup['titre'] ?? '') : ''; ?>"
                                       required
                                       placeholder="Ex: Promotion spéciale">
                            </div>
                            
                            <div class="form-group">
                                <label for="contenu">Contenu *</label>
                                <textarea id="contenu" 
                                          name="contenu" 
                                          class="form-control" 
                                          required
                                          rows="4"
                                          placeholder="Entrez le contenu du popup..."><?php echo $current_popup ? htmlspecialchars($current_popup['contenu'] ?? '') : ''; ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="image_url">Image du popup (optionnel)</label>
                                <div style="display: flex; gap: 10px; align-items: stretch; margin-bottom: 10px; flex-wrap: wrap;">
                                    <input type="url"
                                           id="image_url"
                                           name="image_url"
                                           class="form-control"
                                           value="<?php echo $current_popup ? htmlspecialchars($current_popup['image_url'] ?? '') : ''; ?>"
                                           placeholder="https://exemple.com/image.jpg ou sélectionnez ci-dessous"
                                           style="flex: 1; min-width: 200px;">
                                    <button type="button"
                                            class="btn btn-secondary"
                                            onclick="openImageSelector()"
                                            title="Sélectionner une image du serveur"
                                            style="white-space: nowrap; padding: 12px 15px;">
                                        <i class="fas fa-images"></i>
                                        <span class="d-none d-sm-inline"> Serveur</span>
                                    </button>
                                </div>

                                <!-- Upload d'image -->
                                <div style="border: 2px dashed #ddd; border-radius: 8px; padding: 15px; text-align: center; background-color: #fafafa; width: 100%;">
                                    <input type="file"
                                           id="image_upload"
                                           name="image_upload"
                                           accept="image/*"
                                           style="display: none;"
                                           onchange="handleImageUpload(this)">
                                    <div onclick="document.getElementById('image_upload').click()" style="cursor: pointer; width: 100%;">
                                        <i class="fas fa-cloud-upload-alt" style="font-size: 24px; color: #666; margin-bottom: 8px;"></i>
                                        <div style="color: #666; font-size: 14px;">
                                            <strong>Cliquez ici pour uploader une image</strong><br>
                                            <small>Formats acceptés: JPG, PNG, GIF, WebP (Max: 5MB)</small>
                                        </div>
                                    </div>
                                    <div id="upload-preview" style="margin-top: 10px; display: none; width: 100%;">
                                        <img id="preview-image" src="" alt="Aperçu" style="max-width: 100px; max-height: 100px; border-radius: 4px; margin-bottom: 5px;">
                                        <div style="font-size: 12px; color: #666;">
                                            <span id="file-name"></span> (<span id="file-size"></span>)
                                        </div>
                                        <button type="button" class="btn btn-danger btn-sm" onclick="clearUpload()" style="margin-top: 5px;">
                                            <i class="fas fa-times"></i> Supprimer
                                        </button>
                                    </div>
                                </div>

                                <small style="color: #666; font-size: 12px; margin-top: 5px; display: block; width: 100%;">
                                    Choisissez une image existante sur le serveur ou uploadez-en une nouvelle depuis votre appareil
                                </small>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="type">Type *</label>
                                    <select id="type" name="type" class="form-control" required>
                                        <option value="promotion" <?php echo ($current_popup && $current_popup['type'] === 'promotion') ? 'selected' : ''; ?>>Promotion</option>
                                        <option value="information" <?php echo ($current_popup && $current_popup['type'] === 'information') ? 'selected' : ''; ?>>Information</option>
                                        <option value="alerte" <?php echo ($current_popup && $current_popup['type'] === 'alerte') ? 'selected' : ''; ?>>Alerte</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="statut">Statut *</label>
                                    <select id="statut" name="statut" class="form-control" required>
                                        <option value="active" <?php echo ($current_popup && $current_popup['statut'] === 'active') ? 'selected' : ''; ?>>Active</option>
                                        <option value="inactive" <?php echo ($current_popup && $current_popup['statut'] === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="date_debut">Date de début (optionnel)</label>
                                    <input type="date" 
                                           id="date_debut" 
                                           name="date_debut" 
                                           class="form-control" 
                                           value="<?php echo $current_popup && $current_popup['date_debut'] !== '0000-00-00' ? $current_popup['date_debut'] : ''; ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="date_fin">Date de fin (optionnel)</label>
                                    <input type="date" 
                                           id="date_fin" 
                                           name="date_fin" 
                                           class="form-control" 
                                           value="<?php echo $current_popup && $current_popup['date_fin'] !== '0000-00-00' ? $current_popup['date_fin'] : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fas fa-<?php echo $current_popup ? 'save' : 'plus'; ?>"></i>
                                    <?php echo $current_popup ? 'Enregistrer les modifications' : 'Ajouter le popup'; ?>
                                </button>
                            </div>
                            
                            <?php if ($current_popup): ?>
                                <div class="form-group">
                                    <a href="admin_popups.php" class="btn btn-secondary btn-block">
                                        <i class="fas fa-times"></i> Annuler
                                    </a>
                                </div>
                            <?php endif; ?>
                        </form>
                    </section>

                    <!-- Liste des popups avec UNE SEULE BARRE DE DÉFILEMENT -->
                    <section class="list-section">
                        <div class="section-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
                            <h2 class="section-title" style="flex: 1; min-width: 200px;">
                                <i class="fas fa-list"></i> Liste des Popups
                            </h2>
                            <?php if ($current_popup): ?>
                                <a href="admin_popups.php" class="btn btn-primary btn-sm" style="white-space: nowrap;">
                                    <i class="fas fa-plus"></i> <span class="d-none d-sm-inline">Nouveau</span>
                                </a>
                            <?php endif; ?>
                        </div>
                        
                        <?php if (empty($popups)): ?>
                            <div class="no-popups">
                                <i class="fas fa-window-close"></i>
                                <h3>Aucun popup trouvé</h3>
                                <p>Ajoutez votre premier popup en utilisant le formulaire à gauche.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-container">
                                <table class="popups-table">
                                    <thead>
                                        <tr>
                                            <th style="min-width: 150px;">Titre</th>
                                            <th style="min-width: 100px;">Type</th>
                                            <th style="min-width: 100px;">Statut</th>
                                            <th style="min-width: 120px;">Dates</th>
                                            <th style="min-width: 80px;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($popups as $popup): 
                                            $date_creation = new DateTime($popup['date_creation']);
                                            $has_image = !empty($popup['image_url']);
                                            $is_expired = false;
                                            
                                            if (!empty($popup['date_fin']) && $popup['date_fin'] !== '0000-00-00') {
                                                $date_fin = new DateTime($popup['date_fin']);
                                                $now = new DateTime();
                                                $is_expired = ($date_fin < $now);
                                            }
                                        ?>
                                        <tr <?php echo $is_expired ? 'style="background-color: #fff5f5;"' : ''; ?>>
                                            <td>
                                                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                                    <?php if ($has_image): ?>
                                                        <i class="fas fa-image" style="color: #6610f2; flex-shrink: 0;"></i>
                                                    <?php endif; ?>
                                                    <div style="flex: 1; min-width: 100px;">
                                                        <div style="font-weight: 600; color: #333; word-break: break-word;">
                                                            <?php echo htmlspecialchars($popup['titre']); ?>
                                                        </div>
                                                        <div class="contenu-preview" title="<?php echo htmlspecialchars($popup['contenu']); ?>">
                                                            <?php echo htmlspecialchars(substr($popup['contenu'], 0, 50)); ?>
                                                            <?php echo strlen($popup['contenu']) > 50 ? '...' : ''; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="type-badge type-<?php echo $popup['type']; ?>">
                                                    <?php 
                                                    switch($popup['type']) {
                                                        case 'promotion': echo 'Promotion'; break;
                                                        case 'information': echo 'Information'; break;
                                                        case 'alerte': echo 'Alerte'; break;
                                                        default: echo htmlspecialchars($popup['type']);
                                                    }
                                                    ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="status-badge status-<?php echo $popup['statut']; ?>">
                                                    <?php echo $popup['statut'] === 'active' ? 'Active' : 'Inactive'; ?>
                                                </span>
                                                <?php if ($is_expired): ?>
                                                    <br>
                                                    <small style="color: #dc3545; font-size: 10px; font-weight: 600;">
                                                        <i class="fas fa-clock"></i> Expiré
                                                    </small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div style="font-size: 12px; color: #666;">
                                                    <div>Créé: <?php echo $date_creation->format('d/m/Y'); ?></div>
                                                    <?php if (!empty($popup['date_fin']) && $popup['date_fin'] !== '0000-00-00'): ?>
                                                        <div>Expire: <?php echo (new DateTime($popup['date_fin']))->format('d/m/Y'); ?></div>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="action-dropdown">
                                                    <button type="button" class="action-dropdown-toggle" title="Actions" aria-label="Actions">
                                                        <i class="fas fa-ellipsis-v"></i>
                                                    </button>
                                                    <div class="action-dropdown-menu">
                                                        <div class="action-dropdown-item edit" 
                                                             onclick="window.location.href='?edit=<?php echo $popup['id']; ?>'">
                                                            <i class="fas fa-edit"></i>
                                                            <span>Modifier</span>
                                                        </div>
                                                        <div class="action-dropdown-item delete" 
                                                             onclick="confirmDelete(<?php echo $popup['id']; ?>, '<?php echo htmlspecialchars(addslashes($popup['titre'])); ?>')">
                                                            <i class="fas fa-trash"></i>
                                                            <span>Supprimer</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>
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
                cancelButton: 'swal2-cancel'
            }
        };

        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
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
            
            // Gestion du menu hamburger
            const mobileMenuToggle = document.getElementById('mobileMenuToggle');
            const sidebar = document.getElementById('sidebar');
            
            if (mobileMenuToggle && sidebar) {
                mobileMenuToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('active');
                    this.innerHTML = sidebar.classList.contains('active') ? 
                        '<i class="fas fa-times"></i>' : 
                        '<i class="fas fa-bars"></i>';
                });
                
                // Fermer le menu en cliquant à l'extérieur
                document.addEventListener('click', function(event) {
                    if (!sidebar.contains(event.target) && !mobileMenuToggle.contains(event.target)) {
                        sidebar.classList.remove('active');
                        mobileMenuToggle.innerHTML = '<i class="fas fa-bars"></i>';
                    }
                });
            }
            
            // Gestion des menus déroulants sur mobile
            if (window.innerWidth <= 767) {
                document.addEventListener('click', function(e) {
                    const dropdownToggles = document.querySelectorAll('.action-dropdown-toggle');
                    dropdownToggles.forEach(toggle => {
                        const menu = toggle.nextElementSibling;
                        if (toggle.contains(e.target)) {
                            // Fermer tous les autres menus
                            document.querySelectorAll('.action-dropdown-menu.show').forEach(m => {
                                if (m !== menu) m.classList.remove('show');
                            });
                            menu.classList.toggle('show');
                        } else if (!menu.contains(e.target)) {
                            menu.classList.remove('show');
                        }
                    });
                });
            }
            
            // Fermer les menus déroulants lors du défilement
            window.addEventListener('scroll', function() {
                document.querySelectorAll('.action-dropdown-menu.show').forEach(menu => {
                    menu.classList.remove('show');
                });
            });
            
            // Validation des dates
            const dateDebut = document.getElementById('date_debut');
            const dateFin = document.getElementById('date_fin');
            
            if (dateDebut && dateFin) {
                dateDebut.addEventListener('change', function() {
                    if (this.value) {
                        dateFin.min = this.value;
                    }
                });
                
                dateFin.addEventListener('change', function() {
                    if (dateDebut.value && this.value < dateDebut.value) {
                        this.setCustomValidity('La date de fin doit être après la date de début');
                    } else {
                        this.setCustomValidity('');
                    }
                });
            }
            
            // Ajuster la hauteur du textarea automatiquement
            const textarea = document.getElementById('contenu');
            if (textarea) {
                textarea.addEventListener('input', function() {
                    this.style.height = 'auto';
                    this.style.height = (this.scrollHeight) + 'px';
                });
                
                // Initial adjustment
                setTimeout(() => {
                    textarea.style.height = 'auto';
                    textarea.style.height = (textarea.scrollHeight) + 'px';
                }, 100);
            }
            
            // Optimisation des images dans le sélecteur d'images
            const lazyImages = document.querySelectorAll('.image-preview img');
            if ('IntersectionObserver' in window) {
                const imageObserver = new IntersectionObserver((entries, observer) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            const img = entry.target;
                            img.src = img.dataset.src;
                            img.removeAttribute('data-src');
                            observer.unobserve(img);
                        }
                    });
                });

                lazyImages.forEach(img => {
                    if (img.hasAttribute('data-src')) {
                        imageObserver.observe(img);
                    }
                });
            }
        });

        // Fonction pour fermer tous les menus déroulants
        function closeAllDropdowns() {
            document.querySelectorAll('.action-dropdown-menu.show').forEach(menu => {
                menu.classList.remove('show');
            });
        }

        // Fonction pour confirmer la suppression
        function confirmDelete(id, titre) {
            closeAllDropdowns();
            Swal.fire({
                title: 'Supprimer le popup',
                html: `<p>Êtes-vous sûr de vouloir supprimer le popup <strong>"${titre}"</strong> ?</p>
                      <p style="color: #dc3545; font-size: 14px; margin-top: 10px;">
                          <i class="fas fa-exclamation-triangle"></i> Cette action est irréversible !
                      </p>`,
                icon: 'error',
                showCancelButton: true,
                confirmButtonText: 'Oui, supprimer',
                cancelButtonText: 'Annuler',
                reverseButtons: true,
                background: '#f5f7fa',
                color: '#333',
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
                        }
                    });
                    
                    // Redirection
                    window.location.href = `admin_popups.php?action=delete&id=${id}`;
                }
            });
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
                    Swal.fire({
                        title: 'Déconnexion en cours...',
                        text: 'Veuillez patienter',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    setTimeout(() => {
                        window.location.href = 'logout.php';
                    }, 1000);
                }
            });
        }

        // Validation du formulaire principal
        document.querySelector('form')?.addEventListener('submit', function(e) {
            const titre = document.getElementById('titre').value.trim();
            const contenu = document.getElementById('contenu').value.trim();
            const type = document.getElementById('type').value;
            const statut = document.getElementById('statut').value;
            
            if (!titre) {
                e.preventDefault();
                Swal.fire({
                    title: 'Erreur',
                    text: 'Le titre est obligatoire.',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    background: '#f5f7fa',
                    color: '#333',
                    ...SwalConfig
                });
                return false;
            }
            
            if (!contenu) {
                e.preventDefault();
                Swal.fire({
                    title: 'Erreur',
                    text: 'Le contenu est obligatoire.',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    background: '#f5f7fa',
                    color: '#333',
                    ...SwalConfig
                });
                return false;
            }
            
            if (!type) {
                e.preventDefault();
                Swal.fire({
                    title: 'Erreur',
                    text: 'Le type est obligatoire.',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    background: '#f5f7fa',
                    color: '#333',
                    ...SwalConfig
                });
                return false;
            }
            
            if (!statut) {
                e.preventDefault();
                Swal.fire({
                    title: 'Erreur',
                    text: 'Le statut est obligatoire.',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    background: '#f5f7fa',
                    color: '#333',
                    ...SwalConfig
                });
                return false;
            }
            
            // Validation des dates
            const dateDebut = document.getElementById('date_debut').value;
            const dateFin = document.getElementById('date_fin').value;
            
            if (dateDebut && dateFin && dateFin < dateDebut) {
                e.preventDefault();
                Swal.fire({
                    title: 'Erreur',
                    text: 'La date de fin ne peut pas être antérieure à la date de début.',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    background: '#f5f7fa',
                    color: '#333',
                    ...SwalConfig
                });
                return false;
            }
            
            // Si tout est OK, afficher un loader
            Swal.fire({
                title: 'Traitement en cours...',
                text: 'Veuillez patienter',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        });

        // Fermer les menus déroulants en cliquant à l'extérieur
        window.addEventListener('click', function(event) {
            if (!event.target.closest('.action-dropdown')) {
                closeAllDropdowns();
            }
        });

        // Fonctions pour le sélecteur d'images
        function openImageSelector() {
            document.getElementById('image-selector-modal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeImageSelector() {
            document.getElementById('image-selector-modal').classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        function selectImage(imageUrl) {
            document.getElementById('image_url').value = imageUrl;
            // Effacer l'upload si une image du serveur est sélectionnée
            clearUpload();
            closeImageSelector();

            // Afficher une notification de succès
            Swal.fire({
                title: 'Image sélectionnée',
                text: 'L\'image a été ajoutée au formulaire.',
                icon: 'success',
                timer: 2000,
                showConfirmButton: false,
                background: '#f5f7fa',
                color: '#333',
                ...SwalConfig
            });
        }

        // Fermer le modal en cliquant sur Échap
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeImageSelector();
            }
        });

        // Gestionnaire d'upload d'image
        function handleImageUpload(input) {
            const file = input.files[0];
            if (!file) return;

            // Vérifier le type de fichier
            const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                Swal.fire({
                    title: 'Type de fichier non supporté',
                    text: 'Veuillez sélectionner une image (JPG, PNG, GIF, WebP).',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    background: '#f5f7fa',
                    color: '#333',
                    ...SwalConfig
                });
                clearUpload();
                return;
            }

            // Vérifier la taille du fichier (5MB max)
            const maxSize = 5 * 1024 * 1024; // 5MB
            if (file.size > maxSize) {
                Swal.fire({
                    title: 'Fichier trop volumineux',
                    text: 'La taille maximale autorisée est de 5MB.',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    background: '#f5f7fa',
                    color: '#333',
                    ...SwalConfig
                });
                clearUpload();
                return;
            }

            // Afficher l'aperçu
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('preview-image').src = e.target.result;
                document.getElementById('file-name').textContent = file.name;
                document.getElementById('file-size').textContent = formatFileSize(file.size);
                document.getElementById('upload-preview').style.display = 'block';

                // Vider le champ URL si une image est uploadée
                document.getElementById('image_url').value = '';
            };
            reader.readAsDataURL(file);
        }

        function clearUpload() {
            document.getElementById('image_upload').value = '';
            document.getElementById('upload-preview').style.display = 'none';
            document.getElementById('preview-image').src = '';
        }

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        // Gestion du redimensionnement de la fenêtre
        let resizeTimer;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function() {
                // Réinitialiser les menus déroulants
                closeAllDropdowns();
                
                // Réinitialiser le menu hamburger si la fenêtre est grande
                if (window.innerWidth > 767) {
                    const sidebar = document.getElementById('sidebar');
                    const mobileMenuToggle = document.getElementById('mobileMenuToggle');
                    if (sidebar && mobileMenuToggle) {
                        sidebar.classList.remove('active');
                        mobileMenuToggle.innerHTML = '<i class="fas fa-bars"></i>';
                    }
                }
            }, 250);
        });
    </script>

    <!-- Modal de sélection d'image -->
    <div class="image-selector-modal-overlay" id="image-selector-modal">
        <div class="image-selector-modal">
            <div class="image-selector-modal-header">
                <div class="image-selector-modal-title">
                    <i class="fas fa-images"></i>
                    Sélectionner une image du serveur
                </div>
                <button class="image-selector-modal-close" onclick="closeImageSelector()" aria-label="Fermer">&times;</button>
            </div>

            <div class="image-selector-content">
                <?php if (empty($available_images)): ?>
                    <div class="no-images">
                        <i class="fas fa-folder-open"></i>
                        <h3>Aucune image trouvée</h3>
                        <p>Ajoutez des images dans le dossier assets/images/</p>
                    </div>
                <?php else: ?>
                    <div class="image-grid">
                        <?php foreach ($available_images as $image): ?>
                            <div class="image-item"
                                 onclick="selectImage('<?php echo htmlspecialchars($image['url']); ?>')"
                                 data-url="<?php echo htmlspecialchars($image['url']); ?>"
                                 role="button"
                                 tabindex="0"
                                 aria-label="Sélectionner <?php echo htmlspecialchars($image['name']); ?>">
                                <div class="image-preview">
                                    <img src="<?php echo htmlspecialchars($image['url']); ?>"
                                         alt="<?php echo htmlspecialchars($image['name']); ?>"
                                         loading="lazy"
                                         data-src="<?php echo htmlspecialchars($image['url']); ?>"
                                         onerror="this.src='assets/images/logo/app.png'">
                                </div>
                                <div class="image-info">
                                    <div class="image-name"><?php echo htmlspecialchars($image['name']); ?></div>
                                    <div class="image-size"><?php echo round($image['size'] / 1024, 1); ?> KB</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="image-selector-footer">
                <button type="button" class="btn btn-secondary" onclick="closeImageSelector()">
                    <i class="fas fa-times"></i> Annuler
                </button>
                <small style="color: #666; margin-left: auto;">
                    <?php echo count($available_images); ?> image(s) disponible(s)
                </small>
            </div>
        </div>
    </div>
</body>
</html>