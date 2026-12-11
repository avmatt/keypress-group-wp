<?php
/**
 * Spec 04 migration: floating island header.
 *
 * 1. Home page: remove the "Join a remote support session" section (the link
 *    now lives in the header).
 * 2. Navigation menu: remove Contact (the header button replaces it) and FAQ.
 * 3. Footer menu: add FAQ, before Privacy Policy.
 *
 * Idempotent: each step checks the current state first.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const KP_04_REMOTE_NEEDLE = 'screenconnect.com';

/**
 * @param bool $dry_run Report only.
 */
function kp_migrate_04( $dry_run = false ) {
	kp_migrate_04_home_page( $dry_run );
	kp_migrate_04_menus( $dry_run );

	if ( ! $dry_run && function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
		WP_CLI::log( 'Flushed W3 Total Cache.' );
	}
}

/**
 * Remove the remote support section from the front page.
 *
 * If the top-level block holding the link contains nothing but spacers,
 * separators and buttons, the whole block goes; otherwise only the
 * buttons block holding the link is removed.
 *
 * @param bool $dry_run Report only.
 */
function kp_migrate_04_home_page( $dry_run ) {
	$page_id = (int) get_option( 'page_on_front' );
	$page    = $page_id ? get_post( $page_id ) : null;

	if ( ! $page ) {
		WP_CLI::warning( 'Home page: no static front page set; skipped.' );
		return;
	}

	$content = $page->post_content;
	if ( false === strpos( $content, KP_04_REMOTE_NEEDLE ) ) {
		WP_CLI::log( "Home page (#{$page_id}): remote support link already removed." );
		return;
	}

	$blocks = parse_blocks( $content );
	if ( serialize_blocks( $blocks ) !== $content ) {
		WP_CLI::warning( "Home page (#{$page_id}): block markup does not round-trip cleanly; not touching it. Remove the \"Join a remote support session\" section by hand." );
		return;
	}

	$removed = 0;
	foreach ( $blocks as $i => $block ) {
		if ( empty( $block['blockName'] ) || false === strpos( serialize_block( $block ), KP_04_REMOTE_NEEDLE ) ) {
			continue;
		}

		if ( kp_migrate_04_only_holds_link( $block ) ) {
			unset( $blocks[ $i ] );
			// Drop the blank line that separated it from the next block.
			if ( isset( $blocks[ $i + 1 ] ) && null === $blocks[ $i + 1 ]['blockName'] && '' === trim( $blocks[ $i + 1 ]['innerHTML'] ) ) {
				unset( $blocks[ $i + 1 ] );
			}
			WP_CLI::log( "Home page (#{$page_id}): removing the {$block['blockName']} section that holds the remote support link." );
		} else {
			$blocks[ $i ] = kp_migrate_04_remove_link_buttons( $block );
			WP_CLI::log( "Home page (#{$page_id}): removing the remote support button from its section." );
		}
		++$removed;
	}

	$new_content = serialize_blocks( array_values( $blocks ) );

	if ( ! $removed || false !== strpos( $new_content, KP_04_REMOTE_NEEDLE ) ) {
		WP_CLI::warning( "Home page (#{$page_id}): could not isolate the remote support link; not touching it." );
		return;
	}

	if ( $dry_run ) {
		return;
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
		return;
	}
	WP_CLI::log( "Home page (#{$page_id}): saved (a revision of the previous version was kept)." );
}

/**
 * Does this block contain only the link button plus spacing/decoration?
 *
 * @param array $block Parsed block.
 * @return bool
 */
function kp_migrate_04_only_holds_link( $block ) {
	$allowed = array( 'core/spacer', 'core/separator', 'core/buttons', 'core/button' );

	foreach ( $block['innerBlocks'] as $inner ) {
		if ( ! in_array( $inner['blockName'], $allowed, true ) ) {
			return false;
		}
		if ( in_array( $inner['blockName'], array( 'core/buttons', 'core/button' ), true )
			&& false === strpos( serialize_block( $inner ), KP_04_REMOTE_NEEDLE ) ) {
			return false; // Another button lives here; keep the section.
		}
	}

	return ! empty( $block['innerBlocks'] );
}

/**
 * Remove, recursively, any core/buttons block that holds the link.
 *
 * @param array $block Parsed block.
 * @return array
 */
