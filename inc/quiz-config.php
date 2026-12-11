<?php
/**
 * Modernization quiz (spec 10): questions, scoring and copy.
 *
 * Keep each question's `key` and the order of its
 * answers: stored leads refer to answers by position, and the flag copy and
 * slide-in (question 1) use the keys. Points are 0, 1 or 2; the maximum score
 * is 2 per question.
 *
 * Results: a score goes to the first band whose `max` it doesn't exceed.
 * Colours are checked for WCAG AA contrast on white (text and gauge).
 *
 * These are the defaults. Editors can change the wording and points in
 * Site Options > Modernization quiz (inc/quiz-settings.php); questions,
 * answers, keys, score bands and colours can only change here.
 * Read the result with kp_quiz_config().
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(

	'questions' => array(
		array(
			'key'     => 'age',
			'text'    => 'How old is the system at the heart of your business?',
			// Shorter wording for the slide-in card, which asks this question first.
			'short'   => 'How old is your core system?',
			'answers' => array(
				array( 'label' => 'Under 5 years', 'chip' => 'Under 5 yrs', 'points' => 0 ),
				array( 'label' => '5 to 10 years', 'chip' => '5–10', 'points' => 1 ),
				array( 'label' => 'More than 10 years', 'chip' => '10+', 'points' => 2 ),
			),
		),
		array(
			'key'     => 'tech',
			'text'    => 'What is it built on?',
			'answers' => array(
				array( 'label' => 'Modern .NET or cloud', 'points' => 0 ),
				array( 'label' => 'Not sure', 'points' => 1 ),
				// `system`: pre-selects this answer in the project form (spec 07)
				// when the visitor books a review. Codes: access, dotnet,
				// spreadsheets, other. Leave it out when no option fits.
				array( 'label' => 'MS Access, VB6 or older .NET', 'points' => 2 ),
				array( 'label' => 'Spreadsheets and workarounds', 'points' => 2, 'system' => 'spreadsheets' ),
			),
		),
		array(
			'key'     => 'people',
			'text'    => 'Does only one person really understand how it works?',
			'answers' => array(
				array( 'label' => "It's well documented", 'points' => 0 ),
				array( 'label' => 'A couple of people', 'points' => 1 ),
				array( 'label' => 'Yes, one person', 'points' => 2 ),
			),
		),
		array(
			'key'     => 'manual',
			'text'    => 'How often does your team re-type data or work around the system?',
			'answers' => array(
				array( 'label' => 'Rarely', 'points' => 0 ),
				array( 'label' => 'Weekly', 'points' => 1 ),
				array( 'label' => 'Every day', 'points' => 2 ),
			),
		),
		array(
			'key'     => 'integ',
			'text'    => 'Do your systems share data with each other?',
			'answers' => array(
				array( 'label' => 'Yes, they are connected', 'points' => 0 ),
				array( 'label' => 'Some of them', 'points' => 1 ),
				array( 'label' => 'No, lots of copy and paste', 'points' => 2 ),
			),
		),
		array(
			'key'     => 'risk',
			'text'    => 'If it stopped working tomorrow, how long could you operate?',
			'answers' => array(
				array( 'label' => 'Weeks, we have fallbacks', 'points' => 0 ),
				array( 'label' => 'A few days', 'points' => 1 ),
				array( 'label' => 'A few hours at most', 'points' => 2 ),
			),
		),
	),

	// Risk flags: up to three show on the result, highest points first.
	'flags'     => array(
		'age'    => array( 'label' => 'AGE', 'text' => 'Systems over 10 years old often run on platforms that no longer get security updates.' ),
		'tech'   => array( 'label' => 'PLATFORM', 'text' => 'Access and older .NET can be moved to SQL Server and modern .NET one piece at a time.' ),
		'people' => array( 'label' => 'KNOWLEDGE', 'text' => 'When one person holds the know-how, a resignation becomes a business risk.' ),
		'manual' => array( 'label' => 'MANUAL WORK', 'text' => 'Daily re-typing usually points to a missing integration or automation.' ),
		'integ'  => array( 'label' => 'DATA SILOS', 'text' => 'Connecting systems removes double entry and gives you one source of truth.' ),
		'risk'   => array( 'label' => 'CONTINUITY', 'text' => 'Short downtime tolerance means the system needs a modernization and support plan.' ),
	),
	// Shown instead of flags when every answer scored 0.
	'all_clear' => array( 'label' => 'ALL CLEAR', 'text' => 'No major risks in your answers.' ),

	// Score bands (score out of 12; the gauge shows it out of 100).
	'results'   => array(
		'good'      => array(
			'max'     => 3,
			'verdict' => 'Your software is in good shape',
			'summary' => 'A few small improvements could still save time, but there is no urgency.',
			'color'   => '#1e7f5c', // green, 5.0:1 on white
		),
		'aging'     => array(
			'max'     => 7,
			'verdict' => 'Your software is showing its age',
			'summary' => 'Now is a good time to plan modernization, before small issues become expensive ones.',
			'color'   => '#1f5fbf', // --kp-action, 6.3:1 on white
		),
		'modernize' => array(
			'max'     => 12,
			'verdict' => 'It is time to modernize',
			'summary' => 'Your answers point to real business risk. A step-by-step plan can reduce it without a risky big-bang rewrite.',
			'color'   => '#c2412d', // red, 5.0:1 on white
		),
	),

	// Where "Book a free review" goes. Empty: the project form on the Contact
	// page (/contact/#start). The quiz adds ?need=modernize, the platform
	// answer (`system` above) and quiz_score, which that form reads.
	'booking_url' => '',

	// Screen text.
	'text'      => array(
		'eyebrow'       => '60-second quiz',
		'heading'       => 'Is your business software holding you back?',
		'intro'         => "Answer six quick questions and get an instant read on your system's health, risks and next steps.",
		'start'         => 'Start the quiz',
		/* translators: 1: question number, 2: number of questions. */
		'count'         => 'Question %1$d of %2$d',
		'back'          => '← Back',
		'result_label'  => 'Your result',
		'score_label'   => 'Score: %d out of 100',
		'cta_title'     => 'Talk it through with an engineer',
		'cta_text'      => 'A free 30-minute modernization review, based on your answers.',
		'book'          => 'Book a free review',
		'email_label'   => 'Or email me this result',
		'email_hint'    => 'you@company.com',
		'send'          => 'Send',
		'restart'       => 'Start over',
		'email_invalid' => 'Enter a valid email address, like name@company.com.',
		'email_sent'    => 'Sent. Check your inbox for your result.',
		'email_error'   => "Sorry, we couldn't send that. Please try again, or call us at 1-855-574-7687.",
		'nojs'          => 'The quiz needs JavaScript, which is turned off in your browser. You can still ask us directly:',
		'nojs_link'     => 'Talk to an engineer',
	),

	// Entry points (inc/quiz-entries.php). The slide-in asks question 1 with
	// its `short` wording and each answer's `chip` label.
	'entries'   => array(
		'hero_link'       => 'Take the 60-second quiz →',
		'article_title'   => 'Still running on Access or an older .NET app?',
		'article_link'    => "See if it's time to modernize →",
		'slidein_eyebrow' => 'Quick question',
		'slidein_close'   => 'No thanks, close',
		'modal_label'     => '60-second modernization quiz',
		'modal_close'     => 'Close the quiz',
	),

	// The email the visitor gets ("Email me this result").
	'email'     => array(
		'subject' => 'Your modernization quiz result: %s',
		'intro'   => 'Here is the result of the 60-second modernization quiz you took on keypressgroup.com.',
		'outro'   => 'Want to talk it through? Book a free 30-minute review with a U.S.-based engineer, or call us at 1-855-574-7687.',
	),
);
