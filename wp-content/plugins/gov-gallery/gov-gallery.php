<?php
/**
 * Plugin Name:       Gov Media Gallery
 * Description:       Photo albums, videos, audio, oral histories and stories with transcripts and captions, grouped in collections. Stories sent by the public are kept as drafts and need the person's consent before they are published.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-gallery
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
			'gov_album',
			array(
				'label'    => __( 'Media & stories', 'gov-gallery' ),
				'singular' => __( 'Media item', 'gov-gallery' ),
				'slug'     => 'media',
				'icon'     => 'dashicons-format-gallery',
				'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
				'fields'   => array(
					'kind'       => array(
						'type'    => 'select',
						'label'   => __( 'Kind', 'gov-gallery' ),
						'options' => array(
							'photos'       => __( 'Photo album', 'gov-gallery' ),
							'video'        => __( 'Video', 'gov-gallery' ),
							'audio'        => __( 'Audio', 'gov-gallery' ),
							'oral_history' => __( 'Oral history', 'gov-gallery' ),
							'story'        => __( 'Story', 'gov-gallery' ),
						),
					),
					'video_url'  => array(
						'type'      => 'url',
						'label'     => __( 'Video (YouTube, Vimeo or file)', 'gov-gallery' ),
						'link_text' => __( 'Watch the video', 'gov-gallery' ),
						'help'      => __( 'Videos need captions to meet WCAG 2.1 AA.', 'gov-gallery' ),
					),
					'audio_url'  => array(
						'type'      => 'url',
						'label'     => __( 'Audio', 'gov-gallery' ),
						'link_text' => __( 'Listen', 'gov-gallery' ),
					),
					'transcript' => array(
						'type'  => 'textarea',
						'label' => __( 'Transcript', 'gov-gallery' ),
						'help'  => __( 'Needed for audio and video (WCAG 2.1 AA).', 'gov-gallery' ),
					),
					'date'       => array(
						'type'  => 'date',
						'label' => __( 'Date', 'gov-gallery' ),
					),
					'credit'     => array( 'label' => __( 'Credit', 'gov-gallery' ) ),
					'consent'    => array(
						'type'  => 'checkbox',
						'label' => __( 'The person in this story agreed to publish it', 'gov-gallery' ),
						'help'  => __( 'Stories and oral histories stay unpublished until this is ticked.', 'gov-gallery' ),
					),
				),
				'schema'   => 'gov_gallery_schema',
			)
		);
		$r->taxonomy(
			'gov_collection',
			array( 'gov_album' ),
			array(
				'label' => __( 'Collections', 'gov-gallery' ),
				'slug'  => 'collection',
				'terms' => array( 'Photos', 'Video', 'Oral histories', 'Community stories', 'Alumni stories' ),
			)
		);
	}
);

function gov_gallery_schema( WP_Post $p ): array {
	$kind  = Registry::get( $p->ID, 'kind' );
	$video = Registry::get( $p->ID, 'video_url' );
	$audio = Registry::get( $p->ID, 'audio_url' );
	$type  = $video ? 'VideoObject' : ( $audio ? 'AudioObject' : ( 'photos' === $kind ? 'ImageGallery' : 'CreativeWork' ) );
	return array_filter(
		array(
			'@type'        => $type,
			'name'         => get_the_title( $p ),
			'url'          => get_permalink( $p ),
			'description'  => wp_strip_all_tags( get_the_excerpt( $p ) ),
			'contentUrl'   => $video ?: $audio,
			'uploadDate'   => $video ? get_the_date( 'c', $p ) : null,
			'thumbnailUrl' => $video ? get_the_post_thumbnail_url( $p, 'large' ) : null,
			'dateCreated'  => Registry::get( $p->ID, 'date' ),
			'creator'      => Registry::get( $p->ID, 'credit' ),
			'transcript'   => Registry::get( $p->ID, 'transcript' ) ? wp_strip_all_tags( Registry::get( $p->ID, 'transcript' ) ) : null,
		)
	);
}

/** Stories and oral histories go back to pending review while consent is not ticked. */
add_action(
	'save_post_gov_album',
	static function ( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || 'publish' !== $post->post_status ) {
			return;
		}
		$kind = (string) get_post_meta( $post_id, 'gov_kind', true );
		if ( in_array( $kind, array( 'story', 'oral_history' ), true ) && '1' !== (string) get_post_meta( $post_id, 'gov_consent', true ) ) {
			remove_all_actions( 'save_post_gov_album' );
			wp_update_post(
				array(
					'ID'          => $post_id,
					'post_status' => 'pending',
				)
			);
		}
	},
	20,
	2
);

/** Video players and transcripts on the item page. */
add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! is_singular( 'gov_album' ) || ! in_the_loop() ) {
			return $content;
		}
		$id    = get_the_ID();
		$video = Registry::get( $id, 'video_url' );
		$embed = $video ? wp_oembed_get( $video ) : '';
		$out   = $embed ? '<figure class="gov-media-embed">' . $embed . '</figure>' : '';
		$audio = Registry::get( $id, 'audio_url' );
		if ( $audio ) {
			$out .= '<figure class="gov-media-audio"><audio controls preload="none" src="' . esc_url( $audio ) . '"></audio></figure>';
		}
		$transcript = Registry::get( $id, 'transcript' );
		if ( $transcript ) {
			$content .= '<details class="gov-transcript"><summary>' . esc_html__( 'Transcript', 'gov-gallery' ) . '</summary>' . wp_kses_post( wpautop( $transcript ) ) . '</details>';
		}
		return $out . $content;
	},
	5
);

/** [gov_gallery collection="oral-histories" limit="12"]: cards with thumbnails. */
add_shortcode(
	'gov_gallery',
	static function ( $atts ) {
		$a    = shortcode_atts(
			array(
				'collection' => '',
				'limit'      => 12,
			),
			$atts,
			'gov_gallery'
		);
		$args = array(
			'post_type'   => 'gov_album',
			'numberposts' => min( 50, absint( $a['limit'] ) ),
		);
		if ( $a['collection'] ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'taxonomy' => 'gov_collection',
					'field'    => 'slug',
					'terms'    => sanitize_title( $a['collection'] ),
				),
			);
		}
		$items = get_posts( $args );
		if ( ! $items ) {
			return '';
		}
		$out = '<ul class="gov-gallery-grid">';
		foreach ( $items as $p ) {
			$out .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . get_the_post_thumbnail( $p, 'medium_large', array( 'alt' => '' ) ) . '<span>' . esc_html( get_the_title( $p ) ) . '</span></a></li>';
		}
		return $out . '</ul>';
	}
);
