# Panduan Pengguna Forecast Sales Grand Artos

Aplikasi ini menggantikan file Excel *Forecast Update* untuk tim Sales & Marketing Grand Artos Hotel.
Semua inquiry dan booking dicatat di sini, sehingga dashboard, ketersediaan meeting room, dan
pencapaian terhadap budget selalu terbarui otomatis.

## Masuk dan keluar

- Buka alamat aplikasi, ketik **nama** Anda, lalu **PIN 5 digit**. PIN bisa diketik atau ditekan di keypad layar.
- Setelah 5 kali salah PIN, akun dikunci **15 menit**. Tunggu, atau minta Admin me-reset PIN.
- **Ganti PIN** sendiri lewat menu **Ganti PIN** di bawah sidebar. Masukkan PIN lama, lalu PIN baru dua kali.
- Lupa PIN: hubungi **Admin**. Hanya Admin yang bisa me-reset PIN.
- Klik **Keluar** di bawah sidebar setelah selesai, terutama di komputer bersama. Bila tidak ada aktivitas selama beberapa jam, Anda otomatis keluar dan perlu login lagi.

## Role dan hak akses

| Role | Bisa melakukan |
|---|---|
| **Admin** | Semua menu, termasuk **Pengguna** (tambah user, ubah role, reset PIN). |
| **Manager / DOSM** | Sama seperti Admin, kecuali menu Pengguna. Bisa input forecast revenue room, master data, budget, share link, melihat riwayat, dan mengedit semua booking. |
| **Sales** | Input forecast, mengedit dan cancel booking **miliknya sendiri**, melihat dashboard, meeting room, Forecast vs Budget, dan laporan. |
| **Viewer** | Hanya melihat (read only): dashboard, daftar forecast, meeting room, Forecast vs Budget, dan laporan. |

## Tampilan dan menu

- **Komputer/laptop**: **sidebar** di kiri berisi semua menu. Klik tombol bulat **«** di tepi kanan sidebar (atau **Perkecil menu** di bawah) untuk menyisakan ikon saja; klik **»** untuk melebarkan lagi. Pilihan ini diingat browser.
- **HP dan tablet**: menu ada di **bawah layar**: **Dashboard**, **Forecast** (daftar), **Input** (tombol + di tengah, untuk Admin/Manager/Sales), **Ruang** (meeting room), dan **Menu** (☰). Viewer melihat **Segment** menggantikan Input. Ketuk **Menu** untuk membuka semua menu lain, Tema, Ganti PIN, dan Keluar; tutup dengan ✕, mengetuk area gelap, atau tombol Esc.
- **Tema tampilan** (hanya Admin/Manager): klik **Tema** di bawah sidebar lalu pilih **Glass Gradasi** (kartu kaca 3D di atas latar gelap penuh warna, bawaan), **Glass Solid** (kartu kaca yang sama di atas latar satu warna teal), **Glass Navy Gold** (kartu kaca di atas latar gradasi navy dengan tombol emas), atau **Klasik** (terang dan sederhana). Tema yang dipilih berlaku untuk **semua pengguna**. Sales dan Viewer tidak bisa mengganti tema.
- **Filter tanggal**: hampir semua halaman punya filter **Dari tanggal** s/d **Sampai tanggal** dan tombol cepat **Hari ini**, **Minggu ini**, **Bulan ini**, **Bulan lalu**, **Tahun ini**. Bawaannya bulan berjalan.
- **Tanya Trisna**: tombol chat bulat di kanan bawah (di HP, tepat di atas menu bawah). Tanyakan cara memakai aplikasi, misalnya "cara input booking banquet". Lihat bagian **Tanya Trisna** di bawah.

## Dashboard

Pilih periode lewat **Dari tanggal** s/d **Sampai tanggal** (atau tombol cepat), lalu klik **Tampilkan**. Revenue yang dihitung **hanya yang jatuh di tanggal tersebut**. Rumus lengkap ada di bagian **Rumus perhitungan**.

**Basis revenue Nett / Gross** (pilihan di kanan filter, diingat selama login):

- **Nett** (bawaan): sudah dikurangi tax & service 21%. Rate booking (gross) dibagi 1,21, misalnya Rp 121.000 menjadi Rp 100.000. Forecast revenue room dan budget tidak diubah karena sudah nett.
- **Gross**: termasuk tax & service. Rate booking apa adanya, sedangkan forecast revenue room dan budget dikali 1,21.
- Persentase pencapaian terhadap budget sama di kedua basis; yang berubah hanya nominalnya.

