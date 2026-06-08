<?php
// slider_article.php - Slider des articles avec redirection vers categorie_detail.php
require_once 'conn.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // REQUÊTE CORRIGÉE - Utilisation du champ image_slide
    $query = "
        SELECT 
            a.id,
            a.titre,
            a.description,
            a.contenu,
            a.date_publication_reelle,
            a.categorie_id,
            a.statut,
            a.image_slide,  -- CHANGÉ: image_slide au lieu de image_principale
            a.image_principale,
            c.nom as categorie_nom,
            c.couleur as categorie_couleur,
            (SELECT COUNT(*) FROM commentaires com WHERE com.article_id = a.id AND com.statut = 'approuve') as nb_commentaires,
            (SELECT COUNT(*) FROM vues v WHERE v.article_id = a.id) as nb_vues,
            CASE 
                WHEN a.statut = 'archivé' THEN 1
                ELSE 0 
            END as is_archived
        FROM articles a
        LEFT JOIN categories c ON a.categorie_id = c.id
        WHERE (a.statut = 'publié' OR a.statut = 'archivé')
        AND c.statut = 'active'
        GROUP BY a.id
        ORDER BY 
            is_archived DESC,
            a.date_publication_reelle DESC
        LIMIT 6
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Si moins de 6 articles, compléter avec des articles plus anciens
    if (count($articles) < 6) {
        $limit_needed = 6 - count($articles);
        $ids = array_column($articles, 'id');
        $placeholders = count($ids) > 0 ? 'AND a.id NOT IN (' . implode(',', array_fill(0, count($ids), '?')) . ')' : '';
        
        $query_additional = "
            SELECT 
                a.id,
                a.titre,
                a.description,
                a.contenu,
                a.date_publication_reelle,
                a.categorie_id,
                a.statut,
                a.image_slide,  -- CHANGÉ: image_slide au lieu de image_principale
                a.image_principale,
                c.nom as categorie_nom,
                c.couleur as categorie_couleur,
                (SELECT COUNT(*) FROM commentaires com WHERE com.article_id = a.id AND com.statut = 'approuve') as nb_commentaires,
                (SELECT COUNT(*) FROM vues v WHERE v.article_id = a.id) as nb_vues,
                CASE 
                    WHEN a.statut = 'archivé' THEN 1
                    ELSE 0 
                END as is_archived
            FROM articles a
            LEFT JOIN categories c ON a.categorie_id = c.id
            WHERE (a.statut = 'publié' OR a.statut = 'archivé')
            AND c.statut = 'active'
            $placeholders
            GROUP BY a.id
            ORDER BY 
                is_archived DESC,
                a.date_publication_reelle DESC
            LIMIT ?
        ";
        
        $stmt_additional = $pdo->prepare($query_additional);
        
        // Liaison des paramètres
        $param_index = 1;
        foreach ($ids as $id) {
            $stmt_additional->bindValue($param_index++, $id, PDO::PARAM_INT);
        }
        $stmt_additional->bindValue($param_index, $limit_needed, PDO::PARAM_INT);
        
        $stmt_additional->execute();
        $additional_articles = $stmt_additional->fetchAll(PDO::FETCH_ASSOC);
        
        $articles = array_merge($articles, $additional_articles);
    }
    
} catch(PDOException $e) {
    echo "Erreur de connexion : " . $e->getMessage();
    $articles = [];
}

// Fonction pour convertir hex en rgb
function hex2rgb($hex) {
    $hex = str_replace("#", "", $hex);
    
    if(strlen($hex) == 3) {
        $r = hexdec(substr($hex,0,1).substr($hex,0,1));
        $g = hexdec(substr($hex,1,1).substr($hex,1,1));
        $b = hexdec(substr($hex,2,1).substr($hex,2,1));
    } else {
        $r = hexdec(substr($hex,0,2));
        $g = hexdec(substr($hex,2,2));
        $b = hexdec(substr($hex,4,2));
    }
    
    return "$r, $g, $b";
}

// Fonction pour obtenir une couleur spéciale pour les articles archivés
function getArchivedColor($categorie_couleur) {
    if (empty($categorie_couleur)) {
        return '#666666';
    }
    
    $hex = str_replace('#', '', $categorie_couleur);
    if (strlen($hex) == 3) {
        $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    }
    
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    
    $r = max(0, $r - 80);
    $g = max(0, $g - 80);
    $b = max(0, $b - 80);
    
    return sprintf("#%02x%02x%02x", $r, $g, $b);
}

// Fonction pour tronquer la description
function tronquerDescription($texte, $longueur_max = 100) {
    $texte = strip_tags($texte);
    $texte = preg_replace('/\s+/', ' ', $texte);
    
    if (strlen($texte) > $longueur_max) {
        $texte = substr($texte, 0, $longueur_max);
        $dernier_espace = strrpos($texte, ' ');
        if ($dernier_espace !== false) {
            $texte = substr($texte, 0, $dernier_espace);
        }
        $texte .= '...';
    }
    
    return trim($texte);
}

// Fonction pour tronquer le titre
function tronquerTitre($texte, $nombre_mots = 10) {
    $texte = strip_tags($texte);
    $texte = preg_replace('/\s+/', ' ', $texte);
    
    $mots = explode(' ', trim($texte));
    
    if (count($mots) > $nombre_mots) {
        $mots = array_slice($mots, 0, $nombre_mots);
        $texte = implode(' ', $mots) . '...';
    }
    
    return trim($texte);
}

// Fonction pour obtenir le chemin de l'image slide
function getImageSlidePath($image_slide) {
    if (empty($image_slide)) {
        return false;
    }
    
    // Chemins possibles pour l'image slide
    $possiblePaths = [
        'uploads/images/' . $image_slide,
        '../uploads/images/' . $image_slide,
        './uploads/images/' . $image_slide,
        'uploads/' . $image_slide,
        '../uploads/' . $image_slide,
        './uploads/' . $image_slide,
        $image_slide
    ];
    
    foreach ($possiblePaths as $path) {
        $path = str_replace('//', '/', $path);
        if (file_exists($path)) {
            return $path;
        }
    }
    
    return false;
}

