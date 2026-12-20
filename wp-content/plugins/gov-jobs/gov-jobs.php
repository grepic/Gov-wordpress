<?php
/**
 * Plugin Name:       Gov Jobs
 * Description:       Job postings with closing dates, apply links and JobPosting structured data; closed jobs drop off the listing automatically.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-jobs
 * Gov Group:         Content
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'gov_core_init',
	static function ( \Grepic\GovCore\Registry $r ) {
		$r->content_type(
			'gov_job',
			array(
				'label'    => __( 'Jobs', 'gov-jobs' ),
				'singular' => __( 'Job', 'gov-jobs' ),
				'slug'     => 'jobs',
				'icon'     => 'dashicons-businessperson',
				'fields'   => array(
					'department'      => array(
						'type'      => 'post',
						'post_type' => 'gov_department',
						'label'     => __( 'Department', 'gov-jobs' ),
					),
					'closing_date'    => array(
						'type'  => 'date',
						'label' => __( 'Closing date', 'gov-jobs' ),
					),
					'salary'          => array( 'label' => __( 'Salary', 'gov-jobs' ) ),
					'employment_type' => array(
						'type'    => 'select',
						'label'   => __( 'Employment type', 'gov-jobs' ),
						'options' => array(
							'FULL_TIME' => __( 'Full time', 'gov-jobs' ),
							'PART_TIME' => __( 'Part time', 'gov-jobs' ),
							'TEMPORARY' => __( 'Temporary', 'gov-jobs' ),
							'SEASONAL'  => __( 'Seasonal', 'gov-jobs' ),
							'INTERN'    => __( 'Internship', 'gov-jobs' ),
						),
					),
					'location'        => array( 'label' => __( 'Location', 'gov-jobs' ) ),
					'apply_url'       => array(
						'type'      => 'url',
						'label'     => __( 'Apply', 'gov-jobs' ),
						'link_text' => __( 'Apply for this job', 'gov-jobs' ),
					),
				),
				'schema'   => static fn( WP_Post $p ) => array_filter(
					array(
						'@type'              => 'JobPosting',
						'title'              => get_the_title( $p ),
						'description'        => wp_strip_all_tags( $p->post_content ),
						'datePosted'         => get_post_time( 'Y-m-d', false, $p ),
						'validThrough'       => \Grepic\GovCore\Registry::get( $p->ID, 'closing_date' ),
						'employmentType'     => \Grepic\GovCore\Registry::get( $p->ID, 'employment_type' ),
						'hiringOrganization' => array(
							'@type'  => 'GovernmentOrganization',
							'name'   => get_bloginfo( 'name' ),
							'sameAs' => home_url(),
						),
						'jobLocation'        => array(
							'@type'   => 'Place',
							'address' => \Grepic\GovCore\Registry::get( $p->ID, 'location' ) ?: get_bloginfo( 'name' ),
						),
					)
				),
			)
		);
		$r->taxonomy(
			'gov_job_category',
			array( 'gov_job' ),
			array(
				'label' => __( 'Job categories', 'gov-jobs' ),
				'slug'  => 'job-category',
			)
		);
	}
);

/** Hide closed jobs from the listing. */
add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( ! is_admin() && $q->is_main_query() && $q->is_post_type_archive( 'gov_job' ) ) {
			$q->set(
				'meta_query',
				array(
					'relation' => 'OR',
					array(
						'key'     => 'gov_closing_date',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => 'gov_closing_date',
						'value'   => current_time( 'Y-m-d' ),
						'compare' => '>=',
					),
				)
			);
		}
	}
);
