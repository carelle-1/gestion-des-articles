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
$current_redacteur = null;

// Traitement de l'ajout d'un rédacteur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_redacteur'])) {
    $nom = trim($_POST['nom']);
    $email = trim($_POST['email']);
    $type_redacteur = $_POST['type_redacteur'];
    
    // Validation
    if (empty($nom)) {
        $errors[] = "Le nom est obligatoire.";
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'email est invalide.";
    }
    
    // Vérifier si l'email existe déjà
    $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $errors[] = "Cet email est déjà utilisé.";
    }
    
    if (empty($errors)) {
        // Générer un mot de passe temporaire
        $mot_de_passe_temporaire = bin2hex(random_bytes(8));
        $mot_de_passe_hash = password_hash($mot_de_passe_temporaire, PASSWORD_DEFAULT);
        
        try {
            $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe, role, type_redacteur, statut, date_inscription) 
                                  VALUES (?, ?, ?, 'redacteur', ?, 'actif', NOW())");
            $stmt->execute([$nom, $email, $mot_de_passe_hash, $type_redacteur]);
            
            $redacteur_id = $pdo->lastInsertId();
            $success = "Rédacteur ajouté avec succès ! Mot de passe temporaire : <strong>$mot_de_passe_temporaire</strong>";
        } catch (PDOException $e) {
            $errors[] = "Erreur lors de l'ajout : " . $e->getMessage();
        }
    }
}

// Traitement de la modification d'un rédacteur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_redacteur'])) {
    $id = intval($_POST['id']);
    $nom = trim($_POST['nom']);
    $email = trim($_POST['email']);
    $type_redacteur = $_POST['type_redacteur'];
    $role = $_POST['role'];
    $statut = $_POST['statut'];
    $bio = trim($_POST['bio']);
    
    // Validation
    if (empty($nom)) {
        $errors[] = "Le nom est obligatoire.";
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'email est invalide.";
    }
    
    // Vérifier si l'email existe déjà pour un autre utilisateur
    $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ? AND id != ?");
    $stmt->execute([$email, $id]);
    if ($stmt->fetch()) {
        $errors[] = "Cet email est déjà utilisé par un autre utilisateur.";
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE utilisateurs SET nom = ?, email = ?, type_redacteur = ?, role = ?, statut = ?, bio = ?, date_modification = NOW() WHERE id = ?");
            if ($stmt->execute([$nom, $email, $type_redacteur, $role, $statut, $bio, $id])) {
                $success = "Rédacteur modifié avec succès !";
            } else {
                $errors[] = "Erreur lors de la modification.";
            }
        } catch (PDOException $e) {
            $errors[] = "Erreur lors de la modification : " . $e->getMessage();
        }
    }
}

// Traitement de la réinitialisation de mot de passe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $id = intval($_POST['id']);
    $nouveau_mot_de_passe = $_POST['nouveau_mot_de_passe'];
    $confirmer_mot_de_passe = $_POST['confirmer_mot_de_passe'];
    
    // Validation
    if (empty($nouveau_mot_de_passe)) {
        $errors[] = "Le nouveau mot de passe est obligatoire.";
    }
    
    if (strlen($nouveau_mot_de_passe) < 8) {
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères.";
    }
    
    if ($nouveau_mot_de_passe !== $confirmer_mot_de_passe) {
        $errors[] = "Les mots de passe ne correspondent pas.";
    }
    
    if (empty($errors)) {
        $mot_de_passe_hash = password_hash($nouveau_mot_de_passe, PASSWORD_DEFAULT);
        
        try {
            $stmt = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ?, date_modification = NOW() WHERE id = ? AND role = 'redacteur'");
            if ($stmt->execute([$mot_de_passe_hash, $id])) {
                $success = "Mot de passe réinitialisé avec succès !";
                
                // Récupérer le nom du rédacteur pour le message
                $stmt = $pdo->prepare("SELECT nom FROM utilisateurs WHERE id = ?");
                $stmt->execute([$id]);
                $redacteur = $stmt->fetch();
                if ($redacteur) {
                    $success .= " Le mot de passe de <strong>" . htmlspecialchars($redacteur['nom']) . "</strong> a été modifié.";
                }
            } else {
                $errors[] = "Erreur lors de la réinitialisation du mot de passe.";
            }
        } catch (PDOException $e) {
            $errors[] = "Erreur : " . $e->getMessage();
        }
    }
}

