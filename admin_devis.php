<?php
require_once 'config.php';
require_once 'mail_config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$pdo = getConnection();
$errors = [];
$success = trim((string)($_GET['success'] ?? ''));

$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Administrateur';

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS demandes_devis (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(150) NOT NULL,
        email VARCHAR(180) NOT NULL,
        telephone VARCHAR(60) NOT NULL,
        entreprise VARCHAR(180) NULL,
        service_type VARCHAR(50) NOT NULL,
        objectif VARCHAR(190) NOT NULL,
        budget VARCHAR(120) NOT NULL,
        delai VARCHAR(120) NOT NULL,
        users_count INT NULL,
        description TEXT NOT NULL,
        notes TEXT NULL,
        details_service LONGTEXT NULL,
        cahier_fichier VARCHAR(255) NULL,
        statut VARCHAR(30) NOT NULL DEFAULT 'nouveau',
        ip_address VARCHAR(45) NULL,
        user_agent VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Throwable $e) {
    $errors[] = "Erreur de structure table devis: " . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'set_status') {
    $devisId = (int)($_POST['devis_id'] ?? 0);
    $newStatus = trim((string)($_POST['new_status'] ?? ''));
    $allowedStatuses = ['nouveau', 'valide', 'rejete'];
    $returnQuery = trim((string)($_POST['return_query'] ?? ''));

    if ($devisId <= 0 || !in_array($newStatus, $allowedStatuses, true)) {
        $errors[] = "Action de statut invalide.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, nom, email, service_type, statut FROM demandes_devis WHERE id = ? LIMIT 1");
            $stmt->execute([$devisId]);
            $devis = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$devis) {
                $errors[] = "Devis introuvable.";
            } elseif ($devis['statut'] === $newStatus) {
                $success = "Le devis #{$devisId} est deja en statut {$newStatus}.";
            } else {
                $update = $pdo->prepare("UPDATE demandes_devis SET statut = ? WHERE id = ?");
                $update->execute([$newStatus, $devisId]);

                if ($newStatus === 'valide') {
                    $emailSent = false;
                    if (function_exists('sendDevisValidationEmail')) {
                        $emailSent = sendDevisValidationEmail($devis['email'], $devis['nom'], $devis['service_type']);
                    }

                    if ($emailSent) {
                        $success = "Devis #{$devisId} valide. Email envoye au client.";
                    } else {
                        $success = "Devis #{$devisId} valide. Email non envoye (verifiez la configuration SMTP).";
                    }
                } elseif ($newStatus === 'rejete') {
                    $success = "Devis #{$devisId} rejete.";
                } else {
                    $success = "Devis #{$devisId} repasse en statut nouveau.";
                }
            }
        } catch (Throwable $e) {
            $errors[] = "Erreur lors de la mise a jour du statut: " . $e->getMessage();
        }
    }

    if (empty($errors)) {
        $redirectUrl = 'admin_devis.php';
        if ($returnQuery !== '') {
            $redirectUrl .= '?' . $returnQuery;
        }
        $separator = (strpos($redirectUrl, '?') !== false) ? '&' : '?';
        $redirectUrl .= $separator . 'success=' . urlencode($success);
        header('Location: ' . $redirectUrl);
        exit();
    }
}

$filterService = trim($_GET['service_type'] ?? '');
$filterStatut = trim($_GET['statut'] ?? '');
$search = trim($_GET['q'] ?? '');

$where = [];
$params = [];

if ($filterService !== '') {
    $where[] = 'service_type = :service_type';
    $params[':service_type'] = $filterService;
}

if ($filterStatut !== '') {
    $where[] = 'statut = :statut';
    $params[':statut'] = $filterStatut;
}