// Fonction pour obtenir le chemin de l'image principale (fallback)
function getImagePrincipalePath($image_principale) {
    if (empty($image_principale)) {
        return false;
    }
    
    // Chemins possibles pour l'image principale
    $possiblePaths = [
        'uploads/images/' . $image_principale,
        '../uploads/images/' . $image_principale,
        './uploads/images/' . $image_principale,
        'uploads/' . $image_principale,
        '../uploads/' . $image_principale,
        './uploads/' . $image_principale,
        $image_principale
    ];
    
    foreach ($possiblePaths as $path) {
        $path = str_replace('//', '/', $path);
        if (file_exists($path)) {
            return $path;
        }
    }
    
    return false;
}
?>

<!-- Section Slider des Articles - FULL WIDTH -->
<section class="articles-slider-section full-width-slider">
    <div class="container-fluid p-0">
        <div class="section-title text-center mb-4" style="background-color: #11b102; padding: 15px 0;">
            <h2 style="color: transparent; font-size: 2rem; font-weight: 700;">.</h2>
            <p style="color: rgba(255,255,255,0.8); font-size: 1rem;"></p>
        </div>
        
        <?php if (!empty($articles)): ?>
        <div class="fullwidth-slider-container position-relative">
            <!-- Navigation buttons -->
            <div class="slider-nav slider-prev fullwidth-prev">
                <i class="fas fa-chevron-left"></i>
            </div>
            
            <div class="slider-nav slider-next fullwidth-next">
                <i class="fas fa-chevron-right"></i>
            </div>
            
            <!-- Swiper container - Full width -->
            <div class="swiper swiper-fullwidth">
                <div class="swiper-wrapper">
                    <?php foreach ($articles as $index => $article): ?>
                    <?php 
                    $is_archived = $article['statut'] === 'archivé';
                    $slide_class = $is_archived ? 'archived-slide' : 'published-slide';
                    $badge_text = $is_archived ? 'Archivé' : htmlspecialchars($article['categorie_nom']);
                    $badge_class = $is_archived ? 'archived-badge' : 'category-badge-slider';
                    $badge_color = $is_archived ? '#666666' : ($article['categorie_couleur'] ?: '#0ea603');
                    $bg_color = $is_archived ? getArchivedColor($article['categorie_couleur'] ?: '#0ea603') : ($article['categorie_couleur'] ?: '#0ea603');
                    
                    // Préparation de la description tronquée
                    $description_tronquee = '';
                    if (!empty($article['description'])) {
                        $description_tronquee = tronquerDescription($article['description'], 100);
                    } else if (!empty($article['contenu'])) {
                        $description_tronquee = tronquerDescription($article['contenu'], 100);
                    }
                    
                    // Tronquer le titre
                    $titre_tronque = tronquerTitre($article['titre'], 10);
                    
                    // Récupérer le chemin de l'image slide (priorité) ou image principale (fallback)
                    $imagePath = false;
                    $imageFound = false;
                    
                    // Essayer d'abord l'image slide
                    if (!empty($article['image_slide'])) {
                        $imagePath = getImageSlidePath($article['image_slide']);
                        $imageFound = $imagePath !== false;
                    }
                    
                    // Si pas d'image slide, essayer l'image principale
                    if (!$imageFound && !empty($article['image_principale'])) {
                        $imagePath = getImagePrincipalePath($article['image_principale']);
                        $imageFound = $imagePath !== false;
                    }
                    ?>
                    
                    <div class="swiper-slide fullwidth-slide <?php echo $slide_class; ?>" 
                         data-index="<?php echo $index; ?>"
                         data-article-id="<?php echo $article['id']; ?>"
                         data-status="<?php echo $article['statut']; ?>">
                        <div class="fullwidth-slide-inner">
                            <!-- Image de fond qui occupe tout l'écran -->
                            <div class="slide-background">
                                <?php if ($imageFound && !empty($imagePath)): ?>
                                    <!-- Conteneur qui maintient l'image entière -->
                                    <div class="image-container">
                                        <img src="<?php echo htmlspecialchars($imagePath); ?>" 
                                             alt="<?php echo htmlspecialchars($article['titre']); ?>"
                                             class="background-image-fullscreen <?php echo $is_archived ? 'archived-image' : ''; ?>"
                                             onerror="handleImageError(this, '<?php echo addslashes($article['titre']); ?>', <?php echo $is_archived ? 'true' : 'false'; ?>)">
                                    </div>
                                <?php else: ?>
                                    <!-- Image par défaut si pas d'image -->
                                    <div class="default-background" style="background: linear-gradient(135deg, <?php echo $bg_color; ?>, <?php echo $is_archived ? '#333333' : '#0d9502'; ?>);">
                                        <div class="default-background-content">
                                            <i class="fas <?php echo $is_archived ? 'fa-archive' : 'fa-newspaper'; ?>"></i>
                                            <h3><?php echo htmlspecialchars($article['titre']); ?></h3>
                                            <?php if ($is_archived): ?>
                                                <p class="archive-notice">Article archivé - Toujours visible</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Overlay sombre -->
                                <div class="background-overlay <?php echo $is_archived ? 'archived-overlay' : ''; ?>"></div>
                                
                                <!-- Overlay de couleur de catégorie -->
                                <div class="category-color-overlay" 
                                     style="background: linear-gradient(to right, 
                                            rgba(<?php echo hex2rgb($bg_color); ?>, <?php echo $is_archived ? '0.3' : '0.4'; ?>) 0%, 
                                            rgba(<?php echo hex2rgb($bg_color); ?>, <?php echo $is_archived ? '0.1' : '0.2'; ?>) 100%);"></div>
                                
                                <!-- Badge de catégorie - MODIFIÉ : icône supprimée, texte centré -->
                                <div class="status-badge <?php echo $badge_class; ?>" style="background-color: <?php echo $badge_color; ?>;">
                                    <span class="category-name" title="<?php echo htmlspecialchars($badge_text); ?>">
                                        <?php echo htmlspecialchars($badge_text); ?>
                                    </span>
                                </div>
                                
                                <!-- Indicateur archivé -->
                                <?php if ($is_archived): ?>
                                    <div class="archive-indicator">
                                        <i class="fas fa-archive"></i>
                                        <span>Archivé</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Contenu centré au milieu du slider -->
                            <div class="slide-content-center">
                                <!-- Cadre transparent centré -->
                                <div class="transparent-card centered-card <?php echo $is_archived ? 'archived-card' : ''; ?> text-center">
                                    <!-- Titre -->
                                    <h1 class="slide-title mb-2 <?php echo $is_archived ? 'archived-title' : ''; ?>">
                                        <?php if ($is_archived): ?>
                                            <i class="fas fa-archive archive-icon"></i>
                                        <?php endif; ?>
                                        <?php echo htmlspecialchars($titre_tronque); ?>
                                    </h1>
                                    
                                    <!-- Description -->
                                    <div class="slide-excerpt mb-3 <?php echo $is_archived ? 'archived-excerpt' : ''; ?>">
                                        <?php echo htmlspecialchars($description_tronquee); ?>
                                    </div>
                                    
                                    <!-- Métadonnées -->
                                    <div class="slide-meta-container d-flex flex-wrap justify-content-center align-items-center mb-3">
                                        <!-- Date -->
                                        <div class="meta-item <?php echo $is_archived ? 'archived-meta' : ''; ?>">
                                            <i class="far fa-calendar-alt"></i>
                                            <span class="meta-text">
                                                <?php 
                                                if (!empty($article['date_publication_reelle'])) {
                                                    $date = new DateTime($article['date_publication_reelle']);
                                                    echo $date->format('d/m/Y');
                                                } else {
                                                    echo 'Date inconnue';
                                                }
                                                ?>
                                            </span>
                                        </div>
                                        
                                        <!-- Séparateur -->
                                        <div class="meta-separator">
                                            <span class="separator-dot"></span>
                                        </div>
                                        
                                        <!-- Vues -->
                                        <div class="meta-item <?php echo $is_archived ? 'archived-meta' : ''; ?>">
                                            <i class="far fa-eye"></i>
                                            <span class="meta-text"><?php echo $article['nb_vues']; ?> vues</span>
                                        </div>
                                        
                                        <!-- Séparateur -->
                                        <div class="meta-separator">
                                            <span class="separator-dot"></span>
                                        </div>
                                        
                                        <!-- Commentaires -->
                                        <div class="meta-item <?php echo $is_archived ? 'archived-meta' : ''; ?>">
                                            <i class="far fa-comments"></i>
                                            <span class="meta-text"><?php echo $article['nb_commentaires']; ?> commentaires</span>
                                        </div>
                                        
                                        <!-- Statut spécial pour archivé -->
                                        <?php if ($is_archived): ?>
                                            <!-- Séparateur -->
                                            <div class="meta-separator">
                                                <span class="separator-dot"></span>
                                            </div>
                                            
                                            <div class="meta-item archive-meta-special">
                                                <i class="fas fa-archive"></i>
                                                <span class="meta-text">Archivé</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Bouton d'action -->
                                    <div class="action-buttons">
                                        <a href="categorie_detail.php?categorie=<?php echo $article['categorie_id']; ?>&article=<?php echo $article['id']; ?>" 
                                           class="read-more-btn <?php echo $is_archived ? 'archived-btn' : ''; ?>">
                                            <span>
                                                <?php echo $is_archived ? 'Voir archive' : 'Lire l\'article'; ?>
                                            </span>
                                            <i class="fas <?php echo $is_archived ? 'fa-history' : 'fa-arrow-right'; ?>"></i>
                                        </a>
                                    </div>
                                    
                                    <!-- Message pour articles archivés -->
                                    <?php if ($is_archived): ?>
                                        <div class="archive-info mt-2">
                                            <small>
                                                <i class="fas fa-info-circle"></i>
                                                Cet article est archivé mais reste visible. Il sera retiré du slider lors du désarchivage.
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <div class="swiper-pagination-fullwidth"></div>
            </div>
            
            <!-- Compteur de slides -->
            <div class="slide-counter">
                <span class="current-slide">1</span> / <span class="total-slides"><?php echo count($articles); ?></span>
            </div>
        </div>
        <?php else: ?>
        <div class="text-center py-4" style="background: #f8f9fa; padding: 40px 0;">
            <div class="container">
                <i class="fas fa-newspaper" style="font-size: 48px; color: #6c757d; margin-bottom: 15px;"></i>
                <h3 style="color: #495057; margin-bottom: 8px; font-size: 1.3rem;">Aucun article disponible</h3>
                <p style="color: #6c757d; font-size: 1rem;">Revenez bientôt pour découvrir nos nouveaux articles.</p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<script>
