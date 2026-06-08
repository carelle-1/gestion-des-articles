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

// Traitement du changement de rôle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_role'])) {
    $id = intval($_POST['id'] ?? 0);
    $nouveau_role = trim($_POST['nouveau_role'] ?? '');
    
    // Validation
    if (empty($id)) {
        $errors[] = "ID utilisateur manquant.";
    }
    
    if (!in_array($nouveau_role, ['redacteur', 'visiteur', 'admin'])) {
        $errors[] = "Rôle invalide.";
    }
    
    // Empêcher de se retirer les droits admin
    if ($id === intval($_SESSION['user_id'] ?? 0) && $nouveau_role !== 'admin') {
        $errors[] = "Vous ne pouvez pas vous retirer les droits d'administrateur.";
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE utilisateurs SET role = ?, date_modification = NOW() WHERE id = ?");
            if ($stmt->execute([$nouveau_role, $id])) {
                $success = "Rôle modifié avec succès !";
                
                // Récupérer le nom de l'utilisateur pour le message
                $stmt = $pdo->prepare("SELECT nom FROM utilisateurs WHERE id = ?");
                $stmt->execute([$id]);
                $utilisateur = $stmt->fetch();
                if ($utilisateur) {
                    $success .= " Le rôle de <strong>" . htmlspecialchars($utilisateur['nom']) . "</strong> a été changé en <strong>" . htmlspecialchars($nouveau_role) . "</strong>.";
                }
            } else {
                $errors[] = "Erreur lors de la modification du rôle.";
            }
        } catch (PDOException $e) {
            $errors[] = "Erreur : " . $e->getMessage();
        }
    }
}

// Traitement de la suppression d'un utilisateur
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id'] ?? 0);
    
    // Empêcher la suppression de soi-même
    if ($id === intval($_SESSION['user_id'] ?? 0)) {
        $errors[] = "Vous ne pouvez pas supprimer votre propre compte.";
    } else {
        try {
            // Vérifier si l'utilisateur est un rédacteur avec des articles
            $stmt = $pdo->prepare("SELECT role FROM utilisateurs WHERE id = ?");
            $stmt->execute([$id]);
            $utilisateur = $stmt->fetch();
            
            if ($utilisateur && $utilisateur['role'] === 'redacteur') {
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM articles WHERE id_redacteur = ?");
                $stmt->execute([$id]);
                $result = $stmt->fetch();
                
                if ($result['count'] > 0) {
                    $errors[] = "Impossible de supprimer cet utilisateur car il a des articles associés.";
                } else {
                    $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = ?");
                    if ($stmt->execute([$id])) {
                        $success = "Utilisateur supprimé avec succès !";
                    } else {
                        $errors[] = "Erreur lors de la suppression.";
                    }
                }
            } else {
                $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = ?");
                if ($stmt->execute([$id])) {
                    $success = "Utilisateur supprimé avec succès !";
                } else {
                    $errors[] = "Erreur lors de la suppression.";
                }
            }
        } catch (PDOException $e) {
            $errors[] = "Erreur : " . $e->getMessage();
        }
    }
    
    // Redirection pour éviter la double soumission
    header("Location: admin_utilisateurs.php");
    exit();
}

// Récupérer tous les utilisateurs
$query = "SELECT * FROM utilisateurs ORDER BY date_inscription DESC";
$stmt = $pdo->query($query);
$utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compter les utilisateurs par rôle
$stats = [
    'total' => 0,
    'admin' => 0,
    'redacteur' => 0,
    'visiteur' => 0,
    'actif' => 0,
    'inactif' => 0,
    'certifie' => 0,
    'simple' => 0
];

foreach ($utilisateurs as $utilisateur) {
    $stats['total']++;
    
    // Compter par rôle
    switch($utilisateur['role']) {
        case 'admin':
            $stats['admin']++;
            break;
        case 'redacteur':
            $stats['redacteur']++;
            break;
        case 'visiteur':
            $stats['visiteur']++;
            break;
    }
    
    // Compter par statut
    if ($utilisateur['statut'] === 'actif') {
        $stats['actif']++;
    } else {
        $stats['inactif']++;
    }
    
    // Compter par type de rédacteur
    if ($utilisateur['type_redacteur'] === 'certifie') {
        $stats['certifie']++;
    } elseif ($utilisateur['type_redacteur'] === 'simple') {
        $stats['simple']++;
    }
}

