<?php
// insert-stagiaires.php
require_once 'functions.php';
require_once 'functions-stagiaires.php';

// Données des stagiaires à insérer
$stagiairesData = [
    [
        'nom' => 'Lowe Yakoua Mael Dylan',
        'prenom' => 'Lowe',
        'photo' => 'assets/images/Stagiaire/1.jpg',
        'ecole' => 'ISTAG (Institut de Technologies Appliquées et de Gestion)',
        'statut' => 'termine',
        'date_debut' => '2024-06-12',
        'date_fin' => '2024-09-12',
        'performance' => 4.0,
        'specialite' => 'Développement Web',
        'description' => 'Stage académique de 3 mois'
    ],
    [
        'nom' => 'Alain',
        'prenom' => 'Alain',
        'photo' => 'assets/images/Stagiaire/2.jpg',
        'ecole' => 'ISTAG (Institut de Technologies Appliquées et de Gestion)',
        'statut' => 'termine',
        'date_debut' => '2024-07-28',
        'date_fin' => '2024-09-28',
        'performance' => 2.5,
        'specialite' => 'Informatique Générale',
        'description' => 'Stage académique de 2 mois'
    ],
    [
        'nom' => 'Kongne Ndetseh Menguienji Bridneydelle',
        'prenom' => 'Bridneydelle',
        'photo' => 'assets/images/Stagiaire/3.jpg',
        'ecole' => 'College of Technology / University of BUEA',
        'statut' => 'termine',
        'date_debut' => '2024-07-22',
        'date_fin' => '2024-09-22',
        'performance' => 3.5,
        'specialite' => 'Informatique',
        'description' => 'Stage international'
    ],
    [
        'nom' => 'Onana Bossiomo Frederic Renel Magloire',
        'prenom' => 'Frederic',
        'photo' => 'assets/images/Stagiaire/4.jpg',
        'ecole' => 'ISH (Institut Supérieure Hintel)',
        'statut' => 'termine',
        'date_debut' => '2023-07-01',
        'date_fin' => '2023-09-01',
        'performance' => 3.5,
        'specialite' => 'Réseaux et Télécoms',
        'description' => 'Stage professionnel'
    ],
    [
        'nom' => 'Sagang Tidjon Prestone',
        'prenom' => 'Prestone',
        'photo' => 'assets/images/Stagiaire/5.jpg',
        'ecole' => 'IUSTY (Institut Universitaire des Sciences et des Techniques de Yaoundé)',
        'statut' => 'termine',
        'date_debut' => '2024-07-17',
        'date_fin' => '2024-10-17',
        'performance' => 4.5,
        'specialite' => 'Génie Logiciel',
        'description' => 'Stage de perfectionnement'
    ],
    [
        'nom' => 'Digol Josias',
        'prenom' => 'Josias',
        'photo' => 'assets/images/Stagiaire/6.jpg',
        'ecole' => 'IUSTY (Institut Universitaire des Sciences et des Techniques de Yaoundé)',
        'statut' => 'termine',
        'date_debut' => '2024-07-15',
        'date_fin' => '2024-09-15',
        'performance' => 5.0,
        'specialite' => 'Développement Mobile',
        'description' => 'Excellent stagiaire'
    ],
    [
        'nom' => 'Ibrahim Yaya',
        'prenom' => 'Yaya',
        'photo' => 'assets/images/Stagiaire/7.jpg',
        'ecole' => 'ISH (Institut Supérieure Hintel)',
        'statut' => 'termine',
        'date_debut' => '2023-07-01',
        'date_fin' => '2023-09-01',
        'performance' => 3.5,
        'specialite' => 'Administration Système',
        'description' => 'Stage académique'
    ],
    [
        'nom' => 'Foffe lili fideline',
        'prenom' => 'Fideline',
        'photo' => 'assets/images/Stagiaire/8.jpg',
        'ecole' => 'College of Technology / University of BUEA',
        'statut' => 'termine',
        'date_debut' => '2024-07-22',
        'date_fin' => '2024-09-22',
        'performance' => 3.5,
        'specialite' => 'Design Graphique',
        'description' => 'Stage en design'
    ],
    [
        'nom' => 'Kenmoe Tekou Ange Forlane',
        'prenom' => 'Forlane',
        'photo' => 'assets/images/Stagiaire/9.jpg',
        'ecole' => 'IUSTY (Institut Universitaire des Sciences et des Techniques de Yaoundé)',
        'statut' => 'termine',
        'date_debut' => '2024-07-15',
        'date_fin' => '2024-09-15',
        'performance' => 3.5,
        'specialite' => 'Marketing Digital',
        'description' => 'Stage en marketing'
    ],
    [
        'nom' => 'Bassa Bologo Laeticia',
        'prenom' => 'Laeticia',
        'photo' => 'assets/images/Stagiaire/10.jpg',
        'ecole' => 'Institut Supérieure Azimut',
        'statut' => 'termine',
        'date_debut' => '2024-07-15',
        'date_fin' => '2024-09-15',
        'performance' => 3.5,
        'specialite' => 'Communication Digitale',
        'description' => 'Stage en communication'
    ]
];

