<?php
// Unit tests: php tests/unit.php (needs the gd and sodium extensions). Exit code 0 = all passed.
// Runs the plugin against tests/wp-stubs.php with Instagram, its CDN and GitHub mocked.

// Fresh temp folder with sample images.
$tmp = __DIR__ . '/tmp';
if ( is_dir( $tmp ) ) {
	$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $tmp, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
	foreach ( $it as $f ) {
		$f->isDir() ? rmdir( $f->getPathname() ) : unlink( $f->getPathname() );
	}
}
mkdir( $tmp . '/uploads', 0777, true );
$colours = array( array( 232, 93, 60 ), array( 40, 90, 160 ), array( 30, 140, 110 ), array( 245, 190, 50 ), array( 120, 70, 160 ), array( 20, 20, 20 ), array( 200, 60, 120 ), array( 90, 160, 200 ), array( 160, 120, 80 ), array( 60, 60, 90 ), array( 230, 140, 90 ), array( 100, 180, 90 ) );
foreach ( $colours as $i => $c ) {
	$im = imagecreatetruecolor( 1080, 0 === $i % 3 ? 1350 : 1080 );
	imagefill( $im, 0, 0, imagecolorallocate( $im, $c[0], $c[1], $c[2] ) );
	imagefilledellipse( $im, 540, 540, 480, 480, imagecolorallocate( $im, min( 255, $c[0] + 60 ), min( 255, $c[1] + 60 ), min( 255, $c[2] + 60 ) ) );
	imagefilledrectangle( $im, 100, 900, 980, 1000, imagecolorallocate( $im, 255, 255, 255 ) );
	imagejpeg( $im, "$tmp/src-$i.jpg", 90 );
}
$im = imagecreatetruecolor( 320, 320 );
imagejpeg( $im, "$tmp/src-avatar.jpg" );

// Test signing key for the updater (trusted only because the stub environment is "development").
$kp = sodium_crypto_sign_keypair();
define( 'MPDIF_UPDATE_TEST_KEY', base64_encode( sodium_crypto_sign_publickey( $kp ) ) );

require __DIR__ . '/wp-stubs.php';
require dirname( __DIR__ ) . '/mpd-instagram-feed/mpd-instagram-feed.php';
do_action( 'init' );

$fails = 0;
function check( $cond, $label ) {
	global $fails;
	echo ( $cond ? 'PASS ' : 'FAIL ' ) . $label . "\n";
	if ( ! $cond ) {
		$fails++;
	}
}
$T = &$GLOBALS['T'];
$sc = function ( $atts = array() ) {
	return call_user_func( $GLOBALS['T']['shortcodes']['mpd_instagram_feed'], $atts );
};

echo "== Setup\n";
check( wp_next_scheduled( 'mpdif_refresh_feed' ) && wp_next_scheduled( 'mpdif_refresh_token' ), 'cron events scheduled' );
check( 'registered' === ( $T['scripts']['mpdif-carousel'] ?? '' ), 'carousel script registered, not enqueued' );
check( '' === MPDIF_Render::feed( array() ), 'empty feed renders nothing for visitors' );
$T['can'] = true;
check( false !== strpos( MPDIF_Render::feed( array() ), 'no account connected' ), 'empty feed shows admin hint' );
$T['can'] = false;

