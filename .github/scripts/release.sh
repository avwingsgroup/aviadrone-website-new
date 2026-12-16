#!/usr/bin/env bash
#
# Server side of .github/workflows/deploy.yml. GitHub Actions streams this file
# over SSH (ssh host 'bash -s' -- <args> < release.sh), so nothing has to be
# installed on the VPS for it: no Git checkout, Composer or Node.
#
#   activate <app_root> <release> [fpm_service] [keep]
#   rollback <app_root> [fpm_service]
#
# Layout under <app_root> (see docs/DEPLOYMENT.md):
#   releases/<release>/   one folder per deployment: code, vendor/ and built assets
#   shared/.env           production settings, created once by hand
#   shared/storage/       uploads, logs, cache and sessions, kept between releases
#   current               symlink to the live release; Nginx serves current/public
#
# Compiled Blade views are the one part of storage kept per release: Blade names
# them by their path inside the app, so releases sharing the folder would
# overwrite each other's, and a rolled-back release would show the newer views.
#
# A release that went live is marked with a .deployed file. Only marked releases
# are rollback targets; unmarked ones (failed or interrupted deployments) are
# removed by the next successful deployment.
#
# PHP_BIN selects the PHP binary (default: php), for servers that run several
# PHP versions side by side.

set -Eeuo pipefail

php=${PHP_BIN:-php}

fail() {
    echo "ERROR: $*" >&2
    exit 1
}

reload_fpm() {
    # A graceful reload lets running requests finish and clears OPcache, so the
    # new release is picked up. Allowed for the deploy user via sudoers.
    if [ -n "${1:-}" ]; then
        sudo -n systemctl reload "$1"
    fi
}

check_fpm_reload_allowed() {
    # Checked before anything changes, so a missing sudoers rule cannot leave
    # the switch to the new release half done.
    if [ -n "${1:-}" ] && ! sudo -n -l systemctl reload "$1" >/dev/null 2>&1; then
        fail "the deploy user may not run 'sudo systemctl reload $1' (docs/DEPLOYMENT.md, step 6)"
    fi
}

use_only_shared_env() {
    # A deploy user shared with other projects may have settings such as
    # DB_PASSWORD in its environment. Laravel lets real environment variables
    # override .env, while PHP-FPM clears them, so artisan would use different
    # settings than the website. Drop them: artisan then reads shared/.env only.
    local name
    for name in $(compgen -e); do
        case "$name" in
        APP_* | DB_* | DATABASE_URL | CACHE_* | SESSION_* | QUEUE_* | MAIL_* | REDIS_* | LOG_* | FILESYSTEM_* | BROADCAST_* | AWS_*)
            echo "--> Ignoring $name from the deploy user's environment (shared/.env is used instead)"
            unset "$name"
            ;;
        esac
    done
}

