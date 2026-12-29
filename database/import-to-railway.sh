#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname -- "${BASH_SOURCE[0]}")/.."
export WWWUSER="${WWWUSER:-$(id -u)}" WWWGROUP="${WWWGROUP:-$(id -g)}"

source_container=$(docker compose ps -q mysql)
[[ -n "$source_container" ]] || { echo 'Start Sail MySQL first.' >&2; exit 1; }
tables=(attempts careers information mappings migrations oip recommendations responses results sfip60 skill_assessments users)
temporary=(cache cache_locks failed_jobs job_batches jobs password_reset_tokens sessions)
database="itpath_import_$(date -u +%Y%m%d_%H%M%S)"

source_query() {
    docker exec -i "$source_container" sh -eu -c '
        export MYSQL_PWD="${MYSQL_PASSWORD:?}"
        exec mysql -N -B -u "$MYSQL_USER" "$MYSQL_DATABASE"'
}

dump() {
    docker exec "$source_container" sh -eu -c '
        export MYSQL_PWD="${MYSQL_PASSWORD:?}"
        exec mysqldump -u "$MYSQL_USER" --no-tablespaces --set-gtid-purged=OFF \
            --single-transaction --skip-add-drop-table --hex-blob --quick \
            "$MYSQL_DATABASE" "$@"' sh "$@"
}

case "${1:-}" in
    --rehearse)
        export MYSQL_ROOT_PASSWORD="$(openssl rand -hex 24)"
        container=$(docker run -d --rm --network none --tmpfs /var/lib/mysql:rw,size=768m \
            -e MYSQL_ROOT_PASSWORD mysql:8.4)
        trap 'docker stop "$container" >/dev/null' EXIT
        export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"
        host=127.0.0.1 port=3306 username=root
        ;;
    --import)
        container="$source_container"
        read -rp 'Railway public MySQL hostname (without port): ' host
        read -rp 'Railway public TCP port: ' port
        read -rp 'Railway MySQL username: ' username
        [[ "$host" == *.proxy.rlwy.net && "$port" =~ ^[0-9]+$ && -n "$username" ]] ||
            { echo 'Expected a Railway public MySQL proxy hostname, port and username.' >&2; exit 1; }
        read -rsp 'Railway MySQL password (hidden): ' MYSQL_PWD
        echo
        export MYSQL_PWD
        ;;
    *) echo "Usage: $0 --rehearse | --import" >&2; exit 2 ;;
esac

target_query() {
    docker exec -i -e MYSQL_PWD "$container" mysql --protocol=TCP --ssl-mode=REQUIRED \
        --connect-timeout=15 -h "$host" -P "$port" -u "$username" -N -B "$@"
}

if [[ $1 == --rehearse ]]; then
    for ((i=0; i<60; i++)); do
        if target_query -e 'SELECT 1' >/dev/null 2>&1; then break; fi
        sleep 1
    done
fi

count_query() {
    for table in "$@"; do
        printf "SELECT '%s', COUNT(*) FROM \`%s\`;\n" "$table" "$table"
    done
}

expected=$(count_query "${tables[@]}" | source_query)
echo "Creating separate database $database on $host"
target_query -e "CREATE DATABASE $database CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
dump --no-data "${tables[@]}" "${temporary[@]}" | target_query "$database"
dump --no-create-info --skip-triggers --skip-add-locks "${tables[@]}" | target_query "$database"
target_query "$database" -e 'UPDATE users SET remember_token = NULL'
actual=$(count_query "${tables[@]}" | target_query "$database")
diff -u <(echo "$expected") <(echo "$actual")
count_query "${temporary[@]}" | target_query "$database" | awk '$2 != 0 {exit 1}'
echo "$actual"
if [[ $1 == --import ]]; then
    echo "Verified. Set DB_DATABASE=$database in the ITPath service only."
else
    echo 'Rehearsal passed. Removing temporary database container.'
fi
