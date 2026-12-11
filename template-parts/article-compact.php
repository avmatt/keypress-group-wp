<?php
/**
 * Compact article card (home page): small photo, title, topic, date. The
 * whole card is one link. Rendered by kp_article_compact_list().
 *
 * Args: post (int).
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kp_args    = wp_parse_args( isset( $args ) && is_array( $args ) ? $args : array(), array( 'post' => 0 ) );
$kp_article = function_exists( 'kp_article_data' ) ? kp_article_data( $kp_args['post'] ) : null;
if ( ! $kp_article ) {
	return;
}
?>
<a class="kp-article-compact" href="<?php echo esc_url( $kp_article['url'] ); ?>">
	<span class="kp-article-compact__media">
		<?php
		if ( $kp_article['thumbnail_id'] ) {
			echo wp_get_attachment_image(
				$kp_article['thumbnail_id'],
				'medium',
				false,
				array(
					'class'    => 'kp-article-compact__img',
					'alt'      => '',
					'loading'  => 'lazy',
					'decoding' => 'async',
					'sizes'    => '112px',
				)
			);
		}
		?>
	</span>
	<span class="kp-article-compact__body">
		<h3 class="kp-article-compact__title"><?php echo esc_html( $kp_article['title'] ); ?></h3>
		<?php if ( '' !== $kp_article['topic'] ) : ?>
			<span class="kp-article-compact__topic"><?php echo esc_html( $kp_article['topic'] ); ?></span>
		<?php endif; ?>
		<time class="kp-article-compact__date" datetime="<?php echo esc_attr( $kp_article['date_iso'] ); ?>"><?php echo esc_html( $kp_article['date'] ); ?></time>
	</span>
</a>
