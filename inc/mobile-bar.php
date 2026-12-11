<?php
/**
 * Mobile action bar (spec 06): Call + Discuss Your Project, pinned to the
 * bottom of the screen below 768px. Settings in Site Options > Mobile action
 * bar, with defaults here.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default values for the mobile bar settings.
 *
 * @return array<string, string>
 */
function kp_mobile_bar_defaults() {
	return array(
		'phone'      => '1-855-574-7687',
		'call_label' => 'Call',
		'cta_label'  => 'Discuss Your Project',
		// Until spec 07 (guided form) exists, this is the header button's link,
		// which itself defaults to the Contact page.
		'cta_url'    => kp_header_setting( 'cta_url' ),
	);
}

/**
 * Get a mobile bar setting from ACF (Site Options), falling back to its default.
 *
 * @param string $key One of the keys in kp_mobile_bar_defaults().
 * @return string Unescaped value; escape on output.
 */
function kp_mobile_bar_setting( $key ) {
	static $cache = array();

	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}

	$value = function_exists( 'get_field' ) ? get_field( 'kp_mbar_' . $key, 'option' ) : '';
	$value = is_string( $value ) ? trim( $value ) : '';

	if ( '' === $value ) {
		$defaults = kp_mobile_bar_defaults();
		$value    = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
	}

	$cache[ $key ] = $value;

	return $value;
}

/**
 * Is the bar switched on? On until someone saves the switch as off.
 *
 * Reads the raw option so "never saved" (false) and "saved as off" ('0')
 * are told apart.
 *
 * @return bool
 */
function kp_mobile_bar_enabled() {
	$raw = get_option( 'options_kp_mbar_enabled', false );

	return false === $raw || '' === $raw || (bool) $raw;
}

/**
 * Turn a phone number as people write it into a tel: URI.
 *
 * Letters map to the phone keypad (1-855-KPGROUP works), everything but
 * digits and a leading + is dropped, and 10- or 11-digit North American
 * numbers get +1.
 *
 * @param string $number Phone number as displayed.
 * @return string tel: URI, or '' if there are no digits.
 */
function kp_tel_uri( $number ) {
	$number = strtoupper( trim( (string) $number ) );
	$plus   = 0 === strpos( $number, '+' );
	$number = strtr( $number, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', '22233344455566677778889999' );
	$digits = preg_replace( '/\D+/', '', $number );

	if ( '' === $digits ) {
		return '';
	}

	if ( ! $plus ) {
		if ( 10 === strlen( $digits ) ) {
			$digits = '1' . $digits;
		}
		if ( 11 === strlen( $digits ) && '1' === $digits[0] ) {
			$plus = true;
		}
	}

	return 'tel:' . ( $plus ? '+' : '' ) . $digits;
}

/**
 * Should the bar be on this page?
 *
 * Not on the Contact page, not on the page the Discuss button points to
 * (the guided form page, once spec 07 exists) and not when switched off.
 * Filter `kp_mobile_bar_show` to change that.
 *
 * @return bool
 */
function kp_mobile_bar_should_show() {
	static $show = null;

	if ( null !== $show ) {
		return $show;
	}

	$show = kp_mobile_bar_enabled() && '' !== kp_tel_uri( kp_mobile_bar_setting( 'phone' ) );

	if ( $show && is_singular() ) {
		$hide_on = array();

		$contact = get_page_by_path( 'contact' );
		if ( $contact ) {
			$hide_on[] = (int) $contact->ID;
		}

		$cta_page = url_to_postid( kp_mobile_bar_setting( 'cta_url' ) );
		if ( $cta_page ) {
			$hide_on[] = (int) $cta_page;
		}

		if ( in_array( (int) get_queried_object_id(), $hide_on, true ) ) {
			$show = false;
		}
	}

	$show = (bool) apply_filters( 'kp_mobile_bar_show', $show );

	return $show;
}

/**
 * Reserve room at the bottom of the page for the bar (see kp-mobile-bar.css).
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function kp_mobile_bar_body_class( $classes ) {
	if ( kp_mobile_bar_should_show() ) {
		$classes[] = 'kp-has-mbar';
	}
	return $classes;
}
add_filter( 'body_class', 'kp_mobile_bar_body_class' );

/**
 * Styles and script, only on pages that show the bar.
 */
function kp_mobile_bar_enqueue() {
	if ( ! kp_mobile_bar_should_show() ) {
		return;
	}

	$uri = get_stylesheet_directory_uri();

	wp_enqueue_style( 'kp-mobile-bar', $uri . '/assets/css/kp-mobile-bar.css', array( 'kp-header' ), kp_asset_version( 'assets/css/kp-mobile-bar.css' ) );
	wp_enqueue_script(
		'kp-mobile-bar',
		$uri . '/assets/js/kp-mobile-bar.js',
		array(),
		kp_asset_version( 'assets/js/kp-mobile-bar.js' ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'kp_mobile_bar_enqueue' );

/**
 * Phone icon for the Call button (decorative; static markup).
 *
 * @return string
 */
function kp_mobile_bar_phone_icon() {
	return '<svg class="kp-mbar__icon" aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></svg>';
}

/**
 * Print the bar, at the end of the page (after the footer in tab order).
 * Runs before the footer scripts are printed.
 */
function kp_mobile_bar_render() {
	if ( ! kp_mobile_bar_should_show() ) {
		return;
	}

	$phone = kp_mobile_bar_setting( 'phone' );
	?>
	<nav id="kp-mbar" class="kp-mbar" aria-label="<?php esc_attr_e( 'Call or contact us', 'keypress' ); ?>">
		<a class="kp-mbar__btn kp-mbar__call" href="<?php echo esc_url( kp_tel_uri( $phone ), array( 'tel' ) ); ?>" data-kp-location="mobile_bar">
			<?php echo kp_mobile_bar_phone_icon(); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG ?>
			<span class="kp-mbar__label"><?php echo esc_html( kp_mobile_bar_setting( 'call_label' ) ); ?><span class="sr-only"> <?php echo esc_html( $phone ); ?></span></span>
		</a>
		<a class="kp-mbar__btn kp-mbar__cta" href="<?php echo esc_url( kp_mobile_bar_setting( 'cta_url' ) ); ?>" data-kp-event="kp_cta_click" data-kp-location="mobile_bar">
			<span class="kp-mbar__label"><?php echo esc_html( kp_mobile_bar_setting( 'cta_label' ) ); ?></span>
		</a>
	</nav>
	<?php
}
add_action( 'wp_footer', 'kp_mobile_bar_render', 5 );

