<?php
/**
 * Proof bar (spec 05): four facts with count-up numbers, directly under the
 * home page hero. Items are edited in wp-admin under "Site proof", with
 * defaults here. The markup is template-parts/proof-bar.php, which the ad
 * landing pages (spec 09) can include too:
 *
 *     get_template_part( 'template-parts/proof-bar' );
 *
 * Editors can also add it to any page as the "Proof bar" block
 * (acf/kp-proof-bar). It has no settings of its own: it always shows the
 * Site proof items, so the figures stay the same everywhere.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default items, used until someone saves the Site proof page.
 *
 * Each item: an icon (see kp_proof_bar_icons()), an optional number with
 * prefix/suffix that counts up, a title shown after the number, and an
 * optional line under it.
 *
 * @return array<int, array{icon: string, number: string, prefix: string, suffix: string, title: string, subtitle: string}>
 */
function kp_proof_bar_defaults() {
	return array(
		array(
			'icon'     => 'team',
			'number'   => '100',
			'prefix'   => '',
			'suffix'   => '%',
			'title'    => 'U.S.-Based Development Team',
			'subtitle' => '',
		),
		array(
			'icon'     => 'microsoft',
			'number'   => '',
			'prefix'   => '',
			'suffix'   => '',
			'title'    => 'Microsoft-Focused',
			'subtitle' => '(.NET, Azure, SQL Server)',
		),
		array(
			'icon'     => 'trophy',
			'number'   => '20',
			'prefix'   => '',
			'suffix'   => '+',
			'title'    => 'Years',
			'subtitle' => 'Experience',
		),
		array(
			'icon'     => 'chart',
			'number'   => '77',
			'prefix'   => '',
			'suffix'   => '%',
			'title'    => 'Repeat Business',
			'subtitle' => 'Long-term client relationships',
		),
	);
}

/**
 * The items to show: the Site proof repeater (max 4), or the defaults when
 * it has no usable rows. A row needs a title; the number is optional.
 *
 * @return array<int, array{icon: string, number: string, prefix: string, suffix: string, title: string, subtitle: string}>
 */
function kp_proof_bar_items() {
	static $items = null;

	if ( null !== $items ) {
		return $items;
	}

	$items = array();
	$rows  = function_exists( 'get_field' ) ? get_field( 'kp_proof_items', 'option' ) : null;
	$icons = kp_proof_bar_icons();

	if ( is_array( $rows ) ) {
		foreach ( $rows as $row ) {
			$get    = function ( $key ) use ( $row ) {
				return isset( $row[ $key ] ) && is_scalar( $row[ $key ] ) ? trim( (string) $row[ $key ] ) : '';
			};
			$title  = $get( 'title' );
			$number = $get( 'number' );

			if ( '' === $title ) {
				continue;
			}
			if ( '' !== $number && ( ! is_numeric( $number ) || (float) $number < 0 ) ) {
				$number = '';
			}

			$items[] = array(
				'icon'     => isset( $icons[ $get( 'icon' ) ] ) ? $get( 'icon' ) : '',
				'number'   => $number,
				'prefix'   => '' === $number ? '' : $get( 'prefix' ),
				'suffix'   => '' === $number ? '' : $get( 'suffix' ),
				'title'    => $title,
				'subtitle' => $get( 'subtitle' ),
			);
		}
	}

	if ( empty( $items ) ) {
		$items = kp_proof_bar_defaults();
	}

	$items = array_slice( $items, 0, 4 );

	return $items;
}

/**
 * Icons editors can pick (keys match the ACF select choices). Static,
 * decorative SVG drawn with currentColor.
 *
 * @return array<string, string>
 */
