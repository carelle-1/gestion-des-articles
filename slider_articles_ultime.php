<?php
// slider_articles_ultime.php - SOLUTION COMPLÈTE
// $host = 'localhost';
// $dbname = 'article_publication';
// $username = 'root';
// $password = '';

require_once 'conn.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // SOLUTION : Récupérer TOUS les fichiers disponibles et les faire correspondre
    $uploadDir = 'uploads/images/';
    $fichiersDisponibles = [];
    
    if (is_dir($uploadDir)) {
        $files = scandir($uploadDir);
        foreach ($files as $file) {
            if ($file != '.' && $file != '..') {
                $fichiersDisponibles[] = $file;
            }
        }
    }
    
    // Requête pour récupérer les articles avec leurs médias
    $query = "
        SELECT 
            a.id,
            a.titre,
            a.description,
            a.contenu,
            a.date_publication_reelle,
            m.nom_fichier,
            m.id as media_id
        FROM articles a
        LEFT JOIN medias m ON a.id = m.id_article
        WHERE a.statut = 'publié'
        GROUP BY a.id
        ORDER BY a.date_publication_reelle DESC
        LIMIT 3
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Améliorer les articles avec les images CORRECTES
    $articlesAmeliores = [];
    
    foreach ($articles as $article) {
        $imageTrouvee = null;
        
        // 1. Essayer avec le nom dans la base
        if (!empty($article['nom_fichier']) && in_array($article['nom_fichier'], $fichiersDisponibles)) {
            $imageTrouvee = $article['nom_fichier'];
        } 
        // 2. Chercher par correspondance de timestamp
        else {
            $articleTimestamp = strtotime($article['date_publication_reelle']);
            
            foreach ($fichiersDisponibles as $fichier) {
                // Extraire le timestamp du nom de fichier (format: xxx_1764588366.jpg)
                if (preg_match('/_(\d{10})\./', $fichier, $matches)) {
                    $fileTimestamp = $matches[1];
                    
                    // Si les timestamps sont proches (±1 jour)
                    if (abs($fileTimestamp - $articleTimestamp) < 86400) {
                        $imageTrouvee = $fichier;
                        break;
                    }
                }
            }
            
            // 3. Si pas trouvé, prendre le premier fichier disponible
            if (!$imageTrouvee && !empty($fichiersDisponibles)) {
                $imageTrouvee = $fichiersDisponibles[0];
            }
        }
        
        $articlesAmeliores[] = [
            'id' => $article['id'],
            'titre' => $article['titre'],
            'description' => $article['description'],
            'contenu' => $article['contenu'],
            'image' => $imageTrouvee,
            'image_path' => $imageTrouvee ? 'uploads/images/' . $imageTrouvee : null
        ];
    }
    
    $articles = $articlesAmeliores;
    
} catch(PDOException $e) {
    echo "Erreur de connexion : " . $e->getMessage();
    $articles = [];
}
?>

