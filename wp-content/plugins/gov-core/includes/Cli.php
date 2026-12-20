<?php
/**
 * WP-CLI: wp gov features list|enable|disable, wp gov profile list|show|apply.
 *
 * @package Grepic\GovCore
 */

namespace Grepic\GovCore;

use WP_CLI;

/**
 * Manage gov-site features and tender profiles.
 */
final class Cli {

	/**
	 * Feature switchboard.
	 *
	 * ## OPTIONS
	 *
	 * <action>
	 * : list, enable or disable.
	 *
	 * [<feature>...]
	 * : Feature slugs, e.g. gov-events.
	 *
	 * [--force]
	 * : Allow switching off required features.
	 *
	 * [--format=<format>]
	 * : table, json or csv. Default table.
	 *
	 * ## EXAMPLES
	 *
	 *     wp gov features list
	 *     wp gov features enable gov-events gov-meetings
	 *     wp gov features disable gov-jobs
	 *
	 * @param array $args  Positional.
	 * @param array $assoc Flags.
	 */
	public function features( array $args, array $assoc ): void {
		$action = array_shift( $args );
		switch ( $action ) {
			case 'list':
				$rows = array_map(
					static fn( $f ) => array(
						'feature'  => $f['slug'],
						'group'    => $f['group'],
						'status'   => $f['active'] ? 'on' : 'off',
						'required' => $f['required'] ? 'yes' : '',
					),
					array_values( Features::all() )
				);
				WP_CLI\Utils\format_items( $assoc['format'] ?? 'table', $rows, array( 'feature', 'group', 'status', 'required' ) );
				return;
			case 'enable':
				$this->report( Features::enable( $args ), 'Switched on.' );
				return;
			case 'disable':
				$this->report( Features::disable( $args, isset( $assoc['force'] ) ), 'Switched off.' );
				return;
			default:
				WP_CLI::error( 'Use: list, enable or disable.' );
		}
	}

	/**
	 * Tender profiles.
	 *
	 * ## OPTIONS
	 *
	 * <action>
	 * : list, show or apply.
	 *
	 * [<id>]
	 * : Profile id, e.g. municipal-standard.
	 *
	 * [--keep]
	 * : Keep features the profile does not list.
	 *
	 * [--dry-run]
	 * : Only print the plan.
	 *
	 * ## EXAMPLES
	 *
	 *     wp gov profile list
	 *     wp gov profile apply municipal-standard --dry-run
	 *
	 * @param array $args  Positional.
	 * @param array $assoc Flags.
	 */
	public function profile( array $args, array $assoc ): void {
		$action   = $args[0] ?? 'list';
		$id       = $args[1] ?? '';
		$profiles = Profiles::all();
		if ( 'list' === $action ) {
			$rows = array_map(
				static fn( $p ) => array(
					'id'       => $p['id'],
					'name'     => $p['name'],
					'features' => count( $p['features'] ),
				),
				array_values( $profiles )
			);
			WP_CLI\Utils\format_items( 'table', $rows, array( 'id', 'name', 'features' ) );
			return;
		}
		if ( ! isset( $profiles[ $id ] ) ) {
			WP_CLI::error( "Unknown profile '$id'." );
		}
		$plan = Profiles::plan( $profiles[ $id ], Features::all(), ! isset( $assoc['keep'] ) );
		if ( 'show' === $action || isset( $assoc['dry-run'] ) ) {
			WP_CLI::log( 'Profile: ' . $profiles[ $id ]['name'] );
			WP_CLI::log( 'Features: ' . implode( ', ', $profiles[ $id ]['features'] ) );
			WP_CLI::log( 'Would switch on: ' . ( implode( ', ', $plan['enable'] ) ?: '-' ) );
			WP_CLI::log( 'Would switch off: ' . ( implode( ', ', $plan['disable'] ) ?: '-' ) );
			WP_CLI::log( 'Not installed: ' . ( implode( ', ', $plan['missing'] ) ?: '-' ) );
			return;
		}
		if ( 'apply' !== $action ) {
			WP_CLI::error( 'Use: list, show or apply.' );
		}
		$result = Profiles::apply( $id, ! isset( $assoc['keep'] ) );
		if ( $result['missing'] ) {
			WP_CLI::warning( 'Not installed: ' . implode( ', ', $result['missing'] ) );
		}
		$this->report( $result['errors'], sprintf( 'Profile %s applied: %d on, %d off.', $id, count( $result['enable'] ), count( $result['disable'] ) ) );
	}

	private function report( array $errors, string $ok ): void {
		foreach ( $errors as $slug => $msg ) {
			WP_CLI::warning( "$slug: $msg" );
		}
		$errors ? WP_CLI::error( 'Finished with errors.' ) : WP_CLI::success( $ok );
	}
}
