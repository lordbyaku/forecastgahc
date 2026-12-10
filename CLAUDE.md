# Catatan untuk asisten AI

- Aplikasi Laravel 12 + Blade/Alpine/Tailwind 4. Bahasa antarmuka: Indonesia.
- **Setiap perubahan wajib dicatat di `CHANGELOG.md`** (bagian `[Unreleased]`, format Keep a Changelog).
  Saat rilis, naikkan juga `version` di `config/app.php`.
- Sebelum selesai: `php artisan test` dan `vendor/bin/pint` harus lolos (CI menolak deploy jika gagal).
- Query tanggal memakai `App\Support\DateRange` (aman untuk MySQL & SQLite). Jangan pakai `whereBetween` pada kolom tanggal.
- Hak akses: Gate di `AppServiceProvider`, `BookingPolicy`. Role: admin, manager, sales, viewer.
- **Panduan pengguna** ada di `resources/docs/panduan.md` dan juga dipakai chatbot Tanya Trisna. Perbarui panduan setiap ada fitur/menu yang berubah.
- Hosting cPanel tanpa SSH: migrasi jalan lewat `POST /deploy/hook` (header `X-Deploy-Key`).
