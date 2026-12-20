<?php
/**
 * Plugin Name:       Gov Address Lookup
 * Description:       "What's my…" lookup by street address: trash and recycling day, council district and member, polling place and anything else set per zone. Zones list their streets and house-number ranges; [gov_lookup] shows the form, GET /wp-json/gov/v1/lookup?address= answers headless frontends.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-lookup
 * Gov Group:         Engagement
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/Lookup.php';

use Grepic\Gov\Lookup\Lookup;
use Grepic\GovCore\Registry;

add_action(
	'gov_core_init',
	static function ( Registry $r ) {
		$r->content_type(
			'gov_zone',
			array(
				'label'    => __( 'Address lookup zones', 'gov-lookup' ),
				'singular' => __( 'Zone', 'gov-lookup' ),
				'public'   => false,
				'archive'  => false,
				'icon'     => 'dashicons-location-alt',
				'supports' => array( 'title' ),
				'fields'   => array(
					'streets'        => array(
						'type'     => 'textarea',
						'label'    => __( 'Streets in this zone', 'gov-lookup' ),
						'help'     => __( 'One per line: a street name, optionally a number range and odd or even, e.g. "Main St 100-499 even" or "Elm Avenue".', 'gov-lookup' ),
						'required' => true,
					),
					'trash_day'      => array( 'label' => __( 'Trash pickup day', 'gov-lookup' ) ),
					'recycling'      => array( 'label' => __( 'Recycling', 'gov-lookup' ) ),
					'yard_waste'     => array( 'label' => __( 'Yard waste', 'gov-lookup' ) ),
					'district'       => array( 'label' => __( 'Council district', 'gov-lookup' ) ),
					'council_member' => array( 'label' => __( 'Council member', 'gov-lookup' ) ),
					'polling_place'  => array( 'label' => __( 'Polling place', 'gov-lookup' ) ),
					'notes'          => array(
						'type'  => 'textarea',
						'label' => __( 'Notes', 'gov-lookup' ),
					),
				),
			)
		);
	}
);

/** Answer fields shown to residents, in order. */
function gov_lookup_fields(): array {
	$fields = Registry::instance()->fields( 'gov_zone' );
	unset( $fields['streets'] );
	return $fields;
}

/**
 * Zones an address is in, with their answers.
 *
 * @return array<int,array{zone:string,answers:array<string,array{label:string,value:string}>}>
 */
function gov_lookup( string $address ): array {
	$parsed = Lookup::address( $address );
	if ( ! $parsed ) {
		return array();
	}
	$out = array();
	foreach ( get_posts(
		array(
			'post_type'   => 'gov_zone',
			'numberposts' => 500,
		)
	) as $zone ) {
		if ( ! Lookup::matches( $parsed[0], $parsed[1], Lookup::ranges( (string) Registry::get( $zone->ID, 'streets' ) ) ) ) {
			continue;
		}
		$answers = array();
		foreach ( gov_lookup_fields() as $key => $f ) {
			$v = (string) Registry::get( $zone->ID, $key );
			if ( '' !== $v ) {
				$answers[ $key ] = array(
					'label' => $f['label'],
					'value' => $v,
				);
			}
		}
		$out[] = array(
			'zone'    => get_the_title( $zone ),
			'answers' => $answers,
		);
	}
	return $out;
}

/** [gov_lookup]: "Look up my pickup day, district and polling place." */
add_shortcode(
	'gov_lookup',
	static function () {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only lookup.
		$address = isset( $_GET['address'] ) ? sanitize_text_field( wp_unslash( $_GET['address'] ) ) : '';
		$out     = '<form class="gov-lookup" role="search" method="get"><p><label for="gov-lookup-address">' . esc_html__( 'Your street address', 'gov-lookup' ) . '</label><input id="gov-lookup-address" name="address" autocomplete="street-address" value="' . esc_attr( $address ) . '" placeholder="123 Main St"></p><p><button type="submit">' . esc_html__( 'Look up', 'gov-lookup' ) . '</button></p></form>';
		if ( '' === $address ) {
			return $out;
		}
		$found = gov_lookup( $address );
		if ( ! $found ) {
			return $out . '<p role="status">' . esc_html__( 'We could not find that address. Check the house number and street name, or contact the city.', 'gov-lookup' ) . '</p>';
		}
		$out .= '<div role="status">';
		foreach ( $found as $z ) {
			$out .= '<dl class="gov-fields">';
			foreach ( $z['answers'] as $a ) {
				$out .= '<div class="gov-field"><dt>' . esc_html( $a['label'] ) . '</dt><dd>' . esc_html( $a['value'] ) . '</dd></div>';
			}
			$out .= '</dl>';
		}
		return $out . '</div>';
	}
);

/** GET /wp-json/gov/v1/lookup?address=123+Main+St */
add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'gov/v1',
			'/lookup',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'address' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
				'callback'            => static fn( WP_REST_Request $req ) => array( 'results' => gov_lookup( mb_substr( (string) $req['address'], 0, 120 ) ) ),
			)
		);
	}
);
