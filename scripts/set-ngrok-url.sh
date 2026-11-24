#!/usr/bin/env bash
#
# Sinkronkan APP_URL Laravel dengan URL publik ngrok.
#
# Pemakaian:
#   ./scripts/set-ngrok-url.sh                          # ambil otomatis dari ngrok yang sedang jalan
#   ./scripts/set-ngrok-url.sh https://xxxx.ngrok-free.app
#
# Script ini hanya mengubah baris APP_URL di .env, lalu menjalankan config:clear.

set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."

if [[ ! -f .env ]]; then
    echo "File .env tidak ditemukan. Salin dulu: cp .env.example .env"
    exit 1
fi

URL="${1:-}"

if [[ -z "${URL}" ]]; then
    URL="$(curl -fsS http://127.0.0.1:4040/api/tunnels 2>/dev/null | php -r '
        $data = json_decode(stream_get_contents(STDIN), true);
        foreach (($data["tunnels"] ?? []) as $tunnel) {
            if (($tunnel["proto"] ?? "") === "https") {
                echo $tunnel["public_url"];
                break;
            }
        }
    ' || true)"
fi

if [[ -z "${URL}" ]]; then
    echo "Gagal menemukan URL ngrok."
    echo "Pastikan ngrok sedang jalan di terminal lain: ngrok http 8000"
    echo "Atau isi manual: ./scripts/set-ngrok-url.sh https://xxxx.ngrok-free.app"
    exit 1
fi

# Buang trailing slash kalau ada.
URL="${URL%/}"

cp .env .env.backup
sed -i "s|^APP_URL=.*|APP_URL=${URL}|" .env
php artisan config:clear >/dev/null

echo "APP_URL diset ke ${URL}"
echo ""
echo "Base URL API untuk FE:"
echo "  VITE_API_URL=${URL}/api"
echo ""
echo "Pengingat:"
echo "  - Update Notification URL Midtrans (sandbox) ke:"
echo "    ${URL}/api/payment/midtrans/webhook"
echo "  - Pastikan laptop tetap menyala dan ngrok tidak ditutup."
