=== Masterplan Instagram Feed ===
Requires at least: 6.3
Requires PHP: 7.4
Stable tag: 1.3.2
Tested up to: 7.2
License: GPL-2.0-or-later

Developed by Masterplan Digital - https://www.masterplandigital.co.uk/

Shows an Instagram Business or Creator account's latest posts as a grid or carousel, using Meta's official Instagram API. No monthly fees and no third-party widget service.

== What it does ==

* Fetches the latest posts every hour through Meta's official Instagram API. Works with tokens from new Meta apps (Instagram API with Unified Login, graph.facebook.com, tokens starting EAA) and from older apps (Instagram API with Instagram Login, graph.instagram.com, tokens starting IGAA). If Instagram is unavailable, the last good posts stay on the page.
* Unified Login business tokens don't expire. Older Instagram Login tokens are renewed automatically every few days, so they never reach their 60-day expiry. If Meta stops accepting a token, the site admin is emailed straight away. If renewal keeps failing close to expiry, or the feed can't fetch new posts for over a day, the site admin gets an email and a dashboard notice.
* Saves each image in two sizes (640px and 320px), as WebP where the server supports it (JPEG otherwise), in wp-content/uploads/mpd-instagram-feed. Browsers pick the size that fits, and visitors' browsers never contact Instagram. Only images are saved: for Reels and videos the plugin keeps the cover image and links to the video on Instagram. Images of posts that are no longer shown are deleted at the next hourly refresh.
* Lazy loading by default, with a switch to load the first row straight away for a feed near the top of a page. Images have their sizes set, so the page doesn't jump while they load.
* Grid or carousel layout. The carousel swipes on phones, has arrows, optional autoplay with a pause button, and pauses on hover.
* Pin posts to the top (they stay even when newer posts arrive) and hide posts you don't want on the website.
* Elementor widget ("Instagram Feed") with style controls for post shape (square, 4:5, 3:4), gap, corners, hover zoom, overlay and caption colours, fonts, header alignment, follow button and carousel arrows. Also a [mpd_instagram_feed] shortcode with the same options.
* Clears the WP Rocket, LiteSpeed or WP Super Cache page cache only when the visible posts change.
* Signed updates from GitHub: new versions appear on the Plugins screen and in WP Umbrella. Nothing installs on its own.

== Rolling it out to a client site ==

1. The client's Instagram must be a Business or Creator account.
2. In the Masterplan Digital Meta app (Instagram use case), add the client's account as an Instagram Tester. The client accepts the invite on instagram.com in a web browser. Then click Generate token and copy it (Meta shows it only once). One app in Development mode can have up to 50 Instagram Testers.
3. Upload the zip (Plugins > Add New > Upload, or through WP Umbrella) and activate it.
4. Settings > Instagram Feed: paste the token and click Connect.
5. Add the Instagram Feed widget in Elementor, or the shortcode anywhere else.

== Shortcode ==

[mpd_instagram_feed count="8" columns="4" columns_tablet="3" columns_mobile="2" gap="8" radius="6" header="yes" follow_text="Follow us" captions="yes"]

[mpd_instagram_feed layout="carousel" count="12" columns="4" arrows="yes" autoplay="5"]

[mpd_instagram_feed ratio="4:5" header_align="center" button_bg="#0b3d2e" button_color="#ffffff" zoom="no" lazy="no"]

All options are listed on the Settings > Instagram Feed screen.

== Changelog ==

= 1.3.2 =
* Fixed: images could stop showing after an hourly refresh. Background refreshes can run over http even on an https site, and the plugin then saved http image addresses, which browsers block on an https page. Image addresses now always use the site's own scheme, addresses already saved are corrected when the page is shown, and the page cache is cleared when they change.

= 1.3.1 =
* Fixed: a theme's link colours (such as Elementor's site-wide link colour) could override the follow button and handle colours, hiding the button text.
* Header can show the account name above the @handle, with name colour and font controls.
* Follow button: normal and hover colours for background, text and border, border width, corner radius, padding and font. Profile picture size and space below the header are adjustable.
* Caption text sizes are now in rem.

= 1.3.0 =
* Works with Meta's Instagram API with Unified Login, the only setup Meta offers new apps since November 2026 (graph.facebook.com, tokens starting EAA). The plugin finds the Instagram account the token is assigned to, or the one linked to a Facebook Page. Tokens from older Instagram Login apps keep working.
* If Meta says a token is no longer valid, the site admin is emailed straight away instead of after a day.

= 1.2.0 =
* Images saved as WebP (JPEG where the server can't) in two sizes, 640px and 320px, so phones download smaller files.
* "Lazy load images" switch: turn it off for a feed near the top of a page to load the first row straight away.
* New style options: post shape (square, 4:5, 3:4), hover zoom on/off, caption and handle colours, fonts for captions, handle and button, header alignment, button corner radius and padding, carousel arrow colours. Shortcode colour options.
* After updating, images are rebuilt in the background at the next refresh. Older JPEG copies are deleted.

= 1.1.1 =
* Emails the site admin (at most every 3 days) when the feed hasn't been able to fetch new posts for over a day.

= 1.1.0 =
* Carousel layout with arrows, swipe, optional autoplay and a pause button.
* Pin posts to the top and hide posts, from Settings > Instagram Feed.
* Signed updates from GitHub releases.

= 1.0.0 =
* First version: grid feed, Elementor widget, shortcode, automatic token renewal, local image cache.
