<?php
/**
 * Fetching, caching, hiding / pinning and token upkeep.
 *
 * Options (none autoloaded):
 *   mpdif_token       The long-lived Instagram User access token.
 *   mpdif_token_meta  saved / refreshed / expires timestamps and the last renewal error.
 *   mpdif_settings    Plugin settings (number of posts to fetch).
 *   mpdif_curation    IDs of hidden and pinned posts.
 *   mpdif_feed        Cached profile + posts, with timestamps and the last fetch error.
 *
 * @package MPDInstagramFeed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Feed storage and refresh.
 */
class MPDIF_Feed {

	const IMAGE_MAX   = 640; // Longest side of cached post images, in px.
	const IMAGE_SMALL = 320; // Smaller copy for phones and narrow columns.
	const AVATAR_MAX  = 150;
	const LOCK        = 'mpdif_refresh_lock';

	/*
	 * ---------------------------------------------------------------------
	 * Settings and stored data
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Plugin settings.
	 *
	 * @return array
	 */
	public static function settings() {
		$s = get_option( 'mpdif_settings', array() );
		return wp_parse_args( is_array( $s ) ? $s : array(), array( 'count' => 12 ) );
	}

	/**
	 * Stored token.
	 *
	 * @return string
	 */
	public static function token() {
		return (string) get_option( 'mpdif_token', '' );
	}

	/**
	 * Token timestamps and last renewal error.
	 *
	 * @return array
	 */
	public static function token_meta() {
		$m = get_option( 'mpdif_token_meta', array() );
		return wp_parse_args(
			is_array( $m ) ? $m : array(),
			array(
				'saved'     => 0,
				'refreshed' => 0,
				'expires'   => 0,
				'error'     => '',
				'error_at'  => 0,
				'warned_at' => 0,
				'mode'      => '', // "facebook" (Unified Login, graph.facebook.com) or "instagram" (graph.instagram.com).
				'ig_id'     => '', // Instagram account ID, facebook mode.
			)
		);
	}

	/**
	 * Whether the stored token renews itself every 60 days (Instagram Login) rather than never expiring.
	 *
	 * @return bool
	 */
	public static function token_expires() {
		return 'instagram' === MPDIF_API::mode_for( self::token() );
	}

	/**
	 * API client for the stored token.
	 *
	 * @param string $token Token (defaults to the stored one).
	 * @return MPDIF_API
	 */
	private static function api( $token = null ) {
		return new MPDIF_API( null === $token ? self::token() : $token, self::token_meta()['ig_id'] );
	}

	/**
	 * Cached feed.
	 *
	 * @return array
	 */
	public static function data() {
		$d = get_option( 'mpdif_feed', array() );
		return wp_parse_args(
			is_array( $d ) ? $d : array(),
			array(
				'profile'   => array(
					'username' => '',
					'name'     => '',
					'avatar'   => '',
				),
				'items'     => array(),
				'updated'   => 0, // Last successful fetch.
				'error'     => '',
				'error_at'  => 0,
				'warned_at' => 0, // Last "feed not updating" email.
			)
		);
	}

	/**
	 * Hidden and pinned post IDs.
	 *
	 * @return array array( 'hidden' => string[], 'pinned' => string[] ).
	 */
	public static function curation() {
		$c = get_option( 'mpdif_curation', array() );
		$c = wp_parse_args(
			is_array( $c ) ? $c : array(),
			array(
				'hidden' => array(),
				'pinned' => array(),
			)
		);
		return array(
			'hidden' => self::clean_ids( $c['hidden'] ),
			'pinned' => self::clean_ids( $c['pinned'] ),
		);
	}

	/**
	 * Save hidden and pinned post IDs. A post can't be both: hidden wins.
	 *
	 * @param array $hidden Post IDs to hide.
	 * @param array $pinned Post IDs to pin.
	 */
	public static function save_curation( $hidden, $pinned ) {
		$hidden = self::clean_ids( $hidden );
		$pinned = array_values( array_diff( self::clean_ids( $pinned ), $hidden ) );
		self::update(
			'mpdif_curation',
			array(
				'hidden' => $hidden,
				'pinned' => $pinned,
			)
		);
		self::purge_page_cache();
	}