Isi kartu:

- **Total Room + Banquet**: room revenue ditambah banquet confirm.
- Setiap kartu (kecuali Pipeline) membandingkan dengan budget:
  - Bila periode = **bulan penuh** (misalnya tombol **Bulan ini**): tampil budget bulan itu, % pencapaian, dan **kurang Rp … (…%)** atau **tercapai, lebih Rp …**.
  - Bila periode **sebagian bulan** (misalnya 10–31 Des): pembandingnya **Target periode** = budget yang dibagi rata per hari sesuai jumlah hari di filter (ditulis misalnya "22/31 hari"), supaya kekurangannya adil. Di bawahnya ada **Proyeksi** bulan penuh (tgl 1 s/d akhir bulan) dibanding **Budget penuh**, dan **Sisa yang harus dikejar** sampai akhir bulan.
- **Room Revenue (forecast room + booking)**: angka **Forecast Revenue Room** yang diisi Manager, **ditambah** room revenue booking **confirm** di periode. Keduanya dijumlahkan karena forecast Manager sudah di luar booking yang diinput sales di aplikasi.
- **Banquet / Catering**: total acara berstatus **confirm** di periode itu.
- **Pipeline**: booking inquiry, lead, dan tentative. Belum dihitung ke pencapaian.
- **Grafik Revenue per bulan**: forecast revenue room, on the book (booking confirm), dan budget untuk setahun.
- **Pencapaian per Sales**: revenue confirm per sales di periode itu (dari rate booking).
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
- Tombol **Edit** ada di kolom **Aksi** setiap baris (bila Anda berhak mengubah). Klik nama company untuk melihat **detail booking**: data umum, kontak PIC, rincian kamar dan acara, total estimasi, serta tombol Edit, Cancel, dan Hapus.
- **Ganti status cepat**: klik label status di baris booking (ada tanda ▾), lalu pilih status baru. Tidak perlu membuka form edit.
  - Pindah ke Tentative/Confirm tetap dicek bentrok meeting room. Bila bentrok, status tidak berubah dan muncul pesan.
  - Pilih **Cancel…** lalu isi alasan (wajib) dan klik **Cancel booking**.
- **Cancel**: buka detail booking, klik **Cancel booking**, lalu isi alasan (wajib). Booking cancel tidak bisa diedit lagi atau diubah statusnya.
- **Hapus** (khusus Admin/Manager): tombol **Hapus** di detail booking, untuk data yang salah input atau dobel. Untuk booking yang batal, pakai **Cancel** supaya tercatat di cancel list.
- Sales hanya bisa mengubah booking miliknya. Manager/Admin bisa mengubah semua booking.

## Meeting room (availability)

- Tabel ruang × tanggal, default **minggu ini** (Senin–Minggu).
- Tombol **Minggu lalu / Minggu ini / Minggu depan**, atau pilih **Dari tanggal – Sampai tanggal** lalu klik **Tampilkan** (maksimal 31 hari).
- Warna: **hijau** = confirm, **oranye putus-putus** = tentative, **putih bergaris** = inquiry/lead, **arsir abu-abu** = terpakai lewat ruang gabungan ("via Jati"), **abu polos** = kosong.
- Klik kotak kosong untuk langsung membuat inquiry di ruang dan tanggal itu.
- Di HP (atau layar sempit), geser tabel ke samping untuk melihat tanggal lain; kolom **nama ruang tetap di kiri** sehingga selalu terlihat.

## Forecast Revenue Room

Hanya Admin dan Manager (Sales Manager). Dipakai untuk mengisi **forecast revenue room** per tanggal, di luar booking yang diinput sales di aplikasi. Di dashboard, angka ini **dijumlahkan** dengan room revenue booking confirm.

