<?php
// stage.php - Page des stagiaires avec pagination

define('DB_HOST', 'localhost');
define('DB_NAME', 'article_publication');
define('DB_USER', 'root');
define('DB_PASS', '');

define('ROOT_PATH', dirname(__FILE__));

$pdo = new PDO(
    "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
    DB_USER,
    DB_PASS,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]
);

$items_per_page = 8;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $items_per_page;

try {
    $test_query = $pdo->query("SELECT COUNT(*) as count FROM stagiaires");
    $test_result = $test_query->fetch();
    $table_exists = true;
} catch (PDOException $e) {
    $table_exists = false;
}

$static_stagiaires = [
    [
        'nom_complet' => 'Lowe Yakoua Mael Dylan',
        'ecole' => 'ISTAG',
        'statut' => 'termine',
        'date_debut' => '2024-06-12',
        'date_fin' => '2024-09-12',
        'performance' => 4,
        'photo' => 'assets/images/Stagiaire/1.jpg'
    ],
    [
        'nom_complet' => 'Alain',
        'ecole' => 'ISTAG',
        'statut' => 'termine',
        'date_debut' => '2024-07-28',
        'date_fin' => '2024-09-28',
        'performance' => 2,
        'photo' => 'assets/images/Stagiaire/2.jpg'
    ],
    [
        'nom_complet' => 'Kongne Ndetseh Menguienji Bridneydelle',
        'ecole' => 'University of BUEA',
        'statut' => 'termine',
        'date_debut' => '2024-07-22',
        'date_fin' => '2024-09-22',
        'performance' => 4,
        'photo' => 'assets/images/Stagiaire/3.jpg'
    ],
    [
        'nom_complet' => 'Onana Bossiomo Frederic Renel Magloire',
        'ecole' => 'ISH',
        'statut' => 'termine',
        'date_debut' => '2023-07-01',
        'date_fin' => '2023-09-01',
        'performance' => 4,
        'photo' => 'assets/images/Stagiaire/4.jpg'
    ],
    [
        'nom_complet' => 'Sagang Tidjon Prestone',
        'ecole' => 'IUSTY',
        'statut' => 'termine',
        'date_debut' => '2024-07-17',
        'date_fin' => '2024-10-17',
        'performance' => 5,
        'photo' => 'assets/images/Stagiaire/5.jpg'
    ],
    [
        'nom_complet' => 'Digol Josias',
        'ecole' => 'IUSTY',
        'statut' => 'termine',
        'date_debut' => '2024-07-15',
        'date_fin' => '2024-09-15',
        'performance' => 5,
        'photo' => 'assets/images/Stagiaire/6.jpg'
    ],
    [
        'nom_complet' => 'Ibrahim Yaya',
        'ecole' => 'ISH',
        'statut' => 'termine',
        'date_debut' => '2023-07-01',
        'date_fin' => '2023-09-01',
        'performance' => 4,
        'photo' => 'assets/images/Stagiaire/7.jpg'
    ],
    [
        'nom_complet' => 'Foffe lili fideline',
        'ecole' => 'University of BUEA',
        'statut' => 'termine',
        'date_debut' => '2024-07-22',
        'date_fin' => '2024-09-22',
        'performance' => 4,
        'photo' => 'assets/images/Stagiaire/8.jpg'
    ],
    [
        'nom_complet' => 'Kenmoe Tekou Ange Forlane',
        'ecole' => 'IUSTY',
        'statut' => 'termine',
        'date_debut' => '2024-07-15',
        'date_fin' => '2024-09-15',
        'performance' => 4,
        'photo' => 'assets/images/Stagiaire/9.jpg'
    ],
    [
        'nom_complet' => 'Bassa Bologo Laeticia',
        'ecole' => 'Institut Supérieure Azimut',
        'statut' => 'termine',
        'date_debut' => '2024-07-15',
        'date_fin' => '2024-09-15',
        'performance' => 4,
        'photo' => 'assets/images/Stagiaire/10.jpg'
    ]
];

if ($table_exists && $test_result['count'] > 0) {
    try {
        $query = "
            SELECT
                nom_complet,
                nom,
                prenom,
                ecole,
                statut,
                date_debut,
                date_fin,
                performance,
                photo
            FROM stagiaires
            ORDER BY id DESC
            LIMIT $items_per_page OFFSET $offset
        ";

        $stmt = $pdo->prepare($query);
        $stmt->execute();
        $stagiaires = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM stagiaires");
        $stmt->execute();
        $total_result = $stmt->fetch();
        $total_stagiaires = $total_result['total'];
        
        $data_source = 'database';
        
    } catch (PDOException $e) {
        $total_stagiaires = count($static_stagiaires);
        $stagiaires = array_slice($static_stagiaires, $offset, $items_per_page);
        $data_source = 'static';
    }
} else {
    $total_stagiaires = count($static_stagiaires);
    $stagiaires = array_slice($static_stagiaires, $offset, $items_per_page);
    $data_source = 'static';
}

