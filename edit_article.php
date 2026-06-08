<?php
// edit_article.php - Page pour modifier un article (Design Facebook/YouTube)
require_once 'config.php';

// Définir l'encodage des caractères
header('Content-Type: text/html; charset=utf-8');
mb_internal_encoding('UTF-8');

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$pdo = getConnection();
// Définir l'encodage UTF-8 pour la connexion PDO
$pdo->exec("SET NAMES 'utf8'");
$pdo->exec("SET CHARACTER SET utf8");

$errors = [];
$success = '';

$article_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$redactor_id = isset($_GET['redactor_id']) ? (int)$_GET['redactor_id'] : 0;

// Récupérer l'article à modifier
$article = null;
$mediasArticle = [];
$categories = [];

if ($article_id > 0) {
    try {
        // Récupérer l'article avec toutes les informations
        $stmt = $pdo->prepare("
            SELECT a.*, u.nom as redacteur_nom, u.email as redacteur_email,
                   c.nom as categorie_nom, c.couleur as categorie_couleur
            FROM articles a 
            LEFT JOIN utilisateurs u ON a.id_redacteur = u.id 
            LEFT JOIN categories c ON a.categorie_id = c.id
            WHERE a.id = ?
        ");
        $stmt->execute([$article_id]);
        $article = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$article) {
            $errors[] = "Article non trouvé.";
        } else {
            // Convertir les données de l'article pour l'affichage
            $article = array_map(function($value) {
                if (is_string($value)) {
                    // Décoder les entités HTML et assurer l'UTF-8
                    $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
                }
                return $value;
            }, $article);
            
            // Si le redactor_id n'est pas fourni, le récupérer depuis l'article
            if ($redactor_id <= 0) {
                $redactor_id = $article['id_redacteur'];
            }
            
            // Récupérer les médias de l'article
            $stmt = $pdo->prepare("SELECT * FROM medias WHERE id_article = ? ORDER BY type_media, id");
            $stmt->execute([$article_id]);
            $mediasArticle = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Récupérer les catégories actives
            $stmt = $pdo->prepare("SELECT id, nom, couleur FROM categories WHERE statut = 'active' ORDER BY nom ASC");
            $stmt->execute();
            $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Convertir les catégories pour l'affichage
            $categories = array_map(function($category) {
                $category['nom'] = html_entity_decode($category['nom'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                return $category;
            }, $categories);
        }
    } catch(PDOException $e) {
        $errors[] = "Erreur de base de données : " . $e->getMessage();
    }
} else {
    $errors[] = "ID d'article non spécifié.";
}

// Fonction pour nettoyer et préparer les données textuelles
function cleanText($text) {
    if (is_string($text)) {
        // Supprimer les balises HTML dangereuses mais garder le formatage basique
        $text = strip_tags($text, '<p><br><strong><em><u><h1><h2><h3><h4><h5><h6><ul><ol><li><a><img><table><tr><td><th><div><span>');
        
        // Convertir les entités HTML en caractères normaux
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        
        // Assurer l'encodage UTF-8
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        
        // Nettoyer les espaces et retours à la ligne
        $text = trim($text);
    }
    return $text;
}

// Gestion de la modification de l'article
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['modifier_article'])) {
    // Récupérer et nettoyer les données
    $titre = cleanText($_POST['titre'] ?? '');
    $description = cleanText($_POST['description'] ?? '');
    $contenu = cleanText($_POST['contenu'] ?? '');
    $categorie_id = isset($_POST['categorie_id']) ? (int)$_POST['categorie_id'] : 0;
    $statut = $_POST['statut'] ?? 'brouillon';
    $date_publication = $_POST['date_publication'] ?? '';
    $heure_publication = $_POST['heure_publication'] ?? '';
    
    // Validation
    $validationErrors = [];
    
    if (empty($titre)) $validationErrors[] = "Le titre est obligatoire.";
    if (empty($description)) $validationErrors[] = "La description est obligatoire.";
    if (empty($contenu) || $contenu === '<p><br></p>' || $contenu === '<p><br data-mce-bogus="1"></p>') {
        $validationErrors[] = "Le contenu est obligatoire.";
    }
    if ($categorie_id <= 0) $validationErrors[] = "Veuillez sélectionner une catégorie.";
    
    if (!empty($validationErrors)) {
        $errors = array_merge($errors, $validationErrors);
    } else {
        try {
            $pdo->beginTransaction();
            
            // DÉTERMINER LA DATE DE PUBLICATION
            $date_publication_programmee = null;
            $date_publication_reelle = null;
            
            // Si le statut est "publié" et qu'il n'y a pas encore de date de publication
            if ($statut === 'publié' && empty($article['date_publication_reelle'])) {
                $date_publication_reelle = date('Y-m-d H:i:s');
            } elseif ($statut === 'publié' && !empty($article['date_publication_reelle'])) {
                $date_publication_reelle = $article['date_publication_reelle'];
            }
            
            // Si c'est un article programmé
            if ($statut === 'programme' && !empty($date_publication) && !empty($heure_publication)) {
                $date_publication_programmee = $date_publication . ' ' . $heure_publication . ':00';
                
                // Vérifier que la date n'est pas dans le passé
                if (strtotime($date_publication_programmee) < time()) {
                    $errors[] = "La date de publication programmée doit être dans le futur.";
                }
            }
            
            if (empty($errors)) {
                // Préparer le contenu pour la base de données (encoder les caractères spéciaux)
                $contenu_db = $contenu; // TinyMCE gère déjà l'encodage HTML
                $titre_db = $titre;
                $description_db = $description;
                
                // Mettre à jour l'article
                $sql = "UPDATE articles 
                        SET titre = ?, description = ?, contenu = ?, categorie_id = ?, 
                            statut = ?, date_modification = NOW(),
                            date_publication_programmee = ?, date_publication_reelle = ?
                        WHERE id = ?";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $titre_db, 
                    $description_db, 
                    $contenu_db, 
                    $categorie_id,
                    $statut,
                    $date_publication_programmee,
                    $date_publication_reelle,
                    $article_id
                ]);
                
                // GESTION DES MÉDIAS SUPPRIMÉS
                if (isset($_POST['medias_supprimes']) && !empty($_POST['medias_supprimes'])) {
                    $mediasSupprimes = explode(',', $_POST['medias_supprimes']);
                    
                    foreach ($mediasSupprimes as $mediaId) {
                        $mediaId = (int)$mediaId;
                        if ($mediaId > 0) {
                            // Récupérer le chemin du fichier
                            $stmt = $pdo->prepare("SELECT chemin FROM medias WHERE id = ? AND id_article = ?");
                            $stmt->execute([$mediaId, $article_id]);
                            $media = $stmt->fetch(PDO::FETCH_ASSOC);
                            
                            if ($media && file_exists($media['chemin'])) {
                                unlink($media['chemin']);
                            }
                            
                            // Supprimer de la base de données
                            $stmt = $pdo->prepare("DELETE FROM medias WHERE id = ? AND id_article = ?");
                            $stmt->execute([$mediaId, $article_id]);
                        }
                    }
                }
                
                // GESTION DE L'UPLOAD DES NOUVEAUX MÉDIAS
                // Images
                if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
                    $images = $_FILES['images'];
                    for ($i = 0; $i < count($images['name']); $i++) {
                        if ($images['error'][$i] === UPLOAD_ERR_OK) {
                            uploadMedia($images, $i, $article_id, 'image', $pdo);
                        }
                    }
                }
                
                // Vidéos
                if (isset($_FILES['videos']) && !empty($_FILES['videos']['name'][0])) {
                    $videos = $_FILES['videos'];
                    for ($i = 0; $i < count($videos['name']); $i++) {
                        if ($videos['error'][$i] === UPLOAD_ERR_OK) {
                            uploadMedia($videos, $i, $article_id, 'video', $pdo);
                        }
                    }
                }
                
                $pdo->commit();
                $success = "✅ Article modifié avec succès !";
                
                // Redirection vers la page de visualisation
                header("Location: view_article.php?id=" . $article_id . "&redactor_id=" . $redactor_id . "&success=" . urlencode($success));
                exit();
            }
            
        } catch(PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = "Erreur de base de données : " . $e->getMessage();
        }
    }
}

