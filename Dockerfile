ARG PHP_VERSION=8.4
ARG NGINX_VERSION=1.27.3

FROM php:${PHP_VERSION}-fpm-alpine AS back_base

RUN apk add --no-cache \
        acl \
        icu-dev \
        libpq-dev \
        libzip-dev \
        git \
        unzip \
        bash \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && docker-php-ext-install intl pdo pdo_pgsql zip opcache \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY docker/php/conf.d/config.ini /usr/local/etc/php/conf.d/zz-config.ini
COPY docker/php/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["php-fpm"]

# ===

FROM back_base AS back_vendor

COPY composer.json composer.lock ./
RUN composer install \
        --no-dev --no-scripts --no-progress \
        --prefer-dist --optimize-autoloader

# ===

FROM back_base AS back_prod

ENV APP_ENV=prod

COPY . .
COPY --from=back_vendor /var/www/html/vendor ./vendor

RUN composer dump-autoload --optimize --no-dev --classmap-authoritative \
    && bin/console assets:install public \
    && bin/console importmap:install \
    && bin/console asset-map:compile \
    && mkdir -p var/cache var/log \
    && chown -R www-data:www-data var

USER www-data

# ===

FROM back_base AS back_dev

COPY docker/php/conf.d/dev.ini /usr/local/etc/php/conf.d/zz-dev.ini

RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS linux-headers \
    && pecl install xdebug \
    && docker-php-ext-enable xdebug \
    && apk del .build-deps

# ===

# One-shot image that loads the demo data: fixtures and Foundry are dev dependencies
FROM back_base AS back_fixtures

ENV APP_ENV=dev

COPY docker/php/conf.d/fixtures.ini /usr/local/etc/php/conf.d/zz-fixtures.ini
COPY . .
RUN composer install --no-progress --prefer-dist --no-scripts

CMD ["bin/console", "doctrine:fixtures:load", "--no-interaction"]

# ===

FROM nginx:${NGINX_VERSION}-alpine AS back_nginx

COPY docker/nginx/conf.d/default.conf /etc/nginx/conf.d/default.conf
COPY --from=back_prod /var/www/html/public /var/www/html/public

