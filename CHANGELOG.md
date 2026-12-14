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

## [1.4.1] - 2026-12-14

### Ditambahkan
- Desktop: tombol bulat **«/»** di tepi kanan sidebar untuk memperkecil/memperlebar menu (tombol
  "Perkecil menu" di bawah tetap ada).
- Grid Meeting Room: kolom **nama ruang dibekukan** di kiri; saat digeser ke samping (terutama di HP)
  yang bergerak hanya kolom tanggal. Kolom nama ruang di HP dibuat lebih ramping.

## [1.4.0] - 2026-12-14

### Diubah
- Menu **Revenue Room (VHP)** menjadi **Forecast Revenue Room** (permintaan Sales Manager): Admin/Manager bisa
  mengisi tanggal **berapa pun** (termasuk yang akan datang, juga lewat import), dan mengubah atau **menghapus**
  kapan saja. Fitur kunci tanggal dihapus. Semua perubahan tetap tercatat di Riwayat.
- Perhitungan room revenue di Dashboard dan Forecast vs Budget: **input Forecast Revenue Room + booking confirm
  dijumlahkan** untuk semua tanggal (sebelumnya booking hanya dihitung setelah tanggal VHP terakhir), karena
  forecast Manager sudah di luar booking yang diinput sales. Label kartu, grafik, export, dan panduan disesuaikan.

### Ditambahkan
- Tema keempat **Glass Navy Gold**: kartu kaca 3D seperti Glass Gradasi di atas latar gradasi navy,
  tombol, progress bar, chatbot Trisna, dan aksen berwarna emas; warna grafik ikut menyesuaikan.

### Diperbaiki
- `sync.bat` menolak sinkron bila `.env.example` berisi password/kunci asli (APP_KEY, DB_PASSWORD,
  DEPLOY_HOOK_KEY, GEMINI_API_KEY, SEED_ADMIN_PIN), karena file itu ikut ke GitHub. Sebelumnya `git add -A`
  ikut meng-commit rahasia tersebut (push ditolak GitHub, rahasia tidak sampai ke repo).
- Deploy jauh lebih cepat: `vendor/` (ribuan file) hanya diupload bila `composer.lock` berubah (dicek lewat
  `vendor/.composer-lock.sha256` di server), dan waktu file diambil dari commit terakhirnya sehingga hanya
  file yang berubah yang dikirim ulang.
- GitHub Actions: `actions/setup-node@v5` dan `shivammathur/setup-php@2.40.0` (Node 24), menghilangkan
  peringatan "Node.js 20 is deprecated".
- `sync.bat` disimpan dengan akhir baris CRLF (`.gitattributes`) supaya `goto` di cmd berjalan benar.

## [1.3.0] - 2026-12-11

### Ditambahkan
- **Master Data → AI Tanya Trisna** (khusus Admin): pasang/ganti/hapus kunci API Gemini dan pilih model
  tanpa mengubah `.env`. Kunci disimpan terenkripsi (APP_KEY), hanya 4 karakter terakhir yang ditampilkan,
  dan dipakai lebih dulu daripada `GEMINI_API_KEY` di `.env`. Tombol **Tes kunci** memeriksa kunci ke Google
  tanpa memakai kuota tanya-jawab. Perubahan tercatat di Riwayat tanpa isi kunci.
- **Menu bawah di HP/tablet**: Dashboard, Forecast, Input (+), Ruang, dan tombol **Menu** (burger) yang
  membuka lembar berisi semua menu, Tema, Ganti PIN, dan Keluar. Menggantikan sidebar geser dari kiri.

### Diubah
- **Lebih cepat dimuat**: axios dihapus dan diganti `fetch` bawaan browser, sehingga JS utama turun dari
  127 KB menjadi 67 KB (24 KB terkompres). Font utama di-*preload* supaya huruf tidak berkedip saat halaman dibuka.
- Di HP, label menu selalu tampil walau sidebar diperkecil di komputer; tombol Tanya Trisna dinaikkan
  di atas menu bawah.

