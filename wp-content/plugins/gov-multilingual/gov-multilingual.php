<?php
/**
 * Plugin Name:       Gov Multilingual
 * Description:       Translated content for every gov content type and taxonomy through Polylang (free) or WPML, a language switcher shortcode and block-theme part, and the right lang attribute. Without a translation plugin it explains what to install.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-multilingual
 * Gov Group:         Platform
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

/**
 * gov_* content types and taxonomies declared by the active features. Read from
 * the model, not from WordPress, because Polylang asks before `init` registers
 * them and keeps its first answer.
 */
function gov_multilingual_objects(): array {
	$registry = \Grepic\GovCore\Registry::instance();
	$types    = array();
	foreach ( $registry->types() as $name => $t ) {
		// Public pages only: form entries, bookings and other staff records stay in one language.
		if ( false !== ( $t['public'] ?? true ) ) {
			$types[] = $name;
		}
	}
	$taxes = array_keys( $registry->taxonomies() );
	return array( $types, $taxes );
}

// Polylang: make every gov type and taxonomy translatable.
add_filter(
	'pll_get_post_types',
	static function ( $types ) {
		foreach ( gov_multilingual_objects()[0] as $t ) {
			$types[ $t ] = $t;
		}
		return $types;
	}
);
add_filter(
	'pll_get_taxonomies',
	static function ( $taxes ) {
		foreach ( gov_multilingual_objects()[1] as $t ) {
			$taxes[ $t ] = $t;
		}
		return $taxes;
	}
);

// WPML: declare the same types as translatable.
add_filter(
	'wpml_custom_post_type_translation_settings',
	static function ( $settings ) {
		foreach ( gov_multilingual_objects()[0] as $t ) {
			$settings[ $t ] = 1;
		}
		return $settings;
	}
);

/**
 * REST API with Polylang: ?lang=xx lists only that language, and a listing
 * without it shows the default language, so a headless front end (the Next.js
 * template) never mixes translations. WPML filters the REST API by itself.
 */
add_action(
	'rest_api_init',
	static function () {
		if ( ! function_exists( 'pll_languages_list' ) || ! function_exists( 'pll_default_language' ) ) {
			return;
		}
		foreach ( array_merge( array( 'page' ), gov_multilingual_objects()[0] ) as $type ) {
			add_filter(
				"rest_{$type}_query",
				static function ( $args, $request ) {
					$lang  = sanitize_key( (string) $request->get_param( 'lang' ) );
					$known = (array) pll_languages_list();
					// The block editor (context=edit) and ?lang=all keep every language.
					if ( 'all' === $lang || ( '' === $lang && 'edit' === $request->get_param( 'context' ) ) ) {
						return $args;
					}
					$args['lang'] = in_array( $lang, $known, true ) ? $lang : (string) pll_default_language();
					return $args;
				},
				10,
				2
			);
		}
	}
);

/** Field values that should be copied, not translated, when a translation is created. */
add_filter(
	'pll_copy_post_metas',
	static function ( $keys ) {
		foreach ( array( 'start', 'end', 'lat', 'lng', 'due', 'closing_date', 'issued', 'phone', 'email', 'file', 'agenda', 'minutes', 'online_url', 'registration_url' ) as $k ) {
			$keys[] = 'gov_' . $k;
		}
		return array_values( array_unique( $keys ) );
	}
);

/**
 * [gov_languages]: language switcher. Uses Polylang or WPML when present,
 * and prints nothing when the site has one language.
 */
