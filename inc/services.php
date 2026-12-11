<?php
/**
 * UI refresh C: service page components and the Contact page layout.
 *
 * - Numbered steps: a Group with the CSS class `kp-steps` shows its Getwid
 *   icon boxes as numbered steps (CSS only). `kp-steps--list` keeps them in
 *   one column, for steps with a lot of text.
 * - Capability cards: Columns with the class `kp-capabilities` show their
 *   icon boxes as compact, left-aligned cards, two per row on phones.
 * - Service cards: Columns with the class `kp-service-cards` (the home
 *   page's five services) show linked icon boxes as cards.
 * - Long checklists: on pages, a top-level list of 6 or more short items is
 *   set in two columns from 768px (three for 12 or more very short items).
 * - Contact: [kp_contact_aside] prints the "Prefer to talk?" panel beside the
 *   project form. Its text is in Site Options > "Contact page"
 *   (acf-json/group_kp_contact_aside.json), with defaults here.
 *
 * Migration 13 adds the classes and the Contact layout to existing content;
 * editors can add the same classes under Advanced > Additional CSS class(es).
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Long checklists on pages: two (or three) columns on wider screens.
 *
 * Only lists at the top level of the content or of a Group, and never
 * anywhere inside a Column, Cover, Media & Text or a Getwid block (even
 * through a Group), so lists in narrow places, icon boxes, FAQs and
 * articles keep their single column. Containers inside a narrow block get
 * the `kpNarrow` attribute so the flag passes down the tree.
 *
 * @param array         $parsed Parsed block.
 * @param array         $source Source block.
 * @param WP_Block|null $parent Parent block, if any.
 * @return array
 */
function kp_services_mark_list_context( $parsed, $source, $parent = null ) {
	$narrow = false;
	if ( $parent instanceof WP_Block ) {
		$narrow = in_array( $parent->name, array( 'core/column', 'core/cover', 'core/media-text', 'core/list-item' ), true )
			|| 0 === strpos( (string) $parent->name, 'getwid/' )
			|| ! empty( $parent->parsed_block['attrs']['kpNarrow'] );
	}

	if ( in_array( $parsed['blockName'], array( 'core/list', 'ub/styled-list' ), true ) ) {
		$parsed['attrs']['kpTopLevel'] = ! $narrow && ( null === $parent || 'core/group' === $parent->name );
	} elseif ( $narrow && ! empty( $parsed['innerBlocks'] ) ) {
		$parsed['attrs']['kpNarrow'] = true;
	}
	return $parsed;
}
add_filter( 'render_block_data', 'kp_services_mark_list_context', 10, 3 );

/**
 * Add kp-list-cols (and --3) to qualifying lists.
 *
 * @param string $html  Rendered block.
 * @param array  $block Parsed block.
 * @return string
 */
function kp_services_list_columns( $html, $block ) {
	if ( ! in_array( $block['blockName'], array( 'core/list', 'ub/styled-list' ), true )
		|| empty( $block['attrs']['kpTopLevel'] )
		|| ! is_page()
		|| ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $html;
	}

	// Item texts: the list's own <li>s (nested lists are rare here; a list
	// that has any keeps one column).
	if ( preg_match( '~<(ul|ol)\b[^>]*>.*<(ul|ol)\b~is', $html ) ) {
		return $html;
	}
	// An Ultimate Blocks list whose editor already chose columns keeps them.
	if ( preg_match( '~column-count:\s*([0-9]+)~', $html, $m ) && (int) $m[1] > 1 ) {
		return $html;
	}
	$items = preg_split( '~<li\b[^>]*>~i', $html );
	array_shift( $items );
	$count = count( $items );
	if ( $count < 6 ) {
		return $html;
	}
	$lengths = array_map(
		function ( $item ) {
			return mb_strlen( trim( html_entity_decode( wp_strip_all_tags( $item ), ENT_QUOTES, 'UTF-8' ) ) );
		},
		$items
	);
	$average = array_sum( $lengths ) / $count;
	$longest = max( $lengths );
	if ( $average > 60 || $longest > 160 ) {
		return $html; // Sentences read better in one column.
	}

	$class = 'kp-list-cols';
	if ( $count >= 12 && $longest <= 32 ) {
		$class .= ' kp-list-cols--3';
	}

	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag() ) {
		if ( in_array( $tags->get_tag(), array( 'UL', 'OL' ), true ) ) {
			foreach ( explode( ' ', $class ) as $name ) {
				$tags->add_class( $name );
			}
			return $tags->get_updated_html();
		}
	}
	return $html;
}
add_filter( 'render_block', 'kp_services_list_columns', 10, 2 );

/**
 * Service cards (Columns.kp-service-cards): each card is one link, its
 * heading's. The icon's duplicate link leaves the tab order and the
 * accessibility tree; the heading link's ::after stretches over the card
 * (kp-services.css).
 *
 * @param string $html  Rendered block.
 * @param array  $block Parsed block.
 * @return string
 */
