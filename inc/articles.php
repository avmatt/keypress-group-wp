<?php
/**
 * UI refresh B: article cards and the article header line.
 *
 * - Getwid "Custom Post Type" blocks that list articles (home page,
 *   /articles/, service pages, "Check out these articles" at the end of each
 *   article) are re-rendered as cards: image, topic, reading time, title
 *   and a short summary. They share the case study cards' look
 *   (assets/css/kp-case-studies.css) plus assets/css/kp-articles.css.
 * - Each article's hero (its first Cover block) gets a line under the
 *   headline: topic and reading time.
 *
 * Topic: the article's "Topic" field (acf-json/group_kp_article.json), or
 * one worked out from its tags. Summary: the article's excerpt, or its
 * first real paragraph.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const KP_ARTICLE_TYPE = 'article';

/**
 * Let editors write a summary for the cards (the Excerpt panel).
 */
function kp_article_excerpt_support() {
	if ( post_type_exists( KP_ARTICLE_TYPE ) ) {
		add_post_type_support( KP_ARTICLE_TYPE, 'excerpt' );
	}
}
add_action( 'init', 'kp_article_excerpt_support', 20 ); // After CPT UI registers the type.

/**
 * Topic from tags, first match wins. Filter kp_article_topic_map to change.
 *
 * @return array<string, string[]> Topic => tag slugs.
 */
function kp_article_topic_map() {
	return (array) apply_filters(
		'kp_article_topic_map',
		array(
			'MS Access'      => array( 'ms-access' ),
			'Data & BI'      => array( 'data-warehouse', 'data-warehousing', 'power-bi', 'kpis', 'azure-analysis-services' ),
			'Modernization'  => array( 'rewrite', 'legacy-update', 'ms-access-conversion' ),
			'Small business' => array( 'small-business' ),
		)
	);
}

/**
 * The article's topic label.
 *
 * @param int $post_id Article.
 * @return string Unescaped; '' when none.
 */
function kp_article_topic( $post_id ) {
	$topic = function_exists( 'get_field' ) ? get_field( 'kp_article_topic', $post_id ) : '';
	if ( is_string( $topic ) && '' !== trim( $topic ) ) {
		return trim( $topic );
	}

	$tags = wp_get_post_terms( $post_id, 'post_tag', array( 'fields' => 'slugs' ) );
	if ( is_wp_error( $tags ) || ! $tags ) {
		return '';
	}
	foreach ( kp_article_topic_map() as $label => $slugs ) {
		if ( array_intersect( $slugs, $tags ) ) {
			return $label;
		}
	}
	return '';
}

/**
 * Reading time in minutes (230 words a minute), cached per revision.
 *
 * @param WP_Post $post Article.
 * @return int At least 1.
 */
function kp_article_minutes( $post ) {
	$key    = '_kp_read_min';
	$cached = get_post_meta( $post->ID, $key, true );
	$stamp  = $post->post_modified_gmt;
	if ( is_array( $cached ) && isset( $cached['at'], $cached['min'] ) && $cached['at'] === $stamp ) {
		return (int) $cached['min'];
	}

	$text    = wp_strip_all_tags( kp_article_block_text( $post->post_content ) );
	$words   = count( preg_split( '/\s+/u', trim( html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ), -1, PREG_SPLIT_NO_EMPTY ) );
	$minutes = max( 1, (int) ceil( $words / 230 ) );

	update_post_meta( $post->ID, $key, array( 'at' => $stamp, 'min' => $minutes ) );
	return $minutes;
}

/**
 * HTML of the content's paragraphs, headings, list items, quotes and tables
 * at any depth, for the reading-time count.
 *
 * @param string $content Post content.
 * @return string
 */
function kp_article_block_text( $content ) {
	$out  = '';
	$walk = function ( $blocks ) use ( &$walk, &$out ) {
		foreach ( $blocks as $block ) {
			$leaf_list = 'core/list' === $block['blockName'] && empty( $block['innerBlocks'] ); // Pre-6.1 lists hold their items as HTML.
			if ( $leaf_list || in_array( $block['blockName'], array( 'core/paragraph', 'core/heading', 'core/list-item', 'core/quote', 'core/table' ), true ) ) {
				$out .= ' ' . $block['innerHTML'];
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				$walk( $block['innerBlocks'] );
			}
		}
	};
	$walk( parse_blocks( $content ) );
	return $out;
}

