<?php
/**
 * Integration tests for the city modules: capital projects, engagement,
 * road closures, volunteering, address lookup and performance figures.
 */

use Grepic\GovCore\Registry;

final class CityTest extends WP_UnitTestCase {

	private function post( string $type, string $title, array $meta = array() ): int {
		$id = self::factory()->post->create(
			array(
				'post_type'  => $type,
				'post_title' => $title,
			)
		);
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, 'gov_' . $k, $v );
		}
		return $id;
	}

	public function test_city_types_exist(): void {
		foreach ( array( 'gov_capital_project', 'gov_consultation', 'gov_closure', 'gov_opportunity', 'gov_zone' ) as $type ) {
			$this->assertTrue( post_type_exists( $type ), $type );
		}
		$this->assertTrue( taxonomy_exists( 'gov_project_type' ) );
		$this->assertFalse( post_type_exists( 'gov_degree' ) );
		$cip = Registry::instance()->fields( 'gov_capital_project' );
		foreach ( array( 'status', 'budget', 'percent', 'contractor', 'lat', 'lng' ) as $key ) {
			$this->assertArrayHasKey( $key, $cip, $key );
		}
		$stat = Registry::instance()->fields( 'gov_stat' );
		foreach ( array( 'target', 'trend', 'period', 'goal' ) as $key ) {
			$this->assertArrayHasKey( $key, $stat, $key );
		}
		$this->assertFalse( get_post_type_object( 'gov_zone' )->public );
	}

	public function test_open_consultations(): void {
		$this->post( 'gov_consultation', 'Park plan', array( 'opens' => '2027-01-01', 'closes' => '2027-02-01' ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
		$this->post( 'gov_consultation', 'Budget survey', array( 'opens' => '2026-12-01', 'closes' => '2027-01-15' ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
		$this->post( 'gov_consultation', 'Old plan', array( 'closes' => '2026-11-01' ) );
		$open = wp_list_pluck( gov_engagement_open( '2026-12-20' ), 'post_title' );
		$this->assertSame( array( 'Budget survey' ), $open );
		$this->assertCount( 2, gov_engagement_open( '2027-01-10' ) );
	}

	public function test_current_closures(): void {
		$this->post( 'gov_closure', 'Main St repaving', array( 'start' => '2026-12-01T07:00', 'end' => '2027-01-05T18:00' ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
		$this->post( 'gov_closure', 'Bridge inspection', array( 'start' => '2026-11-01T07:00', 'end' => '2026-11-02T18:00' ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
		$this->post( 'gov_closure', 'Water main work', array( 'start' => '2026-12-15T07:00' ) );
		$titles = wp_list_pluck( gov_closures_current( '2026-12-20T09:00' ), 'post_title' );
		$this->assertSame( array( 'Main St repaving', 'Water main work' ), $titles );
	}

	public function test_address_lookup(): void {
		$this->post(
			'gov_zone',
			'Zone A',
			array(
				'streets'        => "Main Street 100-499 even\nElm Avenue",
				'trash_day'      => 'Tuesday',
				'district'       => 'District 2',
				'council_member' => 'Jordan Lee',
			)
		);
		$this->post(
			'gov_zone',
			'Zone B',
			array(
				'streets'   => 'Main Street 101-499 odd',
				'trash_day' => 'Thursday',
			)
		);
		$hit = gov_lookup( '120 Main St, Riverton' );
		$this->assertCount( 1, $hit );
		$this->assertSame( 'Tuesday', $hit[0]['answers']['trash_day']['value'] );
		$this->assertSame( 'Thursday', gov_lookup( '121 Main Street' )[0]['answers']['trash_day']['value'] );
		$this->assertSame( array(), gov_lookup( '9 Nowhere Rd' ) );
		$this->assertArrayNotHasKey( 'streets', gov_lookup( '5 Elm Ave' )[0]['answers'] );

		$html = do_shortcode( '[gov_lookup]' );
		$this->assertStringContainsString( 'autocomplete="street-address"', $html );
		$_GET['address'] = '120 Main St';
		$html            = do_shortcode( '[gov_lookup]' );
		unset( $_GET['address'] );
		$this->assertStringContainsString( 'Jordan Lee', $html );

		$req = new WP_REST_Request( 'GET', '/gov/v1/lookup' );
		$req->set_param( 'address', '5 Elm Avenue' );
		$res = rest_get_server()->dispatch( $req );
		$this->assertSame( 200, $res->get_status() );
		$this->assertSame( 'District 2', $res->get_data()['results'][0]['answers']['district']['value'] );
	}

	public function test_profiles_list_city_modules(): void {
		$dir = dirname( __DIR__, 2 ) . '/wp-content/plugins/gov-core/profiles/';
		$big = json_decode( (string) file_get_contents( $dir . 'large-city.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		foreach ( array( 'gov-capital-projects', 'gov-engagement', 'gov-closures', 'gov-volunteer', 'gov-lookup' ) as $f ) {
			$this->assertContains( $f, $big['features'], $f );
			$this->assertDirectoryExists( dirname( __DIR__, 2 ) . '/wp-content/plugins/' . $f );
		}
		foreach ( glob( $dir . '*.json' ) as $file ) {
			$p = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			foreach ( $p['features'] as $f ) {
				$this->assertDirectoryExists( dirname( __DIR__, 2 ) . '/wp-content/plugins/' . $f, basename( $file ) . ': ' . $f );
			}
		}
	}
}
