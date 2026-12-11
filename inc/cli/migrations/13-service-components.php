<?php
/**
 * Migration 13 (UI refresh C): service page components and the Contact layout.
 *
 * 1. Numbered steps: adds the CSS class `kp-steps` to the process sections
 *    (found by page slug and their heading).
 * 2. Capability cards: adds `kp-capabilities` to the Accounting / E-Commerce /
 *    CRM / ERP columns on the home page and Legacy Software Support.
 * 3. Contact: replaces the blue band around the project form with the form
 *    beside [kp_contact_aside].
 *
 * Idempotent: a block that already has its class, or a Contact page that
 * already has the panel, is left alone. A section that can't be found is
 * reported and skipped. Contact is only rewritten when the Group around the
 * form holds nothing but spacers, columns and the form; its old content is
 * kept in the option kp_migrate_13_contact_backup.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sections to tag: page slug => list of [block name, heading pattern, classes].
 *
 * @return array<string, array<int, array{0: string, 1: string, 2: string}>>
 */
function kp_migrate_13_targets() {
	return array(
		'ms-access-modernization-migration-services' => array(
			array( 'core/group', '/^How we can help$/i', 'kp-steps kp-steps--3' ),
		),
		'custom-integration-for-3rd-party-software'  => array(
			array( 'core/group', '/^The Keypress process for Custom Software Integration/i', 'kp-steps kp-steps--3' ),
		),
		'custom-software-development-process'        => array(
			array( 'core/group', '/^While there are exceptions/i', 'kp-steps kp-steps--list' ),
		),
		'home-page-new'                              => array(
			array( 'core/columns', '/^Accounting$/i', 'kp-capabilities' ),
		),
		'legacy-software-support'                    => array(
			array( 'core/columns', '/^Accounting$/i', 'kp-capabilities' ),
		),
	);
}

/**
 * @param bool $dry_run Report only.
 */
function kp_migrate_13( $dry_run = false ) {
	foreach ( kp_migrate_13_targets() as $slug => $targets ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		if ( ! $page ) {
			WP_CLI::warning( "No page /{$slug}/: skipped." );
			continue;
		}

		$blocks  = parse_blocks( $page->post_content );
		$changed = false;
		foreach ( $targets as $target ) {
			list( $name, $pattern, $classes ) = $target;
			$result = kp_migrate_13_tag( $blocks, $name, $pattern, $classes );
			if ( 'tagged' === $result ) {
				WP_CLI::log( "/{$slug}/: {$name} \"{$pattern}\" gets class \"{$classes}\"." );
				$changed = true;
			} elseif ( 'present' === $result ) {
				WP_CLI::log( "/{$slug}/: \"{$classes}\" already in place." );
			} else {
				WP_CLI::warning( "/{$slug}/: no {$name} matching {$pattern}: skipped." );
			}
		}

		if ( $changed && ! $dry_run ) {
			kses_remove_filters(); // The CLI has no user; keep the block markup as-is.
			wp_update_post(
				array(
					'ID'           => $page->ID,
					'post_content' => wp_slash( serialize_blocks( $blocks ) ),
				)
			);
			kses_init_filters();
		}
	}

	kp_migrate_13_contact( $dry_run );
}

/**
 * Text of a block's first heading: its own (for a Group) or, for Columns,
 * the first heading inside it.
 *
 * @param array $block Parsed block.
 * @return string
 */
function kp_migrate_13_first_heading( $block ) {
	foreach ( $block['innerBlocks'] as $inner ) {
		if ( 'core/heading' === $inner['blockName'] ) {
			return trim( html_entity_decode( wp_strip_all_tags( $inner['innerHTML'] ), ENT_QUOTES, 'UTF-8' ) );
		}
		if ( 'core/columns' === $block['blockName'] || in_array( $inner['blockName'], array( 'core/column', 'getwid/icon-box' ), true ) ) {
			$text = kp_migrate_13_first_heading( $inner );
			if ( '' !== $text ) {
				return $text;
			}
		}
	}
	return '';
}

/**
 * Find the first matching block and add the classes, in attrs and markup.
 *
 * @param array  $blocks  Parsed blocks (changed in place).
 * @param string $name    Block name.
 * @param string $pattern Heading pattern.
 * @param string $classes Classes to add.
 * @return string tagged | present | missing
 */
function kp_migrate_13_tag( &$blocks, $name, $pattern, $classes ) {
	foreach ( $blocks as &$block ) {
		if ( $name === $block['blockName'] && preg_match( $pattern, kp_migrate_13_first_heading( $block ) ) ) {
			$current = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';
			$have    = preg_split( '/\s+/', $current, -1, PREG_SPLIT_NO_EMPTY );
			$add     = array_diff( explode( ' ', $classes ), $have );
			if ( ! $add ) {
				return 'present';
			}
			$block['attrs']['className'] = trim( $current . ' ' . implode( ' ', $add ) );

			// The saved markup carries the class too (static blocks).
			$tags = new WP_HTML_Tag_Processor( $block['innerContent'][0] );
			if ( $tags->next_tag() ) {
				foreach ( $add as $class ) {
					$tags->add_class( $class );
				}
				$block['innerContent'][0] = $tags->get_updated_html();
				$block['innerHTML']       = implode( '', array_filter( $block['innerContent'], 'is_string' ) );
			}
			return 'tagged';
		}
		if ( $block['innerBlocks'] ) {
			$result = kp_migrate_13_tag( $block['innerBlocks'], $name, $pattern, $classes );
			if ( 'missing' !== $result ) {
				return $result;
			}
		}
	}
	return 'missing';
}

