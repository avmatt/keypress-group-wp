<?php
/**
 * Modernization quiz settings (spec 10): Site Options > Modernization quiz.
 *
 * The field group (acf-json/group_kp_quiz.json) lets editors change the
 * quiz wording and points. It cannot add, remove or reorder questions or
 * answers, change their keys or change the score bands and colours: those
 * stay in inc/quiz-config.php, which also holds the defaults.
 *
 * Every field maps to a place in the config (kp_quiz_settings_map()):
 * - On the Site Options screen, each field shows its default from
 *   quiz-config.php (acf/load_field), so the defaults live in one file.
 * - kp_quiz_config() lays saved values over the defaults. A field saved
 *   empty uses the default. Values are read straight from the options table
 *   (options_{field name}), so pages don't load ACF for this.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Field name => path in the config array.
 *
 * Built from the default config, so it follows the questions and answers
 * defined there.
 *
 * @return array<string, array<int, string|int>>
 */
function kp_quiz_settings_map() {
	static $map = null;

	if ( null !== $map ) {
		return $map;
	}

	$defaults = kp_quiz_defaults();
	$map      = array();

	foreach ( $defaults['questions'] as $i => $question ) {
		$q = 'kp_quiz_q' . ( $i + 1 );

		$map[ $q . '_text' ] = array( 'questions', $i, 'text' );
		if ( isset( $question['short'] ) ) {
			$map[ $q . '_short' ] = array( 'questions', $i, 'short' );
		}
		foreach ( $question['answers'] as $k => $answer ) {
			$a = $q . '_a' . ( $k + 1 );

			$map[ $a . '_label' ]  = array( 'questions', $i, 'answers', $k, 'label' );
			$map[ $a . '_points' ] = array( 'questions', $i, 'answers', $k, 'points' );
			if ( isset( $answer['chip'] ) ) {
				$map[ $a . '_chip' ] = array( 'questions', $i, 'answers', $k, 'chip' );
			}
		}
	}

	foreach ( array_keys( $defaults['flags'] ) as $key ) {
		$map[ 'kp_quiz_flag_' . $key . '_label' ] = array( 'flags', $key, 'label' );
		$map[ 'kp_quiz_flag_' . $key . '_text' ]  = array( 'flags', $key, 'text' );
	}
	$map['kp_quiz_all_clear_label'] = array( 'all_clear', 'label' );
	$map['kp_quiz_all_clear_text']  = array( 'all_clear', 'text' );

	foreach ( array_keys( $defaults['results'] ) as $key ) {
		$map[ 'kp_quiz_result_' . $key . '_verdict' ] = array( 'results', $key, 'verdict' );
		$map[ 'kp_quiz_result_' . $key . '_summary' ] = array( 'results', $key, 'summary' );
	}

	// Format strings (count, score_label) stay in code: a missing %d would
	// break them.
	foreach ( array_keys( $defaults['text'] ) as $key ) {
		if ( ! in_array( $key, array( 'count', 'score_label' ), true ) ) {
			$map[ 'kp_quiz_text_' . $key ] = array( 'text', $key );
		}
	}

	foreach ( array_keys( $defaults['entries'] ) as $key ) {
		$map[ 'kp_quiz_entry_' . $key ] = array( 'entries', $key );
	}

	foreach ( array_keys( $defaults['email'] ) as $key ) {
		$map[ 'kp_quiz_email_' . $key ] = array( 'email', $key );
	}

	$map['kp_quiz_booking_url'] = array( 'booking_url' );

	return $map;
}

/**
 * Value at a path in a nested array.
 *
 * @param array $array Array.
 * @param array $path  Keys.
 * @return mixed|null
 */
function kp_quiz_path_get( $array, $path ) {
	foreach ( $path as $key ) {
		if ( ! is_array( $array ) || ! array_key_exists( $key, $array ) ) {
			return null;
		}
		$array = $array[ $key ];
	}
	return $array;
}

/**
 * Set a value at a path in a nested array (existing paths only).
 *
 * @param array $array Array, by reference.
 * @param array $path  Keys.
 * @param mixed $value Value.
 */
function kp_quiz_path_set( &$array, $path, $value ) {
	$ref = &$array;
	foreach ( $path as $key ) {
		if ( ! is_array( $ref ) || ! array_key_exists( $key, $ref ) ) {
			return;
		}
		$ref = &$ref[ $key ];
	}
	$ref = $value;
}

/**
 * Lay the saved Site Options values over the defaults.
 *
 * @param array $config Default config.
 * @return array
 */
function kp_quiz_apply_settings( $config ) {
	foreach ( kp_quiz_settings_map() as $name => $path ) {
		$raw = get_option( 'options_' . $name, false );
		if ( ! is_string( $raw ) && ! is_numeric( $raw ) ) {
			continue;
		}
		$value = trim( (string) $raw );
		if ( '' === $value ) {
			continue; // Saved empty: keep the default.
		}

		$last = end( $path );
		if ( 'points' === $last ) {
			if ( ! in_array( $value, array( '0', '1', '2' ), true ) ) {
				continue;
			}
			$value = (int) $value;
		} elseif ( 'booking_url' === $last ) {
			$value = esc_url_raw( $value, array( 'http', 'https' ) );
			if ( '' === $value ) {
				continue;
			}
		}

		kp_quiz_path_set( $config, $path, $value );
	}

	return $config;
}

/**
 * Show each field's default from quiz-config.php on the Site Options
 * screen (default value for never-saved fields, placeholder for empty ones).
 *
 * @param array $field ACF field.
 * @return array
 */
function kp_quiz_settings_field_defaults( $field ) {
	$map = kp_quiz_settings_map();
	if ( empty( $field['name'] ) || ! isset( $map[ $field['name'] ] ) ) {
		return $field;
	}

	$default = kp_quiz_path_get( kp_quiz_defaults(), $map[ $field['name'] ] );
	if ( null === $default ) {
		return $field;
	}

	if ( 'button_group' === $field['type'] ) {
		$field['default_value'] = (string) $default;
	} elseif ( 'kp_quiz_booking_url' !== $field['name'] ) {
		$field['default_value'] = (string) $default;
		$field['placeholder']   = (string) $default;
	}

	return $field;
}

/**
 * Hook the defaults onto every quiz field (field names come from the map).
 */
function kp_quiz_settings_register_defaults() {
	foreach ( array_keys( kp_quiz_settings_map() ) as $name ) {
		add_filter( 'acf/load_field/name=' . $name, 'kp_quiz_settings_field_defaults' );
	}
}
add_action( 'acf/init', 'kp_quiz_settings_register_defaults' );
