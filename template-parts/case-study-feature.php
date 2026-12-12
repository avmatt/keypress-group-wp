<?php
/**
 * Featured case study: the first (or only) case study in a list.
 *
 * Three panels on wide screens: the photo (with the client quote over it,
 * when there is one), the story (eyebrow, headline, summary, link), and
 * the facts (technologies and the result). Stacked on phones.
 *
 * The "Read the full case study" link stretches over the whole card, so the
 * card is one click target with one accessible link.
 *
 *     get_template_part( 'template-parts/case-study-feature', null, array( 'post' => $id ) );
 *
 * Without a result number or technologies the facts panel is left out:
 * never a placeholder figure.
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
		'heading_tag' => 'h3',
	)
);

$kp_cs = function_exists( 'kp_case_study_data' ) ? kp_case_study_data( $kp_args['post'] ) : null;
if ( ! $kp_cs ) {
	return;
}

$kp_tag     = in_array( $kp_args['heading_tag'], array( 'h2', 'h3' ), true ) ? $kp_args['heading_tag'] : 'h3';
$kp_summary = kp_case_study_summary( $kp_cs['id'] );
$kp_facts   = $kp_cs['technologies'] || '' !== $kp_cs['number'];
$kp_eyebrow = apply_filters( 'kp_case_study_feature_eyebrow', __( 'Case study', 'keypress' ) );
$kp_more    = apply_filters( 'kp_case_study_feature_link', __( 'Read the full case study', 'keypress' ) );

$kp_classes = 'kp-cs-feature' . ( $kp_facts ? '' : ' kp-cs-feature--no-facts' ) . ( '' !== $kp_cs['quote'] ? ' kp-cs-feature--quote' : '' );
?>
<article class="<?php echo esc_attr( $kp_classes ); ?>">
	<div class="kp-cs-feature__media">
		<?php
		if ( $kp_cs['thumbnail_id'] ) {
			echo wp_get_attachment_image(
				$kp_cs['thumbnail_id'],
				'medium_large',
				false,
				array(
					'class'    => 'kp-cs-feature__img',
					'alt'      => '',
					'loading'  => 'lazy',
					'decoding' => 'async',
					'sizes'    => '(min-width: 1200px) 420px, (min-width: 768px) 40vw, 100vw',
				)
			);
		}
		?>
		<?php if ( '' !== $kp_cs['quote'] ) : ?>
			<figure class="kp-cs-feature__quote">
				<blockquote><p>&ldquo;<?php echo esc_html( $kp_cs['quote'] ); ?>&rdquo;</p></blockquote>
				<?php if ( '' !== $kp_cs['quote_by'] ) : ?>
					<figcaption>&mdash; <?php echo esc_html( $kp_cs['quote_by'] ); ?></figcaption>
				<?php endif; ?>
			</figure>
		<?php endif; ?>
	</div>

	<div class="kp-cs-feature__body">
		<p class="kp-cs-feature__eyebrow">
			<?php echo esc_html( $kp_eyebrow ); ?>
			<?php if ( '' !== $kp_cs['industry'] ) : ?>
				<span aria-hidden="true">&middot;</span> <?php echo esc_html( $kp_cs['industry'] ); ?>
			<?php endif; ?>
		</p>
		<<?php echo $kp_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 'h2' or 'h3'. ?> class="kp-cs-feature__title"><?php echo esc_html( $kp_cs['headline'] ); ?></<?php echo $kp_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<?php if ( '' !== $kp_summary ) : ?>
			<p class="kp-cs-feature__summary"><?php echo esc_html( $kp_summary ); ?></p>
		<?php endif; ?>
		<a class="kp-cs-feature__link" href="<?php echo esc_url( $kp_cs['url'] ); ?>">
			<?php echo esc_html( $kp_more ); ?><span class="sr-only">: <?php echo esc_html( $kp_cs['headline'] ); ?></span>
			<?php echo kp_arrow_icon(); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?>
		</a>
	</div>

	<?php if ( $kp_facts ) : ?>
		<div class="kp-cs-feature__facts">
			<?php if ( $kp_cs['technologies'] ) : ?>
				<ul class="kp-cs-feature__tech" aria-label="<?php esc_attr_e( 'Technologies', 'keypress' ); ?>">
					<?php foreach ( $kp_cs['technologies'] as $kp_term ) : ?>
						<li>
							<?php echo kp_case_study_tech_icon( $kp_term ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?>
							<?php echo esc_html( $kp_term->name ); ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( '' !== $kp_cs['number'] ) : ?>
				<p class="kp-cs-feature__result">
					<span class="kp-cs-feature__number"><?php echo esc_html( $kp_cs['number'] ); ?></span>
					<?php if ( '' !== $kp_cs['label'] ) : ?>
						<span class="kp-cs-feature__label"><?php echo esc_html( $kp_cs['label'] ); ?></span>
					<?php endif; ?>
				</p>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</article>
