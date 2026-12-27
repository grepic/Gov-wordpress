<?php
/**
 * Plugin Name:       Gov Search
 * Description:       Site search across all content types with synonyms, recommended results ("best bets"), a JSON search API for chatbots and an llms.txt map for AI assistants.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-search
 * Gov Group:         Engagement
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/Synonyms.php';

use Grepic\Gov\Search\Synonyms;

/** Search covers pages and every public gov content type. */
add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( is_admin() || ! $q->is_main_query() || ! $q->is_search() ) {
			return;
		}
		$types = array_merge( array( 'page', 'post' ), array_keys( \Grepic\GovCore\Registry::instance()->types() ) );
		$types = array_values( array_filter( $types, 'is_post_type_viewable' ) );
		$q->set( 'post_type', apply_filters( 'gov_search_post_types', $types ) );
		$map = Synonyms::parse( (string) get_option( 'gov_search_synonyms', '' ) );
		$s   = (string) $q->get( 's' );
		$new = Synonyms::rewrite( $s, $map );
		if ( $new !== $s ) {
			$q->set( 's', $new );
			$q->set( 'gov_original_search', $s );
		}
	}
);

/** "Best bets": promoted results shown above the normal results. */
function gov_search_best_bets( string $query ): array {
	$map = Synonyms::parse_best_bets( (string) get_option( 'gov_search_best_bets', '' ) );
	$ids = $map[ Synonyms::normalize( $query ) ] ?? array();
	return array_values( array_filter( array_map( 'get_post', $ids ), static fn( $p ) => $p && 'publish' === $p->post_status && apply_filters( 'gov_core_can_read', true, $p->ID ) ) );
}

add_action(
	'loop_start',
	static function ( WP_Query $q ) {
		if ( ! $q->is_main_query() || ! $q->is_search() || $q->get( 'paged' ) > 1 ) {
			return;
		}
		$bets = gov_search_best_bets( (string) ( $q->get( 'gov_original_search' ) ?: $q->get( 's' ) ) );
		if ( ! $bets ) {
			return;
		}
		echo '<section class="gov-best-bets" aria-labelledby="gov-best-bets-title"><h2 id="gov-best-bets-title">' . esc_html__( 'Recommended', 'gov-search' ) . '</h2><ul>';
		foreach ( $bets as $p ) {
			printf( '<li><a href="%s">%s</a></li>', esc_url( get_permalink( $p ) ), esc_html( get_the_title( $p ) ) );
		}
		echo '</ul></section>';
	}
);

/**
 * JSON search API for chatbots, AI assistants and other systems:
 * GET /wp-json/gov/v1/search?q=trash+pickup&per_page=10
 */
add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'gov/v1',
			'/search',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'q'        => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'per_page' => array(
						'default'           => 10,
						'sanitize_callback' => 'absint',
					),
				),
				'callback'            => static function ( WP_REST_Request $req ) {
					$q     = (string) $req['q'];
					$types = array_values( array_filter( array_merge( array( 'page', 'post' ), array_keys( \Grepic\GovCore\Registry::instance()->types() ) ), 'is_post_type_viewable' ) );
					$query = new WP_Query(
						array(
							's'              => Synonyms::rewrite( $q, Synonyms::parse( (string) get_option( 'gov_search_synonyms', '' ) ) ),
							'post_type'      => $types,
							'posts_per_page' => min( 50, max( 1, (int) $req['per_page'] ) ),
							'post_status'    => 'publish',
						)
					);
					$out   = array();
					gov_search_log( $q, (int) $query->found_posts );
					foreach ( array_merge( gov_search_best_bets( $q ), $query->posts ) as $p ) {
						$out[ $p->ID ] = array(
							'id'       => $p->ID,
							'title'    => get_the_title( $p ),
							'url'      => get_permalink( $p ),
							'type'     => $p->post_type,
							'excerpt'  => wp_strip_all_tags( get_the_excerpt( $p ) ),
							'modified' => get_post_modified_time( DATE_ATOM, true, $p ),
						);
					}
					return rest_ensure_response(
						array(
							'query'   => $q,
							'results' => array_values( $out ),
						)
					);
				},
			)
		);
	}
);

/** /llms.txt – a plain-text map of the site for AI assistants (AI discoverability). */
add_action(
	'init',
	static function () {
		add_rewrite_rule( '^llms\.txt$', 'index.php?gov_llms=1', 'top' );
	}
);
add_filter( 'query_vars', static fn( $v ) => array_merge( $v, array( 'gov_llms' ) ) );
add_action(
	'template_redirect',
	static function () {
		if ( ! get_query_var( 'gov_llms' ) ) {
			return;
		}
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		$sections = array();
		$items    = array();
		foreach ( \Grepic\GovCore\Registry::instance()->types() as $name => $t ) {
			$link = get_post_type_archive_link( $name );
			if ( ! $link || ! is_post_type_viewable( $name ) ) {
				continue;
			}
			$sections[] = array(
				'label' => (string) ( $t['label'] ?? $name ),
				'url'   => $link,
			);
			// The things people ask a chatbot about most: services, departments, FAQs and current news.
			if ( in_array( $name, array( 'gov_service', 'gov_department', 'gov_faq', 'gov_news', 'gov_facility', 'gov_closure', 'gov_capital_project' ), true ) ) {
				foreach ( get_posts(
					array(
						'post_type'   => $name,
						'numberposts' => 'gov_news' === $name ? 10 : 40,
					)
				) as $p ) {
					$items[] = array(
						'title'   => get_the_title( $p ),
						'url'     => get_permalink( $p ),
						'summary' => get_the_excerpt( $p ),
						'section' => (string) ( $t['label'] ?? $name ),
					);
				}
			}
		}
		foreach ( get_pages(
			array(
				'parent'      => 0,
				'sort_column' => 'menu_order',
				'number'      => 30,
			)
		) as $page ) {
			$items[] = array(
				'title'   => get_the_title( $page ),
				'url'     => get_permalink( $page ),
				'summary' => get_the_excerpt( $page ),
				'section' => __( 'Key pages', 'gov-search' ),
			);
		}
		$text = \Grepic\GovCore\Llms::build(
			array(
				'name'        => get_bloginfo( 'name' ),
				'description' => get_bloginfo( 'description' ),
				'url'         => home_url( '/' ),
			),
			$sections,
			$items
		);
		echo $text . "\nSearch API (JSON): " . esc_url_raw( rest_url( 'gov/v1/search' ) ) . "?q=\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text/plain built from stripped text.
		exit;
	}
);

