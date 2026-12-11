<?php
/**
 * Spec 07 migration: guided project form.
 *
 * 1. Contact page: replace the HubSpot form embed (an HTML block that loads
 *    js.hsforms.net) with a Shortcode block holding [kp_project_form]. The
 *    columns and blue section around it stay.
 * 2. "Discuss Your Project" links: if Site Options > Header or > Mobile
 *    action bar has a saved link to the Contact page without an anchor, add
 *    #start so it lands on the form. (Unsaved links use the code default,
 *    which already does.)
 * 3. Answer options: save the default options (with their codes) as rows in
 *    Site Options > Project form > Answer options, so editors see and edit
 *    real rows. Only for lists that were never saved.
 *
 * Idempotent: each step checks the current state first.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const KP_07_EMBED_NEEDLE = 'hsforms.net';

/**
 * @param bool $dry_run Report only.
 */
function kp_migrate_07( $dry_run = false ) {
	$changed = kp_migrate_07_contact_page( $dry_run );
	$changed = kp_migrate_07_cta_links( $dry_run ) || $changed;
	$changed = kp_migrate_07_answer_options( $dry_run ) || $changed;

	if ( $changed && ! $dry_run && function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
		WP_CLI::log( 'Flushed W3 Total Cache.' );
	}
}

/**
 * Swap the HubSpot embed on the Contact page for the project form.
 *
 * @param bool $dry_run Report only.
 * @return bool Whether something changed (or would change).
 */
function kp_migrate_07_contact_page( $dry_run ) {
	$page = get_page_by_path( 'contact' );

	if ( ! $page ) {
		WP_CLI::warning( 'Contact page: no page with the slug "contact"; skipped. Add a Shortcode block with [kp_project_form] to the contact page by hand.' );
		return false;
	}

	$content = $page->post_content;

	if ( has_shortcode( $content, 'kp_project_form' ) ) {
		WP_CLI::log( "Contact page (#{$page->ID}): project form already in place." );
		return false;
	}

	$blocks = parse_blocks( $content );
	if ( serialize_blocks( $blocks ) !== $content ) {
		WP_CLI::warning( "Contact page (#{$page->ID}): block markup does not round-trip cleanly; not touching it. Replace the HubSpot form block with a Shortcode block holding [kp_project_form] by hand." );
		return false;
	}

	$replaced = 0;
	$blocks   = kp_migrate_07_replace_embed( $blocks, $replaced );

	if ( 1 !== $replaced ) {
		WP_CLI::warning( "Contact page (#{$page->ID}): found {$replaced} HubSpot form blocks (expected 1); not touching it. Replace it by hand." );
		return false;
	}

	WP_CLI::log( "Contact page (#{$page->ID}): replacing the HubSpot form embed with [kp_project_form]." );

	if ( $dry_run ) {
		return true;
	}

	kses_remove_filters(); // The CLI has no user; keep the markup as-is.
	$result = wp_update_post(
		array(
			'ID'           => $page->ID,
			'post_content' => wp_slash( serialize_blocks( $blocks ) ),
		),
		true
	);
	kses_init();

	if ( is_wp_error( $result ) ) {
		WP_CLI::warning( 'Contact page: ' . $result->get_error_message() );
		return false;
	}

	WP_CLI::log( "Contact page (#{$page->ID}): saved (a revision of the previous version was kept)." );
	return true;
}

/**
 * Recursively replace core/html blocks that load the HubSpot form.
 *
 * @param array $blocks   Parsed blocks.
 * @param int   $replaced Count, by reference.
 * @return array
 */
function kp_migrate_07_replace_embed( $blocks, &$replaced ) {
	foreach ( $blocks as $i => $block ) {
		if ( 'core/html' === $block['blockName'] && false !== strpos( $block['innerHTML'], KP_07_EMBED_NEEDLE ) ) {
			$shortcode    = "\n[kp_project_form]\n";
			$blocks[ $i ] = array(
				'blockName'    => 'core/shortcode',
				'attrs'        => array(),
				'innerBlocks'  => array(),
				'innerHTML'    => $shortcode,
				'innerContent' => array( $shortcode ),
			);
			++$replaced;
			continue;
		}

		if ( ! empty( $block['innerBlocks'] ) ) {
			$blocks[ $i ]['innerBlocks'] = kp_migrate_07_replace_embed( $block['innerBlocks'], $replaced );
		}
	}

	return $blocks;
}

/**
 * Add #start to saved CTA links that point at the Contact page.
 *
 * @param bool $dry_run Report only.
 * @return bool Whether something changed (or would change).
 */
function kp_migrate_07_cta_links( $dry_run ) {
	$page    = get_page_by_path( 'contact' );
	$changed = false;

	$options = array(
		'options_kp_header_cta_url' => 'Site Options > Header button link',
		'options_kp_mbar_cta_url'   => 'Site Options > Mobile action bar Discuss link',
	);

	foreach ( $options as $option => $label ) {
		$url = trim( (string) get_option( $option, '' ) );

		if ( '' === $url ) {
			WP_CLI::log( "{$label}: not set; uses the default (/contact/#start)." );
			continue;
		}

		if ( false !== strpos( $url, '#' ) ) {
			WP_CLI::log( "{$label}: {$url} already has an anchor; left as it is." );
			continue;
		}

		if ( ! $page || (int) url_to_postid( $url ) !== (int) $page->ID ) {
			WP_CLI::log( "{$label}: {$url} isn't the Contact page; left as it is." );
			continue;
		}

		WP_CLI::log( "{$label}: {$url} -> {$url}#start" );
		$changed = true;

		if ( ! $dry_run ) {
			update_option( $option, $url . '#start' );
		}
	}

	return $changed;
}

/**
 * Save the default answer options as rows, for lists never saved.
 *
 * @param bool $dry_run Report only.
 * @return bool Whether something changed (or would change).
 */
function kp_migrate_07_answer_options( $dry_run ) {
	if ( ! function_exists( 'update_field' ) ) {
		WP_CLI::warning( 'Answer options: ACF is not active; skipped (the form uses the defaults in code).' );
		return false;
	}

	$changed = false;

	foreach ( kp_project_form_default_choices() as $question => $options ) {
		if ( false !== get_option( 'options_kp_pf_' . $question . '_options', false ) ) {
			WP_CLI::log( "Answer options ({$question}): already saved; left as they are." );
			continue;
		}

		WP_CLI::log( "Answer options ({$question}): saving the " . count( $options ) . ' default options.' );
		$changed = true;

		if ( $dry_run ) {
			continue;
		}

		$rows = array();
		foreach ( $options as $code => $label ) {
			$rows[] = array(
				'label' => $label,
				'code'  => $code,
			);
		}

		if ( ! update_field( 'field_kp_pf_' . $question . '_options', $rows, 'option' ) ) {
			WP_CLI::warning( "Answer options ({$question}): could not save (is the Project form field group loaded from acf-json/?)." );
		}
	}

	return $changed;
}
