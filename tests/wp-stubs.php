<?php
// Minimal WordPress stand-in so the plugin's logic can be tested without a WordPress install.
// Instagram's API, its image CDN and GitHub releases are all mocked.
define( 'ABSPATH', __DIR__ . '/' );
define( 'DAY_IN_SECONDS', 86400 );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'HARNESS_TMP', __DIR__ . '/tmp' );
define( 'HARNESS_UPLOADS', HARNESS_TMP . '/uploads' );

$GLOBALS['T'] = array(
	'options' => array(), 'autoload' => array(), 'transients' => array(), 'cron' => array(),
	'actions' => array(), 'shortcodes' => array(), 'http' => array(), 'mail' => array(),
	'purges' => 0, 'can' => false, 'api_mode' => 'ok', 'media_set' => 'a', 'scripts' => array(), 'site_transients' => array(), 'release' => array(), 'fb_assigned' => 'yes',
);

class WP_Error {
	public $code, $message, $data;
	function __construct( $c = '', $m = '', $d = null ) { $this->code = $c; $this->message = $m; $this->data = $d; }
	function get_error_message() { return $this->message; }
	function get_error_code() { return $this->code; }
}
function is_wp_error( $x ) { return $x instanceof WP_Error; }

function plugin_dir_path( $f ) { return dirname( $f ) . '/'; }
function plugin_dir_url( $f ) { return 'https://example.test/wp-content/plugins/' . basename( dirname( $f ) ) . '/'; }
function plugin_basename( $f ) { return basename( dirname( $f ) ) . '/' . basename( $f ); }
function register_activation_hook( $f, $cb ) {}
function register_deactivation_hook( $f, $cb ) {}
function wp_next_scheduled( $h ) { return $GLOBALS['T']['cron'][ $h ] ?? false; }
function wp_schedule_event( $t, $r, $h ) { $GLOBALS['T']['cron'][ $h ] = $t; return true; }
function wp_clear_scheduled_hook( $h ) { unset( $GLOBALS['T']['cron'][ $h ] ); }
function add_action( $h, $cb, $p = 10, $a = 1 ) { $GLOBALS['T']['actions'][ $h ][] = $cb; }
function add_filter( $h, $cb, $p = 10, $a = 1 ) { $GLOBALS['T']['actions'][ $h ][] = $cb; }
function apply_filters( $h, $v, ...$args ) { foreach ( $GLOBALS['T']['actions'][ $h ] ?? array() as $cb ) { $v = call_user_func_array( $cb, array_merge( array( $v ), $args ) ); } return $v; }
function do_action( $h, ...$args ) { foreach ( $GLOBALS['T']['actions'][ $h ] ?? array() as $cb ) { call_user_func_array( $cb, $args ); } }
function add_shortcode( $t, $cb ) { $GLOBALS['T']['shortcodes'][ $t ] = $cb; }
function is_admin() { return false; }
function home_url( $p = '' ) { return 'https://example.test' . $p; }
function admin_url( $p = '' ) { return 'https://example.test/wp-admin/' . $p; }
function get_bloginfo( $k ) { return 'Test Site'; }
function wp_specialchars_decode( $s, $q = 0 ) { return htmlspecialchars_decode( $s, ENT_QUOTES ); }
function current_user_can( $c ) { return $GLOBALS['T']['can']; }

function get_option( $k, $d = false ) { return array_key_exists( $k, $GLOBALS['T']['options'] ) ? $GLOBALS['T']['options'][ $k ] : ( 'admin_email' === $k ? 'admin@example.test' : $d ); }
function update_option( $k, $v, $autoload = null ) { $GLOBALS['T']['options'][ $k ] = $v; $GLOBALS['T']['autoload'][ $k ] = $autoload; return true; }
function delete_option( $k ) { unset( $GLOBALS['T']['options'][ $k ], $GLOBALS['T']['autoload'][ $k ] ); return true; }
function get_transient( $k ) { return $GLOBALS['T']['transients'][ $k ] ?? false; }
function set_transient( $k, $v, $e = 0 ) { $GLOBALS['T']['transients'][ $k ] = $v; return true; }
function delete_transient( $k ) { unset( $GLOBALS['T']['transients'][ $k ] ); return true; }

