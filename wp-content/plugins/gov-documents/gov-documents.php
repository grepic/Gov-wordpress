<?php
/**
 * Plugin Name:       Gov Documents
 * Description:       Document library (ordinances, budgets, reports, forms, public records) with document types, accessibility status per file and an accessible-alternative link.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-documents
 * Gov Group:         Content
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'gov_core_init',
	static function ( \Grepic\GovCore\Registry $r ) {
		$r->content_type(
			'gov_document',
			array(
				'label'    => __( 'Documents', 'gov-documents' ),
				'singular' => __( 'Document', 'gov-documents' ),
				'slug'     => 'documents',
				'icon'     => 'dashicons-media-document',
				'fields'   => array(
					'file'               => array(
						'type'     => 'attachment',
						'label'    => __( 'File', 'gov-documents' ),
						'required' => true,
					),
					'document_number'    => array( 'label' => __( 'Document number', 'gov-documents' ) ),
					'issued'             => array(
						'type'  => 'date',
						'label' => __( 'Date issued', 'gov-documents' ),
					),
					'accessible'         => array(
						'type'   => 'checkbox',
						'label'  => __( 'Accessibility checked (WCAG 2.1 AA)', 'gov-documents' ),
						'hidden' => true,
					),
					'alternative_format' => array(
						'type'      => 'url',
						'label'     => __( 'Accessible alternative (HTML)', 'gov-documents' ),
						'link_text' => __( 'Read the accessible version', 'gov-documents' ),
					),
				),
				'schema'   => static fn( WP_Post $p ) => array(
					'@type'         => 'DigitalDocument',
					'name'          => get_the_title( $p ),
					'url'           => get_permalink( $p ),
					'datePublished' => \Grepic\GovCore\Registry::get( $p->ID, 'issued' ) ?: get_post_time( 'Y-m-d', false, $p ),
				),
			)
		);
		$r->taxonomy(
			'gov_document_type',
			array( 'gov_document' ),
			array(
				'label' => __( 'Document types', 'gov-documents' ),
				'slug'  => 'document-type',
				'terms' => array( 'Ordinances', 'Resolutions', 'Budgets & finance', 'Reports', 'Forms', 'Public records', 'Plans & studies' ),
			)
		);
	}
);

/** Notice on every document whose file has not been checked for accessibility. */
add_filter(
	'the_content',
	static function ( $content ) {
		if ( is_singular( 'gov_document' ) && in_the_loop() && '1' !== \Grepic\GovCore\Registry::get( get_the_ID(), 'accessible' ) ) {
			$notice   = apply_filters(
				'gov_documents_access_notice',
				__( 'If you need this document in another format, contact us and we will provide it.', 'gov-documents' )
			);
			$content .= '<p class="gov-document-notice">' . esc_html( $notice ) . '</p>';
		}
		return $content;
	},
	30
);

add_filter( 'manage_gov_document_posts_columns', static fn( $c ) => $c + array( 'gov_accessible' => __( 'Accessible', 'gov-documents' ) ) );
add_action(
	'manage_gov_document_posts_custom_column',
	static function ( $col, $id ) {
		if ( 'gov_accessible' === $col ) {
			echo '1' === \Grepic\GovCore\Registry::get( $id, 'accessible' ) ? esc_html__( 'Checked', 'gov-documents' ) : '<strong>' . esc_html__( 'Not checked', 'gov-documents' ) . '</strong>';
		}
	},
	10,
	2
);