$total_pages = ceil($total_stagiaires / $items_per_page);

function generateStars($rating) {
    $stars = '';
    $rating = (int)$rating;
    
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $rating) {
            $stars .= '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" color="#fffc3d" class="bi bi-star-fill" viewBox="0 0 16 16">
                <path d="M3.612 15.443c-.386.198-.824-.149-.746-.592l.83-4.73L.173 6.765c-.329-.314-.158-.888.283-.95l4.898-.696L7.538.792c.197-.39.73-.39.927 0l2.184 4.327 4.898.696c.441.062.612.636.282.95l-3.522 3.356.83 4.73c.078.443-.36.79-.746.592L8 13.187l-4.389 2.256z"/>
            </svg>';
        } else {
            $stars .= '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" color="#fffc3d" class="bi bi-star" viewBox="0 0 16 16">
                <path d="M2.866 14.85c-.078.444.36.791.746.593l4.39-2.256 4.389 2.256c.386.198.824-.149.746-.592l-.83-4.73 3.522-3.356c.33-.314.16-.888-.282-.95l-4.898-.696L8.465.792a.513.513 0 0 0-.927 0L5.354 5.12l-4.898.696c-.441.062-.612.636-.283.95l3.523 3.356-.83 4.73zm4.905-2.767-3.686 1.894.694-3.957a.56.56 0 0 0-.163-.505L1.71 6.745l4.052-.576a.53.53 0 0 0 .393-.288L8 2.223l1.847 3.658a.53.53 0 0 0 .393.288l4.052.575-2.906 2.77a.56.56 0 0 0-.163.506l.694 3.957-3.686-1.894a.5.5 0 0 0-.461 0z"/>
            </svg>';
        }
    }
    return $stars;
}

