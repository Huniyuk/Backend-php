# Login dengan Google

Fitur ini menambahkan tombol **Masuk dengan Google** pada halaman login. Akun Google
yang baru pertama kali masuk akan otomatis dibuatkan akun dengan role `penghuni_kos`.
Jika email-nya sudah terdaftar, akun lama akan dihubungkan tanpa mengubah role-nya.

## Alur

1. Frontend memanggil `GET /api/auth/google/redirect` untuk mendapatkan URL Google.
2. Browser diarahkan ke Google, lalu Google mengembalikan `code` dan `state` ke
   `GET /api/auth/google/callback`.
3. Backend memverifikasi `state`, menukar `code` dengan access token Google, lalu
   mengambil profil pengguna.
4. Backend membuat/menghubungkan akun dan mengarahkan browser ke
   `/auth/google/callback?code=<kode sekali pakai>` di frontend.
5. Frontend menukar kode tersebut lewat `POST /api/auth/google/exchange` dan
   mendapatkan token Sanctum.

Kode sekali pakai hanya berlaku 2 menit dan `state` hanya berlaku 10 menit.

## Konfigurasi Google Cloud Console

1. Buka <https://console.cloud.google.com/> lalu buat/pilih project.
2. Isi **OAuth consent screen** (tipe External sudah cukup untuk pengembangan).
   Selama statusnya masih **Testing**, tambahkan email Google yang akan dipakai ke
   daftar **Test users**.
3. Buka **APIs & Services → Credentials → Create credentials → OAuth client ID**.
4. Pilih **Web application**.
5. Tambahkan **Authorized redirect URI**:
   - `http://localhost:8000/api/auth/google/callback` untuk development lokal.
   - `https://<domain-ngrok>/api/auth/google/callback` jika backend diakses lewat ngrok.
6. Salin **Client ID** dan **Client Secret**.

## Konfigurasi Backend

Isi variabel berikut di `backend/.env`:

```env
GOOGLE_CLIENT_ID=isi-client-id.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=isi-client-secret
GOOGLE_REDIRECT_URI="http://localhost:8000/api/auth/google/callback"
GOOGLE_FRONTEND_REDIRECT_URI="http://localhost:5173/auth/google/callback"
```

- `GOOGLE_REDIRECT_URI` harus sama persis dengan yang didaftarkan di Google Cloud
  Console dan harus bisa dibuka oleh browser pengguna.
- `GOOGLE_FRONTEND_REDIRECT_URI` adalah alamat frontend tempat halaman
  `/auth/google/callback` berada.

Jika frontend diakses dari laptop/perangkat lain melalui ngrok, ganti kedua URL
dengan alamat yang bisa diakses perangkat tersebut. Setelah mengubah `.env`, jalankan:

```bash
php artisan config:clear
```

## Endpoint

| Method | Endpoint | Keterangan |
|---|---|---|
| `GET` | `/api/auth/google/redirect` | Mengembalikan URL otorisasi Google. |
| `GET` | `/api/auth/google/callback` | Callback dari Google, mengarahkan ke frontend. |
| `POST` | `/api/auth/google/exchange` | Menukar kode sekali pakai dengan token Sanctum. |

## Pengujian

```bash
php artisan test --filter=GoogleAuthTest
```