- **Input per tanggal**: pilih tanggal **berapa pun** (yang sudah lewat maupun yang akan datang), isi room available, room sold, room revenue nett, complimentary, dan house use. Occupancy, ARR, dan RevPAR dihitung otomatis.
- **Ubah kapan saja**: klik **Ubah** di tabel, atau isi lagi tanggal yang sama; angkanya diganti, tidak dobel. Tidak ada kunci tanggal.
- **Hapus**: klik **Hapus** di tabel bila tanggal salah input.
- **Import Excel/CSV**: unduh **template**, isi kolom `business_date, rooms_available, rooms_sold, room_revenue, complimentary, house_use`, lalu upload. Periksa **preview**, lalu klik **Simpan**. Tanggal boleh `2026-12-06` atau `06/12/2026` (hari dulu). Maksimal 400 baris per file. Tanggal yang sudah ada akan diganti.
- Setiap input, perubahan, dan penghapusan tercatat di **Riwayat Perubahan** (siapa, kapan, nilai lama → baru).
- Filter **Dari tanggal** s/d **Sampai tanggal** di atas tabel mengatur kartu ringkasan (room revenue, room sold, occupancy, ARR periode) dan tombol **Export**.

## Forecast vs Budget

- Tabel 12 bulan: **Room** (forecast room, booking confirm, total), **Banquet** (confirm), dan **Total**, masing-masing dengan budget, **variance** (selisih, merah bila kurang), dan **% pencapaian**. Ada juga kolom Pipeline dan total setahun.
- Pilih **Tahun** dan basis **Nett / Gross** di kanan atas. Klik nama bulan untuk membuka dashboard bulan itu.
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
- Room revenue di laporan ini dihitung dari rate booking (kamar × malam di periode), karena Forecast Revenue Room tidak memiliki segment. Jadi total room di sini tidak termasuk Forecast Revenue Room yang ada di dashboard.
- Booking tanpa segment masuk ke baris **Tanpa segment**. Isi segment di form booking supaya laporan akurat.
- **Sales Performance**: per sales berisi jumlah booking, room nights, room revenue, banquet revenue, pax, total, % share, dan pipeline. Di bawahnya ada matriks **Sales × Segment** yang menunjukkan pendapatan tiap sales dari tiap segment.
- Klik **Excel** untuk mengunduh 5 sheet: Ringkasan, Sumber Pendapatan, Top Company, Sales Performance, dan Sales x Segment.

## Laporan dan export Excel

Pilih periode sekali di atas (Dari tanggal s/d Sampai tanggal), lalu klik download pada laporan yang dibutuhkan.

- **Forecast**: kolom seperti file Excel lama, semua status kecuali cancel.
- **Cancel list**: booking yang dibatalkan beserta alasannya.
- **Kontak PIC**: daftar **Nama Company, PIC, dan No. Telepon PIC** dari booking di periode itu, beserta segment, sales, jumlah booking, dan status terakhir. Klik **Lihat** untuk tampilan di layar (bisa filter status/sales dan cari). Nomor telepon bisa diklik untuk menelepon atau dibuka di WhatsApp (**WA**). Company + PIC + nomor yang sama hanya muncul sekali.
- **Segment & Sales Performance**: membuka Report by Segment untuk periode yang sama.
- **Forecast revenue room** (Admin/Manager): per tanggal dengan occupancy, ARR, dan RevPAR.
- **Forecast vs Budget**: dari menu Forecast vs Budget, tombol Excel.

## Master data

Admin dan Manager. Tab yang tersedia: Meeting Room, Paket Meeting, Tipe Kamar, Type of Function, Set Up, Segment, dan Budget Bulanan. Admin juga melihat tab **AI Tanya Trisna**.

- Klik **Edit** pada baris untuk mengubah, atau isi form kanan untuk menambah.
- Data yang sudah dipakai booking sebaiknya **dinonaktifkan** (hilangkan centang Aktif), bukan dihapus.
- **Meeting Room → Terdiri dari**: centang ruang bagian bila ruang itu gabungan (misalnya Jati = Jati 1 + Jati 2). Ruang bagian tidak boleh berupa ruang gabungan.
- Isi **harga paket** dan **rate default tipe kamar** supaya form booking terisi otomatis.

**AI Tanya Trisna (khusus Admin)**: tempat memasang kunci API Gemini supaya Trisna menjawab dengan AI.

1. Buat kunci gratis di **aistudio.google.com/apikey** (login akun Google), lalu salin.
2. Buka **Master Data → AI Tanya Trisna**, tempel di **Kunci API**, pilih **Model**, lalu klik **Simpan**.
3. Klik **Tes kunci** untuk memastikan kunci diterima Google (tidak memakai kuota tanya-jawab).

