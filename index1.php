<?php
// index1.php - Version dynamique
require_once 'config.php'; // Assurez-vous que ce chemin est correct
$pdo = getConnection();

// Fonction pour récupérer le contenu d'une section
function getSectionContent($key, $default = '') {
    global $pdo;
    static $sections = null;
    
    if ($sections === null) {
        try {
            $stmt = $pdo->prepare("SELECT section_key, content, section_type FROM page_sections");
            $stmt->execute();
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $sections = [];
            foreach ($results as $row) {
                $sections[$row['section_key']] = $row['content'];
            }
        } catch(PDOException $e) {
            $sections = [];
        }
    }
    
    return isset($sections[$key]) ? $sections[$key] : $default;
}

// Fonction pour récupérer les statistiques
function getPageStats() {
    global $pdo;
    static $stats = null;
    
    if ($stats === null) {
        try {
            $stmt = $pdo->prepare("SELECT stat_key, stat_value, stat_label FROM page_stats ORDER BY display_order");
            $stmt->execute();
            $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            $stats = [];
        }
    }
    
    return $stats;
}

// Récupérer les statistiques
$stats = getPageStats();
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
    <link rel="manifest" href="/ghostroar.webmanifest"> 
   <meta name="dc.title" content="Développement d’applications Professionnelles et natives au Cameroun"/>
<meta http-equiv="Content-Language" content="fr-FR">
    <meta name="author" content="Ghostroar Digital">
<meta name="keywords" content="application, site web, Developpement, hebergement web, professionnelles, natives, referencement, android, ios, cameroun, yaoundé,  informatique, développeur, développement logiciel, programmation, langage de programmation, apps, codage, analyses de données, automatisation, systèmes informatiques, systèmes d'exploitation, réseaux informatiques, cloud computing, bases de données, comptabilité informatique, web développement, internet des objets, intelligence artificielle.">
<meta name="dc.description" content="GHOSTROAR DIGITAL est une entreprise spécialisé dans le développement d'applications (iOS, Android, Windows & Web), dans la sécurité informatique, l'hébergement web, le service Cloud, le Community Management, le referencement et la redaction web SEO."/>
<meta name="dc.relation" content="https://www.ghostroar.com/index.php
"/>
<meta name="dc.source" content="https://www.ghostroar.com/"/>
<meta name="dc.language" content="fr_FR"/>
<meta name="description" content="GHOSTROAR DIGITAL est une entreprise spécialisé dans le développement d'applications (iOS, Android, Windows & Web), dans la sécurité informatique, l'hébergement web, le service Cloud, le Community Management, le referencement et la redaction web SEO.
Développement informatique – Notre équipe fournit des solutions informatiques innovantes et rentables à des entreprises et des individus du monde entier. Notre groupe d'experts spécialistes de l'ingénierie logicielle et de l'informatique vise à améliorer votre productivité et à vous offrir les dernières technologies pour vous aider à réussir."/>
<meta name="robots" content="index, follow"/>
<meta name="googlebot" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1"/>
<meta name="bingbot" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1"/>
<link rel="canonical" href="https://www.ghostroar.com/index.php"/>
<meta property="og:url" content="https://www.ghostroar.com/index.php"/><meta property="og:site_name" content="Ghostroar Digital"/>
<meta property="og:locale" content="fr_FR"/>
<meta property="og:type" content="article"/>
<meta property="og:title" content="Développement d’applications Professionnelles et natives au Cameroun"/>
<meta property="og:description" content="GHOSTROAR DIGITAL est une entreprise spécialisé dans le développement d'applications (iOS, Android, Windows & Web), dans la sécurité informatique, l'hébergement web, le service Cloud, le Community Management, le referencement et la redaction web SEO."/>
<meta property="og:image" content="https://ghostroar.com/assets/images/service/app_service2.jpg"/>
<meta property="og:image:secure_url" content="https://ghostroar.com/assets/images/service/app_service2.jpg"/>
<meta property="og:image:width" content="1024"/>
<meta property="og:image:height" content="547"/>
<meta name="twitter:card" content="summary"/>
<meta name="twitter:title" content="Développement d’applications Professionnelles et natives au Cameroun"/>
<meta name="twitter:description" content="GHOSTROAR DIGITAL est une entreprise spécialisé dans le développement d'applications (iOS, Android, Windows & Web), dans la sécurité informatique, l'hébergement web, le service Cloud, le Community Management, le referencement et la redaction web SEO."/>
<meta name="twitter:image" content="https://ghostroar.com/assets/images/service/app_service2.jpg"/>
    
	<!---google fonts hear-->
	<link href="https://fonts.googleapis.com/css?family=Roboto&display=swap" rel="stylesheet">
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <!--font awesome css-->
	<link rel="stylesheet" href="assets/css/all.min.css">
	<!--animate css hear-->
	<link rel="stylesheet" href="assets/css/animate.css">
	<!-- light_case css -->
	<link rel="stylesheet" href="assets/css/lightcase.css">
	<!--swiper css-->
	<link rel="stylesheet" href="assets/css/swiper.min.css">
	<!-- shortcut image png is loaded -->
	<link rel="shortcut icon" href="assets/images/logo/app.png">
	<!-- style CSS is loaded -->
    <link rel="stylesheet" href="assets/css/style.css">

	<title>Ghostroar | Développement d'Applications</title>
	<meta name="google-site-verification" content="CmeFnTO5ScUF8xPDNfstg8Ofj-0GPRs5je3p5MM-yIY" />
  </head>
  <body data-spy="scroll" class="p-0 style-1 overflow-auto">
	 <style>
                        @keyframes blink {
                          0% {opacity:1;}
                          50% {opacity: 0;}}
                        .blink{animation: blink 5s infinite;}

                        @keyframes blink2 {
                          0% {opacity:1;}
                          50% {opacity: 0;}}
                        .blink2{animation: blink 1s infinite;}
                         </style>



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
	
	
	
	
	
	
	




