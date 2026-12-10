# Panduan Pengguna Forecast Sales Grand Artos

Aplikasi ini menggantikan file Excel *Forecast Update* untuk tim Sales & Marketing Grand Artos Hotel.
Semua inquiry dan booking dicatat di sini, sehingga dashboard, ketersediaan meeting room, dan
pencapaian terhadap budget selalu terbarui otomatis.

## Masuk dan keluar

- Buka alamat aplikasi, ketik **nama** Anda, lalu **PIN 5 digit**. PIN bisa diketik atau ditekan di keypad layar.
- Setelah 5 kali salah PIN, akun dikunci **15 menit**. Tunggu, atau minta Admin me-reset PIN.
- **Ganti PIN** sendiri lewat menu **Ganti PIN** di bawah sidebar. Masukkan PIN lama, lalu PIN baru dua kali.
- Lupa PIN: hubungi **Admin**. Hanya Admin yang bisa me-reset PIN.
- Klik **Keluar** di bawah sidebar setelah selesai, terutama di komputer bersama.

## Role dan hak akses

| Role | Bisa melakukan |
|---|---|
| **Admin** | Semua menu, termasuk **Pengguna** (tambah user, ubah role, reset PIN). |
| **Manager / DOSM** | Sama seperti Admin, kecuali menu Pengguna. Bisa input revenue VHP, master data, budget, share link, melihat riwayat, dan mengedit semua booking. |
| **Sales** | Input forecast, mengedit dan cancel booking **miliknya sendiri**, melihat dashboard, meeting room, Forecast vs Budget, dan laporan. |
| **Viewer** | Hanya melihat (read only): dashboard, daftar forecast, meeting room, Forecast vs Budget, dan laporan. |

## Tampilan dan menu

- **Sidebar** di kiri berisi semua menu. Klik **Perkecil menu** untuk menyisakan ikon saja. Pilihan ini diingat browser.
- Di HP, buka menu dengan tombol ☰ di kiri atas.
- **Tema tampilan** (hanya Admin/Manager): klik **Tema** di bawah sidebar lalu pilih **Glass Gradasi** (kartu kaca 3D di atas latar gelap penuh warna, bawaan), **Glass Solid** (kartu kaca yang sama di atas latar satu warna teal), atau **Klasik** (terang dan sederhana). Tema yang dipilih berlaku untuk **semua pengguna**. Sales dan Viewer tidak bisa mengganti tema.
- **Filter tanggal**: hampir semua halaman punya filter **Dari tanggal** s/d **Sampai tanggal** dan tombol cepat **Hari ini**, **Minggu ini**, **Bulan ini**, **Bulan lalu**, **Tahun ini**. Bawaannya bulan berjalan.
- **Tanya Trisna**: tombol chat bulat di kanan bawah. Tanyakan cara memakai aplikasi, misalnya "cara input booking banquet".

## Dashboard

Pilih periode lewat **Dari tanggal** s/d **Sampai tanggal** (atau tombol cepat), lalu klik **Tampilkan**. Revenue yang dihitung **hanya yang jatuh di tanggal tersebut**. Budget tetap budget **penuh** bulan itu; bila rentang melewati beberapa bulan, budget semua bulan tersebut dijumlah.

**Basis revenue Nett / Gross** (pilihan di kanan filter, diingat selama login):

- **Nett** (bawaan): sudah dikurangi tax & service 21%. Rate booking (gross) dibagi 1,21, misalnya Rp 121.000 menjadi Rp 100.000. Revenue VHP dan budget tidak diubah karena sudah nett.
- **Gross**: termasuk tax & service. Rate booking apa adanya, sedangkan revenue VHP dan budget dikali 1,21.
- Persentase pencapaian terhadap budget sama di kedua basis; yang berubah hanya nominalnya.

Isi kartu:

