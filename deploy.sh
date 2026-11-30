#!/bin/bash
set -e

APP_DIR="/opt/helpdesk-php-vibe"
cd "$APP_DIR" || exit 1

git fetch origin main
LOCAL=$(git rev-parse HEAD)
REMOTE=$(git rev-parse origin/main)

if [ "$LOCAL" != "$REMOTE" ]; then
    echo "$(date '+%Y-%m-%d %H:%M:%S'): Nova atualizacao detectada ($LOCAL -> $REMOTE). Rebuild do container..."
    git pull origin main
    docker compose up -d --build
    docker image prune -f
fi
