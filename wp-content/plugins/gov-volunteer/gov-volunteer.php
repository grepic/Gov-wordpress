<?php
/**
 * Plugin Name:       Gov Volunteer Opportunities
 * Description:       Volunteer opportunities (park clean-ups, library helpers, events, boards) with dates, place, how many people are needed, skills and a sign-up form or link.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-volunteer
 * Gov Group:         Engagement
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

use Grepic\GovCore\Registry;

add_action(
	'gov_core_init',
	static function ( Registry $r ) {
		$r->content_type(
			'gov_opportunity',
			array(
				'label'    => __( 'Volunteer', 'gov-volunteer' ),
				'singular' => __( 'Volunteer opportunity', 'gov-volunteer' ),
				'slug'     => 'volunteer',
				'icon'     => 'dashicons-heart',
				'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
				'fields'   => array(
					'when'       => array( 'label' => __( 'When', 'gov-volunteer' ) ),
					'date'       => array(
						'type'  => 'date',
						'label' => __( 'Date (for one-time events)', 'gov-volunteer' ),
					),
					'location'   => array( 'label' => __( 'Where', 'gov-volunteer' ) ),
					'needed'     => array(
						'type'  => 'number',
						'label' => __( 'Volunteers needed', 'gov-volunteer' ),
					),
					'ages'       => array( 'label' => __( 'Ages', 'gov-volunteer' ) ),
					'skills'     => array(
						'type'  => 'textarea',
						'label' => __( 'Skills or requirements', 'gov-volunteer' ),
					),
					'signup_url' => array(
						'type'      => 'url',
						'label'     => __( 'Sign up', 'gov-volunteer' ),
						'link_text' => __( 'Sign up', 'gov-volunteer' ),
					),
					'department' => array(
						'type'      => 'post',
						'post_type' => 'gov_department',
						'label'     => __( 'Department', 'gov-volunteer' ),
					),
					'form'       => array(
						'type'      => 'post',
						'post_type' => 'gov_form',
						'label'     => __( 'Sign-up form', 'gov-volunteer' ),
					),
				),
			)
		);
	}
);
