# Panduan Deploy — Forecast Sales GAHC (cPanel Niagahoster)

Polanya sama dengan Smart Order: kode di GitHub, lalu setiap push ke `main` GitHub Actions
mengupload ke cPanel lewat FTPS. Bedanya, aplikasi ini Laravel, jadi GitHub Actions juga
menjalankan tes, build (composer + Vite), dan memanggil **deploy hook** untuk migrasi database
(hosting tidak punya SSH).

## 0. Cek DNS dulu
Domain `grandartoshotel.com` saat ini mengarah ke server lain (IP `35.194.236.124`, nginx), dan
subdomain `forecast` belum ada di DNS. Pastikan siapa yang mengelola DNS:
- Jika nameserver domain = Niagahoster, subdomain yang dibuat di cPanel otomatis punya DNS.
- Jika DNS dikelola di tempat lain, tambahkan **A record** `forecast` → **IP server cPanel**
  (lihat "Shared IP Address" di panel kanan cPanel). AutoSSL baru bisa jalan setelah DNS ini aktif.

## 1. Subdomain, SSL & PHP
1. cPanel → **Domains** → buat `forecast.grandartoshotel.com`.
   **Document Root: `forecast.grandartoshotel.com/public`**. Folder `public` wajib, supaya file `.env`
   dan kode tidak bisa dibuka dari browser.
   *(Kalau terlanjur tanpa `/public`, file `.htaccess` di root aplikasi akan meneruskan ke `public/`
   dan memblokir file sensitif. Tetap disarankan mengubah Document Root.)*
2. cPanel → **SSL/TLS Status** → jalankan **AutoSSL** untuk subdomain tersebut.
3. cPanel → **Select PHP Version** → pilih **PHP 8.2** atau 8.3, lalu centang ekstensi:
   `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `dom`, `simplexml`, `xmlreader`, `xmlwriter`,
   `ctype`, `fileinfo`, `iconv`, `zip`, `gd`, `intl`, `bcmath` (ekstensi `zip`, `gd`, dan `xml*` dibutuhkan untuk import/export Excel).

## 2. Database
cPanel → **MySQL Databases**:
1. Buat database, contoh `USER_forecast`.
2. Buat user, contoh `USER_forecast`, dengan password yang kuat.
3. **Add User To Database** → **ALL PRIVILEGES**.

## 3. File `.env` di server (sekali saja)
1. Di komputer, buka folder aplikasi lalu jalankan `php artisan key:generate --show`.
   Salin hasilnya (`base64:...`).
2. Buat kunci deploy acak (minimal 32 karakter), misalnya dengan PowerShell:
   `-join ((48..57)+(65..90)+(97..122) | Get-Random -Count 48 | % {[char]$_})`
3. cPanel → **File Manager** → folder `forecast.grandartoshotel.com` → buat file **`.env`**
   (salin isi `.env.example`), lalu isi:

   ```
   APP_KEY=base64:...hasil langkah 1...
   APP_URL=https://forecast.grandartoshotel.com
   DB_DATABASE=USER_forecast
   DB_USERNAME=USER_forecast
   DB_PASSWORD=...password database...
   SEED_ADMIN_PIN=xxxxx          (PIN 5 digit untuk user "Admin" pertama)
   DEPLOY_HOOK_KEY=...hasil langkah 2...
   ```
   Biarkan `APP_ENV=production` dan `APP_DEBUG=false`.

> `.env` tidak pernah ada di GitHub dan **tidak pernah ditimpa** oleh deploy.

> **Penting:** setiap deploy menyimpan isi `.env` ke cache. Jika `.env` diubah lewat File Manager,
> perubahannya baru terpakai setelah deploy berikutnya. Untuk menerapkan tanpa ubah kode, buka
> GitHub → **Actions → Deploy ke cPanel → Run workflow**.

## 4. Deploy otomatis dari GitHub
1. cPanel → **FTP Accounts** → buat akun khusus, misalnya `deploy-forecast@grandartoshotel.com`.
   Arahkan *Directory*-nya ke folder aplikasi **`forecast.grandartoshotel.com`** (folder induk `public`,
   bukan `public` itu sendiri). Catat *FTP Server* di "Configure FTP Client".
2. GitHub → repo **forecastgahc** → **Settings → Secrets and variables → Actions → New repository secret**:

   | Secret | Isi |
   |---|---|
   | `FTP_SERVER` | alamat server cPanel dari "Configure FTP Client" (**bukan** `ftp.grandartoshotel.com`) |
   | `FTP_USERNAME` | `deploy-forecast@grandartoshotel.com` |
   | `FTP_PASSWORD` | password akun FTP tadi |
   | `FTP_SERVER_DIR` | `./` (wajib diakhiri `/`) |
   | `APP_URL` | `https://forecast.grandartoshotel.com` |
   | `DEPLOY_HOOK_KEY` | sama persis dengan `DEPLOY_HOOK_KEY` di `.env` server |
   | `FTP_PROTOCOL` *(opsional)* | `ftps` (bawaan). Isi `ftp` hanya jika gagal karena TLS |

