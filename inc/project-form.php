<?php
/**
 * Guided project form (spec 07).
 *
 * Three steps built in the theme (template-parts/project-form.php,
 * assets/js/kp-project-form.js), posted to admin-post.php
 * (action=kp_project_form). Each submission is:
 *
 *  1. saved as a private kp_lead post (always first, so no lead is lost);
 *  2. sent to the HubSpot Forms API v3 with the hubspotutk cookie
 *     (production only by default, see kp_project_form_hubspot_enabled());
 *  3. emailed to the address in Site Options > Project form.
 *
 * Without JavaScript the form is a plain single page with a normal submit.
 * Spam: nonce (refreshed by JS, because cached pages hold stale ones),
 * honeypot and minimum time-to-submit. Past a per-IP limit, leads are still
 * saved but not emailed or sent to HubSpot (one notice email instead).
 * No CAPTCHA.
 *
 * Embed anywhere with [kp_project_form]. The handler is reusable (spec 10):
 * see kp_project_form_save_lead() and the kp_project_form_fields filter.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const KP_PF_ACTION      = 'kp_project_form';
const KP_PF_MIN_SECONDS = 3;   // Faster than this is a bot.
const KP_PF_RATE_LIMIT  = 5;   // Valid submissions per IP sent on normally...
const KP_PF_RATE_WINDOW = 600; // ...per 10 minutes.

/* ---------------------------------------------------------------------------
 * Questions and settings
 * ------------------------------------------------------------------------ */

/**
 * Default answer options: code => label. Used until Site Options > Project
 * form > Answer options is saved.
 *
 * @return array<string, array<string, string>>
 */
function kp_project_form_default_choices() {
	return array(
		'need'     => array(
			'new'       => 'Build new software',
			'modernize' => 'Modernize an existing system',
			'connect'   => 'Connect our systems',
			'reporting' => 'Better reporting',
			'unsure'    => 'Not sure yet',
		),
		'system'   => array(
			'access'       => 'MS Access',
			'dotnet'       => '.NET / SQL Server',
			'spreadsheets' => 'Spreadsheets',
			'other'        => 'Something else',
		),
		'timeline' => array(
			'now'       => 'Right away',
			'quarter'   => 'Next 3 months',
			'exploring' => 'Just exploring',
		),
	);
}

/**
 * The answer options: code => label, per question.
 *
 * Editors manage them in Site Options > Project form > Answer options. The
 * code is fixed when an option is first saved (kp_project_form_fill_codes())
 * and is what analytics get (generate_lead's need); the label is what
 * visitors see and what the lead, email and HubSpot get. So rewording an
 * option keeps reports consistent.
 *
 * Never saved: the defaults. Saved empty: no options, so the question is
 * hidden (except "What can we help with?", which falls back to the defaults
 * because it is required).
 *
 * @return array<string, array<string, string>>
 */
function kp_project_form_choices() {
	static $choices = null;

	if ( null !== $choices ) {
		return $choices;
	}

	$choices = kp_project_form_default_choices();

	foreach ( array_keys( $choices ) as $question ) {
		if ( false === get_option( 'options_kp_pf_' . $question . '_options', false ) || ! function_exists( 'get_field' ) ) {
			continue; // Never saved: defaults.
		}

		$options = array();
		$rows    = get_field( 'kp_pf_' . $question . '_options', 'option' );
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$label = isset( $row['label'] ) ? trim( (string) $row['label'] ) : '';
			$code  = isset( $row['code'] ) ? sanitize_key( $row['code'] ) : '';
			if ( '' !== $label && '' !== $code && ! isset( $options[ $code ] ) ) {
				$options[ $code ] = $label;
			}
		}

		if ( $options || 'need' !== $question ) {
			$choices[ $question ] = $options;
		}
	}

	$choices = apply_filters( 'kp_project_form_choices', $choices );

	return $choices;
}

/**
 * Give every saved answer option a code, once. Runs after Site Options is
 * saved. Existing codes are kept (so rewording a label doesn't change it);
 * new rows get one from their label; a duplicated row gets a new one.
 *
 * @param string|int $post_id ACF post ID being saved.
 */
