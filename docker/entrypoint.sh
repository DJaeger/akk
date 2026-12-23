#!/bin/sh
set -eu

mkdir -p /var/www/akk/config /var/www/akk/data /var/www/akk/upload

if [ ! -s /var/www/akk/config/akk.ini ]; then
    php -r '
        require "/var/www/akk/web/inc/functions.php";
        $settings = array(
            "database" => array(
                "driver" => "mysql",
                "host" => getenv("AKK_DB_HOST") ?: "host.docker.internal",
                "db" => getenv("AKK_DB_NAME") ?: "akkdb",
                "username" => getenv("AKK_DB_USER") ?: "akkuser",
                "password" => getenv("AKK_DB_PASSWORD") ?: ""
            ),
            "akk" => array(
                "Veranstaltung" => getenv("AKK_EVENT_NAME") ?: "Akk",
                "startdate" => getenv("AKK_EVENT_DATE") ?: "05.12.2026",
                "enddate" => getenv("AKK_EVENT_DATE") ?: "05.12.2026",
                "Ort" => getenv("AKK_EVENT_PLACE") ?: "Lokal",
                "Ebene" => "LV",
                "PT" => "1",
                "AV" => "1"
            ),
            "system" => array(
                "rootdir" => "/var/www/akk",
                "htpasswd" => "/var/www/akk/data/passwd.users"
            )
        );
        file_put_contents("/var/www/akk/config/akk.ini", arr2ini($settings));
    '
fi

# -L, weil die Links auf noch fehlende Dateien zeigen können.
if [ "${AKK_DEV_CONTAINER:-0}" != "1" ] && [ ! -e /var/www/akk/web/inc/akk.ini ] && [ ! -L /var/www/akk/web/inc/akk.ini ]; then
    ln -s /var/www/akk/config/akk.ini /var/www/akk/web/inc/akk.ini
fi
if [ "${AKK_DEV_CONTAINER:-0}" != "1" ] && [ ! -e /var/www/akk/web/.htaccess ] && [ ! -L /var/www/akk/web/.htaccess ]; then
    ln -s /var/www/akk/config/.htaccess /var/www/akk/web/.htaccess
fi

touch /var/www/akk/data/passwd.users
if [ -z "${AKK_AUTH_USER:-}" ] || [ -z "${AKK_AUTH_PASSWORD:-}" ]; then
    printf '%s\n' 'AKK_AUTH_USER and AKK_AUTH_PASSWORD must be set.' >&2
    exit 1
fi
if [ -s /var/www/akk/data/passwd.users ]; then
    htpasswd -b -m /var/www/akk/data/passwd.users "$AKK_AUTH_USER" "$AKK_AUTH_PASSWORD" >/dev/null
else
    htpasswd -b -m -c /var/www/akk/data/passwd.users "$AKK_AUTH_USER" "$AKK_AUTH_PASSWORD" >/dev/null
fi
printf '%s\n' "$AKK_AUTH_PASSWORD" | php /var/www/akk/web/cli.php install --if-empty --admin="$AKK_AUTH_USER"
chown -R www-data:www-data /var/www/akk/config /var/www/akk/data /var/www/akk/upload

exec apache2-foreground