<?php
require_once 'config.php';
require_once 'mail_config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$pdo = getConnection();
$errors = [];
$success = '';
$userName = $_SESSION['user_name'] ?? 'Administrateur';

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS demandes_stage (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL UNIQUE,
            nom_prenom VARCHAR(150) NOT NULL,
            email VARCHAR(150) NOT NULL,
            telephone VARCHAR(40) DEFAULT NULL,
            date_naissance DATE DEFAULT NULL,
            lieu_naissance VARCHAR(120) DEFAULT NULL,
            adresse VARCHAR(255) DEFAULT NULL,
            etablissement VARCHAR(180) DEFAULT NULL,
            filiere VARCHAR(180) DEFAULT NULL,
            niveau VARCHAR(80) DEFAULT NULL,
            type_stage VARCHAR(30) DEFAULT NULL,
            stage_debut DATE DEFAULT NULL,
            stage_fin DATE DEFAULT NULL,
            duree_semaines INT DEFAULT NULL,
            domaine VARCHAR(120) DEFAULT NULL,
            lettre_motivation TEXT,
            cv_path VARCHAR(255) DEFAULT NULL,
            reco_path VARCHAR(255) DEFAULT NULL,
            intro_path VARCHAR(255) DEFAULT NULL,
            statut VARCHAR(30) NOT NULL DEFAULT 'soumis',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            last_submitted_at DATETIME DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $alterQueries = [
        "ALTER TABLE demandes_stage ADD COLUMN admin_passage_date DATE NULL",
        "ALTER TABLE demandes_stage ADD COLUMN admin_decision_note TEXT NULL",
        "ALTER TABLE demandes_stage ADD COLUMN processed_by INT NULL",
        "ALTER TABLE demandes_stage ADD COLUMN processed_at DATETIME NULL",
        "ALTER TABLE demandes_stage ADD COLUMN type_stage VARCHAR(30) DEFAULT NULL",
    ];
    foreach ($alterQueries as $query) {
        try {
            $pdo->exec($query);
        } catch (PDOException $e) {
            // Colonne existe deja.
        }
    }
} catch (PDOException $e) {
    $errors[] = "Erreur d'initialisation de la table des demandes de stage.";
    error_log("admin_stage init error: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['stage_action']) && $_POST['stage_action'] === 'decide') {
    $demandeId = (int)($_POST['demande_id'] ?? 0);
    $decision = trim((string)($_POST['decision'] ?? ''));
    $passageDate = trim((string)($_POST['passage_date'] ?? ''));
    $note = trim((string)($_POST['decision_note'] ?? ''));

    if ($demandeId <= 0) {
        $errors[] = "Demande invalide.";
    }
    if (!in_array($decision, ['accepte', 'rejete'], true)) {
        $errors[] = "Decision invalide.";
    }
    if ($decision === 'accepte' && $passageDate === '') {
        $errors[] = "La date de passage est obligatoire pour une acceptation.";
    }
    if ($decision === 'accepte' && $note === '') {
        $errors[] = "Le message est obligatoire pour une acceptation.";
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $fetchStmt = $pdo->prepare("
                SELECT ds.id, ds.user_id, ds.nom_prenom, ds.email, u.nom AS user_nom, u.email AS user_email
                FROM demandes_stage ds
                LEFT JOIN utilisateurs u ON u.id = ds.user_id
                WHERE ds.id = ?
                LIMIT 1
            ");
            $fetchStmt->execute([$demandeId]);
            $demande = $fetchStmt->fetch(PDO::FETCH_ASSOC);

            if (!$demande) {
                throw new RuntimeException("Demande introuvable.");
            }

            $updateStmt = $pdo->prepare("
                UPDATE demandes_stage
                SET statut = ?, admin_passage_date = ?, admin_decision_note = ?, processed_by = ?, processed_at = NOW()
                WHERE id = ?
            ");
            $storedDate = $decision === 'accepte' ? $passageDate : null;
            $updateStmt->execute([$decision, $storedDate, $note !== '' ? $note : null, (int)$_SESSION['user_id'], $demandeId]);

            if (!empty($demande['user_id'])) {
                $setRole = $pdo->prepare("UPDATE utilisateurs SET role = 'stagiaire', date_modification = NOW() WHERE id = ?");
                $setRole->execute([(int)$demande['user_id']]);
            }

            $targetEmail = (string)($demande['user_email'] ?: $demande['email']);
            $targetName = (string)($demande['user_nom'] ?: $demande['nom_prenom']);
            $mailSent = false;
            if ($targetEmail !== '') {
                $mailDate = $decision === 'accepte' ? $passageDate : ($passageDate !== '' ? $passageDate : 'Non requis');
                $mailSent = sendStageDecisionEmail($targetEmail, $targetName, $decision, $mailDate, $note);
            }

            $pdo->commit();
            $success = $mailSent
                ? "Decision enregistree et email envoye avec succes."
                : "Decision enregistree, mais l'email n'a pas pu etre envoye.";
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e->getMessage();
            error_log("admin_stage decide error: " . $e->getMessage());
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['stage_action']) && $_POST['stage_action'] === 'add_stagiaire') {
    $demandeId = (int)($_POST['demande_id'] ?? 0);
    if ($demandeId <= 0) {
        $errors[] = "Demande invalide pour ajout de stagiaire.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM demandes_stage WHERE id = ? LIMIT 1");
            $stmt->execute([$demandeId]);
            $demande = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$demande) {
                throw new RuntimeException("Demande introuvable.");
            }

            $nomComplet = trim((string)$demande['nom_prenom']);
            $parts = preg_split('/\s+/', $nomComplet, -1, PREG_SPLIT_NO_EMPTY);
            $nom = $parts[0] ?? $nomComplet;
            $prenom = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : '';

            $dateDebut = !empty($demande['stage_debut']) ? (string)$demande['stage_debut'] : date('Y-m-d');
            $dateFin = !empty($demande['stage_fin']) ? (string)$demande['stage_fin'] : null;
            $ecole = !empty($demande['etablissement']) ? (string)$demande['etablissement'] : 'Non renseigne';
            $specialite = !empty($demande['filiere']) ? (string)$demande['filiere'] : (string)$demande['domaine'];
            $description = (string)$demande['lettre_motivation'];

            $check = $pdo->prepare("SELECT id FROM stagiaires WHERE nom_complet = ? AND date_debut <=> ? AND date_fin <=> ? LIMIT 1");
            $check->execute([$nomComplet, $dateDebut, $dateFin]);
            $exists = $check->fetchColumn();

            if ($exists) {
                $_SESSION['success'] = "Ce stagiaire est deja dans la liste.";
                header('Location: admin_stagiaires.php');
                exit();
            }

            $photo = 'assets/images/Stagiaire/default.jpg';
            $insert = $pdo->prepare("INSERT INTO stagiaires 
                (nom_complet, nom, prenom, photo, ecole, statut, date_debut, date_fin, performance, specialite, description, is_active, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
            $insert->execute([
                $nomComplet,
                $nom,
                $prenom,
                $photo,
                $ecole,
                'termine',
                $dateDebut,
                $dateFin,
                0,
                $specialite,
                $description,
                1
            ]);

            $_SESSION['success'] = "Stagiaire ajoute avec succes.";
            header('Location: admin_stagiaires.php');
            exit();
        } catch (Throwable $e) {
            $errors[] = "Impossible d'ajouter le stagiaire: " . $e->getMessage();
        }
    }
}

$demandes = [];
try {
    $stmt = $pdo->query("
        SELECT ds.*, u.nom AS user_nom, u.email AS user_email
        FROM demandes_stage ds
        LEFT JOIN utilisateurs u ON u.id = ds.user_id
        ORDER BY ds.updated_at DESC
    ");
    $demandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = "Impossible de charger les demandes de stage.";
    error_log("admin_stage list error: " . $e->getMessage());
}

$stats = ['total' => 0, 'soumis' => 0, 'mis_a_jour' => 0, 'accepte' => 0, 'rejete' => 0];
foreach ($demandes as $d) {
    $stats['total']++;
    $s = (string)$d['statut'];
    if (isset($stats[$s])) {
        $stats[$s]++;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demandes de stage - Admin Ghostroar</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', 'Century Gothic', sans-serif;
        }

        :root {
            --primary-color: #0ea603;
            --primary-dark: #0a7d02;
            --primary-light: #10c408;
            --primary-transparent: rgba(14, 166, 3, 0.1);
            --sidebar-width: 260px;
            --header-height: 70px;
            --transition-speed: 0.3s;
            --shadow-sm: 0 2px 4px rgba(0, 0, 0, 0.04);
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            --shadow-hover: 0 8px 20px rgba(0, 0, 0, 0.12);
            --border-color: #e9edf2;
            --bg-light: #f8fafd;
            --text-primary: #1e293b;
            --text-secondary: #475569;
            --text-muted: #64748b;
        }

        body {
            background-color: #f0f4f9;
            color: var(--text-primary);
            overflow-x: hidden;
        }

        /* Container principal */
        .dashboard-container {
            display: flex;
            min-height: 100vh;
            min-width: 0;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--primary-color), #0b8a02);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: width var(--transition-speed);
            z-index: 1000;
            box-shadow: 4px 0 12px rgba(0, 0, 0, 0.1);
        }

        .sidebar-header {
            padding: 28px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.15);
        }

        .sidebar-header h2 {
            color: white;
            font-size: 26px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .sidebar-header p {
            font-size: 12px;
            opacity: 0.8;
            letter-spacing: 0.3px;
        }

        .sidebar-menu {
            padding: 20px 0;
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
            padding: 14px 24px;
            color: white;
            text-decoration: none;
            transition: all 0.2s ease;
            border-left: 4px solid transparent;
            font-weight: 500;
            font-size: 15px;
        }

        .sidebar-menu a:hover {
            background-color: rgba(255, 255, 255, 0.12);
            border-left: 4px solid white;
        }

        .sidebar-menu a.active {
            background-color: rgba(255, 255, 255, 0.18);
            border-left: 4px solid white;
            font-weight: 600;
        }

        .sidebar-menu i {
            width: 26px;
            margin-right: 16px;
            font-size: 18px;
        }

        /* Contenu principal */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            transition: margin-left var(--transition-speed);
            min-width: 0;
            width: calc(100% - var(--sidebar-width));
        }

        /* Header */
        .header {
            background-color: white;
            height: var(--header-height);
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 32px;
            gap: 12px;
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 1px solid var(--border-color);
        }

        .header-left {
            flex: 1;
            min-width: 0;
        }

        .header-left h1 {
            color: var(--primary-color);
            font-size: 24px;
            font-weight: 600;
            letter-spacing: -0.3px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
            min-width: 0;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            position: relative;
            padding: 5px 10px;
            border-radius: 40px;
            background-color: var(--bg-light);
            min-width: 0;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
            box-shadow: 0 2px 8px rgba(14, 166, 3, 0.3);
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 14px;
        }

        .user-role {
            font-size: 11px;
            color: var(--text-muted);
            background-color: var(--primary-transparent);
            padding: 3px 10px;
            border-radius: 20px;
            text-align: center;
            font-weight: 500;
        }

        .logout-btn {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border: none;
            padding: 9px 22px;
            border-radius: 40px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            font-size: 14px;
            box-shadow: 0 4px 10px rgba(14, 166, 3, 0.2);
            white-space: nowrap;
            flex-shrink: 0;
        }

        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(14, 166, 3, 0.3);
        }

        /* Contenu principal */
        .stage-content {
            padding: 30px 32px;
        }

        /* Messages d'alerte */
        .alert {
            padding: 16px 22px;
            border-radius: 12px;
            margin-bottom: 28px;
            display: flex;
            align-items: center;
            gap: 14px;
            animation: slideIn 0.4s ease;
            border: 1px solid transparent;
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
            background-color: #e6f7e6;
            color: #0a5e0a;
            border-color: #b8e0b8;
        }

        .alert-error {
            background-color: #fee9e9;
            color: #a32626;
            border-color: #f5c2c2;
        }

        .alert i {
            font-size: 22px;
        }

        /* Statistiques */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 22px;
            margin-bottom: 32px;
        }

        .stat-card {
            background-color: white;
            border-radius: 18px;
            padding: 22px;
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 16px;
            transition: all 0.25s ease;
            border: 1px solid var(--border-color);
            min-width: 0;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-hover);
        }

        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            color: white;
        }

        .stat-icon.total { background: linear-gradient(145deg, #6c757d, #5a6268); }
        .stat-icon.soumis { background: linear-gradient(145deg, #17a2b8, #138496); }
        .stat-icon.mis_a_jour { background: linear-gradient(145deg, #ffc107, #e0a800); }
        .stat-icon.accepte { background: linear-gradient(145deg, #28a745, #1e7e34); }
        .stat-icon.rejete { background: linear-gradient(145deg, #dc3545, #bd2130); }

        .stat-info h3 {
            font-size: 13px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 6px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .stat-number {
            font-size: 30px;
            font-weight: 700;
            color: var(--text-primary);
            line-height: 1.2;
        }

        /* Section principale */
        .main-section {
            background-color: white;
            border-radius: 24px;
            padding: 24px 0;
            box-shadow: var(--shadow);
            border: 1px solid var(--border-color);
            overflow: hidden;
        }

        .section-title {
            color: var(--primary-color);
            font-size: 20px;
            margin: 0 24px 16px 24px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
        }

        /* Table des demandes - DESIGN PROFESSIONNEL */
        .table-container {
            overflow: auto;
            max-height: calc(100vh - 320px);
            border-radius: 16px;
            margin: 0 16px;
            border: 1px solid #eef2f6;
            background: white;
            scrollbar-width: thin;
            scrollbar-color: transparent transparent;
        }

        .table-container:hover {
            scrollbar-color: #aeb7c2 transparent;
        }

        .table-container::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }

        .table-container::-webkit-scrollbar-track {
            background: transparent;
        }

        .table-container::-webkit-scrollbar-thumb {
            background: transparent;
            border-radius: 999px;
        }

        .table-container:hover::-webkit-scrollbar-thumb {
            background: #aeb7c2;
        }

        .table-container:hover::-webkit-scrollbar-thumb:hover {
            background: #98a2af;
        }

        .demandes-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
            font-size: 14px;
        }

        .demandes-table thead tr {
            background: linear-gradient(0deg, #f4f7fc, #ffffff);
            border-bottom: 2px solid #dde3e9;
        }

        .demandes-table th {
            padding: 18px 16px;
            text-align: left;
            font-weight: 700;
            color: #1e2b3c;
            font-size: 12.5px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            background-color: #f9fcff;
            white-space: nowrap;
            border-bottom: 1px solid #dde3e9;
        }

        .demandes-table td {
            padding: 18px 16px;
            border-bottom: none;
            vertical-align: middle;
            color: #000000;
            background-color: white;
            font-size: 15px;
        }

        .demandes-table tbody tr {
            transition: background-color 0.15s ease;
        }

        .demandes-table tbody tr:hover td {
            background-color: #f2f8ff;
        }

        .demandes-table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Colonnes spécifiques */
        .demandes-table th:nth-child(1) { min-width: 220px; }
        .demandes-table th:nth-child(2) { min-width: 240px; }
        .demandes-table th:nth-child(3) { min-width: 250px; }
        .demandes-table th:nth-child(4) { min-width: 180px; }
        .demandes-table th:nth-child(5) { min-width: 130px; text-align: center; }

        /* Contenu des cellules */
        .hover-cell {
            position: relative;
            display: inline-flex;
            flex-direction: column;
            gap: 6px;
        }

        .hover-cell.hover-right .hover-card {
            left: auto;
            right: 0;
        }

        .hover-main {
            display: inline-flex;
            align-items: center;
            justify-content: flex-start;
            padding: 0;
            border: none;
            border-radius: 0;
            background: transparent;
            color: #000000;
            font-weight: 700;
            font-size: 15px;
            line-height: 1.2;
            white-space: normal;
            word-break: break-word;
            text-align: left;
            max-width: 100%;
            text-decoration: none;
        }

        .hover-main:hover {
            color: #000000;
        }

        .hover-main.muted {
            color: #000000;
            font-weight: 600;
            opacity: 0.8;
        }

        .hover-card {
            position: absolute;
            top: calc(100% + 8px);
            left: 0;
            min-width: 250px;
            max-width: min(360px, calc(100vw - 40px));
            background: #ffffff;
            border: 1px solid #d8e3ee;
            border-radius: 10px;
            box-shadow: 0 12px 28px rgba(15, 31, 48, 0.15);
            padding: 10px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transform: translateY(6px);
            transition: opacity 0.15s ease, transform 0.15s ease;
            z-index: 60;
        }

        .hover-cell:hover .hover-card,
        .hover-cell:focus-within .hover-card {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
            transform: translateY(0);
        }

        .hover-title {
            font-size: 12px;
            font-weight: 700;
            color: #33485d;
            margin-bottom: 2px;
        }

        .hover-item {
            font-size: 14px;
            color: #000000;
            line-height: 1.4;
            word-break: break-word;
            overflow-wrap: anywhere;
            white-space: normal;
        }

        .hover-item strong {
            color: #24374a;
            font-weight: 700;
        }

        .candidat-name {
            font-weight: 700;
            color: #0f1824;
            font-size: 15px;
        }

        .table-cell {
            color: #000000;
            font-weight: 500;
            font-size: 14px;
        }

        .table-cell.muted {
            color: #000000;
            font-style: italic;
            font-weight: 400;
            opacity: 0.8;
        }

        /* Documents */
        .doc-links {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .doc-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 8px;
            padding: 8px 10px;
            background-color: transparent;
            border-radius: 10px;
            border: none;
        }

        .doc-label {
            font-size: 13px;
            font-weight: 700;
            color: #000000;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .doc-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            background-color: #e8f7e8;
            color: #0b7a0b;
            border: none;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .doc-main-link {
            text-decoration: none;
            max-width: 100%;
        }

        .doc-main-link:hover {
            color: #000000;
        }

        .doc-link:hover {
            color: #0a630a;
            background-color: #dcf2dc;
            text-decoration: underline;
        }

        .no-doc {
            color: #8a9cb0;
            font-size: 12px;
            font-style: italic;
            padding: 6px 0;
        }

        /* Badges de statut */
        .status-badge {
            padding: 6px 14px;
            border-radius: 40px;
            font-size: 11px;
            font-weight: 700;
            display: inline-block;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: 1px solid transparent;
        }

        .status-badge.soumis {
            background-color: rgba(23, 162, 184, 0.08);
            color: #117a8b;
            border-color: rgba(23, 162, 184, 0.3);
        }

        .status-badge.mis_a_jour {
            background-color: rgba(255, 193, 7, 0.08);
            color: #b78c0c;
            border-color: rgba(255, 193, 7, 0.3);
        }

        .status-badge.accepte {
            background-color: rgba(40, 167, 69, 0.08);
            color: #1b6b2b;
            border-color: rgba(40, 167, 69, 0.3);
        }

        .status-badge.rejete {
            background-color: rgba(220, 53, 69, 0.08);
            color: #a71d2a;
            border-color: rgba(220, 53, 69, 0.3);
        }

        /* Informations de traitement */
        .traitement-info {
            margin-top: 8px;
            font-size: 11px;
            color: #758a9e;
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .traitement-info span {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .traitement-info i {
            color: var(--primary-color);
            font-size: 10px;
        }

        /* Bouton d'action 3 points */
        .action-btn-container {
            display: flex;
            justify-content: center;
            gap: 8px;
        }

        .btn-view {
            border: none;
            background: #0ea603;
            color: #fff;
            padding: 8px 12px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }

        .btn-view:hover {
            background: #0a7d02;
            transform: translateY(-1px);
        }

        .action-toggle {
            width: 38px;
            height: 38px;
            border: none;
            border-radius: 12px;
            background-color: #f0f4fa;
            color: #4f6f8f;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
        }

        .action-toggle:hover {
            background-color: var(--primary-transparent);
            color: var(--primary-color);
            transform: scale(1.05);
        }

        /* Menu d'action */
        .action-menu {
            position: absolute;
            right: 20px;
            background: white;
            border: 1px solid #e0e8f0;
            border-radius: 14px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
            min-width: 160px;
            z-index: 50;
            display: none;
            overflow: hidden;
        }

        .action-menu.show {
            display: block;
        }

        .action-menu button {
            width: 100%;
            border: none;
            background: white;
            color: #2c3e50;
            text-align: left;
            padding: 12px 16px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.1s ease;
            border-bottom: 1px solid #f0f0f0;
        }

        .action-menu button:last-child {
            border-bottom: none;
        }

        .action-menu button:hover {
            background: #f5f9ff;
        }

        .action-menu .btn-accept:hover {
            color: #1f8b4c;
            background-color: #e8f7e8;
        }

        .action-menu .btn-reject:hover {
            color: #c82333;
            background-color: #fee9e9;
        }

        .action-menu .btn-stagiaire:hover {
            color: #0a7d02;
            background-color: #e9f9e8;
        }

        /* Modal de consultation */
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
            z-index: 9998;
            padding: 20px;
        }

        .view-modal.show {
            opacity: 1;
            visibility: visible;
        }

        .view-modal-card {
            background: #fff;
            border-radius: 16px;
            width: min(980px, 100%);
            max-height: 90vh;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(15, 23, 42, 0.25);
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

        /* Modal de décision */
        .decision-modal {
            position: fixed;
            inset: 0;
            background: rgba(10, 20, 30, 0.6);
            backdrop-filter: blur(4px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            padding: 20px;
        }

        .decision-modal.show {
            display: flex;
        }

        .decision-modal-card {
            background: white;
            width: 100%;
            max-width: 540px;
            border-radius: 28px;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.4);
            overflow: hidden;
            animation: modalPop 0.3s ease;
        }

        @keyframes modalPop {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .decision-modal-header {
            padding: 20px 24px;
            background: #f9fcff;
            border-bottom: 1px solid #eef2f6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .decision-modal-header h3 {
            font-size: 18px;
            color: #1a2b3c;
            font-weight: 700;
        }

        .decision-modal-close {
            border: none;
            background: transparent;
            font-size: 24px;
            line-height: 1;
            cursor: pointer;
            color: #8f9fb1;
            transition: color 0.2s;
        }

        .decision-modal-close:hover {
            color: #dc3545;
        }

        .decision-modal-body {
            padding: 24px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .modal-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .modal-field label {
            font-size: 13px;
            font-weight: 700;
            color: #3b4d62;
            letter-spacing: 0.3px;
        }

        .form-input,
        .form-textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e8f0;
            border-radius: 14px;
            font-size: 14px;
            transition: all 0.2s ease;
            background-color: #fafcff;
            font-family: inherit;
        }

        .form-input:focus,
        .form-textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            background-color: white;
            box-shadow: 0 0 0 4px rgba(14, 166, 3, 0.1);
        }

        .decision-modal-footer {
            padding: 18px 24px;
            border-top: 1px solid #eef2f6;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        .btn-cancel {
            background: #f0f4fa;
            color: #506680;
            border: none;
            padding: 12px 20px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-cancel:hover {
            background: #e1e8f2;
        }

        .btn-submit {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border: none;
            padding: 12px 26px;
            border-radius: 40px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 6px 14px rgba(14, 166, 3, 0.25);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 22px rgba(14, 166, 3, 0.35);
        }

        /* Aucune demande */
        .no-demandes {
            text-align: center;
            padding: 60px 20px;
            color: #8a9cb0;
        }

        .no-demandes i {
            font-size: 56px;
            margin-bottom: 20px;
            color: #d0ddea;
        }

        .no-demandes h3 {
            font-size: 20px;
            margin-bottom: 10px;
            color: #3b4d62;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 992px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .header {
                padding: 0 16px;
            }

            .header-right {
                gap: 10px;
            }

            .logout-btn {
                padding: 8px 14px;
                font-size: 13px;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 80px;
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
                padding: 18px 0;
            }
            
            .sidebar-menu i {
                margin-right: 0;
                font-size: 22px;
            }
            
            .main-content {
                margin-left: 80px;
            }
            
            .header {
                padding: 0 18px;
            }
            
            .header-left h1 {
                font-size: 20px;
            }
            
            .user-info {
                display: none;
            }

            .user-profile {
                padding: 4px;
                background: transparent;
            }

            .stage-content {
                padding: 20px 16px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .sidebar {
                width: 0;
                overflow: hidden;
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }

            .user-profile {
                display: none;
            }

            .header-left h1 {
                font-size: 18px;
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
                    <li><a href="admin_utilisateurs.php"><i class="fas fa-users"></i> <span>Utilisateurs</span></a></li>
                    <li><a href="admin_stagiaires.php"><i class="fas fa-user-graduate"></i> <span>Stagiaires</span></a></li>
                    <li><a href="admin_stage.php" class="active"><i class="fas fa-file-signature"></i> <span>Demandes stage</span></a></li>
                    <li><a href="admin_devis.php"><i class="fas fa-file-invoice-dollar"></i> <span>Devis</span></a></li>
                    <li><a href="admin_articles.php"><i class="fas fa-newspaper"></i> <span>Articles</span></a></li>
                </ul>
            </nav>
        </aside>

        <!-- Contenu principal -->
        <main class="main-content">
            <!-- Header -->
            <header class="header">
                <div class="header-left">
                    <h1>Demandes de stage</h1>
                </div>
                
                <div class="header-right">
                    <div class="user-profile">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($userName, 0, 1)); ?>
                        </div>
                        <div class="user-info">
                            <span class="user-name"><?php echo htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="user-role">Administrateur</span>
                        </div>
                    </div>
                    
                    <button class="logout-btn" onclick="confirmLogout()">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </button>
                </div>
            </header>

            <!-- Contenu principal -->
            <div class="stage-content">
                <!-- Messages d'alerte -->
                <?php if ($success !== ''): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div>
                            <?php foreach ($errors as $error): ?>
                                <p><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Statistiques -->
                <section class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon total">
                            <i class="fas fa-file-signature"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Total</h3>
                            <div class="stat-number"><?php echo (int)$stats['total']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon soumis">
                            <i class="fas fa-paper-plane"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Soumis</h3>
                            <div class="stat-number"><?php echo (int)$stats['soumis']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon mis_a_jour">
                            <i class="fas fa-sync-alt"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Mis à jour</h3>
                            <div class="stat-number"><?php echo (int)$stats['mis_a_jour']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon accepte">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Acceptés</h3>
                            <div class="stat-number"><?php echo (int)$stats['accepte']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon rejete">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <div class="stat-info">
                            <h3>Rejetés</h3>
                            <div class="stat-number"><?php echo (int)$stats['rejete']; ?></div>
                        </div>
                    </div>
                </section>

                <!-- Liste des demandes -->
                <section class="main-section">
                    <h2 class="section-title">
                        <i class="fas fa-list"></i> Liste des demandes de stage
                    </h2>
                    
                    <?php if (empty($demandes)): ?>
                        <div class="no-demandes">
                            <i class="fas fa-file-signature"></i>
                            <h3>Aucune demande de stage</h3>
                            <p>Il n'y a pas encore de demandes de stage dans le système.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-container">
                            <table class="demandes-table">
                                <thead>
                                    <tr>
                                        <th>Candidat</th>
                                        <th>Type et informations académiques</th>
                                        <th>Documents</th>
                                        <th>Statut</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($demandes as $d): ?>
                                    <?php
                                        $viewPayload = [
                                            'id' => (int)$d['id'],
                                            'nom_prenom' => (string)$d['nom_prenom'],
                                            'email' => (string)($d['user_email'] ?: $d['email']),
                                            'telephone' => (string)$d['telephone'],
                                            'date_naissance' => (string)$d['date_naissance'],
                                            'lieu_naissance' => (string)$d['lieu_naissance'],
                                            'adresse' => (string)$d['adresse'],
                                            'etablissement' => (string)$d['etablissement'],
                                            'filiere' => (string)$d['filiere'],
                                            'niveau' => (string)$d['niveau'],
                                            'type_stage' => (string)$d['type_stage'],
                                            'stage_debut' => (string)$d['stage_debut'],
                                            'stage_fin' => (string)$d['stage_fin'],
                                            'duree_semaines' => (string)$d['duree_semaines'],
                                            'domaine' => (string)$d['domaine'],
                                            'lettre_motivation' => (string)$d['lettre_motivation'],
                                            'cv_path' => (string)$d['cv_path'],
                                            'reco_path' => (string)$d['reco_path'],
                                            'intro_path' => (string)$d['intro_path'],
                                            'statut' => (string)$d['statut'],
                                            'created_at' => (string)$d['created_at'],
                                            'updated_at' => (string)$d['updated_at'],
                                            'last_submitted_at' => (string)$d['last_submitted_at'],
                                            'admin_passage_date' => (string)$d['admin_passage_date'],
                                            'admin_decision_note' => (string)$d['admin_decision_note'],
                                        ];
                                        $viewPayloadJson = htmlspecialchars(json_encode($viewPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="hover-cell">
                                                <span class="hover-main">
                                                    <?php echo htmlspecialchars((string)$d['nom_prenom'], ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                                <div class="hover-card">
                                                    <!-- <div class="hover-title">Coordonnées candidat</div> -->
                                                    <div class="hover-item"><strong>Email:</strong> <?php echo htmlspecialchars((string)($d['user_email'] ?: $d['email']), ENT_QUOTES, 'UTF-8'); ?></div>
                                                    <div class="hover-item"><strong>Téléphone:</strong> <?php echo !empty($d['telephone']) ? htmlspecialchars((string)$d['telephone'], ENT_QUOTES, 'UTF-8') : 'Non renseigné'; ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="hover-cell">
                                                <?php
                                                    $typeStageValue = (string)($d['type_stage'] ?? '');
                                                    if ($typeStageValue === 'academique') {
                                                        $typeStageLabel = 'Stage académique';
                                                    } elseif ($typeStageValue === 'professionnel') {
                                                        $typeStageLabel = 'Stage professionnel';
                                                    } else {
                                                        $typeStageLabel = 'Type non renseigné';
                                                    }
                                                ?>
                                                <span class="table-cell"><?php echo htmlspecialchars($typeStageLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                                                <span class="hover-main <?php echo empty($d['domaine']) ? 'muted' : ''; ?>">
                                                    <?php echo !empty($d['domaine']) ? htmlspecialchars((string)$d['domaine'], ENT_QUOTES, 'UTF-8') : 'Domaine non renseigné'; ?>
                                                </span>
                                                <div class="hover-card">
                                                    <!-- <div class="hover-title">Détails académiques</div> -->
                                                    <div class="hover-item"><strong>Type de stage:</strong> <?php echo htmlspecialchars($typeStageLabel, ENT_QUOTES, 'UTF-8'); ?></div>
                                                    <div class="hover-item"><strong>Établissement:</strong> <?php echo !empty($d['etablissement']) ? htmlspecialchars((string)$d['etablissement'], ENT_QUOTES, 'UTF-8') : 'Non renseigné'; ?></div>
                                                    <div class="hover-item"><strong>Filière:</strong> <?php echo !empty($d['filiere']) ? htmlspecialchars((string)$d['filiere'], ENT_QUOTES, 'UTF-8') : 'Non renseignée'; ?></div>
                                                    <div class="hover-item"><strong>Niveau:</strong> <?php echo !empty($d['niveau']) ? htmlspecialchars((string)$d['niveau'], ENT_QUOTES, 'UTF-8') : 'Non renseigné'; ?></div>
                                                    <div class="hover-item"><strong>Début:</strong> <?php echo !empty($d['stage_debut']) ? htmlspecialchars((string)$d['stage_debut'], ENT_QUOTES, 'UTF-8') : 'Non renseigné'; ?></div>
                                                    <div class="hover-item"><strong>Fin:</strong> <?php echo !empty($d['stage_fin']) ? htmlspecialchars((string)$d['stage_fin'], ENT_QUOTES, 'UTF-8') : 'Non renseignée'; ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="hover-cell hover-right">
                                                <?php if (!empty($d['reco_path'])): ?>
                                                    <a href="<?php echo htmlspecialchars((string)$d['reco_path'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" class="hover-main doc-main-link">Lettre de recommandation</a>
                                                <?php else: ?>
                                                    <span class="hover-main muted">Lettre de recommandation absente</span>
                                                <?php endif; ?>
                                                <div class="hover-card">
                                                    <!-- <div class="hover-title">Documents disponibles</div> -->
                                                    <div class="doc-links">
                                                        <div class="doc-row">
                                                            <span class="doc-label">CV</span>
                                                            <?php if (!empty($d['cv_path'])): ?>
                                                                <a href="<?php echo htmlspecialchars((string)$d['cv_path'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" class="doc-link">Voir</a>
                                                            <?php else: ?>
                                                                <span class="table-cell muted">CV absent</span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="doc-row">
                                                            <span class="doc-label">Recommandation</span>
                                                            <?php if (!empty($d['reco_path'])): ?>
                                                                <a href="<?php echo htmlspecialchars((string)$d['reco_path'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" class="doc-link">Voir</a>
                                                            <?php else: ?>
                                                                <span class="table-cell muted">Recommandation absente</span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="doc-row">
                                                            <span class="doc-label">Introduction</span>
                                                            <?php if (!empty($d['intro_path'])): ?>
                                                                <a href="<?php echo htmlspecialchars((string)$d['intro_path'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" class="doc-link">Voir</a>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="hover-cell hover-right">
                                                <span class="hover-main">Statut</span>
                                                <div class="hover-card">
                                                    <!-- <div class="hover-title">Détails du statut</div> -->
                                                    <?php $statut = (string)$d['statut']; ?>
                                                    <div class="hover-item"><strong>Statut actuel:</strong>
                                                        <?php
                                                        switch ($statut) {
                                                            case 'soumis': echo 'Soumis'; break;
                                                            case 'mis_a_jour': echo 'Mis à jour'; break;
                                                            case 'accepte': echo 'Accepté'; break;
                                                            case 'rejete': echo 'Rejeté'; break;
                                                            default: echo htmlspecialchars($statut, ENT_QUOTES, 'UTF-8');
                                                        }
                                                        ?>
                                                    </div>
                                                    <?php if ($statut === 'accepte'): ?>
                                                        <div class="hover-item"><strong>Décision:</strong> Demande acceptée</div>
                                                        <?php if (!empty($d['admin_passage_date'])): ?>
                                                            <div class="hover-item"><strong>Date de passage:</strong> <?php echo htmlspecialchars((string)$d['admin_passage_date'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                        <?php endif; ?>
                                                    <?php elseif ($statut === 'rejete'): ?>
                                                        <div class="hover-item"><strong>Décision:</strong> Demande rejetée</div>
                                                    <?php endif; ?>
                                                    <?php if (!empty($d['processed_at'])): ?>
                                                        <div class="hover-item"><strong>Traité le:</strong> <?php echo htmlspecialchars((string)$d['processed_at'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                    <?php endif; ?>
                                                    <?php if (!empty($d['admin_decision_note'])): ?>
                                                        <div class="hover-item"><strong>Message admin:</strong> <?php echo htmlspecialchars((string)$d['admin_decision_note'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td style="position: relative;">
                                            <div class="action-btn-container">
                                                <button type="button" class="btn-view js-open-view" data-view="<?php echo $viewPayloadJson; ?>">
                                                    <i class="fas fa-eye"></i> Voir
                                                </button>
                                                <button type="button" class="action-toggle" title="Actions">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <div class="action-menu">
                                                    <button type="button" class="btn-accept js-open-decision"
                                                            data-demande-id="<?php echo (int)$d['id']; ?>"
                                                            data-decision="accepte"
                                                            data-candidat="<?php echo htmlspecialchars((string)$d['nom_prenom'], ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-passage-date="<?php echo htmlspecialchars((string)($d['admin_passage_date'] ?: ''), ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-note="<?php echo htmlspecialchars((string)($d['admin_decision_note'] ?: ''), ENT_QUOTES, 'UTF-8'); ?>">
                                                        <i class="fas fa-check-circle"></i> Accepter
                                                    </button>
                                                    <button type="button" class="btn-reject js-open-decision"
                                                            data-demande-id="<?php echo (int)$d['id']; ?>"
                                                            data-decision="rejete"
                                                            data-candidat="<?php echo htmlspecialchars((string)$d['nom_prenom'], ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-passage-date="<?php echo htmlspecialchars((string)($d['admin_passage_date'] ?: ''), ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-note="<?php echo htmlspecialchars((string)($d['admin_decision_note'] ?: ''), ENT_QUOTES, 'UTF-8'); ?>">
                                                        <i class="fas fa-times-circle"></i> Rejeter
                                                    </button>
                                                    <form method="post" onsubmit="return confirm('Ajouter ce candidat comme stagiaire ?');">
                                                        <input type="hidden" name="stage_action" value="add_stagiaire">
                                                        <input type="hidden" name="demande_id" value="<?php echo (int)$d['id']; ?>">
                                                        <button type="submit" class="btn-stagiaire">
                                                            <i class="fas fa-user-graduate"></i> Stagiaire
                                                        </button>
                                                    </form>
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
        </main>
    </div>

    <!-- Modal de consultation -->
    <div class="view-modal" id="viewModal">
        <div class="view-modal-card">
            <div class="view-modal-header">
                <h3>Informations du stagiaire</h3>
                <button type="button" class="view-modal-close" id="viewModalClose">&times;</button>
            </div>
            <div class="view-modal-body">
                <div class="view-field">
                    <label>ID</label>
                    <input class="view-input" id="viewId" readonly>
                </div>
                <div class="view-field">
                    <label>Nom et prénom</label>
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
                    <label>Date de naissance</label>
                    <input class="view-input" id="viewDateNaissance" readonly>
                </div>
                <div class="view-field">
                    <label>Lieu de naissance</label>
                    <input class="view-input" id="viewLieuNaissance" readonly>
                </div>
                <div class="view-field full">
                    <label>Adresse</label>
                    <input class="view-input" id="viewAdresse" readonly>
                </div>
                <div class="view-field">
                    <label>Établissement</label>
                    <input class="view-input" id="viewEtablissement" readonly>
                </div>
                <div class="view-field">
                    <label>Filière</label>
                    <input class="view-input" id="viewFiliere" readonly>
                </div>
                <div class="view-field">
                    <label>Niveau</label>
                    <input class="view-input" id="viewNiveau" readonly>
                </div>
                <div class="view-field">
                    <label>Type de stage</label>
                    <input class="view-input" id="viewTypeStage" readonly>
                </div>
                <div class="view-field">
                    <label>Début</label>
                    <input class="view-input" id="viewStageDebut" readonly>
                </div>
                <div class="view-field">
                    <label>Fin</label>
                    <input class="view-input" id="viewStageFin" readonly>
                </div>
                <div class="view-field">
                    <label>Durée (semaines)</label>
                    <input class="view-input" id="viewDuree" readonly>
                </div>
                <div class="view-field">
                    <label>Domaine</label>
                    <input class="view-input" id="viewDomaine" readonly>
                </div>
                <div class="view-field">
                    <label>Statut</label>
                    <input class="view-input" id="viewStatut" readonly>
                </div>
                <div class="view-field">
                    <label>Créé le</label>
                    <input class="view-input" id="viewCreated" readonly>
                </div>
                <div class="view-field">
                    <label>Mis à jour</label>
                    <input class="view-input" id="viewUpdated" readonly>
                </div>
                <div class="view-field">
                    <label>Dernière soumission</label>
                    <input class="view-input" id="viewLastSubmitted" readonly>
                </div>
                <div class="view-field">
                    <label>Date de passage admin</label>
                    <input class="view-input" id="viewPassageDate" readonly>
                </div>
                <div class="view-field full">
                    <label>Message admin</label>
                    <textarea class="view-textarea" id="viewDecisionNote" readonly></textarea>
                </div>
                <div class="view-field full">
                    <label>Lettre de motivation</label>
                    <textarea class="view-textarea" id="viewLettre" readonly></textarea>
                    <a class="view-file" id="viewLettreFile" href="#" target="_blank" style="display:none; margin-top:8px;">
                        <i class="fas fa-file"></i> Ouvrir la lettre de motivation
                    </a>
                </div>
                <div class="view-field full">
                    <label>Documents</label>
                    <div>
                        <a class="view-file" id="viewCv" href="#" target="_blank" style="display:none;">
                            <i class="fas fa-file"></i> Voir CV
                        </a>
                        <span id="viewCvEmpty" class="table-cell muted">CV absent</span>
                    </div>
                    <div style="margin-top:8px;">
                        <a class="view-file" id="viewReco" href="#" target="_blank" style="display:none;">
                            <i class="fas fa-file"></i> Voir recommandation
                        </a>
                        <span id="viewRecoEmpty" class="table-cell muted">Recommandation absente</span>
                    </div>
                    <div style="margin-top:8px;">
                        <a class="view-file" id="viewIntro" href="#" target="_blank" style="display:none;">
                            <i class="fas fa-file"></i> Voir introduction
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de décision -->
    <div class="decision-modal" id="decisionModal">
        <div class="decision-modal-card">
            <div class="decision-modal-header">
                <h3 id="decisionModalTitle">Décision de la demande</h3>
                <button type="button" class="decision-modal-close" id="decisionModalClose">&times;</button>
            </div>
            <form method="post" id="decisionModalForm">
                <input type="hidden" name="stage_action" value="decide">
                <input type="hidden" name="demande_id" id="modalDemandeId" value="">
                <input type="hidden" name="decision" id="modalDecision" value="">

                <div class="decision-modal-body">
                    <div class="modal-field">
                        <label>Candidat</label>
                        <div style="font-weight: 600; color: #1a2b3c; padding: 8px 0;" id="modalCandidat"></div>
                    </div>

                    <div class="modal-field" id="modalDateWrap">
                        <label for="modalPassageDate">Date de passage au bureau <span style="color: #dc3545;">*</span></label>
                        <input type="date" class="form-input" name="passage_date" id="modalPassageDate">
                    </div>

                    <div class="modal-field">
                        <label for="modalDecisionNote">Message pour l'utilisateur <span id="noteRequired" style="color: #dc3545;">*</span></label>
                        <textarea class="form-textarea" name="decision_note" id="modalDecisionNote" rows="4" placeholder="Saisissez votre message..."></textarea>
                    </div>
                </div>

                <div class="decision-modal-footer">
                    <button type="button" class="btn-cancel" id="decisionModalCancel"><i class="fas fa-times"></i> Annuler</button>
                    <button type="submit" class="btn-submit"><i class="fas fa-paper-plane"></i> Valider la décision</button>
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
            const viewModal = document.getElementById('viewModal');
            const viewModalClose = document.getElementById('viewModalClose');
            const viewFields = {
                id: document.getElementById('viewId'),
                nom: document.getElementById('viewNom'),
                email: document.getElementById('viewEmail'),
                telephone: document.getElementById('viewTelephone'),
                dateNaissance: document.getElementById('viewDateNaissance'),
                lieuNaissance: document.getElementById('viewLieuNaissance'),
                adresse: document.getElementById('viewAdresse'),
                etablissement: document.getElementById('viewEtablissement'),
                filiere: document.getElementById('viewFiliere'),
                niveau: document.getElementById('viewNiveau'),
                typeStage: document.getElementById('viewTypeStage'),
                stageDebut: document.getElementById('viewStageDebut'),
                stageFin: document.getElementById('viewStageFin'),
                duree: document.getElementById('viewDuree'),
                domaine: document.getElementById('viewDomaine'),
                statut: document.getElementById('viewStatut'),
                created: document.getElementById('viewCreated'),
                updated: document.getElementById('viewUpdated'),
                lastSubmitted: document.getElementById('viewLastSubmitted'),
                passageDate: document.getElementById('viewPassageDate'),
                decisionNote: document.getElementById('viewDecisionNote'),
                lettre: document.getElementById('viewLettre'),
                lettreFile: document.getElementById('viewLettreFile'),
                cv: document.getElementById('viewCv'),
                reco: document.getElementById('viewReco'),
                intro: document.getElementById('viewIntro'),
                cvEmpty: document.getElementById('viewCvEmpty'),
                recoEmpty: document.getElementById('viewRecoEmpty'),
            };

            function closeViewModal() {
                viewModal.classList.remove('show');
            }

            function decodeHtml(value) {
                const textarea = document.createElement('textarea');
                textarea.innerHTML = value;
                return textarea.value;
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
                    viewFields.nom.value = data.nom_prenom || '';
                    viewFields.email.value = data.email || '';
                    viewFields.telephone.value = data.telephone || '';
                    viewFields.dateNaissance.value = data.date_naissance || '';
                    viewFields.lieuNaissance.value = data.lieu_naissance || '';
                    viewFields.adresse.value = data.adresse || '';
                    viewFields.etablissement.value = data.etablissement || '';
                    viewFields.filiere.value = data.filiere || '';
                    viewFields.niveau.value = data.niveau || '';
                    viewFields.typeStage.value = data.type_stage || '';
                    viewFields.stageDebut.value = data.stage_debut || '';
                    viewFields.stageFin.value = data.stage_fin || '';
                    viewFields.duree.value = data.duree_semaines || '';
                    viewFields.domaine.value = data.domaine || '';
                    viewFields.statut.value = data.statut || '';
                    viewFields.created.value = data.created_at || '';
                    viewFields.updated.value = data.updated_at || '';
                    viewFields.lastSubmitted.value = data.last_submitted_at || '';
                    viewFields.passageDate.value = data.admin_passage_date || '';
                    viewFields.decisionNote.value = data.admin_decision_note || '';
                    let lettre = data.lettre_motivation || '';
                    const isFilePath = typeof lettre === 'string' && /^(uploads\/|https?:\/\/|\/)/i.test(lettre);
                    if (isFilePath) {
                        viewFields.lettre.value = '';
                        viewFields.lettre.style.display = 'none';
                        viewFields.lettreFile.href = lettre;
                        viewFields.lettreFile.style.display = 'inline-flex';
                    } else {
                        lettre = lettre.replace(/<br\s*\/?>/gi, '\n');
                        viewFields.lettre.value = decodeHtml(lettre);
                        viewFields.lettre.style.display = 'block';
                        viewFields.lettreFile.style.display = 'none';
                    }

                    if (data.cv_path) {
                        viewFields.cv.href = data.cv_path;
                        viewFields.cv.style.display = 'inline-flex';
                        viewFields.cvEmpty.style.display = 'none';
                    } else {
                        viewFields.cv.style.display = 'none';
                        viewFields.cvEmpty.style.display = 'inline';
                    }

                    if (data.reco_path) {
                        viewFields.reco.href = data.reco_path;
                        viewFields.reco.style.display = 'inline-flex';
                        viewFields.recoEmpty.style.display = 'none';
                    } else {
                        viewFields.reco.style.display = 'none';
                        viewFields.recoEmpty.style.display = 'inline';
                    }

                    if (data.intro_path) {
                        viewFields.intro.href = data.intro_path;
                        viewFields.intro.style.display = 'inline-flex';
                    } else {
                        viewFields.intro.style.display = 'none';
                    }

                    viewModal.classList.add('show');
                });
            });

            // Auto-disparition des alertes
            setTimeout(() => {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(alert => {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-20px)';
                    setTimeout(() => {
                        alert.style.display = 'none';
                    }, 300);
                });
            }, 5000);

            // Gestion des menus 3 points
            document.querySelectorAll('.action-toggle').forEach((btn) => {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    
                    // Fermer tous les autres menus
                    document.querySelectorAll('.action-menu.show').forEach((menu) => {
                        if (menu !== this.nextElementSibling) {
                            menu.classList.remove('show');
                        }
                    });
                    
                    // Toggle le menu actuel
                    const menu = this.nextElementSibling;
                    menu.classList.toggle('show');
                });
            });

            // Fermer les menus en cliquant ailleurs
            document.addEventListener('click', function() {
                document.querySelectorAll('.action-menu.show').forEach((menu) => {
                    menu.classList.remove('show');
                });
            });

            // Modal decision
            const decisionModal = document.getElementById('decisionModal');
            const decisionModalTitle = document.getElementById('decisionModalTitle');
            const decisionModalClose = document.getElementById('decisionModalClose');
            const decisionModalCancel = document.getElementById('decisionModalCancel');
            const modalForm = document.getElementById('decisionModalForm');
            const modalDemandeId = document.getElementById('modalDemandeId');
            const modalDecision = document.getElementById('modalDecision');
            const modalCandidat = document.getElementById('modalCandidat');
            const modalDateWrap = document.getElementById('modalDateWrap');
            const modalPassageDate = document.getElementById('modalPassageDate');
            const modalDecisionNote = document.getElementById('modalDecisionNote');
            const noteRequired = document.getElementById('noteRequired');

            function closeDecisionModal() {
                decisionModal.classList.remove('show');
                modalForm.reset();
                modalDemandeId.value = '';
                modalDecision.value = '';
                modalCandidat.textContent = '';
            }

            decisionModalClose.addEventListener('click', closeDecisionModal);
            decisionModalCancel.addEventListener('click', closeDecisionModal);
            
            decisionModal.addEventListener('click', function(e) {
                if (e.target === decisionModal) closeDecisionModal();
            });

            // Ouvrir modal avec les données
            document.querySelectorAll('.js-open-decision').forEach((btn) => {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    
                    const id = this.dataset.demandeId;
                    const decision = this.dataset.decision;
                    const candidat = this.dataset.candidat;
                    const dateVal = this.dataset.passageDate;
                    const noteVal = this.dataset.note;

                    modalDemandeId.value = id;
                    modalDecision.value = decision;
                    modalCandidat.textContent = candidat;
                    modalPassageDate.value = dateVal;
                    modalDecisionNote.value = noteVal;

                    if (decision === 'accepte') {
                        decisionModalTitle.innerHTML = '<i class="fas fa-check-circle" style="color: #28a745;"></i> Accepter la demande';
                        modalDateWrap.style.display = 'block';
                        modalPassageDate.required = true;
                        noteRequired.style.display = 'inline';
                        modalDecisionNote.placeholder = "Expliquez les prochaines étapes, date d'arrivée, documents à apporter...";
                    } else {
                        decisionModalTitle.innerHTML = '<i class="fas fa-times-circle" style="color: #dc3545;"></i> Rejeter la demande';
                        modalDateWrap.style.display = 'none';
                        modalPassageDate.value = '';
                        modalPassageDate.required = false;
                        noteRequired.style.display = 'none';
                        modalDecisionNote.placeholder = "Indiquez le motif du rejet (optionnel)...";
                    }

                    // Fermer le menu d'action
                    document.querySelectorAll('.action-menu.show').forEach(m => m.classList.remove('show'));

                    // Afficher le modal
                    decisionModal.classList.add('show');
                });
            });

            // Validation avant soumission
            modalForm.addEventListener('submit', function(e) {
                const decision = modalDecision.value;
                
                if (decision === 'accepte') {
                    if (!modalPassageDate.value) {
                        e.preventDefault();
                        Swal.fire({
                            title: 'Champ requis',
                            text: 'La date de passage est obligatoire pour accepter une demande.',
                            icon: 'error',
                            background: '#f5f7fa',
                            color: '#333',
                            confirmButtonColor: '#0ea603'
                        });
                        return;
                    }
                    if (!modalDecisionNote.value.trim()) {
                        e.preventDefault();
                        Swal.fire({
                            title: 'Message requis',
                            text: 'Veuillez saisir un message pour l\'utilisateur.',
                            icon: 'error',
                            background: '#f5f7fa',
                            color: '#333',
                            confirmButtonColor: '#0ea603'
                        });
                        return;
                    }
                }

                // Afficher un loader
                Swal.fire({
                    title: 'Traitement en cours...',
                    text: 'Veuillez patienter',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
            });
        });

        // Fonction de déconnexion
        function confirmLogout() {
            Swal.fire({
                title: 'Déconnexion',
                text: 'Êtes-vous sûr de vouloir vous déconnecter ?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Oui, me déconnecter',
                cancelButtonText: 'Annuler',
                reverseButtons: true,
                background: '#f5f7fa',
                color: '#333',
                ...SwalConfig
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Déconnexion...',
                        text: 'Au revoir !',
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
    </script>
</body>
</html>