### Diperbaiki
- Deploy: upload FTP ke cPanel lebih tahan putus (3 koneksi paralel, timeout 60 detik, otomatis
  diulang sampai 4x dan melanjutkan file yang belum terkirim).
- Deploy: batas waktu job upload dinaikkan dari 30 menjadi 120 menit, karena upload pertama (ribuan file
  `vendor` lewat FTPS) lebih dari 30 menit. Deploy berikutnya hanya mengirim file yang berubah.
- Deploy hook gagal (HTTP 500) di deploy pertama: hook berjalan di grup `web` yang memakai sesi dan
  throttle di database, padahal tabel `sessions`/`cache` baru dibuat oleh hook itu sendiri. Hook kini
  didaftarkan di luar grup `web` (tanpa sesi, cookie, CSRF, throttle; tetap dilindungi `DEPLOY_HOOK_KEY`)
  dan melaporkan langkah yang gagal; detail error hanya di `storage/logs`.
- Deploy tidak lagi membuang `resources/docs/panduan.md` (aturan exclude `*.md` kini hanya untuk file
  di folder utama), sehingga halaman Panduan dan Tanya Trisna berfungsi di server.

## [1.2.0] - 2026-12-10

### Ditambahkan (target prorata & panduan rumus)
- **Kartu KPI saat filter sebagian bulan**: pembanding utama kini **Target periode** (budget dibagi rata per
  hari × jumlah hari di filter, per bulan bila lintas bulan), sehingga kekurangan tidak lagi membengkak.
  Ditambah **Proyeksi** bulan penuh (tgl 1 s/d akhir bulan) vs **Budget penuh** dan **Sisa yang harus dikejar**.
  Filter bulan penuh tetap membandingkan dengan budget penuh.
- **Panduan**: bagian baru **Rumus perhitungan** (VHP, dashboard, Nett/Gross, target prorata, proyeksi,
  sisa, Forecast vs Budget, segment & sales, dengan contoh angka) dan **Tanya Trisna**; dilengkapi detail
  booking, hapus booking, filter di Revenue VHP & Riwayat, basis di Forecast vs Budget, filter di halaman
  share, logout otomatis, dan FAQ baru (kekurangan budget, Nett vs Gross, beda segment vs dashboard).

### Diperbaiki
- Pencapaian per Sales tidak lagi menampilkan sales dengan nilai Rp 0 di periode terpilih.

### Ditambahkan (update permintaan tim sales)
- **Filter tanggal (date to date)** di Dashboard, Daftar Forecast, Revenue VHP, Report by Segment, Laporan &
  Export, dan Riwayat, dengan tombol cepat Hari ini / Minggu ini / Bulan ini / Bulan lalu / Tahun ini.
  Link lama dengan `?period=YYYY-MM` tetap berfungsi.
- **Dashboard per rentang tanggal**: revenue hanya tanggal yang difilter; budget tetap penuh per bulan
  (rentang lintas bulan = budget semua bulan tersebut dijumlah).
- **Kartu KPI**: Forecast vs budget (%), nilai budget, dan **Kurang Rp … (…%)** atau **Tercapai, lebih Rp …**.
- **Basis revenue Nett / Gross** (tax & service 21%, bisa diubah lewat `TAX_SERVICE_RATE`) di Dashboard,
  Forecast vs Budget, dan Report by Segment. Nett (bawaan): rate booking ÷ 1,21; VHP & budget apa adanya
  (sudah nett). Gross: rate booking apa adanya; VHP & budget × 1,21. Pilihan diingat selama login.
- **Daftar Forecast**: tombol **Edit** di setiap baris dan **ganti status cepat** dari label status
  (cek bentrok tetap jalan untuk Tentative/Confirm; Cancel wajib alasan).
- **Form booking**: status terpilih ditandai warna penuh per status + centang.
- **Report Kontak PIC** (Laporan → Kontak PIC): Nama Company, PIC, No. Telepon PIC, segment, sales,
  jumlah booking, status terakhir; tampilan layar (filter + cari, klik telepon/WA) dan export Excel.
