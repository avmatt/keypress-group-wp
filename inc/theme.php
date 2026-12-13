<?php
/**
 * Theme template helpers: footer settings, the 404 page and the search /
 * archive listing (index.php).
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Right-arrow icon for links and buttons (inline SVG, currentColor,
 * decorative). Styled by .kp-arrow in style.css.
 *
 * @return string SVG markup.
 */
function kp_arrow_icon() {
	return '<svg class="kp-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
}

/**
 * Escaped link text with the arrow icon after it. A text arrow typed at
 * the end of the text (" →", " ->", " »") is replaced by the icon.
 *
 * @param string $text Unescaped text.
 * @return string HTML.
 */
function kp_with_arrow( $text ) {
	$text = trim( preg_replace( '/\s*(?:→|&rarr;|->|»|&raquo;)\s*$/u', '', (string) $text ) );
	return esc_html( $text ) . ' ' . kp_arrow_icon();
}

/**
 * An existing footer field from Site Options (stored in the database only,
 * not Local JSON). Empty string when ACF is off.
 *
 * @param string $name footer_left or footer_center.
 * @return string Unescaped HTML; run it through wp_kses_post() on output.
 */
function kp_footer_field( $name ) {
	if ( ! function_exists( 'get_field' ) ) {
		return '';
	}
	$value = get_field( $name, 'option' );
	return is_string( $value ) ? $value : '';
}

/**
 * Default text for the 404 page.
 *
 * @return array<string, string>
 */
function kp_404_defaults() {
	return array(
		'heading' => 'We couldn’t find that page',
		'text'    => 'The page may have moved, or the link may be out of date. Try a search, or start from one of these pages.',
	);
}

/**
 * A 404 setting from Site Options > Page not found, or its default.
 *
 * @param string $key heading or text.
 * @return string Unescaped; escape on output.
 */
function kp_404_setting( $key ) {
	$defaults = kp_404_defaults();
	$value    = function_exists( 'get_field' ) ? get_field( 'kp_404_' . $key, 'option' ) : '';
	$value    = is_string( $value ) ? trim( $value ) : '';
	return '' !== $value ? $value : ( $defaults[ $key ] ?? '' );
}

/**
 * Show the ACF default in the empty field on the options page.
 *
 * @param array $field ACF field.
 * @return array
 */
function kp_404_field_defaults( $field ) {
	$key = substr( $field['name'], strlen( 'kp_404_' ) );
	$defaults = kp_404_defaults();
	if ( isset( $defaults[ $key ] ) ) {
		$field['default_value'] = $defaults[ $key ];
		$field['placeholder']   = $defaults[ $key ];
	}
	return $field;
}
add_filter( 'acf/load_field/name=kp_404_heading', 'kp_404_field_defaults' );
add_filter( 'acf/load_field/name=kp_404_text', 'kp_404_field_defaults' );

/**
 * Helpful links on the 404 page: home, Services pages from the main menu's
 * top level, Case studies, Contact. Only pages that exist.
 *
 * @return array<int, array{label:string, url:string}>
 */
function kp_404_links() {
	$links = array(
		array(
			'label' => __( 'Home', 'keypress' ),
			'url'   => home_url( '/' ),
		),
	);
	foreach ( array( 'case-studies' => __( 'Case studies', 'keypress' ), 'articles' => __( 'Articles', 'keypress' ), 'contact' => __( 'Contact us', 'keypress' ) ) as $slug => $label ) {
		$page = get_page_by_path( $slug );
		if ( $page && 'publish' === $page->post_status ) {
			$links[] = array(
				'label' => $label,
				'url'   => get_permalink( $page ),
			);
		}
	}
	return $links;
}

/**
 * Heading of the listing in index.php: search, category, tag or the blog.
 *
 * @return string Unescaped.
 */
function kp_listing_title() {
	if ( is_search() ) {
		/* translators: %s: search terms. */
		return sprintf( __( 'Search results for “%s”', 'keypress' ), get_search_query( false ) );
	}
	if ( is_category() || is_tag() || is_tax() ) {
		return single_term_title( '', false );
	}
	if ( is_archive() ) {
		return wp_strip_all_tags( get_the_archive_title() );
	}
	return __( 'Keypress Blog', 'keypress' );
}

/**
 * Category, tag and posts-page (/insights/) listings include articles and
 * case studies, which share the core category and post_tag taxonomies.
 * Without this they list only regular posts, of which there are none.
 * Search already covers every public post type.
 *
 * @param WP_Query $query Query.
 */
function kp_listing_post_types( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}
	if ( $query->is_home() || $query->is_category() || $query->is_tag() ) {
		$query->set( 'post_type', array( 'post', 'article', 'case-study' ) );
	}
}
add_action( 'pre_get_posts', 'kp_listing_post_types' );