echo "== Connect and fetch\n";
$p = MPDIF_Feed::connect( "  IGAAtest\n" );
check( ! is_wp_error( $p ) && 'masterplandigitaluk' === $p['username'], 'connect returns profile' );
check( 'IGAAtest' === get_option( 'mpdif_token' ), 'token trimmed and stored' );
check( false === $T['autoload']['mpdif_token'] && false === $T['autoload']['mpdif_feed'], 'token and feed not autoloaded' );
$d = MPDIF_Feed::data();
check( 11 === count( $d['items'] ), 'items cached (video without thumbnail skipped): ' . count( $d['items'] ) );
check( ! in_array( '1004', wp_list_pluck( $d['items'], 'id' ), true ), 'video without thumbnail skipped' );
check( '1003' === $d['items'][2]['id'] && false !== strpos( $d['items'][2]['src'], 'mpd-instagram-feed/post-1003-640.webp' ), 'carousel image came from children call' );
check( false !== strpos( $d['items'][1]['src'], 'post-1002-640.webp' ), 'video uses thumbnail' );
$files = glob( HARNESS_UPLOADS . '/mpd-instagram-feed/*' );
check( 23 === count( $files ), '11 posts x 2 sizes + avatar on disk: ' . count( $files ) );
check( count( $files ) === count( glob( HARNESS_UPLOADS . '/mpd-instagram-feed/*.webp' ) ), 'all saved as WebP' );
$small = getimagesize( HARNESS_UPLOADS . '/mpd-instagram-feed/post-1001-320.webp' );
check( $small && max( $small[0], $small[1] ) <= 320, 'small copy is 320px' );
check( false !== strpos( $d['items'][0]['src_small'], 'post-1001-320.webp' ), 'small copy URL stored' );
check( ! preg_grep( '/\.mp4/', $T['http'] ), 'videos are never downloaded (only cover images)' );
$max = 0;
foreach ( $files as $f ) {
	$s   = getimagesize( $f );
	$max = max( $max, $s[0], $s[1] );
}
check( $max <= 640, 'images resized to <= 640px (max ' . $max . ')' );
check( 1 === $T['purges'], 'page cache purged after first fetch' );

echo "== Refresh\n";
$T['http'] = array();
check( true === MPDIF_Feed::refresh(), 'refresh ok' );
check( ! preg_grep( '/^DL /', $T['http'] ), 'existing images not downloaded again' );
check( 1 === $T['purges'], 'no purge when posts unchanged' );
$T['media_set'] = 'b';
MPDIF_Feed::refresh();
check( 2 === $T['purges'] && '2000' === MPDIF_Feed::data()['items'][0]['id'], 'new post first, cache purged' );
set_transient( MPDIF_Feed::LOCK, 1 );
check( is_wp_error( MPDIF_Feed::refresh() ), 'lock blocks concurrent refresh' );
delete_transient( MPDIF_Feed::LOCK );
$T['api_mode'] = 'error';
$r = MPDIF_Feed::refresh();
$d = MPDIF_Feed::data();
check( is_wp_error( $r ) && 11 === count( $d['items'] ) && false !== strpos( $d['error'], 'expired' ), 'API error keeps cached posts and records error' );
$T['api_mode'] = 'ok';

echo "== Token renewal\n";
check( null === MPDIF_Feed::maybe_refresh_token(), 'fresh token not renewed (<24h)' );
$m              = MPDIF_Feed::token_meta();
$m['refreshed'] = time() - 6 * DAY_IN_SECONDS;
update_option( 'mpdif_token_meta', $m, false );
check( true === MPDIF_Feed::maybe_refresh_token(), 'token renewed after 5+ days' );
check( 'IGAArefreshed' === MPDIF_Feed::token(), 'new token stored' );
check( abs( MPDIF_Feed::token_meta()['expires'] - ( time() + 5184000 ) ) < 5, 'expiry reset to 60 days' );
$mails0         = count( $T['mail'] );
$T['api_mode']  = 'error';
$m              = MPDIF_Feed::token_meta();
$m['refreshed'] = time() - 55 * DAY_IN_SECONDS;
$m['expires']   = time() + 5 * DAY_IN_SECONDS;
update_option( 'mpdif_token_meta', $m, false );
MPDIF_Feed::maybe_refresh_token();
MPDIF_Feed::maybe_refresh_token();
check( $mails0 + 1 === count( $T['mail'] ), 'one warning email when renewal fails near expiry' );
check( 'IGAArefreshed' === MPDIF_Feed::token(), 'old token kept after failed renewal' );
$T['api_mode'] = 'ok';