<!--  cookies start -->
<script>
/*
* The JS file - shows a cookie pop up on the website in 1 sec. And then write a cookie about visiting the website.
*/
"use strict";

var btz_cookie_popup_html = `
<div id="btz-cookie-popup">
  <div class="btz-cookie-popup__c-p-card btz-cookie-popup__card">
    <div class="btz-cookie-popup__c-p-close btz-cookie-popup--close"></div>
    <div class="btz-cookie-popup__content">
      <img class="img-fluid" src="assets/images/logo/app.png" width="50" alt="Ghostroar">
      <h3>Nous utilisons des Cookies</h3>
      <p>Pour vous assurer toujours une meilleure expérience sur notre plateforme.</p>
      <button class="btz-cookie-popup__c-p-button">Okay</button>
    </div>
  </div>
</div>
`;

var btz_cookie_popup_css = document.createElement("style");
btz_cookie_popup_css.type = "text/css";
btz_cookie_popup_css.innerHTML = `
#btz-cookie-popup *, #btz-cookie-popup *:after, #btz-cookie-popup *:before {
  box-sizing: inherit !important;
}

#btz-cookie-popup {
  position: fixed !important;
  bottom: 10vh !important;
  left: 1px !important;
  z-index: 9999 !important;
  font-family: "Open Sans", HelveticaNeue, "Helvetica Neue", Helvetica, Arial, sans-serif !important;
  
}

#btz-cookie-popup .btz-cookie-popup__card {
  background: rgba(14,166,3,0.9) !important;
  border-radius:20px;

 -webkit-box-shadow: 10px 10px 15px -8px rgba(0,0,0,0.75);
-moz-box-shadow: 10px 10px 15px -8px rgba(0,0,0,0.75);
box-shadow: 10px 10px 15px -8px rgba(0,0,0,0.75);

  display: flex !important;
  flex-wrap: wrap !important;
  height: 175px !important;
  max-width: 100% !important;
  position: relative !important;
  width: 300px !important;
  line-height: 1.5 !important;
}

#btz-cookie-popup .btz-cookie-popup--closed {
  -webkit-animation: btz-cookie-popup--close 0.4s ease-in-out forwards !important;
          animation: btz-cookie-popup--close 0.4s ease-in-out forwards !important;
}

#btz-cookie-popup .btz-cookie-popup--opened {
  -webkit-animation: btz-cookie-popup--open 0.4s ease-in-out forwards !important;
          animation: btz-cookie-popup--open 0.4s ease-in-out forwards !important;
}

#btz-cookie-popup .btz-cookie-popup__content {
  padding: 15px 15px !important;
  text-align: center !important;
}

#btz-cookie-popup .btz-cookie-popup__content--text-bold {
  font-weight: 600 !important;
}

#btz-cookie-popup h3 {
  font-family: "Open Sans", HelveticaNeue, "Helvetica Neue", Helvetica, Arial, sans-serif !important;
  color: #fff !important;
  font-size: 18px !important;
  font-weight: 600 !important;
  margin: 0 0 0.5px !important;
}

#btz-cookie-popup p {
  font-family: "Open Sans","Century gothic", HelveticaNeue, "Helvetica Neue", Helvetica, Arial, sans-serif !important;
  font-size: 14px !important;
  color: #fff !important;
  margin: 10px 0 !important;
}

#btz-cookie-popup a {
  font-family: "Open Sans", HelveticaNeue, "Helvetica Neue/", Helvetica, Arial, sans-serif !important;
  font-size: 14px !important;
  color: #fff !important;
  text-decoration: underline !important;
}

#btz-cookie-popup button {
  font-family: "Open Sans", HelveticaNeue, "Helvetica Neue", Helvetica, Arial, sans-serif !important;
  background-image: linear-gradient(to bottom right, #ffffff, #ffffff) !important; border-radius: 12px;
  border: 2px solid #0ea603 !important;
  box-shadow: 0 5px 10px rgba(14,166,3, 0.7);
  color: #000 !important;
  cursor: pointer !important;
  font-size: 14px !important;
  height: 3em !important;
  line-height: 3em !important;
  padding: 0 3em !important;
  transition: box-shadow 0.3s ease !important;
  outline: none !important;
}
#btz-cookie-popup button:hover {
  box-shadow: 0 4px 5px 0 rgba(0, 0, 0, 0.14), 0 1px 10px 0 rgba(0, 0, 0, 0.12), 0 2px 4px -1px rgba(0, 0, 0, 0.3) !important;
}

#btz-cookie-popup .btz-cookie-popup--close:after {
  color: #fff !important;
  content: "X" !important;
  cursor: pointer !important;
  font-size: 14px !important;
  font-weight: 600 !important;
  position: absolute !important;
  right: 0.8em !important;
  top: 0.5em !important;
  -webkit-transform: scaleX(1.25) !important;
          transform: scaleX(1.25) !important;
  transition: color 0.3s ease !important;
  -webkit-user-select: none !important;
     -moz-user-select: none !important;
      -ms-user-select: none !important;
          user-select: none !important;
}
#btz-cookie-popup .btz-cookie-popup--close:hover:after {
  color: #212121 !important;
}

@-webkit-keyframes btz-cookie-popup--close {
  0% {
    opacity: 1;
    -webkit-transform: scale(1);
            transform: scale(1);
  }
  20% {
    -webkit-transform: scale(0.9, 1.1);
            transform: scale(0.9, 1.1);
  }
  100% {
    opacity: 0;
    -webkit-transform: scale(0);
            transform: scale(0);
  }
}

@keyframes btz-cookie-popup--close {
  0% {
    opacity: 1;
    -webkit-transform: scale(1);
            transform: scale(1);
  }
  20% {
    -webkit-transform: scale(0.9, 1.1);
            transform: scale(0.9, 1.1);
  }
  100% {
    opacity: 0;
    -webkit-transform: scale(0);
            transform: scale(0);
  }
}
@-webkit-keyframes btz-cookie-popup--open {
  0% {
    opacity: 0;
    -webkit-transform: scale(0);
            transform: scale(0);
  }
  80% {
    -webkit-transform: scale(0.9, 1.1);
            transform: scale(0.9, 1.1);
  }
  100% {
    opacity: 1;
    -webkit-transform: scale(1);
            transform: scale(1);
  }
}
@keyframes btz-cookie-popup__open {
  0% {
    opacity: 0;
    -webkit-transform: scale(0);
            transform: scale(0);
  }
  80% {
    -webkit-transform: scale(0.9, 1.1);
            transform: scale(0.9, 1.1);
  }
  100% {
    opacity: 1;
    -webkit-transform: scale(1);
            transform: scale(1);
  }
}
`;

