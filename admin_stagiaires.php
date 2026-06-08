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
$stagiaire = null;
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Récupérer le nom d'utilisateur depuis la session
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Administrateur';

// Traitement de la suppression
if (isset($_GET['action']) && $_GET['action'] == 'delete' && $id > 0) {
    try {
        // Supprimer la photo si elle existe
        $stmt = $pdo->prepare("SELECT photo FROM stagiaires WHERE id = ?");
        $stmt->execute([$id]);
        $stagiaire = $stmt->fetch();
        
        if ($stagiaire && $stagiaire['photo'] && file_exists($stagiaire['photo'])) {
            unlink($stagiaire['photo']);
        }
        
        // Supprimer le stagiaire
        $stmt = $pdo->prepare("DELETE FROM stagiaires WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['success'] = "Stagiaire supprimé avec succès!";
        header('Location: admin_stagiaires.php');
        exit();
    } catch(PDOException $e) {
        $errors[] = "Erreur lors de la suppression: " . $e->getMessage();
    }
}

// Traitement du formulaire (ajout/modification)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération des données
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $ecole = trim($_POST['ecole'] ?? '');
    $statut = trim($_POST['statut'] ?? '');
    $date_debut = trim($_POST['date_debut'] ?? '');
    $date_fin = trim($_POST['date_fin'] ?? '');
    $performance = floatval($_POST['performance'] ?? 0);
    $specialite = trim($_POST['specialite'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Validation
    if (empty($nom)) $errors[] = "Le nom est obligatoire";
    if (empty($prenom)) $errors[] = "Le prénom est obligatoire";
    if (empty($ecole)) $errors[] = "L'école est obligatoire";
    if (empty($date_debut)) $errors[] = "La date de début est obligatoire";
    if ($performance < 0 || $performance > 5) $errors[] = "La performance doit être entre 0 et 5";
    
    if (empty($errors)) {
        try {
            // Gestion de l'upload de la photo
            $photo = null;
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = 'assets/images/Stagiaire/';
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                
                $extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (in_array(strtolower($extension), $allowedExtensions)) {
                    $filename = uniqid() . '.' . $extension;
                    $destination = $uploadDir . $filename;
                    
                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $destination)) {
                        $photo = $destination;
                        
                        // Supprimer l'ancienne photo si modification
                        if ($id > 0) {
                            $stmt = $pdo->prepare("SELECT photo FROM stagiaires WHERE id = ?");
                            $stmt->execute([$id]);
                            $oldPhoto = $stmt->fetchColumn();
                            if ($oldPhoto && file_exists($oldPhoto)) {
                                unlink($oldPhoto);
                            }
                        }
                    }
                }
            }
            
            // Créer le nom complet
            $nom_complet = $nom . ' ' . $prenom;
            
            if ($id > 0) {
                // Modification
                if ($photo) {
                    $stmt = $pdo->prepare("UPDATE stagiaires SET 
                        nom_complet = ?, nom = ?, prenom = ?, photo = ?, ecole = ?, 
                        statut = ?, date_debut = ?, date_fin = ?, performance = ?, 
                        specialite = ?, description = ?, is_active = ?, updated_at = NOW() 
                        WHERE id = ?");
                    $stmt->execute([
                        $nom_complet, $nom, $prenom, $photo, $ecole, $statut, 
                        $date_debut, $date_fin, $performance, $specialite, 
                        $description, $is_active, $id
                    ]);
                } else {
                    $stmt = $pdo->prepare("UPDATE stagiaires SET 
                        nom_complet = ?, nom = ?, prenom = ?, ecole = ?, 
                        statut = ?, date_debut = ?, date_fin = ?, performance = ?, 
                        specialite = ?, description = ?, is_active = ?, updated_at = NOW() 
                        WHERE id = ?");
                    $stmt->execute([
                        $nom_complet, $nom, $prenom, $ecole, $statut, 
                        $date_debut, $date_fin, $performance, $specialite, 
                        $description, $is_active, $id
                    ]);
                }
                
                $success = "Stagiaire modifié avec succès!";
            } else {
                // Ajout
                if (!$photo) {
                    // Photo par défaut
                    $photo = 'assets/images/Stagiaire/default.jpg';
                    if (!file_exists($photo)) {
                        // Créer une image par défaut
                        $defaultDir = 'assets/images/Stagiaire/';
                        if (!file_exists($defaultDir)) {
                            mkdir($defaultDir, 0777, true);
                        }
                    }
                }
                
                $stmt = $pdo->prepare("INSERT INTO stagiaires 
                    (nom_complet, nom, prenom, photo, ecole, statut, date_debut, 
                    date_fin, performance, specialite, description, is_active, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
                
                $stmt->execute([
                    $nom_complet, $nom, $prenom, $photo, $ecole, $statut, 
                    $date_debut, $date_fin, $performance, $specialite, 
                    $description, $is_active
                ]);
                
                $success = "Stagiaire ajouté avec succès!";
                // Réinitialiser les champs après ajout
                $_POST = [];
            }
            
        } catch(PDOException $e) {
            $errors[] = "Erreur lors de l'enregistrement: " . $e->getMessage();
        }
    }
}

// Récupérer le stagiaire pour modification
if ($id > 0 && !isset($_GET['action'])) {
    $stmt = $pdo->prepare("SELECT * FROM stagiaires WHERE id = ?");
    $stmt->execute([$id]);
    $stagiaire = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Configuration de la pagination
$items_par_page = 10; // Nombre d'éléments par page
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1; // Page actuelle
$offset = ($page - 1) * $items_par_page;

// Récupérer le nombre total de stagiaires
$stmt = $pdo->query("SELECT COUNT(*) as count FROM stagiaires");
$total_items = $stmt->fetch()['count'];
$total_pages = ceil($total_items / $items_par_page);

// Récupérer les stagiaires avec pagination
$stmt = $pdo->prepare("SELECT * FROM stagiaires ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $items_par_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$stagiaires = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les statistiques pour le header
$stagiaires_count = $total_items;

// Message de succès de la session
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Stagiaires - Ghostroar</title>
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

        /* Sidebar (identique à admin.php) */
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
            min-width: 0;
        }

        /* Header (identique à admin.php) */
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
            flex-wrap: wrap;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-left h1 {
            color: var(--primary-color);
            font-size: 24px;
            white-space: nowrap;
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
            flex-shrink: 0;
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: bold;
            color: #333;
            white-space: nowrap;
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
            white-space: nowrap;
        }

        .logout-btn:hover {
            background-color: var(--primary-dark);
        }

        /* Mobile menu toggle */
        .mobile-menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 24px;
            color: var(--primary-color);
            cursor: pointer;
            padding: 5px;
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

        /* Contenu de la gestion des stagiaires */
        .dashboard-content {
            padding: 30px;
        }

        /* Section principale avec deux colonnes */
        .main-section {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
            margin-top: 20px;
        }

        /* Section du formulaire */
        .form-section {
            background-color: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: var(--shadow);
            height: fit-content;
            position: sticky;
            top: 100px;
        }

        .form-section h2 {
            color: var(--primary-color);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--primary-transparent);
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5rem;
        }

        .form-section h2 i {
            color: var(--primary-color);
        }

        /* Section de la liste */
        .list-section {
            background-color: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .list-section h2 {
            color: var(--primary-color);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--primary-transparent);
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5rem;
        }

        .list-section h2 i {
            color: var(--primary-color);
        }

        /* Formulaire */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
        }

        .form-group input[type="text"],
        .form-group input[type="number"],
        .form-group input[type="date"],
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color var(--transition-speed);
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px var(--primary-transparent);
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        /* Champ photo */
        .photo-upload {
            border: 2px dashed #ddd;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all var(--transition-speed);
        }

        .photo-upload:hover {
            border-color: var(--primary-color);
            background-color: var(--primary-transparent);
        }

        .photo-upload i {
            font-size: 40px;
            color: var(--primary-color);
            margin-bottom: 10px;
        }

        .photo-upload p {
            color: #666;
            margin-bottom: 10px;
        }

        .photo-upload input[type="file"] {
            display: none;
        }

        .photo-preview {
            margin-top: 15px;
            display: none;
        }

        .photo-preview img {
            max-width: 100%;
            max-height: 200px;
            border-radius: 8px;
            border: 2px solid #ddd;
            object-fit: cover;
        }

        /* Switch actif/inactif */
        .switch-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked + .slider {
            background-color: var(--primary-color);
        }

        input:checked + .slider:before {
            transform: translateX(26px);
        }

        /* Boutons du formulaire */
        .form-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 30px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition-speed);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            flex: 1;
            min-width: 140px;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        .btn-secondary {
            background-color: #f8f9fa;
            color: #333;
            border: 1px solid #ddd;
        }

        .btn-secondary:hover {
            background-color: #e9ecef;
        }

        .btn-danger {
            background-color: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background-color: #c82333;
        }

        /* Tableau des stagiaires */
        .table-container {
            overflow-x: auto;
            border-radius: 10px;
            border: 1px solid #eee;
            -webkit-overflow-scrolling: touch;
        }

        .stagiaires-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        .stagiaires-table th {
            background-color: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #555;
            border-bottom: 2px solid #eee;
            white-space: nowrap;
        }

        .stagiaires-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }

        .stagiaires-table tr:hover {
            background-color: #f8f9fa;
        }

        /* Photo dans le tableau */
        .stagiaire-photo {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-transparent);
        }

        /* Nom complet */
        .stagiaire-name {
            font-weight: 600;
            color: #333;
            word-break: break-word;
        }

        .stagiaire-details {
            font-size: 12px;
            color: #666;
            word-break: break-word;
        }

        /* Statut */
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }

        .status-en-cours {
            background-color: rgba(14, 166, 3, 0.1);
            color: var(--primary-color);
        }

        .status-termine {
            background-color: rgba(108, 117, 125, 0.1);
            color: #6c757d;
        }

        .status-abandon {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }

        /* Performance */
        .performance {
            display: flex;
            align-items: center;
            gap: 5px;
            flex-wrap: wrap;
        }

        .stars {
            color: #ffc107;
            display: flex;
            flex-wrap: wrap;
        }

        .performance-value {
            font-weight: 600;
            color: #333;
        }

        /* Actions */
        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .action-btn {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all var(--transition-speed);
            border: none;
            color: white;
            font-size: 14px;
            flex-shrink: 0;
        }

        .edit-btn {
            background-color: var(--primary-color);
        }

        .edit-btn:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
        }

        .delete-btn {
            background-color: #dc3545;
        }

        .delete-btn:hover {
            background-color: #c82333;
            transform: translateY(-2px);
        }

        /* Message d'erreur/succès */
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .alert-error {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
            border-left: 4px solid #dc3545;
        }

        .alert-success {
            background-color: rgba(14, 166, 3, 0.1);
            color: var(--primary-color);
            border-left: 4px solid var(--primary-color);
        }

        /* Filtres et recherche */
        .filters {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .search-box {
            flex: 1;
            min-width: 250px;
            position: relative;
        }

        .search-box input {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
        }

        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
        }

        .filter-select {
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background-color: white;
            font-size: 14px;
            min-width: 150px;
        }

        /* Pagination */
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .pagination-info {
            font-size: 14px;
            color: #666;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .pagination {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .page-item {
            padding: 8px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
            transition: all var(--transition-speed);
            flex-shrink: 0;
            text-decoration: none;
            color: #333;
            display: inline-block;
            background-color: white;
            font-size: 14px;
        }

        .page-item:hover {
            background-color: #f8f9fa;
            text-decoration: none;
        }

        .page-item.active {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .page-item.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .page-item.disabled:hover {
            background-color: white;
        }

        /* Sélecteur d'éléments par page */
        .items-per-page {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .items-per-page select {
            padding: 8px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background-color: white;
            font-size: 14px;
        }

        /* Info statistiques */
        .stats-info {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .stat-badge {
            background-color: var(--primary-transparent);
            color: var(--primary-color);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
        }

        /* Aucun résultat */
        .no-results {
            text-align: center;
            padding: 50px 20px;
            color: #666;
        }

        .no-results i {
            font-size: 50px;
            color: #ddd;
            margin-bottom: 20px;
        }

        /* Animation pour les cartes */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-section, .list-section {
            animation: fadeInUp 0.5s ease forwards;
        }

        /* Overlay pour mobile */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }

        /* RESPONSIVE DESIGN */
        
        /* Tablettes (768px - 1024px) */
        @media (max-width: 1024px) {
            .main-section {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .form-section {
                position: static;
            }
            
            .header-left h1 {
                font-size: 20px;
            }
            
            .dashboard-content {
                padding: 20px;
            }
        }
        
        /* Tablettes en mode portrait (768px et moins) */
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
                transform: translateX(-100%);
                transition: transform var(--transition-speed);
            }
            
            .sidebar.mobile-open {
                transform: translateX(0);
            }
            
            .sidebar-header h2 span,
            .sidebar-menu a span {
                display: none;
            }
            
            .sidebar-header {
                padding: 20px 10px;
            }
            
            .sidebar-header h2 {
                font-size: 20px;
            }
            
            .sidebar-menu a {
                justify-content: center;
                padding: 15px;
            }
            
            .sidebar-menu i {
                margin-right: 0;
                font-size: 20px;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .mobile-menu-toggle {
                display: block;
            }
            
            .sidebar-overlay {
                display: block;
                opacity: 0;
                visibility: hidden;
                transition: all var(--transition-speed);
            }
            
            .sidebar.mobile-open + .sidebar-overlay {
                opacity: 1;
                visibility: visible;
            }
            
            .header {
                padding: 0 15px;
                height: auto;
                min-height: var(--header-height);
                gap: 10px;
            }
            
            .header-left,
            .header-right {
                width: 100%;
                justify-content: space-between;
            }
            
            .header-left {
                order: 1;
            }
            
            .header-right {
                order: 2;
            }
            
            .user-info {
                display: none;
            }
            
            .dashboard-content {
                padding: 15px;
            }
            
            .form-section,
            .list-section {
                padding: 20px;
            }
            
            .form-section h2,
            .list-section h2 {
                font-size: 1.3rem;
            }
            
            .form-row {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .filters {
                flex-direction: column;
            }
            
            .search-box,
            .filter-select {
                min-width: 100%;
                width: 100%;
            }
            
            .btn {
                min-width: 100%;
            }
            
            .form-buttons {
                flex-direction: column;
            }
            
            .table-container {
                margin: 0 -20px;
                width: calc(100% + 40px);
                border-radius: 0;
                border-left: none;
                border-right: none;
            }
            
            .pagination-container {
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }
            
            .pagination-info {
                justify-content: center;
                order: 2;
            }
            
            .items-per-page {
                justify-content: center;
                order: 3;
            }
            
            .pagination {
                justify-content: center;
                order: 1;
            }
        }
        
        /* Téléphones (480px et moins) */
        @media (max-width: 480px) {
            .header-left h1 {
                font-size: 18px;
            }
            
            .header {
                padding: 10px 15px;
            }
            
            .user-avatar {
                width: 35px;
                height: 35px;
                font-size: 16px;
            }
            
            .logout-btn {
                padding: 6px 15px;
                font-size: 14px;
            }
            
            .dashboard-content {
                padding: 10px;
            }
            
            .form-section,
            .list-section {
                padding: 15px;
                border-radius: 10px;
            }
            
            .form-section h2,
            .list-section h2 {
                font-size: 1.2rem;
                margin-bottom: 20px;
            }
            
            .form-group {
                margin-bottom: 15px;
            }
            
            .form-group input[type="text"],
            .form-group input[type="number"],
            .form-group input[type="date"],
            .form-group select,
            .form-group textarea {
                padding: 10px 12px;
                font-size: 13px;
            }
            
            .photo-upload {
                padding: 15px;
            }
            
            .photo-upload i {
                font-size: 30px;
            }
            
            .stagiaires-table th,
            .stagiaires-table td {
                padding: 10px;
                font-size: 13px;
            }
            
            .stagiaire-photo {
                width: 40px;
                height: 40px;
            }
            
            .status-badge {
                padding: 4px 8px;
                font-size: 11px;
            }
            
            .actions {
                gap: 5px;
            }
            
            .action-btn {
                width: 32px;
                height: 32px;
                font-size: 12px;
            }
            
            .alert {
                padding: 12px;
                font-size: 14px;
            }
            
            .stats-info {
                justify-content: center;
            }
            
            .stat-badge {
                font-size: 12px;
                padding: 4px 12px;
            }
            
            .page-item {
                padding: 6px 10px;
                font-size: 12px;
            }
            
            .pagination-info {
                font-size: 12px;
            }
        }
        
        /* Très petits écrans (360px et moins) */
        @media (max-width: 360px) {
            .header-left h1 {
                font-size: 16px;
            }
            
            .logout-btn span {
                display: none;
            }
            
            .logout-btn i {
                margin: 0;
            }
            
            .form-section h2,
            .list-section h2 {
                font-size: 1.1rem;
            }
            
            .btn {
                padding: 10px 20px;
                font-size: 14px;
            }
            
            .performance {
                flex-direction: column;
                align-items: flex-start;
                gap: 2px;
            }
            
            .pagination {
                justify-content: center;
            }
            
            .page-item {
                padding: 5px 8px;
                font-size: 11px;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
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
                    <li><a href="admin_popups.php"><i class="fas fa-window-maximize"></i> <span>Popups</span></a></li>
                    <li><a href="admin_articles.php"><i class="fas fa-newspaper"></i> <span>Tous les articles</span></a></li>
                    <li><a href="admin_stagiaires.php" class="active"><i class="fas fa-user-graduate"></i> <span>Stagiaires</span></a></li>
                    <li><a href="admin_ecrire_article.php"><i class="fas fa-pen"></i> <span>Écrire un article</span></a></li>
                    <li><a href="admin_pages.php"><i class="fas fa-file-alt"></i> <span>Gérer les pages</span></a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Overlay pour mobile -->
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <!-- Contenu principal -->
        <main class="main-content">
            <!-- Header -->
            <header class="header">
                <div class="header-left">
                    <button class="mobile-menu-toggle" id="mobileMenuToggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1>Gestion des Stagiaires</h1>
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
                        
                        <div class="dropdown-menu">
                            <a href="admin_profile.php"><i class="fas fa-user"></i> Mon profil</a>
                            <a href="admin_settings.php"><i class="fas fa-cog"></i> Paramètres</a>
                            <a href="#" onclick="confirmLogout()"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
                        </div>
                    </div>
                    
                    <button class="logout-btn" onclick="confirmLogout()">
                        <i class="fas fa-sign-out-alt"></i> <span>Déconnexion</span>
                    </button>
                </div>
            </header>

            <!-- Contenu du dashboard -->
            <div class="dashboard-content">
                <!-- Messages d'erreur/succès -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <div>
                            <?php foreach ($errors as $error): ?>
                                <p><?php echo htmlspecialchars($error); ?></p>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <div>
                            <p><?php echo htmlspecialchars($success); ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Statistiques -->
                <div class="stats-info">
                    <div class="stat-badge">
                        <i class="fas fa-user-graduate"></i>
                        <?php echo $stagiaires_count; ?> stagiaire(s)
                    </div>
                </div>

                <!-- Section principale avec formulaire et liste -->
                <div class="main-section">
                    <!-- Formulaire -->
                    <div class="form-section">
                        <h2>
                            <i class="fas fa-<?php echo $id > 0 ? 'edit' : 'plus'; ?>"></i>
                            <?php echo $id > 0 ? 'Modifier le stagiaire' : 'Ajouter un stagiaire'; ?>
                        </h2>
                        
                        <form method="POST" enctype="multipart/form-data" id="stagiaireForm">
                            <input type="hidden" name="id" value="<?php echo $id; ?>">
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="nom"><i class="fas fa-user"></i> Nom *</label>
                                    <input type="text" id="nom" name="nom" 
                                           value="<?php echo htmlspecialchars($stagiaire['nom'] ?? ($_POST['nom'] ?? '')); ?>" 
                                           required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="prenom"><i class="fas fa-user"></i> Prénom *</label>
                                    <input type="text" id="prenom" name="prenom" 
                                           value="<?php echo htmlspecialchars($stagiaire['prenom'] ?? ($_POST['prenom'] ?? '')); ?>" 
                                           required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="ecole"><i class="fas fa-school"></i> École *</label>
                                <input type="text" id="ecole" name="ecole" 
                                       value="<?php echo htmlspecialchars($stagiaire['ecole'] ?? ($_POST['ecole'] ?? '')); ?>" 
                                       required>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="statut"><i class="fas fa-tag"></i> Statut</label>
                                    <select id="statut" name="statut">
                                        <option value="en cours" <?php echo (isset($stagiaire['statut']) && $stagiaire['statut'] == 'en cours') || (isset($_POST['statut']) && $_POST['statut'] == 'en cours') ? 'selected' : ''; ?>>En cours</option>
                                        <option value="termine" <?php echo (isset($stagiaire['statut']) && $stagiaire['statut'] == 'termine') || (isset($_POST['statut']) && $_POST['statut'] == 'termine') ? 'selected' : ''; ?>>Terminé</option>
                                        <option value="abandon" <?php echo (isset($stagiaire['statut']) && $stagiaire['statut'] == 'abandon') || (isset($_POST['statut']) && $_POST['statut'] == 'abandon') ? 'selected' : ''; ?>>Abandon</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="specialite"><i class="fas fa-graduation-cap"></i> Spécialité</label>
                                    <input type="text" id="specialite" name="specialite" 
                                           value="<?php echo htmlspecialchars($stagiaire['specialite'] ?? ($_POST['specialite'] ?? '')); ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="date_debut"><i class="fas fa-calendar-alt"></i> Date début *</label>
                                    <input type="date" id="date_debut" name="date_debut" 
                                           value="<?php echo htmlspecialchars($stagiaire['date_debut'] ?? ($_POST['date_debut'] ?? '')); ?>" 
                                           required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="date_fin"><i class="fas fa-calendar-alt"></i> Date fin</label>
                                    <input type="date" id="date_fin" name="date_fin" 
                                           value="<?php echo htmlspecialchars($stagiaire['date_fin'] ?? ($_POST['date_fin'] ?? '')); ?>">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="performance"><i class="fas fa-star"></i> Performance (0-5)</label>
                                <input type="number" id="performance" name="performance" min="0" max="5" step="0.5"
                                       value="<?php echo htmlspecialchars($stagiaire['performance'] ?? ($_POST['performance'] ?? 0)); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="photo"><i class="fas fa-camera"></i> Photo</label>
                                <div class="photo-upload" onclick="document.getElementById('photo').click()">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <p>Cliquez pour télécharger une photo</p>
                                    <p class="file-info">JPG, PNG, GIF - Max 2MB</p>
                                    <input type="file" id="photo" name="photo" accept="image/*" onchange="previewPhoto(event)">
                                </div>
                                <div class="photo-preview" id="photoPreview">
                                    <?php if (isset($stagiaire['photo']) && !empty($stagiaire['photo'])): ?>
                                        <img src="<?php echo htmlspecialchars($stagiaire['photo']); ?>" alt="Photo actuelle">
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="description"><i class="fas fa-file-alt"></i> Description</label>
                                <textarea id="description" name="description"><?php echo htmlspecialchars($stagiaire['description'] ?? ($_POST['description'] ?? '')); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <div class="switch-container">
                                    <label for="is_active"><i class="fas fa-toggle-on"></i> Actif</label>
                                    <label class="switch">
                                        <input type="checkbox" id="is_active" name="is_active" 
                                               <?php echo (isset($stagiaire['is_active']) && $stagiaire['is_active'] == 1) || (isset($_POST['is_active']) && $_POST['is_active'] == 1) ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="form-buttons">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-<?php echo $id > 0 ? 'save' : 'plus'; ?>"></i>
                                    <?php echo $id > 0 ? 'Mettre à jour' : 'Ajouter le stagiaire'; ?>
                                </button>
                                
                                <?php if ($id > 0): ?>
                                    <button type="button" class="btn btn-secondary" onclick="resetForm()">
                                        <i class="fas fa-times"></i> Annuler
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Liste des stagiaires -->
                    <div class="list-section">
                        <h2>
                            <i class="fas fa-list"></i>
                            Liste des stagiaires (<?php echo $stagiaires_count; ?>)
                        </h2>
                        
                        <!-- Filtres et recherche -->
                        <div class="filters">
                            <div class="search-box">
                                <i class="fas fa-search"></i>
                                <input type="text" id="searchInput" placeholder="Rechercher un stagiaire...">
                            </div>
                            
                            <select class="filter-select" id="filterStatus">
                                <option value="">Tous les statuts</option>
                                <option value="en cours" <?php echo isset($_GET['status']) && $_GET['status'] == 'en cours' ? 'selected' : ''; ?>>En cours</option>
                                <option value="termine" <?php echo isset($_GET['status']) && $_GET['status'] == 'termine' ? 'selected' : ''; ?>>Terminé</option>
                                <option value="abandon" <?php echo isset($_GET['status']) && $_GET['status'] == 'abandon' ? 'selected' : ''; ?>>Abandon</option>
                            </select>
                            
                            <select class="filter-select" id="filterSpecialite">
                                <option value="">Toutes spécialités</option>
                                <?php 
                                // Récupérer toutes les spécialités distinctes pour le filtre
                                $stmt = $pdo->query("SELECT DISTINCT specialite FROM stagiaires WHERE specialite IS NOT NULL AND specialite != '' ORDER BY specialite");
                                $allSpecialites = $stmt->fetchAll(PDO::FETCH_COLUMN);
                                foreach ($allSpecialites as $spec): 
                                    if (!empty($spec)):
                                ?>
                                    <option value="<?php echo htmlspecialchars($spec ?? ''); ?>" <?php echo isset($_GET['specialite']) && $_GET['specialite'] == $spec ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($spec ?? ''); ?>
                                    </option>
                                <?php 
                                    endif;
                                endforeach; 
                                ?>
                            </select>
                        </div>
                        
                        <!-- Tableau -->
                        <div class="table-container">
                            <table class="stagiaires-table" id="stagiairesTable">
                                <thead>
                                    <tr>
                                        <th>Photo</th>
                                        <th>Nom</th>
                                        <th>École</th>
                                        <th>Statut</th>
                                        <th>Performance</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($stagiaires)): ?>
                                        <?php foreach ($stagiaires as $s): ?>
                                            <tr data-status="<?php echo htmlspecialchars($s['statut'] ?? ''); ?>" 
                                                data-specialite="<?php echo htmlspecialchars($s['specialite'] ?? ''); ?>">
                                                <td>
                                                    <?php if (!empty($s['photo'])): ?>
                                                        <img src="<?php echo htmlspecialchars($s['photo'] ?? ''); ?>" 
                                                             alt="<?php echo htmlspecialchars($s['nom_complet'] ?? ''); ?>" 
                                                             class="stagiaire-photo">
                                                    <?php else: ?>
                                                        <div class="stagiaire-photo" style="background-color: var(--primary-transparent); display: flex; align-items: center; justify-content: center;">
                                                            <i class="fas fa-user" style="color: var(--primary-color);"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="stagiaire-name">
                                                        <?php echo htmlspecialchars($s['nom_complet'] ?? ''); ?>
                                                    </div>
                                                    <div class="stagiaire-details">
                                                        <?php echo htmlspecialchars($s['specialite'] ?? ''); ?>
                                                        <br>
                                                        <?php echo !empty($s['date_debut']) ? date('d/m/Y', strtotime($s['date_debut'])) : ''; ?> - 
                                                        <?php echo !empty($s['date_fin']) ? date('d/m/Y', strtotime($s['date_fin'])) : 'En cours'; ?>
                                                    </div>
                                                </td>
                                                <td><?php echo htmlspecialchars($s['ecole'] ?? ''); ?></td>
                                                <td>
                                                    <span class="status-badge status-<?php echo !empty($s['statut']) ? str_replace(' ', '-', $s['statut']) : ''; ?>">
                                                        <?php echo !empty($s['statut']) ? ucfirst($s['statut']) : ''; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="performance">
                                                        <div class="stars">
                                                            <?php 
                                                            $performance = $s['performance'] ?? 0;
                                                            for ($i = 1; $i <= 5; $i++): 
                                                            ?>
                                                                <i class="fas fa-star<?php echo $i <= $performance ? '' : '-o'; ?>"></i>
                                                            <?php endfor; ?>
                                                        </div>
                                                        <span class="performance-value"><?php echo number_format($performance, 1); ?>/5</span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="actions">
                                                        <a href="admin_stagiaires.php?id=<?php echo $s['id']; ?><?php echo $page > 1 ? '&page=' . $page : ''; ?>" 
                                                           class="action-btn edit-btn" title="Modifier">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <button onclick="confirmDelete(<?php echo $s['id']; ?>)" 
                                                                class="action-btn delete-btn" title="Supprimer">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6">
                                                <div class="no-results">
                                                    <i class="fas fa-user-graduate"></i>
                                                    <h3>Aucun stagiaire trouvé</h3>
                                                    <p>Commencez par ajouter votre premier stagiaire</p>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                        <div class="pagination-container">
                            <div class="pagination-info">
                                <span>Affichage de <strong><?php echo min($items_par_page, count($stagiaires)); ?></strong> stagiaires sur <strong><?php echo $total_items; ?></strong></span>
                                <span>Page <strong><?php echo $page; ?></strong> sur <strong><?php echo $total_pages; ?></strong></span>
                            </div>
                            
                            <div class="pagination">
                                <!-- Premier -->
                                <?php if ($page > 1): ?>
                                    <a href="admin_stagiaires.php?page=1<?php echo isset($_GET['status']) ? '&status=' . urlencode($_GET['status']) : ''; ?><?php echo isset($_GET['specialite']) ? '&specialite=' . urlencode($_GET['specialite']) : ''; ?>" class="page-item">
                                        <i class="fas fa-angle-double-left"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="page-item disabled">
                                        <i class="fas fa-angle-double-left"></i>
                                    </span>
                                <?php endif; ?>
                                
                                <!-- Précédent -->
                                <?php if ($page > 1): ?>
                                    <a href="admin_stagiaires.php?page=<?php echo $page - 1; ?><?php echo isset($_GET['status']) ? '&status=' . urlencode($_GET['status']) : ''; ?><?php echo isset($_GET['specialite']) ? '&specialite=' . urlencode($_GET['specialite']) : ''; ?>" class="page-item">
                                        <i class="fas fa-angle-left"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="page-item disabled">
                                        <i class="fas fa-angle-left"></i>
                                    </span>
                                <?php endif; ?>
                                
                                <!-- Pages -->
                                <?php 
                                // Afficher jusqu'à 5 pages autour de la page actuelle
                                $start_page = max(1, $page - 2);
                                $end_page = min($total_pages, $page + 2);
                                
                                // Ajuster si on est proche du début
                                if ($start_page == 1 && $end_page < 5 && $total_pages > 5) {
                                    $end_page = min(5, $total_pages);
                                }
                                
                                // Ajuster si on est proche de la fin
                                if ($end_page == $total_pages && $start_page > $total_pages - 4 && $total_pages > 5) {
                                    $start_page = max(1, $total_pages - 4);
                                }
                                
                                for ($i = $start_page; $i <= $end_page; $i++): 
                                ?>
                                    <a href="admin_stagiaires.php?page=<?php echo $i; ?><?php echo isset($_GET['status']) ? '&status=' . urlencode($_GET['status']) : ''; ?><?php echo isset($_GET['specialite']) ? '&specialite=' . urlencode($_GET['specialite']) : ''; ?>" 
                                       class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                                
                                <!-- Suivant -->
                                <?php if ($page < $total_pages): ?>
                                    <a href="admin_stagiaires.php?page=<?php echo $page + 1; ?><?php echo isset($_GET['status']) ? '&status=' . urlencode($_GET['status']) : ''; ?><?php echo isset($_GET['specialite']) ? '&specialite=' . urlencode($_GET['specialite']) : ''; ?>" class="page-item">
                                        <i class="fas fa-angle-right"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="page-item disabled">
                                        <i class="fas fa-angle-right"></i>
                                    </span>
                                <?php endif; ?>
                                
                                <!-- Dernier -->
                                <?php if ($page < $total_pages): ?>
                                    <a href="admin_stagiaires.php?page=<?php echo $total_pages; ?><?php echo isset($_GET['status']) ? '&status=' . urlencode($_GET['status']) : ''; ?><?php echo isset($_GET['specialite']) ? '&specialite=' . urlencode($_GET['specialite']) : ''; ?>" class="page-item">
                                        <i class="fas fa-angle-double-right"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="page-item disabled">
                                        <i class="fas fa-angle-double-right"></i>
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Sélecteur d'éléments par page -->
                            <div class="items-per-page">
                                <label for="itemsPerPage">Afficher :</label>
                                <select id="itemsPerPage" onchange="changeItemsPerPage(this.value)">
                                    <option value="5" <?php echo $items_par_page == 5 ? 'selected' : ''; ?>>5</option>
                                    <option value="10" <?php echo $items_par_page == 10 ? 'selected' : ''; ?>>10</option>
                                    <option value="20" <?php echo $items_par_page == 20 ? 'selected' : ''; ?>>20</option>
                                    <option value="50" <?php echo $items_par_page == 50 ? 'selected' : ''; ?>>50</option>
                                </select>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Configuration SweetAlert
        const SwalConfig = {
            confirmButtonColor: '#0ea603',
            cancelButtonColor: '#6c757d',
            buttonsStyling: true,
            customClass: {
                confirmButton: 'swal2-confirm',
                cancelButton: 'swal2-cancel'
            }
        };

        // Gestion du menu mobile
        const mobileMenuToggle = document.getElementById('mobileMenuToggle');
        const sidebar = document.querySelector('.sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        
        if (mobileMenuToggle) {
            mobileMenuToggle.addEventListener('click', () => {
                sidebar.classList.toggle('mobile-open');
            });
        }
        
        if (sidebarOverlay) {
            sidebarOverlay.addEventListener('click', () => {
                sidebar.classList.remove('mobile-open');
            });
        }
        
        // Fermer le sidebar lors du clic sur un lien
        document.querySelectorAll('.sidebar-menu a').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    sidebar.classList.remove('mobile-open');
                }
            });
        });

        // Prévisualisation de la photo
        function previewPhoto(event) {
            const input = event.target;
            const preview = document.getElementById('photoPreview');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" alt="Prévisualisation">`;
                    preview.style.display = 'block';
                };
                
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Réinitialiser le formulaire
        function resetForm() {
            window.location.href = 'admin_stagiaires.php<?php echo $page > 1 ? "?page=" . $page : ""; ?>';
        }

        // Confirmation de suppression
        function confirmDelete(id) {
            Swal.fire({
                title: 'Confirmer la suppression',
                text: 'Êtes-vous sûr de vouloir supprimer ce stagiaire ? Cette action est irréversible.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Oui, supprimer',
                cancelButtonText: 'Annuler',
                reverseButtons: true,
                background: '#f5f7fa',
                color: '#333',
                ...SwalConfig
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `admin_stagiaires.php?action=delete&id=${id}<?php echo $page > 1 ? "&page=" . $page : ""; ?>`;
                }
            });
        }

        // Changer le nombre d'éléments par page
        function changeItemsPerPage(value) {
            const url = new URL(window.location.href);
            url.searchParams.set('items', value);
            url.searchParams.set('page', 1); // Retour à la première page
            window.location.href = url.toString();
        }

        // Filtrage et recherche
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const filterStatus = document.getElementById('filterStatus');
            const filterSpecialite = document.getElementById('filterSpecialite');
            const tableRows = document.querySelectorAll('#stagiairesTable tbody tr');
            
            function filterTable() {
                const searchTerm = searchInput.value.toLowerCase();
                const statusFilter = filterStatus.value;
                const specialiteFilter = filterSpecialite.value;
                
                tableRows.forEach(row => {
                    const name = row.querySelector('.stagiaire-name').textContent.toLowerCase();
                    const details = row.querySelector('.stagiaire-details').textContent.toLowerCase();
                    const status = row.getAttribute('data-status') || '';
                    const specialite = row.getAttribute('data-specialite') || '';
                    
                    const matchesSearch = name.includes(searchTerm) || details.includes(searchTerm);
                    const matchesStatus = !statusFilter || status === statusFilter;
                    const matchesSpecialite = !specialiteFilter || specialite === specialiteFilter;
                    
                    if (matchesSearch && matchesStatus && matchesSpecialite) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }
            
            searchInput.addEventListener('input', filterTable);
            filterStatus.addEventListener('change', filterTable);
            filterSpecialite.addEventListener('change', filterTable);
        });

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

        // Validation du formulaire
        document.getElementById('stagiaireForm').addEventListener('submit', function(e) {
            const nom = document.getElementById('nom').value.trim();
            const prenom = document.getElementById('prenom').value.trim();
            const ecole = document.getElementById('ecole').value.trim();
            const dateDebut = document.getElementById('date_debut').value;
            const performance = parseFloat(document.getElementById('performance').value);
            
            let errors = [];
            
            if (!nom) errors.push('Le nom est obligatoire');
            if (!prenom) errors.push('Le prénom est obligatoire');
            if (!ecole) errors.push("L'école est obligatoire");
            if (!dateDebut) errors.push('La date de début est obligatoire');
            if (isNaN(performance) || performance < 0 || performance > 5) errors.push('La performance doit être entre 0 et 5');
            
            if (errors.length > 0) {
                e.preventDefault();
                Swal.fire({
                    title: 'Erreur de validation',
                    html: errors.map(error => `<p>• ${error}</p>`).join(''),
                    icon: 'error',
                    confirmButtonText: 'OK',
                    background: '#f5f7fa',
                    color: '#333',
                    ...SwalConfig
                });
            }
        });

        // Adapter le tableau aux petits écrans
        window.addEventListener('resize', function() {
            const tableContainer = document.querySelector('.table-container');
            if (window.innerWidth <= 768) {
                tableContainer.style.margin = '0 -20px';
                tableContainer.style.width = 'calc(100% + 40px)';
            } else {
                tableContainer.style.margin = '';
                tableContainer.style.width = '';
            }
        });

        // Initialiser l'adaptation au chargement
        window.dispatchEvent(new Event('resize'));
    </script>
</body>
</html>