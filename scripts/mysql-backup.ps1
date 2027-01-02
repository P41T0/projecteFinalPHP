param(
    [string]$Project = 'botiga-prod',
    [string]$ComposeFile = 'compose.prod.yaml',
    [string]$BackupDirectory = './backups',
    [string]$RestoreFile = '',
    [switch]$Yes
)

$ErrorActionPreference = 'Stop'

if ($RestoreFile -ne '') {
    if (-not $Yes) {
        throw 'Restore requires -Yes to confirm the destructive operation.'
    }

    if (-not (Test-Path -LiteralPath $RestoreFile)) {
        throw "Restore file does not exist: $RestoreFile"
    }

    Get-Content -LiteralPath $RestoreFile -Raw |
        docker compose -p $Project -f $ComposeFile exec -T db sh -c 'exec mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"'

    Write-Output "Restored: $RestoreFile"
    exit 0
}

New-Item -ItemType Directory -Force -Path $BackupDirectory | Out-Null
$timestamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$backupFile = Join-Path $BackupDirectory "mysql-$timestamp.sql"

docker compose -p $Project -f $ComposeFile exec -T db sh -c 'exec mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --routines --triggers --set-gtid-purged=OFF "$MYSQL_DATABASE"' |
    Set-Content -LiteralPath $backupFile -Encoding utf8

Write-Output "Backup: $backupFile"