function btzSetCookie(cname,cvalue,exdays) {
    var d = new Date();
    d.setTime(d.getTime() + (exdays*24*60*60*1000));
    var expires = "expires=" + d.toGMTString();
    document.cookie = cname + "=" + cvalue + ";" + expires + ";path=/";
}

function btzGetCookie(cname) {
    var name = cname + "=";
    var decodedCookie = decodeURIComponent(document.cookie);
    var ca = decodedCookie.split(';');
    for(var i = 0; i < ca.length; i++) {
        var c = ca[i];
        while (c.charAt(0) == ' ') {
            c = c.substring(1);
        }
        if (c.indexOf(name) == 0) {
            return c.substring(name.length, c.length);
        }
    }
    return "";
}

function btzCheckCookie() {
    var btz_cookie_popup_visited=btzGetCookie("cookie_pop_visited");
    if (btz_cookie_popup_visited != "") {
      console.log("Cookie popup visited: " + btz_cookie_popup_visited);
    } else {
      setTimeout(function () {
        
        var btz_cookie_popup_span = document.createElement('span');
        btz_cookie_popup_span.innerHTML = btz_cookie_popup_html;
        document.body.appendChild(btz_cookie_popup_span);
        document.body.appendChild(btz_cookie_popup_css);
                    
        var close = document.getElementsByClassName('btz-cookie-popup__c-p-close')[0];
        var card = document.getElementsByClassName('btz-cookie-popup__c-p-card')[0];
        var button = document.getElementsByClassName('btz-cookie-popup__c-p-button')[0];

        card.classList.add('btz-cookie-popup--opened');
        card.classList.remove('btz-cookie-popup--closed');

        card.addEventListener('click', function (e) {
          if (e.target === close | e.target === button) {
            card.classList.remove('btz-cookie-popup--opened');
            card.classList.add('btz-cookie-popup--closed');
            btzSetCookie("cookie_pop_visited", true, 365);
          }
        });
      }, 1000);
    }
};

setTimeout(function () {
  btzCheckCookie();
}, 1000); // 1 sec
</script>
<!--  cookies end -->

	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	<?php
include 'include/header.php';
?>
	<!-- banner area start -->
	<div class="app-banner">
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
		<div class="container  mybanner">
		     <style>
			    	    @media(min-width: 1024px) {
                         .mymargin { margin-top: -215px; }
                           }
                           
                        @media (max-width: 480px) {
    .mybanner{
        background-image: url(assets/images/banner/mybanner.jpg);
    }
}
@media (min-width: 481px) and (max-width: 1024px) {
    .mybanner{
        background-image:url(assets/images/banner/mybanner.jpg);
    }
}
            </style>
			<div class="baner-wrapper ">
			   <div class="banner-text mymargin" alt="Ghostroar service">

             <!--   <img src="assets/images/logo/mylogo.png" style="width:220px; position: relative; margin-top: -200px; z-index: 999;" alt="animate"> -->

					<h2 class="wow">
						<?php echo getSectionContent('banner_title', 'Développement<br><span style="color:#0ea603; font-weight: bold;">D\'Applications</span>'); ?>
					</h2>
					<p style="font-family:century gothic;">
						<?php echo htmlspecialchars_decode(getSectionContent('banner_subtitle', 'Obtenez le système d\'information ou l\'application dont vous avez besoin pour votre entreprise.')); ?>
					</p>
					<ul>
						<li>
							<a href="#app" class="custom-btn">
								<span>En Savoir +</span>
							</a>
						</li>
						<li>
							<a href="https://wa.me/237651395504" class="custom-btn active">
								<span>Demandez un devis</span>
							</a>
						</li>
						 
					</ul>
						<br>
						<div style="background:#fff;width:250px;padding:10px;border-radius:13px;">
						    <p style="color:#666;font-size:13px;">Trusted by Companies in the World</p>
						<img src="/images/trustpilot.png" style="width:120px;" alt="animate">&nbsp; 
						<img src="/images/ghost.png" style="width:35px;" alt="animate">&nbsp;
						<img src="/images/1.png" style="width:40px;" alt="animate">
						</div>
				</div>
				<div class="banner-thumb">
					<div class="thumb-content">
						<?php
