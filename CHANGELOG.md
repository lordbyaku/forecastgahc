# Changelog

Semua perubahan penting pada aplikasi **Forecast Sales Grand Artos** dicatat di file ini.

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/),
dan penomoran versi mengikuti [Semantic Versioning](https://semver.org/lang/id/):

- **MAJOR** (2.0.0): perubahan besar yang butuh langkah migrasi manual.
- **MINOR** (1.1.0): fitur baru yang tidak merusak data lama.
- **PATCH** (1.0.1): perbaikan bug.

Aturan: setiap perubahan ditulis dulu di bagian **[Unreleased]**. Saat rilis, bagian itu diganti
menjadi nomor versi + tanggal, lalu versi di `config/app.php` (`version`) ikut dinaikkan.

## [Unreleased]

## [1.0.0] - 2026-12-09

### Ditambahkan
- Login dengan **nama + PIN 5 digit**. Akun terkunci 15 menit setelah 5 kali salah (per nama + IP),
  dan dibatasi 20 percobaan per IP. PIN disimpan sebagai hash (bcrypt).
- Empat role: **Admin**, **Manager/DOSM**, **Sales**, **Viewer (read only)**.
- **Link share read-only** tanpa login (dashboard dan/atau meeting room), bisa diberi masa berlaku,
  dinonaktifkan kapan saja, dan mencatat jumlah akses.
- **Dashboard** (layout Opsi A): KPI vs budget, grafik revenue per bulan, pencapaian per sales,
  jumlah booking per status.
- **Availability meeting room mingguan** dengan tombol Minggu lalu/ini/depan dan pilihan
  **dari tanggal – sampai tanggal** (maks. 31 hari). Klik kotak kosong untuk langsung input inquiry.
- **Sidebar bisa diminimize** (pilihan tersimpan di browser) dan menjadi menu geser di HP.
- **Input forecast** seperti file Excel: akomodasi (C/I, C/O, type room, room req, rate) dan banquet
  (tanggal, jam, function, paket, venue lebih dari satu, pax, set up, meals, paket rate, cut off date).
  Room night & estimasi revenue dihitung otomatis di server.
- **Cek bentrok ruang** langsung saat mengisi form. Booking tentative/confirm tidak bisa dobel di
  ruang & jam yang sama; Admin/Manager bisa memaksa dengan "Izinkan walau bentrok".
- **Cancel** booking dengan alasan wajib diisi.
- **Revenue Room (VHP)**: input harian (room available, room sold, revenue nett, complimentary,
  house use), Occ/ARR/RevPAR otomatis, kunci per tanggal (buka kunci hanya Admin), import
  .xlsx/.csv dengan preview, dan template CSV.
- Dashboard memakai VHP sebagai **Actual**, dan booking confirm untuk malam setelah tanggal VHP
  terakhir sebagai **Forecast**.
- **Master data**: meeting room (kapasitas, bisa digabung), paket meeting (harga/pax), tipe kamar,
  type of function, set up, segment, budget bulanan.
- **Pengguna**: tambah user, ubah role, nonaktifkan, reset PIN. Setiap user bisa ganti PIN sendiri.
- **Riwayat perubahan data** (audit log) untuk booking, revenue, master data, user, dan share link.
- **Export Excel**: forecast per bulan (kolom seperti file lama), cancel list, revenue VHP.
- **Deploy otomatis** GitHub Actions → cPanel (tes, build, upload FTPS, migrasi lewat deploy hook)
  dan `sync.bat`.
- Data awal dari file Excel: 11 meeting room, 7 paket, 10 tipe kamar, function, set up, segment,
  budget Desember 2026.
- Tes otomatis (PHPUnit) untuk login/PIN, hak akses, bentrok ruang, revenue VHP, share link,
  master data, dan perhitungan dashboard.

[Unreleased]: https://github.com/lordbyaku/forecastgahc/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/lordbyaku/forecastgahc/releases/tag/v1.0.0
