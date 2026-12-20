<?php
/**
 * Plugin Name:       Gov Accessibility
 * Description:       WCAG 2.1 AA / ADA Title II baseline: checks content on save (alt text, headings, link text, tables, iframes, new-window links, PDFs), visible focus, skip link, reduced motion and an accessibility statement page.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-accessibility
 * Gov Group:         Platform
 * Gov Required:      yes
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/Checker.php';

use Grepic\Gov\Accessibility\Checker;

/** Run the content checker on save and store issues for the editor and the list screen. */
add_action(
	'save_post',
	static function ( int $post_id, WP_Post $post ) {
		if ( wp_is_post_revision( $post_id ) || ! is_post_type_viewable( $post->post_type ) ) {
			return;
		}
		$issues = Checker::check( (string) $post->post_content );
		if ( $issues ) {
			update_post_meta( $post_id, '_gov_a11y_issues', $issues );
		} else {
			delete_post_meta( $post_id, '_gov_a11y_issues' );
		}
	},
	20,
	2
);

add_action(
	'add_meta_boxes',
	static function ( $post_type ) {
		if ( is_post_type_viewable( $post_type ) ) {
			add_meta_box( 'gov-a11y', __( 'Accessibility check', 'gov-accessibility' ), 'gov_a11y_metabox', $post_type, 'side', 'high' );
		}
	}
);

function gov_a11y_metabox( WP_Post $post ): void {
	$issues = get_post_meta( $post->ID, '_gov_a11y_issues', true );
	if ( ! $issues ) {
		echo '<p>' . esc_html__( 'No problems found in the content at the last save.', 'gov-accessibility' ) . '</p>';
		return;
	}
	echo '<p>' . esc_html__( 'Fix these before publishing (WCAG 2.1 AA):', 'gov-accessibility' ) . '</p><ul style="list-style:disc;padding-left:1.2em">';
	foreach ( $issues as $issue ) {
		echo '<li>' . esc_html( Checker::message( $issue['code'] ) ) . ( $issue['context'] ? ' <code>' . esc_html( $issue['context'] ) . '</code>' : '' ) . '</li>';
	}
	echo '</ul>';
}

foreach ( array( 'post', 'page' ) as $gov_a11y_type ) {
	add_filter( "manage_{$gov_a11y_type}_posts_columns", 'gov_a11y_column' );
	add_action( "manage_{$gov_a11y_type}_posts_custom_column", 'gov_a11y_column_value', 10, 2 );
}
add_action(
	'init',
	static function () {
		foreach ( \Grepic\GovCore\Registry::instance()->types() as $name => $t ) {
			add_filter( "manage_{$name}_posts_columns", 'gov_a11y_column' );
			add_action( "manage_{$name}_posts_custom_column", 'gov_a11y_column_value', 10, 2 );
		}
	},
	30
);

function gov_a11y_column( array $cols ): array {
	$cols['gov_a11y'] = __( 'Accessibility', 'gov-accessibility' );
	return $cols;
}

function gov_a11y_column_value( string $col, int $id ): void {
	if ( 'gov_a11y' !== $col ) {
		return;
	}
	$issues = get_post_meta( $id, '_gov_a11y_issues', true );
	/* translators: %d: number of issues. */
	echo $issues ? '<strong>' . esc_html( sprintf( _n( '%d issue', '%d issues', count( $issues ), 'gov-accessibility' ), count( $issues ) ) ) . '</strong>' : esc_html__( 'OK', 'gov-accessibility' );
}

/** Skip link for classic themes (block themes get one from core). */
add_action(
	'wp_body_open',
	static function () {
		if ( ! wp_is_block_theme() ) {
			echo '<a class="skip-link screen-reader-text" href="#main">' . esc_html__( 'Skip to main content', 'gov-accessibility' ) . '</a>';
		}
	},
	1
);

/** Visible focus outline and reduced motion, even if the theme forgets. */
add_action(
	'wp_head',
	static function () {
		echo '<style id="gov-a11y-base">:focus-visible{outline:3px solid #1d4ed8;outline-offset:2px}.screen-reader-text:not(:focus){clip:rect(1px,1px,1px,1px);clip-path:inset(50%);height:1px;width:1px;margin:-1px;overflow:hidden;position:absolute;word-wrap:normal!important}@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;scroll-behavior:auto!important;transition-duration:.01ms!important}}</style>';
	},
	1
);

/** Creates a draft accessibility statement on activation. */
register_activation_hook(
	__FILE__,
	static function () {
		if ( get_page_by_path( 'accessibility' ) ) {
			return;
		}
		$admin = get_option( 'admin_email' );
		wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => 'Accessibility',
				'post_name'    => 'accessibility',
				'post_content' => "<!-- wp:paragraph --><p>We want everyone to be able to use this website. We aim to meet the Web Content Accessibility Guidelines (WCAG) 2.1 at level AA, as required for state and local governments under Title II of the Americans with Disabilities Act.</p><!-- /wp:paragraph -->\n<!-- wp:heading --><h2>Report a problem or ask for another format</h2><!-- /wp:heading -->\n<!-- wp:paragraph --><p>If something on this site is hard to use, or you need a document in another format, email <a href=\"mailto:$admin\">$admin</a>. We aim to reply within two business days.</p><!-- /wp:paragraph -->\n<!-- wp:heading --><h2>How we test</h2><!-- /wp:heading -->\n<!-- wp:paragraph --><p>We check new content automatically when it is saved, test page templates with a keyboard and screen readers, and review the site at least once a year. Last reviewed: [date].</p><!-- /wp:paragraph -->",
			)
		);
	}
);
