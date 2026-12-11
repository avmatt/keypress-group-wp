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
		'cta_url'      => $contact ? get_permalink( $contact ) : home_url( '/contact/' ),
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
