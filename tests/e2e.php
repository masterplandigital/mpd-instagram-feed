<?php
// Real-WordPress tests: run tests/setup-wp.sh first, then php tests/e2e.php. Exit code 0 = all passed.
// Uses the latest WordPress and Elementor, with Instagram mocked by tests/fixtures/mock-instagram.php.

$_SERVER['HTTP_HOST']   = '127.0.0.1:8899';
$_SERVER['REQUEST_URI'] = '/';
require ( getenv( 'WP_DIR' ) ? getenv( 'WP_DIR' ) : dirname( __DIR__ ) . '/wp' ) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/template.php'; // submit_button() for the settings page.

$fails = 0;
function check( $cond, $label ) {
	global $fails;
	echo ( $cond ? 'PASS ' : 'FAIL ' ) . $label . "\n";
	if ( ! $cond ) {
		$fails++;
	}
}
function attempt( $label, $fn ) {
	try {
		return $fn();
	} catch ( Throwable $e ) {
		check( false, $label . ': ' . get_class( $e ) . ': ' . $e->getMessage() );
		return null;
	}
}

$log = WP_CONTENT_DIR . '/debug.log';
if ( file_exists( $log ) ) {
	unlink( $log );
}

echo 'WordPress ' . get_bloginfo( 'version' ) . ', Elementor ' . ( defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : 'not loaded' ) . ', PHP ' . PHP_VERSION . "\n";
check( is_plugin_active( 'mpd-instagram-feed/mpd-instagram-feed.php' ) && class_exists( 'MPDIF_Feed' ), 'plugin active and loaded' );
check( defined( 'ELEMENTOR_VERSION' ), 'Elementor active' );
check( (bool) wp_next_scheduled( 'mpdif_refresh_feed' ) && (bool) wp_next_scheduled( 'mpdif_refresh_token' ), 'cron events scheduled' );
check( wp_script_is( 'mpdif-carousel', 'registered' ), 'carousel script registered' );

echo "== Connect, fetch and cache with WordPress's own HTTP and image code\n";
delete_option( 'mpdif_mock_mode' );
MPDIF_Feed::disconnect();
$profile = MPDIF_Feed::connect( 'IGAA-mock-token' );
check( ! is_wp_error( $profile ) && 'mock_account' === $profile['username'], 'connect works' );
$data = MPDIF_Feed::data();
check( 12 === count( $data['items'] ), '12 posts cached: ' . count( $data['items'] ) );
$dir   = MPDIF_Feed::cache_dir();
$files = glob( $dir['path'] . '/*' );
$ext   = wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ? 'webp' : 'jpg';
check( 25 === count( $files ), '12 posts x 2 sizes + avatar saved in uploads: ' . count( $files ) );
check( count( $files ) === count( glob( $dir['path'] . '/*.' . $ext ) ), 'all saved as ' . $ext );
$max = 0;
foreach ( $files as $f ) {
	$s   = wp_getimagesize( $f );
	$max = max( $max, $s[0], $s[1] );
}
check( $max > 0 && $max <= 640, 'WordPress image editor resized to <= 640px (max ' . $max . ')' );
check( false !== strpos( $data['items'][4]['src'], 'post-5005-640.' . $ext ) && 'VIDEO' === $data['items'][4]['type'], 'video stored with its thumbnail' );
$total = array_sum( array_map( 'filesize', $files ) );
echo '   cache folder size: ' . round( $total / 1024 ) . " KB\n";

echo "== Old images removed\n";
update_option( 'mpdif_settings', array( 'count' => 9 ), false );
MPDIF_Feed::refresh();
check( 19 === count( glob( $dir['path'] . '/*' ) ), 'lowering to 9 posts leaves 9 x 2 images + avatar' );
update_option( 'mpdif_settings', array( 'count' => 12 ), false );
MPDIF_Feed::refresh();

