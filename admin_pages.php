<?php
// page_manager.php - Gestionnaire de contenu dynamique
require_once 'config.php';

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$pdo = getConnection();


// Gestion du type de page
$page_type = $_GET['page'] ?? 'home';

// Titres des pages
$page_titles = [
    'home' => 'Page d\'accueil',
    'agency' => 'Community Management',
    'stage' => 'Page Stages'
];

$current_page_title = $page_titles[$page_type] ?? 'Gestion de page';

// Récupérer toutes les sections selon le type de page
$sections = [];
$stmt = $pdo->prepare("SELECT * FROM page_sections WHERE page_type = ? ORDER BY section_key");
$stmt->execute([$page_type]);
$sections = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les statistiques selon le type de page
$stats = [];
$stmt = $pdo->prepare("SELECT * FROM page_stats WHERE page_type = ? ORDER BY display_order");
$stmt->execute([$page_type]);
$stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// GESTION DES STAGIAIRES
// ============================================

// Récupérer tous les stagiaires
$stagiaires = [];
if ($page_type === 'stage') {
    $stmt = $pdo->prepare("SELECT * FROM stagiaires WHERE is_active = 1 ORDER BY nom, prenom");
    $stmt->execute();
    $stagiaires = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Ajouter un stagiaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_stagiaire'])) {
    $nom_complet = trim($_POST['nom_complet'] ?? '');
    $ecole = trim($_POST['ecole'] ?? '');
    $statut = trim($_POST['statut'] ?? 'en_cours');
    $date_debut = $_POST['date_debut'] ?? '';
    $date_fin = $_POST['date_fin'] ?? '';
    $performances = (int)($_POST['performances'] ?? 0);
    $display_order = (int)($_POST['display_order'] ?? 0);
    
    // Gestion de l'upload de photo
    $photo = '';
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == UPLOAD_ERR_OK) {
        $upload_dir = 'assets/images/Stagiaire/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($file_extension, $allowed_extensions)) {
            $file_name = 'stagiaire_' . time() . '_' . rand(1000, 9999) . '.' . $file_extension;
            $upload_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                $photo = $upload_path;
            }
        }
    }
    
    // Validation
    if (empty($nom_complet) || empty($ecole)) {
        $errors[] = "Le nom complet et l'école sont obligatoires.";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO stagiaires (nom_complet, ecole, statut, date_debut, date_fin, performances, photo, display_order) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $nom_complet, 
                $ecole, 
                $statut, 
                $date_debut, 
                $date_fin, 
                $performances, 
                $photo, 
                $display_order
            ]);
            
            $success = "✅ Stagiaire ajouté avec succès !";
            
            // Recharger les stagiaires
            $stmt = $pdo->prepare("SELECT * FROM stagiaires ORDER BY display_order, nom_complet");
            $stmt->execute();
            $stagiaires = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch(PDOException $e) {
            $errors[] = "Erreur de base de données : " . $e->getMessage();
        }
    }
}

// Modifier un stagiaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_stagiaire'])) {
    $stagiaire_id = (int)$_POST['stagiaire_id'];
    $nom_complet = trim($_POST['nom_complet'] ?? '');
    $ecole = trim($_POST['ecole'] ?? '');
    $statut = trim($_POST['statut'] ?? 'en_cours');
    $date_debut = $_POST['date_debut'] ?? '';
    $date_fin = $_POST['date_fin'] ?? '';
    $performances = (int)($_POST['performances'] ?? 0);
    $display_order = (int)($_POST['display_order'] ?? 0);
    
    // Validation
    if (empty($nom_complet) || empty($ecole)) {
        $errors[] = "Le nom complet et l'école sont obligatoires.";
    } else {
        try {
            // Récupérer l'ancienne photo
            $stmt = $pdo->prepare("SELECT photo FROM stagiaires WHERE id = ?");
            $stmt->execute([$stagiaire_id]);
            $old_photo = $stmt->fetchColumn();
            
            // Gestion de la nouvelle photo
            $photo = $old_photo;
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] == UPLOAD_ERR_OK) {
                $upload_dir = 'assets/images/Stagiaire/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_extension = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                
                if (in_array($file_extension, $allowed_extensions)) {
                    $file_name = 'stagiaire_' . time() . '_' . rand(1000, 9999) . '.' . $file_extension;
                    $upload_path = $upload_dir . $file_name;
                    
                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                        // Supprimer l'ancienne photo si elle existe
                        if ($old_photo && file_exists($old_photo)) {
                            @unlink($old_photo);
                        }
                        $photo = $upload_path;
                    }
                }
            }
            
            $stmt = $pdo->prepare("
                UPDATE stagiaires SET 
                nom_complet = ?, 
                ecole = ?, 
                statut = ?, 
                date_debut = ?, 
                date_fin = ?, 
                performances = ?, 
                photo = ?, 
                display_order = ? 
                WHERE id = ?
            ");
            $stmt->execute([
                $nom_complet, 
                $ecole, 
                $statut, 
                $date_debut, 
                $date_fin, 
                $performances, 
                $photo, 
                $display_order, 
                $stagiaire_id
            ]);
            
            $success = "✅ Stagiaire modifié avec succès !";
            
            // Recharger les stagiaires
            $stmt = $pdo->prepare("SELECT * FROM stagiaires ORDER BY display_order, nom_complet");
            $stmt->execute();
            $stagiaires = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch(PDOException $e) {
            $errors[] = "Erreur de base de données : " . $e->getMessage();
        }
    }
}

// Supprimer un stagiaire
if (isset($_GET['delete_stagiaire'])) {
    $stagiaire_id = (int)$_GET['delete_stagiaire'];
    
    try {
        // Récupérer la photo
        $stmt = $pdo->prepare("SELECT photo FROM stagiaires WHERE id = ?");
        $stmt->execute([$stagiaire_id]);
        $photo = $stmt->fetchColumn();
        
        // Supprimer la photo si elle existe
        if ($photo && file_exists($photo)) {
            @unlink($photo);
        }
        
        // Supprimer le stagiaire
        $stmt = $pdo->prepare("DELETE FROM stagiaires WHERE id = ?");
        $stmt->execute([$stagiaire_id]);
        
        $success = "✅ Stagiaire supprimé avec succès !";
        
        // Recharger les stagiaires
        $stmt = $pdo->prepare("SELECT * FROM stagiaires ORDER BY display_order, nom_complet");
        $stmt->execute();
        $stagiaires = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch(PDOException $e) {
        $errors[] = "Erreur de base de données : " . $e->getMessage();
    }
}

// ============================================
// GESTION DES SECTIONS DE PAGE
// ============================================

// Gestion de la modification d'une section
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_section'])) {
    $section_id = (int)$_POST['section_id'];
    $content = $_POST['content'] ?? '';
    $section_type = $_POST['section_type'] ?? 'text';
    
    // Validation
    if (empty($content) && $section_type !== 'image') {
        $errors[] = "Le contenu ne peut pas être vide.";
    } else {
        try {
            // Sauvegarder le contenu original si c'est la première modification
            $stmt = $pdo->prepare("SELECT original_content FROM page_sections WHERE id = ?");
            $stmt->execute([$section_id]);
            $section = $stmt->fetch();
            
            if ($section && empty($section['original_content'])) {
                $stmt = $pdo->prepare("UPDATE page_sections SET original_content = content WHERE id = ?");
                $stmt->execute([$section_id]);
            }
            
            // Mettre à jour le contenu
            $stmt = $pdo->prepare("UPDATE page_sections SET content = ?, is_modified = 1, last_modified = NOW(), last_modified_by = ? WHERE id = ?");
            $stmt->execute([$content, $_SESSION['user_id'], $section_id]);
            
            $success = "✅ Section modifiée avec succès !";
            
            // Recharger les sections
            $stmt = $pdo->prepare("SELECT * FROM page_sections WHERE page_type = ? ORDER BY section_key");
            $stmt->execute([$page_type]);
            $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch(PDOException $e) {
            $errors[] = "Erreur de base de données : " . $e->getMessage();
        }
    }
}

// Gestion de la restauration d'une section
if (isset($_GET['restore_section'])) {
    $section_id = (int)$_GET['restore_section'];
    
    try {
        $stmt = $pdo->prepare("SELECT original_content FROM page_sections WHERE id = ?");
        $stmt->execute([$section_id]);
        $section = $stmt->fetch();
        
        if ($section && !empty($section['original_content'])) {
            $stmt = $pdo->prepare("UPDATE page_sections SET content = original_content, is_modified = 0, last_modified = NOW(), last_modified_by = ? WHERE id = ?");
            $stmt->execute([$_SESSION['user_id'], $section_id]);
            
            $success = "✅ Section restaurée avec succès !";
            
            // Recharger les sections
            $stmt = $pdo->prepare("SELECT * FROM page_sections WHERE page_type = ? ORDER BY section_key");
            $stmt->execute([$page_type]);
            $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $errors[] = "Impossible de restaurer cette section.";
        }
    } catch(PDOException $e) {
        $errors[] = "Erreur de base de données : " . $e->getMessage();
    }
}

// Gestion de la modification d'une statistique
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_stat'])) {
    $stat_id = (int)$_POST['stat_id'];
    $stat_value = (int)$_POST['stat_value'];
    $stat_label = trim($_POST['stat_label'] ?? '');
    
    // Validation
    if ($stat_value < 0) {
        $errors[] = "La valeur ne peut pas être négative.";
    } elseif (empty($stat_label)) {
        $errors[] = "Le libellé ne peut pas être vide.";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE page_stats SET stat_value = ?, stat_label = ? WHERE id = ?");
            $stmt->execute([$stat_value, $stat_label, $stat_id]);
            
            $success = "✅ Statistique modifiée avec succès !";
            
            // Recharger les statistiques
            $stmt = $pdo->prepare("SELECT * FROM page_stats WHERE page_type = ? ORDER BY display_order");
            $stmt->execute([$page_type]);
            $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            $errors[] = "Erreur de base de données : " . $e->getMessage();
        }
    }
}