function wp_parse_args( $a, $d = array() ) { return array_merge( $d, (array) $a ); }
function wp_list_pluck( $l, $f ) { return array_map( function ( $x ) use ( $f ) { return $x[ $f ]; }, $l ); }
function trailingslashit( $s ) { return rtrim( $s, '/\\' ) . '/'; }
function is_ssl() { return $GLOBALS['T']['is_ssl'] ?? true; }
// Like WordPress: without a scheme argument, follow the current request (http during an http cron loopback).
function set_url_scheme( $u, $scheme = null ) { $scheme = $scheme ?: ( is_ssl() ? 'https' : 'http' ); return preg_replace( '#^\w+://#', $scheme . '://', $u ); }
function wp_mkdir_p( $p ) { return is_dir( $p ) || mkdir( $p, 0777, true ); }
function wp_upload_dir( $t = null, $c = true ) { return array( 'basedir' => HARNESS_UPLOADS, 'baseurl' => 'https://example.test/wp-content/uploads' ); }
function wp_delete_file( $f ) { if ( is_file( $f ) ) unlink( $f ); }
function wp_getimagesize( $f ) { return getimagesize( $f ); }
function wp_mail( $to, $s, $m ) { $GLOBALS['T']['mail'][] = array( $to, $s, $m ); return true; }

function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $u ) { return preg_match( '#^https?://#', $u ) ? htmlspecialchars( $u, ENT_QUOTES ) : ''; }
function esc_url_raw( $u ) { return preg_match( '#^https?://#', $u ) ? $u : ''; }
function esc_js( $s ) { return addslashes( $s ); }
function wp_strip_all_tags( $s ) { return trim( strip_tags( preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $s ) ) ); }
function wp_trim_words( $t, $n = 55, $more = '…' ) { $w = preg_split( '/\s+/', trim( $t ) ); return count( $w ) > $n ? implode( ' ', array_slice( $w, 0, $n ) ) . $more : implode( ' ', $w ); }
function shortcode_atts( $p, $a, $s = '' ) { $a = (array) $a; $o = array(); foreach ( $p as $k => $v ) { $o[ $k ] = array_key_exists( $k, $a ) ? $a[ $k ] : $v; } return $o; }
function add_query_arg( $args, $url ) { return $url . ( strpos( $url, '?' ) === false ? '?' : '&' ) . implode( '&', array_map( function ( $k, $v ) { return $k . '=' . $v; }, array_keys( $args ), $args ) ); }

function rocket_clean_domain() { $GLOBALS['T']['purges']++; }


function wp_register_script( $h, $src, $deps = array(), $ver = false, $args = array() ) { $GLOBALS['T']['scripts'][ $h ] = 'registered'; return true; }
function wp_enqueue_script( $h ) { $GLOBALS['T']['scripts'][ $h ] = 'enqueued'; }
function get_site_transient( $k ) { return $GLOBALS['T']['site_transients'][ $k ] ?? false; }
function set_site_transient( $k, $v, $e = 0 ) { $GLOBALS['T']['site_transients'][ $k ] = $v; return true; }
function delete_site_transient( $k ) { unset( $GLOBALS['T']['site_transients'][ $k ] ); return true; }
function wp_get_environment_type() { return 'development'; }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function wpautop( $s ) { return '<p>' . $s . '</p>'; }
function __( $s, $d = '' ) { return $s; }
function wp_date( $f, $ts = null ) { return gmdate( $f, $ts ?? time() ); }
// Mocked GitHub release downloads for the updater.
function wp_safe_remote_get( $url, $args = array() ) {
	$GLOBALS['T']['http'][] = 'SAFE ' . $url;
	$name = basename( parse_url( $url, PHP_URL_PATH ) );
	if ( isset( $GLOBALS['T']['release'][ $name ] ) ) {
		return array( 'code' => 200, 'body' => $GLOBALS['T']['release'][ $name ] );
	}
	return array( 'code' => 404, 'body' => 'Not Found' );
}

