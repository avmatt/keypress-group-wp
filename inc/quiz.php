<?php
/**
 * "Is it time to modernize?" quiz (spec 10).
 *
 * - Content and scoring: defaults in inc/quiz-config.php, wording and
 *   points editable in Site Options > Modernization quiz
 *   (inc/quiz-settings.php); read both with kp_quiz_config().
 * - Markup: template-parts/quiz.php, placed with [kp_modernization_quiz]
 *   (or the "Modernization quiz" block pattern). Behaviour:
 *   assets/js/kp-quiz.js, which plays the three screens in the browser.
 * - "Email me this result" posts to admin-post.php?action=kp_quiz. It reuses
 *   the spec 07 lead handling (inc/project-form.php): a kp_lead post with
 *   source "Quiz", HubSpot (production only) and the notification address
 *   from Site Options > Project form. The visitor gets an HTML email.
 * - Every completed quiz adds 1 to an anonymous counter per verdict
 *   (options kp_quiz_count_{verdict}); see Leads > Quiz results.
 *
 * Spam: nonce (fetched by JS, because pages are cached), honeypot, minimum
 * time since the quiz started and at most 5 emailed results per IP per hour.
 * The score is always recomputed here from the answers.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const KP_QUIZ_ACTION      = 'kp_quiz';
const KP_QUIZ_RATE_LIMIT  = 5;              // Emailed results per IP...
const KP_QUIZ_RATE_WINDOW = HOUR_IN_SECONDS; // ...per hour.
const KP_QUIZ_COUNT_LIMIT = 30;             // Counted completions per IP per hour.

/* ---------------------------------------------------------------------------
 * Config and scoring
 * ------------------------------------------------------------------------ */

/**
 * The quiz content (inc/quiz-config.php), filterable with kp_quiz_config.
 *
 * @return array
 */
function kp_quiz_config() {
	static $config = null;

	if ( null === $config ) {
		$config = apply_filters( 'kp_quiz_config', kp_quiz_apply_settings( kp_quiz_defaults() ) );
	}

	return $config;
}

/**
 * The defaults in inc/quiz-config.php, before Site Options.
 *
 * @return array
 */
function kp_quiz_defaults() {
	static $defaults = null;

	if ( null === $defaults ) {
		$defaults = require get_stylesheet_directory() . '/inc/quiz-config.php';
	}

	return $defaults;
}

/**
 * Entry points, for analytics (kp_quiz_start { entry }).
 *
 * @return string[]
 */
function kp_quiz_entries() {
	return array( 'page', 'hero', 'article', 'slidein', 'lp' );
}

/**
 * Highest possible score.
 *
 * @return int
 */
function kp_quiz_max_score() {
	$max = 0;
	foreach ( kp_quiz_config()['questions'] as $question ) {
		$max += max( wp_list_pluck( $question['answers'], 'points' ) );
	}
	return (int) $max;
}

/**
 * Parse posted answers ("0,2,1,1,0,2": answer positions per question).
 *
 * @param mixed $raw Posted value.
 * @return int[]|null Null unless every question has a valid answer.
 */
function kp_quiz_parse_answers( $raw ) {
	if ( ! is_string( $raw ) || ! preg_match( '/^\d+(,\d+)*$/', $raw ) ) {
		return null;
	}

	$questions = kp_quiz_config()['questions'];
	$answers   = array_map( 'intval', explode( ',', $raw ) );

	if ( count( $answers ) !== count( $questions ) ) {
		return null;
	}

	foreach ( $answers as $i => $answer ) {
		if ( ! isset( $questions[ $i ]['answers'][ $answer ] ) ) {
			return null;
		}
	}

	return $answers;
}

/**
 * Verdict key for a score.
 *
 * @param int $score Score.
 * @return string Key in the config's results.
 */
function kp_quiz_verdict_key( $score ) {
	$results = kp_quiz_config()['results'];
	foreach ( $results as $key => $result ) {
		if ( $score <= (int) $result['max'] ) {
			return $key;
		}
	}
	return (string) array_key_last( $results );
}

