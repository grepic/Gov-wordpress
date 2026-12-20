<?php
/**
 * Test bootstrap. The unit suite runs without WordPress; the integration
 * suite boots the WordPress test library (needs a MySQL/MariaDB database,
 * see tests/wp-tests-config.php).
 */

$root = dirname( __DIR__ );
require_once $root . '/vendor/autoload.php';

$argv_str    = implode( ' ', $_SERVER['argv'] ?? array() );
$integration = false !== strpos( $argv_str, 'integration' ) || getenv( 'GOV_INTEGRATION' );

if ( ! $integration ) {
	define( 'ABSPATH', $root . '/vendor/wordpress/wordpress/' );
	$p = $root . '/wp-content/plugins';
	require_once $p . '/gov-core/includes/Sanitizer.php';
	require_once $p . '/gov-core/includes/Profiles.php';
	require_once $p . '/gov-accessibility/includes/Checker.php';
	require_once $p . '/gov-events/includes/Ical.php';
	require_once $p . '/gov-search/includes/Synonyms.php';
	require_once $p . '/gov-redirects/includes/Redirects.php';
	require_once $p . '/gov-forms/includes/Spec.php';
	require_once $p . '/gov-sso/includes/Oidc.php';
	require_once $p . '/gov-newsletter/includes/Newsletter.php';
	require_once $p . '/gov-social/includes/Share.php';
	require_once $p . '/gov-core/includes/Llms.php';
	require_once $p . '/gov-core/includes/Importer.php';
	require_once $p . '/gov-core/includes/Demo.php';
	require_once $p . '/gov-core/includes/Icons.php';
	require_once $p . '/gov-lookup/includes/Lookup.php';
	return;
}

putenv( 'WP_PHPUNIT__TESTS_CONFIG=' . __DIR__ . '/wp-tests-config.php' );
$tests_dir = getenv( 'WP_PHPUNIT__DIR' ) ?: $root . '/vendor/wp-phpunit/wp-phpunit';
require_once $tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () use ( $root ) {
		$plugins = $root . '/wp-content/plugins';
		require_once $plugins . '/gov-core/gov-core.php';
		foreach ( glob( $plugins . '/gov-*/gov-*.php' ) as $file ) {
			if ( false === strpos( $file, '/gov-core/' ) ) {
				require_once $file;
			}
		}
		// Pretend every feature is active so Features::all() reports them as on.
		$active = array();
		foreach ( glob( $plugins . '/gov-*/gov-*.php' ) as $file ) {
			$active[] = basename( dirname( $file ) ) . '/' . basename( $file );
		}
		update_option( 'active_plugins', $active );
	}
);

tests_add_filter(
	'init',
	static function () {
		\Grepic\Gov\Redirects\Redirects::install();
	},
	1
);

require_once $tests_dir . '/includes/bootstrap.php';
