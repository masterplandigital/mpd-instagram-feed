<?php
/**
 * Front-end output: [mpd_instagram_feed] shortcode and the markup the Elementor widget reuses.
 *
 * @package MPDInstagramFeed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Feed markup.
 */
class MPDIF_Render {

	/**
	 * Whether the stylesheet has been printed on this page.
	 *
	 * @var bool
	 */
	private static $css_printed = false;

	/**
	 * Register the shortcode and the carousel script.
	 */
	public static function init() {
		add_shortcode( 'mpd_instagram_feed', array( __CLASS__, 'shortcode' ) );
		wp_register_script(
			'mpdif-carousel',
			MPDIF_URL . 'assets/carousel.js',
			array(),
			MPDIF_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Shortcode, e.g. [mpd_instagram_feed count="8" layout="carousel" columns="4" autoplay="5"].
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$a = shortcode_atts(
			array(
				'count'          => '',
				'layout'         => 'grid',
				'columns'        => 4,
				'columns_tablet' => 3,
				'columns_mobile' => 2,
				'gap'            => 8,
				'radius'         => 0,
				'header'         => 'yes',
				'follow_text'    => 'Follow on Instagram',
				'captions'       => 'yes',
				'arrows'         => 'yes',
				'autoplay'       => 0,
			),
			$atts,
			'mpd_instagram_feed'
		);

		$style = sprintf(
			'--mpdif-cols:%d;--mpdif-cols-tablet:%d;--mpdif-cols-mobile:%d;--mpdif-gap:%dpx;--mpdif-radius:%dpx',
			self::clamp( $a['columns'], 1, 8 ),
			self::clamp( $a['columns_tablet'], 1, 8 ),
			self::clamp( $a['columns_mobile'], 1, 8 ),
			self::clamp( $a['gap'], 0, 60 ),
			self::clamp( $a['radius'], 0, 60 )
		);

		return self::feed(
			array(
				'count'       => $a['count'],
				'layout'      => $a['layout'],
				'header'      => self::truthy( $a['header'] ),
				'follow_text' => $a['follow_text'],
				'captions'    => self::truthy( $a['captions'] ),
				'arrows'      => self::truthy( $a['arrows'] ),
				'autoplay'    => $a['autoplay'],
				'class'       => 'mpdif--sc',
				'style'       => $style,
			)
		);
	}

	/**
	 * Shared markup for the shortcode and the Elementor widget.
	 *
	 * @param array $args Options.
	 * @return string
	 */
	public static function feed( array $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'count'       => '',
				'layout'      => 'grid',
				'header'      => true,
				'follow_text' => 'Follow on Instagram',
				'captions'    => true,
				'arrows'      => true,
				'autoplay'    => 0,
				'class'       => '',
				'style'       => '',
			)
		);

		$data  = MPDIF_Feed::data();
		$items = MPDIF_Feed::visible_items();

		if ( ! $items ) {
			return self::empty_notice( $data );
		}

		$count = (int) $args['count'];
		if ( $count > 0 ) {
			$items = array_slice( $items, 0, $count );
		}

		$carousel = 'carousel' === $args['layout'];
		$autoplay = $carousel ? self::clamp( $args['autoplay'], 0, 30 ) : 0;
		$username = (string) $data['profile']['username'];
		$profile  = '' !== $username ? 'https://www.instagram.com/' . rawurlencode( $username ) . '/' : '';
		$classes  = trim( 'mpdif ' . ( $carousel ? 'mpdif--carousel ' : '' ) . $args['class'] );

		if ( $carousel ) {
			wp_enqueue_script( 'mpdif-carousel' );
		}

		$out  = self::css();
		$out .= '<div class="' . esc_attr( $classes ) . '"' . ( $args['style'] ? ' style="' . esc_attr( $args['style'] ) . '"' : '' ) . '>';

