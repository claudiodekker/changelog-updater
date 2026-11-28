FROM php:8.5-cli-alpine

LABEL repository="https://github.com/claudiodekker/changelog-updater"
LABEL homepage="https://github.com/claudiodekker/changelog-updater"
LABEL maintainer="Claudio Dekker <claudio@ubient.net>"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN apk add --no-cache unzip

RUN mkdir -p /app
WORKDIR /app
COPY . .

RUN composer install --no-dev --no-interaction --no-progress --no-scripts --optimize-autoloader

ENTRYPOINT ["php", "/app/action.php"]
