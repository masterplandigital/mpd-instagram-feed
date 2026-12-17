<?php
/**
 * Settings › Instagram Feed.
 *
 * @package MPDInstagramFeed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin screen and form handlers.
 */
class MPDIF_Admin {

	const SLUG = 'mpd-instagram-feed';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_mpdif_connect', array( __CLASS__, 'handle_connect' ) );
		add_action( 'admin_post_mpdif_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_mpdif_curate', array( __CLASS__, 'handle_curate' ) );
		add_action( 'admin_post_mpdif_refresh', array( __CLASS__, 'handle_refresh' ) );
		add_action( 'admin_post_mpdif_renew', array( __CLASS__, 'handle_renew' ) );
		add_action( 'admin_post_mpdif_disconnect', array( __CLASS__, 'handle_disconnect' ) );
		add_action( 'admin_notices', array( __CLASS__, 'problem_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MPDIF_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Menu entry.
	 */
	public static function menu() {
		add_options_page( 'Instagram Feed', 'Instagram Feed', 'manage_options', self::SLUG, array( __CLASS__, 'page' ) );
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">Settings</a>' );
		return $links;
	}

	/**
	 * Settings page URL.
	 *
	 * @return string
	 */
	private static function url() {
		return admin_url( 'options-general.php?page=' . self::SLUG );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Form handlers
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Stop unless the current user is an administrator. Each handler then checks its own nonce.
	 */
	private static function require_admin() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You are not allowed to do that.', 403 );
		}
	}

	/**
	 * Store a message and go back to the settings page.
	 *
	 * @param string $type   success, error, warning or info.
	 * @param string $text   Message.
	 * @param string $anchor Section to scroll to.
	 */
	private static function done( $type, $text, $anchor = '' ) {
		set_transient( 'mpdif_msg_' . get_current_user_id(), array( $type, $text ), 60 );
		wp_safe_redirect( self::url() . ( $anchor ? '#' . $anchor : '' ) );
		exit;
	}

	/**
	 * Connect / replace token.
	 */
	public static function handle_connect() {
		self::require_admin();
		check_admin_referer( 'mpdif_connect' );
		$token  = isset( $_POST['mpdif_token'] ) ? sanitize_text_field( wp_unslash( $_POST['mpdif_token'] ) ) : '';
		$result = MPDIF_Feed::connect( $token );
		if ( is_wp_error( $result ) ) {
			self::done( 'error', 'Could not connect: ' . $result->get_error_message() );
		}
		$user = isset( $result['username'] ) ? '@' . $result['username'] : 'the account';
		$data = MPDIF_Feed::data();
		if ( $data['error'] ) {
			self::done( 'warning', sprintf( 'Connected to %s, but fetching posts failed: %s', $user, $data['error'] ) );
		}
		self::done( 'success', sprintf( 'Connected to %s and fetched %d posts.', $user, count( $data['items'] ) ) );
	}

	/**
	 * Save settings.
	 */
	public static function handle_save() {
		self::require_admin();
		check_admin_referer( 'mpdif_save' );
		$count = isset( $_POST['mpdif_count'] ) ? absint( $_POST['mpdif_count'] ) : 12;
		$count = max( 1, min( 50, $count ) );
		update_option( 'mpdif_settings', array( 'count' => $count ), false );
		if ( MPDIF_Feed::token() ) {
			delete_transient( MPDIF_Feed::LOCK );
			MPDIF_Feed::refresh();
		}
		self::done( 'success', 'Settings saved.' );
	}

	/**
	 * Save hidden / pinned posts.
	 */
	public static function handle_curate() {
		self::require_admin();
		check_admin_referer( 'mpdif_curate' );
		$hidden = isset( $_POST['mpdif_hide'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['mpdif_hide'] ) ) : array();
		$pinned = isset( $_POST['mpdif_pin'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['mpdif_pin'] ) ) : array();
		MPDIF_Feed::save_curation( $hidden, $pinned );
		self::done( 'success', sprintf( 'Saved: %d pinned, %d hidden.', count( MPDIF_Feed::curation()['pinned'] ), count( MPDIF_Feed::curation()['hidden'] ) ), 'mpdif-posts' );
	}

	/**
	 * Refresh now.
	 */
	public static function handle_refresh() {
		self::require_admin();
		check_admin_referer( 'mpdif_refresh' );
		$r = MPDIF_Feed::refresh();
		if ( is_wp_error( $r ) ) {
			self::done( 'error', 'Refresh failed: ' . $r->get_error_message() );
		}
		self::done( 'success', sprintf( 'Feed refreshed: %d posts.', count( MPDIF_Feed::data()['items'] ) ) );
	}

	/**
	 * Renew token now.
	 */
	public static function handle_renew() {
		self::require_admin();
		check_admin_referer( 'mpdif_renew' );
		$r = MPDIF_Feed::maybe_refresh_token( true );
		if ( is_wp_error( $r ) ) {
			self::done( 'error', 'Token renewal failed: ' . $r->get_error_message() );
		}
		if ( null === $r ) {
			self::done( 'info', 'The token is less than 24 hours old. Instagram only renews tokens after that, and the plugin will do it automatically.' );
		}
		self::done( 'success', 'Token renewed for another 60 days.' );
	}

	/**
	 * Disconnect.
	 */
	public static function handle_disconnect() {
		self::require_admin();
		check_admin_referer( 'mpdif_disconnect' );
		MPDIF_Feed::disconnect();
		self::done( 'success', 'Disconnected. The token, hidden/pinned choices and cached images have been deleted.' );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Notice on other admin screens when something needs fixing
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Warn admins about token or fetch problems.
	 */
	public static function problem_notice() {
		if ( ! current_user_can( 'manage_options' ) || ! MPDIF_Feed::token() ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'settings_page_' . self::SLUG === $screen->id ) {
			return;
		}
		$meta      = MPDIF_Feed::token_meta();
		$data      = MPDIF_Feed::data();
		$days_left = ( (int) $meta['expires'] - time() ) / DAY_IN_SECONDS;

		$problem = '';
		if ( MPDIF_Feed::token_expires() && $meta['error'] && $days_left < 10 ) {
			$problem = sprintf( 'its access token expires in about %d days and could not be renewed automatically.', max( 0, (int) floor( $days_left ) ) );
		} elseif ( $data['error'] && ( time() - (int) $data['updated'] ) > DAY_IN_SECONDS ) {
			$problem = 'it has not been able to fetch new posts for over a day.';
		}
		if ( $problem ) {
			printf(
				'<div class="notice notice-warning"><p><strong>Instagram Feed:</strong> %s <a href="%s">Check settings</a></p></div>',
				esc_html( $problem ),
				esc_url( self::url() )
			);
		}
	}

	/*
	 * ---------------------------------------------------------------------
	 * Settings page
	 * ---------------------------------------------------------------------
	 */

	/**
	 * A one-button form.
	 *
	 * @param string $action  admin-post action (also the nonce action).
	 * @param string $label   Button text.
	 * @param string $classes Button classes.
	 * @param string $confirm Confirmation question.
	 */
	private static function button_form( $action, $label, $classes = 'button', $confirm = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:0 8px 8px 0"';
		if ( $confirm ) {
			echo ' onsubmit="return confirm(\'' . esc_js( $confirm ) . '\')"';
		}
		echo '><input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
		wp_nonce_field( $action );
		echo '<button type="submit" class="' . esc_attr( $classes ) . '">' . esc_html( $label ) . '</button></form>';
	}

	/**
	 * "3 hours ago" / "in 2 days".
	 *
	 * @param int $ts Timestamp.
	 * @return string
	 */
	private static function when( $ts ) {
		if ( ! $ts ) {
			return 'never';
		}
		$diff = human_time_diff( (int) $ts, time() );
		return $ts > time() ? 'in ' . $diff : $diff . ' ago';
	}

	/**
	 * One status table row.
	 *
	 * @param string $label Label.
	 * @param string $value Value (plain text).
	 * @param bool   $bad   Show in red.
	 */
	private static function row( $label, $value, $bad = false ) {
		echo '<tr><th style="width:220px">' . esc_html( $label ) . '</th><td' . ( $bad ? ' style="color:#b32d2e"' : '' ) . '>' . esc_html( $value ) . '</td></tr>';
	}

	/**
	 * The page.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$msg = get_transient( 'mpdif_msg_' . get_current_user_id() );
		delete_transient( 'mpdif_msg_' . get_current_user_id() );

		$connected = (bool) MPDIF_Feed::token();
		$meta      = MPDIF_Feed::token_meta();
		$data      = MPDIF_Feed::data();
		$settings  = MPDIF_Feed::settings();
		$user      = (string) $data['profile']['username'];
		$fmt       = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$post_url  = admin_url( 'admin-post.php' );

		echo '<div class="wrap"><h1>Instagram Feed</h1>';

		if ( is_array( $msg ) ) {
			echo '<div class="notice notice-' . esc_attr( $msg[0] ) . ' is-dismissible"><p>' . esc_html( $msg[1] ) . '</p></div>';
		}

		// Status.
		echo '<h2>Status</h2><table class="widefat striped" style="max-width:760px"><tbody>';
		if ( $connected && '' !== $user ) {
			echo '<tr><th style="width:220px">Account</th><td><a href="' . esc_url( 'https://www.instagram.com/' . rawurlencode( $user ) . '/' ) . '" target="_blank" rel="noopener">@' . esc_html( $user ) . '</a></td></tr>';
		} else {
			self::row( 'Account', $connected ? 'Connected (no profile fetched yet)' : 'Not connected' );
		}
		if ( $connected ) {
			if ( MPDIF_Feed::token_expires() ) {
				self::row( 'Connection', 'Instagram Login (older Meta apps)' );
				self::row( 'Token expires', wp_date( $fmt, (int) $meta['expires'] ) . ' (' . self::when( $meta['expires'] ) . '), renews automatically every few days' );
				self::row( 'Token last renewed', self::when( $meta['refreshed'] ) );
			} else {
				self::row( 'Connection', 'Unified Login (Meta business token)' );
				self::row( 'Token expires', 'Doesn\'t expire. If Meta stops accepting it (for example the app was removed from the business portfolio), the site admin gets an email straight away.' );
			}
			if ( $meta['error'] ) {
				self::row( 'Last renewal error', $meta['error'] . ' (' . self::when( $meta['error_at'] ) . ')', true );
			}
			self::row( 'Posts cached', (string) count( $data['items'] ) );
			self::row( 'Last successful fetch', self::when( $data['updated'] ) );
			self::row( 'Next scheduled fetch', self::when( wp_next_scheduled( 'mpdif_refresh_feed' ) ) . ' (hourly)' );
			if ( $data['error'] ) {
				self::row( 'Last fetch error', $data['error'] . ' (' . self::when( $data['error_at'] ) . ')', true );
			}
		}
		$update = MPDIF_Updater::status();
		self::row( 'Plugin version', MPDIF_VERSION . ( ! empty( $update['manifest']['version'] ) && version_compare( $update['manifest']['version'], MPDIF_VERSION, '>' ) ? ' (version ' . $update['manifest']['version'] . ' is available on the Plugins screen)' : '' ) );
		if ( ! empty( $update['error'] ) ) {
			self::row( 'Update check', $update['error'], true );
		}
		echo '</tbody></table>';

		if ( $connected ) {
			echo '<p style="margin-top:16px">';
			self::button_form( 'mpdif_refresh', 'Refresh feed now', 'button button-primary' );
			if ( MPDIF_Feed::token_expires() ) {
				self::button_form( 'mpdif_renew', 'Renew token now' );
			}
			self::button_form( 'mpdif_disconnect', 'Disconnect', 'button button-link-delete', 'Disconnect Instagram and delete the token, hidden/pinned choices and cached images?' );
			echo '</p>';
		}

		// Hide / pin posts.
		if ( $data['items'] ) {
			self::curation_form( $data['items'], $post_url );
		}

		// Token.
		echo '<h2>' . esc_html( $connected ? 'Replace access token' : 'Connect an account' ) . '</h2>';
		echo '<p style="max-width:760px">Paste the access token generated in the Meta App Dashboard (Instagram use case › Generate token, after adding the account as an Instagram Tester). Both kinds work: tokens from new apps (Unified Login, starting <code>EAA</code>) and from older apps (Instagram Login, starting <code>IGAA</code>). The account must be an Instagram Business or Creator account. The token is stored in the database and is never shown on the website or on this page again.</p>';
		echo '<form method="post" action="' . esc_url( $post_url ) . '"><input type="hidden" name="action" value="mpdif_connect">';
		wp_nonce_field( 'mpdif_connect' );
		echo '<input type="password" name="mpdif_token" class="large-text" style="max-width:760px" autocomplete="off" placeholder="EAA… or IGAA…" required>';
		echo '<p><button type="submit" class="button button-primary">' . esc_html( $connected ? 'Replace token' : 'Connect' ) . '</button></p></form>';

		// Settings.
		echo '<h2>Settings</h2><form method="post" action="' . esc_url( $post_url ) . '"><input type="hidden" name="action" value="mpdif_save">';
		wp_nonce_field( 'mpdif_save' );
		echo '<table class="form-table" role="presentation"><tr><th scope="row"><label for="mpdif_count">Posts to fetch</label></th><td>';
		echo '<input type="number" min="1" max="50" id="mpdif_count" name="mpdif_count" value="' . (int) $settings['count'] . '" class="small-text">';
		echo '<p class="description">The most posts any feed on the site can show. Each widget or shortcode can show fewer. Hidden posts don\'t count towards this.</p></td></tr></table>';
		submit_button( 'Save settings' );
		echo '</form>';

		// Usage.
		echo '<h2>Adding the feed to a page</h2>';
		echo '<p><strong>Elementor:</strong> search the widget panel for <em>Instagram Feed</em>. The Content tab has the layout, number of posts, posts per row and lazy loading; the Style tab has post shape, gap, corners, hover zoom, colours, fonts, header alignment, button and arrow styling.</p>';
		echo '<p><strong>Anywhere else:</strong> use the shortcode</p>';
		echo '<p><code>[mpd_instagram_feed]</code></p>';
		echo '<p><code>[mpd_instagram_feed count="8" columns="4" columns_tablet="3" columns_mobile="2" gap="8" radius="6" ratio="4:5" header_align="center" follow_text="Follow us" button_bg="#0b3d2e" button_color="#ffffff"]</code></p>';
		echo '<p><code>[mpd_instagram_feed layout="carousel" count="12" columns="4" arrows="yes" autoplay="5" arrow_bg="#0b3d2e" arrow_color="#ffffff" zoom="no"]</code></p>';
		echo '<details style="max-width:760px"><summary>All shortcode options</summary><p>';
		echo 'Layout: <code>layout</code> (grid, carousel), <code>count</code>, <code>columns</code>, <code>columns_tablet</code>, <code>columns_mobile</code>, <code>gap</code> (px), <code>radius</code> (px), <code>ratio</code> (1:1, 4:5, 3:4), <code>zoom</code> (yes, no), <code>captions</code> (yes, no), <code>lazy</code> (yes, no: use no for a feed near the top of the page), <code>arrows</code> (yes, no), <code>autoplay</code> (seconds, 0 = off).<br>';
		echo 'Header: <code>header</code> (yes, no), <code>header_align</code> (between, left, center, right), <code>follow_text</code> (empty hides the button), <code>button_radius</code> (px).<br>';
		echo 'Colours (hex such as #0b3d2e, rgb()/rgba(), or an Elementor global such as var(--e-global-color-primary)): <code>overlay</code>, <code>caption_color</code>, <code>handle_color</code>, <code>button_bg</code>, <code>button_color</code>, <code>arrow_bg</code>, <code>arrow_color</code>.';
		echo '</p></details>';
		echo '</div>';
	}

	/**
	 * Grid of cached posts with "Pin to top" and "Hide" boxes.
	 *
	 * @param array  $items    Cached posts.
	 * @param string $post_url admin-post.php URL.
	 */
	private static function curation_form( $items, $post_url ) {
		$cur = MPDIF_Feed::curation();

		echo '<style>.mpdif-adm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px;max-width:1100px;margin:12px 0}.mpdif-adm-card{background:#fff;border:1px solid #dcdcde;border-radius:4px;overflow:hidden}.mpdif-adm-card img{display:block;width:100%;aspect-ratio:1/1;object-fit:cover}.mpdif-adm-card.is-hidden img{opacity:.3}.mpdif-adm-card .mpdif-adm-body{padding:8px;font-size:12px}.mpdif-adm-card .mpdif-adm-cap{min-height:2.8em;line-height:1.4;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;color:#50575e;margin:0 0 6px}.mpdif-adm-card label{display:block;margin:2px 0}.mpdif-adm-tag{display:inline-block;background:#2271b1;color:#fff;border-radius:3px;padding:0 5px;font-size:11px;margin-left:4px}</style>';
		echo '<h2 id="mpdif-posts">Choose which posts show</h2>';
		echo '<p style="max-width:760px">Pinned posts always appear first, even after newer posts push them out of the latest few. Hidden posts never appear on the website.</p>';
		echo '<form method="post" action="' . esc_url( $post_url ) . '"><input type="hidden" name="action" value="mpdif_curate">';
		wp_nonce_field( 'mpdif_curate' );
		echo '<div class="mpdif-adm-grid">';

		foreach ( $items as $item ) {
			$id      = (string) $item['id'];
			$hidden  = in_array( $id, $cur['hidden'], true );
			$pinned  = in_array( $id, $cur['pinned'], true );
			$caption = trim( wp_strip_all_tags( $item['caption'] ) );
			$date    = $item['timestamp'] ? wp_date( get_option( 'date_format' ), strtotime( $item['timestamp'] ) ) : '';
			$type    = array(
				'VIDEO'          => 'Reel',
				'CAROUSEL_ALBUM' => 'Album',
			);

			echo '<div class="mpdif-adm-card' . ( $hidden ? ' is-hidden' : '' ) . '">';
			echo '<a href="' . esc_url( $item['permalink'] ) . '" target="_blank" rel="noopener"><img src="' . esc_url( MPDIF_Feed::local_url( ! empty( $item['src_small'] ) ? $item['src_small'] : $item['src'] ) ) . '" alt="" loading="lazy"></a>';
			echo '<div class="mpdif-adm-body">';
			echo '<p class="mpdif-adm-cap">' . esc_html( '' !== $caption ? wp_trim_words( $caption, 12, '…' ) : '(no caption)' ) . '</p>';
			echo '<div>' . esc_html( $date );
			if ( isset( $type[ $item['type'] ] ) ) {
				echo '<span class="mpdif-adm-tag">' . esc_html( $type[ $item['type'] ] ) . '</span>';
			}
			echo '</div>';
			echo '<label><input type="checkbox" name="mpdif_pin[]" value="' . esc_attr( $id ) . '"' . checked( $pinned, true, false ) . '> Pin to top</label>';
			echo '<label><input type="checkbox" name="mpdif_hide[]" value="' . esc_attr( $id ) . '"' . checked( $hidden, true, false ) . '> Hide</label>';
			echo '</div></div>';
		}

		echo '</div>';
		submit_button( 'Save post choices', 'primary', 'submit', false );
		echo '</form>';
	}
}