function kp_project_form_fill_codes( $post_id ) {
	if ( 'options' !== $post_id || ! function_exists( 'get_field' ) ) {
		return;
	}

	foreach ( array_keys( kp_project_form_default_choices() ) as $question ) {
		$field = 'field_kp_pf_' . $question . '_options';
		$rows  = get_field( $field, 'option', false );
		if ( ! is_array( $rows ) || ! $rows ) {
			continue;
		}

		$changed = false;
		$clean   = array();

		// Codes rows already have: the first row with a code keeps it, so a
		// new row can never take (and so change) an existing option's code.
		$used  = array();
		$owner = array();
		foreach ( $rows as $i => $row ) {
			$code = isset( $row['field_kp_pf_opt_code_' . $question] ) ? sanitize_key( $row['field_kp_pf_opt_code_' . $question] ) : '';
			if ( '' !== $code && ! isset( $owner[ $code ] ) ) {
				$owner[ $code ] = $i;
				$used[ $code ]  = true;
			}
		}

		foreach ( $rows as $i => $row ) {
			$label = isset( $row['field_kp_pf_opt_label_' . $question] ) ? (string) $row['field_kp_pf_opt_label_' . $question] : '';
			$code  = isset( $row['field_kp_pf_opt_code_' . $question] ) ? sanitize_key( $row['field_kp_pf_opt_code_' . $question] ) : '';

			if ( '' === $code || $owner[ $code ] !== $i ) {
				$code    = kp_project_form_new_code( $label, $used );
				$changed = true;
			}
			$used[ $code ] = true;

			$clean[] = array(
				'label' => $label,
				'code'  => $code,
			);
		}

		if ( $changed ) {
			update_field( $field, $clean, 'option' );
		}
	}
}
add_action( 'acf/save_post', 'kp_project_form_fill_codes', 20 );

/**
 * Until an answer-option list is saved, show the defaults as rows in Site
 * Options. The Project form shares that page with other groups, so saving
 * any of them saves these too: without this, a save before
 * `wp kp migrate 07` would store empty lists (hiding the step 2 questions)
 * or block on the empty required "need" row.
 *
 * @param mixed $value   Loaded value.
 * @param mixed $post_id ACF post ID.
 * @param array $field   Repeater field.
 * @return mixed
 */
function kp_project_form_load_default_options( $value, $post_id, $field ) {
	if ( 'options' !== $post_id || empty( $field['name'] ) ) {
		return $value;
	}

	$question = preg_replace( '/^kp_pf_(.+)_options$/', '$1', $field['name'] );
	$defaults = kp_project_form_default_choices();

	if ( ! isset( $defaults[ $question ] ) || false !== get_option( 'options_' . $field['name'], false ) ) {
		return $value;
	}

	$rows = array();
	foreach ( $defaults[ $question ] as $code => $label ) {
		$rows[] = array(
			'field_kp_pf_opt_label_' . $question => $label,
			'field_kp_pf_opt_code_' . $question  => $code,
		);
	}

	return $rows;
}
foreach ( array_keys( kp_project_form_default_choices() ) as $kp_pf_question ) {
	add_filter( 'acf/load_value/key=field_kp_pf_' . $kp_pf_question . '_options', 'kp_project_form_load_default_options', 20, 3 );
}
unset( $kp_pf_question );

/**
 * Until "Email new inquiries to" is saved, show the address that is used
 * (the site admin's), so saving Site Options for another reason keeps
 * emails on. Saving it empty on purpose still turns them off.
 *
 * @param mixed $value   Loaded value.
 * @param mixed $post_id ACF post ID.
 * @return mixed
 */
function kp_project_form_load_default_notify_email( $value, $post_id ) {
	if ( 'options' === $post_id && false === get_option( 'options_kp_pf_notify_email', false ) ) {
		return kp_project_form_defaults()['notify_email'];
	}
	return $value;
}
add_filter( 'acf/load_value/key=field_kp_pf_notify_email', 'kp_project_form_load_default_notify_email', 20, 2 );

/**
 * A short code from a label, unique among $used: "Build new software" ->
 * "build-new-software" (max 30 characters), then -2, -3…
 *
 * @param string              $label Option label.
 * @param array<string, bool> $used  Codes taken.
 * @return string
 */
function kp_project_form_new_code( $label, $used ) {
	$base = substr( trim( sanitize_title( $label ), '-' ), 0, 30 );
	$base = '' === $base ? 'option' : rtrim( $base, '-' );
	$code = $base;
	for ( $n = 2; isset( $used[ $code ] ); $n++ ) {
		$code = substr( $base, 0, 26 ) . '-' . $n;
	}
	return sanitize_key( $code );
}

/**
 * Attribution fields captured in hidden inputs.
 *
 * @return string[]
 */
function kp_project_form_attribution_keys() {
	return array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'landing_page', 'referrer' );
}

/**
 * Default settings (Site Options > Project form overrides them).
 *
 * @return array<string, string>
 */
function kp_project_form_defaults() {
	$thanks = get_page_by_path( 'contact-thank-you' );

	return array(
		'step1_title'     => 'What can we help with?',
		'step2_title'     => 'A little context',
		'step3_title'     => 'Where should we reach you?',
		'submit_label'    => 'Request a call',
		'confirm_heading' => "Thanks, we'll be in touch within one business day.",
		'confirm_text'    => 'A U.S.-based engineer will reply.',
		// redirect: go to the thank-you page (keeps a page-view conversion in GTM working);
		// inline: show the confirmation in place, no reload.
		'after_submit'    => 'redirect',
		'thanks_url'      => $thanks ? get_permalink( $thanks ) : home_url( '/contact-thank-you/' ),
		'notify_email'    => get_option( 'admin_email' ),
		'hubspot_portal'  => '9491597',
		'hubspot_form'    => '5da62cb5-180f-4dfb-bab4-ac43d878e0ec',
	);
}

