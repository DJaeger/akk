FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends apache2-utils libonig-dev \
    && docker-php-ext-install mbstring pdo_mysql \
    && a2enmod auth_basic authn_file authz_user rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/akk-entrypoint
RUN chmod +x /usr/local/bin/akk-entrypoint \
    && mkdir -p /var/www/akk/web /var/www/akk/data /var/www/akk/upload /var/www/akk/config

WORKDIR /var/www/akk/web
COPY --chown=www-data:www-data . /var/www/akk/web
RUN rm -rf /var/www/akk/web/docker

ENTRYPOINT ["/usr/local/bin/akk-entrypoint"]