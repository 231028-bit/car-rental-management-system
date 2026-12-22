FROM mysql:8.4 AS database

FROM php:8.5-apache AS build
RUN docker-php-ext-install pdo_mysql
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends unzip
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress
COPY frontend/ frontend/
COPY backend/ backend/
COPY reservations/ reservations/
COPY database/ database/
RUN find backend reservations frontend database -name '*.php' -print0 | xargs -0 -n1 php -l

FROM php:8.5-apache AS app
COPY --from=build /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=build /usr/local/etc/php/conf.d/docker-php-ext-pdo_mysql.ini /usr/local/etc/php/conf.d/
RUN apt-get purge -y --auto-remove $PHPIZE_DEPS \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf '%s\n' 'expose_php=Off' 'date.timezone=Asia/Jerusalem' > "$PHP_INI_DIR/conf.d/rental.ini" \
    && printf '%s\n' 'ServerTokens Prod' 'ServerSignature Off' \
       'RedirectMatch 302 ^/$ /frontend/login.html' \
       '<Directory /var/www/html>' 'Options -Indexes' '</Directory>' \
       > /etc/apache2/conf-enabled/rental.conf
COPY --from=build /app/backend/ /var/www/html/backend/
COPY --from=build /app/frontend/ /var/www/html/frontend/
COPY --from=build /app/reservations/ /var/www/html/reservations/
COPY --from=build /app/vendor/ /var/www/html/vendor/
# Keep CLI migrations outside the Apache document root.
COPY --from=build /app/database/ /var/www/database/
USER www-data
