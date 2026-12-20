<?php
/**
 * Plugin Name:       Gov Departments & Services
 * Description:       Department pages with contact details and office hours, plus a services catalog ("I want to…") with online links, fees and categories.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-departments
 * Gov Group:         Content
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'gov_core_init',
	static function ( \Grepic\GovCore\Registry $r ) {
		$r->content_type(
			'gov_department',
			array(
				'label'        => __( 'Departments', 'gov-departments' ),
				'singular'     => __( 'Department', 'gov-departments' ),
				'slug'         => 'departments',
				'icon'         => 'dashicons-building',
				'hierarchical' => true,
				'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
				'fields'       => array(
					'head'    => array( 'label' => __( 'Director / head', 'gov-departments' ) ),
					'phone'   => array(
						'type'  => 'tel',
						'label' => __( 'Phone', 'gov-departments' ),
					),
					'email'   => array(
						'type'  => 'email',
						'label' => __( 'Email', 'gov-departments' ),
					),
					'address' => array(
						'type'  => 'textarea',
						'label' => __( 'Address', 'gov-departments' ),
					),
					'hours'   => array(
						'type'  => 'textarea',
						'label' => __( 'Office hours', 'gov-departments' ),
					),
				),
				'schema'       => static fn( WP_Post $p ) => array_filter(
					array(
						'@type'        => 'GovernmentOffice',
						'name'         => get_the_title( $p ),
						'url'          => get_permalink( $p ),
						'telephone'    => \Grepic\GovCore\Registry::get( $p->ID, 'phone' ),
						'email'        => \Grepic\GovCore\Registry::get( $p->ID, 'email' ),
						'address'      => \Grepic\GovCore\Registry::get( $p->ID, 'address' ),
						'openingHours' => \Grepic\GovCore\Registry::get( $p->ID, 'hours' ),
					)
				),
			)
		);
		$r->content_type(
			'gov_service',
			array(
				'label'    => __( 'Services', 'gov-departments' ),
				'singular' => __( 'Service', 'gov-departments' ),
				'slug'     => 'services',
				'icon'     => 'dashicons-clipboard',
				'fields'   => array(
					'department'      => array(
						'type'      => 'post',
						'post_type' => 'gov_department',
						'label'     => __( 'Department', 'gov-departments' ),
					),
					'online_url'      => array(
						'type'      => 'url',
						'label'     => __( 'Do it online', 'gov-departments' ),
						'link_text' => __( 'Start online', 'gov-departments' ),
					),
					'fee'             => array( 'label' => __( 'Fee', 'gov-departments' ) ),
					'processing_time' => array( 'label' => __( 'Processing time', 'gov-departments' ) ),
					'eligibility'     => array(
						'type'  => 'textarea',
						'label' => __( 'Who can apply', 'gov-departments' ),
					),
				),
				'schema'   => static fn( WP_Post $p ) => array(
					'@type'    => 'GovernmentService',
					'name'     => get_the_title( $p ),
					'url'      => get_permalink( $p ),
					'provider' => array(
						'@type' => 'GovernmentOrganization',
						'name'  => get_bloginfo( 'name' ),
					),
				),
			)
		);
		$r->taxonomy(
			'gov_service_category',
			array( 'gov_service' ),
			array(
				'label' => __( 'Service categories', 'gov-departments' ),
				'slug'  => 'service-category',
				'terms' => array( 'Permits & licenses', 'Pay a bill', 'Report a problem', 'Utilities', 'Trash & recycling', 'Parks & recreation', 'Public safety', 'Housing' ),
			)
		);
	}
);