	/**
	 * Keep only safe ID strings.
	 *
	 * @param mixed $ids IDs.
	 * @return string[]
	 */
	private static function clean_ids( $ids ) {
		$out = array();
		foreach ( (array) $ids as $id ) {
			$id = preg_replace( '/[^0-9A-Za-z_]/', '', (string) $id );
			if ( '' !== $id ) {
				$out[] = $id;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Posts to show on the site: hidden posts removed, pinned posts first.
	 *
	 * @return array
	 */
	public static function visible_items() {
		$cur    = self::curation();
		$pinned = array();
		$rest   = array();
		foreach ( self::data()['items'] as $item ) {
			if ( in_array( $item['id'], $cur['hidden'], true ) ) {
				continue;
			}
			if ( in_array( $item['id'], $cur['pinned'], true ) ) {
				$pinned[] = $item;
			} else {
				$rest[] = $item;
			}
		}
		return array_merge( $pinned, $rest );
	}

	/**
	 * Save an option without autoloading it, so the token never loads on every page.
	 *
	 * @param string $name  Option name.
	 * @param mixed  $value Value.
	 */
	private static function update( $name, $value ) {
		update_option( $name, $value, false );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Connecting and disconnecting
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Validate and store a new token, then fetch the feed straight away.
	 *
	 * @param string $token Access token.
	 * @return array|WP_Error Profile on success.
	 */
	public static function connect( $token ) {
		$token = trim( preg_replace( '/\s+/', '', (string) $token ) );
		if ( '' === $token ) {
			return new WP_Error( 'mpdif_empty', 'Paste an access token first.' );
		}

		$api     = new MPDIF_API( $token );
		$profile = $api->get_profile();
		if ( is_wp_error( $profile ) ) {
			return $profile;
		}

		$now = time();
		self::update( 'mpdif_token', $token );
		self::update(
			'mpdif_token_meta',
			array(
				'saved'     => $now,
				'refreshed' => $now,
				// Instagram Login tokens last 60 days and renewing resets the clock.
				// Unified Login business tokens don't expire by default (0 = no expiry).
				'expires'   => 'instagram' === $api->mode() ? $now + 60 * DAY_IN_SECONDS : 0,
				'error'     => '',
				'error_at'  => 0,
				'warned_at' => 0,
				'mode'      => $api->mode(),
				'ig_id'     => $api->ig_id(),
			)
		);

		delete_transient( self::LOCK );
		self::refresh();

		return $profile;
	}

	/**
	 * Forget the account and delete cached images.
	 */
	public static function disconnect() {
		delete_option( 'mpdif_token' );
		delete_option( 'mpdif_token_meta' );
		delete_option( 'mpdif_feed' );
		delete_option( 'mpdif_curation' );
		delete_transient( self::LOCK );
		self::delete_cache_files();
		self::purge_page_cache();
	}

	/*
	 * ---------------------------------------------------------------------
	 * Feed refresh (hourly cron, "Refresh feed now", after connecting)
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Fetch the latest posts.
	 *
	 * @return true|WP_Error
	 */
	public static function refresh() {
		$token = self::token();
		if ( '' === $token ) {
			return new WP_Error( 'mpdif_no_token', 'No Instagram account is connected.' );
		}
		if ( get_transient( self::LOCK ) ) {
			return new WP_Error( 'mpdif_locked', 'A refresh is already running. Try again in a few minutes.' );
		}
		set_transient( self::LOCK, 1, 5 * MINUTE_IN_SECONDS );

		$result = self::do_refresh( $token );

		delete_transient( self::LOCK );
		return $result;
	}

	/**
	 * The refresh itself.
	 *
	 * @param string $token Access token.
	 * @return true|WP_Error
	 */
	private static function do_refresh( $token ) {
		$api      = self::api( $token );
		$settings = self::settings();
		$old      = self::data();
		$cur      = self::curation();

		// Fetch extra posts to make up for hidden ones, so feeds stay full.
		$limit = min( 50, (int) $settings['count'] + count( $cur['hidden'] ) );

		$profile = $api->get_profile();
		$media   = is_wp_error( $profile ) ? $profile : $api->get_media( $limit );

		if ( is_wp_error( $media ) ) {
			// Keep showing the last good posts; just record what went wrong.
			$now             = time();
			$old['error']    = $media->get_error_message();
			$old['error_at'] = $now;

			// Email the site admin (at most every 3 days) once nothing new has arrived for a day,
			// or straight away if Meta says the token itself is no longer valid (error 190).
			$since   = max( (int) $old['updated'], (int) self::token_meta()['saved'] );
			$invalid = 'mpdif_api_190' === $media->get_error_code();
			if ( ( $invalid || ( $now - $since ) > DAY_IN_SECONDS ) && ( $now - (int) $old['warned_at'] ) > 3 * DAY_IN_SECONDS ) {
				$old['warned_at'] = $now;
				self::send_fetch_warning( $old['error'], $since, $invalid );
			}

			self::update( 'mpdif_feed', $old );
			return $media;
		}

		// Remember the Instagram account ID the client looked up, so it isn't looked up every hour.
		$meta = self::token_meta();
		if ( $api->ig_id() !== $meta['ig_id'] ) {
			$meta['ig_id'] = $api->ig_id();
			self::update( 'mpdif_token_meta', $meta );
		}

		if ( ! function_exists( 'download_url' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$items = array();
		$keep  = array();

		foreach ( $media as $m ) {
			$item = self::build_item( $m, $api );
			if ( ! $item ) {
				continue;
			}
			$items[] = $item;
			$keep    = array_merge( $keep, self::item_files( $item ) );
		}

		// A pinned post stays even after newer posts push it out of the latest few.
		$new_ids = wp_list_pluck( $items, 'id' );
		foreach ( $old['items'] as $item ) {
			if ( in_array( $item['id'], $cur['pinned'], true ) && ! in_array( $item['id'], $new_ids, true ) ) {
				$items[] = $item;
				$keep    = array_merge( $keep, self::item_files( $item ) );
			}
		}

		// Profile picture.
		$prof = array(
			'username' => isset( $profile['username'] ) ? (string) $profile['username'] : '',
			'name'     => isset( $profile['name'] ) ? (string) $profile['name'] : '',
			'avatar'   => '',
		);
		if ( ! empty( $profile['profile_picture_url'] ) ) {
			$cached = self::cache_set( $profile['profile_picture_url'], 'avatar', array( self::AVATAR_MAX ), 7 * DAY_IN_SECONDS );
			if ( $cached ) {
				$prof['avatar'] = $cached['urls'][ self::AVATAR_MAX ];
				$keep           = array_merge( $keep, $cached['files'] );
			}
		}

		self::delete_cache_files( $keep );

		self::update(
			'mpdif_feed',
			array(
				'profile'  => $prof,
				'items'    => $items,
				'updated'  => time(),
				'error'    => '',
				'error_at' => 0,
			)
		);

		// Only clear the page cache when what visitors see actually changed.
		$changed = wp_list_pluck( $old['items'], 'id' ) !== wp_list_pluck( $items, 'id' )
			|| wp_list_pluck( $old['items'], 'src' ) !== wp_list_pluck( $items, 'src' )
			|| $old['profile']['username'] !== $prof['username']
			|| $old['profile']['avatar'] !== $prof['avatar'];
		if ( $changed ) {
			self::purge_page_cache();
			do_action( 'mpdif_feed_changed', $items );
		}

		return true;
	}

	/**
	 * Turn one API media object into what the template needs, caching its image locally.
	 *
	 * @param array     $m   Media object.
	 * @param MPDIF_API $api Client (for carousel children).
	 * @return array|null
	 */
	private static function build_item( array $m, MPDIF_API $api ) {
		if ( empty( $m['id'] ) || empty( $m['permalink'] ) ) {
			return null;
		}

		$type   = isset( $m['media_type'] ) ? (string) $m['media_type'] : 'IMAGE';
		$remote = '';

		if ( 'VIDEO' === $type ) {
			$remote = ! empty( $m['thumbnail_url'] ) ? $m['thumbnail_url'] : '';
		} elseif ( ! empty( $m['media_url'] ) ) {
			$remote = $m['media_url'];
		}

		if ( '' === $remote && 'CAROUSEL_ALBUM' === $type ) {
			$children = $api->get_children( $m['id'] );
			if ( ! is_wp_error( $children ) && ! empty( $children[0] ) ) {
				$c = $children[0];
				if ( isset( $c['media_type'] ) && 'VIDEO' === $c['media_type'] ) {
					$remote = isset( $c['thumbnail_url'] ) ? $c['thumbnail_url'] : '';
				} else {
					$remote = isset( $c['media_url'] ) ? $c['media_url'] : '';
				}
			}
		}

		if ( '' === $remote ) {
			return null; // Nothing we can show (e.g. a video with no thumbnail).
		}

		$id     = preg_replace( '/[^0-9A-Za-z_]/', '', (string) $m['id'] );
		$cached = self::cache_set( $remote, 'post-' . $id, array( self::IMAGE_MAX, self::IMAGE_SMALL ) );

		return array(
			'id'        => $id,
			'type'      => $type,
			'caption'   => isset( $m['caption'] ) ? (string) $m['caption'] : '',
			'permalink' => esc_url_raw( $m['permalink'] ),
			'timestamp' => isset( $m['timestamp'] ) ? (string) $m['timestamp'] : '',
			'src'       => $cached ? $cached['urls'][ self::IMAGE_MAX ] : esc_url_raw( $remote ),
			'src_small' => $cached ? $cached['urls'][ self::IMAGE_SMALL ] : '',
			'w'         => $cached ? $cached['w'] : 0,
			'h'         => $cached ? $cached['h'] : 0,
			'files'     => $cached ? $cached['files'] : array(),
		);
	}

	/**
	 * Cached file names of a post (also understands posts cached by version 1.1).
	 *
	 * @param array $item Post.
	 * @return string[]
	 */
	private static function item_files( $item ) {
		if ( ! empty( $item['files'] ) ) {
			return (array) $item['files'];
		}
		return ! empty( $item['file'] ) ? array( $item['file'] ) : array();
	}

	/*
	 * ---------------------------------------------------------------------
	 * Local image cache (wp-content/uploads/mpd-instagram-feed/)
	 * Instagram's image links expire after a few days, and serving copies
	 * from your own server keeps pages fast and free of Meta requests.
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Cache folder path and URL.
	 *
	 * @return array
	 */
	public static function cache_dir() {
		$u = wp_upload_dir( null, false );
		return array(
			'path' => trailingslashit( $u['basedir'] ) . 'mpd-instagram-feed',
			// Always the site's own scheme. Background jobs (WP-Cron's loopback request) can run over
			// http even on an https site, and an http image address is blocked on an https page.
			'url'  => set_url_scheme( trailingslashit( $u['baseurl'] ) . 'mpd-instagram-feed', self::site_scheme() ),
		);
	}

	/**
	 * The scheme of the site's home URL (https on a secure site), whatever the current request used.
	 *
	 * @return string
	 */
	private static function site_scheme() {
		$scheme = wp_parse_url( home_url(), PHP_URL_SCHEME );
		if ( 'https' === $scheme || 'http' === $scheme ) {
			return $scheme;
		}
		return is_ssl() ? 'https' : 'http';
	}

	/**
	 * Rebuild the address of a cached image from the current cache folder URL, so stored addresses
	 * with the wrong scheme or an old domain (after a site move) still work.
	 *
	 * @param string $url Stored URL.
	 * @return string
	 */
	public static function local_url( $url ) {
		$url = (string) $url;
		$pos = strpos( $url, '/mpd-instagram-feed/' );
		if ( false === $pos || false === strpos( $url, '/uploads/' ) ) {
			return $url; // Not one of ours (for example an Instagram address used as a fallback).
		}
		return self::cache_dir()['url'] . substr( $url, $pos + strlen( '/mpd-instagram-feed' ) );
	}

	/**
	 * Whether this server can save WebP images. Falls back to JPEG when it can't.
	 *
	 * @return bool
	 */
	private static function webp() {
		$ok = function_exists( 'wp_image_editor_supports' ) && wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
		return (bool) apply_filters( 'mpdif_use_webp', $ok );
	}

	/**
	 * Download one image and save it at each size (WebP where supported, otherwise JPEG).
	 * Videos are never downloaded: callers pass a video's cover image.
	 * Existing files are reused unless they are older than $max_age.
	 *
	 * @param string $remote  Image URL.
	 * @param string $base    File name without size or extension, e.g. "post-123".
	 * @param int[]  $sizes   Longest side of each copy, in px.
	 * @param int    $max_age Re-download after this many seconds (0 = never).
	 * @return array|null array( urls => array( size => url ), files => string[], w, h ) with w/h of the first size.
	 */
	private static function cache_set( $remote, $base, array $sizes, $max_age = 0 ) {
		$dir = self::cache_dir();
		if ( ! wp_mkdir_p( $dir['path'] ) ) {
			return null;
		}
		$ext   = self::webp() ? 'webp' : 'jpg';
		$mime  = 'webp' === $ext ? 'image/webp' : 'image/jpeg';
		$paths = array();
		foreach ( $sizes as $size ) {
			$paths[ $size ] = $dir['path'] . '/' . $base . '-' . $size . '.' . $ext;
		}

		$fresh = true;
		foreach ( $paths as $path ) {
			if ( ! file_exists( $path ) || ( $max_age && ( time() - filemtime( $path ) ) >= $max_age ) ) {
				$fresh = false;
			}
		}
		if ( $fresh ) {
			return self::set_info( $paths, $dir['url'] );
		}

		$tmp = download_url( $remote, 30 );
		if ( is_wp_error( $tmp ) ) {
			return self::set_info( $paths, $dir['url'] ); // Older copies, if there are any.
		}

		foreach ( $paths as $size => $path ) {
			// Each size is made from the original, for the sharpest result.
			$editor = wp_get_image_editor( $tmp );
			if ( is_wp_error( $editor ) ) {
				wp_delete_file( $tmp );
				return null;
			}
			$dims = $editor->get_size();
			if ( $dims['width'] > $size || $dims['height'] > $size ) {
				$editor->resize( $size, $size, false );
			}
			$editor->set_quality( 'webp' === $ext ? 78 : 82 );
			$saved = $editor->save( $path, $mime );
			if ( is_wp_error( $saved ) ) {
				wp_delete_file( $tmp );
				return null;
			}
		}
		wp_delete_file( $tmp );

		return self::set_info( $paths, $dir['url'] );
	}

	/**
	 * URLs, file names and size of a cached set, or null if any file is missing.
	 *
	 * @param array  $paths    Size => file path.
	 * @param string $base_url Cache folder URL.
	 * @return array|null
	 */
	private static function set_info( $paths, $base_url ) {
		$urls  = array();
		$files = array();
		foreach ( $paths as $size => $path ) {
			if ( ! file_exists( $path ) ) {
				return null;
			}
			$files[]       = basename( $path );
			$urls[ $size ] = $base_url . '/' . basename( $path ) . '?v=' . filemtime( $path );
		}
		$dims = wp_getimagesize( reset( $paths ) );
		return array(
			'urls'  => $urls,
			'files' => $files,
			'w'     => $dims ? (int) $dims[0] : 0,
			'h'     => $dims ? (int) $dims[1] : 0,
		);
	}

	/**
	 * Delete cached images, except the ones named in $keep.
	 *
	 * @param string[] $keep File names to keep.
	 */
	private static function delete_cache_files( array $keep = array() ) {
		$dir = self::cache_dir();
		if ( ! is_dir( $dir['path'] ) ) {
			return;
		}
		foreach ( (array) glob( $dir['path'] . '/*' ) as $f ) {
			if ( $f && is_file( $f ) && preg_match( '/\.(jpe?g|webp)$/i', $f ) && ! in_array( basename( $f ), $keep, true ) ) {
				wp_delete_file( $f );
			}
		}
	}

	/**
	 * Clear full-page caches so visitors see the change.
	 */
	public static function purge_page_cache() {
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain(); // WP Rocket.
		}
		do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own purge hook (does nothing if not installed).
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache(); // WP Super Cache.
		}
	}

	/*
	 * ---------------------------------------------------------------------
	 * Token upkeep (daily cron)
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Renew the token every few days so it never reaches its 60-day expiry.
	 * Instagram only renews tokens that are at least 24 hours old and still valid.
	 *
	 * @param bool $force Renew now if Instagram allows it.
	 * @return true|null|WP_Error Null when not due.
	 */
	public static function maybe_refresh_token( $force = false ) {
		$token = self::token();
		if ( '' === $token || ! self::token_expires() ) {
			return null; // Unified Login business tokens don't expire and have nothing to renew.
		}
		$meta      = self::token_meta();
		$now       = time();
		$age       = $now - (int) $meta['refreshed'];
		$days_left = ( (int) $meta['expires'] - $now ) / DAY_IN_SECONDS;

		if ( $age < DAY_IN_SECONDS ) {
			return null; // Too new for Instagram to renew.
		}
		if ( ! $force && $age < 5 * DAY_IN_SECONDS && $days_left > 14 ) {
			return null; // Not due yet.
		}

		$api    = self::api( $token );
		$result = $api->refresh_token();

		if ( is_wp_error( $result ) ) {
			$meta['error']    = $result->get_error_message();
			$meta['error_at'] = $now;

			// Warn the site admin by email (at most every 3 days) when expiry is close.
			if ( $days_left < 10 && ( $now - (int) $meta['warned_at'] ) > 3 * DAY_IN_SECONDS ) {
				$meta['warned_at'] = $now;
				self::send_warning( $result->get_error_message(), $days_left );
			}
			self::update( 'mpdif_token_meta', $meta );
			return $result;
		}

		self::update( 'mpdif_token', $result['access_token'] );
		$meta['refreshed'] = $now;
		$meta['expires']   = $now + (int) $result['expires_in'];
		$meta['error']     = '';
		$meta['error_at']  = 0;
		$meta['warned_at'] = 0;
		self::update( 'mpdif_token_meta', $meta );

		return true;
	}

	/**
	 * Email the site admin that the feed has stopped updating.
	 *
	 * @param string $error   Error message.
	 * @param int    $since   Last successful fetch (or when the account was connected).
	 * @param bool   $invalid Meta says the token is no longer valid.
	 */
	private static function send_fetch_warning( $error, $since, $invalid = false ) {
		$fix = $invalid
			? "Meta says the access token is no longer valid (for example the app was removed from the business portfolio, the Instagram password changed, or the tester invite was removed). Generate a new token in the Meta App Dashboard and paste it into Settings > Instagram Feed:\n"
			: "Check the status and try \"Refresh feed now\" in Settings > Instagram Feed:\n";
		wp_mail(
			get_option( 'admin_email' ),
			sprintf( '[%s] Instagram feed is not updating', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
			sprintf(
				"The Instagram feed on %s has not been able to fetch new posts since %s. Visitors still see the last posts it fetched.\n\nError from Instagram: %s\n\n%s%s",
				home_url(),
				$since ? wp_date( 'j F Y, H:i', $since ) : 'it was connected',
				$error,
				$fix,
				admin_url( 'options-general.php?page=mpd-instagram-feed' )
			)
		);
	}

	/**
	 * Email the site admin that the token could not be renewed.
	 *
	 * @param string $error     Error message.
	 * @param float  $days_left Days until expiry.
	 */
	private static function send_warning( $error, $days_left ) {
		wp_mail(
			get_option( 'admin_email' ),
			sprintf( '[%s] Instagram feed token needs attention', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
			sprintf(
				"The Instagram feed on %s could not renew its access token.\n\nError: %s\n\nThe token expires in about %d days. After that the feed will stop updating (the last posts stay on the page).\n\nTo fix it, generate a new token in the Meta App Dashboard and paste it into Settings > Instagram Feed:\n%s",
				home_url(),
				$error,
				max( 0, (int) floor( $days_left ) ),
				admin_url( 'options-general.php?page=mpd-instagram-feed' )
			)
		);
	}
}
