<?php
/**
 * Spec 02 migration: regroup the Services menu into the shelf structure.
 *
 * In the menu at the "navigation" location:
 * 1. The top-level "Services" item gets the CSS class `kp-mega` (its old
 *    icon classes are dropped; the header never showed them).
 * 2. Four group headings (Custom Links, URL #) under Services:
 *    Build new, Modernize, Connect & report, Microsoft stack.
 * 3. Each service page's menu item moves under its group, in order.
 * 4. Menu order is renumbered so the tree reads in that order; items the
 *    migration doesn't know about keep their place relative to the rest.
 *
 * It finds pages by slug, so it works whatever the post IDs are. It never
 * deletes items and never adds a service page that isn't already in the menu
 * (it warns instead). The featured case study needs nothing: the default is
 * in code (inc/services-shelf.php).
 *
 * Idempotent: running it again changes nothing.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Group heading => slugs of the service pages under it, in order.
 *
 * @return array<string, string[]>
 */
function kp_migrate_02_groups() {
	return array(
		'Build new'        => array(
			'custom-software-development-services',
			'custom-web-app-development-services',
			'business-process-automation',
		),
		'Modernize'        => array(
			'legacy-software-support',
			'ms-access-modernization-migration-services',
			'custom-software-for-business-process-improvement',
		),
		'Connect & report' => array(
			'custom-integration-for-3rd-party-software',
			'business-intelligence-software',
		),
		'Microsoft stack'  => array(
			'net-development',
			'azure-development-and-consulting',
			'sql-development',
			'microsoft-development-and-consulting',
		),
	);
}

/**
 * @param bool $dry_run Report only.
 */
function kp_migrate_02( $dry_run = false ) {
	$locations = get_nav_menu_locations();
	if ( empty( $locations['navigation'] ) ) {
		WP_CLI::warning( 'Navigation menu: no menu assigned to the "navigation" location; nothing to do.' );
		return;
	}

	$menu_id = (int) $locations['navigation'];
	$items   = kp_migrate_02_items( $menu_id );

	// 1. Services.
	$services = null;
	foreach ( $items as $item ) {
		if ( 0 === (int) $item->menu_item_parent && ( in_array( 'kp-mega', (array) $item->classes, true ) || 'services' === strtolower( trim( $item->title ) ) ) ) {
			$services = $item;
			break;
		}
	}
	if ( ! $services ) {
		WP_CLI::warning( 'Navigation menu: no top-level "Services" item; nothing to do.' );
		return;
	}

	$classes       = array_values( array_filter( (array) $services->classes ) );
	$class_changed = false;
	if ( array( 'kp-mega' ) === $classes ) {
		WP_CLI::log( "Services (item #{$services->ID}): already has the kp-mega class." );
	} else {
		$class_changed = true;
		WP_CLI::log( "Services (item #{$services->ID}): setting CSS classes to \"kp-mega\" (was \"" . implode( ' ', $classes ) . '").' );
		if ( ! $dry_run ) {
			update_post_meta( $services->ID, '_menu_item_classes', array( 'kp-mega' ) );
		}
	}

	// 2. Group headings: reuse a # Custom Link with the same title anywhere in the menu.
	$parents = array(); // menu item ID => new parent ID.
	$tree    = array( $services->ID => array() );

	foreach ( kp_migrate_02_groups() as $heading => $slugs ) {
		$group = null;
		foreach ( $items as $item ) {
			if ( 'custom' === $item->type && in_array( trim( $item->url ), array( '', '#' ), true )
				&& kp_migrate_02_same_title( $item->title, $heading ) ) {
				$group = $item;
				break;
			}
		}

		if ( $group ) {
			$group_id = (int) $group->ID;
		} else {
			WP_CLI::log( "Group \"{$heading}\": adding heading under Services." );
			$group_id = $dry_run ? 0 : kp_migrate_02_add_heading( $menu_id, $heading, $services->ID );
			if ( ! $dry_run && ! $group_id ) {
				continue;
			}
		}

		$key             = $group_id ? $group_id : 'new:' . $heading;
		$parents[ $key ] = (int) $services->ID;
		$tree[ $services->ID ][] = $key;
		$tree[ $key ]            = array();

		// 3. Service pages.
		foreach ( $slugs as $slug ) {
			$page = get_page_by_path( $slug );
			if ( ! $page ) {
				WP_CLI::warning( "Group \"{$heading}\": no page with the slug \"{$slug}\"; skipped." );
				continue;
			}

			$found = null;
			foreach ( $items as $item ) {
				if ( 'post_type' === $item->type && (int) $item->object_id === (int) $page->ID ) {
					$found = $item;
					break;
				}
			}
			if ( ! $found ) {
				WP_CLI::warning( "Group \"{$heading}\": \"{$page->post_title}\" is not in the menu; add it by hand if it should be." );
				continue;
			}

			$parents[ (int) $found->ID ] = $key;
			$tree[ $key ][]              = (int) $found->ID;
		}
	}

	// Apply parents.
	$titles = array();
	foreach ( $items as $item ) {
		$titles[ (int) $item->ID ] = wp_specialchars_decode( wp_strip_all_tags( $item->title ), ENT_QUOTES );
	}
	$changes = $class_changed ? 1 : 0;
	foreach ( $parents as $item_id => $parent ) {
		if ( ! is_int( $item_id ) ) {
			continue; // A heading that only exists in a dry run.
		}
		$current = (int) get_post_meta( $item_id, '_menu_item_menu_item_parent', true );
		if ( is_int( $parent ) && $current === $parent ) {
			continue;
		}
		++$changes;
		$where = is_int( $parent ) ? ( isset( $titles[ $parent ] ) ? $titles[ $parent ] : get_the_title( $parent ) ) : substr( $parent, 4 );
		WP_CLI::log( "\"{$titles[ $item_id ]}\" (item #{$item_id}): moving under \"{$where}\"." );
		if ( ! $dry_run && is_int( $parent ) ) {
			update_post_meta( $item_id, '_menu_item_menu_item_parent', $parent );
		}
	}

	// 4. Order: walk the menu's tree (with the new parents), placing the
	// shelf's children in the order above and everything else as it was.
	$order = kp_migrate_02_order( $items, $parents, $tree );
	foreach ( $order as $position => $item_id ) {
		if ( ! is_int( $item_id ) ) {
			continue;
		}
		if ( (int) get_post_field( 'menu_order', $item_id ) !== $position + 1 ) {
			++$changes;
			if ( ! $dry_run ) {
				wp_update_post(
					array(
						'ID'         => $item_id,
						'menu_order' => $position + 1,
					)
				);
			}
		}
	}

	if ( ! $changes ) {
		WP_CLI::log( 'Services menu: already grouped.' );
		return;
	}
	WP_CLI::log( 'Services menu: ' . ( $dry_run ? 'would make' : 'made' ) . " {$changes} change(s) to parents and order." );

	if ( ! $dry_run && function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
		WP_CLI::log( 'Flushed W3 Total Cache.' );
	}
}