echo "== Shortcode output\n";
$grid = do_shortcode( '[mpd_instagram_feed count="8" columns="4"]' );
check( 8 === substr_count( $grid, 'class="mpdif__item' ), 'grid shows 8 posts' );
check( false === strpos( $grid, '<b>' ) && false !== strpos( $grid, '&amp;' ), 'caption HTML stripped and escaped' );
check( false === strpos( $grid, 'IGAA' ) && false === strpos( $grid, 'cdn.mock.test' ), 'no token or Instagram URLs on the page' );
check( false !== strpos( $grid, ' 320w, ' ) && false !== strpos( $grid, 'loading="lazy"' ), 'srcset and lazy loading' );
$styled = do_shortcode( '[mpd_instagram_feed ratio="4:5" lazy="no" button_bg="#0b3d2e"]' );
check( false !== strpos( $styled, '--mpdif-ratio:4 / 5' ) && false !== strpos( $styled, 'fetchpriority="high"' ) && false !== strpos( $styled, '--mpdif-btn-bg:#0b3d2e' ), 'styling and eager loading options' );
$car = do_shortcode( '[mpd_instagram_feed layout="carousel" autoplay="5"]' );
check( false !== strpos( $car, 'mpdif__track' ) && false !== strpos( $car, 'data-autoplay="5"' ), 'carousel markup' );
check( wp_script_is( 'mpdif-carousel', 'enqueued' ), 'carousel script enqueued' );

echo "== Elementor widget\n";
attempt(
	'Elementor widget',
	function () {
		$elementor = \Elementor\Plugin::instance();
		$type      = $elementor->widgets_manager->get_widget_types( 'mpdif_instagram_feed' );
		check( $type instanceof MPDIF_Elementor_Widget, 'widget registered with Elementor' );
		$widget = $elementor->elements_manager->create_element_instance(
			array(
				'id'         => 'abc1234',
				'elType'     => 'widget',
				'widgetType' => 'mpdif_instagram_feed',
				'settings'   => array(
					'layout' => 'carousel',
					'count'  => 5,
				),
			)
		);
		ob_start();
		$widget->print_element();
		$html = ob_get_clean();
		check( 5 === substr_count( $html, 'class="mpdif__item' ) && false !== strpos( $html, 'mpdif--el' ), 'widget renders 5 posts as a carousel' );
	}
);

echo "== Admin\n";
wp_set_current_user( 1 );
MPDIF_Feed::save_curation( array( '5001' ), array( '5012' ) );
$vis = wp_list_pluck( MPDIF_Feed::visible_items(), 'id' );
check( '5012' === $vis[0] && ! in_array( '5001', $vis, true ), 'pin and hide work' );
ob_start();
MPDIF_Admin::page();
$page = ob_get_clean();
check( false !== strpos( $page, 'Choose which posts show' ) && false !== strpos( $page, '@mock_account' ), 'settings page renders' );
check( false === strpos( $page, 'IGAA-mock-token' ), 'token not shown on the settings page' );
MPDIF_Feed::save_curation( array(), array() );

echo "== Errors and token renewal\n";
update_option( 'mpdif_mock_mode', 'error', false );
$r = MPDIF_Feed::refresh();
check( is_wp_error( $r ) && 12 === count( MPDIF_Feed::data()['items'] ), 'API error keeps the last posts' );
delete_option( 'mpdif_mock_mode' );
$m              = MPDIF_Feed::token_meta();
$m['refreshed'] = time() - 6 * DAY_IN_SECONDS;
update_option( 'mpdif_token_meta', $m, false );
do_action( 'mpdif_refresh_token' );
check( 'IGAA-mock-renewed' === MPDIF_Feed::token(), 'daily cron renews the token' );
do_action( 'mpdif_refresh_feed' );
check( '' === MPDIF_Feed::data()['error'], 'hourly cron fetches again' );

echo "== Unified Login token\n";
MPDIF_Feed::disconnect();
$profile = MPDIF_Feed::connect( 'EAA-mock-unified' );
check( ! is_wp_error( $profile ) && 'facebook' === MPDIF_Feed::token_meta()['mode'] && 12 === count( MPDIF_Feed::data()['items'] ), 'EAA token connects through graph.facebook.com and fetches posts' );

echo "== Uninstall\n";
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	define( 'WP_UNINSTALL_PLUGIN', 'mpd-instagram-feed/mpd-instagram-feed.php' );
}
include WP_PLUGIN_DIR . '/mpd-instagram-feed/uninstall.php';
check( false === get_option( 'mpdif_token' ) && false === get_option( 'mpdif_feed' ), 'uninstall deletes options' );
check( ! is_dir( $dir['path'] ), 'uninstall deletes the image folder' );

echo "== PHP notices\n";
$notices = file_exists( $log ) ? preg_grep( '#/plugins/mpd-instagram-feed/#', file( $log ) ) : array();
check( ! $notices, 'no PHP warnings or notices from the plugin' );
foreach ( $notices as $n ) {
	echo '   ' . trim( $n ) . "\n";
}

echo $fails ? "\n$fails FAILED\n" : "\nALL PASSED\n";
exit( $fails ? 1 : 0 );
