#!/usr/bin/env bash
# Mengisi data demo, hanya ke container database SJK.
set -euo pipefail
cd "$(dirname "$0")/../.."

compose=(docker compose -f docker-compose.sjk.yml --env-file .env.sjk)

# Yang diperiksa adalah koneksi yang benar-benar dipakai aplikasi, bukan isi .env.sjk.
target="$("${compose[@]}" exec -T app php -r '
    $database = (require "bootstrap/cache/config.php")["database"];
    $connection = $database["connections"][$database["default"]];
    echo $database["default"], "|", $connection["host"] ?? "", "|", $connection["url"] ?? "";
' || true)"

if [[ "${target,,}" == *supabase* ]] || [ "$target" != "pgsql|db|" ]; then
    echo "DIHENTIKAN: data demo hanya boleh masuk ke container db SJK. Tujuan saat ini: ${target:-tidak diketahui}" >&2
    exit 1
fi

"${compose[@]}" exec -T app php artisan db:seed --force

cat <<'INFO'

Data demo terisi. Akun demo (kata sandi semuanya: password):
  admin@agravent.test, kadis@agravent.test, staf@agravent.test,
  penyelenggara1@agravent.test, penyelenggara2@agravent.test
INFO
