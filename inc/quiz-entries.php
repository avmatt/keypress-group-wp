<?php
/**
 * Modernization quiz entry points (spec 10).
 *
 * 1. The quiz page /modernization-quiz/ (wp kp migrate 10).
 * 2. Home hero: "Take the 60-second quiz" (with an arrow icon) under the headline (the hero is
 *    block content, so it's added at render time, like the proof bar).
 * 3. End of every article: a tinted card linking to the quiz page.
 * 4. Slide-in on articles and service pages (the pages in the Services
 *    menu): asks question 1, then opens the full quiz in a modal at
 *    question 2. Never on Contact, the quiz page, ad landing pages (/lp/…)
 *    or any page that already holds the quiz. Behaviour:
 *    assets/js/kp-quiz-slidein.js.
 * 5. Ad landing pages (spec 09): place the quiz with
 *    [kp_modernization_quiz entry="lp"] or the "Modernization quiz (landing
 *    page)" block pattern.
 *
 * Links to the quiz page carry ?from=hero / ?from=article, which the quiz
 * sends as kp_quiz_start { entry }.
 *
 * Text: the `entries` section of inc/quiz-config.php.
 * Styles: assets/css/kp-quiz-entry.css.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * URL of the quiz page.
 *
 * @param string $from Entry for analytics (hero, article).
 * @return string Unescaped URL.
 */
function kp_quiz_page_url( $from = '' ) {
	$page = get_page_by_path( 'modernization-quiz' );
	$url  = $page ? get_permalink( $page ) : home_url( '/modernization-quiz/' );
	return $from ? add_query_arg( 'from', $from, $url ) : $url;
}

/**
 * Entry text from the config.
 *
 * @param string $key Key in the config's entries.
 * @return string
 */
function kp_quiz_entry_text( $key ) {
	$entries = kp_quiz_config()['entries'];
	return isset( $entries[ $key ] ) ? $entries[ $key ] : '';
}

/* ---------------------------------------------------------------------------
 * Assets
 * ------------------------------------------------------------------------ */

