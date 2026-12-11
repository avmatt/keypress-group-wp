<?php
/**
 * Results-first case study cards (spec 08).
 *
 * - Fields on case studies (ACF Local JSON, acf-json/group_kp_case_study.json):
 *   result number + label, card headline, industry, technologies, quote.
 * - Taxonomy `kp_technology` (Case Studies > Technologies), archive at
 *   /case-studies/technology/<slug>/ (taxonomy-kp_technology.php).
 * - One card, template-parts/case-study-card.php, used everywhere a case
 *   study is listed: the Getwid "Custom Post Type" lists of case studies
 *   (home, /case-studies/, service pages) are re-rendered with it here, and
 *   the Services shelf (inc/class-kp-mega-walker.php) includes it.
 * - A results strip under the hero of each case study
 *   (template-parts/case-study-results.php).
 *
 * Figures come from the client only: with no result number, a card shows
 * its technologies and headline without one.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Post type slug of case studies (registered in CPT UI). */
const KP_CASE_STUDY_TYPE = 'case-study';

/** Technology taxonomy. */
const KP_TECHNOLOGY_TAX = 'kp_technology';

/** Most technologies shown or saved per case study. */
const KP_CS_MAX_TECH = 3;

/**
 * Seed technologies, in display order: when a case study has several, the
 * more specific ones come first on its card. Terms added later in wp-admin
 * come after these, by name.
 *
 * @return array<string, string> slug => name
 */
function kp_technology_seed() {
	return array(
		'power-bi'     => 'Power BI',
		'ms-access'    => 'MS Access',
		'dynamics-365' => 'Dynamics 365',
		'hubspot'      => 'HubSpot',
		'azure'        => 'Azure',
		'sql-server'   => 'SQL Server',
		'dotnet'       => '.NET',
	);
}

function kp_technology_register() {
	register_taxonomy(
		KP_TECHNOLOGY_TAX,
		array( KP_CASE_STUDY_TYPE ),
		array(
			'labels'            => array(
				'name'          => __( 'Technologies', 'keypress' ),
				'singular_name' => __( 'Technology', 'keypress' ),
				'menu_name'     => __( 'Technologies', 'keypress' ),
				'all_items'     => __( 'All technologies', 'keypress' ),
				'edit_item'     => __( 'Edit technology', 'keypress' ),
				'add_new_item'  => __( 'Add technology', 'keypress' ),
				'search_items'  => __( 'Search technologies', 'keypress' ),
				'not_found'     => __( 'No technologies found.', 'keypress' ),
			),
			'public'            => true,
			'hierarchical'      => false,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			// Edited with the "Technologies" field (max 3), not a second box.
			'meta_box_cb'       => false,
			'rewrite'           => array(
				'slug'       => 'case-studies/technology',
				'with_front' => false,
			),
		)
	);
}
add_action( 'init', 'kp_technology_register' );

/**
 * Hide the block editor's own Technologies panel. Gutenberg ignores
 * meta_box_cb, and terms picked there would skip the max-3 check and be
 * overwritten by the ACF field on save. The ACF field is the only picker.
 *
 * @param WP_REST_Response $response Taxonomy response.
 * @param WP_Taxonomy      $taxonomy Taxonomy.
 * @return WP_REST_Response
 */
function kp_technology_hide_editor_panel( $response, $taxonomy ) {
	if ( KP_TECHNOLOGY_TAX === $taxonomy->name ) {
		$data = $response->get_data();
		if ( isset( $data['visibility'] ) ) {
			$data['visibility']['show_ui'] = false;
			$response->set_data( $data );
		}
	}
	return $response;
}
add_filter( 'rest_prepare_taxonomy', 'kp_technology_hide_editor_panel', 10, 2 );

/**
 * At most three technologies per case study.
 *
 * @param bool|string $valid Current result.
 * @param mixed       $value Selected term IDs.
 * @return bool|string
 */
function kp_cs_validate_technologies( $valid, $value ) {
	if ( true === $valid && is_array( $value ) && count( array_filter( $value ) ) > KP_CS_MAX_TECH ) {
		/* translators: %d: maximum number of technologies. */
		return sprintf( __( 'Choose up to %d technologies.', 'keypress' ), KP_CS_MAX_TECH );
	}
	return $valid;
}
add_filter( 'acf/validate_value/key=field_kp_cs_technologies', 'kp_cs_validate_technologies', 10, 2 );

