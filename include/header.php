


<script type="text/javascript">
// Interdire le click droit	
// 	document.oncontextmenu = function() {
//   return false;
// }
</script>


<style type="text/css">

/* Interdire la selection de texte */ 
	*{
-moz-user-select: none; 
-ms-user-select: none; 
-khtml-user-select: none; 
-webkit-user-select: none; 
-webkit-touch-callout: none; 
user-select: none; 
}

/* Version alternative avec icône animée */
.shop-fixed-button-alt {
    position: fixed;
    left: 20px;
    bottom: 20px;  /* ← NOUVEAU : positionné à 20px du bas */
    top: auto;     /* ← ANNULE la propriété top */
    transform: none; /* ← PLUS besoin de centrage vertical */
    z-index: 9998;
    background: linear-gradient(135deg, #0ea603 0%, #0cc20e 100%);
    color: white;
    border: none;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    cursor: pointer;
    box-shadow: 0 10px 30px rgba(14, 166, 3, 0.3);
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    animation: float 3s ease-in-out infinite;
}

@keyframes float {
    0% {
        transform: translateY(0px);
    }
    50% {
        transform: translateY(-10px);
    }
    100% {
        transform: translateY(0px);
    }
}

.shop-fixed-button-alt:hover {
    background: linear-gradient(135deg, #0cc20e 0%, #0ea603 100%);
    width: 180px;
    border-radius: 50px;
    box-shadow: 0 15px 40px rgba(14, 166, 3, 0.4);
    /* transform: translateY(-50%) scale(1.05); ← À RETIRER */
}

.shop-fixed-button-alt:hover .cart-icon {
    margin-right: 10px;
}

.shop-fixed-button-alt:hover .shop-label {
    opacity: 1;
    transform: translateX(0);
    width: auto;
}

.cart-icon {
    font-size: 24px;
    transition: all 0.3s ease;
}

.shop-label {
    opacity: 0;
    width: 0;
    overflow: hidden;
    font-weight: 700;
    font-size: 16px;
    text-transform: uppercase;
    transition: all 0.3s ease;
    transform: translateX(-10px);
    white-space: nowrap;
}

/* Badge de notification */
.notification-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #ff4757;
    color: white;
    border-radius: 50%;
    width: 25px;
    height: 25px;
    font-size: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    animation: pulse 1.5s infinite;
}

@media (max-width: 768px) {
    .shop-fixed-button-alt {
        left: 10px;
        width: 50px;
        height: 50px;
    }
    
    .cart-icon {
        font-size: 20px;
    }
}
</style>

<a href="https://shop.ghostroar.com" target="_blank" class="shop-fixed-button-alt" aria-label="Visiter notre boutique en ligne">
    <i class="fas fa-shopping-cart cart-icon"></i>
    <span class="shop-label">Notre Shop</span>
    <!-- <span class="notification-badge">3</span> -->
</a>


<!-- mobile menu area start -->
	<div class="mobile-menu style-2">
		<nav class="mobile-header primary-menu d-lg-none">
			<div class="header-logo">
				<a href="index.php" class="logo">
					<img src="assets/images/logo/logogreen.png" style="width:200px;" alt="logo">
				</a>
			</div>
			<div class="header-bar">
				<span></span>
				<span></span>
				<span></span>
			</div> 
		</nav>
		<nav class="menu">
			<div class="mobile-menu-area d-lg-none">
				<div class="mobile-menu-area-inner" id="scrollbar">
				<!--	<div class="mobile-search">
						<div class="search-inner">
							<input type="text" placeholder="Search Here......"/>
							<button type="submit">
								<span>
									<i class="fas fa-search"></i>
								</span>
							</button>
						</div>
					</div> -->
					<ul class="m-menu">
						<li><a href="index.php"><img src="assets/images/icons/h.png" width="20px">&nbsp;Accueil</a></li>
						<li>
							<a href="#" class="active"><img src="assets/images/icons/s.png" width="20px">&nbsp;Services</a>
							<ul class="m-submenu">
								<li><a href="index1.php"><img src="assets/images/icons/cod.png" width="20px">&nbsp;Developpement App</a></li>
						<!--		<li><a href="/afrikai">AfrikAI</a></li> -->
								<!-- <li class="active"><a href="index-sec.php"><img src="assets/images/icons/sec.png" width="20px">&nbsp;Sécurité Inormatique</a></li> -->
							<!--	<li><a href="/cloud">Service Cloud</a></li> -->
								<li><a href="index-host.php"><img src="assets/images/icons/heb.png" width="20px">&nbsp;Hébergement web</a></li>
								<li><a href="index-agency.php"><img src="assets/images/icons/com.png" width="20px">&nbsp;Management</a></li>
								
									<li>
											<a href="#"><img src="assets/images/icons/s.png" width="20px">&nbsp;Stage</a>
											<ul class="submenu">
												<li><a href="https://ghostroar.com/job/public/career"><img src="assets/images/icons/cod.png" width="20px">&nbsp;Job</a></li>
												<li><a href="stage.php"><img src="assets/images/icons/sec.png" width="20px">&nbsp;Stage</a></li>
										
												
											</ul>
										</li>
							</ul>
						</li>
					<!--	<li>
							<a href="#0">Pages</a>
							<ul class="m-submenu">
								<li>
									<a href="about.php">About</a>
								</li>
								<li>
									<a href="team.php">Team</a>
								</li>
								<li>
									<a href="services.php">Services</a>
								</li>
								<li>
									<a href="faq.php">Faq Page</a>
								</li>
								<li>
									<a href="pricing.php">Pricing Plan</a>
								</li>
								<li>
									<a href="coming-soon.php">Comming soon</a>
								</li>
								<li>
									<a href="404-page.php">404 page</a>
								</li>
							</ul>
						</li> 
						<li>
							<a href="#">Portfolio</a>
							<ul class="m-submenu">
								<li>
									<a href="portfolio-2.php">Portfolio One</a>
								</li>
								<li>
									<a href="portfolio-3.php">Portfolio Two</a>
								</li>
								<li>
									<a href="portfolio-grid.php">Portfolio Three</a>
								</li>
								<li>
									<a href="portfolio-4.php">portfolio Four</a>
								</li>
							</ul>
						</li> 
						<li>
							<a href="#0">Blog</a>
							<ul class="m-submenu">
								<li>
									<a href="blog-left-sidebar.php">blog Sidebar Left</a>
								</li>
								<li>
									<a href="blog-right-sidebar.php">blog Sidebar Right</a>
								</li>
								<li>
									<a href="blog-single.php">Blog Single</a>
								</li>
							</ul>
						</li> 
						<li>
							<a href="#0">Shop</a>
							<ul class="m-submenu">
								<li><a href="shop-page.php">Shope Page</a></li>
								<li><a href="shop-single.php">Shope Single</a></li>
								<li><a href="shop-cart.php">shope Cart</a></li>
							</ul>
						</li> -->
						<li><a href="about.php"><img src="assets/images/icons/p.png" width="20px">&nbsp;A propos</a></li>
						<li><a href="contact.php"><img src="assets/images/icons/c.png" width="20px">&nbsp;Contacts</a></li>
						
												<li><a href="https://ghostroar.com/job/public/career"><img src="assets/images/icons/cod.png" width="20px">&nbsp;Job</a></li>
												<li><a href="stage.php"><img src="assets/images/icons/sec.png" width="20px">&nbsp;Stage</a></li>
										
					</ul>
				
				
						<a href="https://wa.me/237651395504" style="background:#0ea603 !important;" class="custom-btn active"><span style="color:#fff !important;"><img src="assets/images/icons/c.png" width="20px">&nbsp;Besoin d'Aide ?</span>
						</a>
				</div>
			</div>
		</nav>
	</div>
	<!-- mobile menu area end -->

	<!-- header start -->
	<header class="d-none d-lg-block">
		<div class="bg-white app-header">
			<div class="container">
				<div class="header-item">
					<div class="header-logo">
						<a href="index.php">
							<img src="assets/images/logo/app_logo.png" alt="logo">
						</a>
					</div>
					<div class="header-menu">
							<nav class="primary-menu">
								<div class="main-menu-area">
									<ul class="main-menu">

										<li>
											<a href="index.php"><img src="assets/images/icons/h.png" width="20px">&nbsp;Accueil</a>
										</li>
										<li>
											<a href="#"><img src="assets/images/icons/s.png" width="20px">&nbsp;Nos Services</a>
											<ul class="submenu">
												<li><a href="index1.php"><img src="assets/images/icons/cod.png" width="20px">&nbsp;Developpement App</a></li>
											<!--	<li><a href="/afrikai">AfrikAI</a></li> -->
												<!-- <li><a href="index-sec.php"><img src="assets/images/icons/sec.png" width="20px">&nbsp;Sécurité Informatique</a></li> -->
											<!--	<li><a href="/cloud">Cloud | Online Storage</a></li> -->
												<li><a href="index-host.php"><img src="assets/images/icons/heb.png" width="20px">&nbsp;Hébergement Web</a></li>
												<li><a href="index-agency.php"><img src="assets/images/icons/com.png" width="20px">&nbsp;Management</a></li>
											<!--	<li><a href="learning/">Certification</a></li> -->
												
											</ul>
										</li>
										<li>
											<a href="#"><img src="assets/images/icons/s.png" width="20px">&nbsp;Stage</a>
											<ul class="submenu">
												<li><a href="https://ghostroar.com/job/public/career"><img src="assets/images/icons/cod.png" width="20px">&nbsp;Job</a></li>
												<li><a href="stage.php"><img src="assets/images/icons/sec.png" width="20px">&nbsp;Stage</a></li>
										
												
											</ul>
										</li>
									<!--	<li class="menu-holder">
											<a href="#">Activités Extra</a>
											<ul class="mega-menu">
												<li>
													<span class="submenu-title"><b>M.I (tv game)</b></span>
													<ul>
														<li><a href="shop-page.php">A Propos du jeu</a></li>
														<li><a href="shop-single.php">Participer</a></li>
														<li><a href="shop-cart.php">Partenaires</a></li>
														<li><a href="#">Journal des Vainqueurs</a></li>
														<li><a href="#">Nous Contacter</a></li>
														</li>
													</ul>
												</li>
												<li>
													<span class="submenu-title"><b>0 TO 1 (Group)</b></span>
													<ul>
														<li><a href="#">A Propos de l'Association</a></li>
														<li><a href="#">Adhérer</a>	</li>
														<li><a href="#">Partenaires</a></li>
														<li><a href="#">Journal des Activités</a></li>
														<li><a href="#">Nous Contacter</a></li>
													</ul>
												</li>
												<li>
													<span class="submenu-title"><b>Day2Code (Event)</b></span>
													<ul>
														<li><a href="#">A Propos de l'Evenement</a></li>
														<li><a href="#">Participer</a>	</li>
														<li><a href="#">Partenaires</a></li>
														<li><a href="#">Editions Anterieures</a></li>
														<li><a href="#">Nous Contacter</a></li>
													</ul>
												</li>
												<li>
													<span class="submenu-title"><b>NetNow (Training)</b></span>
													<ul>
														<li><a href="#">A Propos de la formation</a></li>
														<li><a href="#">Participer</a>	</li>
														<li><a href="#">Partenaires</a></li>
														<li><a href="#">Sessions Anterieures</a></li>
														<li><a href="#">Nous Contacter</a></li>
													</ul>
												</li>
											</ul>
										</li> -->










										<!--<li>
											<a href="#">Pages</a>
											<ul class="submenu">
												<li>
													<a href="about.php">About</a>
												</li>
												<li>
													<a href="team.php">Team</a>
												</li>
												<li>
													<a href="services.php">Services</a>
												</li>
												<li>
													<a href="faq.php">Faq Page</a>
												</li>
												<li>
													<a href="pricing.php">Pricing Plan</a>
												</li>
												<li>
													<a href="coming-soon.php">Comming soon</a>
												</li>
												<li>
													<a href="404-page.php">404 page</a>
												</li>
											</ul>
										</li> 
										<li>
											<a href="portfolio-grid.php">Galerie</a>
										</li> -->
										<li>
											<a href="about.php"><img src="assets/images/icons/p.png" width="20px">&nbsp;A Propos</a>
										</li>
										
										<li>
											<a href="contact.php"><img src="assets/images/icons/c.png" width="20px">&nbsp;Contacts</a>
										</li> 

										<!-- <li>
											<a href="register.php">
												<img src="assets/images/icons/user.png" width="20px" style="filter: brightness(0) invert(1);">
												&nbsp;Connexion
											</a>

										</li>  -->
										<div class="herder-icon blink">
	<a href="https://wa.me/237651395504" class="custom-btn" style="display: inline-flex; align-items: center; background-color: #269703ff; border: 2px solid #269703ff; border-radius: 50px; padding: 10px 24px; text-decoration: none; font-weight: 600; font-size: 16px; transition: all 0.3s ease; color: #fff;">
		<span style="display: flex; align-items: center; transition: color 0.3s ease;"><img src="assets/images/icons/c.png" width="30px" style="margin-right: 8px;">&nbsp; Besoin d'aide ?</span>
	</a>
</div>
									</ul>
								</div>
							</nav>
					</div>
					<!-- <div class="herder-icon blink">
						<a href="https://wa.me/237651395504" class="custom-btn">
							<span><img src="assets/images/icons/c.png" width="30px">&nbsp; Besoin d'aide ?</span>
						</a>
					</div> -->
				</div>
			</div>
		</div>
	</header>
	<!-- header end -->
