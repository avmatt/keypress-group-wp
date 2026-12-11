<?php
/**
 * UI polish: the project form inline, where a button used to send people to
 * it on the Contact page.
 *
 * - In page content: a Buttons block whose buttons all go to /contact/ (a
 *   "Yes, let's talk" at the end of a case study, article or service page)
 *   is drawn as the project form instead. The sentence above it stays as
 *   the lead-in. Nothing changes in the database. To keep a button as a
 *   button, give its Buttons block the CSS class `kp-keep-button`.
 * - The closing band (inc/site-cta.php) holds the form too.
 * - Header, mobile bar and hero buttons (links to /contact/#start) jump to
 *   the form on the page when there is one (kp-project-form.js).
 *
 * Not on Contact itself, or on a page that already holds the form.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Is this URL the Contact page (any #fragment or ?query)?
 *
 * @param string $url URL or path.
 * @return bool
 */
function kp_inline_form_is_contact_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return false;
	}
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( $host && wp_parse_url( home_url(), PHP_URL_HOST ) !== $host ) {
		return false;
	}
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	return '/contact/' === trailingslashit( $path );
}

/**
 * Does this Buttons block only send people to Contact?
 *
 * @param array $block Parsed block.
 * @return bool
 */
function kp_inline_form_is_contact_buttons( $block ) {
	if ( 'core/buttons' !== $block['blockName'] || empty( $block['innerBlocks'] ) ) {
		return false;
	}
	if ( false !== strpos( (string) ( $block['attrs']['className'] ?? '' ), 'kp-keep-button' ) ) {
		return false;
	}
	foreach ( $block['innerBlocks'] as $button ) {
		if ( 'core/button' !== $button['blockName'] || ! preg_match( '~<a\b[^>]*\bhref="([^"]*)"~i', (string) $button['innerHTML'], $m ) ) {
			return false;
		}
		if ( ! kp_inline_form_is_contact_url( html_entity_decode( $m[1], ENT_QUOTES ) ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Should content buttons become the form on this request?
 *
 * @return bool
 */
function kp_inline_form_enabled() {
	if ( ! is_singular() || is_admin() ) {
		return false;
	}
	$post = get_post( get_queried_object_id() );
	if ( ! $post || ( 'page' === $post->post_type && 'contact' === $post->post_name ) || has_shortcode( $post->post_content, 'kp_project_form' ) ) {
		return false;
	}
	return (bool) apply_filters( 'kp_inline_form_enabled', true, $post );
}

/**
 * Does a post's content have a Buttons block that will become the form?
 *
 * @param WP_Post $post Post.
 * @return bool
 */
function kp_inline_form_in_content( $post ) {
	$walk = function ( $blocks ) use ( &$walk ) {
		foreach ( $blocks as $block ) {
			if ( kp_inline_form_is_contact_buttons( $block ) || ( $block['innerBlocks'] && $walk( $block['innerBlocks'] ) ) ) {
				return true;
			}
		}
		return false;
	};
	return $walk( parse_blocks( $post->post_content ) );
}

/**
 * Draw qualifying Buttons blocks as the project form (only in the main
 * post's content, only once per page: a second button stays a button).
 *
 * @param string $html  Rendered block.
 * @param array  $block Parsed block.
 * @return string
 */
function kp_inline_form_render_buttons( $html, $block ) {
	static $done = false;

	if ( $done || 'core/buttons' !== $block['blockName'] || ! in_the_loop() || ! is_main_query()
		|| ! kp_inline_form_is_contact_buttons( $block ) || ! kp_inline_form_enabled()
		|| ! shortcode_exists( 'kp_project_form' ) ) {
		return $html;
	}
	$done = true;

	return '<div class="kp-inline-form">' . do_shortcode( '[kp_project_form]' ) . '</div>';
}
add_filter( 'render_block', 'kp_inline_form_render_buttons', 10, 2 );

/**
 * No closing band (with its own form) below content that already ends in one.
 *
 * @param bool $show Show the band.
 * @return bool
 */
function kp_inline_form_hide_band( $show ) {
	if ( $show && kp_inline_form_enabled() ) {
		$post = get_post( get_queried_object_id() );
		if ( $post && kp_inline_form_in_content( $post ) ) {
			return false;
		}
	}
	return $show;
}
add_filter( 'kp_cta_band_show', 'kp_inline_form_hide_band' );