/**
 * A setting from ACF (Site Options), falling back to its default.
 *
 * notify_email is special: saved empty means "no email", so it only falls
 * back when it was never saved.
 *
 * @param string $key Key in kp_project_form_defaults().
 * @return string Unescaped; escape on output.
 */
function kp_project_form_setting( $key ) {
	static $cache = array();

	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}

	$defaults = kp_project_form_defaults();
	$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';

	if ( 'notify_email' === $key ) {
		$raw   = get_option( 'options_kp_pf_notify_email', false );
		$value = false === $raw ? $default : trim( (string) $raw );
	} else {
		$value = function_exists( 'get_field' ) ? get_field( 'kp_pf_' . $key, 'option' ) : '';
		$value = is_string( $value ) ? trim( $value ) : '';
		if ( '' === $value ) {
			$value = $default;
		}
	}

	if ( 'after_submit' === $key && ! in_array( $value, array( 'redirect', 'inline' ), true ) ) {
		$value = 'redirect';
	}

	$cache[ $key ] = $value;

	return $value;
}

/**
 * Send submissions to HubSpot? Only on production by default, so local and
 * staging test submissions never create real contacts. Filterable.
 *
 * @return bool
 */
function kp_project_form_hubspot_enabled() {
	return (bool) apply_filters( 'kp_project_form_send_to_hubspot', 'production' === wp_get_environment_type() );
}

/* ---------------------------------------------------------------------------
 * Lead post type
 * ------------------------------------------------------------------------ */

/**
 * kp_lead: private, visible in wp-admin to Editors and Administrators only
 * (it holds personal data), never created by hand.
 */
