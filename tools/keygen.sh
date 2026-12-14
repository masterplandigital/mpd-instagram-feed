#!/usr/bin/env bash
# Creates a release signing key in the given folder and prints the public key for MPDIF_Updater::PUBLIC_KEYS.
# The private key goes only into the GitHub "release" environment secret RELEASE_SIGNING_KEY and a password
# manager. Never commit it.
set -euo pipefail
DIR="${1:?usage: keygen.sh <folder>}"
KEY="$DIR/mpdif-release-signing-key.pem"
[ -e "$KEY" ] && { echo "A key already exists at $KEY - not overwriting." >&2; exit 1; }
umask 077
openssl genpkey -algorithm ed25519 -out "$KEY"
PUB=$(openssl pkey -in "$KEY" -pubout -outform DER | tail -c 32 | base64 | tr -d '\n')
echo "$PUB" > "$DIR/mpdif-release-signing-key.pub.txt"
echo "Public key: $PUB"
