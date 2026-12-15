# Masterplan Instagram Feed

WordPress plugin by Masterplan Digital that shows an Instagram Business or Creator account's latest posts as a grid or carousel, using Meta's official Instagram API. No monthly fees and no third-party widget service.

- `mpd-instagram-feed/`: the plugin (what gets zipped and installed). Its `readme.txt` explains what it does and how to roll it out to a client site.
- `SECURITY.md`: security design and the release process
- `build.sh`: builds a reproducible `dist/mpd-instagram-feed-<version>.zip` and a checksum
- `tools/`: signed release scripts (manifest, signing, verification)
- `tests/unit.php`: unit tests with Instagram, its image CDN and GitHub mocked
- `tests/setup-wp.sh` + `tests/e2e.php`: tests on the latest real WordPress and Elementor (Instagram mocked), run every push and every Monday
- `.github/dependabot.yml`: keeps the GitHub Actions up to date
- `.github/workflows/ci.yml`: syntax on PHP 7.4–8.4, WordPress coding standards, Plugin Check, Semgrep, unit tests
- `.github/workflows/release.yml`: Actions → Release → Run workflow; every check runs, you approve, then it signs and publishes
- `.github/workflows/release-check.yml`: rebuilds each published release from its tag and verifies it

Sites running 1.1.0 or later get signed updates from this repository's releases.

## Run the tests

```bash
php tests/unit.php   # needs the gd and sodium PHP extensions
```

## Build a zip by hand

```bash
bash build.sh
```

## How it works

1. **Connecting.** An admin pastes the access token from the Meta App Dashboard into Settings › Instagram Feed. Tokens from new apps (Instagram API with Unified Login, starting `EAA`) are used on `graph.facebook.com`: the plugin finds the account through `/me/assigned_instagram_accounts` (or a Facebook Page's `instagram_business_account`) and then reads `/{ig-user-id}` and `/{ig-user-id}/media`. Tokens from older apps (Instagram API with Instagram Login, starting `IGAA`) are used on `graph.instagram.com/me`. The token is stored in a non-autoloaded option and is never printed on the website.
2. **Fetching.** An hourly WP-Cron job reads `/me/media`, downloads each image, resizes it to 640px and saves it in `wp-content/uploads/mpd-instagram-feed/`. Pages only ever load those local copies.
3. **Token upkeep.** Unified Login business tokens don't expire by default, so there is nothing to renew. For older Instagram Login tokens, a daily job renews the token through `/refresh_access_token` every 5 days (or when fewer than 14 days are left); if renewal fails with fewer than 10 days to go, the site admin gets an email (at most every 3 days) and a dashboard notice. If Meta reports a token as invalid (error 190), the admin is emailed straight away.
4. **Alerts.** If the feed can't fetch new posts for over a day, the site admin gets an email (at most every 3 days) and a dashboard notice.
5. **Page cache.** When the visible posts change, the plugin clears WP Rocket, LiteSpeed Cache or WP Super Cache.

Note: WP-Cron runs when PHP pages are requested. On a site where almost every page is served from cache, a real server cron calling `wp-cron.php` keeps the hourly fetch on time.
