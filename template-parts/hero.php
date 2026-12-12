<?php
/**
 * Hero block template (acf/kp-hero). See inc/hero.php.
 *
 * ACF passes $block, $content, $is_preview and $post_id.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kp_hero = kp_hero_view();
$kp_card = $kp_hero['card'];

$kp_classes = array( 'kp-hero', 'alignfull', 'kp-hero--card-' . $kp_card );
if ( ! $kp_hero['image'] ) {
	$kp_classes[] = 'kp-hero--no-photo';
}
if ( ! empty( $block['className'] ) ) {
	$kp_classes[] = $block['className'];
}
$kp_anchor = ! empty( $block['anchor'] ) ? $block['anchor'] : '';
?>
<section class="<?php echo esc_attr( implode( ' ', $kp_classes ) ); ?>"<?php echo $kp_anchor ? ' id="' . esc_attr( $kp_anchor ) . '"' : ''; ?>>
	<?php if ( $kp_hero['image'] ) : ?>
		<div class="kp-hero__photo">
			<?php
			echo wp_get_attachment_image(
				$kp_hero['image'],
				'2048x2048',
				false,
				array(
					'class'         => 'kp-hero__img',
					'alt'           => '',
					'loading'       => 'eager',
					'fetchpriority' => 'high',
					'decoding'      => 'async',
					'sizes'         => '(min-width: 992px) 62vw, 100vw',
				)
			);
			?>
		</div>
	<?php endif; ?>

	<div class="kp-hero__inner">
		<div class="kp-hero__main">
			<h1 class="kp-hero__title">
				<?php echo esc_html( $kp_hero['title'] ); ?>
				<?php if ( '' !== $kp_hero['highlight'] ) : ?>
					<em><?php echo esc_html( $kp_hero['highlight'] ); ?></em>
				<?php endif; ?>
			</h1>

			<?php if ( '' !== $kp_hero['sub'] ) : ?>
				<p class="kp-hero__sub"><?php echo esc_html( $kp_hero['sub'] ); ?></p>
			<?php endif; ?>

			<?php // Buttons and result line share one width: the result matches the buttons. ?>
			<div class="kp-hero__actions">
			<?php if ( $kp_hero['primary'] || $kp_hero['secondary'] ) : ?>
				<div class="kp-hero__ctas">
					<?php foreach ( array( 'primary', 'secondary' ) as $kp_which ) : ?>
						<?php
						$kp_link = $kp_hero[ $kp_which ];
						if ( ! $kp_link ) {
							continue;
						}
						$kp_blank = '_blank' === $kp_link['target'];
						?>
						<a class="kp-btn kp-btn--<?php echo 'primary' === $kp_which ? 'primary' : 'outline'; ?>" href="<?php echo esc_url( $kp_link['url'] ); ?>"<?php echo $kp_blank ? ' target="_blank" rel="noopener"' : ''; ?> data-kp-event="kp_hero_cta" data-kp-location="hero-<?php echo esc_attr( $kp_which ); ?>">
							<?php echo 'primary' === $kp_which ? kp_with_arrow( $kp_link['title'] ) : esc_html( $kp_link['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in kp_with_arrow(). ?>
							<?php if ( $kp_blank ) : ?>
								<span class="sr-only"><?php esc_html_e( '(opens in a new tab)', 'keypress' ); ?></span>
							<?php endif; ?>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( $kp_hero['result'] ) : ?>
				<a class="kp-hero__result" href="<?php echo esc_url( $kp_hero['result']['url'] ); ?>">
					<b><?php echo esc_html( $kp_hero['result']['number'] ); ?></b>
					<span class="kp-hero__result-label"><?php echo esc_html( $kp_hero['result']['label'] ); ?><span class="sr-only">. <?php esc_html_e( 'Case study:', 'keypress' ); ?> <?php echo esc_html( $kp_hero['result']['headline'] ); ?></span></span>
					<span class="kp-hero__result-arrow"><?php echo kp_arrow_icon(); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span>
				</a>
			<?php endif; ?>
			</div>
		</div>

		<?php if ( 'quiz' === $kp_card && function_exists( 'kp_quiz_enqueue' ) ) : ?>
			<div class="kp-hero__card">
				<?php
				kp_quiz_enqueue();
				get_template_part(
					'template-parts/quiz',
					null,
					array(
						'entry'   => 'hero',
						'heading' => 'h2',
						'instant' => true,
					)
				);
				?>
			</div>
		<?php elseif ( 'starter' === $kp_card ) : ?>
			<?php $kp_links = kp_hero_starter_links( $kp_hero['system'] ); ?>
			<?php if ( $kp_links ) : ?>
				<div class="kp-hero__card kp-hcard">
					<p class="kp-hcard__eyebrow"><?php echo esc_html( $kp_hero['starter_eyebrow'] ); ?></p>
					<h2 class="kp-hcard__h"><?php echo esc_html( $kp_hero['starter_heading'] ); ?></h2>
					<ul class="kp-hcard__opts">
						<?php foreach ( $kp_links as $kp_opt ) : ?>
							<li><a href="<?php echo esc_url( $kp_opt['url'] ); ?>" data-kp-event="kp_hero_starter" data-kp-location="hero-starter-<?php echo esc_attr( $kp_opt['code'] ); ?>"><?php echo esc_html( $kp_opt['label'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
					<?php if ( function_exists( 'kp_quiz_page_url' ) ) : ?>
						<p class="kp-hcard__foot"><?php esc_html_e( 'Not sure yet?', 'keypress' ); ?> <a href="<?php echo esc_url( kp_quiz_page_url( 'hero' ) ); ?>"><?php esc_html_e( 'Take the 60-second quiz', 'keypress' ); ?> <?php echo kp_arrow_icon(); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></a></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</section>
