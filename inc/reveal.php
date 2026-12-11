<?php
/**
 * Scroll reveal (spec 03): sections and cards ease in as they reach the screen.
 *
 * Markers:
 * - `data-kp-reveal` (or the class `kp-reveal`) on an element: it fades and rises in once.
 * - `data-kp-reveal-group` (or the class `kp-reveal-group`) on a parent: its direct
 *   children reveal individually and stagger by 90ms when they come in together.
 *
 * Editors can add `kp-reveal` / `kp-reveal-group` in a block's "Additional CSS class(es)".
 * On Pages, kp_reveal_mark_block() adds the markers automatically to section headings
 * and content blocks below the hero, so no page content has to change.
 *
 * assets/js/kp-reveal.js only hides elements that are below the fold on load, and
 * only under html.kp-js without reduced motion; everything else stays visible.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add html.kp-js as early as possible, so the hidden state never applies without JS.
 */
function kp_reveal_js_class() {
	wp_print_inline_script_tag( "document.documentElement.classList.add('kp-js');" );
}
add_action( 'wp_head', 'kp_reveal_js_class', 1 );

function kp_reveal_enqueue() {
	$uri = get_stylesheet_directory_uri();

	wp_enqueue_style( 'kp-reveal', $uri . '/assets/css/kp-reveal.css', array( 'kp-style' ), kp_asset_version( 'assets/css/kp-reveal.css' ) );
	wp_enqueue_script(
		'kp-reveal',
		$uri . '/assets/js/kp-reveal.js',
		array(),
		kp_asset_version( 'assets/js/kp-reveal.js' ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'kp_reveal_enqueue' );

/**
 * Whether blocks in the current content get reveal markers automatically.
 *
 * On by default for Pages (home, service pages, the case study and article
 * listings, About, Pricing...). Single case studies and articles are long reads
 * and are left alone.
 *
 * @return bool
 */
function kp_reveal_auto_enabled() {
	if ( is_admin() || is_feed() || wp_is_json_request() || ! is_page() || ! in_the_loop() || ! is_main_query() ) {
		return false;
	}

	/**
	 * Filter whether to add scroll-reveal markers to this page's blocks.
	 *
	 * @param bool $enabled Default true on Pages.
	 * @param int  $post_id Current page ID.
	 */
	return (bool) apply_filters( 'kp_reveal_auto', true, get_the_ID() );
}

/**
 * Which marker a block gets, if any.
 *
 * Paragraphs, groups, spacers and full-width bands get none: long text only
 * animates through its section heading or container, and backgrounds never move.
 *
 * @param array $block Parsed block.
 * @return array{0: string, 1: string}|null [ 'item'|'group', class of the element to mark ('' = the block's first element) ].
 */
function kp_reveal_rule( $block ) {
	$name  = isset( $block['blockName'] ) ? $block['blockName'] : '';
	$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();

	if ( isset( $attrs['align'] ) && 'full' === $attrs['align'] && 'core/columns' !== $name ) {
		return null;
	}

	switch ( $name ) {
		case 'core/heading':
			$level = isset( $attrs['level'] ) ? (int) $attrs['level'] : 2;
			return in_array( $level, array( 2, 3 ), true ) ? array( 'item', '' ) : null;

		case 'getwid/advanced-heading':
			$tag = isset( $attrs['titleTag'] ) ? $attrs['titleTag'] : 'span';
			return in_array( $tag, array( 'h2', 'h3' ), true ) ? array( 'item', '' ) : null;

		case 'core/columns':
			return array( 'group', '' );

		case 'getwid/custom-post-type':
			return array( 'group', 'wp-block-getwid-custom-post-type__wrapper' );

		case 'acf/cards':
			return array( 'group', 'card-deck' );

		case 'core/quote':
		case 'core/pullquote':
		case 'core/image':
		case 'core/gallery':
		case 'core/list':
		case 'core/buttons':
		case 'core/table':
		case 'core/media-text':
		case 'getwid/icon-box':
		case 'getwid/image-box':
		case 'ub/styled-list':
		case 'ub/styled-box':
			return array( 'item', '' );
	}

	return null;
}

/**
 * Add reveal markers to blocks on Pages, and keep the hero (Cover block) free of them.
 *
 * Markers nested inside another revealed element are ignored by the JS, so a heading
 * inside a revealed column doesn't animate twice.
 *
 * @param string $content Rendered block.
 * @param array  $block   Parsed block.
 * @return string
 */
function kp_reveal_mark_block( $content, $block ) {
	if ( '' === trim( $content ) || ! class_exists( 'WP_HTML_Tag_Processor' ) || ! kp_reveal_auto_enabled() ) {
		return $content;
	}

	$name = isset( $block['blockName'] ) ? $block['blockName'] : '';

	// The hero: nothing inside a Cover animates (its inner blocks rendered first).
	if ( 'core/cover' === $name ) {
		$tags = new WP_HTML_Tag_Processor( $content );
		while ( $tags->next_tag() ) {
			$tags->remove_attribute( 'data-kp-reveal' );
			$tags->remove_attribute( 'data-kp-reveal-group' );
		}
		return $tags->get_updated_html();
	}

	$rule = kp_reveal_rule( $block );
	if ( null === $rule ) {
		return $content;
	}

	list( $type, $class ) = $rule;

	$tags  = new WP_HTML_Tag_Processor( $content );
	$found = '' === $class ? $tags->next_tag() : $tags->next_tag( array( 'class_name' => $class ) );
	if ( ! $found ) {
		return $content;
	}

	$tags->set_attribute( 'group' === $type ? 'data-kp-reveal-group' : 'data-kp-reveal', true );

	return $tags->get_updated_html();
}
add_filter( 'render_block', 'kp_reveal_mark_block', 10, 2 );