function getNomComplet($stagiaire) {
    if (isset($stagiaire['nom_complet']) && !empty($stagiaire['nom_complet'])) {
        return $stagiaire['nom_complet'];
    }
    
    if (isset($stagiaire['nom']) && isset($stagiaire['prenom'])) {
        return $stagiaire['prenom'] . ' ' . $stagiaire['nom'];
    }
    
    return 'Nom non disponible';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stage | Ghostroar | Digital</title>
    <style>
        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family: Century Gothic;
        }
        body{
            background:#011C15;
            color:#fff;
        }
        main.container-fluid{
            background:#011C15;
            min-height:100vh;
            padding:0;
        }
        section.tableau{
            padding:60px 15px 30px;
            margin-top:0;
        }
        section.tableau h1.important{
            font-size:40px;
            color:#0EA603;
            font-weight:normal;
            margin-bottom:40px;
            text-align:center;
            text-transform:uppercase;
        }
        section.tableau .row{
            padding:0;
            margin:0;
        }
        section.tableau .col-xl-3,
        section.tableau .col-lg-4,
        section.tableau .col-md-6{
            padding:8px;
        }
        section.tableau .card{
            color:#fff;
            font-size:11px;
            transition:0.5s;
            padding:10px;
            margin-bottom:20px;
            font-weight:normal;
            border-radius:8px;
            background:#011C15;
            border:2px solid #00C201;
            height:100%;
            min-height:240px;
        }
        section.tableau .card:hover{
            box-shadow:0 0 8px 0.5px #fff;
            transform:scale(1.02);
        }
        section.tableau .card h5.card-title{
            font-size:15px;
            margin:12px 0;
            font-weight:bold;
            text-align:center;
            color:#fff;
            text-transform:uppercase;
            line-height:1.2;
        }
        section.tableau .card-img-container{
            width:55px;
            height:55px;
            margin:0 auto;
            border-radius:50%;
            overflow:hidden;
            border:2px solid #00C201;
        }
        section.tableau .card-img-container img{
            width:100%;
            height:100%;
            object-fit:cover;
        }
        .card-body{
            padding:5px 0 0;
        }
        .info-row{
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:6px;
            /* padding-bottom:5px; */
            padding-bottom:16px;
            /* border-bottom:1px solid rgba(0,194,1,0.3); */
        }
        .info-label{
            font-weight:bold;
            color:#0EA603!important;
            flex:1;
            font-size:16px;
            white-space:nowrap;
        }
        .info-value{
            flex:2;
            text-align:right;
            font-size:16px;
            color:#fff!important;
        }
        .info-value.ecole-value{
            display:-webkit-box;
            -webkit-line-clamp:2;
            -webkit-box-orient:vertical;
            overflow:hidden;
            text-overflow:ellipsis;
            line-height:1.2;
        }
        .statut-badge{
            padding:3px 8px;
            border-radius:8px;
            font-size:16px;
            font-weight:bold;
        }
        .statut-termine{
            background-color:#2ecc71;
            color:white!important;
        }
        .statut-en_cours{
            background-color:#3498db;
            color:white!important;
        }
        .statut-abandon{
            background-color:#e74c3c;
            color:white!important;
        }
        .stars-container{
            display:flex;
            gap:0;
            justify-content:flex-end;
        }
        .stars-container svg{
            width:12px!important;
            height:12px!important;
        }
        .pagination{
            display:flex;
            justify-content:center;
            margin-top:30px;
            padding:15px;
        }
        .pagination a,
        .pagination span{
            color:#fff;
            padding:6px 12px;
            text-decoration:none;
            margin:0 3px;
            border-radius:6px;
            background-color:#011C15;
            border:2px solid #00C201;
            transition:all 0.3s ease;
            font-size:13px;
            font-weight:500;
        }
        .pagination a:hover{
            background-color:#0EA603;
            color:#011C15;
        }
        .pagination .current{
            background-color:#0EA603;
            color:#011C15!important;
            font-weight:bold;
        }
        .pagination .disabled{
            background-color:rgba(1,28,21,0.5);
            color:rgba(255,255,255,0.5)!important;
            border-color:rgba(0,194,1,0.3);
            cursor:not-allowed;
        }
        .text-center.py-4{
            padding:50px 15px;
            text-align:center;
        }
        .text-center.py-4 h3{
            color:#0EA603;
            font-size:28px;
            margin-bottom:15px;
        }
        .text-center.py-4 p{
            color:#fff;
            font-size:16px;
            max-width:500px;
            margin:0 auto;
            line-height:1.5;
        }
        .w-100{
            width:100%;
        }
        @media(max-width:1200px){
            section.tableau h1.important{font-size:36px;}
            .col-xl-3{flex:0 0 33.333333%;max-width:33.333333%;}
            section.tableau .card{min-height:230px;}
        }
        @media(max-width:992px){
            section.tableau{padding:50px 10px 25px;}
            section.tableau h1.important{font-size:32px;margin-bottom:30px;}
            .col-xl-3,.col-lg-4{flex:0 0 50%;max-width:50%;}
            section.tableau .card{min-height:220px;margin-bottom:16px;}
            section.tableau .card h5.card-title{font-size:14px;}
            .card-img-container{width:50px;height:50px;}
        }
        @media(max-width:768px){
            section.tableau{padding:40px 8px 20px;}
            section.tableau h1.important{font-size:28px;margin-bottom:25px;}
            .col-xl-3,.col-lg-4,.col-md-6{flex:0 0 50%;max-width:50%;}
            section.tableau .card{min-height:210px;margin-bottom:12px;padding:8px;}
            section.tableau .card h5.card-title{font-size:13px;margin:10px 0;}
            .card-img-container{width:45px;height:45px;}
            .info-row{margin-bottom:5px;padding-bottom:4px;}
            .info-label,.info-value{font-size:9px;}
        }
        @media(max-width:576px){
            section.tableau{padding:30px 5px 15px;}
            section.tableau h1.important{font-size:24px;margin-bottom:20px;}
            .col-xl-3,.col-lg-4,.col-md-6{flex:0 0 100%;max-width:100%;padding:6px;}
            section.tableau .card{min-height:200px;margin-bottom:10px;padding:6px;}
            section.tableau .card h5.card-title{font-size:12px;margin:8px 0;}
            .card-img-container{width:40px;height:40px;}
            .info-row{margin-bottom:4px;padding-bottom:3px;}
            .info-label,.info-value{font-size:8px;}
        }
        @keyframes fadeInUp{
            from{opacity:0;transform:translateY(30px);}
            to{opacity:1;transform:translateY(0);}
        }
        .card{
            animation:fadeInUp 0.6s ease-out forwards;
            opacity:0;
        }
        .col-xl-3:nth-child(1) .card{animation-delay:0.1s;}
        .col-xl-3:nth-child(2) .card{animation-delay:0.2s;}
        .col-xl-3:nth-child(3) .card{animation-delay:0.3s;}
        .col-xl-3:nth-child(4) .card{animation-delay:0.4s;}
    </style>
