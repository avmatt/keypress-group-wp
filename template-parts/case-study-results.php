<?php
/**
 * Results strip under the hero of a single case study (spec 08): result
 * number + label, industry, technologies (links to their case studies).
 * Prints nothing when none of them is filled in. The page's <h1> stays in
 * the hero (block content), unchanged.
 *
 * Args: post (case study ID).
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kp_cs = function_exists( 'kp_case_study_data' ) && isset( $args['post'] ) ? kp_case_study_data( $args['post'] ) : null;

if ( ! $kp_cs || ( '' === $kp_cs['number'] && '' === $kp_cs['industry'] && ! $kp_cs['technologies'] ) ) {
	return;
}
?>
<section class="kp-cs-results" aria-label="<?php esc_attr_e( 'Project at a glance', 'keypress' ); ?>">
	<dl class="kp-cs-results__list">
		<?php if ( '' !== $kp_cs['number'] ) : ?>
			<div class="kp-cs-results__item kp-cs-results__item--result">
				<dt class="kp-cs-results__term"><?php esc_html_e( 'Result', 'keypress' ); ?></dt>
				<dd class="kp-cs-results__value">
					<span class="kp-cs-results__number"><?php echo esc_html( $kp_cs['number'] ); ?></span>
					<?php if ( '' !== $kp_cs['label'] ) : ?>
						<span class="kp-cs-results__label"><?php echo esc_html( $kp_cs['label'] ); ?></span>
					<?php endif; ?>
				</dd>
			</div>
		<?php endif; ?>

		<?php if ( '' !== $kp_cs['industry'] ) : ?>
			<div class="kp-cs-results__item">
				<dt class="kp-cs-results__term"><?php esc_html_e( 'Industry', 'keypress' ); ?></dt>
				<dd class="kp-cs-results__value"><?php echo esc_html( $kp_cs['industry'] ); ?></dd>
			</div>
		<?php endif; ?>

		<?php if ( $kp_cs['technologies'] ) : ?>
			<div class="kp-cs-results__item">
				<dt class="kp-cs-results__term"><?php esc_html_e( 'Technologies', 'keypress' ); ?></dt>
				<dd class="kp-cs-results__value">
					<ul class="kp-cs-tags kp-cs-tags--links">
						<?php foreach ( $kp_cs['technologies'] as $kp_term ) : ?>
							<?php $kp_link = get_term_link( $kp_term ); ?>
							<li>
								<?php if ( is_wp_error( $kp_link ) ) : ?>
									<span class="kp-cs-tags__tag"><?php echo esc_html( $kp_term->name ); ?></span>
								<?php else : ?>
									<a class="kp-cs-tags__tag" href="<?php echo esc_url( $kp_link ); ?>"><?php echo esc_html( $kp_term->name ); ?></a>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</dd>
			</div>
		<?php endif; ?>
	</dl>
</section>