echo "== Feed not updating\n";
$mails          = count( $T['mail'] );
$d              = MPDIF_Feed::data();
$d['updated']   = time() - 2 * DAY_IN_SECONDS;
$d['warned_at'] = 0;
update_option( 'mpdif_feed', $d, false );
$m          = MPDIF_Feed::token_meta();
$m['saved'] = time() - 30 * DAY_IN_SECONDS;
update_option( 'mpdif_token_meta', $m, false );
$T['api_mode'] = 'temp';
MPDIF_Feed::refresh();
MPDIF_Feed::refresh();
check( $mails + 1 === count( $T['mail'] ) && false !== strpos( end( $T['mail'] )[1], 'not updating' ), 'one email after a day without new posts (then throttled)' );
$T['api_mode'] = 'ok';
MPDIF_Feed::refresh();
check( 0 === MPDIF_Feed::data()['warned_at'] && '' === MPDIF_Feed::data()['error'], 'successful fetch clears the warning' );
$m          = MPDIF_Feed::token_meta();
$m['saved'] = time();
update_option( 'mpdif_token_meta', $m, false );
$d            = MPDIF_Feed::data();
$d['updated'] = 0;
update_option( 'mpdif_feed', $d, false );
$T['api_mode'] = 'temp';
MPDIF_Feed::refresh();
check( $mails + 1 === count( $T['mail'] ), 'no email when the account was only just connected' );
$T['api_mode'] = 'ok';

echo "== Hide and pin\n";
$T['media_set'] = 'a';
MPDIF_Feed::refresh();
$purges = $T['purges'];
MPDIF_Feed::save_curation( array( '1001', '<bad>' ), array( '1010', '1001' ) );
$cur = MPDIF_Feed::curation();
check( array( '1001', 'bad' ) === $cur['hidden'] && array( '1010' ) === $cur['pinned'], 'IDs cleaned; hidden wins over pinned' );
check( $T['purges'] === $purges + 1, 'saving choices purges page cache' );
$vis = wp_list_pluck( MPDIF_Feed::visible_items(), 'id' );
check( '1010' === $vis[0] && ! in_array( '1001', $vis, true ), 'pinned first, hidden removed' );
$T['http'] = array();
MPDIF_Feed::refresh();
$mu = preg_grep( '#graph.instagram.com/me/media#', $T['http'] );
check( (bool) preg_grep( '/limit=14/', $mu ), 'fetch limit grows by number hidden (12 + 2)' );
// Push the pinned post out of the latest posts: it must stay.
$T['media_set'] = 'b';
update_option( 'mpdif_settings', array( 'count' => 3 ), false );
MPDIF_Feed::save_curation( array(), array( '1010' ) );
MPDIF_Feed::refresh();
$ids = wp_list_pluck( MPDIF_Feed::data()['items'], 'id' );
check( in_array( '1010', $ids, true ) && file_exists( HARNESS_UPLOADS . '/mpd-instagram-feed/post-1010-640.webp' ), 'pinned post kept (with image) after dropping out of latest' );
check( ! file_exists( HARNESS_UPLOADS . '/mpd-instagram-feed/post-1012-640.webp' ) && ! file_exists( HARNESS_UPLOADS . '/mpd-instagram-feed/post-1012-320.webp' ), 'images of posts no longer shown are deleted' );
check( '1010' === MPDIF_Feed::visible_items()[0]['id'], 'kept pinned post still shown first' );
MPDIF_Feed::save_curation( array(), array() );
update_option( 'mpdif_settings', array( 'count' => 12 ), false );
$T['media_set'] = 'a';
MPDIF_Feed::refresh();
MPDIF_Feed::save_curation( array_merge( wp_list_pluck( MPDIF_Feed::data()['items'], 'id' ) ), array() );
$T['can'] = true;
check( false !== strpos( MPDIF_Render::feed( array() ), 'every cached post is hidden' ), 'all hidden: admin hint' );
$T['can'] = false;
MPDIF_Feed::save_curation( array(), array() );

