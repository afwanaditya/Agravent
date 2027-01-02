#!/usr/bin/env bash
# Membangun dan menjalankan infrastruktur SJK.
#   docker/sjk/jalankan.sh                 memakai IP_SERVER di .env.sjk
#   docker/sjk/jalankan.sh 192.168.1.10    mengganti IP_SERVER lebih dulu
set -euo pipefail
cd "$(dirname "$0")/../.."

is_wsl() { grep -qi microsoft /proc/version 2>/dev/null; }

# Docker Desktop membuka port di semua alamat Windows; Docker yang dipasang langsung di WSL tidak.
needs_port_forwarding() { is_wsl && [ "$(docker info --format '{{.OperatingSystem}}' 2>/dev/null)" != "Docker Desktop" ]; }

# Di WSL, IP Linux tidak terlihat dari jaringan, jadi yang dipakai IP Windows.
lan_ip() {
    if is_wsl && command -v powershell.exe >/dev/null; then
        powershell.exe -NoProfile -Command '(Get-NetIPConfiguration | Where-Object { $_.IPv4DefaultGateway -and $_.NetAdapter.Status -eq "Up" } | Select-Object -First 1).IPv4Address.IPAddress' 2>/dev/null </dev/null | tr -d '\r\n'
    else
        ip -4 route get 1.1.1.1 2>/dev/null | sed -n 's/.* src \([0-9.]*\).*/\1/p'
    fi
}

env_value() { sed -n "s/^$1=//p" .env.sjk | tail -n 1; }

# Sertifikat self-signed untuk alamat server, IP LAN, dan localhost. Dibuat ulang hanya bila belum
# ada, alamatnya berubah, atau masa berlakunya kurang dari 30 hari.
certificate_changed=false
prepare_certificate() {
    local dir=docker/sjk/certs address="$1" san="DNS:localhost,IP:127.0.0.1" host current
    for host in "$address" "$detected"; do
        if [[ "$host" =~ ^[0-9]+(\.[0-9]+){3}$ ]]; then
            [[ ",$san," == *",IP:$host,"* ]] || san="$san,IP:$host"
        elif [ -n "$host" ]; then
            [[ ",$san," == *",DNS:$host,"* ]] || san="$san,DNS:$host"
        fi
    done

    current="$(cat "$dir/alamat.txt" 2>/dev/null || true)"
    if [ "$current" = "$address|$san" ] && [ -f "$dir/server.key" ] \
        && openssl x509 -checkend $((30 * 86400)) -noout -in "$dir/server.crt" >/dev/null 2>&1; then
        return
    fi

    mkdir -p "$dir"
    (
        umask 077
        openssl req -x509 -newkey rsa:2048 -nodes -sha256 -days 365 \
            -subj "/O=Agravent SJK/CN=$address" \
            -addext "subjectAltName=$san" -addext "extendedKeyUsage=serverAuth" \
            -keyout "$dir/server.key" -out "$dir/server.crt" 2>/dev/null
    )
    echo "$address|$san" > "$dir/alamat.txt"
    certificate_changed=true
    echo "Sertifikat HTTPS dibuat untuk: $san"
}

if ! command -v openssl >/dev/null; then
    echo "openssl belum terpasang; dibutuhkan untuk membuat sertifikat HTTPS." >&2
    exit 1
fi

detected="$(lan_ip || true)"

if [ ! -f .env.sjk ]; then
    umask 077
    cp .env.sjk.example .env.sjk
    sed -i "s|^APP_KEY=.*|APP_KEY=base64:$(head -c 32 /dev/urandom | base64 -w0)|" .env.sjk
    if [ -n "$detected" ] && ! needs_port_forwarding; then
        sed -i "s/^IP_SERVER=.*/IP_SERVER=$detected/" .env.sjk
    fi
    echo "Berkas .env.sjk dibuat dengan kata sandi acak."
fi

# Variabel yang baru ditambahkan di contoh ikut disalin; nilai yang sudah ada tidak diubah.
while IFS= read -r line; do
    if ! grep -q "^${line%%=*}=" .env.sjk; then
        printf '%s\n' "$line" >> .env.sjk
        echo "Menambahkan ${line%%=*} ke .env.sjk."
    fi
done < <(grep -E '^[A-Z0-9_]+=' .env.sjk.example)

while grep -q '=GANTI_INI$' .env.sjk; do
    secret="$(head -c 18 /dev/urandom | od -An -tx1 | tr -d ' \n')"
    sed -i "0,/=GANTI_INI\$/s//=$secret/" .env.sjk
done

if [ -n "${1:-}" ]; then
    if ! [[ "$1" =~ ^[A-Za-z0-9.-]+$ ]]; then
        echo "Alamat server tidak valid: $1" >&2
        exit 1
    fi
    sed -i "s/^IP_SERVER=.*/IP_SERVER=$1/" .env.sjk
fi

address="$(env_value IP_SERVER)"
prepare_certificate "$address"

compose=(docker compose -f docker-compose.sjk.yml --env-file .env.sjk)
"${compose[@]}" build
"${compose[@]}" up -d --wait --wait-timeout 300 web nagios db-uji
if [ "$certificate_changed" = true ]; then
    "${compose[@]}" exec -T web nginx -s reload 2>/dev/null
fi
# Nagios hanya membaca konfigurasinya saat mulai.
if ! "${compose[@]}" exec -T nagios diff -rq /konfigurasi/objects /opt/nagios/etc/sjk >/dev/null; then
    "${compose[@]}" restart nagios
fi

cat <<INFO

Infrastruktur SJK sudah berjalan.
  Agravent       https://$address
  Nagios         http://$address:8080   (akun: $(env_value NAGIOS_ADMIN_USER))
  Console MinIO  http://$address:9001   (akun: $(env_value MINIO_ROOT_USER))
  Kata sandi Nagios dan MinIO ada di .env.sjk.
  Browser memperingatkan sertifikat karena dibuat sendiri; pilih "Lanjutkan".

  IP LAN terdeteksi: ${detected:-tidak ditemukan}
INFO

if [ -n "$detected" ] && [ "$address" != "$detected" ]; then
    echo "  Agar poster tampil di laptop lain, jalankan: docker/sjk/jalankan.sh $detected"
    if needs_port_forwarding; then
        echo "  Port juga perlu diteruskan dari Windows; lihat docs/infrastruktur-sjk.md."
    fi
fi
