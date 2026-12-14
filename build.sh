#!/usr/bin/env bash
# Builds dist/mpd-instagram-feed-<version>.zip and its SHA-256 checksum.
# The build is reproducible: the same commit always gives byte-identical zips, so anyone can
# rebuild a release from its tag and check it matches what sites download.
set -euo pipefail
cd "$(dirname "$0")"
VERSION=$(grep -m1 "Version:" mpd-instagram-feed/mpd-instagram-feed.php | awk '{print $NF}')
EPOCH=$(git log -1 --format=%ct 2>/dev/null || echo 1700000000)
TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT
cp -R mpd-instagram-feed "$TMP/"
find "$TMP/mpd-instagram-feed" -name '.DS_Store' -delete
find "$TMP/mpd-instagram-feed" -type d -exec chmod 755 {} +
find "$TMP/mpd-instagram-feed" -type f -exec chmod 644 {} +
find "$TMP/mpd-instagram-feed" -exec touch -h -d "@$EPOCH" {} +
mkdir -p dist
OUT="$PWD/dist/mpd-instagram-feed-$VERSION.zip"
rm -f "$OUT"
(cd "$TMP" && find mpd-instagram-feed -print | LC_ALL=C sort | TZ=UTC zip -qX -@ "$OUT")
(cd dist && sha256sum "mpd-instagram-feed-$VERSION.zip" > "mpd-instagram-feed-$VERSION.zip.sha256")
echo "Built dist/mpd-instagram-feed-$VERSION.zip"
cat "dist/mpd-instagram-feed-$VERSION.zip.sha256"