/**
 * Published items of a menu, in menu order.
 *
 * @param int $menu_id Menu term ID.
 * @return WP_Post[]
 */
function kp_migrate_02_items( $menu_id ) {
	$items = wp_get_nav_menu_items( $menu_id, array( 'update_post_term_cache' => false ) );
	return is_array( $items ) ? $items : array();
}

/**
 * Compare menu titles, ignoring case and HTML entities (& is stored as &amp;).
 */
function kp_migrate_02_same_title( $a, $b ) {
	$clean = function ( $title ) {
		return strtolower( trim( html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES, 'UTF-8' ) ) );
	};
	return $clean( $a ) === $clean( $b );
}

/**
 * Add a heading (Custom Link, URL #) under a parent item.
 *
 * @return int New item ID, or 0.
 */
function kp_migrate_02_add_heading( $menu_id, $title, $parent_id ) {
	$id = wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-title'     => $title,
			'menu-item-url'       => '#',
			'menu-item-type'      => 'custom',
			'menu-item-status'    => 'publish',
			'menu-item-parent-id' => $parent_id,
		)
	);

	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( "Group \"{$title}\": " . $id->get_error_message() );
		return 0;
	}
	return (int) $id;
}

/**
 * Depth-first order of the menu after the move.
 *
 * @param WP_Post[] $items   Menu items, in current order.
 * @param array     $parents Item (or placeholder) => new parent, for moved items.
 * @param array     $tree    Fixed child order for Services and its groups.
 * @return array Item IDs (and dry-run placeholders) in their new order.
 */
function kp_migrate_02_order( $items, $parents, $tree ) {
	$children = array();
	foreach ( $items as $item ) {
		$id     = (int) $item->ID;
		$parent = isset( $parents[ $id ] ) ? $parents[ $id ] : (int) $item->menu_item_parent;
		if ( isset( $tree[ $parent ] ) && in_array( $id, $tree[ $parent ], true ) ) {
			continue; // Placed by $tree.
		}
		$children[ $parent ][] = $id;
	}
	// Fixed children first, then any others the item already had.
	foreach ( $tree as $parent => $fixed ) {
		$rest                 = isset( $children[ $parent ] ) ? $children[ $parent ] : array();
		$children[ $parent ] = array_merge( $fixed, $rest );
	}

	$order = array();
	$walk  = function ( $parent ) use ( &$walk, &$order, $children ) {
		if ( empty( $children[ $parent ] ) ) {
			return;
		}
		foreach ( $children[ $parent ] as $child ) {
			$order[] = $child;
			$walk( $child );
		}
	};
	$walk( 0 );

	return $order;
}
