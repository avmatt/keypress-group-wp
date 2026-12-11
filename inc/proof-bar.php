<?php
/**
 * Proof bar (spec 05): four facts with count-up numbers, directly under the
 * home page hero. Items are edited in wp-admin under "Site proof", with
 * defaults here. The markup is template-parts/proof-bar.php, which the ad
 * landing pages (spec 09) can include too:
 *
 *     get_template_part( 'template-parts/proof-bar' );
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default items, used until someone saves the Site proof page.
 *
 * @return array<int, array{number: string, prefix: string, suffix: string, label: string}>
 */
function kp_proof_bar_defaults() {
	return array(
		array(
			'number' => '77',
			'prefix' => '',
			'suffix' => '%',
			'label'  => 'of clients return for more projects',
		),
		array(
			'number' => '20',
			'prefix' => '',
			'suffix' => '+',
			'label'  => 'years building business software',
		),
		array(
			'number' => '100',
			'prefix' => '',
			'suffix' => '%',
			'label'  => 'U.S.-based engineering team',
		),
		array(
			'number' => '0',
			'prefix' => '',
			'suffix' => '',
			'label'  => 'offshore hand-offs',
		),
	);
}

/**
 * The items to show: the Site proof repeater (max 4), or the defaults when
 * it has no usable rows. A row needs a number and a label.
 *
 * @return array<int, array{number: string, prefix: string, suffix: string, label: string}>
 */
function kp_proof_bar_items() {
	static $items = null;

	if ( null !== $items ) {
		return $items;
	}

	$items = array();
	$rows  = function_exists( 'get_field' ) ? get_field( 'kp_proof_items', 'option' ) : null;

	if ( is_array( $rows ) ) {
		foreach ( $rows as $row ) {
			$number = isset( $row['number'] ) ? trim( (string) $row['number'] ) : '';
			$label  = isset( $row['label'] ) ? trim( (string) $row['label'] ) : '';

			if ( '' === $label || ! is_numeric( $number ) || (float) $number < 0 ) {
				continue;
			}

			$items[] = array(
				'number' => $number,
				'prefix' => isset( $row['prefix'] ) ? trim( (string) $row['prefix'] ) : '',
				'suffix' => isset( $row['suffix'] ) ? trim( (string) $row['suffix'] ) : '',
				'label'  => $label,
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
			'capability' => 'edit_posts',
			'icon_url'   => 'dashicons-awards',
			'redirect'   => false,
		)
	);
}
add_action( 'acf/init', 'kp_proof_bar_options_page' );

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

	if ( apply_filters( 'kp_proof_bar_enqueue', is_front_page() ) ) {
		wp_enqueue_style( 'kp-proof-bar' );
		wp_enqueue_script( 'kp-countup' );
	}
}
add_action( 'wp_enqueue_scripts', 'kp_proof_bar_register_assets', 20 );

/**
 * Put the proof bar right after the hero: the first top-level Cover block of
 * the home page. The hero is block content in the database, so this is done
 * at render time rather than by editing the page.
 *
 * @param string $block_content Rendered block.
 * @param array  $block         Parsed block.
 * @return string
 */
function kp_proof_bar_after_hero( $block_content, $block ) {
	static $done = false;

	if ( $done || 'core/cover' !== $block['blockName'] || ! is_front_page() || ! in_the_loop() || ! is_main_query() ) {
		return $block_content;
	}

	$done = true;

	ob_start();
	get_template_part( 'template-parts/proof-bar' );

	return $block_content . ob_get_clean();
}
add_filter( 'render_block', 'kp_proof_bar_after_hero', 10, 2 );
