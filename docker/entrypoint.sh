#!/bin/sh
set -e

# Filesystem container hanya writable di /tmp, jadi arahkan direktori
# runtime Laravel ke sana.
mkdir -p /tmp/storage/framework/cache/data \
         /tmp/storage/framework/sessions \
         /tmp/storage/framework/views \
         /tmp/storage/logs

rm -rf storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
ln -s /tmp/storage/framework/cache storage/framework/cache
ln -s /tmp/storage/framework/sessions storage/framework/sessions
ln -s /tmp/storage/framework/views storage/framework/views
ln -s /tmp/storage/logs storage/logs

chown -R www-data:www-data /tmp/storage

# Cache konfigurasi dibuat saat start supaya memakai environment variable
# dari Vercel. Kalau gagal (mis. env belum lengkap) aplikasi tetap jalan
# dengan konfigurasi runtime biasa.
php artisan config:cache >/dev/null 2>&1 || true
php artisan view:cache >/dev/null 2>&1 || true

exec apache2-foreground
