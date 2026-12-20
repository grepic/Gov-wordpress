<?php
/**
 * Plugin Name:       Gov Slides
 * Description:       Home page banners: image, short text and a link, shown as an accessible slideshow that never moves on its own unless the editor turns it on, with pause and previous/next buttons.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-slides
 * Gov Group:         Content
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

use Grepic\GovCore\Registry;

add_action(
	'gov_core_init',
	static function ( Registry $r ) {
		$r->content_type(
			'gov_slide',
			array(
				'label'    => __( 'Home page slides', 'gov-slides' ),
				'singular' => __( 'Slide', 'gov-slides' ),
				'slug'     => 'slides',
				'icon'     => 'dashicons-images-alt2',
				'supports' => array( 'title', 'excerpt', 'thumbnail', 'page-attributes' ),
				'archive'  => false,
				'fields'   => array(
					'link'      => array(
						'type'  => 'url',
						'label' => __( 'Link', 'gov-slides' ),
					),
					'link_text' => array(
						'type'  => 'text',
						'label' => __( 'Button text', 'gov-slides' ),
					),
					'alt'       => array(
						'type'  => 'text',
						'label' => __( 'Image description', 'gov-slides' ),
						'help'  => __( 'What the image shows, for people who cannot see it. Leave empty if it is only decoration.', 'gov-slides' ),
					),
				),
			)
		);
	}
);

/**
 * [gov_slides] — accessible slideshow: every slide is reachable without JavaScript,
 * nothing moves unless "Play slides automatically" is on in Settings → Reading,
 * and then a Pause button comes first (WCAG 2.2.2).
 */
add_shortcode(
	'gov_slides',
	static function () {
		$slides = get_posts(
			array(
				'post_type'   => 'gov_slide',
				'numberposts' => 8,
				'orderby'     => 'menu_order title',
				'order'       => 'ASC',
			)
		);
		if ( ! $slides ) {
			return '';
		}
		$auto = (bool) get_option( 'gov_slides_autoplay', false );
		$out  = '<section class="gov-slides" aria-roledescription="carousel" aria-label="' . esc_attr__( 'Highlights', 'gov-slides' ) . '" data-autoplay="' . ( $auto ? '1' : '0' ) . '">';
		$out .= '<div class="gov-slides-controls"><button type="button" class="gov-slides-prev">' . esc_html__( 'Previous', 'gov-slides' ) . '</button> <button type="button" class="gov-slides-next">' . esc_html__( 'Next', 'gov-slides' ) . '</button>' . ( $auto ? ' <button type="button" class="gov-slides-pause" aria-pressed="false">' . esc_html__( 'Pause', 'gov-slides' ) . '</button>' : '' ) . '</div><ul>';
		foreach ( $slides as $i => $s ) {
			$link = Registry::get( $s->ID, 'link' );
			$img  = get_the_post_thumbnail( $s, 'large', array( 'alt' => Registry::get( $s->ID, 'alt' ) ) );
			$out .= '<li class="gov-slide" role="group" aria-roledescription="slide" aria-label="' . esc_attr( sprintf( /* translators: 1: number, 2: total */ __( '%1$d of %2$d', 'gov-slides' ), $i + 1, count( $slides ) ) ) . '">' . $img . '<h2>' . esc_html( get_the_title( $s ) ) . '</h2>' . ( $s->post_excerpt ? '<p>' . esc_html( $s->post_excerpt ) . '</p>' : '' ) . ( $link ? '<p><a class="wp-element-button" href="' . esc_url( $link ) . '">' . esc_html( Registry::get( $s->ID, 'link_text' ) ?: __( 'Learn more', 'gov-slides' ) ) . '</a></p>' : '' ) . '</li>';
		}
		$out .= '</ul></section>';
		wp_enqueue_script( 'gov-slides', plugins_url( 'slides.js', __FILE__ ), array(), '0.1.0', true );
		return $out;
	}
);

add_action(
	'admin_init',
	static function () {
		register_setting( 'reading', 'gov_slides_autoplay', array( 'type' => 'boolean', 'sanitize_callback' => 'rest_sanitize_boolean' ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
		add_settings_field(
			'gov_slides_autoplay',
			__( 'Home page slides', 'gov-slides' ),
			static function () {
				echo '<label><input type="checkbox" name="gov_slides_autoplay" value="1" ' . checked( get_option( 'gov_slides_autoplay' ), true, false ) . '> ' . esc_html__( 'Play slides automatically (a Pause button is shown)', 'gov-slides' ) . '</label>';
			},
			'reading'
		);
	}
);
