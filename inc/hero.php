<?php
/**
 * Hero block (UI refresh A): acf/kp-hero.
 *
 * A light hero: headline with a highlighted ending, subhead, two buttons,
 * a photo fading in on the right, and an optional card: the quiz (home
 * page), the project starter (service pages: the project form's first
 * question, each answer opening the Contact form with it chosen) or none.
 * An optional case study adds a one-line result under the buttons.
 *
 * Fields: acf-json/group_kp_hero.json. Every field has a default here.
 * Migration 11 puts the block on the home page, the service pages, Case
 * Studies, Articles and About in place of their first Cover block.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const KP_HERO_BLOCK = 'acf/kp-hero';

/**
 * Register the block.
 */
function kp_hero_register_block() {
	if ( ! function_exists( 'acf_register_block_type' ) ) {
		return;
	}
	acf_register_block_type(
		array(
			'name'            => 'kp-hero',
			'title'           => __( 'Hero', 'keypress' ),
			'description'     => __( 'Page hero: headline, subhead, buttons, photo and an optional quiz or project starter card.', 'keypress' ),
			'render_template' => 'template-parts/hero.php',
			'category'        => 'design',
			'icon'            => 'cover-image',
			'keywords'        => array( 'hero', 'banner', 'header' ),
			'mode'            => 'preview',
			'align'           => 'full',
			'supports'        => array(
				'align'  => array( 'full' ),
				'anchor' => true,
				'mode'   => true,
				'jsx'    => false,
			),
			'enqueue_assets'  => 'kp_hero_enqueue',
		)
	);
}
add_action( 'acf/init', 'kp_hero_register_block' );

/**
 * Styles for the block (front end and editor).
 */
function kp_hero_enqueue() {
	wp_enqueue_style( 'kp-hero', get_stylesheet_directory_uri() . '/assets/css/kp-hero.css', array(), kp_asset_version( 'assets/css/kp-hero.css' ) );
}

/**
 * On pages with the block, load its styles (and the quiz's, for a quiz
 * card) in <head>: enqueued while the content renders they would print in
 * the footer, and the hero would show unstyled first.
 */
function kp_hero_enqueue_early() {
	if ( ! is_singular() ) {
		return;
	}
	$post = get_post();
	if ( ! $post || ! has_block( KP_HERO_BLOCK, $post ) ) {
		return;
	}
	kp_hero_enqueue();
	if ( false !== strpos( $post->post_content, '"kp_hero_card":"quiz"' ) && function_exists( 'kp_quiz_enqueue' ) ) {
		kp_quiz_enqueue();
	}
}
add_action( 'wp_enqueue_scripts', 'kp_hero_enqueue_early', 21 ); // After kp_quiz_register_assets (20).

/**
 * Default values.
 *
 * @return array<string, mixed>
 */
function kp_hero_defaults() {
	$case_studies = get_page_by_path( 'case-studies' );

	return array(
		'title'           => get_the_title(),
		'highlight'       => '',
		'sub'             => '',
		'primary'         => array(
			'title' => 'Discuss Your Project',
			'url'   => function_exists( 'kp_header_setting' ) ? kp_header_setting( 'cta_url' ) : home_url( '/contact/#start' ),
		),
		'secondary'       => array(
			'title' => 'View Our Work',
			'url'   => $case_studies ? get_permalink( $case_studies ) : home_url( '/case-studies/' ),
		),
		'card'            => 'none',
		'system'          => '',
		'starter_eyebrow' => 'Start here',
		'starter_heading' => 'What can we help with?',
	);
}

/**
 * Everything the template needs, from the block's fields with defaults.
 *
 * @return array<string, mixed> Unescaped values.
 */
