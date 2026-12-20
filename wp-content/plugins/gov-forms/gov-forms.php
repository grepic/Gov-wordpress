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
					'routing'    => array(
						'type'  => 'textarea',
						'label' => __( 'Send to a department by answer', 'gov-forms' ),
						'help'  => __( 'One line per answer: "Pothole = streets@city.gov". The first matching answer decides; otherwise the list above gets it. For service requests (311).', 'gov-forms' ),
					),
					'creates'    => array(
						'type'    => 'select',
						'label'   => __( 'Also save each submission as a draft', 'gov-forms' ),
						'help'    => __( 'For events, listings or businesses suggested by the public. Fields named like the content type\'s fields (title, start, location…) fill the draft; staff publish it after review.', 'gov-forms' ),
						'options' => array(
							''            => __( 'No', 'gov-forms' ),
							'gov_event'   => __( 'Event', 'gov-forms' ),
							'gov_listing' => __( 'Tourism listing', 'gov-forms' ),
							'gov_news'    => __( 'News story', 'gov-forms' ),
							'gov_person'  => __( 'Directory entry', 'gov-forms' ),
						),
					),
					'limit'      => array(
						'type'  => 'number',
						'label' => __( 'Close after this many submissions', 'gov-forms' ),
						'help'  => __( 'For class registrations and limited places. Leave empty for no limit. Needs "Keep submissions" on.', 'gov-forms' ),
					),
					'full'       => array(
						'type'  => 'textarea',
						'label' => __( 'Message when full', 'gov-forms' ),
					),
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
		if ( empty( $state['done'] ) && gov_forms_is_full( $form->ID ) ) {
			return '<div class="gov-form-full" role="status"><p>' . esc_html( \Grepic\GovCore\Registry::get( $form->ID, 'full' ) ?: __( 'Sorry, there are no places left.', 'gov-forms' ) ) . '</p></div>';
		}
		if ( ! empty( $state['done'] ) ) {
			$msg = \Grepic\GovCore\Registry::get( $form->ID, 'success' ) ?: __( 'Thank you. We have received your submission.', 'gov-forms' );
			return '<div class="gov-form-success" role="status" tabindex="-1" id="gov-form-' . (int) $form->ID . '"><p>' . esc_html( $msg ) . '</p></div>';
		}
		return Renderer::render( $form->ID, $fields, $state['values'] ?? array(), $state['errors'] ?? array(), wp_create_nonce( 'gov_form_' . $form->ID ) );
	}
);

