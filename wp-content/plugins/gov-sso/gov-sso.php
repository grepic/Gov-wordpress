<?php
/**
 * Plugin Name:       Gov SSO
 * Description:       Staff sign-in with the organization's identity provider (OpenID Connect: Microsoft Entra ID, Okta, Google Workspace, Keycloak and others), with PKCE, an allowed-domain list and group-to-role mapping. Password sign-in stays available as a fallback.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gov-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       gov-sso
 * Gov Group:         Platform
 *
 * @package Grepic\Gov
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/Oidc.php';

use Grepic\Gov\Sso\Oidc;

/** Settings with defaults. */
function gov_sso_settings(): array {
	return wp_parse_args(
		(array) get_option( 'gov_sso', array() ),
		array(
			'issuer'        => '',
			'client_id'     => '',
			'client_secret' => '',
			'domains'       => '',
			'mapping'       => '',
			'default_role'  => 'subscriber',
			'groups_claim'  => 'groups',
			'button'        => __( 'Sign in with your organization account', 'gov-sso' ),
		)
	);
}

function gov_sso_enabled(): bool {
	$s = gov_sso_settings();
	return '' !== $s['issuer'] && '' !== $s['client_id'] && '' !== $s['client_secret'];
}

function gov_sso_redirect_uri(): string {
	return add_query_arg( 'gov_sso', 'callback', wp_login_url() );
}

