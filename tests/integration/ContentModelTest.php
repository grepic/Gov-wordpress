<?php
/**
 * Integration tests: run inside WordPress (CI provides MySQL).
 */

use Grepic\GovCore\Registry;
use Grepic\GovCore\Features;
use Grepic\GovCore\Profiles;
use Grepic\GovCore\FieldDisplay;
use Grepic\Gov\Redirects\Redirects;

final class ContentModelTest extends WP_UnitTestCase {

	public function test_every_feature_registers_its_content_types(): void {
		foreach ( array( 'gov_news', 'gov_event', 'gov_department', 'gov_service', 'gov_person', 'gov_document', 'gov_meeting', 'gov_alert', 'gov_bid', 'gov_faq', 'gov_job', 'gov_location', 'gov_form', 'gov_form_entry', 'gov_listing', 'gov_itinerary', 'gov_property', 'gov_incentive' ) as $type ) {
			$this->assertTrue( post_type_exists( $type ), $type );
		}
		$this->assertTrue( get_post_type_object( 'gov_event' )->show_in_rest );
		$this->assertFalse( get_post_type_object( 'gov_alert' )->public );
		$this->assertFalse( get_post_type_object( 'gov_form_entry' )->show_in_rest );
	}

	public function test_default_terms_are_seeded(): void {
		Registry::instance()->seed_default_terms();
		$this->assertNotEmpty( term_exists( 'Press releases', 'gov_news_category' ) );
		$this->assertNotEmpty( term_exists( 'City Council', 'gov_public_body' ) );
	}

	public function test_meta_is_sanitized_on_save(): void {
		$id = self::factory()->post->create( array( 'post_type' => 'gov_event' ) );
		update_post_meta( $id, 'gov_start', '2027-05-01 18:30' );
		update_post_meta( $id, 'gov_online_url', 'javascript:alert(1)' );
		$this->assertSame( '2027-05-01T18:30', get_post_meta( $id, 'gov_start', true ) );
		$this->assertSame( '', get_post_meta( $id, 'gov_online_url', true ) );
	}

	public function test_fields_are_displayed_as_description_list(): void {
		$id = self::factory()->post->create( array( 'post_type' => 'gov_department' ) );
		update_post_meta( $id, 'gov_phone', '662-232-2400' );
		$html = FieldDisplay::render( get_post( $id ) );
		$this->assertStringContainsString( '<dl class="gov-fields">', $html );
		$this->assertStringContainsString( 'href="tel:6622322400"', $html );
	}

	public function test_alerts_hide_expired_and_announce_emergencies(): void {
		$live = self::factory()->post->create( array( 'post_type' => 'gov_alert', 'post_title' => 'Boil water notice' ) );
		update_post_meta( $live, 'gov_severity', 'emergency' );
		$old = self::factory()->post->create( array( 'post_type' => 'gov_alert', 'post_title' => 'Old closure' ) );
		update_post_meta( $old, 'gov_expires', '2020-01-01T00:00' );
		$html = gov_alerts_render();
		$this->assertStringContainsString( 'Boil water notice', $html );
		$this->assertStringContainsString( 'role="alert"', $html );
		$this->assertStringNotContainsString( 'Old closure', $html );
	}

	public function test_expired_bids_are_closed(): void {
		$id = self::factory()->post->create( array( 'post_type' => 'gov_bid' ) );
		update_post_meta( $id, 'gov_status', 'open' );
		update_post_meta( $id, 'gov_due', '2020-01-01T10:00' );
		$this->assertSame( 1, gov_bids_close_expired() );
		$this->assertSame( 'closed', get_post_meta( $id, 'gov_status', true ) );
	}

	public function test_redirects(): void {
		$this->assertTrue( Redirects::add( '/Departments/Parks.aspx', '/departments/parks/' ) );
		$row = Redirects::lookup( Redirects::normalize( '/departments/PARKS.aspx' ) );
		$this->assertSame( '/departments/parks/', $row['target'] );
	}

