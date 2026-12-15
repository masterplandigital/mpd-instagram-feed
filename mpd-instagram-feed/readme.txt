=== Masterplan Instagram Feed ===
Requires at least: 6.3
Requires PHP: 7.4
Stable tag: 1.1.1
Tested up to: 7.2
License: GPL-2.0-or-later

Developed by Masterplan Digital - https://www.masterplandigital.co.uk/

Shows an Instagram Business or Creator account's latest posts as a grid or carousel, using Meta's official Instagram API. No monthly fees and no third-party widget service.

== What it does ==

* Fetches the latest posts every hour through the Instagram API with Instagram Login. If Instagram is unavailable, the last good posts stay on the page.
* Renews the access token automatically every few days, so it never reaches its 60-day expiry. If renewal keeps failing close to expiry, or the feed can't fetch new posts for over a day, the site admin gets an email and a dashboard notice.
* Saves resized copies of the images (640px) in wp-content/uploads/mpd-instagram-feed. Pages load them from your own server, so visitors' browsers never contact Instagram.
* Grid or carousel layout. The carousel swipes on phones, has arrows, optional autoplay with a pause button, and pauses on hover.
* Pin posts to the top (they stay even when newer posts arrive) and hide posts you don't want on the website.
* Elementor widget ("Instagram Feed") and a [mpd_instagram_feed] shortcode.
* Clears the WP Rocket, LiteSpeed or WP Super Cache page cache only when the visible posts change.
* Signed updates from GitHub: new versions appear on the Plugins screen and in WP Umbrella. Nothing installs on its own.

== Rolling it out to a client site ==

1. The client's Instagram must be a Business or Creator account.
2. In the Masterplan Digital Meta app, add the client's account under Instagram > API setup with Instagram business login > Generate access tokens, then generate a token.
3. Upload the zip (Plugins > Add New > Upload, or through WP Umbrella) and activate it.
4. Settings > Instagram Feed: paste the token and click Connect.
5. Add the Instagram Feed widget in Elementor, or the shortcode anywhere else.

== Shortcode ==

[mpd_instagram_feed count="8" columns="4" columns_tablet="3" columns_mobile="2" gap="8" radius="6" header="yes" follow_text="Follow us" captions="yes"]

[mpd_instagram_feed layout="carousel" count="12" columns="4" arrows="yes" autoplay="5"]

== Changelog ==

= 1.1.1 =
* Emails the site admin (at most every 3 days) when the feed hasn't been able to fetch new posts for over a day.

= 1.1.0 =
* Carousel layout with arrows, swipe, optional autoplay and a pause button.
* Pin posts to the top and hide posts, from Settings > Instagram Feed.
* Signed updates from GitHub releases.

= 1.0.0 =
* First version: grid feed, Elementor widget, shortcode, automatic token renewal, local image cache.
