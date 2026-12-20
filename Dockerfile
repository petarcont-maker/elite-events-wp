FROM wordpress:php8.3-apache

# SQLite (pdo_sqlite) + WP-CLI, no MySQL daemon needed
RUN apt-get update && apt-get install -y --no-install-recommends \
    libsqlite3-dev unzip curl \
    && docker-php-ext-install pdo_sqlite \
    && curl -sSL https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar -o /usr/local/bin/wp \
    && chmod +x /usr/local/bin/wp \
    && rm -rf /var/lib/apt/lists/*

RUN a2enmod rewrite headers

# Official WordPress SQLite Database Integration plugin
RUN curl -sSL https://downloads.wordpress.org/plugin/sqlite-database-integration.latest-stable.zip -o /tmp/sqlite.zip \
    && unzip -q /tmp/sqlite.zip -d /usr/src/wordpress/wp-content/plugins/ \
    && rm /tmp/sqlite.zip

# Bundle Elite Events theme & core plugin (no secrets in the image)
COPY elite-events-theme /usr/src/wordpress/wp-content/themes/elite-events-theme
COPY elite-events-core /usr/src/wordpress/wp-content/plugins/elite-events-core
COPY docker-entrypoint-ee.sh /usr/local/bin/docker-entrypoint-ee.sh
RUN chmod +x /usr/local/bin/docker-entrypoint-ee.sh

# Render sets PORT (default 10000); Apache is reconfigured to it at container start.
ENV PORT=10000
ENV WP_SITE_TITLE="Elite Events"

EXPOSE 10000
ENTRYPOINT ["/usr/local/bin/docker-entrypoint-ee.sh"]
CMD ["apache2-foreground"]
