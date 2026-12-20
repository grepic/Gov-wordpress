<?php
/**
 * Plugin Name:       Gov Road Closures
 * Description:       Road and lane closures and detours with dates, impact, detour route and a map location; current and upcoming closures are listed and finished ones drop off by themselves.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-closures
 * Gov Group:         Content
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

use Grepic\GovCore\Registry;

add_action(
	'gov_core_init',
	static function ( Registry $r ) {
		$r->content_type(
			'gov_closure',
			array(
				'label'    => __( 'Road closures', 'gov-closures' ),
				'singular' => __( 'Closure', 'gov-closures' ),
				'slug'     => 'road-closures',
				'icon'     => 'dashicons-warning',
				'supports' => array( 'title', 'editor', 'excerpt', 'revisions' ),
				'fields'   => array(
					'start'    => array(
						'type'     => 'datetime',
						'label'    => __( 'Starts', 'gov-closures' ),
						'required' => true,
					),
					'end'      => array(
						'type'  => 'datetime',
						'label' => __( 'Ends', 'gov-closures' ),
					),
					'impact'   => array(
						'type'    => 'select',
						'label'   => __( 'Impact', 'gov-closures' ),
						'options' => array(
							'full'     => __( 'Road closed', 'gov-closures' ),
							'lane'     => __( 'Lane closure', 'gov-closures' ),
							'sidewalk' => __( 'Sidewalk closed', 'gov-closures' ),
							'delay'    => __( 'Expect delays', 'gov-closures' ),
						),
					),
					'location' => array( 'label' => __( 'Where', 'gov-closures' ) ),
					'detour'   => array(
						'type'  => 'textarea',
						'label' => __( 'Detour', 'gov-closures' ),
					),
					'project'  => array(
						'type'      => 'post',
						'post_type' => 'gov_capital_project',
						'label'     => __( 'Project', 'gov-closures' ),
					),
					'lat'      => array(
						'type'  => 'number',
						'label' => __( 'Latitude', 'gov-closures' ),
					),
					'lng'      => array(
						'type'  => 'number',
						'label' => __( 'Longitude', 'gov-closures' ),
					),
				),
			)
		);
	}
);

/**
 * Closures that have not ended by $now (local "Y-m-d\TH:i"), soonest first.
 *
 * @return WP_Post[]
 */
function gov_closures_current( string $now = '' ): array {
	$now   = $now ? $now : current_time( 'Y-m-d\TH:i' );
	$items = get_posts(
		array(
			'post_type'   => 'gov_closure',
			'numberposts' => 100,
			'meta_key'    => 'gov_start', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'     => 'meta_value',
			'order'       => 'ASC',
		)
	);
	return array_values( array_filter( $items, static fn( $p ) => '' === (string) Registry::get( $p->ID, 'end' ) || (string) Registry::get( $p->ID, 'end' ) >= $now ) );
}

/** Finished closures leave the public list. */
add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( is_admin() || ! $q->is_main_query() || ! $q->is_post_type_archive( 'gov_closure' ) ) {
			return;
		}
		$q->set( 'post__in', array_merge( array( 0 ), wp_list_pluck( gov_closures_current(), 'ID' ) ) );
		$q->set( 'orderby', 'post__in' );
	}
);
