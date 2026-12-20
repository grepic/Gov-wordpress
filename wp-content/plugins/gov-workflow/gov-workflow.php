<?php
/**
 * Plugin Name:       Gov Workflow
 * Description:       Editorial workflow: department authors submit for review, approvers publish and get an email; yearly content review dates with a dashboard list of overdue pages.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-workflow
 * Gov Group:         Platform
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

/** Editorial roles: Department author (submits for review), Approver (publishes). */
register_activation_hook(
	__FILE__,
	static function () {
		$editor = get_role( 'editor' );
		add_role(
			'gov_author',
			__( 'Department author', 'gov-workflow' ),
			array(
				'read'                 => true,
				'edit_posts'           => true,
				'edit_pages'           => true,
				'delete_posts'         => true,
				'upload_files'         => true,
				'edit_published_posts' => false,
				'publish_posts'        => false,
			)
		);
		add_role( 'gov_approver', __( 'Approver', 'gov-workflow' ), $editor ? $editor->capabilities : array( 'read' => true ) );
	}
);
register_deactivation_hook(
	__FILE__,
	static function () {
		remove_role( 'gov_author' );
		remove_role( 'gov_approver' );
	}
);

/** Email approvers when something is submitted for review. */
add_action(
	'transition_post_status',
	static function ( $new_status, $old_status, WP_Post $post ) {
		if ( 'pending' !== $new_status || 'pending' === $old_status ) {
			return;
		}
		$emails = wp_list_pluck(
			get_users(
				array(
					'role__in' => array( 'gov_approver', 'editor', 'administrator' ),
					'fields'   => array( 'user_email' ),
				)
			),
			'user_email'
		);
		$emails = apply_filters( 'gov_workflow_reviewers', $emails, $post );
		if ( ! $emails ) {
			return;
		}
		$author = get_userdata( (int) $post->post_author );
		wp_mail(
			$emails,
			/* translators: %s: post title. */
			sprintf( __( 'Review needed: %s', 'gov-workflow' ), get_the_title( $post ) ),
			/* translators: 1: author, 2: edit link. */
			sprintf( __( "%1\$s submitted content for review.\n\nReview and publish: %2\$s", 'gov-workflow' ), $author ? $author->display_name : '', get_edit_post_link( $post->ID, 'raw' ) )
		);
	},
	10,
	3
);

/** Content review cycle: every page gets a "review by" date; overdue pages are listed on the dashboard. */
add_action(
	'init',
	static function () {
		foreach ( array_merge( array( 'page' ), array_keys( \Grepic\GovCore\Registry::instance()->types() ) ) as $type ) {
			register_post_meta(
				$type,
				'gov_review_by',
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => array( \Grepic\GovCore\Sanitizer::class, 'date' ),
					'auth_callback'     => static fn() => current_user_can( 'edit_posts' ),
				)
			);
		}
	},
	30
);

add_action(
	'save_post_page',
	static function ( $id, $post, $update ) {
		if ( ! $update && ! get_post_meta( $id, 'gov_review_by', true ) ) {
			update_post_meta( $id, 'gov_review_by', gmdate( 'Y-m-d', strtotime( '+' . (int) apply_filters( 'gov_workflow_review_months', 12 ) . ' months' ) ) );
		}
	},
	10,
	3
);

add_action(
	'wp_dashboard_setup',
	static function () {
		wp_add_dashboard_widget(
			'gov_review',
			__( 'Pages due for content review', 'gov-workflow' ),
			static function () {
				$pages = get_posts(
					array(
						'post_type'   => 'any',
						'numberposts' => 20,
						'meta_key'    => 'gov_review_by', // phpcs:ignore WordPress.DB.SlowDBQuery
						'orderby'     => 'meta_value',
						'order'       => 'ASC',
						'meta_query'  => array(
					array(
					'key'     => 'gov_review_by',
					'value'   => current_time( 'Y-m-d' ),
					'compare' => '<=',
						),
					), // phpcs:ignore WordPress.DB.SlowDBQuery
					)
				);
				if ( ! $pages ) {
					echo '<p>' . esc_html__( 'Nothing is overdue.', 'gov-workflow' ) . '</p>';
					return;
				}
				echo '<ul>';
				foreach ( $pages as $p ) {
					printf( '<li><a href="%s">%s</a> – %s</li>', esc_url( (string) get_edit_post_link( $p->ID ) ), esc_html( get_the_title( $p ) ), esc_html( (string) get_post_meta( $p->ID, 'gov_review_by', true ) ) );
				}
				echo '</ul>';
			}
		);
	}
);