/** Settings under Gov Site → Search. */
add_action(
	'admin_init',
	static function () {
		register_setting( 'gov_search', 'gov_search_synonyms', array( 'sanitize_callback' => 'sanitize_textarea_field' ) );
		register_setting( 'gov_search', 'gov_search_best_bets', array( 'sanitize_callback' => 'sanitize_textarea_field' ) );
	}
);
add_action(
	'admin_menu',
	static function () {
		add_submenu_page(
			'gov-site',
			__( 'Search', 'gov-search' ),
			__( 'Search', 'gov-search' ),
			'manage_options',
			'gov-search',
			static function () {
				echo '<div class="wrap"><h1>' . esc_html__( 'Search tuning', 'gov-search' ) . '</h1><form method="post" action="options.php">';
				settings_fields( 'gov_search' );
				printf( '<h2><label for="gov-syn">%s</label></h2><p id="gov-syn-help">%s</p><textarea id="gov-syn" aria-describedby="gov-syn-help" name="gov_search_synonyms" rows="8" class="large-text code">%s</textarea>', esc_html__( 'Synonyms', 'gov-search' ), esc_html__( 'One per line: what people type = what the site calls it. Example: trash pickup, garbage = solid waste collection', 'gov-search' ), esc_textarea( (string) get_option( 'gov_search_synonyms', '' ) ) );
				printf( '<h2><label for="gov-bets">%s</label></h2><p id="gov-bets-help">%s</p><textarea id="gov-bets" aria-describedby="gov-bets-help" name="gov_search_best_bets" rows="8" class="large-text code">%s</textarea>', esc_html__( 'Recommended results', 'gov-search' ), esc_html__( 'One per line: search words = post IDs. Example: pay water bill = 42, 108', 'gov-search' ), esc_textarea( (string) get_option( 'gov_search_best_bets', '' ) ) );
				submit_button();
				echo '</form></div>';
			}
		);
	}
);

/**
 * Search log: what people search for and what finds nothing, so editors can add
 * pages, synonyms or best bets. Only the words are kept, never who searched.
 */
function gov_search_log( string $query, int $results ): void {
	$q = \Grepic\Gov\Search\Synonyms::normalize( $query );
	if ( '' === $q || mb_strlen( $q ) > 80 ) {
		return;
	}
	$log = (array) get_option( 'gov_search_log', array() );
	$row = $log[ $q ] ?? array(
		'n'    => 0,
		'zero' => 0,
	);
	++$row['n'];
	$row['zero'] += $results ? 0 : 1;
	$log[ $q ]    = $row;
	if ( count( $log ) > 500 ) {
		uasort( $log, static fn( $a, $b ) => $b['n'] <=> $a['n'] );
		$log = array_slice( $log, 0, 400, true );
	}
	update_option( 'gov_search_log', $log, false );
}

add_filter(
	'the_posts',
	static function ( $posts, WP_Query $q ) {
		if ( ! is_admin() && $q->is_main_query() && $q->is_search() && 1 === (int) ( $q->get( 'paged' ) ?: 1 ) ) {
			gov_search_log( (string) ( $q->get( 'gov_original_search' ) ?: $q->get( 's' ) ), (int) $q->found_posts );
		}
		return $posts;
	},
	10,
	2
);

add_action(
	'admin_menu',
	static function () {
		add_submenu_page(
			'gov-site',
			__( 'Search report', 'gov-search' ),
			__( 'Search report', 'gov-search' ),
			'edit_others_posts',
			'gov-search-report',
			static function () {
				$log = (array) get_option( 'gov_search_log', array() );
				uasort( $log, static fn( $a, $b ) => $b['n'] <=> $a['n'] );
				echo '<div class="wrap"><h1>' . esc_html__( 'Search report', 'gov-search' ) . '</h1><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Search', 'gov-search' ) . '</th><th>' . esc_html__( 'Times', 'gov-search' ) . '</th><th>' . esc_html__( 'Found nothing', 'gov-search' ) . '</th></tr></thead><tbody>';
				foreach ( array_slice( $log, 0, 100, true ) as $q => $r ) {
					echo '<tr><td>' . esc_html( (string) $q ) . '</td><td>' . (int) $r['n'] . '</td><td>' . (int) $r['zero'] . '</td></tr>';
				}
				echo '</tbody></table></div>';
			}
		);
	}
);
