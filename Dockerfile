FROM php:8.3-cli-alpine

RUN apk add --no-cache unzip
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# The container runs as your own user, so Composer needs a home it can write to.
ENV HOME=/tmp COMPOSER_HOME=/tmp/composer

WORKDIR /app
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

ENTRYPOINT ["sh", "/usr/local/bin/entrypoint.sh"]
CMD ["composer", "dev"]