	public function test_accessibility_issues_are_stored_on_save(): void {
		$id = self::factory()->post->create( array( 'post_type' => 'page', 'post_content' => '<p><img src="x.jpg"> <a href="/a">click here</a></p>' ) );
		$codes = array_column( (array) get_post_meta( $id, '_gov_a11y_issues', true ), 'code' );
		$this->assertContains( 'img-alt-missing', $codes );
		$this->assertContains( 'link-generic', $codes );
	}

	public function test_search_api_uses_synonyms(): void {
		update_option( 'gov_search_synonyms', 'trash pickup = solid waste collection' );
		self::factory()->post->create( array( 'post_type' => 'gov_service', 'post_title' => 'Solid waste collection' ) );
		$req = new WP_REST_Request( 'GET', '/gov/v1/search' );
		$req->set_param( 'q', 'trash pickup' );
		$data = rest_do_request( $req )->get_data();
		$this->assertSame( 'Solid waste collection', $data['results'][0]['title'] );
	}

	public function test_profiles_plan_against_installed_features(): void {
		$features = Features::all();
		$this->assertArrayHasKey( 'gov-events', $features );
		$this->assertTrue( $features['gov-accessibility']['required'] );
		$plan = Profiles::plan( Profiles::all()['municipal-standard'], $features );
		$this->assertSame( array(), $plan['missing'] );
		$this->assertContains( 'gov-jobs', $plan['disable'] );
		$this->assertNotContains( 'gov-security', $plan['disable'] );
	}

	public function test_anonymous_users_cannot_list_users(): void {
		wp_set_current_user( 0 );
		$this->assertArrayNotHasKey( '/wp/v2/users', apply_filters( 'rest_endpoints', array( '/wp/v2/users' => array() ) ) );
	}

	public function test_members_only_content_is_hidden(): void {
		$id = self::factory()->post->create( array( 'post_type' => 'gov_document', 'post_title' => 'Board packet' ) );
		update_post_meta( $id, 'gov_members_only', '1' );
		wp_set_current_user( 0 );
		$q = new WP_Query( array( 'post_type' => 'gov_document', 's' => 'Board packet' ) );
		$this->assertSame( 0, $q->found_posts );
	}

	public function test_company_types_exist(): void {
		foreach ( array( 'gov_project', 'gov_testimonial', 'gov_plan' ) as $t ) {
			$this->assertTrue( post_type_exists( $t ), $t );
		}
		$this->assertTrue( taxonomy_exists( 'gov_sector' ) );
	}

	public function test_testimonials_need_consent(): void {
		$with    = self::factory()->post->create( array( 'post_type' => 'gov_testimonial', 'post_status' => 'publish', 'post_content' => 'Great service' ) );
		$without = self::factory()->post->create( array( 'post_type' => 'gov_testimonial', 'post_status' => 'publish', 'post_content' => 'Not cleared' ) );
		update_post_meta( $with, 'gov_consent', '1' );
		update_post_meta( $with, 'gov_person', 'Ana' );
		$ids = wp_list_pluck( gov_testimonials_get( 10 ), 'ID' );
		$this->assertContains( $with, $ids );
		$this->assertNotContains( $without, $ids );
	}

	public function test_newsletter_double_opt_in(): void {
		global $wpdb;
		reset_phpmailer_instance();
		$this->assertSame( 'lists', gov_newsletter_subscribe( 'ana@example.com', array( 'nope' ) ) );
		$this->assertSame( '', gov_newsletter_subscribe( 'Ana@Example.com', array( 'news' ) ) );
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE email = %s', gov_newsletter_table(), 'ana@example.com' ) );
		$this->assertSame( 'pending', $row->status );
		$mail = tests_retrieve_phpmailer_instance()->get_sent();
		$this->assertStringContainsString( 'gov_nl=confirm', $mail->body );
	}

	public function test_multilingual_registers_types_for_polylang(): void {
		$types = apply_filters( 'pll_get_post_types', array(), false );
		$this->assertArrayHasKey( 'gov_event', $types );
		$this->assertArrayNotHasKey( 'gov_form_entry', $types );
		$this->assertSame( '', gov_multilingual_switcher() );
	}

	public function test_full_profile_switches_everything_on(): void {
		$plan = Profiles::plan( Profiles::all()['full'], Features::all() );
		$this->assertSame( array(), $plan['disable'] );
	}
}