- Kunci disimpan terenkripsi dan hanya 4 karakter terakhir yang ditampilkan. Untuk mengganti, tempel kunci baru; kosongkan kolom bila hanya mengganti model.
- Kunci di aplikasi dipakai lebih dulu daripada kunci di file `.env` server. **Hapus kunci** mengembalikan Trisna ke kunci `.env` (bila ada) atau ke mode panduan.
- Manager, Sales, dan Viewer tidak bisa melihat atau mengubah pengaturan ini. Setiap perubahan tercatat di Riwayat tanpa isi kunci.

## Pengguna (khusus Admin)

- Tambah user: isi nama (dipakai saat login), role, dan PIN 5 digit.
- Ubah role, nonaktifkan user yang sudah keluar, atau reset PIN.
- Admin tidak bisa menurunkan role atau menonaktifkan dirinya sendiri. Sebaiknya ada minimal 2 akun Admin.

## Share read-only

Admin dan Manager bisa membuat **link tanpa login** untuk GM atau Owner.

- Pilih isi yang dibagikan (dashboard dan/atau meeting room) dan masa berlaku.
- Link bisa **dinonaktifkan** kapan saja. Jumlah akses dan waktu akses terakhir tercatat.
- Penerima link hanya bisa melihat, tidak bisa mengubah apa pun. Penerima tetap bisa mengganti periode (filter tanggal) dan basis Nett/Gross di halaman tersebut.

## Riwayat perubahan

Admin dan Manager bisa melihat siapa mengubah apa dan kapan: booking, revenue, master data, budget, user, share link, tema, pengaturan AI Trisna, serta login/logout. Bawaannya 30 hari terakhir; ubah lewat filter tanggal, dan saring dengan **Jenis data**. Untuk perubahan data, tampil nilai lama → nilai baru.

## Tanya Trisna

Trisna adalah asisten chat di kanan bawah setiap halaman (juga tombol **Tanya Trisna** di halaman Panduan).

- Ketik pertanyaan lalu tekan **Enter** (Shift+Enter untuk baris baru), atau klik salah satu contoh pertanyaan.
- **Mode AI (Gemini)**: bila Admin sudah memasang kunci Gemini (di **Master Data → AI Tanya Trisna**), Trisna menjawab seperti asisten, berdasarkan panduan ini dan sesuai role Anda, dan bisa melanjutkan percakapan.
- **Mode panduan**: bila AI belum dipasang, kuota gratis habis, atau sedang gangguan, Trisna menampilkan bagian panduan yang paling cocok.
- Setiap jawaban menyertakan tautan ke bagian panduan terkait. Maksimal 20 pertanyaan per menit.
- Trisna tidak bisa mengubah data dan tidak akan pernah menanyakan PIN. Periksa kembali angka penting di menu terkait.
- Riwayat chat hanya tersimpan di tab browser dan terhapus saat logout atau tab ditutup. Tombol **Baru** memulai percakapan baru.

## Rumus perhitungan

Semua angka hanya menghitung status **Confirm**, kecuali Pipeline. Malam menginap dihitung dari tanggal check-in sampai sehari sebelum check-out (check-in 10, check-out 12 = 2 malam: tanggal 10 dan 11).

**Forecast Revenue Room**

| Angka | Rumus |
|---|---|
| Occupancy | room sold ÷ room available |
| ARR | room revenue ÷ room sold |
| RevPAR | room revenue ÷ room available |

**Dashboard**

| Angka | Rumus |
|---|---|
| Forecast room | jumlah input **Forecast Revenue Room** di periode (sudah nett) |
| Room booking | jumlah (kamar × rate × malam) booking confirm untuk malam yang jatuh di periode |
| Room revenue | forecast room + room booking (dijumlahkan) |
| Est. BQT revenue per acara | pax × paket rate |
| Banquet | jumlah Est. BQT revenue acara confirm yang tanggalnya di periode |
| Total | room revenue + banquet |
| Pipeline | sama seperti room forecast + banquet, tetapi untuk status Inquiry, Lead, dan Tentative |
| Pencapaian per sales | (kamar × rate × malam di periode) + banquet, per sales, booking confirm |

**Basis Nett / Gross** (tax & service 21%)