function kp_migrate_04_remove_link_buttons( $block ) {
	$inner_blocks  = array();
	$inner_content = array();
	$index         = 0;

	foreach ( $block['innerContent'] as $chunk ) {
		if ( null !== $chunk ) {
			$inner_content[] = $chunk;
			continue;
		}

		$inner = $block['innerBlocks'][ $index++ ];
		if ( 'core/buttons' === $inner['blockName'] && false !== strpos( serialize_block( $inner ), KP_04_REMOTE_NEEDLE ) ) {
			continue;
		}
		$inner_blocks[]  = kp_migrate_04_remove_link_buttons( $inner );
		$inner_content[] = null;
	}

	$block['innerBlocks']  = $inner_blocks;
	$block['innerContent'] = $inner_content;

	return $block;
}

/**
 * Navigation: remove Contact and FAQ. Footer: add FAQ before Privacy Policy.
 *
 * @param bool $dry_run Report only.
 */
function kp_migrate_04_menus( $dry_run ) {
	$locations = get_nav_menu_locations();
	$faq       = get_page_by_path( 'faq' );
	$contact   = get_page_by_path( 'contact' );

	// 1. Navigation menu.
	if ( empty( $locations['navigation'] ) ) {
		WP_CLI::warning( 'Navigation menu: no menu assigned to the "navigation" location; skipped.' );
	} else {
		$remove = array_filter( array( $faq ? $faq->ID : 0, $contact ? $contact->ID : 0 ) );
		$found  = false;

		foreach ( (array) wp_get_nav_menu_items( $locations['navigation'] ) as $item ) {
			if ( 'post_type' === $item->type && in_array( (int) $item->object_id, $remove, true ) && 0 === (int) $item->menu_item_parent ) {
				$found = true;
				WP_CLI::log( "Navigation menu: removing \"{$item->title}\" (item #{$item->ID})." );
				if ( ! $dry_run ) {
					wp_delete_post( $item->ID, true );
				}
			}
		}
		if ( ! $found ) {
			WP_CLI::log( 'Navigation menu: Contact and FAQ already removed.' );
		}
	}

	// 2. Footer menu.
	if ( empty( $locations['footer'] ) ) {
		WP_CLI::warning( 'Footer menu: no menu assigned to the "footer" location; skipped.' );
		return;
	}
	if ( ! $faq ) {
		WP_CLI::warning( 'Footer menu: no page with the slug "faq"; skipped.' );
		return;
	}

	$menu_id = (int) $locations['footer'];
	$items   = (array) wp_get_nav_menu_items( $menu_id );

	foreach ( $items as $item ) {
		if ( 'post_type' === $item->type && (int) $item->object_id === (int) $faq->ID ) {
			WP_CLI::log( 'Footer menu: FAQ already present.' );
			return;
		}
	}

	WP_CLI::log( 'Footer menu: adding FAQ before Privacy Policy.' );
	if ( $dry_run ) {
		return;
	}

	$new_id = wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-object-id' => $faq->ID,
			'menu-item-title'     => 'FAQ',
			'menu-item-object'    => 'page',
			'menu-item-type'      => 'post_type',
			'menu-item-status'    => 'publish',
			'menu-item-position'  => count( $items ) + 1,
		)
	);
	if ( is_wp_error( $new_id ) ) {
		WP_CLI::warning( 'Footer menu: ' . $new_id->get_error_message() );
		return;
	}

	// Re-number so FAQ sits right before Privacy Policy (or last if there is none).
	$privacy_id = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( ! $privacy_id ) {
		$privacy    = get_page_by_path( 'privacy-policy' );
		$privacy_id = $privacy ? $privacy->ID : 0;
	}

	$ordered  = array();
	$inserted = false;
	foreach ( $items as $item ) {
		if ( ! $inserted && $privacy_id && (int) $item->object_id === $privacy_id ) {
			$ordered[] = $new_id;
			$inserted  = true;
		}
		$ordered[] = (int) $item->ID;
	}
	if ( ! $inserted ) {
		$ordered[] = $new_id;
	}

	foreach ( $ordered as $position => $item_id ) {
		if ( (int) get_post_field( 'menu_order', $item_id ) !== $position + 1 ) {
			wp_update_post(
				array(
					'ID'         => $item_id,
					'menu_order' => $position + 1,
				)
			);
		}
	}
}