/**
 * Contact: the form beside the "Prefer to talk?" panel, on a light background.
 *
 * @param bool $dry_run Report only.
 */
function kp_migrate_13_contact( $dry_run ) {
	$page = get_page_by_path( 'contact', OBJECT, 'page' );
	if ( ! $page ) {
		WP_CLI::warning( 'No page /contact/: skipped.' );
		return;
	}
	if ( has_shortcode( $page->post_content, 'kp_contact_aside' ) ) {
		WP_CLI::log( '/contact/: the panel is already in place.' );
		return;
	}

	$blocks = parse_blocks( $page->post_content );
	$index  = null;
	foreach ( $blocks as $i => $block ) {
		if ( 'core/group' === $block['blockName'] && false !== strpos( serialize_blocks( array( $block ) ), '[kp_project_form' ) ) {
			$index = $i;
			break;
		}
	}
	if ( null === $index ) {
		WP_CLI::warning( '/contact/: no Group holding [kp_project_form]: skipped.' );
		return;
	}

	$extra = array();
	if ( ! kp_migrate_13_is_plain_form_band( $blocks[ $index ], $extra ) ) {
		WP_CLI::warning( '/contact/: the Group around the form also holds ' . implode( ', ', array_unique( $extra ) ) . '. Left alone so nothing is lost: put [kp_contact_aside] in a column beside the form by hand (see DEPLOY.md).' );
		return;
	}

	preg_match( '/\[kp_project_form[^\]]*\]/', serialize_blocks( array( $blocks[ $index ] ) ), $form );

	$markup = '<!-- wp:group {"align":"full","className":"kp-contact","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull kp-contact"><!-- wp:spacer {"height":"48px"} -->
<div style="height:48px" aria-hidden="true" class="wp-block-spacer"></div>
<!-- /wp:spacer -->

<!-- wp:columns -->
<div class="wp-block-columns"><!-- wp:column {"width":"62%"} -->
<div class="wp-block-column" style="flex-basis:62%"><!-- wp:shortcode -->
' . $form[0] . '
<!-- /wp:shortcode --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"38%"} -->
<div class="wp-block-column" style="flex-basis:38%"><!-- wp:shortcode -->
[kp_contact_aside]
<!-- /wp:shortcode --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:spacer {"height":"48px"} -->
<div style="height:48px" aria-hidden="true" class="wp-block-spacer"></div>
<!-- /wp:spacer --></div>
<!-- /wp:group -->';

	$new = parse_blocks( $markup );
	$new = array_values( array_filter( $new, function ( $b ) { return null !== $b['blockName']; } ) );

	// The thin white spacer between the hero and the old blue band goes too.
	$start = $index;
	if ( $index > 0 ) {
		$prev = $index - 1;
		while ( $prev >= 0 && null === $blocks[ $prev ]['blockName'] ) {
			--$prev;
		}
		if ( $prev >= 0 && 'core/spacer' === $blocks[ $prev ]['blockName'] ) {
			$start = $prev;
		}
	}

	WP_CLI::log( '/contact/: form beside the "Prefer to talk?" panel, on a light background' . ( $start < $index ? ' (and the spacer above it removed)' : '' ) . '.' );
	if ( $dry_run ) {
		return;
	}

	// Keep the old content, in case the rewrite needs undoing by hand.
	update_option( 'kp_migrate_13_contact_backup', $page->post_content, false );

	array_splice( $blocks, $start, $index - $start + 1, $new );
	kses_remove_filters(); // The CLI has no user; keep the block markup as-is.
	wp_update_post(
		array(
			'ID'           => $page->ID,
			'post_content' => wp_slash( serialize_blocks( $blocks ) ),
		)
	);
	kses_init_filters();
}

/**
 * Is this Group only the old layout around the form (spacers, columns, the
 * form shortcode, empty columns)? Anything else in it, such as a heading,
 * text or an HTML block, means it was edited: the migration leaves it alone
 * rather than delete what someone added.
 *
 * @param array $block Parsed block.
 * @param array $found Block names that don't belong (filled in).
 * @return bool
 */
function kp_migrate_13_is_plain_form_band( $block, &$found ) {
	$allowed = array( 'core/group', 'core/spacer', 'core/columns', 'core/column', 'core/shortcode' );
	if ( null === $block['blockName'] ) {
		return '' === trim( (string) $block['innerHTML'] );
	}
	if ( ! in_array( $block['blockName'], $allowed, true ) ) {
		$found[] = $block['blockName'];
	} elseif ( 'core/shortcode' === $block['blockName'] && ! preg_match( '/^\s*\[kp_project_form[^\]]*\]\s*$/', (string) $block['innerHTML'] ) ) {
		$found[] = 'core/shortcode (' . trim( (string) $block['innerHTML'] ) . ')';
	}
	foreach ( $block['innerBlocks'] as $inner ) {
		kp_migrate_13_is_plain_form_band( $inner, $found );
	}
	return ! $found;
}
