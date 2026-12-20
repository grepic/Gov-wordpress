<?php
use Grepic\GovCore\Sanitizer;
use Grepic\GovCore\Profiles;
use PHPUnit\Framework\TestCase;

final class CoreTest extends TestCase {

	public function test_sanitizer_dates_and_numbers(): void {
		$this->assertSame( '2027-01-06', Sanitizer::clean( '2027-01-06', array( 'type' => 'date' ) ) );
		$this->assertSame( '', Sanitizer::clean( '2027-02-30', array( 'type' => 'date' ) ) );
		$this->assertSame( '2027-01-06T13:00', Sanitizer::clean( '2027-01-06 13:00:00', array( 'type' => 'datetime' ) ) );
		$this->assertSame( '', Sanitizer::clean( 'tomorrow', array( 'type' => 'datetime' ) ) );
		$this->assertSame( '34.36', Sanitizer::clean( '34.36', array( 'type' => 'number' ) ) );
		$this->assertSame( '', Sanitizer::clean( '12abc', array( 'type' => 'number' ) ) );
		$this->assertSame( '1', Sanitizer::clean( 'on', array( 'type' => 'checkbox' ) ) );
		$this->assertSame( 'open', Sanitizer::clean( 'open', array( 'type' => 'select', 'options' => array( 'open' => 'Open' ) ) ) );
		$this->assertSame( '', Sanitizer::clean( 'hacked', array( 'type' => 'select', 'options' => array( 'open' => 'Open' ) ) ) );
		$this->assertSame( '', Sanitizer::clean( 'javascript:alert(1)', array( 'type' => 'url' ) ) );
		$this->assertSame( '', Sanitizer::clean( array( 'x' ), array( 'type' => 'text' ) ) );
	}

	public function test_profile_parse_rejects_bad_input(): void {
		$this->assertNull( Profiles::parse( '{"name":"no id"}' ) );
		$this->assertNull( Profiles::parse( '{"id":"Bad Id"}' ) );
		$p = Profiles::parse( '{"id":"x","features":["gov-news","gov-core","evil","gov-news"]}' );
		$this->assertSame( array( 'gov-news' ), $p['features'] );
	}

	public function test_profile_plan(): void {
		$features = array(
			'gov-accessibility' => array( 'active' => false, 'required' => true ),
			'gov-news'          => array( 'active' => false, 'required' => false ),
			'gov-jobs'          => array( 'active' => true, 'required' => false ),
			'gov-events'        => array( 'active' => true, 'required' => false ),
		);
		$plan     = Profiles::plan( array( 'features' => array( 'gov-news', 'gov-events', 'gov-tourism' ) ), $features );
		$this->assertEqualsCanonicalizing( array( 'gov-news', 'gov-accessibility' ), $plan['enable'] );
		$this->assertSame( array( 'gov-jobs' ), $plan['disable'] );
		$this->assertSame( array( 'gov-tourism' ), $plan['missing'] );
		$all = Profiles::plan( array( 'features' => array(), 'all' => true ), $features );
		$this->assertEqualsCanonicalizing( array( 'gov-news', 'gov-accessibility' ), $all['enable'] );
		$this->assertSame( array(), $all['disable'] );
		$keep = Profiles::plan( array( 'features' => array( 'gov-news' ) ), $features, false );
		$this->assertSame( array(), $keep['disable'] );
	}

	public function test_all_shipped_profiles_are_valid(): void {
		$files = glob( dirname( __DIR__, 2 ) . '/wp-content/plugins/gov-core/profiles/*.json' );
		$this->assertNotEmpty( $files );
		$plugins = array_map( 'basename', glob( dirname( __DIR__, 2 ) . '/wp-content/plugins/gov-*', GLOB_ONLYDIR ) );
		foreach ( $files as $file ) {
			$p = Profiles::parse( file_get_contents( $file ) );
			$this->assertNotNull( $p, basename( $file ) );
			$this->assertSame( basename( $file, '.json' ), $p['id'] );
			foreach ( $p['features'] as $slug ) {
				$this->assertContains( $slug, $plugins, "$slug in " . basename( $file ) . ' is not an installed feature' );
			}
		}
	}
}
