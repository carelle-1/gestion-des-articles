<?php
// Script de vérification et complétion des sections
require_once 'functions.php';

echo "<h1>Vérification des sections agency</h1>";

// Sections requises pour la page agency
$required_sections = [
    'text' => [
        'banner_title',
        'banner_description',
        'banner_button',
        'services_main_title',
        'services_subtitle',
        'services_description',
        'service1_title',
        'service1_description',
        'service2_title',
        'service2_description',
        'service3_title',
        'service3_description',
        'service4_title',
        'service4_description',
        'evisibilite_section',
        'evisibilite_title',
        'evisibilite_description',
        'content_title',
        'content_description',
        'pub_title',
        'pub_description',
        'graph_title',
        'graph_description',
        'ref_title',
        'ref_description',
        'contact_button',
        'ereputation_section',
        'ereputation_title',
        'ereputation_description',
        'ereputation_pers_title',
        'ereputation_pers_description',
        'ereputation_prod_title',
        'ereputation_prod_description',
        'warning_message',
        'contact_button_2',
        'devis_button',
        'meta_title',
        'meta_description',
        'meta_dc_title'
    ],
    'image' => [
        'banner_main_image',
        'banner_left_image',
        'banner_right_image',
        'banner_top_image',
        'service1_icon',
        'service2_icon',
        'service3_icon',
        'service4_icon',
        'service_ad_image',
        'service_star_image',
        'service_like_image',
        'service_love_image',
        'google_image',
        'com_image',
        'slider_image',
        'say_gif',
        'content_icon',
        'pub_icon',
        'graph_icon',
        'ref_icon',
        'pers_icon',
        'prod_icon'
    ]
];

// Contenu par défaut
$default_content = [
    'banner_title' => 'Community<br><span style="color:#0ea603; font-weight: bold;">Management</span>',
    'banner_description' => 'Entretenez votre visibilité, votre réputation, votre image et votre croissance en ligne',
    'banner_button' => 'Nos Offres',
    'services_main_title' => 'Notre équipe élabore, anime et modère',
    'services_subtitle' => 'pour vous les réseaux sociaux de votre marque, votre entreprise ou votre personnalité ...',
    'services_description' => '... pour accroître votre visibilité, votre notoriété, ou reorienter votre image et votre réputation.',
    'service1_title' => 'Community Management',
    'service1_description' => 'Constitution d\'une communauté<br>Publications engageantes<br>Modération des commentaires',
    'service2_title' => 'Webmarketing',
    'service2_description' => 'Nous boostons votre visibilité grâce au référencement naturel et payant',
    'service3_title' => 'Publicités online',
    'service3_description' => 'Création de campagnes publicitaires sur Facebook, Instagram, Google',
    'service4_title' => 'Rapport de Performance',
    'service4_description' => 'Reporting chiffré des actions<br>Explication détaillée des graphiques',
    'evisibilite_section' => 'E-Visibilité',
    'evisibilite_title' => 'Entretenez votre visibilité, <br>et votre croissance en ligne',
    'evisibilite_description' => 'Nous créons des campagnes de relations publiques qui font jaser.',
    'content_title' => 'Création de Contenu',
    'content_description' => 'Création des articles et de contenu rédactionnel destiné aux réseaux sociaux',
    'pub_title' => 'Publicité',
    'pub_description' => 'Développement et mise en place de stratégies de médias sociaux',
    'graph_title' => 'Graphisme',
    'graph_description' => 'Création de visuels destinés aux médias et médias sociaux',
    'ref_title' => 'Référencement',
    'ref_description' => 'Apparaissez sur Google, Bing et d\'autres moteurs',
    'contact_button' => 'Contactez-nous',
    'ereputation_section' => 'E-Reputation',
    'ereputation_title' => 'Réorienter ce que l\'on sait de vous',
    'ereputation_description' => 'L\'e-réputation se compose des informations en ligne qui concernent un individu ou une marque.',
    'ereputation_pers_title' => 'E-Reputation Personnel',
    'ereputation_pers_description' => 'Réorienter les informations et les tendances publiques',
    'ereputation_prod_title' => 'E-Reputation de Produit',
    'ereputation_prod_description' => 'Réorienter la tendance d\'un produit',
    'warning_message' => 'ATTENTION: Ce service est soumis à une règlementation très stricte',
    'contact_button_2' => 'Contactez-nous',
    'devis_button' => 'Demandez un Devis',
    'meta_title' => 'Nos services | Community Management',
    'meta_description' => 'Ghostroar Digital vous permet de croître votre audience et vos leads',
    'meta_dc_title' => 'Service de Community Management'
];

