#!/usr/bin/env bash
set -euo pipefail

# ---- 1. Bind Apache to Render's dynamic $PORT ----
PORT="${PORT:-10000}"
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
echo "ServerName localhost" > /etc/apache2/conf-available/ee-servername.conf
a2enconf ee-servername >/dev/null
echo "[ee] Apache configured to listen on port ${PORT}"

# ---- 2. Seed WordPress core + bundled plugins on first boot ----
if [ ! -f /var/www/html/wp-includes/version.php ]; then
  cp -a /usr/src/wordpress/. /var/www/html/
fi

rm -rf /var/www/html/wp-content/themes/elite-events-theme /var/www/html/wp-content/plugins/elite-events-core
cp -a /usr/src/wordpress/wp-content/themes/elite-events-theme /var/www/html/wp-content/themes/
cp -a /usr/src/wordpress/wp-content/plugins/elite-events-core /var/www/html/wp-content/plugins/
if [ ! -d /var/www/html/wp-content/plugins/sqlite-database-integration ]; then
  cp -a /usr/src/wordpress/wp-content/plugins/sqlite-database-integration /var/www/html/wp-content/plugins/
fi

mkdir -p /var/www/html/wp-content/database
if [ ! -f /var/www/html/wp-content/db.php ]; then
  cp /var/www/html/wp-content/plugins/sqlite-database-integration/db.copy /var/www/html/wp-content/db.php
  sed -i "s|{SQLITE_IMPLEMENTATION_FOLDER_PATH}|/var/www/html/wp-content/plugins/sqlite-database-integration|g" /var/www/html/wp-content/db.php
  sed -i "s|{SQLITE_PLUGIN}|sqlite-database-integration/load.php|g" /var/www/html/wp-content/db.php
fi

