<?php
/**
 * Plugin Name:       Gov Directory
 * Description:       Staff, officials, board members, tenants or partners directory with contact details, groups and Person structured data.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-directory
 * Gov Group:         Content
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'gov_core_init',
	static function ( \Grepic\GovCore\Registry $r ) {
		$r->content_type(
			'gov_person',
			array(
				'label'    => __( 'Directory', 'gov-directory' ),
				'singular' => __( 'Directory entry', 'gov-directory' ),
				'slug'     => 'directory',
				'icon'     => 'dashicons-id',
				'supports' => array( 'title', 'editor', 'thumbnail', 'revisions', 'page-attributes' ),
				'fields'   => array(
					'job_title'  => array( 'label' => __( 'Title / role', 'gov-directory' ) ),
					'department' => array(
						'type'      => 'post',
						'post_type' => 'gov_department',
						'label'     => __( 'Department', 'gov-directory' ),
					),
					'phone'      => array(
						'type'  => 'tel',
						'label' => __( 'Phone', 'gov-directory' ),
					),
					'email'      => array(
						'type'  => 'email',
						'label' => __( 'Email', 'gov-directory' ),
					),
					'office'     => array( 'label' => __( 'Office / location', 'gov-directory' ) ),
					'website'    => array(
						'type'  => 'url',
						'label' => __( 'Website', 'gov-directory' ),
					),
					'term_ends'  => array(
						'type'  => 'date',
						'label' => __( 'Term ends', 'gov-directory' ),
						'help'  => __( 'For elected and appointed officials.', 'gov-directory' ),
					),
				),
				'schema'   => static fn( WP_Post $p ) => array_filter(
					array(
						'@type'     => 'Person',
						'name'      => get_the_title( $p ),
						'jobTitle'  => \Grepic\GovCore\Registry::get( $p->ID, 'job_title' ),
						'telephone' => \Grepic\GovCore\Registry::get( $p->ID, 'phone' ),
						'email'     => \Grepic\GovCore\Registry::get( $p->ID, 'email' ),
						'url'       => get_permalink( $p ),
					)
				),
			)
		);
		$r->taxonomy(
			'gov_directory_group',
			array( 'gov_person' ),
			array(
				'label' => __( 'Directory groups', 'gov-directory' ),
				'slug'  => 'directory-group',
				'terms' => array( 'Staff', 'Elected officials', 'Boards & commissions', 'Tenants', 'Partners' ),
			)
		);
	}
);

/** Directory is listed alphabetically. */
add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( ! is_admin() && $q->is_main_query() && ( $q->is_post_type_archive( 'gov_person' ) || $q->is_tax( 'gov_directory_group' ) ) ) {
			$q->set(
				'orderby',
				array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				)
			);
			$q->set( 'posts_per_page', 50 );
		}
	}
);