/**
 * Sort technologies: seed terms in seed order, then the rest by name.
 *
 * @param WP_Term[] $terms Terms.
 * @return WP_Term[]
 */
function kp_technology_sort( $terms ) {
	$order = array_flip( array_keys( kp_technology_seed() ) );
	usort(
		$terms,
		function ( $a, $b ) use ( $order ) {
			$ra = isset( $order[ $a->slug ] ) ? $order[ $a->slug ] : PHP_INT_MAX;
			$rb = isset( $order[ $b->slug ] ) ? $order[ $b->slug ] : PHP_INT_MAX;
			return $ra === $rb ? strcasecmp( $a->name, $b->name ) : $ra <=> $rb;
		}
	);

	return $terms;
}

/**
 * A case study's technologies, in display order, at most three.
 *
 * @param int $post_id Case study ID.
 * @return WP_Term[]
 */
function kp_case_study_technologies( $post_id ) {
	$terms = get_the_terms( $post_id, KP_TECHNOLOGY_TAX );
	if ( ! is_array( $terms ) ) {
		return array();
	}

	return array_slice( kp_technology_sort( $terms ), 0, KP_CS_MAX_TECH );
}

/**
 * A text field of a case study, trimmed. Reads post meta directly so it also
 * works when ACF is inactive.
 *
 * @param int    $post_id Case study ID.
 * @param string $name    Field name.
 * @return string
 */
function kp_case_study_text( $post_id, $name ) {
	$value = get_post_meta( $post_id, $name, true );
	return is_scalar( $value ) ? trim( (string) $value ) : '';
}

/**
 * Everything a card or the results strip shows. Unescaped values.
 *
 * @param int|WP_Post $post Case study.
 * @return array{id:int,url:string,headline:string,number:string,label:string,industry:string,technologies:WP_Term[],quote:string,quote_by:string,thumbnail_id:int}|null
 */
function kp_case_study_data( $post ) {
	$post = get_post( $post );
	if ( ! $post || KP_CASE_STUDY_TYPE !== $post->post_type ) {
		return null;
	}

	$id       = (int) $post->ID;
	$number   = kp_case_study_text( $id, 'kp_cs_result_number' );
	$headline = kp_case_study_text( $id, 'kp_cs_card_headline' );
	$quote    = kp_case_study_text( $id, 'kp_cs_quote' );

	if ( '' === $headline ) {
		$headline = wp_strip_all_tags( html_entity_decode( get_the_title( $post ), ENT_QUOTES, get_bloginfo( 'charset' ) ) );
	}

	return array(
		'id'           => $id,
		'url'          => get_permalink( $post ),
		'headline'     => $headline,
		'number'       => $number,
		// A label alone ("faster order processing") makes no sense without its number.
		'label'        => '' === $number ? '' : kp_case_study_text( $id, 'kp_cs_result_label' ),
		'industry'     => kp_case_study_text( $id, 'kp_cs_industry' ),
		'technologies' => kp_case_study_technologies( $id ),
		'quote'        => $quote,
		'quote_by'     => '' === $quote ? '' : kp_case_study_text( $id, 'kp_cs_quote_by' ),
		'thumbnail_id' => (int) get_post_thumbnail_id( $post ),
	);
}

/**
 * A short summary for the featured card: the Excerpt if one was written,
 * else the first full paragraph under the "Solution" heading (what we
 * did), else under "Problem" / "Challenge", else the first paragraph.
 *
 * @param int|WP_Post $post  Case study.
 * @param int         $words Word limit.
 * @return string Plain text.
 */