echo "== Grid output\n";
$html = $sc(
	array(
		'count'   => 8,
		'columns' => 4,
		'radius'  => 6,
	)
);
check( 8 === substr_count( $html, 'class="mpdif__item' ), 'count respected' );
check( false === strpos( $html, '<script>' ) && false !== strpos( $html, '&amp; ampersands' ), 'caption HTML stripped and escaped' );
check( false === strpos( $html, 'IGAA' ), 'token never in output' );
check( false !== strpos( $html, '--mpdif-cols:4' ) && false !== strpos( $html, 'mpdif--sc' ), 'shortcode CSS variables' );
check( false !== strpos( $html, 'width="640"' ), 'images have width/height' );
check( false === strpos( $html, 'cdn.test' ), 'no Instagram CDN URLs on the page' );
check( false === strpos( $html, 'class="mpdif__grid mpdif__track' ) && 'registered' === $T['scripts']['mpdif-carousel'], 'grid: no carousel markup or script' );
check( 1 === substr_count( $html . $sc(), 'id="mpdif-css"' ), 'CSS printed once per page' );
file_put_contents( HARNESS_TMP . '/grid.html', $html );

echo "== Carousel output\n";
$car = $sc(
	array(
		'layout'   => 'carousel',
		'count'    => 10,
		'autoplay' => 99,
	)
);
check( false !== strpos( $car, 'mpdif--carousel' ) && false !== strpos( $car, 'mpdif__track' ), 'carousel markup' );
check( false !== strpos( $car, 'aria-roledescription="carousel"' ) && false !== strpos( $car, 'mpdif__nav--prev' ) && false !== strpos( $car, 'mpdif__nav--next' ), 'carousel region and arrows' );
check( false !== strpos( $car, 'data-autoplay="30"' ) && false !== strpos( $car, 'mpdif__pause' ), 'autoplay capped at 30s, pause button present' );
check( 'enqueued' === $T['scripts']['mpdif-carousel'], 'carousel script enqueued' );
$noarrows = $sc(
	array(
		'layout' => 'carousel',
		'arrows' => 'no',
	)
);
check( false === strpos( $noarrows, 'mpdif__nav' ) && false === strpos( $noarrows, 'mpdif__pause' ), 'arrows off, no autoplay: no buttons' );
file_put_contents( HARNESS_TMP . '/carousel.html', $car );

echo "== Signed updates\n";
$ver     = '1.2.0';
$zipname = "mpd-instagram-feed-$ver.zip";
file_put_contents( HARNESS_TMP . "/$zipname", 'fake zip bytes' );
$manifest = array(
	'slug'         => 'mpd-instagram-feed',
	'version'      => $ver,
	'package'      => "https://github.com/masterplandigital/mpd-instagram-feed/releases/download/v$ver/$zipname",
	'sha256'       => hash_file( 'sha256', HARNESS_TMP . "/$zipname" ),
	'requires'     => '6.3',
	'requires_php' => '7.4',
	'tested'       => '7.2',
	'changelog'    => 'Test release',
);
$body                           = json_encode( $manifest );
$T['release']['update.json']     = $body;
$T['release']['update.json.sig'] = base64_encode( sodium_crypto_sign_detached( $body, sodium_crypto_sign_secretkey( $kp ) ) );
$file                            = plugin_basename( MPDIF_FILE );
$u                               = MPDIF_Updater::check( false, array(), $file );
check( is_array( $u ) && $ver === $u['version'] && false === $u['autoupdate'], 'signed release offered as update, not auto-installed' );
check( false === MPDIF_Updater::check( false, array(), 'other/other.php' ), 'other plugins untouched' );
$dl = MPDIF_Updater::verify_download( false, $manifest['package'], null, array( 'plugin' => $file ) );
check( is_string( $dl ) && is_file( $dl ), 'download with matching checksum accepted' );
file_put_contents( HARNESS_TMP . "/$zipname", 'tampered bytes' );
check( is_wp_error( MPDIF_Updater::verify_download( false, $manifest['package'], null, array( 'plugin' => $file ) ) ), 'tampered download refused' );
check( is_wp_error( MPDIF_Updater::verify_download( false, 'https://evil.test/x.zip', null, array( 'plugin' => $file ) ) ), 'download from elsewhere refused' );
delete_site_transient( MPDIF_Updater::CACHE );
$T['release']['update.json.sig'] = base64_encode( sodium_crypto_sign_detached( $body, sodium_crypto_sign_secretkey( sodium_crypto_sign_keypair() ) ) );
check( false === MPDIF_Updater::check( false, array(), $file ), 'release signed by an unknown key ignored' );
delete_site_transient( MPDIF_Updater::CACHE );
$bad            = $manifest;
$bad['package'] = 'https://github.com/someone-else/mpd-instagram-feed/releases/download/v1.2.0/' . $zipname;
$bbody          = json_encode( $bad );
$T['release']['update.json']     = $bbody;
$T['release']['update.json.sig'] = base64_encode( sodium_crypto_sign_detached( $bbody, sodium_crypto_sign_secretkey( $kp ) ) );
check( false === MPDIF_Updater::check( false, array(), $file ), 'signed manifest pointing at another repo ignored' );