function kp_hero_view() {
	$d   = kp_hero_defaults();
	$get = function ( $name ) {
		$value = function_exists( 'get_field' ) ? get_field( 'kp_hero_' . $name ) : null;
		return is_string( $value ) ? trim( $value ) : $value;
	};
	$text = function ( $name ) use ( $get, $d ) {
		$value = $get( $name );
		return is_string( $value ) && '' !== $value ? $value : ( $d[ $name ] ?? '' );
	};
	$link = function ( $name ) use ( $get, $d ) {
		$value = $get( $name );
		// An empty field uses the default.
		if ( is_array( $value ) && ! empty( $value['url'] ) ) {
			return array(
				'title'  => '' !== trim( (string) ( $value['title'] ?? '' ) ) ? $value['title'] : $d[ $name ]['title'],
				'url'    => $value['url'],
				'target' => $value['target'] ?? '',
			);
		}
		return $d[ $name ] + array( 'target' => '' );
	};

	$card = $get( 'card' );
	$card = in_array( $card, array( 'none', 'quiz', 'starter' ), true ) ? $card : $d['card'];

	$image = (int) $get( 'image' );

	// A result line only for a published, public case study with a number.
	$result = null;
	$cs     = get_post( (int) $get( 'case_study' ) );
	if ( $cs && function_exists( 'kp_case_study_data' ) && ( ! function_exists( 'kp_shelf_is_public' ) || kp_shelf_is_public( $cs ) ) ) {
		$data = kp_case_study_data( $cs );
		if ( $data && '' !== $data['number'] ) {
			$result = $data;
		}
	}

	return array(
		'title'           => $text( 'title' ),
		'highlight'       => $text( 'highlight' ),
		'sub'             => $text( 'sub' ),
		'primary'         => $link( 'primary' ),
		'secondary'       => $get( 'hide_secondary' ) ? null : $link( 'secondary' ),
		'image'           => $image,
		'card'            => $card,
		'system'          => (string) $get( 'system' ),
		'starter_eyebrow' => $text( 'starter_eyebrow' ),
		'starter_heading' => $text( 'starter_heading' ),
		'result'          => $result,
	);
}

/**
 * The project starter's answers: the project form's first question, with
 * the Contact URL that opens the form with each one chosen.
 *
 * @param string $system Optional system code to pre-fill too.
 * @return array<int, array{code:string, label:string, url:string}>
 */
function kp_hero_starter_links( $system = '' ) {
	$choices = function_exists( 'kp_project_form_choices' ) ? kp_project_form_choices() : array();
	$need    = isset( $choices['need'] ) && is_array( $choices['need'] ) ? $choices['need'] : array();
	$base    = function_exists( 'kp_header_setting' ) ? kp_header_setting( 'cta_url' ) : home_url( '/contact/#start' );
	$base    = strtok( $base, '#' );
	$links   = array();

	foreach ( $need as $code => $label ) {
		if ( 'unsure' === $code ) {
			continue; // "Not sure yet" is the quiz link under the list.
		}
		$query = array( 'need' => $code );
		if ( '' !== $system && isset( $choices['system'][ $system ] ) ) {
			$query['system'] = $system;
		}
		$links[] = array(
			'code'  => (string) $code,
			'label' => $label,
			'url'   => add_query_arg( $query, $base ) . '#start',
		);
	}

	return $links;
}

/**
 * Is a parsed block a page hero (a Cover or this block)?
 *
 * @param array $block Parsed block.
 * @return bool
 */
function kp_is_hero_block( $block ) {
	$name = isset( $block['blockName'] ) ? $block['blockName'] : '';
	return 'core/cover' === $name || KP_HERO_BLOCK === $name;
}

/**
 * Does this post's hero hold the quiz? Then the quiz slide-in (spec 10)
 * stays off: one quiz per page.
 *
 * @param bool $show Whether the slide-in shows.
 * @return bool
 */
function kp_hero_no_double_quiz( $show ) {
	if ( ! $show ) {
		return $show;
	}
	$post = get_post( get_queried_object_id() );
	if ( $post && has_block( KP_HERO_BLOCK, $post ) && false !== strpos( $post->post_content, '"kp_hero_card":"quiz"' ) ) {
		return false;
	}
	return $show;
}
add_filter( 'kp_quiz_slidein_show', 'kp_hero_no_double_quiz' );

/**
 * Preload the hero photo of the current page, so the largest image on the
 * first screen (LCP) starts downloading at once.
 */
function kp_hero_preload_image() {
	if ( ! is_singular() ) {
		return;
	}
	$post = get_post();
	if ( ! $post || ! has_block( KP_HERO_BLOCK, $post ) ) {
		return;
	}
	foreach ( parse_blocks( $post->post_content ) as $block ) {
		if ( KP_HERO_BLOCK !== $block['blockName'] ) {
			continue;
		}
		$id = isset( $block['attrs']['data']['kp_hero_image'] ) ? (int) $block['attrs']['data']['kp_hero_image'] : 0;
		if ( ! $id ) {
			return;
		}
		$src    = wp_get_attachment_image_url( $id, 'large' );
		$srcset = wp_get_attachment_image_srcset( $id, 'large' );
		if ( $src ) {
			printf(
				'<link rel="preload" as="image" href="%s"%s%s fetchpriority="high">' . "\n",
				esc_url( $src ),
				$srcset ? ' imagesrcset="' . esc_attr( $srcset ) . '"' : '',
				$srcset ? ' imagesizes="(min-width: 992px) 62vw, 100vw"' : ''
			);
		}
		return;
	}
}
add_action( 'wp_head', 'kp_hero_preload_image', 2 );
