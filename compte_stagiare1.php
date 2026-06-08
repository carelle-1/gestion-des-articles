<?php
// Démarrer la session au TOUT DÉBUT du fichier, avant tout code HTML
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirection si l'utilisateur n'est pas connecté (doit être fait avant tout affichage)
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    // Stocker la page de redirection
    $_SESSION['redirect_after_login'] = 'compte_stagiaire.php';
    header('Location: login.php?redirect=' . urlencode('compte_stagiaire.php'));
    exit();
}

// Vérifier si l'utilisateur a le rôle stagiaire ou est un utilisateur avec demande de stage
$is_stagiaire = false;
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'stagiaire') {
    $is_stagiaire = true;
}

// Connexion à la base de données
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "article_publication";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur de connexion à la base de données. Veuillez réessayer plus tard.");
}

// Récupérer les informations de l'utilisateur depuis la session
$user_id = (int)$_SESSION['user_id'];
$user_email = $_SESSION['user_email'] ?? '';
$user_name = $_SESSION['user_name'] ?? '';

// Récupérer les informations de demande de stage
$demande_stage = null;
$notification_count = 0;
$notifications = [];

try {
    // Récupérer la dernière demande de stage de l'utilisateur
    $stmt = $conn->prepare("SELECT * FROM demandes_stage WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 1");
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $demande_stage = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Si l'utilisateur a une demande de stage mais n'a pas le rôle stagiaire, le définir comme stagiaire
    if ($demande_stage && !$is_stagiaire) {
        try {
            $update_role = $conn->prepare("UPDATE utilisateurs SET role = 'stagiaire' WHERE id = ?");
            $update_role->execute([$user_id]);
            $_SESSION['user_role'] = 'stagiaire';
            $is_stagiaire = true;
        } catch(PDOException $e) {
            // Ignorer l'erreur
        }
    }
    
    // Récupérer les notifications (changements de statut)
    if ($demande_stage) {
        // Compter les notifications non lues
        $notification_count = 1;
        
        // Créer une notification basée sur le statut
        $notification = [
            'id' => $demande_stage['id'],
            'message' => '',
            'status' => $demande_stage['statut'],
            'date' => $demande_stage['updated_at'],
            'read' => false
        ];
        
        switch($demande_stage['statut']) {
            case 'accepté':
                $notification['message'] = 'Félicitations ! Votre demande de stage a été acceptée.';
                break;
            case 'rejeté':
                $notification['message'] = 'Votre demande de stage a été rejetée. Motif : ' . ($demande_stage['admin_decision_note'] ?? 'Non spécifié');
                break;
            case 'en_cours':
                $notification['message'] = 'Votre demande de stage est en cours d\'examen.';
                break;
            case 'soumis':
            default:
                $notification['message'] = 'Votre demande de stage a été soumise avec succès.';
                break;
        }
        
        $notifications[] = $notification;
    }
} catch(PDOException $e) {
    error_log("Erreur lors de la récupération des données : " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon espace stage - Ghostroar</title>
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- AOS Animation -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0ea603 0%, #0cc20e 100%);
            min-height: 100vh;
            color: #2d3748;
            line-height: 1.6;
        }

        /* Container principal */
        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
            position: relative;
            z-index: 1;
        }

        /* Header avec effet glassmorphisme */
        .dashboard-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 20px 40px rgba(14, 166, 3, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: slideDown 0.5s ease-out;
            position: relative;
            z-index: 10;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Profil utilisateur */
        .user-profile {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .user-info-wrapper {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .user-avatar-large {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            font-weight: 700;
            box-shadow: 0 10px 20px rgba(14, 166, 3, 0.3);
            transform: rotate(3deg);
            transition: all 0.3s ease;
        }

        .user-avatar-large:hover {
            transform: rotate(0deg) scale(1.05);
        }

        .user-details-large {
            flex: 1;
        }

        .user-details-large h2 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1a202c;
            margin-bottom: 0.3rem;
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .user-details-large p {
            color: #718096;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .user-details-large p i {
            color: #0ea603;
        }

        .user-badge {
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            box-shadow: 0 10px 20px rgba(14, 166, 3, 0.3);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }

        /* Section titre */
        .section-title-wrapper {
            text-align: center;
            margin: 3rem 0 2rem;
            position: relative;
            z-index: 5;
        }

        .section-title-wrapper h1 {
            font-size: 2.8rem;
            font-weight: 800;
            color: white;
            text-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
            margin-bottom: 0.5rem;
            letter-spacing: -0.5px;
        }

        .section-title-wrapper p {
            color: rgba(255, 255, 255, 0.9);
            font-size: 1.2rem;
            font-weight: 400;
        }

        .title-decoration {
            width: 100px;
            height: 4px;
            background: linear-gradient(90deg, #0ea603, #0cc20e);
            margin: 1rem auto;
            border-radius: 2px;
        }

        /* Notification Bell */
        .notification-section {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 1rem;
            position: relative;
            z-index: 100;
        }

        .notification-wrapper {
            position: relative;
            display: inline-block;
        }

        .notification-bell {
            background: white;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
            border: 3px solid rgba(14, 166, 3, 0.2);
        }

        .notification-bell:hover {
            transform: scale(1.1) rotate(10deg);
            box-shadow: 0 10px 30px rgba(14, 166, 3, 0.4);
            border-color: #0ea603;
        }

        .notification-bell i {
            font-size: 1.8rem;
            color: #0ea603;
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #ff4757;
            color: white;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            border: 2px solid white;
            animation: bounce 2s infinite;
            z-index: 101;
        }

        @keyframes bounce {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.2);
            }
        }

        /* Panneau de notification - MÊME DESIGN QUE LES AUTRES CARTES */
        .notification-panel {
            position: absolute;
            top: 70px;
            left: 50%;
            transform: translateX(-50%);
            width: 450px;
            max-width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            box-shadow: 0 20px 40px rgba(14, 166, 3, 0.15);
            padding: 1.5rem;
            display: none;
            z-index: 1000;
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
        }

        .notification-panel::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #0ea603, #0cc20e);
            border-radius: 30px 30px 0 0;
        }

        .notification-panel.show {
            display: block;
            animation: panelAppear 0.3s ease-out;
        }

        @keyframes panelAppear {
            from {
                opacity: 0;
                transform: translate(-50%, -60%);
            }
            to {
                opacity: 1;
                transform: translate(-50%, -50%);
            }
        }

        .notification-panel .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px dashed #e2e8f0;
        }

        .notification-panel .notification-header h4 {
            font-size: 1.3rem;
            color: #2d3748;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .notification-panel .notification-header h4 i {
            font-size: 1.5rem;
            color: #0ea603;
            background: linear-gradient(135deg, #0ea60320, #0cc20e20);
            padding: 0.5rem;
            border-radius: 10px;
        }

        .notification-panel .notification-header span {
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            color: white;
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
            box-shadow: 0 5px 10px rgba(14, 166, 3, 0.2);
        }

        .notification-panel .notification-item {
            margin-bottom: 1rem;
            padding: 1.2rem;
            background: #f8fafc;
            border-radius: 15px;
            border-left: 4px solid #0ea603;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .notification-panel .notification-item:hover {
            background: white;
            box-shadow: 0 5px 20px rgba(14, 166, 3, 0.15);
            transform: translateX(5px);
        }

        .notification-panel .notification-item-header {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
            flex-wrap: wrap;
        }

        .notification-panel .notification-status-badge {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .notification-panel .notification-date {
            font-size: 0.75rem;
            color: #a0aec0;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .notification-panel .notification-message {
            font-size: 0.95rem;
            color: #2d3748;
            margin: 0;
            line-height: 1.5;
            font-weight: 500;
        }

        .status-accepted { background: #c6f6d5; color: #22543d; border: 1px solid #9ae6b4; }
        .status-rejected { background: #fed7d7; color: #742a2a; border: 1px solid #feb2b2; }
        .status-pending { background: #feebc8; color: #744210; border: 1px solid #fbd38d; }
        .status-soumis { background: #bee3f8; color: #2a4365; border: 1px solid #90cdf4; }

        .notification-panel .close-panel {
            position: absolute;
            top: 1rem;
            right: 1rem;
            width: 35px;
            height: 35px;
            background: linear-gradient(135deg, #0ea60320, #0cc20e20);
            border: none;
            border-radius: 50%;
            font-size: 1rem;
            color: #0ea603;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .notification-panel .close-panel:hover {
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            color: white;
            transform: scale(1.1);
        }

        .notification-empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: #718096;
        }

        .notification-empty-state i {
            font-size: 4rem;
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* Cartes */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
            position: relative;
            z-index: 1;
        }

        .card-modern {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            padding: 2rem;
            box-shadow: 0 20px 40px rgba(14, 166, 3, 0.15);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .card-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #0ea603, #0cc20e);
        }

        .card-modern:hover {
            transform: translateY(-10px);
            box-shadow: 0 30px 50px rgba(14, 166, 3, 0.25);
        }

        .card-header-modern {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px dashed #e2e8f0;
        }

        .card-header-modern i {
            font-size: 2rem;
            color: #0ea603;
            background: linear-gradient(135deg, #0ea60320, #0cc20e20);
            padding: 1rem;
            border-radius: 15px;
        }

        .card-header-modern h3 {
            font-size: 1.4rem;
            font-weight: 700;
            color: #2d3748;
            margin: 0;
        }

        /* Grille d'informations */
        .info-grid-modern {
            display: grid;
            gap: 1rem;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.8rem;
            background: #f8fafc;
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .info-item:hover {
            background: white;
            box-shadow: 0 5px 15px rgba(14, 166, 3, 0.1);
            transform: translateX(5px);
        }

        .info-label {
            font-weight: 600;
            color: #718096;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-label i {
            color: #0ea603;
            font-size: 0.9rem;
        }

        .info-value {
            font-weight: 600;
            color: #2d3748;
            background: white;
            padding: 0.3rem 1rem;
            border-radius: 20px;
            font-size: 0.95rem;
        }

        .info-value.highlight {
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            color: white;
        }

        /* Statut badge */
        .status-badge-modern {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem 1.5rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.95rem;
            margin-top: 1rem;
            animation: glow 2s infinite;
        }

        @keyframes glow {
            0%, 100% {
                box-shadow: 0 0 10px rgba(14, 166, 3, 0.3);
            }
            50% {
                box-shadow: 0 0 20px rgba(14, 166, 3, 0.6);
            }
        }

        /* Documents liste */
        .documents-list-modern {
            list-style: none;
            padding: 0;
        }

        .documents-list-modern li {
            margin-bottom: 0.8rem;
        }

        .documents-list-modern a {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 12px;
            color: #4a5568;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .documents-list-modern a:hover {
            background: white;
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(14, 166, 3, 0.15);
            color: #0ea603;
        }

        .documents-list-modern i {
            font-size: 1.5rem;
            color: #0ea603;
        }

        /* Timeline */
        .timeline-modern {
            margin-top: 1.5rem;
        }

        .timeline-item-modern {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            position: relative;
            padding-left: 1.5rem;
        }

        .timeline-item-modern::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            width: 3px;
            height: 100%;
            background: linear-gradient(180deg, #0ea603, #0cc20e);
            border-radius: 3px;
        }

        .timeline-item-modern::after {
            content: '';
            position: absolute;
            left: -4px;
            top: 0;
            width: 11px;
            height: 11px;
            border-radius: 50%;
            background: #0ea603;
            border: 2px solid white;
            box-shadow: 0 0 0 2px #0ea60340;
        }

        .timeline-date-modern {
            min-width: 100px;
            font-size: 0.9rem;
            color: #0ea603;
            font-weight: 600;
        }

        /* Boutons */
        .action-buttons-modern {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            flex-wrap: wrap;
            justify-content: center;
        }

        .btn-modern {
            padding: 1rem 2rem;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1rem;
            display: inline-flex;
            align-items: center;
            gap: 0.8rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            position: relative;
            overflow: hidden;
        }

        .btn-modern::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .btn-modern:hover::before {
            width: 300px;
            height: 300px;
        }

        .btn-modify {
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            color: white;
            box-shadow: 0 10px 20px rgba(14, 166, 3, 0.3);
        }

        .btn-modify:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(14, 166, 3, 0.4);
        }

        .btn-cancel {
            background: linear-gradient(135deg, #f56565, #ed64a6);
            color: white;
            box-shadow: 0 10px 20px rgba(245, 101, 101, 0.3);
        }

        .btn-cancel:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(245, 101, 101, 0.4);
        }

        .btn-apply {
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            color: white;
            box-shadow: 0 10px 20px rgba(14, 166, 3, 0.3);
        }

        .btn-apply:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(14, 166, 3, 0.4);
        }

        /* État vide */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 30px;
            box-shadow: 0 20px 40px rgba(14, 166, 3, 0.15);
            animation: fadeInUp 0.5s ease-out;
        }

        .empty-state i {
            font-size: 5rem;
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1.5rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .dashboard-container {
                padding: 1rem;
            }

            .user-profile {
                flex-direction: column;
                align-items: flex-start;
            }

            .user-badge {
                width: 100%;
                justify-content: center;
            }

            .section-title-wrapper h1 {
                font-size: 2rem;
            }

            .cards-grid {
                grid-template-columns: 1fr;
            }

            .info-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }

            .timeline-item-modern {
                flex-direction: column;
                gap: 0.3rem;
            }

            .action-buttons-modern {
                flex-direction: column;
            }

            .btn-modern {
                width: 100%;
                justify-content: center;
            }

            .notification-panel {
                width: 95%;
                max-height: 70vh;
                top: 80px;
            }
        }

        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 10px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            border-radius: 10px;
        }

        .notification-panel::-webkit-scrollbar {
            width: 6px;
        }

        .notification-panel::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }

        .notification-panel::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            border-radius: 3px;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Header avec profil utilisateur -->
        <div class="dashboard-header" data-aos="fade-down">
            <div class="user-profile">
                <div class="user-info-wrapper">
                    <div class="user-avatar-large">
                        <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                    </div>
                    <div class="user-details-large">
                        <h2><?php echo htmlspecialchars($user_name); ?></h2>
                        <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user_email); ?></p>
                    </div>
                </div>
                <div class="user-badge">
                    <i class="fas fa-user-graduate"></i>
                    <span>Stagiaire</span>
                </div>
            </div>
        </div>

        <!-- Titre de la section -->
        <div class="section-title-wrapper" data-aos="fade-up">
            <h1>Mon espace stage</h1>
            <p>Suivez l'évolution de votre demande de stage</p>
            <div class="title-decoration"></div>
            
            <!-- Bouton de notification centré -->
            <div class="notification-section">
                <div class="notification-wrapper" id="notificationWrapper">
                    <div class="notification-bell" id="notificationBell">
                        <i class="fas fa-bell"></i>
                    </div>
                    <?php if ($notification_count > 0): ?>
                    <span class="notification-badge" id="notificationBadge"><?php echo $notification_count; ?></span>
                    <?php endif; ?>
                    
                    <!-- Panneau de notification - MÊME DESIGN QUE LES CARTES -->
                    <div class="notification-panel" id="notificationPanel">
                        <button class="close-panel" id="closePanel">
                            <i class="fas fa-times"></i>
                        </button>
                        
                        <div class="notification-header">
                            <h4><i class="fas fa-bell"></i>Notifications</h4>
                            <span><?php echo count($notifications); ?></span>
                        </div>
                        
                        <?php if (empty($notifications)): ?>
                        <div class="notification-empty-state">
                            <i class="fas fa-bell-slash"></i>
                            <p>Aucune notification</p>
                        </div>
                        <?php else: ?>
                            <?php foreach ($notifications as $notif): ?>
                            <div class="notification-item">
                                <div class="notification-item-header">
                                    <span class="notification-status-badge status-<?php echo $notif['status']; ?>">
                                        <?php echo ucfirst($notif['status']); ?>
                                    </span>
                                    <span class="notification-date">
                                        <i class="far fa-clock"></i> <?php echo date('d/m/Y H:i', strtotime($notif['date'])); ?>
                                    </span>
                                </div>
                                <p class="notification-message"><?php echo $notif['message']; ?></p>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!$demande_stage): ?>
        <!-- Aucune demande de stage trouvée -->
        <div class="empty-state" data-aos="zoom-in">
            <i class="fas fa-file-alt"></i>
            <h3>Aucune demande de stage</h3>
            <p>Vous n'avez pas encore soumis de demande de stage.</p>
            <a href="demande_stage.php" class="btn-modern btn-apply">
                <i class="fas fa-plus-circle"></i>
                Faire une demande
            </a>
        </div>
        
        <?php else: ?>
        <!-- Grille de cartes -->
        <div class="cards-grid">
            <!-- Informations personnelles -->
            <div class="card-modern" data-aos="fade-up" data-aos-delay="100">
                <div class="card-header-modern">
                    <i class="fas fa-user-circle"></i>
                    <h3>Informations personnelles</h3>
                </div>
                
                <div class="info-grid-modern">
                    <div class="info-item">
                        <span class="info-label"><i class="fas fa-user"></i> Nom complet</span>
                        <span class="info-value highlight"><?php echo htmlspecialchars($demande_stage['nom_prenom']); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label"><i class="fas fa-envelope"></i> Email</span>
                        <span class="info-value"><?php echo htmlspecialchars($demande_stage['email']); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label"><i class="fas fa-phone"></i> Téléphone</span>
                        <span class="info-value"><?php echo htmlspecialchars($demande_stage['telephone']); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label"><i class="fas fa-birthday-cake"></i> Date naissance</span>
                        <span class="info-value"><?php echo date('d/m/Y', strtotime($demande_stage['date_naissance'])); ?></span>
                    </div>
                    
                    <?php if (!empty($demande_stage['lieu_naissance'])): ?>
                    <div class="info-item">
                        <span class="info-label"><i class="fas fa-map-marker-alt"></i> Lieu naissance</span>
                        <span class="info-value"><?php echo htmlspecialchars($demande_stage['lieu_naissance']); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($demande_stage['adresse'])): ?>
                    <div class="info-item">
                        <span class="info-label"><i class="fas fa-home"></i> Adresse</span>
                        <span class="info-value"><?php echo htmlspecialchars($demande_stage['adresse']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Statut de la demande -->
                <div class="status-badge-modern status-<?php echo $demande_stage['statut']; ?>">
                    <i class="fas fa-info-circle"></i>
                    Statut : <?php echo ucfirst($demande_stage['statut']); ?>
                </div>
            </div>

            <!-- Informations académiques -->
            <div class="card-modern" data-aos="fade-up" data-aos-delay="200">
                <div class="card-header-modern">
                    <i class="fas fa-graduation-cap"></i>
                    <h3>Informations académiques</h3>
                </div>
                
                <div class="info-grid-modern">
                    <div class="info-item">
                        <span class="info-label"><i class="fas fa-school"></i> Établissement</span>
                        <span class="info-value"><?php echo htmlspecialchars($demande_stage['etablissement']); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label"><i class="fas fa-book"></i> Filière</span>
                        <span class="info-value"><?php echo htmlspecialchars($demande_stage['filiere']); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label"><i class="fas fa-layer-group"></i> Niveau</span>
                        <span class="info-value"><?php echo htmlspecialchars($demande_stage['niveau']); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label"><i class="fas fa-code"></i> Domaine</span>
                        <span class="info-value"><?php echo htmlspecialchars($demande_stage['domaine']); ?></span>
                    </div>
                </div>
            </div>

            <!-- Informations du stage -->
            <div class="card-modern" data-aos="fade-up" data-aos-delay="300">
                <div class="card-header-modern">
                    <i class="fas fa-briefcase"></i>
                    <h3>Informations du stage</h3>
                </div>
                
                <div class="info-grid-modern">
                    <div class="info-item">
                        <span class="info-label"><i class="fas fa-calendar-alt"></i> Date début</span>
                        <span class="info-value"><?php echo date('d/m/Y', strtotime($demande_stage['stage_debut'])); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label"><i class="fas fa-calendar-check"></i> Date fin</span>
                        <span class="info-value"><?php echo date('d/m/Y', strtotime($demande_stage['stage_fin'])); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label"><i class="fas fa-clock"></i> Durée</span>
                        <span class="info-value"><?php echo $demande_stage['duree_semaines']; ?> semaine(s)</span>
                    </div>
                </div>
            </div>

            <!-- Documents -->
            <div class="card-modern" data-aos="fade-up" data-aos-delay="400">
                <div class="card-header-modern">
                    <i class="fas fa-file-pdf"></i>
                    <h3>Documents</h3>
                </div>
                
                <ul class="documents-list-modern">
                    <?php if (!empty($demande_stage['lettre_motivation'])): ?>
                    <li>
                        <a href="<?php echo htmlspecialchars($demande_stage['lettre_motivation']); ?>" target="_blank">
                            <i class="fas fa-file-alt"></i>
                            <span>Lettre de motivation</span>
                            <small><i class="fas fa-external-link-alt"></i></small>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (!empty($demande_stage['cv_path'])): ?>
                    <li>
                        <a href="<?php echo htmlspecialchars($demande_stage['cv_path']); ?>" target="_blank">
                            <i class="fas fa-file-pdf"></i>
                            <span>Curriculum Vitae</span>
                            <small><i class="fas fa-external-link-alt"></i></small>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (!empty($demande_stage['reco_path'])): ?>
                    <li>
                        <a href="<?php echo htmlspecialchars($demande_stage['reco_path']); ?>" target="_blank">
                            <i class="fas fa-file-signature"></i>
                            <span>Lettre de recommandation</span>
                            <small><i class="fas fa-external-link-alt"></i></small>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (!empty($demande_stage['intro_path'])): ?>
                    <li>
                        <a href="<?php echo htmlspecialchars($demande_stage['intro_path']); ?>" target="_blank">
                            <i class="fas fa-file-word"></i>
                            <span>Document d'introduction</span>
                            <small><i class="fas fa-external-link-alt"></i></small>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Timeline et historique -->
            <div class="card-modern" style="grid-column: 1 / -1;" data-aos="fade-up" data-aos-delay="500">
                <div class="card-header-modern">
                    <i class="fas fa-history"></i>
                    <h3>Historique de la demande</h3>
                </div>
                
                <div class="timeline-modern">
                    <!-- Date de soumission -->
                    <div class="timeline-item-modern">
                        <div class="timeline-date-modern">
                            <?php echo date('d/m/Y H:i', strtotime($demande_stage['created_at'])); ?>
                        </div>
                        <div class="timeline-content-modern">
                            <div class="timeline-title-modern">Demande soumise</div>
                            <div class="timeline-text-modern">Votre demande de stage a été soumise avec succès.</div>
                        </div>
                    </div>
                    
                    <!-- Dernière soumission -->
                    <?php if ($demande_stage['last_submitted_at'] && $demande_stage['last_submitted_at'] != $demande_stage['created_at']): ?>
                    <div class="timeline-item-modern">
                        <div class="timeline-date-modern">
                            <?php echo date('d/m/Y H:i', strtotime($demande_stage['last_submitted_at'])); ?>
                        </div>
                        <div class="timeline-content-modern">
                            <div class="timeline-title-modern">Demande mise à jour</div>
                            <div class="timeline-text-modern">Votre demande a été modifiée et resoumise.</div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Passage admin -->
                    <?php if ($demande_stage['admin_passage_date']): ?>
                    <div class="timeline-item-modern">
                        <div class="timeline-date-modern">
                            <?php echo date('d/m/Y H:i', strtotime($demande_stage['admin_passage_date'])); ?>
                        </div>
                        <div class="timeline-content-modern">
                            <div class="timeline-title-modern">Demande examinée</div>
                            <div class="timeline-text-modern">Votre demande a été examinée par l'administration.</div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Décision finale -->
                    <?php if (in_array($demande_stage['statut'], ['accepté', 'rejeté']) && $demande_stage['processed_at']): ?>
                    <div class="timeline-item-modern">
                        <div class="timeline-date-modern">
                            <?php echo date('d/m/Y H:i', strtotime($demande_stage['processed_at'])); ?>
                        </div>
                        <div class="timeline-content-modern">
                            <div class="timeline-title-modern">
                                Demande <?php echo $demande_stage['statut'] === 'accepté' ? 'acceptée' : 'rejetée'; ?>
                            </div>
                            <?php if (!empty($demande_stage['admin_decision_note'])): ?>
                            <div class="timeline-text-modern"><?php echo htmlspecialchars($demande_stage['admin_decision_note']); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Boutons d'action -->
                <div class="action-buttons-modern">
                    <a href="modifier_demande_stage.php?id=<?php echo $demande_stage['id']; ?>" class="btn-modern btn-modify">
                        <i class="fas fa-edit"></i>
                        Modifier la demande
                    </a>
                    <?php if ($demande_stage['statut'] === 'soumis' || $demande_stage['statut'] === 'en_cours'): ?>
                    <a href="annuler_demande_stage.php?id=<?php echo $demande_stage['id']; ?>" class="btn-modern btn-cancel" onclick="return confirm('Êtes-vous sûr de vouloir annuler cette demande ?');">
                        <i class="fas fa-times-circle"></i>
                        Annuler la demande
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Scripts -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        // Initialisation de AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 100
        });

        // Gestionnaire pour la cloche de notification
        document.addEventListener('DOMContentLoaded', function() {
            const bell = document.getElementById('notificationBell');
            const panel = document.getElementById('notificationPanel');
            const badge = document.getElementById('notificationBadge');
            const closeBtn = document.getElementById('closePanel');
            
            function openNotifications() {
                panel.classList.add('show');
                
                // Marquer les notifications comme lues
                if (badge) {
                    badge.style.display = 'none';
                }
            }
            
            function closeNotifications() {
                panel.classList.remove('show');
            }
            
            if (bell && panel) {
                // Ouvrir les notifications
                bell.addEventListener('click', function(e) {
                    e.stopPropagation();
                    e.preventDefault();
                    
                    if (panel.classList.contains('show')) {
                        closeNotifications();
                    } else {
                        // Fermer tous les autres panneaux ouverts (s'il y en a)
                        document.querySelectorAll('.notification-panel.show').forEach(p => {
                            if (p !== panel) p.classList.remove('show');
                        });
                        openNotifications();
                    }
                });
                
                // Fermer avec le bouton X
                if (closeBtn) {
                    closeBtn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        closeNotifications();
                    });
                }
                
                // Empêcher la fermeture en cliquant sur le panneau
                panel.addEventListener('click', function(e) {
                    e.stopPropagation();
                });
                
                // Fermer en cliquant ailleurs sur la page
                document.addEventListener('click', function(e) {
                    if (!panel.contains(e.target) && !bell.contains(e.target)) {
                        closeNotifications();
                    }
                });
                
                // Fermer avec la touche Echap
                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape' && panel.classList.contains('show')) {
                        closeNotifications();
                    }
                });
            }
        });
    </script>
</body>
</html>