# Integrasi Frontend (Laptop Lain) via ngrok

Panduan ini menjelaskan cara menghubungkan frontend (FE) yang berjalan di laptop lain ke backend (BE) Laravel di laptop ini menggunakan **ngrok**, termasuk integrasi webhook Midtrans Sandbox.

---

## 📋 Prasyarat

1. **ngrok** sudah terinstal di laptop backend.
2. Backend Laravel berjalan di `http://127.0.0.1:8000`.
3. Frontend dan backend dapat terhubung ke internet.

---

## 🚀 Langkah-Langkah

### 1. Jalankan Backend & ngrok di Laptop Backend

Buka terminal terpisah untuk masing-masing service:

```bash
# Terminal 1 - Jalankan Laravel
php artisan serve
```

```bash
# Terminal 2 - Jalankan ngrok tunnel
ngrok http 8000
```

ngrok akan menampilkan URL publik HTTPS (contoh: `https://xxxx-xx-xx.ngrok-free.app`).

---

### 2. Sinkronkan `APP_URL` di Backend

Gunakan script pembantu yang sudah disediakan untuk memperbarui `.env` dan membersihkan cache konfigurasi:

```bash
# Opsi A: Deteksi otomatis dari ngrok yang sedang aktif
./scripts/set-ngrok-url.sh

# Opsi B: Tentukan URL secara manual
./scripts/set-ngrok-url.sh https://xxxx-xx-xx.ngrok-free.app
```

> **Catatan Teknis:**
> Konfigurasi `$middleware->trustProxies(at: '*');` sudah aktif di `bootstrap/app.php` agar Laravel mengenali header HTTPS dari ngrok secara akurat.

---

### 3. Konfigurasi di Laptop Frontend

Di laptop yang menjalankan Frontend, sesuaikan file environment (misal `.env` atau `.env.local`):

```env
VITE_API_URL=https://xxxx-xx-xx.ngrok-free.app/api
```

Lalu jalankan aplikasi frontend:
```bash
npm run dev
```

---

### 4. Konfigurasi Webhook Midtrans (Sandbox)

Jika menguji fitur pembayaran Midtrans:
1. Buka [Midtrans Merchant Administration Portal (MAP) Sandbox](https://dashboard.sandbox.midtrans.com/).
2. Masuk ke menu **Settings** > **Configuration**.
3. Isi **Payment Notification URL** dengan:
   ```
   https://xxxx-xx-xx.ngrok-free.app/api/payment/midtrans/webhook
   ```
4. Simpan konfigurasi.

---

## ⚠️ Hal yang Perlu Diperhatikan

- **URL ngrok Berubah:** Pada paket gratis ngrok, URL publik akan berganti setiap kali sesi ngrok di-restart. Pastikan menjalankan ulang script `./scripts/set-ngrok-url.sh` dan memperbarui `VITE_API_URL` di laptop frontend jika ngrok di-restart.
- **Halaman Peringatan ngrok:** Akun gratis ngrok menampilkan halaman perantara pada browser langsung. Untuk request API (fetch/axios) dari frontend, pastikan request menyertakan header:
  ```
  ngrok-skip-browser-warning: 69420
  ```
  atau header standard `Accept: application/json`.
- **Koneksi:** Pastikan laptop backend tidak masuk mode sleep/hibernate selama pengujian berlangsung.
