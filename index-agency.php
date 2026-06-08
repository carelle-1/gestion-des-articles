<?php
// Inclure les fonctions
require_once 'functions.php';

// Déterminer le type de page pour les fonctions
$page_type = 'agency';

// Récupérer les métadonnées
$page_title = getPageTitle($page_type);
$meta_description = getMetaDescription($page_type);
?>
<!doctype html>
<html lang="fr">
<head>
    <!-- Global site tag (gtag.js) - Google Analytics -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-S9LJ2MPT2J"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'G-S9LJ2MPT2J');
    </script>

    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    
    <!-- Métadonnées dynamiques -->
    <meta name="dc.title" content="<?php echo htmlspecialchars($page_title); ?>"/>
    <meta http-equiv="Content-Language" content="fr-FR">
    <meta name="author" content="Ghostroar Digital">
    <meta name="keywords" content="cameroun, community management, gestion des pages, entreprises, E-réputation, reputation, visibilité, redaction web, création de contenus">
    <meta name="dc.description" content="<?php echo htmlspecialchars($meta_description); ?>"/>
    <meta name="dc.relation" content="https://www.ghostroar.com/index-agency.php"/>
    <meta name="dc.source" content="https://www.ghostroar.com/"/>
    <meta name="dc.language" content="fr_FR"/>
    <meta name="description" content="<?php echo htmlspecialchars($meta_description); ?>"/>
    <meta name="robots" content="index, follow"/>
    <meta name="googlebot" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1"/>
    <meta name="bingbot" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1"/>
    <link rel="canonical" href="https://www.ghostroar.com/index-agency.php"/>
    <meta property="og:url" content="https://www.ghostroar.com/index-agency.php"/>
    <meta property="og:site_name" content="Ghostroar Digital"/>
    <meta property="og:locale" content="fr_FR"/>
    <meta property="og:type" content="article"/>
    <meta property="og:title" content="<?php echo htmlspecialchars($page_title); ?>"/>
    <meta property="og:description" content="<?php echo htmlspecialchars($meta_description); ?>"/>
    <meta property="og:image" content="https://ghostroar.com/assets/images/service/app_service2.jpg"/>
    <meta property="og:image:secure_url" content="https://ghostroar.com/assets/images/service/app_service2.jpg"/>
    <meta property="og:image:width" content="1024"/>
    <meta property="og:image:height" content="547"/>
    <meta name="twitter:card" content="summary"/>
    <meta name="twitter:title" content="<?php echo htmlspecialchars($page_title); ?>"/>
    <meta name="twitter:description" content="<?php echo htmlspecialchars($meta_description); ?>"/>
    <meta name="twitter:image" content="https://ghostroar.com/assets/images/service/app_service2.jpg"/>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css?family=Roboto&display=swap" rel="stylesheet">
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/all.min.css">
    <link rel="stylesheet" href="assets/css/animate.css">
    <link rel="stylesheet" href="assets/css/lightcase.css">
    <link rel="stylesheet" href="assets/css/swiper.min.css">
    <link rel="shortcut icon" href="assets/images/logo/app.png">
    <link rel="stylesheet" href="assets/css/style.css">

    <title><?php echo htmlspecialchars($page_title); ?></title>
