#!/usr/bin/env bash
set -Eeuo pipefail
umask 077

case "${1:-}" in
    ''|--prune) ;;
    *) echo "Usage: $0 [--prune]" >&2; exit 2 ;;
esac
if (( $# > 1 )); then
    echo "Usage: $0 [--prune]" >&2
    exit 2
fi

cd "$(dirname -- "${BASH_SOURCE[0]}")/.."
mkdir -p storage/logs
log_file=storage/logs/backup.log
destination='itpath-backup:mysql'
work_dir=''
stage='initialization'

log() {
    printf '%s %s\n' "$(date -u +%FT%TZ)" "$*" | tee -a "$log_file" >&2
}

finish() {
    local status=$?
    if [[ -n "$work_dir" ]]; then
        rm -f -- "$archive"
        rmdir -- "$work_dir"
    fi
    if (( status != 0 )); then
        log "FAILED during $stage (exit $status)"
    fi
}
trap finish EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

stage='acquiring the backup lock'
exec 9>storage/logs/backup-lock.log
flock -n 9

stage='checking the encrypted rclone remote'
if ! rclone listremotes --long | grep -Eq '^itpath-backup:[[:space:]]+crypt[[:space:]]*$'; then
    log 'Configure itpath-backup as an rclone crypt remote before running this script.'
    exit 1
fi

work_dir=$(mktemp -d)
filename="itpath_$(date -u +%Y%m%dT%H%M%SZ).sql.gz"
archive="$work_dir/$filename"
stage='exporting MySQL'
log "Starting $filename"
docker compose exec -T mysql sh -eu -c '
    export MYSQL_PWD="${MYSQL_PASSWORD:?Missing MySQL password}"
    exec mysqldump --user="${MYSQL_USER:?Missing MySQL user}" \
        --single-transaction --quick --no-tablespaces --set-gtid-purged=OFF \
        --hex-blob --skip-lock-tables "${MYSQL_DATABASE:?Missing database name}"
' | gzip -c > "$archive"

stage='validating the compressed dump'
gzip -t "$archive"
if ! gzip -dc "$archive" | grep -aE '^CREATE TABLE `migrations`' >/dev/null; then
    log 'The export does not contain the Laravel migrations table.'
    exit 1
fi

stage='uploading the encrypted backup'
rclone copyto "$archive" "$destination/$filename" --immutable

stage='verifying the downloaded backup'
rclone cat "$destination/$filename" | cmp - "$archive"
log "Verified $destination/$filename"

if [[ ${1:-} == --prune ]]; then
    stage='applying 14-day retention'
    rclone delete "$destination" --max-depth 1 --min-age 14d \
        --include '/itpath_????????T??????Z.sql.gz'
    log 'Applied 14-day retention.'
fi

log "Backup complete: $filename"
