<?php
/**
 * Plugin Name:       Gov Bids & RFPs
 * Description:       Procurement notices ("Doing business with us"): solicitation number, deadlines, documents, portal link; open bids close automatically after the deadline.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-bids
 * Gov Group:         Content
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'gov_core_init',
	static function ( \Grepic\GovCore\Registry $r ) {
		$r->content_type(
			'gov_bid',
			array(
				'label'    => __( 'Bids & RFPs', 'gov-bids' ),
				'singular' => __( 'Bid', 'gov-bids' ),
				'slug'     => 'bids',
				'icon'     => 'dashicons-portfolio',
				'fields'   => array(
					'number'        => array(
						'label'    => __( 'Solicitation number', 'gov-bids' ),
						'required' => true,
					),
					'status'        => array(
						'type'    => 'select',
						'label'   => __( 'Status', 'gov-bids' ),
						'options' => array(
							'open'      => __( 'Open', 'gov-bids' ),
							'closed'    => __( 'Closed', 'gov-bids' ),
							'awarded'   => __( 'Awarded', 'gov-bids' ),
							'cancelled' => __( 'Cancelled', 'gov-bids' ),
						),
					),
					'due'           => array(
						'type'     => 'datetime',
						'label'    => __( 'Responses due', 'gov-bids' ),
						'required' => true,
					),
					'questions_due' => array(
						'type'  => 'datetime',
						'label' => __( 'Questions due', 'gov-bids' ),
					),
					'prebid'        => array(
						'type'  => 'datetime',
						'label' => __( 'Pre-bid meeting', 'gov-bids' ),
					),
					'documents'     => array(
						'type'  => 'attachment',
						'label' => __( 'Solicitation document', 'gov-bids' ),
					),
					'portal_url'    => array(
						'type'  => 'url',
						'label' => __( 'Submit / e-procurement portal', 'gov-bids' ),
					),
					'contact_email' => array(
						'type'  => 'email',
						'label' => __( 'Contact', 'gov-bids' ),
					),
				),
			)
		);
		$r->taxonomy(
			'gov_bid_category',
			array( 'gov_bid' ),
			array(
				'label' => __( 'Bid categories', 'gov-bids' ),
				'slug'  => 'bid-category',
				'terms' => array( 'Construction', 'Professional services', 'Goods', 'Technology' ),
			)
		);
	}
);

/** Open bids whose deadline has passed are closed by a daily job. */
add_action( 'gov_bids_close_expired', 'gov_bids_close_expired' );
function gov_bids_close_expired(): int {
	$closed = 0;
	foreach (
		get_posts(
			array(
				'post_type'   => 'gov_bid',
				'numberposts' => -1,
				'fields'      => 'ids',
				'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
			'key'   => 'gov_status',
			'value' => 'open',
				),
					array(
				'key'     => 'gov_due',
				'value'   => current_time( 'Y-m-d\TH:i' ),
				'compare' => '<',
				),
				),
			)
		) as $id
	) {
		update_post_meta( $id, 'gov_status', 'closed' );
		++$closed;
	}
	return $closed;
}
register_activation_hook(
	__FILE__,
	static function () {
		if ( ! wp_next_scheduled( 'gov_bids_close_expired' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'gov_bids_close_expired' );
		}
	}
);
register_deactivation_hook( __FILE__, static fn() => wp_clear_scheduled_hook( 'gov_bids_close_expired' ) );

/** Listing: open bids first by deadline. */
add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( ! is_admin() && $q->is_main_query() && $q->is_post_type_archive( 'gov_bid' ) ) {
			$q->set( 'meta_key', 'gov_due' );
			$q->set( 'orderby', 'meta_value' );
			$q->set( 'order', empty( $_GET['closed'] ) ? 'ASC' : 'DESC' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$q->set( 'meta_query', array( array( 'key' => 'gov_status', 'value' => 'open', 'compare' => empty( $_GET['closed'] ) ? '=' : '!=' ) ) ); // phpcs:ignore
		}
	}
);
