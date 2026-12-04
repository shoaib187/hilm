#!/bin/bash
set -e

echo "=== HILM Institute Moodle 4.5 LTS Boot ==="

until pg_isready -h "${MOODLE_DB_HOST:-postgres}" -p "${MOODLE_DB_PORT:-5432}" -U "${MOODLE_DB_USER:-hilm_admin}" -q; do
    echo "Waiting for PostgreSQL..."
    sleep 2
done

chown -R www-data:www-data /var/www/moodledata

# Restore persisted config.php if container was rebuilt
if [ ! -f /var/www/html/config.php ] && [ -f /var/www/moodledata/hilm_config.php ]; then
    cp /var/www/moodledata/hilm_config.php /var/www/html/config.php
    chown www-data:www-data /var/www/html/config.php
fi

# First-time Moodle installation
if [ ! -f /var/www/html/config.php ]; then
    echo "Running first-time Moodle 4.5 LTS installation with PostgreSQL..."
    su -s /bin/bash www-data -c "php /var/www/html/admin/cli/install.php \
        --non-interactive \
        --agree-license \
        --lang=en \
        --wwwroot=\"${MOODLE_WWWROOT:-http://localhost:8080}\" \
        --dataroot=/var/www/moodledata \
        --dbtype=pgsql \
        --dbhost=\"${MOODLE_DB_HOST:-postgres}\" \
        --dbname=\"${MOODLE_DB_NAME:-hilm_moodle}\" \
        --dbuser=\"${MOODLE_DB_USER:-hilm_admin}\" \
        --dbpass=\"${MOODLE_DB_PASS:-hilm_strong_password_change_me}\" \
        --dbport=\"${MOODLE_DB_PORT:-5432}\" \
        --fullname=\"Hilm Institute — Structured LMS\" \
        --shortname=\"Hilm\" \
        --adminuser=\"${MOODLE_ADMIN_USER:-admin}\" \
        --adminpass=\"${MOODLE_ADMIN_PASS:-HilmAdmin@2026!}\" \
        --adminemail=\"${MOODLE_ADMIN_EMAIL:-admin@hilminstitute.org}\""

    cp /var/www/html/config.php /var/www/moodledata/hilm_config.php

    echo "Upgrading database with HILM custom theme and plugins..."
    su -s /bin/bash www-data -c "php /var/www/html/admin/cli/upgrade.php --non-interactive"

    if [ -f /opt/hilm-scripts/seed-hilm-demo.php ]; then
        echo "Seeding HILM theme and sample courses..."
        su -s /bin/bash www-data -c "php /opt/hilm-scripts/seed-hilm-demo.php"
    fi
else
    echo "Existing Moodle config found. Ensuring plugins & caches are up to date..."
    su -s /bin/bash www-data -c "php /var/www/html/admin/cli/upgrade.php --non-interactive" || true
fi

echo "=== HILM Moodle Ready on http://localhost:8080 ==="
exec "$@"
