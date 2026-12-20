<?php
/**
 * Plugin Name:       Gov Economic Development
 * Description:       Available sites and buildings with a site selector (type, sale/lease, acreage), brochures and business incentives.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-econdev
 * Gov Group:         Sector
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'gov_core_init',
	static function ( \Grepic\GovCore\Registry $r ) {
		$r->content_type(
			'gov_property',
			array(
				'label'    => __( 'Available sites', 'gov-econdev' ),
				'singular' => __( 'Site / building', 'gov-econdev' ),
				'slug'     => 'sites',
				'icon'     => 'dashicons-store',
				'fields'   => array(
					'address'   => array(
						'type'  => 'textarea',
						'label' => __( 'Address', 'gov-econdev' ),
					),
					'offer'     => array(
						'type'    => 'select',
						'label'   => __( 'Offer', 'gov-econdev' ),
						'options' => array(
							'sale'  => __( 'For sale', 'gov-econdev' ),
							'lease' => __( 'For lease', 'gov-econdev' ),
							'both'  => __( 'Sale or lease', 'gov-econdev' ),
						),
					),
					'acreage'   => array(
						'type'  => 'number',
						'label' => __( 'Acres', 'gov-econdev' ),
					),
					'sqft'      => array(
						'type'  => 'number',
						'label' => __( 'Building size (sq ft)', 'gov-econdev' ),
					),
					'price'     => array( 'label' => __( 'Price / rate', 'gov-econdev' ) ),
					'zoning'    => array( 'label' => __( 'Zoning', 'gov-econdev' ) ),
					'utilities' => array(
						'type'  => 'textarea',
						'label' => __( 'Utilities & infrastructure', 'gov-econdev' ),
					),
					'brochure'  => array(
						'type'  => 'attachment',
						'label' => __( 'Brochure', 'gov-econdev' ),
					),
					'contact'   => array(
						'type'  => 'email',
						'label' => __( 'Contact', 'gov-econdev' ),
					),
					'lat'       => array(
						'type'   => 'number',
						'label'  => __( 'Latitude', 'gov-econdev' ),
						'hidden' => true,
					),
					'lng'       => array(
						'type'   => 'number',
						'label'  => __( 'Longitude', 'gov-econdev' ),
						'hidden' => true,
					),
				),
			)
		);
		$r->content_type(
			'gov_incentive',
			array(
				'label'    => __( 'Incentives', 'gov-econdev' ),
				'singular' => __( 'Incentive', 'gov-econdev' ),
				'slug'     => 'incentives',
				'icon'     => 'dashicons-money-alt',
				'fields'   => array(
					'eligibility' => array(
						'type'  => 'textarea',
						'label' => __( 'Eligibility', 'gov-econdev' ),
					),
					'amount'      => array( 'label' => __( 'Amount', 'gov-econdev' ) ),
					'apply_url'   => array(
						'type'  => 'url',
						'label' => __( 'Apply', 'gov-econdev' ),
					),
				),
			)
		);
		$r->taxonomy(
			'gov_property_type',
			array( 'gov_property' ),
			array(
				'label' => __( 'Site types', 'gov-econdev' ),
				'slug'  => 'site-type',
				'terms' => array( 'Industrial', 'Office', 'Retail', 'Greenfield', 'Mixed use' ),
			)
		);
	}
);

/** Site selector filters on the listing: ?site_type=industrial&offer=lease&min_acres=5 */
add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( is_admin() || ! $q->is_main_query() || ! $q->is_post_type_archive( 'gov_property' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters.
		$meta = array();
		if ( ! empty( $_GET['offer'] ) ) {
			$meta[] = array(
				'key'     => 'gov_offer',
				'value'   => array( sanitize_key( $_GET['offer'] ), 'both' ),
				'compare' => 'IN',
			);
		}
		if ( isset( $_GET['min_acres'] ) && is_numeric( $_GET['min_acres'] ) ) {
			$meta[] = array(
				'key'     => 'gov_acreage',
				'value'   => (float) $_GET['min_acres'],
				'compare' => '>=',
				'type'    => 'DECIMAL(10,2)',
			);
		}
		if ( $meta ) {
			$q->set( 'meta_query', $meta );
		}
		if ( ! empty( $_GET['site_type'] ) ) {
			$q->set(
				'tax_query',
				array(
					array(
						'taxonomy' => 'gov_property_type',
						'field'    => 'slug',
						'terms'    => sanitize_title( wp_unslash( $_GET['site_type'] ) ),
					),
				)
			);
		}
		// phpcs:enable
	}
);
