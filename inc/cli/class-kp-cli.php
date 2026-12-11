<?php
/**
 * WP-CLI: `wp kp migrate <spec>` runs the database migration for a spec.
 *
 * Each migration lives in inc/cli/migrations/NN-*.php and defines
 * kp_migrate_NN( bool $dry_run ). Migrations are idempotent.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

class KP_CLI {

	/**
	 * Run the database migration for a spec. Safe to run more than once.
	 *
	 * ## OPTIONS
	 *
	 * <spec>
	 * : Spec number, e.g. 04.
	 *
	 * [--dry-run]
	 * : Show what would change without saving anything.
	 *
	 * ## EXAMPLES
	 *
	 *     wp kp migrate 04
	 *     wp kp migrate 04 --dry-run
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Flags.
	 */
	public function migrate( $args, $assoc_args ) {
		$spec = sprintf( '%02d', absint( $args[0] ) );
		$dry  = (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'dry-run', false );

		$files = glob( __DIR__ . '/migrations/' . $spec . '-*.php' );
		if ( empty( $files ) ) {
			WP_CLI::error( "No migration for spec {$spec}." );
		}

		require_once $files[0];
		$function = 'kp_migrate_' . $spec;
		if ( ! function_exists( $function ) ) {
			WP_CLI::error( "{$function}() is not defined in " . basename( $files[0] ) . '.' );
		}

		if ( $dry ) {
			WP_CLI::log( 'Dry run: nothing will be saved.' );
		}

		$function( $dry );

		WP_CLI::success( $dry ? "Spec {$spec}: dry run finished." : "Spec {$spec}: migration finished." );
	}
}

WP_CLI::add_command( 'kp', 'KP_CLI' );