function kp_project_form_register_post_type() {
	register_post_type(
		'kp_lead',
		array(
			'labels'          => array(
				'name'          => 'Leads',
				'singular_name' => 'Lead',
				'menu_name'     => 'Leads',
				'all_items'     => 'All leads',
				'edit_item'     => 'Lead',
				'search_items'  => 'Search leads',
				'not_found'     => 'No leads yet.',
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'show_in_rest'    => false,
			'menu_position'   => 26,
			'menu_icon'       => 'dashicons-email-alt',
			'supports'        => array( 'title' ),
			'map_meta_cap'    => true,
			'capability_type' => 'post',
			'capabilities'    => array(
				'create_posts'        => 'do_not_allow',
				'edit_posts'          => 'edit_others_posts',
				'edit_others_posts'   => 'edit_others_posts',
				'edit_private_posts'  => 'edit_others_posts',
				'read_private_posts'  => 'edit_others_posts',
				'publish_posts'       => 'do_not_allow',
				'delete_posts'        => 'delete_others_posts',
				'delete_private_posts' => 'delete_others_posts',
				'delete_others_posts' => 'delete_others_posts',
			),
		)
	);
}
add_action( 'init', 'kp_project_form_register_post_type' );

/**
 * Meta box: every stored field, read-only.
 */
function kp_project_form_lead_meta_box() {
	add_meta_box( 'kp-lead-details', 'Lead details', 'kp_project_form_lead_meta_box_render', 'kp_lead', 'normal', 'high' );
}
add_action( 'add_meta_boxes_kp_lead', 'kp_project_form_lead_meta_box' );

/**
 * Labels for the stored meta, in display order.
 *
 * @return array<string, string>
 */
function kp_project_form_meta_labels() {
	$labels = array(
		'need'           => 'Needs help with',
		'system'         => 'Runs things today on',
		'timeline'       => 'Wants to start',
		'message'        => 'Anything else',
		'name'           => 'Name',
		'company'        => 'Company',
		'email'          => 'Work email',
		'phone'          => 'Phone',
		'form'           => 'Form',
		'page_url'       => 'Submitted on',
		'landing_page'   => 'Landing page',
		'referrer'       => 'Referrer',
		'utm_source'     => 'utm_source',
		'utm_medium'     => 'utm_medium',
		'utm_campaign'   => 'utm_campaign',
		'utm_term'       => 'utm_term',
		'utm_content'    => 'utm_content',
		'gclid'          => 'gclid',
		'hubspot_status' => 'HubSpot',
		'email_status'   => 'Notification email',
	);

	// The quiz (spec 10) adds its fields.
	return apply_filters( 'kp_project_form_meta_labels', $labels );
}

/**
 * @param WP_Post $post Lead.
 */
function kp_project_form_lead_meta_box_render( $post ) {
	echo '<table class="widefat striped"><tbody>';
	foreach ( kp_project_form_meta_labels() as $key => $label ) {
		$value = get_post_meta( $post->ID, 'kp_' . $key, true );
		if ( '' === $value ) {
			continue;
		}
		echo '<tr><th scope="row" style="width:180px">' . esc_html( $label ) . '</th><td>';
		if ( 'email' === $key && is_email( $value ) ) {
			echo '<a href="' . esc_url( 'mailto:' . $value ) . '">' . esc_html( $value ) . '</a>';
		} elseif ( in_array( $key, array( 'page_url', 'landing_page', 'referrer' ), true ) ) {
			echo '<a href="' . esc_url( $value ) . '" rel="noopener noreferrer" target="_blank">' . esc_html( $value ) . '</a>';
		} else {
			echo nl2br( esc_html( $value ) );
		}
		echo '</td></tr>';
	}
	echo '</tbody></table>';
}

/**
 * List table columns.
 *
 * @param string[] $columns Columns.
 * @return string[]
 */
function kp_project_form_lead_columns( $columns ) {
	return array(
		'cb'         => $columns['cb'],
		'title'      => 'Lead',
		'kp_need'    => 'Needs help with',
		'kp_email'   => 'Email',
		'kp_source'  => 'Source',
		'kp_hubspot' => 'HubSpot',
		'date'       => $columns['date'],
	);
}
add_filter( 'manage_kp_lead_posts_columns', 'kp_project_form_lead_columns' );

/**
 * @param string $column  Column key.
 * @param int    $post_id Lead ID.
 */
function kp_project_form_lead_column( $column, $post_id ) {
	switch ( $column ) {
		case 'kp_need':
			echo esc_html( get_post_meta( $post_id, 'kp_need', true ) );
			break;
		case 'kp_email':
			echo esc_html( get_post_meta( $post_id, 'kp_email', true ) );
			break;
		case 'kp_source':
			$source = get_post_meta( $post_id, 'kp_utm_source', true );
			if ( get_post_meta( $post_id, 'kp_gclid', true ) ) {
				$source = $source ? $source . ' (gclid)' : 'Google Ads (gclid)';
			}
			echo esc_html( $source ? $source : '—' );
			break;
		case 'kp_hubspot':
			echo esc_html( get_post_meta( $post_id, 'kp_hubspot_status', true ) );
			break;
	}
}
add_action( 'manage_kp_lead_posts_custom_column', 'kp_project_form_lead_column', 10, 2 );

/* ---------------------------------------------------------------------------
 * Shortcode and assets
 * ------------------------------------------------------------------------ */

function kp_project_form_register_assets() {
	$uri = get_stylesheet_directory_uri();

	wp_register_style( 'kp-project-form', $uri . '/assets/css/kp-project-form.css', array( 'kp-style' ), kp_asset_version( 'assets/css/kp-project-form.css' ) );
	wp_register_script(
		'kp-project-form',
		$uri . '/assets/js/kp-project-form.js',
		array(),
		kp_asset_version( 'assets/js/kp-project-form.js' ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	// Remembers UTMs/gclid, landing page and referrer for the session, on every
	// page, so they survive navigating to the form.
	wp_enqueue_script(
		'kp-attribution',
		$uri . '/assets/js/kp-attribution.js',
		array(),
		kp_asset_version( 'assets/js/kp-attribution.js' ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	// Load the stylesheet in <head> on pages that contain the form.
	if ( is_singular() ) {
		$post = get_post( get_queried_object_id() );
		if ( $post && has_shortcode( $post->post_content, 'kp_project_form' ) ) {
			wp_enqueue_style( 'kp-project-form' );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'kp_project_form_register_assets', 20 );

/**
 * Count forms rendered on this page (the first one gets id="start").
 *
 * @return int 1 for the first.
 */
function kp_project_form_instance() {
	static $count = 0;
	return ++$count;
}

/**
 * [kp_project_form]
 *
 * @return string
 */
function kp_project_form_shortcode() {
	wp_enqueue_style( 'kp-project-form' );
	wp_enqueue_script( 'kp-project-form' );

	ob_start();
	get_template_part( 'template-parts/project-form' );
	return ob_get_clean();
}
add_shortcode( 'kp_project_form', 'kp_project_form_shortcode' );

/**
 * Signed start time for the time-to-submit check: "timestamp.signature".
 *
 * @param int|null $time Unix time; now by default.
 * @return string
 */
function kp_project_form_started_token( $time = null ) {
	$time = null === $time ? time() : (int) $time;
	return $time . '.' . substr( wp_hash( 'kp_pf_started|' . $time, 'nonce' ), 0, 16 );
}

/**
 * Seconds since a started token was issued, or null if it is invalid.
 *
 * @param string $token Token from kp_project_form_started_token().
 * @return int|null
 */
function kp_project_form_elapsed( $token ) {
	$parts = explode( '.', (string) $token );
	if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) ) {
		return null;
	}
	if ( ! hash_equals( kp_project_form_started_token( (int) $parts[0] ), (string) $token ) ) {
		return null;
	}
	return time() - (int) $parts[0];
}

/**
 * admin-ajax: a fresh nonce and start token. Pages (and their nonces) are
 * cached by W3 Total Cache, so the form asks for these when someone starts
 * filling it in.
 */
function kp_project_form_token() {
	nocache_headers();
	wp_send_json(
		array(
			'nonce'   => wp_create_nonce( KP_PF_ACTION ),
			'started' => kp_project_form_started_token(),
		)
	);
}
add_action( 'wp_ajax_kp_project_form_token', 'kp_project_form_token' );
add_action( 'wp_ajax_nopriv_kp_project_form_token', 'kp_project_form_token' );

/* ---------------------------------------------------------------------------
 * Submission
 * ------------------------------------------------------------------------ */

/**
 * Read and sanitize the posted fields.
 *
 * @param array $post Raw $_POST (unslashed).
 * @return array<string, string>
 */
function kp_project_form_read( $post ) {
	$text = function ( $key, $max = 200 ) use ( $post ) {
		$value = isset( $post[ $key ] ) && is_string( $post[ $key ] ) ? sanitize_text_field( $post[ $key ] ) : '';
		return mb_substr( $value, 0, $max );
	};

	$choices = kp_project_form_choices();
	$data    = array();

	foreach ( $choices as $key => $options ) {
		$value        = $text( $key, 40 );
		$data[ $key ] = isset( $options[ $value ] ) ? $value : '';
	}

	$data['message'] = isset( $post['message'] ) && is_string( $post['message'] ) ? mb_substr( sanitize_textarea_field( $post['message'] ), 0, 3000 ) : '';
	$data['name']    = $text( 'name', 120 );
	$data['company'] = $text( 'company', 160 );
	$data['email']   = mb_substr( sanitize_email( isset( $post['email'] ) && is_string( $post['email'] ) ? $post['email'] : '' ), 0, 200 );
	$data['phone']   = $text( 'phone', 40 );

	// URLs: not sanitize_text_field(), which strips %20 and other encoded characters.
	$url = function ( $key ) use ( $post ) {
		$value = isset( $post[ $key ] ) && is_string( $post[ $key ] ) ? trim( $post[ $key ] ) : '';
		return esc_url_raw( mb_substr( $value, 0, 1000 ), array( 'http', 'https' ) );
	};

	foreach ( kp_project_form_attribution_keys() as $key ) {
		$data[ $key ] = in_array( $key, array( 'landing_page', 'referrer' ), true ) ? $url( $key ) : $text( $key, 500 );
	}

	// Score from the modernization quiz (spec 10), when its "Book a free
	// review" link brought the visitor here.
	$score              = $text( 'quiz_score', 3 );
	$data['quiz_score'] = '' !== $score && ctype_digit( $score ) && function_exists( 'kp_quiz_describe_score' ) ? kp_quiz_describe_score( (int) $score ) : '';

	$data['page_url'] = $url( 'page_url' );
	$data['form']     = sanitize_key( $text( 'form_id', 40 ) );
	if ( '' === $data['form'] ) {
		$data['form'] = 'project';
	}

	return $data;
}

/**
 * Validate. Plain-language messages, keyed by field.
 *
 * @param array $data From kp_project_form_read().
 * @return array<string, string> Empty when valid.
 */
function kp_project_form_validate( $data ) {
	$errors = array();

	if ( '' === $data['need'] ) {
		$errors['need'] = 'Choose what we can help with.';
	}
	if ( '' === $data['name'] ) {
		$errors['name'] = 'Add your name so we know who to ask for.';
	}
	if ( ! is_email( $data['email'] ) ) {
		$errors['email'] = 'Add a valid work email so we can reply, like name@company.com.';
	}

	return $errors;
}

/**
 * Human label for a choice value.
 *
 * @param string $question need|system|timeline.
 * @param string $value    Value.
 * @return string
 */
function kp_project_form_label( $question, $value ) {
	$choices = kp_project_form_choices();
	return isset( $choices[ $question ][ $value ] ) ? $choices[ $question ][ $value ] : '';
}

/**
 * Save a lead as a private kp_lead post. Reusable by other forms (spec 10):
 * pass the same keys as kp_project_form_read(); choice values are stored as
 * their labels. Optional: `title` replaces the "Name (Company)" title and
 * `summary` the answer summary; neither is stored as a field.
 *
 * @param array $data Sanitized fields.
 * @return int|WP_Error Post ID.
 */
function kp_project_form_save_lead( $data ) {
	$title = isset( $data['title'] ) ? $data['title'] : $data['name'] . ( '' !== $data['company'] ? ' (' . $data['company'] . ')' : '' );

	$post_id = wp_insert_post(
		array(
			'post_type'   => 'kp_lead',
			'post_status' => 'private',
			'post_title'  => $title,
			'post_author' => 0,
		),
		true
	);

	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}

	foreach ( $data as $key => $value ) {
		if ( in_array( $key, array( 'title', 'summary' ), true ) ) {
			continue;
		}
		if ( isset( kp_project_form_choices()[ $key ] ) ) {
			$value = kp_project_form_label( $key, $value );
		}
		if ( '' !== $value ) {
			update_post_meta( $post_id, 'kp_' . $key, wp_slash( $value ) );
		}
	}

	return $post_id;
}

/**
 * Plain-text summary of the answers (email body and HubSpot's
 * "How can we help?" field).
 *
 * @param array $data Sanitized fields.
 * @return string
 */
function kp_project_form_summary( $data ) {
	if ( isset( $data['summary'] ) ) {
		return $data['summary']; // Another form's own summary (the quiz).
	}

	$lines = array(
		'Needs help with: ' . kp_project_form_label( 'need', $data['need'] ),
	);
	if ( '' !== $data['system'] ) {
		$lines[] = 'Runs things today on: ' . kp_project_form_label( 'system', $data['system'] );
	}
	if ( '' !== $data['timeline'] ) {
		$lines[] = 'Wants to start: ' . kp_project_form_label( 'timeline', $data['timeline'] );
	}
	if ( ! empty( $data['quiz_score'] ) ) {
		$lines[] = 'Modernization quiz: ' . $data['quiz_score'];
	}
	if ( '' !== $data['message'] ) {
		$lines[] = "Anything else:\n" . $data['message'];
	}
	return implode( "\n", $lines );
}

/**
 * Send to the HubSpot Forms API v3 (no API key needed for this endpoint).
 *
 * The form's fields: firstname, lastname, company, email, phone,
 * project_details. The name is split on the first space. Last name, company
 * and "How can we help?" must not be required in HubSpot (see DEPLOY.md).
 *
 * @param array $data Sanitized fields.
 * @return string Status for the lead: "sent", "skipped (…)" or "error: …".
 */
function kp_project_form_send_hubspot( $data ) {
	if ( ! kp_project_form_hubspot_enabled() ) {
		return 'skipped (not production)';
	}

	$portal = preg_replace( '/\D/', '', kp_project_form_setting( 'hubspot_portal' ) );
	$form   = preg_replace( '/[^a-f0-9-]/i', '', kp_project_form_setting( 'hubspot_form' ) );
	if ( '' === $portal || '' === $form ) {
		return 'skipped (no HubSpot form set)';
	}

	$name  = preg_split( '/\s+/', trim( $data['name'] ), 2 );
	$given = array(
		'firstname'       => $name[0],
		'lastname'        => isset( $name[1] ) ? $name[1] : '',
		'email'           => $data['email'],
		'company'         => $data['company'],
		'phone'           => $data['phone'],
		'project_details' => kp_project_form_summary( $data ),
	);

	$fields = array();
	foreach ( $given as $field => $value ) {
		if ( '' !== $value ) {
			$fields[] = array(
				'objectTypeId' => '0-1',
				'name'         => $field,
				'value'        => $value,
			);
		}
	}

	$context = array(
		'pageUri'  => $data['page_url'] ? $data['page_url'] : home_url( '/' ),
		'pageName' => 'quiz' === $data['form'] ? 'Modernization quiz' : 'Project form',
	);
	if ( ! empty( $_COOKIE['hubspotutk'] ) && preg_match( '/^[a-f0-9]{32}$/i', wp_unslash( $_COOKIE['hubspotutk'] ) ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- validated by the pattern
		$context['hutk'] = wp_unslash( $_COOKIE['hubspotutk'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	}
	$ip = kp_project_form_ip();
	if ( $ip ) {
		$context['ipAddress'] = $ip;
	}

	$response = wp_remote_post(
		'https://api.hsforms.com/submissions/v3/integration/submit/' . rawurlencode( $portal ) . '/' . rawurlencode( $form ),
		array(
			'timeout' => 8,
			'headers' => array( 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode(
				array(
					'submittedAt' => (string) round( microtime( true ) * 1000 ),
					'fields'      => $fields,
					'context'     => $context,
				)
			),
		)
	);

	if ( is_wp_error( $response ) ) {
		return 'error: ' . $response->get_error_message();
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( $code >= 200 && $code < 300 ) {
		return 'sent';
	}

	$body    = json_decode( wp_remote_retrieve_body( $response ), true );
	$message = '';
	if ( is_array( $body ) && ! empty( $body['errors'] ) ) {
		$message = implode( '; ', wp_list_pluck( $body['errors'], 'message' ) );
	} elseif ( is_array( $body ) && ! empty( $body['message'] ) ) {
		$message = $body['message'];
	}

	return 'error: HTTP ' . $code . ( $message ? ' ' . mb_substr( $message, 0, 300 ) : '' );
}

/**
 * Notification email: "New project inquiry: {need} ({company})".
 *
 * @param array $data    Sanitized fields.
 * @param int   $lead_id Lead post ID.
 * @return string Status for the lead.
 */
function kp_project_form_send_email( $data, $lead_id ) {
	$to = array_filter( array_map( 'trim', explode( ',', kp_project_form_setting( 'notify_email' ) ) ), 'is_email' );
	if ( empty( $to ) ) {
		return 'off (no address set)';
	}

	$subject = sprintf(
		'New project inquiry: %s (%s)',
		kp_project_form_label( 'need', $data['need'] ),
		'' !== $data['company'] ? $data['company'] : $data['name']
	);

	$body   = array();
	$body[] = kp_project_form_summary( $data );
	$body[] = '';
	$body[] = 'Name: ' . $data['name'];
	$body[] = 'Company: ' . ( '' !== $data['company'] ? $data['company'] : '—' );
	$body[] = 'Email: ' . $data['email'];
	$body[] = 'Phone: ' . ( '' !== $data['phone'] ? $data['phone'] : '—' );
	$body[] = '';
	$body[] = 'Submitted on: ' . $data['page_url'];
	foreach ( kp_project_form_attribution_keys() as $key ) {
		if ( '' !== $data[ $key ] ) {
			$body[] = $key . ': ' . $data[ $key ];
		}
	}
	$body[] = '';
	$body[] = 'Lead in WordPress: ' . admin_url( 'post.php?post=' . (int) $lead_id . '&action=edit' );

	// Name and email are sanitized single-line values, so no header injection.
	$headers = array( 'Reply-To: ' . str_replace( array( '"', '<', '>' ), '', $data['name'] ) . ' <' . $data['email'] . '>' );

	return wp_mail( $to, $subject, implode( "\n", $body ), $headers ) ? 'sent to ' . implode( ', ', $to ) : 'failed';
}

/**
 * Over the rate limit: one email per IP and window saying leads are being
 * held, instead of one email per lead (so a flood can't fill the inbox).
 *
 * @param int $lead_id Held lead.
 * @return string Status for the lead.
 */
function kp_project_form_send_held_notice( $lead_id ) {
	$key = 'kp_pf_held_' . md5( kp_project_form_ip() );
	if ( get_transient( $key ) ) {
		return 'held (rate limit): not emailed, notice already sent';
	}
	set_transient( $key, 1, KP_PF_RATE_WINDOW );

	$to = array_filter( array_map( 'trim', explode( ',', kp_project_form_setting( 'notify_email' ) ) ), 'is_email' );
	if ( empty( $to ) ) {
		return 'held (rate limit): not emailed (no address set)';
	}

	$body = sprintf(
		"More than %d project inquiries came from one IP address within %d minutes, so the rest are saved but not emailed or sent to HubSpot.\n\nReview them under Leads (look for \"held\" in the HubSpot column):\n%s\n\nThe first held lead: %s",
		KP_PF_RATE_LIMIT,
		(int) ( KP_PF_RATE_WINDOW / 60 ),
		admin_url( 'edit.php?post_type=kp_lead' ),
		admin_url( 'post.php?post=' . (int) $lead_id . '&action=edit' )
	);

	return wp_mail( $to, 'Project inquiries held: check Leads', $body ) ? 'held (rate limit): notice emailed' : 'held (rate limit): notice failed';
}

/**
 * Visitor IP for the rate limit and HubSpot context (REMOTE_ADDR only;
 * forwarded headers can be spoofed).
 *
 * @return string
 */
function kp_project_form_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
}

/**
 * Is this IP over the rate limit? Counts the attempt.
 *
 * @return bool
 */
function kp_project_form_rate_limited() {
	$ip = kp_project_form_ip();
	if ( '' === $ip ) {
		return false;
	}
	$key   = 'kp_pf_rate_' . md5( $ip );
	$count = (int) get_transient( $key );
	set_transient( $key, $count + 1, KP_PF_RATE_WINDOW );
	return $count >= KP_PF_RATE_LIMIT;
}

/**
 * admin-post.php?action=kp_project_form
 *
 * JS posts with kp_ajax=1 and gets JSON; without JS it is a normal form post
 * that ends in a redirect.
 */
function kp_project_form_handle() {
	$post = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification -- verified below
	$ajax = ! empty( $post['kp_ajax'] );
	$back = isset( $post['page_url'] ) && is_string( $post['page_url'] ) ? wp_validate_redirect( esc_url_raw( $post['page_url'] ), home_url( '/' ) ) : home_url( '/' );

	// Honeypot or too fast: a bot. Pretend it worked, store nothing.
	$elapsed = kp_project_form_elapsed( isset( $post['kp_started'] ) && is_string( $post['kp_started'] ) ? $post['kp_started'] : '' );
	$is_bot  = ( isset( $post['kp_website'] ) && '' !== $post['kp_website'] ) || ( null !== $elapsed && $elapsed < KP_PF_MIN_SECONDS );
	if ( $is_bot ) {
		kp_project_form_respond( $ajax, $back, array( 'ok' => true ) );
	}

	$data = kp_project_form_read( $post );

	if ( ! isset( $post['_kpnonce'] ) || ! is_string( $post['_kpnonce'] ) || ! wp_verify_nonce( $post['_kpnonce'], KP_PF_ACTION ) ) {
		kp_project_form_respond(
			$ajax,
			$back,
			array(
				'ok'      => false,
				'code'    => 'expired',
				'message' => 'This page was open too long and the form expired. Please send it again.',
			),
			403,
			$data
		);
	}

	$errors = kp_project_form_validate( $data );

	if ( $errors ) {
		$message = isset( $errors['need'] ) && 1 === count( $errors )
			? $errors['need']
			: 'Add your name and a valid work email so we can reply.';
		kp_project_form_respond(
			$ajax,
			$back,
			array(
				'ok'      => false,
				'code'    => 'invalid',
				'message' => $message,
				'errors'  => $errors,
			),
			422,
			$data
		);
	}

	$lead_id = kp_project_form_save_lead( $data );
	if ( is_wp_error( $lead_id ) ) {
		// Still try to get the lead to someone.
		$lead_id = 0;
	}

	// Over the rate limit (valid submissions only): never drop the lead
	// (visitors can share an IP behind an office NAT or a proxy). Keep it,
	// hold the HubSpot and email sends, and tell the inbox once per window.
	if ( $lead_id && kp_project_form_rate_limited() ) {
		$hubspot = 'held (rate limit): not sent';
		$email   = kp_project_form_send_held_notice( $lead_id );
	} else {
		$hubspot = kp_project_form_send_hubspot( $data );
		$email   = kp_project_form_send_email( $data, $lead_id );
	}

	if ( $lead_id ) {
		update_post_meta( $lead_id, 'kp_hubspot_status', $hubspot );
		update_post_meta( $lead_id, 'kp_email_status', $email );
	}

	if ( ! $lead_id && 0 !== strpos( $hubspot, 'sent' ) && 0 !== strpos( $email, 'sent' ) ) {
		kp_project_form_respond(
			$ajax,
			$back,
			array(
				'ok'      => false,
				'code'    => 'server',
				'message' => "Sorry, we couldn't send that. Please call us at 1-855-574-7687 or email us.",
			),
			500,
			$data
		);
	}

	do_action( 'kp_project_form_submitted', $lead_id, $data );

	$redirect = 'redirect' === kp_project_form_setting( 'after_submit' ) ? kp_project_form_setting( 'thanks_url' ) : '';

	kp_project_form_respond(
		$ajax,
		$back,
		array(
			'ok'       => true,
			'need'     => $data['need'],
			'redirect' => $redirect ? esc_url_raw( $redirect ) : '',
		)
	);
}
add_action( 'admin_post_' . KP_PF_ACTION, 'kp_project_form_handle' );
add_action( 'admin_post_nopriv_' . KP_PF_ACTION, 'kp_project_form_handle' );

/**
 * Finish the request: JSON for JS, a redirect without JS.
 *
 * Without JS, errors and the inline confirmation go back to the form page
 * with ?kp_pf=<token>#start; the token points to a short-lived transient with
 * the result and the answers, so the form can show the errors and keep them.
 *
 * @param bool  $ajax   JS request.
 * @param string $back  Form page URL.
 * @param array $result ok, code, message, errors, need, redirect.
 * @param int   $status HTTP status for JSON.
 * @param array $data   Sanitized answers to refill (errors only).
 */
function kp_project_form_respond( $ajax, $back, $result, $status = 200, $data = array() ) {
	if ( $ajax ) {
		wp_send_json( $result, $status );
	}

	if ( ! empty( $result['ok'] ) && ! empty( $result['redirect'] ) ) {
		// A thank-you URL on a host WordPress doesn't allow would send
		// wp_safe_redirect() to wp-admin: show the confirmation in place instead.
		$target = wp_validate_redirect( $result['redirect'], '' );
		if ( '' !== $target ) {
			wp_safe_redirect( $target, 303 );
			exit;
		}
	}

	$token = wp_generate_password( 20, false );
	set_transient(
		'kp_pf_' . $token,
		array(
			'result' => $result,
			'data'   => $data,
		),
		10 * MINUTE_IN_SECONDS
	);

	wp_safe_redirect( add_query_arg( 'kp_pf', $token, remove_query_arg( 'kp_pf', $back ) ) . '#start', 303 );
	exit;
}

/**
 * The no-JS result for this page view, if any (see kp_project_form_respond()).
 *
 * @return array{result: array, data: array}|null
 */
function kp_project_form_flash() {
	static $flash = false;

	if ( false !== $flash ) {
		return $flash;
	}

	$flash = null;
	$token = isset( $_GET['kp_pf'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', wp_unslash( $_GET['kp_pf'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- read-only lookup, sanitized by the pattern
	if ( '' !== $token ) {
		$stored = get_transient( 'kp_pf_' . $token );
		if ( is_array( $stored ) ) {
			delete_transient( 'kp_pf_' . $token );
			$flash = $stored;
		}
	}

	return $flash;
}

/**
 * Never cache a page showing a no-JS form result.
 */
function kp_project_form_nocache_flash() {
	if ( isset( $_GET['kp_pf'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
	}
}
add_action( 'template_redirect', 'kp_project_form_nocache_flash' );
