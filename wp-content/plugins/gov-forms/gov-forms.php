<?php
/**
 * Plugin Name:       Gov Forms
 * Description:       Accessible online forms that replace PDF forms: simple field definitions, file attachments, error summary, spam protection without CAPTCHA, email notification, stored submissions with status, reference numbers residents can track, facility bookings without double booking, and CSV export.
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
						'help'     => __( 'One field per line: type | label | required | options. Types: text, email, tel, number, date, textarea, select, radio, checkbox, file. Example: select | Request type | required | Pothole, Streetlight, Other', 'gov-forms' ),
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
							''             => __( 'No', 'gov-forms' ),
							'gov_event'    => __( 'Event', 'gov-forms' ),
							'gov_listing'  => __( 'Tourism listing', 'gov-forms' ),
							'gov_news'     => __( 'News story', 'gov-forms' ),
							'gov_person'   => __( 'Directory entry', 'gov-forms' ),
							'gov_business' => __( 'Business or tenant listing', 'gov-forms' ),
							'gov_album'    => __( 'Story or media (oral history, alumni story)', 'gov-forms' ),
							'gov_booking'  => __( 'Facility booking (on a facility page)', 'gov-forms' ),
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
					'track'      => array(
						'type'  => 'checkbox',
						'label' => __( 'Give a reference number residents can track', 'gov-forms' ),
						'help'  => __( 'For service requests (311), permits and complaints. The resident sees the number, gets it by email and can check the status at /request-status. Keeps submissions.', 'gov-forms' ),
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
							'new'         => __( 'Received', 'gov-forms' ),
							'in_progress' => __( 'In progress', 'gov-forms' ),
							'waiting'     => __( 'Waiting for information', 'gov-forms' ),
							'done'        => __( 'Completed', 'gov-forms' ),
							'closed'      => __( 'Closed', 'gov-forms' ),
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
			$msg = $state['message'] ?? ( \Grepic\GovCore\Registry::get( $form->ID, 'success' ) ?: __( 'Thank you. We have received your submission.', 'gov-forms' ) );
			return '<div class="gov-form-success" role="status" tabindex="-1" id="gov-form-' . (int) $form->ID . '"><p>' . esc_html( $msg ) . '</p></div>';
		}
		return Renderer::render( $form->ID, $fields, $state['values'] ?? array(), $state['errors'] ?? array(), wp_create_nonce( 'gov_form_' . $form->ID ), is_singular() ? (int) get_the_ID() : 0 );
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

/** Secret for reference numbers. */
function gov_forms_secret(): string {
	return wp_salt( 'auth' ) . 'gov-forms-ref';
}

