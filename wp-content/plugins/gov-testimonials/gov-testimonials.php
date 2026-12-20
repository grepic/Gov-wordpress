<?php
/**
 * Plugin Name:       Gov Testimonials
 * Description:       Quotes from real clients or residents with name, role and organization. A quote is shown only when the editor confirms the person agreed to its publication.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-testimonials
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
			'gov_testimonial',
			array(
				'label'          => __( 'Testimonials', 'gov-testimonials' ),
				'singular'       => __( 'Testimonial', 'gov-testimonials' ),
				'public'         => false,
				'archive'        => false,
				'icon'           => 'dashicons-format-quote',
				'supports'       => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
				'display_fields' => false,
				'fields'         => array(
					'person'       => array(
						'label'    => __( 'Name', 'gov-testimonials' ),
						'required' => true,
					),
					'role'         => array( 'label' => __( 'Role', 'gov-testimonials' ) ),
					'organization' => array( 'label' => __( 'Organization', 'gov-testimonials' ) ),
					'consent'      => array(
						'type'  => 'checkbox',
						'label' => __( 'This person agreed to publish this quote with their name', 'gov-testimonials' ),
					),
				),
			)
		);
	}
);

/** Published testimonials that have the person's consent. */
function gov_testimonials_get( int $count = 3 ): array {
	$all = get_posts(
		array(
			'post_type'      => 'gov_testimonial',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'orderby'        => 'menu_order date',
			'order'          => 'ASC',
		)
	);
	$ok  = array_filter( $all, static fn( $t ) => '1' === Registry::get( $t->ID, 'consent' ) );
	return array_slice( array_values( $ok ), 0, max( 1, $count ) );
}

add_shortcode(
	'gov_testimonials',
	static function ( $atts ) {
		$atts  = shortcode_atts( array( 'count' => 3 ), $atts );
		$items = gov_testimonials_get( (int) $atts['count'] );
		if ( ! $items ) {
			return '';
		}
		$out = '<ul class="gov-testimonials">';
		foreach ( $items as $t ) {
			$who  = array_filter( array( Registry::get( $t->ID, 'role' ), Registry::get( $t->ID, 'organization' ) ) );
			$out .= '<li><figure><blockquote>' . wp_kses_post( wpautop( $t->post_content ) ) . '</blockquote><figcaption><strong>' . esc_html( Registry::get( $t->ID, 'person' ) ) . '</strong>' . ( $who ? ', ' . esc_html( implode( ', ', $who ) ) : '' ) . '</figcaption></figure></li>';
		}
		return $out . '</ul>';
	}
);
