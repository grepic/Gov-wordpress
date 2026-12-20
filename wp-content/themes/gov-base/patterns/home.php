<?php
/**
 * Title: Home page: hero, tasks, news, events and figures
 * Slug: gov-base/home
 * Inserter: no
 *
 * @package Grepic\GovBase
 */

?>
<!-- wp:group {"tagName":"section","className":"k-hero","layout":{"type":"default"}} -->
<section class="wp-block-group k-hero"><!-- wp:html -->
<div class="k-hero-art" aria-hidden="true"></div>
<!-- /wp:html -->
<!-- wp:group {"className":"k-wrap k-hero-inner","layout":{"type":"default"}} -->
<div class="wp-block-group k-wrap k-hero-inner"><!-- wp:group {"className":"k-hero-text","layout":{"type":"default"}} -->
<div class="wp-block-group k-hero-text"><!-- wp:paragraph {"className":"k-eyebrow"} -->
<p class="k-eyebrow"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading"><?php esc_html_e( 'How can we help you today?', 'gov-base' ); ?></h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"k-lead"} -->
<p class="k-lead"><?php echo esc_html( get_bloginfo( 'description' ) ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:search {"label":"<?php esc_attr_e( 'Search this site', 'gov-base' ); ?>","showLabel":false,"placeholder":"<?php esc_attr_e( 'Search services, news and events', 'gov-base' ); ?>","buttonText":"<?php esc_attr_e( 'Search', 'gov-base' ); ?>","className":"k-search-block"} /-->
<!-- wp:html -->
<?php
$gov_pop = function_exists( 'gov_departments_quick_links' ) ? gov_departments_quick_links( 4 ) : array(); if ( $gov_pop ) :
	?>
	<ul class="k-chips"><li><?php esc_html_e( 'Popular:', 'gov-base' ); ?></li>
	<?php
	foreach ( $gov_pop as $gov_l ) :
		?>
	<li><a href="<?php echo esc_url( $gov_l['url'] ); ?>"><?php echo esc_html( $gov_l['label'] ); ?></a></li><?php endforeach; ?></ul><?php endif; ?>
<!-- /wp:html --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
<!-- wp:group {"tagName":"section","className":"k-tasks","layout":{"type":"default"}} -->
<section class="wp-block-group k-tasks"><!-- wp:group {"className":"k-wrap","layout":{"type":"default"}} -->
<div class="wp-block-group k-wrap"><!-- wp:group {"className":"k-tasks-panel","layout":{"type":"default"}} -->
<div class="wp-block-group k-tasks-panel"><!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading"><?php esc_html_e( 'I want to…', 'gov-base' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:html --><?php echo do_shortcode( '[gov_quick_links]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the shortcode escapes its output. ?><!-- /wp:html --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
<!-- wp:group {"tagName":"section","className":"k-section","layout":{"type":"default"}} -->
<section class="wp-block-group k-section"><!-- wp:group {"className":"k-wrap","layout":{"type":"default"}} -->
<div class="wp-block-group k-wrap"><!-- wp:html -->
<div class="k-head"><div><h2><?php esc_html_e( 'Latest news', 'gov-base' ); ?></h2></div><a class="k-more" href="<?php echo esc_url( get_post_type_archive_link( 'gov_news' ) ?: home_url( '/' ) ); ?>"><?php esc_html_e( 'All news', 'gov-base' ); ?></a></div>
<!-- /wp:html -->
<!-- wp:html --><?php echo do_shortcode( '[gov_cards type="gov_news" limit="4" variant="feature"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the shortcode escapes its output. ?><!-- /wp:html --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
<!-- wp:group {"tagName":"section","className":"k-section k-section-alt","layout":{"type":"default"}} -->
<section class="wp-block-group k-section k-section-alt"><!-- wp:group {"className":"k-wrap","layout":{"type":"default"}} -->
<div class="wp-block-group k-wrap"><!-- wp:html -->
<div class="k-head"><div><h2><?php esc_html_e( 'Upcoming events', 'gov-base' ); ?></h2></div><a class="k-more" href="<?php echo esc_url( get_post_type_archive_link( 'gov_event' ) ?: home_url( '/' ) ); ?>"><?php esc_html_e( 'All events', 'gov-base' ); ?></a></div>
<!-- /wp:html -->
<!-- wp:html --><?php echo do_shortcode( '[gov_cards type="gov_event" limit="3" upcoming="1"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the shortcode escapes its output. ?><!-- /wp:html --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
<!-- wp:group {"tagName":"section","className":"k-stats","layout":{"type":"default"}} -->
<section class="wp-block-group k-stats"><!-- wp:group {"className":"k-wrap","layout":{"type":"default"}} -->
<div class="wp-block-group k-wrap"><!-- wp:html --><?php echo do_shortcode( '[gov_stats]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the shortcode escapes its output. ?><!-- /wp:html --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
<!-- wp:group {"tagName":"section","className":"k-section","layout":{"type":"default"}} -->
<section class="wp-block-group k-section"><!-- wp:group {"className":"k-wrap","layout":{"type":"default"}} -->
<div class="wp-block-group k-wrap"><!-- wp:html -->
<div class="k-head"><div><h2><?php esc_html_e( 'Departments', 'gov-base' ); ?></h2><p><?php esc_html_e( 'Find the office you need, with contacts and opening hours.', 'gov-base' ); ?></p></div><a class="k-more" href="<?php echo esc_url( get_post_type_archive_link( 'gov_department' ) ?: home_url( '/' ) ); ?>"><?php esc_html_e( 'All departments', 'gov-base' ); ?></a></div>
<!-- /wp:html -->
<!-- wp:html --><?php echo do_shortcode( '[gov_cards type="gov_department" limit="3"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the shortcode escapes its output. ?><!-- /wp:html --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
