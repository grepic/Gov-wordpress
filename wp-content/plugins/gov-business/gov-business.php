<?php
/**
 * Plugin Name:       Gov Business Directory
 * Description:       Local business and tenant directory: categories, owner tags (locally, minority, women, veteran owned), address and suite, hours, contacts, a map pin and LocalBusiness structured data. Businesses can ask to be listed through a form.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-business
 * Gov Group:         Sector
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

use Grepic\GovCore\Registry;

add_action(
	'gov_core_init',
	static function ( Registry $r ) {
		$r->content_type(
			'gov_business',
			array(
				'label'    => __( 'Business directory', 'gov-business' ),
				'singular' => __( 'Business', 'gov-business' ),
				'slug'     => 'businesses',
				'icon'     => 'dashicons-store',
				'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
				'fields'   => array(
					'address' => array(
						'type'  => 'textarea',
						'label' => __( 'Address', 'gov-business' ),
					),
					'suite'   => array(
						'label' => __( 'Suite / unit', 'gov-business' ),
						'help'  => __( 'For tenants of a building the city or authority owns.', 'gov-business' ),
					),
					'phone'   => array(
						'type'  => 'tel',
						'label' => __( 'Phone', 'gov-business' ),
					),
					'email'   => array(
						'type'  => 'email',
						'label' => __( 'Email', 'gov-business' ),
					),
					'website' => array(
						'type'  => 'url',
						'label' => __( 'Website', 'gov-business' ),
					),
					'hours'   => array(
						'type'  => 'textarea',
						'label' => __( 'Hours', 'gov-business' ),
					),
					'lat'     => array(
						'type'   => 'number',
						'label'  => __( 'Latitude', 'gov-business' ),
						'hidden' => true,
					),
					'lng'     => array(
						'type'   => 'number',
						'label'  => __( 'Longitude', 'gov-business' ),
						'hidden' => true,
					),
				),
				'schema'   => static fn( WP_Post $p ) => array_filter(
					array(
						'@type'        => 'LocalBusiness',
						'name'         => get_the_title( $p ),
						'url'          => Registry::get( $p->ID, 'website' ) ?: get_permalink( $p ),
						'telephone'    => Registry::get( $p->ID, 'phone' ),
						'email'        => Registry::get( $p->ID, 'email' ),
						'address'      => trim( Registry::get( $p->ID, 'address' ) . ' ' . Registry::get( $p->ID, 'suite' ) ),
						'openingHours' => Registry::get( $p->ID, 'hours' ) ?: null,
						'description'  => wp_strip_all_tags( get_the_excerpt( $p ) ),
					)
				),
			)
		);
		$r->taxonomy(
			'gov_business_category',
			array( 'gov_business' ),
			array(
				'label' => __( 'Business categories', 'gov-business' ),
				'slug'  => 'business-category',
				'terms' => array( 'Food & drink', 'Shopping', 'Professional services', 'Health & wellness', 'Arts & culture', 'Nonprofits', 'Lodging' ),
			)
		);
		$r->taxonomy(
			'gov_business_tag',
			array( 'gov_business' ),
			array(
				'label'        => __( 'Ownership', 'gov-business' ),
				'slug'         => 'ownership',
				'hierarchical' => false,
				'terms'        => array( 'Locally owned', 'Minority-owned', 'Women-owned', 'Veteran-owned', 'Black-owned' ),
			)
		);
	}
);

/** Business directory in alphabetical order, more per page. */
add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( ! is_admin() && $q->is_main_query() && ( $q->is_post_type_archive( 'gov_business' ) || $q->is_tax( array( 'gov_business_category', 'gov_business_tag' ) ) ) ) {
			$q->set( 'orderby', 'title' );
			$q->set( 'order', 'ASC' );
			$q->set( 'posts_per_page', 48 );
		}
	}
);
