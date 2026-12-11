<?php
/**
 * Header settings (spec 04): editable in Site Options > Header, with defaults.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default values for the header settings.
 *
 * @return array<string, string>
 */
function kp_header_defaults() {
	$contact = get_page_by_path( 'contact' );

	return array(
		'cta_label'    => 'Discuss Your Project',
		// The guided project form on the Contact page (spec 07).
		'cta_url'      => ( $contact ? get_permalink( $contact ) : home_url( '/contact/' ) ) . '#start',
		'remote_label' => 'Remote support',
		'remote_url'   => 'https://keypress.screenconnect.com/',
	);
}

/**
 * Get a header setting from ACF (Site Options), falling back to its default.
 *
 * @param string $key One of the keys in kp_header_defaults().
 * @return string Unescaped value; escape on output.
 */
function kp_header_setting( $key ) {
	static $cache = array();

	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}

	$defaults = kp_header_defaults();
	$value    = function_exists( 'get_field' ) ? get_field( 'kp_header_' . $key, 'option' ) : '';
	$value    = is_string( $value ) ? trim( $value ) : '';

	$cache[ $key ] = '' !== $value ? $value : ( isset( $defaults[ $key ] ) ? $defaults[ $key ] : '' );

	return $cache[ $key ];
}

/**
 * Headset icon for the Remote support button (decorative; static markup).
 *
 * @return string
 */
function kp_header_remote_icon() {
	return '<svg class="kp-header__remote-icon" aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="2.5" y="13" width="4" height="6" rx="1.5"/><rect x="17.5" y="13" width="4" height="6" rx="1.5"/><path d="M19.5 19v.5a2.5 2.5 0 0 1-2.5 2.5h-4"/></svg>';
}