// ---- Mocked HTTP: graph.instagram.com -----------------------------------------
function harness_media() {
	$cdn = 'https://cdn.test/';
	$items = array(
		array( 'id' => '1001', 'media_type' => 'IMAGE', 'media_url' => $cdn . 'src-0.jpg', 'caption' => 'Fresh website launch for a local builder 🚀 #webdesign', 'permalink' => 'https://www.instagram.com/p/AAA1/', 'timestamp' => '2026-12-10T10:00:00+0000' ),
		array( 'id' => '1002', 'media_type' => 'VIDEO', 'media_url' => $cdn . 'video.mp4', 'thumbnail_url' => $cdn . 'src-1.jpg', 'caption' => 'Behind the scenes reel', 'permalink' => 'https://www.instagram.com/reel/AAA2/' ),
		array( 'id' => '1003', 'media_type' => 'CAROUSEL_ALBUM', 'caption' => 'Carousel with no media_url <script>alert(1)</script> "quotes" & ampersands', 'permalink' => 'https://www.instagram.com/p/AAA3/' ),
		array( 'id' => '1004', 'media_type' => 'VIDEO', 'media_url' => $cdn . 'v.mp4', 'caption' => 'Video with no thumbnail: should be skipped', 'permalink' => 'https://www.instagram.com/reel/AAA4/' ),
	);
	for ( $i = 3; $i < 12; $i++ ) {
		$items[] = array( 'id' => (string) ( 1002 + $i ), 'media_type' => $i % 4 ? 'IMAGE' : 'CAROUSEL_ALBUM', 'media_url' => $cdn . 'src-' . $i . '.jpg', 'caption' => $i % 5 ? 'Post number ' . $i . ' with a slightly longer caption about SEO, websites and growing a business online in south London.' : '', 'permalink' => 'https://www.instagram.com/p/X' . $i . '/' );
	}
	if ( 'b' === $GLOBALS['T']['media_set'] ) {
		array_unshift( $items, array( 'id' => '2000', 'media_type' => 'IMAGE', 'media_url' => $cdn . 'src-11.jpg', 'caption' => 'Brand new post', 'permalink' => 'https://www.instagram.com/p/NEW/' ) );
	}
	return $items;
}

