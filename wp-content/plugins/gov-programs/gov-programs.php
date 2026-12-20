<?php
/**
 * Plugin Name:       Gov Programs
 * Description:       Classes, camps and recreation programs: dates, schedule, ages, fee, location and registration with a place limit (using Gov Forms) or an outside registration link.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-programs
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
			'gov_program',
			array(
				'label'    => __( 'Programs & classes', 'gov-programs' ),
				'singular' => __( 'Program', 'gov-programs' ),
				'slug'     => 'programs',
				'icon'     => 'dashicons-welcome-learn-more',
				'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
				'schema'   => 'gov_programs_schema',
				'fields'   => array(
					'start'            => array(
						'type'  => 'date',
						'label' => __( 'First day', 'gov-programs' ),
					),
					'end'              => array(
						'type'  => 'date',
						'label' => __( 'Last day', 'gov-programs' ),
					),
					'schedule'         => array(
						'type'  => 'text',
						'label' => __( 'Schedule', 'gov-programs' ),
						'help'  => __( 'E.g. Tuesdays and Thursdays, 6–7:30 pm.', 'gov-programs' ),
					),
					'location'         => array(
						'type'  => 'text',
						'label' => __( 'Location', 'gov-programs' ),
					),
					'ages'             => array(
						'type'  => 'text',
						'label' => __( 'Ages', 'gov-programs' ),
						'help'  => __( 'E.g. 6–12, Adults, 55+.', 'gov-programs' ),
					),
					'fee'              => array(
						'type'  => 'text',
						'label' => __( 'Fee', 'gov-programs' ),
						'help'  => __( 'E.g. $45 residents, $60 non-residents.', 'gov-programs' ),
					),
					'capacity'         => array(
						'type'  => 'number',
						'label' => __( 'Places', 'gov-programs' ),
					),
					'registration_url' => array(
						'type'  => 'url',
						'label' => __( 'Register online (outside system)', 'gov-programs' ),
					),
					'form'             => array(
						'type'      => 'post',
						'label'     => __( 'Registration form', 'gov-programs' ),
						'post_type' => 'gov_form',
						'help'      => __( 'A form from Online forms, shown under the text. Set a limit on the form to close it when places run out.', 'gov-programs' ),
					),
					'instructor'       => array(
						'type'  => 'text',
						'label' => __( 'Instructor', 'gov-programs' ),
					),
				),
			)
		);
		$r->taxonomy(
			'gov_program_category',
			array( 'gov_program' ),
			array(
				'label' => __( 'Program categories', 'gov-programs' ),
				'slug'  => 'program-category',
				'terms' => array( 'Arts', 'Sports', 'Fitness', 'Seniors', 'Youth', 'Camps', 'Education' ),
			)
		);
	}
);

function gov_programs_schema( WP_Post $p ): array {
	return array_filter(
		array(
			'@type'           => 'EducationEvent',
			'name'            => get_the_title( $p ),
			'url'             => get_permalink( $p ),
			'startDate'       => Registry::get( $p->ID, 'start' ),
			'endDate'         => Registry::get( $p->ID, 'end' ),
			'location'        => Registry::get( $p->ID, 'location' ) ? array(
				'@type' => 'Place',
				'name'  => Registry::get( $p->ID, 'location' ),
			) : null,
			'typicalAgeRange' => Registry::get( $p->ID, 'ages' ),
			'organizer'       => array(
				'@type' => 'Organization',
				'name'  => get_bloginfo( 'name' ),
			),
		)
	);
}

/** Program list shows the next programs first; finished ones drop off. */
add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( is_admin() || ! $q->is_main_query() || ! $q->is_post_type_archive( 'gov_program' ) ) {
			return;
		}
		$q->set(
			'meta_query',
			array(
				'relation' => 'OR',
				array(
					'key'     => 'gov_end',
					'value'   => current_time( 'Y-m-d' ),
					'compare' => '>=',
				),
				array(
					'key'     => 'gov_end',
					'compare' => 'NOT EXISTS',
				),
			)
		);
		$q->set( 'orderby', 'meta_value' );
		$q->set( 'meta_key', 'gov_start' );
		$q->set( 'order', 'ASC' );
	}
);
