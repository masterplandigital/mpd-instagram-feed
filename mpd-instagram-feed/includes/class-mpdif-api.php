<?php
/**
 * Instagram API client. Works with both kinds of token Meta issues for this:
 *
 * - "facebook" mode: tokens from the Instagram API with Unified Login (the only setup Meta
 *   offers new apps since November 2026) or Facebook Login. They start with "EAA", are used on
 *   graph.facebook.com, and business integration tokens don't expire by default.
 * - "instagram" mode: tokens from the older Instagram API with Instagram Login. They start with
 *   "IG", are used on graph.instagram.com and last 60 days, renewable.
 *
 * Both return the same media fields, so the rest of the plugin doesn't need to know which is in use.
 *
 * @package MPDInstagramFeed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Instagram API client.
 */
class MPDIF_API {

	const HOST_INSTAGRAM = 'https://graph.instagram.com';
	const HOST_FACEBOOK  = 'https://graph.facebook.com';
	const MEDIA_FIELDS   = 'id,caption,media_type,media_url,thumbnail_url,permalink,timestamp';
	const CHILD_FIELDS   = 'id,media_type,media_url,thumbnail_url';

	/**
	 * Access token.
	 *
	 * @var string
	 */
	private $token;

	/**
	 * Instagram account ID (facebook mode only; found on first use if not given).
	 *
	 * @var string
	 */
	private $ig_id;

	/**
	 * Constructor.
	 *
	 * @param string $token Access token.
	 * @param string $ig_id Instagram account ID, if already known.
	 */
	public function __construct( $token, $ig_id = '' ) {
		$this->token = (string) $token;
		$this->ig_id = preg_replace( '/\D/', '', (string) $ig_id );
	}

	/**
	 * Which kind of token this is.
	 *
	 * @param string $token Access token.
	 * @return string "facebook" or "instagram".
	 */
	public static function mode_for( $token ) {
		return 0 === strpos( (string) $token, 'EA' ) ? 'facebook' : 'instagram';
	}

	/**
	 * This client's mode.
	 *
	 * @return string
	 */
	public function mode() {
		return self::mode_for( $this->token );
	}

	/**
	 * The Instagram account ID in use (facebook mode).
	 *
	 * @return string
	 */
	public function ig_id() {
		return $this->ig_id;
	}