/**
 * Score a set of answers, exactly like kp-quiz.js.
 *
 * @param int[] $answers From kp_quiz_parse_answers().
 * @return array{score:int, max:int, pct:int, verdict:string, flags:array, system:string}
 */
function kp_quiz_score( $answers ) {
	$questions = kp_quiz_config()['questions'];
	$score     = 0;
	$flagged   = array();
	$system    = '';

	foreach ( $answers as $i => $k ) {
		$answer = $questions[ $i ]['answers'][ $k ];
		$points = (int) $answer['points'];
		$score += $points;
		if ( $points > 0 ) {
			$flagged[] = array(
				'key'    => $questions[ $i ]['key'],
				'points' => $points,
				'order'  => $i,
			);
		}
		if ( ! empty( $answer['system'] ) ) {
			$system = $answer['system'];
		}
	}

	// Highest points first; ties keep question order (JS sort is stable too).
	usort(
		$flagged,
		function ( $a, $b ) {
			return $b['points'] - $a['points'] ?: $a['order'] - $b['order'];
		}
	);

	$max = kp_quiz_max_score();

	return array(
		'score'   => $score,
		'max'     => $max,
		'pct'     => $max ? (int) round( $score / $max * 100 ) : 0,
		'verdict' => kp_quiz_verdict_key( $score ),
		'flags'   => array_slice( $flagged, 0, 3 ),
		'system'  => $system,
	);
}

/**
 * A score as people read it: "8 of 12 (67/100): It is time to modernize".
 * Used by the project form when the booking link passes quiz_score.
 *
 * @param int $score Score.
 * @return string Empty when out of range.
 */
function kp_quiz_describe_score( $score ) {
	$max = kp_quiz_max_score();
	if ( $score < 0 || $score > $max ) {
		return '';
	}
	$band = kp_quiz_config()['results'][ kp_quiz_verdict_key( $score ) ];
	return sprintf( '%d of %d (%d/100): %s', $score, $max, $max ? round( $score / $max * 100 ) : 0, $band['verdict'] );
}

/**
 * Flags to show for a result: label, text and whether it's "high".
 *
 * @param array $result From kp_quiz_score().
 * @return array<int, array{label:string, text:string, high:bool}>
 */
function kp_quiz_flag_rows( $result ) {
	$config = kp_quiz_config();
	$rows   = array();

	foreach ( $result['flags'] as $flag ) {
		if ( isset( $config['flags'][ $flag['key'] ] ) ) {
			$rows[] = array(
				'label' => $config['flags'][ $flag['key'] ]['label'],
				'text'  => $config['flags'][ $flag['key'] ]['text'],
				'high'  => 2 === $flag['points'],
			);
		}
	}

	if ( ! $rows ) {
		$rows[] = array(
			'label' => $config['all_clear']['label'],
			'text'  => $config['all_clear']['text'],
			'high'  => false,
		);
	}

	return $rows;
}

/**
 * "Book a free review" link. With a result, adds what the project form
 * (spec 07) can pre-fill: need=modernize, system and quiz_score.
 *
 * @param array|null $result From kp_quiz_score().
 * @return string Unescaped URL.
 */
function kp_quiz_booking_url( $result = null ) {
	$url = trim( (string) kp_quiz_config()['booking_url'] );

	if ( '' === $url ) {
		$contact = get_page_by_path( 'contact' );
		$url     = ( $contact ? get_permalink( $contact ) : home_url( '/contact/' ) ) . '#start';
	}

	if ( null === $result ) {
		return $url;
	}

	$hash = '';
	if ( false !== strpos( $url, '#' ) ) {
		list( $url, $hash ) = explode( '#', $url, 2 );
		$hash               = '#' . $hash;
	}

	$args = array(
		'need'       => 'modernize',
		'quiz_score' => $result['score'],
	);
	if ( '' !== $result['system'] ) {
		$args['system'] = $result['system'];
	}

	return add_query_arg( $args, $url ) . $hash;
}

/* ---------------------------------------------------------------------------
 * Assets, shortcode and block pattern
 * ------------------------------------------------------------------------ */

