<?php
/**
 * Services shelf (spec 02): the featured case study card.
 *
 * Chosen with ACF fields on the `kp-mega` menu item (Appearance > Menus),
 * field group acf-json/group_kp_services_menu.json. Every field has a default
 * here, so the card shows before anyone edits it. The card itself is the
 * results-first case study card of spec 08 (template-parts/case-study-card.php).
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Defaults for the featured card.
 *
 * @return array<string, string>
 */
function kp_shelf_defaults() {
	return array(
		'post_slug' => 'in-place-modernization-strangler-fig-of-mission-critical-legacy-software',
		'eyebrow'   => 'Case study',
		'more'      => 'Read the case study',
	);
}

/**
 * Can this case study be shown to everyone? Published and not
 * password-protected: the card shows its result and headline, which would
 * otherwise leak past the password.
 *
 * @param WP_Post|null $post Post.
 * @return bool
 */
function kp_shelf_is_public( $post ) {
	return $post instanceof WP_Post
		&& KP_CASE_STUDY_TYPE === $post->post_type
		&& 'publish' === $post->post_status
		&& '' === $post->post_password;
}

/**
 * The featured case study of a `kp-mega` menu item and the card's labels.
 *
 * @param int $menu_item_id Menu item ID.
 * @return array{post_id:int,eyebrow:string,more:string}|null
 *         Unescaped values; null when there is no published case study to show.
 */
function kp_shelf_featured( $menu_item_id ) {
	$defaults = kp_shelf_defaults();
	$field    = function ( $name ) use ( $menu_item_id ) {
		$value = function_exists( 'get_field' ) ? get_field( $name, $menu_item_id ) : null;
		return is_string( $value ) ? trim( $value ) : $value;
	};

	$post_id = (int) $field( 'kp_shelf_case_study' );
	$post    = $post_id ? get_post( $post_id ) : null;

	if ( ! kp_shelf_is_public( $post ) ) {
		$post = get_page_by_path( $defaults['post_slug'], OBJECT, KP_CASE_STUDY_TYPE );
	}
	if ( ! kp_shelf_is_public( $post ) ) {
		return null;
	}

	$eyebrow = (string) $field( 'kp_shelf_eyebrow' );
	$more    = (string) $field( 'kp_shelf_more' );

	return array(
		'post_id' => (int) $post->ID,
		'eyebrow' => '' !== $eyebrow ? $eyebrow : $defaults['eyebrow'],
		'more'    => '' !== $more ? $more : $defaults['more'],
	);
}
