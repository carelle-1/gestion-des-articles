<?php
// update_sections.php - Script pour mettre à jour les sections
require_once 'functions.php';

echo "<h1>Mise à jour des sections agency</h1>";

// Sections à insérer/mettre à jour
$sections_to_update = [
    // Sections texte
    'banner_title' => [
        'type' => 'html',
        'content' => 'Community<br><span style="color:#0ea603; font-weight: bold;">Management</span>'
    ],
    'banner_description' => [
        'type' => 'text',
        'content' => 'Entretenez votre visibilité, votre réputation, votre image et votre croissance en ligne'
    ],
    'banner_button' => [
        'type' => 'text',
        'content' => 'Nos Offres'
    ],
    'services_main_title' => [
        'type' => 'text',
        'content' => 'Notre équipe élabore, anime et modère'
    ],
    'services_subtitle' => [
        'type' => 'text',
        'content' => 'pour vous les réseaux sociaux de votre marque, votre entreprise ou votre personnalité ...'
    ],
    'services_description' => [
        'type' => 'text',
        'content' => '... pour accroître votre visibilité, votre notoriété, ou reorienter votre image et votre réputation.'
    ],
    'service1_title' => [
        'type' => 'text',
        'content' => 'Community Management'
    ],
    'service1_description' => [
        'type' => 'html',
        'content' => 'Constitution d\'une communauté<br>Publications engageantes<br>Modération des commentaires'
    ],
    'service2_title' => [
        'type' => 'text',
        'content' => 'Webmarketing'
    ],
    'service2_description' => [
        'type' => 'html',
        'content' => 'Nous boostons votre visibilité grâce au référencement naturel et payant'
    ],
    'service3_title' => [
        'type' => 'text',
        'content' => 'Publicités online'
    ],
    'service3_description' => [
        'type' => 'html',
        'content' => 'Création de campagnes publicitaires sur Facebook, Instagram, Google'
    ],
    'service4_title' => [
        'type' => 'text',
        'content' => 'Rapport de Performance'
    ],
    'service4_description' => [
        'type' => 'html',
        'content' => 'Reporting chiffré des actions<br>Explication détaillée des graphiques'
    ],
    'evisibilite_section' => [
        'type' => 'text',
        'content' => 'E-Visibilité'
    ],
    'evisibilite_title' => [
        'type' => 'html',
        'content' => 'Entretenez votre visibilité, <br>et votre croissance en ligne'
    ],
    'evisibilite_description' => [
        'type' => 'text',
        'content' => 'Nous créons des campagnes de relations publiques qui font jaser.'
    ],
    'content_title' => [
        'type' => 'text',
        'content' => 'Création de Contenu'
    ],
    'content_description' => [
        'type' => 'text',
        'content' => 'Création des articles et de contenu rédactionnel destiné aux réseaux sociaux'
    ],
    'pub_title' => [
        'type' => 'text',
        'content' => 'Publicité'
    ],
    'pub_description' => [
        'type' => 'text',
        'content' => 'Développement et mise en place de stratégies de médias sociaux'
    ],
    'graph_title' => [
        'type' => 'text',
        'content' => 'Graphisme'
    ],
    'graph_description' => [
        'type' => 'text',
        'content' => 'Création de visuels destinés aux médias et médias sociaux'
    ],
    'ref_title' => [
        'type' => 'text',
        'content' => 'Référencement'
    ],
    'ref_description' => [
        'type' => 'text',
        'content' => 'Apparaissez sur Google, Bing et d\'autres moteurs'
    ],
    'contact_button' => [
        'type' => 'text',
        'content' => 'Contactez-nous'
    ],
    'ereputation_section' => [
        'type' => 'text',
        'content' => 'E-Reputation'
    ],
    'ereputation_title' => [
        'type' => 'text',
        'content' => 'Réorienter ce que l\'on sait de vous'
    ],
    'ereputation_description' => [
        'type' => 'text',
        'content' => 'L\'e-réputation se compose des informations en ligne qui concernent un individu ou une marque.'
    ],
    'ereputation_pers_title' => [
        'type' => 'text',
        'content' => 'E-Reputation Personnel'
    ],
    'ereputation_pers_description' => [
        'type' => 'text',
        'content' => 'Réorienter les informations et les tendances publiques'
    ],
    'ereputation_prod_title' => [
        'type' => 'text',
        'content' => 'E-Reputation de Produit'
    ],
    'ereputation_prod_description' => [
        'type' => 'text',
        'content' => 'Réorienter la tendance d\'un produit'
    ],
    'warning_message' => [
        'type' => 'text',
        'content' => 'ATTENTION: Ce service est soumis à une règlementation très stricte'
    ],
    'contact_button_2' => [
        'type' => 'text',
        'content' => 'Contactez-nous'
    ],
    'devis_button' => [
        'type' => 'text',
        'content' => 'Demandez un Devis'
    ],
    'meta_title' => [
        'type' => 'text',
        'content' => 'Nos services | Community Management'
    ],
    'meta_description' => [
        'type' => 'text',
        'content' => 'Ghostroar Digital vous permet de croître votre audience et vos leads'
    ],
    'meta_dc_title' => [
        'type' => 'text',
        'content' => 'Service de Community Management'
    ],
    
    // Images
    'banner_main_image' => [
        'type' => 'image',
        'content' => 'assets/images/banner/banner22.png'
    ],
    'banner_left_image' => [
        'type' => 'image',
        'content' => 'assets/images/banner/rs.png'
    ],
    'banner_right_image' => [
        'type' => 'image',
        'content' => 'assets/images/banner/google.png'
    ],
    'banner_top_image' => [
        'type' => 'image',
        'content' => 'assets/images/banner/web.png'
    ],
    'service1_icon' => [
        'type' => 'image',
        'content' => 'assets/images/service/icon/14.png'
    ],
    'service2_icon' => [
        'type' => 'image',
        'content' => 'assets/images/service/icon/15.png'
    ],
    'service3_icon' => [
        'type' => 'image',
        'content' => 'assets/images/service/icon/16.png'
    ],
    'service4_icon' => [
        'type' => 'image',
        'content' => 'assets/images/service/icon/17.png'
    ],
    'service_ad_image' => [
        'type' => 'image',
        'content' => 'assets/images/service/ad.png'
    ],
    'service_star_image' => [
        'type' => 'image',
        'content' => 'assets/images/service/star.png'
    ],
    'service_like_image' => [
        'type' => 'image',
        'content' => 'assets/images/service/like.png'
    ],
    'service_love_image' => [
        'type' => 'image',
        'content' => 'assets/images/service/love.png'
    ],
    'google_image' => [
        'type' => 'image',
        'content' => 'assets/images/service/google2.jpg'
    ],
    'com_image' => [
        'type' => 'image',
        'content' => 'assets/images/service/com.jpg'
    ],
    'slider_image' => [
        'type' => 'image',
        'content' => 'assets/images/service/slider-1.png'
    ],
    'say_gif' => [
        'type' => 'image',
        'content' => 'assets/images/service/say.gif'
    ],
    'content_icon' => [
        'type' => 'image',
        'content' => 'assets/images/service/icon/14.png'
    ],
    'pub_icon' => [
        'type' => 'image',
        'content' => 'assets/images/service/icon/16a.png'
    ],
    'graph_icon' => [
        'type' => 'image',
        'content' => 'assets/images/service/icon/graph.png'
    ],
    'ref_icon' => [
        'type' => 'image',
        'content' => 'assets/images/service/icon/15a.png'
    ],
    'pers_icon' => [
        'type' => 'image',
        'content' => 'assets/images/service/icon/pers.png'
    ],
    'prod_icon' => [
        'type' => 'image',
        'content' => 'assets/images/service/icon/ad.png'
    ]
];