/**
 * Card summary: the excerpt, or the first top-level paragraph of at least
 * 60 characters that doesn't end in a colon (so headings, short lines and
 * list intros are skipped).
 *
 * @param WP_Post $post  Article.
 * @param int     $words Maximum words.
 * @return string Unescaped plain text.
 */
function kp_article_summary( $post, $words = 26 ) {
	$text = trim( (string) $post->post_excerpt );

	if ( '' === $text ) {
		foreach ( parse_blocks( $post->post_content ) as $block ) {
			if ( 'core/paragraph' !== $block['blockName'] ) {
				continue;
			}
			$plain = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $block['innerHTML'] ), ENT_QUOTES, 'UTF-8' ) ) );
			$plain = str_replace( "\xC2\xA0", ' ', $plain );
			// Skip a line that introduces a list ("… a system that:").
			if ( mb_strlen( $plain ) >= 60 && ':' !== mb_substr( $plain, -1 ) ) {
				$text = $plain;
				break;
			}
		}
	}

	return wp_trim_words( preg_replace( '/\s+/u', ' ', str_replace( "\xC2\xA0", ' ', $text ) ), $words, '…' );
}

/**
 * Everything a card shows. Unescaped.
 *
 * @param int|WP_Post $post Article.
 * @return array{id:int,url:string,title:string,topic:string,minutes:int,summary:string,thumbnail_id:int}|null
 */
function kp_article_data( $post ) {
	$post = get_post( $post );
	if ( ! $post || KP_ARTICLE_TYPE !== $post->post_type ) {
		return null;
	}

	return array(
		'id'           => (int) $post->ID,
		'url'          => get_permalink( $post ),
		'title'        => wp_strip_all_tags( html_entity_decode( get_the_title( $post ), ENT_QUOTES, get_bloginfo( 'charset' ) ) ),
		'topic'        => kp_article_topic( $post->ID ),
		'minutes'      => kp_article_minutes( $post ),
		'summary'      => kp_article_summary( $post ),
		'thumbnail_id' => (int) get_post_thumbnail_id( $post ),
	);
}

/**
 * "9 min read".
 *
 * @param int $minutes Minutes.
 * @return string
 */
function kp_article_read_label( $minutes ) {
	/* translators: %d: minutes */
	return sprintf( __( '%d min read', 'keypress' ), $minutes );
}

/**
 * Render a list of article cards.
 *
 * @param int[] $post_ids Articles, in order.
 * @param array $args     featured (bool): first card wide; wrapper_class (string).
 * @return string
 */
function kp_article_list( $post_ids, $args = array() ) {
	$args     = wp_parse_args( $args, array( 'featured' => false, 'wrapper_class' => '' ) );
	$post_ids = array_values( array_filter( array_map( 'intval', $post_ids ) ) );
	if ( ! $post_ids ) {
		return '';
	}

	$featured = $args['featured'] && count( $post_ids ) > 2;
	$rest     = count( $post_ids ) - ( $featured ? 1 : 0 );
	$columns  = function_exists( 'kp_case_study_columns' ) ? kp_case_study_columns( $rest ) : 3;
	$reveal   = function_exists( 'kp_reveal_auto_enabled' ) && kp_reveal_auto_enabled();

	ob_start();
	?>
	<div class="<?php echo esc_attr( trim( 'kp-cs-list kp-article-list ' . $args['wrapper_class'] ) ); ?>">
		<ul class="wp-block-getwid-custom-post-type__wrapper kp-cs-grid" style="--kp-cs-cols:<?php echo (int) $columns; ?>"<?php echo $reveal ? ' data-kp-reveal-group' : ''; ?>>
			<?php foreach ( $post_ids as $i => $post_id ) : ?>
				<?php $is_featured = $featured && 0 === $i; ?>
				<li class="kp-cs-grid__item<?php echo $is_featured ? ' kp-cs-grid__item--featured' : ''; ?>">
					<?php
					get_template_part(
						'template-parts/article-card',
						null,
						array(
							'post'    => $post_id,
							'variant' => $is_featured ? 'featured' : 'default',
						)
					);
					?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Re-render Getwid "Custom Post Type" blocks that list articles. Getwid's
 * own query builder is used, so the block's settings (count, order, the
 * picked IDs, tag filter, "exclude current post") still apply. Lists with
 * pagination are left to Getwid. On /articles/ the newest is the wide
 * featured card.
 *
 * @param string        $content  Getwid's output.
 * @param array         $block    Parsed block.
 * @param WP_Block|null $instance Block instance.
 * @return string
 */
