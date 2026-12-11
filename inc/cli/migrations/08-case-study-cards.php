<?php
/**
 * Spec 08 migration: results-first case study cards.
 *
 * 1. Technologies: create the seed terms (.NET, Azure, SQL Server, Power BI,
 *    Dynamics 365, MS Access, HubSpot) if missing.
 * 2. Case studies with no technology yet: assign up to three, taken from the
 *    tags already on the case study (e.g. "MS-SQL" -> SQL Server) or a
 *    technology named in its title. Case studies that already have
 *    technologies are never changed.
 * 3. Flush rewrite rules (the /case-studies/technology/<slug>/ archives) and
 *    W3 Total Cache.
 * 4. Figures taken from the case studies' own text (kp_migrate_08_results()),
 *    only where the result number is still empty: three stated results, and
 *    four placeholders (client size or scale, not a result) for the client
 *    to confirm or replace. No figure is made up.
 * 5. Report the case studies that still need a result number, card headline
 *    or industry from the client, and the placeholders still in place.
 *
 * Idempotent.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Existing tags (lower case) and title words that mean a technology.
 *
 * @return array<string, array{tags: string[], title: string[]}> Keyed by technology slug.
 */
function kp_migrate_08_map() {
	return array(
		'power-bi'     => array(
			'tags'  => array( 'power bi' ),
			'title' => array( 'Power BI' ),
		),
		'ms-access'    => array(
			'tags'  => array( 'ms access', 'ms access conversion', 'accesstoazure' ),
			'title' => array( 'MS Access', 'Microsoft Access' ),
		),
		'dynamics-365' => array(
			'tags'  => array( 'dynamics 365', 'dynamics' ),
			'title' => array( 'Dynamics 365' ),
		),
		'hubspot'      => array(
			'tags'  => array( 'hubspot' ),
			'title' => array( 'HubSpot' ),
		),
		'azure'        => array(
			'tags'  => array( 'azure', 'azure data factory', 'azure analysis services', 'accesstoazure' ),
			'title' => array( 'Azure' ),
		),
		'sql-server'   => array(
			'tags'  => array( 'ms-sql', 'sql', 'sql server' ),
			'title' => array( 'SQL Server' ),
		),
		'dotnet'       => array(
			'tags'  => array( 'c#.net', 'vb.net', '.net' ),
			'title' => array( '.NET' ),
		),
	);
}

/**
 * @param bool $dry_run Report only.
 */
function kp_migrate_08( $dry_run = false ) {
	if ( ! taxonomy_exists( KP_TECHNOLOGY_TAX ) ) {
		WP_CLI::error( 'The kp_technology taxonomy is not registered. Is the Keypress theme active?' );
	}

	$changed = kp_migrate_08_terms( $dry_run );
	$changed = kp_migrate_08_assign( $dry_run ) || $changed;
	$changed = kp_migrate_08_fill_results( $dry_run ) || $changed;

	if ( ! $dry_run ) {
		flush_rewrite_rules( false );
		WP_CLI::log( 'Flushed rewrite rules.' );
	}

	if ( $changed && ! $dry_run && function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
		WP_CLI::log( 'Flushed W3 Total Cache.' );
	}

	kp_migrate_08_report();
}

/**
 * Figures each case study already states in its own text, keyed by slug.
 * `placeholder`: a size or scale figure rather than a result, shown until
 * the client supplies a real result (the report lists them).
 *
 * @return array<string, array{number: string, label: string, source: string, placeholder?: bool}>
 */