function wp_remote_get( $url, $args = array() ) {
	$GLOBALS['T']['http'][] = $url;
	$p = parse_url( $url );
	parse_str( $p['query'] ?? '', $q );
	if ( 'temp' === $GLOBALS['T']['api_mode'] ) {
		return array( 'code' => 500, 'body' => json_encode( array( 'error' => array( 'message' => 'An unexpected error has occurred. Please retry your request later.', 'type' => 'OAuthException', 'code' => 2 ) ) ) );
	}
	if ( 'error' === $GLOBALS['T']['api_mode'] ) {
		return array( 'code' => 400, 'body' => json_encode( array( 'error' => array( 'message' => 'Error validating access token: Session has expired.', 'type' => 'OAuthException', 'code' => 190 ) ) ) );
	}
	if ( 'graph.facebook.com' === $p['host'] ) {
		return harness_facebook( $p['path'], $q );
	}
	if ( 'graph.instagram.com' !== $p['host'] ) {
		return new WP_Error( 'http', 'unexpected host ' . $p['host'] );
	}
	$path = $p['path'];
	if ( '/me' === $path ) {
		$body = array( 'user_id' => '178', 'username' => 'masterplandigitaluk', 'name' => 'Masterplan Digital', 'profile_picture_url' => 'https://cdn.test/src-avatar.jpg', 'account_type' => 'BUSINESS' );
	} elseif ( '/me/media' === $path ) {
		$body = array( 'data' => array_slice( harness_media(), 0, (int) $q['limit'] ) );
	} elseif ( preg_match( '#^/(\d+)/children$#', $path ) ) {
		$body = array( 'data' => array( array( 'id' => '9', 'media_type' => 'IMAGE', 'media_url' => 'https://cdn.test/src-2.jpg' ) ) );
	} elseif ( '/refresh_access_token' === $path ) {
		$body = array( 'access_token' => 'IGAArefreshed', 'token_type' => 'bearer', 'expires_in' => 5184000 );
	} else {
		$body = array( 'error' => array( 'message' => 'Unknown path ' . $path, 'code' => 100 ) );
	}
	return array( 'code' => 200, 'body' => json_encode( $body ) );
}
// Unified Login (graph.facebook.com): account found via /me/assigned_instagram_accounts, or via a Page.
function harness_facebook( $path, $q ) {
	$ig = '17841400000000001';
	if ( 'error190' === $GLOBALS['T']['api_mode'] ) {
		return array( 'code' => 400, 'body' => json_encode( array( 'error' => array( 'message' => 'Error validating access token: The session has been invalidated.', 'type' => 'OAuthException', 'code' => 190 ) ) ) );
	}
	if ( '/me/assigned_instagram_accounts' === $path ) {
		$mode = $GLOBALS['T']['fb_assigned'];
		if ( 'error' === $mode ) {
			return array( 'code' => 400, 'body' => json_encode( array( 'error' => array( 'message' => 'Unsupported get request.', 'code' => 100 ) ) ) );
		}
		return array( 'code' => 200, 'body' => json_encode( array( 'data' => 'yes' === $mode ? array( array( 'id' => $ig ) ) : array() ) ) );
	}
	if ( '/me/accounts' === $path ) {
		$data = 'none' === $GLOBALS['T']['fb_assigned'] ? array( array( 'id' => '55' ) ) : array( array( 'id' => '55', 'instagram_business_account' => array( 'id' => $ig ) ) );
		return array( 'code' => 200, 'body' => json_encode( array( 'data' => $data ) ) );
	}
	if ( '/' . $ig === $path ) {
		return array( 'code' => 200, 'body' => json_encode( array( 'id' => $ig, 'username' => 'masterplandigitaluk', 'name' => 'Masterplan Digital', 'profile_picture_url' => 'https://cdn.test/src-avatar.jpg' ) ) );
	}
	if ( '/' . $ig . '/media' === $path ) {
		return array( 'code' => 200, 'body' => json_encode( array( 'data' => array_slice( harness_media(), 0, (int) $q['limit'] ) ) ) );
	}
	if ( preg_match( '#^/(\d+)/children$#', $path ) ) {
		return array( 'code' => 200, 'body' => json_encode( array( 'data' => array( array( 'id' => '9', 'media_type' => 'IMAGE', 'media_url' => 'https://cdn.test/src-2.jpg' ) ) ) ) );
	}
	return array( 'code' => 400, 'body' => json_encode( array( 'error' => array( 'message' => 'Unknown path ' . $path, 'code' => 100 ) ) ) );
}
function wp_remote_retrieve_response_code( $r ) { return $r['code']; }
function wp_remote_retrieve_body( $r ) { return $r['body']; }

function download_url( $url, $timeout = 300 ) {
	$GLOBALS['T']['http'][] = 'DL ' . $url;
	$src = HARNESS_TMP . '/' . basename( parse_url( $url, PHP_URL_PATH ) );
	if ( ! is_file( $src ) ) return new WP_Error( 'dl', 'not found' );
	$tmp = tempnam( sys_get_temp_dir(), 'dl' );
	copy( $src, $tmp );
	return $tmp;
}

// ---- GD image editor -------------------------------------------------------------
class Harness_Editor {
	private $im;
	function __construct( $f ) { $this->im = imagecreatefromstring( file_get_contents( $f ) ); }
	function get_size() { return array( 'width' => imagesx( $this->im ), 'height' => imagesy( $this->im ) ); }
	function resize( $mw, $mh, $crop ) { $w = imagesx( $this->im ); $h = imagesy( $this->im ); $r = min( $mw / $w, $mh / $h ); $this->im = imagescale( $this->im, (int) round( $w * $r ), (int) round( $h * $r ) ); return true; }
	private $q = 90;
	function set_quality( $q ) { $this->q = $q; }
	function save( $p, $mime ) { 'image/webp' === $mime ? imagewebp( $this->im, $p, $this->q ) : imagejpeg( $this->im, $p, $this->q ); return array( 'path' => $p, 'mime-type' => $mime ); }
}
function wp_image_editor_supports( $a = array() ) { return 'image/webp' !== ( $a['mime_type'] ?? '' ) || function_exists( 'imagewebp' ); }
function wp_schedule_single_event( $t, $h ) { $GLOBALS['T']['single'][] = $h; return true; }
function wp_get_image_editor( $f ) { $i = @imagecreatefromstring( file_get_contents( $f ) ); return $i ? new Harness_Editor( $f ) : new WP_Error( 'img', 'bad image' ); }
