#!/usr/bin/env sh
set -eu

project_dir=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
output_dir=${1:?output directory required}
build_info=${2:?BUILD_INFO.json required}
version=${3:-0.2.0}

test -f "$project_dir/vendor/autoload.php"
test -f "$project_dir/public/admin/index.html"
test -f "$build_info"
mkdir -p "$output_dir"
stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT HUP INT TERM

for path in app bootstrap config database public resources routes storage vendor; do
    cp -a "$project_dir/$path" "$stage/"
done
for file in artisan composer.json composer.lock server.php .env.example LICENSE README.md SECURITY.md THIRD_PARTY_NOTICES.md CHANGELOG.md; do
    cp "$project_dir/$file" "$stage/"
done
cp -a "$project_dir/docs" "$stage/"
cp "$project_dir/frontend/LICENSE" "$stage/public/admin/LICENSE"
cp "$build_info" "$stage/BUILD_INFO.json"
find "$stage/storage" -type f ! -name .gitignore -delete
find "$stage/bootstrap/cache" -type f ! -name .gitignore -delete

archive="$output_dir/ruoyi-php-by-v${version}.tar.gz"
tar -C "$stage" --sort=name --mtime='@0' --owner=0 --group=0 --numeric-owner -czf "$archive" .
(cd "$output_dir" && sha256sum "$(basename "$archive")" > SHA256SUMS)
printf 'Package: %s\n' "$archive"
