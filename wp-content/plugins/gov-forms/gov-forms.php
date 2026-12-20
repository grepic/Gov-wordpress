<?php
/**
 * Plugin Name:       Gov Forms
 * Description:       Accessible online forms that replace PDF forms: simple field definitions, error summary, spam protection without CAPTCHA, email notification, stored submissions with status and CSV export.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-forms
 * Gov Group:         Engagement
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/Spec.php';
require_once __DIR__ . '/includes/Renderer.php';

use Grepic\Gov\Forms\Spec;
use Grepic\Gov\Forms\Renderer;

add_action(
	'gov_core_init',
	static function ( \Grepic\GovCore\Registry $r ) {
		$r->content_type(
			'gov_form',
			array(
				'label'          => __( 'Online forms', 'gov-forms' ),
				'singular'       => __( 'Form', 'gov-forms' ),
				'public'         => false,
				'archive'        => false,
				'icon'           => 'dashicons-feedback',
				'supports'       => array( 'title', 'editor', 'revisions' ),
				'display_fields' => false,
				'fields'         => array(
					'spec'       => array(
						'type'     => 'textarea',
						'label'    => __( 'Form fields', 'gov-forms' ),
						'required' => true,
						'help'     => __( 'One field per line: type | label | required | options. Types: text, email, tel, number, date, textarea, select, radio, checkbox. Example: select | Request type | required | Pothole, Streetlight, Other', 'gov-forms' ),
					),
					'recipients' => array( 'label' => __( 'Send submissions to (emails, comma separated)', 'gov-forms' ) ),
					'success'    => array(
						'type'  => 'textarea',
						'label' => __( 'Confirmation message', 'gov-forms' ),
					),
					'store'      => array(
						'type'  => 'checkbox',
						'label' => __( 'Keep submissions in the site', 'gov-forms' ),
					),
				),
			)
		);
		$r->content_type(
			'gov_form_entry',
			array(
				'label'          => __( 'Form submissions', 'gov-forms' ),
				'singular'       => __( 'Submission', 'gov-forms' ),
				'public'         => false,
				'archive'        => false,
				'icon'           => 'dashicons-email-alt',
				'supports'       => array( 'title' ),
				'display_fields' => false,
				'fields'         => array(
					'form'   => array(
						'type'      => 'post',
						'post_type' => 'gov_form',
						'label'     => __( 'Form', 'gov-forms' ),
					),
					'status' => array(
						'type'    => 'select',
						'label'   => __( 'Status', 'gov-forms' ),
						'options' => array(
							'new'         => __( 'New', 'gov-forms' ),
							'in_progress' => __( 'In progress', 'gov-forms' ),
							'done'        => __( 'Done', 'gov-forms' ),
						),
					),
				),
			)
		);
	}
);

/** Submissions are not exposed in the REST API. */
add_filter(
	'register_post_type_args',
	static function ( $args, $type ) {
		if ( 'gov_form_entry' === $type ) {
			$args['show_in_rest'] = false;
			$args['capabilities'] = array( 'create_posts' => 'do_not_allow' );
			$args['map_meta_cap'] = true;
		}
		return $args;
	},
	10,
	2
);

/** [gov_form id="123"] */
add_shortcode(
	'gov_form',
	static function ( $atts ) {
		$a    = shortcode_atts( array( 'id' => 0 ), $atts, 'gov_form' );
		$form = get_post( (int) $a['id'] );
		if ( ! $form || 'gov_form' !== $form->post_type || 'publish' !== $form->post_status ) {
			return '';
		}
		$fields = Spec::parse( \Grepic\GovCore\Registry::get( $form->ID, 'spec' ) );
		$state  = $GLOBALS['gov_forms_state'][ $form->ID ] ?? array();
		if ( ! empty( $state['done'] ) ) {
			$msg = \Grepic\GovCore\Registry::get( $form->ID, 'success' ) ?: __( 'Thank you. We have received your submission.', 'gov-forms' );
			return '<div class="gov-form-success" role="status" tabindex="-1" id="gov-form-' . (int) $form->ID . '"><p>' . esc_html( $msg ) . '</p></div>';
		}
		return Renderer::render( $form->ID, $fields, $state['values'] ?? array(), $state['errors'] ?? array(), wp_create_nonce( 'gov_form_' . $form->ID ) );
	}
);

