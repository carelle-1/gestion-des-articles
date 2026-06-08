<?php
// insert-stage-sections.php
require_once 'functions.php';

try {
    $pdo = getPDO();
    
    $sections = [
        // Métadonnées
        ['stage', 'meta_title', 'Stages Académiques et Professionnels | Ghostroar Digital', 'text'],
        ['stage', 'meta_description', 'Rejoignez Ghostroar Digital pour une expérience de stage enrichissante. Développez vos compétences avec des projets concrets et des mentors expérimentés.', 'text'],
        ['stage', 'meta_dc_title', 'Stages | Ghostroar Digital', 'text'],
        
        // Bannière
        ['stage', 'banner_title', 'Nous Offrons <span class="text-success">Des Stages Académiques Et Professionnels</span>', 'html'],
        ['stage', 'banner_description', 'Rejoignez Ghostroar Digital pour une expérience de stage enrichissante dans le domaine du digital. Développez vos compétences avec des projets concrets et des mentors expérimentés.', 'text'],
        ['stage', 'banner_button_1', 'Postuler maintenant', 'text'],
        ['stage', 'banner_button_2', 'Voir nos stagiaires', 'text'],
        ['stage', 'banner_image', 'assets/images/stage-illustration.png', 'image'],
        
        // Procédure
        ['stage', 'procedure_title', 'Comment postuler ?', 'text'],
        ['stage', 'procedure_description', 'Pour postuler à un stage chez Ghostroar Digital, votre dossier doit comprendre :', 'text'],
        ['stage', 'documents_title', '📋 Documents requis', 'text'],
        
        // Modes de dépôt
        ['stage', 'modes_title', '📬 Modes de dépôt', 'text'],
        ['stage', 'online_title', 'En ligne', 'text'],
        ['stage', 'online_description', 'Envoyez votre dossier complet par email à :', 'text'],
        ['stage', 'email', 'stage@ghostroar.com', 'text'],
        ['stage', 'presentiel_title', 'En présentiel', 'text'],
        ['stage', 'presentiel_description', 'Déposez votre dossier à notre siège :', 'text'],
        ['stage', 'address', 'Yaoundé, Cameroon', 'text'],
        ['stage', 'hours', 'Lundi - Vendredi, 8h - 17h', 'text'],
        
        // Statistiques
        ['stage', 'stats_title', 'Nos stagiaires en chiffres', 'text'],
        
        // Contact
        ['stage', 'contact_title', 'Prêt à rejoindre notre équipe ?', 'text'],
        ['stage', 'contact_description', 'Envoyez votre candidature dès maintenant et commencez votre parcours chez Ghostroar Digital.', 'text'],
        
        // Exigences
        ['stage', 'requirement_1', 'D\'une demande écrite ou saisie adressée au Directeur Général', 'text'],
        ['stage', 'requirement_2', 'D\'une photocopie de votre CNI (Carte Nationale d\'Identité)', 'text'],
        ['stage', 'requirement_3', 'D\'un certificat de scolarité pour les stages académiques', 'text'],
        ['stage', 'requirement_4', 'D\'une lettre de recommandation ou de motivation', 'text'],
        ['stage', 'requirement_5', 'Et enfin d\'un CV (Curriculum Vitae)', 'text'],
        
        // Configuration
        ['stage', 'show_stats', '1', 'text'],
        ['stage', 'show_filters', '1', 'text'],
        ['stage', 'items_per_page', '9', 'text'],



        // Pour la page stage
        ['stage', 'meta_title', 'Stages Académiques et Professionnels | Ghostroar Digital', 'text'],
        ['stage', 'meta_description', 'Rejoignez Ghostroar Digital pour une expérience de stage enrichissante dans le domaine du digital. Développez vos compétences avec des projets concrets.', 'text'],
        ['stage', 'meta_dc_title', 'Stages | Ghostroar Digital', 'text'],
        ['stage', 'banner_title', 'Développement D\'Applications', 'text'],
        ['stage', 'banner_image', 'assets/images/stage-illustration.png', 'image'],
        ['stage', 'procedure_title', 'Comment postuler ?', 'text'],
        ['stage', 'procedure_description', 'Obtenez un stage au sein de Ghostroar Digital en postulant : soit en ligne, soit en présentiel.', 'text'],
        ['stage', 'documents_title', '📋 Documents requis', 'text'],
        ['stage', 'requirement_1', 'D\'une demande écrite ou saisie adressée au Directeur Général', 'text'],
        ['stage', 'requirement_2', 'D\'une photocopie de votre CNI (Carte Nationale d\'Identité)', 'text'],
        ['stage', 'requirement_3', 'D\'un certificat de scolarité pour les stages académiques', 'text'],
        ['stage', 'requirement_4', 'D\'une lettre de recommandation ou de motivation', 'text'],
        ['stage', 'requirement_5', 'Et enfin d\'un CV (Curriculum Vitae)', 'text'],
        ['stage', 'show_stats', '1', 'text'],
        ['stage', 'show_filters', '1', 'text'],
        ['stage', 'items_per_page', '9', 'text'],
    ];
    
    $inserted = 0;
    $updated = 0;
    $errors = [];
    
    echo "<h2>Insertion des sections pour la page 'stage'</h2>";
    
    foreach ($sections as $section) {
        list($page_type, $section_key, $content, $section_type) = $section;
        
        // Vérifier si la section existe déjà
        $stmt = $pdo->prepare("SELECT id FROM page_sections WHERE page_type = ? AND section_key = ?");
        $stmt->execute([$page_type, $section_key]);
        
        if ($stmt->fetch()) {
            // Mettre à jour
            $stmt = $pdo->prepare("UPDATE page_sections SET content = ?, section_type = ?, updated_at = NOW() WHERE page_type = ? AND section_key = ?");
            if ($stmt->execute([$content, $section_type, $page_type, $section_key])) {
                echo "<div style='color: blue;'>✓ Mise à jour: $section_key</div>";
                $updated++;
            } else {
                echo "<div style='color: red;'>✗ Erreur mise à jour: $section_key</div>";
                $errors[] = $section_key;
            }
        } else {
            // Insérer
            $stmt = $pdo->prepare("INSERT INTO page_sections (page_type, section_key, content, section_type) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$page_type, $section_key, $content, $section_type])) {
                echo "<div style='color: green;'>✓ Insertion: $section_key</div>";
                $inserted++;
            } else {
                echo "<div style='color: red;'>✗ Erreur insertion: $section_key</div>";
                $errors[] = $section_key;
            }
        }
    }
    
    echo "<hr>";
    echo "<h3>Résumé</h3>";
    echo "<p>Sections insérées: <strong>$inserted</strong></p>";
    echo "<p>Sections mises à jour: <strong>$updated</strong></p>";
    echo "<p>Total sections: <strong>" . ($inserted + $updated) . "</strong></p>";
    
    // Vérifier le nombre total de sections pour "stage"
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM page_sections WHERE page_type = 'stage'");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Sections totales pour 'stage': <strong>{$result['total']}</strong></p>";
    
} catch (PDOException $e) {
    die("Erreur: " . $e->getMessage());
}
?>