function kp_quiz_register_assets() {
	$uri = get_stylesheet_directory_uri();

	wp_register_style( 'kp-quiz', $uri . '/assets/css/kp-quiz.css', array( 'kp-style' ), kp_asset_version( 'assets/css/kp-quiz.css' ) );
	wp_register_script(
		'kp-quiz',
		$uri . '/assets/js/kp-quiz.js',
		array(),
		kp_asset_version( 'assets/js/kp-quiz.js' ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	// Stylesheet in <head> on pages whose content holds the quiz.
	if ( is_singular() ) {
		$post = get_post( get_queried_object_id() );
		if ( $post && has_shortcode( $post->post_content, 'kp_modernization_quiz' ) ) {
			kp_quiz_enqueue();
		}
	}
}
add_action( 'wp_enqueue_scripts', 'kp_quiz_register_assets', 20 );

/**
 * Enqueue the quiz CSS and JS (once), with the config the script needs.
 */
function kp_quiz_enqueue() {
	static $done = false;

	wp_enqueue_style( 'kp-quiz' );
	wp_enqueue_script( 'kp-quiz' );

	if ( $done ) {
		return;
	}
	$done = true;

	$config    = kp_quiz_config();
	$questions = array();
	foreach ( $config['questions'] as $question ) {
		$answers = array();
		foreach ( $question['answers'] as $answer ) {
			$answers[] = array(
				'label'  => $answer['label'],
				'points' => (int) $answer['points'],
				'system' => isset( $answer['system'] ) ? $answer['system'] : '',
			);
		}
		$questions[] = array(
			'key'     => $question['key'],
			'text'    => $question['text'],
			'answers' => $answers,
		);
	}

	$results = array();
	foreach ( $config['results'] as $key => $result ) {
		$results[] = array(
			'key'     => $key,
			'max'     => (int) $result['max'],
			'verdict' => $result['verdict'],
			'summary' => $result['summary'],
			'color'   => $result['color'],
		);
	}

	$data = array(
		'questions'   => $questions,
		'flags'       => $config['flags'],
		'allClear'    => $config['all_clear'],
		'results'     => $results,
		'text'        => $config['text'],
		'bookingUrl'  => kp_quiz_booking_url(),
		'tokenUrl'    => admin_url( 'admin-ajax.php?action=kp_quiz_token' ),
		'completeUrl' => admin_url( 'admin-ajax.php' ),
		'postUrl'     => admin_url( 'admin-post.php' ),
		// The hero card's result opens on the quiz page (kp-quiz.js).
		'resultUrl'   => function_exists( 'kp_quiz_page_url' ) ? kp_quiz_page_url() : '',
	);

	wp_add_inline_script( 'kp-quiz', 'window.kpQuizConfig = ' . wp_json_encode( $data ) . ';', 'before' );
}

/**
 * Count quizzes rendered on this page, for unique IDs.
 *
 * @return int 1 for the first.
 */
function kp_quiz_instance() {
	static $count = 0;
	return ++$count;
}

/**
 * [kp_modernization_quiz entry="page" heading="h2"]
 *
 * entry:   page|hero|article|slidein|lp, sent with kp_quiz_start.
 * heading: h1|h2|h3 for the quiz's headings (h1 on the quiz page).
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function kp_quiz_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'entry'   => 'page',
			'heading' => 'h2',
		),
		$atts,
		'kp_modernization_quiz'
	);

	kp_quiz_enqueue();

	ob_start();
	get_template_part(
		'template-parts/quiz',
		null,
		array(
			'entry'   => $atts['entry'],
			'heading' => $atts['heading'],
		)
	);
	return ob_get_clean();
}
add_shortcode( 'kp_modernization_quiz', 'kp_quiz_shortcode' );

/**
 * Block pattern: a navy section holding the quiz.
 */
function kp_quiz_register_pattern() {
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}

	if ( class_exists( 'WP_Block_Pattern_Categories_Registry' ) && ! WP_Block_Pattern_Categories_Registry::get_instance()->is_registered( 'keypress' ) ) {
		register_block_pattern_category( 'keypress', array( 'label' => 'Keypress' ) );
	}

	register_block_pattern(
		'keypress/modernization-quiz',
		array(
			'title'       => 'Modernization quiz',
			'description' => 'The 60-second "Is it time to modernize?" quiz in a navy section.',
			'categories'  => array( 'keypress' ),
			'keywords'    => array( 'quiz', 'modernization', 'lead' ),
			'content'     => kp_quiz_pattern_markup( 'page', 'h2' ),
		)
	);
}
add_action( 'init', 'kp_quiz_register_pattern' );

/**
 * Block markup for a navy section holding the quiz (pattern and migration).
 *
 * @param string $entry   Entry for analytics.
 * @param string $heading h1|h2|h3.
 * @return string
 */
function kp_quiz_pattern_markup( $entry, $heading ) {
	$shortcode = sprintf( '[kp_modernization_quiz entry="%s" heading="%s"]', $entry, $heading );

	return '<!-- wp:group {"align":"full","className":"kp-quiz-section","style":{"color":{"background":"#002649"}},"layout":{"type":"constrained"}} -->' . "\n"
		. '<div class="wp-block-group alignfull kp-quiz-section has-background" style="background-color:#002649"><!-- wp:shortcode -->' . "\n"
		. $shortcode . "\n"
		. '<!-- /wp:shortcode --></div>' . "\n"
		. '<!-- /wp:group -->';
}

/* ---------------------------------------------------------------------------
 * Endpoints
 * ------------------------------------------------------------------------ */

/**
 * admin-ajax: fresh nonce and start token (pages are cached, so their
 * nonces can be stale). The quiz asks for these when it starts.
 */
function kp_quiz_token() {
	nocache_headers();
	wp_send_json(
		array(
			'nonce'   => wp_create_nonce( KP_QUIZ_ACTION ),
			'started' => kp_project_form_started_token(),
		)
	);
}
add_action( 'wp_ajax_kp_quiz_token', 'kp_quiz_token' );
add_action( 'wp_ajax_nopriv_kp_quiz_token', 'kp_quiz_token' );

/**
 * Per-IP counter in a transient. Counts this call.
 *
 * @param string $name   Counter name.
 * @param int    $limit  Allowed calls per window.
 * @param int    $window Seconds.
 * @return bool Over the limit (before this call).
 */
function kp_quiz_over_limit( $name, $limit, $window ) {
	$ip = kp_project_form_ip();
	if ( '' === $ip ) {
		return false;
	}
	$key   = 'kp_quiz_' . $name . '_' . md5( $ip );
	$count = (int) get_transient( $key );
	if ( $count >= $limit ) {
		return true;
	}
	set_transient( $key, $count + 1, $window );
	return false;
}

/**
 * admin-ajax: a quiz was completed. Adds 1 to that verdict's counter. No
 * personal data: only the answers are sent, to recompute the verdict.
 */
function kp_quiz_complete() {
	$post = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification -- verified below

	if ( ! isset( $post['_kpnonce'] ) || ! is_string( $post['_kpnonce'] ) || ! wp_verify_nonce( $post['_kpnonce'], KP_QUIZ_ACTION ) ) {
		wp_send_json( array( 'ok' => false ), 403 );
	}

	$answers = kp_quiz_parse_answers( isset( $post['answers'] ) ? $post['answers'] : '' );
	if ( null === $answers ) {
		wp_send_json( array( 'ok' => false ), 422 );
	}

	if ( kp_quiz_over_limit( 'count', KP_QUIZ_COUNT_LIMIT, KP_QUIZ_RATE_WINDOW ) ) {
		wp_send_json( array( 'ok' => true ) ); // Not counted; nothing for the visitor to fix.
	}

	kp_quiz_count( kp_quiz_score( $answers )['verdict'] );

	wp_send_json( array( 'ok' => true ) );
}
add_action( 'wp_ajax_kp_quiz_complete', 'kp_quiz_complete' );
add_action( 'wp_ajax_nopriv_kp_quiz_complete', 'kp_quiz_complete' );

/**
 * Add 1 to a verdict's counter, atomically.
 *
 * @param string $verdict Verdict key.
 */
function kp_quiz_count( $verdict ) {
	global $wpdb;

	$name = 'kp_quiz_count_' . sanitize_key( $verdict );

	if ( false === get_option( 'kp_quiz_count_since' ) ) {
		add_option( 'kp_quiz_count_since', time(), '', false );
	}
	if ( false === get_option( $name ) ) {
		add_option( $name, 0, '', false );
	}

	$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = option_value + 1 WHERE option_name = %s", $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- atomic increment
	wp_cache_delete( $name, 'options' );
}

/**
 * admin-post.php?action=kp_quiz: "Email me this result". Always JSON (the
 * quiz only runs with JavaScript).
 */
function kp_quiz_handle() {
	$post = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification -- verified below
	$text = kp_quiz_config()['text'];

	// Honeypot, no valid start token (kp-quiz.js always sends one) or too
	// fast: a bot. Pretend it worked, store nothing.
	$elapsed = kp_project_form_elapsed( isset( $post['kp_started'] ) && is_string( $post['kp_started'] ) ? $post['kp_started'] : '' );
	if ( ( isset( $post['kp_website'] ) && '' !== $post['kp_website'] ) || null === $elapsed || $elapsed < KP_PF_MIN_SECONDS ) {
		wp_send_json( array( 'ok' => true ) );
	}

	if ( ! isset( $post['_kpnonce'] ) || ! is_string( $post['_kpnonce'] ) || ! wp_verify_nonce( $post['_kpnonce'], KP_QUIZ_ACTION ) ) {
		wp_send_json(
			array(
				'ok'   => false,
				'code' => 'expired',
			),
			403
		);
	}

	$email   = mb_substr( sanitize_email( isset( $post['email'] ) && is_string( $post['email'] ) ? $post['email'] : '' ), 0, 200 );
	$answers = kp_quiz_parse_answers( isset( $post['answers'] ) ? $post['answers'] : '' );

	if ( ! is_email( $email ) ) {
		wp_send_json(
			array(
				'ok'      => false,
				'code'    => 'invalid',
				'message' => $text['email_invalid'],
			),
			422
		);
	}
	if ( null === $answers ) {
		wp_send_json(
			array(
				'ok'      => false,
				'code'    => 'invalid',
				'message' => $text['email_error'],
			),
			422
		);
	}

	// The form emails any address it's given, so past the limit nothing is
	// stored or sent (unlike spec 07, which holds leads).
	if ( kp_quiz_over_limit( 'rate', KP_QUIZ_RATE_LIMIT, KP_QUIZ_RATE_WINDOW ) ) {
		wp_send_json(
			array(
				'ok'      => false,
				'code'    => 'limit',
				'message' => 'You have sent several results already. Please try again in an hour, or call us at 1-855-574-7687.',
			),
			429
		);
	}

	$result = kp_quiz_score( $answers );
	$data   = kp_quiz_lead_data( $post, $email, $answers, $result );

	// The same email and answers again within the window (typically a retry
	// after the result email failed): resend the result only, so a retry
	// doesn't create another lead, notification and HubSpot submission.
	$repeat_key = 'kp_quiz_lead_' . md5( strtolower( $email ) . '|' . implode( ',', $answers ) );
	$repeat     = get_transient( $repeat_key );

	if ( false === $repeat ) {
		$lead_id = kp_project_form_save_lead( $data );
		if ( is_wp_error( $lead_id ) ) {
			$lead_id = 0;
		}

		$notify  = kp_quiz_send_notification( $data, $result, $lead_id );
		$hubspot = kp_project_form_send_hubspot( $data );

		if ( $lead_id ) {
			update_post_meta( $lead_id, 'kp_email_status', $notify );
			update_post_meta( $lead_id, 'kp_hubspot_status', $hubspot );
		}

		set_transient( $repeat_key, (int) $lead_id, KP_QUIZ_RATE_WINDOW );
	} else {
		$lead_id = (int) $repeat;
	}

	$visitor = kp_quiz_send_result_email( $email, $result );

	if ( $lead_id ) {
		update_post_meta( $lead_id, 'kp_result_email_status', $visitor ? 'sent' : 'failed' );
	}

	if ( ! $visitor ) {
		wp_send_json(
			array(
				'ok'      => false,
				'code'    => 'server',
				'message' => $text['email_error'],
			),
			500
		);
	}

	do_action( 'kp_quiz_submitted', $lead_id, $data, $result );

	wp_send_json(
		array(
			'ok'      => true,
			'message' => $text['email_sent'],
		)
	);
}
add_action( 'admin_post_' . KP_QUIZ_ACTION, 'kp_quiz_handle' );
add_action( 'admin_post_nopriv_' . KP_QUIZ_ACTION, 'kp_quiz_handle' );

/**
 * Lead fields for kp_project_form_save_lead() and the HubSpot send.
 *
 * @param array  $post    Unslashed $_POST.
 * @param string $email   Visitor email.
 * @param int[]  $answers Answer positions.
 * @param array  $result  From kp_quiz_score().
 * @return array<string, string>
 */
function kp_quiz_lead_data( $post, $email, $answers, $result ) {
	$config  = kp_quiz_config();
	$verdict = $config['results'][ $result['verdict'] ]['verdict'];

	$lines = array();
	foreach ( $answers as $i => $k ) {
		$question = $config['questions'][ $i ];
		$answer   = $question['answers'][ $k ];
		$lines[]  = sprintf( '%d. %s → %s (%d)', $i + 1, $question['text'], $answer['label'], (int) $answer['points'] );
	}

	$score = sprintf( '%d of %d (%d/100)', $result['score'], $result['max'], $result['pct'] );
	$flags = implode( ', ', wp_list_pluck( kp_quiz_flag_rows( $result ), 'label' ) );

	$entry = isset( $post['entry'] ) && is_string( $post['entry'] ) ? sanitize_key( $post['entry'] ) : '';
	if ( ! in_array( $entry, kp_quiz_entries(), true ) ) {
		$entry = '';
	}

	$data = array(
		'title'        => sprintf( 'Quiz: %s (%s)', $verdict, $email ),
		'name'         => '',
		'company'      => '',
		'phone'        => '',
		'email'        => $email,
		'source'       => 'Quiz',
		'quiz_verdict' => $verdict,
		'quiz_score'   => $score,
		'quiz_flags'   => $flags,
		'quiz_answers' => implode( "\n", $lines ),
		'quiz_entry'   => $entry,
		'form'         => 'quiz',
		'summary'      => "Modernization quiz: {$verdict}\nScore: {$score}\nFlags: {$flags}\n\n" . implode( "\n", $lines ),
	);

	// Attribution, read like the project form does (kp-attribution.js fills it).
	$read = kp_project_form_read( $post );
	foreach ( array_merge( kp_project_form_attribution_keys(), array( 'page_url' ) ) as $key ) {
		$data[ $key ] = $read[ $key ];
	}

	return $data;
}

/* ---------------------------------------------------------------------------
 * Emails
 * ------------------------------------------------------------------------ */

/**
 * HTML email to the visitor: verdict, summary, flags and the booking link.
 * Sent from the site's default address (wp_mail).
 *
 * @param string $email  Visitor email.
 * @param array  $result From kp_quiz_score().
 * @return bool Sent.
 */
function kp_quiz_send_result_email( $email, $result ) {
	$config = kp_quiz_config();
	$band   = $config['results'][ $result['verdict'] ];
	$color  = sanitize_hex_color( $band['color'] ) ? $band['color'] : '#002649';
	$book   = kp_quiz_booking_url( $result );
	$font   = 'font-family:Raleway,Helvetica,Arial,sans-serif;';

	$flags = '';
	foreach ( kp_quiz_flag_rows( $result ) as $flag ) {
		$tag    = $flag['high'] ? 'background:#c2412d;color:#ffffff;' : 'background:#eaf2fb;color:#002649;';
		$flags .= '<tr><td style="padding:0 0 10px;">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #d6e1ee;border-radius:8px;"><tr>'
			. '<td style="padding:10px 12px;' . $font . 'font-size:15px;line-height:1.45;color:#002649;">'
			. '<span style="display:inline-block;padding:2px 7px;border-radius:4px;font-family:Menlo,Consolas,monospace;font-size:11px;letter-spacing:.06em;' . $tag . '">' . esc_html( $flag['label'] ) . '</span><br>'
			. esc_html( $flag['text'] )
			. '</td></tr></table></td></tr>';
	}

	$html = '<!DOCTYPE html><html><body style="margin:0;padding:0;background:#f7fafd;">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f7fafd;"><tr><td align="center" style="padding:24px 12px;">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:12px;">'
		. '<tr><td style="padding:28px 28px 8px;' . $font . 'color:#002649;">'
		. '<p style="margin:0 0 16px;font-size:15px;line-height:1.5;color:#4a5562;">' . esc_html( $config['email']['intro'] ) . '</p>'
		. '<p style="margin:0 0 4px;font-family:Menlo,Consolas,monospace;font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:#4a5562;">' . esc_html( $config['text']['result_label'] ) . '</p>'
		. '<h1 style="margin:0 0 8px;font-size:24px;line-height:1.25;color:' . esc_attr( $color ) . ';">' . esc_html( $band['verdict'] ) . '</h1>'
		. '<p style="margin:0 0 6px;font-size:15px;line-height:1.5;"><strong>' . esc_html( sprintf( $config['text']['score_label'], $result['pct'] ) ) . '</strong></p>'
		. '<p style="margin:0 0 20px;font-size:15px;line-height:1.5;">' . esc_html( $band['summary'] ) . '</p>'
		. '</td></tr>'
		. '<tr><td style="padding:0 28px 10px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $flags . '</table></td></tr>'
		. '<tr><td style="padding:10px 28px 28px;' . $font . 'color:#002649;">'
		. '<p style="margin:0 0 16px;font-size:15px;line-height:1.5;">' . esc_html( $config['email']['outro'] ) . '</p>'
		. '<a href="' . esc_url( $book ) . '" style="display:inline-block;padding:12px 22px;border-radius:8px;background:#002649;color:#ffffff;text-decoration:none;font-weight:bold;font-size:15px;' . $font . '">' . esc_html( $config['text']['book'] ) . '</a>'
		. '</td></tr>'
		. '</table>'
		. '<p style="margin:16px 0 0;' . $font . 'font-size:12px;color:#4a5562;">' . esc_html( get_bloginfo( 'name' ) ) . ' · <a href="' . esc_url( home_url( '/' ) ) . '" style="color:#4a5562;">' . esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</a></p>'
		. '</td></tr></table></body></html>';

	$subject = sprintf( $config['email']['subject'], $band['verdict'] );

	return wp_mail( $email, $subject, $html, array( 'Content-Type: text/html; charset=UTF-8' ) );
}

/**
 * Notification to Keypress: "Quiz lead: {verdict} ({email})", to the
 * address in Site Options > Project form.
 *
 * @param array $data    Lead fields.
 * @param array $result  From kp_quiz_score().
 * @param int   $lead_id Lead post ID.
 * @return string Status for the lead.
 */
function kp_quiz_send_notification( $data, $result, $lead_id ) {
	$to = array_filter( array_map( 'trim', explode( ',', kp_project_form_setting( 'notify_email' ) ) ), 'is_email' );
	if ( empty( $to ) ) {
		return 'off (no address set)';
	}

	$body   = array();
	$body[] = $data['summary'];
	$body[] = '';
	$body[] = 'Email: ' . $data['email'];
	$body[] = 'Started from: ' . ( '' !== $data['quiz_entry'] ? $data['quiz_entry'] : '—' );
	$body[] = 'Submitted on: ' . $data['page_url'];
	foreach ( kp_project_form_attribution_keys() as $key ) {
		if ( '' !== $data[ $key ] ) {
			$body[] = $key . ': ' . $data[ $key ];
		}
	}
	$body[] = '';
	$body[] = 'They were sent their result with a link to book a review.';
	if ( $lead_id ) {
		$body[] = 'Lead in WordPress: ' . admin_url( 'post.php?post=' . (int) $lead_id . '&action=edit' );
	}

	$subject = sprintf( 'Quiz lead: %s (%s)', $data['quiz_verdict'], $data['email'] );

	return wp_mail( $to, $subject, implode( "\n", $body ), array( 'Reply-To: <' . $data['email'] . '>' ) ) ? 'sent to ' . implode( ', ', $to ) : 'failed';
}

/* ---------------------------------------------------------------------------
 * wp-admin: lead details and Leads > Quiz results
 * ------------------------------------------------------------------------ */

/**
 * Quiz fields in the lead details box (after "Phone").
 *
 * @param array<string, string> $labels Labels.
 * @return array<string, string>
 */
function kp_quiz_meta_labels( $labels ) {
	$quiz = array(
		'source'              => 'Lead source',
		'quiz_verdict'        => 'Quiz result',
		'quiz_score'          => 'Quiz score',
		'quiz_flags'          => 'Risk flags',
		'quiz_answers'        => 'Quiz answers',
		'quiz_entry'          => 'Quiz started from',
		'result_email_status' => 'Result email to visitor',
	);

	$out = array();
	foreach ( $labels as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'phone' === $key ) {
			$out += $quiz;
		}
	}
	return $out + $quiz;
}
add_filter( 'kp_project_form_meta_labels', 'kp_quiz_meta_labels' );