| Basis | Booking (rate gross) | Forecast revenue room & budget (nett) |
|---|---|---|
| Nett (bawaan) | rate ÷ 1,21 | apa adanya |
| Gross | apa adanya | nilai × 1,21 |

Contoh: rate Rp 1.210.000 → Nett Rp 1.000.000. % pencapaian sama di kedua basis.

**Budget, target, dan proyeksi**

| Angka | Rumus |
|---|---|
| Budget penuh | jumlah budget (Room + Banquet) semua bulan yang tersentuh periode |
| Target periode (prorata) | untuk tiap bulan: budget bulan ÷ jumlah hari bulan itu × jumlah hari periode di bulan itu, lalu dijumlah |
| % pencapaian | revenue periode ÷ target periode (bulan penuh: ÷ budget penuh) |
| Kurang | target periode − revenue periode; % kurang = kurang ÷ target periode |
| Proyeksi | revenue dari tanggal 1 bulan pertama s/d akhir bulan terakhir periode |
| % proyeksi | proyeksi ÷ budget penuh |
| Sisa yang harus dikejar | budget penuh − proyeksi (0 bila sudah tercapai) |

Contoh: budget banquet Desember Rp 31 jt (Rp 1 jt per hari). Acara confirm tanggal 5 Des Rp 4 jt dan 20 Des Rp 10 jt. Filter **10–31 Des** (22 hari):

- Revenue periode = Rp 10 jt.
- Target periode = Rp 31 jt ÷ 31 × 22 = Rp 22 jt → pencapaian 45%, **kurang Rp 12 jt (55%)**.
- Proyeksi Desember = Rp 4 jt + Rp 10 jt = Rp 14 jt → 45% dari budget penuh Rp 31 jt.
- Sisa yang harus dikejar = Rp 31 jt − Rp 14 jt = **Rp 17 jt**.

Rentang lintas bulan, misalnya 30 Des – 2 Jan: target = (budget Des ÷ 31 × 2) + (budget Jan ÷ 31 × 2).

**Forecast vs Budget (12 bulan)**

| Angka | Rumus |
|---|---|
| Variance | forecast (room + banquet) − budget; merah bila negatif |
| % pencapaian | forecast ÷ budget |

**Report by Segment & Sales Performance**

| Angka | Rumus |
|---|---|
| Room revenue | kamar × rate × malam yang jatuh di periode (rate booking saja, tanpa Forecast Revenue Room) |
| ARR booking | room revenue ÷ room nights |
| Total | room revenue + banquet |
| % share | total segment (atau sales) ÷ total semua segment |
| Pipeline | nilai booking Inquiry, Lead, dan Tentative di periode |

## Pertanyaan umum

- **Kenapa booking saya tidak masuk angka dashboard?** Hanya status **Confirm** yang dihitung. Inquiry sampai Tentative masuk Pipeline. Pastikan juga tanggalnya ada di periode yang sedang dilihat.
- **Kenapa room revenue di dashboard lebih besar dari booking?** Dashboard menjumlahkan booking confirm dengan **Forecast Revenue Room** yang diisi Manager. Selain itu, basis **Nett** membagi rate booking dengan 1,21.
- **Kenapa kekurangan budget besar saat filter sebagian bulan?** Lihat baris **Target periode**: kekurangan dihitung dari budget yang dibagi rata per hari, bukan budget penuh. Untuk melihat posisi sampai akhir bulan, lihat **Proyeksi** dan **Sisa yang harus dikejar**.
- **Kenapa total di Report by Segment berbeda dengan dashboard?** Report by Segment hanya memakai rate booking untuk kamar, karena Forecast Revenue Room tidak memiliki segment. Dashboard menambahkan Forecast Revenue Room.
- **Angka Nett dan Gross mana yang dipakai?** Nett untuk dibandingkan dengan budget dan forecast revenue room. Gross untuk melihat nilai yang dibayar tamu.
- **Tidak bisa simpan karena bentrok?** Pilih ruang atau jam lain, ubah status ke Inquiry/Lead, atau minta Manager mencentang "Izinkan walau bentrok".
- **Tidak bisa edit booking?** Sales hanya bisa mengubah booking miliknya, dan booking cancel tidak bisa diubah.
- **Halaman "page expired" (419)?** Sesi habis. Muat ulang halaman, lalu login lagi.
- **Akun terkunci?** Tunggu 15 menit, atau minta Admin me-reset PIN.