echo "== Speed and styling options\n";
$html = $sc( array( 'count' => 8, 'columns' => 4, 'columns_mobile' => 2 ) );
check( false !== strpos( $html, '-320.webp?v=' ) && false !== strpos( $html, ' 320w, ' ) && false !== strpos( $html, ' 640w"' ), 'srcset offers 320px and 640px' );
check( false !== strpos( $html, 'sizes="(max-width: 767px) 50vw, (max-width: 1024px) 34vw, 300px"' ), 'sizes match posts per row' );
check( 8 === substr_count( $html, 'loading="lazy"' ) - ( false !== strpos( $html, 'mpdif__avatar' ) ? 1 : 0 ) && false === strpos( $html, 'fetchpriority' ), 'lazy by default' );
$eager = $sc( array( 'count' => 8, 'columns' => 4, 'lazy' => 'no' ) );
check( 4 === substr_count( $eager, 'class="mpdif__img skip-lazy"' ) && 4 === substr_count( $eager, 'mpdif__img" ' ) && 1 === substr_count( $eager, 'fetchpriority="high"' ), 'lazy off: first row loads straight away, rest lazy' );
check( false !== strpos( $eager, 'mpdif__avatar skip-lazy' ), 'lazy off: avatar not lazy either' );
$styled = $sc(
	array(
		'ratio'         => '4:5',
		'zoom'          => 'no',
		'header_align'  => 'center',
		'button_bg'     => '#0b3d2e',
		'button_color'  => 'rgba(255,255,255,0.9)',
		'arrow_bg'      => 'var(--e-global-color-primary)',
		'caption_color' => 'red;}body{display:none',
		'button_radius' => '4',
	)
);
check( false !== strpos( $styled, '--mpdif-ratio:4 / 5' ) && false !== strpos( $styled, '--mpdif-header-justify:center' ), 'shape and header alignment' );
check( false !== strpos( $styled, 'mpdif--nozoom' ), 'zoom off' );
check( false !== strpos( $styled, '--mpdif-btn-bg:#0b3d2e' ) && false !== strpos( $styled, '--mpdif-btn-color:rgba(255,255,255,0.9)' ) && false !== strpos( $styled, '--mpdif-arrow-bg:var(--e-global-color-primary)' ) && false !== strpos( $styled, '--mpdif-btn-radius:4px' ), 'colours and button radius' );
check( false === strpos( $styled, 'display:none' ) && false === strpos( $styled, '--mpdif-caption-color' ), 'invalid colour ignored (no CSS injection)' );
check( false === strpos( $sc( array( 'ratio' => '16:9' ) ), '16' ), 'unknown shape falls back to square' );

