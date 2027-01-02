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

detected="$(lan_ip || true)"

if [ ! -f .env.sjk ]; then
    umask 077
    cp .env.sjk.example .env.sjk
    sed -i "s|^APP_KEY=.*|APP_KEY=base64:$(head -c 32 /dev/urandom | base64 -w0)|" .env.sjk
    while grep -q '=GANTI_INI$' .env.sjk; do
        secret="$(head -c 18 /dev/urandom | od -An -tx1 | tr -d ' \n')"
        sed -i "0,/=GANTI_INI\$/s//=$secret/" .env.sjk
    done
    if [ -n "$detected" ] && ! needs_port_forwarding; then
        sed -i "s/^IP_SERVER=.*/IP_SERVER=$detected/" .env.sjk
    fi
    echo "Berkas .env.sjk dibuat dengan kata sandi acak."
fi

if [ -n "${1:-}" ]; then
    if ! [[ "$1" =~ ^[A-Za-z0-9.-]+$ ]]; then
        echo "Alamat server tidak valid: $1" >&2
        exit 1
    fi
    sed -i "s/^IP_SERVER=.*/IP_SERVER=$1/" .env.sjk
fi

compose=(docker compose -f docker-compose.sjk.yml --env-file .env.sjk)
"${compose[@]}" build
"${compose[@]}" up -d --wait --wait-timeout 300 web nagios

address="$(env_value IP_SERVER)"
cat <<INFO

Infrastruktur SJK sudah berjalan.
  Agravent       http://$address
  Nagios         http://$address:8080   (akun: $(env_value NAGIOS_ADMIN_USER))
  Console MinIO  http://$address:9001   (akun: $(env_value MINIO_ROOT_USER))
  Kata sandi Nagios dan MinIO ada di .env.sjk.

  IP LAN terdeteksi: ${detected:-tidak ditemukan}
INFO

if [ -n "$detected" ] && [ "$address" != "$detected" ]; then
    echo "  Agar poster tampil di laptop lain, jalankan: docker/sjk/jalankan.sh $detected"
    if needs_port_forwarding; then
        echo "  Port juga perlu diteruskan dari Windows; lihat docs/infrastruktur-sjk.md."
    fi
fi
