<?php
/**
 * Plugin Name:       Gov Facts & Figures
 * Description:       "By the numbers" figures (population, students, acres of parks, graduates employed) shown as a band on the home page or anywhere with [gov_stats].
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-stats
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
			'gov_stat',
			array(
				'label'    => __( 'Facts & figures', 'gov-stats' ),
				'singular' => __( 'Figure', 'gov-stats' ),
				'public'   => false,
				'archive'  => false,
				'icon'     => 'dashicons-chart-bar',
				'supports' => array( 'title' ),
				'fields'   => array(
					'value'  => array(
						'label'    => __( 'Number shown', 'gov-stats' ),
						'required' => true,
						'help'     => __( 'As it should read, e.g. "28,000", "94%" or "$1.2M". The title is the line under it.', 'gov-stats' ),
					),
					'source' => array( 'label' => __( 'Source and year', 'gov-stats' ) ),
					'link'   => array(
						'type'  => 'url',
						'label' => __( 'Link', 'gov-stats' ),
					),
					'order'  => array(
						'type'  => 'number',
						'label' => __( 'Order', 'gov-stats' ),
					),
					'target' => array(
						'label' => __( 'Target', 'gov-stats' ),
						'help'  => __( 'Performance goal, e.g. "90%" or "under 5 minutes". Shown next to the number on the performance dashboard.', 'gov-stats' ),
					),
					'trend'  => array(
						'type'    => 'select',
						'label'   => __( 'Trend', 'gov-stats' ),
						'options' => array(
							''          => __( 'Not shown', 'gov-stats' ),
							'improving' => __( 'Improving', 'gov-stats' ),
							'steady'    => __( 'Steady', 'gov-stats' ),
							'declining' => __( 'Declining', 'gov-stats' ),
						),
					),
					'period' => array( 'label' => __( 'Period', 'gov-stats' ) ),
					'goal'   => array( 'label' => __( 'Strategic goal', 'gov-stats' ) ),
				),
			)
		);
	}
);

/** Figures in their order. */
function gov_stats_items( int $limit = 6 ): array {
	$items = get_posts(
		array(
			'post_type'   => 'gov_stat',
			'numberposts' => 50,
			'orderby'     => 'title',
			'order'       => 'ASC',
		)
	);
	usort( $items, static fn( $a, $b ) => (int) Registry::get( $a->ID, 'order' ) <=> (int) Registry::get( $b->ID, 'order' ) );
	return array_slice( $items, 0, $limit );
}

/** [gov_stats limit="4"] */
add_shortcode(
	'gov_stats',
	static function ( $atts ) {
		$a     = shortcode_atts( array( 'limit' => 6 ), $atts, 'gov_stats' );
		$items = gov_stats_items( min( 12, absint( $a['limit'] ) ) );
		if ( ! $items ) {
			return '';
		}
		$out = '<section class="gov-stats" aria-label="' . esc_attr__( 'By the numbers', 'gov-stats' ) . '"><ul>';
		foreach ( $items as $p ) {
			$link = Registry::get( $p->ID, 'link' );
			$text = '<strong class="gov-stat-value">' . esc_html( Registry::get( $p->ID, 'value' ) ) . '</strong> <span class="gov-stat-label">' . esc_html( get_the_title( $p ) ) . '</span>';
			$out .= '<li>' . ( $link ? '<a href="' . esc_url( $link ) . '">' . $text . '</a>' : $text ) . '</li>';
		}
		return $out . '</ul></section>';
	}
);
