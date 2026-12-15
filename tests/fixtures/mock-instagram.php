<?php
/**
 * Test-only must-use plugin: answers requests to Instagram's API and image CDN with fixed data,
 * so the real-WordPress tests never touch the internet. Never install this on a real site.
 *
 * Set the option mpdif_mock_mode to "error" to make the API fail.
 */

add_filter(
	'pre_http_request',
	function ( $pre, $args, $url ) {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );

		if ( 'cdn.mock.test' === $host ) {
			// Image download: write a real JPEG where download_url() expects it.
			$n  = (int) preg_replace( '/\D/', '', basename( $path ) );
			$im = imagecreatetruecolor( 1080, 0 === $n % 3 ? 1350 : 1080 );
			imagefill( $im, 0, 0, imagecolorallocate( $im, ( $n * 47 ) % 255, ( $n * 91 ) % 255, ( $n * 23 ) % 255 ) );
			ob_start();
			imagejpeg( $im, null, 90 );
			$jpeg = ob_get_clean();
			if ( ! empty( $args['stream'] ) && ! empty( $args['filename'] ) ) {
				file_put_contents( $args['filename'], $jpeg );
			}
			return array(
				'headers'  => array( 'content-type' => 'image/jpeg' ),
				'body'     => empty( $args['stream'] ) ? $jpeg : '',
				'response' => array(
					'code'    => 200,
					'message' => 'OK',
				),
				'cookies'  => array(),
				'filename' => isset( $args['filename'] ) ? $args['filename'] : null,
			);
		}

		if ( 'graph.facebook.com' === $host ) {
			// Unified Login: same data, reached through the Instagram account ID.
			if ( '/me/assigned_instagram_accounts' === $path ) {
				return array(
					'headers'  => array( 'content-type' => 'application/json' ),
					'body'     => wp_json_encode( array( 'data' => array( array( 'id' => '178' ) ) ) ),
					'response' => array(
						'code'    => 200,
						'message' => 'OK',
					),
					'cookies'  => array(),
					'filename' => null,
				);
			}
			$path = preg_replace( '#^/178(?=/|$)#', '/me', $path );
		} elseif ( 'graph.instagram.com' !== $host ) {
			return $pre;
		}

		if ( 'error' === get_option( 'mpdif_mock_mode' ) ) {
			$body = array(
				'error' => array(
					'message' => 'Error validating access token: Session has expired.',
					'type'    => 'OAuthException',
					'code'    => 190,
				),
			);
			$code = 400;
		} elseif ( '/me' === $path ) {
			$body = array(
				'user_id'             => '178',
				'username'            => 'mock_account',
				'name'                => 'Mock Account',
				'profile_picture_url' => 'https://cdn.mock.test/avatar-0.jpg',
				'account_type'        => 'BUSINESS',
			);
			$code = 200;
		} elseif ( '/me/media' === $path ) {
			parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $q );
			$data = array();
			for ( $i = 1; $i <= 15; $i++ ) {
				$type   = 0 === $i % 5 ? 'VIDEO' : ( 0 === $i % 4 ? 'CAROUSEL_ALBUM' : 'IMAGE' );
				$data[] = array(
					'id'            => (string) ( 5000 + $i ),
					'media_type'    => $type,
					'media_url'     => 'https://cdn.mock.test/post-' . $i . '.jpg',
					'thumbnail_url' => 'https://cdn.mock.test/thumb-' . $i . '.jpg',
					'caption'       => 'Mock post ' . $i . ' <b>bold</b> & "quoted"',
					'permalink'     => 'https://www.instagram.com/p/MOCK' . $i . '/',
					'timestamp'     => gmdate( 'Y-m-d\TH:i:sO', time() - $i * DAY_IN_SECONDS ),
				);
			}
			$body = array( 'data' => array_slice( $data, 0, isset( $q['limit'] ) ? (int) $q['limit'] : 12 ) );
			$code = 200;
		} elseif ( '/refresh_access_token' === $path ) {
			$body = array(
				'access_token' => 'IGAA-mock-renewed',
				'token_type'   => 'bearer',
				'expires_in'   => 5184000,
			);
			$code = 200;
		} else {
			$body = array( 'data' => array() );
			$code = 200;
		}

		return array(
			'headers'  => array( 'content-type' => 'application/json' ),
			'body'     => wp_json_encode( $body ),
			'response' => array(
				'code'    => $code,
				'message' => 200 === $code ? 'OK' : 'Bad Request',
			),
			'cookies'  => array(),
			'filename' => null,
		);
	},
	10,
	3
);