// Fonction pour gérer les erreurs d'images
function handleImageError(img, title, isArchived = false) {
    console.log('Image de fond non chargée:', img.src);
    
    const parent = img.parentElement?.parentElement;
    if (!parent) return;
    
    // Masquer le conteneur d'image
    const imageContainer = parent.querySelector('.image-container');
    if (imageContainer) {
        imageContainer.style.display = 'none';
    }
    
    const defaultBg = document.createElement('div');
    defaultBg.className = 'default-background';
    
    const bgColor = isArchived ? '#666666' : '#0ea603';
    const bgColor2 = isArchived ? '#333333' : '#0d9502';
    defaultBg.style.cssText = `background: linear-gradient(135deg, ${bgColor}, ${bgColor2}); position: absolute; top: 0; left: 0; width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; z-index: 1;`;
    
    const content = document.createElement('div');
    content.className = 'default-background-content';
    content.innerHTML = `
        <i class="fas ${isArchived ? 'fa-archive' : 'fa-newspaper'}"></i>
        <h3>${title}</h3>
        ${isArchived ? '<p class="archive-notice">Article archivé - Toujours visible</p>' : ''}
    `;
    
    defaultBg.appendChild(content);
    
    const overlay = parent.querySelector('.background-overlay');
    if (overlay) {
        parent.insertBefore(defaultBg, overlay);
    } else {
        parent.appendChild(defaultBg);
    }
}

// Fonction pour ajuster dynamiquement la taille des badges
function ajusterBadgesCategories() {
    const badges = document.querySelectorAll('.status-badge');
    
    badges.forEach(badge => {
        const nomCategorie = badge.querySelector('.category-name');
        if (!nomCategorie) return;
        
        const texte = nomCategorie.textContent.trim();
        const longueur = texte.length;
        
        // Ajuster la taille du badge
        if (longueur > 40) {
            badge.style.fontSize = '10px';
            badge.style.padding = '6px 10px';
        } else if (longueur > 30) {
            badge.style.fontSize = '11px';
            badge.style.padding = '7px 12px';
        } else if (longueur > 20) {
            badge.style.fontSize = '12px';
            badge.style.padding = '8px 14px';
        } else if (longueur > 15) {
            badge.style.fontSize = '13px';
            badge.style.padding = '8px 15px';
        } else {
            badge.style.fontSize = '14px';
            badge.style.padding = '8px 15px';
        }
        
        // Centrer le texte
        nomCategorie.style.textAlign = 'center';
        nomCategorie.style.width = '100%';
        
        // Tooltip pour les noms tronqués
        const computedStyle = window.getComputedStyle(nomCategorie);
        if (nomCategorie.scrollWidth > nomCategorie.offsetWidth + 5) {
            badge.setAttribute('title', texte);
        } else {
            badge.removeAttribute('title');
        }
    });
}

