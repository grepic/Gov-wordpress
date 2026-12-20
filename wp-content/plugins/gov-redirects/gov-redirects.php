<?php
/**
 * Plugin Name:       Gov Redirects
 * Description:       Migration redirects from the old site: CSV import (WP-CLI), case-insensitive matching of old .aspx/.php URLs, hit counts. Only applies to pages that would otherwise be 404.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-redirects
 * Gov Group:         Platform
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/Redirects.php';

use Grepic\Gov\Redirects\Redirects;

register_activation_hook( __FILE__, array( Redirects::class, 'install' ) );

/*
 * Also create the table when it is missing: activation hooks do not run when
 * a site is moved with the plugin already on, or when the plugin is symlinked.
 */
add_action(
	'plugins_loaded',
	static function () {
		if ( '1' !== get_option( 'gov_redirects_db' ) ) {
			Redirects::install();
			update_option( 'gov_redirects_db', '1', true );
		}
	}
);

/** Only 404s are checked, so redirects never override live content. */
add_action(
	'template_redirect',
	static function () {
		if ( ! is_404() ) {
			return;
		}
		$uri    = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- normalized below.
		$target = Redirects::lookup( Redirects::normalize( (string) $uri ) );
		if ( $target ) {
			wp_redirect( esc_url_raw( $target['target'] ), (int) $target['code'] ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- targets may be external (e.g. moved services).
			exit;
		}
	},
	1
);

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Manage migration redirects.
	 *
	 * ## EXAMPLES
	 *
	 *     wp gov-redirects import old-site-map.csv
	 *     wp gov-redirects add /Departments/Parks.aspx /departments/parks/
	 *     wp gov-redirects list
	 */
	WP_CLI::add_command(
		'gov-redirects',
		new class() {
			/**
			 * Import a CSV with columns: source,target[,code].
			 *
			 * <file>
			 * : CSV file.
			 */
			public function import( $args ) {
				$rows  = Redirects::parse_csv( (string) file_get_contents( $args[0] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				$count = 0;
				foreach ( $rows as $r ) {
					$count += Redirects::add( $r['source'], $r['target'], $r['code'] ) ? 1 : 0;
				}
				WP_CLI::success( "Imported $count redirects." );
			}

			/**
			 * Add one redirect.
			 *
			 * <source>
			 * : Old path.
			 *
			 * <target>
			 * : New URL or path.
			 *
			 * [--code=<code>]
			 * : 301 or 302. Default 301.
			 */
			public function add( $args, $assoc ) {
				Redirects::add( $args[0], $args[1], (int) ( $assoc['code'] ?? 301 ) ) ? WP_CLI::success( 'Added.' ) : WP_CLI::error( 'Invalid redirect.' );
			}

			/** List redirects. */
			public function list() {
				WP_CLI\Utils\format_items( 'table', Redirects::all(), array( 'source', 'target', 'code', 'hits' ) );
			}
		}
	);
}

/** Headless frontends ask before showing "not found": GET /wp-json/gov/v1/redirect?path=/old/page.aspx */
add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'gov/v1',
			'/redirect',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array( 'path' => array( 'required' => true ) ),
				'callback'            => static function ( WP_REST_Request $req ) {
					$hit = Redirects::lookup( Redirects::normalize( (string) $req['path'] ) );
					return $hit ? array(
						'target' => $hit['target'],
						'code'   => (int) $hit['code'],
					) : new WP_REST_Response( array( 'target' => null ), 404 );
				},
			)
		);
	}
);