- **Total Room + Banquet**: room revenue ditambah banquet confirm. Setiap kartu menampilkan **Forecast vs budget** (%), nilai budget, dan **Kurang Rp … (…%)** bila belum tercapai atau **Tercapai, lebih Rp …** bila sudah melampaui budget.
- **Room Revenue (VHP + forecast)**: actual dari VHP, ditambah booking **confirm** untuk malam setelah tanggal VHP terakhir.
- **Banquet / Catering**: total acara berstatus **confirm** di periode itu.
- **Pipeline**: booking inquiry, lead, dan tentative. Belum dihitung ke pencapaian.
- **Grafik Revenue per bulan**: actual VHP, on the book (confirm), dan budget untuk setahun.
- **Pencapaian per Sales**: revenue confirm per sales di periode itu.
- **Availability Meeting Room** mingguan ada di bagian bawah.

## Status booking

| Status | Arti | Memblokir ruang? |
|---|---|---|
| **Inquiry** | Baru tanya / minta penawaran | Tidak |
| **Lead** | Prospek ditindaklanjuti | Tidak |
| **Tentative** | Hold sementara, menunggu kepastian | **Ya** |
| **Confirm** | Pasti, dihitung ke forecast & pencapaian | **Ya** |
| **Cancel** | Dibatalkan, wajib isi alasan | Tidak |

Hanya **Confirm** yang dihitung ke angka forecast dan pencapaian budget. Inquiry sampai Tentative masuk **Pipeline**.

## Input forecast (booking baru)

1. Klik **Input Forecast** di sidebar. Bisa juga klik kotak kosong di tabel Meeting Room, maka tanggal dan ruang langsung terisi.
2. Isi **Company / nama event**, segment, sales in charge, kontak, status, dan cut off date bila ada. Status yang sedang terpilih berwarna penuh dengan tanda centang (Inquiry abu-abu, Lead biru, Tentative oranye, Confirm hijau).
3. **Akomodasi** (kamar): klik **Tambah kamar**, lalu isi tipe kamar, check-in, check-out, jumlah kamar, dan rate per malam. Room night dan revenue dihitung otomatis.
4. **Banquet / Meeting**: klik **Tambah acara**, lalu isi tanggal, jam mulai dan selesai, type of function, paket, pax, set up, paket rate, meals, dan **venue**. Venue bisa lebih dari satu ruang.
5. Isi minimal **satu baris** akomodasi atau banquet.
6. Lihat **Total estimasi revenue** di kanan, lalu klik **Simpan**.

Tips pengisian:

- Angka boleh diketik dengan titik, misalnya `1.250.000`.
- Memilih paket meeting akan mengisi paket rate otomatis dari harga di Master Data, bila rate masih kosong.
- Est. BQT revenue = pax × paket rate.

## Bentrok ruang dan ruang gabungan

- Saat memilih venue dan jam, aplikasi langsung memeriksa apakah ruang sudah terisi. Peringatan kuning muncul bila bentrok.
- Booking **Tentative/Confirm** tidak bisa disimpan bila bentrok dengan booking Tentative/Confirm lain di ruang dan jam yang sama.
- **Ruang gabungan** ikut diperiksa: Jati = Jati 1 + Jati 2, Cemara = Cemara 1 + Cemara 2, Pakis = Pakis 1 + Pakis 2. Booking "Jati" bentrok dengan "Jati 1" di jam yang sama, dan sebaliknya.
- Admin/Manager bisa mencentang **Izinkan walau bentrok** bila ruang memang dipakai bersama atau sudah dikoordinasikan.

## Daftar forecast, edit, dan cancel

- **Daftar Forecast** menampilkan booking yang punya malam menginap atau acara di periode **Dari tanggal** s/d **Sampai tanggal**. Filter status, sales, atau cari nama company. Booking cancel disembunyikan kecuali difilter.
- Tombol **Edit** ada di kolom **Aksi** setiap baris (bila Anda berhak mengubah). Klik nama company untuk melihat detail.
- **Ganti status cepat**: klik label status di baris booking (ada tanda ▾), lalu pilih status baru. Tidak perlu membuka form edit.
  - Pindah ke Tentative/Confirm tetap dicek bentrok meeting room. Bila bentrok, status tidak berubah dan muncul pesan.
  - Pilih **Cancel…** lalu isi alasan (wajib) dan klik **Cancel booking**.
- **Cancel**: buka detail booking, klik **Cancel booking**, lalu isi alasan (wajib). Booking cancel tidak bisa diedit lagi.
- Sales hanya bisa mengubah booking miliknya. Manager/Admin bisa mengubah semua booking.

