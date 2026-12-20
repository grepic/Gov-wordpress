<?php
/**
 * Title: Home page tasks: big search, "I want to…" icon tiles and figures
 * Slug: gov-base/home-tasks
 * Inserter: no
 *
 * @package Grepic\GovBase
 */

echo '<!-- wp:search {"label":"What can we help you find?","buttonText":"Search","className":"gov-home-search"} /-->';
foreach ( array( 'gov_quick_links', 'gov_stats' ) as $gov_base_code ) {
	if ( shortcode_exists( $gov_base_code ) ) {
		echo '<!-- wp:html -->' . do_shortcode( '[' . $gov_base_code . ']' ) . '<!-- /wp:html -->'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the shortcode.
	}
}
