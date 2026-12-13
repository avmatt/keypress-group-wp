<?php
/**
 * Page content polish (UI refresh F): hooks for assets/css/kp-content.css.
 * Nothing changes in the database; these add classes the CSS keys off.
 *
 * - body class `kp-page-{slug}` on pages, so a page's own styles can be
 *   scoped without page IDs (which differ between sites).
 * - About: each team member's Group (photo, name, social links, the
 *   "Degree(s) / Knows / Enjoys" lines) gets `kp-team-member`, so the CSS
 *   can set them out as a grid of cards instead of one full-width band each.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @param string[] $classes Body classes.
 * @return string[]
 */
function kp_content_body_class( $classes ) {
	if ( is_page() ) {
		$slug = get_post_field( 'post_name', get_queried_object_id() );
		if ( $slug ) {
			$classes[] = 'kp-page-' . sanitize_html_class( $slug );
		}
	}
	return $classes;
}
add_filter( 'body_class', 'kp_content_body_class' );

/**
 * Is this Group a team member: an image, a social links block and a
 * "Degree(s)" / "Knows" line among its own blocks?
 *
 * @param array $block Parsed block.
 * @return bool
 */
function kp_content_is_team_member( $block ) {
	if ( 'core/group' !== $block['blockName'] || empty( $block['innerBlocks'] ) ) {
		return false;
	}
	$names = wp_list_pluck( $block['innerBlocks'], 'blockName' );
	if ( ! in_array( 'core/image', $names, true ) || ! in_array( 'core/social-links', $names, true ) ) {
		return false;
	}
	foreach ( $block['innerBlocks'] as $inner ) {
		if ( 'core/paragraph' === $inner['blockName'] && preg_match( '/Degree\(s\)|Knows:/', (string) $inner['innerHTML'] ) ) {
			return true;
		}
	}
	return false;
}

/**
 * @param string $html  Rendered block.
 * @param array  $block Parsed block.
 * @return string
 */
function kp_content_team_member( $html, $block ) {
	if ( 'core/group' !== $block['blockName'] || ! kp_content_is_team_member( $block ) ) {
		return $html;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	if ( $tags->next_tag() ) {
		$tags->add_class( 'kp-team-member' );
		return $tags->get_updated_html();
	}
	return $html;
}
add_filter( 'render_block', 'kp_content_team_member', 10, 2 );
