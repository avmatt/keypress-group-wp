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

	$terms = get_the_terms( $post_id, 'post_tag' ); // Cached, unlike wp_get_post_terms().
	if ( is_wp_error( $terms ) || ! $terms ) {
		return '';
	}
	$tags = wp_list_pluck( $terms, 'slug' );
	foreach ( kp_article_topic_map() as $label => $slugs ) {
		if ( array_intersect( $slugs, $tags ) ) {
			return $label;
		}
	}
	return '';
}

/**
 * Reading time in minutes (230 words a minute).
 *
 * Stored in `_kp_read_min` when an article is saved (and by `wp kp migrate
 * 12` for existing ones). A missing or stale value is worked out in memory
 * for this request only: the front end never writes to the database.
 *
 * @param WP_Post $post Article.
 * @return int At least 1.
 */
function kp_article_minutes( $post ) {
	$stored = get_post_meta( $post->ID, '_kp_read_min', true );
	if ( is_array( $stored ) && isset( $stored['at'], $stored['min'] ) && $stored['at'] === $post->post_modified_gmt ) {
		return (int) $stored['min'];
	}

	$key     = 'kp_read_min_' . $post->ID . '_' . $post->post_modified_gmt;
	$minutes = wp_cache_get( $key, 'kp' );
	if ( false === $minutes ) {
		$minutes = kp_article_count_minutes( $post );
		wp_cache_set( $key, $minutes, 'kp' );
	}
	return (int) $minutes;
}

/**
 * Count the minutes from the content.
 *
 * @param WP_Post $post Article.
 * @return int
 */
function kp_article_count_minutes( $post ) {
	$text  = wp_strip_all_tags( kp_article_block_text( $post->post_content ) );
	$words = count( preg_split( '/\s+/u', trim( html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ), -1, PREG_SPLIT_NO_EMPTY ) );
	return max( 1, (int) ceil( $words / 230 ) );
}

/**
 * Store the reading time when an article is saved.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post.
 */
function kp_article_store_minutes( $post_id, $post ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	update_post_meta(
		$post_id,
		'_kp_read_min',
		array(
			'at'  => $post->post_modified_gmt,
			'min' => kp_article_count_minutes( $post ),
		)
	);
}
add_action( 'save_post_' . KP_ARTICLE_TYPE, 'kp_article_store_minutes', 10, 2 );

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
		'date'         => get_the_date( '', $post ),
		'date_iso'     => get_the_date( 'c', $post ),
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
 * @param array $args     featured (bool): first card wide; wrapper_class (string);
 *                        heading (string): a visually hidden h2 above the
 *                        cards, where the page has no heading for the list;
 *                        compact (bool): small side-by-side cards (photo,
 *                        title, topic, date) with a "View all articles"
 *                        link, for the home page.
 * @return string
 */
