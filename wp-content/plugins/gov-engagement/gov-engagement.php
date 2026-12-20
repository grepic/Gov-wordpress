<?php
/**
 * Plugin Name:       Gov Public Engagement
 * Description:       "Get involved": public comment periods, surveys and plans open for input, with open and close dates, how to take part, a comment form and the results afterwards. [gov_engagement] lists what is open now.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-engagement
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
			'gov_consultation',
			array(
				'label'    => __( 'Get involved', 'gov-engagement' ),
				'singular' => __( 'Comment period', 'gov-engagement' ),
				'slug'     => 'get-involved',
				'icon'     => 'dashicons-megaphone',
				'supports' => array( 'title', 'editor', 'excerpt', 'revisions' ),
				'fields'   => array(
					'opens'   => array(
						'type'  => 'date',
						'label' => __( 'Opens', 'gov-engagement' ),
					),
					'closes'  => array(
						'type'     => 'date',
						'label'    => __( 'Closes', 'gov-engagement' ),
						'required' => true,
					),
					'how'     => array(
						'type'  => 'textarea',
						'label' => __( 'How to take part', 'gov-engagement' ),
					),
					'survey'  => array(
						'type'      => 'url',
						'label'     => __( 'Survey', 'gov-engagement' ),
						'link_text' => __( 'Take the survey', 'gov-engagement' ),
					),
					'meeting' => array(
						'type'      => 'post',
						'post_type' => 'gov_meeting',
						'label'     => __( 'Public hearing', 'gov-engagement' ),
					),
					'results' => array(
						'type'  => 'textarea',
						'label' => __( 'What we heard', 'gov-engagement' ),
					),
					'form'    => array(
						'type'      => 'post',
						'post_type' => 'gov_form',
						'label'     => __( 'Comment form', 'gov-engagement' ),
					),
				),
			)
		);
	}
);

/**
 * Comment periods open on $today (YYYY-MM-DD), closing soonest first.
 *
 * @return WP_Post[]
 */
function gov_engagement_open( string $today = '' ): array {
	$today = $today ? $today : current_time( 'Y-m-d' );
	$items = get_posts(
		array(
			'post_type'   => 'gov_consultation',
			'numberposts' => 50,
			'meta_key'    => 'gov_closes', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'     => 'meta_value',
			'order'       => 'ASC',
		)
	);
	return array_values(
		array_filter(
			$items,
			static function ( $p ) use ( $today ) {
				$opens  = (string) Registry::get( $p->ID, 'opens' );
				$closes = (string) Registry::get( $p->ID, 'closes' );
				return ( '' === $opens || $opens <= $today ) && $closes >= $today;
			}
		)
	);
}

/** [gov_engagement]: what residents can comment on now. */
add_shortcode(
	'gov_engagement',
	static function () {
		$open = gov_engagement_open();
		if ( ! $open ) {
			return '<p>' . esc_html__( 'Nothing is open for comment right now.', 'gov-engagement' ) . '</p>';
		}
		$out = '<ul class="gov-engagement">';
		foreach ( $open as $p ) {
			/* translators: %s: closing date. */
			$out .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a> <span class="gov-meta">' . esc_html( sprintf( __( 'Comments close %s', 'gov-engagement' ), wp_date( 'M j, Y', strtotime( Registry::get( $p->ID, 'closes' ) . ' 12:00 UTC' ) ) ) ) . '</span></li>';
		}
		return $out . '</ul>';
	}
);
