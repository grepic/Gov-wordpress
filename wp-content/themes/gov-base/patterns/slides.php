<?php
/**
 * Title: Home page slides
 * Slug: gov-base/slides
 * Inserter: no
 *
 * @package Grepic\GovBase
 */

if ( shortcode_exists( 'gov_slides' ) ) {
	echo '<!-- wp:html -->' . do_shortcode( '[gov_slides]' ) . '<!-- /wp:html -->'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the shortcode.
}
