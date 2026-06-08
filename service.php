<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nos Services - Entreprise TEL</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
    <style>
        /* Variables de couleur verte */
        *{

        }
        :root {
            --green: #10b981;
            --green-dark: #059669;
            --green-light: #34d399;
            --green-extra-light: #d1fae5;
            
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --gray-900: #111827;
            
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-green: 0 10px 15px -3px rgba(16, 185, 129, 0.2), 0 4px 6px -2px rgba(16, 185, 129, 0.1);
            
            --radius: 12px;
            --radius-lg: 16px;
            --radius-full: 9999px;
            
            --transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Century Gothic;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f9fafb;
            color: var(--gray-800);
            line-height: 1.6;
            padding: 20px;
        }
        
        /* Container principal */
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        /* En-tête */
        .header {
            text-align: center;
            margin-bottom: 60px;
            padding: 0 20px;
        }
        
        .badge {
            display: inline-block;
            /* background: linear-gradient(135deg, var(--green), var(--green-dark)); */
            background: green;
            color: white;
            padding: 10px 24px;
            border-radius: var(--radius-full);
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 24px;
            box-shadow: var(--shadow-green);
        }
        
        .title {
            font-size: 42px;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 20px;
            line-height: 1.2;
        }
        
        .title span {
            /* background: linear-gradient(135deg, var(--green), var(--green-dark)); */
            background: green;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .subtitle {
            font-size: 18px;
            color: var(--gray-600);
            max-width: 600px;
            margin: 0 auto;
        }
        
        /* Grille de services */
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-bottom: 80px;
        }
        
        /* Carte de service */
        .service-card {
            background: white;
            border-radius: var(--radius-lg);
            padding: 32px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid var(--gray-200);
            cursor: pointer;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .service-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
            border-color: var(--green-light);
        }
        
        /* Icône */
        .service-icon {
            width: 70px;
            height: 70px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 24px;
            font-size: 28px;
            color: white;
            background: linear-gradient(135deg, var(--green), var(--green-dark));
        }
        
        .service-card.security .service-icon {
            background: linear-gradient(135deg, #06b6d4, #0891b2);
        }
        
        .service-card.hosting .service-icon {
            background: linear-gradient(135deg, #14b8a6, #0d9488);
        }
        
        .service-card.management .service-icon {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }
        
        .service-card:hover .service-icon {
            transform: scale(1.1);
        }
        
        /* Contenu */
        .service-title {
            font-size: 22px;
            font-weight: 600;
            color: var(--gray-900);
            margin-bottom: 16px;
        }
        
        .service-description {
            font-size: 16px;
            color: var(--gray-600);
            margin-bottom: 24px;
            flex-grow: 1;
        }
        
        /* Liste de fonctionnalités */
        .features {
            list-style: none;
            margin-bottom: 24px;
        }
        
        .features li {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
            font-size: 15px;
            color: var(--gray-700);
        }
        
        .features li i {
            color: var(--green);
            font-size: 14px;
        }
        
        .service-card.security .features li i {
            /* color: #06b6d4; */
            color: rgba(3, 243, 15, 0.68);
        }
        
        .service-card.hosting .features li i {
            /* color: #14b8a6; */
            color: rgba(3, 243, 15, 0.68);
        }
        
        .service-card.management .features li i {
            color: #f59e0b;
        }
        
        /* Bouton */
        .service-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--gray-100);
            color: var(--gray-700);
            padding: 12px 24px;
            border-radius: var(--radius-full);
            text-decoration: none;
            font-weight: 600;
            font-size: 15px;
            transition: var(--transition);
            border: 2px solid transparent;
        }
        
        .service-card:hover .service-btn {
            background: linear-gradient(135deg, var(--green), var(--green-dark));
            color: white;
            transform: translateX(5px);
        }
        
        .service-card.security:hover .service-btn {
            /* background: linear-gradient(135deg, #06b6d4, #0891b2); */
            background: linear-gradient(135deg, #50f702d3, #2cd601d2);
        }
        
        .service-card.hosting:hover .service-btn {
            /* background: linear-gradient(135deg, #14b8a6, #0d9488); */
            background: linear-gradient(135deg, rgba(2, 240, 81, 1), #41e002ff);
        }
        
        .service-card.management:hover .service-btn {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }
        
        /* Section CTA */
        .cta-section {
            text-align: center;
            padding: 60px 40px;
            background: linear-gradient(135deg, var(--green-extra-light), white);
            border-radius: var(--radius-lg);
            margin-top: 40px;
        }
        
        .cta-title {
            font-size: 32px;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 16px;
        }
        
        .cta-text {
            font-size: 18px;
            color: var(--gray-600);
            max-width: 500px;
            margin: 0 auto 32px;
        }
        
        .cta-btn {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            background: linear-gradient(135deg, var(--green), var(--green-dark));
            color: white;
            padding: 16px 40px;
            border: none;
            border-radius: var(--radius-full);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: var(--shadow-green);
        }
        
        .cta-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 25px -5px rgba(16, 185, 129, 0.2);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .title {
                font-size: 32px;
            }
            
            .services-grid {
                grid-template-columns: 1fr;
                gap: 24px;
            }
            
            .service-card {
                padding: 24px;
            }
            
            .cta-section {
                padding: 40px 24px;
            }
            
            .cta-title {
                font-size: 24px;
            }
        }
        
        @media (max-width: 480px) {
            body {
                padding: 16px;
            }
            
            .title {
                font-size: 28px;
            }
            
            .subtitle {
                font-size: 16px;
            }
        }
        
        /* Animation d'apparition */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .fade-in {
            animation: fadeIn 0.6s ease forwards;
        }
        
        .service-card {
            opacity: 0;
            animation: fadeIn 0.6s ease forwards;
        }
        
        .service-card:nth-child(1) { animation-delay: 0.1s; }
        .service-card:nth-child(2) { animation-delay: 0.2s; }
        .service-card:nth-child(3) { animation-delay: 0.3s; }
        .service-card:nth-child(4) { animation-delay: 0.4s; }
    </style>
</head>
<body>
    <div class="container">
        <!-- En-tête -->
        <div class="header fade-in">
            <div class="badge">
                <i class="fas fa-star"></i> NOS EXPERTISES
            </div>
            <h1 class="title">
                Solutions <span>Digitales</span> Complètes
            </h1>
            <p class="subtitle">
                Découvrez nos services professionnels conçus pour propulser 
                votre entreprise dans l'ère numérique.
            </p>
        </div>
        
        <!-- Grille de services -->
        <div class="services-grid">
            <!-- Développement d'Applications -->
            <div class="service-card development" 
                 data-url="index1.php">
                <div class="service-icon">
                    <i class="fas fa-code"></i>
                </div>
                <h3 class="service-title">Développement d'Applications</h3>
                <p class="service-description">
                    Création d'applications web et mobiles sur mesure, optimisées pour la performance 
                    et l'expérience utilisateur.
                </p>
                <ul class="features">
                    <li><i class="fas fa-check"></i> Applications Web Responsive</li>
                    <li><i class="fas fa-check"></i> Développement Mobile Native</li>
                    <li><i class="fas fa-check"></i> API REST & Microservices</li>
                    <li><i class="fas fa-check"></i> Applications PWA</li>
                </ul>
                <div class="service-btn">
                    <span>Explorer ce service</span>
                    <i class="fas fa-arrow-right"></i>
                </div>
            </div>
            
            <!-- Sécurité Informatique -->
            <!-- <div class="service-card security" 
                 data-url="index-sec.php">
                <div class="service-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h3 class="service-title">Sécurité Informatique</h3>
                <p class="service-description">
                    Protection complète de vos systèmes et données avec des solutions de sécurité 
                    avancées et des audits réguliers.
                </p>
                <ul class="features">
                    <li><i class="fas fa-check"></i> Audit de Sécurité</li>
                    <li><i class="fas fa-check"></i> Protection DDoS</li>
                    <li><i class="fas fa-check"></i> Surveillance 24/7</li>
                    <li><i class="fas fa-check"></i> Formation Sécurité</li>
                </ul>
                <div class="service-btn">
                    <span>Sécuriser mon entreprise</span>
                    <i class="fas fa-arrow-right"></i>
                </div>
            </div> -->
            
            <!-- Hébergement Web -->
            <div class="service-card hosting" 
                 data-url="index-host.php">
                <div class="service-icon">
                    <i class="fas fa-server"></i>
                </div>
                <h3 class="service-title">Hébergement Web</h3>
                <p class="service-description">
                    Solutions d'hébergement performantes et sécurisées avec support technique 
                    expert et garantie de disponibilité.
                </p>
                <ul class="features">
                    <li><i class="fas fa-check"></i> Serveurs Cloud Scalables</li>
                    <li><i class="fas fa-check"></i> Certificats SSL Gratuits</li>
                    <li><i class="fas fa-check"></i> Sauvegarde Automatique</li>
                    <li><i class="fas fa-check"></i> Support 24h/24</li>
                </ul>
                <div class="service-btn">
                    <span>Choisir un hébergement</span>
                    <i class="fas fa-arrow-right"></i>
                </div>
            </div>
            
            <!-- Management IT -->
            <div class="service-card management" 
                 data-url="index-agency.php">
                <div class="service-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h3 class="service-title">Management IT</h3>
                <p class="service-description">
                    Le marketing digital estr l'art de connecter une marque au bon public, au bon
                    moment et par les bons canaux grâce à la puissance d'internet
                </p>
                <ul class="features">
                    <li><i class="fas fa-check"></i> La visibilité en ligne</li>
                    <li><i class="fas fa-check"></i> L'attraction et l'acquisition des clients</li>
                    <li><i class="fas fa-check"></i> L'engagement et la relation client</li>
                    <li><i class="fas fa-check"></i> L'analyse et l'optimisation</li>
                </ul>
                <div class="service-btn">
                    <span>Optimiser mon IT</span>
                    <i class="fas fa-arrow-right"></i>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Gestion des clics sur les cartes de service
            document.querySelectorAll('.service-card').forEach(card => {
                card.addEventListener('click', function(e) {
                    // Ne pas rediriger si on clique sur le bouton
                    if (e.target.closest('.service-btn')) {
                        return;
                    }
                    
                    const url = this.getAttribute('data-url');
                    if (url) {
                        // Animation de clic
                        this.style.transform = 'scale(0.98)';
                        setTimeout(() => {
                            this.style.transform = '';
                            window.location.href = url;
                        }, 150);
                    }
                });
            });
            
            // Gestion des clics sur les boutons de service
            document.querySelectorAll('.service-btn').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation(); // Empêcher le clic sur la carte
                    const card = this.closest('.service-card');
                    const url = card.getAttribute('data-url');
                    
                    if (url) {
                        // Animation sur le bouton
                        this.style.transform = 'scale(0.95)';
                        setTimeout(() => {
                            this.style.transform = '';
                            window.location.href = url;
                        }, 150);
                    }
                });
            });
            
            // Bouton de contact
            const contactBtn = document.getElementById('contactBtn');
            if (contactBtn) {
                contactBtn.addEventListener('click', function() {
                    // Animation
                    this.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        this.style.transform = '';
                        window.location.href = 'contact.php';
                    }, 150);
                });
            }
            
            // Animation au chargement
            setTimeout(() => {
                document.body.style.opacity = '1';
            }, 100);
            
            // Animation des cartes au défilement
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, {
                threshold: 0.1
            });
            
            document.querySelectorAll('.service-card').forEach(card => {
                observer.observe(card);
            });
        });
        
        // Animation au chargement de la page
        window.addEventListener('load', function() {
            document.body.style.opacity = '0';
            document.body.style.transition = 'opacity 0.3s ease';
            
            setTimeout(() => {
                document.body.style.opacity = '1';
            }, 100);
        });
    </script>
</body>
</html>