echo "== Header\n";
$hdr = $sc( array( 'count' => 1, 'button_bg_hover' => '#0b1645', 'button_border' => '#0b1645' ) );
check( false !== strpos( $hdr, '<span class="mpdif__name">Masterplan Digital</span><span class="mpdif__handle">@masterplandigitaluk</span>' ) && false !== strpos( $hdr, 'mpdif__names--both' ), 'name shown above handle' );
check( false !== strpos( $hdr, '--mpdif-btn-bg-hover:#0b1645;--mpdif-btn-hover-opacity:1;' ) && false !== strpos( $hdr, '--mpdif-btn-border:#0b1645' ), 'hover and border colours' );
$noname = $sc( array( 'count' => 1, 'name' => 'no' ) );
check( false === strpos( $noname, 'class="mpdif__name"' ) && false === strpos( $noname, 'mpdif__names--both' ), 'name can be turned off' );
check( false === strpos( $hdr . $noname, 'font-size:14px' ) && false === strpos( $hdr . $noname, 'font-size:12px' ), 'no px font sizes in the stylesheet' );

echo "== https image addresses from background jobs\n";
$T['is_ssl'] = false; // An hourly WP-Cron run over an http loopback request.
$T['media_set'] = 'b';
$purges = $T['purges'];
MPDIF_Feed::refresh();
$d = MPDIF_Feed::data();
check( 0 === strpos( $d['items'][0]['src'], 'https://' ) && 0 === strpos( $d['items'][0]['src_small'], 'https://' ) && 0 === strpos( $d['profile']['avatar'], 'https://' ), 'cron run still stores https addresses' );
$T['media_set'] = 'a';
MPDIF_Feed::refresh();
$T['is_ssl'] = true;
$d                       = MPDIF_Feed::data();
$d['items'][0]['src']    = str_replace( 'https://', 'http://', $d['items'][0]['src'] );
$d['items'][0]['src_small'] = str_replace( 'https://', 'http://', $d['items'][0]['src_small'] );
$d['profile']['avatar']  = str_replace( 'https://', 'http://', $d['profile']['avatar'] );
update_option( 'mpdif_feed', $d, false );
$h = $sc( array( 'count' => 2 ) );
check( false === strpos( $h, 'http://example.test' ) && false !== strpos( $h, 'https://example.test/wp-content/uploads/mpd-instagram-feed/' ), 'http addresses saved by 1.3.1 are shown as https' );
$purges = $T['purges'];
MPDIF_Feed::refresh();
check( $T['purges'] === $purges + 1, 'page cache cleared when image addresses change' );

echo "== Upgrade from 1.1 (JPEG) and JPEG fallback\n";
$d             = MPDIF_Feed::data();
$legacy        = $d['items'][0];
$legacy['id']  = '9999';
$legacy['src'] = 'https://example.test/wp-content/uploads/mpd-instagram-feed/post-9999.jpg';
unset( $legacy['src_small'], $legacy['files'] );
$legacy['file'] = 'post-9999.jpg';
copy( HARNESS_TMP . '/src-0.jpg', HARNESS_UPLOADS . '/mpd-instagram-feed/post-9999.jpg' );
copy( HARNESS_TMP . '/src-0.jpg', HARNESS_UPLOADS . '/mpd-instagram-feed/post-1001.jpg' );
$d['items'][] = $legacy;
update_option( 'mpdif_feed', $d, false );
MPDIF_Feed::save_curation( array(), array( '9999' ) );
$h = $sc( array( 'count' => 1 ) );
check( false !== strpos( $h, 'post-9999.jpg' ) && false === strpos( $h, 'srcset' ), 'a 1.1 post (one JPEG, no srcset) still renders' );
MPDIF_Feed::refresh();
check( file_exists( HARNESS_UPLOADS . '/mpd-instagram-feed/post-9999.jpg' ) && ! file_exists( HARNESS_UPLOADS . '/mpd-instagram-feed/post-1001.jpg' ), 'pinned 1.1 image kept, other old JPEGs deleted' );
MPDIF_Feed::save_curation( array(), array() );
MPDIF_Feed::refresh();
check( ! file_exists( HARNESS_UPLOADS . '/mpd-instagram-feed/post-9999.jpg' ), 'unpinned old JPEG deleted' );
delete_option( 'mpdif_version' );
$T['single'] = array();
mpdif_maybe_upgrade();
check( array( 'mpdif_refresh_feed' ) === $T['single'] && MPDIF_VERSION === get_option( 'mpdif_version' ), 'after an update, one background refresh is scheduled' );
mpdif_maybe_upgrade();
check( 1 === count( $T['single'] ), 'only once per version' );
add_filter( 'mpdif_use_webp', '__return_false' );
function __return_false() { return false; }
MPDIF_Feed::disconnect();
MPDIF_Feed::connect( 'IGAAtest' );
check( 23 === count( glob( HARNESS_UPLOADS . '/mpd-instagram-feed/*.jpg' ) ) && ! glob( HARNESS_UPLOADS . '/mpd-instagram-feed/*.webp' ), 'servers without WebP get JPEGs' );
$T['actions']['mpdif_use_webp'] = array();

