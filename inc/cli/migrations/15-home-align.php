<?php
/**
 * Migration 15 (home alignment): no divider line above the home page's
 * articles.
 *
 * Removes the Separator block that sits directly before the top-level
 * Group holding the article list (a Getwid "Custom Post Type" block for
 * articles). Other separators are left alone.
 *
 * Idempotent: once it's gone there's nothing to remove.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Does this block (or one inside it) list articles?
 *
 * @param array $block Parsed block.
 * @return bool
 */
function kp_migrate_15_lists_articles( $block ) {
	if ( 'getwid/custom-post-type' === $block['blockName'] && 'article' === ( $block['attrs']['postType'] ?? '' ) ) {
		return true;
	}
	foreach ( $block['innerBlocks'] as $inner ) {
		if ( kp_migrate_15_lists_articles( $inner ) ) {
			return true;
		}
	}
	return false;
}

/**
 * @param bool $dry_run Report only.
 */
function kp_migrate_15( $dry_run = false ) {
	$front = (int) get_option( 'page_on_front' );
	$page  = $front ? get_post( $front ) : get_page_by_path( 'home-page-new', OBJECT, 'page' );
	if ( ! $page ) {
		WP_CLI::warning( 'No front page: skipped.' );
		return;
	}

	$blocks = parse_blocks( $page->post_content );
	$prev   = null; // Index of the last real (named) block.
	$remove = array();
	foreach ( $blocks as $i => $block ) {
		if ( null === $block['blockName'] ) {
			continue; // Whitespace between blocks.
		}
		if ( null !== $prev && 'core/separator' === $blocks[ $prev ]['blockName'] && kp_migrate_15_lists_articles( $block ) ) {
			$remove[] = $prev;
		}
		$prev = $i;
	}

	if ( ! $remove ) {
		WP_CLI::log( 'Home: no divider above the articles (already removed).' );
		return;
	}

	WP_CLI::log( 'Home: removing the divider above the articles.' );
	if ( $dry_run ) {
		return;
	}

	foreach ( $remove as $i ) {
		unset( $blocks[ $i ] );
		// The whitespace after it goes too.
		if ( isset( $blocks[ $i + 1 ] ) && null === $blocks[ $i + 1 ]['blockName'] ) {
			unset( $blocks[ $i + 1 ] );
		}
	}

	kses_remove_filters(); // The CLI has no user; keep the block markup as-is.
	wp_update_post(
		array(
			'ID'           => $page->ID,
			'post_content' => wp_slash( serialize_blocks( array_values( $blocks ) ) ),
		)
	);
	kses_init_filters();
}
