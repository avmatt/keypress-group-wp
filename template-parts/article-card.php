<?php
/**
 * Article card (UI refresh B). Rendered by kp_article_list() in
 * inc/articles.php. Shares the case study card's base styles (.kp-cs-card).
 *
 * Args: post (int), variant (default|featured).
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kp_args = wp_parse_args(
	isset( $args ) && is_array( $args ) ? $args : array(),
	array(
		'post'    => 0,
		'variant' => 'default',
	)
);

$kp_article = function_exists( 'kp_article_data' ) ? kp_article_data( $kp_args['post'] ) : null;
if ( ! $kp_article ) {
	return;
}

$kp_variant = 'featured' === $kp_args['variant'] ? 'featured' : 'default';
$kp_sizes   = array(
	'default'  => '(min-width: 1200px) 360px, (min-width: 576px) 50vw, 100vw',
	'featured' => '(min-width: 1200px) 585px, (min-width: 768px) 50vw, 100vw',
);
?>
<?php $kp_title_id = wp_unique_id( 'kp-article-card-' ); ?>
<a class="kp-cs-card kp-article-card kp-cs-card--<?php echo esc_attr( $kp_variant ); ?>" href="<?php echo esc_url( $kp_article['url'] ); ?>" aria-labelledby="<?php echo esc_attr( $kp_title_id ); ?>">
	<div class="kp-cs-card__media">
		<?php
		if ( $kp_article['thumbnail_id'] ) {
			echo wp_get_attachment_image(
				$kp_article['thumbnail_id'],
				'medium_large',
				false,
				array(
					'class'    => 'kp-cs-card__img',
					'alt'      => '',
					'loading'  => 'lazy',
					'decoding' => 'async',
					'sizes'    => $kp_sizes[ $kp_variant ],
				)
			);
		}
		?>
	</div>
	<div class="kp-cs-card__body">
		<span class="kp-article-card__meta">
			<?php if ( '' !== $kp_article['topic'] ) : ?>
				<span class="kp-cs-tags__tag"><?php echo esc_html( $kp_article['topic'] ); ?></span>
			<?php endif; ?>
			<span class="kp-article-card__time"><?php echo esc_html( kp_article_read_label( $kp_article['minutes'] ) ); ?></span>
		</span>

		<h3 class="kp-cs-card__title" id="<?php echo esc_attr( $kp_title_id ); ?>"><?php echo esc_html( $kp_article['title'] ); ?></h3>

		<?php if ( '' !== $kp_article['summary'] ) : ?>
			<p class="kp-article-card__summary"><?php echo esc_html( $kp_article['summary'] ); ?></p>
		<?php endif; ?>
	</div>
</a>
