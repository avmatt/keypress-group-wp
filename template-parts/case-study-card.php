<?php
/**
 * Case study card (spec 08): image, technology chips, result number, result
 * label, headline. The whole card is one link.
 *
 * Used for every case study list (home, /case-studies/, service pages,
 * technology archives) and the Services shelf.
 *
 *     get_template_part( 'template-parts/case-study-card', null, array( 'post' => $id ) );
 *
 * Args:
 * - post        Case study ID or WP_Post. Required.
 * - variant     'default', 'featured' (wide, with the client quote; the
 *               home page's first card) or 'shelf' (Services shelf: no
 *               image, to keep the menu panel short).
 * - heading_tag 'h3' (default) or 'span' (where a heading doesn't fit,
 *               e.g. inside the menu).
 * - eyebrow     Optional small label above the card body (shelf: "Case study").
 * - more        Optional "Read the case study" line at the bottom.
 *
 * Without a result number the card shows the chips and headline only: never
 * a placeholder figure.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kp_args = wp_parse_args(
	isset( $args ) && is_array( $args ) ? $args : array(),
	array(
		'post'        => 0,
		'variant'     => 'default',
		'heading_tag' => 'h3',
		'eyebrow'     => '',
		'more'        => '',
	)
);

$kp_cs = function_exists( 'kp_case_study_data' ) ? kp_case_study_data( $kp_args['post'] ) : null;
if ( ! $kp_cs ) {
	return;
}

$kp_variant = in_array( $kp_args['variant'], array( 'default', 'featured', 'shelf' ), true ) ? $kp_args['variant'] : 'default';
$kp_tag     = 'span' === $kp_args['heading_tag'] ? 'span' : 'h3';
$kp_sizes   = array(
	'default'  => '(min-width: 1200px) 360px, (min-width: 576px) 50vw, 100vw',
	'featured' => '(min-width: 1200px) 585px, (min-width: 768px) 50vw, 100vw',
);

$kp_classes = 'kp-cs-card kp-cs-card--' . $kp_variant . ( '' === $kp_cs['number'] ? ' kp-cs-card--no-result' : '' );
?>
<a class="<?php echo esc_attr( $kp_classes ); ?>" href="<?php echo esc_url( $kp_cs['url'] ); ?>">
	<?php if ( 'shelf' !== $kp_variant ) : ?>
	<div class="kp-cs-card__media">
		<?php
		if ( $kp_cs['thumbnail_id'] ) {
			echo wp_get_attachment_image(
				$kp_cs['thumbnail_id'],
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
	<?php endif; ?>
	<div class="kp-cs-card__body">
		<?php if ( '' !== $kp_args['eyebrow'] ) : ?>
			<span class="kp-cs-card__eyebrow"><?php echo esc_html( $kp_args['eyebrow'] ); ?></span>
		<?php endif; ?>

		<?php if ( '' !== $kp_cs['industry'] || $kp_cs['technologies'] ) : ?>
			<div class="kp-cs-tags">
				<?php if ( '' !== $kp_cs['industry'] ) : ?>
					<span class="kp-cs-tags__tag kp-cs-tags__tag--industry"><?php echo esc_html( $kp_cs['industry'] ); ?></span>
				<?php endif; ?>
				<?php foreach ( $kp_cs['technologies'] as $kp_term ) : ?>
					<span class="kp-cs-tags__tag"><?php echo esc_html( $kp_term->name ); ?></span>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( '' !== $kp_cs['number'] ) : ?>
			<div class="kp-cs-card__result">
				<span class="kp-cs-card__number"><?php echo esc_html( $kp_cs['number'] ); ?></span>
				<?php if ( '' !== $kp_cs['label'] ) : ?>
					<span class="kp-cs-card__label"><?php echo esc_html( $kp_cs['label'] ); ?></span>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<<?php echo $kp_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 'h3' or 'span'. ?> class="kp-cs-card__title"><?php echo esc_html( $kp_cs['headline'] ); ?></<?php echo $kp_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>

		<?php if ( 'featured' === $kp_variant && '' !== $kp_cs['quote'] ) : ?>
			<div class="kp-cs-card__quote">
				<span class="kp-cs-card__quote-text">&ldquo;<?php echo esc_html( $kp_cs['quote'] ); ?>&rdquo;</span>
				<?php if ( '' !== $kp_cs['quote_by'] ) : ?>
					<span class="kp-cs-card__quote-by"><?php echo esc_html( $kp_cs['quote_by'] ); ?></span>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( '' !== $kp_args['more'] ) : ?>
			<span class="kp-cs-card__more" aria-hidden="true"><?php echo esc_html( $kp_args['more'] ); ?> &rarr;</span>
		<?php endif; ?>
	</div>
</a>