		if ( $args['header'] && '' !== $username ) {
			$out .= self::header( $data['profile'], $profile, (string) $args['follow_text'] );
		}

		if ( $carousel ) {
			$out .= '<div class="mpdif__carousel" role="region" aria-roledescription="carousel" aria-label="Instagram posts"' . ( $autoplay ? ' data-autoplay="' . (int) $autoplay . '"' : '' ) . '>';
			if ( $args['arrows'] ) {
				$out .= '<button type="button" class="mpdif__nav mpdif__nav--prev" aria-label="Previous posts" disabled>' . self::icon( 'prev' ) . '</button>';
			}
		}

		$out .= '<ul class="mpdif__grid' . ( $carousel ? ' mpdif__track' : '' ) . '" role="list">';
		foreach ( $items as $item ) {
			$out .= self::item( $item, $username, (bool) $args['captions'] );
		}
		$out .= '</ul>';

		if ( $carousel ) {
			if ( $args['arrows'] ) {
				$out .= '<button type="button" class="mpdif__nav mpdif__nav--next" aria-label="Next posts">' . self::icon( 'next' ) . '</button>';
			}
			if ( $autoplay ) {
				$out .= '<button type="button" class="mpdif__pause" aria-pressed="false" aria-label="Pause automatic scrolling">' . self::icon( 'pause' ) . self::icon( 'play' ) . '</button>';
			}
			$out .= '</div>';
		}

