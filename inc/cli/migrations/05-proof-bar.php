<?php
/**
 * Spec 05 migration: proof bar.
 *
 * 1. Home page: remove the old "Repeat Business Rate: ~77%…" quote (the
 *    proof bar under the hero replaces it), with the separators around it
 *    and the spacer that would otherwise double the gap.
 * 2. Site proof: fill the proof bar repeater with the default items, so
 *    editors see and edit the real rows. Only if it was never saved.
 *
 * Idempotent: each step checks the current state first.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const KP_05_QUOTE_NEEDLE = 'Repeat Business Rate';

/**
 * @param bool $dry_run Report only.
 */
function kp_migrate_05( $dry_run = false ) {
	$changed = kp_migrate_05_home_page( $dry_run );
	$changed = kp_migrate_05_seed_items( $dry_run ) || $changed;

	if ( $changed && ! $dry_run && function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
		WP_CLI::log( 'Flushed W3 Total Cache.' );
	}
}

/**
 * Remove the 77% quote from the front page.
 *
 * Removes the top-level core/quote holding the needle; the core/separator
 * directly before and after it (they only framed the quote); and the
 * core/spacer after that when a spacer already precedes the quote, so the
 * gap stays one spacer high.
 *
 * @param bool $dry_run Report only.
 * @return bool Whether something changed (or would change).
 */
function kp_migrate_05_home_page( $dry_run ) {
	$page_id = (int) get_option( 'page_on_front' );
	$page    = $page_id ? get_post( $page_id ) : null;

	if ( ! $page ) {
		WP_CLI::warning( 'Home page: no static front page set; skipped.' );
		return false;
	}

	$content = $page->post_content;
	if ( false === strpos( $content, KP_05_QUOTE_NEEDLE ) ) {
		WP_CLI::log( "Home page (#{$page_id}): 77% quote already removed." );
		return false;
	}

	$blocks = parse_blocks( $content );
	if ( serialize_blocks( $blocks ) !== $content ) {
		WP_CLI::warning( "Home page (#{$page_id}): block markup does not round-trip cleanly; not touching it. Remove the \"Repeat Business Rate\" quote by hand." );
		return false;
	}

	// Real blocks only, in order, by their index in $blocks (between them sit
	// the null "blocks" holding the blank lines).
	$real = array();
	foreach ( $blocks as $i => $block ) {
		if ( ! empty( $block['blockName'] ) ) {
			$real[] = $i;
		}
	}

	$quote_pos = null;
	foreach ( $real as $pos => $i ) {
		if ( 'core/quote' === $blocks[ $i ]['blockName'] && false !== strpos( serialize_block( $blocks[ $i ] ), KP_05_QUOTE_NEEDLE ) ) {
			$quote_pos = $pos;
			break;
		}
	}

	if ( null === $quote_pos ) {
		WP_CLI::warning( "Home page (#{$page_id}): the 77% text is not in a top-level quote block; not touching it. Remove it by hand." );
		return false;
	}

	$name   = function ( $pos ) use ( $real, $blocks ) {
		return isset( $real[ $pos ] ) ? $blocks[ $real[ $pos ] ]['blockName'] : null;
	};
	$first  = $quote_pos;
	$last   = $quote_pos;
	$remove = array( 'quote' );

	if ( 'core/separator' === $name( $first - 1 ) ) {
		--$first;
		$remove[] = 'separator before';
	}
	if ( 'core/separator' === $name( $last + 1 ) ) {
		++$last;
		$remove[] = 'separator after';
	}
	if ( 'core/spacer' === $name( $first - 1 ) && 'core/spacer' === $name( $last + 1 ) ) {
		++$last;
		$remove[] = 'second spacer';
	}

	// Drop the blocks and the blank lines after each of them.
	$from = $real[ $first ];
	$to   = $real[ $last ];
	if ( isset( $blocks[ $to + 1 ] ) && null === $blocks[ $to + 1 ]['blockName'] && '' === trim( $blocks[ $to + 1 ]['innerHTML'] ) ) {
		++$to;
	}
	array_splice( $blocks, $from, $to - $from + 1 );

	$new_content = serialize_blocks( $blocks );

	if ( false !== strpos( $new_content, KP_05_QUOTE_NEEDLE ) ) {
		WP_CLI::warning( "Home page (#{$page_id}): the 77% text appears more than once; not touching it." );
		return false;
	}

	WP_CLI::log( "Home page (#{$page_id}): removing the 77% " . implode( ', ', $remove ) . '.' );

	if ( $dry_run ) {
		return true;
	}

	// Save as-is: the CLI has no user, so kses would otherwise filter the markup.
	kses_remove_filters();
	$result = wp_update_post(
		array(
			'ID'           => $page_id,
			'post_content' => wp_slash( $new_content ),
		),
		true
	);
	kses_init();

	if ( is_wp_error( $result ) ) {
		WP_CLI::warning( 'Home page: ' . $result->get_error_message() );
		return false;
	}
	WP_CLI::log( "Home page (#{$page_id}): saved (a revision of the previous version was kept)." );

	return true;
}

/**
 * Fill Site proof with the default items if the repeater was never saved.
 *
 * @param bool $dry_run Report only.
 * @return bool Whether something changed (or would change).
 */
function kp_migrate_05_seed_items( $dry_run ) {
	if ( false !== get_option( 'options_kp_proof_items', false ) ) {
		WP_CLI::log( 'Site proof: items already saved; left as they are.' );
		return false;
	}

	if ( ! function_exists( 'update_field' ) ) {
		WP_CLI::warning( 'Site proof: ACF is not active; skipped (the site uses the defaults in code).' );
		return false;
	}

	$items = kp_proof_bar_defaults();
	WP_CLI::log( 'Site proof: saving the ' . count( $items ) . ' default items.' );

	if ( $dry_run ) {
		return true;
	}

	if ( ! update_field( 'field_kp_proof_items', $items, 'option' ) ) {
		WP_CLI::warning( 'Site proof: could not save the items (is the "Proof bar" field group loaded from acf-json/?).' );
		return false;
	}

	return true;
}
