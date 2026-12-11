<?php
/**
 * Proof bar (spec 05): up to four facts, each an icon, a bold title and an
 * optional line under it. A number in the title counts up once when the bar
 * comes into view (assets/js/kp-countup.js).
 *
 * The HTML holds the final numbers, so search engines, screen readers and
 * visitors without JavaScript get them as-is. The visible number is
 * aria-hidden (it shows 0, 1, 2… while counting); screen readers get the
 * final value from the visually hidden copy.
 *
 * Items come from Site proof in wp-admin (kp_proof_bar_items()).
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kp_items = kp_proof_bar_items();

if ( empty( $kp_items ) ) {
	return;
}

// Included outside the home page (e.g. spec 09 landing pages): make sure the
// styles and script load. Both are no-ops when already enqueued.
wp_enqueue_style( 'kp-proof-bar' );
wp_enqueue_script( 'kp-countup' );
?>
<section class="kp-proof alignfull" aria-label="<?php esc_attr_e( 'Keypress at a glance', 'keypress' ); ?>">
	<ul class="kp-proof__list" data-kp-countup>
		<?php foreach ( $kp_items as $kp_item ) : ?>
			<li class="kp-proof__item">
				<?php
				$kp_icon = kp_proof_bar_icon( $kp_item['icon'] );
				if ( $kp_icon ) :
					?>
					<span class="kp-proof__icon"><?php echo $kp_icon; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG from kp_proof_bar_icons() ?></span>
				<?php endif; ?>
				<span class="kp-proof__text">
					<span class="kp-proof__title">
						<?php
						if ( '' !== $kp_item['number'] ) :
							$kp_final = $kp_item['prefix'] . kp_proof_bar_format_number( $kp_item['number'] ) . $kp_item['suffix'];
							?>
							<span
								class="kp-proof__num"
								aria-hidden="true"
								data-kp-count-to="<?php echo esc_attr( $kp_item['number'] ); ?>"
								data-kp-count-prefix="<?php echo esc_attr( $kp_item['prefix'] ); ?>"
								data-kp-count-suffix="<?php echo esc_attr( $kp_item['suffix'] ); ?>"
							><?php echo esc_html( $kp_final ); ?></span><span class="sr-only"><?php echo esc_html( $kp_final ); ?></span>
						<?php endif; ?>
						<?php echo esc_html( $kp_item['title'] ); ?>
					</span>
					<?php if ( '' !== $kp_item['subtitle'] ) : ?>
						<span class="kp-proof__sub"><?php echo esc_html( $kp_item['subtitle'] ); ?></span>
					<?php endif; ?>
				</span>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
