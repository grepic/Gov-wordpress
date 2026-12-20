<?php
/**
 * Plugin Name:       Gov Meetings
 * Description:       Public meetings with agendas, packets, minutes, recordings and status per public body, plus a [gov_meetings] table shortcode.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-meetings
 * Gov Group:         Content
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'gov_core_init',
	static function ( \Grepic\GovCore\Registry $r ) {
		$r->content_type(
			'gov_meeting',
			array(
				'label'    => __( 'Meetings', 'gov-meetings' ),
				'singular' => __( 'Meeting', 'gov-meetings' ),
				'slug'     => 'meetings',
				'icon'     => 'dashicons-groups',
				'fields'   => array(
					'start'       => array(
						'type'     => 'datetime',
						'label'    => __( 'Date and time', 'gov-meetings' ),
						'required' => true,
					),
					'status'      => array(
						'type'    => 'select',
						'label'   => __( 'Status', 'gov-meetings' ),
						'options' => array(
							'scheduled' => __( 'Scheduled', 'gov-meetings' ),
							'cancelled' => __( 'Cancelled', 'gov-meetings' ),
							'postponed' => __( 'Postponed', 'gov-meetings' ),
							'held'      => __( 'Held', 'gov-meetings' ),
						),
					),
					'location'    => array( 'label' => __( 'Location', 'gov-meetings' ) ),
					'virtual_url' => array(
						'type'  => 'url',
						'label' => __( 'Join online', 'gov-meetings' ),
					),
					'agenda'      => array(
						'type'  => 'attachment',
						'label' => __( 'Agenda', 'gov-meetings' ),
					),
					'packet'      => array(
						'type'  => 'attachment',
						'label' => __( 'Agenda packet', 'gov-meetings' ),
					),
					'minutes'     => array(
						'type'  => 'attachment',
						'label' => __( 'Minutes', 'gov-meetings' ),
					),
					'video_url'   => array(
						'type'      => 'url',
						'label'     => __( 'Recording', 'gov-meetings' ),
						'link_text' => __( 'Watch the recording', 'gov-meetings' ),
					),
				),
				'schema'   => static fn( WP_Post $p ) => array_filter(
					array(
						'@type'       => 'Event',
						'name'        => get_the_title( $p ),
						'startDate'   => \Grepic\GovCore\JsonLd::iso( \Grepic\GovCore\Registry::get( $p->ID, 'start' ) ),
						'eventStatus' => 'cancelled' === \Grepic\GovCore\Registry::get( $p->ID, 'status' ) ? 'https://schema.org/EventCancelled' : 'https://schema.org/EventScheduled',
						'location'    => \Grepic\GovCore\Registry::get( $p->ID, 'location' ),
						'url'         => get_permalink( $p ),
					)
				),
			)
		);
		$r->taxonomy(
			'gov_public_body',
			array( 'gov_meeting' ),
			array(
				'label' => __( 'Public bodies', 'gov-meetings' ),
				'slug'  => 'body',
				'terms' => array( 'City Council', 'Planning Commission', 'Board of Directors', 'Zoning Board of Appeals' ),
			)
		);
	}
);

/** Newest meetings first. */
add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( ! is_admin() && $q->is_main_query() && ( $q->is_post_type_archive( 'gov_meeting' ) || $q->is_tax( 'gov_public_body' ) ) ) {
			$q->set( 'meta_key', 'gov_start' );
			$q->set( 'orderby', 'meta_value' );
			$q->set( 'order', 'DESC' );
		}
	}
);

/**
 * [gov_meetings body="city-council" upcoming="1" limit="5"] – accessible table of meetings.
 */
add_shortcode(
	'gov_meetings',
	static function ( $atts ) {
		$a    = shortcode_atts(
			array(
				'body'     => '',
				'upcoming' => '0',
				'limit'    => '10',
			),
			$atts,
			'gov_meetings'
		);
		$args = array(
			'post_type'   => 'gov_meeting',
			'numberposts' => (int) $a['limit'],
			'meta_key'    => 'gov_start', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'     => 'meta_value',
			'order'       => '1' === $a['upcoming'] ? 'ASC' : 'DESC',
		);
		if ( '1' === $a['upcoming'] ) {
			$args['meta_query'] = array(
				array(
					'key'     => 'gov_start',
					'value'   => current_time( 'Y-m-d\TH:i' ),
					'compare' => '>=',
				),
			); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		if ( $a['body'] ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'gov_public_body',
					'field'    => 'slug',
					'terms'    => sanitize_title( $a['body'] ),
				),
			); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		$rows = '';
		foreach ( get_posts( $args ) as $p ) {
			$docs = array();
			foreach ( array( 'agenda', 'packet', 'minutes' ) as $k ) {
				$id = (int) \Grepic\GovCore\Registry::get( $p->ID, $k );
				if ( $id && wp_get_attachment_url( $id ) ) {
					/* translators: 1: document kind, 2: meeting title. */
					$docs[] = sprintf( '<a href="%s" aria-label="%s">%s</a>', esc_url( wp_get_attachment_url( $id ) ), esc_attr( sprintf( __( '%1$s for %2$s', 'gov-meetings' ), ucfirst( $k ), get_the_title( $p ) ) ), esc_html( ucfirst( $k ) ) );
				}
			}
			$start = \Grepic\GovCore\Registry::get( $p->ID, 'start' );
			$rows .= sprintf(
				'<tr><td><time datetime="%s">%s</time></td><th scope="row"><a href="%s">%s</a></th><td>%s</td></tr>',
				esc_attr( $start ),
				esc_html( $start ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $start ), wp_timezone() ) : '' ),
				esc_url( get_permalink( $p ) ),
				esc_html( get_the_title( $p ) ),
				implode( ' · ', $docs ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			);
		}
		if ( ! $rows ) {
			return '<p>' . esc_html__( 'No meetings found.', 'gov-meetings' ) . '</p>';
		}
		return '<table class="gov-meetings"><caption class="screen-reader-text">' . esc_html__( 'Meetings', 'gov-meetings' ) . '</caption><thead><tr><th scope="col">' . esc_html__( 'Date', 'gov-meetings' ) . '</th><th scope="col">' . esc_html__( 'Meeting', 'gov-meetings' ) . '</th><th scope="col">' . esc_html__( 'Documents', 'gov-meetings' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table>';
	}
);