// Traitement de la suppression d'un rédacteur
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    try {
        // Vérifier si le rédacteur a des articles
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM articles WHERE id_redacteur = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        if ($result['count'] > 0) {
            $errors[] = "Impossible de supprimer ce rédacteur car il a des articles associés.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = ? AND role = 'redacteur'");
            if ($stmt->execute([$id])) {
                $success = "Rédacteur supprimé avec succès !";
            } else {
                $errors[] = "Erreur lors de la suppression.";
            }
        }
    } catch (PDOException $e) {
        $errors[] = "Erreur : " . $e->getMessage();
    }
    
    // Redirection pour éviter la double soumission
    header("Location: admin_redacteurs.php");
    exit();
}

// Récupérer un rédacteur spécifique pour modification
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ? AND role = 'redacteur'");
    $stmt->execute([$id]);
    $current_redacteur = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$current_redacteur) {
        $errors[] = "Rédacteur non trouvé.";
    }
}

// Récupérer la liste des rédacteurs
$query = "SELECT * FROM utilisateurs WHERE role = 'redacteur' ORDER BY date_inscription DESC";
$stmt = $pdo->query($query);
$redacteurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compter les rédacteurs par type
$stats = [
    'total' => 0,
    'certifie' => 0,
    'simple' => 0,
    'actif' => 0,
    'inactif' => 0
];