function kp_case_study_summary( $post, $words = 34 ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	$excerpt = trim( (string) $post->post_excerpt );
	if ( '' !== $excerpt ) {
		return wp_trim_words( $excerpt, $words, '…' );
	}

	$found = array();
	$under = '';
	foreach ( parse_blocks( $post->post_content ) as $block ) {
		$text = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( str_replace( '&nbsp;', ' ', wp_strip_all_tags( (string) $block['innerHTML'] ) ), ENT_QUOTES, 'UTF-8' ) ) );
		if ( 'core/heading' === $block['blockName'] ) {
			$under = strtolower( $text );
			continue;
		}
		// A lead-in ("We built a reporting app that:") reads as a sentence
		// on its own once the colon becomes a full stop.
		// Its dangling end goes: "… that completed the following:",
		// "… to ensure that:".
		if ( ':' === substr( $text, -1 ) ) {
			$text = rtrim( substr( $text, 0, -1 ) );
			$text = preg_replace( '/\s+the following\b.*$/i', '', $text );
			$text = preg_replace( '/\s+(?:to ensure|so) that$/i', '', $text );
			$text = preg_replace( '/^(.{40,})\s+(?:that|which)\b[^,.]{0,25}$/', '$1', $text );
			$text = rtrim( $text, ' ,;' ) . '.';
		}
		// Skip short lines, the second half of a split sentence, and
		// sentences that lean on the one before ("In addition, …").
		if ( 'core/paragraph' !== $block['blockName'] || mb_strlen( $text ) < 60 || preg_match( '/^\p{Ll}/u', $text )
			|| preg_match( '/^(in addition|additionally|also|however|moreover|furthermore|as a result|therefore|this|these|that|it)\b/i', $text ) ) {
			continue;
		}
		foreach ( array( 'solution', 'problem', 'challenge', '' ) as $key ) {
			if ( ! isset( $found[ $key ] ) && ( '' === $key || false !== strpos( $under, $key ) ) ) {
				$found[ $key ] = $text;
			}
		}
	}
	foreach ( array( 'solution', 'problem', 'challenge', '' ) as $key ) {
		if ( isset( $found[ $key ] ) ) {
			return wp_trim_words( $found[ $key ], $words, '…' );
		}
	}
	return '';
}

/**
 * A small line icon for a technology on the featured card (24px grid,
 * currentColor). Unknown technologies get a generic chip.
 *
 * @param WP_Term $term Technology.
 * @return string SVG markup (static, decorative).
 */
function kp_case_study_tech_icon( $term ) {
	$paths = array(
		'cloud'    => '<path d="M7 18h10a4 4 0 0 0 .6-7.95A6 6 0 0 0 6.1 9.6 4.2 4.2 0 0 0 7 18z"/>',
		'database' => '<ellipse cx="12" cy="6" rx="7" ry="3"/><path d="M5 6v12c0 1.66 3.13 3 7 3s7-1.34 7-3V6"/><path d="M5 12c0 1.66 3.13 3 7 3s7-1.34 7-3"/>',
		'code'     => '<path d="m8 8-4 4 4 4M16 8l4 4-4 4M13.5 5l-3 14"/>',
		'chart'    => '<path d="M4 20h16M7 16v-5M12 16V7M17 16v-8"/>',
		'table'    => '<rect x="4" y="5" width="16" height="14" rx="1.5"/><path d="M4 10h16M10 10v9"/>',
		'link'     => '<path d="M10 14a4 4 0 0 0 5.66 0l3-3a4 4 0 0 0-5.66-5.66l-1 1"/><path d="M14 10a4 4 0 0 0-5.66 0l-3 3a4 4 0 0 0 5.66 5.66l1-1"/>',
		'grid'     => '<rect x="4" y="4" width="7" height="7" rx="1"/><rect x="13" y="4" width="7" height="7" rx="1"/><rect x="4" y="13" width="7" height="7" rx="1"/><rect x="13" y="13" width="7" height="7" rx="1"/>',
		'chip'     => '<rect x="7" y="7" width="10" height="10" rx="1.5"/><path d="M10 3v4M14 3v4M10 17v4M14 17v4M3 10h4M3 14h4M17 10h4M17 14h4"/>',
	);
	$by_slug = array(
		'azure'        => 'cloud',
		'sql-server'   => 'database',
		'dotnet'       => 'code',
		'power-bi'     => 'chart',
		'ms-access'    => 'table',
		'hubspot'      => 'link',
		'dynamics-365' => 'grid',
	);
	$slug = $term instanceof WP_Term ? $term->slug : '';
	$icon = isset( $by_slug[ $slug ] ) ? $by_slug[ $slug ] : 'chip';

	return '<svg class="kp-cs-feature__icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $icon ] . '</svg>';
}

/**
 * Card / strip stylesheet. On every page: the Services shelf in the header
 * shows a card.
 */
function kp_case_studies_enqueue() {
	wp_enqueue_style(
		'kp-case-studies',
		get_stylesheet_directory_uri() . '/assets/css/kp-case-studies.css',
		array( 'kp-style' ),
		kp_asset_version( 'assets/css/kp-case-studies.css' )
	);
}
add_action( 'wp_enqueue_scripts', 'kp_case_studies_enqueue' );

