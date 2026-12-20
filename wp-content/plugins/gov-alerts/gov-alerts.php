<?php
/**
 * Plugin Name:       Gov Alerts
 * Description:       Site-wide alert banner (information, warning, emergency) with automatic expiry; emergencies are announced to screen readers and cannot be dismissed.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-alerts
 * Gov Group:         Engagement
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'gov_core_init',
	static function ( \Grepic\GovCore\Registry $r ) {
		$r->content_type(
			'gov_alert',
			array(
				'label'          => __( 'Alerts', 'gov-alerts' ),
				'singular'       => __( 'Alert', 'gov-alerts' ),
				'public'         => false,
				'archive'        => false,
				'icon'           => 'dashicons-warning',
				'menu_position'  => 4,
				'supports'       => array( 'title', 'editor', 'revisions' ),
				'display_fields' => false,
				'fields'         => array(
					'severity' => array(
						'type'     => 'select',
						'label'    => __( 'Severity', 'gov-alerts' ),
						'required' => true,
						'options'  => array(
							'info'      => __( 'Information', 'gov-alerts' ),
							'warning'   => __( 'Warning', 'gov-alerts' ),
							'emergency' => __( 'Emergency', 'gov-alerts' ),
						),
					),
					'expires'  => array(
						'type'  => 'datetime',
						'label' => __( 'Show until', 'gov-alerts' ),
						'help'  => __( 'The banner disappears automatically after this time.', 'gov-alerts' ),
					),
					'link'     => array(
						'type'  => 'url',
						'label' => __( 'More information link', 'gov-alerts' ),
					),
				),
			)
		);
	}
);

/** Currently active alerts, most severe first. */
function gov_alerts_active(): array {
	$now    = current_time( 'Y-m-d\TH:i' );
	$alerts = array_filter(
		get_posts(
			array(
				'post_type'   => 'gov_alert',
				'numberposts' => 10,
				'post_status' => 'publish',
			)
		),
		static function ( WP_Post $p ) use ( $now ) {
			$exp = \Grepic\GovCore\Registry::get( $p->ID, 'expires' );
			return '' === $exp || $exp > $now;
		}
	);
	$rank   = array(
		'emergency' => 0,
		'warning'   => 1,
		'info'      => 2,
	);
	usort( $alerts, static fn( $a, $b ) => ( $rank[ \Grepic\GovCore\Registry::get( $a->ID, 'severity' ) ] ?? 3 ) <=> ( $rank[ \Grepic\GovCore\Registry::get( $b->ID, 'severity' ) ] ?? 3 ) );
	return $alerts;
}

function gov_alerts_render(): string {
	$alerts = gov_alerts_active();
	if ( ! $alerts ) {
		return '';
	}
	$out = '<section class="gov-alerts" aria-label="' . esc_attr__( 'Alerts', 'gov-alerts' ) . '">';
	foreach ( $alerts as $p ) {
		$sev  = \Grepic\GovCore\Registry::get( $p->ID, 'severity' ) ?: 'info';
		$link = \Grepic\GovCore\Registry::get( $p->ID, 'link' );
		$key  = $p->ID . '-' . get_post_modified_time( 'U', true, $p );
		// Emergencies are announced immediately by screen readers and cannot be dismissed.
		$role = 'emergency' === $sev ? ' role="alert"' : '';
		$out .= sprintf(
			'<div class="gov-alert gov-alert--%1$s" data-gov-alert="%2$s"%3$s><div class="gov-alert__body"><strong>%4$s</strong> %5$s%6$s</div>%7$s</div>',
			esc_attr( $sev ),
			esc_attr( $key ),
			$role,
			esc_html( get_the_title( $p ) ),
			wp_kses_post( wp_strip_all_tags( $p->post_content ) ),
			$link ? ' <a href="' . esc_url( $link ) . '">' . esc_html__( 'More information', 'gov-alerts' ) . '</a>' : '',
			'emergency' === $sev ? '' : '<button type="button" class="gov-alert__close" aria-label="' . esc_attr( sprintf( /* translators: %s: alert title. */ __( 'Dismiss alert: %s', 'gov-alerts' ), get_the_title( $p ) ) ) . '">×</button>'
		);
	}
	return $out . '</section>';
}

add_action(
	'wp_body_open',
	static function () {
		echo gov_alerts_render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in renderer.
	},
	5
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_register_style( 'gov-alerts', false, array(), '0.1.0' );
		wp_enqueue_style( 'gov-alerts' );
		wp_add_inline_style( 'gov-alerts', '.gov-alert{display:flex;gap:1rem;justify-content:space-between;align-items:flex-start;padding:.75rem 1rem;border-left:6px solid;font-size:1rem}.gov-alert--info{background:#eff6ff;border-color:#1d4ed8;color:#0b1f4d}.gov-alert--warning{background:#fffbeb;border-color:#b45309;color:#3b2203}.gov-alert--emergency{background:#991b1b;border-color:#450a0a;color:#fff}.gov-alert--emergency a{color:#fff}.gov-alert__close{background:none;border:0;font-size:1.5rem;line-height:1;cursor:pointer;color:inherit;min-width:44px;min-height:44px}' );
		wp_register_script( 'gov-alerts', '', array(), '0.1.0', true );
		wp_enqueue_script( 'gov-alerts' );
		wp_add_inline_script( 'gov-alerts', 'document.querySelectorAll("[data-gov-alert]").forEach(function(el){var k="gov-alert-"+el.dataset.govAlert;try{if(localStorage.getItem(k)){el.hidden=true}}catch(e){}var b=el.querySelector(".gov-alert__close");if(b){b.addEventListener("click",function(){el.hidden=true;try{localStorage.setItem(k,"1")}catch(e){}})}});' );
	}
);
