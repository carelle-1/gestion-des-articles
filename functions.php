<?php
// functions.php - Version complète et corrigée

// ============================================================================
// FONCTIONS POUR LE BLOG/ARTICLES
// ============================================================================

/**
 * Récupère toutes les catégories actives
 */
function getCategories($pdo) {
    $query = "SELECT * FROM categories WHERE statut = 'active' ORDER BY nom ASC";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Récupère les articles par catégorie avec pagination
 */
function getArticlesByCategory($pdo, $category_id, $limit = 12, $offset = 0) {
    $query = "
        SELECT a.*, c.nom as categorie_nom, c.couleur as categorie_couleur,
               (SELECT COUNT(*) FROM commentaires com WHERE com.article_id = a.id AND com.statut = 'approuve') as nb_commentaires,
               (SELECT COUNT(*) FROM reactions r WHERE r.article_id = a.id AND r.type_reaction = 'like') as nb_likes,
               (SELECT COUNT(*) FROM reactions r WHERE r.article_id = a.id AND r.type_reaction = 'dislike') as nb_dislikes
        FROM articles a
        LEFT JOIN categories c ON a.categorie_id = c.id
        WHERE a.statut = 'publié' 
        AND a.categorie_id = ?
        ORDER BY a.date_publication_reelle DESC
        LIMIT ? OFFSET ?
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$category_id, $limit, $offset]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Compte le nombre total d'articles par catégorie
 */
function countArticlesByCategory($pdo, $category_id) {
    $query = "SELECT COUNT(*) as total FROM articles WHERE statut = 'publié' AND categorie_id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$category_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? $result['total'] : 0;
}

/**
 * Ajoute ou met à jour une réaction (like/dislike)
 */
function addReaction($pdo, $article_id, $type, $ip_address) {
    // Vérifier si l'utilisateur a déjà réagi
    $queryCheck = "SELECT id FROM reactions WHERE article_id = ? AND ip_address = ?";
    $stmtCheck = $pdo->prepare($queryCheck);
    $stmtCheck->execute([$article_id, $ip_address]);
    
    if ($stmtCheck->rowCount() > 0) {
        // Mettre à jour la réaction existante
        $queryUpdate = "UPDATE reactions SET type_reaction = ? WHERE article_id = ? AND ip_address = ?";
        $stmtUpdate = $pdo->prepare($queryUpdate);
        return $stmtUpdate->execute([$type, $article_id, $ip_address]);
    } else {
        // Ajouter une nouvelle réaction
        $queryInsert = "INSERT INTO reactions (article_id, type_reaction, ip_address) VALUES (?, ?, ?)";
        $stmtInsert = $pdo->prepare($queryInsert);
        return $stmtInsert->execute([$article_id, $type, $ip_address]);
    }
}

/**
 * Ajoute un partage sur les réseaux sociaux
 */
function addShare($pdo, $article_id, $reseau_social, $ip_address) {
    $query = "INSERT INTO partages (article_id, reseau_social, ip_address) VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($query);
    return $stmt->execute([$article_id, $reseau_social, $ip_address]);
}

// ============================================================================
// FONCTIONS POUR LA GESTION DE CONTENU DYNAMIQUE (page_manager.php)
// ============================================================================

/**
 * Récupère le contenu d'une section (version avec PDO en paramètre)
 */
function getSectionContentPDO($pdo, $section_key, $page_type = 'home') {
    $stmt = $pdo->prepare("SELECT content, section_type FROM page_sections WHERE section_key = ? AND page_type = ?");
    $stmt->execute([$section_key, $page_type]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        if ($result['section_type'] === 'html') {
            return $result['content'];
        } else {
            return htmlspecialchars($result['content']);
        }
    }
    
    return '';
}

/**
 * Récupère une image d'une section (version avec PDO en paramètre)
 */
function getImageSectionPDO($pdo, $section_key, $page_type = 'home') {
    $stmt = $pdo->prepare("SELECT content FROM page_sections WHERE section_key = ? AND page_type = ?");
    $stmt->execute([$section_key, $page_type]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result && !empty($result['content'])) {
        return $result['content'];
    }
    
    return 'assets/images/default.jpg';
}

/**
 * Récupère les statistiques d'une page (version avec PDO en paramètre)
 */
function getStatsPDO($pdo, $page_type = 'home') {
    $stmt = $pdo->prepare("SELECT * FROM page_stats WHERE page_type = ? ORDER BY display_order");
    $stmt->execute([$page_type]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ============================================================================
// FONCTIONS POUR LES PAGES FRONTEND (index-agency.php, etc.)
// ============================================================================

global $pdo_cache;
$pdo_cache = null;

/**
 * Obtient une connexion PDO (avec cache)
 */
function getConnection() {
    global $pdo_cache;
    
    if ($pdo_cache === null) {
        try {
            // Paramètres de connexion - À MODIFIER SELON VOTRE CONFIGURATION
           require_once 'conn.php';
            $pdo_cache = new PDO(
                "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            // En mode développement, afficher l'erreur
            if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
                die("Erreur de connexion à la base de données: " . $e->getMessage());
            } else {
                // En production, logger l'erreur et afficher un message générique
                error_log("Erreur de connexion à la base de données: " . $e->getMessage());
                die("Erreur de connexion à la base de données. Veuillez réessayer plus tard.");
            }
        }
    }
    
    return $pdo_cache;
}

/**
 * Récupère le contenu d'une section (version avec connexion automatique)
 */
function getSectionContent($section_key, $page_type = 'home') {
    static $cache = [];
    
    $cache_key = $page_type . '_' . $section_key;
    
    if (!isset($cache[$cache_key])) {
        try {
            $pdo = getConnection();
            $stmt = $pdo->prepare("SELECT content, section_type FROM page_sections WHERE section_key = ? AND page_type = ?");
            
            if (!$stmt) {
                error_log("Erreur de préparation de la requête pour: $section_key, $page_type");
                $cache[$cache_key] = getDefaultContent($section_key, $page_type);
                return $cache[$cache_key];
            }
            
            $stmt->execute([$section_key, $page_type]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result) {
                if ($result['section_type'] === 'html') {
                    $cache[$cache_key] = $result['content'];
                } else {
                    $cache[$cache_key] = htmlspecialchars($result['content']);
                }
            } else {
                $cache[$cache_key] = getDefaultContent($section_key, $page_type);
            }
        } catch (Exception $e) {
            error_log("Erreur pour $section_key: " . $e->getMessage());
            $cache[$cache_key] = getDefaultContent($section_key, $page_type);
        }
    }
    
    return $cache[$cache_key];
}

/**
 * Contenu par défaut pour éviter les erreurs
 */
function getDefaultContent($section_key, $page_type) {
    $default_contents = [
        'agency' => [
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
            'meta_description' => 'Ghostroar Digital vous permet de croître votre audience et vos leads'
        ],
        'home' => [
            'banner_title' => 'Développement<br><span style="color:#0ea603; font-weight: bold;">d\'applications</span>',
            'banner_subtitle' => 'Obtenez le système d\'information ou l\'application sur mesure dont vous avez besoin',
            'what_we_do_title' => 'Ce que nous faisons',
            'what_we_do_subtitle' => 'Nous développons des applications et des systèmes sur mesure',
            'android_card_title' => 'Applications Android',
            'android_card_subtitle' => '+ Déploiement sur Playstore',
            'android_card_content' => 'Nous créons des applications Android natives qui offrent des expériences utilisateur fluides et performantes.',
            'ios_card_title' => 'Applications iOS',
            'ios_card_subtitle' => '+ Déploiement sur Appstore',
            'ios_card_content' => 'Utilisant les derniers kits de développement et frameworks Apple.',
            'windows_card_title' => 'Applications Windows',
            'windows_card_subtitle' => '+ Déploiement chez le client',
            'windows_card_content' => 'Que ce soit pour digitaliser ou informatiser votre système.',
            'web_card_title' => 'Applications Web',
            'web_card_subtitle' => '+ Hébergement en ligne',
            'web_card_content' => 'Présenter vos services au monde entier, gérer vos stocks ou vos employés.',
            'digital_solution_title' => 'Digital Solution Provider',
            'digital_solution_subtitle' => 'Obtenez vous aussi votre Solution.',
            'digital_solution_content' => '<p>GHOSTROAR Digital développe des solutions dédiées.</p>',
            'why_choose_us_title' => 'Pourquoi choisir Ghostroar Digital pour vos travaux de digitalisation',
            'professionalism_title' => 'Notre professionnalisme',
            'professionalism_content' => 'Que nous avons acquis grâce à nos multiples années d\'expériences.',
            'references_title' => 'Nos références',
            'references_content' => '<p>Nous avons déjà réalisé plusieurs types de systèmes et d\'applications.</p>',
            'speed_title' => 'Notre rapidité',
            'meta_title' => 'Accueil - Développement d\'applications',
            'meta_description' => 'Développement d\'applications mobiles et web sur mesure'
        ],


        'sec' => [
            'meta_title' => 'Nos services | Sécurité Informatique',
            'meta_description' => 'Obtenez des solutions, dispositifs et outils vous permettant d\'assurer votre sécurité sur Internet, celle de vos données, celle de votre entreprise, et celle de vos proches',
            'meta_dc_title' => 'Service de Sécurité informatique',
            'banner_title' => 'Sécurité <span>Informatique</span>',
            'banner_description' => 'GHOSTROAR DIGITAL met plusieurs dispositifs à votre service, pour assurer votre sécurité et celle de vos données numérique.',
            'banner_button_1' => 'Service de sécurité',
            'banner_button_2' => 'Service Clients',
            'services_main_title' => 'Nos services de sécurité',
            'services_subtitle' => 'Dispositifs et outils pour assurer votre sécurité sur Internet, celle de vos données, et celle de vos proches.',
            'service1_title' => 'Pentest & Audit',
            'service1_description' => 'Diagnostiquez l\'état de sécurité de votre Application ou votre système.',
            'service2_title' => 'Data secure',
            'service2_description' => 'Sécurisez vos données par chiffrage, mot de passe, et bien d\'autres procédés.',
            'service3_title' => 'Antivirus & Parefeu',
            'service3_description' => 'Quel antivurus et quel parefeu choisir ? Pourquoi ? Nous vous conseillons !',
            'service4_title' => 'Surveillance & veille',
            'service4_description' => 'Controlez 24/24 7/7 la sécurité de votre application ou votre SI.',
            'service5_title' => 'Contrôle Parental',
            'service5_description' => 'Visualisez où ils sont et TOUT ce qu\'ils font sur leur smartphones',
            'service6_title' => 'Analyse Forencique',
            'service6_description' => 'Enquête et analyse à froid, à chaud et en temps réel de votre SI compromis',
            'service7_title' => 'Formation spéciale',
            'service7_description' => 'Naviguez sur internet et sur les RS en fonction de votre personnalité et votre métier',
            'service8_title' => 'Cloud sécurisé',
            'service8_description' => 'Sauvegardez vos données dans un disque dur sécurisé en ligne et éviter toute perte.',
            'pentest_section_title' => 'Audit & Pentest',
            'pentest_main_title' => 'Audit de vos App & SI',
            'pentest_description' => '<p>Une faille ou une défaillance de la sécurité de votre SI peut mettre en risque la continuité de votre activité. Pour éviter de vous retrouver face à un verrouillage ou un vol de données, pensez à réaliser régulièrement des audits de sécurité informatique car la prévention réduit fortement le risque. Qu\'il s\'agisse de gérer les risques internes (manque de sensibilisation des collaborateurs, erreurs et incidents, accès aux données critiques, malveillance, etc.) ou les risques externes (virus, intrusions, phishing, espionnage, etc.), la sécurité du système d\'information est désormais un enjeu de taille dans la gouvernance de toute structure.</p>',
            'pentest_button' => 'Demandez un Devis',
            'parental_section_title' => 'Contrôle Parental',
            'parental_main_title' => 'Savoir où ils sont et ce qu\'ils font sur leur smartphone',
            'parental_description' => '<p>GHOSTROAR Digital vous permet grâce à ce service de savoir où sont vos enfants en temps réel, et ce qu\'ils font sur leur smartphone. La loi étant très stricte en ce qui concerne cette activité, nous ne fournissons pas ce service au premier venu et ceux qui en bénéficient s\'engagent à respecter toutes les prescriptions.<br> Inscrivez-vous sur notre plateforme client et demandez plus d\'information sur ce service.</p>',
            'parental_button' => 'Espace client',
            'services_bg_color' => 'linear-gradient(80deg, #011C15 50%, #0ea603 82%)',
            'parental_bg_color' => '#000',
            'title_color' => '#fff',
            'text_color' => '#fff',
            'button_bg_color' => '#0ea603',
            'button_text_color' => '#fff',
            'active_button_bg_color' => '#fff',
            'active_button_text_color' => '#0ea603'
        ],

        'host' => [
    'meta_title' => 'Nos services | Hébergement Web',
    'meta_description' => 'Hébergez votre site web ou votre application chez un hébergeur sûr, qui se soucis non seulement de sa disponibilité en ligne 24/24 7/7, mais aussi de sa sécurité. Ghostroar Digital est parmi les meilleurs au Cameroun',
    'meta_dc_title' => 'Service d\'Hébergement web professionnel',
    'meta_keywords' => 'hebergement, web, site, pas cher, referencement naturel et payant, meilleur au cameroun, hosting, professionnel',
    
    // Banner
    'banner_title' => 'Hébergement<br><span>Web PRO</span> &nbsp;',
    'banner_description' => 'Hébergez votre application web de la plus simple des manières avec des garanties de sécurité très élevées.',
    'banner_button_1' => 'Nos Offres',
    'banner_button_2' => 'Nous contacter',
    
    // Services
    'services_section_title' => 'Why Choose Us',
    'services_main_title' => 'Pourquoi choisir GHOSTROAR Digital',
    'services_description' => 'Hébergez votre site web ou votre application chez un hébergeur sûr, qui se soucis non seulement de sa disponibilité en ligne 24/24 7/7, mais aussi de sa sécurité.',
    
    'service1_title' => 'Espace Up to date',
    'service1_description' => 'Votre serveur d\'hébergement bénéficie des dernières mise à jour afin de vous permettre de pourvoir héberger tout type d\'application et site web.',
    
    'service2_title' => 'Espace Sécurisé',
    'service2_description' => 'Votre espace et vos fichiers sont sécurisé et vous bénéficiez des backups automatique vous permettant de retrouver vos fichiers après une maladresse.',
    
    'service3_title' => 'Service Support',
    'service3_description' => 'Nos spécialistes sont à votre disposition 24/24 7/7 et vous aide à résoudre vos difficultés liées à notre service. c\'est vous le chef !',
    
    // Features
    'features_title' => 'Inclus de base dans tous les packs',
    'features_list' => '<ul style="color:#000;">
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
    </ul>',
    
    // Pricing
    'pricing_section_title' => 'Pricing',
    'pricing_main_title' => 'Choisissez votre Pack',
    'pricing_description' => 'Et prennez le contrôle de votre espace d\'hébergement !',
    
    'pack1_name' => 'Basic',
    'pack1_price' => '20.000 /An',
    'pack1_features' => '<ul>
        <li>Disque alloué 15Go</li>
        <li>Email Pro: 2 adresses</li>
        <li>Logiciels pré-installé</li>
        <li>Traffic illimité</li>
    </ul>',
    
    'pack2_name' => 'Standard',
    'pack2_price' => '60.000 /An',
    'pack2_features' => '<ul>
        <li>Disque alloué 250Go</li>
        <li>Email Pro: 15 adresses</li>
        <li>Logiciels pré-installé</li>
        <li>Traffic illimité</li>
        <li>Support SSL HTTPS</li>
        <li>Mémoire RAM dédiée 1Go</li>
    </ul>',
    
    'pack3_name' => 'Premium',
    'pack3_price' => '150.000 /An',
    'pack3_features' => '<ul>
        <li>Disque alloué illimité</li>
        <li>Email Pro illimité</li>
        <li>Logiciels pré-installé</li>
        <li>Traffic illimité</li>
        <li>Support SSL HTTPS</li>
        <li>Mémoire RAM dédiée 3Go</li>
    </ul>',
    
    'contact_button' => 'Contact',
    
    // Offer
    'offer_title' => 'Les atouts de nos hébergements web',
    'offer_features' => '<ul style="color:#fff;">
        <li>Nos Serveurs: Serveur RAID 10 SSD avec processeur INTEL XEON. Garantie de fiabilité & rapidité.</li>
        <li>Logiciels installable: Installation de Wordpress, Joomla, Prestashop, Drupal, Magento, Zencart.. en 1 clic.</li>
        <li>Sécurité optimale: De base Anti-Spam, Anti-Virus, Firewall application web (WAF) et protection réseau anti DDOS</li>
        <li>100% Satisfait ou remboursé: Tous nos plans d\'hébergement sont satisfait ou remboursés 30 jours.</li>
        <li>Connectez-vous à notre espace espace client et obtenez un bonus.</li>
    </ul>',
    
    'client_space_url' => 'https://wa.me/237651395504',
    'client_space_button' => 'Espace Client',
    
    // Server
    'server_section_title' => '&nbsp;',
    'server_title' => '&nbsp;',
    'server_description' => '&nbsp;',
],
    ];
    
    return $default_contents[$page_type][$section_key] ?? '';
}

/**
 * Récupère une image d'une section (version avec connexion automatique)
 */
function getImageSection($section_key, $page_type = 'home') {
    static $cache = [];
    
    $cache_key = 'img_' . $page_type . '_' . $section_key;
    
    if (!isset($cache[$cache_key])) {
        try {
            $pdo = getConnection();
            $stmt = $pdo->prepare("SELECT content FROM page_sections WHERE section_key = ? AND page_type = ?");
            
            if (!$stmt) {
                error_log("Erreur de préparation de la requête image pour: $section_key");
                $cache[$cache_key] = getDefaultImage($section_key);
                return $cache[$cache_key];
            }
            
            $stmt->execute([$section_key, $page_type]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result && !empty($result['content'])) {
                $image_path = $result['content'];
                if (file_exists($image_path)) {
                    $cache[$cache_key] = $image_path;
                } else {
                    $cache[$cache_key] = getDefaultImage($section_key);
                }
            } else {
                $cache[$cache_key] = getDefaultImage($section_key);
            }
        } catch (Exception $e) {
            error_log("Erreur pour image $section_key: " . $e->getMessage());
            $cache[$cache_key] = getDefaultImage($section_key);
        }
    }
    
    return $cache[$cache_key];
}

/**
 * Image par défaut selon la clé
 */
function getDefaultImage($section_key) {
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
        'prod_icon' => 'assets/images/service/icon/ad.png',



          
        // Images pour la page sec
        'banner_main_image' => 'assets/images/banner/sec-ban.png',
        'pentest_header_image' => 'assets/images/service/shape/pentest.jpg',
        'pentest_content_image' => 'assets/images/service/shape/pentest.jpg',
        'spy_header_image' => 'assets/images/service/spy.jpg',
        'parental_main_image' => 'assets/images/service/shape/geolocate.jpg',
        'shape_icon_1' => 'assets/images/service/shape/2.png',
        'shape_icon_2' => 'assets/images/service/shape/3.png',
        'shape_icon_3' => 'assets/images/service/shape/4.png',
        'shape_icon_4' => 'assets/images/service/shape/5.png',
        'shape_icon_5' => 'assets/images/service/shape/6.png',
        'shape_icon_6' => 'assets/images/service/shape/7.png',
        'shape_icon_7' => 'assets/images/service/shape/8.png',
        'service1_icon' => 'assets/images/service/icon/1.png',
        'service2_icon' => 'assets/images/service/icon/2.png',
        'service3_icon' => 'assets/images/service/icon/4.png',
        'service4_icon' => 'assets/images/service/icon/5.png',
        'service5_icon' => 'assets/images/service/icon/6.png',
        'service6_icon' => 'assets/images/service/icon/7.png',
        'service7_icon' => 'assets/images/service/icon/8.png',
        'service8_icon' => 'assets/images/service/icon/3.png',



        // Pour la page host
        'banner_main_image' => 'assets/images/service/host.png',
        'service1_icon' => 'assets/images/service/serv.png',
        'service2_icon' => 'assets/images/service/serv2.png',
        'service3_icon' => 'assets/images/service/serv3.png',
        'features_image' => 'assets/images/product/host-up.png',
        'price_background' => 'assets/images/pricing/price_bg.jpg',
        'offer_image' => 'assets/images/banner/host-right.png',
        'server_background' => 'assets/images/service/shape/server_bg.png',
        'server_shape_1' => 'assets/images/pricing/1.png',
        'server_shape_2' => 'assets/images/pricing/7.png',
        'server_shape_3' => 'assets/images/pricing/2.png',
        'server_shape_4' => 'assets/images/pricing/3.png',
        'server_shape_5' => 'assets/images/pricing/4.png',
        'server_shape_6' => 'assets/images/pricing/5.png',
        'meta_image' => 'assets/images/service/app_service2.jpg',
    ];
    
    $image_path = $default_images[$section_key] ?? 'assets/images/logo/app.png';
    
    if (!file_exists($image_path)) {
        error_log("Image par défaut introuvable: $image_path");
        return 'assets/images/logo/app.png';
    }
    
    return $image_path;
}

/**
 * Récupère le titre de la page
 */
function getPageTitle($page_type = 'agency') {
    $title = getSectionContent('meta_title', $page_type);
    if (!empty($title)) {
        return $title;
    }
    
    $titles = [
        'home' => 'Accueil - Développement d\'applications',
        'agency' => 'Nos services | Community Management',
        'sec' => 'Nos services | Sécurité Informatique'
    ];
    
    return $titles[$page_type] ?? 'Ghostroar Digital';
}

function getMetaDescription($page_type = 'agency') {
    $desc = getSectionContent('meta_description', $page_type);
    if (!empty($desc)) {
        return $desc;
    }
    
    $descriptions = [
        'home' => 'Développement d\'applications mobiles et web sur mesure',
        'agency' => 'Ghostroar Digital vous permet de croître votre audience et vos leads grâce à nos services de Community Management',
        'sec' => 'Obtenez des solutions, dispositifs et outils vous permettant d\'assurer votre sécurité sur Internet, celle de vos données, celle de votre entreprise, et celle de vos proches'
    ];
    
    return $descriptions[$page_type] ?? '';
}

/**
 * Récupère le contenu dc.title (pour balise meta dc.title)
 */
function getDcTitle($page_type = 'agency') {
    $dc_title = getSectionContent('meta_dc_title', $page_type);
    if (!empty($dc_title)) {
        return $dc_title;
    }
    
    return getPageTitle($page_type);
}

// ============================================================================
// FONCTIONS UTILITAIRES ET DE DEBUG
// ============================================================================

/**
 * Affiche les informations de débogage d'une section
 */
function debugSection($section_key, $page_type = 'agency') {
    $content = getSectionContent($section_key, $page_type);
    $image = getImageSection($section_key, $page_type);
    
    echo "<div style='background:#f0f0f0;padding:10px;margin:5px;border:1px solid #ccc;'>";
    echo "<strong>$section_key ($page_type):</strong><br>";
    echo "Texte: " . htmlspecialchars(substr($content, 0, 100)) . "...<br>";
    echo "Image: $image<br>";
    echo "Fichier existe: " . (file_exists($image) ? '✓' : '✗');
    echo "</div>";
}

/**
 * Vérifie la connexion à la base de données
 */
function checkDatabaseConnection() {
    try {
        $pdo = getConnection();
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM page_sections WHERE page_type = 'agency'");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return [
            'connected' => true,
            'agency_sections_count' => $result['count'] ?? 0
        ];
    } catch (Exception $e) {
        return [
            'connected' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Récupère toutes les sections d'une page
 */
function getAllSections($page_type = 'agency') {
    try {
        $pdo = getConnection();
        $stmt = $pdo->prepare("SELECT section_key, content, section_type FROM page_sections WHERE page_type = ? ORDER BY section_key");
        $stmt->execute([$page_type]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Erreur lors de la récupération des sections: " . $e->getMessage());
        return [];
    }
}

/**
 * Vérifie si une section existe
 */
function sectionExists($section_key, $page_type = 'agency') {
    try {
        $pdo = getConnection();
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM page_sections WHERE section_key = ? AND page_type = ?");
        $stmt->execute([$section_key, $page_type]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return ($result['count'] > 0);
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Récupère le contenu brut (sans htmlspecialchars)
 */
function getRawSectionContent($section_key, $page_type = 'home') {
    static $cache = [];
    
    $cache_key = 'raw_' . $page_type . '_' . $section_key;
    
    if (!isset($cache[$cache_key])) {
        try {
            $pdo = getConnection();
            $stmt = $pdo->prepare("SELECT content FROM page_sections WHERE section_key = ? AND page_type = ?");
            $stmt->execute([$section_key, $page_type]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $cache[$cache_key] = $result ? $result['content'] : '';
        } catch (Exception $e) {
            $cache[$cache_key] = '';
        }
    }
    
    return $cache[$cache_key];
}

/**
 * Fonction de test pour vérifier que tout fonctionne
 */
function testFunctions() {
    echo "<h2>Test des fonctions</h2>";
    
    // Test de connexion
    $db_check = checkDatabaseConnection();
    echo "<h3>Connexion DB:</h3>";
    echo "<pre>";
    print_r($db_check);
    echo "</pre>";
    
    // Test de quelques sections
    echo "<h3>Test sections agency:</h3>";
    debugSection('banner_title', 'agency');
    debugSection('service1_title', 'agency');
    
    // Test d'images
    echo "<h3>Test images:</h3>";
    $test_images = ['banner_main_image', 'service1_icon'];
    foreach ($test_images as $img) {
        $path = getImageSection($img, 'agency');
        echo "<div style='margin:10px;'>";
        echo "<strong>$img:</strong> $path<br>";
        if (file_exists($path)) {
            echo "<img src='$path' style='max-width:100px;max-height:100px;'><br>";
            echo "✓ Existe";
        } else {
            echo "✗ Introuvable";
        }
        echo "</div>";
    }
}

// ============================================================================
// FONCTIONS DE SÉCURITÉ
// ============================================================================

/**
 * Nettoie une chaîne de caractères pour l'affichage HTML
 */
function sanitize($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Génère un token CSRF
 */
function generateCsrfToken() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    return $_SESSION['csrf_token'];
}

/**
 * Vérifie un token CSRF
 */
function verifyCsrfToken($token) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Valide une adresse email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Valide une URL
 */
function isValidUrl($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

// ============================================================================
// FONCTIONS D'AFFICHAGE
// ============================================================================

/**
 * Formate une date pour l'affichage
 */
function formatDate($date, $format = 'd/m/Y') {
    if (empty($date)) return '';
    
    $timestamp = strtotime($date);
    if ($timestamp === false) return $date;
    
    return date($format, $timestamp);
}

/**
 * Tronque un texte à une certaine longueur
 */
function truncateText($text, $length = 100, $suffix = '...') {
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    
    return mb_substr($text, 0, $length) . $suffix;
}

/**
 * Génère un extrait d'article
 */
function generateExcerpt($content, $length = 150) {
    $plain_text = strip_tags($content);
    return truncateText($plain_text, $length);
}

// ============================================================================
// FONCTIONS DE PAGINATION
// ============================================================================

/**
 * Génère les liens de pagination
 */
function generatePagination($total_items, $items_per_page, $current_page, $url_pattern) {
    $total_pages = ceil($total_items / $items_per_page);
    
    if ($total_pages <= 1) {
        return '';
    }
    
    $pagination = '<nav aria-label="Pagination"><ul class="pagination">';
    
    // Bouton précédent
    if ($current_page > 1) {
        $pagination .= '<li class="page-item"><a class="page-link" href="' . sprintf($url_pattern, $current_page - 1) . '">&laquo; Précédent</a></li>';
    }
    
    // Pages
    $start = max(1, $current_page - 2);
    $end = min($total_pages, $current_page + 2);
    
    for ($i = $start; $i <= $end; $i++) {
        $active = ($i == $current_page) ? ' active' : '';
        $pagination .= '<li class="page-item' . $active . '"><a class="page-link" href="' . sprintf($url_pattern, $i) . '">' . $i . '</a></li>';
    }
    
    // Bouton suivant
    if ($current_page < $total_pages) {
        $pagination .= '<li class="page-item"><a class="page-link" href="' . sprintf($url_pattern, $current_page + 1) . '">Suivant &raquo;</a></li>';
    }
    
    $pagination .= '</ul></nav>';
    
    return $pagination;
}

// ============================================================================
// FONCTIONS DE LOGGING
// ============================================================================

/**
 * Log une erreur dans un fichier
 */
function logError($message, $context = []) {
    $log_message = date('Y-m-d H:i:s') . " - " . $message;
    if (!empty($context)) {
        $log_message .= " - " . json_encode($context);
    }
    $log_message .= "\n";
    
    error_log($log_message, 3, 'logs/error.log');
}

// ============================================================================
// INITIALISATION
// ============================================================================

// Démarrer la session si nécessaire
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start([
        'cookie_lifetime' => 86400, // 24 heures
        'cookie_secure' => isset($_SERVER['HTTPS']),
        'cookie_httponly' => true,
        'use_strict_mode' => true
    ]);
}

// Définir le fuseau horaire
date_default_timezone_set('Europe/Paris');

// Définir l'encodage par défaut
mb_internal_encoding('UTF-8');

?>