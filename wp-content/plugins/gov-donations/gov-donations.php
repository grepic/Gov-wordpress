<?php
/**
 * Plugin Name:       Gov Donations
 * Description:       Fundraising campaigns and ways to give for nonprofits and foundations: goal, amount raised, a donate link and monthly giving (Classy, Givebutter, PayPal), progress shown to visitors, and sponsor recognition by level.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-donations
 * Gov Group:         Engagement
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

use Grepic\GovCore\Registry;

add_action(
	'gov_core_init',
	static function ( Registry $r ) {
		$r->content_type(
			'gov_campaign',
			array(
				'label'    => __( 'Ways to give', 'gov-donations' ),
				'singular' => __( 'Campaign', 'gov-donations' ),
				'slug'     => 'give',
				'icon'     => 'dashicons-heart',
				'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
				'fields'   => array(
					'goal'        => array(
						'type'  => 'number',
						'label' => __( 'Goal', 'gov-donations' ),
						'help'  => __( 'In dollars, without the $ sign.', 'gov-donations' ),
					),
					'raised'      => array(
						'type'  => 'number',
						'label' => __( 'Raised so far', 'gov-donations' ),
					),
					'donate_url'  => array(
						'type'  => 'url',
						'label' => __( 'Donate link', 'gov-donations' ),
						'help'  => __( 'Your Classy, Givebutter, PayPal or bank page. Payments are never taken on this site.', 'gov-donations' ),
					),
					'monthly_url' => array(
						'type'      => 'url',
						'label'     => __( 'Monthly giving link', 'gov-donations' ),
						'link_text' => __( 'Give monthly', 'gov-donations' ),
						'help'      => __( 'Recurring gifts on the same platform (Classy, Givebutter).', 'gov-donations' ),
					),
					'ends'        => array(
						'type'  => 'date',
						'label' => __( 'Campaign ends', 'gov-donations' ),
					),
					'tax_note'    => array(
						'type'  => 'text',
						'label' => __( 'Tax note', 'gov-donations' ),
						'help'  => __( 'E.g. We are a 501(c)(3); gifts are tax-deductible as allowed by law.', 'gov-donations' ),
					),
				),
			)
		);
		$r->content_type(
			'gov_sponsor',
			array(
				'label'    => __( 'Sponsors & partners', 'gov-donations' ),
				'singular' => __( 'Sponsor', 'gov-donations' ),
				'slug'     => 'sponsors',
				'icon'     => 'dashicons-awards',
				'supports' => array( 'title', 'editor', 'thumbnail' ),
				'fields'   => array(
					'level'   => array(
						'type'    => 'select',
						'label'   => __( 'Level', 'gov-donations' ),
						'options' => array(
							'presenting' => __( 'Presenting', 'gov-donations' ),
							'gold'       => __( 'Gold', 'gov-donations' ),
							'silver'     => __( 'Silver', 'gov-donations' ),
							'bronze'     => __( 'Bronze', 'gov-donations' ),
							'partner'    => __( 'Community partner', 'gov-donations' ),
						),
					),
					'website' => array(
						'type'  => 'url',
						'label' => __( 'Website', 'gov-donations' ),
					),
					'order'   => array(
						'type'  => 'number',
						'label' => __( 'Order', 'gov-donations' ),
					),
				),
			)
		);
	}
);

/** Progress for a campaign, 0–100. */
function gov_donations_progress( int $id ): int {
	$goal = (float) Registry::get( $id, 'goal' );
	return $goal > 0 ? (int) min( 100, round( (float) Registry::get( $id, 'raised' ) / $goal * 100 ) ) : 0;
}

add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! is_singular( 'gov_campaign' ) || ! in_the_loop() ) {
			return $content;
		}
		$id   = get_the_ID();
		$pct  = gov_donations_progress( $id );
		$url  = Registry::get( $id, 'donate_url' );
		$goal = (float) Registry::get( $id, 'goal' );
		$bar  = $goal > 0 ? '<p><label for="gov-progress-' . $id . '">' . esc_html( sprintf( /* translators: 1: raised, 2: goal */ __( '$%1$s raised of $%2$s', 'gov-donations' ), number_format_i18n( (float) Registry::get( $id, 'raised' ) ), number_format_i18n( $goal ) ) ) . '</label><br><progress id="gov-progress-' . $id . '" max="100" value="' . $pct . '">' . $pct . '%</progress></p>' : '';
		$mon  = Registry::get( $id, 'monthly_url' );
		$btn  = $url ? '<p><a class="wp-element-button" href="' . esc_url( $url ) . '" rel="noopener">' . esc_html__( 'Donate', 'gov-donations' ) . '</a>' . ( $mon ? ' <a class="wp-element-button is-style-outline" href="' . esc_url( $mon ) . '" rel="noopener">' . esc_html__( 'Give monthly', 'gov-donations' ) . '</a>' : '' ) . '</p>' : '';
		return $bar . $content . $btn;
	},
	5
);

/** [gov_sponsors]: sponsor logos (or names) by level, linked to their sites. */
add_shortcode(
	'gov_sponsors',
	static function () {
		$items = get_posts(
			array(
				'post_type'   => 'gov_sponsor',
				'numberposts' => 100,
				'orderby'     => 'menu_order title',
				'order'       => 'ASC',
			)
		);
		if ( ! $items ) {
			return '';
		}
		$rank = array_flip( array( 'presenting', 'gold', 'silver', 'bronze', 'partner', '' ) );
		usort(
			$items,
			static fn( $a, $b ) => array( $rank[ Registry::get( $a->ID, 'level' ) ] ?? 9, (int) Registry::get( $a->ID, 'order' ), $a->post_title ) <=> array( $rank[ Registry::get( $b->ID, 'level' ) ] ?? 9, (int) Registry::get( $b->ID, 'order' ), $b->post_title )
		);
		$out = '<ul class="gov-sponsors">';
		foreach ( $items as $p ) {
			$name = has_post_thumbnail( $p ) ? get_the_post_thumbnail( $p, 'medium', array( 'alt' => get_the_title( $p ) ) ) : esc_html( get_the_title( $p ) );
			$url  = Registry::get( $p->ID, 'website' );
			$out .= '<li class="gov-sponsor-' . esc_attr( Registry::get( $p->ID, 'level' ) ) . '">' . ( $url ? '<a href="' . esc_url( $url ) . '" rel="noopener">' . $name . '</a>' : $name ) . '</li>';
		}
		return $out . '</ul>';
	}
);