// Fonction pour ajuster la position des images en fullscreen
function adjustFullscreenImage() {
    const images = document.querySelectorAll('.background-image-fullscreen');
    images.forEach(img => {
        const container = img.parentElement;
        const slide = container.closest('.slide-background');
        
        if (!container || !slide) return;
        
        const containerWidth = container.offsetWidth;
        const containerHeight = container.offsetHeight;
        const imgWidth = img.naturalWidth || img.width;
        const imgHeight = img.naturalHeight || img.height;
        
        if (!imgWidth || !imgHeight) return;
        
        // Pour le fullscreen, on utilise object-fit: cover pour remplir tout l'espace
        img.style.objectFit = 'cover';
        img.style.width = '100%';
        img.style.height = '100%';
        img.style.objectPosition = 'center center';
    });
}

// Initialisation du slider Swiper
document.addEventListener('DOMContentLoaded', function() {
    const slides = document.querySelectorAll('.swiper-slide');
    const slideCount = slides.length;
    const shouldLoop = slideCount > 1;
    
    const swiperFullwidth = new Swiper('.swiper-fullwidth', {
        slidesPerView: 1,
        spaceBetween: 0,
        loop: shouldLoop,
        speed: 800,
        autoplay: {
            delay: 6000,
            disableOnInteraction: false,
        },
        pagination: {
            el: '.swiper-pagination-fullwidth',
            clickable: true,
            dynamicBullets: true,
            renderBullet: function (index, className) {
                const slide = slides[index];
                const isArchived = slide.classList.contains('archived-slide');
                const bulletClass = isArchived ? 'archived-bullet' : '';
                return '<span class="' + className + ' ' + bulletClass + '"></span>';
            },
        },
        navigation: {
            nextEl: '.fullwidth-next',
            prevEl: '.fullwidth-prev',
        },
        effect: 'fade',
        fadeEffect: {
            crossFade: true
        },
        on: {
            init: function() {
                if (slideCount <= 1) {
                    this.params.loop = false;
                    this.update();
                }
                
                updateSlideCounter(this);
                const activeSlide = this.slides[this.activeIndex];
                animateSlideContent(activeSlide);
                ajusterBadgesCategories();
                
                // Ajuster les images en fullscreen après l'init
                setTimeout(adjustFullscreenImage, 100);
            },
            slideChange: function() {
                updateSlideCounter(this);
                const activeSlide = this.slides[this.activeIndex];
                animateSlideContent(activeSlide);
                setTimeout(() => {
                    ajusterBadgesCategories();
                    adjustFullscreenImage();
                }, 100);
            }
        }
    });
    
    function updateSlideCounter(swiper) {
        const currentSlide = document.querySelector('.current-slide');
        const totalSlides = document.querySelector('.total-slides');
        
        if (currentSlide && totalSlides) {
            if (swiper.params.loop) {
                currentSlide.textContent = swiper.realIndex + 1;
            } else {
                currentSlide.textContent = swiper.activeIndex + 1;
            }
        }
    }
    
    function animateSlideContent(slide) {
        const transparentCard = slide?.querySelector('.transparent-card');
        if (transparentCard) {
            transparentCard.style.animation = 'none';
            setTimeout(() => {
                transparentCard.style.animation = 'fadeInUp 0.8s ease-out forwards';
            }, 10);
        }
    }
    
    // Préchargement des images
    document.querySelectorAll('.background-image-fullscreen').forEach(img => {
        if (!img.onerror) {
            const isArchived = img.classList.contains('archived-image');
            img.onerror = function() {
                const title = this.alt;
                handleImageError(this, title, isArchived);
            };
        }
        
        if (img.complete) {
            if (img.naturalHeight === 0) {
                const isArchived = img.classList.contains('archived-image');
                handleImageError(img, img.alt, isArchived);
            } else {
                // Image chargée avec succès
                adjustImageForFullscreen(img);
            }
        } else {
            // Image pas encore chargée
            img.onload = function() {
                adjustImageForFullscreen(this);
            };
        }
    });
    
    function adjustImageForFullscreen(img) {
        const container = img.parentElement;
        const slide = container?.closest('.slide-background');
        
        if (!container || !slide) return;
        
        const containerWidth = container.offsetWidth;
        const containerHeight = container.offsetHeight;
        const imgWidth = img.naturalWidth || img.width;
        const imgHeight = img.naturalHeight || img.height;
        
        if (!imgWidth || !imgHeight || imgWidth === 0 || imgHeight === 0) {
            const isArchived = img.classList.contains('archived-image');
            handleImageError(img, img.alt, isArchived);
            return;
        }
        
        // Pour fullscreen, on utilise cover pour remplir tout l'espace
        img.style.objectFit = 'cover';
        img.style.width = '100%';
        img.style.height = '100%';
        img.style.objectPosition = 'center center';
        
        // Ajuster le conteneur
        container.style.display = 'block';
        container.style.backgroundColor = '#000';
    }
    
    // Animation au chargement
    setTimeout(() => {
        const activeSlide = document.querySelector('.swiper-slide-active');
        animateSlideContent(activeSlide);
        ajusterBadgesCategories();
        adjustFullscreenImage();
    }, 500);
    
    // Réajuster les badges et images lors du redimensionnement
    window.addEventListener('resize', function() {
        setTimeout(() => {
            ajusterBadgesCategories();
            adjustFullscreenImage();
        }, 100);
    });
    
    // Ajuster une fois que toutes les images sont chargées
    window.addEventListener('load', function() {
        setTimeout(() => {
            adjustFullscreenImage();
            document.querySelectorAll('.background-image-fullscreen').forEach(img => {
                if (img.complete) {
                    adjustImageForFullscreen(img);
                }
            });
        }, 200);
    });
});
</script>