function kp_article_render_getwid_list( $content, $block, $instance = null ) {
	$attrs = $instance instanceof WP_Block ? $instance->attributes : ( isset( $block['attrs'] ) ? $block['attrs'] : array() );

	if ( ! isset( $attrs['postType'] ) || KP_ARTICLE_TYPE !== $attrs['postType'] || ! empty( $attrs['pagination'] ) || ! function_exists( 'getwid_build_custom_post_type_query' ) ) {
		return $content;
	}

	$query_args                  = getwid_build_custom_post_type_query( $attrs );
	$query_args['fields']        = 'ids';
	$query_args['no_found_rows'] = true;
	$query_args['has_password']  = false;
	// Hand-picked lists keep the order they were picked in.
	if ( ! empty( $attrs['filterById'] ) && empty( $attrs['orderBy'] ) ) {
		$query_args['orderby'] = 'post__in';
	}

	$query = new WP_Query( $query_args );
	if ( empty( $query->posts ) ) {
		return $content;
	}

	$on_articles_page = is_page() && 'articles' === get_post_field( 'post_name', get_queried_object_id() );

	$class = 'wp-block-getwid-custom-post-type custom-post-type-article';
	if ( ! empty( $attrs['align'] ) ) {
		$class .= ' align' . $attrs['align'];
	}
	if ( ! empty( $attrs['className'] ) ) {
		$class .= ' ' . $attrs['className'];
	}

	return kp_article_list(
		$query->posts,
		array(
			'featured'      => (bool) apply_filters( 'kp_article_list_featured', $on_articles_page, $attrs ),
			'wrapper_class' => $class,
		)
	);
}
add_filter( 'render_block_getwid/custom-post-type', 'kp_article_render_getwid_list', 5, 3 );

/**
 * Topic and reading time under the headline of each article's hero (its
 * first Cover block), like the line on the hero quiz link.
 *
 * @param string $block_content Rendered block.
 * @param array  $block         Parsed block.
 * @return string
 */
function kp_article_hero_meta( $block_content, $block ) {
	static $done = false;

	if ( $done || 'core/cover' !== $block['blockName'] || ! is_singular( KP_ARTICLE_TYPE ) || ! in_the_loop() || ! is_main_query() ) {
		return $block_content;
	}
	$done = true;

	$data = kp_article_data( get_the_ID() );
	if ( ! $data ) {
		return $block_content;
	}

	$parts = array();
	if ( '' !== $data['topic'] ) {
		$parts[] = '<span class="kp-article-meta__topic">' . esc_html( $data['topic'] ) . '</span>';
	}
	$parts[] = '<span>' . esc_html( kp_article_read_label( $data['minutes'] ) ) . '</span>';

	$line = '<p class="kp-article-meta">' . implode( '<span class="kp-article-meta__sep" aria-hidden="true">·</span>', $parts ) . '</p>';

	// Right after the headline inside the cover.
	$out = preg_replace( '~(</h1>)~i', '$1' . $line, $block_content, 1, $count );
	if ( ! $count ) {
		$out = preg_replace( '~(</div>\s*</div>\s*)$~', $line . '$1', $block_content, 1, $count );
	}

	return $count ? $out : $block_content;
}
add_filter( 'render_block', 'kp_article_hero_meta', 6, 2 );

/**
 * Styles for the cards and the header line.
 */
function kp_articles_enqueue() {
	wp_enqueue_style( 'kp-articles', get_stylesheet_directory_uri() . '/assets/css/kp-articles.css', array( 'kp-case-studies' ), kp_asset_version( 'assets/css/kp-articles.css' ) );
}
add_action( 'wp_enqueue_scripts', 'kp_articles_enqueue', 11 );
