<?php
/**
 * Plugin Name:       Gov FAQ
 * Description:       Frequently asked questions with topics and FAQPage structured data.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-faq
 * Gov Group:         Content
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'gov_core_init',
	static function ( \Grepic\GovCore\Registry $r ) {
		$r->content_type(
			'gov_faq',
			array(
				'label'    => __( 'FAQ', 'gov-faq' ),
				'singular' => __( 'Question', 'gov-faq' ),
				'slug'     => 'faq',
				'icon'     => 'dashicons-editor-help',
				'supports' => array( 'title', 'editor', 'revisions', 'page-attributes' ),
			)
		);
		$r->taxonomy(
			'gov_faq_topic',
			array( 'gov_faq' ),
			array(
				'label' => __( 'FAQ topics', 'gov-faq' ),
				'slug'  => 'faq-topic',
			)
		);
	}
);

/** FAQPage structured data on the FAQ archive. */
add_filter(
	'gov_jsonld',
	static function ( array $graph ) {
		if ( ! ( is_post_type_archive( 'gov_faq' ) || is_tax( 'gov_faq_topic' ) ) ) {
			return $graph;
		}
		global $wp_query;
		$items = array();
		foreach ( $wp_query->posts as $p ) {
			$items[] = array(
				'@type'          => 'Question',
				'name'           => get_the_title( $p ),
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => wp_strip_all_tags( apply_filters( 'the_content', $p->post_content ) ),
				),
			);
		}
		if ( $items ) {
			$graph[] = array(
				'@type'      => 'FAQPage',
				'mainEntity' => $items,
			);
		}
		return $graph;
	}
);