</head>
<body>
    <main class="container-fluid">
        <section class="container-fluid tableau">
            <h1 class="important text-center">Stagiaires</h1>
            
            <?php if (empty($stagiaires)): ?>
                <div class="text-center py-4">
                    <h3>Aucun stagiaire n'a été ajouté pour le moment.</h3>
                    <p>Les stagiaires apparaîtront ici une fois ajoutés via le panneau d'administration.</p>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($stagiaires as $index => $stagiaire): ?>
                        <?php 
                        $nom_complet = getNomComplet($stagiaire);
                        $ecole = $stagiaire['ecole'] ?? 'École non spécifiée';
                        $statut = $stagiaire['statut'] ?? 'termine';
                        $date_debut = $stagiaire['date_debut'] ?? '';
                        $date_fin = $stagiaire['date_fin'] ?? '';
                        $performance = $stagiaire['performance'] ?? 0;
                        
                        $photo = 'assets/images/default-avatar.jpg';
                        if (isset($stagiaire['photo']) && !empty($stagiaire['photo'])) {
                            $photo_path = $stagiaire['photo'];
                            if (file_exists($photo_path)) {
                                $photo = $photo_path;
                            } elseif (file_exists('assets/images/Stagiaire/' . basename($photo_path))) {
                                $photo = 'assets/images/Stagiaire/' . basename($photo_path);
                            }
                        }
                        ?>
                        
                        <div class="col-xl-3 col-lg-4 col-md-6 mb-3">
                            <div class="card stagiaire-card h-100">
                                <div class="card-img-container">
                                    <img src="<?php echo htmlspecialchars($photo); ?>" class="card-img-profile" alt="<?php echo htmlspecialchars($nom_complet); ?>" onerror="this.src='assets/images/default-avatar.jpg'">
                                </div>
                                <h5 class="card-title text-center"><?php echo htmlspecialchars($nom_complet); ?></h5>
                                <div class="card-body">
                                    <div class="info-row">
                                        <div class="info-label">École:</div>
                                        <div class="info-value ecole-value"><?php echo htmlspecialchars($ecole); ?></div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">Statut:</div>
                                        <div class="info-value">
                                            <span class="statut-badge statut-<?php echo $statut; ?>">
                                                <?php 
                                                if ($statut == 'termine') echo 'Terminé';
                                                elseif ($statut == 'en_cours') echo 'En cours';
                                                else echo 'Abandonné';
                                                ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">Période:</div>
                                        <div class="info-value">
                                            <?php if (!empty($date_debut)): ?>
                                                <?php echo date('d/m/Y', strtotime($date_debut)); ?>
                                            <?php endif; ?>
                                            <?php if (!empty($date_fin)): ?>
                                                -<?php echo date('d/m/Y', strtotime($date_fin)); ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">Performance:</div>
                                        <div class="info-value">
                                            <div class="stars-container">
                                                <?php echo generateStars($performance); ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>">&laquo;Précédent</a>
                        <?php else: ?>
                            <span class="disabled">&laquo;Précédent</span>
                        <?php endif; ?>
                        
                        <?php 
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        if ($start_page > 1) {
                            echo '<a href="?page=1">1</a>';
                            if ($start_page > 2) echo '<span>...</span>';
                        }
                        
                        for ($i = $start_page; $i <= $end_page; $i++):
                            if ($i == $page): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            <?php endif;
                        endfor;
                        
                        if ($end_page < $total_pages) {
                            if ($end_page < $total_pages - 1) echo '<span>...</span>';
                            echo '<a href="?page=' . $total_pages . '">' . $total_pages . '</a>';
                        }
                        ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page + 1; ?>">Suivant&raquo;</a>
                        <?php else: ?>
                            <span class="disabled">Suivant&raquo;</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </main>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const images = document.querySelectorAll('.card-img-profile');
            images.forEach(img => {
                if (!img.hasAttribute('onerror')) {
                    img.setAttribute('onerror', "this.src='assets/images/default-avatar.jpg'");
                }
            });
            
            document.querySelectorAll('.ecole-value').forEach(function(el) {
                const text = el.textContent;
                if (text.length > 30) {
                    const shortened = text.substring(0, 27) + '...';
                    el.textContent = shortened;
                }
            });
            
            document.querySelectorAll('.card-title').forEach(function(el) {
                const text = el.textContent;
                if (text.length > 25) {
                    const shortened = text.substring(0, 22) + '...';
                    el.textContent = shortened;
                }
            });
        });
    </script>
</body>
</html>