function kp_migrate_08_results() {
	return array(
		'custom-software-business-process-automation-ticket-processing' => array(
			'number' => '~6x',
			'label'  => 'less manual labor in ticket processing',
			'source' => 'Custom software reduces manual labor by ~6x',
		),
		'business-process-automation-software-manual-data-entry-3rd-party-integration' => array(
			'number' => '~40%',
			'label'  => 'reduction in manual labor',
			'source' => 'Manual labor reduction of ~40%',
		),
		'in-place-modernization-strangler-fig-of-mission-critical-legacy-software' => array(
			'number' => '0',
			'label'  => 'downtime during or after modernization',
			'source' => '0 down time during or after modernization',
		),
		// Placeholders.
		'custom-bi-software-helps-leadership-keep-pulse-on-organizational-performance' => array(
			'number'      => '450+',
			'label'       => 'clinics reporting from one BI app',
			'source'      => 'managed over 450 audiology clinics … data from each of the 3 EMR systems',
			'placeholder' => true,
		),
		'on-prem-data-warehouse-enables-organization-to-build-power-bi-dashboards' => array(
			'number'      => '2',
			'label'       => 'core systems joined in one data warehouse',
			'source'      => '2 mission critical systems: an on prem ERP, and a custom LIMS application',
			'placeholder' => true,
		),
		'rapid-development-of-a-telehealth-software-platform' => array(
			'number'      => '200+',
			'label'       => 'clinics moved to telehealth during COVID',
			'source'      => 'operating 200+ clinics nationwide … when the COVID-19 Pandemic shuttered their clinics',
			'placeholder' => true,
		),
		'improving-customer-experience-with-custom-software' => array(
			'number'      => '100K+',
			'label'       => "calls a year with the caller's account on screen",
			'source'      => 'call centers receiving over 100K calls annually',
			'placeholder' => true,
		),
	);
}

/**
 * Fill in those results where the result number is still empty.
 *
 * @param bool $dry_run Report only.
 * @return bool Whether something changed (or would change).
 */
function kp_migrate_08_fill_results( $dry_run ) {
	$changed = false;

	foreach ( kp_migrate_08_results() as $slug => $result ) {
		$post = get_page_by_path( $slug, OBJECT, KP_CASE_STUDY_TYPE );
		if ( ! $post ) {
			WP_CLI::warning( "Results: no case study with the slug \"{$slug}\"; skipped." );
			continue;
		}

		if ( '' !== kp_case_study_text( $post->ID, 'kp_cs_result_number' ) ) {
			WP_CLI::log( "Results: #{$post->ID} already has a result number; left alone." );
			continue;
		}

		WP_CLI::log( sprintf( 'Results: #%d gets "%s %s"%s (from its text: "%s").', $post->ID, $result['number'], $result['label'], empty( $result['placeholder'] ) ? '' : ' as a placeholder', $result['source'] ) );
		$changed = true;

		if ( $dry_run ) {
			continue;
		}

		if ( function_exists( 'update_field' ) ) {
			update_field( 'field_kp_cs_result_number', $result['number'], $post->ID );
			if ( '' === kp_case_study_text( $post->ID, 'kp_cs_result_label' ) ) {
				update_field( 'field_kp_cs_result_label', $result['label'], $post->ID );
			}
		} else {
			update_post_meta( $post->ID, 'kp_cs_result_number', $result['number'] );
			if ( '' === kp_case_study_text( $post->ID, 'kp_cs_result_label' ) ) {
				update_post_meta( $post->ID, 'kp_cs_result_label', $result['label'] );
			}
		}
	}

	return $changed;
}

/**
 * Create the seed technologies.
 *
 * @param bool $dry_run Report only.
 * @return bool Whether something changed (or would change).
 */
function kp_migrate_08_terms( $dry_run ) {
	$changed = false;

	foreach ( kp_technology_seed() as $slug => $name ) {
		if ( get_term_by( 'slug', $slug, KP_TECHNOLOGY_TAX ) ) {
			WP_CLI::log( "Technology \"{$name}\": exists." );
			continue;
		}

		$changed = true;
		if ( $dry_run ) {
			WP_CLI::log( "Technology \"{$name}\": would be created." );
			continue;
		}

		$result = wp_insert_term( $name, KP_TECHNOLOGY_TAX, array( 'slug' => $slug ) );
		if ( is_wp_error( $result ) ) {
			WP_CLI::warning( "Technology \"{$name}\": " . $result->get_error_message() );
		} else {
			WP_CLI::log( "Technology \"{$name}\": created." );
		}
	}

	return $changed;
}

/**
 * Technologies for one case study from its tags and title, in display order,
 * at most three.
 *
 * @param WP_Post $post Case study.
 * @return string[] Technology slugs.
 */