<style>
/* Styles pour le slider full width */
.full-width-slider {
    padding: 0;
    margin: 0;
    width: 100%;
    overflow: hidden;
    position: relative;
    background: linear-gradient(135deg, #0c8402 0%, #0ea603 100%);
    min-height: 100vh;
    min-height: 100svh;
    height: 100vh;
}

.fullwidth-slider-container {
    width: 100%;
    height: 100vh;
    min-height: 100svh;
    position: relative;
}

/* Slide container */
.fullwidth-slide {
    width: 100%;
    height: 100vh;
    min-height: 100svh;
    position: relative;
}

.swiper-fullwidth,
.swiper-fullwidth .swiper-wrapper,
.fullwidth-slide-inner {
    height: 100%;
}

.fullwidth-slide-inner {
    width: 100%;
    height: 100%;
    position: relative;
    overflow: hidden;
}

/* Styles pour les articles archivés */
.archived-slide .background-image-fullscreen {
    filter: grayscale(30%) brightness(70%);
}

.archived-slide .background-overlay {
    background: linear-gradient(135deg, 
        rgba(0, 0, 0, 0.85) 0%, 
        rgba(0, 0, 0, 0.7) 50%, 
        rgba(0, 0, 0, 0.5) 100%);
}

.archived-slide .archived-overlay {
    background: linear-gradient(135deg, 
        rgba(50, 50, 50, 0.9) 0%, 
        rgba(70, 70, 70, 0.8) 50%, 
        rgba(90, 90, 90, 0.6) 100%);
}

/* Image de fond */
.slide-background {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 1;
    background-color: #000; /* Fond noir pour les bords */
}

/* Conteneur d'image */
.image-container {
    width: 100%;
    height: 100%;
    position: absolute;
    top: 0;
    left: 0;
    z-index: 1;
    background-color: #000; /* Fond noir pour les bords */
    overflow: hidden;
}

/* Image en fullscreen qui occupe tout l'espace */
.background-image-fullscreen {
    width: 100%;
    height: 100%;
    object-fit: cover; /* Changé de contain à cover pour occuper tout l'espace */
    object-position: center;
    transition: transform 15s ease, filter 0.5s ease;
    display: block;
}

.swiper-slide-active .background-image-fullscreen {
    transform: scale(1.05);
}

.archived-slide.swiper-slide-active .background-image-fullscreen {
    transform: scale(1.05) grayscale(20%) brightness(80%);
}

.background-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, 
        rgba(0, 0, 0, 0.8) 0%, 
        rgba(0, 0, 0, 0.6) 50%, 
        rgba(0, 0, 0, 0.4) 100%);
    z-index: 2;
}

.category-color-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 3;
    mix-blend-mode: overlay;
}

/* Badge de catégorie - MODIFIÉ : icône supprimée, texte centré */
.status-badge {
    position: absolute;
    top: 20px;
    right: 20px;
    z-index: 5;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: white !important;
    padding: 8px 15px;
    border-radius: 999px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.2);
    border: 1px solid rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(5px);
    animation: pulse 2s infinite;
    max-width: 80%;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    transition: all 0.3s ease;
    min-width: 60px;
    text-align: center;
    min-height: 34px;
    height: 50px;
}

.status-badge .category-name {
    color: white !important;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 100%;
    flex-shrink: 1;
    min-width: 0;
    text-align: center;
    width: 100%;
    height: 100%;
    margin: 0;
}

.category-badge-slider {
    animation: pulse-category 2s infinite;
}

.archived-badge {
    animation: pulse-archive 3s infinite;
    background: linear-gradient(135deg, rgba(102, 102, 102, 0.9), rgba(51, 51, 51, 0.9));
}

@keyframes pulse-category {
    0% { 
        box-shadow: 0 3px 10px rgba(0,0,0,0.2),
                    0 0 0 1px rgba(255, 255, 255, 0.1) inset;
    }
    50% { 
        box-shadow: 0 3px 15px rgba(0,0,0,0.3),
                    0 0 0 1px rgba(255, 255, 255, 0.15) inset;
        transform: translateY(-1px);
    }
    100% { 
        box-shadow: 0 3px 10px rgba(0,0,0,0.2),
                    0 0 0 1px rgba(255, 255, 255, 0.1) inset;
        transform: translateY(0);
    }
}

@keyframes pulse-archive {
    0% { 
        box-shadow: 0 3px 10px rgba(102, 102, 102, 0.2),
                    0 0 0 1px rgba(255, 255, 255, 0.05) inset;
    }
    50% { 
        box-shadow: 0 3px 15px rgba(102, 102, 102, 0.3),
                    0 0 0 1px rgba(255, 255, 255, 0.08) inset;
        transform: translateY(-1px);
    }
    100% { 
        box-shadow: 0 3px 10px rgba(102, 102, 102, 0.2),
                    0 0 0 1px rgba(255, 255, 255, 0.05) inset;
        transform: translateY(0);
    }
}

.status-badge:hover {
    transform: translateY(-2px) scale(1.02);
    box-shadow: 0 5px 15px rgba(0,0,0,0.25);
    backdrop-filter: blur(8px);
    max-width: 90%;
}

@keyframes pulse {
    0% { box-shadow: 0 3px 10px rgba(0,0,0,0.2); }
    50% { box-shadow: 0 3px 15px rgba(0,0,0,0.3); }
    100% { box-shadow: 0 3px 10px rgba(0,0,0,0.2); }
}

/* Indicateur archivé */
.archive-indicator {
    position: absolute;
    top: 20px;
    left: 20px;
    z-index: 5;
    display: flex;
    align-items: center;
    gap: 6px;
    color: white;
    background: rgba(0, 0, 0, 0.5);
    padding: 6px 12px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 500;
    text-transform: uppercase;
    border: 1px solid rgba(255, 255, 255, 0.08);
}

.archive-indicator i {
    color: #aaa;
    font-size: 11px;
}

/* Image par défaut */
.default-background {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    position: absolute;
    top: 0;
    left: 0;
    z-index: 1;
}

.default-background-content {
    text-align: center;
    color: white;
    z-index: 4;
    padding: 15px;
    text-shadow: 1px 1px 5px rgba(0,0,0,0.5);
    max-width: 90%;
}

.default-background-content i {
    font-size: 60px;
    margin-bottom: 15px;
    opacity: 0.9;
}

.default-background-content h3 {
    font-size: 26px;
    font-weight: 600;
    margin: 0;
    max-width: 100%;
    line-height: 1.2;
    word-break: break-word;
}

.archive-notice {
    font-size: 14px;
    color: rgba(255, 255, 255, 0.7);
    margin-top: 8px;
    font-style: italic;
}

/* Contenu centré */
.slide-content-center {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    z-index: 4;
    width: 100%;
    padding: 15px;
    display: flex;
    justify-content: center;
    align-items: center;
}