# ---- 3. wp-config.php with reverse-proxy HTTPS fix + dynamic WP_HOME/WP_SITEURL ----
# Always rewritten so redeploys pick up fixes. Salts come from WP_AUTH_SALTS env or are generated once and kept in the database dir.
if [ -z "${WP_AUTH_SALTS:-}" ]; then
  if [ ! -f /var/www/html/wp-content/database/.ee-salts.php ]; then
    # The salt API returns bare define() lines without an opening <?php tag; add it so the file is executed, not printed.
    { echo '<?php'; curl -sSL https://api.wordpress.org/secret-key/1.1/salt/; } > /var/www/html/wp-content/database/.ee-salts.php || true
    grep -q "define" /var/www/html/wp-content/database/.ee-salts.php || rm -f /var/www/html/wp-content/database/.ee-salts.php
    chmod 600 /var/www/html/wp-content/database/.ee-salts.php 2>/dev/null || true
  fi
fi
cat > /var/www/html/wp-config.php <<'WPCONF'
<?php
define( 'DB_NAME', 'elite_events' );
define( 'DB_USER', 'sqlite' );
define( 'DB_PASSWORD', '' );
define( 'DB_HOST', 'localhost' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
define( 'DB_DIR', __DIR__ . '/wp-content/database/' );
define( 'DB_FILE', '.ht.sqlite' );

define( 'WP_DEBUG', false );
define( 'WP_DEBUG_DISPLAY', false );
define( 'FS_METHOD', 'direct' );

// HTTPS behind Render's reverse proxy
if ( ! empty( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ) {
	$ee_proto = strtolower( trim( explode( ',', $_SERVER['HTTP_X_FORWARDED_PROTO'] )[0] ) );
	if ( 'https' === $ee_proto ) {
		$_SERVER['HTTPS'] = 'on';
	}
}
if ( ! empty( $_SERVER['HTTP_X_FORWARDED_HOST'] ) ) {
	$_SERVER['HTTP_HOST'] = trim( explode( ',', $_SERVER['HTTP_X_FORWARDED_HOST'] )[0] );
}

// Public URL: prefer the host the visitor used, fall back to RENDER_EXTERNAL_URL
$ee_host = ! empty( $_SERVER['HTTP_HOST'] ) ? $_SERVER['HTTP_HOST'] : '';
if ( $ee_host ) {
	$ee_scheme = ( ! empty( $_SERVER['HTTPS'] ) && 'off' !== $_SERVER['HTTPS'] ) ? 'https' : 'http';
	if ( ! empty( getenv( 'RENDER_EXTERNAL_URL' ) ) && 0 === strpos( getenv( 'RENDER_EXTERNAL_URL' ), 'https://' ) ) {
		$ee_scheme = 'https';
	}
	define( 'WP_HOME', $ee_scheme . '://' . $ee_host );
	define( 'WP_SITEURL', $ee_scheme . '://' . $ee_host );
} elseif ( getenv( 'RENDER_EXTERNAL_URL' ) ) {
	define( 'WP_HOME', rtrim( getenv( 'RENDER_EXTERNAL_URL' ), '/' ) );
	define( 'WP_SITEURL', rtrim( getenv( 'RENDER_EXTERNAL_URL' ), '/' ) );
}

$ee_salts = getenv( 'WP_AUTH_SALTS' );
if ( $ee_salts ) {
	eval( $ee_salts );
} elseif ( file_exists( __DIR__ . '/wp-content/database/.ee-salts.php' ) ) {
	require __DIR__ . '/wp-content/database/.ee-salts.php';
}

$table_prefix = 'wp_';
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
require_once ABSPATH . 'wp-settings.php';
WPCONF

SALTS=/var/www/html/wp-content/database/.ee-salts.php
if [ ! -f "$SALTS" ] || ! head -c 5 "$SALTS" | grep -q '^<?php' || [ ! -f /var/www/html/wp-content/database/.ee-salts-rotated ]; then
  { echo '<?php'; curl -sSL https://api.wordpress.org/secret-key/1.1/salt/; } > "$SALTS.new" || true
  if grep -q "define" "$SALTS.new"; then mv "$SALTS.new" "$SALTS"; touch /var/www/html/wp-content/database/.ee-salts-rotated; else rm -f "$SALTS.new"; fi
  chmod 600 "$SALTS" 2>/dev/null || true
fi

# ---- 4. Pretty permalinks ----
cat > /var/www/html/.htaccess <<'HT'
# BEGIN WordPress
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
</IfModule>
# END WordPress
HT
printf 'Deny from all\n' > /var/www/html/wp-content/database/.htaccess

chown -R www-data:www-data /var/www/html/wp-content /var/www/html/wp-config.php

# ---- 5. Install WordPress on first boot; admin credentials come ONLY from env vars ----
if ! wp core is-installed --path=/var/www/html --allow-root 2>/dev/null; then
  SITE_URL="${RENDER_EXTERNAL_URL:-${WP_SITE_URL:-http://localhost:${PORT}}}"
  ADMIN_USER="${WP_ADMIN_USER:-admin}"
  if [ -z "${WP_ADMIN_PASS:-}" ]; then
    echo "[ee] ERROR: WP_ADMIN_PASS environment variable is not set. Refusing to install with a default password." >&2
    exit 1
  fi
  echo "[ee] Installing WordPress at ${SITE_URL} ..."
  wp core install \
    --path=/var/www/html \
    --url="${SITE_URL}" \
    --title="${WP_SITE_TITLE:-Elite Events}" \
    --admin_user="${ADMIN_USER}" \
    --admin_password="${WP_ADMIN_PASS}" \
    --admin_email="${WP_ADMIN_EMAIL:-admin@example.com}" \
    --skip-email \
    --allow-root

  wp theme activate elite-events-theme --path=/var/www/html --allow-root
  wp plugin activate elite-events-core --path=/var/www/html --allow-root
  wp rewrite structure '/%postname%/' --hard --path=/var/www/html --allow-root || true
  wp rewrite flush --hard --path=/var/www/html --allow-root || true
  wp option update blogdescription '' --path=/var/www/html --allow-root || true
  echo "[ee] WordPress installed."
elif [ "${WP_ADMIN_SYNC_PASSWORD:-no}" = "yes" ] && [ -n "${WP_ADMIN_PASS:-}" ]; then
  wp user update "${WP_ADMIN_USER:-admin}" --user_pass="${WP_ADMIN_PASS}" --path=/var/www/html --allow-root || true
fi

chown -R www-data:www-data /var/www/html/wp-content

# ---- 6. Start Apache ----
if [ "${1:-}" = "apache2-foreground" ] || [ $# -eq 0 ]; then
  exec apache2-foreground
fi
exec "$@"
