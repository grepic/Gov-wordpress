<?php
/**
 * Title: Footer: brand, links, newsletter and legal links
 * Slug: gov-base/footer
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
?>
<!-- wp:group {"tagName":"footer","className":"k-footer","layout":{"type":"default"}} -->
<footer class="wp-block-group k-footer"><!-- wp:html -->
<div class="k-wrap k-footer-grid"><div><a class="k-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><span class="k-emblem" aria-hidden="true"><?php echo esc_html( mb_substr( (string) preg_replace( '/^the\s+/i', '', $gov_place ), 0, 1 ) ); ?></span><span>
<?php
if ( $gov_kind ) :
	?>
	<small><?php echo esc_html( $gov_kind ); ?></small><?php endif; ?><strong><?php echo esc_html( $gov_place ); ?></strong></span></a><address><?php esc_html_e( 'City Hall, 100 Main Street', 'gov-base' ); ?></address></div>
<nav aria-labelledby="f-explore"><h2 id="f-explore"><?php esc_html_e( 'Explore', 'gov-base' ); ?></h2><ul>
<li><a href="<?php echo esc_url( get_post_type_archive_link( 'gov_news' ) ?: home_url( '/' ) ); ?>"><?php esc_html_e( 'News', 'gov-base' ); ?></a></li>
<li><a href="<?php echo esc_url( get_post_type_archive_link( 'gov_event' ) ?: home_url( '/' ) ); ?>"><?php esc_html_e( 'Events', 'gov-base' ); ?></a></li>
<li><a href="<?php echo esc_url( get_post_type_archive_link( 'gov_department' ) ?: home_url( '/' ) ); ?>"><?php esc_html_e( 'Departments', 'gov-base' ); ?></a></li>
</ul></nav>
<nav aria-labelledby="f-site"><h2 id="f-site"><?php esc_html_e( 'This site', 'gov-base' ); ?></h2><ul>
<li><a href="<?php echo esc_url( home_url( '/accessibility/' ) ); ?>"><?php esc_html_e( 'Accessibility', 'gov-base' ); ?></a></li>
<li><a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>"><?php esc_html_e( 'Privacy', 'gov-base' ); ?></a></li>
<li><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Contact', 'gov-base' ); ?></a></li>
</ul></nav></div>
<!-- /wp:html -->
<!-- wp:group {"className":"k-wrap k-footer-extras","layout":{"type":"default"}} -->
<div class="wp-block-group k-wrap k-footer-extras"><!-- wp:pattern {"slug":"gov-base/footer-extras"} /--></div>
<!-- /wp:group -->
<!-- wp:html -->
<div class="k-footer-bottom"><div class="k-wrap"><p>&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . $gov_name ); ?></p></div></div>
<!-- /wp:html --></footer>
<!-- /wp:group -->
