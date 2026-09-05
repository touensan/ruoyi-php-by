#!/usr/bin/env sh
set -eu
project_dir=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
cd "$project_dir/frontend"
npm ci
VITE_APP_ENV=production VITE_APP_BASE_API=/api VITE_APP_TITLE='RuoYi-PHP BY' npm run build:prod
mkdir -p "$project_dir/public/admin"
cp -R dist/. "$project_dir/public/admin/"
printf 'Frontend ready: public/admin/\n'
