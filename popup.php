<?php
// Connexion à la base de données
require_once 'conn.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Récupérer les popups actives
$currentDate = date('Y-m-d');
$query = "SELECT * FROM popups WHERE statut = 'active' AND date_debut <= :current_date AND date_fin >= :current_date ORDER BY date_creation DESC";
$stmt = $pdo->prepare($query);
$stmt->execute(['current_date' => $currentDate]);
$popups = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php if (!empty($popups)): ?>
<div id="ghostroar-popups-container">
    <?php foreach ($popups as $popup): ?>
    <?php 
    // Définir un lien WhatsApp par défaut (vous pouvez le personnaliser)
    $whatsapp_link = "https://wa.me/+237651395504?text=" . urlencode("Bonjour Ghostroar Digital !");
    ?>
    <div class="ghostroar-popup-overlay" id="popup-<?php echo $popup['id']; ?>">
        <div class="ghostroar-popup-card">
            <!-- En-tête avec logo et titre -->
            <div class="ghostroar-popup-header">
                <div class="popup-logo-container">
                    <img src="assets/images/logo/app.png" alt="Ghostroar Logo" class="popup-logo">
                    <div class="popup-logo-text">
                        <h3 class="ghostroar-popup-title"><?php echo htmlspecialchars($popup['titre']); ?></h3>
                        <span class="popup-subtitle">Ghostroar Digital</span>
                    </div>
                </div>
            </div>
            
            <!-- Corps de la popup - NOUVELLE STRUCTURE -->
            <div class="ghostroar-popup-body">
                <!-- Logo flottant en arrière-plan -->
                <div class="popup-watermark">
                    <img src="assets/images/logo/app.png" alt="Ghostroar Watermark">
                </div>
                
                <div class="popup-content-wrapper">
                    <!-- Colonne de gauche pour le contenu -->
                    <div class="popup-left-column">
                        <div class="ghostroar-popup-content">
                            <?php echo nl2br(htmlspecialchars($popup['contenu'])); ?>
                        </div>
                        
                        <?php if (!empty($popup['type'])): ?>
                        <div class="ghostroar-popup-type">
                            <div class="popup-type-icon">
                                <i class="fas fa-star"></i>
                            </div>
                            <span class="popup-type-badge"><?php echo htmlspecialchars($popup['type']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Bouton WhatsApp -->
                        <div class="popup-whatsapp-btn-container">
                            <a href="<?php echo $whatsapp_link; ?>" target="_blank" class="popup-whatsapp-btn">
                                <i class="fab fa-whatsapp"></i>
                                Contacter sur WhatsApp
                            </a>
                        </div>
                    </div>
                    
                    <!-- Colonne de droite pour l'image -->
                    <div class="popup-right-column">
                        <?php if (!empty($popup['image_url'])): ?>
                            <img src="<?php echo htmlspecialchars($popup['image_url']); ?>" 
                                 alt="Popup Image" 
                                 class="popup-featured-image">
                        <?php else: ?>
                            <!-- Image par défaut si aucune n'est fournie -->
                            <div class="popup-default-image">
                                <i class="fas fa-gift"></i>
                                <p>Offre spéciale</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Pied de page -->
            <div class="ghostroar-popup-footer">
                <div class="popup-brand">
                    <img src="assets/images/logo/app.png" alt="Ghostroar" class="popup-footer-logo">
                    <div class="popup-footer-text">
                        <div class="popup-dates">
                            <small>
                                <i class="far fa-calendar-alt"></i>
                                <?php 
                                echo date('d/m/Y', strtotime($popup['date_debut'])) . 
                                ' - ' . 
                                date('d/m/Y', strtotime($popup['date_fin']));
                                ?>
                            </small>
                        </div>
                        <small class="popup-company">© Ghostroar Digital</small>
                    </div>
                </div>
                <button class="ghostroar-popup-action-btn" onclick="closePopup(<?php echo $popup['id']; ?>)">
                    <i class="fas fa-check-circle"></i> Fermer
                </button>
            </div>
            
            <!-- Logo décoratif en bas à droite -->
            <div class="popup-corner-logo">
                <img src="assets/images/logo/app.png" alt="Ghostroar">
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<style>
/* Styles pour les popups */
.ghostroar-popup-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.8);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 9999;
    animation: fadeIn 0.3s ease;
}