echo "== Unified Login tokens (graph.facebook.com)\n";
MPDIF_Feed::disconnect();
$T['http'] = array();
$p         = MPDIF_Feed::connect( 'EAAunified' );
$meta      = MPDIF_Feed::token_meta();
check( ! is_wp_error( $p ) && 'masterplandigitaluk' === $p['username'] && 'facebook' === $meta['mode'] && '17841400000000001' === $meta['ig_id'], 'EAA token: account found via assigned_instagram_accounts' );
check( 11 === count( MPDIF_Feed::data()['items'] ) && 0 === $meta['expires'] && ! MPDIF_Feed::token_expires(), 'posts fetched; token marked as not expiring' );
check( ! preg_grep( '#graph\.instagram\.com#', $T['http'] ), 'only graph.facebook.com used' );
$T['http'] = array();
MPDIF_Feed::refresh();
check( ! preg_grep( '#assigned_instagram_accounts#', $T['http'] ) && (bool) preg_grep( '#graph\.facebook\.com/17841400000000001/media#', $T['http'] ), 'account ID remembered; media read from the account' );
$m              = MPDIF_Feed::token_meta();
$m['refreshed'] = time() - 30 * DAY_IN_SECONDS;
update_option( 'mpdif_token_meta', $m, false );
$T['http'] = array();
check( null === MPDIF_Feed::maybe_refresh_token( true ) && ! $T['http'], 'no renewal attempted for business tokens' );
$mails         = count( $T['mail'] );
$T['api_mode'] = 'error190';
MPDIF_Feed::refresh();
check( $mails + 1 === count( $T['mail'] ) && false !== strpos( end( $T['mail'] )[2], 'no longer valid' ), 'invalid token: email straight away, not after a day' );
$T['api_mode'] = 'ok';
MPDIF_Feed::disconnect();
$T['fb_assigned'] = 'error';
$p                = MPDIF_Feed::connect( 'EAApagelinked' );
check( ! is_wp_error( $p ) && '17841400000000001' === MPDIF_Feed::token_meta()['ig_id'], 'Facebook Login token: account found through the Facebook Page' );
MPDIF_Feed::disconnect();
$T['fb_assigned'] = 'none';
$p                = MPDIF_Feed::connect( 'EAAnothing' );
check( is_wp_error( $p ) && '' === MPDIF_Feed::token(), 'token with no Instagram account: clear error, nothing saved' );
$T['fb_assigned'] = 'yes';
MPDIF_Feed::disconnect();
MPDIF_Feed::connect( 'IGAAtest' );
check( 'instagram' === MPDIF_Feed::token_meta()['mode'] && MPDIF_Feed::token_expires(), 'IGAA tokens still use Instagram Login' );

echo "== Disconnect\n";
MPDIF_Feed::connect( 'IGAAtest' );
MPDIF_Feed::save_curation( array( '1001' ), array() );
MPDIF_Feed::disconnect();
check( '' === MPDIF_Feed::token() && ! glob( HARNESS_UPLOADS . '/mpd-instagram-feed/*' ) && ! MPDIF_Feed::curation()['hidden'], 'disconnect removes token, choices and files' );

echo $fails ? "\n$fails FAILED\n" : "\nALL PASSED\n";
exit( $fails ? 1 : 0 );
