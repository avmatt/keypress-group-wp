<?php
/**
 * Guided project form (spec 07). Rendered by [kp_project_form].
 *
 * The markup is a complete single-page form: without JavaScript every
 * question is visible and it submits normally (native required/email
 * validation, server-side validation as the backstop). kp-project-form.js
 * turns it into three steps with a progress bar, Back/Next, inline errors
 * and a no-reload submit.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kp_pf_instance = kp_project_form_instance();

$kp_p       = 'kp-pf' . ( $kp_pf_instance > 1 ? '-' . $kp_pf_instance : '' ); // ID prefix.
$kp_choices = kp_project_form_choices();
$kp_flash   = kp_project_form_flash();
$kp_result  = $kp_flash ? $kp_flash['result'] : array();
$kp_data    = $kp_flash && ! empty( $kp_flash['data'] ) ? $kp_flash['data'] : array();
$kp_errors  = ! empty( $kp_result['errors'] ) ? $kp_result['errors'] : array();
$kp_done    = ! empty( $kp_result['ok'] );

// Pre-fill from the link that brought the visitor here, e.g. the
// modernization quiz's "Book a free review" (spec 10):
// ?need=modernize&system=spreadsheets&quiz_score=8. Only known answer codes;
// a page with a query string is its own cache entry.
if ( ! $kp_flash ) {
	foreach ( array( 'need', 'system', 'timeline' ) as $kp_key ) {
		$kp_get = isset( $_GET[ $kp_key ] ) && is_string( $_GET[ $kp_key ] ) ? sanitize_key( wp_unslash( $_GET[ $kp_key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- pre-fill only
		if ( isset( $kp_choices[ $kp_key ][ $kp_get ] ) ) {
			$kp_data[ $kp_key ] = $kp_get;
		}
	}
}
$kp_quiz_score = isset( $_GET['quiz_score'] ) && is_string( $_GET['quiz_score'] ) && ctype_digit( wp_unslash( $_GET['quiz_score'] ) ) ? (int) $_GET['quiz_score'] : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- digits only

$kp_value = function ( $key ) use ( $kp_data ) {
	return isset( $kp_data[ $key ] ) ? (string) $kp_data[ $key ] : '';
};

// The page the form is on (without query string, so it's the same for
// every visitor of a cached page).
$kp_here = is_singular() ? get_permalink() : home_url( '/' );

// Attribution for visitors without JS: UTMs/gclid from this URL only. Pages
// with a query string aren't cached, so this never leaks between visitors;
// landing page and referrer are left to kp-project-form.js for the same
// reason. The script fills all of them from the session's first page view.
$kp_attr     = array_fill_keys( kp_project_form_attribution_keys(), '' );
$kp_has_utms = false;
foreach ( array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid' ) as $kp_key ) {
	if ( isset( $_GET[ $kp_key ] ) && is_string( $_GET[ $kp_key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- attribution only
		$kp_attr[ $kp_key ] = sanitize_text_field( wp_unslash( $_GET[ $kp_key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$kp_has_utms        = true;
	}
}
if ( $kp_has_utms ) {
	$kp_attr['landing_page'] = add_query_arg( array_filter( array_intersect_key( $kp_attr, array_flip( array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid' ) ) ) ), $kp_here );
}

/**
 * Inline error under a field.
 */
$kp_error = function ( $field ) use ( $kp_p, $kp_errors ) {
	$message = isset( $kp_errors[ $field ] ) ? $kp_errors[ $field ] : '';
	printf(
		'<p class="kp-pf__error" id="%1$s-err-%2$s" data-kp-pf-error="%2$s"%3$s>%4$s</p>',
		esc_attr( $kp_p ),
		esc_attr( $field ),
		'' === $message ? ' hidden' : '',
		esc_html( $message )
	);
};

/**
 * A group of option chips (radios).
 */