try {
    $pdo = getConnection();
    $page_type = 'agency';
    
    echo "<h2>Mise à jour en cours...</h2>";
    
    $updated = 0;
    $inserted = 0;
    $errors = [];
    
    foreach ($sections_to_update as $section_key => $section_data) {
        try {
            // Vérifier si la section existe déjà
            $stmt = $pdo->prepare("SELECT id FROM page_sections WHERE section_key = ? AND page_type = ?");
            $stmt->execute([$section_key, $page_type]);
            $exists = $stmt->fetch();
            
            if ($exists) {
                // Mettre à jour la section existante
                $stmt = $pdo->prepare("UPDATE page_sections SET 
                    section_type = ?, 
                    content = ?, 
                    is_modified = 1,
                    last_modified = NOW()
                    WHERE section_key = ? AND page_type = ?");
                
                $stmt->execute([
                    $section_data['type'],
                    $section_data['content'],
                    $section_key,
                    $page_type
                ]);
                
                echo "✅ Mise à jour: $section_key<br>";
                $updated++;
            } else {
                // Insérer une nouvelle section
                $stmt = $pdo->prepare("INSERT INTO page_sections 
                    (section_key, section_type, content, page_type, created_at) 
                    VALUES (?, ?, ?, ?, NOW())");
                
                $stmt->execute([
                    $section_key,
                    $section_data['type'],
                    $section_data['content'],
                    $page_type
                ]);
                
                echo "✅ Insertion: $section_key<br>";
                $inserted++;
            }
            
        } catch (PDOException $e) {
            $errors[] = "$section_key: " . $e->getMessage();
            echo "❌ Erreur pour $section_key: " . $e->getMessage() . "<br>";
        }
    }
    
    echo "<h2>Résumé :</h2>";
    echo "Sections mises à jour: $updated<br>";
    echo "Sections insérées: $inserted<br>";
    
    if (!empty($errors)) {
        echo "<h3>Erreurs :</h3>";
        foreach ($errors as $error) {
            echo "- $error<br>";
        }
    }
    
    // Vérifier le nombre final
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM page_sections WHERE page_type = ?");
    $stmt->execute([$page_type]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<h3>Total sections agency: " . $result['total'] . "</h3>";
    
} catch (Exception $e) {
    echo "❌ Erreur générale: " . $e->getMessage();
}
?>