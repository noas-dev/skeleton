FROM dunglas/frankenphp:1-php8.4
RUN install-php-extensions pdo_sqlite mbstring apcu zip
WORKDIR /app
COPY . /app
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN (test -f composer.lock || { echo "composer.lock is required to build the release image" >&2; exit 1; }) \
    && composer validate --strict --no-check-publish \
    && composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
ENV FRANKENPHP_CONFIG="worker ./public/index.php"
ENV SERVER_NAME=":80"
EXPOSE 80
