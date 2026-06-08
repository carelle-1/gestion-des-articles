<?php
// AJOUTER session_start() AU DÉBUT
session_start();
require_once 'config.php';

// Inclure le script de publication automatique
require_once 'auto_publish_articles.php';

// Exécuter la publication automatique des articles programmés
autoPublishScheduledArticles();

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$pdo = getConnection();
$errors = [];
$success = '';
$article = null;
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Récupérer le nom d'utilisateur depuis la session
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Administrateur';
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 1;

// Récupérer les catégories
try {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY nom");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $errors[] = "Erreur lors de la récupération des catégories: " . $e->getMessage();
    $categories = [];
}

// Traitement de la suppression
if (isset($_GET['action']) && $_GET['action'] == 'delete' && $id > 0) {
    try {
        // Vérifier s'il existe une image slide pour cet article
        $stmt = $pdo->prepare("SELECT image_slide, image_principale FROM articles WHERE id = ?");
        $stmt->execute([$id]);
        $articleData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Supprimer l'image slide du serveur si elle existe
        if (!empty($articleData['image_slide']) && file_exists($articleData['image_slide'])) {
            unlink($articleData['image_slide']);
        }
        
        // Supprimer l'image principale du serveur si elle existe
        if (!empty($articleData['image_principale']) && file_exists($articleData['image_principale'])) {
            unlink($articleData['image_principale']);
        }
        
        // Supprimer l'article de la base de données
        $stmt = $pdo->prepare("DELETE FROM articles WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['success'] = "Article supprimé avec succès!";
        header('Location: admin_ecrire_article.php');
        exit();
    } catch(PDOException $e) {
        $_SESSION['error'] = "Erreur lors de la suppression: " . $e->getMessage();
        header('Location: admin_ecrire_article.php');
        exit();
    }
}

// Traitement du formulaire (ajout/modification)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_article'])) {
    // Récupération des données
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $contenu = trim($_POST['contenu'] ?? '');
    $categorie_id = intval($_POST['categorie_id'] ?? 0);
    $epingle = isset($_POST['epingle']) ? 1 : 0;
    $programmer_article = isset($_POST['programmer_article']) ? 1 : 0;
    $date_publication_programmee = trim($_POST['date_publication_programmee'] ?? '');
    
    // Convertir les images base64 du contenu en fichiers physiques pour un affichage fiable
    $conversionErrors = [];
    $contenu = convertBase64ImagesToFiles($contenu, $conversionErrors);
    if (!empty($conversionErrors)) {
        $errors = array_merge($errors, array_unique($conversionErrors));
    }
    
    // Variables pour les chemins d'images
    $imagePrincipalePath = null;
    $imageSlidePath = null;
    $removeCardImageRequested = isset($_POST['remove_card_image']) && $_POST['remove_card_image'] === '1';
    $removeSlideImageRequested = isset($_POST['remove_slide_image']) && $_POST['remove_slide_image'] === '1';
    
    // DEBUG
    error_log("Données reçues:");
    error_log("Titre: $titre");
    error_log("Description: $description");
    error_log("Catégorie ID: $categorie_id");
    error_log("Épinglé: $epingle");
    error_log("Programmer article: $programmer_article");
    error_log("Date programmée: $date_publication_programmee");
    
    // Validation
    if (empty($titre)) $errors[] = "Le titre est obligatoire";
    if (empty($description)) $errors[] = "La description est obligatoire";
    if (empty($contenu)) $errors[] = "Le contenu est obligatoire";
    if ($categorie_id <= 0) $errors[] = "La catégorie est obligatoire";
    
    // Validation de la date de programmation si activée
    if ($programmer_article && empty($date_publication_programmee)) {
        $errors[] = "La date de publication programmée est obligatoire";
    }
    
    if ($programmer_article && !empty($date_publication_programmee)) {
        $programmation_date = DateTime::createFromFormat('Y-m-d\TH:i', $date_publication_programmee);
        $now = new DateTime();
        
        if (!$programmation_date) {
            $errors[] = "Format de date invalide";
        } elseif ($programmation_date <= $now) {
            $errors[] = "La date de programmation doit être dans le futur";
        }
    }
    
    // Gestion de l'upload de l'image principale (pour les cartes)
    if (!empty($_FILES['image_principale_file']['name'])) {
        $uploadDir = 'assets/images/articles/cards/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $fileName = $_FILES['image_principale_file']['name'];
        $fileTmp = $_FILES['image_principale_file']['tmp_name'];
        $fileSize = $_FILES['image_principale_file']['size'];
        $fileError = $_FILES['image_principale_file']['error'];
        
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($fileExt, $allowedExt)) {
            if ($fileError === 0) {
                if ($fileSize <= 5242880) { // 5MB max
                    $newFileName = uniqid('card_', true) . '.' . $fileExt;
                    $destination = $uploadDir . $newFileName;
                    
                    if (move_uploaded_file($fileTmp, $destination)) {
                        $imagePrincipalePath = $destination;
                        error_log("Image card uploadée avec succès: $destination");
                    } else {
                        $errors[] = "Erreur lors du téléchargement de l'image de carte";
                    }
                } else {
                    $errors[] = "L'image de carte est trop volumineuse (max 5MB)";
                }
            } else {
                $errors[] = "Erreur lors du téléchargement de l'image de carte";
            }
        } else {
            $errors[] = "Format d'image non supporté pour la carte";
        }
    } elseif (!empty($_POST['current_card_image']) && !$removeCardImageRequested) {
        // Conserver l'image card existante
        $imagePrincipalePath = $_POST['current_card_image'];
    } elseif ($id > 0 && empty($_FILES['image_principale_file']['name']) && !$removeCardImageRequested) {
        // En mode modification, récupérer l'image existante depuis la base
        try {
            $stmt = $pdo->prepare("SELECT image_principale FROM articles WHERE id = ?");
            $stmt->execute([$id]);
            $existingArticle = $stmt->fetch();
            if ($existingArticle && !empty($existingArticle['image_principale'])) {
                $imagePrincipalePath = $existingArticle['image_principale'];
            }
        } catch(PDOException $e) {
            error_log("Erreur lors de la récupération de l'image card existante: " . $e->getMessage());
        }
    }
    
    // Gestion de l'upload de l'image slide (pour le slide)
    if (!empty($_FILES['image_slide_file']['name'])) {
        $uploadDir = 'assets/images/articles/slides/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $fileName = $_FILES['image_slide_file']['name'];
        $fileTmp = $_FILES['image_slide_file']['tmp_name'];
        $fileSize = $_FILES['image_slide_file']['size'];
        $fileError = $_FILES['image_slide_file']['error'];
        
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($fileExt, $allowedExt)) {
            if ($fileError === 0) {
                if ($fileSize <= 10485760) { // 10MB max pour les slides (images plus grandes)
                    $newFileName = uniqid('slide_', true) . '.' . $fileExt;
                    $destination = $uploadDir . $newFileName;
                    
                    if (move_uploaded_file($fileTmp, $destination)) {
                        $imageSlidePath = $destination;
                        error_log("Image slide uploadée avec succès: $destination");
                    } else {
                        $errors[] = "Erreur lors du téléchargement de l'image de slide";
                    }
                } else {
                    $errors[] = "L'image de slide est trop volumineuse (max 10MB)";
                }
            } else {
                $errors[] = "Erreur lors du téléchargement de l'image de slide";
            }
        } else {
            $errors[] = "Format d'image non supporté pour le slide";
        }
    } elseif (!empty($_POST['current_slide_image']) && !$removeSlideImageRequested) {
        // Conserver l'image slide existante
        $imageSlidePath = $_POST['current_slide_image'];
    } elseif ($id > 0 && empty($_FILES['image_slide_file']['name']) && !$removeSlideImageRequested) {
        // En mode modification, récupérer l'image existante depuis la base
        try {
            $stmt = $pdo->prepare("SELECT image_slide FROM articles WHERE id = ?");
            $stmt->execute([$id]);
            $existingArticle = $stmt->fetch();
            if ($existingArticle && !empty($existingArticle['image_slide'])) {
                $imageSlidePath = $existingArticle['image_slide'];
            }
        } catch(PDOException $e) {
            error_log("Erreur lors de la récupération de l'image slide existante: " . $e->getMessage());
        }
    }
    
    if (empty($errors)) {
        try {
            // Déterminer le statut et la date de publication
            if ($programmer_article && !empty($date_publication_programmee)) {
                $statut = 'programme';
                $date_publication_reelle = null;
                $date_publication_programmee_formatted = date('Y-m-d H:i:s', strtotime($date_publication_programmee));
            } else {
                $statut = 'publie';
                $date_publication_reelle = date('Y-m-d H:i:s');
                $date_publication_programmee_formatted = null;
            }
            
            // NOUVEAU: Vérifier la taille du contenu avant insertion
            $contenuSize = strlen($contenu);
            $maxPacketSize = getMaxAllowedPacketSize($pdo);
            
            if ($contenuSize > $maxPacketSize) {
                $errors[] = "Le contenu est trop volumineux. Taille: " . formatBytes($contenuSize) . 
                           ", Maximum autorisé: " . formatBytes($maxPacketSize);
            } else {
                if ($id > 0) {
                    // Modification
                    error_log("Mode MODIFICATION pour article ID: $id");
                    
                    // Vérifier si l'article existe
                    $checkStmt = $pdo->prepare("SELECT id, image_slide, image_principale FROM articles WHERE id = ?");
                    $checkStmt->execute([$id]);
                    $existingArticle = $checkStmt->fetch();
                    
                    if (!$existingArticle) {
                        $errors[] = "L'article à modifier n'existe pas.";
                    } else {
                        // Supprimer les anciennes images si elles sont remplacées ou supprimées
                        // Image card
                        if (($removeCardImageRequested || (!empty($_FILES['image_principale_file']['name']) && $imagePrincipalePath !== $existingArticle['image_principale'])) && 
                            !empty($existingArticle['image_principale']) && 
                            file_exists($existingArticle['image_principale'])) {
                            unlink($existingArticle['image_principale']);
                        }
                        
                        // Image slide
                        if (($removeSlideImageRequested || (!empty($_FILES['image_slide_file']['name']) && $imageSlidePath !== $existingArticle['image_slide'])) && 
                            !empty($existingArticle['image_slide']) && 
                            file_exists($existingArticle['image_slide'])) {
                            unlink($existingArticle['image_slide']);
                        }
                        
                        // Vérifier si la colonne image_slide existe
                        try {
                            $stmt = $pdo->query("SHOW COLUMNS FROM articles LIKE 'image_slide'");
                            $imageSlideColumnExists = $stmt->fetch();
                        } catch(PDOException $e) {
                            $imageSlideColumnExists = false;
                        }
                        
                        // Si la colonne image_slide n'existe pas, l'ajouter
                        if (!$imageSlideColumnExists) {
                            try {
                                $pdo->exec("ALTER TABLE articles ADD COLUMN image_slide VARCHAR(255) DEFAULT NULL AFTER image_principale");
                                error_log("Colonne image_slide ajoutée à la table articles");
                            } catch(PDOException $e) {
                                error_log("Erreur lors de l'ajout de la colonne image_slide: " . $e->getMessage());
                            }
                        }
                        
                        // NOUVEAU: Préparer la requête avec PDO pour éviter les problèmes de paquets
                        $sql = "UPDATE articles SET 
                                titre = ?, description = ?, contenu = ?, categorie_id = ?,
                                date_modification = NOW(), epingle = ?, modifie_apres_rejet = 0,
                                statut = ?, date_publication_programmee = ?, date_publication_reelle = ?";
                        
                        $params = [
                            $titre, $description, $contenu, $categorie_id,
                            $epingle, $statut, $date_publication_programmee_formatted, $date_publication_reelle
                        ];
                        
                        // Ajouter image_principale si définie
                        if ($imagePrincipalePath !== null) {
                            $sql .= ", image_principale = ?";
                            $params[] = $imagePrincipalePath;
                        } elseif ($removeCardImageRequested) {
                            $sql .= ", image_principale = NULL";
                        }
                        
                        // Ajouter image_slide si définie
                        if ($imageSlidePath !== null) {
                            $sql .= ", image_slide = ?";
                            $params[] = $imageSlidePath;
                        } elseif ($removeSlideImageRequested) {
                            $sql .= ", image_slide = NULL";
                        }
                        
                        $sql .= " WHERE id = ?";
                        $params[] = $id;
                        
                        $stmt = $pdo->prepare($sql);
                        $result = $stmt->execute($params);
                        
                        if ($result) {
                            error_log("Article modifié avec succès. Image card: " . ($imagePrincipalePath ?? 'non modifiée') . 
                                     ", Image slide: " . ($imageSlidePath ?? 'non modifiée'));
                            
                            $_SESSION['success'] = "Article " . ($programmer_article ? "programmé" : "modifié") . " avec succès!";
                            header('Location: admin_ecrire_article.php');
                            exit();
                        } else {
                            $errors[] = "Erreur lors de la modification de l'article.";
                            error_log("Erreur lors de la modification: " . print_r($stmt->errorInfo(), true));
                        }
                    }
                } else {
                    // Ajout d'un nouvel article
                    error_log("Mode AJOUT d'un nouvel article");
                    
                    // Vérifier si la colonne image_slide existe
                    try {
                        $stmt = $pdo->query("SHOW COLUMNS FROM articles LIKE 'image_slide'");
                        $imageSlideColumnExists = $stmt->fetch();
                    } catch(PDOException $e) {
                        $imageSlideColumnExists = false;
                    }
                    
                    // Si la colonne image_slide n'existe pas, l'ajouter
                    if (!$imageSlideColumnExists) {
                        try {
                            $pdo->exec("ALTER TABLE articles ADD COLUMN image_slide VARCHAR(255) DEFAULT NULL AFTER image_principale");
                            error_log("Colonne image_slide ajoutée à la table articles");
                        } catch(PDOException $e) {
                            error_log("Erreur lors de l'ajout de la colonne image_slide: " . $e->getMessage());
                        }
                    }
                    
                    // NOUVEAU: Préparer la requête d'insertion avec PDO
                    $columns = "(titre, description, contenu, id_redacteur, date_creation, 
                                date_publication_reelle, date_publication_programmee, statut, categorie_id, valide, nb_vues, 
                                epingle, modifie_apres_rejet";
                    
                    $placeholders = "(?, ?, ?, ?, NOW(), ?, ?, ?, ?, 'approuve', 0, ?, 0";
                    
                    $params = [
                        $titre, $description, $contenu, $user_id,
                        $date_publication_reelle, $date_publication_programmee_formatted, $statut, $categorie_id,
                        $epingle
                    ];
                    
                    // Ajouter image_principale si définie
                    if ($imagePrincipalePath !== null) {
                        $columns .= ", image_principale";
                        $placeholders .= ", ?";
                        $params[] = $imagePrincipalePath;
                    } else {
                        $columns .= ", image_principale";
                        $placeholders .= ", NULL";
                    }
                    
                    // Ajouter image_slide si définie
                    if ($imageSlidePath !== null) {
                        $columns .= ", image_slide";
                        $placeholders .= ", ?";
                        $params[] = $imageSlidePath;
                    } else {
                        $columns .= ", image_slide";
                        $placeholders .= ", NULL";
                    }
                    
                    $columns .= ")";
                    $placeholders .= ")";
                    
                    $sql = "INSERT INTO articles $columns VALUES $placeholders";
                    
                    $stmt = $pdo->prepare($sql);
                    $result = $stmt->execute($params);
                    
                    if ($result) {
                        $last_id = $pdo->lastInsertId();
                        error_log("Nouvel article créé avec ID: $last_id, Statut: $statut");
                        error_log("Image card: " . ($imagePrincipalePath ?? 'aucune'));
                        error_log("Image slide: " . ($imageSlidePath ?? 'aucune'));
                        
                        $_SESSION['success'] = "Article " . ($programmer_article ? "programmé" : "publié") . " avec succès!";
                        header('Location: admin_ecrire_article.php');
                        exit();
                    } else {
                        $errorInfo = $stmt->errorInfo();
                        $errors[] = "Erreur lors de l'enregistrement: " . ($errorInfo[2] ?? 'Erreur inconnue');
                        error_log("Erreur SQL: " . print_r($errorInfo, true));
                    }
                }
            }
            
        } catch(PDOException $e) {
            // NOUVEAU: Vérifier si l'erreur est liée à la taille du paquet
            if (strpos($e->getMessage(), 'max_allowed_packet') !== false || 
                strpos($e->getMessage(), '1153') !== false ||
                strpos($e->getMessage(), '2006') !== false) {
                
                $maxPacketSize = getMaxAllowedPacketSize($pdo);
                $contenuSize = strlen($contenu);
                
                $errors[] = "Erreur: Le contenu est trop volumineux pour être envoyé au serveur MySQL.<br>";
                $errors[] = "Taille du contenu: " . formatBytes($contenuSize);
                $errors[] = "Taille maximale autorisée (max_allowed_packet): " . formatBytes($maxPacketSize);
                $errors[] = "Solutions possibles:";
                $errors[] = "1. Réduisez la taille des images dans le contenu";
                $errors[] = "2. Augmentez la variable max_allowed_packet dans la configuration MySQL";
                $errors[] = "3. Utilisez des liens d'images externes au lieu d'images base64";
            } else {
                $errors[] = "Erreur lors de l'enregistrement: " . $e->getMessage();
            }
            error_log("Erreur PDO: " . $e->getMessage());
            error_log("Trace: " . $e->getTraceAsString());
        }
    }
    
    // Si on a des erreurs, stocker les données POST pour réafficher
    if (!empty($errors)) {
        $_POST['titre'] = $titre;
        $_POST['description'] = $description;
        $_POST['contenu'] = $contenu;
        $_POST['categorie_id'] = $categorie_id;
        $_POST['epingle'] = $epingle;
        $_POST['programmer_article'] = $programmer_article;
        $_POST['date_publication_programmee'] = $date_publication_programmee;
    }
}