function kp_quiz_admin_menu() {
	add_submenu_page( 'edit.php?post_type=kp_lead', 'Quiz results', 'Quiz results', 'edit_others_posts', 'kp-quiz-results', 'kp_quiz_admin_page' );
}
add_action( 'admin_menu', 'kp_quiz_admin_menu' );

/**
 * Leads > Quiz results: anonymous completions per verdict, and how many
 * people emailed themselves the result.
 */
function kp_quiz_admin_page() {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		return;
	}

	$results = kp_quiz_config()['results'];
	$since   = (int) get_option( 'kp_quiz_count_since', 0 );
	$total   = 0;
	$rows    = array();

	foreach ( $results as $key => $result ) {
		$count  = (int) get_option( 'kp_quiz_count_' . $key, 0 );
		$total += $count;
		$rows[] = array( $result['verdict'], $count );
	}

	$emailed = new WP_Query(
		array(
			'post_type'      => 'kp_lead',
			'post_status'    => 'any',
			'meta_key'       => 'kp_form', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => 'quiz', // phpcs:ignore WordPress.DB.SlowDBQuery
			'fields'         => 'ids',
			'posts_per_page' => 1,
			'no_found_rows'  => false,
		)
	);

	echo '<div class="wrap"><h1>Quiz results</h1>';
	echo '<p>Completed "Is it time to modernize?" quizzes, by result. Anonymous: no personal data is stored for these counts.';
	if ( $since ) {
		echo ' Counting since ' . esc_html( wp_date( get_option( 'date_format' ), $since ) ) . '.';
	}
	echo '</p>';

	echo '<table class="widefat striped" style="max-width:560px"><thead><tr><th>Result</th><th style="text-align:right">Completed</th><th style="text-align:right">Share</th></tr></thead><tbody>';
	foreach ( $rows as $row ) {
		$share = $total ? round( $row[1] / $total * 100 ) . '%' : '—';
		echo '<tr><td>' . esc_html( $row[0] ) . '</td><td style="text-align:right">' . esc_html( number_format_i18n( $row[1] ) ) . '</td><td style="text-align:right">' . esc_html( $share ) . '</td></tr>';
	}
	echo '</tbody><tfoot><tr><th>Total</th><th style="text-align:right">' . esc_html( number_format_i18n( $total ) ) . '</th><th></th></tr></tfoot></table>';

	printf(
		'<p>%s emailed themselves the result (<a href="%s">see the leads</a>).</p>',
		esc_html( sprintf( _n( '%s person', '%s people', $emailed->found_posts ), number_format_i18n( $emailed->found_posts ) ) ), // phpcs:ignore WordPress.WP.I18n.MissingArgDomain
		esc_url( admin_url( 'edit.php?post_type=kp_lead&s=Quiz%3A' ) )
	);
	echo '</div>';
}