/** Provider metadata from the discovery document, cached for a day. */
function gov_sso_discovery(): ?array {
	$issuer = rtrim( gov_sso_settings()['issuer'], '/' );
	$key    = 'gov_sso_disc_' . md5( $issuer );
	$doc    = get_transient( $key );
	if ( ! is_array( $doc ) ) {
		$res = wp_remote_get( $issuer . '/.well-known/openid-configuration', array( 'timeout' => 10 ) );
		$doc = is_wp_error( $res ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
		if ( ! is_array( $doc ) || empty( $doc['authorization_endpoint'] ) || empty( $doc['token_endpoint'] ) ) {
			return null;
		}
		set_transient( $key, $doc, DAY_IN_SECONDS );
	}
	return $doc;
}

function gov_sso_fail( string $code ): void {
	wp_safe_redirect( add_query_arg( 'gov_sso_error', rawurlencode( $code ), wp_login_url() ) );
	exit;
}

add_action(
	'login_init',
	static function () {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- OIDC state parameter is the CSRF check.
		$step = sanitize_key( wp_unslash( $_GET['gov_sso'] ?? '' ) );
		if ( '' === $step || ! gov_sso_enabled() ) {
			return;
		}
		$s    = gov_sso_settings();
		$disc = gov_sso_discovery();
		if ( ! $disc ) {
			gov_sso_fail( 'provider' );
		}
		if ( 'login' === $step ) {
			[ $verifier, $challenge ] = Oidc::pkce();
			$state                    = Oidc::random();
			$nonce                    = Oidc::random();
			$redirect                 = wp_validate_redirect( wp_unslash( $_GET['redirect_to'] ?? '' ), admin_url() );
			set_transient( 'gov_sso_st_' . hash( 'sha256', $state ), compact( 'verifier', 'nonce', 'redirect' ), 10 * MINUTE_IN_SECONDS );
			wp_redirect( Oidc::authorize_url( $disc['authorization_endpoint'], $s['client_id'], gov_sso_redirect_uri(), $state, $nonce, $challenge ) ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- identity provider host.
			exit;
		}
		if ( 'callback' !== $step ) {
			return;
		}
		$state = sanitize_text_field( wp_unslash( $_GET['state'] ?? '' ) );
		$code  = sanitize_text_field( wp_unslash( $_GET['code'] ?? '' ) );
		// phpcs:enable
		$key   = 'gov_sso_st_' . hash( 'sha256', $state );
		$saved = '' !== $state ? get_transient( $key ) : false;
		delete_transient( $key );
		if ( ! is_array( $saved ) || '' === $code ) {
			gov_sso_fail( 'state' );
		}
		$res    = wp_remote_post(
			$disc['token_endpoint'],
			array(
				'timeout' => 10,
				'body'    => array(
					'grant_type'    => 'authorization_code',
					'code'          => $code,
					'redirect_uri'  => gov_sso_redirect_uri(),
					'client_id'     => $s['client_id'],
					'client_secret' => $s['client_secret'],
					'code_verifier' => $saved['verifier'],
				),
			)
		);
		$tokens = is_wp_error( $res ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
		$claims = is_array( $tokens ) && ! empty( $tokens['id_token'] ) ? Oidc::payload( (string) $tokens['id_token'] ) : null;
		if ( ! $claims || Oidc::check_claims( $claims, $disc['issuer'] ?? $s['issuer'], $s['client_id'], $saved['nonce'], time() ) ) {
			gov_sso_fail( 'token' );
		}
		$email = Oidc::email( $claims );
		if ( '' === $email ) {
			gov_sso_fail( 'email' );
		}
		$user = get_user_by( 'email', $email );
		if ( ! $user ) {
			if ( ! Oidc::domain_allowed( $email, $s['domains'] ) ) {
				gov_sso_fail( 'domain' );
			}
			$id = wp_insert_user(
				array(
					'user_login'   => sanitize_user( strstr( $email, '@', true ) . '-' . substr( md5( $email ), 0, 6 ), true ),
					'user_email'   => $email,
					'user_pass'    => wp_generate_password( 32, true, true ),
					'display_name' => sanitize_text_field( (string) ( $claims['name'] ?? $email ) ),
					'role'         => '',
				)
			);
			if ( is_wp_error( $id ) ) {
				gov_sso_fail( 'account' );
			}
			$user = get_user_by( 'id', $id );
		}
		update_user_meta( $user->ID, 'gov_sso_sub', sanitize_text_field( (string) $claims['sub'] ) );
		$groups = $claims[ $s['groups_claim'] ] ?? array();
		$roles  = Oidc::roles( is_array( $groups ) ? array_map( 'strval', $groups ) : array(), $s['mapping'], $s['default_role'] );
		$valid  = array_keys( wp_roles()->roles );
		$roles  = array_values( array_intersect( $roles, $valid ) );
		// Roles are only added from the mapping, never removed, so a manual promotion stays.
		foreach ( $roles as $role ) {
			$user->add_role( $role );
		}
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, false, is_ssl() );
		do_action( 'wp_login', $user->user_login, $user );
		wp_safe_redirect( $saved['redirect'] );
		exit;
	}
);

/** Button and error on the login form. */
add_action(
	'login_form',
	static function () {
		if ( ! gov_sso_enabled() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$error = sanitize_key( wp_unslash( $_GET['gov_sso_error'] ?? '' ) );
		if ( $error ) {
			echo '<p class="message" role="alert">' . esc_html__( 'Signing in with your organization account did not work. Try again, or sign in with your password.', 'gov-sso' ) . '</p>';
		}
		$url = add_query_arg( array( 'gov_sso' => 'login' ), wp_login_url() );
		echo '<p style="margin:0 0 1rem"><a class="button button-primary button-large" style="width:100%;text-align:center" href="' . esc_url( $url ) . '">' . esc_html( gov_sso_settings()['button'] ) . '</a></p>';
	}
);

add_action(
	'admin_init',
	static function () {
		register_setting(
			'gov_sso',
			'gov_sso',
			array(
				'sanitize_callback' => static function ( $in ) {
					$in  = (array) $in;
					$old = gov_sso_settings();
					return array(
						'issuer'        => esc_url_raw( trim( (string) ( $in['issuer'] ?? '' ) ), array( 'https' ) ),
						'client_id'     => sanitize_text_field( (string) ( $in['client_id'] ?? '' ) ),
						// An empty field keeps the stored secret, so it never has to be shown again.
						'client_secret' => '' !== trim( (string) ( $in['client_secret'] ?? '' ) ) ? trim( (string) $in['client_secret'] ) : $old['client_secret'],
						'domains'       => sanitize_textarea_field( (string) ( $in['domains'] ?? '' ) ),
						'mapping'       => sanitize_textarea_field( (string) ( $in['mapping'] ?? '' ) ),
						'default_role'  => array_key_exists( (string) ( $in['default_role'] ?? '' ), wp_roles()->roles ) && 'administrator' !== $in['default_role'] ? (string) $in['default_role'] : 'subscriber',
						'groups_claim'  => preg_replace( '/[^A-Za-z0-9_:\/.-]/', '', (string) ( $in['groups_claim'] ?? 'groups' ) ) ?: 'groups',
						'button'        => sanitize_text_field( (string) ( $in['button'] ?? '' ) ) ?: $old['button'],
					);
				},
			)
		);
	}
);

add_action(
	'admin_menu',
	static function () {
		add_submenu_page(
			'gov-site',
			__( 'Single sign-on', 'gov-sso' ),
			__( 'Single sign-on', 'gov-sso' ),
			'manage_options',
			'gov-sso',
			static function () {
				$s = gov_sso_settings();
				echo '<div class="wrap"><h1>' . esc_html__( 'Single sign-on', 'gov-sso' ) . '</h1>';
				echo '<p>' . esc_html__( 'Redirect URI to register with the identity provider:', 'gov-sso' ) . ' <code>' . esc_html( gov_sso_redirect_uri() ) . '</code></p>';
				echo '<form method="post" action="options.php">';
				settings_fields( 'gov_sso' );
				$row = static function ( string $k, string $label, string $html ) {
					echo '<p><label for="gov-sso-' . esc_attr( $k ) . '"><strong>' . esc_html( $label ) . '</strong></label><br>' . $html . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built below with escaping.
				};
				$row( 'issuer', __( 'Issuer URL', 'gov-sso' ), '<input class="regular-text" id="gov-sso-issuer" name="gov_sso[issuer]" value="' . esc_attr( $s['issuer'] ) . '" placeholder="https://login.microsoftonline.com/TENANT/v2.0">' );
				$row( 'client_id', __( 'Client ID', 'gov-sso' ), '<input class="regular-text" id="gov-sso-client_id" name="gov_sso[client_id]" value="' . esc_attr( $s['client_id'] ) . '">' );
				$row( 'client_secret', __( 'Client secret', 'gov-sso' ), '<input class="regular-text" type="password" autocomplete="new-password" id="gov-sso-client_secret" name="gov_sso[client_secret]" value="" placeholder="' . esc_attr( $s['client_secret'] ? __( 'Saved – leave empty to keep', 'gov-sso' ) : '' ) . '">' );
				$row( 'domains', __( 'Email domains that may create an account (one per line)', 'gov-sso' ), '<textarea class="large-text" rows="2" id="gov-sso-domains" name="gov_sso[domains]">' . esc_textarea( $s['domains'] ) . '</textarea>' );
				$row( 'mapping', __( 'Group to role mapping (one "group = role" per line)', 'gov-sso' ), '<textarea class="large-text" rows="4" id="gov-sso-mapping" name="gov_sso[mapping]">' . esc_textarea( $s['mapping'] ) . '</textarea>' );
				$roles = '';
				foreach ( wp_roles()->roles as $key => $r ) {
					if ( 'administrator' !== $key ) {
						$roles .= '<option value="' . esc_attr( $key ) . '"' . selected( $s['default_role'], $key, false ) . '>' . esc_html( translate_user_role( $r['name'] ) ) . '</option>';
					}
				}
				$row( 'default_role', __( 'Role when no group matches', 'gov-sso' ), '<select id="gov-sso-default_role" name="gov_sso[default_role]">' . $roles . '</select>' );
				$row( 'groups_claim', __( 'Groups claim', 'gov-sso' ), '<input id="gov-sso-groups_claim" name="gov_sso[groups_claim]" value="' . esc_attr( $s['groups_claim'] ) . '">' );
				$row( 'button', __( 'Button text', 'gov-sso' ), '<input class="regular-text" id="gov-sso-button" name="gov_sso[button]" value="' . esc_attr( $s['button'] ) . '">' );
				submit_button();
				echo '</form></div>';
			}
		);
	}
);
