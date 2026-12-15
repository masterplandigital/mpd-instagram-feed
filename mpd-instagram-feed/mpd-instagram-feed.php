<?php
/**
 * Plugin Name:       Masterplan Instagram Feed
 * Description:       Shows an Instagram Business or Creator account's latest posts as a grid or carousel, using Meta's official Instagram API. Tokens renew automatically and images are cached on your own server.
 * Version:           1.3.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Masterplan Digital
 * Author URI:        https://www.masterplandigital.co.uk/
 * Plugin URI:        https://github.com/masterplandigital/mpd-instagram-feed
 * Update URI:        https://github.com/masterplandigital/mpd-instagram-feed
 * License:           GPL-2.0-or-later
 * Text Domain:       mpd-instagram-feed
 *
 * @package MPDInstagramFeed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MPDIF_VERSION', '1.3.0' );
define( 'MPDIF_FILE', __FILE__ );
define( 'MPDIF_DIR', plugin_dir_path( __FILE__ ) );
define( 'MPDIF_URL', plugin_dir_url( __FILE__ ) );

require_once MPDIF_DIR . 'includes/class-mpdif-api.php';
require_once MPDIF_DIR . 'includes/class-mpdif-feed.php';
require_once MPDIF_DIR . 'includes/class-mpdif-render.php';
require_once MPDIF_DIR . 'includes/class-mpdif-admin.php';
require_once MPDIF_DIR . 'includes/class-mpdif-updater.php';

/**
 * Cron schedules: hourly feed refresh, daily token check.
 */
function mpdif_schedule_events() {
	if ( ! wp_next_scheduled( 'mpdif_refresh_feed' ) ) {
		wp_schedule_event( time() + 60, 'hourly', 'mpdif_refresh_feed' );
	}
	if ( ! wp_next_scheduled( 'mpdif_refresh_token' ) ) {
		wp_schedule_event( time() + 300, 'daily', 'mpdif_refresh_token' );
	}
}

/**
 * Activation.
 */
function mpdif_activate() {
	mpdif_schedule_events();
}
register_activation_hook( __FILE__, 'mpdif_activate' );

/**
 * Deactivation.
 */
function mpdif_deactivate() {
	wp_clear_scheduled_hook( 'mpdif_refresh_feed' );
	wp_clear_scheduled_hook( 'mpdif_refresh_token' );
}
register_deactivation_hook( __FILE__, 'mpdif_deactivate' );

// Re-create the schedules if something (a migration, a cron cleaner) removed them.
add_action( 'init', 'mpdif_schedule_events' );

/**
 * After an update, re-fetch once in the background so images are rebuilt in the new format.
 */
function mpdif_maybe_upgrade() {
	if ( get_option( 'mpdif_version' ) === MPDIF_VERSION ) {
		return;
	}
	update_option( 'mpdif_version', MPDIF_VERSION, false );
	if ( MPDIF_Feed::token() ) {
		wp_schedule_single_event( time() + 30, 'mpdif_refresh_feed' );
	}
}
add_action( 'init', 'mpdif_maybe_upgrade' );

add_action( 'mpdif_refresh_feed', array( 'MPDIF_Feed', 'refresh' ) );
add_action( 'mpdif_refresh_token', array( 'MPDIF_Feed', 'maybe_refresh_token' ) );

add_action( 'init', array( 'MPDIF_Render', 'init' ) );

MPDIF_Updater::init();

if ( is_admin() ) {
	MPDIF_Admin::init();
}

/**
 * Elementor widget, only when Elementor is active.
 *
 * @param object $widgets_manager Elementor widgets manager.
 */
function mpdif_register_elementor_widget( $widgets_manager ) {
	require_once MPDIF_DIR . 'includes/class-mpdif-elementor-widget.php';
	$widgets_manager->register( new MPDIF_Elementor_Widget() );
}
add_action( 'elementor/widgets/register', 'mpdif_register_elementor_widget' );
