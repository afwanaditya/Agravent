#!/usr/bin/env bash
# Menghentikan infrastruktur SJK. Data di volume tetap tersimpan.
set -euo pipefail
cd "$(dirname "$0")/../.."

docker compose -f docker-compose.sjk.yml --env-file .env.sjk down
echo "Infrastruktur SJK dihentikan. Data tetap tersimpan; jalankan lagi dengan docker/sjk/jalankan.sh."