/** How many submissions a form has stored. */
function gov_forms_count( int $form_id ): int {
	$q = new WP_Query(
		array(
			'post_type'      => 'gov_form_entry',
			'post_status'    => 'private',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => 'gov_form', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => (string) $form_id, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return (int) $q->found_posts;
}

/** Whether a form with a limit has no places left. */
function gov_forms_is_full( int $form_id ): bool {
	$limit = (int) \Grepic\GovCore\Registry::get( $form_id, 'limit' );
	return $limit > 0 && gov_forms_count( $form_id ) >= $limit;
}

/**
 * Validates and handles one submission: stores it, emails the right people and
 * creates a draft if the form says so. Used by the page form and the REST API.
 *
 * @return array{ok:bool,errors:array<string,string>,values:array<string,mixed>,message:string}
 */
function gov_forms_process( int $form_id, array $raw ): array {
	$fields                  = Spec::parse( \Grepic\GovCore\Registry::get( $form_id, 'spec' ) );
	list( $values, $errors ) = Spec::validate( $fields, $raw );
	if ( $errors ) {
		return array(
			'ok'      => false,
			'errors'  => $errors,
			'values'  => $values,
			'message' => '',
		);
	}
	if ( gov_forms_is_full( $form_id ) ) {
		return array(
			'ok'      => false,
			'errors'  => array( 'form' => \Grepic\GovCore\Registry::get( $form_id, 'full' ) ?: __( 'Sorry, there are no places left.', 'gov-forms' ) ),
			'values'  => $values,
			'message' => '',
		);
	}
	$form  = get_post( $form_id );
	$lines = array();
	foreach ( $fields as $f ) {
		$lines[] = $f['label'] . ': ' . ( is_array( $values[ $f['name'] ] ?? '' ) ? implode( ', ', $values[ $f['name'] ] ) : ( $values[ $f['name'] ] ?? '' ) );
	}
	$store = '1' === \Grepic\GovCore\Registry::get( $form_id, 'store' ) || (int) \Grepic\GovCore\Registry::get( $form_id, 'limit' ) > 0;
	if ( $store ) {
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
	$type = \Grepic\GovCore\Registry::get( $form_id, 'creates' );
	if ( $type && post_type_exists( $type ) ) {
		$keys  = array_keys( \Grepic\GovCore\Registry::instance()->fields( $type ) );
		$draft = Spec::draft( $fields, $values, $keys );
		if ( '' !== $draft['title'] ) {
			$id = wp_insert_post(
				array(
					'post_type'    => $type,
					'post_status'  => 'pending',
					'post_title'   => $draft['title'],
					'post_content' => wpautop( esc_html( $draft['body'] ) ),
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				foreach ( $draft['fields'] as $k => $v ) {
					update_post_meta( $id, 'gov_' . $k, sanitize_text_field( $v ) );
				}
			}
		}
	}
	$to = Spec::route( \Grepic\GovCore\Registry::get( $form_id, 'routing' ), $values, \Grepic\GovCore\Registry::get( $form_id, 'recipients' ) );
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
	return array(
		'ok'      => true,
		'errors'  => array(),
		'values'  => array(),
		'message' => \Grepic\GovCore\Registry::get( $form_id, 'success' ) ?: __( 'Thank you. We have received your submission.', 'gov-forms' ),
	);
}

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
		$raw                                    = isset( $_POST['gov'] ) && is_array( $_POST['gov'] ) ? wp_unslash( $_POST['gov'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated by Spec.
		$result                                 = gov_forms_process( $form_id, $raw );
		$GLOBALS['gov_forms_state'][ $form_id ] = $result['ok'] ? array( 'done' => true ) : array(
			'values' => $result['values'],
			'errors' => $result['errors'],
		);
	}
);

/**
 * Headless frontends: GET /wp-json/gov/v1/forms/{id} gives the fields,
 * POST the same route with {"values": {...}, "website": "", "started": 0} submits.
 */
add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'gov/v1',
			'/forms/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => '__return_true',
					'callback'            => static function ( WP_REST_Request $req ) {
						$form = get_post( (int) $req['id'] );
						if ( ! $form || 'gov_form' !== $form->post_type || 'publish' !== $form->post_status ) {
							return new WP_REST_Response( array( 'message' => 'Not found' ), 404 );
						}
						return array(
							'id'     => $form->ID,
							'title'  => get_the_title( $form ),
							'intro'  => wp_strip_all_tags( $form->post_content ),
							'fields' => Spec::parse( \Grepic\GovCore\Registry::get( $form->ID, 'spec' ) ),
							'full'   => gov_forms_is_full( $form->ID ),
						);
					},
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => '__return_true',
					'callback'            => static function ( WP_REST_Request $req ) {
						$form = get_post( (int) $req['id'] );
						if ( ! $form || 'gov_form' !== $form->post_type || 'publish' !== $form->post_status ) {
							return new WP_REST_Response( array( 'ok' => false, 'errors' => array( 'form' => 'not_found' ) ), 404 ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
						}
						$key = 'gov_form_' . md5( sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ) );
						$hit = (int) get_transient( $key );
						if ( $hit >= 20 ) {
							return new WP_REST_Response( array( 'ok' => false, 'errors' => array( 'form' => 'too_many' ) ), 429 ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
						}
						set_transient( $key, $hit + 1, HOUR_IN_SECONDS );
						$p = (array) $req->get_json_params();
						if ( '' !== trim( (string) ( $p['website'] ?? '' ) ) ) {
							return new WP_REST_Response( array( 'ok' => true, 'errors' => array() ), 201 ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
						}
						$result = gov_forms_process( $form->ID, is_array( $p['values'] ?? null ) ? $p['values'] : array() );
						return new WP_REST_Response(
							array(
								'ok'      => $result['ok'],
								'errors'  => $result['errors'],
								'message' => $result['message'],
							),
							$result['ok'] ? 201 : 422
						);
					},
				),
			)
		);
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

/** Any page whose "Form" field points to a form shows it under its text (facilities, programs, boards…). */
add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$form = (int) get_post_meta( get_the_ID(), 'gov_form', true );
		if ( ! $form || 'gov_form' === get_post_type() || 'gov_form_entry' === get_post_type() ) {
			return $content;
		}
		return $content . do_shortcode( '[gov_form id="' . $form . '"]' );
	},
	20
);