function kp_services_service_cards( $html, $block ) {
	if ( 'core/columns' !== $block['blockName']
		|| false === strpos( (string) ( $block['attrs']['className'] ?? '' ), 'kp-service-cards' )
		|| ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $html;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag( array( 'tag_name' => 'a', 'class_name' => 'wp-block-getwid-icon-box__icon-wrapper' ) ) ) {
		$tags->set_attribute( 'tabindex', '-1' );
		$tags->set_attribute( 'aria-hidden', 'true' );
	}
	return $tags->get_updated_html();
}
add_filter( 'render_block', 'kp_services_service_cards', 10, 2 );

/**
 * Default text for the Contact page panel.
 *
 * Response time and the review call are the ones the site already offers
 * (the project form's confirmation and the quiz results).
 *
 * @return array<string, mixed>
 */
function kp_contact_aside_defaults() {
	return array(
		'heading'     => 'Prefer to talk?',
		'text'        => 'Call us and you’ll speak with someone who knows custom business software.',
		'phone'       => function_exists( 'kp_mobile_bar_setting' ) ? kp_mobile_bar_setting( 'phone' ) : '1-855-574-7687',
		'phone_label' => '', // Empty: the number itself, or 1-855-KPGROUP for the default number.
		'next_title'  => 'What happens next',
		'next_steps'  => array(
			'We read your answers and reply within one business day.',
			'We set up a free 30-minute review with a U.S.-based engineer.',
			'You get our ideas and a rough estimate before you commit to anything.',
		),
	);
}

/**
 * Panel settings from Site Options, each falling back to its default.
 *
 * @return array<string, mixed> Unescaped.
 */
function kp_contact_aside_settings() {
	$out = kp_contact_aside_defaults();
	if ( ! function_exists( 'get_field' ) ) {
		return $out;
	}

	foreach ( array( 'heading', 'text', 'phone', 'phone_label', 'next_title' ) as $key ) {
		$value = get_field( 'kp_contact_' . $key, 'option' );
		if ( is_string( $value ) && '' !== trim( $value ) ) {
			$out[ $key ] = trim( $value );
		}
	}

	if ( '-' === $out['text'] ) {
		$out['text'] = ''; // A single dash hides the sentence.
	}

	$steps = get_field( 'kp_contact_next_steps', 'option' );
	if ( is_string( $steps ) && '' !== trim( $steps ) ) {
		$out['next_steps'] = array_values( array_filter( array_map( 'trim', preg_split( '/\R/', $steps ) ) ) );
	}

	if ( '' === $out['phone_label'] ) {
		$is_default        = function_exists( 'kp_tel_uri' ) && 'tel:+18555747687' === kp_tel_uri( $out['phone'] );
		$out['phone_label'] = $is_default ? '1-855-KPGROUP' : $out['phone'];
	}

	return $out;
}

/**
 * [kp_contact_aside]: phone and "what happens next", beside the form.
 *
 * @return string
 */
function kp_contact_aside_shortcode() {
	$s   = kp_contact_aside_settings();
	$tel = function_exists( 'kp_tel_uri' ) ? kp_tel_uri( $s['phone'] ) : '';
	$id  = wp_unique_id( 'kp-contact-aside-title-' );

	ob_start();
	?>
	<aside class="kp-contact-aside" aria-labelledby="<?php echo esc_attr( $id ); ?>">
		<h2 class="kp-contact-aside__title" id="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $s['heading'] ); ?></h2>
		<?php if ( '' !== $s['text'] ) : ?>
			<p class="kp-contact-aside__text"><?php echo esc_html( $s['text'] ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $tel ) : ?>
			<p class="kp-contact-aside__phone">
				<?php // tel: links get kp_call_click from kp-track.js with this location. ?>
				<a href="<?php echo esc_url( $tel, array( 'tel' ) ); ?>" data-kp-location="contact-aside">
					<span class="kp-contact-aside__phone-label"><?php echo esc_html( $s['phone_label'] ); ?></span>
					<?php if ( $s['phone_label'] !== $s['phone'] ) : ?>
						<span class="kp-contact-aside__phone-digits"><?php echo esc_html( $s['phone'] ); ?></span>
					<?php endif; ?>
				</a>
			</p>
		<?php endif; ?>
		<?php if ( $s['next_steps'] ) : ?>
			<h3 class="kp-contact-aside__subtitle"><?php echo esc_html( $s['next_title'] ); ?></h3>
			<ol class="kp-contact-aside__steps">
				<?php foreach ( $s['next_steps'] as $step ) : ?>
					<li><?php echo esc_html( $step ); ?></li>
				<?php endforeach; ?>
			</ol>
		<?php endif; ?>
	</aside>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'kp_contact_aside', 'kp_contact_aside_shortcode' );

/**
 * Styles, on pages only (service pages, home, Contact).
 */
function kp_services_enqueue() {
	if ( ! is_page() ) {
		return;
	}
	wp_enqueue_style( 'kp-services', get_stylesheet_directory_uri() . '/assets/css/kp-services.css', array(), kp_asset_version( 'assets/css/kp-services.css' ) );
}
add_action( 'wp_enqueue_scripts', 'kp_services_enqueue', 11 );
