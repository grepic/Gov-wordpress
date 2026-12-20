<?php
/**
 * Plugin Name:       Gov Academics
 * Description:       For universities, colleges and law schools: degrees and programs with Apply, Request information and Visit links, a course catalog, centers and clinics, colleges and subject areas, and faculty profile fields (expertise, education, publications, office hours, CV) on the Directory.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-academics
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
			'gov_degree',
			array(
				'label'    => __( 'Degrees & programs', 'gov-academics' ),
				'singular' => __( 'Degree program', 'gov-academics' ),
				'slug'     => 'degrees',
				'icon'     => 'dashicons-welcome-learn-more',
				'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
				'fields'   => array(
					'level'        => array(
						'type'    => 'select',
						'label'   => __( 'Level', 'gov-academics' ),
						'options' => array(
							'certificate'  => __( 'Certificate', 'gov-academics' ),
							'associate'    => __( 'Associate', 'gov-academics' ),
							'bachelor'     => __( 'Bachelor\'s', 'gov-academics' ),
							'master'       => __( 'Master\'s', 'gov-academics' ),
							'doctoral'     => __( 'Doctoral', 'gov-academics' ),
							'professional' => __( 'Professional (JD, MD)', 'gov-academics' ),
							'joint'        => __( 'Joint degree', 'gov-academics' ),
						),
					),
					'award'        => array(
						'label' => __( 'Degree awarded', 'gov-academics' ),
						'help'  => __( 'E.g. JD, LL.M., M.S.', 'gov-academics' ),
					),
					'format'       => array(
						'type'    => 'select',
						'label'   => __( 'Format', 'gov-academics' ),
						'options' => array(
							'on_campus' => __( 'On campus', 'gov-academics' ),
							'online'    => __( 'Online', 'gov-academics' ),
							'hybrid'    => __( 'Hybrid', 'gov-academics' ),
						),
					),
					'duration'     => array( 'label' => __( 'Length', 'gov-academics' ) ),
					'credits'      => array(
						'type'  => 'number',
						'label' => __( 'Credit hours', 'gov-academics' ),
					),
					'starts'       => array( 'label' => __( 'Start terms', 'gov-academics' ) ),
					'tuition'      => array( 'label' => __( 'Tuition', 'gov-academics' ) ),
					'requirements' => array(
						'type'  => 'textarea',
						'label' => __( 'Admission requirements', 'gov-academics' ),
					),
					'outcomes'     => array(
						'type'  => 'textarea',
						'label' => __( 'Career outcomes', 'gov-academics' ),
					),
					'apply_url'    => array(
						'type'      => 'url',
						'label'     => __( 'Apply', 'gov-academics' ),
						'link_text' => __( 'Apply now', 'gov-academics' ),
					),
					'info_url'     => array(
						'type'      => 'url',
						'label'     => __( 'Request information', 'gov-academics' ),
						'link_text' => __( 'Request information', 'gov-academics' ),
					),
					'visit_url'    => array(
						'type'      => 'url',
						'label'     => __( 'Visit', 'gov-academics' ),
						'link_text' => __( 'Plan a visit', 'gov-academics' ),
					),
					'contact'      => array(
						'type'  => 'email',
						'label' => __( 'Admissions contact', 'gov-academics' ),
					),
				),
				'schema'   => static fn( WP_Post $p ) => array_filter(
					array(
						'@type'                        => 'EducationalOccupationalProgram',
						'name'                         => get_the_title( $p ),
						'url'                          => get_permalink( $p ),
						'description'                  => wp_strip_all_tags( get_the_excerpt( $p ) ),
						'educationalCredentialAwarded' => Registry::get( $p->ID, 'award' ),
						'educationalProgramMode'       => Registry::get( $p->ID, 'format' ),
						'timeToComplete'               => Registry::get( $p->ID, 'duration' ),
						'numberOfCredits'              => Registry::get( $p->ID, 'credits' ),
						'provider'                     => array(
							'@type' => 'CollegeOrUniversity',
							'name'  => get_bloginfo( 'name' ),
						),
					)
				),
			)
		);
		$r->content_type(
			'gov_course',
			array(
				'label'    => __( 'Course catalog', 'gov-academics' ),
				'singular' => __( 'Course', 'gov-academics' ),
				'slug'     => 'courses',
				'icon'     => 'dashicons-book',
				'supports' => array( 'title', 'editor', 'revisions' ),
				'fields'   => array(
					'code'          => array(
						'label'    => __( 'Course number', 'gov-academics' ),
						'required' => true,
					),
					'credits'       => array(
						'type'  => 'number',
						'label' => __( 'Credits', 'gov-academics' ),
					),
					'prerequisites' => array( 'label' => __( 'Prerequisites', 'gov-academics' ) ),
					'terms'         => array( 'label' => __( 'Offered', 'gov-academics' ) ),
					'instructor'    => array(
						'type'      => 'post',
						'post_type' => 'gov_person',
						'label'     => __( 'Instructor', 'gov-academics' ),
					),
					'format'        => array(
						'type'    => 'select',
						'label'   => __( 'Format', 'gov-academics' ),
						'options' => array(
							'lecture'    => __( 'Lecture', 'gov-academics' ),
							'seminar'    => __( 'Seminar', 'gov-academics' ),
							'clinic'     => __( 'Clinic', 'gov-academics' ),
							'online'     => __( 'Online', 'gov-academics' ),
							'externship' => __( 'Externship', 'gov-academics' ),
						),
					),
				),
				'schema'   => static fn( WP_Post $p ) => array_filter(
					array(
						'@type'               => 'Course',
						'name'                => get_the_title( $p ),
						'courseCode'          => Registry::get( $p->ID, 'code' ),
						'url'                 => get_permalink( $p ),
						'description'         => wp_strip_all_tags( $p->post_content ),
						'coursePrerequisites' => Registry::get( $p->ID, 'prerequisites' ),
						'provider'            => array(
							'@type' => 'CollegeOrUniversity',
							'name'  => get_bloginfo( 'name' ),
						),
					)
				),
			)
		);
		$r->content_type(
			'gov_center',
			array(
				'label'    => __( 'Centers & clinics', 'gov-academics' ),
				'singular' => __( 'Center or clinic', 'gov-academics' ),
				'slug'     => 'centers',
				'icon'     => 'dashicons-groups',
				'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
				'fields'   => array(
					'director'  => array(
						'type'      => 'post',
						'post_type' => 'gov_person',
						'label'     => __( 'Director', 'gov-academics' ),
					),
					'location'  => array( 'label' => __( 'Location', 'gov-academics' ) ),
					'email'     => array(
						'type'  => 'email',
						'label' => __( 'Email', 'gov-academics' ),
					),
					'phone'     => array(
						'type'  => 'tel',
						'label' => __( 'Phone', 'gov-academics' ),
					),
					'website'   => array(
						'type'  => 'url',
						'label' => __( 'Website', 'gov-academics' ),
					),
					'apply_url' => array(
						'type'      => 'url',
						'label'     => __( 'Apply or get help', 'gov-academics' ),
						'link_text' => __( 'Apply or get help', 'gov-academics' ),
						'help'      => __( 'For clinics that take clients or students.', 'gov-academics' ),
					),
				),
			)
		);
		$r->taxonomy(
			'gov_school',
			array( 'gov_degree', 'gov_course', 'gov_center', 'gov_person' ),
			array(
				'label' => __( 'Colleges & schools', 'gov-academics' ),
				'slug'  => 'school',
				'terms' => array( 'College of Arts & Sciences', 'College of Business', 'College of Law', 'Graduate School' ),
			)
		);
		$r->taxonomy(
			'gov_subject',
			array( 'gov_degree', 'gov_course', 'gov_person' ),
			array(
				'label'        => __( 'Subject areas', 'gov-academics' ),
				'slug'         => 'subject',
				'hierarchical' => false,
			)
		);
		$r->extend(
			'gov_person',
			array(
				'profile_type' => array(
					'type'    => 'select',
					'label'   => __( 'Profile type', 'gov-academics' ),
					'options' => array(
						'faculty'  => __( 'Faculty', 'gov-academics' ),
						'adjunct'  => __( 'Adjunct faculty', 'gov-academics' ),
						'emeritus' => __( 'Emeritus', 'gov-academics' ),
						'staff'    => __( 'Staff', 'gov-academics' ),
					),
				),
				'expertise'    => array(
					'type'  => 'textarea',
					'label' => __( 'Areas of expertise', 'gov-academics' ),
				),
				'education'    => array(
					'type'  => 'textarea',
					'label' => __( 'Education', 'gov-academics' ),
				),
				'publications' => array(
					'type'  => 'textarea',
					'label' => __( 'Selected publications', 'gov-academics' ),
				),
				'office_hours' => array( 'label' => __( 'Office hours', 'gov-academics' ) ),
				'cv'           => array(
					'type'  => 'attachment',
					'label' => __( 'CV (PDF)', 'gov-academics' ),
				),
			)
		);
	},
	20
);

/** Degrees by level and name; courses by number. */
add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( is_admin() || ! $q->is_main_query() ) {
			return;
		}
		if ( $q->is_post_type_archive( 'gov_course' ) ) {
			$q->set( 'meta_key', 'gov_code' );
			$q->set( 'orderby', 'meta_value' );
			$q->set( 'order', 'ASC' );
			$q->set( 'posts_per_page', 100 );
		} elseif ( $q->is_post_type_archive( array( 'gov_degree', 'gov_center' ) ) ) {
			$q->set( 'orderby', 'title' );
			$q->set( 'order', 'ASC' );
			$q->set( 'posts_per_page', 50 );
		}
	}
);