// Récupérer le nom d'utilisateur depuis la session
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Administrateur';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tous les Utilisateurs - Admin Ghostroar</title>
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
        .utilisateurs-content {
            padding: 30px;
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
        }

        .stat-icon.total { background-color: #6c757d; }
        .stat-icon.admin { background-color: #dc3545; }
        .stat-icon.redacteur { background-color: var(--primary-color); }
        .stat-icon.visiteur { background-color: #17a2b8; }
        .stat-icon.actif { background-color: #28a745; }
        .stat-icon.inactif { background-color: #ffc107; }
        .stat-icon.certifie { background-color: #6610f2; }
        .stat-icon.simple { background-color: #20c997; }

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

        /* Section principale */
        .main-section {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .section-title {
            color: var(--primary-color);
            font-size: 20px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Table des utilisateurs */
        .utilisateurs-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .utilisateurs-table th {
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

        .utilisateurs-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }

        .utilisateurs-table tr:hover {
            background-color: #f8f9fa;
        }

        .utilisateur-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .utilisateur-avatar {
            width: 40px;
            height: 40px;
            background-color: var(--primary-color);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 16px;
        }

        .utilisateur-details {
            display: flex;
            flex-direction: column;
        }

        .utilisateur-name {
            font-weight: 600;
            color: #333;
        }

        .utilisateur-email {
            font-size: 12px;
            color: #666;
        }

        /* Badges */
        .role-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .role-admin {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }

        .role-redacteur {
            background-color: rgba(14, 166, 3, 0.1);
            color: var(--primary-color);
        }

        .role-visiteur {
            background-color: rgba(23, 162, 184, 0.1);
            color: #17a2b8;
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
            background-color: rgba(255, 193, 7, 0.1);
            color: #ffc107;
        }

        .type-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .type-certifie {
            background-color: rgba(102, 16, 242, 0.1);
            color: #6610f2;
        }

        .type-simple {
            background-color: rgba(32, 201, 151, 0.1);
            color: #20c997;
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

        .btn-warning {
            background-color: #ffc107;
            color: #212529;
        }

        .btn-warning:hover {
            background-color: #e0a800;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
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

        .action-dropdown-item.change-role {
            color: var(--primary-color);
        }

        .action-dropdown-item.change-role:hover {
            background-color: rgba(14, 166, 3, 0.1);
        }

        .action-dropdown-item.delete {
            color: #dc3545;
        }

        .action-dropdown-item.delete:hover {
            background-color: rgba(220, 53, 69, 0.1);
        }

        /* Modal pour le changement de rôle */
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
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background-color: white;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            box-shadow: var(--shadow-hover);
            animation: modalSlideIn 0.3s ease;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            color: #333;
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .modal-body {
            padding: 20px;
        }

        .modal-footer {
            padding: 20px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 24px;
            color: #666;
            cursor: pointer;
            transition: color var(--transition-speed);
        }

        .close-modal:hover {
            color: #dc3545;
        }

        .form-group {
            margin-bottom: 20px;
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

        select.form-control {
            cursor: pointer;
        }

        /* Aucun utilisateur */
        .no-utilisateurs {
            text-align: center;
            padding: 50px 20px;
            color: #666;
        }

        .no-utilisateurs i {
            font-size: 48px;
            margin-bottom: 20px;
            color: #ddd;
        }

        .no-utilisateurs h3 {
            font-size: 18px;
            margin-bottom: 10px;
            color: #333;
        }

        /* Filtres */
        .filters {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filter-select {
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            background-color: white;
            font-size: 14px;
            color: #333;
            cursor: pointer;
            min-width: 150px;
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar-header h2 span,
            .sidebar-menu a span {
                display: none;
            }
            
            .sidebar-header h2 {
                justify-content: center;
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
                margin-left: 70px;
            }
            
            .header {
                padding: 0 15px;
            }
            
            .header-left h1 {
                font-size: 20px;
            }
            
            .user-info {
                display: none;
            }
            
            .utilisateurs-content {
                padding: 20px 15px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .utilisateurs-table {
                display: block;
                overflow-x: auto;
            }
            
            .action-dropdown-menu {
                position: fixed;
                right: 15px;
                left: 15px;
                top: auto;
                bottom: 15px;
                transform: translateY(0);
                opacity: 1;
                visibility: visible;
                display: none;
                z-index: 1001;
            }
            
            .action-dropdown-menu.show {
                display: block;
            }
            
            .modal-content {
                width: 95%;
                margin: 20px;
            }
            
            .filters {
                flex-direction: column;
            }
            
            .filter-select {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .sidebar {
                width: 0;
                overflow: hidden;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .utilisateurs-content {
                padding: 15px;
            }
            
            .main-section {
                padding: 20px;
            }
            
            .modal-content {
                width: 95%;
                margin: 10px;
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
                    <li><a href="admin_utilisateurs.php" class="active"><i class="fas fa-users"></i> <span>Tous les utilisateurs</span></a></li>
                    <li><a href="admin_popups.php"><i class="fas fa-window-maximize"></i> <span>Popups</span></a></li>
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
                <div class="header-left">
                    <h1>Tous les Utilisateurs</h1>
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

            <!-- Contenu principal -->
            <div class="utilisateurs-content">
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
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Total</h3>
                            <div class="stat-number"><?php echo $stats['total']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon admin">
                            <i class="fas fa-crown"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Administrateurs</h3>
                            <div class="stat-number"><?php echo $stats['admin']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon redacteur">
                            <i class="fas fa-edit"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Rédacteurs</h3>
                            <div class="stat-number"><?php echo $stats['redacteur']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon visiteur">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Visiteurs</h3>
                            <div class="stat-number"><?php echo $stats['visiteur']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon actif">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Actifs</h3>
                            <div class="stat-number"><?php echo $stats['actif']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon inactif">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Inactifs</h3>
                            <div class="stat-number"><?php echo $stats['inactif']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon certifie">
                            <i class="fas fa-award"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Certifiés</h3>
                            <div class="stat-number"><?php echo $stats['certifie']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon simple">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Simples</h3>
                            <div class="stat-number"><?php echo $stats['simple']; ?></div>
                        </div>
                    </div>
                </section>

                <!-- Liste des utilisateurs -->
                <section class="main-section">
                    <div class="section-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h2 class="section-title">
                            <i class="fas fa-list"></i> Liste de tous les utilisateurs
                        </h2>
                        
                        <!-- Filtres -->
                        <div class="filters">
                            <select class="filter-select" id="filterRole" onchange="filterTable()">
                                <option value="">Tous les rôles</option>
                                <option value="admin">Administrateurs</option>
                                <option value="redacteur">Rédacteurs</option>
                                <option value="visiteur">Visiteurs</option>
                            </select>
                            
                            <select class="filter-select" id="filterStatut" onchange="filterTable()">
                                <option value="">Tous les statuts</option>
                                <option value="actif">Actifs</option>
                                <option value="inactif">Inactifs</option>
                            </select>
                            
                            <select class="filter-select" id="filterType" onchange="filterTable()">
                                <option value="">Tous les types</option>
                                <option value="certifie">Certifiés</option>
                                <option value="simple">Simples</option>
                            </select>
                        </div>
                    </div>
                    
                    <?php if (empty($utilisateurs)): ?>
                        <div class="no-utilisateurs">
                            <i class="fas fa-user-slash"></i>
                            <h3>Aucun utilisateur trouvé</h3>
                            <p>Il n'y a pas encore d'utilisateurs dans le système.</p>
                        </div>
                    <?php else: ?>
                        <table class="utilisateurs-table" id="utilisateursTable">
                            <thead>
                                <tr>
                                    <th>Utilisateur</th>
                                    <th>Rôle</th>
                                    <th>Type</th>
                                    <th>Statut</th>
                                    <th>Date d'inscription</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($utilisateurs as $utilisateur): 
                                    $date_inscription = new DateTime($utilisateur['date_inscription']);
                                    $current_user_id = intval($_SESSION['user_id'] ?? 0);
                                    $is_current_user = ($utilisateur['id'] === $current_user_id);
                                ?>
                                <tr data-role="<?php echo htmlspecialchars($utilisateur['role']); ?>"
                                    data-statut="<?php echo htmlspecialchars($utilisateur['statut']); ?>"
                                    data-type="<?php echo htmlspecialchars($utilisateur['type_redacteur']); ?>">
                                    <td>
                                        <div class="utilisateur-info">
                                            <div class="utilisateur-avatar" style="background-color: <?php echo $utilisateur['role'] === 'admin' ? '#dc3545' : ($utilisateur['role'] === 'redacteur' ? '#0ea603' : '#17a2b8'); ?>">
                                                <?php echo strtoupper(substr($utilisateur['nom'], 0, 1)); ?>
                                            </div>
                                            <div class="utilisateur-details">
                                                <span class="utilisateur-name">
                                                    <?php echo htmlspecialchars($utilisateur['nom']); ?>
                                                    <?php if ($is_current_user): ?>
                                                        <span style="color: #0ea603; font-size: 12px;">(Vous)</span>
                                                    <?php endif; ?>
                                                </span>
                                                <span class="utilisateur-email"><?php echo htmlspecialchars($utilisateur['email']); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="role-badge role-<?php echo $utilisateur['role']; ?>">
                                            <?php 
                                            switch($utilisateur['role']) {
                                                case 'admin': echo 'Administrateur'; break;
                                                case 'redacteur': echo 'Rédacteur'; break;
                                                case 'visiteur': echo 'Visiteur'; break;
                                                default: echo htmlspecialchars($utilisateur['role']);
                                            }
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($utilisateur['role'] === 'redacteur'): ?>
                                            <span class="type-badge type-<?php echo $utilisateur['type_redacteur']; ?>">
                                                <?php echo $utilisateur['type_redacteur'] === 'certifie' ? 'Certifié' : 'Simple'; ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: #999; font-size: 12px;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $utilisateur['statut']; ?>">
                                            <?php echo $utilisateur['statut'] === 'actif' ? 'Actif' : 'Inactif'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo $date_inscription->format('d/m/Y'); ?>
                                    </td>
                                    <td>
                                        <div class="action-dropdown">
                                            <button type="button" class="action-dropdown-toggle" title="Actions">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <div class="action-dropdown-menu">
                                                <div class="action-dropdown-item change-role" 
                                                     onclick="showChangeRoleModal(<?php echo $utilisateur['id']; ?>, '<?php echo htmlspecialchars(addslashes($utilisateur['nom'])); ?>', '<?php echo htmlspecialchars($utilisateur['role']); ?>')">
                                                    <i class="fas fa-exchange-alt"></i>
                                                    <span>Changer le rôle</span>
                                                </div>
                                                <?php if (!$is_current_user): ?>
                                                <div class="action-dropdown-item delete" 
                                                     onclick="confirmDelete(<?php echo $utilisateur['id']; ?>, '<?php echo htmlspecialchars(addslashes($utilisateur['nom'])); ?>')">
                                                    <i class="fas fa-trash"></i>
                                                    <span>Supprimer</span>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </section>
            </div>
        </main>
    </div>

    <!-- Modal pour changement de rôle -->
    <div id="changeRoleModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-exchange-alt"></i> Changer le rôle</h3>
                <button class="close-modal" onclick="closeChangeRoleModal()">&times;</button>
            </div>
            <form id="changeRoleForm" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id" id="change_role_id">
                    <input type="hidden" name="change_role" value="1">
                    
                    <div class="form-group">
                        <label for="nouveau_role">Nouveau rôle *</label>
                        <select id="nouveau_role" name="nouveau_role" class="form-control" required>
                            <option value="visiteur">Visiteur</option>
                            <option value="redacteur">Rédacteur</option>
                            <option value="admin">Administrateur</option>
                        </select>
                    </div>
                    
                    <div class="form-group" style="margin-top: 20px; padding: 15px; background-color: #f8f9fa; border-radius: 8px;">
                        <p style="margin: 0; color: #666; font-size: 14px;">
                            <i class="fas fa-info-circle"></i> Les rédacteurs peuvent écrire des articles. Les administrateurs ont accès à tous les privilèges.
                        </p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeChangeRoleModal()">Annuler</button>
                    <button type="submit" class="btn btn-danger">Confirmer le changement</button>
                </div>
            </form>
        </div>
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
            
            // Gestion des menus déroulants sur mobile
            if (window.innerWidth <= 768) {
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
        });

        // Fonction pour afficher le modal de changement de rôle
        function showChangeRoleModal(id, name, currentRole) {
            closeAllDropdowns();
            
            // Réinitialiser les champs
            document.getElementById('change_role_id').value = id;
            document.getElementById('nouveau_role').value = currentRole;
            
            // Mettre à jour le titre avec le nom de l'utilisateur
            const modalTitle = document.querySelector('#changeRoleModal .modal-header h3');
            modalTitle.innerHTML = `<i class="fas fa-exchange-alt"></i> Changer le rôle - ${name}`;
            
            // Afficher le modal
            document.getElementById('changeRoleModal').style.display = 'flex';
            
            // Focus sur le select
            setTimeout(() => {
                document.getElementById('nouveau_role').focus();
            }, 100);
        }

        // Fonction pour fermer le modal
        function closeChangeRoleModal() {
            document.getElementById('changeRoleModal').style.display = 'none';
        }

        // Fonction pour fermer tous les menus déroulants
        function closeAllDropdowns() {
            document.querySelectorAll('.action-dropdown-menu.show').forEach(menu => {
                menu.classList.remove('show');
            });
        }

        // Fonction pour confirmer la suppression
        function confirmDelete(id, name) {
            closeAllDropdowns();
            Swal.fire({
                title: 'Supprimer l\'utilisateur',
                html: `<p>Êtes-vous sûr de vouloir supprimer l'utilisateur <strong>${name}</strong> ?</p>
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
                    window.location.href = `admin_utilisateurs.php?action=delete&id=${id}`;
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

        // Validation du formulaire de changement de rôle
        document.getElementById('changeRoleForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const nouveauRole = document.getElementById('nouveau_role').value;
            
            // Afficher un loader
            Swal.fire({
                title: 'Changement en cours...',
                text: 'Veuillez patienter',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Soumettre le formulaire
            this.submit();
        });

        // Fonction pour filtrer le tableau
        function filterTable() {
            const roleFilter = document.getElementById('filterRole').value;
            const statutFilter = document.getElementById('filterStatut').value;
            const typeFilter = document.getElementById('filterType').value;
            
            const rows = document.querySelectorAll('#utilisateursTable tbody tr');
            
            rows.forEach(row => {
                const role = row.getAttribute('data-role');
                const statut = row.getAttribute('data-statut');
                const type = row.getAttribute('data-type');
                
                let show = true;
                
                // Appliquer les filtres
                if (roleFilter && role !== roleFilter) {
                    show = false;
                }
                
                if (statutFilter && statut !== statutFilter) {
                    show = false;
                }
                
                if (typeFilter && type !== typeFilter) {
                    show = false;
                }
                
                row.style.display = show ? '' : 'none';
            });
        }

        // Fermer le modal en cliquant à l'extérieur
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('changeRoleModal');
            if (event.target === modal) {
                closeChangeRoleModal();
            }
        });
        
        // Fermer les menus déroulants en cliquant à l'extérieur
        window.addEventListener('click', function(event) {
            if (!event.target.closest('.action-dropdown')) {
                closeAllDropdowns();
            }
        });
        
        // Gérer la touche Échap pour fermer le modal
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeChangeRoleModal();
            }
        });
    </script>
</body>
</html>