if ($search !== '') {
    $where[] = '(nom LIKE :search OR email LIKE :search OR telephone LIKE :search OR entreprise LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

$whereClause = '';
if (!empty($where)) {
    $whereClause = ' WHERE ' . implode(' AND ', $where);
}

$perPage = 20;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;
$filteredTotal = 0;
$totalPages = 1;

try {
    $countSql = "SELECT COUNT(*) FROM demandes_devis" . $whereClause;
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $filteredTotal = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($filteredTotal / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
        $offset = ($page - 1) * $perPage;
    }
} catch (Throwable $e) {
    $errors[] = "Erreur de comptage des devis: " . $e->getMessage();
}

$devisList = [];
try {
    $sql = "SELECT * FROM demandes_devis" . $whereClause . " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $devisList = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $errors[] = "Erreur de recuperation des devis: " . $e->getMessage();
}

$serviceTypes = [];
try {
    $stmtTypes = $pdo->query("SELECT DISTINCT service_type FROM demandes_devis WHERE service_type IS NOT NULL AND service_type <> '' ORDER BY service_type ASC");
    $serviceTypes = $stmtTypes->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $e) {
    // Ignore
}

$totalDevis = 0;
$totalValides = 0;
$totalRejetes = 0;
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM demandes_devis");
    $totalDevis = (int)$stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM demandes_devis WHERE statut = 'valide'");
    $totalValides = (int)$stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM demandes_devis WHERE statut = 'rejete'");
    $totalRejetes = (int)$stmt->fetchColumn();
} catch (Throwable $e) {
    // Ignore
}

