#!/bin/sh
# Starts a container of the production image (ADR 0016).
# The caches are built here, at start, and not in the image: they hold the configuration, which comes
# from the environment of the running container (.env and docker-compose.prod.yml).
set -eu

php artisan optimize --no-interaction

# Only the app service sets RUN_MIGRATIONS; queue and scheduler wait for it to be healthy, so the schema
# is migrated once, before anything else uses it.
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force --no-interaction
fi

exec "$@"