// Gestion de l'upload d'image
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['section_image'])) {
    $section_id = (int)$_POST['image_section_id'];
    
    if ($_FILES['section_image']['error'] == UPLOAD_ERR_OK) {
        try {
            // Récupérer les informations de la section
            $stmt = $pdo->prepare("SELECT section_key, content, page_type FROM page_sections WHERE id = ?");
            $stmt->execute([$section_id]);
            $section = $stmt->fetch();
            
            if ($section) {
                // Vérifier si c'est une image
                $file_info = getimagesize($_FILES['section_image']['tmp_name']);
                if ($file_info === false) {
                    $errors[] = "Le fichier n'est pas une image valide.";
                } else {
                    // Déterminer le dossier de destination
                    $upload_dir = 'assets/images/';
                    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    $file_extension = strtolower(pathinfo($_FILES['section_image']['name'], PATHINFO_EXTENSION));
                    
                    if (!in_array($file_extension, $allowed_extensions)) {
                        $errors[] = "Seules les images JPG, JPEG, PNG, GIF et WEBP sont autorisées.";
                    } else {
                        // Générer un nom de fichier unique
                        $file_name = $section['section_key'] . '_' . time() . '.' . $file_extension;
                        $upload_path = $upload_dir . $file_name;
                        
                        // Sauvegarder l'ancienne image si c'est la première modification
                        $stmt = $pdo->prepare("SELECT original_content FROM page_sections WHERE id = ?");
                        $stmt->execute([$section_id]);
                        $old_section = $stmt->fetch();
                        
                        if ($old_section && empty($old_section['original_content'])) {
                            $stmt = $pdo->prepare("UPDATE page_sections SET original_content = content WHERE id = ?");
                            $stmt->execute([$section_id]);
                        }
                        
                        // Supprimer l'ancienne image si elle existe et n'est pas utilisée ailleurs
                        $old_path = $section['content'];
                        if ($old_path && file_exists($old_path) && strpos($old_path, $upload_dir) === 0) {
                            // Vérifier si l'image est utilisée dans d'autres sections
                            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM page_sections WHERE content = ?");
                            $stmt->execute([$old_path]);
                            $usage_count = $stmt->fetch()['count'];
                            
                            if ($usage_count <= 1) {
                                @unlink($old_path);
                            }
                        }
                        
                        // Uploader la nouvelle image
                        if (move_uploaded_file($_FILES['section_image']['tmp_name'], $upload_path)) {
                            // Mettre à jour la section
                            $stmt = $pdo->prepare("UPDATE page_sections SET content = ?, is_modified = 1, last_modified = NOW(), last_modified_by = ? WHERE id = ?");
                            $stmt->execute([$upload_path, $_SESSION['user_id'], $section_id]);
                            
                            $success = "✅ Image mise à jour avec succès !";
                            
                            // Recharger les sections
                            $stmt = $pdo->prepare("SELECT * FROM page_sections WHERE page_type = ? ORDER BY section_key");
                            $stmt->execute([$page_type]);
                            $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        } else {
                            $errors[] = "Erreur lors de l'upload de l'image.";
                        }
                    }
                }
            }
        } catch(PDOException $e) {
            $errors[] = "Erreur de base de données : " . $e->getMessage();
        }
    } else {
        $errors[] = "Erreur lors du téléchargement de l'image.";
    }
}

// Gestion des sauvegardes
if (isset($_GET['backup_page'])) {
    $backup_type = $_GET['backup_page'];
    $backup_name = 'backup_' . $backup_type . '_' . date('Y-m-d_H-i-s');
    
    // Exporter toutes les sections de la page
    $stmt = $pdo->prepare("SELECT * FROM page_sections WHERE page_type = ?");
    $stmt->execute([$backup_type]);
    $backup_sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $backup_data = [
        'page_type' => $backup_type,
        'created_at' => date('Y-m-d H:i:s'),
        'created_by' => $_SESSION['user_name'],
        'sections' => $backup_sections
    ];
    
    // Créer le dossier backups s'il n'existe pas
    if (!is_dir('backups')) {
        mkdir('backups', 0755, true);
    }
    
    // Sauvegarder dans un fichier JSON
    if (file_put_contents('backups/' . $backup_name . '.json', json_encode($backup_data, JSON_PRETTY_PRINT))) {
        $success = "✅ Sauvegarde créée avec succès : $backup_name.json";
    } else {
        $errors[] = "Erreur lors de la création de la sauvegarde.";
    }
}

// Fonction pour grouper les sections par catégorie
function groupSectionsByCategory($sections, $page_type = 'home') {
    $grouped = [
        'banner' => [],
        'services' => [],
        'why_choose_us' => [],
        'development_process' => [],
        'realizations' => [],
        'pricing' => [],
        'images' => [],
        'meta' => [],
        'other' => []
    ];
    
    foreach ($sections as $section) {
        $key = $section['section_key'];
        
        if (strpos($key, 'banner') === 0) {
            $grouped['banner'][] = $section;
        } elseif (strpos($key, 'meta_') === 0) {
            $grouped['meta'][] = $section;
        } elseif (strpos($key, 'service') === 0 || strpos($key, 'android') === 0 || 
                  strpos($key, 'ios') === 0 || strpos($key, 'windows') === 0 || 
                  strpos($key, 'web_card') === 0 || strpos($key, 'what_we_do') === 0 || 
                  strpos($key, 'digital_solution') === 0) {
            $grouped['services'][] = $section;
        } elseif (strpos($key, 'professionalism') === 0 || strpos($key, 'references') === 0 || 
                  strpos($key, 'speed') === 0 || strpos($key, 'why_choose_us') === 0) {
            $grouped['why_choose_us'][] = $section;
        } elseif (strpos($key, 'development_process') === 0) {
            $grouped['development_process'][] = $section;
        } elseif (strpos($key, 'realizations') === 0) {
            $grouped['realizations'][] = $section;
        } elseif (strpos($key, 'pricing_question') === 0) {
            $grouped['pricing'][] = $section;
        } elseif (strpos($key, '_image') !== false || strpos($key, '_icon') !== false || 
                  $section['section_type'] === 'image') {
            $grouped['images'][] = $section;
        } else {
            $grouped['other'][] = $section;
        }
    }
    
    return $grouped;
}

$grouped_sections = groupSectionsByCategory($sections, $page_type);

// Fonction pour afficher le badge de modification
function getModificationBadge($is_modified) {
    if ($is_modified) {
        return '<span class="modified-badge" title="Contenu modifié">
                    <i class="fas fa-edit"></i> Modifié
                </span>';
    }
    return '';
}

// Fonction pour tronquer le texte
function truncateText($text, $length = 100) {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . '...';
}

