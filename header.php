<!DOCTYPE html>
<html lang="en">
  	<head>
		<!-- Google Tag Manager -->
		<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
		new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
		j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
		'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
		})(window,document,'script','dataLayer','GTM-NB9MFWK');</script>
		<!-- End Google Tag Manager -->
		
		<!-- Microsoft UET -->
		<script>(function(w,d,t,r,u){var f,n,i;w[u]=w[u]||[],f=function(){var o={ti:"148013521"};o.q=w[u],w[u]=new 		UET(o),w[u].push("pageLoad")},n=d.createElement(t),n.src=r,n.async=1,n.onload=n.onreadystatechange=function(){var s=this.readyState;s&&s!=="loaded"&&s!=="complete"||(f(),n.onload=n.onreadystatechange=null)},i=d.getElementsByTagName(t)[0],i.parentNode.insertBefore(n,i)})(window,document,"script","//bat.bing.com/bat.js","uetq");</script>
		
		<!-- End Microsoft UET -->
		
    	<meta charset="utf-8">
    	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    	<meta http-equiv="x-ua-compatible" content="ie=edge">
        
		<link rel="icon" type="image/png" href="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/icon-keypress-lightblue.png' ); ?>">
		<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.0/css/bootstrap.min.css">
		<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Raleway:300,600">
		<link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.1.1/css/all.css">
		<link rel="stylesheet" type="text/css" href="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/css/ss-glyphish-outlined.css' ); ?>">

		<?php wp_head(); ?>
	</head>
	<body <?php body_class(); ?>>
	    <!-- Google Tag Manager (noscript) -->
		<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-NB9MFWK"
		height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
		<!-- End Google Tag Manager (noscript) -->
		
		<script> document.body.className += ' js-enabled'; </script>
	    
	    <div id="kp-header-sentinel" class="kp-header-sentinel" aria-hidden="true"></div>
	    <header id="kp-header" class="kp-header">
	        <nav class="kp-header__bar navbar navbar-expand-lg navbar-light" aria-label="<?php esc_attr_e( 'Main', 'keypress' ); ?>">
	            <div class="kp-header__inner">
	                <a class="kp-header__brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><span class="kp-header__logo"><?php esc_html_e( 'Keypress Software Development Group', 'keypress' ); ?></span></a>

	                <button class="navbar-toggler kp-header__toggler" type="button" data-toggle="collapse" data-target="#navbar-menu" aria-controls="navbar-menu" aria-expanded="false" aria-label="<?php esc_attr_e( 'Toggle navigation', 'keypress' ); ?>"><span class="navbar-toggler-icon"></span></button>

	                <div class="collapse navbar-collapse kp-header__menu" id="navbar-menu">
	                    <?php
	                    wp_nav_menu(
	                        array(
	                            'theme_location' => 'navigation',
	                            'container'      => false,
	                            'menu_class'     => 'nav navbar-nav kp-header__nav',
	                            'depth'          => 2,
	                            'fallback_cb'    => false,
	                            'walker'         => new KP_Nav_Walker(),
	                        )
	                    );
	                    ?>
	                    <ul class="nav navbar-nav kp-header__nav kp-header__nav--extra d-lg-none">
	                        <li class="nav-item kp-nav-item d-sm-none">
	                            <a class="nav-link kp-header__menu-cta" href="<?php echo esc_url( kp_header_setting( 'cta_url' ) ); ?>"><?php echo esc_html( kp_header_setting( 'cta_label' ) ); ?></a>
	                        </li>
	                        <li class="nav-item kp-nav-item">
	                            <a class="nav-link" href="<?php echo esc_url( kp_header_setting( 'remote_url' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( kp_header_setting( 'remote_label' ) ); ?><span class="sr-only"> <?php esc_html_e( '(opens in a new tab)', 'keypress' ); ?></span></a>
	                        </li>
	                    </ul>
	                </div>

	                <div class="kp-header__actions">
	                    <a class="kp-header__remote" href="<?php echo esc_url( kp_header_setting( 'remote_url' ) ); ?>" target="_blank" rel="noopener" title="<?php echo esc_attr( kp_header_setting( 'remote_label' ) ); ?>">
	                        <svg class="kp-header__remote-icon" aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="2.5" y="13" width="4" height="6" rx="1.5"/><rect x="17.5" y="13" width="4" height="6" rx="1.5"/><path d="M19.5 19v.5a2.5 2.5 0 0 1-2.5 2.5h-4"/></svg>
	                        <span class="kp-header__remote-label"><span><?php echo esc_html( kp_header_setting( 'remote_label' ) ); ?><span class="sr-only"> <?php esc_html_e( '(opens in a new tab)', 'keypress' ); ?></span></span></span>
	                    </a>
	                    <a class="btn kp-header__cta" href="<?php echo esc_url( kp_header_setting( 'cta_url' ) ); ?>"><?php echo esc_html( kp_header_setting( 'cta_label' ) ); ?></a>
	                </div>
	            </div>
	        </nav>
	    </header>

	    <div id="page">