// Fonction d'upload des médias
function uploadMedia($fileArray, $index, $article_id, $type, $pdo) {
    $fileTmpPath = $fileArray['tmp_name'][$index];
    $fileName = $fileArray['name'][$index];
    $fileSize = $fileArray['size'][$index];
    $fileError = $fileArray['error'][$index];
    
    if ($fileError !== UPLOAD_ERR_OK) {
        return false;
    }
    
    // Vérifier les types autorisés
    if ($type === 'image') {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/jpg'];
        $uploadDir = 'uploads/images/';
        $maxSize = 5 * 1024 * 1024;
    } else {
        $allowedTypes = ['video/mp4', 'video/webm', 'video/ogg'];
        $uploadDir = 'uploads/videos/';
        $maxSize = 20 * 1024 * 1024;
    }
    
    // Vérifier la taille
    if ($fileSize > $maxSize) {
        return false;
    }
    
    // Vérifier le type MIME
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $fileTmpPath);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedTypes)) {
        return false;
    }
    
    // Créer le dossier s'il n'existe pas
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Générer un nom unique
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $newFileName = uniqid() . '_' . time() . '.' . $fileExtension;
    $destPath = $uploadDir . $newFileName;
    
    // Déplacer le fichier
    if (move_uploaded_file($fileTmpPath, $destPath)) {
        chmod($destPath, 0644);
        
        // Nettoyer le nom de fichier pour la base de données
        $fileNameClean = htmlspecialchars($fileName, ENT_QUOTES, 'UTF-8');
        
        // Enregistrer dans la base de données
        $stmt = $pdo->prepare("
            INSERT INTO medias 
            (id_article, nom_fichier, type_media, chemin, taille, date_upload) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([$article_id, $fileNameClean, $type, $destPath, $fileSize]);
        
        return true;
    }
    
    return false;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    <title>Éditer "<?php echo htmlspecialchars($article['titre'] ?? 'Article', ENT_QUOTES, 'UTF-8'); ?>" - Administration</title>
    <!-- TinyMCE pour l'éditeur de texte -->
    <script src="https://cdn.tiny.cloud/1/qftcal7nla15747e2yzon27k3rwkr4uvirs5c5pjnurxc5hu/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
    <style>
        :root {
            --primary-color: #1877f2; /* Bleu Facebook */
            --secondary-color: #f0f2f5; /* Gris clair Facebook */
            --danger-color: #ff4444; /* Rouge YouTube */
            --success-color: #28a745; /* Vert succès */
            --warning-color: #ffc107; /* Jaune avertissement */
            --dark-color: #1c1e21; /* Noir Facebook */
            --light-color: #ffffff; /* Blanc */
            --border-color: #dddfe2; /* Bordure grise */
            --text-primary: #050505; /* Texte principal */
            --text-secondary: #65676b; /* Texte secondaire */
            --shadow: 0 1px 2px rgba(0, 0, 0, 0.1); /* Ombre légère */
            --shadow-lg: 0 2px 12px rgba(0, 0, 0, 0.1); /* Grande ombre */
            --radius: 8px; /* Rayon des coins */
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); /* Transition douce */
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: var(--secondary-color);
            color: var(--text-primary);
            line-height: 1.6;
            font-size: 14px;
        }

        /* Header Style Facebook */
        .admin-header {
            background-color: var(--light-color);
            box-shadow: var(--shadow);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            border-bottom: 1px solid var(--border-color);
        }

        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 16px;
            height: 56px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .logo {
            font-size: 24px;
            font-weight: bold;
            color: var(--primary-color);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-back {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--text-secondary);
            text-decoration: none;
            padding: 8px 12px;
            border-radius: var(--radius);
            transition: var(--transition);
        }

        .nav-back:hover {
            background-color: var(--secondary-color);
            color: var(--primary-color);
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .admin-badge {
            background-color: var(--primary-color);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .logout-btn {
            background-color: var(--danger-color);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: var(--transition);
        }

        .logout-btn:hover {
            background-color: #cc0000;
            transform: translateY(-1px);
        }

        /* Main Container */
        .main-container {
            max-width: 1200px;
            margin: 76px auto 20px;
            padding: 0 16px;
        }

        /* Alert Messages */
        .alert {
            padding: 12px 16px;
            border-radius: var(--radius);
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.3s ease;
        }

        .alert-success {
            background-color: #e7f5e9;
            color: #2e7d32;
            border-left: 4px solid var(--success-color);
        }

        .alert-error {
            background-color: #ffebee;
            color: #c62828;
            border-left: 4px solid var(--danger-color);
        }

        /* Editor Container */
        .editor-container {
            background-color: var(--light-color);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 20px;
        }

        .editor-header {
            padding: 20px;
            border-bottom: 1px solid var(--border-color);
        }

        .editor-header h1 {
            font-size: 24px;
            font-weight: 700;
            line-height: 1.3;
            margin-bottom: 8px;
            color: var(--text-primary);
        }

        .editor-subtitle {
            color: var(--text-secondary);
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Editor Content */
        .editor-content {
            padding: 20px;
        }

        /* Form Groups */
        .form-section {
            margin-bottom: 30px;
            padding: 20px;
            background-color: var(--light-color);
            border-radius: var(--radius);
            border: 1px solid var(--border-color);
        }

        .form-section h3 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 14px;
            color: var(--text-primary);
        }

        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            font-size: 14px;
            background-color: var(--light-color);
            transition: var(--transition);
            font-family: inherit;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(24, 119, 242, 0.1);
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        .select-wrapper {
            position: relative;
        }

        .select-wrapper::after {
            content: '▼';
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
            pointer-events: none;
            font-size: 12px;
        }

        /* Character Counter */
        .character-counter {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 8px;
            font-size: 12px;
            color: var(--text-secondary);
        }

        .character-counter .count {
            font-weight: 600;
        }

        .character-counter .limit {
            color: var(--danger-color);
        }

        /* TinyMCE Customization */
        .tox-tinymce {
            border-radius: var(--radius) !important;
            border: 1px solid var(--border-color) !important;
            margin-top: 5px !important;
        }

        /* Media Upload Section */
        .media-upload-section {
            border: 2px dashed var(--border-color);
            border-radius: var(--radius);
            padding: 30px;
            text-align: center;
            margin: 20px 0;
            background-color: #fafbfc;
            transition: var(--transition);
        }

        .media-upload-section:hover {
            border-color: var(--primary-color);
            background-color: #f0f8ff;
        }

        .media-upload-section h4 {
            margin-bottom: 12px;
            color: var(--text-primary);
            font-weight: 600;
        }

        .media-upload-section p {
            color: var(--text-secondary);
            margin-bottom: 20px;
            font-size: 13px;
        }

        /* File Upload Button */
        .file-upload-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: var(--radius);
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .file-upload-btn:hover {
            background-color: #166fe5;
            transform: translateY(-1px);
        }

        .file-upload-btn input[type="file"] {
            display: none;
        }

        /* Media Preview Grid */
        .media-preview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 12px;
            margin-top: 20px;
        }

        .media-preview-item {
            position: relative;
            border-radius: var(--radius);
            overflow: hidden;
            background-color: var(--secondary-color);
            aspect-ratio: 1;
            transition: var(--transition);
        }

        .media-preview-item:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .media-preview-item img,
        .media-preview-item video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .media-preview-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 8px;
            opacity: 0;
            transition: var(--transition);
        }

        .media-preview-item:hover .media-preview-overlay {
            opacity: 1;
        }

        .media-preview-actions {
            display: flex;
            gap: 8px;
        }

        .media-action-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            transition: var(--transition);
        }

        .media-action-btn.delete {
            background-color: var(--danger-color);
            color: white;
        }

        .media-action-btn.delete:hover {
            background-color: #cc0000;
        }

        .media-action-btn.view {
            background-color: var(--primary-color);
            color: white;
        }

        .media-action-btn.view:hover {
            background-color: #166fe5;
        }

        /* Status Badge */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .status-badge.draft { background-color: #fff3cd; color: #856404; }
        .status-badge.pending { background-color: #cce5ff; color: #004085; }
        .status-badge.published { background-color: #d4edda; color: #155724; }
        .status-badge.rejected { background-color: #f8d7da; color: #721c24; }
        .status-badge.archived { background-color: #e2e3e5; color: #383d41; }
        .status-badge.scheduled { background-color: #d1ecf1; color: #0c5460; }

        /* Redactor Info */
        .redactor-card {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px;
            background-color: var(--secondary-color);
            border-radius: var(--radius);
            margin-bottom: 20px;
        }

        .redactor-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(45deg, var(--primary-color), #42b72a);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 18px;
        }

        .redactor-info h4 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .redactor-info p {
            font-size: 13px;
            color: var(--text-secondary);
        }

        /* Publish Options */
        .publish-options-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-top: 20px;
        }

        .publish-option {
            padding: 16px;
            border: 2px solid var(--border-color);
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
        }

        .publish-option:hover {
            border-color: var(--primary-color);
            background-color: #f0f8ff;
        }

        .publish-option.active {
            border-color: var(--primary-color);
            background-color: #e7f3ff;
        }

        .publish-option h5 {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .publish-option p {
            font-size: 12px;
            color: var(--text-secondary);
            line-height: 1.4;
        }

        /* Datetime Inputs */
        .datetime-inputs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-top: 16px;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 12px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
        }

        .btn {
            padding: 12px 24px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: none;
            text-decoration: none;
            color: white;
            flex: 1;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow);
        }

        .btn-primary {
            background-color: var(--primary-color);
        }

        .btn-primary:hover {
            background-color: #166fe5;
        }

        .btn-secondary {
            background-color: #65676b;
        }

        .btn-secondary:hover {
            background-color: #5c5e62;
        }

        .btn-danger {
            background-color: var(--danger-color);
        }

        .btn-danger:hover {
            background-color: #cc0000;
        }

        .btn-success {
            background-color: var(--success-color);
        }

        .btn-success:hover {
            background-color: #218838;
        }

        /* File List */
        .file-list {
            margin-top: 12px;
        }

        .file-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 12px;
            background-color: var(--secondary-color);
            border-radius: var(--radius);
            margin-bottom: 4px;
        }

        .file-info {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .file-name {
            font-size: 13px;
            font-weight: 500;
        }

        .file-size {
            font-size: 11px;
            color: var(--text-secondary);
        }

        .file-remove {
            background: none;
            border: none;
            color: var(--danger-color);
            cursor: pointer;
            font-size: 14px;
        }

        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid var(--border-color);
            border-top-color: var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                height: auto;
                padding: 12px 16px;
                gap: 12px;
            }
            
            .main-container {
                margin-top: 120px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
            
            .datetime-inputs {
                grid-template-columns: 1fr;
            }
            
            .media-preview-grid {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            }
            
            .publish-options-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--secondary-color);
        }

        ::-webkit-scrollbar-thumb {
            background: #bcc0c4;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #8a8d91;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Header Style Facebook -->
    <header class="admin-header">
        <div class="header-container">
            <div class="header-left">
                <a href="admin.php" class="logo">
                    <i class="fas fa-cogs"></i> Admin
                </a>
                <a href="view_article.php?id=<?php echo $article_id; ?>&redactor_id=<?php echo $redactor_id; ?>" class="nav-back">
                    <i class="fas fa-arrow-left"></i>
                    <span>Retour à l'article</span>
                </a>
            </div>
            <div class="header-right">
                <div class="admin-badge">
                    <i class="fas fa-crown"></i> <?php echo htmlspecialchars($_SESSION['user_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                </div>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </div>
    </header>

    <div class="main-container">
        <!-- Alert Messages -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>Erreur :</strong>
                    <?php foreach ($errors as $error): ?>
                        <div><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <div><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
        <?php endif; ?>

        <?php if ($article): ?>
        <!-- Editor Container -->
        <div class="editor-container">
            <!-- Editor Header -->
            <div class="editor-header">
                <h1>
                    <i class="fas fa-edit"></i> 
                    Éditer "<?php echo htmlspecialchars($article['titre'], ENT_QUOTES, 'UTF-8'); ?>"
                </h1>
                <div class="editor-subtitle">
                    <span>ID: <?php echo $article_id; ?></span>
                    <span>•</span>
                    <?php
                    $status_class = '';
                    switch($article['statut']) {
                        case 'brouillon': $status_class = 'draft'; break;
                        case 'en_attente': $status_class = 'pending'; break;
                        case 'publié': $status_class = 'published'; break;
                        case 'rejeté': $status_class = 'rejected'; break;
                        case 'archivé': $status_class = 'archived'; break;
                        case 'programme': $status_class = 'scheduled'; break;
                        default: $status_class = 'draft';
                    }
                    ?>
                    <span class="status-badge <?php echo $status_class; ?>">
                        <i class="fas fa-circle"></i> <?php echo htmlspecialchars($article['statut'], ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                    <span>•</span>
                    <span>Dernière modification: <?php echo $article['date_modification'] ? date('d/m/Y H:i', strtotime($article['date_modification'])) : 'Jamais'; ?></span>
                </div>
            </div>

            <!-- Redactor Info -->
            <div class="redactor-card">
                <div class="redactor-avatar">
                    <?php echo strtoupper(mb_substr($article['redacteur_nom'], 0, 1, 'UTF-8')); ?>
                </div>
                <div class="redactor-info">
                    <h4><?php echo htmlspecialchars($article['redacteur_nom'], ENT_QUOTES, 'UTF-8'); ?></h4>
                    <p><?php echo htmlspecialchars($article['redacteur_email'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p><small>Rédacteur original</small></p>
                </div>
            </div>

            <!-- Editor Form -->
            <div class="editor-content">
                <form method="POST" action="" enctype="multipart/form-data" id="articleForm">
                    <input type="hidden" id="medias_supprimes" name="medias_supprimes" value="">
                    
                    <!-- Article Information Section -->
                    <div class="form-section">
                        <h3><i class="fas fa-info-circle"></i> Informations de l'article</h3>
                        
                        <div class="form-group">
                            <label for="titre">Titre de l'article</label>
                            <input type="text" id="titre" name="titre" class="form-control" 
                                   value="<?php echo htmlspecialchars($article['titre'], ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="Donnez un titre accrocheur à votre article" 
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label for="categorie_id">Catégorie</label>
                            <div class="select-wrapper">
                                <select id="categorie_id" name="categorie_id" class="form-control" required>
                                    <option value="">Sélectionnez une catégorie</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>" 
                                            <?php echo ($article['categorie_id'] == $category['id']) ? 'selected' : ''; ?>
                                            style="color: <?php echo htmlspecialchars($category['couleur'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <?php echo htmlspecialchars($category['nom'], ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" class="form-control" 
                                      placeholder="Résumez brièvement le contenu de votre article (max 200 caractères)"
                                      maxlength="200" required><?php echo htmlspecialchars($article['description'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                            <div class="character-counter">
                                <span class="count" id="descriptionCount"><?php echo mb_strlen($article['description'], 'UTF-8'); ?></span>
                                <span class="limit">/200 caractères</span>
                            </div>
                        </div>
                    </div>

                    <!-- Content Editor Section -->
                    <div class="form-section">
                        <h3><i class="fas fa-edit"></i> Contenu de l'article</h3>
                        
                        <div class="form-group">
                            <label for="contenu">Contenu détaillé</label>
                            <textarea id="contenu" name="contenu" class="form-control" 
                                      placeholder="Rédigez le contenu complet de votre article ici..."
                                      rows="10" required><?php echo htmlspecialchars_decode($article['contenu'], ENT_QUOTES); ?></textarea>
                        </div>
                    </div>

                    <!-- Media Management Section -->
                    <div class="form-section">
                        <h3><i class="fas fa-images"></i> Gestion des médias</h3>
                        
                        <!-- Existing Media -->
                        <?php if (!empty($mediasArticle)): ?>
                        <div class="form-group">
                            <label>Médias existants</label>
                            <div class="media-preview-grid" id="existingMediaPreview">
                                <?php foreach ($mediasArticle as $media): ?>
                                <div class="media-preview-item" data-media-id="<?php echo $media['id']; ?>">
                                    <?php if ($media['type_media'] === 'image'): ?>
                                        <img src="<?php echo htmlspecialchars($media['chemin'], ENT_QUOTES, 'UTF-8'); ?>" 
                                             alt="<?php echo htmlspecialchars($media['nom_fichier'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php else: ?>
                                        <video>
                                            <source src="<?php echo htmlspecialchars($media['chemin'], ENT_QUOTES, 'UTF-8'); ?>" type="video/mp4">
                                        </video>
                                    <?php endif; ?>
                                    <div class="media-preview-overlay">
                                        <div class="media-preview-actions">
                                            <button type="button" class="media-action-btn view" 
                                                    onclick="previewMedia('<?php echo htmlspecialchars(addslashes($media['chemin']), ENT_QUOTES, 'UTF-8'); ?>', '<?php echo $media['type_media']; ?>')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button type="button" class="media-action-btn delete" 
                                                    onclick="removeExistingMedia(<?php echo $media['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Upload New Media -->
                        <div class="media-upload-section">
                            <h4><i class="fas fa-cloud-upload-alt"></i> Ajouter de nouveaux médias</h4>
                            <p>Téléchargez des images ou des vidéos pour enrichir votre article</p>
                            
                            <!-- Images Upload -->
                            <div class="form-group">
                                <label for="images" class="file-upload-btn">
                                    <i class="fas fa-image"></i>
                                    <span>Ajouter des images (JPG, PNG, GIF, WEBP)</span>
                                    <input type="file" id="images" name="images[]" multiple accept="image/*" 
                                    onchange="handleImageSelection(this.files)">
                                </label>
                                <div class="file-list" id="imageList"></div>
                            </div>
                            
                            <!-- Videos Upload -->
                            <div class="form-group">
                                <label for="videos" class="file-upload-btn">
                                    <i class="fas fa-video"></i>
                                    <span>Ajouter des vidéos (MP4, WebM, OGG)</span>
                                    <input type="file" id="videos" name="videos[]" 
                                           multiple accept="video/*" 
                                           onchange="handleFileSelect(this, 'video')">
                                </label>
                                <div class="file-list" id="videoList"></div>
                            </div>
                            
                            <!-- New Media Preview -->
                            <div class="media-preview-grid" id="newMediaPreview"></div>
                        </div>
                    </div>

                    <!-- Publication Options Section -->
                    <div class="form-section">
                        <h3><i class="fas fa-paper-plane"></i> Options de publication</h3>
                        
                        <div class="publish-options-grid">
                            <!-- Draft Option -->
                            <div class="publish-option <?php echo $article['statut'] === 'brouillon' ? 'active' : ''; ?>" 
                                 onclick="selectStatus('brouillon')">
                                <h5><i class="fas fa-save"></i> Sauvegarder en brouillon</h5>
                                <p>L'article sera sauvegardé mais non publié. Vous pourrez le modifier plus tard.</p>
                            </div>
                            
                            <!-- Publish Now Option -->
                            <div class="publish-option <?php echo $article['statut'] === 'publié' ? 'active' : ''; ?>" 
                                 onclick="selectStatus('publié')">
                                <h5><i class="fas fa-rocket"></i> Publier immédiatement</h5>
                                <p>L'article sera publié immédiatement et visible par tous les visiteurs.</p>
                            </div>
                            
                            <!-- Schedule Option -->
                            <div class="publish-option <?php echo $article['statut'] === 'programme' ? 'active' : ''; ?>" 
                                 onclick="selectStatus('programme')">
                                <h5><i class="fas fa-calendar-alt"></i> Programmer la publication</h5>
                                <p>Choisissez une date et une heure pour la publication automatique.</p>
                            </div>
                        </div>
                        
                        <!-- Hidden Status Input -->
                        <input type="hidden" id="statut" name="statut" value="<?php echo htmlspecialchars($article['statut'], ENT_QUOTES, 'UTF-8'); ?>">
                        
                        <!-- Scheduling Options (Visible only when scheduled) -->
                        <div id="schedulingOptions" style="display: <?php echo $article['statut'] === 'programme' ? 'block' : 'none'; ?>; margin-top: 20px;">
                            <div class="form-group">
                                <label>Date et heure de publication programmée</label>
                                <div class="datetime-inputs">
                                    <input type="date" id="date_publication" name="date_publication" 
                                           class="form-control"
                                           value="<?php echo !empty($article['date_publication_programmee']) ? date('Y-m-d', strtotime($article['date_publication_programmee'])) : ''; ?>"
                                           min="<?php echo date('Y-m-d'); ?>">
                                    <input type="time" id="heure_publication" name="heure_publication" 
                                           class="form-control"
                                           value="<?php echo !empty($article['date_publication_programmee']) ? date('H:i', strtotime($article['date_publication_programmee'])) : ''; ?>">
                                </div>
                                <small style="color: var(--text-secondary); display: block; margin-top: 8px;">
                                    <i class="fas fa-info-circle"></i> L'article sera publié automatiquement à la date et heure spécifiées.
                                </small>
                            </div>
                        </div>
                        
                        <!-- Other Status Options -->
                        <div class="form-group" style="margin-top: 20px;">
                            <label>Autres options de statut</label>
                            <div class="select-wrapper">
                                <select id="additionalStatus" class="form-control" onchange="selectStatus(this.value)">
                                    <option value="en_attente" <?php echo $article['statut'] === 'en_attente' ? 'selected' : ''; ?>>En attente de validation</option>
                                    <option value="rejeté" <?php echo $article['statut'] === 'rejeté' ? 'selected' : ''; ?>>Rejeter l'article</option>
                                    <option value="archivé" <?php echo $article['statut'] === 'archivé' ? 'selected' : ''; ?>>Archiver l'article</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="action-buttons">
                        <button type="submit" name="modifier_article" class="btn btn-primary">
                            <i class="fas fa-save"></i> Mettre à jour l'article
                        </button>
                        
                        <a href="view_article.php?id=<?php echo $article_id; ?>&redactor_id=<?php echo $redactor_id; ?>" 
                           class="btn btn-secondary">
                            <i class="fas fa-times"></i> Annuler
                        </a>
                        
                        <a href="admin.php?delete_article=<?php echo $article_id; ?>&redactor_id=<?php echo $redactor_id; ?>" 
                           class="btn btn-danger"
                           onclick="return confirmDelete()">
                            <i class="fas fa-trash"></i> Supprimer
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <?php else: ?>
        <!-- Article Not Found -->
        <div class="editor-container text-center" style="padding: 50px;">
            <i class="fas fa-exclamation-triangle" style="font-size: 64px; color: var(--danger-color); margin-bottom: 20px;"></i>
            <h2>Article non trouvé</h2>
            <p style="color: var(--text-secondary); margin-bottom: 20px;">
                L'article que vous souhaitez modifier n'existe pas ou vous n'avez pas les permissions nécessaires.
            </p>
            <a href="admin.php" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Retour à l'administration
            </a>
        </div>
        <?php endif; ?>
    </div>

    <!-- Media Preview Modal -->
    <div id="mediaPreviewModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); z-index: 2000; align-items: center; justify-content: center;">
        <div style="position: relative; max-width: 90%; max-height: 90%;">
            <button onclick="closeMediaPreview()" style="position: absolute; top: -40px; right: 0; background: none; border: none; color: white; font-size: 24px; cursor: pointer;">
                <i class="fas fa-times"></i>
            </button>
            <div id="previewContent"></div>
        </div>
    </div>

    <script>
        // Initialisation de TinyMCE avec configuration YouTube/Facebook style
        tinymce.init({
            selector: '#contenu',
            height: 400,
            menubar: true,
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
                'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                'insertdatetime', 'media', 'table', 'code', 'help', 'wordcount',
                'emoticons', 'quickbars'
            ],
            toolbar: 'undo redo | blocks | ' +
                'bold italic underline strikethrough | forecolor backcolor | ' +
                'alignleft aligncenter alignright alignjustify | ' +
                'bullist numlist outdent indent | link image media | ' +
                'removeformat | help | emoticons',
            content_style: 'body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; font-size: 16px; line-height: 1.6; }',
            relative_urls: false,
            remove_script_host: false,
            paste_data_images: true,
            images_upload_url: 'upload.php',
            automatic_uploads: true,
            file_picker_types: 'image media',
            encoding: 'UTF-8',
            entity_encoding: 'raw', // Important pour garder les caractères spéciaux
            setup: function(editor) {
                editor.on('change', function() {
                    tinymce.triggerSave();
                });
                
                // Forcer l'UTF-8 dans l'éditeur
                editor.on('init', function() {
                    this.getDoc().charset = 'UTF-8';
                });
            }
        });

        // Gestion du compteur de caractères pour la description
        const descriptionInput = document.getElementById('description');
        if (descriptionInput) {
            descriptionInput.addEventListener('input', function() {
                const count = this.value.length;
                document.getElementById('descriptionCount').textContent = count;
                
                if (count > 200) {
                    this.value = this.value.substring(0, 200);
                    document.getElementById('descriptionCount').textContent = 200;
                }
            });
        }

        // Gestion des médias existants à supprimer
        let mediasToRemove = [];
        
        function removeExistingMedia(mediaId) {
            if (!mediasToRemove.includes(mediaId)) {
                mediasToRemove.push(mediaId);
                document.getElementById('medias_supprimes').value = mediasToRemove.join(',');
                
                const mediaElement = document.querySelector(`.media-preview-item[data-media-id="${mediaId}"]`);
                if (mediaElement) {
                    mediaElement.style.display = 'none';
                }
            }
        }

        // Prévisualisation des médias
        function previewMedia(mediaPath, mediaType) {
            const modal = document.getElementById('mediaPreviewModal');
            const content = document.getElementById('previewContent');
            
            if (mediaType === 'image') {
                content.innerHTML = `<img src="${mediaPath}" style="max-width: 100%; max-height: 80vh; border-radius: 8px;">`;
            } else {
                content.innerHTML = `
                    <video controls autoplay style="max-width: 100%; max-height: 80vh; border-radius: 8px;">
                        <source src="${mediaPath}" type="video/mp4">
                        Votre navigateur ne supporte pas la lecture de vidéos.
                    </video>
                `;
            }
            
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeMediaPreview() {
            document.getElementById('mediaPreviewModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // Gestion des nouveaux fichiers
        let newFiles = {
            images: [],
            videos: []
        };

        function handleFileSelect(input, type) {
            const files = input.files;
            const fileList = document.getElementById(type === 'image' ? 'imageList' : 'videoList');
            const previewContainer = document.getElementById('newMediaPreview');
            
            fileList.innerHTML = '';
            
            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                const fileId = 'new-media-' + Date.now() + '-' + i;
                
                // Ajouter à la liste des fichiers
                const listItem = document.createElement('div');
                listItem.className = 'file-item';
                listItem.innerHTML = `
                    <div class="file-info">
                        <i class="fas fa-file"></i>
                        <div>
                            <div class="file-name">${file.name}</div>
                            <div class="file-size">${(file.size / 1024 / 1024).toFixed(2)} MB</div>
                        </div>
                    </div>
                    <button type="button" class="file-remove" onclick="removeNewFile('${fileId}', '${type}', ${i})">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                fileList.appendChild(listItem);
                
                // Ajouter à l'aperçu
                if (type === 'image') {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const mediaItem = document.createElement('div');
                        mediaItem.className = 'media-preview-item';
                        mediaItem.id = fileId;
                        mediaItem.innerHTML = `
                            <img src="${e.target.result}" alt="${file.name}">
                            <div class="media-preview-overlay">
                                <div class="media-preview-actions">
                                    <button type="button" class="media-action-btn view" 
                                            onclick="previewNewMedia('${e.target.result}', 'image')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button type="button" class="media-action-btn delete" 
                                            onclick="removeNewFile('${fileId}', '${type}', ${i})">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        `;
                        previewContainer.appendChild(mediaItem);
                    };
                    reader.readAsDataURL(file);
                } else {
                    const mediaItem = document.createElement('div');
                    mediaItem.className = 'media-preview-item';
                    mediaItem.id = fileId;
                    mediaItem.innerHTML = `
                        <div style="width: 100%; height: 100%; background: var(--dark-color); display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-video fa-3x" style="color: var(--light-color);"></i>
                        </div>
                        <div class="media-preview-overlay">
                            <div class="media-preview-actions">
                                <button type="button" class="media-action-btn delete" 
                                        onclick="removeNewFile('${fileId}', '${type}', ${i})">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    `;
                    previewContainer.appendChild(mediaItem);
                }
                
                // Stocker la référence
                newFiles[type + 's'].push({
                    id: fileId,
                    file: file,
                    index: i
                });
            }
        }

        function removeNewFile(fileId, type, index) {
            // Supprimer de l'aperçu
            const element = document.getElementById(fileId);
            if (element) {
                element.remove();
            }
            
            // Supprimer de la liste
            const fileList = document.getElementById(type === 'image' ? 'imageList' : 'videoList');
            const items = fileList.querySelectorAll('.file-item');
            if (items[index]) {
                items[index].remove();
            }
            
            // Supprimer du tableau
            newFiles[type + 's'] = newFiles[type + 's'].filter(item => item.id !== fileId);
            
            // Réorganiser les index
            newFiles[type + 's'].forEach((item, i) => {
                item.index = i;
            });
        }

        function previewNewMedia(src, type) {
            const modal = document.getElementById('mediaPreviewModal');
            const content = document.getElementById('previewContent');
            
            if (type === 'image') {
                content.innerHTML = `<img src="${src}" style="max-width: 100%; max-height: 80vh; border-radius: 8px;">`;
            } else {
                content.innerHTML = `
                    <div style="color: white; text-align: center; padding: 40px;">
                        <i class="fas fa-video fa-3x" style="margin-bottom: 20px;"></i>
                        <p>La prévisualisation des vidéos n'est disponible qu'après l'upload.</p>
                    </div>
                `;
            }
            
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        // Gestion du statut de publication
        function selectStatus(status) {
            document.getElementById('statut').value = status;
            
            // Mettre à jour les options visuelles
            document.querySelectorAll('.publish-option').forEach(option => {
                option.classList.remove('active');
            });
            
            // Afficher/masquer les options de programmation
            const schedulingOptions = document.getElementById('schedulingOptions');
            if (status === 'programme') {
                schedulingOptions.style.display = 'block';
                document.querySelector('.publish-option:nth-child(3)').classList.add('active');
            } else if (status === 'publié') {
                schedulingOptions.style.display = 'none';
                document.querySelector('.publish-option:nth-child(2)').classList.add('active');
            } else if (status === 'brouillon') {
                schedulingOptions.style.display = 'none';
                document.querySelector('.publish-option:nth-child(1)').classList.add('active');
            } else {
                schedulingOptions.style.display = 'none';
            }
            
            // Mettre à jour le sélecteur supplémentaire
            document.getElementById('additionalStatus').value = status;
        }

        // Date minimum pour le champ date
        document.getElementById('date_publication').min = new Date().toISOString().split('T')[0];

        // Validation du formulaire
        document.getElementById('articleForm').addEventListener('submit', function(e) {
            tinymce.triggerSave();
            
            const titre = document.getElementById('titre').value.trim();
            const categorie = document.getElementById('categorie_id').value;
            const description = document.getElementById('description').value.trim();
            const contenu = document.getElementById('contenu').value.trim();
            const statut = document.getElementById('statut').value;
            const datePub = document.getElementById('date_publication').value;
            const heurePub = document.getElementById('heure_publication').value;
            
            if (!titre) {
                e.preventDefault();
                showError('Le titre est obligatoire.');
                return false;
            }
            
            if (!categorie) {
                e.preventDefault();
                showError('Veuillez sélectionner une catégorie.');
                return false;
            }
            
            if (!description) {
                e.preventDefault();
                showError('La description est obligatoire.');
                return false;
            }
            
            if (!contenu || contenu === '<p><br></p>' || contenu === '<p><br data-mce-bogus="1"></p>') {
                e.preventDefault();
                showError('Le contenu est obligatoire.');
                return false;
            }
            
            if (statut === 'programme') {
                if (!datePub || !heurePub) {
                    e.preventDefault();
                    showError('Pour programmer une publication, veuillez remplir à la fois la date et l\'heure.');
                    return false;
                }
                
                const selectedDate = new Date(datePub + 'T' + heurePub + ':00');
                const now = new Date();
                
                if (selectedDate <= now) {
                    e.preventDefault();
                    showError('La date de publication doit être dans le futur.');
                    return false;
                }
            }
            
            return true;
        });

        function showError(message) {
            // Créer une alerte temporaire
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-error';
            alertDiv.innerHTML = `
                <i class="fas fa-exclamation-triangle"></i>
                <div>${message}</div>
            `;
            
            // Insérer au début du conteneur principal
            const mainContainer = document.querySelector('.main-container');
            mainContainer.insertBefore(alertDiv, mainContainer.firstChild);
            
            // Supprimer après 5 secondes
            setTimeout(() => {
                alertDiv.remove();
            }, 5000);
            
            // Scroll vers le haut
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Confirmation avant suppression
        function confirmDelete() {
            return confirm('Êtes-vous sûr de vouloir supprimer définitivement cet article ?\n\nCette action est irréversible et supprimera également tous les commentaires et médias associés.');
        }

        // Fermer la modal avec ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeMediaPreview();
            }
        });

        // Animation d'apparition
        document.addEventListener('DOMContentLoaded', function() {
            const elements = document.querySelectorAll('.form-section');
            elements.forEach((element, index) => {
                element.style.opacity = '0';
                element.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    element.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }, index * 100);
            });

            // Initialiser le statut sélectionné
            selectStatus('<?php echo $article['statut']; ?>');
        });

        // Gestion du clic en dehors de la modal pour la fermer
        document.getElementById('mediaPreviewModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeMediaPreview();
            }
        });
    </script>
</body>
</html>