/** Folder for attachments: inside uploads but closed to the web. */
function gov_forms_upload_dir(): string {
	$dir = trailingslashit( wp_upload_dir()['basedir'] ) . 'gov-forms';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	foreach ( array(
		'.htaccess'  => "Require all denied\nDeny from all\n",
		'index.php'  => "<?php // Silence.\n",
		'web.config' => '<configuration><system.webServer><authorization><deny users="*" /></authorization></system.webServer></configuration>',
	) as $file => $body ) {
		if ( ! file_exists( $dir . '/' . $file ) ) {
			file_put_contents( $dir . '/' . $file, $body ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
	}
	return $dir;
}

/** Saves one checked upload; returns the stored name or ''. */
function gov_forms_save_file( array $upload ): string {
	$dir  = gov_forms_upload_dir();
	$name = \Grepic\Gov\Forms\Spec::stored_name( (string) $upload['name'], wp_generate_password( 16, false ) );
	$tmp  = (string) ( $upload['tmp_name'] ?? '' );
	if ( is_uploaded_file( $tmp ) ) {
		$ok = move_uploaded_file( $tmp, $dir . '/' . $name );
	} else {
		// Files that did not come through PHP's upload handling are only taken when a site allows it (tests, imports).
		$ok = apply_filters( 'gov_forms_allow_local_files', false ) && is_file( $tmp ) && copy( $tmp, $dir . '/' . $name );
	}
	return $ok ? $name : '';
}

/** Confirmed bookings of a facility. */
function gov_forms_facility_bookings( int $facility ): array {
	if ( ! post_type_exists( 'gov_booking' ) ) {
		return array();
	}
	$ids = get_posts(
		array(
			'post_type'   => 'gov_booking',
			'post_status' => 'publish',
			'numberposts' => 500,
			'fields'      => 'ids',
			'meta_key'    => 'gov_facility', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => (string) $facility, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return array_map( static fn( $id ) => array( \Grepic\GovCore\Registry::get( $id, 'start' ), \Grepic\GovCore\Registry::get( $id, 'end' ) ), $ids );
}

/** First email answer in a submission, or ''. */
function gov_forms_email_of( array $fields, array $values ): string {
	foreach ( $fields as $f ) {
		if ( 'email' === $f['type'] && ! empty( $values[ $f['name'] ] ) ) {
			return (string) $values[ $f['name'] ];
		}
	}
	return '';
}

/**
 * Validates and handles one submission: stores it with its files, emails the right people,
 * gives a reference number and creates a draft (event, booking, listing) if the form says so.
 * Used by the page form and the REST API.
 *
 * @param array $files   Uploads keyed by field name: ['name', 'size', 'error', 'tmp_name'].
 * @param int   $context The page the form was shown on (a facility for bookings), or 0.
 * @return array{ok:bool,errors:array<string,string>,values:array<string,mixed>,message:string,ref:string}
 */
function gov_forms_process( int $form_id, array $raw, array $files = array(), int $context = 0 ): array {
	$fields                  = Spec::parse( \Grepic\GovCore\Registry::get( $form_id, 'spec' ) );
	list( $values, $errors ) = Spec::validate( $fields, $raw );
	foreach ( $fields as $f ) {
		if ( 'file' === $f['type'] ) {
			$err = Spec::upload_error( $f, $files[ $f['name'] ] ?? null );
			if ( '' !== $err ) {
				$errors[ $f['name'] ] = $err;
			}
		}
	}
	$fail = static fn( array $e ) => array(
		'ok'      => false,
		'errors'  => $e,
		'values'  => $values,
		'message' => '',
		'ref'     => '',
	);
	if ( $errors ) {
		return $fail( $errors );
	}
	if ( gov_forms_is_full( $form_id ) ) {
		return $fail( array( 'form' => \Grepic\GovCore\Registry::get( $form_id, 'full' ) ?: __( 'Sorry, there are no places left.', 'gov-forms' ) ) );
	}
	$type     = \Grepic\GovCore\Registry::get( $form_id, 'creates' );
	$facility = ( $context && 'gov_facility' === get_post_type( $context ) && 'gov_booking' === $type ) ? $context : 0;
	$draft    = null;
	if ( $type && post_type_exists( $type ) ) {
		$keys  = array_keys( \Grepic\GovCore\Registry::instance()->fields( $type ) );
		$draft = Spec::draft( $fields, $values, $keys );
		if ( $facility && ! empty( $draft['fields']['start'] ) && Spec::overlaps( $draft['fields']['start'], $draft['fields']['end'] ?? '', gov_forms_facility_bookings( $facility ) ) ) {
			return $fail( array( 'start' => __( 'That time is already booked. Choose another date or time.', 'gov-forms' ) ) );
		}
	}
	$form  = get_post( $form_id );
	$lines = array();
	foreach ( $fields as $f ) {
		if ( 'file' === $f['type'] ) {
			$lines[] = $f['label'] . ': ' . ( empty( $files[ $f['name'] ]['name'] ) ? '' : sanitize_file_name( (string) $files[ $f['name'] ]['name'] ) );
			continue;
		}
		$lines[] = $f['label'] . ': ' . ( is_array( $values[ $f['name'] ] ?? '' ) ? implode( ', ', $values[ $f['name'] ] ) : ( $values[ $f['name'] ] ?? '' ) );
	}
	$track = '1' === \Grepic\GovCore\Registry::get( $form_id, 'track' );
	$email = gov_forms_email_of( $fields, $values );
	$saved = array();
	foreach ( $fields as $f ) {
		if ( 'file' === $f['type'] && ! empty( $files[ $f['name'] ]['name'] ) ) {
			$stored = gov_forms_save_file( $files[ $f['name'] ] );
			if ( '' === $stored ) {
				return $fail( array( $f['name'] => __( 'The file could not be saved. Try again.', 'gov-forms' ) ) );
			}
			$saved[ $f['name'] ] = array(
				'file' => $stored,
				'name' => sanitize_file_name( (string) $files[ $f['name'] ]['name'] ),
			);
		}
	}
	$store = $track || $saved || '1' === \Grepic\GovCore\Registry::get( $form_id, 'store' ) || (int) \Grepic\GovCore\Registry::get( $form_id, 'limit' ) > 0;
	$ref   = '';
	$entry = 0;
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
			if ( $saved ) {
				update_post_meta( $entry, '_gov_files', $saved );
			}
			if ( $track ) {
				$ref = Spec::ref( (int) $entry, gov_forms_secret() );
				update_post_meta( $entry, 'gov_ref', $ref );
				if ( $email ) {
					update_post_meta( $entry, '_gov_email', $email );
				}
			}
		} else {
			$entry = 0;
		}
	}
	if ( $draft && '' !== $draft['title'] ) {
		$id = wp_insert_post(
			array(
				'post_type'    => $type,
				'post_status'  => 'pending',
				'post_title'   => $draft['title'],
				'post_content' => wpautop( esc_html( $draft['body'] ) ),
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			$defs = \Grepic\GovCore\Registry::instance()->fields( $type );
			foreach ( $draft['fields'] as $k => $v ) {
				$is_box = 'checkbox' === ( $defs[ $k ]['type'] ?? '' );
				update_post_meta( $id, 'gov_' . $k, $is_box ? ( '' !== $v ? '1' : '' ) : sanitize_text_field( $v ) );
			}
			if ( $facility ) {
				update_post_meta( $id, 'gov_facility', (string) $facility );
			}
			if ( $email ) {
				update_post_meta( $id, '_gov_requester', $email );
			}
		}
	}
	$to = Spec::route( \Grepic\GovCore\Registry::get( $form_id, 'routing' ), $values, \Grepic\GovCore\Registry::get( $form_id, 'recipients' ) );
	if ( $to ) {
		$body = $lines;
		if ( $ref ) {
			array_unshift( $body, __( 'Reference', 'gov-forms' ) . ': ' . $ref, '' );
		}
		if ( $entry ) {
			$body[] = '';
			$body[] = admin_url( 'post.php?post=' . $entry . '&action=edit' );
		}
		wp_mail( $to, '[' . get_bloginfo( 'name' ) . '] ' . get_the_title( $form ) . ( $ref ? ' ' . $ref : '' ), implode( "\n", $body ), $email ? array( 'Reply-To: ' . $email ) : array() );
	}
	$message = \Grepic\GovCore\Registry::get( $form_id, 'success' ) ?: __( 'Thank you. We have received your submission.', 'gov-forms' );
	if ( $ref ) {
		/* translators: %s: reference number. */
		$message .= ' ' . sprintf( __( 'Your reference number is %s. You can check its status on the request status page.', 'gov-forms' ), $ref );
		if ( $email ) {
			wp_mail(
				$email,
				/* translators: 1: site name, 2: reference number. */
				sprintf( __( '[%1$s] We received your request %2$s', 'gov-forms' ), get_bloginfo( 'name' ), $ref ),
				/* translators: 1: form name, 2: reference number, 3: status page address. */
				sprintf( __( "Thank you. We received your %1\$s.\n\nReference number: %2\$s\nCheck the status: %3\$s\n", 'gov-forms' ), get_the_title( $form ), $ref, gov_forms_status_url( $ref ) )
			);
		}
	}
	do_action( 'gov_forms_submitted', $form_id, $values );
	return array(
		'ok'      => true,
		'errors'  => array(),
		'values'  => array(),
		'message' => $message,
		'ref'     => $ref,
	);
}

/** Address of the request status page for a reference number. */
function gov_forms_status_url( string $ref = '' ): string {
	return add_query_arg( $ref ? array( 'ref' => rawurlencode( $ref ) ) : array(), home_url( '/request-status/' ) );
}

/** Public status of a tracked submission, or null. Personal answers are never included. */
function gov_forms_status( string $ref ): ?array {
	$id    = Spec::ref_id( $ref, gov_forms_secret() );
	$entry = $id ? get_post( $id ) : null;
	if ( ! $entry || 'gov_form_entry' !== $entry->post_type || get_post_meta( $id, 'gov_ref', true ) === '' ) {
		return null;
	}
	$status  = get_post_meta( $id, 'gov_status', true ) ?: 'new';
	$options = \Grepic\GovCore\Registry::instance()->fields( 'gov_form_entry' )['status']['options'] ?? array();
	return array(
		'ref'       => (string) get_post_meta( $id, 'gov_ref', true ),
		'status'    => $status,
		'label'     => $options[ $status ] ?? $status,
		'form'      => get_the_title( (int) get_post_meta( $id, 'gov_form', true ) ),
		'submitted' => get_post_time( 'c', true, $entry ),
		'updated'   => get_post_modified_time( 'c', true, $entry ),
	);
}

/** Tell the resident when staff change the status of a tracked request. */
add_action(
	'updated_post_meta',
	static function ( $meta_id, $post_id, $key, $value ) {
		if ( 'gov_status' !== $key || 'gov_form_entry' !== get_post_type( $post_id ) ) {
			return;
		}
		$email = (string) get_post_meta( $post_id, '_gov_email', true );
		$ref   = (string) get_post_meta( $post_id, 'gov_ref', true );
		if ( '' === $email || '' === $ref ) {
			return;
		}
		$status = gov_forms_status( $ref );
		wp_mail(
			$email,
			/* translators: 1: site name, 2: reference number, 3: new status. */
			sprintf( __( '[%1$s] Request %2$s: %3$s', 'gov-forms' ), get_bloginfo( 'name' ), $ref, $status['label'] ?? $value ),
			/* translators: 1: reference number, 2: new status, 3: status page address. */
			sprintf( __( "Your request %1\$s is now: %2\$s.\n\nCheck the status: %3\$s\n", 'gov-forms' ), $ref, $status['label'] ?? $value, gov_forms_status_url( $ref ) )
		);
	},
	10,
	4
);

/** Tell the person who asked when staff approve a suggested event or a facility booking. */
add_action(
	'transition_post_status',
	static function ( $new_status, $old_status, $post ) {
		if ( 'publish' !== $new_status || 'publish' === $old_status ) {
			return;
		}
		$email = (string) get_post_meta( $post->ID, '_gov_requester', true );
		if ( '' === $email ) {
			return;
		}
		$facility = (int) get_post_meta( $post->ID, 'gov_facility', true );
		wp_mail(
			$email,
			/* translators: 1: site name, 2: title. */
			sprintf( __( '[%1$s] Approved: %2$s', 'gov-forms' ), get_bloginfo( 'name' ), get_the_title( $post ) ),
			$facility
				/* translators: 1: facility, 2: start. */
				? sprintf( __( "Your booking of %1\$s on %2\$s is confirmed.\n", 'gov-forms' ), get_the_title( $facility ), str_replace( 'T', ' ', (string) get_post_meta( $post->ID, 'gov_start', true ) ) ) . get_permalink( $facility )
				/* translators: %s: address of the published item. */
				: sprintf( __( "Thank you. What you sent us is now on the website:\n%s\n", 'gov-forms' ), get_permalink( $post ) )
		);
		delete_post_meta( $post->ID, '_gov_requester' );
	},
	10,
	3
);

/** [gov_request_status]: a box for the reference number and the status of that request. */
add_shortcode(
	'gov_request_status',
	static function () {
		$ref  = isset( $_GET['ref'] ) ? sanitize_text_field( wp_unslash( $_GET['ref'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only lookup.
		$html = '<form class="gov-request-status" method="get" role="search"><div class="gov-field"><label for="gov-ref">' . esc_html__( 'Reference number', 'gov-forms' ) . '</label><span class="gov-hint" id="gov-ref-hint">' . esc_html__( 'It is in the email we sent you, for example 1234-ABCD.', 'gov-forms' ) . '</span><input id="gov-ref" name="ref" value="' . esc_attr( $ref ) . '" aria-describedby="gov-ref-hint" autocomplete="off"></div><p><button type="submit" class="wp-element-button">' . esc_html__( 'Check status', 'gov-forms' ) . '</button></p></form>';
		if ( '' === $ref ) {
			return $html;
		}
		$s = gov_forms_status( $ref );
		if ( ! $s ) {
			return $html . '<div class="gov-error-summary" role="alert"><p>' . esc_html__( 'We could not find a request with that number. Check the number in your email.', 'gov-forms' ) . '</p></div>';
		}
		return $html . '<div class="gov-request-result" role="status"><dl><dt>' . esc_html__( 'Request', 'gov-forms' ) . '</dt><dd>' . esc_html( $s['form'] . ' ' . $s['ref'] ) . '</dd><dt>' . esc_html__( 'Status', 'gov-forms' ) . '</dt><dd><strong>' . esc_html( $s['label'] ) . '</strong></dd><dt>' . esc_html__( 'Sent', 'gov-forms' ) . '</dt><dd>' . esc_html( wp_date( get_option( 'date_format' ), strtotime( $s['submitted'] ) ) ) . '</dd><dt>' . esc_html__( 'Last update', 'gov-forms' ) . '</dt><dd>' . esc_html( wp_date( get_option( 'date_format' ), strtotime( $s['updated'] ) ) ) . '</dd></dl></div>';
	}
);

/** The status page exists as soon as the feature is on. */
function gov_forms_ensure_status_page(): void {
	if ( get_page_by_path( 'request-status' ) ) {
		return;
	}
	wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_name'    => 'request-status',
			'post_title'   => __( 'Check a request', 'gov-forms' ),
			'post_content' => '<!-- wp:shortcode -->[gov_request_status]<!-- /wp:shortcode -->',
		)
	);
}
register_activation_hook( __FILE__, 'gov_forms_ensure_status_page' );
add_action(
	'admin_init',
	static function () {
		if ( ! get_option( 'gov_forms_status_page' ) ) {
			gov_forms_ensure_status_page();
			update_option( 'gov_forms_status_page', 1, false );
		}
	}
);

/** Uploaded files of a submission: listed on its edit screen, downloaded only by staff. */
add_action(
	'add_meta_boxes_gov_form_entry',
	static function ( $post ) {
		add_meta_box(
			'gov-entry-answers',
			__( 'Answers', 'gov-forms' ),
			static function ( $post ) {
				$ref = (string) get_post_meta( $post->ID, 'gov_ref', true );
				echo $ref ? '<p><strong>' . esc_html__( 'Reference', 'gov-forms' ) . ':</strong> ' . esc_html( $ref ) . '</p>' : '';
				echo '<pre style="white-space:pre-wrap">' . esc_html( $post->post_content ) . '</pre>';
				$files = (array) get_post_meta( $post->ID, '_gov_files', true );
				foreach ( array_filter( $files ) as $key => $file ) {
					$url = wp_nonce_url( admin_url( 'admin-post.php?action=gov_forms_file&entry=' . $post->ID . '&key=' . rawurlencode( $key ) ), 'gov_forms_file_' . $post->ID );
					echo '<p><a href="' . esc_url( $url ) . '">' . esc_html( $file['name'] ) . '</a></p>';
				}
			},
			'gov_form_entry',
			'normal',
			'high'
		);
	}
);
add_action(
	'admin_post_gov_forms_file',
	static function () {
		$entry = absint( $_GET['entry'] ?? 0 );
		check_admin_referer( 'gov_forms_file_' . $entry );
		if ( ! current_user_can( 'edit_post', $entry ) ) {
			wp_die( esc_html__( 'Not allowed.', 'gov-forms' ), 403 );
		}
		$files = (array) get_post_meta( $entry, '_gov_files', true );
		$key   = sanitize_key( wp_unslash( $_GET['key'] ?? '' ) );
		$file  = $files[ $key ] ?? null;
		$path  = $file ? gov_forms_upload_dir() . '/' . basename( $file['file'] ) : '';
		if ( ! $path || ! is_file( $path ) ) {
			wp_die( esc_html__( 'File not found.', 'gov-forms' ), 404 );
		}
		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename="' . rawurlencode( $file['name'] ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		exit;
	}
);

/** Uploads from a page form, keyed by field name. */
function gov_forms_files_from( array $raw, string $prefix ): array {
	$out = array();
	foreach ( $raw as $key => $f ) {
		if ( str_starts_with( (string) $key, $prefix ) && is_array( $f ) && isset( $f['name'] ) && ! is_array( $f['name'] ) ) {
			$out[ substr( (string) $key, strlen( $prefix ) ) ] = array(
				'name'     => (string) $f['name'],
				'size'     => (int) ( $f['size'] ?? 0 ),
				'error'    => (int) ( $f['error'] ?? 0 ),
				'tmp_name' => (string) ( $f['tmp_name'] ?? '' ),
			);
		}
	}
	return $out;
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
		$result                                 = gov_forms_process( $form_id, $raw, gov_forms_files_from( $_FILES, 'gov_file_' ), absint( $_POST['gov_context'] ?? 0 ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked by Spec::upload_error().
		$GLOBALS['gov_forms_state'][ $form_id ] = $result['ok'] ? array(
			'done'    => true,
			'message' => $result['message'],
		) : array(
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
						// JSON, or multipart/form-data with "values" as JSON text and files named "file_<field>".
						$p      = (array) ( $req->get_json_params() ?: $req->get_body_params() );
						$values = $p['values'] ?? array();
						if ( is_string( $values ) ) {
							$values = json_decode( $values, true );
						}
						if ( '' !== trim( (string) ( $p['website'] ?? '' ) ) ) {
							return new WP_REST_Response( array( 'ok' => true, 'errors' => array() ), 201 ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
						}
						$result = gov_forms_process( $form->ID, is_array( $values ) ? $values : array(), gov_forms_files_from( $req->get_file_params(), 'file_' ), absint( $p['context'] ?? 0 ) );
						return new WP_REST_Response(
							array(
								'ok'      => $result['ok'],
								'errors'  => $result['errors'],
								'message' => $result['message'],
								'ref'     => $result['ref'],
							),
							$result['ok'] ? 201 : 422
						);
					},
				),
			)
		);
	}
);

/** GET /wp-json/gov/v1/requests/{ref}: status of a tracked request, without personal answers. */
add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'gov/v1',
			'/requests/(?P<ref>[0-9]{1,10}-[A-Za-z0-9]{4})',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => static function ( WP_REST_Request $req ) {
					$key = 'gov_ref_' . md5( sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ) );
					$hit = (int) get_transient( $key );
					if ( $hit >= 60 ) {
						return new WP_REST_Response( array( 'message' => 'too_many' ), 429 );
					}
					set_transient( $key, $hit + 1, HOUR_IN_SECONDS );
					$s = gov_forms_status( (string) $req['ref'] );
					return $s ? $s : new WP_REST_Response( array( 'message' => 'not_found' ), 404 );
				},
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
		fputcsv( $out, array_merge( array( 'Submitted', 'Reference' ), wp_list_pluck( $fields, 'label' ), array( 'Status' ) ), ',', '"', '\\' );
		foreach ( $entries as $e ) {
			$v     = (array) get_post_meta( $e->ID, '_gov_values', true );
			$row   = array( $e->post_date, get_post_meta( $e->ID, 'gov_ref', true ) );
			$files = (array) get_post_meta( $e->ID, '_gov_files', true );
			foreach ( $fields as $f ) {
				if ( 'file' === $f['type'] ) {
					$row[] = $files[ $f['name'] ]['name'] ?? '';
					continue;
				}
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

/** A page's form (meta gov_form) is visible over REST, so a headless front end can show it. */
function gov_forms_register_page_meta(): void {
	register_post_meta(
		'page',
		'gov_form',
		array(
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => static fn( $v ) => (string) absint( $v ),
			'auth_callback'     => static fn() => current_user_can( 'edit_pages' ),
		)
	);
}
add_action( 'init', 'gov_forms_register_page_meta' );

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
