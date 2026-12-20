<?php
/**
 * Plugin Name:       Gov Facilities
 * Description:       Parks, shelters, community rooms and halls you can book: capacity, amenities, rates, hours, accessibility, virtual tour, rental packet, a map pin, an availability calendar of confirmed bookings and a booking request form that refuses times already taken, or an outside booking link.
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
					'tour_url'      => array(
						'type'      => 'url',
						'label'     => __( 'Virtual tour (360° or video)', 'gov-facilities' ),
						'link_text' => __( 'Take the virtual tour', 'gov-facilities' ),
					),
					'packet'        => array(
						'type'  => 'attachment',
						'label' => __( 'Rental packet (PDF)', 'gov-facilities' ),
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
		$r->content_type(
			'gov_booking',
			array(
				'label'          => __( 'Facility bookings', 'gov-facilities' ),
				'singular'       => __( 'Booking', 'gov-facilities' ),
				'public'         => false,
				'archive'        => false,
				'icon'           => 'dashicons-calendar',
				'supports'       => array( 'title', 'editor', 'revisions' ),
				'display_fields' => false,
				'fields'         => array(
					'facility'  => array(
						'type'      => 'post',
						'post_type' => 'gov_facility',
						'label'     => __( 'Facility', 'gov-facilities' ),
						'required'  => true,
					),
					'start'     => array(
						'type'     => 'datetime',
						'label'    => __( 'Starts', 'gov-facilities' ),
						'required' => true,
						'help'     => __( 'Publish the booking to confirm it. Confirmed bookings show as taken on the facility page and new requests for that time are refused.', 'gov-facilities' ),
					),
					'end'       => array(
						'type'  => 'datetime',
						'label' => __( 'Ends', 'gov-facilities' ),
					),
					'organizer' => array( 'label' => __( 'Group or organizer', 'gov-facilities' ) ),
					'attendees' => array(
						'type'  => 'number',
						'label' => __( 'Expected attendance', 'gov-facilities' ),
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

/** Bookings are staff records: not in the REST API, only their busy times through /availability. */
add_filter(
	'register_post_type_args',
	static function ( $args, $type ) {
		if ( 'gov_booking' === $type ) {
			$args['show_in_rest'] = false;
		}
		return $args;
	},
	10,
	2
);

/**
 * Confirmed busy times of a facility from today on, for the page and the API.
 *
 * @return array<int,array{start:string,end:string}>
 */
function gov_facilities_busy( int $facility, int $days = 90 ): array {
	$from = current_time( 'Y-m-d' );
	$to   = gmdate( 'Y-m-d', strtotime( $from . ' +' . $days . ' days' ) );
	$ids  = get_posts(
		array(
			'post_type'   => 'gov_booking',
			'post_status' => 'publish',
			'numberposts' => 300,
			'fields'      => 'ids',
			'meta_key'    => 'gov_start', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'     => 'meta_value',
			'order'       => 'ASC',
			'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'key'   => 'gov_facility',
					'value' => (string) $facility,
				),
				array(
					'key'     => 'gov_start',
					'value'   => array( $from, $to . 'T23:59' ),
					'compare' => 'BETWEEN',
				),
			),
		)
	);
	return array_map(
		static fn( $id ) => array(
			'start' => Registry::get( $id, 'start' ),
			'end'   => Registry::get( $id, 'end' ),
		),
		$ids
	);
}

/** Facility pages list the times already booked, so people can pick a free one. */
add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! is_singular( 'gov_facility' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$busy = gov_facilities_busy( (int) get_the_ID() );
		$out  = '<section class="gov-availability" aria-labelledby="gov-availability-h"><h2 id="gov-availability-h">' . esc_html__( 'Already booked', 'gov-facilities' ) . '</h2>';
		if ( ! $busy ) {
			$out .= '<p>' . esc_html__( 'No bookings in the next 90 days.', 'gov-facilities' ) . '</p>';
		} else {
			$out .= '<ul>';
			foreach ( $busy as $b ) {
				$start = strtotime( str_replace( 'T', ' ', $b['start'] ) );
				$end   = $b['end'] ? strtotime( str_replace( 'T', ' ', $b['end'] ) ) : 0;
				$out  .= '<li><time datetime="' . esc_attr( $b['start'] ) . '">' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $start, new DateTimeZone( 'UTC' ) ) ) . '</time>' . ( $end ? ' – ' . esc_html( wp_date( gmdate( 'Y-m-d', $start ) === gmdate( 'Y-m-d', $end ) ? get_option( 'time_format' ) : get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $end, new DateTimeZone( 'UTC' ) ) ) : '' ) . '</li>';
			}
			$out .= '</ul>';
		}
		return $content . $out . '</section>';
	},
	15
);

/** GET /wp-json/gov/v1/facilities/{id}/availability: busy times only, no names. */
add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'gov/v1',
			'/facilities/(?P<id>\d+)/availability',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => static function ( WP_REST_Request $req ) {
					$p = get_post( (int) $req['id'] );
					if ( ! $p || 'gov_facility' !== $p->post_type || 'publish' !== $p->post_status ) {
						return new WP_REST_Response( array( 'message' => 'not_found' ), 404 );
					}
					return array(
						'facility' => $p->ID,
						'busy'     => gov_facilities_busy( $p->ID ),
					);
				},
			)
		);
	}
);