		$out .= '</div>';
		return $out;
	}

	/**
	 * Hint for admins when there is nothing to show. Visitors see nothing.
	 *
	 * @param array $data Feed data.
	 * @return string
	 */
	private static function empty_notice( $data ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return '';
		}
		if ( ! MPDIF_Feed::token() ) {
			$msg = 'Instagram feed: no account connected yet. Go to Settings › Instagram Feed.';
		} elseif ( $data['items'] ) {
			$msg = 'Instagram feed: every cached post is hidden. Unhide some in Settings › Instagram Feed.';
		} else {
			$msg = 'Instagram feed: no posts cached yet. Use "Refresh feed now" in Settings › Instagram Feed.';
		}
		if ( $data['error'] ) {
			$msg .= ' Last error: ' . $data['error'];
		}
		return '<p class="mpdif-notice" style="padding:12px;border:1px dashed #c00;font-size:14px">' . esc_html( $msg ) . '</p>';
	}

	/**
	 * Profile header with follow button.
	 *
	 * @param array  $prof        Profile.
	 * @param string $profile_url Profile URL.
	 * @param string $follow_text Button text.
	 * @return string
	 */
	private static function header( $prof, $profile_url, $follow_text ) {
		$new_tab = '<span class="mpdif-sr"> (opens in a new tab)</span>';

		$out  = '<div class="mpdif__header">';
		$out .= '<a class="mpdif__profile" href="' . esc_url( $profile_url ) . '" target="_blank" rel="noopener">';
		if ( ! empty( $prof['avatar'] ) ) {
			$out .= '<img class="mpdif__avatar" src="' . esc_url( $prof['avatar'] ) . '" width="48" height="48" alt="" loading="lazy" decoding="async">';
		}
		$out .= '<span class="mpdif__handle">@' . esc_html( $prof['username'] ) . '</span>' . $new_tab . '</a>';
		if ( '' !== trim( $follow_text ) ) {
			$out .= '<a class="mpdif__follow" href="' . esc_url( $profile_url ) . '" target="_blank" rel="noopener">' . esc_html( $follow_text ) . $new_tab . '</a>';
		}
		$out .= '</div>';
		return $out;
	}

	/**
	 * One post.
	 *
	 * @param array  $item     Post.
	 * @param string $username Account username.
	 * @param bool   $captions Show caption on hover.
	 * @return string
	 */
	private static function item( $item, $username, $captions ) {
		$caption = trim( wp_strip_all_tags( $item['caption'] ) );
		$alt     = '' !== $caption ? wp_trim_words( $caption, 14, '…' ) : ( '' !== $username ? 'Instagram post by @' . $username : 'Instagram post' );
		$size    = $item['w'] ? ' width="' . (int) $item['w'] . '" height="' . (int) $item['h'] . '"' : '';

		$out  = '<li class="mpdif__item mpdif__item--' . esc_attr( strtolower( $item['type'] ) ) . '">';
		$out .= '<a class="mpdif__link" href="' . esc_url( $item['permalink'] ) . '" target="_blank" rel="noopener">';
		$out .= '<img class="mpdif__img" src="' . esc_url( $item['src'] ) . '"' . $size . ' alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async">';
		if ( 'CAROUSEL_ALBUM' === $item['type'] ) {
			$out .= '<span class="mpdif__badge" aria-hidden="true">' . self::icon( 'album' ) . '</span>';
		} elseif ( 'VIDEO' === $item['type'] ) {
			$out .= '<span class="mpdif__badge" aria-hidden="true">' . self::icon( 'play' ) . '</span>';
		}
		if ( $captions && '' !== $caption ) {
			$out .= '<span class="mpdif__overlay" aria-hidden="true"><span class="mpdif__caption">' . esc_html( wp_trim_words( $caption, 30, '…' ) ) . '</span></span>';
		}
		$out .= '<span class="mpdif-sr">View on Instagram (opens in a new tab)</span>';
		$out .= '</a></li>';
		return $out;
	}

	/**
	 * Inline SVG icons (fixed markup, no user input).
	 *
	 * @param string $name Icon name.
	 * @return string
	 */
	private static function icon( $name ) {
		$paths = array(
			'album' => '<rect x="7" y="3" width="14" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M3 7v12a2 2 0 0 0 2 2h12" fill="none" stroke="currentColor" stroke-width="2"/>',
			'play'  => '<path d="M8 5v14l11-7z" fill="currentColor"/>',
			'pause' => '<path d="M7 5h3v14H7zM14 5h3v14h-3z" fill="currentColor"/>',
			'prev'  => '<path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>',
			'next'  => '<path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>',
		);
		return '<svg class="mpdif-i mpdif-i--' . esc_attr( $name ) . '" viewBox="0 0 24 24" width="20" height="20" focusable="false">' . $paths[ $name ] . '</svg>';
	}

	/**
	 * Small stylesheet, returned once per page. Inherits fonts and Elementor global colours where present.
	 *
	 * @return string
	 */
	private static function css() {
		if ( self::$css_printed ) {
			return '';
		}
		self::$css_printed = true;

		$css = '
.mpdif{--mpdif-cols:4;--mpdif-c:var(--mpdif-cols);--mpdif-gap:8px;--mpdif-radius:0px;--mpdif-overlay:rgba(0,0,0,.62);--mpdif-btn-bg:var(--e-global-color-primary,#111);--mpdif-btn-color:#fff}
.mpdif__header{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin:0 0 16px}
.mpdif__profile{display:inline-flex;align-items:center;gap:12px;color:inherit;text-decoration:none;font-weight:600}
.mpdif__avatar{width:48px;height:48px;border-radius:50%;object-fit:cover}
.mpdif__follow{display:inline-block;padding:.65em 1.2em;border-radius:999px;background:var(--mpdif-btn-bg);color:var(--mpdif-btn-color);text-decoration:none;font-weight:600;font-size:.95em;line-height:1.2;transition:opacity .2s}
.mpdif__follow:hover{opacity:.85;color:var(--mpdif-btn-color)}
.mpdif__grid{display:grid;grid-template-columns:repeat(var(--mpdif-c),minmax(0,1fr));gap:var(--mpdif-gap);list-style:none;margin:0;padding:0}
.mpdif__item{margin:0;padding:0;list-style:none}
.mpdif__link{position:relative;display:block;aspect-ratio:1/1;overflow:hidden;border-radius:var(--mpdif-radius);background:#eee;color:#fff}
.mpdif__img{display:block;width:100%;height:100%;object-fit:cover;transition:transform .4s ease}
.mpdif__badge{position:absolute;top:8px;right:8px;display:flex;color:#fff;filter:drop-shadow(0 1px 2px rgba(0,0,0,.6))}
.mpdif__overlay{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;padding:14px;background:var(--mpdif-overlay);opacity:0;transition:opacity .25s ease}
.mpdif__caption{font-size:14px;line-height:1.4;text-align:center;display:-webkit-box;-webkit-line-clamp:6;-webkit-box-orient:vertical;overflow:hidden}
.mpdif__link:hover .mpdif__overlay,.mpdif__link:focus-visible .mpdif__overlay{opacity:1}
.mpdif__link:hover .mpdif__img,.mpdif__link:focus-visible .mpdif__img{transform:scale(1.04)}
.mpdif a:focus-visible,.mpdif button:focus-visible{outline:3px solid var(--e-global-color-accent,#2271b1);outline-offset:2px}
.mpdif__carousel{position:relative}
.mpdif--carousel .mpdif__track{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;scroll-behavior:smooth;scrollbar-width:none;overscroll-behavior-x:contain}
.mpdif--carousel .mpdif__track::-webkit-scrollbar{display:none}
.mpdif--carousel .mpdif__item{flex:0 0 calc((100% - (var(--mpdif-c) - 1) * var(--mpdif-gap)) / var(--mpdif-c));scroll-snap-align:start}
.mpdif__nav,.mpdif__pause{position:absolute;z-index:2;display:flex;align-items:center;justify-content:center;padding:0;border:0;border-radius:50%;background:#fff;color:#111;box-shadow:0 2px 8px rgba(0,0,0,.25);cursor:pointer;transition:opacity .2s}
.mpdif__nav{top:50%;width:42px;height:42px;transform:translateY(-50%)}
.mpdif__nav--prev{left:10px}.mpdif__nav--next{right:10px}
.mpdif__nav:disabled{opacity:0;pointer-events:none}
.mpdif__pause{right:10px;bottom:10px;width:32px;height:32px}
.mpdif__pause .mpdif-i{width:16px;height:16px}
.mpdif__pause .mpdif-i--play,.mpdif__pause[aria-pressed="true"] .mpdif-i--pause{display:none}
.mpdif__pause[aria-pressed="true"] .mpdif-i--play{display:block}
.mpdif-sr{position:absolute!important;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
@media (max-width:1024px){.mpdif.mpdif--sc{--mpdif-c:var(--mpdif-cols-tablet,3)}}
@media (max-width:767px){.mpdif.mpdif--sc{--mpdif-c:var(--mpdif-cols-mobile,2)}.mpdif__caption{font-size:12px;-webkit-line-clamp:4}.mpdif__nav{width:36px;height:36px}}
@media (hover:none){.mpdif__overlay{display:none}}
@media (prefers-reduced-motion:reduce){.mpdif__img,.mpdif__overlay{transition:none}.mpdif__link:hover .mpdif__img{transform:none}.mpdif--carousel .mpdif__track{scroll-behavior:auto}}
';
		return '<style id="mpdif-css">' . trim( $css ) . '</style>';
	}

	/**
	 * Clamp a number.
	 *
	 * @param mixed $v   Value.
	 * @param int   $min Minimum.
	 * @param int   $max Maximum.
	 * @return int
	 */
	private static function clamp( $v, $min, $max ) {
		return max( $min, min( $max, (int) $v ) );
	}

	/**
	 * Read a yes/no attribute.
	 *
	 * @param mixed $v Value.
	 * @return bool
	 */
	private static function truthy( $v ) {
		return in_array( strtolower( (string) $v ), array( 'yes', 'true', '1', 'on' ), true );
	}
}
