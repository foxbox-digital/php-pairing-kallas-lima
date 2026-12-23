#!/bin/sh
# Prepares the project on first use, then runs the requested command.
set -e

if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --no-progress
fi

if [ ! -f var/app.sqlite ]; then
    composer app:setup
fi

exec "$@"
