<?php
/**
 * UI refresh A: the closing call-to-action band above the footer, and the
 * footer's legal menu.
 *
 * The band's text and buttons are in Site Options > "Closing call to
 * action" (acf-json/group_kp_cta_band.json), with defaults here. It shows on
 * every page except Contact, the thank-you page, the quiz page, ad landing
 * pages, pages that hold the project form or the quiz, and any page with
 * "Hide the closing call to action" switched on (group_kp_page_cta.json).
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Footer legal menu (Privacy, Terms): its own location so it can sit in the
 * bottom row. Migration 11 creates and assigns it.
 */
function kp_register_legal_menu() {
	register_nav_menus( array( 'legal' => __( 'Footer legal links', 'keypress' ) ) );
}
add_action( 'init', 'kp_register_legal_menu' );

/**
 * The legal links, or the privacy policy alone until the menu exists.
 */
function kp_footer_legal_links() {
	if ( has_nav_menu( 'legal' ) ) {
		wp_nav_menu(
			array(
				'theme_location'       => 'legal',
				'menu_class'           => 'kp-footer__legal-list',
				'container'            => 'nav',
				'container_aria_label' => __( 'Legal', 'keypress' ),
				'depth'                => 1,
				'fallback_cb'          => false,
			)
		);
		return;
	}
	$privacy = get_privacy_policy_url();
	if ( $privacy ) {
		printf(
			'<nav aria-label="%s"><ul class="kp-footer__legal-list"><li><a href="%s">%s</a></li></ul></nav>',
			esc_attr__( 'Legal', 'keypress' ),
			esc_url( $privacy ),
			esc_html__( 'Privacy Policy', 'keypress' )
		);
	}
}

/**
 * Default band text and buttons.
 *
 * @return array<string, string>
 */
function kp_cta_band_defaults() {
	return array(
		'heading'         => 'Ready to talk about your project?',
		'text'            => 'Tell us what your business runs on and where it gets in the way. We’ll give you a straight answer on what we’d do.',
		'primary_label'   => function_exists( 'kp_header_setting' ) ? kp_header_setting( 'cta_label' ) : 'Discuss Your Project',
		'primary_url'     => function_exists( 'kp_header_setting' ) ? kp_header_setting( 'cta_url' ) : home_url( '/contact/#start' ),
		'secondary_label' => 'Call 1-855-KPGROUP',
		'secondary_url'   => 'tel:+18555747687',
	);
}

/**
 * Band settings from Site Options, each falling back to its default.
 *
 * @return array<string, string> Unescaped.
 */
function kp_cta_band_settings() {
	$d   = kp_cta_band_defaults();
	$get = function ( $name ) {
		return function_exists( 'get_field' ) ? get_field( 'kp_cta_band_' . $name, 'option' ) : null;
	};
	$out = $d;

	foreach ( array( 'heading', 'text' ) as $key ) {
		$value = $get( $key );
		if ( is_string( $value ) && '' !== trim( $value ) ) {
			$out[ $key ] = trim( $value );
		}
	}
	foreach ( array( 'primary', 'secondary' ) as $key ) {
		$value = $get( $key );
		if ( is_array( $value ) && ! empty( $value['url'] ) ) {
			$out[ $key . '_url' ] = $value['url'];
			if ( '' !== trim( (string) ( $value['title'] ?? '' ) ) ) {
				$out[ $key . '_label' ] = $value['title'];
			}
		}
	}

	return $out;
}

/**
 * Should the band show on this page?
 *
 * @return bool
 */
function kp_cta_band_should_show() {
	$show = true;

	if ( function_exists( 'get_field' ) && get_field( 'kp_cta_band_off', 'option' ) ) {
		$show = false;
	} elseif ( is_singular() ) {
		$post = get_post( get_queried_object_id() );
		if ( $post ) {
			$hidden_slugs = array( 'contact', 'contact-thank-you', 'modernization-quiz' );
			if ( ( 'page' === $post->post_type && in_array( $post->post_name, $hidden_slugs, true ) )
				|| has_shortcode( $post->post_content, 'kp_project_form' )
				|| has_shortcode( $post->post_content, 'kp_modernization_quiz' )
				|| ( function_exists( 'kp_quiz_is_landing_page' ) && kp_quiz_is_landing_page( $post->ID ) )
				|| ( function_exists( 'get_field' ) && get_field( 'kp_hide_cta_band', $post->ID ) ) ) {
				$show = false;
			}
		}
	}

	return (bool) apply_filters( 'kp_cta_band_show', $show );
}

/**
 * Does the band hold the project form (rather than a button to it)? On
 * until someone saves the switch as off (raw option: never saved is false).
 *
 * @return bool
 */
function kp_cta_band_has_form() {
	$raw = get_option( 'options_kp_cta_band_form', false );
	$on  = false === $raw || '' === $raw || (bool) $raw;
	return (bool) apply_filters( 'kp_cta_band_has_form', $on && shortcode_exists( 'kp_project_form' ) );
}

/**
 * Print the band (footer.php calls this before the footer).
 */
function kp_cta_band() {
	if ( ! kp_cta_band_should_show() ) {
		return;
	}
	$s    = kp_cta_band_settings();
	$form = kp_cta_band_has_form();
	?>
	<section class="kp-cta-band<?php echo $form ? ' kp-cta-band--form' : ''; ?>" aria-labelledby="kp-cta-band-title">
		<div class="kp-cta-band__inner">
			<div class="kp-cta-band__text">
				<h2 class="kp-cta-band__title" id="kp-cta-band-title"><?php echo esc_html( $s['heading'] ); ?></h2>
				<?php if ( '' !== $s['text'] ) : ?>
					<p><?php echo esc_html( $s['text'] ); ?></p>
				<?php endif; ?>
				<?php if ( $form ) : ?>
					<div class="kp-cta-band__ctas">
						<?php kp_cta_band_secondary( $s ); ?>
					</div>
				<?php endif; ?>
			</div>
			<?php if ( $form ) : ?>
				<div class="kp-cta-band__form">
					<?php echo do_shortcode( '[kp_project_form]' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the template. ?>
				</div>
			<?php else : ?>
			<div class="kp-cta-band__ctas">
				<a class="kp-btn kp-btn--primary" href="<?php echo esc_url( $s['primary_url'] ); ?>" data-kp-event="kp_cta_band_click" data-kp-location="cta-band"><?php echo kp_with_arrow( $s['primary_label'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in kp_with_arrow(). ?></a>
				<?php kp_cta_band_secondary( $s ); ?>
			</div>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

/**
 * The band's second button (by default, the phone number).
 *
 * @param array $s Band settings.
 */
function kp_cta_band_secondary( $s ) {
	if ( '' === $s['secondary_url'] ) {
		return;
	}
	// tel: links get kp_call_click from kp-track.js with this location.
	$tel = 0 === stripos( $s['secondary_url'], 'tel:' );
	?>
	<a class="kp-btn kp-btn--outline" href="<?php echo esc_url( $s['secondary_url'], array( 'http', 'https', 'tel', 'mailto' ) ); ?>"<?php echo $tel ? '' : ' data-kp-event="kp_cta_band_click"'; ?> data-kp-location="cta-band"><?php echo esc_html( $s['secondary_label'] ); ?></a>
	<?php
}