$banner_image = getSectionContent('banner_image', 'assets/images/banner/code-dev.png');
if (file_exists($banner_image)): ?>
    <img src="<?php echo htmlspecialchars($banner_image); ?>" style="margin-top:-100px;" alt="Ghostroar service">
<?php else: ?>
    <img src="assets/images/banner/code-dev.png" style="margin-top:-100px;" alt="Ghostroar service">
<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
	</div>
	<!-- banner area ends -->





<a  href="https://wa.me/237651395504">
<div class="mybtnwa"> 
  <img src="wa.png" style="width:50px;" >
</div>


<div class="btnon">
<p class="blink2"><img src="on.png" style="width:20px;" ></p>
</div>
</a>







	<!-- clients area start -->
	<div class="clients-area" id="app">
		<div class="container">
			<div class="section-wrapper">
				<div class="row">
					<div class="col-xl-6 col-lg-6 col-12">
						<div class="post-content">
							<div class="post-heading">
								<span><?php echo htmlspecialchars_decode(getSectionContent('what_we_do_title', 'Ce que nous faisons')); ?></span>
								<h3 style="color:#888;"><?php echo htmlspecialchars_decode(getSectionContent('what_we_do_subtitle', 'Nous développons des applications et des systèmes d\'informations pour nos clients')); ?></h3>
							</div>
							<!-- client swiper -->
							<div class="clients-container">
								<div class="swiper-wrapper">
									<div class="swiper-slide">
										<div class="client-content">
											<div class="content-inner">
												<div class="client-thumb">
													<img src="assets/images/clients/android.png" alt="Ghostroar android">
												</div>
												<div class="client-text">
													<h5 style="color:#666; font-weight: bold;"><?php echo htmlspecialchars_decode(getSectionContent('android_card_title', 'Applications Android')); ?></h5>
													<p><?php echo htmlspecialchars_decode(getSectionContent('android_card_subtitle', '+ Déploiement sur Playstore')); ?></p>
												</div>
											</div>
											<p>
												<?php echo htmlspecialchars_decode(getSectionContent('android_card_content', 'Nous créons des applications Android natives qui offrent commodité, sécurité et stabilité à vos utilisateurs et permettent à votre entreprise d\'atteindre un niveau supérieur.')); ?>
											</p>
										</div>
									</div>

									<div class="swiper-slide">
										<div class="client-content">
											<div class="content-inner">
												<div class="client-thumb">
													<img src="assets/images/clients/ios.png" alt="Ghostroar ios">
												</div>
												<div class="client-text">
													<h5 style="color:#666; font-weight: bold;"><?php echo htmlspecialchars_decode(getSectionContent('ios_card_title', 'Applications iOS')); ?></h5>
													<p><?php echo htmlspecialchars_decode(getSectionContent('ios_card_subtitle', '+ Déploiement sur Appstore')); ?></p>
												</div>
											</div>
											<p>
												<?php echo htmlspecialchars_decode(getSectionContent('ios_card_content', 'Utilisant les derniers kits de développement et framework Apple tel que <b>iOS SDK</b> et le <b>Framework Xcode</b>, nous créons vos applications iOS afin de rendre votre entreprise plus compétitive sur le marché.')); ?>
											</p>
										</div>
									</div>

									<div class="swiper-slide">
										<div class="client-content">
											<div class="content-inner">
												<div class="client-thumb">
													<img src="assets/images/clients/windows.png" alt="Ghostroar windows">
												</div>
												<div class="client-text">
													<h5 style="color:#666; font-weight: bold;"><?php echo htmlspecialchars_decode(getSectionContent('windows_card_title', 'Applications Windows')); ?></h5>
													<p><?php echo htmlspecialchars_decode(getSectionContent('windows_card_subtitle', '+ Déploiement chez le client')); ?></p>
												</div>
											</div>
											<p>
												<?php echo htmlspecialchars_decode(getSectionContent('windows_card_content', 'Que ce soit pour digitaliser ou informatiser votre structure, nous vous concevons une application native capable de gérer votre activité afin d\'optimiser vos ressources et votre rendement.')); ?>
											</p>
										</div>
									</div>

									<div class="swiper-slide">
										<div class="client-content">
											<div class="content-inner">
												<div class="client-thumb">
													<img src="assets/images/clients/web.png" alt="Ghostroar application web">
												</div>
												<div class="client-text">
													<h5 style="color:#666; font-weight: bold;"><?php echo htmlspecialchars_decode(getSectionContent('web_card_title', 'Applications Web')); ?></h5>
													<p><?php echo htmlspecialchars_decode(getSectionContent('web_card_subtitle', '+ Hébergement en ligne')); ?></p>
												</div>
											</div>
											<p>
												<?php echo htmlspecialchars_decode(getSectionContent('web_card_content', 'Présenter vos services au monde entier, gérer vos partenaires, votre personnel et vos clients même à distance n\'a jamais été plus simple. En fonction de votre activité, nous vous concevons une application web sur mesure.')); ?>
											</p>
										</div>
									</div>
								</div>
								<!-- Add Arrows -->
								<!--<div class="client-button-next">
									<i class="fa fa-angle-left"></i>
								</div>
								<div class="client-button-prev">
									<i class="fa fa-angle-right"></i>
								</div> -->
								<a href="https://wa.me/237651395504" class="custom-btn"><span>Demandez un Devis</span></a><br><br>
							</div>
						</div>
					</div>

					<div class="col-xl-6 col-lg-6 col-12">
						<div class="post-thumb wow fadeInRight" data-wow-delay=".1s" data-wow-duration="1s">
							<?php
