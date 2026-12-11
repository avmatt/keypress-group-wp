<?php
/**
 * Migration 14 (UI polish): service cards on the home page.
 *
 * Adds the CSS class `kp-service-cards` to the Columns holding the five
 * service icon boxes under the proof bar (found by its first heading,
 * "Custom Software Development"). Reuses migration 13's helper.
 *
 * Idempotent: a block that already has the class is left alone.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/13-service-components.php';

/**
 * @param bool $dry_run Report only.
 */
function kp_migrate_14( $dry_run = false ) {
	// The front page; by slug if none is set.
	$front = (int) get_option( 'page_on_front' );
	$page  = $front ? get_post( $front ) : get_page_by_path( 'home-page-new', OBJECT, 'page' );
	if ( ! $page ) {
		WP_CLI::warning( 'No front page: skipped.' );
		return;
	}

	$blocks = parse_blocks( $page->post_content );
	$result = kp_migrate_13_tag( $blocks, 'core/columns', '/^Custom Software Development$/i', 'kp-service-cards' );

	if ( 'present' === $result ) {
		WP_CLI::log( 'Home: "kp-service-cards" already in place.' );
		return;
	}
	if ( 'missing' === $result ) {
		WP_CLI::warning( 'Home: no Columns starting with "Custom Software Development": skipped.' );
		return;
	}

	WP_CLI::log( 'Home: the service icons get class "kp-service-cards".' );
	if ( $dry_run ) {
		return;
	}

	kses_remove_filters(); // The CLI has no user; keep the block markup as-is.
	wp_update_post(
		array(
			'ID'           => $page->ID,
			'post_content' => wp_slash( serialize_blocks( $blocks ) ),
		)
	);
	kses_init_filters();
}
