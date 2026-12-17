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
	 * Post shapes: attribute value => CSS aspect-ratio.
	 */
	const RATIOS = array(
		'1:1' => '1 / 1',
		'4:5' => '4 / 5',
		'3:4' => '3 / 4',
	);

	/**
	 * Header alignment: attribute value => CSS justify-content.
	 */
	const ALIGN = array(
		'between' => 'space-between',
		'left'    => 'flex-start',
		'center'  => 'center',
		'right'   => 'flex-end',
	);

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
	 * Shortcode, e.g. [mpd_instagram_feed count="8" layout="carousel" columns="4" autoplay="5" ratio="4:5"].
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$a = shortcode_atts(
			array(
				'count'              => '',
				'layout'             => 'grid',
				'columns'            => 4,
				'columns_tablet'     => 3,
				'columns_mobile'     => 2,
				'gap'                => 8,
				'radius'             => 0,
				'ratio'              => '1:1',
				'zoom'               => 'yes',
				'lazy'               => 'yes',
				'header'             => 'yes',
				'name'               => 'yes',
				'header_align'       => 'between',
				'follow_text'        => 'Follow on Instagram',
				'captions'           => 'yes',
				'arrows'             => 'yes',
				'autoplay'           => 0,
				'overlay'            => '',
				'caption_color'      => '',
				'handle_color'       => '',
				'button_bg'          => '',
				'button_color'       => '',
				'button_border'      => '',
				'button_bg_hover'    => '',
				'button_color_hover' => '',
				'button_radius'      => '',
				'arrow_bg'           => '',
				'arrow_color'        => '',
			),
			$atts,
			'mpd_instagram_feed'
		);

		$cols = array(
			self::clamp( $a['columns'], 1, 8 ),
			self::clamp( $a['columns_tablet'], 1, 8 ),
			self::clamp( $a['columns_mobile'], 1, 8 ),
		);

		$vars = array(
			'--mpdif-cols'           => $cols[0],
			'--mpdif-cols-tablet'    => $cols[1],
			'--mpdif-cols-mobile'    => $cols[2],
			'--mpdif-gap'            => self::clamp( $a['gap'], 0, 60 ) . 'px',
			'--mpdif-radius'         => self::clamp( $a['radius'], 0, 60 ) . 'px',
			'--mpdif-ratio'          => isset( self::RATIOS[ $a['ratio'] ] ) ? self::RATIOS[ $a['ratio'] ] : '1 / 1',
			'--mpdif-header-justify' => isset( self::ALIGN[ $a['header_align'] ] ) ? self::ALIGN[ $a['header_align'] ] : 'space-between',
		);

		$colours = array(
			'overlay'       => '--mpdif-overlay',
			'caption_color' => '--mpdif-caption-color',
			'handle_color'  => '--mpdif-handle-color',
			'button_bg'     => '--mpdif-btn-bg',
			'button_color'  => '--mpdif-btn-color',
			'button_border' => '--mpdif-btn-border',
			'arrow_bg'      => '--mpdif-arrow-bg',
			'arrow_color'   => '--mpdif-arrow-color',
		);
		foreach ( $colours as $att => $var ) {
			$colour = self::colour( $a[ $att ] );
			if ( '' !== $colour ) {
				$vars[ $var ] = $colour;
			}
		}
		$hover = array(
			'button_bg_hover'    => '--mpdif-btn-bg-hover',
			'button_color_hover' => '--mpdif-btn-color-hover',
		);
		foreach ( $hover as $att => $var ) {
			$colour = self::colour( $a[ $att ] );
			if ( '' !== $colour ) {
				$vars[ $var ] = $colour;
				// A chosen hover colour replaces the default fade.
				$vars['--mpdif-btn-hover-opacity'] = '1';
			}
		}
		if ( '' !== (string) $a['button_radius'] ) {
			$vars['--mpdif-btn-radius'] = self::clamp( $a['button_radius'], 0, 999 ) . 'px';
		}

		$style = '';
		foreach ( $vars as $var => $value ) {
			$style .= $var . ':' . $value . ';';
		}

		return self::feed(
			array(
				'count'       => $a['count'],
				'layout'      => $a['layout'],
				'header'      => self::truthy( $a['header'] ),
				'name'        => self::truthy( $a['name'] ),
				'follow_text' => $a['follow_text'],
				'captions'    => self::truthy( $a['captions'] ),
				'arrows'      => self::truthy( $a['arrows'] ),
				'autoplay'    => $a['autoplay'],
				'zoom'        => self::truthy( $a['zoom'] ),
				'lazy'        => self::truthy( $a['lazy'] ),
				'cols'        => $cols,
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
				'name'        => true,
				'follow_text' => 'Follow on Instagram',
				'captions'    => true,
				'arrows'      => true,
				'autoplay'    => 0,
				'zoom'        => true,
				'lazy'        => true,
				'cols'        => array( 4, 3, 2 ),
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
		$cols     = array_map( 'intval', array_values( (array) $args['cols'] ) ) + array( 4, 3, 2 );
		$classes  = 'mpdif' . ( $carousel ? ' mpdif--carousel' : '' ) . ( $args['zoom'] ? '' : ' mpdif--nozoom' ) . ( $args['class'] ? ' ' . $args['class'] : '' );

		// Image candidates: the browser picks 320px or 640px for the space each post takes up.
		$sizes = sprintf(
			'(max-width: 767px) %1$dvw, (max-width: 1024px) %2$dvw, %3$dpx',
			(int) ceil( 100 / max( 1, $cols[2] ) ),
			(int) ceil( 100 / max( 1, $cols[1] ) ),
			(int) ceil( 1200 / max( 1, $cols[0] ) )
		);
		// With lazy loading off (a feed near the top of a page), the first row loads straight away.
		$eager = $args['lazy'] ? 0 : max( 1, $cols[0] );

		if ( $carousel ) {
			wp_enqueue_script( 'mpdif-carousel' );
		}

		$out  = self::css();
		$out .= '<div class="' . esc_attr( $classes ) . '"' . ( $args['style'] ? ' style="' . esc_attr( $args['style'] ) . '"' : '' ) . '>';

		if ( $args['header'] && '' !== $username ) {
			$out .= self::header( $data['profile'], $profile, (string) $args['follow_text'], ! $args['lazy'], (bool) $args['name'] );
		}

		if ( $carousel ) {
			$out .= '<div class="mpdif__carousel" role="region" aria-roledescription="carousel" aria-label="Instagram posts"' . ( $autoplay ? ' data-autoplay="' . (int) $autoplay . '"' : '' ) . '>';
			if ( $args['arrows'] ) {
				$out .= '<button type="button" class="mpdif__nav mpdif__nav--prev" aria-label="Previous posts" disabled>' . self::icon( 'prev' ) . '</button>';
			}
		}

		$out .= '<ul class="mpdif__grid' . ( $carousel ? ' mpdif__track' : '' ) . '" role="list">';
		foreach ( $items as $i => $item ) {
			$out .= self::item( $item, $username, (bool) $args['captions'], $sizes, $i < $eager, 0 === $i && $eager );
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
	 * @param bool   $eager       Load the avatar straight away.
	 * @param bool   $show_name   Show the account name above the handle.
	 * @return string
	 */
	private static function header( $prof, $profile_url, $follow_text, $eager, $show_name = true ) {
		$new_tab = '<span class="mpdif-sr"> (opens in a new tab)</span>';
		$name    = $show_name && ! empty( $prof['name'] ) ? (string) $prof['name'] : '';

		$out  = '<div class="mpdif__header">';
		$out .= '<a class="mpdif__profile" href="' . esc_url( $profile_url ) . '" target="_blank" rel="noopener">';
		if ( ! empty( $prof['avatar'] ) ) {
			$out .= '<img class="mpdif__avatar' . ( $eager ? ' skip-lazy' : '' ) . '" src="' . esc_url( MPDIF_Feed::local_url( $prof['avatar'] ) ) . '" width="150" height="150" alt=""' . ( $eager ? ' data-no-lazy="1"' : ' loading="lazy"' ) . ' decoding="async">';
		}
		$out .= '<span class="mpdif__names' . ( '' !== $name ? ' mpdif__names--both' : '' ) . '">';
		if ( '' !== $name ) {
			$out .= '<span class="mpdif__name">' . esc_html( $name ) . '</span>';
		}
		$out .= '<span class="mpdif__handle">@' . esc_html( $prof['username'] ) . '</span></span>' . $new_tab . '</a>';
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
	 * @param string $sizes    The img sizes attribute.
	 * @param bool   $eager    Load straight away instead of lazily.
	 * @param bool   $first    First image of an eager feed (gets high fetch priority).
	 * @return string
	 */
	private static function item( $item, $username, $captions, $sizes, $eager, $first ) {
		$caption = trim( wp_strip_all_tags( $item['caption'] ) );
		$alt     = '' !== $caption ? wp_trim_words( $caption, 14, '…' ) : ( '' !== $username ? 'Instagram post by @' . $username : 'Instagram post' );

		$src = MPDIF_Feed::local_url( $item['src'] );
		$img = '<img class="mpdif__img' . ( $eager ? ' skip-lazy' : '' ) . '" src="' . esc_url( $src ) . '"';
		if ( ! empty( $item['src_small'] ) ) {
			$img .= ' srcset="' . esc_attr( esc_url( MPDIF_Feed::local_url( $item['src_small'] ) ) . ' 320w, ' . esc_url( $src ) . ' 640w' ) . '" sizes="' . esc_attr( $sizes ) . '"';
		}
		if ( ! empty( $item['w'] ) ) {
			$img .= ' width="' . (int) $item['w'] . '" height="' . (int) $item['h'] . '"';
		}
		$img .= ' alt="' . esc_attr( $alt ) . '"';
		$img .= $eager ? ' data-no-lazy="1"' . ( $first ? ' fetchpriority="high"' : '' ) : ' loading="lazy"';
		$img .= ' decoding="async">';

		$out  = '<li class="mpdif__item mpdif__item--' . esc_attr( strtolower( $item['type'] ) ) . '">';
		$out .= '<a class="mpdif__link" href="' . esc_url( $item['permalink'] ) . '" target="_blank" rel="noopener">' . $img;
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
	 * Small stylesheet, returned once per page. Every colour, size and shape is a CSS variable,
	 * set by the shortcode attributes or the Elementor widget's controls.
	 * Inherits fonts and Elementor global colours where present.
	 *
	 * @return string
	 */
	private static function css() {
		if ( self::$css_printed ) {
			return '';
		}
		self::$css_printed = true;

		$css = '
.mpdif{--mpdif-cols:4;--mpdif-c:var(--mpdif-cols);--mpdif-gap:8px;--mpdif-radius:0px;--mpdif-ratio:1/1;--mpdif-zoom:1.04;--mpdif-overlay:rgba(0,0,0,.62);--mpdif-caption-color:#fff;--mpdif-name-color:inherit;--mpdif-handle-color:inherit;--mpdif-header-justify:space-between;--mpdif-header-gap:1rem;--mpdif-avatar:48px;--mpdif-btn-bg:var(--e-global-color-primary,#111);--mpdif-btn-color:#fff;--mpdif-btn-border:var(--mpdif-btn-bg);--mpdif-btn-border-width:2px;--mpdif-btn-bg-hover:var(--mpdif-btn-bg);--mpdif-btn-color-hover:var(--mpdif-btn-color);--mpdif-btn-border-hover:var(--mpdif-btn-border);--mpdif-btn-hover-opacity:.85;--mpdif-btn-radius:999px;--mpdif-btn-padding:.75em 1.5em;--mpdif-arrow-bg:#fff;--mpdif-arrow-color:#111}
.mpdif--nozoom{--mpdif-zoom:1}
/* Header: fonts use low-specificity rules so Elementor typography controls win; colours and layout use
   higher specificity so a theme link colour (such as .elementor-kit-1 a) cannot override them. */
.mpdif .mpdif__header{display:flex;flex-wrap:wrap;align-items:center;justify-content:var(--mpdif-header-justify);gap:.75rem 1.25rem;margin:0 0 var(--mpdif-header-gap)}
.mpdif .mpdif__header a.mpdif__profile,.mpdif .mpdif__header a.mpdif__profile:visited,.mpdif .mpdif__header a.mpdif__profile:hover,.mpdif .mpdif__header a.mpdif__profile:focus{display:inline-flex;align-items:center;gap:.75em;color:var(--mpdif-handle-color);text-decoration:none}
.mpdif__names{display:flex;flex-direction:column;gap:.125em}
.mpdif__name{font-weight:600;font-size:1.0625rem;line-height:1.3}
.mpdif__handle{font-weight:600;line-height:1.3}
.mpdif__names--both .mpdif__handle{font-weight:400;font-size:.9375rem}
.mpdif .mpdif__header .mpdif__name{color:var(--mpdif-name-color)}
.mpdif .mpdif__header .mpdif__handle{color:var(--mpdif-handle-color)}
.mpdif .mpdif__header a.mpdif__profile:hover .mpdif__handle{text-decoration:underline;text-underline-offset:.2em}
.mpdif .mpdif__header .mpdif__avatar{width:var(--mpdif-avatar);height:var(--mpdif-avatar);border-radius:50%;object-fit:cover;flex:none}
.mpdif__follow{font-weight:600;font-size:1rem;line-height:1.2}
.mpdif .mpdif__header a.mpdif__follow,.mpdif .mpdif__header a.mpdif__follow:visited{display:inline-block;padding:var(--mpdif-btn-padding);border:var(--mpdif-btn-border-width) solid var(--mpdif-btn-border);border-radius:var(--mpdif-btn-radius);background:var(--mpdif-btn-bg);color:var(--mpdif-btn-color);text-decoration:none;transition:background-color .2s,color .2s,border-color .2s,opacity .2s}
.mpdif .mpdif__header a.mpdif__follow:hover,.mpdif .mpdif__header a.mpdif__follow:focus-visible{background:var(--mpdif-btn-bg-hover);color:var(--mpdif-btn-color-hover);border-color:var(--mpdif-btn-border-hover);opacity:var(--mpdif-btn-hover-opacity)}
.mpdif__grid{display:grid;grid-template-columns:repeat(var(--mpdif-c),minmax(0,1fr));gap:var(--mpdif-gap);list-style:none;margin:0;padding:0}
.mpdif__item{margin:0;padding:0;list-style:none}
.mpdif__link{position:relative;display:block;aspect-ratio:var(--mpdif-ratio);overflow:hidden;border-radius:var(--mpdif-radius);background:#eee;color:#fff}
.mpdif__img{display:block;width:100%;height:100%;object-fit:cover;transition:transform .4s ease}
.mpdif__badge{position:absolute;top:8px;right:8px;display:flex;color:#fff;filter:drop-shadow(0 1px 2px rgba(0,0,0,.6))}
.mpdif__overlay{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;padding:14px;background:var(--mpdif-overlay);color:var(--mpdif-caption-color);opacity:0;transition:opacity .25s ease}
.mpdif__caption{font-size:.875rem;line-height:1.4;text-align:center;display:-webkit-box;-webkit-line-clamp:6;-webkit-box-orient:vertical;overflow:hidden}
.mpdif__link:hover .mpdif__overlay,.mpdif__link:focus-visible .mpdif__overlay{opacity:1}
.mpdif__link:hover .mpdif__img,.mpdif__link:focus-visible .mpdif__img{transform:scale(var(--mpdif-zoom))}
.mpdif a:focus-visible,.mpdif button:focus-visible{outline:3px solid var(--e-global-color-accent,#2271b1);outline-offset:2px}
.mpdif__carousel{position:relative}
.mpdif--carousel .mpdif__track{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;scroll-behavior:smooth;scrollbar-width:none;overscroll-behavior-x:contain}
.mpdif--carousel .mpdif__track::-webkit-scrollbar{display:none}
.mpdif--carousel .mpdif__item{flex:0 0 calc((100% - (var(--mpdif-c) - 1) * var(--mpdif-gap)) / var(--mpdif-c));scroll-snap-align:start}
.mpdif__nav,.mpdif__pause{position:absolute;z-index:2;display:flex;align-items:center;justify-content:center;padding:0;border:0;border-radius:50%;background:var(--mpdif-arrow-bg);color:var(--mpdif-arrow-color);box-shadow:0 2px 8px rgba(0,0,0,.25);cursor:pointer;transition:opacity .2s}
.mpdif__nav{top:50%;width:42px;height:42px;transform:translateY(-50%)}
.mpdif__nav--prev{left:10px}.mpdif__nav--next{right:10px}
.mpdif__nav:disabled{opacity:0;pointer-events:none}
.mpdif__pause{right:10px;bottom:10px;width:32px;height:32px}
.mpdif__pause .mpdif-i{width:16px;height:16px}
.mpdif__pause .mpdif-i--play,.mpdif__pause[aria-pressed="true"] .mpdif-i--pause{display:none}
.mpdif__pause[aria-pressed="true"] .mpdif-i--play{display:block}
.mpdif-sr{position:absolute!important;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
@media (max-width:1024px){.mpdif.mpdif--sc{--mpdif-c:var(--mpdif-cols-tablet,3)}}
@media (max-width:767px){.mpdif.mpdif--sc{--mpdif-c:var(--mpdif-cols-mobile,2)}.mpdif__caption{font-size:.75rem;-webkit-line-clamp:4}.mpdif__nav{width:36px;height:36px}}
@media (hover:none){.mpdif__overlay{display:none}}
@media (prefers-reduced-motion:reduce){.mpdif__img,.mpdif__overlay{transition:none}.mpdif{--mpdif-zoom:1}.mpdif--carousel .mpdif__track{scroll-behavior:auto}}
';
		return '<style id="mpdif-css">' . trim( $css ) . '</style>';
	}

	/**
	 * Accept only plain colour values for shortcode colour attributes (hex, rgb/rgba, hsl/hsla or an Elementor global colour variable).
	 *
	 * @param string $v Value.
	 * @return string Colour, or '' if not a recognised colour.
	 */
	private static function colour( $v ) {
		$v = trim( (string) $v );
		if ( preg_match( '/^#[0-9a-f]{3,8}$/i', $v ) || preg_match( '/^(rgb|hsl)a?\([0-9.,%\s\/]+\)$/i', $v ) || preg_match( '/^var\(--e-global-color-[a-z0-9_-]+\)$/i', $v ) ) {
			return $v;
		}
		return '';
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