/* Cadre transparent */
.transparent-card {
    background: rgba(255, 255, 255, 0.08);
    backdrop-filter: blur(8px) saturate(140%);
    -webkit-backdrop-filter: blur(8px) saturate(140%);
    border-radius: 10px;
    padding: 15px 12px;
    border: 1px solid rgba(255, 255, 255, 0.12);
    box-shadow: 
        0 6px 15px rgba(0, 0, 0, 0.12),
        0 0 0 1px rgba(255, 255, 255, 0.04) inset,
        0 0 20px rgba(14, 166, 3, 0.08) inset;
    max-width: 600px;
    width: 95%;
    transform: translateY(10px);
    opacity: 0;
    animation-delay: 0.2s;
    position: relative;
    overflow: hidden;
}

.centered-card {
    animation: fadeInUp 0.8s ease-out forwards;
    margin: 0 auto;
}

.transparent-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 1px;
    background: linear-gradient(90deg, 
        transparent, 
        rgba(255, 255, 255, 0.2),
        transparent);
}

.archived-card {
    background: rgba(80, 80, 80, 0.1);
    border: 1px solid rgba(150, 150, 150, 0.1);
    box-shadow: 
        0 6px 15px rgba(0, 0, 0, 0.2),
        0 0 0 1px rgba(150, 150, 150, 0.05) inset,
        0 0 20px rgba(100, 100, 100, 0.08) inset;
}

/* Titre */
.slide-title {
    font-size: 28px;
    font-weight: 700;
    color: white;
    margin-bottom: 15px;
    line-height: 1.15;
    text-shadow: 
        1px 1px 2px rgba(0,0,0,0.3),
        0 0 15px rgba(255, 255, 255, 0.1);
    position: relative;
    padding-bottom: 12px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
    max-height: 3.3em;
}

.slide-title::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    transform: translateX(-50%);
    width: 60px;
    height: 2px;
    background: linear-gradient(90deg, transparent, #0ea603, transparent);
    border-radius: 1px;
}

.archived-title {
    color: #e0e0e0;
}

.archived-title::after {
    background: linear-gradient(90deg, transparent, #666666, transparent);
}

.archive-icon {
    color: #aaa;
    margin-right: 10px;
    font-size: 24px;
    flex-shrink: 0;
}

/* Description */
.slide-excerpt {
    font-size: 16px;
    line-height: 1.5;
    color: rgba(255, 255, 255, 0.85);
    margin-bottom: 20px;
    font-weight: 300;
    text-shadow: 0 1px 1px rgba(0,0,0,0.15);
    max-height: 72px;
    overflow: hidden;
    position: relative;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    text-overflow: ellipsis;
}

.slide-excerpt::after {
    content: '';
    position: absolute;
    bottom: 0;
    right: 0;
    width: 40px;
    height: 16px;
    background: linear-gradient(to right, transparent, rgba(255, 255, 255, 0.1));
}

.archived-excerpt {
    color: rgba(200, 200, 200, 0.8);
}

/* Métadonnées */
.slide-meta-container {
    margin-bottom: 20px;
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
    gap: 10px;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 8px;
    color: rgba(255, 255, 255, 0.8);
    font-size: 14px;
    font-weight: 500;
    padding: 8px 16px;
    background: rgba(255, 255, 255, 0.06);
    backdrop-filter: blur(6px);
    border-radius: 30px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    transition: all 0.2s ease;
    white-space: nowrap;
}

.archived-meta {
    background: rgba(80, 80, 80, 0.1);
    border: 1px solid rgba(120, 120, 120, 0.1);
    color: rgba(200, 200, 200, 0.8);
}

.meta-item:hover {
    background: rgba(255, 255, 255, 0.1);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.archived-meta:hover {
    background: rgba(100, 100, 100, 0.2);
}

.meta-item i {
    color: #0ea603;
    font-size: 16px;
}

.archived-meta i {
    color: #666666;
}

.meta-text {
    color: white;
    font-weight: 600;
}

.meta-separator {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 30px;
    padding: 0 6px;
}

.separator-dot {
    color: rgba(255, 255, 255, 0.3);
    font-size: 18px;
    font-weight: 300;
    user-select: none;
}

.archived-slide .separator-dot {
    color: rgba(150, 150, 150, 0.3);
}

.archive-meta-special {
    background: rgba(102, 102, 102, 0.25) !important;
    border: 1px solid rgba(150, 150, 150, 0.2) !important;
}

.archive-meta-special i {
    color: #888 !important;
}

/* Bouton d'action */
.action-buttons {
    margin-top: 15px;
}

.read-more-btn {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: linear-gradient(135deg, 
        rgba(14, 166, 3, 0.8),
        rgba(13, 149, 2, 0.8));
    color: white;
    padding: 10px 25px;
    border-radius: 30px;
    text-decoration: none;
    font-weight: 600;
    font-size: 16px;
    transition: all 0.2s ease;
    border: 1px solid rgba(255, 255, 255, 0.2);
    box-shadow: 
        0 6px 20px rgba(14, 166, 3, 0.25),
        0 0 0 1px rgba(255, 255, 255, 0.06) inset;
    backdrop-filter: blur(6px);
    position: relative;
    overflow: hidden;
    z-index: 1;
}

.read-more-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, 
        rgba(13, 149, 2, 0.8), 
        rgba(12, 132, 2, 0.8));
    z-index: -1;
    transform: translateX(-100%);
    transition: transform 0.2s ease;
}

.read-more-btn:hover {
    color: white;
    transform: translateY(-2px) scale(1.02);
    box-shadow: 
        0 8px 25px rgba(14, 166, 3, 0.4),
        0 0 10px rgba(14, 166, 3, 0.15);
    text-decoration: none;
    gap: 12px;
}

.read-more-btn:hover::before {
    transform: translateX(0);
}

.read-more-btn i {
    transition: transform 0.2s ease;
    font-size: 16px;
}

.read-more-btn:hover i {
    transform: translateX(5px);
}

.archived-btn {
    background: linear-gradient(135deg, 
        rgba(102, 102, 102, 0.8), 
        rgba(51, 51, 51, 0.8)) !important;
    box-shadow: 
        0 6px 20px rgba(0, 0, 0, 0.25),
        0 0 0 1px rgba(150, 150, 150, 0.06) inset !important;
}

.archived-btn::before {
    background: linear-gradient(135deg, 
        rgba(80, 80, 80, 0.8), 
        rgba(40, 40, 40, 0.8)) !important;
}

