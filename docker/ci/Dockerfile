FROM php:8.6.1-cli-alpine3.25

COPY --from=composer:2.10.3 /usr/bin/composer /usr/local/bin/composer

ENV PHPSTAN_BIN_PATH=/usr/local/bin/phpstan
ENV COMPOSER_HOME=/composer

COPY composer.json ${COMPOSER_HOME}/composer.json

# pcov 1.0.12 does not compile with PHP 8.6: the fix is merged but not released, use the next release when there is one.
ARG PCOV_COMMIT=3795c08561d69ca7f55f693492de59a65a6a182d

RUN \
    apk add --no-cache python3 zip git icu-dev icu-data-full bzip2-dev oniguruma-dev \
    && docker-php-source extract \
    && mkdir /usr/src/php/ext/pcov \
    && wget https://github.com/krakjoe/pcov/archive/${PCOV_COMMIT}.tar.gz -O /tmp/pcov.tar.gz \
    && tar -xzf /tmp/pcov.tar.gz -C /usr/src/php/ext/pcov --strip-components=1 \
    && docker-php-ext-install bcmath bz2 intl mbstring pcntl pcov \
    && docker-php-source delete \
    && composer global up \
    && ln -s ${COMPOSER_HOME}/vendor/bin/composer-require-checker /usr/local/bin/composer-require-checker \
    && ln -s ${COMPOSER_HOME}/vendor/bin/phpcs /usr/local/bin/phpcs \
    && ln -s ${COMPOSER_HOME}/vendor/bin/phpcbf /usr/local/bin/phpcbf \
    && ln -s ${COMPOSER_HOME}/vendor/bin/phpstan /usr/local/bin/phpstan \
    && wget https://github.com/wapmorgan/PhpDeprecationDetector/releases/download/2.0.33/phpdd-2.0.33.phar -O /usr/local/bin/phpdd \
    && chmod +x /usr/local/bin/phpdd \
    && rm -rf /tmp/*

COPY php.ini /usr/local/etc/php/conf.d/99-php.ini

ENV COMPOSER_CACHE_DIR=/app/var/composer

WORKDIR /app
