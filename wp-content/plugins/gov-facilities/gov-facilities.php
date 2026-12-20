<?php
/**
 * Plugin Name:       Gov Facilities
 * Description:       Parks, shelters, community rooms and halls you can book: capacity, amenities, rates, hours, accessibility, a map pin and a reservation request form or outside booking link.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-facilities
 * Gov Group:         Services
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

use Grepic\GovCore\Registry;

add_action(
	'gov_core_init',
	static function ( Registry $r ) {
		$r->content_type(
			'gov_facility',
			array(
				'label'    => __( 'Facilities', 'gov-facilities' ),
				'singular' => __( 'Facility', 'gov-facilities' ),
				'slug'     => 'facilities',
				'icon'     => 'dashicons-building',
				'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
				'schema'   => 'gov_facilities_schema',
				'fields'   => array(
					'address'       => array(
						'type'  => 'textarea',
						'label' => __( 'Address', 'gov-facilities' ),
					),
					'capacity'      => array(
						'type'  => 'number',
						'label' => __( 'Capacity (people)', 'gov-facilities' ),
					),
					'amenities'     => array(
						'type'  => 'textarea',
						'label' => __( 'Amenities', 'gov-facilities' ),
						'help'  => __( 'One per line, e.g. Kitchen, Restrooms, Parking, Wi-Fi.', 'gov-facilities' ),
					),
					'rates'         => array(
						'type'  => 'textarea',
						'label' => __( 'Rates', 'gov-facilities' ),
						'help'  => __( 'E.g. Residents $25/hour, Non-residents $40/hour, deposit $100.', 'gov-facilities' ),
					),
					'hours'         => array(
						'type'  => 'textarea',
						'label' => __( 'Hours available', 'gov-facilities' ),
					),
					'accessibility' => array(
						'type'  => 'textarea',
						'label' => __( 'Accessibility', 'gov-facilities' ),
						'help'  => __( 'Step-free entrance, accessible restroom, hearing loop…', 'gov-facilities' ),
					),
					'booking_url'   => array(
						'type'  => 'url',
						'label' => __( 'Book online (outside system)', 'gov-facilities' ),
						'help'  => __( 'E.g. CivicRec, RecDesk, ActiveNet. Leave empty to use the form below.', 'gov-facilities' ),
					),
					'form'          => array(
						'type'      => 'post',
						'label'     => __( 'Reservation or registration form', 'gov-facilities' ),
						'post_type' => 'gov_form',
						'help'      => __( 'A form from Online forms, shown under the text. Set a limit on the form to close it when places run out.', 'gov-facilities' ),
					),
					'contact_email' => array(
						'type'  => 'email',
						'label' => __( 'Contact email', 'gov-facilities' ),
					),
					'phone'         => array(
						'type'  => 'tel',
						'label' => __( 'Phone', 'gov-facilities' ),
					),
					'lat'           => array(
						'type'   => 'number',
						'label'  => __( 'Latitude', 'gov-facilities' ),
						'hidden' => true,
					),
					'lng'           => array(
						'type'   => 'number',
						'label'  => __( 'Longitude', 'gov-facilities' ),
						'hidden' => true,
					),
				),
			)
		);
		$r->taxonomy(
			'gov_facility_type',
			array( 'gov_facility' ),
			array(
				'label' => __( 'Facility types', 'gov-facilities' ),
				'slug'  => 'facility-type',
				'terms' => array( 'Park shelter', 'Community room', 'Sports field', 'Gym', 'Pool', 'Event hall' ),
			)
		);
	}
);

function gov_facilities_schema( WP_Post $p ): array {
	return array_filter(
		array(
			'@type'                   => 'CivicStructure',
			'name'                    => get_the_title( $p ),
			'url'                     => get_permalink( $p ),
			'address'                 => Registry::get( $p->ID, 'address' ),
			'maximumAttendeeCapacity' => (int) Registry::get( $p->ID, 'capacity' ) ?: null,
			'telephone'               => Registry::get( $p->ID, 'phone' ),
			'amenityFeature'          => array_values(
				array_map(
					static fn( $a ) => array(
						'@type' => 'LocationFeatureSpecification',
						'name'  => $a,
						'value' => true,
					),
					array_filter( array_map( 'trim', explode( "\n", Registry::get( $p->ID, 'amenities' ) ) ) )
				)
			) ?: null,
		)
	);
}