function kp_proof_bar_icons() {
	$open  = '<svg class="kp-proof__svg" aria-hidden="true" focusable="false" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">';
	$close = '</svg>';

	return array(
		'team'      => $open . '<circle cx="9" cy="7.5" r="3.5"/><path d="M2.5 20v-1.5A4.5 4.5 0 0 1 7 14h4a4.5 4.5 0 0 1 4.5 4.5V20"/><path d="M15.5 4.2a3.5 3.5 0 0 1 0 6.6"/><path d="M18 14.2a4.5 4.5 0 0 1 3.5 4.3V20"/>' . $close,
		'microsoft' => '<svg class="kp-proof__svg" aria-hidden="true" focusable="false" width="36" height="36" viewBox="0 0 24 24" fill="currentColor"><rect x="3" y="3" width="8.3" height="8.3"/><rect x="12.7" y="3" width="8.3" height="8.3"/><rect x="3" y="12.7" width="8.3" height="8.3"/><rect x="12.7" y="12.7" width="8.3" height="8.3"/></svg>',
		'trophy'    => $open . '<path d="M7 3h10v6a5 5 0 0 1-10 0V3z"/><path d="M7 5H4.5a2.5 2.5 0 0 0 2.6 4.4"/><path d="M17 5h2.5a2.5 2.5 0 0 1-2.6 4.4"/><path d="M12 14v4"/><path d="M8 21h8"/><path d="M9.5 18h5"/>' . $close,
		'chart'     => $open . '<path d="M3 3v18h18"/><path d="M8 17v-4"/><path d="M12.5 17V9.5"/><path d="M17 17V5.5"/>' . $close,
		'shield'    => $open . '<path d="M12 21.5s7.5-3.6 7.5-9.5V5.5L12 2.5 4.5 5.5V12c0 5.9 7.5 9.5 7.5 9.5z"/><path d="m9 12 2 2 4-4"/>' . $close,
		'clock'     => $open . '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>' . $close,
	);
}

/**
 * SVG for an icon key, or '' for none/unknown.
 *
 * @param string $name Icon key.
 * @return string Static SVG markup.
 */
function kp_proof_bar_icon( $name ) {
	$icons = kp_proof_bar_icons();
	return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
}

/**
 * Format a number for display: thousands separators, and as many decimals
 * as were entered (so 4.5 stays 4.5 and 1200 becomes 1,200). kp-countup.js
 * formats the counting frames the same way.
 *
 * @param string $number Numeric string.
 * @return string
 */
function kp_proof_bar_format_number( $number ) {
	$decimals = kp_proof_bar_decimals( $number );
	return number_format( (float) $number, $decimals, '.', ',' );
}

/**
 * Number of decimal places in a numeric string (max 2).
 *
 * @param string $number Numeric string.
 * @return int
 */
function kp_proof_bar_decimals( $number ) {
	$dot = strpos( (string) $number, '.' );
	return false === $dot ? 0 : min( 2, strlen( rtrim( substr( (string) $number, $dot + 1 ), '0' ) ) );
}

/**
 * Settings page: Site proof (top level, next to Site Options).
 *
 * Not a sub page of Site Options: ACF would then turn the Site Options menu
 * item into a redirect to its first sub page.
 */
function kp_proof_bar_options_page() {
	if ( ! function_exists( 'acf_add_options_page' ) ) {
		return;
	}

	acf_add_options_page(
		array(
			'page_title' => 'Site proof',
			'menu_title' => 'Site proof',
			'menu_slug'  => 'kp-site-proof',
			'capability' => 'edit_pages',
			'icon_url'   => 'dashicons-awards',
			'redirect'   => false,
		)
	);
}
add_action( 'acf/init', 'kp_proof_bar_options_page' );

/**
 * Proof bar block: lets editors place the bar on any page. No fields; it
 * renders the same template part as the home page. Once per page.
 */
function kp_proof_bar_register_block() {
	if ( ! function_exists( 'acf_register_block_type' ) ) {
		return;
	}

	acf_register_block_type(
		array(
			'name'            => 'kp-proof-bar',
			'title'           => 'Proof bar',
			'description'     => 'The Site proof facts (icons, count-up numbers) as a full-width band. Edit the facts under Site proof.',
			'render_callback' => 'kp_proof_bar_block_render',
			'category'        => 'design',
			'icon'            => 'awards',
			'keywords'        => array( 'proof', 'stats', 'facts', 'numbers' ),
			'mode'            => 'preview',
			'enqueue_assets'  => 'kp_proof_bar_block_editor_assets',
			'supports'        => array(
				'align'    => false,
				'mode'     => false,
				'multiple' => false,
				'jsx'      => false,
			),
		)
	);
}
add_action( 'acf/init', 'kp_proof_bar_register_block' );

/**
 * Render the Proof bar block.
 *
 * @param array  $block      Block settings.
 * @param string $content    Unused.
 * @param bool   $is_preview True in the editor.
 */
function kp_proof_bar_block_render( $block, $content = '', $is_preview = false ) {
	get_template_part( 'template-parts/proof-bar' );

	if ( $is_preview ) {
		printf(
			'<p class="kp-proof__edit-note">%s</p>',
			esc_html__( 'Edit these facts under Site proof in the admin menu.', 'keypress' )
		);
	}
}

