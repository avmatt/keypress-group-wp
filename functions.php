<?php

    // Remove comments link from admin menu
	function custom_admin_menu() {	
	    remove_menu_page('edit-comments.php');
	}
	add_action('admin_menu', 'custom_admin_menu');

	function custom_init() {	  
	  	register_nav_menus(array( 'navigation' => 'Navigation Menu' ));
	  	register_nav_menus(array( 'footer' => 'Footer Menu' ));
	}
	add_action('init', 'custom_init');
	
	function custom_after_setup_theme() {
        add_theme_support('title-tag');
        add_theme_support('post-thumbnails');
        add_theme_support('align-wide');
        // The site's blues (see :root in style.css), so editors pick them instead of typing hex values.
        add_theme_support( 'editor-color-palette', array(
        	array( 'name' => 'Navy', 'slug' => 'navy', 'color' => '#002649' ),
        	array( 'name' => 'Action blue (buttons, links)', 'slug' => 'action-blue', 'color' => '#1f5fbf' ),
        	array( 'name' => 'Brand blue (large text, graphics)', 'slug' => 'brand-blue', 'color' => '#4d93d8' ),
        	array( 'name' => 'Light blue tint', 'slug' => 'tint', 'color' => '#eaf2fb' ),
        	array( 'name' => 'Light blue surface', 'slug' => 'surface', 'color' => '#f7fafd' ),
        	array( 'name' => 'White', 'slug' => 'white', 'color' => '#ffffff' ),
        	array(
        		'name'  => 'Light gray',
        		'slug'  => 'light-gray',
        		'color'	=> '#f8f9fa',
        	)
        ));
        add_theme_support('editor-styles');
    	add_editor_style('/assets/css/ss-glyphish-outlined.css');
    	add_editor_style('/assets/css/editor.css');
 
    }
    add_action('after_setup_theme', 'custom_after_setup_theme');
    
    function custom_deregister_scripts(){
      wp_deregister_script('wp-embed');
    }
    add_action('wp_footer', 'custom_deregister_scripts');
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('wp_print_styles', 'print_emoji_styles');

    function custom_login_enqueue_scripts() {
        wp_enqueue_style('custom-login', get_stylesheet_directory_uri() . '/assets/css/style-login.css');
    }
    add_action('login_enqueue_scripts', 'custom_login_enqueue_scripts');

	function custom_acf_init() {
		// Add options page
		if( function_exists('acf_add_options_page') ) {
			acf_add_options_page('Site Options');
		}
		
		if( function_exists('acf_register_block_type') ) {

			// Register cards block
			acf_register_block_type(array(
				'name'              => 'cards',
				'title'             => 'Cards',
				'description'       => 'Custom styled cards block',
				'render_callback'   => 'card_block_render_callback',
				'category'          => 'design',
			));
			
			// Register Image Hover Block
			acf_register_block_type(array(
				'name'              => 'image-hover',
				'title'             => 'Image Hover',
				'description'       => 'Swap to Second Image on Hover',
				'render_callback'   => 'image_hover_block_render_callback',
				'category'          => 'media',
			));
		}
	}
	add_action('acf/init', 'custom_acf_init');

    function image_hover_block_render_callback($block, $content = '', $is_preview = false, $post_id = 0) {
        $id = 'image-hover-' . $block['id'];
        if( !empty($block['anchor']) ) {
            $id = $block['anchor'];
        }
        
        $className = '';
        if( !empty($block['className']) ) {
            $className .= ' ' . $block['className'];
        }
        if( !empty($block['align']) ) {
            $className .= ' align' . $block['align'];
        }
		?>
		<div id="<?php echo esc_attr($id); ?>" class="wp-block-image">
		    <figure class="<?php echo esc_attr($className); ?>">
                <?php
                $kp_default = esc_url( (string) get_field( 'default_image' ) );
                $kp_hover   = esc_url( (string) get_field( 'hover_image' ) );
                ?>
                <img src="<?php echo $kp_default; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above ?>" alt="" data-kp-default="<?php echo $kp_default; // phpcs:ignore ?>" data-kp-hover="<?php echo $kp_hover; // phpcs:ignore ?>" onmouseenter="this.src=this.dataset.kpHover;" onmouseleave="this.src=this.dataset.kpDefault;" />
		    </figure>
        </div>
		<?php
    }

	function card_block_render_callback($block, $content = '', $is_preview = false, $post_id = 0) {

		// Create id attribute allowing for custom "anchor" value.
		$id = 'block-cards-' . $block['id'];
		if( !empty($block['anchor']) ) {
			$id = $block['anchor'];
		}

		// Create class attribute allowing for custom "className" and "align" values.
		$className = 'block-cards';
		if( !empty($block['className']) ) {
			$className .= ' ' . $block['className'];
		}
		if( !empty($block['align']) ) {
			$className .= ' align' . $block['align'];
		}
		?>
		<div id="<?php echo esc_attr($id); ?>" class="<?php echo esc_attr($className); ?>">
			<div class="card-deck d-block d-lg-flex my-5">
			    <?php if(have_rows('cards')): ?>
    		        <?php while(have_rows('cards')): the_row(); ?>
        		        <?php $kp_accent = sanitize_html_class( (string) get_sub_field( 'accent_color' ) ); ?>
        		        <div class="card rounded-md border-<?php echo esc_attr( $kp_accent ); ?> mb-4 mb-lg-0">
                            <div class="card-body p-0">
                                <div class="card-title border-bottom p-3 mb-0 text-center"><?php echo esc_html( (string) get_sub_field( 'title' ) ); ?></div>
                                <div class="card-text pl-4 pt-4 pr-4"><?php echo wp_kses_post( (string) get_sub_field( 'text' ) ); ?></div>
                            </div>
                            <div class="card-footer border-0 text-center p-2">
                                <?php if(get_sub_field('icon')): ?>
                                    <div class="pb-4">
                                        <span class="<?php echo esc_attr( (string) get_sub_field( 'icon' ) ); ?> text-<?php echo esc_attr( $kp_accent ); ?> text-center" aria-hidden="true"></span>
                                    </div>
                                <?php endif; ?>
                                <?php if(get_sub_field('link')): ?>
                                    <a href="<?php echo esc_url( (string) get_sub_field( 'link' ) ); ?>" class="btn btn-primary btn-block bg-<?php echo esc_attr( $kp_accent ); ?> border-0">Read More<span class="sr-only">: <?php echo esc_html( (string) get_sub_field( 'title' ) ); ?></span></a>
                                <?php endif; ?>
                            </div>
                        </div>
        		    <?php endwhile; ?>
    		    <?php else: ?>
    		        <div class="card rounded-md border mb-4 mb-lg-0" style="color: #AAA;">
                        <div class="card-body p-0">
                            <div class="card-title border-bottom p-3 mb-0 text-center">&mdash; &mdash; &ndash; &mdash; &ndash; &ndash;</div>
                            <div class="card-text pl-4 pt-4 pr-4">
                                <ul>
                                    <li>&mdash; &mdash; &ndash; &mdash; &ndash; &ndash;</li>
                                    <li>&mdash; &mdash; &ndash; &mdash; &ndash; &ndash;</li>
                                    <li>&mdash; &mdash; &ndash; &mdash; &ndash; &ndash;</li>
                                </ul>
                            </div>
                        </div>
                        <div class="card-footer border-0 text-center p-2">
                            <div class="pb-4">
                                <span class="fas fa-chart-bar text-center"></span>
                            </div>
                        </div>
                    </div>
                    <div class="card rounded-md border mb-4 mb-lg-0" style="color: #AAA;">
                        <div class="card-body p-0">
                            <div class="card-title border-bottom p-3 mb-0 text-center">&mdash; &mdash; &ndash; &mdash; &ndash; &ndash;</div>
                            <div class="card-text pl-4 pt-4 pr-4">
                                <ul>
                                    <li>&mdash; &mdash; &ndash; &mdash; &ndash; &ndash;</li>
                                    <li>&mdash; &mdash; &ndash; &mdash; &ndash; &ndash;</li>
                                    <li>&mdash; &mdash; &ndash; &mdash; &ndash; &ndash;</li>
                                </ul>
                            </div>
                        </div>
                        <div class="card-footer border-0 text-center p-2">
                            <div class="pb-4">
                                <span class="fas fa-chart-bar text-center"></span>
                            </div>
                        </div>
                    </div>
                    <div class="card rounded-md border mb-4 mb-lg-0" style="color: #AAA;">
                        <div class="card-body p-0">
                            <div class="card-title border-bottom p-3 mb-0 text-center">&mdash; &mdash; &ndash; &mdash; &ndash; &ndash;</div>
                            <div class="card-text pl-4 pt-4 pr-4">
                                <ul>
                                    <li>&mdash; &mdash; &ndash; &mdash; &ndash; &ndash;</li>
                                    <li>&mdash; &mdash; &ndash; &mdash; &ndash; &ndash;</li>
                                    <li>&mdash; &mdash; &ndash; &mdash; &ndash; &ndash;</li>
                                </ul>
                            </div>
                        </div>
                        <div class="card-footer border-0 text-center p-2">
                            <div class="pb-4">
                                <span class="fas fa-chart-bar text-center"></span>
                            </div>
                        </div>
                    </div>
    		    <?php endif; ?>
		    </div>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------
	 * Keypress modernization (specs/). New code is prefixed kp_.
	 * ------------------------------------------------------------------ */

	require_once get_stylesheet_directory() . '/inc/theme.php';
	require_once get_stylesheet_directory() . '/inc/class-kp-nav-walker.php';
	require_once get_stylesheet_directory() . '/inc/class-kp-mega-walker.php';
	require_once get_stylesheet_directory() . '/inc/case-studies.php';
	require_once get_stylesheet_directory() . '/inc/services-shelf.php';
	require_once get_stylesheet_directory() . '/inc/header.php';
	require_once get_stylesheet_directory() . '/inc/mobile-bar.php';
	require_once get_stylesheet_directory() . '/inc/reveal.php';
	require_once get_stylesheet_directory() . '/inc/proof-bar.php';
	require_once get_stylesheet_directory() . '/inc/project-form.php';
	require_once get_stylesheet_directory() . '/inc/quiz-settings.php';
	require_once get_stylesheet_directory() . '/inc/quiz.php';
	require_once get_stylesheet_directory() . '/inc/quiz-entries.php';
	require_once get_stylesheet_directory() . '/inc/hero.php';
	require_once get_stylesheet_directory() . '/inc/site-cta.php';
	require_once get_stylesheet_directory() . '/inc/articles.php';
	require_once get_stylesheet_directory() . '/inc/content-polish.php';
	require_once get_stylesheet_directory() . '/inc/services.php';
	require_once get_stylesheet_directory() . '/inc/inline-form.php';

	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		require_once get_stylesheet_directory() . '/inc/cli/class-kp-cli.php';
	}

	/**
	 * Version an asset by its modification time.
	 *
	 * @param string $relative_path Path relative to the theme folder.
	 * @return string|false
	 */
	function kp_asset_version( $relative_path ) {
		$file = get_stylesheet_directory() . '/' . ltrim( $relative_path, '/' );
		return file_exists( $file ) ? (string) filemtime( $file ) : false;
	}

	/**
	 * Self-hosted vendor assets (assets/vendor/README.md): Raleway, Bootstrap
	 * 4.6.2 and Font Awesome 5.15.4. Priority 1 so they print before plugin
	 * styles, as the hard-coded CDN links used to.
	 */
	function kp_enqueue_vendor_assets() {
		$uri = get_stylesheet_directory_uri();

		wp_enqueue_style( 'kp-fonts', $uri . '/assets/css/kp-fonts.css', array(), kp_asset_version( 'assets/css/kp-fonts.css' ) );
		wp_enqueue_style( 'kp-bootstrap', $uri . '/assets/vendor/bootstrap/bootstrap.min.css', array(), '4.6.2' );
		wp_enqueue_style( 'kp-fontawesome', $uri . '/assets/vendor/fontawesome/css/all.min.css', array(), '5.15.4' );
		wp_enqueue_style( 'kp-glyphish', $uri . '/assets/css/ss-glyphish-outlined.css', array(), kp_asset_version( 'assets/css/ss-glyphish-outlined.css' ) );

		// Mobile menu toggle. Replaces Bootstrap's collapse plugin, so the theme
		// needs neither Bootstrap's JS nor jQuery.
		wp_enqueue_script(
			'kp-nav-toggle',
			$uri . '/assets/js/kp-nav-toggle.js',
			array(),
			kp_asset_version( 'assets/js/kp-nav-toggle.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}
	add_action( 'wp_enqueue_scripts', 'kp_enqueue_vendor_assets', 1 );

	/**
	 * Preload both Raleway weights (latin) so text renders in them sooner.
	 * The size-matched fallback in kp-fonts.css covers the rest.
	 */
	function kp_preload_font() {
		foreach ( array( 300, 600 ) as $weight ) {
			printf(
				'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
				esc_url( get_stylesheet_directory_uri() . '/assets/vendor/raleway/raleway-latin-' . $weight . '-normal.woff2' )
			);
		}
	}
	add_action( 'wp_head', 'kp_preload_font', 1 );

	/**
	 * Getwid loads its own Font Awesome 5.5.0 (handle fontawesome-free) on
	 * pages with its icon blocks. The theme's 5.15.4 covers the same icons,
	 * so skip Getwid's copy rather than load the font twice.
	 *
	 * @param string $tag    Link tag.
	 * @param string $handle Style handle.
	 * @return string
	 */
	function kp_skip_duplicate_fontawesome( $tag, $handle ) {
		if ( 'fontawesome-free' === $handle && wp_style_is( 'kp-fontawesome', 'done' ) ) {
			return '';
		}
		return $tag;
	}
	add_filter( 'style_loader_tag', 'kp_skip_duplicate_fontawesome', 10, 2 );

	function kp_enqueue_assets() {
		$uri = get_stylesheet_directory_uri();

		wp_enqueue_style( 'kp-style', get_stylesheet_uri(), array( 'kp-bootstrap' ), kp_asset_version( 'style.css' ) );
		wp_enqueue_style( 'kp-header', $uri . '/assets/css/kp-header.css', array( 'kp-style' ), kp_asset_version( 'assets/css/kp-header.css' ) );
		wp_enqueue_style( 'kp-shelf', $uri . '/assets/css/kp-shelf.css', array( 'kp-header' ), kp_asset_version( 'assets/css/kp-shelf.css' ) );
		wp_enqueue_style( 'kp-footer', $uri . '/assets/css/kp-footer.css', array( 'kp-style' ), kp_asset_version( 'assets/css/kp-footer.css' ) );
		// Older page content restyled to match the newer components (UI refresh F).
		wp_enqueue_style( 'kp-content', $uri . '/assets/css/kp-content.css', array( 'kp-style' ), kp_asset_version( 'assets/css/kp-content.css' ) );

		wp_enqueue_script(
			'kp-logo',
			$uri . '/assets/js/kp-logo.js',
			array(),
			kp_asset_version( 'assets/js/kp-logo.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		wp_enqueue_script(
			'kp-header',
			$uri . '/assets/js/kp-header.js',
			array(),
			kp_asset_version( 'assets/js/kp-header.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		// dataLayer events for every tel: link and data-kp-event element (spec 06).
		wp_enqueue_script(
			'kp-track',
			$uri . '/assets/js/kp-track.js',
			array(),
			kp_asset_version( 'assets/js/kp-track.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		wp_enqueue_script(
			'kp-shelf',
			$uri . '/assets/js/kp-shelf.js',
			array(),
			kp_asset_version( 'assets/js/kp-shelf.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}
	add_action( 'wp_enqueue_scripts', 'kp_enqueue_assets' );

	/**
	 * Save and load ACF field groups as Local JSON in this theme.
	 */
	function kp_acf_json_save_point() {
		return get_stylesheet_directory() . '/acf-json';
	}
	add_filter( 'acf/settings/save_json', 'kp_acf_json_save_point' );

	function kp_acf_json_load_point( $paths ) {
		$paths[] = get_stylesheet_directory() . '/acf-json';
		return array_unique( $paths );
	}
	add_filter( 'acf/settings/load_json', 'kp_acf_json_load_point' );