## Meeting room (availability)

- Tabel ruang × tanggal, default **minggu ini** (Senin–Minggu).
- Tombol **Minggu lalu / Minggu ini / Minggu depan**, atau pilih **Dari tanggal – Sampai tanggal** lalu klik **Tampilkan** (maksimal 31 hari).
- Warna: **hijau** = confirm, **oranye putus-putus** = tentative, **putih bergaris** = inquiry/lead, **arsir abu-abu** = terpakai lewat ruang gabungan ("via Jati"), **abu polos** = kosong.
- Klik kotak kosong untuk langsung membuat inquiry di ruang dan tanggal itu.

## Revenue Room (VHP)

Hanya Admin dan Manager. Angka room revenue actual diambil dari VHP supaya sama persis dengan laporan hotel.

- **Input harian**: pilih tanggal, isi room available, room sold, room revenue nett, complimentary, dan house use. Occupancy, ARR, dan RevPAR dihitung otomatis.
- Centang **Kunci tanggal ini** supaya tidak berubah tanpa sengaja. Tanggal yang terkunci harus diklik **Buka kunci** dulu sebelum diubah.
- **Import Excel/CSV**: unduh **template**, isi kolom `business_date, rooms_available, rooms_sold, room_revenue, complimentary, house_use`, lalu upload. Periksa **preview**, lalu klik **Simpan**. Tanggal boleh `2026-12-06` atau `06/12/2026` (hari dulu). Maksimal 400 baris per file. Tanggal yang terkunci dilewati.
- Tanggal di masa depan tidak bisa diinput.

## Forecast vs Budget

- Tabel 12 bulan: **Room** (actual VHP, forecast, total), **Banquet** (confirm), dan **Total**, masing-masing dengan budget, **variance** (selisih, merah bila kurang), dan **% pencapaian**. Ada juga kolom Pipeline dan total setahun.
- Pilih **Tahun** di kanan atas. Klik nama bulan untuk membuka dashboard bulan itu.
- Tombol **Excel** mengunduh laporan dengan angka lengkap.
- **Input budget** (Admin/Manager): klik **Input budget [tahun]**. Isi 12 bulan sekaligus (Room, Banquet, F&B Outlet, Other).
  - Bisa **tempel blok sel dari Excel**: salin beberapa baris dan kolom, klik kotak awal, lalu tempel (Ctrl+V).
  - Tombol **Salin dari tahun lalu** mengisi semua bulan dengan budget tahun sebelumnya.
  - Mengosongkan semua kolom satu bulan akan menghapus budget bulan itu.
  - Dashboard memakai Budget Room + Banquet. F&B Outlet dan Other disimpan sebagai catatan.

## Report by Segment

Menu **Report by Segment** menunjukkan dari mana pendapatan tiap segment (Corporate, Government, Travel Agent, dan lain-lain) dan tiap sales. Semua role bisa membuka laporan ini.

- Pilih **Dari tanggal** s/d **Sampai tanggal** (maksimal 2 tahun) atau tombol cepat, dan basis **Nett / Gross** seperti di dashboard.
- Kartu atas: total pendapatan confirm, porsi Room/Banquet, segment terbesar, dan pipeline.
- Grafik batang membandingkan Room vs Banquet per segment, dan grafik donat menunjukkan porsi tiap segment.
- Tabel **Ringkasan** berisi jumlah booking, room nights, room revenue, ARR, banquet revenue, pax, total, % share, dan pipeline.
- Bagian **Sumber pendapatan tiap segment** merinci pendapatan per tipe kamar (Room) dan per type of function (Banquet), lengkap dengan 5 company terbesar.
- Hanya booking **confirm** yang dihitung ke total. Inquiry s/d tentative tampil sebagai **pipeline**, dan cancel tidak dihitung.
- Room revenue di laporan ini dihitung dari rate booking (kamar × malam di periode), karena data VHP tidak memiliki segment. Jadi angkanya bisa berbeda dengan actual VHP di dashboard.
- Booking tanpa segment masuk ke baris **Tanpa segment**. Isi segment di form booking supaya laporan akurat.
- **Sales Performance**: per sales berisi jumlah booking, room nights, room revenue, banquet revenue, pax, total, % share, dan pipeline. Di bawahnya ada matriks **Sales × Segment** yang menunjukkan pendapatan tiap sales dari tiap segment.
- Klik **Excel** untuk mengunduh 5 sheet: Ringkasan, Sumber Pendapatan, Top Company, Sales Performance, dan Sales x Segment.

