#!/usr/bin/env bash
# A disposable WordPress with this plugin and its ledger, behind nginx and PHP-FPM as on the live site.
# CI only (.github/workflows/wordpress.yml): it needs MariaDB on 127.0.0.1:3306, wp-cli, nginx and PHP-FPM.
set -euo pipefail

here=${1:-/tmp/aat-site}
address=127.0.0.1:8080
plugin=$(cd "$(dirname "$0")/../.." && pwd)
fpm=$(command -v "php-fpm$(php -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;')" || command -v php-fpm)
wp() { command wp --path="$here/wordpress" "$@"; }

mkdir -p "$here"
wp core download --version="${WORDPRESS:-7.2}" --quiet
wp config create --dbname=wordpress --dbuser=root --dbpass=local-ci-only --dbhost=127.0.0.1:3306 --quiet
wp config set WP_ENVIRONMENT_TYPE local --quiet
wp config set DISABLE_WP_CRON true --raw --quiet
wp config set WP_DEBUG true --raw --quiet
wp config set WP_DEBUG_LOG "$here/php.log" --quiet
wp config set WP_DEBUG_DISPLAY false --raw --quiet
wp core install --url="http://$address" --title='Test site' --admin_user=local_ci --admin_password=local-ci-only --admin_email=ci@example.test --skip-email --quiet
wp rewrite structure '/%postname%/' --quiet
wp theme install twentytwentyone --activate --quiet # It has the header.php that the templates of the ledger ask for.
ln -s "$plugin" "$here/wordpress/wp-content/plugins/lunara-plugin-oscars-ledger"
wp plugin activate lunara-plugin-oscars-ledger --quiet

cat > "$here/fpm.conf" <<CONF
[global]
pid = $here/fpm.pid
error_log = $here/fpm.log
[www]
listen = $here/fpm.sock
pm = static
pm.max_children = 6
clear_env = no
php_admin_value[memory_limit] = 512M
php_admin_value[error_log] = $here/php.log
CONF
"$fpm" --daemonize --fpm-config "$here/fpm.conf"

cat > "$here/nginx.conf" <<CONF
pid $here/nginx.pid;
error_log $here/nginx.log;
events { worker_connections 256; }
http {
    include /etc/nginx/mime.types;
    access_log off;
    client_body_temp_path $here/temp;
    fastcgi_temp_path $here/temp;
    proxy_temp_path $here/temp;
    uwsgi_temp_path $here/temp;
    scgi_temp_path $here/temp;
    server {
        listen $address;
        root $here/wordpress;
        index index.php;
        location / { try_files \$uri \$uri/ /index.php?\$args; }
        location ~ \.php\$ {
            include /etc/nginx/fastcgi.conf;
            fastcgi_pass unix:$here/fpm.sock;
            fastcgi_read_timeout 120;
        }
    }
}
CONF
nginx -c "$here/nginx.conf"