$kp_chips = function ( $name, $required ) use ( $kp_p, $kp_choices, $kp_value, $kp_errors ) {
	echo '<div class="kp-pf__opts">';
	$first = true;
	foreach ( $kp_choices[ $name ] as $value => $label ) {
		printf(
			'<label class="kp-pf__opt"><input type="radio" name="%1$s" value="%2$s"%3$s%4$s%5$s><span>%6$s</span></label>',
			esc_attr( $name ),
			esc_attr( $value ),
			checked( $kp_value( $name ), $value, false ),
			$required && $first ? ' required' : '',
			$required && isset( $kp_errors[ $name ] ) ? ' aria-invalid="true" aria-describedby="' . esc_attr( $kp_p . '-err-' . $name ) . '"' : '',
			esc_html( $label )
		);
		$first = false;
	}
	echo '</div>';
};

/**
 * aria-invalid / aria-describedby for a text field with a server error.
 */
$kp_invalid = function ( $field ) use ( $kp_p, $kp_errors ) {
	if ( isset( $kp_errors[ $field ] ) ) {
		echo ' aria-invalid="true" aria-describedby="' . esc_attr( $kp_p . '-err-' . $field ) . '"';
	}
};
?>
<div
	class="kp-pf"
	<?php echo 1 === $kp_pf_instance ? 'id="start"' : ''; ?>
	data-kp-pf
	data-after="<?php echo esc_attr( kp_project_form_setting( 'after_submit' ) ); ?>"
	data-token-url="<?php echo esc_url( admin_url( 'admin-ajax.php?action=kp_project_form_token' ) ); ?>"
