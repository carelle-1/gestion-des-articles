<?php
// all_categories.php - Page avec toutes les catégories
require_once 'conn.php';

// Définir le nombre de catégories par page
$categories_par_page = 12;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $categories_par_page;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Récupérer toutes les catégories actives
    $queryAll = "SELECT * FROM categories WHERE statut = 'active' ORDER BY date_creation DESC";
    $stmtAll = $pdo->prepare($queryAll);
    $stmtAll->execute();
    $all_categories = $stmtAll->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer les catégories pour la page actuelle
    $queryPage = "SELECT * FROM categories WHERE statut = 'active' ORDER BY date_creation DESC LIMIT :limit OFFSET :offset";
    $stmtPage = $pdo->prepare($queryPage);
    $stmtPage->bindValue(':limit', $categories_par_page, PDO::PARAM_INT);
    $stmtPage->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmtPage->execute();
    $categories = $stmtPage->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculer le nombre total de pages
    $total_categories = count($all_categories);
    $total_pages = ceil($total_categories / $categories_par_page);
    
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    <title>Toutes les Catégories | Ghostroar</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Reset et styles de base */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            color: #333;
            min-height: 100vh;
            line-height: 1.6;
        }
        
        /* Container principal */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* En-tête de page */
        .page-header {
            padding: 60px 0 40px;
            text-align: center;
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            margin: 0 -20px;
            color: white;
        }
        .headers1{
            padding: 60px 0 40px;
            text-align: center;
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            margin: 0 -20px;
            color: white
        }
        
        .page-header-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .page-title {
            font-size: 48px;
            font-weight: 800;
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
        }
        
        .page-title:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: white;
            border-radius: 2px;
        }
        
        .page-subtitle {
            font-size: 20px;
            max-width: 700px;
            margin: 25px auto 0;
            opacity: 0.9;
        }
        
        .total-count {
            background: rgba(255, 255, 255, 0.2);
            padding: 8px 20px;
            border-radius: 30px;
            display: inline-block;
            margin-top: 20px;
            font-weight: 600;
        }
        
        /* Bouton retour */
        .back-btn-container {
            padding: 30px 0 20px;
        }
        
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: #2c3e50;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 30px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .back-btn:hover {
            background: #1a252f;
            transform: translateX(-5px);
        }
        
        /* Section des catégories */
        .all-categories-section {
            padding: 40px 0 80px;
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 50px;
            font-size: 32px;
            font-weight: 700;
            color: #2c3e50;
            position: relative;
        }
        
        .section-title:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: linear-gradient(90deg, #0ea603, #0cc20e);
            border-radius: 2px;
        }
        
        /* Grille des catégories */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 60px;
        }
        
        /* Carte de catégorie */
        .category-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 40px rgba(0,0,0,0.1);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            text-decoration: none;
            color: #333;
            display: flex;
            flex-direction: column;
            position: relative;
            border: 1px solid rgba(0,0,0,0.08);
            height: 100%;
        }
        
        .category-card:hover {
            transform: translateY(-15px) scale(1.03);
            box-shadow: 0 25px 60px rgba(0,0,0,0.15);
        }
        
        /* En-tête de la carte avec image */
        .category-header {
            height: 180px;
            position: relative;
            overflow: hidden;
            flex-shrink: 0;
        }
        
        .category-color-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0.3;
            z-index: 1;
        }
        
        .category-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 2;
        }
        
        .category-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
        }
        
        .category-card:hover .category-image img {
            transform: scale(1.1);
        }
        
        /* Icône de secours */
        .placeholder-icon {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 3;
        }
        
        .placeholder-icon i {
            font-size: 60px;
            color: white;
            opacity: 0.9;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        
        /* Badge de catégorie */
        .category-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: white;
            color: #2c3e50;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            z-index: 4;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        /* Contenu de la carte */
        .category-content {
            padding: 25px;
            text-align: center;
            position: relative;
            z-index: 5;
            background: white;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        
        .category-name {
            font-size: 20px;
            font-weight: 800;
            margin-bottom: 12px;
            color: #2c3e50;
            line-height: 1.3;
            min-height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .category-description {
            color: #666;
            font-size: 15px;
            line-height: 1.5;
            margin-bottom: 20px;
            flex-grow: 1;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            min-height: 68px;
        }
        
        .category-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            color: white;
            padding: 10px 20px;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: auto;
        }
        
        .category-card:hover .category-action {
            background: linear-gradient(135deg, #0cc20e, #0ea603);
            transform: translateX(5px);
        }
        
        .category-action i {
            font-size: 13px;
            transition: transform 0.3s ease;
        }
        
        .category-card:hover .category-action i {
            transform: translateX(3px);
        }
        
        /* Pagination */
        .pagination-container {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 20px;
            margin-top: 60px;
            padding: 30px 0;
            border-top: 1px solid #eee;
        }
        
        .pagination {
            display: flex;
            gap: 8px;
        }
        
        .page-item {
            list-style: none;
        }
        
        .page-link {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: white;
            color: #2c3e50;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .page-link:hover {
            background: #f8f9fa;
            transform: translateY(-3px);
        }
        
        .page-link.active {
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            color: white;
        }
        
        .page-link.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .page-link.disabled:hover {
            transform: none;
            background: white;
        }
        
        .pagination-info {
            color: #666;
            font-size: 16px;
            margin: 0 20px;
        }
        
        /* Message si aucune catégorie */
        .no-categories {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            margin: 40px 0;
        }
        
        .no-categories i {
            font-size: 80px;
            color: #ccc;
            margin-bottom: 20px;
        }
        
        .no-categories h3 {
            font-size: 28px;
            color: #666;
            margin-bottom: 15px;
        }
        
        .no-categories p {
            color: #888;
            font-size: 18px;
            max-width: 600px;
            margin: 0 auto 30px;
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(40px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Responsive */
        @media (max-width: 1200px) {
            .categories-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }
        }
        
        @media (max-width: 992px) {
            .page-title {
                font-size: 40px;
            }
            
            .page-subtitle {
                font-size: 18px;
            }
            
            .section-title {
                font-size: 28px;
            }
            
            .categories-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            }
        }
        
        @media (max-width: 768px) {
            .categories-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 20px;
            }
            
            .page-title {
                font-size: 32px;
            }
            
            .page-subtitle {
                font-size: 16px;
                padding: 0 10px;
            }
            
            .section-title {
                font-size: 24px;
            }
            
            .category-header {
                height: 160px;
            }
            
            .category-name {
                font-size: 18px;
                min-height: 45px;
            }
            
            .category-description {
                font-size: 14px;
                min-height: 63px;
            }
            
            .pagination {
                flex-wrap: wrap;
                justify-content: center;
            }
        }
        
        @media (max-width: 576px) {
            .categories-grid {
                grid-template-columns: 1fr;
                max-width: 400px;
                margin: 0 auto;
            }
            
            .category-header {
                height: 180px;
            }
            
            .page-title {
                font-size: 28px;
            }
            
            .total-count {
                font-size: 14px;
            }
            
            .pagination-container {
                flex-direction: column;
                gap: 15px;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 0 15px;
            }
            
            .page-header {
                padding: 40px 0 30px;
            }
            
            .all-categories-section {
                padding: 30px 0 50px;
            }
            
            .category-content {
                padding: 20px;
            }
            
            .category-name {
                font-size: 17px;
                min-height: 40px;
            }
            
            .category-description {
                font-size: 13px;
                min-height: 58px;
            }
            
            .no-categories {
                padding: 50px 20px;
            }
            
            .no-categories i {
                font-size: 60px;
            }
            
            .no-categories h3 {
                font-size: 22px;
            }
        }
    </style>
</head>
<body>

<!-- En-tête de la page -->
 <div class="headers1"></div>
        <!-- Section de toutes les catégories -->
        <section class="all-categories-section">
            <h2 class="section-title">Nos Catégories</h2>
            
            <?php if (count($categories) > 0): ?>
                <div class="categories-grid">
                    <?php foreach ($categories as $index => $categorie): ?>
                    <a href="categorie_detail.php?categorie=<?php echo $categorie['id']; ?>" 
                       class="category-card" 
                       style="animation: fadeInUp 0.8s ease <?php echo $index * 0.1; ?>s both;">
                        
                        <!-- En-tête avec image -->
                        <div class="category-header">
                            <!-- Overlay de couleur -->
                            <div class="category-color-overlay" style="background: <?php echo $categorie['couleur']; ?>;"></div>
                            
                            <!-- Image de la catégorie -->
                            <div class="category-image">
                                <?php if (!empty($categorie['image_path'])): ?>
                                    <img src="<?php echo htmlspecialchars($categorie['image_path']); ?>" 
                                         alt="<?php echo htmlspecialchars($categorie['nom']); ?>"
                                         loading="lazy"
                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <?php endif; ?>
                                
                                <!-- Icône de secours -->
                                <div class="placeholder-icon" style="<?php echo empty($categorie['image_path']) ? 'display: flex;' : 'display: none;'; ?>">
                                    <?php 
                                    // Icône par défaut selon le nom de la catégorie
                                    $icon = 'fas fa-newspaper';
                                    $nom = strtolower($categorie['nom']);
                                    if (strpos($nom, 'technologie') !== false || strpos($nom, 'tech') !== false) $icon = 'fas fa-laptop-code';
                                    elseif (strpos($nom, 'santé') !== false || strpos($nom, 'sante') !== false || strpos($nom, 'sant') !== false) $icon = 'fas fa-heartbeat';
                                    elseif (strpos($nom, 'éducation') !== false || strpos($nom, 'education') !== false) $icon = 'fas fa-graduation-cap';
                                    elseif (strpos($nom, 'divertissement') !== false) $icon = 'fas fa-film';
                                    elseif (strpos($nom, 'sport') !== false) $icon = 'fas fa-running';
                                    elseif (strpos($nom, 'politique') !== false) $icon = 'fas fa-landmark';
                                    elseif (strpos($nom, 'économie') !== false || strpos($nom, 'economie') !== false) $icon = 'fas fa-chart-line';
                                    elseif (strpos($nom, 'culture') !== false) $icon = 'fas fa-theater-masks';
                                    elseif (strpos($nom, 'voyage') !== false) $icon = 'fas fa-plane';
                                    elseif (strpos($nom, 'cuisine') !== false || strpos($nom, 'food') !== false) $icon = 'fas fa-utensils';
                                    elseif (strpos($nom, 'mode') !== false) $icon = 'fas fa-tshirt';
                                    elseif (strpos($nom, 'musique') !== false) $icon = 'fas fa-music';
                                    elseif (strpos($nom, 'art') !== false) $icon = 'fas fa-palette';
                                    elseif (strpos($nom, 'science') !== false) $icon = 'fas fa-flask';
                                    elseif (strpos($nom, 'histoire') !== false) $icon = 'fas fa-landmark';
                                    elseif (strpos($nom, 'nature') !== false) $icon = 'fas fa-leaf';
                                    ?>
                                    <i class="<?php echo $icon; ?>"></i>
                                </div>
                            </div>
                            
                            <!-- Badge de catégorie -->
                            <span class="category-badge" style="background: <?php echo $categorie['couleur']; ?>; color: white;">
                                <?php echo htmlspecialchars($categorie['nom']); ?>
                            </span>
                        </div>
                        
                        <!-- Contenu -->
                        <div class="category-content">
                            <h3 class="category-name"><?php echo htmlspecialchars($categorie['nom']); ?></h3>
                            <p class="category-description">
                                <?php echo htmlspecialchars($categorie['description']); ?>
                            </p>
                            <span class="category-action">
                                Explorer <i class="fas fa-arrow-right"></i>
                            </span>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination-container">
                    <?php if ($page > 1): ?>
                        <a href="all_categories.php?page=<?php echo $page - 1; ?>" class="back-btn">
                            <i class="fas fa-chevron-left"></i> Page précédente
                        </a>
                    <?php endif; ?>
                    
                    <div class="pagination">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                <li class="page-item">
                                    <a href="all_categories.php?page=<?php echo $i; ?>" 
                                       class="page-link <?php echo ($i == $page) ? 'active' : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                <li class="page-item">
                                    <span class="page-link disabled">...</span>
                                </li>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                    
                    <div class="pagination-info">
                        Page <?php echo $page; ?> sur <?php echo $total_pages; ?>
                    </div>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="all_categories.php?page=<?php echo $page + 1; ?>" class="back-btn">
                            Page suivante <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="no-categories">
                    <i class="fas fa-folder-open"></i>
                    <h3>Aucune catégorie disponible</h3>
                    <p>Il n'y a actuellement aucune catégorie d'articles disponibles. Revenez plus tard !</p>
                    <a href="categories.php" class="back-btn">
                        <i class="fas fa-arrow-left"></i>
                        Retour à la page d'accueil
                    </a>
                </div>
            <?php endif; ?>
        </section>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Gestion des erreurs de chargement d'images
        const categoryImages = document.querySelectorAll('.category-image img');
        categoryImages.forEach(img => {
            img.addEventListener('error', function() {
                // Cacher l'image et afficher l'icône
                this.style.display = 'none';
                const placeholder = this.nextElementSibling;
                if (placeholder && placeholder.classList.contains('placeholder-icon')) {
                    placeholder.style.display = 'flex';
                }
            });
        });
        
        // Effet de survol amélioré
        const allCards = document.querySelectorAll('.category-card');
        allCards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                const action = this.querySelector('.category-action');
                if (action) {
                    action.style.transform = 'translateX(5px)';
                }
            });
            
            card.addEventListener('mouseleave', function() {
                const action = this.querySelector('.category-action');
                if (action) {
                    action.style.transform = 'translateX(0)';
                }
            });
        });
    });
    </script>
</body>
</html>