function kp_quiz_entries_enqueue() {
	$uri = get_stylesheet_directory_uri();

	wp_register_style( 'kp-quiz-entry', $uri . '/assets/css/kp-quiz-entry.css', array( 'kp-style' ), kp_asset_version( 'assets/css/kp-quiz-entry.css' ) );

	if ( is_front_page() || is_singular( 'article' ) ) {
		wp_enqueue_style( 'kp-quiz-entry' );
	}

	if ( kp_quiz_slidein_should_show() ) {
		wp_enqueue_style( 'kp-quiz-entry' );
		kp_quiz_enqueue();
		wp_enqueue_script(
			'kp-quiz-slidein',
			$uri . '/assets/js/kp-quiz-slidein.js',
			array( 'kp-quiz' ),
			kp_asset_version( 'assets/js/kp-quiz-slidein.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', 'kp_quiz_entries_enqueue', 25 );

/* ---------------------------------------------------------------------------
 * Home hero link
 * ------------------------------------------------------------------------ */

/**
 * Add the quiz link inside the home hero (the first Cover block), under
 * the headline. Runs before the proof bar (priority 10), which goes after
 * the cover.
 *
 * @param string $block_content Rendered block.
 * @param array  $block         Parsed block.
 * @return string
 */
function kp_quiz_hero_link( $block_content, $block ) {
	static $done = false;

	$is_hero = function_exists( 'kp_is_hero_block' ) ? kp_is_hero_block( $block ) : 'core/cover' === $block['blockName'];
	if ( $done || ! $is_hero || ! is_front_page() || ! in_the_loop() || ! is_main_query() ) {
		return $block_content;
	}
	$done = true;

	// The Hero block (UI refresh A) has its own quiz card or buttons.
	if ( 'core/cover' !== $block['blockName'] ) {
		return $block_content;
	}

	$text = kp_quiz_entry_text( 'hero_link' );
	if ( '' === $text ) {
		return $block_content;
	}

	$link = sprintf(
		'<p class="kp-quiz-hero-link"><a href="%s">%s</a></p>',
		esc_url( kp_quiz_page_url( 'hero' ) ),
		kp_with_arrow( $text )
	);

	// Inside the inner container: before the last two closing </div>s.
	$out = preg_replace( '~(</div>\s*</div>\s*)$~', $link . '$1', $block_content, 1, $count );

	return $count ? $out : $block_content;
}
add_filter( 'render_block', 'kp_quiz_hero_link', 5, 2 );

/* ---------------------------------------------------------------------------
 * End of every article
 * ------------------------------------------------------------------------ */

/**
 * @param string $content Post content.
 * @return string
 */
function kp_quiz_article_card( $content ) {
	if ( ! is_singular( 'article' ) || ! in_the_loop() || ! is_main_query() || has_shortcode( get_post()->post_content, 'kp_modernization_quiz' ) ) {
		return $content;
	}

	$title = kp_quiz_entry_text( 'article_title' );
	$link  = kp_quiz_entry_text( 'article_link' );
	if ( '' === $link ) {
		return $content;
	}

	return $content . sprintf(
		'<aside class="kp-quiz-card" aria-label="%1$s"><p class="kp-quiz-card__title">%2$s</p><p class="kp-quiz-card__link"><a href="%3$s">%4$s</a></p></aside>',
		esc_attr( kp_quiz_config()['text']['eyebrow'] ),
		esc_html( $title ),
		esc_url( kp_quiz_page_url( 'article' ) ),
		kp_with_arrow( $link )
	);
}
add_filter( 'the_content', 'kp_quiz_article_card', 20 );

/* ---------------------------------------------------------------------------
 * Slide-in and modal
 * ------------------------------------------------------------------------ */

/**
 * IDs of the pages in the Services menu (the `kp-mega` item's subtree in
 * the main navigation).
 *
 * @return int[]
 */
function kp_quiz_service_page_ids() {
	static $ids = null;

	if ( null !== $ids ) {
		return $ids;
	}

	$ids       = array();
	$locations = get_nav_menu_locations();
	if ( empty( $locations['navigation'] ) ) {
		return $ids;
	}

	$items = wp_get_nav_menu_items( $locations['navigation'] );
	if ( ! $items ) {
		return $ids;
	}

	$parents = array();
	foreach ( $items as $item ) {
		if ( 0 === (int) $item->menu_item_parent && in_array( 'kp-mega', (array) $item->classes, true ) ) {
			$parents[ (int) $item->ID ] = true;
		}
	}

	// Menu items come in order, parents before children.
	foreach ( $items as $item ) {
		if ( isset( $parents[ (int) $item->menu_item_parent ] ) ) {
			$parents[ (int) $item->ID ] = true;
			if ( 'page' === $item->object ) {
				$ids[] = (int) $item->object_id;
			}
		}
	}

	return $ids;
}

/**
 * Is this an ad landing page (spec 09: pages under /lp/)?
 *
 * @param int $post_id Page ID.
 * @return bool
 */
function kp_quiz_is_landing_page( $post_id ) {
	$path = trim( (string) wp_parse_url( get_permalink( $post_id ), PHP_URL_PATH ), '/' );
	return (bool) apply_filters( 'kp_is_landing_page', 'lp' === $path || 0 === strpos( $path, 'lp/' ), $post_id );
}

/**
 * Should the slide-in be on this page? Articles and service pages; never on
 * Contact, the quiz page, ad landing pages or a page holding the quiz.
 * Filter kp_quiz_slidein_show to change that.
 *
 * @return bool
 */
function kp_quiz_slidein_should_show() {
	static $show = null;

	if ( null !== $show ) {
		return $show;
	}

	$show = false;

	if ( is_singular( 'article' ) ) {
		$show = true;
	} elseif ( is_page() ) {
		$show = in_array( (int) get_queried_object_id(), kp_quiz_service_page_ids(), true );
	}

	if ( $show ) {
		$post = get_post( get_queried_object_id() );
		$slug = $post ? $post->post_name : '';
		if ( ! $post
			|| in_array( $slug, array( 'contact', 'modernization-quiz' ), true )
			|| has_shortcode( $post->post_content, 'kp_modernization_quiz' )
			|| has_shortcode( $post->post_content, 'kp_project_form' )
			|| kp_quiz_is_landing_page( $post->ID ) ) {
			$show = false;
		}
	}

	$show = (bool) apply_filters( 'kp_quiz_slidein_show', $show );

	return $show;
}

/**
 * Slide-in card and quiz modal, at the end of the page. Both start hidden;
 * without JavaScript they never show.
 */
function kp_quiz_slidein_render() {
	if ( ! kp_quiz_slidein_should_show() ) {
		return;
	}

	$first = kp_quiz_config()['questions'][0];
	?>
	<aside class="kp-quiz-slidein" aria-labelledby="kp-quiz-slidein-q" hidden data-kp-quiz-slidein>
		<button type="button" class="kp-quiz-slidein__close" aria-label="<?php echo esc_attr( kp_quiz_entry_text( 'slidein_close' ) ); ?>" data-kp-quiz-slidein-close>
			<svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path d="M3 3l10 10M13 3L3 13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
		</button>
		<p class="kp-quiz-slidein__eyebrow"><?php echo esc_html( kp_quiz_entry_text( 'slidein_eyebrow' ) ); ?></p>
		<p class="kp-quiz-slidein__q" id="kp-quiz-slidein-q"><?php echo esc_html( ! empty( $first['short'] ) ? $first['short'] : $first['text'] ); ?></p>
		<div class="kp-quiz-slidein__chips" role="group" aria-labelledby="kp-quiz-slidein-q">
			<?php foreach ( $first['answers'] as $kp_k => $kp_answer ) : ?>
				<button type="button" class="kp-quiz-slidein__chip" data-answer="<?php echo esc_attr( $kp_k ); ?>" aria-label="<?php echo esc_attr( $kp_answer['label'] ); ?>"><?php echo esc_html( ! empty( $kp_answer['chip'] ) ? $kp_answer['chip'] : $kp_answer['label'] ); ?></button>
			<?php endforeach; ?>
		</div>
	</aside>

	<div class="kp-quiz-modal" hidden data-kp-quiz-modal>
		<div class="kp-quiz-modal__backdrop" data-kp-quiz-modal-close></div>
		<div class="kp-quiz-modal__dialog" role="dialog" aria-modal="true" tabindex="-1" aria-label="<?php echo esc_attr( kp_quiz_entry_text( 'modal_label' ) ); ?>">
			<div class="kp-quiz-modal__bar">
				<button type="button" class="kp-quiz-modal__close" data-kp-quiz-modal-close>
					<span><?php echo esc_html( kp_quiz_entry_text( 'modal_close' ) ); ?></span>
					<svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path d="M3 3l10 10M13 3L3 13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
				</button>
			</div>
			<?php
			get_template_part(
				'template-parts/quiz',
				null,
				array(
					'entry'   => 'slidein',
					'heading' => 'h2',
				)
			);
			?>
		</div>
	</div>
	<?php
}
add_action( 'wp_footer', 'kp_quiz_slidein_render', 5 );

/**
 * Block pattern for ad landing pages (spec 09): the quiz as a section,
 * reported as entry "lp".
 */
function kp_quiz_register_lp_pattern() {
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}
	register_block_pattern(
		'keypress/modernization-quiz-lp',
		array(
			'title'       => 'Modernization quiz (landing page)',
			'description' => 'The quiz as an optional section on an ad landing page, above the form.',
			'categories'  => array( 'keypress' ),
			'keywords'    => array( 'quiz', 'landing' ),
			'content'     => kp_quiz_pattern_markup( 'lp', 'h2' ),
		)
	);
}
add_action( 'init', 'kp_quiz_register_lp_pattern', 11 );
