<?php
/**
 * Plugin Name:       Gov Pricing
 * Description:       Price lists and plans for company and service sites: price, period, what is included and a call to action, with one plan marked as recommended. Also suits fee schedules.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-pricing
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
			'gov_plan',
			array(
				'label'          => __( 'Price list', 'gov-pricing' ),
				'singular'       => __( 'Plan or fee', 'gov-pricing' ),
				'slug'           => 'pricing',
				'icon'           => 'dashicons-money-alt',
				'supports'       => array( 'title', 'excerpt', 'page-attributes' ),
				'display_fields' => false,
				'fields'         => array(
					'price'       => array(
						'label'    => __( 'Price', 'gov-pricing' ),
						'required' => true,
						'help'     => __( 'As customers should see it, e.g. "$49" or "from 990 Kč".', 'gov-pricing' ),
					),
					'period'      => array(
						'label' => __( 'Per', 'gov-pricing' ),
						'help'  => __( 'E.g. month, year, hour, application.', 'gov-pricing' ),
					),
					'includes'    => array(
						'type'  => 'textarea',
						'label' => __( 'What is included', 'gov-pricing' ),
						'help'  => __( 'One item per line.', 'gov-pricing' ),
					),
					'cta_url'     => array(
						'type'  => 'url',
						'label' => __( 'Button link', 'gov-pricing' ),
					),
					'cta_label'   => array( 'label' => __( 'Button text', 'gov-pricing' ) ),
					'recommended' => array(
						'type'  => 'checkbox',
						'label' => __( 'Mark as recommended', 'gov-pricing' ),
					),
				),
			)
		);
	}
);

add_shortcode(
	'gov_pricing',
	static function () {
		$plans = get_posts(
			array(
				'post_type'      => 'gov_plan',
				'post_status'    => 'publish',
				'posts_per_page' => 20,
				'orderby'        => 'menu_order title',
				'order'          => 'ASC',
			)
		);
		if ( ! $plans ) {
			return '';
		}
		$out = '<ul class="gov-pricing">';
		foreach ( $plans as $p ) {
			$rec   = '1' === Registry::get( $p->ID, 'recommended' );
			$per   = Registry::get( $p->ID, 'period' );
			$items = array_filter( array_map( 'trim', explode( "\n", Registry::get( $p->ID, 'includes' ) ) ) );
			$url   = Registry::get( $p->ID, 'cta_url' );
			$out  .= '<li class="gov-plan' . ( $rec ? ' is-recommended' : '' ) . '">' . ( $rec ? '<p class="gov-badge">' . esc_html__( 'Recommended', 'gov-pricing' ) . '</p>' : '' )
				. '<h3>' . esc_html( get_the_title( $p ) ) . '</h3><p class="gov-price"><strong>' . esc_html( Registry::get( $p->ID, 'price' ) ) . '</strong>' . ( $per ? ' / ' . esc_html( $per ) : '' ) . '</p>'
				. ( $p->post_excerpt ? '<p>' . esc_html( $p->post_excerpt ) . '</p>' : '' )
				. ( $items ? '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $items ) ) . '</li></ul>' : '' )
				. ( $url ? '<p><a class="wp-element-button" href="' . esc_url( $url ) . '">' . esc_html( Registry::get( $p->ID, 'cta_label' ) ?: __( 'Get started', 'gov-pricing' ) ) . '</a></p>' : '' ) . '</li>';
		}
		return $out . '</ul>';
	}
);