$queryWithoutPage = $_GET;
unset($queryWithoutPage['page']);
$baseQuery = http_build_query($queryWithoutPage);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des devis - Admin Ghostroar</title>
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
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--primary-color), var(--primary-dark));
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: var(--shadow);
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
        }

        .sidebar-menu {
            padding: 15px 0;
        }

        .sidebar-menu ul {
            list-style: none;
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
        }

        .sidebar-menu a:hover {
            background-color: rgba(255, 255, 255, 0.08);
            border-left: 4px solid rgba(255, 255, 255, 0.6);
            color: white;
            padding-left: 24px;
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
        }

        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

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
        }

        .header-left h1 {
            color: #1e293b;
            font-size: 18px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header-left h1::before {
            content: '';
            width: 4px;
            height: 20px;
            border-radius: 2px;
            background-color: var(--primary-color);
        }

        .user-block {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }

        .logout-btn {
            border: none;
            border-radius: 8px;
            background: var(--primary-color);
            color: white;
            padding: 9px 14px;
            font-weight: 600;
            cursor: pointer;
        }

        .content {
            padding: 20px;
            display: grid;
            gap: 20px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 14px;
        }

        .stat-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            box-shadow: var(--shadow-light);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .stat-card .value {
            font-size: 24px;
            font-weight: 700;
            color: #0f172a;
        }

        .filters,
        .table-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: var(--shadow-light);
        }

        .filters {
            padding: 16px;
        }

        .filters-form {
            display: grid;
            grid-template-columns: 1.3fr 1fr 1fr auto;
            gap: 10px;
        }

        input, select {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 10px 12px;
            height: 42px;
            font-size: 14px;
        }

        .btn {
            border: none;
            border-radius: 8px;
            padding: 10px 14px;
            height: 42px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-primary {
            background: var(--primary-color);
            color: #fff;
        }

        .btn-light {
            background: #f1f5f9;
            color: #334155;
        }

        .btn-success {
            background: #16a34a;
            color: #fff;
            height: 34px;
            padding: 6px 10px;
            font-size: 12px;
        }

        .btn-danger {
            background: #dc2626;
            color: #fff;
            height: 34px;
            padding: 6px 10px;
            font-size: 12px;
        }

        .btn-muted {
            background: #334155;
            color: #fff;
            height: 34px;
            padding: 6px 10px;
            font-size: 12px;
        }

        .table-card {
            overflow: hidden;
            border: 1px solid #dbe5f0;
            box-shadow: 0 10px 26px rgba(15, 23, 42, 0.06);
        }

        .table-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 14px 16px;
            border-bottom: 1px solid #e2e8f0;
            background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
        }

        .table-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            color: #0f172a;
        }

        .table-title i {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: var(--primary-transparent);
            color: var(--primary-color);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .table-meta {
            font-size: 12px;
            color: #64748b;
        }

        .table-wrap {
            overflow: auto;
            max-height: calc(100vh - 330px);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1120px;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #f8fafc;
            color: #475569;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .04em;
            position: sticky;
            top: 0;
            z-index: 2;
            white-space: nowrap;
        }

        tbody tr {
            transition: background-color 0.2s ease;
        }

        tbody tr:nth-child(even) {
            background: #fcfdff;
        }

        tbody tr:hover {
            background: #f1f8ff;
        }

        .status {
            display: inline-flex;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }

        .status-nouveau { background: #dbeafe; color: #1d4ed8; }
        .status-valide { background: #dcfce7; color: #166534; }
        .status-rejete { background: #fee2e2; color: #991b1b; }
        .status-default { background: #f1f5f9; color: #475569; }

        .id-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 38px;
            padding: 4px 8px;
            border-radius: 999px;
            background: #eef2ff;
            color: #3730a3;
            font-weight: 700;
            font-size: 12px;
        }

        .date-cell {
            min-width: 130px;
            font-weight: 600;
            color: #334155;
            font-size: 12px;
        }

        .client-card {
            display: grid;
            gap: 2px;
            min-width: 220px;
        }

        .client-name {
            font-weight: 700;
            color: #0f172a;
        }

        .client-meta {
            font-size: 12px;
            color: #64748b;
        }

        .service-pill {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 999px;
            background: #f0fdf4;
            color: #166534;
            font-weight: 700;
            font-size: 12px;
            border: 1px solid #bbf7d0;
            max-width: 180px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .truncate-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            max-width: 220px;
        }

        .alert {
            border-radius: 8px;
            padding: 12px 14px;
            display: flex;
            gap: 10px;
            align-items: flex-start;
        }

        .alert-success { background: #f0fdf4; color: #166534; border-left: 4px solid #16a34a; }
        .alert-error { background: #fef2f2; color: #991b1b; border-left: 4px solid #ef4444; }

        .view-modal {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.2s ease, visibility 0.2s ease;
            z-index: 2000;
            padding: 20px;
        }

        .view-modal.show {
            opacity: 1;
            visibility: visible;
        }

        .view-modal-card {
            background: #fff;
            border-radius: 16px;
            width: min(920px, 100%);
            max-height: 90vh;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(15, 23, 42, 0.25);
            animation: modalPop 0.2s ease;
        }

        .view-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 24px;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
        }

        .view-modal-header h3 {
            font-size: 18px;
            color: #0f172a;
        }

        .view-modal-close {
            background: transparent;
            border: none;
            font-size: 22px;
            cursor: pointer;
            color: #64748b;
        }

        .view-modal-body {
            padding: 20px 24px;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px 20px;
            overflow: auto;
            max-height: calc(90vh - 130px);
        }

        .view-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .view-field.full {
            grid-column: 1 / -1;
        }

        .view-field label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            font-weight: 600;
        }

        .view-input,
        .view-textarea {
            width: 100%;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            padding: 10px 12px;
            border-radius: 10px;
            font-size: 14px;
            color: #0f172a;
        }

        .view-textarea {
            min-height: 120px;
            resize: vertical;
        }

        .view-file {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #0ea603;
            text-decoration: none;
            font-weight: 600;
        }

        .view-file:hover {
            color: #0a7d02;
        }

        .actions-group {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            min-width: 180px;
        }

        .pagination {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 16px;
            border-top: 1px solid #e2e8f0;
            background: #fff;
        }

        .pagination-links {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .page-link {
            min-width: 34px;
            height: 34px;
            padding: 0 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #334155;
            background: #fff;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
        }

        .page-link.active {
            border-color: var(--primary-color);
            background: var(--primary-color);
            color: #fff;
        }

        .file-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            margin-top: 8px;
            color: #0c4a6e;
            text-decoration: none;
            font-weight: 600;
        }

        .file-link:hover {
            text-decoration: underline;
        }

        @media (max-width: 1024px) {
            .filters-form {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 768px) {
            .sidebar { width: 75px; }
            .sidebar-menu a span, .sidebar-header h2 span { display: none; }
            .sidebar-menu a { justify-content: center; padding: 12px 10px; }
            .sidebar-menu i { margin-right: 0; }
            .main-content { margin-left: 75px; }
            .stats { grid-template-columns: 1fr; }
            .filters-form { grid-template-columns: 1fr; }
            .table-head {
                flex-direction: column;
                align-items: flex-start;
            }
            .table-wrap {
                max-height: none;
            }
            .pagination {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-ghost"></i> <span>Ghostroar</span></h2>
                <p>Administration</p>
            </div>

            <nav class="sidebar-menu">
                <ul>
                    <li><a href="admin.php"><i class="fas fa-tachometer-alt"></i> <span>Tableau de bord</span></a></li>
                    <li><a href="admin_categories.php"><i class="fas fa-folder"></i> <span>Categories</span></a></li>
                    <li><a href="admin_commentaires.php"><i class="fas fa-comments"></i> <span>Commentaires</span></a></li>
                    <li><a href="admin_redacteurs.php"><i class="fas fa-edit"></i> <span>Redacteurs</span></a></li>
                    <li><a href="admin_utilisateurs.php"><i class="fas fa-users"></i> <span>Tous les utilisateurs</span></a></li>
                    <li><a href="admin_popups.php"><i class="fas fa-window-maximize"></i> <span>Popups</span></a></li>
                    <li><a href="admin_articles.php"><i class="fas fa-newspaper"></i> <span>Tous les articles</span></a></li>
                    <li><a href="admin_stagiaires.php"><i class="fas fa-user-graduate"></i> <span>Stagiaires</span></a></li>
                    <li><a href="admin_devis.php" class="active"><i class="fas fa-file-invoice-dollar"></i> <span>Devis</span></a></li>
                    <li><a href="admin_pages.php"><i class="fas fa-file-alt"></i> <span>Gerer les pages</span></a></li>
                </ul>
            </nav>
        </aside>

        <main class="main-content">
            <header class="header">
                <div class="header-left">
                    <h1>Gestion des devis</h1>
                </div>

                <div class="user-block">
                    <div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
                    <button class="logout-btn" onclick="confirmLogout()"><i class="fas fa-sign-out-alt"></i> Deconnexion</button>
                </div>
            </header>

            <section class="content">
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <?php foreach ($errors as $error): ?>
                    <div class="alert alert-error"><i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?></div>
                <?php endforeach; ?>

                <div class="stats">
                    <div class="stat-card">
                        <div>
                            <div>Total devis</div>
                            <div class="value"><?php echo (int)$totalDevis; ?></div>
                        </div>
                        <i class="fas fa-file-signature"></i>
                    </div>
                    <div class="stat-card">
                        <div>
                            <div>Devis valides</div>
                            <div class="value"><?php echo (int)$totalValides; ?></div>
                        </div>
                        <i class="fas fa-badge-check"></i>
                    </div>
                    <div class="stat-card">
                        <div>
                            <div>Devis rejetes</div>
                            <div class="value"><?php echo (int)$totalRejetes; ?></div>
                        </div>
                        <i class="fas fa-ban"></i>
                    </div>
                </div>

                <div class="filters">
                    <form method="get" class="filters-form">
                        <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Recherche: nom, email, telephone, entreprise">

                        <select name="service_type">
                            <option value="">Tous les types de service</option>
                            <?php foreach ($serviceTypes as $type): ?>
                                <option value="<?php echo htmlspecialchars($type); ?>" <?php echo $filterService === $type ? 'selected' : ''; ?>><?php echo htmlspecialchars($type); ?></option>
                            <?php endforeach; ?>
                        </select>

                        <select name="statut">
                            <option value="">Tous les statuts</option>
                            <option value="nouveau" <?php echo $filterStatut === 'nouveau' ? 'selected' : ''; ?>>Nouveau</option>
                            <option value="valide" <?php echo $filterStatut === 'valide' ? 'selected' : ''; ?>>Valide</option>
                            <option value="rejete" <?php echo $filterStatut === 'rejete' ? 'selected' : ''; ?>>Rejete</option>
                        </select>

                        <div style="display:flex; gap:8px;">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filtrer</button>
                            <a href="admin_devis.php" class="btn btn-light"><i class="fas fa-rotate-left"></i> Reset</a>
                        </div>
                    </form>
                </div>

                <div class="table-card">
                    <div class="table-head">
                        <div class="table-title">
                            <i class="fas fa-table"></i>
                            <span>Tableau des demandes de devis</span>
                        </div>
                        <div class="table-meta">Tri: plus recentes en premier</div>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>Client</th>
                                    <th>Service</th>
                                    <th>Objectif</th>
                                    <th>Budget</th>
                                    <th>Delai</th>
                                    <th>Statut</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($devisList)): ?>
                                <tr>
                                    <td colspan="9">Aucun devis trouve pour ce filtre.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($devisList as $devis): ?>
                                    <?php
                                    $statusClass = 'status-default';
                                    if ($devis['statut'] === 'nouveau') {
                                        $statusClass = 'status-nouveau';
                                    } elseif ($devis['statut'] === 'valide') {
                                        $statusClass = 'status-valide';
                                    } elseif ($devis['statut'] === 'rejete') {
                                        $statusClass = 'status-rejete';
                                    }

                                    $viewPayload = [
                                        'id' => (int)$devis['id'],
                                        'created_at' => (string)$devis['created_at'],
                                        'nom' => (string)$devis['nom'],
                                        'email' => (string)$devis['email'],
                                        'telephone' => (string)$devis['telephone'],
                                        'entreprise' => (string)$devis['entreprise'],
                                        'service_type' => (string)$devis['service_type'],
                                        'objectif' => (string)$devis['objectif'],
                                        'budget' => (string)$devis['budget'],
                                        'delai' => (string)$devis['delai'],
                                        'users_count' => (string)$devis['users_count'],
                                        'description' => (string)$devis['description'],
                                        'notes' => (string)$devis['notes'],
                                        'details_service' => (string)$devis['details_service'],
                                        'cahier_fichier' => (string)$devis['cahier_fichier'],
                                        'statut' => (string)$devis['statut'],
                                        'ip_address' => (string)$devis['ip_address'],
                                        'user_agent' => (string)$devis['user_agent'],
                                    ];
                                    $viewPayloadJson = htmlspecialchars(json_encode($viewPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
                                    ?>
                                    <tr>
                                        <td><span class="id-badge">#<?php echo (int)$devis['id']; ?></span></td>
                                        <td class="date-cell"><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($devis['created_at']))); ?></td>
                                        <td>
                                            <div class="client-card">
                                                <span class="client-name"><?php echo htmlspecialchars($devis['nom']); ?></span>
                                                <span class="client-meta"><?php echo htmlspecialchars($devis['email']); ?></span>
                                                <span class="client-meta"><?php echo htmlspecialchars($devis['telephone']); ?></span>
                                                <?php if (!empty($devis['entreprise'])): ?>
                                                    <span class="client-meta">Entreprise: <?php echo htmlspecialchars($devis['entreprise']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td><span class="service-pill"><?php echo htmlspecialchars($devis['service_type']); ?></span></td>
                                        <td><div class="truncate-2"><?php echo htmlspecialchars($devis['objectif']); ?></div></td>
                                        <td><strong><?php echo htmlspecialchars($devis['budget']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($devis['delai']); ?></td>
                                        <td><span class="status <?php echo $statusClass; ?>"><?php echo htmlspecialchars($devis['statut']); ?></span></td>
                                        <td>
                                            <button type="button" class="btn btn-primary js-open-view" data-view="<?php echo $viewPayloadJson; ?>">
                                                <i class="fas fa-eye"></i> Voir
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="pagination">
                        <div>
                            <?php if ($filteredTotal > 0): ?>
                                <?php
                                $start = $offset + 1;
                                $end = min($offset + $perPage, $filteredTotal);
                                ?>
                                Affichage <?php echo $start; ?>-<?php echo $end; ?> sur <?php echo $filteredTotal; ?> devis
                            <?php else: ?>
                                Aucun resultat
                            <?php endif; ?>
                        </div>
                        <div class="pagination-links">
                            <?php if ($page > 1): ?>
                                <a class="page-link" href="admin_devis.php?<?php echo htmlspecialchars($baseQuery !== '' ? $baseQuery . '&page=' . ($page - 1) : 'page=' . ($page - 1)); ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            <?php endif; ?>

                            <?php
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);
                            for ($p = $startPage; $p <= $endPage; $p++):
                            ?>
                                <a class="page-link <?php echo $p === $page ? 'active' : ''; ?>" href="admin_devis.php?<?php echo htmlspecialchars($baseQuery !== '' ? $baseQuery . '&page=' . $p : 'page=' . $p); ?>">
                                    <?php echo $p; ?>
                                </a>
                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                                <a class="page-link" href="admin_devis.php?<?php echo htmlspecialchars($baseQuery !== '' ? $baseQuery . '&page=' . ($page + 1) : 'page=' . ($page + 1)); ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <div class="view-modal" id="viewModal">
        <div class="view-modal-card">
            <div class="view-modal-header">
                <h3 id="viewModalTitle">Détails du devis</h3>
                <button type="button" class="view-modal-close" id="viewModalClose">&times;</button>
            </div>
            <div class="view-modal-body">
                <div class="view-field">
                    <label>ID</label>
                    <input class="view-input" id="viewId" readonly>
                </div>
                <div class="view-field">
                    <label>Date</label>
                    <input class="view-input" id="viewDate" readonly>
                </div>
                <div class="view-field">
                    <label>Nom</label>
                    <input class="view-input" id="viewNom" readonly>
                </div>
                <div class="view-field">
                    <label>Email</label>
                    <input class="view-input" id="viewEmail" readonly>
                </div>
                <div class="view-field">
                    <label>Téléphone</label>
                    <input class="view-input" id="viewTelephone" readonly>
                </div>
                <div class="view-field">
                    <label>Entreprise</label>
                    <input class="view-input" id="viewEntreprise" readonly>
                </div>
                <div class="view-field">
                    <label>Service</label>
                    <input class="view-input" id="viewService" readonly>
                </div>
                <div class="view-field">
                    <label>Statut</label>
                    <input class="view-input" id="viewStatut" readonly>
                </div>
                <div class="view-field">
                    <label>Objectif</label>
                    <input class="view-input" id="viewObjectif" readonly>
                </div>
                <div class="view-field">
                    <label>Budget</label>
                    <input class="view-input" id="viewBudget" readonly>
                </div>
                <div class="view-field">
                    <label>Délai</label>
                    <input class="view-input" id="viewDelai" readonly>
                </div>
                <div class="view-field">
                    <label>Nombre d'utilisateurs</label>
                    <input class="view-input" id="viewUsersCount" readonly>
                </div>
                <div class="view-field full">
                    <label>Description</label>
                    <textarea class="view-textarea" id="viewDescription" readonly></textarea>
                </div>
                <div class="view-field full">
                    <label>Notes</label>
                    <textarea class="view-textarea" id="viewNotes" readonly></textarea>
                </div>
                <div class="view-field full">
                    <label>Détails service</label>
                    <textarea class="view-textarea" id="viewDetails" readonly></textarea>
                </div>
                <div class="view-field full">
                    <label>Cahier des charges</label>
                    <a class="view-file" id="viewCahier" href="#" target="_blank" style="display:none;">
                        <i class="fas fa-paperclip"></i> Voir cahier
                    </a>
                    <span id="viewCahierEmpty" class="client-meta">Aucun fichier</span>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const viewModal = document.getElementById('viewModal');
            const viewModalClose = document.getElementById('viewModalClose');
            const viewFields = {
                id: document.getElementById('viewId'),
                date: document.getElementById('viewDate'),
                nom: document.getElementById('viewNom'),
                email: document.getElementById('viewEmail'),
                telephone: document.getElementById('viewTelephone'),
                entreprise: document.getElementById('viewEntreprise'),
                service: document.getElementById('viewService'),
                statut: document.getElementById('viewStatut'),
                objectif: document.getElementById('viewObjectif'),
                budget: document.getElementById('viewBudget'),
                delai: document.getElementById('viewDelai'),
                usersCount: document.getElementById('viewUsersCount'),
                description: document.getElementById('viewDescription'),
                notes: document.getElementById('viewNotes'),
                details: document.getElementById('viewDetails'),
                cahier: document.getElementById('viewCahier'),
                cahierEmpty: document.getElementById('viewCahierEmpty')
            };

            function closeViewModal() {
                viewModal.classList.remove('show');
            }

            viewModalClose.addEventListener('click', closeViewModal);
            viewModal.addEventListener('click', function(e) {
                if (e.target === viewModal) closeViewModal();
            });

            document.querySelectorAll('.js-open-view').forEach((btn) => {
                btn.addEventListener('click', function() {
                    const raw = this.dataset.view || '{}';
                    let data = {};
                    try {
                        data = JSON.parse(raw);
                    } catch (e) {
                        data = {};
                    }

                    viewFields.id.value = data.id || '';
                    viewFields.date.value = data.created_at || '';
                    viewFields.nom.value = data.nom || '';
                    viewFields.email.value = data.email || '';
                    viewFields.telephone.value = data.telephone || '';
                    viewFields.entreprise.value = data.entreprise || '';
                    viewFields.service.value = data.service_type || '';
                    viewFields.statut.value = data.statut || '';
                    viewFields.objectif.value = data.objectif || '';
                    viewFields.budget.value = data.budget || '';
                    viewFields.delai.value = data.delai || '';
                    viewFields.usersCount.value = data.users_count || '';
                    viewFields.description.value = data.description || '';
                    viewFields.notes.value = data.notes || '';

                    let detailsText = '';
                    if (data.details_service) {
                        try {
                            const parsed = JSON.parse(data.details_service);
                            if (parsed && typeof parsed === 'object') {
                                detailsText = Object.keys(parsed).map((key) => {
                                    let value = parsed[key];
                                    if (Array.isArray(value)) {
                                        value = value.join(', ');
                                    }
                                    if (value === null || value === undefined || value === '') {
                                        return null;
                                    }
                                    return key + ': ' + value;
                                }).filter(Boolean).join('\n');
                            } else {
                                detailsText = String(data.details_service);
                            }
                        } catch (e) {
                            detailsText = String(data.details_service);
                        }
                    }
                    viewFields.details.value = detailsText;

                    if (data.cahier_fichier) {
                        viewFields.cahier.href = data.cahier_fichier;
                        viewFields.cahier.style.display = 'inline-flex';
                        viewFields.cahierEmpty.style.display = 'none';
                    } else {
                        viewFields.cahier.style.display = 'none';
                        viewFields.cahierEmpty.style.display = 'inline';
                    }

                    viewModal.classList.add('show');
                });
            });
        });

        function confirmLogout() {
            Swal.fire({
                title: 'Deconnexion',
                text: 'Voulez-vous vraiment vous deconnecter ?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Oui',
                cancelButtonText: 'Annuler'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'logout.php';
                }
            });
        }
    </script>
</body>
</html>
