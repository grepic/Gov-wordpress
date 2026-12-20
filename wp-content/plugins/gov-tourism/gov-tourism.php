<?php
/**
 * Plugin Name:       Gov Tourism
 * Description:       Destination features: places to go (stay, eat, outdoors…), itineraries and town pages; events can be filtered by town.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-tourism
 * Gov Group:         Sector
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'gov_core_init',
	static function ( \Grepic\GovCore\Registry $r ) {
		$r->content_type(
			'gov_listing',
			array(
				'label'    => __( 'Places to go', 'gov-tourism' ),
				'singular' => __( 'Listing', 'gov-tourism' ),
				'slug'     => 'places',
				'icon'     => 'dashicons-location-alt',
				'fields'   => array(
					'address'     => array(
						'type'  => 'textarea',
						'label' => __( 'Address', 'gov-tourism' ),
					),
					'phone'       => array(
						'type'  => 'tel',
						'label' => __( 'Phone', 'gov-tourism' ),
					),
					'website'     => array(
						'type'  => 'url',
						'label' => __( 'Website', 'gov-tourism' ),
					),
					'booking_url' => array(
						'type'      => 'url',
						'label'     => __( 'Book', 'gov-tourism' ),
						'link_text' => __( 'Book now', 'gov-tourism' ),
						'help'      => __( 'Outbound booking clicks are tracked as referrals by Gov Analytics.', 'gov-tourism' ),
					),
					'lat'         => array(
						'type'   => 'number',
						'label'  => __( 'Latitude', 'gov-tourism' ),
						'hidden' => true,
					),
					'lng'         => array(
						'type'   => 'number',
						'label'  => __( 'Longitude', 'gov-tourism' ),
						'hidden' => true,
					),
					'partner'     => array(
						'type'      => 'post',
						'post_type' => 'page',
						'label'     => __( 'Partner page', 'gov-tourism' ),
						'hidden'    => true,
					),
				),
				'schema'   => static fn( WP_Post $p ) => array_filter(
					array(
						'@type'     => 'TouristAttraction',
						'name'      => get_the_title( $p ),
						'url'       => get_permalink( $p ),
						'address'   => \Grepic\GovCore\Registry::get( $p->ID, 'address' ),
						'telephone' => \Grepic\GovCore\Registry::get( $p->ID, 'phone' ),
						'image'     => get_the_post_thumbnail_url( $p, 'large' ) ?: null,
					)
				),
			)
		);
		$r->content_type(
			'gov_itinerary',
			array(
				'label'    => __( 'Itineraries', 'gov-tourism' ),
				'singular' => __( 'Itinerary', 'gov-tourism' ),
				'slug'     => 'itineraries',
				'icon'     => 'dashicons-admin-site-alt3',
				'fields'   => array(
					'duration' => array( 'label' => __( 'Duration', 'gov-tourism' ) ),
					'season'   => array( 'label' => __( 'Best season', 'gov-tourism' ) ),
				),
			)
		);
		$r->taxonomy(
			'gov_town',
			array( 'gov_listing', 'gov_itinerary' ),
			array(
				'label' => __( 'Towns', 'gov-tourism' ),
				'slug'  => 'town',
			)
		);
		$r->taxonomy(
			'gov_listing_category',
			array( 'gov_listing' ),
			array(
				'label' => __( 'Listing categories', 'gov-tourism' ),
				'slug'  => 'place-category',
				'terms' => array( 'Stay', 'Eat & drink', 'Outdoors', 'Arts & history', 'Shopping' ),
			)
		);
		// Harmless when Gov Events is off: WordPress ignores unknown object types.
		$r->attach( 'gov_town', 'gov_event' );
	}
);