## Laporan dan export Excel

Pilih periode sekali di atas (Dari tanggal s/d Sampai tanggal), lalu klik download pada laporan yang dibutuhkan.

- **Forecast**: kolom seperti file Excel lama, semua status kecuali cancel.
- **Cancel list**: booking yang dibatalkan beserta alasannya.
- **Kontak PIC**: daftar **Nama Company, PIC, dan No. Telepon PIC** dari booking di periode itu, beserta segment, sales, jumlah booking, dan status terakhir. Klik **Lihat** untuk tampilan di layar (bisa filter status/sales dan cari). Nomor telepon bisa diklik untuk menelepon atau dibuka di WhatsApp (**WA**). Company + PIC + nomor yang sama hanya muncul sekali.
- **Segment & Sales Performance**: membuka Report by Segment untuk periode yang sama.
- **Revenue room VHP** (Admin/Manager): actual harian dengan occupancy, ARR, dan RevPAR.
- **Forecast vs Budget**: dari menu Forecast vs Budget, tombol Excel.

## Master data

Admin dan Manager. Tab yang tersedia: Meeting Room, Paket Meeting, Tipe Kamar, Type of Function, Set Up, Segment, dan Budget Bulanan.

- Klik **Edit** pada baris untuk mengubah, atau isi form kanan untuk menambah.
- Data yang sudah dipakai booking sebaiknya **dinonaktifkan** (hilangkan centang Aktif), bukan dihapus.
- **Meeting Room → Terdiri dari**: centang ruang bagian bila ruang itu gabungan (misalnya Jati = Jati 1 + Jati 2). Ruang bagian tidak boleh berupa ruang gabungan.
- Isi **harga paket** dan **rate default tipe kamar** supaya form booking terisi otomatis.

## Pengguna (khusus Admin)

- Tambah user: isi nama (dipakai saat login), role, dan PIN 5 digit.
- Ubah role, nonaktifkan user yang sudah keluar, atau reset PIN.
- Admin tidak bisa menurunkan role atau menonaktifkan dirinya sendiri. Sebaiknya ada minimal 2 akun Admin.

## Share read-only

Admin dan Manager bisa membuat **link tanpa login** untuk GM atau Owner.

- Pilih isi yang dibagikan (dashboard dan/atau meeting room) dan masa berlaku.
- Link bisa **dinonaktifkan** kapan saja. Jumlah akses dan waktu akses terakhir tercatat.
- Penerima link hanya bisa melihat, tidak bisa mengubah apa pun.

## Riwayat perubahan

Admin dan Manager bisa melihat siapa mengubah apa dan kapan: booking, revenue, master data, budget, user, share link, tema, serta login/logout. Bawaannya 30 hari terakhir; ubah lewat filter tanggal.

## Pertanyaan umum

- **Kenapa booking saya tidak masuk angka dashboard?** Hanya status **Confirm** yang dihitung. Inquiry sampai Tentative masuk Pipeline. Pastikan juga tanggalnya ada di periode yang sedang dilihat.
- **Kenapa room revenue di dashboard berbeda dengan booking?** Untuk tanggal yang sudah ada data VHP, dashboard memakai angka VHP (actual), bukan rate booking.
- **Tidak bisa simpan karena bentrok?** Pilih ruang atau jam lain, ubah status ke Inquiry/Lead, atau minta Manager mencentang "Izinkan walau bentrok".
- **Tidak bisa edit booking?** Sales hanya bisa mengubah booking miliknya, dan booking cancel tidak bisa diubah.
- **Halaman "page expired" (419)?** Sesi habis. Muat ulang halaman, lalu login lagi.
- **Akun terkunci?** Tunggu 15 menit, atau minta Admin me-reset PIN.
