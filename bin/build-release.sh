#!/usr/bin/env bash
# Build the zip WordPress installs. The root folder inside the zip is the
# plugin directory. GitHub's automatic source archive is not a substitute.
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
cd "$root"

version="$(php -r 'preg_match("/^ \* Version:\\s*(\\S+)/m", file_get_contents("send2api.php"), $m); if (!$m) { fwrite(STDERR, "Version header missing\n"); exit(1);} echo $m[1];')"

stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT
dest="$stage/send2api"
mkdir -p "$dest"

tar -C "$root" --exclude-from=.distignore -cf - . | tar -C "$dest" -xf -

composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist --no-progress --working-dir "$dest"

mkdir -p "$root/dist"
(
    cd "$stage"
    zip -qr "$root/dist/send2api.zip" send2api
)

echo "Wrote dist/send2api.zip (${version})"