$clients_image = getSectionContent('clients_image', 'assets/images/clients/code.png');
if (file_exists($clients_image)): ?>
    <img style="width:115%; height:auto;" src="<?php echo htmlspecialchars($clients_image); ?>" alt="Ghostroar developpement">
<?php else: ?>
    <img style="width:115%; height:auto;" src="assets/images/clients/code.png" alt="Ghostroar developpement">
<?php endif; ?>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<!-- clients area ends -->


	<!-- sercive one area start -->
	<div class="app-serviece">
		<div class="container">
			<div class="section-wrapper">
				<div class="row align-items-center">
					<div class="col-xl-6 col-lg-6 col-12 style-two">
						<div class="post-content">
							<span><?php echo htmlspecialchars_decode(getSectionContent('digital_solution_title', 'Digital Solution Provider')); ?></span>
							<h3><?php echo htmlspecialchars_decode(getSectionContent('digital_solution_subtitle', 'Obtenez vous aussi votre Solution.')); ?></h3>
							<div>
								<?php echo getSectionContent('digital_solution_content', '<p>GHOSTROAR Digital développe des solutions dédiées pour répondre à votre cahier de charges précis et multi-dimensionnels. Vous obtenez toutes les options, modules et fonctionnalités que vous avez désiré pour la gestion, le contrôle et la maîtrise des activités de votre entreprise.</p>'); ?>
							</div>
						</div>
						<ul class="counter-wrapper">
							<?php foreach ($stats as $index => $stat): ?>
								<?php if ($index < 3): ?>
									<li class="counter-box">
										<div class="counter-content">
											<span class="counter"><?php echo $stat['stat_value']; ?></span>
											<p><?php echo htmlspecialchars($stat['stat_label']); ?></p>
										</div>
									</li>
								<?php endif; ?>
							<?php endforeach; ?>
						</ul>
						
						<ul class="counter-wrapper">
							<?php foreach ($stats as $index => $stat): ?>
								<?php if ($index >= 3 && $index < 6): ?>
									<li class="counter-box">
										<div class="counter-content">
											<span class="counter"><?php echo $stat['stat_value']; ?></span>
											<p><?php echo htmlspecialchars($stat['stat_label']); ?></p>
										</div>
									</li>
								<?php endif; ?>
							<?php endforeach; ?>
						</ul>
					<br>Vous avez également besoin d'une application, d'un site internet ou d'un système de gestion, demandez conseil et des professionnels connectés tous les
					jours ouvrables. Ils auront un plaisir à répondre à toutes vos questions.<br> <center>
					    <div class="herder-icon">
						<a href="https://wa.me/237651395504" class="custom-btn">
							<span>Demander conseil</span>
						</a>
					</div></center>
					</div>
					<div class="col-xl-6 col-lg-6 col-12">
						<div class="post-thumb">
							<div class="thumb-inner wow fadeInRight" data-wow-delay=".1s" data-wow-duration="1s">
								<?php
$service_image1 = getSectionContent('service_image1', 'assets/images/clients/app.png');
if (file_exists($service_image1)): ?>
    <img src="<?php echo htmlspecialchars($service_image1); ?>" style="width:100%;" alt="Ghostroar service">
<?php else: ?>
    <img src="assets/images/clients/app.png" style="width:100%;" alt="Ghostroar service">
<?php endif; ?>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<!-- sercive one area ends -->


	<!-- service area start -->
	
	<style>
	     @media (max-width: 480px) {
    .myimage{
       
      
   width: 100% !important;
   max-width: 100% !important;
   height: auto !important;

       
       
       
       
    }
}


@media screen and (min-width: 600px) {

  /* USE THESE CLASSES TO HIDE CONTENT ON MOBILE */
 .myimage {
    display: none !important;
 }

}
	</style>
	
	<div class="service">
	  
	    <img class="myimage" src="assets/images/service/app_service2.jpg" alt="Ghostroar office" style="display: block;" width="100%" border="0" height="auto">
		<div class="container" style="background:#011C15; max-width: 100% !important;">
			<div class="row section-padding">
				<div class="col-lg-7 col-12">
					<div class="service-thumb wow fadeInLeft" data-wow-delay=".1s" data-wow-duration="1s">
						<?php
