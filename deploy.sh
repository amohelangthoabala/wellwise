#!/usr/bin/env bash
#
# Installs or updates WellWise on the server. Run it as the user PHP-FPM runs as
# (usually www-data), or as a deploy user in that user's group:
#
#   First time:  curl -fsSLO https://raw.githubusercontent.com/amohelangthoabala/wellwise/main/deploy.sh
#                bash deploy.sh
#   Afterwards:  /var/www/wellwise/deploy.sh
#
# First run: moves anything already in the app folder to a dated backup, clones the app,
# creates .env with generated keys, then stops so you can fill in the rest of .env.
# Second run: creates the database tables, the starting data and the owner login.
# Every run after that: pulls the latest code, installs, builds, migrates and re-caches,
# with the site in maintenance mode for the minute or so it takes.
#
# Settings can be changed by setting them when running, for example:
#   APP_DIR=/srv/wellwise BRANCH=main bash deploy.sh

set -Eeuo pipefail

APP_DIR="${APP_DIR:-/var/www/wellwise}"
REPO="${REPO:-https://github.com/amohelangthoabala/wellwise.git}"
BRANCH="${BRANCH:-main}"
PHP="${PHP:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"
NPM="${NPM:-npm}"
WEB_USER="${WEB_USER:-www-data}"

# www-data's home folder is usually not writable, so package caches live in the app folder.
export npm_config_cache="${npm_config_cache:-$APP_DIR/.cache/npm}"
export COMPOSER_CACHE_DIR="${COMPOSER_CACHE_DIR:-$APP_DIR/.cache/composer}"
export COMPOSER_HOME="${COMPOSER_HOME:-$APP_DIR/.cache/composer-home}"

# Everything is inside main(), so bash reads the whole script before running it. That
# matters because the script updates itself when it pulls new code.
main() {
    local first_install=0 was_down=0

    check_tools
    remove_old_site
    get_code

    cd "$APP_DIR"
    check_php_extensions

    if [[ ! -f .env ]]; then
        create_env
        return 0
    fi

    check_env

    if has_database_tables; then
        maintenance_on
        was_down=1
    else
        first_install=1
    fi

    trap 'on_failure '"$was_down" ERR

    step "Installing PHP packages"
    "$COMPOSER_BIN" install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress

    step "Building the front end"
    "$NPM" ci --no-audit --no-fund --loglevel=error
    "$NPM" run build 2>&1 | tail -n 3

    step "Updating the database"
    "$PHP" artisan migrate --force

    if [[ "$first_install" == 1 ]]; then
        step "Adding the starting data (products, delivery options, settings)"
        "$PHP" artisan db:seed --force
    fi

    [[ -e public/storage ]] || "$PHP" artisan storage:link

    step "Refreshing caches"
    "$PHP" artisan optimize:clear
    "$PHP" artisan optimize
    "$PHP" artisan queue:restart

    fix_permissions
    ensure_cron
    reload_php

    trap - ERR

    if [[ "$was_down" == 1 ]]; then
        "$PHP" artisan up
    fi

    if [[ "$first_install" == 1 ]]; then
        create_owner
    fi

    health_check
    done_message "$first_install"
}

# ---------------------------------------------------------------------------------------

step() { printf '\n\033[1;35m==> %s\033[0m\n' "$*"; }
note() { printf '    %s\n' "$*"; }
warn() { printf '\033[1;33m    ! %s\033[0m\n' "$*"; }
fail() { printf '\n\033[1;31mX %s\033[0m\n' "$*" >&2; exit 1; }

check_tools() {
    step "Checking the server"

    local tool
    for tool in git "$PHP" "$COMPOSER_BIN" "$NPM" node curl; do
        command -v "$tool" >/dev/null 2>&1 || fail "$tool is not installed or not on PATH."
    done

    "$PHP" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' \
        || fail "PHP 8.3 or newer is needed; this server has $("$PHP" -r 'echo PHP_VERSION;')."

    local node_major
    node_major="$(node -p 'process.versions.node.split(".")[0]')"
    [[ "$node_major" -ge 20 ]] || fail "Node 20 or newer is needed to build the front end; this server has $(node -v)."

    if [[ "$(id -u)" == 0 ]]; then
        warn "Running as root. It works, but files are handed to $WEB_USER at the end; running as $WEB_USER is better."
    fi

    note "PHP $("$PHP" -r 'echo PHP_VERSION;'), Node $(node -v), app folder $APP_DIR"

    # The web server's PHP has its own settings; the default 2 MB stops proofs and attachments.
    local fpm_ini value
    fpm_ini="/etc/php/$("$PHP" -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')/fpm/php.ini"
    if [[ -r "$fpm_ini" ]]; then
        value="$(grep -E '^\s*upload_max_filesize' "$fpm_ini" | tail -1 | sed 's/.*=\s*//; s/[[:space:]]//g')"
        if [[ "$value" =~ ^([0-9]+)M$ && "${BASH_REMATCH[1]}" -lt 20 ]] || [[ "$value" =~ ^[0-9]+K?$ ]]; then
            warn "Uploads are limited to ${value:-2M} in $fpm_ini. Set upload_max_filesize = 20M and"
            warn "post_max_size = 110M there, then: sudo systemctl reload php*-fpm"
        fi
    fi
}

