# Security

## Design

- **The access token** is stored in a non-autoloaded option, never shown again after saving (the settings field is write-only), never printed on the front end and only sent to `graph.instagram.com`. It can only read the connected account's profile and posts.
- **Every admin action** (connect, save, hide/pin, refresh, renew, disconnect) checks `manage_options` and a nonce.
- **Everything from Instagram is treated as untrusted.** Captions are stripped of HTML and escaped; URLs go through `esc_url`; post IDs are reduced to letters, digits and underscores before they are used in file names.
- **Images** are downloaded server-side, re-encoded by WordPress's image editor (so only real images are saved) and served from the site's own uploads folder. Visitors' browsers never contact Instagram or Meta, so the feed sets no cookies.
- **Uninstalling** deletes the token, settings, cached posts and images.

## Releasing (signed updates)

Sites with 1.1.0 or later find new versions themselves and show them on the Plugins screen and in WP Umbrella. Nothing installs on its own: an admin chooses when.

This works exactly like Agency Cookie Consent's updates and **trusts the same Masterplan Digital release key** (public key `h1eeTLu7…`, created 2026-12-01):

- The plugin's `Update URI` header means WordPress only asks this repository for updates, never WordPress.org.
- Each release has `update.json` (version, download address, SHA-256 of the zip) and `update.json.sig`, an Ed25519 signature. Sites only trust signatures from the public key built into the plugin.
- Before WordPress installs anything, the plugin downloads the zip itself and refuses it unless its SHA-256 matches the signed manifest. The download address must be this repository's own release for that exact version.
- Builds are reproducible. The **Release check** workflow rebuilds every published release from its tag and checks it is byte-identical to what sites download.

### One-time setup

1. Settings → Environments → **New environment** named `release`. Add yourself under **Required reviewers** and restrict it to the `main` branch.
2. In that environment add the secret **`RELEASE_SIGNING_KEY`**: the same private key (PEM) used for Agency Cookie Consent, from your password manager.
3. Settings → Code security: turn on **secret scanning** and **push protection**.

### Each release

1. Bump the version in `mpd-instagram-feed/mpd-instagram-feed.php` (header and `MPDIF_VERSION`) and `mpd-instagram-feed/readme.txt` (Stable tag and a changelog entry). Push to `main` and wait for a green run.
2. **Actions → Release → Run workflow** (branch `main`).
3. Approve it when it waits (the run → **Review deployments** → tick **release** → **Approve and deploy**). It then builds, signs, verifies and publishes the release.
4. Update the Masterplan Digital site first, then roll out to client sites from WP Umbrella.

If the key is ever leaked: make a new one (`tools/keygen.sh`), replace the secret here and in Agency Cookie Consent, update `MPDIF_Updater::PUBLIC_KEYS` (and `ACC_Updater::PUBLIC_KEYS`), and install those versions on each site by zip upload, since sites only trust keys built into the version they're running.

## Reporting a vulnerability

Please report security problems privately through GitHub: the repository's **Security** tab → **Report a vulnerability**. Please don't open a public issue.
