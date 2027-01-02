#!/usr/bin/env bash
# Menguji pengaman host database di entrypoint image app. Tanpa jaringan, jadi tidak ada database
# yang bisa tersentuh. Jalankan setelah image dibangun oleh jalankan.sh.
set -uo pipefail

failed=0

# Argumen: nama uji, kode keluar yang diharapkan, teks yang diharapkan, lalu opsi -e untuk docker run
check() {
    local name="$1" expected_code="$2" expected_text="$3" output code
    shift 3
    output="$(docker run --rm --network none "$@" agravent-sjk-app echo PERINTAH-DIJALANKAN 2>&1)"
    code=$?
    if [ "$code" -eq "$expected_code" ] && [[ "$output" == *"$expected_text"* ]]; then
        echo "LULUS  $name"
    else
        echo "GAGAL  $name (kode $code): $output"
        failed=1
    fi
}

other=(-e DB_CONNECTION=pgsql -e DB_HOST=uji.supabase.invalid)

check "SJK_MODE=true menolak host selain db" 1 "DIHENTIKAN" -e SJK_MODE=true "${other[@]}"
check "SJK_MODE=true menolak DB_URL yang terisi" 1 "DIHENTIKAN" -e SJK_MODE=true -e DB_CONNECTION=pgsql -e DB_HOST=db -e DB_URL=pgsql://uji.supabase.invalid/x
check "Tanpa SJK_MODE host selain db tidak ditolak" 0 "PERINTAH-DIJALANKAN" "${other[@]}"
check "SJK_MODE=false host selain db tidak ditolak" 0 "PERINTAH-DIJALANKAN" -e SJK_MODE=false "${other[@]}"

exit "$failed"