3. Jalankan `sync.bat`, atau buka **Actions → Deploy ke cPanel → Run workflow**.
   Urutannya: **Tes otomatis** → **Upload ke cPanel** → **Jalankan migrasi & cache**.
   Deploy pertama mengupload folder `vendor` (± 3.000 file) dan bisa memakan 5–10 menit.
   Deploy berikutnya jauh lebih cepat.
4. Setelah deploy pertama selesai, buka `https://forecast.grandartoshotel.com` → login
   **Admin** + PIN dari `SEED_ADMIN_PIN` → segera **Ganti PIN**, lalu hapus `SEED_ADMIN_PIN` dari `.env`.
   Jika `SEED_ADMIN_PIN` kosong, admin tidak dibuat dan langkah deploy hook menampilkan peringatan.
   Isi PIN, lalu jalankan workflow lagi.
5. Buat **minimal 2 akun Admin**, supaya bila satu lupa PIN, admin lain bisa me-reset-nya.

## 5. Setelah online
- **Master Data**: isi kapasitas meeting room, harga paket, rate tipe kamar, dan budget tiap bulan.
- **Pengguna**: buat akun untuk setiap sales (nama + PIN 5 digit), Manager/DOSM, dan Viewer.
- **Share Read-only**: buat link untuk GM/Owner bila perlu.

## Tax & service (opsional)
Rate di booking dianggap **gross** (sudah termasuk tax & service 21%), sedangkan revenue VHP dan budget
**nett**. Bila tarifnya berubah, tambahkan di `.env` lalu jalankan ulang workflow deploy:
```
TAX_SERVICE_RATE=0.21
```

## Chatbot Tanya Trisna (opsional)
Tanpa pengaturan apa pun, Trisna sudah jalan dalam **mode panduan** (mencari jawaban di panduan, tanpa AI).
Untuk mengaktifkan AI Gemini gratis:
1. Buka https://aistudio.google.com/apikey, login dengan akun Google kantor, lalu klik **Create API key**.
2. Tambahkan ke `.env` di server:
   ```
   GEMINI_API_KEY=AIza...kunci Anda...
   GEMINI_MODEL=gemini-2.5-flash
   TRISNA_INCLUDE_DATA=false
   ```
3. Jalankan ulang workflow deploy (Actions → Run workflow) supaya `.env` terbaca.

**Privasi:** pada paket **gratis**, Google dapat memakai isi percakapan untuk meningkatkan produknya.
Karena itu bawaannya hanya panduan yang dikirim ke Gemini. Isi `TRISNA_INCLUDE_DATA=true` hanya bila
manajemen setuju ringkasan revenue bulan ini dan jadwal meeting room (nama company) ikut dikirim.
Kuota gratis terbatas per menit/hari. Bila habis, Trisna otomatis kembali ke mode panduan.

## Catatan
- Deploy **tidak** menghapus file di server (`.env`, `storage/logs`, sesi, cache).
- Deploy dibatalkan otomatis jika tes atau cek gaya kode gagal, sehingga server tetap memakai versi lama.
- Endpoint `/deploy/hook` hanya merespons bila header `X-Deploy-Key` cocok. Tanpa kunci, endpoint mengembalikan 404.
- Log error ada di `storage/logs/laravel-YYYY-MM-DD.log` (File Manager).
- Bila deploy gagal, buka tab **Actions** di GitHub. Langkah yang merah menunjukkan penyebabnya.

## Troubleshooting
| Gejala | Solusi |
|---|---|
| Error 500 setelah deploy pertama | `.env` belum ada atau `APP_KEY` kosong. Cek langkah 3 |
| "Deploy hook gagal (HTTP 404)" | `DEPLOY_HOOK_KEY` di GitHub ≠ di `.env`, atau kurang dari 32 karakter |
| "Deploy hook gagal (HTTP 500)" | Biasanya koneksi database salah. Cek `DB_*` di `.env` dan log di `storage/logs` |
| Tampilan berantakan (tanpa CSS) | Document Root belum mengarah ke `/public`, atau folder `public/build` belum terupload |
| Upload FTP gagal (TLS) | Tambahkan secret `FTP_PROTOCOL` = `ftp` |
| Error 419 (page expired) | Sesi habis. Muat ulang halaman, lalu login lagi. Pastikan membuka lewat **https://** |
| Ubah `.env` tapi tidak berpengaruh | Config ter-cache. Jalankan ulang workflow (Actions → Run workflow) |
| Satu-satunya admin lupa PIN | phpMyAdmin → tabel `users` → baris admin itu: ubah `name` jadi mis. `Admin Lama` dan `role` jadi `viewer`. Lalu isi `SEED_ADMIN_PIN` di `.env` dan jalankan ulang workflow. User `Admin` baru akan dibuat |
