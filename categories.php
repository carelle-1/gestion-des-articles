<?php
// categories.php - Page principale des catégories (4 premières catégories)
require_once 'conn.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Récupérer les 4 premières catégories actives
    $queryCategories = "SELECT * FROM categories WHERE statut = 'active' ORDER BY date_creation DESC LIMIT 4";
    $stmtCategories = $pdo->prepare($queryCategories);
    $stmtCategories->execute();
    $first_categories = $stmtCategories->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer le nombre total de catégories pour l'affichage
    $queryTotal = "SELECT COUNT(*) as total FROM categories WHERE statut = 'active'";
    $stmtTotal = $pdo->prepare($queryTotal);
    $stmtTotal->execute();
    $totalResult = $stmtTotal->fetch(PDO::FETCH_ASSOC);
    $total_categories = $totalResult['total'];
    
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
    <title>Catégories d'Articles | Ghostroar</title>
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
        }
        
        .page-title {
            font-size: 48px;
            font-weight: 800;
            color: #2c3e50;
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
            background: linear-gradient(90deg, #0ea603, #0cc20e);
            border-radius: 2px;
        }
        
        .page-subtitle {
            color: #666;
            font-size: 20px;
            max-width: 700px;
            margin: 25px auto 0;
        }
        
        /* Section des 4 premières catégories */
        .featured-categories {
            padding: 40px 0 80px;
        }
        
        .featured-title {
            text-align: center;
            margin-bottom: 50px;
            font-size: 32px;
            font-weight: 700;
            color: #2c3e50;
            position: relative;
        }
        
        .featured-title:after {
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
        
        /* Grille des 4 catégories */
        .featured-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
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
            transform: translateY(-20px) scale(1.03);
            box-shadow: 0 25px 60px rgba(0,0,0,0.15);
        }
        
        /* En-tête de la carte avec image */
        .category-header {
            height: 200px;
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
            font-size: 80px;
            color: white;
            opacity: 0.9;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        
        /* Badge de catégorie */
        .category-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background: white;
            color: #2c3e50;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            z-index: 4;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        /* Contenu de la carte */
        .category-content {
            padding: 30px;
            text-align: center;
            position: relative;
            z-index: 5;
            background: white;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        
        .category-name {
            font-size: 18px;
            font-weight: 800;
            margin-bottom: 15px;
            color: #2c3e50;
            line-height: 1.3;
            min-height: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .category-description {
            color: #666;
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 25px;
            flex-grow: 1;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            min-height: 76px;
        }
        
        .category-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            color: white;
            padding: 12px 24px;
            border-radius: 30px;
            font-size: 15px;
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
            font-size: 14px;
            transition: transform 0.3s ease;
        }
        
        .category-card:hover .category-action i {
            transform: translateX(3px);
        }
        
        /* Bouton Voir toutes les catégories */
        .all-categories-btn-container {
            text-align: center;
            margin-top: 40px;
            padding: 40px 0;
        }
        
        .all-categories-btn {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            color: white;
            padding: 18px 36px;
            border: none;
            border-radius: 50px;
            font-size: 17px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 10px 25px rgba(14, 166, 3, 0.3);
            position: relative;
            overflow: hidden;
            text-transform: uppercase;
            letter-spacing: 1px;
            text-decoration: none;
        }
        
        .all-categories-btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(14, 166, 3, 0.4);
            background: linear-gradient(135deg, #0cc20e, #0ea603);
            color: white;
        }
        
        .all-categories-btn .btn-icon {
            transition: transform 0.3s ease;
        }
        
        .all-categories-btn:hover .btn-icon {
            transform: translateY(2px);
        }
        
        /* Message si peu de catégories */
        .no-more-categories {
            text-align: center;
            margin: 50px 0;
            padding: 40px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            display: <?php echo ($total_categories <= 4) ? 'block' : 'none'; ?>;
        }
        
        .no-more-categories i {
            font-size: 70px;
            color: #0ea603;
            margin-bottom: 20px;
            opacity: 0.8;
        }
        
        .no-more-categories h3 {
            font-size: 28px;
            color: #2c3e50;
            margin-bottom: 15px;
        }
        
        .no-more-categories p {
            color: #666;
            font-size: 18px;
            max-width: 600px;
            margin: 0 auto;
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
            .featured-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 25px;
            }
            
            .category-name {
                font-size: 24px;
                min-height: 60px;
            }
            
            .category-description {
                font-size: 15px;
                min-height: 72px;
                -webkit-line-clamp: 3;
            }
        }
        
        @media (max-width: 992px) {
            .page-title {
                font-size: 40px;
            }
            
            .page-subtitle {
                font-size: 18px;
                padding: 0 20px;
            }
            
            .featured-title {
                font-size: 28px;
            }
            
            .category-name {
                font-size: 22px;
                min-height: 55px;
            }
        }
        
        @media (max-width: 768px) {
            .featured-grid {
                grid-template-columns: 1fr;
                max-width: 500px;
                margin: 0 auto;
                gap: 20px;
            }
            
            .category-header {
                height: 180px;
            }
            
            .page-title {
                font-size: 32px;
            }
            
            .page-subtitle {
                font-size: 16px;
            }
            
            .featured-title {
                font-size: 24px;
            }
            
            .category-name {
                font-size: 22px;
                min-height: 50px;
            }
            
            .category-description {
                font-size: 15px;
                min-height: 68px;
                -webkit-line-clamp: 3;
            }
            
            .all-categories-btn {
                padding: 15px 30px;
                font-size: 16px;
                width: 100%;
                max-width: 300px;
                justify-content: center;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 0 15px;
            }
            
            .page-header {
                padding: 40px 0 30px;
            }
            
            .featured-categories {
                padding: 30px 0 40px;
            }
            
            .category-content {
                padding: 25px;
            }
            
            .category-name {
                font-size: 20px;
                min-height: 45px;
            }
            
            .category-description {
                font-size: 14px;
                min-height: 60px;
                -webkit-line-clamp: 3;
            }
            
            .category-action {
                padding: 10px 20px;
                font-size: 14px;
            }
            
            .no-more-categories {
                padding: 30px 20px;
            }
            
            .no-more-categories i {
                font-size: 50px;
            }
            
            .no-more-categories h3 {
                font-size: 22px;
            }
            
            .no-more-categories p {
                font-size: 16px;
            }
        }
        /* .headers1{
            padding: 60px 0 40px;
            text-align: center;
            background: linear-gradient(135deg, #0ea603, #0cc20e);
            margin: 0 -20px;
            color: white
        } */
    </style>
</head>
<body>

 <div class="headers1"></div>
    <div class="container">
        <section class="featured-categories">
            <h2 class="featured-title">Catégories d'articles</h2>
            
            <div class="featured-grid">
                <?php if (count($first_categories) > 0): ?>
                    <?php foreach ($first_categories as $index => $categorie): ?>
                    <a href="categorie_detail.php?categorie=<?php echo $categorie['id']; ?>" 
                       class="category-card" 
                       style="animation: fadeInUp 0.8s ease <?php echo $index * 0.2; ?>s both;">
                        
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
                <?php else: ?>
                    <div style="grid-column: 1 / -1; text-align: center; padding: 60px;">
                        <i class="fas fa-folder-open" style="font-size: 60px; color: #ccc; margin-bottom: 20px;"></i>
                        <h3 style="color: #666;">Aucune catégorie disponible</h3>
                        <p style="color: #888;">Les catégories seront bientôt disponibles.</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Bouton pour voir toutes les catégories -->
            <?php if ($total_categories > 4): ?>
            <div class="all-categories-btn-container">
                <a href="all_categories.php" class="all-categories-btn">
                    <span class="btn-text">Voir toutes les catégories (<?php echo $total_categories; ?>)</span>
                    <span class="btn-icon">
                        <i class="fas fa-chevron-right"></i>
                    </span>
                </a>
            </div>
            <?php endif; ?>
        </section>
        
        <!-- Message si pas d'autres catégories -->
        <?php if ($total_categories <= 4 && $total_categories > 0): ?>
        <!--<div class="no-more-categories">-->
        <!--    <i class="fas fa-check-circle"></i>-->
        <!--    <h3>Toutes nos catégories sont affichées</h3>-->
        <!--    <p>-->
        <!--        Vous avez accès à l'ensemble de nos catégories d'articles. -->
        <!--        Explorez-les pour découvrir du contenu passionnant adapté à vos centres d'intérêt !-->
        <!--    </p>-->
        <!--</div>-->
        <?php endif; ?>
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