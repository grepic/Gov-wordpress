<?php
/**
 * Plugin Name:       Gov Capital Projects
 * Description:       Construction and capital improvement projects (streets, parks, water, buildings) with status, phase, budget and funding, schedule, contractor, map location and project updates, so residents can follow work in their neighborhood.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-capital-projects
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
			'gov_capital_project',
			array(
				'label'    => __( 'Capital projects', 'gov-capital-projects' ),
				'singular' => __( 'Project', 'gov-capital-projects' ),
				'slug'     => 'capital-projects',
				'icon'     => 'dashicons-hammer',
				'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
				'fields'   => array(
					'status'     => array(
						'type'    => 'select',
						'label'   => __( 'Status', 'gov-capital-projects' ),
						'options' => array(
							'planned'      => __( 'Planned', 'gov-capital-projects' ),
							'design'       => __( 'In design', 'gov-capital-projects' ),
							'bidding'      => __( 'Out for bid', 'gov-capital-projects' ),
							'construction' => __( 'Under construction', 'gov-capital-projects' ),
							'complete'     => __( 'Complete', 'gov-capital-projects' ),
							'on_hold'      => __( 'On hold', 'gov-capital-projects' ),
						),
					),
					'budget'     => array( 'label' => __( 'Budget', 'gov-capital-projects' ) ),
					'funding'    => array( 'label' => __( 'Funding sources', 'gov-capital-projects' ) ),
					'start'      => array(
						'type'  => 'date',
						'label' => __( 'Start', 'gov-capital-projects' ),
					),
					'end'        => array(
						'type'  => 'date',
						'label' => __( 'Expected completion', 'gov-capital-projects' ),
					),
					'percent'    => array(
						'type'  => 'number',
						'label' => __( 'Percent complete', 'gov-capital-projects' ),
					),
					'location'   => array( 'label' => __( 'Location', 'gov-capital-projects' ) ),
					'contractor' => array( 'label' => __( 'Contractor', 'gov-capital-projects' ) ),
					'updates'    => array(
						'type'  => 'textarea',
						'label' => __( 'Latest updates', 'gov-capital-projects' ),
						'help'  => __( 'Newest first, one per line, e.g. "Jan 6: lane closures start".', 'gov-capital-projects' ),
					),
					'department' => array(
						'type'      => 'post',
						'post_type' => 'gov_department',
						'label'     => __( 'Department', 'gov-capital-projects' ),
					),
					'contact'    => array(
						'type'  => 'email',
						'label' => __( 'Project contact', 'gov-capital-projects' ),
					),
					'lat'        => array(
						'type'  => 'number',
						'label' => __( 'Latitude', 'gov-capital-projects' ),
					),
					'lng'        => array(
						'type'  => 'number',
						'label' => __( 'Longitude', 'gov-capital-projects' ),
					),
				),
			)
		);
		$r->taxonomy(
			'gov_project_type',
			array( 'gov_capital_project' ),
			array(
				'label' => __( 'Project types', 'gov-capital-projects' ),
				'slug'  => 'project-type',
				'terms' => array( 'Streets & sidewalks', 'Parks', 'Water & sewer', 'Buildings', 'Stormwater' ),
			)
		);
	}
);