/**
 * Editor only: the bar's stylesheet, so the block preview looks like the
 * site. On the front end kp_proof_bar_register_assets() loads it in <head>.
 */
function kp_proof_bar_block_editor_assets() {
	if ( ! is_admin() ) {
		return;
	}

	wp_enqueue_style(
		'kp-proof-bar-editor',
		get_stylesheet_directory_uri() . '/assets/css/kp-proof-bar.css',
		array(),
		kp_asset_version( 'assets/css/kp-proof-bar.css' )
	);
}

/**
 * Does the page being viewed contain the Proof bar block, also nested or
 * inside a synced pattern (core/block)?
 *
 * @return bool
 */
function kp_proof_bar_page_has_block() {
	static $has = array();

	if ( ! is_singular() ) {
		return false;
	}

	$post_id = get_queried_object_id();
	if ( ! isset( $has[ $post_id ] ) ) {
		$post            = get_post( $post_id );
		$has[ $post_id ] = $post && kp_proof_bar_blocks_have_bar( parse_blocks( $post->post_content ) );
	}

	return $has[ $post_id ];
}

/**
 * Search parsed blocks for the Proof bar block, following synced patterns.
 *
 * @param array $blocks Parsed blocks.
 * @param int   $depth  Synced-pattern nesting depth (guards against loops).
 * @return bool
 */
function kp_proof_bar_blocks_have_bar( $blocks, $depth = 0 ) {
	foreach ( $blocks as $block ) {
		if ( 'acf/kp-proof-bar' === $block['blockName'] ) {
			return true;
		}
		if ( 'core/block' === $block['blockName'] && ! empty( $block['attrs']['ref'] ) && $depth < 3 ) {
			$pattern = get_post( (int) $block['attrs']['ref'] );
			if ( $pattern && 'wp_block' === $pattern->post_type && kp_proof_bar_blocks_have_bar( parse_blocks( $pattern->post_content ), $depth + 1 ) ) {
				return true;
			}
		}
		if ( ! empty( $block['innerBlocks'] ) && kp_proof_bar_blocks_have_bar( $block['innerBlocks'], $depth ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Register the stylesheet and the generic count-up script; enqueue them on
 * the home page. Other templates that include the proof bar (or use
 * data-kp-count-to) can enqueue 'kp-proof-bar' / 'kp-countup' themselves,
 * or return true from the `kp_proof_bar_enqueue` filter.
 */
function kp_proof_bar_register_assets() {
	$uri = get_stylesheet_directory_uri();

	wp_register_style( 'kp-proof-bar', $uri . '/assets/css/kp-proof-bar.css', array( 'kp-style' ), kp_asset_version( 'assets/css/kp-proof-bar.css' ) );
	wp_register_script(
		'kp-countup',
		$uri . '/assets/js/kp-countup.js',
		array(),
		kp_asset_version( 'assets/js/kp-countup.js' ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	if ( apply_filters( 'kp_proof_bar_enqueue', is_front_page() || kp_proof_bar_page_has_block() ) ) {
		wp_enqueue_style( 'kp-proof-bar' );
		wp_enqueue_script( 'kp-countup' );
	}
}
add_action( 'wp_enqueue_scripts', 'kp_proof_bar_register_assets', 20 );

/**
 * Put the proof bar right after the hero: the first top-level Cover or Hero
 * (acf/kp-hero) block of the home page. The hero is block content in the database, so this is done
 * at render time rather than by editing the page. Skipped when someone has
 * also added the Proof bar block to the home page, so it never shows twice.
 *
 * @param string $block_content Rendered block.
 * @param array  $block         Parsed block.
 * @return string
 */
function kp_proof_bar_after_hero( $block_content, $block ) {
	static $done = false;

	$is_hero = function_exists( 'kp_is_hero_block' ) ? kp_is_hero_block( $block ) : 'core/cover' === $block['blockName'];
	if ( $done || ! $is_hero || ! is_front_page() || ! in_the_loop() || ! is_main_query() ) {
		return $block_content;
	}

	$done = true;

	if ( kp_proof_bar_page_has_block() ) {
		return $block_content;
	}

	ob_start();
	get_template_part( 'template-parts/proof-bar' );

	return $block_content . ob_get_clean();
}
add_filter( 'render_block', 'kp_proof_bar_after_hero', 10, 2 );
