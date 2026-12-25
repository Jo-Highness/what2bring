#!/bin/sh
# What2Bring container entrypoint.
#  - Normal case: runs as www-data (image default) and checks that /data is writable.
#  - Optional: started as root (user: "0:0" + cap_add CHOWN, SETUID, SETGID) it fixes
#    the ownership of a bind-mounted data directory and then drops to www-data.
#  - While the app is not configured, prints the installer's setup token to the log.
set -eu

DATA_DIR="${W2B_DATA_DIR:-/data}"

if [ "$(id -u)" = "0" ]; then
    mkdir -p "$DATA_DIR"
    if [ "$(stat -c %u "$DATA_DIR")" != "$(id -u www-data)" ]; then
        echo "w2b-entrypoint: fixing ownership of $DATA_DIR for www-data"
        chown -R www-data:www-data "$DATA_DIR"
    fi
    exec setpriv --reuid=www-data --regid=www-data --init-groups "$0" "$@"
fi

probe="$DATA_DIR/.w2b-write-test.$$"
if ! ( : > "$probe" ) 2>/dev/null; then
    cat >&2 <<MSG
========================================================================
  What2Bring: the data directory $DATA_DIR is not writable for
  uid $(id -u) (www-data). The SQLite database cannot be created.

  With a bind mount (e.g. ./data:/data) run once on the host:
      sudo chown -R 33:33 ./data
  or use the named volume from the bundled docker-compose.yml.
========================================================================
MSG
    exit 1
fi
rm -f "$probe"

# Installations before 1.6.0 kept data/ and config.php inside the app directory. Never start
# with an empty database (and the installer) while the old one is still lying there unused.
OLD_DIR="${W2B_OLD_DATA_DIR:-/var/www/html/data}"
DB_FILE="${W2B_DB_FILE:-$DATA_DIR/what2bring.sqlite}"
if [ "$OLD_DIR" != "$DATA_DIR" ] && [ -e "$OLD_DIR/what2bring.sqlite" ] && [ ! -e "$DB_FILE" ]; then
    cat >&2 <<MSG
========================================================================
  What2Bring: found the database of an older installation in ./data,
  but this container uses $DATA_DIR, which has no database yet.
  Nothing was changed. The container does not start empty on purpose.

  Keep your data:  docs/HANDBOOK.md, "Moving an old Docker installation"
                   docs/HANDBUCH.md, "Alte Docker-Installation umziehen"
  Start fresh:     move ./data/what2bring.sqlite* to another folder.
========================================================================
MSG
    exit 1
fi
if [ -e "$DB_FILE" ] && [ ! -e "${W2B_CONFIG:-$DATA_DIR/config.php}" ] \
    && [ -z "${W2B_ADMIN_PASSWORD_HASH:-}${W2B_ADMIN_PASSWORD_HASH_FILE:-}" ]; then
    echo "What2Bring: there is a database but no config.php in $DATA_DIR. Moved an old installation?" >&2
    echo "Copy the old config.php there too - do not run the installer (it creates a new app_pepper)." >&2
fi

php /var/www/html/bin/setup-token.php | grep -v 'already configured' || true

exec "$@"