function kp_article_list( $post_ids, $args = array() ) {
	$args     = wp_parse_args( $args, array( 'featured' => false, 'wrapper_class' => '', 'heading' => '', 'compact' => false ) );
	$post_ids = array_values( array_filter( array_map( 'intval', $post_ids ) ) );
	if ( ! $post_ids ) {
		return '';
	}

	// Load the posts, their meta and tags, then their images, in a few
	// queries instead of several per card.
	_prime_post_caches( $post_ids, true, true );
	$thumbs = array_filter( array_map( 'get_post_thumbnail_id', $post_ids ) );
	if ( $thumbs ) {
		_prime_post_caches( array_map( 'intval', $thumbs ), false, true );
	}

	if ( $args['compact'] ) {
		return kp_article_compact_list( $post_ids, $args );
	}

	$featured = $args['featured'] && count( $post_ids ) > 2;
	$rest     = count( $post_ids ) - ( $featured ? 1 : 0 );
	$columns  = function_exists( 'kp_case_study_columns' ) ? kp_case_study_columns( $rest ) : 3;
	$reveal   = function_exists( 'kp_reveal_auto_enabled' ) && kp_reveal_auto_enabled();

	ob_start();
	?>
	<div class="<?php echo esc_attr( trim( 'kp-cs-list kp-article-list ' . $args['wrapper_class'] ) ); ?>">
		<?php if ( '' !== $args['heading'] ) : ?>
			<h2 class="sr-only"><?php echo esc_html( $args['heading'] ); ?></h2>
		<?php endif; ?>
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
 * Compact list (see kp_article_list()): a row of small cards, and a link to
 * the Articles page that sits beside the section's heading (kp-articles.css).
 *
 * @param int[] $post_ids Articles (caches already primed).
 * @param array $args     As kp_article_list().
 * @return string
 */
function kp_article_compact_list( $post_ids, $args ) {
	$page   = get_page_by_path( 'articles', OBJECT, 'page' );
	$more   = $page && 'publish' === $page->post_status ? get_permalink( $page ) : '';
	$label  = apply_filters( 'kp_article_more_label', __( 'View all articles', 'keypress' ) );
	$reveal = function_exists( 'kp_reveal_auto_enabled' ) && kp_reveal_auto_enabled();

	ob_start();
	?>
	<div class="<?php echo esc_attr( trim( 'kp-article-list kp-article-list--compact ' . $args['wrapper_class'] ) ); ?>">
		<?php if ( '' !== $more && ! is_page( 'articles' ) ) : ?>
			<p class="kp-article-list__more"><a href="<?php echo esc_url( $more ); ?>"><?php echo kp_with_arrow( $label ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in kp_with_arrow(). ?></a></p>
		<?php endif; ?>
		<ul class="kp-article-compact-grid" style="--kp-ac-cols:<?php echo (int) ( 4 === count( $post_ids ) ? 2 : min( 3, count( $post_ids ) ) ); ?>"<?php echo $reveal ? ' data-kp-reveal-group' : ''; ?>>
			<?php foreach ( $post_ids as $post_id ) : ?>
				<li><?php get_template_part( 'template-parts/article-compact', null, array( 'post' => $post_id ) ); ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Draw Getwid "Custom Post Type" blocks that list articles as cards. Runs
 * on pre_render_block, so Getwid doesn't query and render its own version
 * first. Getwid's query builder is used, so the block's settings (count,
 * picked IDs, tag filter, "exclude current post") still apply; picked
 * articles keep the order they were picked in unless an order was chosen.
 * Lists with pagination are left to Getwid. On /articles/ the newest is
 * the wide featured card.
 *
 * @param string|null $pre   Output so far (null: render normally).
 * @param array       $block Parsed block.
 * @return string|null
 */
function kp_article_pre_render_getwid_list( $pre, $block ) {
	if ( null !== $pre || 'getwid/custom-post-type' !== $block['blockName'] ) {
		return $pre;
	}

	$saved = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	if ( ! isset( $saved['postType'] ) || KP_ARTICLE_TYPE !== $saved['postType'] || ! empty( $saved['pagination'] ) || ! function_exists( 'getwid_build_custom_post_type_query' ) ) {
		return $pre;
	}

	// The query builder expects every attribute, defaults included.
	$type  = WP_Block_Type_Registry::get_instance()->get_registered( 'getwid/custom-post-type' );
	$attrs = $type ? $type->prepare_attributes_for_render( $saved ) : $saved;

	$query_args                  = getwid_build_custom_post_type_query( $attrs );
	$query_args['fields']        = 'ids';
	$query_args['no_found_rows'] = true;
	$query_args['has_password']  = false;
	// Getwid defaults to newest first; picked articles keep the picked order
	// unless the editor chose an order.
	if ( ! empty( $saved['filterById'] ) && empty( $saved['orderBy'] ) ) {
		$query_args['orderby'] = 'post__in';
	}

	$query = new WP_Query( $query_args );
	if ( empty( $query->posts ) ) {
		return $pre;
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
			// /articles/ goes from its h1 straight to the cards' h3s.
			'heading'       => $on_articles_page ? __( 'All articles', 'keypress' ) : '',
			'compact'       => (bool) apply_filters( 'kp_article_list_compact', is_front_page(), $attrs ),
		)
	);
}
add_filter( 'pre_render_block', 'kp_article_pre_render_getwid_list', 10, 2 );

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
