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
        
		<link rel="icon" type="image/png" href="<?php echo get_stylesheet_directory_uri(); ?>/assets/images/icon-keypress-lightblue.png">
		<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.0/css/bootstrap.min.css">
		<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Raleway:300,600">
		<link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.1.1/css/all.css">
		<link rel="stylesheet" type="text/css" href="<?php echo get_stylesheet_directory_uri(); ?>/assets/css/ss-glyphish-outlined.css">
		<link rel="stylesheet" type="text/css" href="<?php echo get_stylesheet_directory_uri(); ?>/style.css">

		<?php wp_head(); ?>
	</head>
	<body <?php body_class(); ?>>
	    <!-- Google Tag Manager (noscript) -->
		<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-NB9MFWK"
		height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
		<!-- End Google Tag Manager (noscript) -->
		
		<script> document.body.className += ' js-enabled'; </script>
	    
	    <nav class="navbar fixed-top bg-white navbar-light navbar-expand-md p-2 border-bottom">
	        <div class="container container-menu">
	            <a href="<?php echo home_url(); ?>"><span class="navbar-brand text-uppercase float-left">Keypress Software Development Group</span></a>
	            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbar-menu"><span class="navbar-toggler-icon"></span></button>
	            
	            <div class="collapse navbar-collapse" id="navbar-menu">
                    <ul class="nav navbar-nav ml-auto">
                        <?php
                            $menu_locations = get_nav_menu_locations();
                            $menu = wp_get_nav_menu_object($menu_locations['navigation']);
                            $menu_items = wp_get_nav_menu_items($menu->term_id, array('order' => 'DESC'));
                            foreach($menu_items as $menu_item) {
                                if($menu_item->menu_item_parent == 0) {
                                    $sub_menu_items = array();
                                    foreach($menu_items as $sub_menu_item) {
                                        if(intval($sub_menu_item->menu_item_parent) == $menu_item->ID) {
                                            array_push($sub_menu_items, $sub_menu_item);
                                        }
                                    }
                                    if(count($sub_menu_items) > 0) {
                                        echo '<li class="nav-item dropdown ml-2">';
                                        echo '<a href="#" class="nav-link dropdown-toggle text-center text-uppercase letter-spaced" data-toggle="dropdown">' . $menu_item->title . '</a>';
                                        echo '<div class="dropdown-menu dropdown-menu-right">';
                                        foreach($sub_menu_items as $sub_menu_item) {
                                            echo '<a href="' . $sub_menu_item->url .'" ' . (!empty($sub_menu_item->target) ? 'target="' . $sub_menu_item->target . '"' : '') . ' class="dropdown-item">' . $sub_menu_item->title . '</a>';
                                        }
                                        echo '</div>';
                                        echo '</li>';
                                    } else {
                                        echo '<li class="nav-item text-center text-uppercase letter-spaced ml-2"><a href="' . $menu_item->url .'" ' . (!empty($menu_item->target) ? 'target="' . $menu_item->target . '"' : '') . ' class="nav-link">' . $menu_item->title . '</a></li>';
                                    }
                                }
                            }
                        ?>
                    </ul>
                </div>
           </div>
	    </nav>
	    
	    <div id="page">