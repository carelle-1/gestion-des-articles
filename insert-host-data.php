<?php
// insert-host-data.php
require_once 'functions.php';

try {
    $pdo = getPDO();
    
    // Données à insérer
    $sections = [
        // Métadonnées
        ['host', 'meta_title', 'Nos services | Hébergement Web', 'text'],
        ['host', 'meta_description', 'Hébergez votre site web ou votre application chez un hébergeur sûr, qui se soucis non seulement de sa disponibilité en ligne 24/24 7/7, mais aussi de sa sécurité. Ghostroar Digital est parmi les meilleurs au Cameroun', 'text'],
        ['host', 'meta_dc_title', 'Service d\'Hébergement web professionnel', 'text'],
        ['host', 'meta_keywords', 'hebergement, web, site, pas cher, referencement naturel et payant, meilleur au cameroun, hosting, professionnel', 'text'],
        ['host', 'meta_image', 'assets/images/service/app_service2.jpg', 'image'],
        
        // Bannière
        ['host', 'banner_title', 'Hébergement<br><span>Web PRO</span> &nbsp;', 'html'],
        ['host', 'banner_description', 'Hébergez votre application web de la plus simple des manières avec des garanties de sécurité très élevées.', 'text'],
        ['host', 'banner_button_1', 'Nos Offres', 'text'],
        ['host', 'banner_button_2', 'Nous contacter', 'text'],
        ['host', 'banner_main_image', 'assets/images/service/host.png', 'image'],
        
        // Image de fond
        ['host', 'price_background', 'assets/images/pricing/price_bg.jpg', 'image'],
        
        // Services
        ['host', 'services_section_title', 'Why Choose Us', 'text'],
        ['host', 'services_main_title', 'Pourquoi choisir GHOSTROAR Digital', 'text'],
        ['host', 'services_description', 'Hébergez votre site web ou votre application chez un hébergeur sûr, qui se soucis non seulement de sa disponibilité en ligne 24/24 7/7, mais aussi de sa sécurité.', 'text'],
        
        // Service 1
        ['host', 'service1_title', 'Espace Up to date', 'text'],
        ['host', 'service1_description', 'Votre serveur d\'hébergement bénéficie des dernières mise à jour afin de vous permettre de pourvoir héberger tout type d\'application et site web.', 'text'],
        ['host', 'service1_icon', 'assets/images/service/serv.png', 'image'],
        
        // Service 2
        ['host', 'service2_title', 'Espace Sécurisé', 'text'],
        ['host', 'service2_description', 'Votre espace et vos fichiers sont sécurisé et vous bénéficiez des backups automatique vous permettant de retrouver vos fichiers après une maladresse.', 'text'],
        ['host', 'service2_icon', 'assets/images/service/serv2.png', 'image'],
        
        // Service 3
        ['host', 'service3_title', 'Service Support', 'text'],
        ['host', 'service3_description', 'Nos spécialistes sont à votre disposition 24/24 7/7 et vous aide à résoudre vos difficultés liées à notre service. c\'est vous le chef !', 'text'],
        ['host', 'service3_icon', 'assets/images/service/serv3.png', 'image'],
        
        // Features
        ['host', 'features_title', 'Inclus de base dans tous les packs', 'text'],
        ['host', 'features_image', 'assets/images/product/host-up.png', 'image'],
        
        // Liste des features
        ['host', 'features_list', '<ul style="color:#000;">
<li>Installation 1 clic (Wordpress, Drupal, Joomla..)</li>
<li>Logiciels de création de site avec 300 modèles</li>
<li>Solutions de sauvegarde</li>
<li>Cadeaux et bonus (Adwords, Certificat SSL..)</li>
<li>Emails sécurisés AntiSpam et AntiVirus</li>
<li>Firewall Application web (WAF)</li>
<li>Protection réseau anti-DDOS</li>
<li>Mises à jour de Wordpress automatiques</li>
<li>Stockage sécurisé RAID 10 SSD</li>
<li>Support technique au Cameroun, au Togo et au Senegal 7j/7</li>
<li>Disponibilité garantie 99.9%</li>
<li>Garantie satisfait ou remboursé 30j</li>
</ul>', 'html'],
        
        // Contact
        ['host', 'contact_button', 'Contactez-nous', 'text'],
        
        // Pricing
        ['host', 'pricing_section_title', 'Pricing', 'text'],
        ['host', 'pricing_main_title', 'Choisissez votre Pack', 'text'],
        ['host', 'pricing_description', 'Et prennez le contrôle de votre espace d\'hébergement !', 'text'],
        
        // Pack 1
        ['host', 'pack1_name', 'Basic', 'text'],
        ['host', 'pack1_price', '20.000 /An', 'text'],
        ['host', 'pack1_features', '<ul>
<li>Disque alloué 15Go</li>
<li>Email Pro: 2 adresses</li>
<li>Logiciels pré-installé</li>
<li>Traffic illimité</li>
</ul>', 'html'],
        
        // Pack 2
        ['host', 'pack2_name', 'Standard', 'text'],
        ['host', 'pack2_price', '60.000 /An', 'text'],
        ['host', 'pack2_features', '<ul>
<li>Disque alloué 250Go</li>
<li>Email Pro: 15 adresses</li>
<li>Logiciels pré-installé</li>
<li>Traffic illimité</li>
<li>Support SSL HTTPS</li>
<li>Mémoire RAM dédiée 1Go</li>
</ul>', 'html'],
        
        // Pack 3
        ['host', 'pack3_name', 'Premium', 'text'],
        ['host', 'pack3_price', '150.000 /An', 'text'],
        ['host', 'pack3_features', '<ul>
<li>Disque alloué illimité</li>
<li>Email Pro illimité</li>
<li>Logiciels pré-installé</li>
<li>Traffic illimité</li>
<li>Support SSL HTTPS</li>
<li>Mémoire RAM dédiée 3Go</li>
</ul>', 'html'],
        
        // Offer
        ['host', 'offer_title', 'Les atouts de nos hébergements web', 'text'],
        ['host', 'offer_image', 'assets/images/banner/host-right.png', 'image'],
        ['host', 'offer_features', '<ul style="color:#fff;">
<li>Nos Serveurs: Serveur RAID 10 SSD avec processeur INTEL XEON. Garantie de fiabilité & rapidité.</li>
<li>Logiciels installable: Installation de Wordpress, Joomla, Prestashop, Drupal, Magento, Zencart.. en 1 clic.</li>
<li>Sécurité optimale: De base Anti-Spam, Anti-Virus, Firewall application web (WAF) et protection réseau anti DDOS</li>
<li>100% Satisfait ou remboursé: Tous nos plans d\'hébergement sont satisfait ou remboursés 30 jours.</li>
<li>Connectez-vous à notre espace espace client et obtenez un bonus.</li>
</ul>', 'html'],
        ['host', 'client_space_url', 'https://wa.me/237651395504', 'text'],
        ['host', 'client_space_button', 'Espace Client', 'text'],
        
        // Server
        ['host', 'server_section_title', '&nbsp;', 'text'],
        ['host', 'server_title', '&nbsp;', 'text'],
        ['host', 'server_description', '&nbsp;', 'text'],
        ['host', 'server_background', 'assets/images/service/shape/server_bg.png', 'image'],
        
        // Server shapes
        ['host', 'server_shape_1', 'assets/images/pricing/1.png', 'image'],
        ['host', 'server_shape_2', 'assets/images/pricing/7.png', 'image'],
        ['host', 'server_shape_3', 'assets/images/pricing/2.png', 'image'],
        ['host', 'server_shape_4', 'assets/images/pricing/3.png', 'image'],
        ['host', 'server_shape_5', 'assets/images/pricing/4.png', 'image'],
        ['host', 'server_shape_6', 'assets/images/pricing/5.png', 'image'],
        ['host', 'server_shape_7', 'assets/images/pricing/6.png', 'image'],
    ];
    
    $inserted = 0;
    $updated = 0;
    
    foreach ($sections as $section) {
        list($page_type, $section_key, $content, $section_type) = $section;
        
        // Vérifier si la section existe déjà
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM page_sections WHERE page_type = ? AND section_key = ?");
        $stmt->execute([$page_type, $section_key]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            // Mettre à jour
            $stmt = $pdo->prepare("UPDATE page_sections SET content = ?, section_type = ?, updated_at = NOW() WHERE page_type = ? AND section_key = ?");
            $stmt->execute([$content, $section_type, $page_type, $section_key]);
            $updated++;
        } else {
            // Insérer
            $stmt = $pdo->prepare("INSERT INTO page_sections (page_type, section_key, content, section_type) VALUES (?, ?, ?, ?)");
            $stmt->execute([$page_type, $section_key, $content, $section_type]);
            $inserted++;
        }
    }
    
    echo "Données insérées avec succès !<br>";
    echo "Nouvelles sections : $inserted<br>";
    echo "Sections mises à jour : $updated<br>";
    
} catch (PDOException $e) {
    die("Erreur lors de l'insertion : " . $e->getMessage());
}
?>