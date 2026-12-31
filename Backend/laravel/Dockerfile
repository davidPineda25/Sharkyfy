# API for hosts that run containers. The storefront is built apart, see vercel.json.
FROM composer:2 AS packages
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts --ignore-platform-reqs

FROM dunglas/frankenphp:1-php8.4-bookworm
RUN docker-php-ext-install pdo_mysql \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp

WORKDIR /app
COPY --from=packages /app .
RUN php artisan route:cache && php artisan view:cache \
    && chown -R www-data:www-data storage bootstrap/cache /config /data

USER www-data
# The configuration is cached on start and not in the image, because it holds the secrets of the host.
CMD ["sh", "-c", "php artisan config:cache --quiet && exec frankenphp run --config Caddyfile"]