.archived-btn:hover {
    box-shadow: 
        0 8px 25px rgba(0, 0, 0, 0.4),
        0 0 10px rgba(100, 100, 100, 0.15) !important;
}

/* Info archive */
.archive-info {
    color: rgba(200, 200, 200, 0.6);
    font-size: 12px;
}

.archive-info i {
    margin-right: 3px;
    color: #888;
    font-size: 11px;
}

/* Navigation buttons */
.fullwidth-prev,
.fullwidth-next {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 50px;
    height: 50px;
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(6px);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 10;
    transition: all 0.2s ease;
    border: 2px solid rgba(255, 255, 255, 0.2);
    box-shadow: 0 4px 15px rgba(0,0,0,0.15);
}

.fullwidth-prev:hover,
.fullwidth-next:hover {
    background: rgba(14, 166, 3, 0.8);
    transform: translateY(-50%) scale(1.05);
    box-shadow: 0 6px 20px rgba(14, 166, 3, 0.35);
    border-color: rgba(255, 255, 255, 0.3);
}

.fullwidth-prev:hover i,
.fullwidth-next:hover i {
    color: white;
    transform: scale(1.05);
}

.fullwidth-prev i,
.fullwidth-next i {
    color: white;
    font-size: 22px;
    transition: all 0.2s ease;
}

.fullwidth-prev {
    left: 25px;
}

.fullwidth-next {
    right: 25px;
}

/* Compteur de slides */
.slide-counter {
    position: absolute;
    bottom: 25px;
    right: 25px;
    z-index: 10;
    color: white;
    font-size: 15px;
    font-weight: 600;
    background: rgba(0, 0, 0, 0.25);
    padding: 6px 14px;
    border-radius: 15px;
    backdrop-filter: blur(4px);
    border: 1px solid rgba(255, 255, 255, 0.06);
}

.current-slide {
    color: #0ea603;
    font-weight: 700;
    font-size: 16px;
}

/* Pagination */
.swiper-pagination-fullwidth {
    position: absolute;
    bottom: 25px !important;
    left: 50% !important;
    transform: translateX(-50%);
    z-index: 10;
    display: flex;
    justify-content: center;
    gap: 6px;
}

