<?php
/**
 * Services shelf (spec 02): the featured case study card.
 *
 * Chosen with ACF fields on the `kp-mega` menu item (Appearance > Menus),
 * field group acf-json/group_kp_services_menu.json. Every field has a default
 * here, so the card shows before anyone edits it.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Post type slug of case studies (registered in CPT UI). */
const KP_CASE_STUDY_TYPE = 'case-study';

/**
 * Defaults for the featured card.
 *
 * @return array<string, string>
 */
function kp_shelf_defaults() {
	return array(
		'post_slug' => 'in-place-modernization-strangler-fig-of-mission-critical-legacy-software',
		'outcome'   => 'Replaced one module at a time while the business kept running.',
		'eyebrow'   => 'Case study',
		'more'      => 'Read the case study',
	);
}

/**
 * One-line outcome of a case study: its excerpt for now.
 * Spec 08 adds outcome fields; hook `kp_case_study_outcome` to use them.
 *
 * @param int $post_id Case study ID.
 * @return string Plain text.
 */
function kp_case_study_outcome( $post_id ) {
	$outcome = wp_strip_all_tags( (string) get_post_field( 'post_excerpt', $post_id ) );

	return trim( (string) apply_filters( 'kp_case_study_outcome', $outcome, $post_id ) );
}

/**
 * Can this case study be shown to everyone? Published and not
 * password-protected: the card shows its excerpt, which would otherwise
 * leak past the password.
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
 * Data for the featured case study card of a `kp-mega` menu item.
 *
 * Outcome: the menu item's "Outcome line", else the case study's outcome
 * (excerpt), else the built-in line when it is the default case study.
 *
 * @param int $menu_item_id Menu item ID.
 * @return array{url:string,title:string,outcome:string,eyebrow:string,more:string}|null
 *         Unescaped values; null when there is no published case study to show.
 */
function kp_shelf_featured( $menu_item_id ) {
	$defaults = kp_shelf_defaults();
	$field    = function ( $name ) use ( $menu_item_id ) {
		return function_exists( 'get_field' ) ? get_field( $name, $menu_item_id ) : null;
	};

	$post_id = (int) $field( 'kp_shelf_case_study' );
	$post    = $post_id ? get_post( $post_id ) : null;
	$default = false;

	if ( ! kp_shelf_is_public( $post ) ) {
		$post    = get_page_by_path( $defaults['post_slug'], OBJECT, KP_CASE_STUDY_TYPE );
		$default = true;
	}
	if ( ! kp_shelf_is_public( $post ) ) {
		return null;
	}

	$text = function ( $value ) {
		return is_string( $value ) ? trim( $value ) : '';
	};

	$outcome = $text( $field( 'kp_shelf_outcome' ) );
	if ( '' === $outcome ) {
		$outcome = kp_case_study_outcome( $post->ID );
	}
	if ( '' === $outcome && $default ) {
		$outcome = $defaults['outcome'];
	}

	$eyebrow = $text( $field( 'kp_shelf_eyebrow' ) );
	$more    = $text( $field( 'kp_shelf_more' ) );

	return array(
		'url'     => get_permalink( $post ),
		'title'   => wp_strip_all_tags( html_entity_decode( get_the_title( $post ), ENT_QUOTES, get_bloginfo( 'charset' ) ) ),
		'outcome' => $outcome,
		'eyebrow' => '' !== $eyebrow ? $eyebrow : $defaults['eyebrow'],
		'more'    => '' !== $more ? $more : $defaults['more'],
	);
}