// Récupérer l'article pour modification
if ($id > 0 && !isset($_GET['action'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
        $stmt->execute([$id]);
        $article = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$article) {
            $errors[] = "Article non trouvé.";
            $id = 0; // Réinitialiser l'ID pour passer en mode création
        }
    } catch(PDOException $e) {
        // NOUVEAU: Gérer l'erreur "MySQL server has gone away"
        if (strpos($e->getMessage(), '2006') !== false) {
            // Tentative de reconnexion
            $pdo = getConnection();
            try {
                $stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
                $stmt->execute([$id]);
                $article = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch(PDOException $e2) {
                $errors[] = "Erreur lors de la récupération de l'article: " . $e2->getMessage();
            }
        } else {
            $errors[] = "Erreur lors de la récupération de l'article: " . $e->getMessage();
        }
    }
}

// NOUVEAU: Fonction pour récupérer la taille max_allowed_packet
function getMaxAllowedPacketSize($pdo) {
    try {
        $stmt = $pdo->query("SHOW VARIABLES LIKE 'max_allowed_packet'");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return isset($result['Value']) ? (int)$result['Value'] : 4194304; // 4MB par défaut
    } catch(Exception $e) {
        return 4194304; // 4MB par défaut
    }
}

// NOUVEAU: Fonction pour formater les octets
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

// Convertir les images base64 de l'éditeur en fichiers dans assets/images/articles/content/
function convertBase64ImagesToFiles($html, &$errors = []) {
    if (empty($html)) {
        return $html;
    }

    $uploadDir = 'assets/images/articles/content/';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true)) {
        $errors[] = "Impossible de créer le dossier des images de contenu.";
        return $html;
    }

    $maxImageSize = 12 * 1024 * 1024; // 12MB par image
    $allowedExtensions = [
        'jpeg' => 'jpg',
        'jpg' => 'jpg',
        'png' => 'png',
        'gif' => 'gif',
        'webp' => 'webp',
        'bmp' => 'bmp',
        'svg+xml' => 'svg'
    ];

    $pattern = '/<img([^>]*?)src=[\'"]data:image\/([a-zA-Z0-9.+-]+);base64,([^\'"]+)[\'"]([^>]*)>/i';

    return preg_replace_callback($pattern, function($matches) use ($uploadDir, $maxImageSize, $allowedExtensions, &$errors) {
        $mimeSubtype = strtolower($matches[2]);
        $base64Data = str_replace(' ', '+', $matches[3]);
        $binaryData = base64_decode($base64Data, true);

        if ($binaryData === false) {
            $errors[] = "Une image insérée dans le contenu est invalide.";
            return $matches[0];
        }

        if (strlen($binaryData) > $maxImageSize) {
            $errors[] = "Une image du contenu dépasse 12MB. Réduisez sa taille puis réessayez.";
            return $matches[0];
        }

        $extension = $allowedExtensions[$mimeSubtype] ?? 'png';
        $newFileName = uniqid('content_', true) . '.' . $extension;
        $destination = $uploadDir . $newFileName;

        if (file_put_contents($destination, $binaryData) === false) {
            $errors[] = "Erreur lors de l'enregistrement d'une image du contenu.";
            return $matches[0];
        }

        @chmod($destination, 0644);

        return '<img' . $matches[1] . 'src="' . htmlspecialchars($destination, ENT_QUOTES, 'UTF-8') . '"' . $matches[4] . '>';
    }, $html);
}

