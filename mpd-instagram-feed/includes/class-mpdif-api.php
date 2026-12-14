<?php
/**
 * Thin client for the Instagram API with Instagram Login (graph.instagram.com).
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

	const BASE = 'https://graph.instagram.com';

	/**
	 * Access token.
	 *
	 * @var string
	 */
	private $token;

	/**
	 * Constructor.
	 *
	 * @param string $token Instagram User access token.
	 */
	public function __construct( $token ) {
		$this->token = (string) $token;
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

		$url      = add_query_arg( array_map( 'rawurlencode', $args ), self::BASE . $path );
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
	 * The connected account's profile.
	 *
	 * @return array|WP_Error
	 */
	public function get_profile() {
		return $this->get( '/me', array( 'fields' => 'user_id,username,name,profile_picture_url,account_type' ) );
	}

	/**
	 * Latest posts, newest first.
	 *
	 * @param int $limit Number of posts.
	 * @return array|WP_Error
	 */
	public function get_media( $limit = 12 ) {
		$limit = max( 1, min( 50, (int) $limit ) );
		$body  = $this->get(
			'/me/media',
			array(
				'fields' => 'id,caption,media_type,media_url,thumbnail_url,permalink,timestamp',
				'limit'  => $limit,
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
		$body = $this->get(
			'/' . rawurlencode( $media_id ) . '/children',
			array( 'fields' => 'id,media_type,media_url,thumbnail_url' )
		);
		if ( is_wp_error( $body ) ) {
			return $body;
		}
		return isset( $body['data'] ) && is_array( $body['data'] ) ? $body['data'] : array();
	}

	/**
	 * Exchange a valid long-lived token (at least 24 hours old) for a fresh 60-day one.
	 *
	 * @return array|WP_Error array( access_token, expires_in ).
	 */
	public function refresh_token() {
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