	/**
	 * GET a Graph path.
	 *
	 * @param string $path Path starting with a slash.
	 * @param array  $args Query arguments.
	 * @return array|WP_Error Decoded body.
	 */
	private function get( $path, array $args = array() ) {
		$args['access_token'] = $this->token;

		$host     = 'facebook' === $this->mode() ? self::HOST_FACEBOOK : self::HOST_INSTAGRAM;
		$url      = add_query_arg( array_map( 'rawurlencode', $args ), $host . $path );
		$response = wp_remote_get(
			$url,
			array(
				'timeout'    => 20,
				'user-agent' => 'MasterplanInstagramFeed/' . MPDIF_VERSION . '; ' . home_url(),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( isset( $body['error'] ) ) {
			$err = $body['error'];
			return new WP_Error(
				'mpdif_api_' . ( isset( $err['code'] ) ? (int) $err['code'] : $code ),
				isset( $err['message'] ) ? (string) $err['message'] : 'Unknown Instagram API error.',
				array(
					'status' => $code,
					'type'   => isset( $err['type'] ) ? $err['type'] : '',
				)
			);
		}

		if ( $code < 200 || $code >= 300 || ! is_array( $body ) ) {
			return new WP_Error( 'mpdif_http_' . $code, sprintf( 'Instagram returned HTTP %d.', $code ) );
		}

		return $body;
	}

	/**
	 * Path prefix for the account: /me (instagram mode) or /{ig-user-id} (facebook mode).
	 *
	 * @return string|WP_Error
	 */
	private function account_path() {
		if ( 'instagram' === $this->mode() ) {
			return '/me';
		}
		if ( '' === $this->ig_id ) {
			$found = $this->find_account();
			if ( is_wp_error( $found ) ) {
				return $found;
			}
			$this->ig_id = $found;
		}
		return '/' . $this->ig_id;
	}

	/**
	 * Facebook mode: find the Instagram account this token can read.
	 * Unified Login tokens list it under /me/assigned_instagram_accounts; Facebook Login tokens
	 * reach it through a Facebook Page's instagram_business_account.
	 *
	 * @return string|WP_Error Instagram account ID.
	 */
	private function find_account() {
		$body = $this->get( '/me/assigned_instagram_accounts' );
		if ( ! is_wp_error( $body ) && ! empty( $body['data'][0]['id'] ) ) {
			return preg_replace( '/\D/', '', (string) $body['data'][0]['id'] );
		}
		$first_error = is_wp_error( $body ) ? $body : null;

		$pages = $this->get( '/me/accounts', array( 'fields' => 'instagram_business_account' ) );
		if ( ! is_wp_error( $pages ) && ! empty( $pages['data'] ) ) {
			foreach ( $pages['data'] as $page ) {
				if ( ! empty( $page['instagram_business_account']['id'] ) ) {
					return preg_replace( '/\D/', '', (string) $page['instagram_business_account']['id'] );
				}
			}
		}

		if ( $first_error ) {
			return $first_error;
		}
		return new WP_Error( 'mpdif_no_account', 'This token works, but no Instagram professional account is assigned to it. In the Meta App Dashboard, check the account was added and accepted as an Instagram Tester, then generate a new token.' );
	}

	/**
	 * The connected account's profile: username, name, profile_picture_url.
	 *
	 * @return array|WP_Error
	 */
	public function get_profile() {
		$path = $this->account_path();
		if ( is_wp_error( $path ) ) {
			return $path;
		}
		$fields = 'instagram' === $this->mode() ? 'user_id,username,name,profile_picture_url,account_type' : 'id,username,name,profile_picture_url';
		return $this->get( $path, array( 'fields' => $fields ) );
	}

	/**
	 * Latest posts, newest first.
	 *
	 * @param int $limit Number of posts.
	 * @return array|WP_Error
	 */
	public function get_media( $limit = 12 ) {
		$path = $this->account_path();
		if ( is_wp_error( $path ) ) {
			return $path;
		}
		$body = $this->get(
			$path . '/media',
			array(
				'fields' => self::MEDIA_FIELDS,
				'limit'  => max( 1, min( 50, (int) $limit ) ),
			)
		);
		if ( is_wp_error( $body ) ) {
			return $body;
		}
		return isset( $body['data'] ) && is_array( $body['data'] ) ? $body['data'] : array();
	}

	/**
	 * Children of a carousel post (used only when the album itself has no image URL).
	 *
	 * @param string $media_id Media ID.
	 * @return array|WP_Error
	 */
	public function get_children( $media_id ) {
		$body = $this->get( '/' . rawurlencode( $media_id ) . '/children', array( 'fields' => self::CHILD_FIELDS ) );
		if ( is_wp_error( $body ) ) {
			return $body;
		}
		return isset( $body['data'] ) && is_array( $body['data'] ) ? $body['data'] : array();
	}

	/**
	 * Instagram mode: exchange a valid long-lived token (at least 24 hours old) for a fresh 60-day one.
	 * Facebook-mode business tokens don't expire by default and have no renewal call.
	 *
	 * @return array|WP_Error array( access_token, expires_in ).
	 */
	public function refresh_token() {
		if ( 'instagram' !== $this->mode() ) {
			return new WP_Error( 'mpdif_no_refresh', 'This type of token does not need renewing.' );
		}
		$body = $this->get( '/refresh_access_token', array( 'grant_type' => 'ig_refresh_token' ) );
		if ( is_wp_error( $body ) ) {
			return $body;
		}
		if ( empty( $body['access_token'] ) ) {
			return new WP_Error( 'mpdif_refresh', 'Instagram did not return a new token.' );
		}
		return array(
			'access_token' => (string) $body['access_token'],
			'expires_in'   => isset( $body['expires_in'] ) ? (int) $body['expires_in'] : 60 * DAY_IN_SECONDS,
		);
	}
}
