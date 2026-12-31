#!/bin/sh
# Copies the built web phone from a vici-softphone checkout into www/agc/softphone.
# Usage: tools/update-softphone.sh ../vici-softphone
set -eu
src=${1:?usage: tools/update-softphone.sh <vici-softphone folder>}
dest=$(cd "$(dirname "$0")/.." && pwd)/www/agc/softphone
[ -f "$src/dist/index.html" ] || { echo "no dist/index.html in $src" >&2; exit 1; }
[ -z "$(git -C "$src" status --porcelain -- dist)" ] || { echo "dist/ in $src has uncommitted changes" >&2; exit 1; }
commit=$(git -C "$src" rev-parse HEAD)
version=$(sed -n 's/^  "version": "\(.*\)",$/\1/p' "$src/package.json")
rm -rf "$dest/assets"
cp -R "$src/dist/." "$dest/"
cp "$src/THIRD_PARTY.md" "$src/LICENSE" "$dest/"
sed "s/^\`[0-9a-f]\{40\}\` (version [^)]*)/\`$commit\` (version $version)/" "$dest/README.md" > "$dest/README.tmp"
mv "$dest/README.tmp" "$dest/README.md"
echo "softphone $version ($commit)"
