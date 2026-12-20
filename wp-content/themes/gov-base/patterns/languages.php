<?php
/**
 * Title: Language switcher
 * Slug: gov-base/languages
 * Inserter: no
 *
 * @package Grepic\GovBase
 */

if ( function_exists( 'gov_multilingual_switcher' ) ) {
	echo '<!-- wp:html -->' . gov_multilingual_switcher() . '<!-- /wp:html -->'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the function.
}