function gov_multilingual_switcher(): string {
	$items = array();
	if ( function_exists( 'pll_the_languages' ) ) {
		foreach ( (array) pll_the_languages(
			array(
				'raw'           => 1,
				'hide_if_empty' => 0,
			)
		) as $l ) {
			$items[] = array(
				'url'     => $l['url'],
				'name'    => $l['name'],
				'code'    => $l['slug'],
				'current' => ! empty( $l['current_lang'] ),
			);
		}
	} elseif ( has_filter( 'wpml_active_languages' ) ) {
		foreach ( (array) apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ) as $l ) {
			$items[] = array(
				'url'     => $l['url'],
				'name'    => $l['native_name'],
				'code'    => $l['language_code'],
				'current' => ! empty( $l['active'] ),
			);
		}
	}
	if ( count( $items ) < 2 ) {
		return '';
	}
	$out = '<nav class="gov-languages" aria-label="' . esc_attr__( 'Language', 'gov-multilingual' ) . '"><ul>';
	foreach ( $items as $i ) {
		$out .= '<li><a href="' . esc_url( $i['url'] ) . '" hreflang="' . esc_attr( $i['code'] ) . '" lang="' . esc_attr( $i['code'] ) . '"' . ( $i['current'] ? ' aria-current="true"' : '' ) . '>' . esc_html( $i['name'] ) . '</a></li>';
	}
	return $out . '</ul></nav>';
}
add_shortcode( 'gov_languages', 'gov_multilingual_switcher' );

add_action(
	'admin_notices',
	static function () {
		if ( ! current_user_can( 'activate_plugins' ) || function_exists( 'pll_the_languages' ) || defined( 'ICL_SITEPRESS_VERSION' ) ) {
			return;
		}
		echo '<div class="notice notice-info"><p>' . esc_html__( 'Gov Multilingual is ready. Install Polylang (free) or WPML to add languages; every gov content type will then be translatable.', 'gov-multilingual' ) . '</p></div>';
	}
);

/**
 * Machine translation for languages the site has no human translation for
 * (Settings → General → "Translate widget languages", e.g. "es,vi,zh-CN").
 * Google's script loads only after a visitor presses "Translate", so nothing
 * goes to Google before they ask.
 */
add_action(
	'admin_init',
	static function () {
		register_setting(
			'general',
			'gov_translate_languages',
			array(
				'type'              => 'string',
				'sanitize_callback' => static fn( $v ) => implode( ',', array_filter( array_map( static fn( $c ) => preg_replace( '/[^A-Za-z-]/', '', trim( $c ) ), explode( ',', (string) $v ) ) ) ),
			)
		);
		add_settings_field(
			'gov_translate_languages',
			__( 'Translate widget languages', 'gov-multilingual' ),
			static function () {
				echo '<input class="regular-text" name="gov_translate_languages" value="' . esc_attr( (string) get_option( 'gov_translate_languages', '' ) ) . '"><p class="description">' . esc_html__( 'Language codes for Google Translate, comma separated, e.g. es,vi,zh-CN. Leave empty to hide the button.', 'gov-multilingual' ) . '</p>';
			},
			'general'
		);
	}
);

function gov_multilingual_translate_button(): string {
	$langs = (string) get_option( 'gov_translate_languages', '' );
	if ( '' === $langs ) {
		return '';
	}
	return '<div class="gov-translate"><button type="button" class="gov-translate-button" data-languages="' . esc_attr( $langs ) . '" data-page-language="' . esc_attr( substr( get_locale(), 0, 2 ) ) . '">' . esc_html__( 'Translate', 'gov-multilingual' ) . '</button><div id="gov-translate-widget"></div><p class="gov-translate-note" hidden>' . esc_html__( 'Machine translation by Google may contain errors.', 'gov-multilingual' ) . '</p></div>';
}
add_shortcode( 'gov_translate', 'gov_multilingual_translate_button' );

add_action(
	'wp_footer',
	static function () {
		if ( '' === (string) get_option( 'gov_translate_languages', '' ) ) {
			return;
		}
		wp_print_inline_script_tag( "document.addEventListener('click',function(e){var b=e.target.closest('.gov-translate-button');if(!b||window.govTranslateLoaded)return;window.govTranslateLoaded=true;window.govTranslateInit=function(){new google.translate.TranslateElement({pageLanguage:b.dataset.pageLanguage,includedLanguages:b.dataset.languages},'gov-translate-widget');var n=b.parentNode.querySelector('.gov-translate-note');if(n)n.hidden=false;b.hidden=true;};var s=document.createElement('script');s.src='https://translate.google.com/translate_a/element.js?cb=govTranslateInit';document.head.appendChild(s);});" );
	}
);