try {
    $pdo = getPDO();
    $inserted = 0;
    $updated = 0;
    $errors = [];
    
    echo "<h1>Insertion des stagiaires</h1>";
    echo "<div style='font-family: monospace; padding: 20px;'>";
    
    foreach ($stagiairesData as $index => $data) {
        // Vérifier si le stagiaire existe déjà (par nom et prénom)
        $stmt = $pdo->prepare("SELECT id FROM stagiaires WHERE nom = ? AND prenom = ?");
        $stmt->execute([$data['nom'], $data['prenom']]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing) {
            // Mettre à jour le stagiaire existant
            $id = $existing['id'];
            $fields = [];
            $params = [];
            
            foreach ($data as $key => $value) {
                $fields[] = "$key = ?";
                $params[] = $value;
            }
            $params[] = $id;
            
            $sql = "UPDATE stagiaires SET " . implode(', ', $fields) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            
            if ($stmt->execute($params)) {
                echo "<div style='color: blue; margin: 5px 0;'>";
                echo "✓ Mise à jour: {$data['prenom']} {$data['nom']} (ID: $id)";
                echo "</div>";
                $updated++;
            } else {
                echo "<div style='color: red; margin: 5px 0;'>";
                echo "✗ Erreur mise à jour: {$data['prenom']} {$data['nom']}";
                echo "</div>";
                $errors[] = "Erreur pour {$data['prenom']} {$data['nom']}";
            }
        } else {
            // Insérer un nouveau stagiaire
            $sql = "INSERT INTO stagiaires (nom, prenom, photo, ecole, statut, date_debut, date_fin, performance, specialite, description) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $pdo->prepare($sql);
            $success = $stmt->execute([
                $data['nom'],
                $data['prenom'],
                $data['photo'],
                $data['ecole'],
                $data['statut'],
                $data['date_debut'],
                $data['date_fin'],
                $data['performance'],
                $data['specialite'],
                $data['description']
            ]);
            
            if ($success) {
                $id = $pdo->lastInsertId();
                echo "<div style='color: green; margin: 5px 0;'>";
                echo "✓ Insertion: {$data['prenom']} {$data['nom']} (ID: $id)";
                echo "</div>";
                $inserted++;
            } else {
                echo "<div style='color: red; margin: 5px 0;'>";
                echo "✗ Erreur insertion: {$data['prenom']} {$data['nom']}";
                echo "</div>";
                $errors[] = "Erreur pour {$data['prenom']} {$data['nom']}";
            }
        }
    }
    
    echo "<hr>";
    echo "<h3>Résumé</h3>";
    echo "<div style='margin: 10px 0;'>";
    echo "Nouveaux stagiaires insérés: <strong>$inserted</strong><br>";
    echo "Stagiaires mis à jour: <strong>$updated</strong><br>";
    echo "Total traité: <strong>" . ($inserted + $updated) . "</strong><br>";
    echo "Erreurs: <strong>" . count($errors) . "</strong>";
    echo "</div>";
    
    if (!empty($errors)) {
        echo "<h4>Erreurs détaillées:</h4>";
        echo "<ul>";
        foreach ($errors as $error) {
            echo "<li>$error</li>";
        }
        echo "</ul>";
    }
    
    // Afficher le nombre total de stagiaires
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM stagiaires");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<div style='margin-top: 20px; padding: 10px; background: #f0f0f0;'>";
    echo "Total stagiaires dans la base: <strong>{$result['total']}</strong>";
    echo "</div>";
    
    echo "</div>";
    
} catch (PDOException $e) {
    die("<div style='color: red; padding: 20px;'>Erreur de connexion à la base de données: " . $e->getMessage() . "</div>");
}
?>