.ghostroar-popup-card {
    background: linear-gradient(145deg, #ffffff, #f8f9fa);
    border-radius: 20px;
    width: 90%;
    max-width: 700px; /* Augmenté pour accommoder deux colonnes */
    box-shadow: 0 20px 60px rgba(14, 166, 3, 0.3);
    border: 3px solid #0ea603;
    overflow: hidden;
    animation: slideUp 0.4s ease;
    position: relative;
}

/* En-tête avec logo */
.ghostroar-popup-header {
    background: linear-gradient(to right, #0ea603, #0cc20e);
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 2px solid rgba(255, 255, 255, 0.2);
    position: relative;
    overflow: hidden;
}

.popup-logo-container {
    display: flex;
    align-items: center;
    gap: 15px;
}

.popup-logo {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    border: 3px solid white;
    padding: 5px;
    background: rgba(255, 255, 255, 0.1);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    transition: transform 0.3s ease;
}

.popup-logo:hover {
    transform: rotate(15deg) scale(1.1);
}

.popup-logo-text {
    display: flex;
    flex-direction: column;
}

.ghostroar-popup-title {
    color: white;
    font-size: 22px;
    font-weight: 700;
    margin: 0;
    text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
    line-height: 1.2;
}

.popup-subtitle {
    color: rgba(255, 255, 255, 0.9);
    font-size: 14px;
    font-weight: 500;
    margin-top: 5px;
    text-shadow: 1px 1px 1px rgba(0, 0, 0, 0.1);
}

/* Bouton de fermeture */
.ghostroar-popup-close {
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: white;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 18px;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.ghostroar-popup-close:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: rotate(90deg) scale(1.1);
}

/* Corps de la popup - NOUVEAU STYLE */
.ghostroar-popup-body {
    padding: 25px;
    position: relative;
    min-height: 300px;
}

.popup-content-wrapper {
    display: flex;
    gap: 30px;
    align-items: center;
    position: relative;
    z-index: 1;
}

.popup-left-column {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.popup-right-column {
    flex: 1;
    display: flex;
    justify-content: center;
    align-items: center;
}

.popup-watermark {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    opacity: 0.05;
    z-index: 0;
    pointer-events: none;
}

.popup-watermark img {
    width: 200px;
    height: 200px;
    filter: grayscale(100%);
}

.ghostroar-popup-content {
    color: #333;
    font-size: 18px;
    line-height: 1.6;
    text-align: left;
    padding: 20px;
    background: rgba(14, 166, 3, 0.05);
    border-radius: 15px;
    border-left: 5px solid #0ea603;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
}

/* Image en vedette */
.popup-featured-image {
    width: 100%;
    max-width: 300px;
    height: auto;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    border: 5px solid #0ea603;
    transition: all 0.3s ease;
}

.popup-featured-image:hover {
    transform: scale(1.05);
    box-shadow: 0 15px 40px rgba(14, 166, 3, 0.3);
}

.popup-default-image {
    width: 100%;
    max-width: 300px;
    height: 250px;
    background: linear-gradient(135deg, #0ea603, #0cc20e);
    border-radius: 15px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    color: white;
    box-shadow: 0 10px 30px rgba(14, 166, 3, 0.3);
    border: 5px solid white;
}

.popup-default-image i {
    font-size: 60px;
    margin-bottom: 15px;
    opacity: 0.9;
}

.popup-default-image p {
    font-size: 18px;
    font-weight: 600;
    text-align: center;
}

/* Bouton WhatsApp */
.popup-whatsapp-btn-container {
    margin-top: 15px;
}

.popup-whatsapp-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    background: linear-gradient(to right, #25D366, #128C7E);
    color: white;
    text-decoration: none;
    padding: 12px 30px;
    border-radius: 50px;
    font-weight: 600;
    font-size: 16px;
    transition: all 0.3s ease;
    box-shadow: 0 5px 15px rgba(37, 211, 102, 0.3);
    border: none;
    cursor: pointer;
    width: 100%;
    max-width: 300px;
}

.popup-whatsapp-btn:hover {
    background: linear-gradient(to right, #128C7E, #075E54);
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(37, 211, 102, 0.4);
    color: white;
}

.popup-whatsapp-btn i {
    font-size: 20px;
}

/* Type de popup */
.ghostroar-popup-type {
    display: flex;
    align-items: center;
    gap: 10px;
}

.popup-type-icon {
    background: linear-gradient(to right, #0ea603, #0cc20e);
    color: white;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    box-shadow: 0 4px 10px rgba(14, 166, 3, 0.3);
}

.popup-type-badge {
    display: inline-block;
    background: linear-gradient(to right, #0ea603, #0cc20e);
    color: white;
    padding: 8px 20px;
    border-radius: 25px;
    font-size: 14px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    box-shadow: 0 4px 15px rgba(14, 166, 3, 0.2);
}

/* Pied de page */
.ghostroar-popup-footer {
    padding: 20px;
    background: #f8f9fa;
    border-top: 1px solid #e9ecef;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.popup-brand {
    display: flex;
    align-items: center;
    gap: 12px;
}

.popup-footer-logo {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    border: 2px solid #0ea603;
    padding: 3px;
    background: white;
    box-shadow: 0 3px 10px rgba(14, 166, 3, 0.2);
}

.popup-footer-text {
    display: flex;
    flex-direction: column;
}

.popup-dates {
    color: #666;
    font-size: 13px;
    font-weight: 500;
}

.popup-dates i {
    color: #0ea603;
    margin-right: 5px;
}

.popup-company {
    color: #0ea603;
    font-weight: 600;
    font-size: 12px;
    margin-top: 3px;
}

/* Bouton d'action */
.ghostroar-popup-action-btn {
    background: linear-gradient(to right, #0ea603, #0cc20e);
    color: white;
    border: none;
    padding: 10px 25px;
    border-radius: 25px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 5px 15px rgba(14, 166, 3, 0.2);
    display: flex;
    align-items: center;
    gap: 8px;
}

.ghostroar-popup-action-btn:hover {
    background: linear-gradient(to right, #0cc20e, #0a8c03);
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(14, 166, 3, 0.3);
}

/* Logo décoratif en coin */
.popup-corner-logo {
    position: absolute;
    bottom: 15px;
    right: 15px;
    width: 50px;
    height: 50px;
    opacity: 0.1;
    z-index: 0;
}

.popup-corner-logo img {
    width: 100%;
    height: 100%;
    filter: grayscale(100%);
}

/* Animation d'onde sur le header */
.ghostroar-popup-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 100%;
    background: linear-gradient(90deg, 
        transparent 0%, 
        rgba(255, 255, 255, 0.1) 50%, 
        transparent 100%);
    animation: wave 3s infinite linear;
    background-size: 200% 100%;
}

@keyframes wave {
    0% { background-position: -200% 0; }
    100% { background-position: 200% 0; }
}

/* Animations */
@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(50px) scale(0.95);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

@keyframes slideDown {
    from {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
    to {
        opacity: 0;
        transform: translateY(50px) scale(0.95);
    }
}

@keyframes pulse {
    0% { box-shadow: 0 0 0 0 rgba(14, 166, 3, 0.4); }
    70% { box-shadow: 0 0 0 10px rgba(14, 166, 3, 0); }
    100% { box-shadow: 0 0 0 0 rgba(14, 166, 3, 0); }
}

/* Effet de pulse sur le logo */
.popup-logo {
    animation: pulse 2s infinite;
}

/* Animation pour le bouton WhatsApp */
@keyframes whatsappPulse {
    0% { box-shadow: 0 0 0 0 rgba(37, 211, 102, 0.4); }
    70% { box-shadow: 0 0 0 10px rgba(37, 211, 102, 0); }
    100% { box-shadow: 0 0 0 0 rgba(37, 211, 102, 0); }
}

.popup-whatsapp-btn {
    animation: whatsappPulse 2s infinite;
}

/* Responsive */
@media (max-width: 768px) {
    .ghostroar-popup-card {
        width: 95%;
        max-width: 500px;
        margin: 20px;
    }
    
    .popup-content-wrapper {
        flex-direction: column;
        gap: 20px;
    }
    
    .popup-left-column,
    .popup-right-column {
        width: 100%;
    }
    
    .popup-featured-image {
        max-width: 250px;
    }
    
    .ghostroar-popup-header {
        padding: 15px;
    }
    
    .popup-logo {
        width: 50px;
        height: 50px;
    }
    
    .ghostroar-popup-title {
        font-size: 18px;
    }
    
    .popup-subtitle {
        font-size: 12px;
    }
    
    .ghostroar-popup-body {
        padding: 20px;
    }
    
    .popup-watermark img {
        width: 150px;
        height: 150px;
    }
    
    .ghostroar-popup-content {
        font-size: 16px;
        padding: 15px;
    }
    
    .ghostroar-popup-footer {
        flex-direction: column;
        gap: 15px;
        text-align: center;
    }
    
    .popup-brand {
        justify-content: center;
        width: 100%;
    }
    
    .popup-corner-logo {
        width: 40px;
        height: 40px;
        bottom: 10px;
        right: 10px;
    }
}

@media (max-width: 480px) {
    .ghostroar-popup-header {
        flex-direction: column;
        text-align: center;
        gap: 15px;
    }
    
    .popup-logo-container {
        flex-direction: column;
        text-align: center;
    }
    
    .ghostroar-popup-title {
        font-size: 16px;
    }
    
    .ghostroar-popup-content {
        font-size: 15px;
        padding: 12px;
    }
    
    .popup-type-badge {
        font-size: 12px;
        padding: 6px 15px;
    }
    
    .popup-whatsapp-btn {
        padding: 10px 20px;
        font-size: 14px;
    }
    
    .popup-featured-image {
        max-width: 200px;
    }
}

/* Effet de brillance sur les logos au survol */
.popup-logo:hover,
.popup-footer-logo:hover {
    filter: brightness(1.1) drop-shadow(0 0 8px rgba(14, 166, 3, 0.5));
}
</style>

<script>
// Gestion des popups
document.addEventListener('DOMContentLoaded', function() {
    // Afficher la première popup avec un délai
    setTimeout(function() {
        const firstPopup = document.querySelector('.ghostroar-popup-overlay');
        if (firstPopup) {
            firstPopup.style.display = 'flex';
            // Ajouter une classe pour l'animation du logo
            const logo = firstPopup.querySelector('.popup-logo');
            if (logo) {
                setTimeout(() => {
                    logo.style.animation = 'pulse 2s infinite';
                }, 500);
            }
            
            // Animation pour le bouton WhatsApp
            const whatsappBtn = firstPopup.querySelector('.popup-whatsapp-btn');
            if (whatsappBtn) {
                setTimeout(() => {
                    whatsappBtn.style.animation = 'whatsappPulse 2s infinite';
                }, 1000);
            }
        }
    }, 1000);
    
    // Sauvegarder les popups fermées dans localStorage
    const closedPopups = JSON.parse(localStorage.getItem('ghostroar_closed_popups') || '[]');
    
    // Masquer les popups déjà fermées
    closedPopups.forEach(function(id) {
        const popup = document.getElementById('popup-' + id);
        if (popup) {
            popup.style.display = 'none';
        }
    });
    
    // Ajouter des effets aux logos
    document.querySelectorAll('.popup-logo, .popup-footer-logo').forEach(function(logo) {
        logo.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.1)';
            this.style.transition = 'transform 0.3s ease';
        });
        
        logo.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
    });
});

function closePopup(popupId) {
    const popup = document.getElementById('popup-' + popupId);
    if (popup) {
        // Animation de fermeture
        const popupCard = popup.querySelector('.ghostroar-popup-card');
        if (popupCard) {
            popupCard.style.animation = 'slideDown 0.3s ease';
        }
        
        setTimeout(function() {
            popup.style.display = 'none';
            
            // Sauvegarder dans localStorage
            const closedPopups = JSON.parse(localStorage.getItem('ghostroar_closed_popups') || '[]');
            if (!closedPopups.includes(popupId)) {
                closedPopups.push(popupId);
                localStorage.setItem('ghostroar_closed_popups', JSON.stringify(closedPopups));
            }
            
            // Afficher la popup suivante si disponible
            showNextPopup();
        }, 300);
    }
}

function showNextPopup() {
    const visiblePopups = document.querySelectorAll('.ghostroar-popup-overlay[style="display: flex;"]');
    const allPopups = document.querySelectorAll('.ghostroar-popup-overlay');
    
    // Si aucune popup n'est visible, trouver la prochaine non fermée
    if (visiblePopups.length === 0) {
        const closedPopups = JSON.parse(localStorage.getItem('ghostroar_closed_popups') || '[]');
        
        for (let popup of allPopups) {
            const popupId = popup.id.split('-')[1];
            if (!closedPopups.includes(parseInt(popupId))) {
                popup.style.display = 'flex';
                // Animer le logo
                const logo = popup.querySelector('.popup-logo');
                if (logo) {
                    setTimeout(() => {
                        logo.style.animation = 'pulse 2s infinite';
                    }, 500);
                }
                // Animer le bouton WhatsApp
                const whatsappBtn = popup.querySelector('.popup-whatsapp-btn');
                if (whatsappBtn) {
                    setTimeout(() => {
                        whatsappBtn.style.animation = 'whatsappPulse 2s infinite';
                    }, 1000);
                }
                break;
            }
        }
    }
}

// Fermer avec la touche ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const visiblePopup = document.querySelector('.ghostroar-popup-overlay[style="display: flex;"]');
        if (visiblePopup) {
            const popupId = visiblePopup.id.split('-')[1];
            closePopup(popupId);
        }
    }
});

// Fermer en cliquant à l'extérieur
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('ghostroar-popup-overlay')) {
        const popupId = e.target.id.split('-')[1];
        closePopup(popupId);
    }
});

// Effet spécial pour les logos au clic
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('popup-logo') || 
        e.target.classList.contains('popup-footer-logo') ||
        e.target.parentNode.classList.contains('popup-logo') ||
        e.target.parentNode.classList.contains('popup-footer-logo')) {
        
        const logo = e.target.classList.contains('popup-logo') ? e.target : 
                    e.target.classList.contains('popup-footer-logo') ? e.target :
                    e.target.parentNode;
        
        // Animation de clic
        logo.style.transform = 'scale(0.9)';
        setTimeout(() => {
            logo.style.transform = 'scale(1.1)';
            setTimeout(() => {
                logo.style.transform = 'scale(1)';
            }, 150);
        }, 150);
    }
});

// Animation pour l'image au survol
document.addEventListener('DOMContentLoaded', function() {
    const images = document.querySelectorAll('.popup-featured-image');
    images.forEach(function(img) {
        img.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.05)';
        });
        
        img.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
    });
});
</script>
<?php endif; ?>