$service_image2 = getSectionContent('service_image2', 'assets/images/service/app_service2.jpg');
if (file_exists($service_image2)): ?>
    <img src="<?php echo htmlspecialchars($service_image2); ?>" alt="Ghostroar office">
<?php else: ?>
    <img src="assets/images/service/app_service2.jpg" alt="Ghostroar office">
<?php endif; ?>
					</div>
				</div>
				<div class="col-lg-5 col-12">
					<div class="post-heading">
					<!--	<span>Applications - logiciels - Site web</span> -->
					<br>
						<h3 style="color: #fff;"><?php echo htmlspecialchars_decode(getSectionContent('why_choose_us_title', 'Pourquoi choisir Ghostroar Digital pour vos travaux ?')); ?></h3>
					</div>
					<div class="row">
						<div class="col-md-12">
							<div class="post-content style-one">
								<div class="post-thumb">
									<img src="assets/images/service/2.png" alt="Ghostroar">
								</div>
								<div class="post-text">
									<h5  style="color: #0ea603;"><a href="#0"><?php echo htmlspecialchars_decode(getSectionContent('professionalism_title', 'Notre professionnalisme')); ?></a></h5>
									<p>
										<?php echo htmlspecialchars_decode(getSectionContent('professionalism_content', 'Que nous avons acquis grâce à nos multiples années d\'expériences')); ?>
									</p>
								</div>
							</div>
						</div>
						<div class="col-md-12">
							<div class="post-content style-one">
								<div class="post-thumb">
									<img src="assets/images/service/1.png" alt="Ghostroar">
								</div>
								<div class="post-text">
									<h5 style="color: #0ea603;"><a href="#"><?php echo htmlspecialchars_decode(getSectionContent('references_title', 'Nos références')); ?></a></h5>
									<div>
										<?php echo getSectionContent('references_content', '<p>Nous avons déjà réalisé plusieurs types de système et applications pour nos clients.<br><a href="#realisations" style="color:#fff;">En savoir + sur nos réalisations</a></p>'); ?>
									</div>
								</div>
							</div>
						</div>
						<div class="col-md-12">
							<div class="post-content style-one">
								<div class="post-thumb">
									<img src="assets/images/service/3.png" alt="Ghostroar">
								</div>
								<div class="post-text">
									<h5 style="color: #0ea603;"><a href="#"><?php echo htmlspecialchars_decode(getSectionContent('speed_title', 'Notre rapidité')); ?></a></h5>
									<p>
										<?php echo htmlspecialchars_decode(getSectionContent('speed_content', 'Nous sommes capable de réaliser votre projet d\'applications, de site internet ou de logiciel dans un délai très court.')); ?> <br><br>
									</p>
								</div>
							</div>
						</div>
					</div>
					
				</div>
				




<div class="container" >
			<div class="row section-padding">
				
				<div class="col-lg-7 col-12"><br><br>				
<h3 style="color:#fff;"><?php echo htmlspecialchars_decode(getSectionContent('development_process_title', 'Notre procédure de développement')); ?></h3>
<br>
<div>
    <?php echo getSectionContent('development_process_content', 'Chez Ghostroar Digital, nous suivons une procédure de développement très stricte : <br><br>
    <h5 style="color:#0ea603; font-weight: 700;">Définition des objectifs et Collecte d\'informations</h5>
    <p>Nous effectuerons, avec vous, une étude complète de vos besoins et de vos spécificités afin de concevoir une application web qui conviendra aux attentes de votre entreprise.</p>
    <h5 style="color:#0ea603; font-weight: 700;">Rédaction du cahier des charges, Etude & Conception</h5>
    <p>Une fois les objectifs clairement définis, notre équipe de développeurs rédigera un cahier des charges comportant tous les détails relatifs au projet.</p>
    <h5 style="color:#0ea603; font-weight: 700;">Développement de l\'application</h5>
    <p>Notre équipe de développeurs décidera quelle est le langage, l\'algorithme et l\'architecture la plus adaptée pour votre application.</p>
    <h5 style="color:#0ea603; font-weight: 700;">Déploiement</h5>
    <p>Dernière étape avant l\'arrivée ! Une fois l\'application terminée, nous la déployons dans votre structure puis nous effectuons une nouvelle batterie de tests.</p>'); ?>
</div>

<br>
</div>
<div class="col-lg-5 col-12">
					<div class="service-thumb wow fadeInLeft" data-wow-delay=".1s" data-wow-duration="1s">
						<img style="width:100%; height:auto;" src="assets/images/clients/pay.png" alt="Ghostroar codage">
						<img style="width:100%; height:auto;" src="assets/images/clients/pay2.png" alt="Ghostroar application">
					</div>
				</div>
</div>
</div>


<!--  nos realisations    -->
	<img class="myimage" src="assets/images/service/app-real.jpg" alt="Ghostroar office" style="display: block;" width="100%" border="0" height="auto">