>
	<form
		class="kp-pf__form"
		method="post"
		action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
		data-hs-do-not-collect="true"
		<?php echo $kp_done ? 'hidden' : ''; ?>
	>
		<input type="hidden" name="action" value="<?php echo esc_attr( KP_PF_ACTION ); ?>">
		<input type="hidden" name="_kpnonce" value="<?php echo esc_attr( wp_create_nonce( KP_PF_ACTION ) ); ?>">
		<?php // Coming back with errors, the answers are already filled in: an immediate resend is not a bot. ?>
		<input type="hidden" name="kp_started" value="<?php echo esc_attr( kp_project_form_started_token( $kp_flash ? time() - KP_PF_MIN_SECONDS : null ) ); ?>">
		<input type="hidden" name="form_id" value="project">
		<?php if ( '' !== $kp_quiz_score ) : ?>
			<input type="hidden" name="quiz_score" value="<?php echo esc_attr( $kp_quiz_score ); ?>">
		<?php endif; ?>
		<input type="hidden" name="page_url" value="<?php echo esc_url( $kp_here ); ?>">
		<?php foreach ( $kp_attr as $kp_key => $kp_val ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $kp_key ); ?>" value="<?php echo esc_attr( $kp_val ); ?>" data-kp-attr>
		<?php endforeach; ?>

		<?php // Honeypot: hidden from people and screen readers; bots fill it in. ?>
		<div class="kp-pf__hp" aria-hidden="true">
			<label>Website <input type="text" name="kp_website" value="" tabindex="-1" autocomplete="off"></label>
		</div>

		<div class="kp-pf__progress" aria-hidden="true" hidden><i></i><i></i><i></i></div>

		<div class="kp-pf__alert" aria-live="polite" data-kp-pf-alert><?php echo ! $kp_done && ! empty( $kp_result['message'] ) ? esc_html( $kp_result['message'] ) : ''; ?></div>

		<fieldset class="kp-pf__step" data-step="1">
			<legend class="kp-pf__legend" tabindex="-1">
				<span class="kp-pf__eyebrow">Step 1 of 3</span>
				<span class="kp-pf__title"><?php echo esc_html( kp_project_form_setting( 'step1_title' ) ); ?></span>
			</legend>
			<?php $kp_chips( 'need', true ); ?>
			<?php $kp_error( 'need' ); ?>
		</fieldset>

		<fieldset class="kp-pf__step" data-step="2">
			<legend class="kp-pf__legend" tabindex="-1">
				<span class="kp-pf__eyebrow">Step 2 of 3</span>
				<span class="kp-pf__title"><?php echo esc_html( kp_project_form_setting( 'step2_title' ) ); ?></span>
			</legend>
			<?php // A question whose options were all removed in Site Options is left out. ?>
			<?php if ( ! empty( $kp_choices['system'] ) ) : ?>
				<fieldset class="kp-pf__group">
					<legend class="kp-pf__label">What runs things today? <span class="kp-pf__optional">(optional)</span></legend>
					<?php $kp_chips( 'system', false ); ?>
				</fieldset>
			<?php endif; ?>
			<?php if ( ! empty( $kp_choices['timeline'] ) ) : ?>
				<fieldset class="kp-pf__group">
					<legend class="kp-pf__label">When would you like to start? <span class="kp-pf__optional">(optional)</span></legend>
					<?php $kp_chips( 'timeline', false ); ?>
				</fieldset>
			<?php endif; ?>
			<div class="kp-pf__field">
				<label class="kp-pf__label" for="<?php echo esc_attr( $kp_p ); ?>-message">Anything else we should know? <span class="kp-pf__optional">(optional)</span></label>
				<textarea id="<?php echo esc_attr( $kp_p ); ?>-message" name="message" rows="2" maxlength="3000"><?php echo esc_textarea( $kp_value( 'message' ) ); ?></textarea>
			</div>
		</fieldset>

		<fieldset class="kp-pf__step" data-step="3">
			<legend class="kp-pf__legend" tabindex="-1">
				<span class="kp-pf__eyebrow">Step 3 of 3</span>
				<span class="kp-pf__title"><?php echo esc_html( kp_project_form_setting( 'step3_title' ) ); ?></span>
			</legend>
			<div class="kp-pf__row">
				<div class="kp-pf__field">
					<label class="kp-pf__label" for="<?php echo esc_attr( $kp_p ); ?>-name">Name</label>
					<input id="<?php echo esc_attr( $kp_p ); ?>-name" type="text" name="name" autocomplete="name" maxlength="120" required value="<?php echo esc_attr( $kp_value( 'name' ) ); ?>"<?php $kp_invalid( 'name' ); ?>>
					<?php $kp_error( 'name' ); ?>
				</div>
				<div class="kp-pf__field">
					<label class="kp-pf__label" for="<?php echo esc_attr( $kp_p ); ?>-company">Company <span class="kp-pf__optional">(optional)</span></label>
					<input id="<?php echo esc_attr( $kp_p ); ?>-company" type="text" name="company" autocomplete="organization" maxlength="160" value="<?php echo esc_attr( $kp_value( 'company' ) ); ?>">
				</div>
			</div>
			<div class="kp-pf__row">
				<div class="kp-pf__field">
					<label class="kp-pf__label" for="<?php echo esc_attr( $kp_p ); ?>-email">Work email</label>
					<input id="<?php echo esc_attr( $kp_p ); ?>-email" type="email" name="email" autocomplete="email" inputmode="email" maxlength="200" required value="<?php echo esc_attr( $kp_value( 'email' ) ); ?>"<?php $kp_invalid( 'email' ); ?>>
					<?php $kp_error( 'email' ); ?>
				</div>
				<div class="kp-pf__field">
					<label class="kp-pf__label" for="<?php echo esc_attr( $kp_p ); ?>-phone">Phone <span class="kp-pf__optional">(optional)</span></label>
					<input id="<?php echo esc_attr( $kp_p ); ?>-phone" type="tel" name="phone" autocomplete="tel" maxlength="40" value="<?php echo esc_attr( $kp_value( 'phone' ) ); ?>">
				</div>
			</div>
		</fieldset>

		<div class="kp-pf__nav">
			<button type="button" class="kp-pf__btn kp-pf__btn--ghost" data-kp-pf-back hidden>Back</button>
			<button type="button" class="kp-pf__btn" data-kp-pf-next hidden>Next</button>
			<button type="submit" class="kp-pf__btn" data-kp-pf-submit><?php echo esc_html( kp_project_form_setting( 'submit_label' ) ); ?></button>
		</div>
	</form>

	<div class="kp-pf__done" data-kp-pf-done <?php echo $kp_done ? '' : 'hidden'; ?>>
		<span class="kp-pf__tick" aria-hidden="true">
			<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
		</span>
		<h2 class="kp-pf__done-title" tabindex="-1"><?php echo esc_html( kp_project_form_setting( 'confirm_heading' ) ); ?></h2>
		<p class="kp-pf__done-text"><?php echo esc_html( kp_project_form_setting( 'confirm_text' ) ); ?></p>
	</div>
</div>