$default_images = [
    'banner_main_image' => 'assets/images/banner/banner22.png',
    'banner_left_image' => 'assets/images/banner/rs.png',
    'banner_right_image' => 'assets/images/banner/google.png',
    'banner_top_image' => 'assets/images/banner/web.png',
    'service1_icon' => 'assets/images/service/icon/14.png',
    'service2_icon' => 'assets/images/service/icon/15.png',
    'service3_icon' => 'assets/images/service/icon/16.png',
    'service4_icon' => 'assets/images/service/icon/17.png',
    'service_ad_image' => 'assets/images/service/ad.png',
    'service_star_image' => 'assets/images/service/star.png',
    'service_like_image' => 'assets/images/service/like.png',
    'service_love_image' => 'assets/images/service/love.png',
    'google_image' => 'assets/images/service/google2.jpg',
    'com_image' => 'assets/images/service/com.jpg',
    'slider_image' => 'assets/images/service/slider-1.png',
    'say_gif' => 'assets/images/service/say.gif',
    'content_icon' => 'assets/images/service/icon/14.png',
    'pub_icon' => 'assets/images/service/icon/16a.png',
    'graph_icon' => 'assets/images/service/icon/graph.png',
    'ref_icon' => 'assets/images/service/icon/15a.png',
    'pers_icon' => 'assets/images/service/icon/pers.png',
    'prod_icon' => 'assets/images/service/icon/ad.png'
];

try {
    $pdo = getConnection();
    
    echo "<h2>Sections existantes :</h2>";
    $existing = getAllSections('agency');
    echo "Nombre total: " . count($existing) . "<br><br>";
    
    $missing_sections = [];
    $added_sections = [];
    
    // Vérifier les sections texte
    foreach ($required_sections['text'] as $section_key) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM page_sections WHERE section_key = ? AND page_type = 'agency'");
        $stmt->execute([$section_key]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] == 0) {
            $missing_sections[] = $section_key;
            
            // Insérer la section manquante
            $stmt = $pdo->prepare("INSERT INTO page_sections (section_key, section_type, content, page_type) VALUES (?, 'text', ?, 'agency')");
            $content = isset($default_content[$section_key]) ? $default_content[$section_key] : '';
            $stmt->execute([$section_key, $content]);
            $added_sections[] = $section_key;
            
            echo "✅ Ajouté: $section_key<br>";
        }
    }
    
    // Vérifier les images
    foreach ($required_sections['image'] as $section_key) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM page_sections WHERE section_key = ? AND page_type = 'agency'");
        $stmt->execute([$section_key]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] == 0) {
            $missing_sections[] = $section_key;
            
            // Insérer l'image manquante
            $stmt = $pdo->prepare("INSERT INTO page_sections (section_key, section_type, content, page_type) VALUES (?, 'image', ?, 'agency')");
            $image_path = isset($default_images[$section_key]) ? $default_images[$section_key] : 'assets/images/logo/app.png';
            $stmt->execute([$section_key, $image_path]);
            $added_sections[] = $section_key;
            
            echo "✅ Ajouté (image): $section_key<br>";
        }
    }
    
    echo "<h2>Résumé :</h2>";
    if (empty($missing_sections) && empty($added_sections)) {
        echo "✅ Toutes les sections sont déjà présentes dans la base de données.";
    } else {
        echo "Sections manquantes détectées: " . count($missing_sections) . "<br>";
        echo "Sections ajoutées: " . count($added_sections) . "<br><br>";
        
        echo "<h3>Sections ajoutées :</h3>";
        foreach ($added_sections as $section) {
            echo "- $section<br>";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage();
}
?>