.swiper-pagination-bullet {
    width: 10px;
    height: 10px;
    background: rgba(255, 255, 255, 0.2);
    opacity: 1;
    transition: all 0.2s ease;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.swiper-pagination-bullet:hover {
    background: rgba(255, 255, 255, 0.4);
    border-color: rgba(255, 255, 255, 0.25);
}

.swiper-pagination-bullet-active {
    background: #0ea603;
    transform: scale(1.2);
    box-shadow: 0 0 10px rgba(14, 166, 3, 0.6);
    border-color: white;
}

.archived-bullet {
    background: rgba(150, 150, 150, 0.2) !important;
    border: 1px solid rgba(200, 200, 200, 0.1) !important;
}

.archived-bullet:hover {
    background: rgba(200, 200, 200, 0.4) !important;
    border-color: rgba(255, 255, 255, 0.25) !important;
}

.archived-bullet.swiper-pagination-bullet-active {
    background: #666666 !important;
    box-shadow: 0 0 10px rgba(102, 102, 102, 0.6) !important;
    border-color: #888 !important;
}

/* Animations */
@keyframes fadeInUp {
    from {
        transform: translateY(10px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.swiper-slide {
    animation: fadeIn 0.3s ease-in-out;
}

/* Responsive design */
@media (max-width: 1400px) {
    .fullwidth-slider-container,
    .fullwidth-slide {
        height: 500px;
    }
    
    .transparent-card {
        padding: 12px 10px;
        max-width: 550px;
    }
    
    .slide-title {
        font-size: 24px;
        -webkit-line-clamp: 2;
        max-height: 2.8em;
    }
    
    .slide-excerpt {
        font-size: 15px;
    }
    
    .meta-item {
        padding: 6px 12px;
        font-size: 13px;
    }
    
    .meta-separator {
        height: 25px;
    }
    
    .separator-dot {
        font-size: 16px;
    }
    
    .status-badge {
        max-width: 75%;
        font-size: 13px;
        padding: 7px 14px;
    }
    
    .default-background-content i {
        font-size: 50px;
    }
    
    .default-background-content h3 {
        font-size: 22px;
    }
}

@media (max-width: 1200px) {
    .fullwidth-slider-container,
    .fullwidth-slide {
        height: 480px;
    }
    
    .transparent-card {
        padding: 10px 8px;
        max-width: 500px;
    }
    
    .slide-title {
        font-size: 22px;
        -webkit-line-clamp: 2;
        max-height: 2.6em;
    }
    
    .slide-excerpt {
        font-size: 14px;
    }
    
    .meta-item {
        font-size: 12px;
        padding: 5px 10px;
    }
    
    .meta-separator {
        height: 22px;
    }
    
    .separator-dot {
        font-size: 14px;
    }
    
    .read-more-btn {
        padding: 8px 20px;
        font-size: 14px;
    }
    
    .fullwidth-prev,
    .fullwidth-next {
        width: 45px;
        height: 45px;
    }
    
    .fullwidth-prev i,
    .fullwidth-next i {
        font-size: 20px;
    }
    
    .status-badge {
        max-width: 70%;
        font-size: 12px;
        padding: 6px 12px;
    }
    
    .default-background-content i {
        font-size: 45px;
    }
    
    .default-background-content h3 {
        font-size: 20px;
    }
}

@media (max-width: 992px) {
    .fullwidth-slider-container,
    .fullwidth-slide {
        height: 450px;
    }
    
    .transparent-card {
        padding: 8px 6px;
        max-width: 450px;
    }
    
    .slide-title {
        font-size: 20px;
        -webkit-line-clamp: 2;
        max-height: 2.4em;
    }
    
    .slide-excerpt {
        font-size: 13px;
        margin-bottom: 15px;
    }
    
    .slide-meta-container {
        gap: 8px;
        margin-bottom: 15px;
    }
    
    .meta-item {
        font-size: 11px;
        padding: 4px 8px;
    }
    
    .meta-separator {
        height: 20px;
        padding: 0 4px;
    }
    
    .separator-dot {
        font-size: 12px;
    }
    
    .read-more-btn {
        padding: 6px 16px;
        font-size: 13px;
    }
    
    .fullwidth-prev,
    .fullwidth-next {
        width: 40px;
        height: 40px;
    }
    
    .fullwidth-prev {
        left: 15px;
    }
    
    .fullwidth-next {
        right: 15px;
    }
    
    .slide-counter {
        bottom: 20px;
        right: 15px;
        font-size: 13px;
        padding: 4px 10px;
    }
    
    .current-slide {
        font-size: 14px;
    }
    
    .status-badge {
        max-width: 65%;
        font-size: 11px;
        padding: 5px 10px;
        top: 15px;
        right: 15px;
    }
    
    .default-background-content i {
        font-size: 40px;
    }
    
    .default-background-content h3 {
        font-size: 18px;
    }
}

@media (max-width: 768px) {
    .fullwidth-slider-container,
    .fullwidth-slide {
        height: 400px;
    }
    
    .transparent-card {
        padding: 6px 4px;
        margin: 0 5px;
        border-radius: 8px;
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
    }
    
    .slide-title {
        font-size: 18px;
        margin-bottom: 10px;
        -webkit-line-clamp: 2;
        max-height: 2.2em;
    }
    
    .slide-title::after {
        width: 40px;
        height: 1px;
    }
    
    .slide-excerpt {
        font-size: 12px;
        margin-bottom: 12px;
        line-height: 1.4;
        max-height: 50px;
    }
    
    .slide-meta-container {
        gap: 6px;
        margin-bottom: 12px;
    }
    
    .meta-item {
        font-size: 10px;
        padding: 3px 6px;
    }
    
    .meta-separator {
        height: 18px;
        padding: 0 3px;
    }
    
    .separator-dot {
        font-size: 10px;
    }
    
    .read-more-btn {
        padding: 5px 12px;
        font-size: 12px;
    }
    
    .default-background-content i {
        font-size: 35px;
    }
    
    .default-background-content h3 {
        font-size: 16px;
    }
    
    .fullwidth-prev,
    .fullwidth-next {
        width: 35px;
        height: 35px;
    }
    
    .status-badge {
        max-width: 60%;
        font-size: 10px;
        padding: 4px 8px;
        top: 10px;
        right: 10px;
    }
    
    .archive-indicator {
        top: 10px;
        left: 10px;
        padding: 2px 5px;
        font-size: 8px;
    }
    
    .slide-counter {
        display: none;
    }
    
    .swiper-pagination-fullwidth {
        bottom: 20px !important;
    }
}

@media (max-width: 576px) {
    .fullwidth-slider-container,
    .fullwidth-slide {
        height: 350px;
    }
    
    .transparent-card {
        padding: 5px 3px;
        margin: 0 3px;
        backdrop-filter: blur(2px);
        -webkit-backdrop-filter: blur(2px);
    }
    
    .slide-title {
        font-size: 16px;
        margin-bottom: 8px;
        -webkit-line-clamp: 3;
        max-height: 3.3em;
    }
    
    .slide-excerpt {
        font-size: 11px;
        margin-bottom: 8px;
        line-height: 1.3;
        max-height: 40px;
    }
    
    .slide-meta-container {
        flex-direction: row;
        flex-wrap: wrap;
        gap: 4px;
        justify-content: center;
    }
    
    .meta-item {
        font-size: 9px;
        padding: 2px 5px;
        gap: 4px;
    }
    
    .meta-separator {
        height: 16px;
        padding: 0 1px;
    }
    
    .separator-dot {
        font-size: 8px;
    }
    
    .read-more-btn {
        padding: 4px 8px;
        font-size: 11px;
        width: 100%;
        justify-content: center;
    }
    
    .default-background-content i {
        font-size: 30px;
    }
    
    .default-background-content h3 {
        font-size: 14px;
    }
    
    .fullwidth-prev,
    .fullwidth-next {
        width: 30px;
        height: 30px;
        display: none;
    }
    
    .fullwidth-prev i,
    .fullwidth-next i {
        font-size: 16px;
    }
    
    .status-badge {
        max-width: 55%;
        font-size: 9px;
        padding: 3px 6px;
        top: 8px;
        right: 8px;
    }
}

@media (max-width: 400px) {
    .fullwidth-slider-container,
    .fullwidth-slide {
        height: 100vh;
        min-height: 100svh;
    }
    
    .transparent-card {
        padding: 4px 2px;
        backdrop-filter: blur(2px);
        -webkit-backdrop-filter: blur(2px);
    }
    
    .slide-title {
        font-size: 14px;
        -webkit-line-clamp: 3;
        max-height: 3em;
    }
    
    .slide-excerpt {
        font-size: 10px;
        max-height: 35px;
    }
    
    .slide-meta-container {
        flex-direction: column;
        gap: 4px;
    }
    
    .meta-item {
        font-size: 8px;
        padding: 1px 4px;
        width: 100%;
        max-width: 150px;
        justify-content: center;
    }
    
    .meta-separator {
        display: none;
    }
    
    .status-badge {
        max-width: 50%;
        font-size: 8px;
        padding: 2px 5px;
        top: 5px;
        right: 5px;
    }
    
    .default-background-content i {
        font-size: 25px;
    }
    
    .default-background-content h3 {
        font-size: 12px;
    }
}

/* Support pour le mode paysage mobile */
@media (max-height: 500px) and (orientation: landscape) {
    .fullwidth-slider-container,
    .fullwidth-slide {
        height: 100vh;
        min-height: 100svh;
    }
    
    .transparent-card {
        padding: 3px;
    }
    
    .slide-title {
        font-size: 14px;
        margin-bottom: 5px;
        -webkit-line-clamp: 2;
        max-height: 1.8em;
    }
    
    .slide-excerpt {
        font-size: 9px;
        margin-bottom: 6px;
        max-height: 30px;
    }
    
    .slide-meta-container {
        gap: 2px;
        margin-bottom: 6px;
    }
    
    .meta-item {
        font-size: 8px;
        padding: 1px 3px;
    }
    
    .meta-separator {
        height: 12px;
    }
    
    .separator-dot {
        font-size: 6px;
    }
    
    .status-badge,
    .archive-indicator {
        display: none;
    }
    
    .default-background-content i {
        font-size: 20px;
    }
    
    .default-background-content h3 {
        font-size: 10px;
    }
}

/* Améliorations d'accessibilité */
.read-more-btn:focus {
    outline: 1px solid rgba(80, 49, 49, 0.3);
    outline-offset: 1px;
}

.slide-title:focus,
.slide-excerpt:focus {
    outline: 1px solid rgba(255, 255, 255, 0.2);
    outline-offset: 2px;
}

/* Styles d'impression */
@media print {
    .full-width-slider {
        display: none;
    }
}
</style>
