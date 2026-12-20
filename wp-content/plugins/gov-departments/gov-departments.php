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
					'icon'            => array(
						'type'    => 'select',
						'label'   => __( 'Icon on the home page', 'gov-departments' ),
						'help'    => __( 'Services with an icon show as "I want to…" tiles at the top of the home page.', 'gov-departments' ),
						'options' => array_combine( array_keys( \Grepic\GovCore\Icons::PATHS ), array_map( static fn( $k ) => ucfirst( $k ), array_keys( \Grepic\GovCore\Icons::PATHS ) ) ),
						'hidden'  => true,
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

/**
 * Quick links with icons ("I want to…" tiles): the list set in Gov Site → Quick links
 * (option gov_quick_links), otherwise services that have an icon.
 *
 * @return array<int,array{label:string,url:string,icon:string}>
 */
function gov_departments_quick_links( int $limit = 8 ): array {
	$links = array_filter( (array) get_option( 'gov_quick_links', array() ), static fn( $l ) => is_array( $l ) && ! empty( $l['label'] ) && ! empty( $l['url'] ) );
	if ( $links ) {
		return array_slice( array_values( $links ), 0, $limit );
	}
	$out = array();
	foreach ( get_posts(
		array(
			'post_type'    => 'gov_service',
			'numberposts'  => $limit,
			'meta_key'     => 'gov_icon', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_compare' => '!=',
			'meta_value'   => '', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'      => 'menu_order title',
			'order'        => 'ASC',
		)
	) as $p ) {
		$out[] = array(
			'label' => get_the_title( $p ),
			'url'   => get_permalink( $p ),
			'icon'  => \Grepic\GovCore\Registry::get( $p->ID, 'icon' ),
		);
	}
	return $out;
}

/** [gov_quick_links]: icon tiles for the most used tasks. */
add_shortcode(
	'gov_quick_links',
	static function () {
		$links = gov_departments_quick_links();
		if ( ! $links ) {
			return '';
		}
		$out = '<nav class="gov-quick-links" aria-label="' . esc_attr__( 'I want to', 'gov-departments' ) . '"><ul>';
		foreach ( $links as $l ) {
			$out .= '<li><a href="' . esc_url( $l['url'] ) . '">' . \Grepic\GovCore\Icons::svg( (string) ( $l['icon'] ?? 'info' ) ) . '<span>' . esc_html( $l['label'] ) . '</span></a></li>';
		}
		return $out . '</ul></nav>';
	}
);

/** Department pages link to the department's own calendar. */
add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! is_singular( 'gov_department' ) || ! in_the_loop() || ! post_type_exists( 'gov_event' ) ) {
			return $content;
		}
		$url = add_query_arg( 'department', get_the_ID(), get_post_type_archive_link( 'gov_event' ) );
		return $content . '<p class="gov-dept-calendar"><a href="' . esc_url( $url ) . '">' . esc_html__( 'Department calendar', 'gov-departments' ) . '</a> · <a href="' . esc_url( add_query_arg( 'ical', 1, $url ) ) . '">' . esc_html__( 'Add to my calendar (.ics)', 'gov-departments' ) . '</a></p>';
	},
	30
);

/**
 * Quick links for a headless front end: same list as [gov_quick_links],
 * with this site's own addresses made relative.
 *
 * @return array<int,array{label:string,url:string,icon:string}>
 */
function gov_departments_quick_links_rest(): array {
	$home = untrailingslashit( home_url() );
	return array_map(
		static function ( $l ) use ( $home ) {
			$url = (string) $l['url'];
			if ( 0 === strpos( $url, $home . '/' ) ) {
				$url = substr( $url, strlen( $home ) );
			}
			return array(
				'label' => (string) $l['label'],
				'url'   => $url,
				'icon'  => (string) ( $l['icon'] ?? 'info' ),
			);
		},
		gov_departments_quick_links()
	);
}

/** GET /wp-json/gov/v1/quick-links. */
add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'gov/v1',
			'/quick-links',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => static fn() => array( 'links' => gov_departments_quick_links_rest() ),
			)
		);
	}
);