// Récupérer tous les articles de l'admin (triés par date de création)
try {
    $stmt = $pdo->prepare("SELECT a.*, c.nom as categorie_nom FROM articles a 
                          LEFT JOIN categories c ON a.categorie_id = c.id 
                          WHERE a.id_redacteur = ?
                          ORDER BY 
                            CASE 
                                WHEN a.statut = 'programme' THEN 1
                                WHEN a.statut = 'publie' THEN 2
                                WHEN a.statut = 'brouillon' THEN 3
                                ELSE 4
                            END,
                            a.date_creation DESC");
    $stmt->execute([$user_id]);
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // NOUVEAU: Gérer l'erreur "MySQL server has gone away"
    if (strpos($e->getMessage(), '2006') !== false) {
        // Tentative de reconnexion
        $pdo = getConnection();
        try {
            $stmt = $pdo->prepare("SELECT a.*, c.nom as categorie_nom FROM articles a 
                                  LEFT JOIN categories c ON a.categorie_id = c.id 
                                  WHERE a.id_redacteur = ?
                                  ORDER BY 
                                    CASE 
                                        WHEN a.statut = 'programme' THEN 1
                                        WHEN a.statut = 'publie' THEN 2
                                        WHEN a.statut = 'brouillon' THEN 3
                                        ELSE 4
                                    END,
                                    a.date_creation DESC");
            $stmt->execute([$user_id]);
            $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e2) {
            $errors[] = "Erreur lors de la récupération des articles: " . $e2->getMessage();
            $articles = [];
        }
    } else {
        $errors[] = "Erreur lors de la récupération des articles: " . $e->getMessage();
        $articles = [];
    }
}

// Récupérer les statistiques pour le header
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM articles");
    $articles_count = $stmt->fetch()['count'];
    
    // Statistiques par statut
    $stmt = $pdo->prepare("SELECT statut, COUNT(*) as count FROM articles WHERE id_redacteur = ? GROUP BY statut");
    $stmt->execute([$user_id]);
    $statuts_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $articles_count = 0;
    $statuts_stats = [];
}

// Messages de session
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}

if (isset($_SESSION['error'])) {
    $errors[] = $_SESSION['error'];
    unset($_SESSION['error']);
}

// Fonction pour pré-remplir les données du formulaire
function getFormValue($field, $default = '') {
    if (isset($_POST[$field])) {
        return htmlspecialchars($_POST[$field]);
    }
    return $default;
}

