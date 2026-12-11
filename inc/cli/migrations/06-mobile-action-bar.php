<?php
/**
 * Spec 06 migration: make the footer phone number a tap-to-call link.
 *
 * Site Options > Footer center (ACF option `footer_center`) holds a table
 * with a "Phone" row. This wraps that row's cell in a tel: link, so the
 * number dials on phones and kp-track.js reports it as
 * { event: 'kp_call_click', location: 'footer' }.
 *
 * Idempotent: a cell that already holds a link is left alone. The previous
 * value is kept in the `kp_06_footer_center_backup` option.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @param bool $dry_run Report only.
 */
function kp_migrate_06( $dry_run = false ) {
	$option = 'options_footer_center';
	$html   = get_option( $option, null );

	if ( ! is_string( $html ) || '' === trim( $html ) ) {
		WP_CLI::warning( 'Footer center: Site Options field is empty; nothing to link. Add the phone number by hand (see DEPLOY.md).' );
		return;
	}

	// The cell that follows the "Phone" heading cell.
	$pattern = '#(<th\b[^>]*>\s*Phone\s*</th>\s*<td\b[^>]*>)(.*?)(</td>)#is';
	if ( ! preg_match( $pattern, $html, $m ) ) {
		WP_CLI::warning( 'Footer center: no "Phone" row found; not touching it. Link the number by hand (see DEPLOY.md).' );
		return;
	}

	$cell = $m[2];
	if ( false !== stripos( $cell, '<a ' ) ) {
		WP_CLI::log( 'Footer center: the phone number is already a link.' );
		return;
	}

	$tel = kp_migrate_06_tel_from( $cell );
	if ( '' === $tel ) {
		WP_CLI::warning( 'Footer center: no phone number found in the Phone row; not touching it.' );
		return;
	}

	$link     = '<a class="kp-footer-tel" href="' . esc_url( $tel, array( 'tel' ) ) . '">' . trim( $cell ) . '</a>';
	$new_html = str_replace( $m[0], $m[1] . $link . $m[3], $html );

	WP_CLI::log( "Footer center: linking the Phone row to {$tel}." );

	if ( $dry_run ) {
		return;
	}

	if ( false === get_option( 'kp_06_footer_center_backup', false ) ) {
		add_option( 'kp_06_footer_center_backup', $html, '', false );
	}
	update_option( $option, $new_html );
	WP_CLI::log( 'Footer center: saved (previous value kept in the kp_06_footer_center_backup option).' );

	if ( function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
		WP_CLI::log( 'Flushed W3 Total Cache.' );
	}
}

/**
 * The tel: URI for the first all-digit phone number in some HTML, falling
 * back to the mobile bar's phone setting (same company number).
 *
 * @param string $html Cell markup.
 * @return string
 */
function kp_migrate_06_tel_from( $html ) {
	$text = wp_strip_all_tags( $html );

	if ( preg_match_all( '/\+?\d[\d().\-\s]{8,}\d/', $text, $matches ) ) {
		foreach ( $matches[0] as $candidate ) {
			if ( strlen( preg_replace( '/\D+/', '', $candidate ) ) >= 10 ) {
				return kp_tel_uri( $candidate );
			}
		}
	}

	return kp_tel_uri( kp_mobile_bar_setting( 'phone' ) );
}