<!-- Section Slider des Articles - VERSION ULTIME -->
<section class="articles-slider-section">
    <div class="container">
        <div class="section-title">
            <h2>Nos Derniers Articles</h2>
            <p>Découvrez nos dernières publications et actualités</p>
        </div>
        
        <?php if (!empty($articles)): ?>
        <div class="articles-slider-container">
            <!-- Navigation buttons -->
            <div class="slider-nav slider-prev">
                <i class="fas fa-chevron-left"></i>
            </div>
            
            <div class="slider-nav slider-next">
                <i class="fas fa-chevron-right"></i>
            </div>
            
            <!-- Swiper container -->
            <div class="swiper swiper-articles">
                <div class="swiper-wrapper">
                    <?php foreach ($articles as $article): ?>
                    <div class="swiper-slide">
                        <div class="article-slide">
                            <div class="article-image">
                                <?php if (!empty($article['image'])): ?>
                                    <img src="<?php echo $article['image_path']; ?>" 
                                         alt="<?php echo htmlspecialchars($article['titre']); ?>"
                                         loading="lazy"
                                         onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 400 250\"%3E%3Crect width=\"400\" height=\"250\" fill=\"%23f5f5f5\"%3E%3C/rect%3E%3Ctext x=\"200\" y=\"125\" font-family=\"Arial\" font-size=\"16\" fill=\"%23999\" text-anchor=\"middle\" dominant-baseline=\"middle\"%3E<?php echo urlencode(substr($article['titre'], 0, 20)); ?>%3C/text%3E%3C/svg%3E';">
                                <?php else: ?>
                                    <!-- Image par défaut SVG -->
                                    <div class="default-image-content">
                                        <i class="fas fa-newspaper"></i>
                                        <h4><?php echo htmlspecialchars(substr($article['titre'], 0, 30)); ?></h4>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="article-content">
                                <h3><?php echo htmlspecialchars($article['titre']); ?></h3>
                                <div class="article-excerpt">
                                    <?php 
                                    $excerpt = '';
                                    if (!empty($article['description'])) {
                                        $excerpt = $article['description'];
                                    } else if (!empty($article['contenu'])) {
                                        $excerpt = strip_tags($article['contenu']);
                                    }
                                    
                                    $excerpt = htmlspecialchars($excerpt);
                                    if (strlen($excerpt) > 150) {
                                        echo substr($excerpt, 0, 150) . '...';
                                    } else {
                                        echo $excerpt;
                                    }
                                    ?>
                                </div>
                                <a href="article.php?id=<?php echo $article['id']; ?>" class="read-more-btn">
                                    En savoir plus
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <div class="swiper-pagination"></div>
            </div>
        </div>
        <?php else: ?>
        <div class="text-center py-5">
            <p>Aucun article disponible pour le moment.</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<script>
// Initialisation SIMPLIFIÉE et ROBUSTE
document.addEventListener('DOMContentLoaded', function() {
    try {
        const swiperArticles = new Swiper('.swiper-articles', {
            slidesPerView: 1,
            spaceBetween: 30,
            loop: true,
            autoplay: {
                delay: 5000,
                disableOnInteraction: false,
            },
            pagination: {
                el: '.swiper-pagination',
                clickable: true,
            },
            breakpoints: {
                640: { slidesPerView: 1, spaceBetween: 20 },
                768: { slidesPerView: 2, spaceBetween: 30 },
                1024: { slidesPerView: 3, spaceBetween: 30 },
            },
            navigation: {
                nextEl: '.slider-next',
                prevEl: '.slider-prev',
            },
        });
        
        // Gestion des erreurs d'images
        document.querySelectorAll('.article-image img').forEach(img => {
            img.onerror = function() {
                console.log('Image non chargée:', this.src);
                // Remplacer par SVG
                const title = this.alt.substring(0, 20);
                this.src = `data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 250"%3E%3Crect width="400" height="250" fill="%23f5f5f5"%3E%3C/rect%3E%3Ctext x="200" y="125" font-family="Arial" font-size="16" fill="%23999" text-anchor="middle" dominant-baseline="middle"%3E${encodeURIComponent(title)}%3C/text%3E%3C/svg%3E`;
            };
        });
        
    } catch (error) {
        console.error('Erreur Swiper:', error);
    }
});
</script>

<style>
/* Style ULTIME pour le slider d'articles */
.articles-slider-section {
    padding: 80px 0;
    background-color: #f8f9fa;
}

.articles-slider-section .section-title {
    text-align: center;
    margin-bottom: 50px;
}

.articles-slider-section .section-title h2 {
    font-size: 36px;
    font-weight: 700;
    color: #333;
    margin-bottom: 15px;
}

.articles-slider-section .section-title p {
    color: #666;
    font-size: 18px;
    max-width: 600px;
    margin: 0 auto;
}

/* Slider container */
.articles-slider-container {
    position: relative;
    padding: 0 50px;
}

/* Article card */
.article-slide {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
    height: 100%;
    display: flex;
    flex-direction: column;
    margin-bottom: 20px;
}

.article-slide:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.15);
}

