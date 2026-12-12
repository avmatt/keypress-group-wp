<?php
/**
 * Modernization quiz (spec 10). Rendered by [kp_modernization_quiz].
 *
 * The intro is real HTML. The question and result screens are empty shells
 * that kp-quiz.js fills in; without JavaScript they stay hidden and the
 * intro shows a short message and a link to the Contact page instead of
 * the Start button.
 *
 * Args: entry (page|hero|article|slidein|lp), heading (h1|h2|h3),
 * instant (bool): the hero card (UI refresh A). The eyebrow and heading sit
 * above the screens, the questions use the next heading level down, and
 * kp-quiz.js opens on the first question instead of the Start screen.
 * Without JavaScript the intro's "get in touch" message shows as usual.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kp_config = kp_quiz_config();
$kp_text   = $kp_config['text'];
$kp_id     = 'kp-quiz-' . kp_quiz_instance();
$kp_entry  = isset( $args['entry'] ) && in_array( $args['entry'], kp_quiz_entries(), true ) ? $args['entry'] : 'page';
$kp_h      = isset( $args['heading'] ) && in_array( $args['heading'], array( 'h1', 'h2', 'h3' ), true ) ? $args['heading'] : 'h2';
$kp_count  = count( $kp_config['questions'] );
$kp_instant = ! empty( $args['instant'] );
// In the hero the card heading uses $kp_h; the screens one level below it.
$kp_sh = $kp_instant ? 'h' . min( 6, (int) substr( $kp_h, 1 ) + 1 ) : $kp_h;

$kp_contact = get_page_by_path( 'contact' );
$kp_contact = $kp_contact ? get_permalink( $kp_contact ) : home_url( '/contact/' );
?>
<div class="kp-quiz<?php echo $kp_instant ? ' kp-quiz--hero' : ''; ?>" id="<?php echo esc_attr( $kp_id ); ?>" data-kp-quiz data-entry="<?php echo esc_attr( $kp_entry ); ?>"<?php echo $kp_instant ? ' data-kp-quiz-instant' : ''; ?>>
	<p class="sr-only" aria-live="polite" data-kp-quiz-live></p>

	<?php if ( $kp_instant ) : ?>
		<div class="kp-quiz__head">
			<p class="kp-quiz__eyebrow"><?php echo esc_html( $kp_text['eyebrow'] ); ?></p>
			<<?php echo esc_html( $kp_h ); ?> class="kp-quiz__h kp-quiz__title"><?php echo esc_html( $kp_text['heading'] ); ?></<?php echo esc_html( $kp_h ); ?>>
		</div>
	<?php endif; ?>

	<div class="kp-quiz__screen kp-quiz__intro" data-kp-quiz-screen="intro">
		<?php if ( ! $kp_instant ) : ?>
			<p class="kp-quiz__eyebrow"><?php echo esc_html( $kp_text['eyebrow'] ); ?></p>
			<<?php echo esc_html( $kp_h ); ?> class="kp-quiz__h"><?php echo esc_html( $kp_text['heading'] ); ?></<?php echo esc_html( $kp_h ); ?>>
		<?php endif; ?>
		<p class="kp-quiz__muted"><?php echo esc_html( $kp_text['intro'] ); ?></p>
		<p class="kp-quiz__nojs">
			<?php echo esc_html( $kp_text['nojs'] ); ?>
			<a href="<?php echo esc_url( $kp_contact . '#start' ); ?>"><?php echo kp_with_arrow( $kp_text['nojs_link'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in kp_with_arrow(). ?></a>
		</p>
		<div class="kp-quiz__start">
			<button type="button" class="kp-quiz__btn" data-kp-quiz-start><?php echo esc_html( $kp_text['start'] ); ?></button>
		</div>
	</div>

	<div class="kp-quiz__screen kp-quiz__q" data-kp-quiz-screen="q" hidden>
		<div class="kp-quiz__top">
			<p class="kp-quiz__eyebrow" data-kp-quiz-count></p>
			<button type="button" class="kp-quiz__back" data-kp-quiz-back><?php echo esc_html( $kp_text['back'] ); ?></button>
		</div>
		<div class="kp-quiz__prog" aria-hidden="true"><?php echo str_repeat( '<i></i>', $kp_count ); // phpcs:ignore WordPress.Security.EscapeOutput -- static markup ?></div>
		<<?php echo esc_html( $kp_sh ); ?> class="kp-quiz__h" id="<?php echo esc_attr( $kp_id ); ?>-text" tabindex="-1" data-kp-quiz-text></<?php echo esc_html( $kp_sh ); ?>>
		<div class="kp-quiz__opts" role="group" aria-labelledby="<?php echo esc_attr( $kp_id ); ?>-text" data-kp-quiz-opts></div>
	</div>

	<div class="kp-quiz__screen kp-quiz__r" data-kp-quiz-screen="r" hidden>
		<p class="kp-quiz__eyebrow"><?php echo esc_html( $kp_text['result_label'] ); ?></p>
		<div class="kp-quiz__res-row">
			<div class="kp-quiz__gauge" aria-hidden="true">
				<svg viewBox="0 0 120 70" focusable="false">
					<path class="kp-quiz__g-track" d="M10,62 A50,50 0 0 1 110,62"/>
					<path class="kp-quiz__g-fill" d="M10,62 A50,50 0 0 1 110,62" pathLength="100" data-kp-quiz-arc/>
				</svg>
				<span data-kp-quiz-score>0</span>
			</div>
			<div class="kp-quiz__res-txt">
				<<?php echo esc_html( $kp_sh ); ?> class="kp-quiz__h" tabindex="-1" data-kp-quiz-verdict></<?php echo esc_html( $kp_sh ); ?>>
				<p class="sr-only" data-kp-quiz-score-text></p>
				<p class="kp-quiz__muted" data-kp-quiz-summary></p>
			</div>
		</div>
		<ul class="kp-quiz__flags" data-kp-quiz-flags></ul>
		<div class="kp-quiz__cta">
			<div>
				<b><?php echo esc_html( $kp_text['cta_title'] ); ?></b>
				<span><?php echo esc_html( $kp_text['cta_text'] ); ?></span>
			</div>
			<a class="kp-quiz__btn" href="<?php echo esc_url( kp_quiz_booking_url() ); ?>" data-kp-quiz-book><?php echo esc_html( $kp_text['book'] ); ?></a>
		</div>
		<form class="kp-quiz__mail" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate data-kp-quiz-mail data-hs-do-not-collect="true">
			<?php // Honeypot: hidden from people and screen readers; bots fill it in. ?>
			<div class="kp-quiz__hp" aria-hidden="true">
				<label>Website <input type="text" name="kp_website" value="" tabindex="-1" autocomplete="off"></label>
			</div>
			<div class="kp-quiz__fld">
				<label for="<?php echo esc_attr( $kp_id ); ?>-email"><?php echo esc_html( $kp_text['email_label'] ); ?></label>
				<input id="<?php echo esc_attr( $kp_id ); ?>-email" type="email" name="email" autocomplete="email" inputmode="email" maxlength="200" placeholder="<?php echo esc_attr( $kp_text['email_hint'] ); ?>" aria-describedby="<?php echo esc_attr( $kp_id ); ?>-msg">
			</div>
			<button type="submit" class="kp-quiz__btn kp-quiz__btn--ghost"><?php echo esc_html( $kp_text['send'] ); ?></button>
		</form>
		<p class="kp-quiz__msg" id="<?php echo esc_attr( $kp_id ); ?>-msg" role="status" tabindex="-1" data-kp-quiz-msg></p>
		<div>
			<button type="button" class="kp-quiz__restart" data-kp-quiz-restart><?php echo esc_html( $kp_text['restart'] ); ?></button>
		</div>
	</div>
</div>
