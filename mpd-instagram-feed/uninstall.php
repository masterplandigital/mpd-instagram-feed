<?php
/**
 * Clean up when the plugin is deleted from the Plugins screen.
 *
 * @package MPDInstagramFeed
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

foreach ( array( 'mpdif_token', 'mpdif_token_meta', 'mpdif_settings', 'mpdif_feed', 'mpdif_curation', 'mpdif_version' ) as $mpdif_opt ) {
	delete_option( $mpdif_opt );
}
delete_transient( 'mpdif_refresh_lock' );
delete_site_transient( 'mpdif_update_manifest' );
wp_clear_scheduled_hook( 'mpdif_refresh_feed' );
wp_clear_scheduled_hook( 'mpdif_refresh_token' );

$mpdif_uploads = wp_upload_dir( null, false );
$mpdif_dir     = trailingslashit( $mpdif_uploads['basedir'] ) . 'mpd-instagram-feed';
if ( is_dir( $mpdif_dir ) ) {
	foreach ( (array) glob( $mpdif_dir . '/*' ) as $mpdif_file ) { // Cached .webp / .jpg images.
		if ( $mpdif_file && is_file( $mpdif_file ) ) {
			wp_delete_file( $mpdif_file );
		}
	}
	global $wp_filesystem;
	if ( ! $wp_filesystem ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
	}
	if ( $wp_filesystem ) {
		$wp_filesystem->rmdir( $mpdif_dir );
	}
}
