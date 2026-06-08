<?php
// functions-stagiaires.php

/**
 * Récupère tous les stagiaires actifs
 */
function getAllStagiaires($filters = []) {
    try {
        $pdo = getPDO();
        
        $sql = "SELECT * FROM stagiaires WHERE is_active = 1";
        $params = [];
        
        // Filtres
        if (!empty($filters['statut'])) {
            $sql .= " AND statut = ?";
            $params[] = $filters['statut'];
        }
        
        if (!empty($filters['ecole'])) {
            $sql .= " AND ecole LIKE ?";
            $params[] = '%' . $filters['ecole'] . '%';
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (nom LIKE ? OR prenom LIKE ? OR ecole LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        $sql .= " ORDER BY date_debut DESC, nom ASC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Erreur getAllStagiaires: " . $e->getMessage());
        return [];
    }
}

/**
 * Récupère un stagiaire par son ID
 */
function getStagiaireById($id) {
    try {
        $pdo = getPDO();
        $stmt = $pdo->prepare("SELECT * FROM stagiaires WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Erreur getStagiaireById: " . $e->getMessage());
        return null;
    }
}

/**
 * Ajoute un nouveau stagiaire
 */
function addStagiaire($data) {
    try {
        $pdo = getPDO();
        
        $sql = "INSERT INTO stagiaires (nom, prenom, photo, ecole, statut, date_debut, date_fin, performance, specialite, description) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $success = $stmt->execute([
            $data['nom'],
            $data['prenom'],
            $data['photo'] ?? 'assets/images/Stagiaire/default.jpg',
            $data['ecole'],
            $data['statut'] ?? 'en_cours',
            $data['date_debut'],
            $data['date_fin'] ?? null,
            $data['performance'] ?? 0.0,
            $data['specialite'] ?? '',
            $data['description'] ?? ''
        ]);
        
        return $success ? $pdo->lastInsertId() : false;
    } catch (Exception $e) {
        error_log("Erreur addStagiaire: " . $e->getMessage());
        return false;
    }
}

/**
 * Met à jour un stagiaire
 */
function updateStagiaire($id, $data) {
    try {
        $pdo = getPDO();
        
        $fields = [];
        $params = [];
        
        foreach ($data as $key => $value) {
            $fields[] = "$key = ?";
            $params[] = $value;
        }
        
        $params[] = $id;
        $sql = "UPDATE stagiaires SET " . implode(', ', $fields) . " WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    } catch (Exception $e) {
        error_log("Erreur updateStagiaire: " . $e->getMessage());
        return false;
    }
}

/**
 * Supprime un stagiaire (soft delete)
 */
function deleteStagiaire($id) {
    try {
        $pdo = getPDO();
        $stmt = $pdo->prepare("UPDATE stagiaires SET is_active = 0 WHERE id = ?");
        return $stmt->execute([$id]);
    } catch (Exception $e) {
        error_log("Erreur deleteStagiaire: " . $e->getMessage());
        return false;
    }
}

/**
 * Récupère les statistiques des stagiaires
 */