check_app_key() {
    # Without APP_KEY every page fails with a 500, while migrations and caching
    # still succeed, so catch it before the release goes live.
    local key
    key=$(sed -n 's/^APP_KEY=//p' "$1" | tail -n 1 | tr -d "\"' \r")
    key=${key#base64:}
    [ -n "$key" ] || fail "APP_KEY in $1 is empty. Generate one and add it (docs/DEPLOYMENT.md, step 7)."
}

point_current_at() {
    # Atomic swap: visitors get either the old or the new release, never a mix.
    ln -sfn "$1" "$app_root/current.next"
    mv -Tf "$app_root/current.next" "$app_root/current"
}

live_release() {
    if [ -L "$app_root/current" ]; then
        basename "$(readlink -f "$app_root/current")"
    fi
}

# Release folder names start with a UTC timestamp, so name order is age order.
releases_newest_first() {
    find "$app_root/releases" -mindepth 1 -maxdepth 1 -type d -printf '%f\n' | sort -r
}

deployed_releases_newest_first() {
    releases_newest_first | while read -r name; do
        if [ -f "$app_root/releases/$name/.deployed" ]; then
            echo "$name"
        fi
    done
}

link_shared_files() {
    local shared=$1

    mkdir -p "$shared/storage/app/public" "$shared/storage/app/private" \
        "$shared/storage/framework/cache/data" "$shared/storage/framework/sessions" \
        "$shared/storage/logs"

    rm -rf storage
    mkdir -p storage/framework/views bootstrap/cache
    ln -sfn "$shared/storage/app" storage/app
    ln -sfn "$shared/storage/logs" storage/logs
    ln -sfn "$shared/storage/framework/cache" storage/framework/cache
    ln -sfn "$shared/storage/framework/sessions" storage/framework/sessions
    ln -sfn "$shared/.env" .env
    ln -sfn ../storage/app/public public/storage
}

remove_old_releases() {
    local keep=$1 live name
    live=$(live_release)

    releases_newest_first | while read -r name; do
        if [ "$name" != "$live" ] && [ ! -f "$app_root/releases/$name/.deployed" ]; then
            rm -rf "${app_root:?}/releases/$name"
            echo "--> Removed unfinished release $name"
        fi
    done

    deployed_releases_newest_first | tail -n +$((keep + 1)) | while read -r name; do
        if [ "$name" != "$live" ]; then
            rm -rf "${app_root:?}/releases/$name"
            echo "--> Removed old release $name"
        fi
    done
}

# Everything runs inside main so bash has read the whole script before any
# command starts: the script arrives on stdin, and a command that reads stdin
# could otherwise swallow the rest of it.
main() {
    command=${1:-}
    app_root=${2:-}
    [ -n "$command" ] && [ -n "$app_root" ] || fail "usage: release.sh activate|rollback <app_root> ..."
    app_root=${app_root%/}

    case "$command" in
    activate)
        release=${3:-}
        fpm_service=${4:-}
        keep=${5:-5}
        [ -n "$release" ] || fail "release name missing"
        [[ "$keep" =~ ^[0-9]+$ ]] && [ "$keep" -ge 2 ] || fail "keep must be a number of at least 2"

        dir="$app_root/releases/$release"
        [ -d "$dir" ] || fail "release folder $dir not found"
        [ -f "$app_root/shared/.env" ] || fail "$app_root/shared/.env is missing. Create it first (docs/DEPLOYMENT.md, step 7)."
        check_app_key "$app_root/shared/.env"
        check_fpm_reload_allowed "$fpm_service"

        use_only_shared_env

        # The deploy user may have a strict umask (for example 077). Nginx runs
        # as another user and must be able to read public/ and the folders
        # above it, so set the permissions explicitly.
        umask 022
        chmod -R u+rwX,go+rX,go-w "$dir"

        cd "$dir"
        link_shared_files "$app_root/shared"

        echo "--> Running migrations"
        "$php" artisan migrate --force --no-interaction

        # Adds page text, SEO entries and settings introduced by new code. It never
        # overwrites content edited in the admin (unless SEED_OVERWRITE_CONTENT=true).
        echo "--> Adding new website content"
        "$php" artisan db:seed --class=ContentSeeder --force --no-interaction

        echo "--> Caching config, routes, views and events"
        "$php" artisan optimize
        # The cached config holds the database password and APP_KEY: only the
        # deploy user (which PHP-FPM runs as) may read it.
        chmod 600 bootstrap/cache/config.php

        previous=$(live_release)
        point_current_at "$dir"
        touch "$dir/.deployed"
        reload_fpm "$fpm_service"
        echo "--> Live: $release (previous: ${previous:-none})"

        remove_old_releases "$keep"
        ;;

    rollback)
        fpm_service=${3:-}
        live=$(live_release)
        [ -n "$live" ] || fail "no live release to roll back from"

        # The newest release that went live before the current one.
        previous=$(deployed_releases_newest_first | awk -v live="$live" '($0 "") < (live "") { print; exit }')
        if [ -z "$previous" ]; then
            echo "--> Nothing to roll back to: $live is the first release that went live, so it stays live."
            exit 0
        fi

        point_current_at "$app_root/releases/$previous"
        reload_fpm "$fpm_service"
        echo "--> Rolled back: $live -> $previous"
        echo "    Database migrations are not reversed. Check that the older code works with the current schema."
        ;;

    *)
        fail "unknown command '$command' (expected activate or rollback)"
        ;;
    esac
}

main "$@" </dev/null
