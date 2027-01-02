#!/usr/bin/env bash
set -euo pipefail

docker() {
    MSYS_NO_PATHCONV=1 command docker "$@"
}

container="$(docker compose ps -q db)"
test -n "$container"
check="$(docker inspect --format '{{index .Config.Healthcheck.Test 1}}' "$container")"

docker exec "$container" sh -c "$check"
for variable in MYSQL_DATABASE MYSQL_USER MYSQL_PASSWORD; do
    if docker exec -e "$variable=__invalid_healthcheck_value__" "$container" sh -c "$check" > /dev/null 2>&1; then
        echo "Database health check accepted invalid $variable" >&2
        exit 1
    fi
done

echo 'Database health check validates the application database and credentials'