/** Handle submissions early so errors can be shown in place (no JavaScript needed). */
add_action(
	'template_redirect',
	static function () {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['gov_form_id'] ) ) { // phpcs:ignore WordPress.Security
			return;
		}
		$form_id = absint( $_POST['gov_form_id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce is checked on the next line, per form.
		$form    = get_post( $form_id );
		if ( ! $form || 'gov_form' !== $form->post_type || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_gov_nonce'] ?? '' ) ), 'gov_form_' . $form_id ) ) {
			return;
		}
		// Spam traps: hidden field must be empty, and the form must have been open for at least 3 seconds.
		$started = (int) ( $_POST['gov_t'] ?? 0 );
		if ( ! empty( $_POST['gov_website'] ) || ( $started && time() - $started < 3 ) ) {
			$GLOBALS['gov_forms_state'][ $form_id ] = array( 'done' => true );
			return;
		}
		$fields                  = Spec::parse( \Grepic\GovCore\Registry::get( $form_id, 'spec' ) );
		$raw                     = isset( $_POST['gov'] ) && is_array( $_POST['gov'] ) ? wp_unslash( $_POST['gov'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated by Spec.
		list( $values, $errors ) = Spec::validate( $fields, $raw );
		if ( $errors ) {
			$GLOBALS['gov_forms_state'][ $form_id ] = array(
				'values' => $values,
				'errors' => $errors,
			);
			return;
		}
		$lines = array();
		foreach ( $fields as $f ) {
			$lines[] = $f['label'] . ': ' . ( is_array( $values[ $f['name'] ] ?? '' ) ? implode( ', ', $values[ $f['name'] ] ) : ( $values[ $f['name'] ] ?? '' ) );
		}
		if ( '1' === \Grepic\GovCore\Registry::get( $form_id, 'store' ) ) {
			$entry = wp_insert_post(
				array(
					'post_type'    => 'gov_form_entry',
					'post_status'  => 'private',
					'post_title'   => get_the_title( $form ) . ' – ' . current_time( 'Y-m-d H:i' ),
					'post_content' => implode( "\n", $lines ),
				)
			);
			if ( $entry && ! is_wp_error( $entry ) ) {
				update_post_meta( $entry, 'gov_form', (string) $form_id );
				update_post_meta( $entry, 'gov_status', 'new' );
				update_post_meta( $entry, '_gov_values', $values );
			}
		}
		$to = array_filter( array_map( 'sanitize_email', explode( ',', \Grepic\GovCore\Registry::get( $form_id, 'recipients' ) ) ) );
		if ( $to ) {
			$reply = '';
			foreach ( $fields as $f ) {
				if ( 'email' === $f['type'] && ! empty( $values[ $f['name'] ] ) ) {
					$reply = $values[ $f['name'] ];
					break;
				}
			}
			wp_mail( $to, '[' . get_bloginfo( 'name' ) . '] ' . get_the_title( $form ), implode( "\n", $lines ), $reply ? array( 'Reply-To: ' . $reply ) : array() );
		}
		do_action( 'gov_forms_submitted', $form_id, $values );
		$GLOBALS['gov_forms_state'][ $form_id ] = array( 'done' => true );
	}
);

/** CSV export of stored submissions: Gov Site → form list → "Export". */
add_filter(
	'post_row_actions',
	static function ( $actions, $post ) {
		if ( 'gov_form' === $post->post_type && current_user_can( 'edit_post', $post->ID ) ) {
			$url                   = wp_nonce_url( admin_url( 'admin-post.php?action=gov_forms_export&form=' . $post->ID ), 'gov_forms_export_' . $post->ID );
			$actions['gov_export'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Export submissions (CSV)', 'gov-forms' ) . '</a>';
			$actions['gov_code']   = '<code>[gov_form id="' . (int) $post->ID . '"]</code>';
		}
		return $actions;
	},
	10,
	2
);
add_action(
	'admin_post_gov_forms_export',
	static function () {
		$form_id = absint( $_GET['form'] ?? 0 );
		check_admin_referer( 'gov_forms_export_' . $form_id );
		if ( ! current_user_can( 'edit_post', $form_id ) ) {
			wp_die( esc_html__( 'Not allowed.', 'gov-forms' ), 403 );
		}
		$fields  = Spec::parse( \Grepic\GovCore\Registry::get( $form_id, 'spec' ) );
		$entries = get_posts(
			array(
				'post_type'   => 'gov_form_entry',
				'post_status' => 'private',
				'numberposts' => -1,
				'meta_key'    => 'gov_form',
				'meta_value'  => (string) $form_id,
			)
		); // phpcs:ignore WordPress.DB.SlowDBQuery
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="form-' . $form_id . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array_merge( array( 'Submitted' ), wp_list_pluck( $fields, 'label' ), array( 'Status' ) ), ',', '"', '\\' );
		foreach ( $entries as $e ) {
			$v   = (array) get_post_meta( $e->ID, '_gov_values', true );
			$row = array( $e->post_date );
			foreach ( $fields as $f ) {
				$cell  = is_array( $v[ $f['name'] ] ?? '' ) ? implode( ', ', $v[ $f['name'] ] ) : (string) ( $v[ $f['name'] ] ?? '' );
				$row[] = preg_match( '/^[=+\-@]/', $cell ) ? "'" . $cell : $cell; // Prevent spreadsheet formula injection.
			}
			$row[] = get_post_meta( $e->ID, 'gov_status', true );
			fputcsv( $out, $row, ',', '"', '\\' );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
);