function kp_migrate_08_guess( $post ) {
	$tags = wp_get_post_terms( $post->ID, 'post_tag', array( 'fields' => 'names' ) );
	$tags = is_array( $tags ) ? array_map( 'strtolower', array_map( 'trim', $tags ) ) : array();
	$slugs = array();

	foreach ( kp_migrate_08_map() as $slug => $rule ) {
		$match = (bool) array_intersect( $rule['tags'], $tags );
		foreach ( $rule['title'] as $word ) {
			if ( ! $match && false !== stripos( $post->post_title, $word ) ) {
				$match = true;
			}
		}
		if ( $match ) {
			$slugs[] = $slug;
		}
	}

	// Map order is display order (kp_technology_seed()).
	return array_slice( $slugs, 0, KP_CS_MAX_TECH );
}

/**
 * Assign technologies to case studies that have none.
 *
 * @param bool $dry_run Report only.
 * @return bool Whether something changed (or would change).
 */
function kp_migrate_08_assign( $dry_run ) {
	$changed = false;
	$posts   = get_posts(
		array(
			'post_type'      => KP_CASE_STUDY_TYPE,
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	foreach ( $posts as $post ) {
		$label    = "#{$post->ID} {$post->post_title}";
		$existing = wp_get_object_terms( $post->ID, KP_TECHNOLOGY_TAX, array( 'fields' => 'names' ) );

		if ( ! is_wp_error( $existing ) && ! empty( $existing ) ) {
			WP_CLI::log( "{$label}: already has technologies (" . implode( ', ', $existing ) . ').' );
			continue;
		}

		$slugs = kp_migrate_08_guess( $post );
		if ( empty( $slugs ) ) {
			WP_CLI::log( "{$label}: no technology found in its tags; set one by hand." );
			continue;
		}

		$names = array();
		foreach ( $slugs as $slug ) {
			$names[] = kp_technology_seed()[ $slug ];
		}

		$changed = true;
		if ( $dry_run ) {
			WP_CLI::log( "{$label}: would get " . implode( ', ', $names ) . '.' );
			continue;
		}

		$result = wp_set_object_terms( $post->ID, $slugs, KP_TECHNOLOGY_TAX, false );
		if ( is_wp_error( $result ) ) {
			WP_CLI::warning( "{$label}: " . $result->get_error_message() );
		} else {
			WP_CLI::log( "{$label}: set to " . implode( ', ', $names ) . '.' );
		}
	}

	return $changed;
}

/**
 * List what the client still has to supply, as a table.
 */
function kp_migrate_08_report() {
	$posts = get_posts(
		array(
			'post_type'      => KP_CASE_STUDY_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	$placeholders = array();
	foreach ( kp_migrate_08_results() as $slug => $result ) {
		if ( ! empty( $result['placeholder'] ) ) {
			$placeholders[ $slug ] = $result['number'];
		}
	}

	$rows = array();
	foreach ( $posts as $post ) {
		$missing = array();
		if ( isset( $placeholders[ $post->post_name ] ) && kp_case_study_text( $post->ID, 'kp_cs_result_number' ) === $placeholders[ $post->post_name ] ) {
			$missing[] = 'real result (placeholder shown)';
		}
		foreach (
			array(
				'kp_cs_result_number' => 'result number',
				'kp_cs_result_label'  => 'result label',
				'kp_cs_card_headline' => 'card headline',
				'kp_cs_industry'      => 'industry',
			) as $key => $name
		) {
			if ( '' === kp_case_study_text( $post->ID, $key ) ) {
				$missing[] = $name;
			}
		}
		if ( $missing ) {
			$rows[] = array(
				'ID'      => $post->ID,
				'title'   => $post->post_title,
				'missing' => implode( ', ', $missing ),
			);
		}
	}

	if ( empty( $rows ) ) {
		WP_CLI::log( 'Every published case study has its result, headline and industry, and no placeholders are left.' );
		return;
	}

	WP_CLI::log( '' );
	WP_CLI::log( count( $rows ) . ' published case studies still need content from the client (Case Studies > edit > "Case study card and results"):' );
	WP_CLI\Utils\format_items( 'table', $rows, array( 'ID', 'title', 'missing' ) );
}