// Obtenir l'URL de prévisualisation selon le type de page
function getPreviewUrl($page_type) {
    $urls = [
        'home' => '../index1.php',
        'agency' => '../index-agency.php',
        'sec' => '../index-sec.php',
        'host' => '../index-host.php',
        'stage' => '../stage.php'
    ];
    return $urls[$page_type] ?? '../index1.php';
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionnaire de contenu - <?php echo $current_page_title; ?></title>
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #08bb08ff;
            --primary-dark: #08bb08ff;
            --secondary-color: #05e95cff;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --success-color: #03f00fff;
            --dark-color: #1f2937;
            --light-color: #f9fafb;
            --gray-color: #9ca3af;
            --border-color: #e5e7eb;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --radius: 12px;
            --radius-sm: 8px;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            color: var(--dark-color);
            line-height: 1.6;
            min-height: 100vh;
        }

        .admin-container {
            max-width: 1800px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 40px;
            border-radius: var(--radius);
            margin-bottom: 40px;
            box-shadow: var(--shadow-lg);
            position: relative;
            overflow: hidden;
        }

        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,186.7C384,213,480,235,576,213.3C672,192,768,128,864,128C960,128,1056,192,1152,192C1248,192,1344,128,1392,96L1440,64L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
            background-size: cover;
        }

        .header-content {
            position: relative;
            z-index: 1;
        }

        .header h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 2.8rem;
            margin-bottom: 10px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header h1 i {
            background: rgba(255, 255, 255, 0.2);
            padding: 15px;
            border-radius: 50%;
            font-size: 2rem;
        }

        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
            margin-bottom: 25px;
            max-width: 800px;
        }

        .user-info {
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            padding: 12px 25px;
            border-radius: 50px;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 15px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .logout-btn {
            background: var(--danger-color);
            color: white;
            padding: 8px 18px;
            border-radius: 25px;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .logout-btn:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }

        .header-actions {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-top: 25px;
        }

        .back-to-admin, .btn-backup {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 14px 28px;
            border-radius: var(--radius-sm);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            border: none;
            cursor: pointer;
            font-size: 1rem;
        }

        .back-to-admin {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.3);
        }

        .back-to-admin:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .btn-backup {
            background: var(--secondary-color);
            color: white;
            border: 2px solid var(--secondary-color);
        }

        .btn-backup:hover {
            background: #0da271;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(16, 185, 129, 0.2);
        }

        .page-selector {
            background: rgba(255, 255, 255, 0.15);
            padding: 15px 25px;
            border-radius: var(--radius-sm);
            display: inline-flex;
            align-items: center;
            gap: 15px;
            margin-top: 15px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .page-selector label {
            font-weight: 500;
            font-size: 1rem;
        }

        .page-selector select {
            background: white;
            border: 2px solid var(--primary-color);
            padding: 10px 20px;
            border-radius: 8px;
            color: var(--dark-color);
            font-weight: 600;
            cursor: pointer;
            min-width: 250px;
            transition: var(--transition);
            font-size: 1rem;
        }

        .page-selector select:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
        }

        .messages-container {
            margin-bottom: 30px;
        }

        .error-message {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
            padding: 20px 25px;
            border-radius: var(--radius-sm);
            margin-bottom: 20px;
            border-left: 5px solid var(--danger-color);
            box-shadow: var(--shadow);
            animation: slideIn 0.5s ease-out;
        }

        .error-message strong {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
            font-size: 1.1rem;
        }

        .success-message {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
            padding: 20px 25px;
            border-radius: var(--radius-sm);
            margin-bottom: 20px;
            border-left: 5px solid var(--success-color);
            box-shadow: var(--shadow);
            animation: slideIn 0.5s ease-out;
        }

        .success-message i {
            margin-right: 10px;
            font-size: 1.2rem;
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

        .tab-container {
            background: white;
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            margin-bottom: 40px;
        }

        .tabs {
            display: flex;
            background: var(--light-color);
            border-bottom: 2px solid var(--border-color);
            padding: 0 20px;
            flex-wrap: wrap;
        }

        .tab {
            padding: 20px 30px;
            cursor: pointer;
            font-weight: 600;
            color: var(--gray-color);
            transition: var(--transition);
            border-bottom: 3px solid transparent;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1rem;
            position: relative;
        }

        .tab:hover {
            color: var(--primary-color);
            background: rgba(99, 102, 241, 0.05);
        }

        .tab.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
            background: white;
        }

        .tab.active::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--primary-color);
        }

        .tab-content {
            display: none;
            padding: 40px;
        }

        .tab-content.active {
            display: block;
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .section {
            background: white;
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
            margin-bottom: 40px;
            border: 1px solid var(--border-color);
            transition: var(--transition);
        }

        .section:hover {
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        .section h2 {
            color: var(--dark-color);
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-family: 'Poppins', sans-serif;
            font-size: 1.8rem;
            font-weight: 600;
        }

        .section h2 i {
            color: var(--primary-color);
            font-size: 2rem;
        }

        .category-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 25px 30px;
            border-radius: var(--radius-sm);
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }

        .category-header h3 {
            margin: 0;
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 1.5rem;
            font-weight: 600;
        }

        .sections-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        @media (max-width: 768px) {
            .sections-grid {
                grid-template-columns: 1fr;
            }
        }

        .section-card {
            background: var(--light-color);
            border-radius: var(--radius-sm);
            padding: 25px;
            border: 2px solid var(--border-color);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .section-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: var(--border-color);
            transition: var(--transition);
        }

        .section-card.modified::before {
            background: var(--warning-color);
        }

        .section-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary-color);
        }

        .section-card:hover::before {
            background: var(--primary-color);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
        }

        .section-key {
            font-family: 'Courier New', monospace;
            font-size: 0.85rem;
            color: var(--gray-color);
            background: white;
            padding: 6px 12px;
            border-radius: 20px;
            border: 1px solid var(--border-color);
            font-weight: 500;
        }

        .modified-badge {
            background: linear-gradient(135deg, var(--warning-color) 0%, #d97706 100%);
            color: white;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 2px 5px rgba(245, 158, 11, 0.3);
        }

        .section-content {
            margin-bottom: 25px;
        }

        .text-content {
            background: white;
            padding: 20px;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border-color);
            max-height: 200px;
            overflow-y: auto;
            font-size: 0.95rem;
            line-height: 1.7;
        }

        .text-content::-webkit-scrollbar {
            width: 8px;
        }

        .text-content::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .text-content::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 4px;
        }

        .text-content::-webkit-scrollbar-thumb:hover {
            background: var(--primary-dark);
        }

        .image-content {
            text-align: center;
            padding: 15px;
        }

        .image-preview {
            max-width: 100%;
            height: 180px;
            object-fit: contain;
            border-radius: var(--radius-sm);
            border: 2px solid var(--border-color);
            margin-bottom: 15px;
            transition: var(--transition);
            background: white;
            padding: 10px;
        }

        .image-preview:hover {
            transform: scale(1.02);
            border-color: var(--primary-color);
        }

        .image-path {
            font-family: 'Courier New', monospace;
            font-size: 0.8rem;
            color: var(--gray-color);
            word-break: break-all;
            background: white;
            padding: 10px;
            border-radius: 6px;
            border: 1px dashed var(--border-color);
        }

        .no-image {
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            padding: 50px 20px;
            border-radius: var(--radius-sm);
            text-align: center;
            color: var(--gray-color);
            font-size: 0.95rem;
            border: 2px dashed var(--border-color);
        }

        .no-image i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .section-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: var(--radius-sm);
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            box-shadow: 0 4px 6px rgba(99, 102, 241, 0.2);
        }

        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 15px rgba(99, 102, 241, 0.3);
        }

        .btn:active {
            transform: translateY(-1px);
        }

        .btn-edit {
            background: black;
        }

        .btn-restore {
            background: linear-gradient(135deg, var(--success-color) 0%, #059669 100%);
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--danger-color) 0%, #dc2626 100%);
        }

        .btn-small {
            padding: 10px 18px;
            font-size: 0.9rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border-radius: var(--radius-sm);
            padding: 30px;
            text-align: center;
            border: 2px solid var(--border-color);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary-color);
        }

        .stat-value {
            font-size: 3.5rem;
            font-weight: 800;
            color: var(--primary-color);
            margin-bottom: 10px;
            font-family: 'Poppins', sans-serif;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
        }

        .stat-label {
            font-size: 1.1rem;
            color: var(--dark-color);
            font-weight: 500;
            margin-bottom: 25px;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            padding: 20px;
            animation: fadeIn 0.3s ease-out;
        }

        .modal-content {
            background: white;
            padding: 40px;
            border-radius: var(--radius);
            max-width: 800px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--shadow-lg);
            animation: modalSlideIn 0.4s ease-out;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--border-color);
        }

        .modal-header h2 {
            color: var(--dark-color);
            font-family: 'Poppins', sans-serif;
            font-size: 1.8rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 2rem;
            cursor: pointer;
            color: var(--gray-color);
            transition: var(--transition);
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .close-modal:hover {
            background: var(--light-color);
            color: var(--danger-color);
        }

        .form-group {
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 12px;
            color: var(--dark-color);
            font-weight: 600;
            font-size: 1.05rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        textarea {
            width: 100%;
            padding: 18px;
            border: 2px solid var(--border-color);
            border-radius: var(--radius-sm);
            font-size: 1rem;
            transition: var(--transition);
            background: var(--light-color);
            min-height: 200px;
            resize: vertical;
            font-family: inherit;
            line-height: 1.6;
        }

        textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            background: white;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15);
        }

        input[type="number"],
        input[type="text"],
        input[type="date"],
        select {
            width: 100%;
            padding: 16px 18px;
            border: 2px solid var(--border-color);
            border-radius: var(--radius-sm);
            font-size: 1rem;
            transition: var(--transition);
            background: var(--light-color);
        }

        input:focus, select:focus {
            outline: none;
            border-color: var(--primary-color);
            background: white;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15);
        }

        .image-upload {
            text-align: center;
            border: 3px dashed var(--border-color);
            padding: 50px 30px;
            border-radius: var(--radius-sm);
            cursor: pointer;
            transition: var(--transition);
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        }

        .image-upload:hover {
            border-color: var(--primary-color);
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            transform: translateY(-2px);
        }

        .image-upload i {
            font-size: 4rem;
            color: var(--primary-color);
            margin-bottom: 20px;
            opacity: 0.8;
        }

        .image-upload p {
            color: var(--dark-color);
            margin-bottom: 10px;
            font-size: 1.1rem;
            font-weight: 500;
        }

        .image-upload small {
            color: var(--gray-color);
            font-size: 0.9rem;
        }

        .current-image {
            text-align: center;
            margin-bottom: 30px;
        }

        .current-image img {
            max-width: 100%;
            max-height: 250px;
            border-radius: var(--radius-sm);
            border: 3px solid var(--border-color);
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .current-image img:hover {
            transform: scale(1.02);
        }

        .current-image p {
            margin-top: 15px;
            color: var(--gray-color);
            font-size: 0.95rem;
            font-family: 'Courier New', monospace;
            background: var(--light-color);
            padding: 10px;
            border-radius: 6px;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 25px;
            border-top: 2px solid var(--border-color);
        }

        .form-actions .btn {
            flex: 1;
            padding: 18px;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .html-editor {
            border: 2px solid var(--border-color);
            border-radius: var(--radius-sm);
            overflow: hidden;
            background: white;
        }

        .html-toolbar {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            padding: 15px;
            border-bottom: 2px solid var(--border-color);
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .html-button {
            background: white;
            border: 2px solid var(--border-color);
            padding: 10px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 500;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .html-button:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }

        .preview-toggle {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            margin-top: 15px;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .preview-toggle:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .html-preview {
            background: white;
            padding: 25px;
            border-radius: var(--radius-sm);
            border: 2px solid var(--border-color);
            margin-top: 20px;
            display: none;
            font-family: 'Georgia', serif;
            line-height: 1.8;
            font-size: 1.1rem;
        }

        .html-preview.show {
            display: block;
            animation: fadeIn 0.5s ease-out;
        }

        .footer {
            text-align: center;
            padding: 30px;
            color: var(--gray-color);
            font-size: 0.95rem;
            margin-top: 50px;
            border-top: 2px solid var(--border-color);
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }

        .footer p {
            margin: 10px 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .footer i {
            color: var(--primary-color);
        }

        /* Animation pour les cartes de section */
        .section-card {
            animation: cardAppear 0.5s ease-out forwards;
            opacity: 0;
            transform: translateY(20px);
        }

        @keyframes cardAppear {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Délai d'animation pour chaque carte */
        .section-card:nth-child(1) { animation-delay: 0.1s; }
        .section-card:nth-child(2) { animation-delay: 0.2s; }
        .section-card:nth-child(3) { animation-delay: 0.3s; }
        .section-card:nth-child(4) { animation-delay: 0.4s; }
        .section-card:nth-child(5) { animation-delay: 0.5s; }
        .section-card:nth-child(6) { animation-delay: 0.6s; }
        .section-card:nth-child(7) { animation-delay: 0.7s; }
        .section-card:nth-child(8) { animation-delay: 0.8s; }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .admin-container {
                padding: 20px 15px;
            }
            
            .header h1 {
                font-size: 2.3rem;
            }
            
            .sections-grid {
                grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .header {
                padding: 30px 20px;
            }
            
            .header h1 {
                font-size: 2rem;
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .user-info {
                position: relative;
                top: 0;
                right: 0;
                margin-top: 20px;
                justify-content: center;
            }
            
            .page-selector {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .page-selector select {
                min-width: 100%;
            }
            
            .tabs {
                justify-content: center;
            }
            
            .tab {
                padding: 15px 20px;
                font-size: 0.9rem;
            }
            
            .tab-content {
                padding: 20px;
            }
            
            .section {
                padding: 20px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .modal-content {
                padding: 25px;
            }
            
            .form-actions {
                flex-direction: column;
            }
        }

        @media (max-width: 480px) {
            .header h1 {
                font-size: 1.8rem;
            }
            
            .header-actions {
                flex-direction: column;
            }
            
            .back-to-admin, .btn-backup {
                width: 100%;
                justify-content: center;
            }
            
            .sections-grid {
                gap: 15px;
            }
            
            .section-card {
                padding: 20px;
            }
            
            .section-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }

        /* Scrollbar personnalisée */
        ::-webkit-scrollbar {
            width: 12px;
            height: 12px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 6px;
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            border-radius: 6px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, var(--primary-dark) 0%, #3730a3 100%);
        }

        /* Style pour les boutons de suppression */
        .btn-delete {
            background: linear-gradient(135deg, var(--danger-color) 0%, #b91c1c 100%);
            padding: 8px 16px;
            font-size: 0.9rem;
        }

        /* Style pour les statistiques */
        .stats-summary {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .stats-item {
            background: white;
            padding: 20px;
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow);
            flex: 1;
            min-width: 200px;
            text-align: center;
            border-top: 4px solid var(--primary-color);
        }

        .stats-item h4 {
            color: var(--gray-color);
            font-size: 0.9rem;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stats-item .value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark-color);
            font-family: 'Poppins', sans-serif;
        }

        /* Style pour les catégories vides */
        .empty-category {
            text-align: center;
            padding: 50px 30px;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: var(--radius-sm);
            border: 2px dashed var(--border-color);
            color: var(--gray-color);
        }

        .empty-category i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .empty-category p {
            font-size: 1.1rem;
            font-weight: 500;
        }

        /* Style pour les prévisualisations */
        .preview-section {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            padding: 40px;
            border-radius: var(--radius);
            text-align: center;
            margin-bottom: 30px;
        }

        .preview-section h3 {
            color: var(--dark-color);
            margin-bottom: 20px;
            font-size: 1.5rem;
        }

        .preview-section p {
            color: var(--gray-color);
            margin-bottom: 30px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.8;
        }

        .preview-btn {
            display: inline-flex;
            align-items: center;
            gap: 15px;
            padding: 18px 35px;
            font-size: 1.1rem;
            font-weight: 600;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            box-shadow: 0 10px 20px rgba(99, 102, 241, 0.3);
            transition: var(--transition);
        }

        .preview-btn:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: 0 15px 30px rgba(99, 102, 241, 0.4);
        }

        /* Style pour les indicateurs de statut */
        .status-indicator {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-active {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .status-inactive {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        /* Style pour les notifications */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 20px 25px;
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow-lg);
            z-index: 10000;
            animation: slideInRight 0.5s ease-out;
            display: flex;
            align-items: center;
            gap: 15px;
            max-width: 400px;
        }

        .notification-success {
            background: linear-gradient(135deg, var(--success-color) 0%, #059669 100%);
            color: white;
        }

        .notification-error {
            background: linear-gradient(135deg, var(--danger-color) 0%, #dc2626 100%);
            color: white;
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(100%);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        /* Style pour les tooltips */
        .tooltip {
            position: relative;
            cursor: help;
        }

        .tooltip::after {
            content: attr(title);
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            background: var(--dark-color);
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 0.85rem;
            white-space: nowrap;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
            z-index: 1000;
            margin-bottom: 8px;
        }

        .tooltip:hover::after {
            opacity: 1;
            visibility: visible;
        }

        /* Style pour les badges de compteur */
        .counter-badge {
            background: var(--primary-color);
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-left: 8px;
        }

        /* Style pour les séparateurs */
        .divider {
            height: 1px;
            background: linear-gradient(to right, transparent, var(--border-color), transparent);
            margin: 30px 0;
        }

        /* Style pour les cartes d'information */
        .info-card {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-left: 4px solid var(--primary-color);
            padding: 25px;
            border-radius: var(--radius-sm);
            margin-bottom: 30px;
        }

        .info-card h4 {
            color: var(--dark-color);
            margin-bottom: 15px;
            font-size: 1.2rem;
            font-weight: 600;
        }

        .info-card ul {
            list-style: none;
            padding-left: 0;
        }

        .info-card li {
            padding: 8px 0;
            color: var(--gray-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-card li::before {
            content: '✓';
            color: var(--success-color);
            font-weight: bold;
        }

        /* Style pour les étoiles de performance */
        .star-rating {
            display: inline-flex;
            gap: 2px;
        }

        .star-rating i {
            color: #ffc107;
        }

        /* Style pour les cartes de stagiaire */
        .stagiaire-card {
            background: var(--light-color);
            border-radius: var(--radius-sm);
            padding: 20px;
            border: 2px solid var(--border-color);
            transition: var(--transition);
        }

        .stagiaire-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary-color);
        }

        .row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -10px;
        }

        .col-6 {
            flex: 0 0 50%;
            padding: 0 10px;
        }

        .mb-3 {
            margin-bottom: 15px;
        }

        .mb-4 {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Header avec sélecteur de page -->
        <div class="header">
            <div class="header-content">
                <!-- <div class="user-info">
                    <span>👑 <?php echo htmlspecialchars($_SESSION['user_name']); ?> (Admin)</span>
                    <a href="logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </a>
                </div> -->
                
                <h1>
                    <i class="fas fa-edit"></i>
                     <?php echo $current_page_title; ?>
                </h1>
                
                <!-- <p>Modifiez le contenu de votre site web sans toucher au code. Toutes les modifications sont appliquées en temps réel.</p> -->
                
                <div class="page-selector">
                    <label for="page_select">
                        <i class="fas fa-file-alt"></i> Page à modifier :
                    </label>
                    <select id="page_select" onchange="window.location.href='page_manager.php?page='+this.value">
                        <option value="home" <?php echo $page_type === 'home' ? 'selected' : ''; ?>>
                            Développement App
                        </option>
                        <option value="agency" <?php echo $page_type === 'agency' ? 'selected' : ''; ?>>
                            Community Management
                        </option>
                        <option value="sec" <?php echo $page_type === 'sec' ? 'selected' : ''; ?>>
                            Sécurité Informatique
                        </option>
                        <option value="host" <?php echo $page_type === 'host' ? 'selected' : ''; ?>>
                            Hébergement Web
                        </option>
                        <option value="stage" <?php echo $page_type === 'stage' ? 'selected' : ''; ?>>
                            
                        </option>
                    </select>
                </div>
                
                <div class="header-actions">
                    <a href="admin.php" class="back-to-admin">
                        <i class="fas fa-arrow-left"></i> Retour au tableau de bord
                    </a>
                    
                    <button class="btn-backup" onclick="createBackup()">
                        <i class="fas fa-download"></i> Sauvegarder cette page
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Messages d'alerte -->
        <div class="messages-container">
            <?php if (!empty($errors)): ?>
                <div class="error-message">
                    <strong>
                        <i class="fas fa-exclamation-triangle"></i> Erreurs :
                    </strong>
                    <ul style="margin-top: 10px; margin-left: 20px;">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php if (isset($success) && $success): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Résumé des statistiques -->
        <div class="stats-summary">
            <div class="stats-item">
                <h4>Sections totales</h4>
                <div class="value"><?php echo count($sections); ?></div>
            </div>
            <div class="stats-item">
                <h4>Sections modifiées</h4>
                <div class="value">
                    <?php 
                    $modified_count = 0;
                    foreach ($sections as $section) {
                        if ($section['is_modified']) $modified_count++;
                    }
                    echo $modified_count;
                    ?>
                </div>
            </div>
            <div class="stats-item">
                <h4>Images</h4>
                <div class="value">
                    <?php 
                    $image_count = 0;
                    foreach ($sections as $section) {
                        if ($section['section_type'] === 'image') $image_count++;
                    }
                    echo $image_count;
                    ?>
                </div>
            </div>
            <div class="stats-item">
                <h4><?php echo $page_type === 'stage' ? 'Stagiaires' : 'Statistiques'; ?></h4>
                <div class="value"><?php echo $page_type === 'stage' ? count($stagiaires) : count($stats); ?></div>
            </div>
        </div>
        
        <!-- Onglets de navigation -->
        <div class="tab-container">
            <div class="tabs">
                <div class="tab active" onclick="switchTab('content')">
                    <i class="fas fa-text-height"></i> Contenu textuel
                    <span class="counter-badge"><?php echo count($sections); ?></span>
                </div>
                <?php if ($page_type === 'stage'): ?>
                <div class="tab" onclick="switchTab('stagiaires')">
                    <i class="fas fa-users"></i> Stagiaires
                    <span class="counter-badge"><?php echo count($stagiaires); ?></span>
                </div>
                <?php else: ?>
                <div class="tab" onclick="switchTab('stats')">
                    <i class="fas fa-chart-bar"></i> Statistiques
                    <span class="counter-badge"><?php echo count($stats); ?></span>
                </div>
                <?php endif; ?>
                <div class="tab" onclick="switchTab('images')">
                    <i class="fas fa-images"></i> Images
                    <span class="counter-badge">
                        <?php 
                        $image_count = 0;
                        foreach ($sections as $section) {
                            if ($section['section_type'] === 'image') $image_count++;
                        }
                        echo $image_count;
                        ?>
                    </span>
                </div>
                <div class="tab" onclick="switchTab('preview')">
                    <i class="fas fa-eye"></i> Aperçu
                </div>
            </div>
            
            <!-- Onglet Contenu textuel -->
            <div id="content-tab" class="tab-content active">
                <?php foreach ($grouped_sections as $category_name => $category_sections): 
                    if (empty($category_sections)) continue;
                    
                    $category_titles = [
                        'banner' => 'Bannière',
                        'services' => 'Services',
                        'why_choose_us' => 'Pourquoi nous choisir',
                        'development_process' => 'Processus de développement',
                        'realizations' => 'Nos réalisations',
                        'pricing' => 'Questions sur les prix',
                        'meta' => 'Métadonnées',
                        'other' => 'Autres sections',
                        'images' => 'Images'
                    ];
                    
                    $category_icons = [
                        'banner' => 'fa-image',
                        'services' => 'fa-cogs',
                        'why_choose_us' => 'fa-star',
                        'development_process' => 'fa-code',
                        'realizations' => 'fa-trophy',
                        'pricing' => 'fa-money-bill-wave',
                        'meta' => 'fa-info-circle',
                        'other' => 'fa-file-alt',
                        'images' => 'fa-images'
                    ];
                    
                    if ($category_name === 'images') continue; // On gère les images dans un onglet séparé
                ?>
                    <div class="category-header">
                        <h3>
                            <i class="fas <?php echo $category_icons[$category_name] ?? 'fa-file-alt'; ?>"></i>
                            <?php echo $category_titles[$category_name] ?? ucfirst(str_replace('_', ' ', $category_name)); ?>
                            <span style="font-size: 0.9rem; opacity: 0.9; margin-left: 15px;">
                                (<?php echo count($category_sections); ?> sections)
                            </span>
                        </h3>
                    </div>
                    
                    <div class="sections-grid">
                        <?php foreach ($category_sections as $section): 
                            if ($section['section_type'] === 'image') continue; // On saute les images ici
                        ?>
                            <div class="section-card <?php echo $section['is_modified'] ? 'modified' : ''; ?>">
                                <div class="section-header">
                                    <div class="section-key tooltip" title="Clé de la section">
                                        <?php echo htmlspecialchars($section['section_key']); ?>
                                    </div>
                                    <?php echo getModificationBadge($section['is_modified']); ?>
                                </div>
                                
                                <div class="section-content">
                                    <div class="text-content">
                                        <?php 
                                        if ($section['section_type'] === 'html') {
                                            echo strip_tags(truncateText($section['content'], 150));
                                        } else {
                                            echo htmlspecialchars(truncateText($section['content'], 150));
                                        }
                                        ?>
                                    </div>
                                </div>
                                
                                <div class="section-actions">
                                    <button class="btn btn-edit btn-small" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($section)); ?>)">
                                        <i class="fas fa-edit"></i> Modifier
                                    </button>
                                    <?php if ($section['is_modified']): ?>
                                        <a href="?page=<?php echo $page_type; ?>&restore_section=<?php echo $section['id']; ?>" 
                                           class="btn btn-restore btn-small"
                                           onclick="return confirm('Êtes-vous sûr de vouloir restaurer le contenu original ?')">
                                            <i class="fas fa-undo"></i> Restaurer
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="divider"></div>
                <?php endforeach; ?>
                
                <?php 
                // Vérifier s'il y a des sections dans d'autres catégories
                $has_content = false;
                foreach ($grouped_sections as $category_name => $category_sections) {
                    if ($category_name !== 'images' && !empty($category_sections)) {
                        $has_content = true;
                        break;
                    }
                }
                
                if (!$has_content): ?>
                    <div class="empty-category">
                        <i class="fas fa-file-alt"></i>
                        <p>Aucune section de contenu trouvée pour cette page.</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Onglet Stagiaires -->
            <?php if ($page_type === 'stage'): ?>
            <div id="stagiaires-tab" class="tab-content">
                <div class="section">
                    <h2>
                        <i class="fas fa-users"></i> 
                        Gestion des stagiaires
                        <span style="font-size: 1rem; color: var(--gray-color);">
                            (<?php echo count($stagiaires); ?> stagiaires)
                        </span>
                    </h2>
                    
                    <div class="mb-4">
                        <button class="btn btn-success" onclick="openAddStagiaireModal()">
                            <i class="fas fa-plus"></i> Ajouter un stagiaire
                        </button>
                    </div>
                    
                    <?php if (!empty($stagiaires)): ?>
                        <div class="sections-grid">
                            <?php foreach ($stagiaires as $stagiaire): ?>
                                <div class="section-card stagiaire-card">
                                    <div class="section-header">
                                        <div class="section-key">
                                            #<?php echo $stagiaire['id']; ?>
                                        </div>
                                        <span class="status-indicator <?php echo $stagiaire['statut'] === 'terminé' ? 'status-active' : 'status-inactive'; ?>">
                                            <?php echo ucfirst($stagiaire['statut']); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="section-content">
                                        <?php if (!empty($stagiaire['photo'])): ?>
                                            <div class="image-content mb-3">
                                                <img src="<?php echo htmlspecialchars($stagiaire['photo']); ?>" 
                                                     class="image-preview" 
                                                     alt="<?php echo htmlspecialchars($stagiaire['nom_complet']); ?>"
                                                     onerror="this.src='assets/images/logo/app.png'">
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="text-content">
                                            <strong>Nom :</strong> <?php echo htmlspecialchars($stagiaire['nom_complet']); ?><br>
                                            <strong>École :</strong> <?php echo htmlspecialchars($stagiaire['ecole']); ?><br>
                                            <strong>Période :</strong> 
                                            <?php 
                                            if ($stagiaire['date_debut']) {
                                                echo date('d/m/Y', strtotime($stagiaire['date_debut']));
                                            }
                                            if ($stagiaire['date_fin']) {
                                                echo ' - ' . date('d/m/Y', strtotime($stagiaire['date_fin']));
                                            }
                                            ?><br>
                                            <strong>Performances :</strong> 
                                            <?php 
                                            for ($i = 1; $i <= 5; $i++) {
                                                if ($i <= $stagiaire['performances']) {
                                                    echo '<i class="fas fa-star" style="color:#ffc107;"></i>';
                                                } elseif ($i - 0.5 <= $stagiaire['performances']) {
                                                    echo '<i class="fas fa-star-half-alt" style="color:#ffc107;"></i>';
                                                } else {
                                                    echo '<i class="far fa-star" style="color:#ffc107;"></i>';
                                                }
                                            }
                                            ?>
                                        </div>
                                    </div>
                                    
                                    <div class="section-actions">
                                        <button class="btn btn-edit btn-small" onclick="openEditStagiaireModal(<?php echo htmlspecialchars(json_encode($stagiaire)); ?>)">
                                            <i class="fas fa-edit"></i> Modifier
                                        </button>
                                        <a href="?page=stage&delete_stagiaire=<?php echo $stagiaire['id']; ?>" 
                                           class="btn btn-danger btn-small"
                                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce stagiaire ?')">
                                            <i class="fas fa-trash"></i> Supprimer
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-category">
                            <i class="fas fa-users"></i>
                            <p>Aucun stagiaire enregistré pour le moment.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Onglet Statistiques -->
            <?php if ($page_type !== 'stage'): ?>
            <div id="stats-tab" class="tab-content">
                <div class="section">
                    <h2>
                        <i class="fas fa-chart-bar"></i> 
                        Gestion des statistiques
                        <span style="font-size: 1rem; color: var(--gray-color);">
                            (<?php echo count($stats); ?> statistiques)
                        </span>
                    </h2>
                    
                    <?php if (!empty($stats)): ?>
                        <div class="stats-grid">
                            <?php foreach ($stats as $stat): ?>
                                <div class="stat-card">
                                    <div class="stat-value"><?php echo $stat['stat_value']; ?></div>
                                    <div class="stat-label"><?php echo htmlspecialchars($stat['stat_label']); ?></div>
                                    <button class="btn btn-edit btn-small" onclick="openStatModal(<?php echo htmlspecialchars(json_encode($stat)); ?>)">
                                        <i class="fas fa-edit"></i> Modifier
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-category">
                            <i class="fas fa-chart-bar"></i>
                            <p>Aucune statistique trouvée pour cette page.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Onglet Images -->
            <div id="images-tab" class="tab-content">
                <div class="section">
                    <h2>
                        <i class="fas fa-images"></i> 
                        Gestion des images
                        <span style="font-size: 1rem; color: var(--gray-color);">
                            (<?php 
                            $image_count = 0;
                            foreach ($sections as $section) {
                                if ($section['section_type'] === 'image') $image_count++;
                            }
                            echo $image_count;
                            ?> images)
                        </span>
                    </h2>
                    
                    <?php if (!empty($grouped_sections['images'])): ?>
                        <div class="sections-grid">
                            <?php foreach ($grouped_sections['images'] as $section): ?>
                                <div class="section-card <?php echo $section['is_modified'] ? 'modified' : ''; ?>">
                                    <div class="section-header">
                                        <div class="section-key tooltip" title="Clé de l'image">
                                            <?php echo htmlspecialchars($section['section_key']); ?>
                                        </div>
                                        <?php echo getModificationBadge($section['is_modified']); ?>
                                    </div>
                                    
                                    <div class="section-content">
                                        <?php if (!empty($section['content']) && file_exists($section['content'])): ?>
                                            <div class="image-content">
                                                <img src="<?php echo htmlspecialchars($section['content']); ?>" 
                                                     class="image-preview" 
                                                     alt="<?php echo htmlspecialchars($section['section_key']); ?>"
                                                     onerror="this.src='assets/images/default.jpg'">
                                                <div class="image-path">
                                                    <?php echo htmlspecialchars($section['content']); ?>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <div class="no-image">
                                                <i class="fas fa-image"></i><br>
                                                Aucune image définie
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="section-actions">
                                        <button class="btn btn-edit btn-small" onclick="openImageModal(<?php echo htmlspecialchars(json_encode($section)); ?>)">
                                            <i class="fas fa-camera"></i> Changer l'image
                                        </button>
                                        <?php if ($section['is_modified']): ?>
                                            <a href="?page=<?php echo $page_type; ?>&restore_section=<?php echo $section['id']; ?>" 
                                               class="btn btn-restore btn-small"
                                               onclick="return confirm('Êtes-vous sûr de vouloir restaurer l\'image originale ?')">
                                                <i class="fas fa-undo"></i> Restaurer
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-category">
                            <i class="fas fa-images"></i>
                            <p>Aucune image trouvée pour cette page.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Onglet Aperçu -->
            <div id="preview-tab" class="tab-content">
                <div class="section">
                    <h2><i class="fas fa-eye"></i> Aperçu des modifications</h2>
                    
                    <div class="preview-section">
                        <h3>Voir votre page en direct</h3>
                        <p>
                            Cliquez sur le bouton ci-dessous pour ouvrir votre page dans un nouvel onglet.
                            Toutes les modifications que vous avez effectuées sont appliquées en temps réel.
                        </p>
                        <a href="<?php echo getPreviewUrl($page_type); ?>" target="_blank" class="preview-btn">
                            <i class="fas fa-external-link-alt"></i> Voir la page en direct
                        </a>
                    </div>
                    
                    <div class="info-card">
                        <h4>Comment ça marche ?</h4>
                        <ul>
                            <li><strong>Modification :</strong> Cliquez sur "Modifier" pour changer le contenu d'une section</li>
                            <li><strong>Restauration :</strong> Si vous avez modifié une section, vous pouvez la restaurer à son état original</li>
                            <li><strong>Images :</strong> Vous pouvez remplacer les images existantes par de nouvelles</li>
                            <li><strong>Statistiques :</strong> Mettez à jour les chiffres de votre entreprise</li>
                            <li><strong>Stagiaires :</strong> Gérez la liste des stagiaires et leurs informations</li>
                            <li><strong>Aperçu :</strong> Les modifications sont visibles immédiatement sur votre site</li>
                            <li><strong>Sauvegarde :</strong> Vous pouvez créer une sauvegarde de la page à tout moment</li>
                        </ul>
                    </div>
                    
                    <div class="info-card">
                        <h4>Conseils d'utilisation</h4>
                        <ul>
                            <li>Toujours vérifier l'aperçu après des modifications importantes</li>
                            <li>Utilisez le bouton de sauvegarde avant de faire des changements majeurs</li>
                            <li>Pour les textes longs, utilisez le format HTML pour une meilleure mise en forme</li>
                            <li>Les images doivent être optimisées pour le web (max 2MB)</li>
                            <li>Vous pouvez restaurer une section à tout moment si vous n'êtes pas satisfait</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="footer">
            <p><i class="fas fa-sync-alt"></i> Système de gestion de contenu en temps réel</p>
            <p>© <?php echo date('Y'); ?> Ghostroar Digital - Tous droits réservés</p>
            <p>Version 2.0 | Dernière connexion : <?php echo date('d/m/Y H:i'); ?></p>
        </div>
    </div>
    
    <!-- Modal d'édition de texte -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Modifier le contenu</h2>
                <button class="close-modal" onclick="closeEditModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" action="" id="editForm">
                <input type="hidden" id="edit_section_id" name="section_id">
                <input type="hidden" id="edit_section_type" name="section_type">
                
                <div class="form-group">
                    <label for="edit_content">
                        <i class="fas fa-align-left"></i> Contenu :
                    </label>
                    <div id="textEditor" style="display: none;">
                        <div class="html-editor">
                            <div class="html-toolbar">
                                <button type="button" class="html-button" onclick="formatText('bold')">
                                    <i class="fas fa-bold"></i> Gras
                                </button>
                                <button type="button" class="html-button" onclick="formatText('italic')">
                                    <i class="fas fa-italic"></i> Italique
                                </button>
                                <button type="button" class="html-button" onclick="formatText('underline')">
                                    <i class="fas fa-underline"></i> Souligné
                                </button>
                                <button type="button" class="html-button" onclick="formatText('h3')">
                                    <i class="fas fa-heading"></i> Titre 3
                                </button>
                                <button type="button" class="html-button" onclick="formatText('h4')">
                                    <i class="fas fa-heading"></i> Titre 4
                                </button>
                                <button type="button" class="html-button" onclick="formatText('h5')">
                                    <i class="fas fa-heading"></i> Titre 5
                                </button>
                                <button type="button" class="html-button" onclick="formatText('p')">
                                    <i class="fas fa-paragraph"></i> Paragraphe
                                </button>
                                <button type="button" class="html-button" onclick="formatText('br')">
                                    <i class="fas fa-level-down-alt"></i> Retour ligne
                                </button>
                                <button type="button" class="html-button" onclick="formatText('link')">
                                    <i class="fas fa-link"></i> Lien
                                </button>
                                <button type="button" class="html-button" onclick="formatText('list')">
                                    <i class="fas fa-list"></i> Liste
                                </button>
                            </div>
                            <textarea id="edit_content_html" name="content" style="height: 300px;" placeholder="Entrez votre contenu HTML ici..."></textarea>
                        </div>
                        <button type="button" class="preview-toggle" onclick="togglePreview()">
                            <i class="fas fa-eye"></i> Aperçu
                        </button>
                        <div id="htmlPreview" class="html-preview"></div>
                    </div>
                    <textarea id="edit_content_text" name="content" style="display: none;" placeholder="Entrez votre contenu texte ici..."></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-danger" onclick="closeEditModal()">
                        <i class="fas fa-times"></i> Annuler
                    </button>
                    <button type="submit" name="edit_section" class="btn btn-success">
                        <i class="fas fa-save"></i> Enregistrer les modifications
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal d'édition d'image -->
    <div id="imageModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-image"></i> Changer l'image</h2>
                <button class="close-modal" onclick="closeImageModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data" id="imageForm">
                <input type="hidden" id="image_section_id" name="image_section_id">
                
                <div class="form-group">
                    <div class="current-image" id="currentImageContainer">
                        <!-- L'image actuelle sera affichée ici -->
                    </div>
                    
                    <div class="image-upload" onclick="document.getElementById('imageInput').click()">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Cliquez pour sélectionner une nouvelle image</p>
                        <small>Formats acceptés : JPG, PNG, GIF, WEBP (max 2MB)</small>
                    </div>
                    <input type="file" id="imageInput" name="section_image" accept="image/*" style="display: none;" 
                           onchange="previewSelectedImage(this)">
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-danger" onclick="closeImageModal()">
                        <i class="fas fa-times"></i> Annuler
                    </button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-upload"></i> Uploader l'image
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal d'édition de statistique -->
    <div id="statModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-chart-bar"></i> Modifier la statistique</h2>
                <button class="close-modal" onclick="closeStatModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" action="" id="statForm">
                <input type="hidden" id="stat_id" name="stat_id">
                
                <div class="form-group">
                    <label for="stat_value">
                        <i class="fas fa-hashtag"></i> Valeur :
                    </label>
                    <input type="number" id="stat_value" name="stat_value" min="0" required 
                           placeholder="Entrez la valeur numérique">
                </div>
                
                <div class="form-group">
                    <label for="stat_label">
                        <i class="fas fa-tag"></i> Libellé :
                    </label>
                    <input type="text" id="stat_label" name="stat_label" required 
                           placeholder="Entrez le libellé de la statistique">
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-danger" onclick="closeStatModal()">
                        <i class="fas fa-times"></i> Annuler
                    </button>
                    <button type="submit" name="edit_stat" class="btn btn-success">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Ajout Stagiaire -->
    <div id="addStagiaireModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-user-plus"></i> Ajouter un stagiaire</h2>
                <button class="close-modal" onclick="closeAddStagiaireModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="nom_complet"><i class="fas fa-user"></i> Nom complet :</label>
                    <input type="text" id="nom_complet" name="nom_complet" required placeholder="Nom et prénom">
                </div>
                
                <div class="form-group">
                    <label for="ecole"><i class="fas fa-graduation-cap"></i> École :</label>
                    <input type="text" id="ecole" name="ecole" required placeholder="Nom de l'école">
                </div>
                
                <div class="form-group">
                    <label for="statut"><i class="fas fa-info-circle"></i> Statut :</label>
                    <select id="statut" name="statut" required>
                        <option value="en_cours">En cours</option>
                        <option value="terminé" selected>Terminé</option>
                    </select>
                </div>
                
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="date_debut"><i class="fas fa-calendar-alt"></i> Date début :</label>
                            <input type="date" id="date_debut" name="date_debut">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label for="date_fin"><i class="fas fa-calendar-alt"></i> Date fin :</label>
                            <input type="date" id="date_fin" name="date_fin">
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="performances"><i class="fas fa-star"></i> Performances (0-5) :</label>
                    <input type="number" id="performances" name="performances" min="0" max="5" step="0.5" value="0">
                </div>
                
                <div class="form-group">
                    <label for="display_order"><i class="fas fa-sort-numeric-down"></i> Ordre d'affichage :</label>
                    <input type="number" id="display_order" name="display_order" min="0" value="0">
                </div>
                
                <div class="form-group">
                    <label for="photo"><i class="fas fa-camera"></i> Photo :</label>
                    <input type="file" id="photo" name="photo" accept="image/*">
                    <small>Formats: JPG, PNG, GIF, WEBP (max 2MB)</small>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-danger" onclick="closeAddStagiaireModal()">
                        <i class="fas fa-times"></i> Annuler
                    </button>
                    <button type="submit" name="add_stagiaire" class="btn btn-success">
                        <i class="fas fa-save"></i> Ajouter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Édition Stagiaire -->
    <div id="editStagiaireModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-user-edit"></i> Modifier le stagiaire</h2>
                <button class="close-modal" onclick="closeEditStagiaireModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" id="edit_stagiaire_id" name="stagiaire_id">
                
                <div id="currentPhotoPreview" class="mb-3"></div>
                
                <div class="form-group">
                    <label for="edit_nom_complet"><i class="fas fa-user"></i> Nom complet :</label>
                    <input type="text" id="edit_nom_complet" name="nom_complet" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_ecole"><i class="fas fa-graduation-cap"></i> École :</label>
                    <input type="text" id="edit_ecole" name="ecole" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_statut"><i class="fas fa-info-circle"></i> Statut :</label>
                    <select id="edit_statut" name="statut" required>
                        <option value="en_cours">En cours</option>
                        <option value="terminé">Terminé</option>
                    </select>
                </div>
                
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="edit_date_debut"><i class="fas fa-calendar-alt"></i> Date début :</label>
                            <input type="date" id="edit_date_debut" name="date_debut">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label for="edit_date_fin"><i class="fas fa-calendar-alt"></i> Date fin :</label>
                            <input type="date" id="edit_date_fin" name="date_fin">
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="edit_performances"><i class="fas fa-star"></i> Performances (0-5) :</label>
                    <input type="number" id="edit_performances" name="performances" min="0" max="5" step="0.5">
                </div>
                
                <div class="form-group">
                    <label for="edit_display_order"><i class="fas fa-sort-numeric-down"></i> Ordre d'affichage :</label>
                    <input type="number" id="edit_display_order" name="display_order" min="0">
                </div>
                
                <div class="form-group">
                    <label for="edit_photo"><i class="fas fa-camera"></i> Nouvelle photo :</label>
                    <input type="file" id="edit_photo" name="photo" accept="image/*">
                    <small>Laissez vide pour conserver l'actuelle</small>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-danger" onclick="closeEditStagiaireModal()">
                        <i class="fas fa-times"></i> Annuler
                    </button>
                    <button type="submit" name="edit_stagiaire" class="btn btn-success">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Variables globales
        let currentSection = null;
        let currentPageType = '<?php echo $page_type; ?>';

        // Gestion des onglets
        function switchTab(tabName) {
            // Masquer tous les onglets
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Désactiver tous les boutons d'onglets
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Activer l'onglet sélectionné
            const targetTab = document.getElementById(tabName + '-tab');
            if (targetTab) {
                targetTab.classList.add('active');
            }
            
            // Activer le bouton de l'onglet
            const tabs = document.querySelectorAll('.tab');
            tabs.forEach(tab => {
                const text = tab.textContent.toLowerCase();
                if (text.includes(tabName === 'content' ? 'contenu' : 
                                 tabName === 'stats' ? 'statistiques' :
                                 tabName === 'stagiaires' ? 'stagiaires' :
                                 tabName === 'images' ? 'images' : 
                                 'aperçu')) {
                    tab.classList.add('active');
                }
            });
            
            // Sauvegarder l'onglet actif dans localStorage
            localStorage.setItem('activeTab', tabName);
        }

        // Fonctions pour les modals stagiaires
        function openAddStagiaireModal() {
            document.getElementById('addStagiaireModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeAddStagiaireModal() {
            document.getElementById('addStagiaireModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        function openEditStagiaireModal(stagiaire) {
            document.getElementById('edit_stagiaire_id').value = stagiaire.id;
            document.getElementById('edit_nom_complet').value = stagiaire.nom_complet;
            document.getElementById('edit_ecole').value = stagiaire.ecole;
            document.getElementById('edit_statut').value = stagiaire.statut;
            document.getElementById('edit_date_debut').value = stagiaire.date_debut;
            document.getElementById('edit_date_fin').value = stagiaire.date_fin;
            document.getElementById('edit_performances').value = stagiaire.performances;
            document.getElementById('edit_display_order').value = stagiaire.display_order;
            
            // Afficher la photo actuelle
            const preview = document.getElementById('currentPhotoPreview');
            if (stagiaire.photo) {
                preview.innerHTML = `
                    <h4 style="color: var(--dark-color); margin-bottom: 15px;">
                        <i class="fas fa-image"></i> Photo actuelle
                    </h4>
                    <img src="${stagiaire.photo}" alt="Photo actuelle" style="max-width: 200px; border-radius: var(--radius-sm);">
                    <p>${stagiaire.photo.split('/').pop()}</p>
                `;
            } else {
                preview.innerHTML = `
                    <div class="no-image">
                        <i class="fas fa-image"></i>
                        <p>Aucune photo définie</p>
                    </div>
                `;
            }
            
            document.getElementById('editStagiaireModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeEditStagiaireModal() {
            document.getElementById('editStagiaireModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // Ouvrir le modal d'édition
        function openEditModal(section) {
            currentSection = section;
            document.getElementById('edit_section_id').value = section.id;
            document.getElementById('edit_section_type').value = section.section_type;
            
            const textEditor = document.getElementById('textEditor');
            const textArea = document.getElementById('edit_content_text');
            const htmlArea = document.getElementById('edit_content_html');
            
            if (section.section_type === 'html') {
                textEditor.style.display = 'block';
                textArea.style.display = 'none';
                htmlArea.value = section.content;
                // Ajuster la hauteur automatiquement
                htmlArea.style.height = 'auto';
                htmlArea.style.height = (htmlArea.scrollHeight) + 'px';
            } else {
                textEditor.style.display = 'none';
                textArea.style.display = 'block';
                textArea.value = section.content;
                // Ajuster la hauteur automatiquement
                textArea.style.height = 'auto';
                textArea.style.height = (textArea.scrollHeight) + 'px';
            }
            
            document.getElementById('editModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
            
            // Ajouter un listener pour l'auto-resize
            const activeTextarea = section.section_type === 'html' ? htmlArea : textArea;
            activeTextarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
        }

        // Fermer le modal d'édition
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
            document.body.style.overflow = 'auto';
            currentSection = null;
        }

        // Ouvrir le modal d'image
        function openImageModal(section) {
            currentSection = section;
            document.getElementById('image_section_id').value = section.id;
            
            const container = document.getElementById('currentImageContainer');
            if (section.content && section.content.trim() !== '') {
                container.innerHTML = `
                    <h4 style="color: var(--dark-color); margin-bottom: 15px;">
                        <i class="fas fa-image"></i> Image actuelle
                    </h4>
                    <img src="${section.content}" alt="Image actuelle" 
                         onerror="this.src='assets/images/default.jpg'">
                    <p>${section.content}</p>
                `;
            } else {
                container.innerHTML = `
                    <div class="no-image">
                        <i class="fas fa-image"></i>
                        <p>Aucune image définie actuellement</p>
                    </div>
                `;
            }
            
            document.getElementById('imageModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        // Fermer le modal d'image
        function closeImageModal() {
            document.getElementById('imageModal').style.display = 'none';
            document.body.style.overflow = 'auto';
            currentSection = null;
        }

        // Ouvrir le modal de statistique
        function openStatModal(stat) {
            document.getElementById('stat_id').value = stat.id;
            document.getElementById('stat_value').value = stat.stat_value;
            document.getElementById('stat_label').value = stat.stat_label;
            
            document.getElementById('statModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        // Fermer le modal de statistique
        function closeStatModal() {
            document.getElementById('statModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // Prévisualiser l'image sélectionnée
        function previewSelectedImage(input) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                
                // Vérifier la taille du fichier (max 2MB)
                if (file.size > 2 * 1024 * 1024) {
                    alert('Le fichier est trop volumineux. Maximum 2MB.');
                    input.value = '';
                    return;
                }
                
                // Vérifier le type de fichier
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                if (!allowedTypes.includes(file.type)) {
                    alert('Type de fichier non autorisé. Seules les images JPG, PNG, GIF et WEBP sont acceptées.');
                    input.value = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    const container = document.getElementById('currentImageContainer');
                    container.innerHTML = `
                        <h4 style="color: var(--dark-color); margin-bottom: 15px;">
                            <i class="fas fa-image"></i> Nouvelle image sélectionnée
                        </h4>
                        <img src="${e.target.result}" alt="Nouvelle image">
                        <p>${file.name} (${(file.size / 1024).toFixed(2)} KB)</p>
                    `;
                }
                reader.readAsDataURL(file);
            }
        }

        // Formatage HTML
        function formatText(command) {
            const textarea = document.getElementById('edit_content_html');
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const selectedText = textarea.value.substring(start, end);
            
            let formattedText = '';
            
            switch(command) {
                case 'bold':
                    formattedText = `<strong>${selectedText}</strong>`;
                    break;
                case 'italic':
                    formattedText = `<em>${selectedText}</em>`;
                    break;
                case 'underline':
                    formattedText = `<u>${selectedText}</u>`;
                    break;
                case 'h3':
                    formattedText = `<h3>${selectedText}</h3>`;
                    break;
                case 'h4':
                    formattedText = `<h4>${selectedText}</h4>`;
                    break;
                case 'h5':
                    formattedText = `<h5>${selectedText}</h5>`;
                    break;
                case 'p':
                    formattedText = `<p>${selectedText}</p>`;
                    break;
                case 'br':
                    formattedText = `${selectedText}<br>`;
                    break;
                case 'link':
                    const url = prompt('Entrez l\'URL du lien :', 'https://');
                    if (url) {
                        formattedText = `<a href="${url}" target="_blank" rel="noopener noreferrer">${selectedText}</a>`;
                    } else {
                        formattedText = selectedText;
                    }
                    break;
                case 'list':
                    const listType = prompt('Type de liste (ul pour non ordonnée, ol pour ordonnée):', 'ul');
                    if (listType === 'ul' || listType === 'ol') {
                        const items = selectedText.split('\n').filter(item => item.trim() !== '');
                        const listItems = items.map(item => `<li>${item.trim()}</li>`).join('\n');
                        formattedText = `<${listType}>\n${listItems}\n</${listType}>`;
                    } else {
                        formattedText = selectedText;
                    }
                    break;
                default:
                    formattedText = selectedText;
            }
            
            textarea.value = textarea.value.substring(0, start) + formattedText + textarea.value.substring(end);
            textarea.focus();
            textarea.setSelectionRange(start + formattedText.length, start + formattedText.length);
            
            // Ajuster la hauteur
            textarea.style.height = 'auto';
            textarea.style.height = (textarea.scrollHeight) + 'px';
        }

        // Aperçu HTML
        function togglePreview() {
            const preview = document.getElementById('htmlPreview');
            const textarea = document.getElementById('edit_content_html');
            
            if (preview.classList.contains('show')) {
                preview.classList.remove('show');
            } else {
                preview.innerHTML = textarea.value;
                preview.classList.add('show');
            }
        }

        // Créer une sauvegarde
        function createBackup() {
            if (confirm('Voulez-vous créer une sauvegarde de cette page ?')) {
                window.location.href = `?page=<?php echo $page_type; ?>&backup_page=<?php echo $page_type; ?>`;
            }
        }

        // Fermer les modals en cliquant en dehors
        window.onclick = function(event) {
            const editModal = document.getElementById('editModal');
            const imageModal = document.getElementById('imageModal');
            const statModal = document.getElementById('statModal');
            const addStagiaireModal = document.getElementById('addStagiaireModal');
            const editStagiaireModal = document.getElementById('editStagiaireModal');
            
            if (event.target === editModal) closeEditModal();
            if (event.target === imageModal) closeImageModal();
            if (event.target === statModal) closeStatModal();
            if (event.target === addStagiaireModal) closeAddStagiaireModal();
            if (event.target === editStagiaireModal) closeEditStagiaireModal();
        };

        // Fermer les modals avec la touche Escape
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeEditModal();
                closeImageModal();
                closeStatModal();
                closeAddStagiaireModal();
                closeEditStagiaireModal();
            }
        });

        // Validation des formulaires
        document.addEventListener('DOMContentLoaded', function() {
            // Restaurer l'onglet actif
            const savedTab = localStorage.getItem('activeTab');
            if (savedTab) {
                switchTab(savedTab);
            }

            // Validation du formulaire d'édition
            const editForm = document.getElementById('editForm');
            if (editForm) {
                editForm.addEventListener('submit', function(e) {
                    const sectionType = document.getElementById('edit_section_type').value;
                    let content = '';
                    
                    if (sectionType === 'html') {
                        content = document.getElementById('edit_content_html').value;
                    } else {
                        content = document.getElementById('edit_content_text').value;
                    }
                    
                    if (!content.trim()) {
                        e.preventDefault();
                        showNotification('Le contenu ne peut pas être vide.', 'error');
                        return false;
                    }
                    return true;
                });
            }
            
            // Validation du formulaire d'image
            const imageForm = document.getElementById('imageForm');
            if (imageForm) {
                imageForm.addEventListener('submit', function(e) {
                    const fileInput = document.getElementById('imageInput');
                    if (!fileInput.files || fileInput.files.length === 0) {
                        e.preventDefault();
                        showNotification('Veuillez sélectionner une image.', 'error');
                        return false;
                    }
                    return true;
                });
            }
            
            // Validation du formulaire de statistique
            const statForm = document.getElementById('statForm');
            if (statForm) {
                statForm.addEventListener('submit', function(e) {
                    const value = document.getElementById('stat_value').value;
                    const label = document.getElementById('stat_label').value;
                    
                    if (!value || value < 0) {
                        e.preventDefault();
                        showNotification('La valeur doit être un nombre positif.', 'error');
                        return false;
                    }
                    
                    if (!label.trim()) {
                        e.preventDefault();
                        showNotification('Le libellé ne peut pas être vide.', 'error');
                        return false;
                    }
                    
                    return true;
                });
            }
            
            // Ajouter des tooltips
            document.querySelectorAll('.tooltip').forEach(element => {
                element.addEventListener('mouseenter', function() {
                    const tooltip = document.createElement('div');
                    tooltip.className = 'notification notification-info';
                    tooltip.style.position = 'fixed';
                    tooltip.style.top = (this.getBoundingClientRect().top - 50) + 'px';
                    tooltip.style.left = (this.getBoundingClientRect().left + this.offsetWidth / 2) + 'px';
                    tooltip.style.transform = 'translateX(-50%)';
                    tooltip.textContent = this.getAttribute('title');
                    tooltip.id = 'dynamic-tooltip';
                    document.body.appendChild(tooltip);
                });
                
                element.addEventListener('mouseleave', function() {
                    const tooltip = document.getElementById('dynamic-tooltip');
                    if (tooltip) {
                        tooltip.remove();
                    }
                });
            });
        });

        // Fonction pour afficher des notifications
        function showNotification(message, type = 'success') {
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `
                <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
                <span>${message}</span>
            `;
            
            document.body.appendChild(notification);
            
            // Supprimer la notification après 5 secondes
            setTimeout(() => {
                notification.style.animation = 'slideInRight 0.5s ease-out reverse';
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.parentNode.removeChild(notification);
                    }
                }, 500);
            }, 5000);
        }

        // Auto-resize des textareas
        document.querySelectorAll('textarea').forEach(textarea => {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
            
            // Initial resize
            textarea.style.height = 'auto';
            textarea.style.height = (textarea.scrollHeight) + 'px';
        });

        // Confirmation pour les actions critiques
        document.querySelectorAll('a[onclick*="confirm"]').forEach(link => {
            const originalOnclick = link.getAttribute('onclick');
            link.setAttribute('onclick', '');
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const message = this.getAttribute('onclick')?.match(/confirm\('([^']+)'/)?.[1] || 'Êtes-vous sûr ?';
                if (confirm(message)) {
                    window.location.href = this.href;
                }
            });
        });

        // Animation d'entrée pour les cartes
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.animationPlayState = 'running';
                }
            });
        }, observerOptions);

        document.querySelectorAll('.section-card').forEach(card => {
            card.style.animationPlayState = 'paused';
            observer.observe(card);
        });
    </script>
</body>
</html>