- **Sales Performance** di Report by Segment: tabel per sales + matriks Sales × Segment, ikut di Excel.
- **Tema global**: Admin/Manager memilih satu tema untuk semua pengguna (tabel baru `settings`, tercatat di
  Riwayat). Sales dan Viewer tidak lagi melihat tombol Tema.

### Diubah
- Angka booking di dashboard/laporan kini bawaannya **Nett** supaya sebanding dengan VHP dan budget
  (sebelumnya rate booking gross dijumlah langsung dengan VHP nett).

### Keamanan
- Riwayat chat Tanya Trisna kini disimpan per pengguna dan dihapus saat logout/login, supaya di komputer
  bersama pengguna berikutnya tidak bisa melihat percakapan pengguna sebelumnya.

### Diperbaiki
- Gemini 2.5 Flash: fitur "thinking" dimatikan dan batas output dinaikkan, karena token thinking ikut
  memakan jatah output sehingga jawaban Trisna bisa terpotong atau kosong.

### Ditambahkan
- **Panduan Pengguna** (menu **Panduan**): seluruh cara pakai per menu, status booking, hak akses tiap
  role, dan FAQ, dengan daftar isi. Sumbernya satu file `resources/docs/panduan.md`, jadi panduan
  dan chatbot selalu sama.
- **Chatbot "Tanya Trisna"** (tombol kanan bawah di semua halaman):
  - Memakai **Google Gemini** (API gratis) bila `GEMINI_API_KEY` diisi di `.env`. Jawaban berdasarkan
    panduan, disesuaikan dengan role pengguna, dan bisa melanjutkan percakapan.
  - Tanpa kunci, saat kuota gratis habis, atau saat Gemini error, Trisna tetap menjawab dengan
    menampilkan bagian panduan yang paling cocok.
  - Setiap jawaban memberi tautan ke bagian panduan terkait. Dibatasi 20 pertanyaan/menit per pengguna.
  - `TRISNA_INCLUDE_DATA=true` (opsional) mengirim ringkasan angka bulan ini dan jadwal meeting room
    14 hari ke Gemini supaya Trisna bisa menjawab pertanyaan data. Bawaannya mati.
- **Report by Segment** (menu baru): pendapatan confirm tiap segment beserta sumbernya (per tipe kamar
  dan per type of function), room nights, ARR, pax, % share, pipeline, 5 company terbesar, grafik
  Room vs Banquet dan donat porsi, pilihan rentang bulan, dan export Excel 3 sheet.
- **Tema "3D Glass Card Glassmorphism"** (bawaan, mengikuti referensi desain): latar gelap dengan cahaya
  ungu/pink/oranye/biru, kartu kaca (fill putih tembus, blur 40px, border 30%, radius 24px, inner glow,
  drop shadow) dengan tepi iridescent pelangi, kartu KPI yang miring 3D serta berkilau mengikuti
  kursor, dan grafik yang ikut berganti warna sesuai tema. Tombol **Tema** di bawah sidebar membuka pilihan 3 tema: **Glass Gradasi** (bawaan), **Glass Solid** (kaca
  yang sama di atas latar satu warna teal) dan **Klasik**. Pilihan diingat browser. Efek
  gerak otomatis mati bila perangkat meminta "reduced motion".

### Ditambahkan
- **Forecast vs Budget** (menu baru): tabel 12 bulan per tahun, dipisah Room (actual VHP, forecast,
  total) dan Banquet, dengan budget, selisih (variance) Rp, % pencapaian, pipeline, dan total setahun.
  Ada kartu ringkasan setahun, bulan berjalan disorot, dan klik nama bulan membuka dashboard bulan itu.
- **Export Excel** Forecast vs Budget (angka lengkap, bukan ringkas).
- **Input budget setahun sekaligus**: 12 bulan × Room/Banquet/F&B Outlet/Other dalam satu layar,
  total otomatis, tombol "Salin dari tahun lalu", bisa tempel blok sel langsung dari Excel. Mengosongkan
  satu bulan menghapus budget bulan itu.

