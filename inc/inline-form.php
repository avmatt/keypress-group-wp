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
 * - The closing band (inc/site-cta.php) holds the form too. Where the form
 *   is already near the end of the content the band is left out; where it
 *   is mid-page (a service page with an FAQ below it) the band stays, with
 *   its buttons, so the page still ends with a way to get in touch.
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
	$bare = function ( $h ) {
		return preg_replace( '/^www\./', '', strtolower( (string) $h ) );
	};
	if ( $host && $bare( wp_parse_url( home_url(), PHP_URL_HOST ) ) !== $bare( $host ) ) {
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
 * Has the form been drawn in this page's content (kp_inline_form_render_buttons)?
 *
 * @param bool|null $set Internal: mark it drawn.
 * @return bool
 */
function kp_inline_form_rendered( $set = null ) {
	static $rendered = false;
	if ( true === $set ) {
		$rendered = true;
	}
	return $rendered;
}

/**
 * How much text follows the first qualifying Buttons block in the post's
 * content, in reading order (characters, tags stripped)? -1 when there is
 * none.
 *
 * @param WP_Post $post Post.
 * @return int
 */
function kp_inline_form_text_after( $post ) {
	$after = -1;
	$count = function ( $html ) {
		return strlen( trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $html ) ) ) );
	};
	$walk  = function ( $blocks ) use ( &$walk, &$after, $count ) {
		foreach ( $blocks as $block ) {
			if ( $after < 0 && kp_inline_form_is_contact_buttons( $block ) ) {
				$after = 0;
				continue;
			}
			// innerContent: the block's own markup, null where an inner block goes.
			$inner = 0;
			foreach ( $block['innerContent'] as $chunk ) {
				if ( null === $chunk ) {
					$walk( array( $block['innerBlocks'][ $inner++ ] ) );
				} elseif ( $after >= 0 ) {
					$after += $count( $chunk );
				}
			}
		}
	};
	$walk( parse_blocks( $post->post_content ) );
	return $after;
}

/**
 * Is the inline form close enough to the end of the content to stand in
 * for the closing band? A list of related posts below it is fine; an FAQ
 * isn't.
 *
 * @return bool
 */
function kp_inline_form_ends_page() {
	if ( ! kp_inline_form_rendered() ) {
		return false;
	}
	$post  = get_post( get_queried_object_id() );
	$after = $post ? kp_inline_form_text_after( $post ) : -1;
	return $after >= 0 && $after <= (int) apply_filters( 'kp_inline_form_end_chars', 600 );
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
	kp_inline_form_rendered( true );

	return '<div class="kp-inline-form">' . do_shortcode( '[kp_project_form]' ) . '</div>';
}
add_filter( 'render_block', 'kp_inline_form_render_buttons', 10, 2 );

/**
 * No closing band below content that already ends with the form. The band
 * runs in the footer, after the content, so the render flag is set by then.
 *
 * @param bool $show Show the band.
 * @return bool
 */
function kp_inline_form_hide_band( $show ) {
	return $show && ! kp_inline_form_ends_page();
}
add_filter( 'kp_cta_band_show', 'kp_inline_form_hide_band' );

/**
 * The form is already on the page (mid-content): the band keeps its
 * buttons, and its primary button jumps to the form (kp-project-form.js).
 *
 * @param bool $form The band holds the form.
 * @return bool
 */
function kp_inline_form_band_buttons( $form ) {
	return $form && ! kp_inline_form_rendered();
}
add_filter( 'kp_cta_band_has_form', 'kp_inline_form_band_buttons' );
