#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

echo "==> Stopping stack (keeping named volumes postgres, minio, redis)..."
docker compose down --remove-orphans

echo "==> Rebuilding images..."
# ponytail: Docker.raw is ~16GB; --no-cache fills it. Increase Docker Desktop disk if needed.
docker compose build

echo "==> Starting stack..."
docker compose up -d

echo "==> Waiting for infrastructure health..."
deadline=$((SECONDS + 120))
while (( SECONDS < deadline )); do
  if docker compose ps --status running 2>/dev/null | grep -q postgres \
    && docker compose ps postgres 2>/dev/null | grep -q '(healthy)' \
    && docker compose ps redis 2>/dev/null | grep -q '(healthy)' \
    && docker compose ps minio 2>/dev/null | grep -q '(healthy)'; then
    break
  fi
  sleep 2
done

if docker compose ps minio-init 2>/dev/null | grep -qE 'Exited \(0\)|exited'; then
  echo "==> minio-init completed."
else
  echo "==> minio-init status:"
  docker compose ps minio-init || true
fi

echo "==> Service status:"
docker compose ps

echo "==> Done. Domain runs migrations on start (see domain CMD)."
