<?php
/**
 * Plugin Name:       Gov Portfolio
 * Description:       Projects and case studies for company and agency sites: client, sector, year, results and a link, with a [gov_portfolio] grid.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-portfolio
 * Gov Group:         Business
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

use Grepic\GovCore\Registry;

add_action(
	'gov_core_init',
	static function ( Registry $r ) {
		$r->content_type(
			'gov_project',
			array(
				'label'    => __( 'Projects', 'gov-portfolio' ),
				'singular' => __( 'Project', 'gov-portfolio' ),
				'slug'     => 'projects',
				'icon'     => 'dashicons-portfolio',
				'fields'   => array(
					'client'  => array( 'label' => __( 'Client', 'gov-portfolio' ) ),
					'year'    => array(
						'type'  => 'number',
						'label' => __( 'Year', 'gov-portfolio' ),
					),
					'results' => array(
						'type'  => 'textarea',
						'label' => __( 'Results', 'gov-portfolio' ),
						'help'  => __( 'One measurable result per line, e.g. "40% more online payments".', 'gov-portfolio' ),
					),
					'url'     => array(
						'type'      => 'url',
						'label'     => __( 'Live site or more information', 'gov-portfolio' ),
						'link_text' => __( 'Visit', 'gov-portfolio' ),
					),
				),
				'schema'   => static fn( WP_Post $p ) => array(
					'@type'       => 'CreativeWork',
					'name'        => get_the_title( $p ),
					'url'         => get_permalink( $p ),
					'dateCreated' => Registry::get( $p->ID, 'year' ),
				),
			)
		);
		$r->taxonomy(
			'gov_sector',
			array( 'gov_project' ),
			array(
				'label' => __( 'Sectors', 'gov-portfolio' ),
				'slug'  => 'sector',
				'terms' => array( 'Public sector', 'Healthcare', 'Education', 'Hospitality', 'Retail', 'Industry' ),
			)
		);
	}
);

add_shortcode(
	'gov_portfolio',
	static function ( $atts ) {
		$atts  = shortcode_atts( array( 'count' => 6 ), $atts );
		$items = get_posts(
			array(
				'post_type'      => 'gov_project',
				'post_status'    => 'publish',
				'posts_per_page' => max( 1, (int) $atts['count'] ),
			)
		);
		if ( ! $items ) {
			return '';
		}
		$out = '<ul class="gov-grid">';
		foreach ( $items as $p ) {
			$out .= '<li class="gov-card">' . get_the_post_thumbnail( $p, 'medium_large', array( 'loading' => 'lazy' ) ) . '<h3><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></h3><p>' . esc_html( Registry::get( $p->ID, 'client' ) ) . '</p></li>';
		}
		return $out . '</ul>';
	}
);
