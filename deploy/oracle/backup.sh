#!/usr/bin/env bash
#
# Backup diário do banco, dos anexos e do .env (que contém o APP_KEY).
# Roda pelo cron como o usuário da aplicação; guarda 14 dias em ~/backups.
#
# Estes backups ficam no mesmo disco da VM: copie-os para fora de vez em quando (veja o README).
#
set -euo pipefail

APP_DIR="$(cd "$(dirname "$0")/../.." && pwd)"
BACKUP_DIR="$HOME/backups"
STAMP="$(date +%Y-%m-%d)"
KEEP_DAYS=14

mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"

sqlite3 "$APP_DIR/database/database.sqlite" ".backup '$BACKUP_DIR/banco-$STAMP.sqlite'"
tar -czf "$BACKUP_DIR/anexos-$STAMP.tar.gz" -C "$APP_DIR/storage/app" private
cp "$APP_DIR/.env" "$BACKUP_DIR/env-$STAMP"
chmod 600 "$BACKUP_DIR"/*

find "$BACKUP_DIR" -type f -mtime +"$KEEP_DAYS" -delete

echo "$(date -Is) backup ok"
