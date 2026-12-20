<?php
/**
 * Plugin Name:       Gov Boards
 * Description:       Boards, commissions and committees: purpose, members, meeting schedule, open seats and an application form, linked to their meetings.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-boards
 * Gov Group:         Government
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

use Grepic\GovCore\Registry;

add_action(
	'gov_core_init',
	static function ( Registry $r ) {
		$r->content_type(
			'gov_board',
			array(
				'label'    => __( 'Boards & commissions', 'gov-boards' ),
				'singular' => __( 'Board', 'gov-boards' ),
				'slug'     => 'boards',
				'icon'     => 'dashicons-groups',
				'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
				'fields'   => array(
					'members'       => array(
						'type'  => 'textarea',
						'label' => __( 'Members', 'gov-boards' ),
						'help'  => __( 'One per line: Name, role, term ends. Or link people from the Directory.', 'gov-boards' ),
					),
					'schedule'      => array(
						'type'  => 'text',
						'label' => __( 'Meets', 'gov-boards' ),
						'help'  => __( 'E.g. Second Tuesday of each month, 6 pm, City Hall.', 'gov-boards' ),
					),
					'seats'         => array(
						'type'  => 'number',
						'label' => __( 'Seats', 'gov-boards' ),
					),
					'vacancies'     => array(
						'type'  => 'number',
						'label' => __( 'Open seats', 'gov-boards' ),
					),
					'apply_url'     => array(
						'type'  => 'url',
						'label' => __( 'Apply online (outside system)', 'gov-boards' ),
					),
					'form'          => array(
						'type'      => 'post',
						'label'     => __( 'Application form', 'gov-boards' ),
						'post_type' => 'gov_form',
						'help'      => __( 'A form from Online forms, shown under the text. Set a limit on the form to close it when places run out.', 'gov-boards' ),
					),
					'staff_contact' => array(
						'type'  => 'email',
						'label' => __( 'Staff contact', 'gov-boards' ),
					),
					'authority'     => array(
						'type'  => 'text',
						'label' => __( 'Created by', 'gov-boards' ),
						'help'  => __( 'Ordinance or charter section.', 'gov-boards' ),
					),
				),
			)
		);
	}
);

/** Board pages list their meetings when Gov Meetings is on (meetings tagged with a body of the same name). */
add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! is_singular( 'gov_board' ) || ! in_the_loop() || ! taxonomy_exists( 'gov_public_body' ) ) {
			return $content;
		}
		$term = get_term_by( 'name', get_the_title(), 'gov_public_body' );
		if ( ! $term ) {
			return $content;
		}
		$meetings = get_posts(
			array(
				'post_type'   => 'gov_meeting',
				'numberposts' => 5,
				'tax_query'   => array( array( 'taxonomy' => 'gov_public_body', 'terms' => $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery, WordPress.Arrays.ArrayDeclarationSpacing
			)
		);
		if ( ! $meetings ) {
			return $content;
		}
		$items = array_map( static fn( $m ) => '<li><a href="' . esc_url( get_permalink( $m ) ) . '">' . esc_html( get_the_title( $m ) ) . '</a></li>', $meetings );
		return $content . '<h2>' . esc_html__( 'Recent meetings', 'gov-boards' ) . '</h2><ul>' . implode( '', $items ) . '</ul>';
	},
	15
);
