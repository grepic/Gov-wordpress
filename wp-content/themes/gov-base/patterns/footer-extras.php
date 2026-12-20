<?php
/**
 * Title: Footer extras
 * Slug: gov-base/footer-extras
 * Inserter: no
 *
 * Social profiles, translate button and email sign-up, each only when its plugin is on.
 *
 * @package Grepic\GovBase
 */

$parts = array();
foreach ( array( 'gov_social', 'gov_translate', 'gov_newsletter' ) as $code ) {
	if ( shortcode_exists( $code ) ) {
		$parts[] = do_shortcode( '[' . $code . ']' );
	}
}
if ( array_filter( $parts ) ) {
	echo '<!-- wp:html --><div class="gov-footer-extras">' . implode( '', $parts ) . '</div><!-- /wp:html -->'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by each shortcode.
}