<div id="realisations" class="container" >
<div class="row section-padding">
	<div class="col-lg-5 col-12">
		<br><br>
					<div class="post-heading">
						<span><?php echo htmlspecialchars_decode(getSectionContent('realizations_title', 'Nos réalisations')); ?></span> 
						<h3 style="color: #fff;"><?php echo htmlspecialchars_decode(getSectionContent('realizations_subtitle', 'Quelques références déjà réalisées pour nos clients')); ?></h3>
					</div>
					<div>
						<?php echo getSectionContent('realizations_content', '<font class="real3">10+</font> <font class="real1">Système de gestion d\'entreprises</font> personnel, salaire, entrées & sorties, partage de fichiers, gestion clients, etc<br><br>
						<font class="real3">60+</font> <font class="real2">Site web d\'entreprises et institutions</font><br><br>
						<font class="real3">02</font> <font class="real1">Logiciel de gestion d\'établissement scolaire</font><br><br>
						<font class="real3">02</font> <font class="real2">Application web de gestion de centre</font> de formation professionnel<br><br>
						<font class="real3">01</font> <font class="real1">Application de gestion de centre médical</font><br><br>
						<font class="real3">10+</font> <font class="real2">Applications de gestion commerciale</font><br><br>'); ?>
					</div>
				</div>
				<div class="col-lg-7 col-12">
					<div class="service-thumb wow fadeInLeft" data-wow-delay=".1s" data-wow-duration="1s">
						<?php
$realizations_image = getSectionContent('realizations_image', 'assets/images/service/app-real.jpg');
if (file_exists($realizations_image)): ?>
    <img style="width:100%; height:auto;" src="<?php echo htmlspecialchars($realizations_image); ?>" alt="Ghostroar customers">
<?php else: ?>
    <img style="width:100%; height:auto;" src="assets/images/service/app-real.jpg" alt="Ghostroar customers">
<?php endif; ?>
					</div>
					
<font class="real3">01</font> <font class="real1">Système d'informatisation dune agence</font> de voyage Au Cameroun, avec enregistrement des voyageurs, génération du bordereau et du manifeste de départ, gestion des chauffeurs et personnel, suivi GPS et etc.<br><br>
<font class="real3">01</font> <font class="real2">Système de gestion d'un service support</font> et aide en ligne <br><br>
<font class="real3">01</font> <font class="real1">Application web de gestion d'une librairie</font> <br><br>
<font class="real3">01</font> <font class="real2">Application web de gestion d'un hôtel</font><br><br>
<font class="real3">01</font> <font class="real1">Système de gestion d'une salle de sport</font><br><br>
<font class="real3">01</font> <font class="real2">Application de certificaton</font> évaluation et examen en ligne, avec correction automatique et génération du diplome en pdf<br><br>
<font class="real3">01</font> <font class="real1">Site de rencontre</font> style Badoo<br><br>
<font class="real3">01</font> <font class="real2">Système de veille sécuritaire</font> d'une plateforme web d'entreprise<br><br>
<h3 style="font-family:arial black; font-size:50px; color:#fff; font-weight:1000;">ET PLUS ENCORE...</h3>
<p><font style="color:#fff;"><b>Ayant signé des accords de confidentialité et de non divulgation avec des entreprises et institutions, certains travaux ne peuvent être divulgué ici.</b></font><br>
	Chez Ghostroar Digital, les applications la plupart du temps sont livrés en 03 versions: Web, Android & iOS, dépendament
du choix du client.</p>
				</div>
				
</div>
</div>

			</div>
		</div>
	</div>
	<!-- service area start -->

	<!-- sercive two area start -->
	<div class="app-serviece style-1" style="background: #EFF3F6;">
		<div class="container" >
			<div class="section-wrapper">
				<div class="row align-items-center">
					<div class="col-xl-6 col-lg-6 col-12">
						<div class="thumbnail">
							<div class="thumb-inner wow fadeInLeft" data-wow-delay=".1s" data-wow-duration="1s">
								<?php
$pricing_image1 = getSectionContent('pricing_image1', 'assets/images/clients/pay3.jpg');
$pricing_image2 = getSectionContent('pricing_image2', 'assets/images/service/app.png');
?>
<?php if (file_exists($pricing_image1)): ?>
    <img style="width:115%; height:auto;" src="<?php echo htmlspecialchars($pricing_image1); ?>" alt="Ghostroar app">
<?php else: ?>
    <img style="width:115%; height:auto;" src="assets/images/clients/pay3.jpg" alt="Ghostroar app">
<?php endif; ?>

<?php if (file_exists($pricing_image2)): ?>
    <img style="width:115%; height:auto;" src="<?php echo htmlspecialchars($pricing_image2); ?>" alt="Ghostroar application"><br>
<?php else: ?>
    <img style="width:115%; height:auto;" src="assets/images/service/app.png" alt="Ghostroar application"><br>
<?php endif; ?>
							</div>
						</div>
					</div>
	
	<img class="myimage" src="assets/images/clients/pay3.jpg" alt="Ghostroar office" style="display: block;" width="100%" border="0" height="auto">
		<img class="myimage" src="assets/images/service/app.png" alt="Ghostroar office" style="display: block;" width="100%" border="0" height="auto">
					<div class="col-xl-6 col-lg-6 col-12">
						<div class="post-content">
							<span><?php echo htmlspecialchars_decode(getSectionContent('pricing_question_title', 'La question la plus posée')); ?></span>
							<h3><?php echo htmlspecialchars_decode(getSectionContent('pricing_question_subtitle', 'Quel est le prix d\'un site web ou d\'une application mobile ?')); ?></h3>
							
<div>
    <?php echo getSectionContent('pricing_question_content', '<p>Nos clients nous demandent souvent combien coûte un site web ou une application mobile Android ou iOS. Afin de répondre à cette question, il faut d\'abord rédiger un cahier des charges complet détaillant toutes les spécificités dont vous avez besoin.</p>
    <p>Chaque projet doit être préalablement étudié avec soin afin de déterminer quel genre d\'application conviendra le mieux à vos utilisateurs.</p>
    <p>Il faut également prendre en compte le coût des différentes phases du développement de l\'application : Etude, conception, prototypage, codage, testing, sécurité, mise en ligne...</p>'); ?>
</div>
							
						<!--	<b>Inscrivez-vous sur notre espace client pour plus d'informations.</b> -->
							<a href="https://wa.me/237651395504" class="custom-btn"><span>Demandez un Devis</span></a>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<!-- sercive two area ends -->

	<!-- pricing area start -->
<!--	<div class="pricing-area style-3">
		<div class="container">
			<div class="section-heading text-center wow section-heading">
				<span>Pricing</span>
				<h3>Our best pricing plan</h3>
				<p>
					Nous developpons vos logiciels, site web et applications en fonction de vos besoins et de votre budget.
				</p>
			</div>
			<div class="pricing-wrapper">
				<h3 style="text-align: center;">SITE WEB</h3>
				<div class="row justify-content-center">
					
					<div class="col-xl-4 col-md-6 col-12">
						<div class="price-item text-center price-style wow">
							<div class="price-thumb">
								<img src="assets/images/pricing/price_shap_1.png" alt="pricing-image">
								<div class="price_t app_price">
									<h3>Site vitrine</h3>
									<p><span>30.000</span></p>
								</div>
							</div>
							<div class="price-list">
								<ul>
									<li>+ 1 nom de domaine</li>
									<li>+ 1 espace d'hebergement 3Go</li>
									<li>+ 1 Certificat SSL</li>
									<li>+ 10 adresses mail Pro</li>
								</ul>
								<a href="#" class="custom-btn">
									<span>Commandez</span>
								</a>
							</div>
						</div>
					</div>

					<div class="col-xl-4 col-md-6 col-12">
						<div class="price-item text-center price-style wow">
							<div class="price-thumb">
								<img src="assets/images/pricing/price_shap_2.png" alt="pricing-image">
								<div class="price_t app_price">
									<h3>Dynamique & E-commerce</h3>
									<p><span>150.000</span></p>
								</div>
							</div>
							<div class="price-list">
								<ul>
									<li>Increase traffic 50%</li>
									<li>We do Backlink analysis</li>
									<li>Organic traffic 75%</li>
									<li>10 Free Optimization</li>
								</ul>
								<a href="#" class="custom-btn">
									<span>Get Started</span>
								</a>
							</div>
						</div>
					</div>

					<div class="col-xl-4 col-md-6 col-12">
						<div class="price-item text-center price-style wow">
							<div class="price-thumb">
								<img src="assets/images/pricing/price_shap_3.png" alt="pricing-image">
								<div class="price_t app_price">
									<h3>Reseau Social & Application web</h3>
									<p><span>350.000</span></p>
								</div>
							</div>
							<div class="price-list">
								<ul>
									<li>Increase traffic 50%</li>
									<li>We do Backlink analysis</li>
									<li>Organic traffic 75%</li>
									<li>10 Free Optimization</li>
								</ul>
								<a href="#" class="custom-btn">
									<span>Get Started</span>
								</a>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div> -->
	<!-- pricing area ennds -->




	<!-- product app area start -->
	<!--
	<div class="product-area">
		<div class="container">
			<div class="section-wrapper">
				<div class="row align-items-center">
					<div class="col-xl-6 col-lg-6 col-12">
						<div class="post-thumb wow fadeInLeft" data-wow-delay=".1s" data-wow-duration="1s">
							<div class="thumb-left">
								<img src="assets/images/product/app_product.png" alt="product-image">
							</div>
							<div class="thumb-right">
								<img src="assets/images/product/app_product.png" alt="product-image">
							</div>
						</div>
					</div>
					<div class="col-xl-6 col-lg-6 col-12">
						<div class="post-content">
							<h6>Download app now</h6>
							<h3 style="color:#fff;">Our app available for your Smartphone.</h3>
							<p style="color:#fff;">
								Conveniently customize proactive web services for leveraged services
								interfaces without globally continually aggregate frictionle interc
								without globally wellies richard.  
							</p>
							<ul class="product-btn">
								<li>
									<a href="#" class="custom-btn">
										<div class="btn-icon">
											<img src="assets/images/product/apple.png" alt="product">
										</div>
										<div class="btn-text">
											<p>Available on the</p>
											<h5>App store</h5>
										</div>
									</a>
								</li>
								<li>
									<a href="#" class="custom-btn">
										<div class="btn-icon">
											<img src="assets/images/product/playstore.png" alt="product">
										</div>
										<div class="btn-text">
											<p>Available on the</p>
											<h5>Play store</h5>
										</div>
									</a>
								</li>
							</ul>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
-->
	<!-- product app area ends -->
<?php
include 'include/footer.php';
?>
	<!--scroll up-->
	<div class="scroll-top style-2">
		<div class="scrollToTop active">
			<span>
				<i class="fas fa-arrow-up"></i>
			</span>
		</div>
	</div>
	<!--scroll up-->

	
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
	<script src="/script.js"></script>
		<script src="/sw.js"></script>
  </body>
</html>