### Diubah
- **Manager kini punya akses seperti Admin**: Master Data, input budget, dan membuka kunci revenue VHP.
  Yang tetap khusus Admin hanya menu **Pengguna** (tambah user, ubah role, reset PIN).
- Tanggal revenue VHP yang terkunci harus **dibuka kuncinya dulu** sebelum diubah atau ditimpa
  import, berlaku untuk semua role, supaya tidak tertimpa tanpa sengaja.
- Grafik dashboard memakai perhitungan yang sama dengan laporan Forecast vs Budget.

## [1.1.0] - 2026-12-10

### Ditambahkan
- **Ruang gabungan**: satu meeting room bisa terdiri dari beberapa ruang bagian
  (Master Data → Meeting Room → "Terdiri dari"). Susunan bawaan dari file Excel:
  Jati = Jati 1 + Jati 2, Cemara = Cemara 1 + Cemara 2, Pakis = Pakis 1 + Pakis 2
  (ruang Jati 1, Jati 2, Cemara 1, Cemara 2, dan Pakis dibuat otomatis).
- **Cek bentrok ikut ruang gabungan**: booking "Jati" bentrok dengan "Jati 1"/"Jati 2" di jam yang
  sama, dan sebaliknya. Berlaku di peringatan form dan saat menyimpan.
- **Availability**: ruang yang terpakai lewat ruang gabungan/bagian tampil berarsir dengan keterangan
  "via …". Ruang bagian tampil menjorok di bawah ruang gabungannya.
- Tombol venue di form menampilkan isi ruang gabungan, mis. "Jati (Jati 1 + Jati 2)".
- Validasi Master Data mencegah susunan berputar: ruang bagian tidak boleh berupa ruang gabungan.

## [1.0.1] - 2026-12-09

Hasil audit sebelum deploy pertama.

### Diperbaiki
- **Angka format Indonesia salah dibaca**: "350.000" di Master Data/Budget tersimpan sebagai 350,
  dan "1.500" sebagai 1,5. Sekarang titik selalu dianggap pemisah ribuan.
- **Import VHP salah membaca tanggal**: "06/12/2026" terbaca 12 Juni (format Amerika). Sekarang
  hari dulu (dd/mm/yyyy, dd-mm-yyyy), selain format ISO dan serial Excel. Tanggal tidak valid
  ditandai error di preview. Import dibatasi 400 baris per file.
- **Admin pertama bisa terkunci**: bila `SEED_ADMIN_PIN` kosong, sistem membuat PIN acak yang tidak
  pernah terlihat. Sekarang admin tidak dibuat, dan deploy hook memberi peringatan untuk mengisi PIN.
  PIN dibaca lewat config sehingga tetap terbaca walau config sudah di-cache.
- **Master data muncul lagi setiap deploy**: ruang/paket yang dihapus atau diganti nama dibuat ulang
  oleh seeder. Sekarang seeder hanya mengisi tabel yang masih kosong.
- Booking milik sales yang sudah dinonaktifkan tetap bisa diedit tanpa harus mengganti sales.

### Keamanan
- HTTP otomatis dialihkan ke HTTPS. Ditambah header keamanan (nosniff, X-Frame-Options,
  Referrer-Policy `same-origin` supaya token link share tidak bocor).
- Batas salah PIN per IP dinaikkan menjadi 60 per 15 menit, karena semua komputer kantor memakai satu
  IP publik. Batas per nama tetap 5.

### Lain-lain
- Panjang string default 191 untuk kompatibilitas MySQL/MariaDB lama (utf8mb4).
- Cache browser 1 tahun untuk aset build (CSS/JS/font).
- Tes baru: format angka, tanggal import, seeder, deploy hook (52 tes, lulus di SQLite & MariaDB).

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

[Unreleased]: https://github.com/lordbyaku/forecastgahc/compare/v1.1.0...HEAD
[1.1.0]: https://github.com/lordbyaku/forecastgahc/compare/v1.0.1...v1.1.0
[1.0.1]: https://github.com/lordbyaku/forecastgahc/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/lordbyaku/forecastgahc/releases/tag/v1.0.0