# Exactly the extensions composer.lock asks for.
check_php_extensions() {
    if ! "$COMPOSER_BIN" check-platform-reqs --no-dev --lock --no-interaction >/tmp/wellwise-platform.txt 2>&1; then
        grep -iE "missing|failed" /tmp/wellwise-platform.txt | sed 's/^/    /' >&2 || cat /tmp/wellwise-platform.txt >&2
        fail "The server is missing PHP extensions (above). Install them, for example: sudo apt install php8.3-intl"
    fi
    rm -f /tmp/wellwise-platform.txt
}

# An old site in the app folder is moved aside, never deleted, so nothing is lost by mistake.
remove_old_site() {
    if [[ -f "$APP_DIR/artisan" && -d "$APP_DIR/.git" ]]; then
        return 0
    fi

    if [[ -d "$APP_DIR" ]] && [[ -n "$(ls -A "$APP_DIR" 2>/dev/null)" ]]; then
        local backup
        backup="${APP_DIR%/}.old-$(date +%Y%m%d-%H%M%S)"
        step "Moving the old site out of the way"
        mv "$APP_DIR" "$backup"
        note "The old files are now in $backup"
        note "Delete that folder once the new site works:  rm -rf $backup"
    fi
}

get_code() {
    if [[ ! -d "$APP_DIR/.git" ]]; then
        step "Downloading the app"
        mkdir -p "$(dirname "$APP_DIR")"
        git clone --branch "$BRANCH" "$REPO" "$APP_DIR"
        return 0
    fi

    # Run again from the new copy if this deploy brought a newer version of this script.
    if [[ "${WELLWISE_DEPLOY_PULLED:-}" == 1 ]]; then
        return 0
    fi

    step "Getting the latest code"
    cd "$APP_DIR"

    local before after
    before="$(git rev-parse HEAD)"
    git fetch --quiet origin "$BRANCH"

    if [[ -n "$(git status --porcelain --untracked-files=no)" ]]; then
        warn "Files edited on the server will be replaced by the version in git:"
        git status --short --untracked-files=no | sed 's/^/      /'
    fi

    git reset --quiet --hard "origin/$BRANCH"
    after="$(git rev-parse HEAD)"

    if [[ "$before" == "$after" ]]; then
        note "Already up to date ($(git log -1 --format='%h %s'))."
    else
        note "Updated to $(git log -1 --format='%h %s')"
        git log --format='      %h %s' "$before..$after" | head -20
    fi

    if ! git diff --quiet "$before" "$after" -- deploy.sh; then
        note "This script changed; running the new version."
        WELLWISE_DEPLOY_PULLED=1 exec bash "$APP_DIR/deploy.sh"
    fi
}

create_env() {
    step "Creating .env"
    cp .env.production.example .env
    chmod 640 .env

    # Packages are needed to generate the keys.
    "$COMPOSER_BIN" install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress --quiet
    "$PHP" artisan key:generate --force --no-interaction
    "$PHP" artisan webpush:vapid --force --no-interaction >/dev/null

    fix_permissions

    cat <<EOF

    .env is created at $APP_DIR/.env with the app key and push notification keys filled in.

    Open it and fill in:
      APP_URL            https://your-domain
      DB_DATABASE, DB_USERNAME, DB_PASSWORD   (create the MySQL database and user first)
      MAIL_FROM_ADDRESS  for example hello@your-domain
      RESEND_API_KEY, RESEND_WEBHOOK_SECRET  (when the domain is set up in Resend)
      MOPAY_API_KEY, MOPAY_WEBHOOK_TOKEN     (when MoPay is ready; online payment stays off without them)

    Then run this script again:  $APP_DIR/deploy.sh

EOF
}

env_value() {
    local line
    line="$(grep -E "^$1=" .env | tail -1 || true)"
    line="${line#*=}"
    line="${line%\"}"
    line="${line#\"}"
    printf '%s' "$line"
}

