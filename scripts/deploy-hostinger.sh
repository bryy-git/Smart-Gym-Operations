#!/usr/bin/env bash
set -euo pipefail

mode="${1:?Specify preview or apply}"
release="${2:?Specify the extracted release directory}"
case "$mode" in
    preview|apply) ;;
    *) printf 'Unknown deployment mode: %s\n' "$mode" >&2; exit 1 ;;
esac

domain="$HOME/domains/gleagym.site"
app="$domain/SmartGym-Operations"
public="$domain/public_html"
php=/opt/alt/php83/usr/bin/php
app_dirs=(app bootstrap config database public resources routes scripts vendor)

command -v rsync >/dev/null
if [[ ! -x "$php" || ! -f "$app/.env" || ! -f "$app/artisan" || ! -f "$public/index.php" ]]; then
    printf 'Missing PHP 8.3 or the existing SmartGym production layout.\n' >&2
    exit 1
fi
if [[ ! -w "$app" || ! -w "$public" || ! -w "$app/storage/framework" || ! -w "$app/bootstrap/cache" ]]; then
    printf 'The production application, public directories, and Laravel writable directories must be writable.\n' >&2
    exit 1
fi
if [[ ! -s "$release/public/build/manifest.json" || ! -f "$release/vendor/autoload.php" ]]; then
    printf 'The release is missing built assets or Composer dependencies.\n' >&2
    exit 1
fi
"$php" -r 'require $argv[1]."/vendor/autoload.php";' "$release"

sync_options=(-a --itemize-changes)
if [[ "$mode" == preview ]]; then
    sync_options+=(--dry-run)
else
    if [[ -e "$app/storage/framework/down" ]]; then
        printf 'Production is already in maintenance mode. Check the previous deployment before continuing.\n' >&2
        exit 1
    fi
    cd "$app"
    "$php" artisan down --retry=60
    trap 'printf "Deployment did not finish. Review the error before bringing SmartGym back online.\n" >&2' ERR
fi

for directory in "${app_dirs[@]}"; do
    rsync "${sync_options[@]}" --delete --exclude='/cache/' --exclude='/hot' --exclude='/storage' \
        "$release/$directory/" "$app/$directory/"
done
rsync "${sync_options[@]}" "$release/artisan" "$release/composer.json" "$release/composer.lock" "$app/"
rsync "${sync_options[@]}" --exclude='/index.php' --exclude='/hot' --exclude='/storage' \
    "$release/public/" "$public/"

if [[ "$mode" == preview ]]; then
    printf 'Preview finished. No code or database changes were applied.\n'
    exit 0
fi

# These files may still refer to classes or packages from the previous release.
rm -f -- "$app/bootstrap/cache/config.php" "$app/bootstrap/cache/events.php" \
    "$app/bootstrap/cache/packages.php" "$app/bootstrap/cache/services.php" "$app/bootstrap/cache/routes-v7.php"
"$php" artisan view:clear
"$php" artisan migrate --force
"$php" artisan optimize
"$php" artisan up