.article-image {
    height: 250px;
    overflow: hidden;
    position: relative;
    background: linear-gradient(135deg, #0ea603, #0d9502);
    display: flex;
    align-items: center;
    justify-content: center;
}

.article-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.article-slide:hover .article-image img {
    transform: scale(1.05);
}

/* Image par défaut */
.default-image-content {
    text-align: center;
    color: white;
    padding: 20px;
}

.default-image-content i {
    font-size: 60px;
    margin-bottom: 15px;
    display: block;
}

.default-image-content h4 {
    font-size: 18px;
    font-weight: 600;
    margin: 0;
    line-height: 1.4;
}

.article-content {
    padding: 25px;
    flex-grow: 1;
    display: flex;
    flex-direction: column;
}

.article-content h3 {
    font-size: 22px;
    font-weight: 600;
    color: #333;
    margin-bottom: 15px;
    line-height: 1.4;
}

.article-excerpt {
    color: #666;
    font-size: 16px;
    line-height: 1.6;
    margin-bottom: 20px;
    flex-grow: 1;
}

.read-more-btn {
    display: inline-block;
    background: linear-gradient(135deg, #0ea603, #0d9502);
    color: white;
    padding: 12px 30px;
    border-radius: 50px;
    text-decoration: none;
    font-weight: 600;
    font-size: 16px;
    transition: all 0.3s ease;
    text-align: center;
    border: none;
    cursor: pointer;
    align-self: flex-start;
    margin-top: auto;
}

.read-more-btn:hover {
    background: linear-gradient(135deg, #0d9502, #0c8402);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(14, 166, 3, 0.3);
    text-decoration: none;
}

/* Navigation buttons */
.slider-nav {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 50px;
    height: 50px;
    background: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
    z-index: 10;
    border: 2px solid #0ea603;
}

.slider-nav:hover {
    background: #0ea603;
    transform: translateY(-50%) scale(1.1);
}

.slider-nav:hover i {
    color: white;
}

.slider-nav i {
    color: #0ea603;
    font-size: 24px;
    transition: color 0.3s ease;
}

.slider-prev {
    left: 0;
}

.slider-next {
    right: 0;
}

/* Swiper */
.swiper-articles {
    overflow: hidden;
    padding: 20px 10px;
    width: 100%;
}

.swiper-wrapper {
    align-items: stretch;
}

.swiper-slide {
    height: auto;
    display: flex;
}

.swiper-pagination {
    position: relative;
    margin-top: 30px;
}

.swiper-pagination-bullet {
    width: 12px;
    height: 12px;
    background: #ddd;
    opacity: 1;
    margin: 0 5px;
}

.swiper-pagination-bullet-active {
    background: #0ea603;
}

/* Responsive */
@media (max-width: 992px) {
    .articles-slider-section .section-title h2 {
        font-size: 30px;
    }
    
    .article-image {
        height: 220px;
    }
    
    .article-content h3 {
        font-size: 20px;
    }
}

@media (max-width: 768px) {
    .articles-slider-section {
        padding: 60px 0;
    }
    
    .articles-slider-container {
        padding: 0 40px;
    }
    
    .article-image {
        height: 200px;
    }
    
    .article-content {
        padding: 20px;
    }
    
    .slider-nav {
        width: 40px;
        height: 40px;
    }
    
    .slider-nav i {
        font-size: 20px;
    }
}

@media (max-width: 576px) {
    .articles-slider-section .section-title h2 {
        font-size: 26px;
    }
    
    .articles-slider-section .section-title p {
        font-size: 16px;
    }
    
    .articles-slider-container {
        padding: 0 20px;
    }
    
    .article-content h3 {
        font-size: 18px;
    }
    
    .article-excerpt {
        font-size: 15px;
    }
    
    .read-more-btn {
        padding: 10px 25px;
        font-size: 15px;
        width: 100%;
        text-align: center;
    }
    
    .slider-nav {
        width: 35px;
        height: 35px;
    }
    
    .slider-nav i {
        font-size: 16px;
    }
}
</style>