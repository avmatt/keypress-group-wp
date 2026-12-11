<?php
/**
 * Spec 10 migration: modernization quiz.
 *
 * Creates the page /modernization-quiz/ with the quiz at the top (a navy
 * section holding [kp_modernization_quiz entry="page" heading="h1"]; the
 * theme prints no page title, so the quiz heading is the page's <h1>) and
 * a Yoast meta description.
 *
 * Idempotent: an existing page with that slug is left alone (a warning says
 * so if it doesn't hold the quiz).
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const KP_10_SLUG = 'modernization-quiz';

/**
 * @param bool $dry_run Report only.
 */
function kp_migrate_10( $dry_run = false ) {
	$changed = kp_migrate_10_page( $dry_run );

	if ( $changed && ! $dry_run ) {
		flush_rewrite_rules( false );
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
			WP_CLI::log( 'Flushed W3 Total Cache.' );
		}
	}
}

/**
 * @param bool $dry_run Report only.
 * @return bool Whether something changed (or would change).
 */
function kp_migrate_10_page( $dry_run ) {
	$page = get_page_by_path( KP_10_SLUG, OBJECT, 'page' );

	if ( $page ) {
		if ( has_shortcode( $page->post_content, 'kp_modernization_quiz' ) ) {
			WP_CLI::log( "Quiz page (#{$page->ID}, {$page->post_status}): already in place." );
		} else {
			WP_CLI::warning( "A page with the slug \"" . KP_10_SLUG . "\" exists (#{$page->ID}) without the quiz; not touching it. Add the \"Modernization quiz\" block pattern to it by hand." );
		}
		return false;
	}

	WP_CLI::log( 'Quiz page: creating /' . KP_10_SLUG . '/ (published).' );

	if ( $dry_run ) {
		return true;
	}

	kses_remove_filters(); // The CLI has no user; keep the block markup as-is.
	$id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Is it time to modernize? Take the 60-second quiz',
			'post_name'    => KP_10_SLUG,
			'post_content' => wp_slash( kp_quiz_pattern_markup( 'page', 'h1' ) ),
			'comment_status' => 'closed',
			'ping_status'  => 'closed',
		),
		true
	);
	kses_init();

	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( 'Quiz page: ' . $id->get_error_message() );
		return false;
	}

	update_post_meta( $id, '_yoast_wpseo_metadesc', 'Six quick questions, an instant result: find out whether your business software needs modernizing, and what to do first.' );

	WP_CLI::log( "Quiz page: created (#{$id}) at " . get_permalink( $id ) );
	return true;
}
