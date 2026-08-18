FROM composer:2 AS composer_binary

FROM php:8.4-cli-alpine

RUN apk add --no-cache \
        libxml2-utils \
    && apk add --no-cache --virtual .build-dependencies \
        $PHPIZE_DEPS \
        libxml2-dev \
        oniguruma-dev \
    && docker-php-ext-install dom mbstring \
    && apk del .build-dependencies

COPY --from=composer_binary /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-progress --no-scripts

COPY . .
RUN composer dump-autoload --optimize --no-interaction

CMD ["composer", "check"]
