<?php
/**
 * Core: settings, Google OAuth, Gmail API sending.
 *
 * @package YeappMailConnect
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Yeappmc_Plugin {

	const OPT        = 'yeappmc_settings';
	const DOMAIN     = 'yeapp-mail-connect';
	const AUTH_URL   = 'https://accounts.google.com/o/oauth2/v2/auth';
	const TOKEN_URL  = 'https://oauth2.googleapis.com/token';
	const USER_URL   = 'https://www.googleapis.com/oauth2/v2/userinfo';
	const REVOKE_URL = 'https://oauth2.googleapis.com/revoke';
	const SEND_URL   = 'https://gmail.googleapis.com/gmail/v1/users/me/messages/send';
	const SCOPES     = 'https://www.googleapis.com/auth/gmail.send https://www.googleapis.com/auth/userinfo.email';

	public static function init() {
		self::migrate();
		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );
		add_action( 'admin_post_yeappmc_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_yeappmc_connect', array( __CLASS__, 'handle_connect' ) );
		add_action( 'admin_post_yeappmc_callback', array( __CLASS__, 'handle_callback' ) );
		add_action( 'admin_post_yeappmc_disconnect', array( __CLASS__, 'handle_disconnect' ) );
		add_action( 'admin_post_yeappmc_test', array( __CLASS__, 'handle_test' ) );
		add_filter( 'pre_wp_mail', array( __CLASS__, 'pre_wp_mail' ), 10, 2 );

		if ( is_admin() ) {
			Yeappmc_Admin::init();
		}
	}

	/**
	 * Carry over settings from the pre-release build that used the "sgc_" prefix,
	 * so an existing Gmail connection keeps working.
	 */
	private static function migrate() {
		if ( false === get_option( self::OPT ) ) {
			$old = get_option( 'sgc_settings' );
			if ( is_array( $old ) ) {
				add_option( self::OPT, $old, '', false );
			}
		}
	}

	public static function load_textdomain() {
		// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Bundled Turkish translation for use outside WordPress.org.
		load_plugin_textdomain( self::DOMAIN, false, dirname( plugin_basename( YEAPPMC_FILE ) ) . '/languages' );
	}

	/* ---------------------------------------------------------------- Settings */

	public static function get() {
		return wp_parse_args(
			get_option( self::OPT, array() ),
			array(
				'client_id'     => '',
				'client_secret' => '',
				'refresh_token' => '',
				'access_token'  => '',
				'expires_at'    => 0,
				'email'         => '',
				'from_name'     => '',
			)
		);
	}

	private static function update( array $changes ) {
		update_option( self::OPT, array_merge( self::get(), $changes ), false );
	}

	public static function connected() {
		$s = self::get();
		return ! empty( $s['refresh_token'] ) && ! empty( $s['client_id'] );
	}

	public static function redirect_uri() {
		return admin_url( 'admin-post.php?action=yeappmc_callback' );
	}

	public static function settings_url() {
		return admin_url( 'admin.php?page=yeapp-mail-connect' );
	}

	public static function pop_notice() {
		$key    = 'yeappmc_notice_' . get_current_user_id();
		$notice = get_transient( $key );
		delete_transient( $key );
		return $notice;
	}

	private static function notice( $type, $text ) {
		set_transient( 'yeappmc_notice_' . get_current_user_id(), array( $type, $text ), 120 );
	}

	private static function back() {
		wp_safe_redirect( self::settings_url() );
		exit;
	}

	private static function guard( $nonce_action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'yeapp-mail-connect' ), 403 );
		}
		check_admin_referer( $nonce_action );
	}

	/* ---------------------------------------------------------------- Handlers */

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'yeapp-mail-connect' ), 403 );
		}
		check_admin_referer( 'yeappmc_save' );

		$changes = array(
			'client_id' => sanitize_text_field( wp_unslash( $_POST['client_id'] ?? '' ) ),
			'from_name' => sanitize_text_field( wp_unslash( $_POST['from_name'] ?? '' ) ),
		);
		$secret = trim( sanitize_text_field( wp_unslash( $_POST['client_secret'] ?? '' ) ) );
		if ( '' !== $secret ) {
			$changes['client_secret'] = $secret;
		}
		self::update( $changes );
		self::notice( 'success', __( 'Settings saved.', 'yeapp-mail-connect' ) );
		self::back();
	}

	public static function handle_connect() {
		self::guard( 'yeappmc_connect' );
		$s = self::get();
		if ( empty( $s['client_id'] ) || empty( $s['client_secret'] ) ) {
			self::notice( 'error', __( 'Please save your Client ID and Client Secret first.', 'yeapp-mail-connect' ) );
			self::back();
		}
		$state = wp_generate_password( 32, false );
		set_transient( 'yeappmc_state_' . get_current_user_id(), $state, 10 * MINUTE_IN_SECONDS );

		$url = add_query_arg(
			array(
				'client_id'              => $s['client_id'],
				'redirect_uri'           => self::redirect_uri(),
				'response_type'          => 'code',
				'scope'                  => self::SCOPES,
				'access_type'            => 'offline',
				'prompt'                 => 'consent',
				'include_granted_scopes' => 'true',
				'state'                  => $state,
			),
			self::AUTH_URL
		);
		// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Redirect to Google.
		wp_redirect( $url );
		exit;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The OAuth callback is verified with a one-time state token below.
	public static function handle_callback() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'yeapp-mail-connect' ), 403 );
		}
		$uid      = get_current_user_id();
		$expected = get_transient( 'yeappmc_state_' . $uid );
		delete_transient( 'yeappmc_state_' . $uid );
		$state = sanitize_text_field( wp_unslash( $_GET['state'] ?? '' ) );

		if ( ! $expected || ! hash_equals( (string) $expected, $state ) ) {
			self::notice( 'error', __( 'Verification failed (state mismatch). Please try again.', 'yeapp-mail-connect' ) );
			self::back();
		}
		if ( ! empty( $_GET['error'] ) ) {
			/* translators: %s: error code returned by Google */
			self::notice( 'error', sprintf( __( 'Google denied the connection: %s', 'yeapp-mail-connect' ), sanitize_text_field( wp_unslash( $_GET['error'] ) ) ) );
			self::back();
		}
		$code = sanitize_text_field( wp_unslash( $_GET['code'] ?? '' ) );
		if ( '' === $code ) {
			self::notice( 'error', __( 'Google did not return an authorization code.', 'yeapp-mail-connect' ) );
			self::back();
		}

		$s    = self::get();
		$resp = self::token_request(
			array(
				'code'          => $code,
				'client_id'     => $s['client_id'],
				'client_secret' => $s['client_secret'],
				'redirect_uri'  => self::redirect_uri(),
				'grant_type'    => 'authorization_code',
			)
		);
		if ( is_wp_error( $resp ) ) {
			self::notice( 'error', $resp->get_error_message() );
			self::back();
		}

		if ( false === strpos( (string) ( $resp['scope'] ?? '' ), 'gmail.send' ) ) {
			wp_remote_post( self::REVOKE_URL, array( 'timeout' => 15, 'body' => array( 'token' => $resp['refresh_token'] ?? $resp['access_token'] ) ) );
			self::notice( 'error', __( 'Permission to send email was not granted. On the Google screen, tick “Send email on your behalf” and connect again.', 'yeapp-mail-connect' ) );
			self::back();
		}

		$refresh = $resp['refresh_token'] ?? $s['refresh_token'];
		if ( empty( $refresh ) ) {
			self::notice( 'error', __( 'Google did not return a refresh token. Remove the app’s access in your Google Account permissions and connect again.', 'yeapp-mail-connect' ) );
			self::back();
		}

		$email = '';
		$u     = wp_remote_get( self::USER_URL, array( 'timeout' => 20, 'headers' => array( 'Authorization' => 'Bearer ' . $resp['access_token'] ) ) );
		if ( ! is_wp_error( $u ) ) {
			$ud    = json_decode( wp_remote_retrieve_body( $u ), true );
			$email = sanitize_email( $ud['email'] ?? '' );
		}

		self::update(
			array(
				'refresh_token' => $refresh,
				'access_token'  => $resp['access_token'],
				'expires_at'    => time() + (int) ( $resp['expires_in'] ?? 3600 ),
				'email'         => $email,
			)
		);
		/* translators: %s: connected Gmail address */
		self::notice( 'success', sprintf( __( 'Gmail account connected: %s', 'yeapp-mail-connect' ), $email ) );
		self::back();
	}

	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	public static function handle_disconnect() {
		self::guard( 'yeappmc_disconnect' );
		$s = self::get();
		if ( ! empty( $s['refresh_token'] ) ) {
			wp_remote_post( self::REVOKE_URL, array( 'timeout' => 15, 'body' => array( 'token' => $s['refresh_token'] ) ) );
		}
		self::update( array( 'refresh_token' => '', 'access_token' => '', 'expires_at' => 0, 'email' => '' ) );
		self::notice( 'success', __( 'Disconnected. Emails will be sent with the WordPress default again.', 'yeapp-mail-connect' ) );
		self::back();
	}

	public static function handle_test() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'yeapp-mail-connect' ), 403 );
		}
		check_admin_referer( 'yeappmc_test' );

		$to = sanitize_email( wp_unslash( $_POST['to'] ?? '' ) );
		if ( ! is_email( $to ) ) {
			self::notice( 'error', __( 'Please enter a valid email address.', 'yeapp-mail-connect' ) );
			self::back();
		}
		$result = self::send(
			array(
				'to'      => $to,
				'subject' => __( 'Yeapp Mail Connect test email', 'yeapp-mail-connect' ),
				/* translators: %s: site URL */
				'message' => sprintf( __( 'This email was sent from %s using the Gmail API. Everything works!', 'yeapp-mail-connect' ), home_url() ),
				'headers' => '',
			)
		);
		if ( is_wp_error( $result ) ) {
			/* translators: %s: error message */
			self::notice( 'error', sprintf( __( 'Could not send: %s', 'yeapp-mail-connect' ), $result->get_error_message() ) );
		} else {
			/* translators: %s: recipient email address */
			self::notice( 'success', sprintf( __( 'Test email sent to %s.', 'yeapp-mail-connect' ), $to ) );
		}
		self::back();
	}

	/* ------------------------------------------------------------------ OAuth */

	private static function token_request( array $body ) {
		$r = wp_remote_post( self::TOKEN_URL, array( 'timeout' => 20, 'body' => $body ) );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$data = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( 200 !== wp_remote_retrieve_response_code( $r ) || empty( $data['access_token'] ) ) {
			$msg = $data['error_description'] ?? $data['error'] ?? __( 'Unknown token error', 'yeapp-mail-connect' );
			return new WP_Error( 'yeappmc_token', $msg, $data );
		}
		return $data;
	}

	private static function access_token() {
		$s = self::get();
		if ( empty( $s['refresh_token'] ) ) {
			return new WP_Error( 'yeappmc_not_connected', __( 'Gmail is not connected.', 'yeapp-mail-connect' ) );
		}
		if ( ! empty( $s['access_token'] ) && (int) $s['expires_at'] > time() + 60 ) {
			return $s['access_token'];
		}
		$resp = self::token_request(
			array(
				'client_id'     => $s['client_id'],
				'client_secret' => $s['client_secret'],
				'refresh_token' => $s['refresh_token'],
				'grant_type'    => 'refresh_token',
			)
		);
		if ( is_wp_error( $resp ) ) {
			$data = $resp->get_error_data();
			if ( is_array( $data ) && ( $data['error'] ?? '' ) === 'invalid_grant' ) {
				self::update( array( 'refresh_token' => '', 'access_token' => '', 'expires_at' => 0 ) );
				return new WP_Error( 'yeappmc_revoked', __( 'Gmail authorization is no longer valid. Please reconnect from the plugin settings.', 'yeapp-mail-connect' ) );
			}
			return $resp;
		}
		self::update( array( 'access_token' => $resp['access_token'], 'expires_at' => time() + (int) ( $resp['expires_in'] ?? 3600 ) ) );
		return $resp['access_token'];
	}

	/* ------------------------------------------------------------------- Send */

	public static function pre_wp_mail( $return, $atts ) {
		if ( null !== $return || ! self::connected() ) {
			return $return; // Not connected: let WordPress send normally.
		}
		$result = self::send( $atts );
		if ( is_wp_error( $result ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook, fired on purpose so logging plugins see failed mails.
			do_action( 'wp_mail_failed', new WP_Error( 'wp_mail_failed', $result->get_error_message(), $atts ) );
			return false;
		}
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook, fired on purpose so logging plugins see sent mails.
		do_action( 'wp_mail_succeeded', $atts );
		return true;
	}

	private static function addresses( $value ) {
		$out = array();
		if ( is_array( $value ) ) {
			$value = implode( ',', $value );
		}
		foreach ( \PHPMailer\PHPMailer\PHPMailer::parseAddresses( (string) $value, true, 'UTF-8' ) as $a ) {
			if ( ! empty( $a['address'] ) ) {
				$out[] = $a;
			}
		}
		return $out;
	}

	private static function send( $atts ) {
		require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
		require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';

		$token = self::access_token();
		if ( is_wp_error( $token ) ) {
			return $token;
		}
		$s = self::get();

		$headers = $atts['headers'] ?? '';
		if ( ! is_array( $headers ) ) {
			$headers = explode( "\n", str_replace( "\r\n", "\n", (string) $headers ) );
		}

		try {
			$mail           = new \PHPMailer\PHPMailer\PHPMailer( true );
			$mail->CharSet  = 'UTF-8';
			$mail->Encoding = 'base64';
			$mail->isSendmail(); // Only used to build the MIME message; no network call is made.

			$from_name = $s['from_name'] ? $s['from_name'] : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
			$mail->setFrom( $s['email'], $from_name, false );

			$is_html     = false;
			$ct_declared = false;
			foreach ( $headers as $line ) {
				if ( false === strpos( $line, ':' ) ) {
					continue;
				}
				list( $name, $content ) = array_map( 'trim', explode( ':', $line, 2 ) );
				switch ( strtolower( $name ) ) {
					case 'cc':
						foreach ( self::addresses( $content ) as $a ) {
							$mail->addCC( $a['address'], $a['name'] );
						}
						break;
					case 'bcc':
						foreach ( self::addresses( $content ) as $a ) {
							$mail->addBCC( $a['address'], $a['name'] );
						}
						break;
					case 'reply-to':
						foreach ( self::addresses( $content ) as $a ) {
							$mail->addReplyTo( $a['address'], $a['name'] );
						}
						break;
					case 'content-type':
						$ct_declared = true;
						$is_html     = false !== stripos( $content, 'text/html' );
						break;
				}
			}

			// No content type in the headers: ask the standard WordPress filter, then inspect the body.
			if ( ! $ct_declared ) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter, read so plugins that set HTML through it keep working.
				$filter_type = (string) apply_filters( 'wp_mail_content_type', 'text/plain' );
				$is_html     = false !== stripos( $filter_type, 'text/html' )
					|| (bool) preg_match( '/<\s*\/?\s*(!doctype|html|body|p|div|table|tr|td|br|a|strong|b|em|i|h[1-6]|ul|ol|li|span|img|center|font)\b[^>]*>/i', (string) ( $atts['message'] ?? '' ) );
				$is_html     = (bool) apply_filters( 'yeappmc_is_html', $is_html, $atts );
			}

			foreach ( self::addresses( $atts['to'] ?? array() ) as $a ) {
				$mail->addAddress( $a['address'], $a['name'] );
			}

			$mail->Subject = (string) ( $atts['subject'] ?? '' );
			$mail->Body    = (string) ( $atts['message'] ?? '' );
			if ( $is_html ) {
				$mail->isHTML( true );
				$mail->AltBody = wp_strip_all_tags( $mail->Body );
			}

			$attachments = $atts['attachments'] ?? array();
			if ( ! is_array( $attachments ) ) {
				$attachments = explode( "\n", str_replace( "\r\n", "\n", (string) $attachments ) );
			}
			foreach ( $attachments as $name => $path ) {
				$path = trim( (string) $path );
				if ( '' !== $path && is_readable( $path ) ) {
					$mail->addAttachment( $path, is_string( $name ) ? $name : '' );
				}
			}

			$mail->preSend();
			$raw = $mail->getSentMIMEMessage();
		} catch ( \Exception $e ) {
			return new WP_Error( 'yeappmc_build', $e->getMessage() );
		}

		$r = wp_remote_post(
			self::SEND_URL,
			array(
				'timeout' => 30,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- The Gmail API requires a base64url encoded message.
				'body'    => wp_json_encode( array( 'raw' => rtrim( strtr( base64_encode( $raw ), '+/', '-_' ), '=' ) ) ),
			)
		);
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$code = wp_remote_retrieve_response_code( $r );
		if ( 200 !== $code ) {
			$data = json_decode( wp_remote_retrieve_body( $r ), true );
			if ( ! empty( $data['error']['message'] ) ) {
				$msg = $data['error']['message'];
			} else {
				/* translators: %s: HTTP status code */
				$msg = sprintf( __( 'Gmail API error (%s)', 'yeapp-mail-connect' ), $code );
			}
			if ( false !== stripos( $msg, 'insufficient authentication scopes' ) ) {
				$msg = __( 'Gmail sending permission is missing. Disconnect, remove the app’s access at myaccount.google.com/permissions, then connect again and tick “Send email on your behalf”.', 'yeapp-mail-connect' );
			} elseif ( false !== stripos( $msg, 'has not been used' ) || false !== stripos( $msg, 'is disabled' ) ) {
				/* translators: %s: original error message from Google */
				$msg = sprintf( __( 'The Gmail API is not enabled in your Google Cloud project. Enable it and wait a few minutes. (%s)', 'yeapp-mail-connect' ), $msg );
			}
			return new WP_Error( 'yeappmc_api', $msg );
		}
		return true;
	}
}