foreach ($redacteurs as $redacteur) {
    $stats['total']++;
    if ($redacteur['type_redacteur'] === 'certifie') {
        $stats['certifie']++;
    } else {
        $stats['simple']++;
    }
    if ($redacteur['statut'] === 'actif') {
        $stats['actif']++;
    } else {
        $stats['inactif']++;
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
    <title>Gestion des Rédacteurs - Admin Ghostroar</title>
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
        .redacteurs-content {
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
        .stat-icon.certifie { background-color: var(--primary-color); }
        .stat-icon.simple { background-color: #17a2b8; }
        .stat-icon.actif { background-color: #28a745; }
        .stat-icon.inactif { background-color: #ffc107; }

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
        }

        @media (max-width: 1200px) {
            .main-layout {
                grid-template-columns: 1fr;
            }
        }

        /* Section formulaire */
        .form-section {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--shadow);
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
        }

        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }

        /* Section liste */
        .list-section {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--shadow);
            max-height: 600px;
            overflow-y: auto;
        }

        /* Table des rédacteurs */
        .redacteurs-table {
            width: 100%;
            border-collapse: collapse;
        }

        .redacteurs-table th {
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

        .redacteurs-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }

        .redacteurs-table tr:hover {
            background-color: #f8f9fa;
        }

        .redacteur-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .redacteur-avatar {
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

        .redacteur-details {
            display: flex;
            flex-direction: column;
        }

        .redacteur-name {
            font-weight: 600;
            color: #333;
        }

        .redacteur-email {
            font-size: 12px;
            color: #666;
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
            background-color: rgba(14, 166, 3, 0.1);
            color: var(--primary-color);
        }

        .type-simple {
            background-color: rgba(23, 162, 184, 0.1);
            color: #17a2b8;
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

        .action-dropdown-item.reset {
            color: #ffc107;
        }

        .action-dropdown-item.reset:hover {
            background-color: rgba(255, 193, 7, 0.1);
        }

        .action-dropdown-item.delete {
            color: #dc3545;
        }

        .action-dropdown-item.delete:hover {
            background-color: rgba(220, 53, 69, 0.1);
        }

        /* Aucun rédacteur */
        .no-redacteurs {
            text-align: center;
            padding: 50px 20px;
            color: #666;
        }

        .no-redacteurs i {
            font-size: 48px;
            margin-bottom: 20px;
            color: #ddd;
        }

        .no-redacteurs h3 {
            font-size: 18px;
            margin-bottom: 10px;
            color: #333;
        }

        /* Modal pour la réinitialisation de mot de passe */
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

        /* Champ mot de passe avec icône de visibilité */
        .password-input-group {
            position: relative;
        }

        .password-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
            font-size: 14px;
            padding: 5px;
            transition: color var(--transition-speed);
        }

        .password-toggle:hover {
            color: var(--primary-color);
        }

        /* Indicateur de force du mot de passe */
        .password-strength {
            height: 4px;
            border-radius: 2px;
            margin-top: 5px;
            transition: all 0.3s ease;
            background-color: #e9ecef;
            width: 0%;
        }

        .password-strength.weak {
            background-color: #dc3545;
            width: 25%;
        }

        .password-strength.fair {
            background-color: #ffc107;
            width: 50%;
        }

        .password-strength.good {
            background-color: #17a2b8;
            width: 75%;
        }

        .password-strength.strong {
            background-color: #28a745;
            width: 100%;
        }

        /* Message d'erreur de validation */
        .error-message {
            color: #dc3545;
            font-size: 12px;
            margin-top: 5px;
            display: none;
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
            
            .redacteurs-content {
                padding: 20px 15px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .redacteurs-table {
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
        }

        @media (max-width: 480px) {
            .sidebar {
                width: 0;
                overflow: hidden;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .mobile-menu-toggle {
                display: block;
                background: none;
                border: none;
                font-size: 24px;
                color: var(--primary-color);
                cursor: pointer;
                margin-right: 15px;
            }
            
            .redacteurs-content {
                padding: 15px;
            }
            
            .form-section,
            .list-section {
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

        .stat-card, .form-section, .list-section {
            animation: fadeInUp 0.5s ease;
        }

        /* Style pour la génération de mot de passe */
        .generate-password-btn {
            margin-top: 10px;
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            color: #6c757d;
            padding: 8px 15px;
            border-radius: 6px;
            font-size: 13px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all var(--transition-speed);
        }

        .generate-password-btn:hover {
            background-color: #e9ecef;
            color: #495057;
        }

        .generate-password-btn i {
            font-size: 12px;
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
                    <li><a href="admin_redacteurs.php" class="active"><i class="fas fa-edit"></i> <span>Rédacteurs</span></a></li>
                    <li><a href="admin_utilisateurs.php"><i class="fas fa-users"></i> <span>Tous les utilisateurs</span></a></li>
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
                    <h1>Gestion des Rédacteurs</h1>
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
            <div class="redacteurs-content">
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
                </section>

                <!-- Layout principal avec formulaire et liste -->
                <div class="main-layout">
                    <!-- Formulaire d'ajout/modification -->
                    <section class="form-section">
                        <h2 class="section-title">
                            <i class="fas fa-<?php echo $current_redacteur ? 'edit' : 'user-plus'; ?>"></i>
                            <?php echo $current_redacteur ? 'Modifier un Rédacteur' : 'Ajouter un Rédacteur'; ?>
                        </h2>
                        
                        <form method="POST" action="">
                            <?php if ($current_redacteur): ?>
                                <input type="hidden" name="id" value="<?php echo $current_redacteur['id']; ?>">
                                <input type="hidden" name="edit_redacteur" value="1">
                            <?php else: ?>
                                <input type="hidden" name="add_redacteur" value="1">
                            <?php endif; ?>
                            
                            <div class="form-group">
                                <label for="nom">Nom complet *</label>
                                <input type="text" 
                                       id="nom" 
                                       name="nom" 
                                       class="form-control" 
                                       value="<?php echo $current_redacteur ? htmlspecialchars($current_redacteur['nom']) : ''; ?>" 
                                       required>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Adresse email *</label>
                                <input type="email" 
                                       id="email" 
                                       name="email" 
                                       class="form-control" 
                                       value="<?php echo $current_redacteur ? htmlspecialchars($current_redacteur['email']) : ''; ?>" 
                                       required>
                            </div>
                            
                            <?php if ($current_redacteur): ?>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="type_redacteur">Type de rédacteur</label>
                                        <select id="type_redacteur" name="type_redacteur" class="form-control" required>
                                            <option value="simple" <?php echo ($current_redacteur['type_redacteur'] === 'simple') ? 'selected' : ''; ?>>Simple</option>
                                            <option value="certifie" <?php echo ($current_redacteur['type_redacteur'] === 'certifie') ? 'selected' : ''; ?>>Certifié</option>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="role">Rôle</label>
                                        <select id="role" name="role" class="form-control" required>
                                            <option value="redacteur" <?php echo ($current_redacteur['role'] === 'redacteur') ? 'selected' : ''; ?>>Rédacteur</option>
                                            <option value="visiteur" <?php echo ($current_redacteur['role'] === 'visiteur') ? 'selected' : ''; ?>>Visiteur</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="statut">Statut</label>
                                        <select id="statut" name="statut" class="form-control" required>
                                            <option value="actif" <?php echo ($current_redacteur['statut'] === 'actif') ? 'selected' : ''; ?>>Actif</option>
                                            <option value="inactif" <?php echo ($current_redacteur['statut'] === 'inactif') ? 'selected' : ''; ?>>Inactif</option>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="bio">Biographie</label>
                                        <textarea id="bio" name="bio" class="form-control"><?php echo $current_redacteur ? htmlspecialchars($current_redacteur['bio']) : ''; ?></textarea>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="form-group">
                                    <label for="type_redacteur">Type de rédacteur *</label>
                                    <select id="type_redacteur" name="type_redacteur" class="form-control" required>
                                        <option value="simple" selected>Simple</option>
                                        <option value="certifie">Certifié</option>
                                    </select>
                                </div>
                            <?php endif; ?>
                            
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fas fa-<?php echo $current_redacteur ? 'save' : 'plus'; ?>"></i>
                                    <?php echo $current_redacteur ? 'Enregistrer les modifications' : 'Ajouter le rédacteur'; ?>
                                </button>
                            </div>
                            
                            <?php if ($current_redacteur): ?>
                                <div class="form-group">
                                    <a href="admin_redacteurs.php" class="btn btn-secondary btn-block">
                                        <i class="fas fa-times"></i> Annuler
                                    </a>
                                </div>
                            <?php endif; ?>
                        </form>
                    </section>

                    <!-- Liste des rédacteurs -->
                    <section class="list-section">
                        <div class="section-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                            <h2 class="section-title">
                                <i class="fas fa-list"></i> Liste des Rédacteurs
                            </h2>
                            <?php if ($current_redacteur): ?>
                                <a href="admin_redacteurs.php" class="btn btn-primary btn-sm">
                                    <i class="fas fa-plus"></i> Nouveau
                                </a>
                            <?php endif; ?>
                        </div>
                        
                        <?php if (empty($redacteurs)): ?>
                            <div class="no-redacteurs">
                                <i class="fas fa-user-slash"></i>
                                <h3>Aucun rédacteur trouvé</h3>
                                <p>Ajoutez votre premier rédacteur en utilisant le formulaire à gauche.</p>
                            </div>
                        <?php else: ?>
                            <table class="redacteurs-table">
                                <thead>
                                    <tr>
                                        <th>Rédacteur</th>
                                        <th>Type</th>
                                        <th>Statut</th>
                                        <th>Date d'inscription</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($redacteurs as $redacteur): 
                                        $date_inscription = new DateTime($redacteur['date_inscription']);
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="redacteur-info">
                                                <div class="redacteur-avatar">
                                                    <?php echo strtoupper(substr($redacteur['nom'], 0, 1)); ?>
                                                </div>
                                                <div class="redacteur-details">
                                                    <span class="redacteur-name"><?php echo htmlspecialchars($redacteur['nom']); ?></span>
                                                    <span class="redacteur-email"><?php echo htmlspecialchars($redacteur['email']); ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="type-badge type-<?php echo $redacteur['type_redacteur']; ?>">
                                                <?php echo $redacteur['type_redacteur'] === 'certifie' ? 'Certifié' : 'Simple'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $redacteur['statut']; ?>">
                                                <?php echo $redacteur['statut'] === 'actif' ? 'Actif' : 'Inactif'; ?>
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
                                                    <div class="action-dropdown-item edit" 
                                                         onclick="window.location.href='?edit=<?php echo $redacteur['id']; ?>'">
                                                        <i class="fas fa-edit"></i>
                                                        <span>Modifier</span>
                                                    </div>
                                                    <div class="action-dropdown-item reset" 
                                                         onclick="showResetPasswordModal(<?php echo $redacteur['id']; ?>, '<?php echo htmlspecialchars(addslashes($redacteur['nom'])); ?>')">
                                                        <i class="fas fa-key"></i>
                                                        <span>Réinitialiser mot de passe</span>
                                                    </div>
                                                    <div class="action-dropdown-item delete" 
                                                         onclick="confirmDelete(<?php echo $redacteur['id']; ?>, '<?php echo htmlspecialchars(addslashes($redacteur['nom'])); ?>')">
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
                        <?php endif; ?>
                    </section>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal pour réinitialisation de mot de passe -->
    <div id="resetPasswordModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-key"></i> Réinitialiser le mot de passe</h3>
                <button class="close-modal" onclick="closeResetPasswordModal()">&times;</button>
            </div>
            <form id="resetPasswordForm" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id" id="reset_id">
                    <input type="hidden" name="reset_password" value="1">
                    
                    <div class="form-group">
                        <label for="nouveau_mot_de_passe">Nouveau mot de passe *</label>
                        <div class="password-input-group">
                            <input type="password" 
                                   id="nouveau_mot_de_passe" 
                                   name="nouveau_mot_de_passe" 
                                   class="form-control" 
                                   required
                                   minlength="8"
                                   oninput="checkPasswordStrength()">
                            <button type="button" class="password-toggle" onclick="togglePasswordVisibility('nouveau_mot_de_passe', this)">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div id="passwordStrength" class="password-strength"></div>
                        <div id="passwordError" class="error-message">
                            Le mot de passe doit contenir au moins 8 caractères
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirmer_mot_de_passe">Confirmer le mot de passe *</label>
                        <div class="password-input-group">
                            <input type="password" 
                                   id="confirmer_mot_de_passe" 
                                   name="confirmer_mot_de_passe" 
                                   class="form-control" 
                                   required
                                   minlength="8"
                                   oninput="checkPasswordMatch()">
                            <button type="button" class="password-toggle" onclick="togglePasswordVisibility('confirmer_mot_de_passe', this)">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div id="passwordMatchError" class="error-message">
                            Les mots de passe ne correspondent pas
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <button type="button" class="generate-password-btn" onclick="generateRandomPassword()">
                            <i class="fas fa-random"></i> Générer un mot de passe sécurisé
                        </button>
                    </div>
                    
                    <div class="form-group" style="margin-top: 20px; padding: 15px; background-color: #f8f9fa; border-radius: 8px;">
                        <p style="margin: 0; color: #666; font-size: 14px;">
                            <i class="fas fa-info-circle"></i> Le mot de passe doit contenir au moins 8 caractères.
                        </p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeResetPasswordModal()">Annuler</button>
                    <button type="submit" class="btn btn-danger" id="submitResetBtn" disabled>Confirmer la réinitialisation</button>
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

        // Variables globales
        let passwordValid = false;
        let passwordMatchValid = false;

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

        // Fonction pour afficher le modal de réinitialisation de mot de passe
        function showResetPasswordModal(id, name) {
            closeAllDropdowns();
            
            // Réinitialiser les champs
            document.getElementById('reset_id').value = id;
            document.getElementById('nouveau_mot_de_passe').value = '';
            document.getElementById('confirmer_mot_de_passe').value = '';
            document.getElementById('passwordStrength').className = 'password-strength';
            document.getElementById('passwordError').style.display = 'none';
            document.getElementById('passwordMatchError').style.display = 'none';
            document.getElementById('submitResetBtn').disabled = true;
            
            passwordValid = false;
            passwordMatchValid = false;
            
            // Mettre à jour le titre avec le nom du rédacteur
            const modalTitle = document.querySelector('#resetPasswordModal .modal-header h3');
            modalTitle.innerHTML = `<i class="fas fa-key"></i> Réinitialiser le mot de passe - ${name}`;
            
            // Afficher le modal
            document.getElementById('resetPasswordModal').style.display = 'flex';
            
            // Focus sur le premier champ
            setTimeout(() => {
                document.getElementById('nouveau_mot_de_passe').focus();
            }, 100);
        }

        // Fonction pour fermer le modal
        function closeResetPasswordModal() {
            document.getElementById('resetPasswordModal').style.display = 'none';
        }

        // Fonction pour basculer la visibilité du mot de passe
        function togglePasswordVisibility(inputId, button) {
            const input = document.getElementById(inputId);
            const icon = button.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Fonction pour vérifier la force du mot de passe
        function checkPasswordStrength() {
            const password = document.getElementById('nouveau_mot_de_passe').value;
            const strengthBar = document.getElementById('passwordStrength');
            const errorMessage = document.getElementById('passwordError');
            
            // Réinitialiser
            strengthBar.className = 'password-strength';
            errorMessage.style.display = 'none';
            
            if (password.length === 0) {
                passwordValid = false;
                updateSubmitButton();
                return;
            }
            
            if (password.length < 8) {
                strengthBar.className = 'password-strength weak';
                errorMessage.style.display = 'block';
                passwordValid = false;
                updateSubmitButton();
                return;
            }
            
            // Calculer la force
            let strength = 0;
            if (password.length >= 8) strength++;
            if (password.length >= 12) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            // Déterminer le niveau de force
            if (strength <= 1) {
                strengthBar.className = 'password-strength weak';
            } else if (strength === 2) {
                strengthBar.className = 'password-strength fair';
            } else if (strength === 3) {
                strengthBar.className = 'password-strength good';
            } else {
                strengthBar.className = 'password-strength strong';
            }
            
            passwordValid = true;
            checkPasswordMatch(); // Vérifier aussi la correspondance
            updateSubmitButton();
        }

        // Fonction pour vérifier la correspondance des mots de passe
        function checkPasswordMatch() {
            const password = document.getElementById('nouveau_mot_de_passe').value;
            const confirmPassword = document.getElementById('confirmer_mot_de_passe').value;
            const errorMessage = document.getElementById('passwordMatchError');
            
            if (confirmPassword.length === 0) {
                errorMessage.style.display = 'none';
                passwordMatchValid = false;
                updateSubmitButton();
                return;
            }
            
            if (password !== confirmPassword) {
                errorMessage.style.display = 'block';
                passwordMatchValid = false;
            } else {
                errorMessage.style.display = 'none';
                passwordMatchValid = true;
            }
            
            updateSubmitButton();
        }

        // Fonction pour mettre à jour l'état du bouton de soumission
        function updateSubmitButton() {
            const submitBtn = document.getElementById('submitResetBtn');
            submitBtn.disabled = !(passwordValid && passwordMatchValid);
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
                title: 'Supprimer le rédacteur',
                html: `<p>Êtes-vous sûr de vouloir supprimer le rédacteur <strong>${name}</strong> ?</p>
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
                    window.location.href = `admin_redacteurs.php?action=delete&id=${id}`;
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
            const nom = document.getElementById('nom').value.trim();
            const email = document.getElementById('email').value.trim();
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (!nom) {
                e.preventDefault();
                Swal.fire({
                    title: 'Erreur',
                    text: 'Le nom est obligatoire.',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    background: '#f5f7fa',
                    color: '#333',
                    ...SwalConfig
                });
                return false;
            }
            
            if (!email || !emailRegex.test(email)) {
                e.preventDefault();
                Swal.fire({
                    title: 'Erreur',
                    text: 'Veuillez entrer une adresse email valide.',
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

        // Validation du formulaire de réinitialisation de mot de passe
        document.getElementById('resetPasswordForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const nouveauMotDePasse = document.getElementById('nouveau_mot_de_passe').value;
            const confirmerMotDePasse = document.getElementById('confirmer_mot_de_passe').value;
            
            // Validation côté client
            if (nouveauMotDePasse.length < 8) {
                Swal.fire({
                    title: 'Erreur',
                    text: 'Le mot de passe doit contenir au moins 8 caractères.',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    background: '#f5f7fa',
                    color: '#333',
                    ...SwalConfig
                });
                return false;
            }
            
            if (nouveauMotDePasse !== confirmerMotDePasse) {
                Swal.fire({
                    title: 'Erreur',
                    text: 'Les mots de passe ne correspondent pas.',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    background: '#f5f7fa',
                    color: '#333',
                    ...SwalConfig
                });
                return false;
            }
            
            // Afficher un loader
            Swal.fire({
                title: 'Réinitialisation en cours...',
                text: 'Veuillez patienter',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Soumettre le formulaire
            this.submit();
        });

        // Générer un mot de passe aléatoire
        function generateRandomPassword() {
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*';
            let password = '';
            for (let i = 0; i < 12; i++) {
                password += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            
            document.getElementById('nouveau_mot_de_passe').value = password;
            document.getElementById('confirmer_mot_de_passe').value = password;
            
            // Basculer la visibilité pour montrer le mot de passe
            document.getElementById('nouveau_mot_de_passe').type = 'text';
            document.querySelector('[onclick="togglePasswordVisibility(\'nouveau_mot_de_passe\', this)"] i').classList.remove('fa-eye');
            document.querySelector('[onclick="togglePasswordVisibility(\'nouveau_mot_de_passe\', this)"] i').classList.add('fa-eye-slash');
            
            document.getElementById('confirmer_mot_de_passe').type = 'text';
            document.querySelector('[onclick="togglePasswordVisibility(\'confirmer_mot_de_passe\', this)"] i').classList.remove('fa-eye');
            document.querySelector('[onclick="togglePasswordVisibility(\'confirmer_mot_de_passe\', this)"] i').classList.add('fa-eye-slash');
            
            checkPasswordStrength();
            checkPasswordMatch();
            
            // Afficher un message
            Swal.fire({
                title: 'Mot de passe généré',
                text: 'Un mot de passe sécurisé a été généré automatiquement.',
                icon: 'info',
                timer: 2000,
                showConfirmButton: false,
                background: '#f5f7fa',
                color: '#333'
            });
        }

        // Fermer le modal en cliquant à l'extérieur
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('resetPasswordModal');
            if (event.target === modal) {
                closeResetPasswordModal();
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
                closeResetPasswordModal();
            }
        });
    </script>
</body>
</html>