// Fonction pour formater la date pour l'input datetime-local
function formatDateForInput($dateString) {
    if (empty($dateString)) return '';
    return date('Y-m-d\TH:i', strtotime($dateString));
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Écrire un Article - Ghostroar</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <!-- NOUVEAU: Ajouter un placeholder pour les images base64 -->
    <style>
        .image-size-warning {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            font-size: 14px;
        }
        
        .tox-statusbar__path-item {
            font-size: 12px;
        }
        
        .tox-statusbar__text-container {
            color: #666;
        }
        
        /* NOUVEAU: Avertissement dans l'éditeur */
        .tox-notification {
            background-color: #f8d7da !important;
            border-color: #f5c6cb !important;
            color: #721c24 !important;
        }
    </style>
    <!-- TinyMCE Editor - MODIFIÉ pour gérer les images -->
    <script src="https://cdn.tiny.cloud/1/qftcal7nla15747e2yzon27k3rwkr4uvirs5c5pjnurxc5hu/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    <style>
        /* Le CSS reste exactement le même que dans votre code original */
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
            transition: transform var(--transition-speed);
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

        /* Contenu de l'éditeur d'articles */
        .dashboard-content {
            padding: 30px;
            min-height: calc(100vh - var(--header-height));
        }

        /* Section principale avec deux colonnes */
        .main-section {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
            margin-top: 20px;
        }

        /* Section de l'éditeur */
        .editor-section {
            background-color: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: var(--shadow);
            height: fit-content;
            position: sticky;
            top: 100px;
        }

        .editor-section h2 {
            color: var(--primary-color);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--primary-transparent);
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5rem;
        }

        .editor-section h2 i {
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
        .form-group input[type="url"],
        .form-group input[type="datetime-local"],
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

        /* Programmation d'article */
        .programming-container {
            background-color: var(--primary-transparent);
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
            border: 1px solid rgba(14, 166, 3, 0.2);
        }

        .programming-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 15px;
        }

        .programming-label {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            color: var(--primary-color);
        }

        .programming-label i {
            font-size: 18px;
        }

        .programming-content {
            display: none;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid rgba(14, 166, 3, 0.2);
        }

        .programming-content.active {
            display: block;
        }

        .datetime-input {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .datetime-input input {
            flex: 1;
        }

        .programming-info {
            margin-top: 10px;
            font-size: 12px;
            color: #666;
            background-color: white;
            padding: 8px 12px;
            border-radius: 5px;
            border-left: 3px solid var(--primary-color);
        }

        /* Image principale - MODIFIÉ: Système d'onglets */
        .image-tabs {
            display: flex;
            background-color: #f8f9fa;
            border-radius: 8px 8px 0 0;
            overflow: hidden;
            border-bottom: 2px solid #ddd;
        }

        .tab-btn {
            flex: 1;
            padding: 12px 20px;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: 600;
            color: #666;
            transition: all var(--transition-speed);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border-bottom: 3px solid transparent;
        }

        .tab-btn:hover {
            background-color: rgba(14, 166, 3, 0.1);
            color: var(--primary-color);
        }

        .tab-btn.active {
            background-color: white;
            color: var(--primary-color);
            border-bottom: 3px solid var(--primary-color);
        }

        .tab-content {
            display: none;
            background-color: white;
            padding: 20px;
            border-radius: 0 0 8px 8px;
            border: 1px solid #eee;
            border-top: none;
        }

        .tab-content.active {
            display: block;
        }

        .image-info {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 5px;
            font-size: 13px;
        }

        .image-info i {
            color: var(--primary-color);
            font-size: 18px;
        }

        .image-upload-section {
            border: 2px dashed #ddd;
            border-radius: 8px;
            padding: 25px;
            text-align: center;
            cursor: pointer;
            transition: all var(--transition-speed);
            margin-top: 10px;
        }

        .image-upload-section:hover {
            border-color: var(--primary-color);
            background-color: var(--primary-transparent);
        }

        .image-upload-section i {
            font-size: 40px;
            color: var(--primary-color);
            margin-bottom: 10px;
        }

        .image-upload-section p {
            color: #666;
            margin-bottom: 10px;
        }

        .image-upload-section input[type="file"] {
            display: none;
        }

        .image-preview {
            margin-top: 15px;
            display: none;
            text-align: center;
        }

        .image-preview.active {
            display: block;
        }

        .image-preview img {
            max-width: 100%;
            max-height: 200px;
            border-radius: 8px;
            border: 2px solid #ddd;
            object-fit: cover;
            margin-bottom: 10px;
        }

        .preview-caption {
            font-size: 12px;
            color: #666;
            font-style: italic;
        }

        /* Champs invalides */
        .form-group.error input,
        .form-group.error select,
        .form-group.error textarea {
            border-color: #dc3545;
            background-color: rgba(220, 53, 69, 0.05);
        }

        .error-message {
            color: #dc3545;
            font-size: 12px;
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        /* Éditeur TinyMCE - MODIFIÉ pour plein écran */
        .tox-tinymce {
            border-radius: 8px !important;
            border: 1px solid #ddd !important;
        }

        .tox:not(.tox-tinymce-inline) .tox-editor-header {
            border-bottom: 1px solid #ddd !important;
        }

        /* Style pour le mode plein écran de TinyMCE */
        .tox-fullscreen {
            z-index: 10000 !important;
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            background: white !important;
        }

        .tox-fullscreen .tox-tinymce {
            height: 100vh !important;
            border-radius: 0 !important;
            border: none !important;
        }

        .tox-fullscreen .tox-editor-container {
            height: calc(100vh - 40px) !important;
        }

        .tox-fullscreen .tox-toolbar__primary {
            position: sticky !important;
            top: 0 !important;
            z-index: 10001 !important;
            background: white !important;
        }

        /* Épingler */
        .pin-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px;
            background-color: var(--primary-transparent);
            border-radius: 8px;
            margin-top: 20px;
        }

        .pin-label {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            color: var(--primary-color);
        }

        .pin-label i {
            font-size: 18px;
        }

        /* Switch actif/inactif */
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

        /* Tableau des articles */
        .table-container {
            overflow-x: auto;
            border-radius: 10px;
            border: 1px solid #eee;
            -webkit-overflow-scrolling: touch;
        }

        .articles-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        .articles-table th {
            background-color: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #555;
            border-bottom: 2px solid #eee;
            white-space: nowrap;
        }

        .articles-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }

        .articles-table tr:hover {
            background-color: #f8f9fa;
        }

        /* Titre de l'article avec image */
        .article-title-with-image {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .article-image {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
            border: 2px solid var(--primary-transparent);
            flex-shrink: 0;
        }

        .article-title-text {
            flex: 1;
        }

        .article-title {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
            display: block;
        }

        .article-description {
            font-size: 13px;
            color: #666;
            line-height: 1.4;
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        /* Catégorie */
        .category-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            background-color: var(--primary-transparent);
            color: var(--primary-color);
            display: inline-block;
        }

        /* Statut */
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .status-publie {
            background-color: rgba(14, 166, 3, 0.1);
            color: var(--primary-color);
        }

        .status-programme {
            background-color: rgba(13, 110, 253, 0.1);
            color: #0d6efd;
        }

        .status-brouillon {
            background-color: rgba(255, 193, 7, 0.1);
            color: #ffc107;
        }

        /* Validation */
        .validation-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .validation-approuve {
            background-color: rgba(14, 166, 3, 0.1);
            color: var(--primary-color);
        }

        .validation-en-attente {
            background-color: rgba(255, 193, 7, 0.1);
            color: #ffc107;
        }

        .validation-rejete {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }

        /* Vues */
        .views-count {
            display: flex;
            align-items: center;
            gap: 5px;
            font-weight: 600;
            color: #333;
        }

        .views-count i {
            color: var(--primary-color);
        }

        /* Épinglé */
        .pinned {
            color: #ffc107;
            font-size: 14px;
        }

        /* Date */
        .date-info {
            font-size: 12px;
            color: #666;
        }

        .programmed-date {
            color: #0d6efd;
            font-weight: 600;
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
            text-decoration: none;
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

        .view-btn {
            background-color: #6c757d;
        }

        .view-btn:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
        }

        .publish-btn {
            background-color: #0d6efd;
        }

        .publish-btn:hover {
            background-color: #0b5ed7;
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

        /* Statistiques de l'auteur */
        .author-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-item {
            background-color: var(--primary-transparent);
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            transition: transform var(--transition-speed);
        }

        .stat-item:hover {
            transform: translateY(-2px);
        }

        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 12px;
            color: #666;
        }

        .stat-item.programmed {
            background-color: rgba(13, 110, 253, 0.1);
        }

        .stat-item.programmed .stat-number {
            color: #0d6efd;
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

        /* Image actuelle */
        .current-image {
            margin-top: 15px;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
        }

        .current-image img {
            max-width: 100%;
            max-height: 150px;
            border-radius: 8px;
            margin-bottom: 10px;
            object-fit: cover;
        }

        .remove-image-btn {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .remove-image-btn:hover {
            background-color: #c82333;
        }

        /* Badge de programmation */
        .programming-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background-color: rgba(13, 110, 253, 0.1);
            color: #0d6efd;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 5px;
        }

        /* Indicateur de champ obligatoire */
        .required::after {
            content: " *";
            color: #dc3545;
        }

        /* Info statut */
        .status-info {
            background-color: var(--primary-transparent);
            padding: 10px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--primary-color);
            font-weight: 600;
            flex-wrap: wrap;
        }

        .status-info i {
            font-size: 18px;
        }

        /* Compteur de caractères */
        .char-counter {
            text-align: right;
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }

        .char-counter.warning {
            color: #ffc107;
        }

        .char-counter.error {
            color: #dc3545;
        }

        /* Animation pour les sections */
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

        .editor-section, .list-section {
            animation: fadeInUp 0.5s ease forwards;
        }

        /* RESPONSIVE DESIGN */

        /* Tablettes (768px - 1024px) */
        @media (max-width: 1024px) {
            .main-section {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .editor-section {
                position: static;
            }
            
            .header-left h1 {
                font-size: 20px;
            }
            
            .dashboard-content {
                padding: 20px;
            }
            
            .author-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        /* Tablettes en mode portrait (768px et moins) */
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
                transform: translateX(-100%);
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
            
            .editor-section,
            .list-section {
                padding: 20px;
            }
            
            .editor-section h2,
            .list-section h2 {
                font-size: 1.3rem;
            }
            
            .filters {
                flex-direction: column;
            }
            
            .search-box,
            .filter-select {
                min-width: 100%;
                width: 100%;
            }
            
            .image-tabs {
                flex-direction: column;
            }
            
            .tab-btn {
                padding: 15px;
                border-bottom: none;
                border-right: 3px solid transparent;
                border-left: 3px solid transparent;
            }
            
            .tab-btn.active {
                border-bottom: none;
                border-right: 3px solid var(--primary-color);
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
            
            .datetime-input {
                flex-direction: column;
            }
            
            .article-title-with-image {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .article-image {
                width: 100%;
                height: 150px;
            }
            
            .author-stats {
                grid-template-columns: 1fr;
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
            
            .editor-section,
            .list-section {
                padding: 15px;
                border-radius: 10px;
            }
            
            .editor-section h2,
            .list-section h2 {
                font-size: 1.2rem;
                margin-bottom: 20px;
            }
            
            .form-group {
                margin-bottom: 15px;
            }
            
            .form-group input[type="text"],
            .form-group input[type="url"],
            .form-group input[type="datetime-local"],
            .form-group select,
            .form-group textarea {
                padding: 10px 12px;
                font-size: 13px;
            }
            
            .image-upload-section {
                padding: 15px;
            }
            
            .image-upload-section i {
                font-size: 30px;
            }
            
            .articles-table th,
            .articles-table td {
                padding: 10px;
                font-size: 13px;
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
            
            .author-stats {
                justify-content: center;
            }
            
            .stat-badge {
                font-size: 12px;
                padding: 4px 12px;
            }
            
            .programming-container {
                padding: 15px;
            }
            
            .pin-container {
                padding: 12px;
            }
            
            .tox-tinymce {
                max-height: 300px !important;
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
            
            .editor-section h2,
            .list-section h2 {
                font-size: 1.1rem;
            }
            
            .btn {
                padding: 10px 20px;
                font-size: 14px;
            }
            
            .actions {
                flex-wrap: nowrap;
                overflow-x: auto;
                padding-bottom: 5px;
            }
            
            .stat-number {
                font-size: 20px;
            }
            
            .article-description {
                max-width: 200px;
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
                    <li><a href="admin_stagiaires.php"><i class="fas fa-user-graduate"></i> <span>Stagiaires</span></a></li>
                    <li><a href="admin_ecrire_article.php" class="active"><i class="fas fa-pen"></i> <span>Écrire un article</span></a></li>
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
                    <h1>Écrire un Article</h1>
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

                <!-- Info statut admin -->
                <div class="status-info">
                    <i class="fas fa-shield-alt"></i>
                    <span>Mode Administrateur : Les articles sont automatiquement publiés et approuvés</span>
                </div>

                <!-- Statistiques de l'auteur -->
                <div class="author-stats">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo count($articles); ?></div>
                        <div class="stat-label">Total articles</div>
                    </div>
                    <div class="stat-item">
                        <?php 
                        $published = array_filter($articles, fn($a) => ($a['statut'] ?? '') == 'publie');
                        ?>
                        <div class="stat-number"><?php echo count($published); ?></div>
                        <div class="stat-label">Articles publiés</div>
                    </div>
                    <div class="stat-item programmed">
                        <?php 
                        $programmed = array_filter($articles, fn($a) => ($a['statut'] ?? '') == 'programme');
                        ?>
                        <div class="stat-number"><?php echo count($programmed); ?></div>
                        <div class="stat-label">Articles programmés</div>
                    </div>
                    <div class="stat-item">
                        <?php 
                        $totalViews = array_sum(array_column($articles, 'nb_vues'));
                        echo $totalViews;
                        ?>
                        <div class="stat-label">Vues totales</div>
                    </div>
                </div>

                <!-- Section principale avec éditeur et liste -->
                <div class="main-section">
                    <!-- Éditeur d'article -->
                    <div class="editor-section">
                        <h2>
                            <i class="fas fa-<?php echo $id > 0 ? 'edit' : 'plus'; ?>"></i>
                            <?php echo $id > 0 ? 'Modifier l\'article' : 'Écrire un nouvel article'; ?>
                        </h2>
                        
                        <form method="POST" id="articleForm" enctype="multipart/form-data">
                            <input type="hidden" name="id" value="<?php echo $id; ?>">
                            <input type="hidden" name="submit_article" value="1">
                            
                            <div class="form-group <?php echo in_array('Le titre est obligatoire', $errors) ? 'error' : ''; ?>">
                                <label for="titre" class="required"><i class="fas fa-heading"></i> Titre</label>
                                <input type="text" id="titre" name="titre" 
                                       value="<?php echo getFormValue('titre', $article['titre'] ?? ''); ?>" 
                                       required
                                       oninput="updateCharCounter('titre', 'titreCounter', 150)">
                                <div class="char-counter" id="titreCounter"><?php echo strlen(getFormValue('titre', $article['titre'] ?? '')); ?>/150</div>
                                <?php if (in_array('Le titre est obligatoire', $errors)): ?>
                                    <div class="error-message">
                                        <i class="fas fa-exclamation-circle"></i>
                                        Le titre est obligatoire
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group <?php echo in_array('La description est obligatoire', $errors) ? 'error' : ''; ?>">
                                <label for="description" class="required"><i class="fas fa-align-left"></i> Description</label>
                                <textarea id="description" name="description" 
                                          required
                                          oninput="updateCharCounter('description', 'descCounter', 300)"><?php echo getFormValue('description', $article['description'] ?? ''); ?></textarea>
                                <div class="char-counter" id="descCounter"><?php echo strlen(getFormValue('description', $article['description'] ?? '')); ?>/300</div>
                                <?php if (in_array('La description est obligatoire', $errors)): ?>
                                    <div class="error-message">
                                        <i class="fas fa-exclamation-circle"></i>
                                        La description est obligatoire
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group <?php echo in_array('La catégorie est obligatoire', $errors) ? 'error' : ''; ?>">
                                <label for="categorie_id" class="required"><i class="fas fa-folder"></i> Catégorie</label>
                                <select id="categorie_id" name="categorie_id" required>
                                    <option value="">Sélectionner une catégorie</option>
                                    <?php foreach ($categories as $categorie): ?>
                                        <?php 
                                        $selected = false;
                                        if (isset($_POST['categorie_id']) && $_POST['categorie_id'] == $categorie['id']) {
                                            $selected = true;
                                        } elseif (isset($article['categorie_id']) && $article['categorie_id'] == $categorie['id']) {
                                            $selected = true;
                                        }
                                        ?>
                                        <option value="<?php echo $categorie['id']; ?>" <?php echo $selected ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($categorie['nom']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (in_array('La catégorie est obligatoire', $errors)): ?>
                                    <div class="error-message">
                                        <i class="fas fa-exclamation-circle"></i>
                                        La catégorie est obligatoire
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Images avec onglets -->
                            <div class="form-group">
                                <label><i class="fas fa-images"></i> Images de l'article</label>
                                
                                <!-- Onglets -->
                                <div class="image-tabs">
                                    <button type="button" class="tab-btn active" data-tab="card">
                                        <i class="fas fa-id-card"></i> Image Card
                                    </button>
                                    <button type="button" class="tab-btn" data-tab="slide">
                                        <i class="fas fa-sliders-h"></i> Image Slide
                                    </button>
                                </div>
                                
                                <!-- Onglet Card (image principale) -->
                                <div class="tab-content active" id="cardTab">
                                    <div class="image-info">
                                        <i class="fas fa-info-circle"></i>
                                        <div>
                                            <strong>Image pour les cartes d'articles</strong><br>
                                            Dimensions recommandées : 400x250px<br>
                                            Format : JPG, PNG, WebP (max 5MB)<br>
                                            <em>Utilisée pour les articles épinglés et les articles détaillés</em>
                                        </div>
                                    </div>
                                    
                                    <?php if (!empty($article['image_principale']) && !isset($_POST['remove_card_image'])): ?>
                                    <div class="current-image">
                                        <p><strong>Image card actuelle :</strong></p>
                                        <img src="<?php echo htmlspecialchars($article['image_principale'] ?? ''); ?>" alt="Image card actuelle">
                                        <button type="button" class="remove-image-btn" onclick="removeCurrentImage('card')">
                                            <i class="fas fa-trash"></i> Supprimer cette image
                                        </button>
                                        <input type="hidden" id="current_card_image" name="current_card_image" value="<?php echo htmlspecialchars($article['image_principale'] ?? ''); ?>">
                                        <input type="hidden" id="remove_card_image" name="remove_card_image" value="0">
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="image-upload-section" onclick="document.getElementById('image_principale_file').click()">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                        <p>Cliquez pour télécharger une image card</p>
                                        <p class="file-info">JPG, PNG, GIF, WebP - Max 5MB</p>
                                        <input type="file" id="image_principale_file" name="image_principale_file" accept="image/*" onchange="previewImage(event, 'card')">
                                    </div>
                                    <div class="image-preview" id="cardPreview">
                                        <?php if (isset($article['image_principale']) && !empty($article['image_principale']) && empty($_POST)): ?>
                                            <img src="<?php echo htmlspecialchars($article['image_principale'] ?? ''); ?>" alt="Image card actuelle">
                                            <p class="preview-caption">Image card actuelle</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Onglet Slide (image slide) -->
                                <div class="tab-content" id="slideTab">
                                    <div class="image-info">
                                        <i class="fas fa-info-circle"></i>
                                        <div>
                                            <strong>Image pour le slide principal</strong><br>
                                            Dimensions recommandées : 1200x600px<br>
                                            Format : JPG, PNG, WebP (max 10MB)<br>
                                            <em>Utilisée pour le slide en haut de page</em>
                                        </div>
                                    </div>
                                    
                                    <?php if (!empty($article['image_slide']) && !isset($_POST['remove_slide_image'])): ?>
                                    <div class="current-image">
                                        <p><strong>Image slide actuelle :</strong></p>
                                        <img src="<?php echo htmlspecialchars($article['image_slide'] ?? ''); ?>" alt="Image slide actuelle">
                                        <button type="button" class="remove-image-btn" onclick="removeCurrentImage('slide')">
                                            <i class="fas fa-trash"></i> Supprimer cette image
                                        </button>
                                        <input type="hidden" id="current_slide_image" name="current_slide_image" value="<?php echo htmlspecialchars($article['image_slide'] ?? ''); ?>">
                                        <input type="hidden" id="remove_slide_image" name="remove_slide_image" value="0">
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="image-upload-section" onclick="document.getElementById('image_slide_file').click()">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                        <p>Cliquez pour télécharger une image slide</p>
                                        <p class="file-info">JPG, PNG, GIF, WebP - Max 10MB</p>
                                        <input type="file" id="image_slide_file" name="image_slide_file" accept="image/*" onchange="previewImage(event, 'slide')">
                                    </div>
                                    <div class="image-preview" id="slidePreview">
                                        <?php if (isset($article['image_slide']) && !empty($article['image_slide']) && empty($_POST)): ?>
                                            <img src="<?php echo htmlspecialchars($article['image_slide'] ?? ''); ?>" alt="Image slide actuelle">
                                            <p class="preview-caption">Image slide actuelle</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- NOUVEAU: Avertissement sur les images base64 -->
                            <div id="base64Warning" class="image-size-warning" style="display: none;">
                                <i class="fas fa-exclamation-triangle"></i>
                                <strong>Attention :</strong> Les images collées directement dans l'éditeur (base64) peuvent être très volumineuses.
                                Pour éviter les erreurs d'enregistrement, nous vous recommandons de :
                                <ul style="margin: 5px 0 5px 20px;">
                                    <li>Réduire la taille des images avant de les coller</li>
                                    <li>Utiliser le téléchargement d'images via le bouton d'upload</li>
                                    <li>Utiliser des liens d'images externes si possible</li>
                                </ul>
                                <div id="currentSizeInfo" style="font-size: 12px; margin-top: 5px;"></div>
                            </div>
                            
                            <div class="form-group <?php echo in_array('Le contenu est obligatoire', $errors) ? 'error' : ''; ?>">
                                <label for="contenu" class="required"><i class="fas fa-edit"></i> Contenu</label>
                                <textarea id="contenu" name="contenu" required><?php echo getFormValue('contenu', $article['contenu'] ?? ''); ?></textarea>
                                <?php if (in_array('Le contenu est obligatoire', $errors)): ?>
                                    <div class="error-message">
                                        <i class="fas fa-exclamation-circle"></i>
                                        Le contenu est obligatoire
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Programmation d'article -->
                            <div class="programming-container">
                                <div class="programming-header">
                                    <div class="programming-label">
                                        <i class="fas fa-calendar-alt"></i>
                                        Programmer la publication
                                    </div>
                                    <label class="switch">
                                        <?php 
                                        $isProgrammed = false;
                                        if (isset($_POST['programmer_article']) && $_POST['programmer_article'] == 1) {
                                            $isProgrammed = true;
                                        } elseif (isset($article['statut']) && $article['statut'] == 'programme') {
                                            $isProgrammed = true;
                                        }
                                        ?>
                                        <input type="checkbox" id="programmer_article" name="programmer_article" value="1" 
                                               <?php echo $isProgrammed ? 'checked' : ''; ?> 
                                               onchange="toggleProgramming()">
                                        <span class="slider"></span>
                                    </label>
                                </div>
                                
                                <div class="programming-content <?php echo $isProgrammed ? 'active' : ''; ?>" id="programmingContent">
                                    <div class="form-group <?php echo in_array('La date de publication programmée est obligatoire', $errors) ? 'error' : ''; ?>">
                                        <label for="date_publication_programmee" class="required">
                                            <i class="fas fa-clock"></i> Date et heure de publication
                                        </label>
                                        <div class="datetime-input">
                                            <input type="datetime-local" id="date_publication_programmee" name="date_publication_programmee" 
                                                   value="<?php echo !empty($_POST['date_publication_programmee']) ? htmlspecialchars($_POST['date_publication_programmee']) : (!empty($article['date_publication_programmee']) ? formatDateForInput($article['date_publication_programmee']) : date('Y-m-d\TH:i', strtotime('+1 day'))); ?>"
                                                   min="<?php echo date('Y-m-d\TH:i'); ?>">
                                            <button type="button" class="btn btn-secondary" onclick="setDefaultDate()" style="padding: 8px 15px;">
                                                <i class="fas fa-redo"></i> Défaut
                                            </button>
                                        </div>
                                        <?php if (in_array('La date de publication programmée est obligatoire', $errors)): ?>
                                            <div class="error-message">
                                                <i class="fas fa-exclamation-circle"></i>
                                                La date de publication programmée est obligatoire
                                            </div>
                                        <?php endif; ?>
                                        <?php if (in_array('La date de programmation doit être dans le futur', $errors)): ?>
                                            <div class="error-message">
                                                <i class="fas fa-exclamation-circle"></i>
                                                La date de programmation doit être dans le futur
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="programming-info">
                                        <i class="fas fa-info-circle"></i>
                                        L'article sera automatiquement publié à la date et heure spécifiées.
                                        Jusqu'à cette date, il restera invisible pour les visiteurs.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="pin-container">
                                <div class="pin-label">
                                    <i class="fas fa-thumbtack"></i>
                                    Épingler cet article
                                </div>
                                <label class="switch">
                                    <?php 
                                    $isChecked = false;
                                    if (isset($_POST['epingle']) && $_POST['epingle'] == 1) {
                                        $isChecked = true;
                                    } elseif (isset($article['epingle']) && $article['epingle'] == 1) {
                                        $isChecked = true;
                                    }
                                    ?>
                                    <input type="checkbox" id="epingle" name="epingle" value="1" <?php echo $isChecked ? 'checked' : ''; ?>>
                                    <span class="slider"></span>
                                </label>
                            </div>
                            
                            <div class="form-buttons">
                                <button type="submit" class="btn btn-primary" id="submitBtn">
                                    <i class="fas fa-<?php echo $id > 0 ? 'save' : 'paper-plane'; ?>"></i>
                                    <?php 
                                    if ($id > 0) {
                                        echo isset($_POST['programmer_article']) && $_POST['programmer_article'] == 1 ? 'Programmer' : 'Mettre à jour';
                                    } else {
                                        echo isset($_POST['programmer_article']) && $_POST['programmer_article'] == 1 ? 'Programmer l\'article' : 'Publier l\'article';
                                    }
                                    ?>
                                </button>
                                
                                <?php if ($id > 0): ?>
                                    <button type="button" class="btn btn-secondary" onclick="resetForm()">
                                        <i class="fas fa-times"></i> Annuler
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-secondary" onclick="previewArticle()">
                                        <i class="fas fa-eye"></i> Prévisualiser
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Liste des articles -->
                    <div class="list-section">
                        <h2>
                            <i class="fas fa-list"></i>
                            Mes articles (<?php echo count($articles); ?>)
                        </h2>
                        
                        <!-- Filtres et recherche -->
                        <div class="filters">
                            <div class="search-box">
                                <i class="fas fa-search"></i>
                                <input type="text" id="searchInput" placeholder="Rechercher un article...">
                            </div>
                            
                            <select class="filter-select" id="filterCategorie">
                                <option value="">Toutes catégories</option>
                                <?php 
                                $articleCategories = array_unique(array_column($articles, 'categorie_nom'));
                                foreach ($articleCategories as $cat): 
                                    if (!empty($cat)):
                                ?>
                                    <option value="<?php echo htmlspecialchars($cat ?? ''); ?>">
                                        <?php echo htmlspecialchars($cat ?? ''); ?>
                                    </option>
                                <?php 
                                    endif;
                                endforeach; 
                                ?>
                            </select>
                            
                            <select class="filter-select" id="filterStatut">
                                <option value="">Tous statuts</option>
                                <option value="publie">Publiés</option>
                                <option value="programme">Programmés</option>
                                <option value="brouillon">Brouillons</option>
                            </select>
                        </div>
                        
                        <!-- Tableau -->
                        <div class="table-container">
                            <table class="articles-table" id="articlesTable">
                                <thead>
                                    <tr>
                                        <th>Titre</th>
                                        <th>Catégorie</th>
                                        <th>Statut</th>
                                        <th>Vues</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($articles)): ?>
                                        <?php foreach ($articles as $art): ?>
                                            <?php 
                                            $statut = $art['statut'] ?? '';
                                            $isProgrammed = $statut == 'programme';
                                            ?>
                                            <tr data-categorie="<?php echo htmlspecialchars($art['categorie_nom'] ?? ''); ?>" 
                                                data-statut="<?php echo htmlspecialchars($statut); ?>"
                                                data-pinned="<?php echo $art['epingle'] ?? 0; ?>">
                                                <td>
                                                    <div class="article-title-with-image">
                                                        <?php if (!empty($art['image_principale'])): ?>
                                                            <img src="<?php echo htmlspecialchars($art['image_principale'] ?? ''); ?>" 
                                                                 alt="<?php echo htmlspecialchars(substr($art['titre'] ?? '', 0, 50)); ?>"
                                                                 class="article-image">
                                                        <?php else: ?>
                                                            <div class="article-image" style="background-color: var(--primary-transparent); display: flex; align-items: center; justify-content: center;">
                                                                <i class="fas fa-image" style="color: var(--primary-color); font-size: 24px;"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                        <div class="article-title-text">
                                                            <div class="article-title">
                                                                <?php if ($art['epingle'] == 1): ?>
                                                                    <i class="fas fa-thumbtack pinned" title="Épinglé"></i>
                                                                <?php endif; ?>
                                                                <?php echo htmlspecialchars(substr($art['titre'] ?? '', 0, 50)); ?>
                                                                <?php echo strlen($art['titre'] ?? '') > 50 ? '...' : ''; ?>
                                                                <?php if ($isProgrammed): ?>
                                                                    <span class="programming-badge" title="Programmé">
                                                                        <i class="fas fa-clock"></i>
                                                                    </span>
                                                                <?php endif; ?>
                                                            </div>
                                                            <div class="article-description">
                                                                <?php echo htmlspecialchars(substr($art['description'] ?? '', 0, 100)); ?>
                                                                <?php echo strlen($art['description'] ?? '') > 100 ? '...' : ''; ?>
                                                            </div>
                                                            <?php if (!empty($art['image_slide'])): ?>
                                                                <div style="font-size: 11px; color: #0d6efd; margin-top: 3px;">
                                                                    <i class="fas fa-sliders-h"></i> A une image slide
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php if (!empty($art['categorie_nom'])): ?>
                                                        <span class="category-badge">
                                                            <?php echo htmlspecialchars($art['categorie_nom'] ?? ''); ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div>
                                                        <?php 
                                                        $statutClass = 'status-publie';
                                                        if ($statut == 'programme') {
                                                            $statutClass = 'status-programme';
                                                        } elseif ($statut == 'brouillon') {
                                                            $statutClass = 'status-brouillon';
                                                        }
                                                        ?>
                                                        <span class="status-badge <?php echo $statutClass; ?>">
                                                            <?php echo ucfirst($statut); ?>
                                                        </span>
                                                        <?php if ($isProgrammed && !empty($art['date_publication_programmee'])): ?>
                                                            <div class="date-info programmed-date">
                                                                <i class="fas fa-calendar"></i>
                                                                <?php echo date('d/m/Y H:i', strtotime($art['date_publication_programmee'])); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="views-count">
                                                        <i class="fas fa-eye"></i>
                                                        <?php echo $art['nb_vues'] ?? 0; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="date-info">
                                                        <?php echo !empty($art['date_creation']) ? date('d/m/Y', strtotime($art['date_creation'])) : ''; ?>
                                                        <br>
                                                        <?php echo !empty($art['date_creation']) ? date('H:i', strtotime($art['date_creation'])) : ''; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="actions">
                                                        <a href="admin_ecrire_article.php?id=<?php echo $art['id']; ?>" 
                                                           class="action-btn edit-btn" title="Modifier">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <?php if ($isProgrammed): ?>
                                                            <button onclick="publishNow(<?php echo $art['id']; ?>)" 
                                                                    class="action-btn publish-btn" title="Publier maintenant">
                                                                <i class="fas fa-paper-plane"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                        <button onclick="confirmDelete(<?php echo $art['id']; ?>)"
                                                                class="action-btn delete-btn" title="Supprimer">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                        <a href="categorie_detail.php?categorie=<?php echo $art['categorie_id']; ?>&article=<?php echo $art['id']; ?>"
                                                           target="_blank" class="action-btn view-btn" title="Voir">
                                                            <i class="fas fa-external-link-alt"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6">
                                                <div class="no-results">
                                                    <i class="fas fa-newspaper"></i>
                                                    <h3>Aucun article trouvé</h3>
                                                    <p>Commencez par écrire votre premier article</p>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Configuration TinyMCE avec gestion des images base64
        tinymce.init({
            selector: '#contenu',
            height: 400,
            menubar: true,
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'image', 'media', 'charmap', 'preview',
                'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                'insertdatetime', 'table', 'help', 'wordcount', 'emoticons',
                'quickbars', 'codesample'
            ],
            toolbar: 'undo redo | blocks | ' +
                'bold italic forecolor | alignleft aligncenter ' +
                'alignright alignjustify | bullist numlist outdent indent | ' +
                'image media link | code | fullscreen | help',
            content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:14px }',
            language: 'fr_FR',
            branding: false,
            promotion: false,
            image_advtab: true,
            image_title: true,
            image_caption: true,
            mobile: {
                theme: 'mobile',
                toolbar: ['undo', 'redo', 'bold', 'italic', 'underline', 'styleselect']
            },
            // Configuration pour gérer les images insérées dans l'éditeur
            images_upload_handler: function (blobInfo, progress) {
                return new Promise(function (resolve, reject) {
                    const reader = new FileReader();
                    reader.readAsDataURL(blobInfo.blob());
                    reader.onload = function () {
                        resolve(reader.result);
                    };
                    reader.onerror = function () {
                        reject('Erreur de lecture de l\'image');
                    };
                });
            },
            // Autoriser les images collées puis les convertir côté serveur en fichiers physiques
            paste_data_images: true,
            paste_preprocess: function(plugin, args) {
                // Ne plus remplacer silencieusement les images.
                // Un avertissement de taille est déjà affiché via checkContentSize().
            },
            setup: function(editor) {
                editor.on('change', function() {
                    editor.save();
                    checkContentSize(); // NOUVEAU: Vérifier la taille du contenu
                });
                
                // NOUVEAU: Vérifier la taille quand on colle
                editor.on('paste', function(e) {
                    setTimeout(function() {
                        checkContentSize();
                    }, 100);
                });
                
                // Améliorer le mode plein écran
                editor.on('FullscreenStateChanged', function(e) {
                    if (e.state) {
                        // Mode plein écran activé
                        document.body.style.overflow = 'hidden';
                        document.querySelector('.tox-tinymce').classList.add('fullscreen-mode');
                        document.querySelector('.editor-section').style.zIndex = '10000';
                    } else {
                        // Mode plein écran désactivé
                        document.body.style.overflow = '';
                        document.querySelector('.tox-tinymce').classList.remove('fullscreen-mode');
                        document.querySelector('.editor-section').style.zIndex = '';
                    }
                });
            },
            // Configuration spécifique pour le mode plein écran
            fullscreen_settings: {
                resize: true,
                width: '100%',
                height: '100%',
                zIndex: 10000
            }
        });

        // NOUVEAU: Vérifier la taille du contenu
        function checkContentSize() {
            const editor = tinymce.get('contenu');
            if (!editor) return;
            
            const content = editor.getContent();
            const contentSize = new Blob([content]).size;
            const maxSize = 4000000; // 4MB par défaut (max_allowed_packet)
            
            const warningDiv = document.getElementById('base64Warning');
            const sizeInfo = document.getElementById('currentSizeInfo');
            
            if (contentSize > maxSize * 0.5) { // Avertir à 50% de la taille max
                warningDiv.style.display = 'block';
                sizeInfo.innerHTML = `Taille actuelle: ${formatBytes(contentSize)} / Limite recommandée: ${formatBytes(maxSize)}`;
                
                if (contentSize > maxSize * 0.8) {
                    warningDiv.style.backgroundColor = '#f8d7da';
                    warningDiv.style.borderColor = '#f5c6cb';
                    warningDiv.style.color = '#721c24';
                } else if (contentSize > maxSize * 0.5) {
                    warningDiv.style.backgroundColor = '#fff3cd';
                    warningDiv.style.borderColor = '#ffeaa7';
                    warningDiv.style.color = '#856404';
                }
            } else {
                warningDiv.style.display = 'none';
            }
        }

        // NOUVEAU: Formater les octets
        function formatBytes(bytes, decimals = 2) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const dm = decimals < 0 ? 0 : decimals;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
        }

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

        // Compteur de caractères
        function updateCharCounter(inputId, counterId, maxLength) {
            const input = document.getElementById(inputId);
            const counter = document.getElementById(counterId);
            const length = input.value.length;
            
            counter.textContent = `${length}/${maxLength}`;
            
            counter.className = 'char-counter';
            if (length > maxLength * 0.9) {
                counter.className = 'char-counter warning';
            }
            if (length > maxLength) {
                counter.className = 'char-counter error';
                input.value = input.value.substring(0, maxLength);
                counter.textContent = `${maxLength}/${maxLength}`;
            }
        }

        // Gestion des onglets d'images
        function setupImageTabs() {
            const tabButtons = document.querySelectorAll('.tab-btn');
            const tabContents = document.querySelectorAll('.tab-content');
            
            tabButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const tabId = button.getAttribute('data-tab');
                    
                    // Désactiver tous les onglets
                    tabButtons.forEach(btn => btn.classList.remove('active'));
                    tabContents.forEach(content => content.classList.remove('active'));
                    
                    // Activer l'onglet cliqué
                    button.classList.add('active');
                    document.getElementById(tabId + 'Tab').classList.add('active');
                });
            });
        }

        // Prévisualisation d'image
        function previewImage(event, type) {
            const input = event.target;
            const previewId = type + 'Preview';
            const preview = document.getElementById(previewId);
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.innerHTML = `
                        <img src="${e.target.result}" alt="Prévisualisation ${type}">
                        <p class="preview-caption">Nouvelle image ${type === 'card' ? 'card' : 'slide'}</p>
                    `;
                    preview.classList.add('active');
                };
                
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Supprimer l'image actuelle
        function removeCurrentImage(type) {
            Swal.fire({
                title: 'Supprimer l\'image ' + (type === 'card' ? 'card' : 'slide'),
                text: 'Êtes-vous sûr de vouloir supprimer cette image ?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Oui, supprimer',
                cancelButtonText: 'Annuler',
                ...SwalConfig
            }).then((result) => {
                if (result.isConfirmed) {
                    const currentImageDiv = document.querySelector(`#${type}Tab .current-image`);
                    if (currentImageDiv) {
                        currentImageDiv.remove();
                    }
                    
                    const preview = document.getElementById(type + 'Preview');
                    preview.classList.remove('active');
                    preview.innerHTML = '';
                    
                    // Marquer l'image comme supprimée
                    const removeInput = document.getElementById('remove_' + type + '_image');
                    if (removeInput) {
                        removeInput.value = '1';
                    }
                    
                    // Supprimer l'input caché de l'image courante
                    const currentImageInput = document.getElementById('current_' + type + '_image');
                    if (currentImageInput) {
                        currentImageInput.remove();
                    }
                }
            });
        }

        // Gestion de la programmation d'article
        function toggleProgramming() {
            const programmingCheckbox = document.getElementById('programmer_article');
            const programmingContent = document.getElementById('programmingContent');
            const submitBtn = document.getElementById('submitBtn');
            
            if (programmingCheckbox.checked) {
                programmingContent.classList.add('active');
                // Changer le texte du bouton
                if (submitBtn.innerHTML.includes('Mettre à jour')) {
                    submitBtn.innerHTML = '<i class="fas fa-calendar-alt"></i> Programmer';
                } else {
                    submitBtn.innerHTML = '<i class="fas fa-calendar-alt"></i> Programmer l\'article';
                }
                
                // Définir une date par défaut si vide
                const dateInput = document.getElementById('date_publication_programmee');
                if (!dateInput.value) {
                    setDefaultDate();
                }
            } else {
                programmingContent.classList.remove('active');
                // Remettre le texte du bouton
                if (submitBtn.innerHTML.includes('Programmer')) {
                    if (submitBtn.innerHTML.includes('l\'article')) {
                        submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Publier l\'article';
                    } else {
                        submitBtn.innerHTML = '<i class="fas fa-save"></i> Mettre à jour';
                    }
                }
            }
        }

        // Définir la date par défaut (demain à 9h)
        function setDefaultDate() {
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            tomorrow.setHours(9, 0, 0, 0);
            document.getElementById('date_publication_programmee').value = tomorrow.toISOString().slice(0, 16);
        }

        // Publier un article programmé maintenant
        function publishNow(articleId) {
            Swal.fire({
                title: 'Publier maintenant',
                text: 'Voulez-vous publier cet article immédiatement ?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Oui, publier',
                cancelButtonText: 'Annuler',
                ...SwalConfig
            }).then((result) => {
                if (result.isConfirmed) {
                    // Créer un formulaire pour envoyer la requête
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = 'publish_now.php';
                    
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'article_id';
                    input.value = articleId;
                    
                    form.appendChild(input);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }

        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            updateCharCounter('titre', 'titreCounter', 150);
            updateCharCounter('description', 'descCounter', 300);
            toggleProgramming(); // Initialiser l'état de la programmation
            setupImageTabs(); // Initialiser les onglets d'images
            checkContentSize(); // NOUVEAU: Vérifier la taille initiale
            
            // Filtrage et recherche
            const searchInput = document.getElementById('searchInput');
            const filterCategorie = document.getElementById('filterCategorie');
            const filterStatut = document.getElementById('filterStatut');
            const tableRows = document.querySelectorAll('#articlesTable tbody tr');
            
            function filterTable() {
                const searchTerm = searchInput.value.toLowerCase();
                const categorieFilter = filterCategorie.value;
                const statutFilter = filterStatut.value;
                
                tableRows.forEach(row => {
                    const title = row.querySelector('.article-title').textContent.toLowerCase();
                    const description = row.querySelector('.article-description').textContent.toLowerCase();
                    const categorie = row.getAttribute('data-categorie') || '';
                    const statut = row.getAttribute('data-statut') || '';
                    
                    const matchesSearch = title.includes(searchTerm) || description.includes(searchTerm);
                    const matchesCategorie = !categorieFilter || categorie === categorieFilter;
                    const matchesStatut = !statutFilter || statut === statutFilter;
                    
                    if (matchesSearch && matchesCategorie && matchesStatut) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }
            
            searchInput.addEventListener('input', filterTable);
            filterCategorie.addEventListener('change', filterTable);
            filterStatut.addEventListener('change', filterTable);
            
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
        });

        // Réinitialiser le formulaire
        function resetForm() {
            window.location.href = 'admin_ecrire_article.php';
        }

        // Prévisualisation de l'article
        function previewArticle() {
            const titre = document.getElementById('titre').value;
            const description = document.getElementById('description').value;
            const contenu = tinymce.get('contenu').getContent();
            const categorieSelect = document.getElementById('categorie_id');
            const categorie = categorieSelect.options[categorieSelect.selectedIndex]?.text || '';
            const isProgrammed = document.getElementById('programmer_article').checked;
            const programmationDate = document.getElementById('date_publication_programmee').value;
            
            if (!titre || !description || !contenu || !categorie || categorieSelect.value === '') {
                Swal.fire({
                    title: 'Champs manquants',
                    text: 'Veuillez remplir tous les champs obligatoires avant de prévisualiser.',
                    icon: 'warning',
                    confirmButtonText: 'OK',
                    background: '#f5f7fa',
                    color: '#333',
                    ...SwalConfig
                });
                return;
            }
            
            let programmationInfo = '';
            if (isProgrammed && programmationDate) {
                const date = new Date(programmationDate);
                programmationInfo = `
                    <div style="background-color: rgba(13, 110, 253, 0.1); padding: 10px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #0d6efd;">
                        <i class="fas fa-clock" style="color: #0d6efd;"></i>
                        <strong>Article programmé pour le :</strong> 
                        ${date.toLocaleDateString('fr-FR')} à ${date.toLocaleTimeString('fr-FR', {hour: '2-digit', minute:'2-digit'})}
                    </div>
                `;
            }
            
            Swal.fire({
                title: 'Prévisualisation',
                html: `
                    <div style="text-align: left; max-height: 500px; overflow-y: auto; padding: 10px;">
                        ${programmationInfo}
                        <h2 style="color: var(--primary-color); margin-bottom: 10px;">${titre}</h2>
                        <p style="color: #666; font-style: italic; margin-bottom: 20px;">${description}</p>
                        <div style="margin-bottom: 10px;">
                            <span style="background-color: var(--primary-transparent); color: var(--primary-color); 
                                padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600;">
                                ${categorie}
                            </span>
                        </div>
                        <hr style="margin: 20px 0; border-color: #eee;">
                        <div style="font-family: Arial, sans-serif;">${contenu}</div>
                    </div>
                `,
                width: 800,
                showCancelButton: true,
                confirmButtonText: isProgrammed ? 'Programmer' : 'Publier',
                cancelButtonText: 'Continuer l\'édition',
                background: '#f5f7fa',
                color: '#333',
                ...SwalConfig
            }).then((result) => {
                if (result.isConfirmed) {
                    // NOUVEAU: Vérifier la taille avant de soumettre
                    checkContentSize();
                    
                    // Attendre un peu pour que l'utilisateur voie l'avertissement si nécessaire
                    setTimeout(() => {
                        document.getElementById('submitBtn').click();
                    }, 500);
                }
            });
        }

        // Confirmation de suppression
        function confirmDelete(id) {
            Swal.fire({
                title: 'Confirmer la suppression',
                text: 'Êtes-vous sûr de vouloir supprimer cet article ? Cette action est irréversible.',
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
                    window.location.href = `admin_ecrire_article.php?action=delete&id=${id}`;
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

        // Validation du formulaire
        document.getElementById('articleForm').addEventListener('submit', function(e) {
            const titre = document.getElementById('titre').value.trim();
            const description = document.getElementById('description').value.trim();
            const contenu = tinymce.get('contenu').getContent().trim();
            const categorieId = document.getElementById('categorie_id').value;
            const isProgrammed = document.getElementById('programmer_article').checked;
            const programmationDate = document.getElementById('date_publication_programmee').value;
            
            let errors = [];
            
            if (!titre) errors.push('Le titre est obligatoire');
            if (!description) errors.push('La description est obligatoire');
            if (!contenu || contenu === '<p><br data-mce-bogus="1"></p>') errors.push('Le contenu est obligatoire');
            if (!categorieId) errors.push('La catégorie est obligatoire');
            
            if (isProgrammed && !programmationDate) {
                errors.push('La date de publication programmée est obligatoire');
            }
            
            if (isProgrammed && programmationDate) {
                const now = new Date();
                const selectedDate = new Date(programmationDate);
                if (selectedDate <= now) {
                    errors.push('La date de programmation doit être dans le futur');
                }
            }
            
            // NOUVEAU: Vérifier la taille du contenu
            const contentSize = new Blob([contenu]).size;
            const maxSize = 4000000; // 4MB
            
            if (contentSize > maxSize) {
                errors.push(`Le contenu est trop volumineux (${formatBytes(contentSize)}). Maximum autorisé: ${formatBytes(maxSize)}`);
                errors.push('Veuillez réduire la taille des images dans le contenu.');
            }
            
            if (errors.length > 0) {
                e.preventDefault();
                
                document.querySelectorAll('.form-group').forEach(group => {
                    group.classList.remove('error');
                });
                
                errors.forEach(error => {
                    let fieldGroup = null;
                    if (error.includes('titre')) fieldGroup = document.getElementById('titre').closest('.form-group');
                    else if (error.includes('description')) fieldGroup = document.getElementById('description').closest('.form-group');
                    else if (error.includes('contenu')) fieldGroup = document.getElementById('contenu').closest('.form-group');
                    else if (error.includes('catégorie')) fieldGroup = document.getElementById('categorie_id').closest('.form-group');
                    else if (error.includes('date de publication') || error.includes('programmation')) {
                        fieldGroup = document.getElementById('date_publication_programmee').closest('.form-group');
                    }
                    
                    if (fieldGroup) {
                        fieldGroup.classList.add('error');
                    }
                });
                
                Swal.fire({
                    title: 'Erreur de validation',
                    html: '<div style="text-align: left;">' + errors.map(error => `<p>• ${error}</p>`).join('') + '</div>',
                    icon: 'error',
                    confirmButtonText: 'Corriger',
                    background: '#f5f7fa',
                    color: '#333',
                    ...SwalConfig
                }).then(() => {
                    const firstError = document.querySelector('.form-group.error');
                    if (firstError) {
                        firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                });
            } else {
                const submitBtn = document.getElementById('submitBtn');
                const originalText = submitBtn.innerHTML;
                const isProgrammed = document.getElementById('programmer_article').checked;
                
                if (isProgrammed) {
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Programmation...';
                } else {
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';
                }
                submitBtn.disabled = true;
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
            
            // Ajuster la hauteur de TinyMCE
            const editor = tinymce.get('contenu');
            if (editor) {
                if (window.innerWidth <= 480) {
                    editor.theme.resizeTo(300);
                }
            }
        });

        // Initialiser l'adaptation au chargement
        window.dispatchEvent(new Event('resize'));
    </script>
</body>
</html>
