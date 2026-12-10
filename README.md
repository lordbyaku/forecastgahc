# Forecast Sales — Grand Artos Hotel

Aplikasi web pengganti file Excel *Forecast Update* untuk tim Sales & Marketing: input inquiry/booking,
dashboard forecast vs budget, ketersediaan meeting room, dan actual room revenue dari VHP.

Alamat produksi: **https://forecast.grandartoshotel.com**

## Teknologi
- Laravel 12 (PHP 8.2+), MySQL / MariaDB
- Blade + Alpine.js + Tailwind CSS 4 (dibuild dengan Vite), ApexCharts
- Laravel Excel (import/export .xlsx)

## Fitur
| Menu | Isi | Role |
|---|---|---|
| Dashboard | KPI vs budget, grafik per bulan, per sales, availability mingguan | semua |
| Input Forecast | form akomodasi + banquet, cek bentrok ruang otomatis | Admin, Manager, Sales |
| Daftar Forecast | filter bulan/status/sales, detail, edit, cancel | semua (edit: pemilik / Manager / Admin) |
| Meeting Room | grid ruang × tanggal, pilih rentang tanggal | semua |
| Revenue Room (VHP) | input harian / import, kunci tanggal | Admin, Manager |
| Forecast vs Budget | tabel 12 bulan Room/Banquet vs budget, variance, export Excel; input budget setahun | semua (input: Admin, Manager) |
| Laporan & Export | Excel forecast, cancel list, revenue VHP | semua (revenue: Admin, Manager) |
| Master Data | meeting room (termasuk ruang gabungan), paket, tipe kamar, function, set up, segment, budget | Admin, Manager |
| Pengguna | tambah user, role, reset PIN | Admin |
| Share Read-only | link tanpa login untuk GM/Owner | Admin, Manager |
| Riwayat Perubahan | audit log semua perubahan data | Admin, Manager |
| Panduan & Tanya Trisna | panduan pengguna + chatbot (Gemini opsional) | semua |

## Menjalankan di komputer lokal
```bash
composer install
npm install && npm run build
cp .env.example .env        # lalu ubah: APP_ENV=local, APP_DEBUG=true, DB_CONNECTION=sqlite
php artisan key:generate
php artisan migrate --seed  # membuat master data + user Admin (PIN dari SEED_ADMIN_PIN, atau acak)
php artisan db:seed --class=DemoSeeder   # opsional: data contoh Desember 2026
php artisan serve
```

## Tes & standar kode
```bash
php artisan test        # tes otomatis (PHPUnit)
vendor/bin/pint         # rapikan kode sesuai standar Laravel (PSR-12)
```
Keduanya juga dijalankan otomatis di GitHub Actions sebelum deploy. Deploy dibatalkan bila ada yang gagal.

## Alur perubahan
1. Ubah kode, lalu jalankan `php artisan test` dan `vendor/bin/pint`.
2. **Catat perubahan di [CHANGELOG.md](CHANGELOG.md)**, di bagian `[Unreleased]`.
3. Jalankan `sync.bat` (atau `git push`). GitHub Actions melakukan tes, build, upload ke cPanel, dan migrasi.

Panduan server: [README-DEPLOY.md](README-DEPLOY.md).