/**
 * Columns for a list of $count cards on wide screens: 3, except that 4 cards
 * make 2 rows of 2 and 1 or 2 cards don't stretch over the whole row.
 *
 * @param int $count Number of (non-featured) cards.
 * @return int
 */
function kp_case_study_columns( $count ) {
	return in_array( $count, array( 1, 2, 4 ), true ) ? 2 : 3;
}

/**
 * Render a list of case study cards.
 *
 * @param int[] $post_ids Case studies, in order.
 * @param array $args     {
 *     @type bool   $featured     First case study as the featured card (also when it's the only one).
 *     @type bool   $chips        Technology filter chips above the list.
 *     @type string $wrapper_class Extra classes for the outer element.
 * }
 * @return string
 */
function kp_case_study_list( $post_ids, $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'featured'      => false,
			'chips'         => false,
			'wrapper_class' => '',
		)
	);

	$post_ids = array_values( array_filter( array_map( 'intval', $post_ids ) ) );
	if ( empty( $post_ids ) ) {
		return '';
	}

	$featured = (bool) $args['featured'];
	$columns  = kp_case_study_columns( count( $post_ids ) - ( $featured ? 1 : 0 ) );

	ob_start();
	?>
	<div class="<?php echo esc_attr( trim( 'kp-cs-list ' . $args['wrapper_class'] ) ); ?>">
		<?php
		if ( $args['chips'] ) {
			echo kp_case_study_chips(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
		}
		?>
		<?php
		// The Getwid list is replaced after spec 03 marked it (render_block runs
		// before render_block_{name}), so the reveal-group marker goes back on here.
		$reveal = function_exists( 'kp_reveal_auto_enabled' ) && kp_reveal_auto_enabled();
		?>
		<ul class="wp-block-getwid-custom-post-type__wrapper kp-cs-grid" style="--kp-cs-cols:<?php echo (int) $columns; ?>"<?php echo $reveal ? ' data-kp-reveal-group' : ''; ?>>
			<?php foreach ( $post_ids as $i => $post_id ) : ?>
				<?php $is_featured = $featured && 0 === $i; ?>
				<li class="kp-cs-grid__item<?php echo $is_featured ? ' kp-cs-grid__item--featured' : ''; ?>">
					<?php
					if ( $is_featured ) {
						get_template_part( 'template-parts/case-study-feature', null, array( 'post' => $post_id ) );
					} else {
						get_template_part( 'template-parts/case-study-card', null, array( 'post' => $post_id ) );
					}
					?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Technology filter chips: "All" plus every technology with a published case
 * study. Plain links to the taxonomy archives, no JS.
 *
 * @return string
 */
function kp_case_study_chips() {
	$terms = get_terms(
		array(
			'taxonomy'   => KP_TECHNOLOGY_TAX,
			'hide_empty' => true,
		)
	);
	if ( ! is_array( $terms ) || empty( $terms ) ) {
		return '';
	}

	$terms = kp_technology_sort( $terms );

	$current  = is_tax( KP_TECHNOLOGY_TAX ) ? get_queried_object_id() : 0;
	$all_page = get_page_by_path( 'case-studies' );
	$all_url  = $all_page ? get_permalink( $all_page ) : home_url( '/case-studies/' );

	$html  = '<nav class="kp-cs-chips" aria-label="' . esc_attr__( 'Filter case studies by technology', 'keypress' ) . '"><ul class="kp-cs-chips__list">';
	$html .= '<li><a class="kp-cs-chips__chip" href="' . esc_url( $all_url ) . '"' . ( $current ? '' : ' aria-current="page"' ) . '>' . esc_html__( 'All', 'keypress' ) . '</a></li>';
	foreach ( $terms as $term ) {
		$html .= '<li><a class="kp-cs-chips__chip" href="' . esc_url( get_term_link( $term ) ) . '"' . ( $current === $term->term_id ? ' aria-current="page"' : '' ) . '>' . esc_html( $term->name ) . '</a></li>';
	}
	$html .= '</ul></nav>';

	return $html;
}

/**
 * Re-render Getwid "Custom Post Type" blocks that list case studies with the
 * results-first card. Getwid's own query builder is used, so the block's
 * settings in the editor (count, order, category/tag filter) still apply.
 *
 * - Every list leads with its first case study as the featured card
 *   (template-parts/case-study-feature.php); a list of one is just that.
 * - The /case-studies/ page: technology chips above an unfiltered list.
 * - Lists with pagination are left to Getwid.
 *
 * @param string        $content  Getwid's output.
 * @param array         $block    Parsed block.
 * @param WP_Block|null $instance Block instance (attributes with defaults).
 * @return string
 */
function kp_case_study_render_getwid_list( $content, $block, $instance = null ) {
	$attrs = $instance instanceof WP_Block ? $instance->attributes : ( isset( $block['attrs'] ) ? $block['attrs'] : array() );

	if ( ! isset( $attrs['postType'] ) || KP_CASE_STUDY_TYPE !== $attrs['postType'] || ! empty( $attrs['pagination'] ) || ! function_exists( 'getwid_build_custom_post_type_query' ) ) {
		return $content;
	}

	$query_args                  = getwid_build_custom_post_type_query( $attrs );
	$query_args['fields']        = 'ids';
	$query_args['no_found_rows'] = true;
	$query_args['has_password']  = false;

	$query = new WP_Query( $query_args );
	if ( empty( $query->posts ) ) {
		return $content;
	}

	$featured = (bool) apply_filters( 'kp_case_study_list_featured', true, $attrs );

	$unfiltered = empty( $attrs['terms'] ) && empty( $attrs['filterById'] );
	$chips      = $unfiltered && is_page() && 'case-studies' === get_post_field( 'post_name', get_queried_object_id() );

	$class = 'wp-block-getwid-custom-post-type custom-post-type-case-study';
	if ( ! empty( $attrs['align'] ) ) {
		$class .= ' align' . $attrs['align'];
	}
	if ( ! empty( $attrs['className'] ) ) {
		$class .= ' ' . $attrs['className'];
	}

	return kp_case_study_list(
		$query->posts,
		array(
			'featured'      => $featured,
			'chips'         => (bool) apply_filters( 'kp_case_study_chips', $chips, $attrs ),
			'wrapper_class' => $class,
		)
	);
}
add_filter( 'render_block_getwid/custom-post-type', 'kp_case_study_render_getwid_list', 5, 3 );

/**
 * Taxonomy archive: every case study with that technology, newest first.
 *
 * @param WP_Query $query Query.
 */
function kp_technology_archive_query( $query ) {
	if ( ! is_admin() && $query->is_main_query() && $query->is_tax( KP_TECHNOLOGY_TAX ) ) {
		$query->set( 'post_type', KP_CASE_STUDY_TYPE );
		$query->set( 'posts_per_page', -1 );
		$query->set( 'has_password', false );
	}
}
add_action( 'pre_get_posts', 'kp_technology_archive_query' );

/* --- Results strip on a single case study ------------------------------ */

/**
 * Results strip markup for the case study being viewed ('' when it has
 * nothing to show).
 *
 * @return string
 */
function kp_case_study_results_html() {
	ob_start();
	get_template_part( 'template-parts/case-study-results', null, array( 'post' => get_the_ID() ) );
	return ob_get_clean();
}

/**
 * Is this the main content of a single case study?
 *
 * @return bool
 */
function kp_case_study_is_single_main() {
	return is_singular( KP_CASE_STUDY_TYPE ) && in_the_loop() && is_main_query();
}

/** Whether the strip was printed on this request. */
function kp_case_study_results_printed( $set = false ) {
	static $printed = false;
	if ( $set ) {
		$printed = true;
	}
	return $printed;
}

/**
 * Put the strip right after the hero (the first Cover block, which holds the
 * page's <h1>). The content in the database is not changed.
 *
 * @param string $block_content Rendered block.
 * @param array  $block         Parsed block.
 * @return string
 */
function kp_case_study_results_after_hero( $block_content, $block ) {
	if ( 'core/cover' !== $block['blockName'] || kp_case_study_results_printed() || ! kp_case_study_is_single_main() ) {
		return $block_content;
	}

	kp_case_study_results_printed( true );
	return $block_content . kp_case_study_results_html();
}
add_filter( 'render_block', 'kp_case_study_results_after_hero', 10, 2 );

/**
 * A case study without a Cover block gets the strip at the top instead.
 *
 * @param string $content Post content.
 * @return string
 */
function kp_case_study_results_fallback( $content ) {
	if ( kp_case_study_results_printed() || ! kp_case_study_is_single_main() ) {
		return $content;
	}

	kp_case_study_results_printed( true );
	return kp_case_study_results_html() . $content;
}
add_filter( 'the_content', 'kp_case_study_results_fallback', 20 );
