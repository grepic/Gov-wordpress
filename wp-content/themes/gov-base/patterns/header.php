<?php
/**
 * Title: Header: utility bar, brand, menu, search and the main task
 * Slug: gov-base/header
 * Inserter: no
 *
 * @package Grepic\GovBase
 */

$gov_name  = get_bloginfo( 'name' );
$gov_kind  = '';
$gov_place = $gov_name;
if ( preg_match( '/^((?:City|Town|Village|County|Borough) of)\s+(.+)$/i', $gov_name, $gov_m ) ) {
	$gov_kind  = $gov_m[1];
	$gov_place = $gov_m[2];
}
$gov_links = function_exists( 'gov_departments_quick_links' ) ? gov_departments_quick_links( 1 ) : array();
?>
<!-- wp:group {"className":"k-util","layout":{"type":"default"}} -->
<div class="wp-block-group k-util"><!-- wp:group {"className":"k-wrap","layout":{"type":"default"}} -->
<div class="wp-block-group k-wrap"><!-- wp:paragraph -->
<p><?php echo esc_html( sprintf( /* translators: %s: site name. */ __( 'Official website of %s', 'gov-base' ), $gov_name ) ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:pattern {"slug":"gov-base/languages"} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
<!-- wp:group {"tagName":"header","className":"k-header","layout":{"type":"default"}} -->
<header class="wp-block-group k-header"><!-- wp:group {"className":"k-wrap","layout":{"type":"default"}} -->
<div class="wp-block-group k-wrap"><!-- wp:html -->
<a class="k-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><span class="k-emblem" aria-hidden="true"><?php echo esc_html( mb_substr( (string) preg_replace( '/^the\s+/i', '', $gov_place ), 0, 1 ) ); ?></span><span>
<?php
if ( $gov_kind ) :
	?>
	<small><?php echo esc_html( $gov_kind ); ?></small><?php endif; ?><strong><?php echo esc_html( $gov_place ); ?></strong></span></a>
<!-- /wp:html -->
<!-- wp:navigation {"ariaLabel":"Main","overlayMenu":"mobile","className":"k-nav"} /-->
<!-- wp:search {"label":"<?php esc_attr_e( 'Search this site', 'gov-base' ); ?>","showLabel":false,"buttonText":"<?php esc_attr_e( 'Search', 'gov-base' ); ?>","buttonPosition":"button-only","buttonUseIcon":true,"className":"k-search-mini"} /-->
<!-- wp:html -->
<?php
if ( $gov_links ) :
	?>
	<a class="k-btn" href="<?php echo esc_url( $gov_links[0]['url'] ); ?>"><?php echo esc_html( $gov_links[0]['label'] ); ?></a><?php endif; ?>
<!-- /wp:html --></div>
<!-- /wp:group --></header>
<!-- /wp:group -->