function getStatsStagiaires() {
    try {
        $pdo = getPDO();
        
        $stats = [
            'total' => 0,
            'en_cours' => 0,
            'termines' => 0,
            'ecoles' => [],
            'par_mois' => []
        ];
        
        // Total stagiaires
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM stagiaires WHERE is_active = 1");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['total'] = $result['total'];
        
        // Par statut
        $stmt = $pdo->query("SELECT statut, COUNT(*) as count FROM stagiaires WHERE is_active = 1 GROUP BY statut");
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($results as $row) {
            if ($row['statut'] == 'en_cours') {
                $stats['en_cours'] = $row['count'];
            } elseif ($row['statut'] == 'termine') {
                $stats['termines'] = $row['count'];
            }
        }
        
        // Écoles distinctes
        $stmt = $pdo->query("SELECT ecole, COUNT(*) as count FROM stagiaires WHERE is_active = 1 GROUP BY ecole ORDER BY count DESC");
        $stats['ecoles'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Par mois
        $stmt = $pdo->query("
            SELECT DATE_FORMAT(date_debut, '%Y-%m') as mois, COUNT(*) as count 
            FROM stagiaires 
            WHERE is_active = 1 
            GROUP BY mois 
            ORDER BY mois DESC 
            LIMIT 12
        ");
        $stats['par_mois'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $stats;
    } catch (Exception $e) {
        error_log("Erreur getStatsStagiaires: " . $e->getMessage());
        return [];
    }
}

/**
 * Génère les étoiles pour l'affichage de performance
 */
function generateStars($rating) {
    $fullStars = floor($rating);
    $halfStar = ($rating - $fullStars) >= 0.5;
    $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);
    
    $html = '';
    
    // Étoiles pleines
    for ($i = 0; $i < $fullStars; $i++) {
        $html .= '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" color="#fffc3d" class="bi bi-star-fill" viewBox="0 0 16 16">
                    <path d="M3.612 15.443c-.386.198-.824-.149-.746-.592l.83-4.73L.173 6.765c-.329-.314-.158-.888.283-.95l4.898-.696L7.538.792c.197-.39.73-.39.927 0l2.184 4.327 4.898.696c.441.062.612.636.282.95l-3.522 3.356.83 4.73c.078.443-.36.79-.746.592L8 13.187l-4.389 2.256z"/>
                  </svg>';
    }
    
    // Demi-étoile
    if ($halfStar) {
        $html .= '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" color="#fffc3d" class="bi bi-star-half" viewBox="0 0 16 16">
                    <path d="M5.354 5.119 7.538.792A.52.52 0 0 1 8 .5c.183 0 .366.097.465.292l2.184 4.327 4.898.696A.54.54 0 0 1 16 6.32a.55.55 0 0 1-.17.445l-3.523 3.356.83 4.73c.078.443-.36.79-.746.592L8 13.187l-4.389 2.256a.5.5 0 0 1-.146.05c-.342.06-.668-.254-.6-.642l.83-4.73L.173 6.765a.55.55 0 0 1-.172-.403.6.6 0 0 1 .085-.302.51.51 0 0 1 .37-.245zM8 12.027a.5.5 0 0 1 .232.056l3.686 1.894-.694-3.957a.56.56 0 0 1 .162-.505l2.907-2.77-4.052-.576a.53.53 0 0 1-.393-.288L8.001 2.223 8 2.226z"/>
                  </svg>';
    }
    
    // Étoiles vides
    for ($i = 0; $i < $emptyStars; $i++) {
        $html .= '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" color="#fffc3d" class="bi bi-star" viewBox="0 0 16 16">
                    <path d="M2.866 14.85c-.078.444.36.791.746.593l4.39-2.256 4.389 2.256c.386.198.824-.149.746-.592l-.83-4.73 3.522-3.356c.33-.314.16-.888-.282-.95l-4.898-.696L8.465.792a.513.513 0 0 0-.927 0L5.354 5.12l-4.898.696c-.441.062-.612.636-.283.95l3.523 3.356-.83 4.73zm4.905-2.767-3.686 1.894.694-3.957a.56.56 0 0 0-.163-.505L1.71 6.745l4.052-.576a.53.53 0 0 0 .393-.288L8 2.223l1.847 3.658a.53.53 0 0 0 .393.288l4.052.575-2.906 2.77a.56.56 0 0 0-.163.506l.694 3.957-3.686-1.894a.5.5 0 0 0-.461 0z"/>
                  </svg>';
    }
    
    return $html;
}

/**
 * Formate la date pour l'affichage
 */
function formatStagiaireDate($date, $format = 'd-m-Y') {
    if (empty($date) || $date == '0000-00-00') {
        return '';
    }
    try {
        $dateTime = new DateTime($date);
        return $dateTime->format($format);
    } catch (Exception $e) {
        return $date;
    }
}

/**
 * Upload une photo de stagiaire
 */
function uploadStagiairePhoto($file) {
    $uploadDir = 'assets/images/Stagiaire/';
    
    // Créer le dossier s'il n'existe pas
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Validation
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize = 2 * 1024 * 1024; // 2MB
    
    if (!in_array($file['type'], $allowedTypes)) {
        throw new Exception("Type de fichier non autorisé. Seuls JPEG, PNG, GIF et WebP sont acceptés.");
    }
    
    if ($file['size'] > $maxSize) {
        throw new Exception("La taille du fichier ne doit pas dépasser 2MB.");
    }
    
    // Générer un nom unique
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'stagiaire_' . time() . '_' . uniqid() . '.' . $extension;
    $destination = $uploadDir . $filename;
    
    // Déplacer le fichier
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return $destination;
    } else {
        throw new Exception("Erreur lors de l'upload du fichier.");
    }
}

/**
 * Récupère les informations de stage (documents requis)
 */
function getStageRequirements() {
    return [
        [
            'icon' => '📝',
            'text' => 'D\'une demande écrite ou saisie adressée au Directeur Général'
        ],
        [
            'icon' => '🆔',
            'text' => 'D\'une photocopie de votre CNI (Carte Nationale d\'Identité)'
        ],
        [
            'icon' => '🎓',
            'text' => 'D\'un certificat de scolarité pour les stages académiques'
        ],
        [
            'icon' => '✉️',
            'text' => 'D\'une lettre de recommandation ou de motivation'
        ],
        [
            'icon' => '📄',
            'text' => 'Et enfin d\'un CV (Curriculum Vitae)'
        ]
    ];
}

/**
 * Vérifie si l'utilisateur est admin
 */
function isAdmin() {
    session_start();
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}
?>