check_env() {
    local problems=()

    [[ -n "$(env_value APP_KEY)" ]] || problems+=("APP_KEY is empty: run  $PHP artisan key:generate")
    [[ "$(env_value APP_URL)" == https://* && "$(env_value APP_URL)" != *example* ]] \
        || problems+=("APP_URL must be the site's https:// address")
    [[ -n "$(env_value DB_DATABASE)" ]] || problems+=("DB_DATABASE is empty")
    [[ -n "$(env_value DB_USERNAME)" ]] || problems+=("DB_USERNAME is empty")
    [[ -n "$(env_value DB_PASSWORD)" ]] || problems+=("DB_PASSWORD is empty")
    [[ "$(env_value APP_ENV)" == production ]] || problems+=("APP_ENV must be production (a local .env would create a test login on the live site)")
    [[ "$(env_value APP_DEBUG)" != true ]] || problems+=("APP_DEBUG must be false on the live site")

    if [[ ${#problems[@]} -gt 0 ]]; then
        printf '\n'
        local p
        for p in "${problems[@]}"; do warn "$p"; done
        fail "Fix these in $APP_DIR/.env, then run the script again."
    fi

    [[ "$(env_value MAIL_FROM_ADDRESS)" != *example* ]] || warn "MAIL_FROM_ADDRESS is still an example address: set it before emails go out."
    [[ -n "$(env_value RESEND_API_KEY)" ]] || warn "RESEND_API_KEY is empty: emails will not be sent until it is set."
    [[ -n "$(env_value MOPAY_API_KEY)" ]] || note "MOPAY_API_KEY is empty: online payment is off."
}

# Tells a fresh database apart from one that cannot be reached.
has_database_tables() {
    local output
    if output="$("$PHP" artisan migrate:status --no-ansi 2>&1)"; then
        return 0
    fi

    if grep -qi "migration table not found" <<<"$output"; then
        step "Empty database found: this is the first install"
        return 1
    fi

    printf '%s\n' "$output" | tail -5 >&2
    fail "Could not reach the database. Check the DB_ settings in .env and that the database and user exist."
}

maintenance_on() {
    step "Putting the site in maintenance mode"
    "$PHP" artisan down --retry=30 --refresh=15 || true
}

on_failure() {
    printf '\n\033[1;31mX The deploy stopped because a step failed (see above).\033[0m\n' >&2
    if [[ "$1" == 1 ]]; then
        "$PHP" artisan up >/dev/null 2>&1 || true
        printf '  The site is out of maintenance mode, but the update is only partly applied:\n' >&2
        printf '  the new code is in place and later steps did not run. Fix the problem and\n' >&2
        printf '  run the script again soon; it picks up where it failed.\n' >&2
    fi
    exit 1
}

fix_permissions() {
    mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache

    if [[ "$(id -u)" == 0 ]]; then
        chown -R "$WEB_USER":"$WEB_USER" "$APP_DIR"
    else
        chmod -R ug+rwX storage bootstrap/cache 2>/dev/null \
            || warn "Could not make storage/ writable. Run:  sudo chown -R $WEB_USER:$WEB_USER $APP_DIR"
    fi
}

# The scheduler sends queued emails, fetches received ones and releases unpaid orders.
ensure_cron() {
    local line="* * * * * cd $APP_DIR && $(command -v "$PHP") artisan schedule:run >> /dev/null 2>&1"
    local crontab_cmd=(crontab)
    [[ "$(id -u)" == 0 ]] && crontab_cmd=(crontab -u "$WEB_USER")

    if "${crontab_cmd[@]}" -l 2>/dev/null | grep -qF "cd $APP_DIR && " ; then
        return 0
    fi

    step "Adding the every-minute scheduler to cron"
    { "${crontab_cmd[@]}" -l 2>/dev/null || true; printf '%s\n' "$line"; } | "${crontab_cmd[@]}" -
    note "$line"
}

# PHP-FPM caches compiled code (OPcache); reloading makes it pick up the new code at once.
reload_php() {
    local service
    service="$(systemctl list-units --type=service --no-legend 'php*-fpm.service' 2>/dev/null | awk '{print $1}' | head -1 || true)"
    [[ -n "$service" ]] || return 0

    if [[ "$(id -u)" == 0 ]]; then
        systemctl reload "$service" && return 0
    elif sudo -n true 2>/dev/null; then
        sudo -n systemctl reload "$service" && return 0
    fi

    warn "Could not reload $service. If changes do not show, run:  sudo systemctl reload $service"
}

create_owner() {
    step "Owner login"

    if [[ ! -t 0 ]]; then
        note "Create the owner login with:  cd $APP_DIR && $PHP artisan staff:create you@your-domain --name=\"Your Name\""
        return 0
    fi

    local email name
    read -r -p "    Owner's email (leave empty to do it later): " email
    if [[ -z "$email" ]]; then
        note "Later, run:  cd $APP_DIR && $PHP artisan staff:create you@your-domain --name=\"Your Name\""
        return 0
    fi
    read -r -p "    Owner's name: " name

    "$PHP" artisan staff:create "$email" --name="$name" --role=owner
}

health_check() {
    local url
    url="$(env_value APP_URL)"
    step "Checking $url"

    if curl -fsS -o /dev/null --max-time 15 "$url/up"; then
        note "The site is responding."
    else
        warn "$url/up did not answer. Check the nginx site points to $APP_DIR/public and see storage/logs/."
    fi
}

done_message() {
    step "Done"
    note "Deployed $(git log -1 --format='%h %s')"

    if [[ "$1" == 1 ]]; then
        cat <<EOF

    First install finished. Still to do, if not done yet:
      - In Resend: add the webhook  $(env_value APP_URL)/webhooks/resend   (see docs/email-setup.md)
      - In MoPay:  add the webhook  $(env_value APP_URL)/webhooks/mopay    (see docs/payments-setup.md)
      - Sign in at $(env_value APP_URL)/login and check Admin -> Settings ("Ready to sell" list).
EOF
    fi
}

main "$@"