</head>
<body data-spy="scroll" class="overflow-auto">
    <!-- preloader start here -->
    <div class="preloader">
        <div class="preloader-inner">
            <div class="preloader-icon">
                <span></span>
                <span></span>
            </div>
        </div>
    </div>
    <!-- preloader ending here -->
    
    <!-- Header -->
    <?php include 'include/header.php'; ?>

    <!-- banner area start -->
    <section class="banner-area">
        <div class="animate-bubble">
            <div class="bubble a-one"></div>
            <div class="bubble a-three"></div>
            <div class="bubble a-four"></div>
            <div class="bubble a-six"></div>
            <div class="bubble a-eight">
                <img src="assets/images/banner/shape/a3.png" alt="Ghostroar">
            </div>
            <div class="bubble a-nine">
                <img src="assets/images/banner/shape/a3.png" alt="Ghostroar">
            </div>
            <div class="bubble a-ten">
                <img src="assets/images/banner/shape/a3.png" alt="Ghostroar">
            </div>
        </div>
        <div class="banner-position">
            <div class="container">
                <div class="section-wrapper">
                    <div class="banner-text">
                        <h2 class="wow" style="color:#fff;">
                            <?php echo getSectionContent('banner_title', $page_type); ?>
                        </h2>
                        <p style="color:#fff;">
                            <?php echo getSectionContent('banner_description', $page_type); ?>
                        </p>
                        <a href="#services" class="custom-btn">
                            <span><?php echo getSectionContent('banner_button', $page_type); ?></span>
                        </a>
                    </div>
                    <div class="banner-thumb">
                        <img src="<?php echo getImageSection('banner_main_image', $page_type); ?>" alt="Ghostroar Digital">

                        <div class="thumb-left">
                            <img src="<?php echo getImageSection('banner_left_image', $page_type); ?>" style="width:375px;height:230px;" alt="Ghostroar Digital">
                        </div>
                        <div class="thumb-right">
                            <img src="<?php echo getImageSection('banner_right_image', $page_type); ?>" style="width:90px;height:90px;" alt="Ghostroar Digital">
                        </div>
                        <div class="thumb-top">
                            <img src="<?php echo getImageSection('banner_top_image', $page_type); ?>" style="width:90px;height:90px;" alt="Ghostroar Digital">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- banner area ends -->

    <!-- service area start -->
    <div class="service-area" style="background: linear-gradient(80deg, #011C15 50%, #096b02 82%);">
        <div class="container">
            <h3 style="color:#0ea603;"><?php echo getSectionContent('services_main_title', $page_type); ?></h3>
            <h5 style="color:#fff;"><?php echo getSectionContent('services_subtitle', $page_type); ?></h5>
            <p style="color:#fff;"><?php echo getSectionContent('services_description', $page_type); ?></p>
            <div class="section-wrapper">
                <div class="row justify-content-center">
                    <div class="col-xl-3 col-lg-4 col-md-6 col-12 serv">
                        <div class="post-content text-center service-content wow">
                            <div class="post-thumb">
                                <img src="<?php echo getImageSection('service1_icon', $page_type); ?>" style="width:90px;height:90px;" alt="Ghostroar">
                            </div>
                            <div class="post-text serv">
                                <h4 style="color:#0ea603;"><?php echo getSectionContent('service1_title', $page_type); ?></h4>
                                <p style="color:#fff;">
                                    <?php echo getSectionContent('service1_description', $page_type); ?>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-lg-4 col-md-6 col-12">
                        <div class="post-content text-center service-content wow">
                            <div class="post-thumb">
                                <img src="<?php echo getImageSection('service2_icon', $page_type); ?>" style="width:90px;height:90px;" alt="Ghostroar">
                            </div>
                            <div class="post-text">
                                <h4 style="color:#0ea603;"><?php echo getSectionContent('service2_title', $page_type); ?></h4>
                                <p style="color:#fff;">
                                    <?php echo getSectionContent('service2_description', $page_type); ?>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-lg-4 col-md-6 col-12">
                        <div class="post-content text-center service-content wow">
                            <div class="post-thumb">
                                <img src="<?php echo getImageSection('service3_icon', $page_type); ?>" style="width:110px;height:90px;" alt="Ghostroar service">
                            </div>
                            <div class="post-text">
                                <h4 style="color:#0ea603;"><?php echo getSectionContent('service3_title', $page_type); ?></h4>
                                <p style="color:#fff;">
                                    <?php echo getSectionContent('service3_description', $page_type); ?>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-lg-4 col-md-6 col-12">
                        <div class="post-content text-center service-content wow">
                            <div class="post-thumb">
                                <img src="<?php echo getImageSection('service4_icon', $page_type); ?>" style="width:110px;height:90px;" alt="service Ghostroar">
                            </div>
                            <div class="post-text">
                                <h4 style="color:#0ea603;"><?php echo getSectionContent('service4_title', $page_type); ?></h4>
                                <p style="color:#fff;">
                                    <?php echo getSectionContent('service4_description', $page_type); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- service area ends -->

    <!-- service one area start -->
    <div id="services" class="service-one">
        <div class="container">
            <div class="section-wrapper">
                <div class="row justify-content-center">
                    <div class="col-xl-8 col-md-12">
                        <div class="post-heading">
                            <h6><?php echo getSectionContent('evisibilite_section', $page_type); ?></h6>
                            <h3><?php echo getSectionContent('evisibilite_title', $page_type); ?></h3>
                            <p>
                                <?php echo getSectionContent('evisibilite_description', $page_type); ?>
                            </p>
                        </div>
                        <div class="row">
                            <div class="col-md-6 col-12">
                                <div class="post-content style-one">
                                    <div class="post-thumb">
                                        <img src="<?php echo getImageSection('content_icon', $page_type); ?>" style="padding:5px;width:90px;height:80px;" alt="service Ghostroar">
                                    </div>
                                    <div class="post-text">
                                        <h5><a href="#0"><?php echo getSectionContent('content_title', $page_type); ?></a></h5>
                                        <p>
                                            <?php echo getSectionContent('content_description', $page_type); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 col-12">
                                <div class="post-content style-one">
                                    <div class="post-thumb">
                                        <img src="<?php echo getImageSection('pub_icon', $page_type); ?>" style="width:110px;height:65px;" alt="service Ghostroar">
                                    </div>
                                    <div class="post-text">
                                        <h5><a href="#0"><?php echo getSectionContent('pub_title', $page_type); ?></a></h5>
                                        <p>
                                            <?php echo getSectionContent('pub_description', $page_type); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 col-12">
                                <div class="post-content style-one">
                                    <div class="post-thumb">
                                        <img src="<?php echo getImageSection('graph_icon', $page_type); ?>" style="width:60px;height:90px;" alt="service Ghostroar">
                                    </div>
                                    <div class="post-text">
                                        <h5><a href="#0"><?php echo getSectionContent('graph_title', $page_type); ?></a></h5>
                                        <p>
                                            <?php echo getSectionContent('graph_description', $page_type); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 col-12">
                                <div class="post-content style-one">
                                    <div class="post-thumb">
                                        <img src="<?php echo getImageSection('ref_icon', $page_type); ?>" style="width:80px;height:80px;" alt="service Ghostroar">
                                    </div>
                                    <div class="post-text">
                                        <h5><a href="#"><?php echo getSectionContent('ref_title', $page_type); ?></a></h5>
                                        <p>
                                            <?php echo getSectionContent('ref_description', $page_type); ?>
                                        </p>
                                    </div>
                                    <a href="contact.php" class="custom-btn">
                                        <span><?php echo getSectionContent('contact_button', $page_type); ?></span>
                                    </a><br>
                                </div>
                                <br>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-4 col-md-8">
                        <div class="service-thumb">
                            <img src="<?php echo getImageSection('service_ad_image', $page_type); ?>" alt="service Ghostroar">
                            <div class="thumb-left wow">
                                <img src="<?php echo getImageSection('service_star_image', $page_type); ?>" style="width:60px;height:60px;" alt="Ghostroar">
                            </div>
                            <div class="thumb-right wow">
                                <img src="<?php echo getImageSection('service_like_image', $page_type); ?>" style="width:80px;height:80px;" alt="Ghostroar">
                            </div>
                            <div class="thumb-medile wow">
                                <img src="<?php echo getImageSection('service_love_image', $page_type); ?>" style="width:90px;height:80px;" alt="Ghostroar">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- service one area ends -->

    <!-- service two area start -->
    <div class="service-two">
        <div class="container">
            <div class="row style-two align-items-center">
                <div class="col-xl-6 col-lg-6 col-12">
                    <div class="service-thumb">
                        <img src="<?php echo getImageSection('google_image', $page_type); ?>" class="wow" alt="service Ghostroar">
                        <div class="top-thumb wow">
                            <img src="<?php echo getImageSection('com_image', $page_type); ?>" alt="service Ghostroar">
                        </div>
                        <div class="bottom-thumb wow">
                            <img src="<?php echo getImageSection('slider_image', $page_type); ?>" alt="service Ghostroar">
                        </div>
                    </div>
                    <div style=""><img src="<?php echo getImageSection('say_gif', $page_type); ?>" alt="service Ghostroar"></div>
                </div>

                <div class="col-xl-6 col-lg-6 col-12">
                    <div class="post-heading">
                        <h6><?php echo getSectionContent('ereputation_section', $page_type); ?></h6>
                        <h3><?php echo getSectionContent('ereputation_title', $page_type); ?></h3>
                        <p><?php echo getSectionContent('ereputation_description', $page_type); ?></p>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="post-content style-one">
                                <div class="post-thumb">
                                    <img src="<?php echo getImageSection('pers_icon', $page_type); ?>" style="padding:5px;width:90px;height:80px;" alt="service Ghostroar">
                                </div>
                                <div class="post-text">
                                    <h5><a href="#0"><?php echo getSectionContent('ereputation_pers_title', $page_type); ?></a></h5>
                                    <p>
                                        <?php echo getSectionContent('ereputation_pers_description', $page_type); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="post-content style-one">
                                <div class="post-thumb">
                                    <img src="<?php echo getImageSection('prod_icon', $page_type); ?>" style="width:80px;height:80px;" alt="service Ghostroar">
                                </div>
                                <div class="post-text">
                                    <h5><a href="#0"><?php echo getSectionContent('ereputation_prod_title', $page_type); ?></a></h5>
                                    <p>
                                        <?php echo getSectionContent('ereputation_prod_description', $page_type); ?>
                                    </p>
                                </div>
                            </div><br>
                            <h5><?php echo getSectionContent('warning_message', $page_type); ?></h5>
                            <a href="contact.php" class="custom-btn">
                                <span><?php echo getSectionContent('contact_button_2', $page_type); ?></span>
                            </a>
                            <a href="https://wa.me/237651395504" style="background:#000 !important;" class="custom-btn active">
                                <span style="color:#fff !important;"><?php echo getSectionContent('devis_button', $page_type); ?></span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- service two area start -->

    <!-- Footer -->
    <?php include 'include/footer.php'; ?>

    <!--scroll up-->
    <div class="scroll-top">
        <div class="scrollToTop active">
            <span>
                <i class="fas fa-arrow-up"></i>
            </span>
        </div>
    </div>
    <!--scroll up-->
    
    <!-- JavaScript Files -->
    <script src="assets/js/jquery.js"></script>
    <script src="assets/js/bootstrap.min.js"></script>
    <script src="assets/js/fontawesome.min.js"></script>
    <script src="assets/js/jquery.waypoints.min.js"></script>
    <script src="assets/js/imagesloaded.pkgd.min.js"></script>
    <script src="assets/js/jquery.counterup.min.js"></script>
    <script src="assets/js/count-down.js"></script>
    <script src="assets/js/isotope-min.js"></script>
    <script src="assets/js/lightcase.js"></script>
    <script src="assets/js/swiper.min.js"></script>
    <script src="assets/js/theia-sticky-sidebar.js"></script>
    <script src="assets/js/wow.min.js"></script>
    <script src="assets/js/active.js"></script>
</body>
</html>