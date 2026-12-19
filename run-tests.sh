#!/usr/bin/env sh

set -eu

cd "$(dirname "$0")"

docker compose run --rm composer install --no-interaction
docker compose run --rm composer dump-autoload
docker compose run --rm composer test
