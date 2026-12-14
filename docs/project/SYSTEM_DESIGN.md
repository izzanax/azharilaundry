# SYSTEM_DESIGN — Perilaku Aktual Website Azharilaundry
## Baseline alur dan kewenangan berdasarkan source yang diperiksa

**Versi:** 1.4  
**Tanggal evaluasi:** 14 Desember 2026  
**Status:** dokumentasi *as-built* untuk branch `main`; bukan spesifikasi fitur masa depan.

**Acuan source:** `izzanax/azharilaundry`, commit `7afe9bde17c49f76a0d38079b5a8cc1e1224211b`. Pemeriksaan berfokus pada `routes/web.php`, controller, model, Blade view, schema contract, migration, dan konfigurasi test. Tidak dilakukan eksekusi browser, PHPUnit, atau query ke database lokal pada evaluasi ini.

> Ketentuan utama: bila ada teks lama yang menyebut fitur yang tidak memiliki route/alur pada website sekarang, perlakukan sebagai catatan lama atau rencana, bukan perilaku aktif. Dokumen ini menjelaskan alur saat ini dan mencatat batasannya secara terbuka.

## 1. Konsep sistem

Azharilaundry adalah Laravel monolith untuk satu outlet. Antarmuka dirender dengan Blade; request web diproses oleh middleware dan controller, lalu berinteraksi dengan model/query database MySQL.

Tiga role:
- `kasir`: menjalankan transaksi dan tugas operasional dalam kewenangannya;
- `admin`: mengelola layanan, akun Kasir, penugasan, transaksi operasional, rekonsiliasi/koreksi pembayaran, serta laporan;
- `owner`: memantau data global secara read-only, dengan pengecualian penerbitan kode pemulihan Kasir pada halaman khusus.

Pelanggan adalah pihak yang dilayani, bukan pengguna yang login.

Pemisahan state:
- Status laundry: `diproses`, `siap_diambil`, `sudah_diambil`.
- Status pembayaran: `belum_dibayar`, `lunas`.
- Status catatan pembayaran mencakup catatan sah dan catatan yang dikoreksi.
- Pembatalan/refund tidak memiliki workflow aktif pada website yang diperiksa; jangan menganggapnya state atau proses yang tersedia.

## 2. Matriks kewenangan aktual

| Aktivitas | Kasir/Karyawan | Admin | Owner |
|---|---|---|---|
| Login/logout | Ya | Ya | Ya |
| Mengubah email/kata sandi sendiri | Ya | Tidak melalui UI yang diperiksa | Tidak melalui UI yang diperiksa |
| Melihat master layanan | Aktif saja | Semua | Semua |
| Menambah/mengubah/menghapus/mengaktifkan layanan | Tidak | Ya | Tidak |
| Membuat transaksi | Ya | Tidak ada alur normal | Tidak |
| Melihat daftar transaksi | Cakupan sendiri/penugasan aktif dan pencarian terbatas | Global | Global |
| Melihat detail transaksi | Cakupan sendiri/penugasan aktif; ada fallback pencarian 5 hari untuk nomor persis yang belum diambil | Global | Global |
| Mengubah status laundry | Pembuat atau Kasir dengan penugasan aktif | Ya | Tidak |
| Mengubah estimasi | Kasir pembuat sebelum estimasi terkunci | Ya, dengan alasan | Tidak |
| Menetapkan/mencabut penugasan Kasir | Tidak | Ya | Tidak |
| Pembayaran tunai normal | Ya, untuk transaksi yang menjadi kewenangannya | Tidak ada alur pembayaran normal | Tidak |
| Rekonsiliasi/koreksi catatan pembayaran | Tidak | Ya | Tidak |
| Pratinjau/menerbitkan nota | Transaksi yang menjadi kewenangannya | Ya | Tidak |
| Melihat arsip/snapshot nota | Dalam cakupan akses transaksi | Ya | Ya |
| Melihat dashboard/laporan global dan ekspor CSV | Tidak | Ya | Ya, read-only |
| Mengelola akun Kasir | Tidak | Ya | Tidak |
| Menerbitkan kode pemulihan Kasir | Tidak | Ya | Ya, halaman khusus |
| Melihat halaman audit log terpadu | Tidak tersedia | Tidak tersedia | Tidak tersedia |

### Catatan cakupan transaksi Kasir

1. Daftar kerja Kasir mencakup transaksi yang dibuat olehnya dan belum berstatus `sudah_diambil`, serta transaksi yang sedang memiliki penugasan aktif kepadanya.
2. Pencarian transaksi lintas Kasir menggunakan nomor transaksi lengkap, dibatasi lima hari kalender Asia/Jakarta terakhir, dan tidak mencakup transaksi `sudah_diambil`.
3. Detail transaksi bagi Kasir diizinkan jika ia pembuat dan transaksi belum diambil, atau ia memiliki penugasan aktif. Ada fallback untuk nomor persis pada rentang lima hari jika status belum diambil.
4. Dashboard menampilkan tabel riwayat selesai untuk transaksi yang dibuat atau pernah ditugaskan kepada Kasir, tetapi route detail tidak selalu memberi akses kepada Kasir setelah transaksi selesai. Selain itu, endpoint PATCH status/estimasi mempunyai pemeriksaan izin tersendiri yang tidak selalu menolak transaksi selesai. Hak baca dan hak tulis karena itu belum konsisten; lihat GAP-01 dan GAP-11.

## 3. Route web dan middleware

Semua route aplikasi setelah login berada dalam kelompok middleware `auth`, `auth.session`, dan `akun.aktif`; pembatasan role diterapkan melalui middleware `peran` pada route atau melalui pemeriksaan tambahan di controller.

### 3.1 Route guest
- `GET/POST /masuk`: halaman dan proses login; POST menggunakan throttle login.
- `GET/POST /reset-kasir`: formulir pemulihan Kasir dengan kode; POST dibatasi throttle.

### 3.2 Route pengguna terautentikasi
- `GET /`: dashboard Kasir/Admin/Owner.
- `POST /keluar`: logout.
- `GET /layanan`, `GET /layanan/{layanan}`: daftar dan detail layanan bagi ketiga role; isi daftar dibatasi untuk Kasir pada layanan aktif.
- `GET /transaksi`, `GET /transaksi/nomor/{kode}`: daftar dan detail transaksi bagi ketiga role dengan otorisasi tambahan.
- `GET /transaksi/nomor/{kode}/nota/preview`, `POST .../nota/terbitkan`, `GET .../nota`, `GET .../nota/riwayat/{penerbitan}`: nota, riwayat penerbitan, dan snapshot. Role yang dapat menerbitkan lebih sempit daripada role yang dapat membaca arsip.
- `PATCH /transaksi/{transaksi}/status`, `PATCH .../estimasi`: Kasir/Admin.
- `GET /transaksi/buat`, `POST /transaksi`, dan `GET /transaksi/{transaksi}/selesai`: formulir, penyimpanan, serta halaman selesai transaksi oleh Kasir.
- `GET/POST /transaksi/{transaksi}/pembayaran`, `GET /pembayaran/{pembayaran}/berhasil`: pembayaran normal Kasir.
- `GET /laporan` dan `GET /laporan/transaksi.csv`: halaman laporan serta ekspor CSV bagi Admin/Owner.
- `GET/POST/PUT/PATCH/DELETE /admin/layanan...`: pengelolaan layanan oleh Admin.
- `GET/POST/PUT/PATCH/DELETE /admin/pengguna...`: pengelolaan akun Kasir oleh Admin.
- `PUT/DELETE /admin/transaksi/{transaksi}/penugasan`: Admin menetapkan atau mencabut penugasan.
- `GET/POST /admin/transaksi/{transaksi}/rekonsiliasi` dan `POST .../koreksi-pembayaran`: Admin.
- `GET /kasir/profil`, `PUT /kasir/profil/surel`, `PUT /kasir/profil/kata-sandi`: profil Kasir.
- `GET /owner/pemulihan-kasir`, `POST /owner/pemulihan-kasir/{pengguna}/kode`: pengecualian khusus Owner untuk pemulihan Kasir.

Tidak ditemukan route website untuk pengelolaan profil pelanggan, catatan operasional, audit log umum, edit komersial transaksi, pembatalan, atau refund.

Endpoint `/ready` memeriksa koneksi database, tabel `migrations`, penanda baseline, dan catatan migration wajib.

## 4. Akun, autentikasi, dan pemulihan

### 4.1 Login dan sesi
- Model autentikasi adalah `Pengguna` dengan primary key `nomor_pengguna`.
- Username tersimpan pada `nama_pengguna`; email tersimpan pada `alamat_surel` dan boleh NULL.
- Login menerima username atau email. Status akun aktif dan role diperiksa server.
- Middleware khusus memeriksa sesi aktif dan status akun; role diperiksa menggunakan middleware `peran`/metode controller.
- Tidak ada registrasi publik dan tidak ada akun pelanggan.

### 4.2 Manajemen Kasir
- Hanya Admin yang dapat membuat/mengubah akun Kasir melalui halaman manajemen.
- Saat membuat akun, Admin menentukan password; password di-hash menggunakan Laravel.
- Password minimal 12 karakter. Alur yang relevan memeriksa maksimum 72 byte untuk kompatibilitas Bcrypt.
- Admin dapat mengubah data akun Kasir, mengaktifkan/menonaktifkan, melihat detail, dan menghapus akun hanya jika tidak ada keterkaitan/riwayat yang perlu dipertahankan.
- Form manajemen tidak memberi kemampuan membuat/mengubah role Owner.
- Kasir dapat mengubah email dan kata sandi sendiri; perubahan kata sandi meminta kata sandi lama.

### 4.3 Pemulihan
- Reset mandiri melalui email/Password Broker tidak tersedia.
- Kasir mengisi username, kode, dan password baru pada `/reset-kasir`.
- Kode diterbitkan Admin dari manajemen akun atau Owner dari halaman khusus; penerbit mengisi alasan.
- Kode disimpan sebagai hash, berlaku 15 menit, hanya untuk Kasir aktif, maksimum lima percobaan salah, dan kode baru membatalkan kode lama.
- Penerbitan dicatat pada `catatan_aktivitas_pengguna` dengan tindakan `kode_pemulihan_kasir_diterbitkan`. Kode/hash kode/password tidak boleh masuk audit.
- Admin/Owner memulihkan password melalui command `php artisan azharilaundry:reset-kata-sandi` pada terminal interaktif. Command meminta username dan password melalui prompt tersembunyi serta konfirmasi; perubahan hanya pada hash password.

## 5. Master layanan

- Model: `Layanan`.
- Enam data awal didefinisikan pada command interaktif `azharilaundry:inisialisasi-layanan`; command menambahkan layanan yang belum tersedia tanpa menimpa data existing.
- Nilai awal: Cuci Reguler Rp7.000/kg/2 hari; Cuci Express Rp12.000/kg/1 hari; Setrika Rp5.000/kg/1 hari; Dry Cleaning Rp25.000/kg/2 hari; Cuci Sepatu Rp35.000/pasang/1 hari; Cuci Jemur Rp10.000/kg/2 hari.
- Admin dapat menambah dan mengubah nama, deskripsi, satuan, tarif, serta durasi; dapat mengaktifkan/menonaktifkan.
- Penghapusan layanan hanya berhasil jika layanan belum digunakan dalam `rincian_transaksi`. Jika sudah digunakan, layanan harus dinonaktifkan agar histori rincian tetap terjaga.
- Kasir melihat layanan aktif saja; Admin dan Owner melihat seluruh layanan, termasuk yang nonaktif.
- Transaksi menyimpan snapshot data layanan sehingga perubahan master tidak mengubah rincian historis.

## 6. Alur pelanggan dan transaksi

### 6.1 Data pelanggan aktual
1. Kasir membuka halaman transaksi baru.
2. Kasir mengisi nama pelanggan, nomor telepon, dan alamat; seluruhnya wajib.
3. Nomor telepon divalidasi agar berisi angka 0–9.
4. Source membuat record baru pada `pelanggan` untuk transaksi tersebut, termasuk `kode_pelanggan` acak.
5. Snapshot nama, nomor telepon, dan alamat disimpan pada `transaksi`.

Tidak ada pencarian profil yang sudah ada, pemilihan pelanggan lama, pengubahan profil, atau peringatan nomor telepon yang sama dalam UI/controller transaksi saat ini. Jangan menggambar use case pencarian/edit pelanggan sebagai alur yang telah diterapkan.

### 6.2 Pembuatan transaksi
1. Kasir memilih satu atau lebih layanan aktif dan memasukkan jumlah bilangan bulat positif.
2. UI menampilkan satuan, tarif, subtotal, dan total preview untuk membantu Kasir. Data preview bukan sumber nilai final.
3. UI menampilkan Confirmation Dialog agar Kasir memeriksa nama/telepon/alamat, rincian, total, dan estimasi sebelum konfirmasi.
4. Form membawa UUID sebagai `kunci_pencegah_pengiriman_transaksi_ganda`.
5. Server memvalidasi pelanggan dan rincian, mengambil ulang master layanan aktif, menghitung ulang tarif/subtotal/total, serta memeriksa overflow nominal.
6. Server menggunakan `penghitung_nomor_transaksi` yang dikunci saat menaikkan nomor urutan untuk tanggal operasional Asia/Jakarta. Batas urutan adalah 9999 per tanggal.
7. Server membuat kode `AZH-YYYYMMDD-0001`, record pelanggan, record transaksi, dan seluruh rincian transaksi dalam transaksi database.
8. Data transaksi awal: `status_laundry = diproses`, `status_pembayaran = belum_dibayar`.
9. Estimasi awal dihitung dari durasi layanan terlama dan hari kalender.
10. Setelah penyimpanan berhasil, Kasir diarahkan ke halaman konfirmasi/detail transaksi.

### 6.3 Snapshot transaksi
Setiap rincian menyimpan:
- nomor layanan relasional;
- nama layanan saat transaksi;
- satuan saat transaksi;
- jumlah;
- tarif satuan saat transaksi;
- durasi pengerjaan saat transaksi;
- subtotal.

Data pelanggan pada snapshot transaksi menyimpan nama, nomor telepon, dan alamat. Nota memakai data snapshot transaksi dan snapshot penerbitan nota, bukan mengandalkan data master yang berubah setelahnya.

## 7. Alur pembayaran

### 7.1 Pembayaran normal Kasir
1. Kasir membuka transaksi yang berstatus `belum_dibayar` dan berada dalam kewenangannya.
2. Server mengunci record transaksi dan memeriksa status pembayaran terbaru.
3. Kasir mengisi uang tunai yang diterima dan UUID idempotensi.
4. Server menolak uang di bawah tagihan.
5. Jika cukup, server membuat payment record dengan tagihan dibayar, uang diterima, kembalian, metode `tunai`, penerima/pencatat, waktu UTC, status catatan sah, dan kunci idempotensi.
6. Dalam transaksi database yang sama, status pembayaran transaksi diubah menjadi `lunas`.
7. Pengguna diarahkan ke halaman pembayaran berhasil setelah transaksi database berhasil.

### 7.2 Rekonsiliasi Admin
- Admin membuka form rekonsiliasi untuk transaksi dan memeriksa apakah pembayaran telah tercatat.
- Form meminta Kasir penerima uang, jumlah uang diterima, kunci idempotensi, alasan pemeriksaan, dan hasil pemeriksaan.
- Bila catatan dengan kunci tersebut sudah ada untuk transaksi yang sama dan sah, source mengaitkan catatan rekonsiliasi ke payment record itu tanpa membuat payment kedua.
- Bila belum ada dan transaksi belum lunas, source membuat payment record susulan dan mengubah status menjadi lunas.
- Tabel `catatan_rekonsiliasi_pembayaran` menyimpan transaksi, payment, identitas penerima, Admin pemeriksa, nominal, waktu penerimaan sebenarnya, referensi insiden, alasan, hasil, dan waktu pencatatan.
- Batas penting: server saat ini hanya memvalidasi ID penerima sebagai pengguna yang ada; validasi bahwa ID tersebut benar-benar Kasir aktif belum ditegakkan server-side. Form dropdown bukan pengganti validasi backend.
- Pada pembuatan catatan susulan baru, `waktu_penerimaan_sebenarnya` diisi dengan waktu saat rekonsiliasi dibuat karena form tidak meminta waktu historis terpisah. Ini belum menjamin waktu sebenarnya uang diterima.

### 7.3 Koreksi pembayaran
- Koreksi hanya tersedia bagi Admin.
- Admin memasukkan alasan koreksi.
- Payment record sah ditandai `dikoreksi`.
- Source menulis histori ke `riwayat_koreksi_pembayaran` dengan kode pengecualian `G1-D3`, nominal/status sebelum dan sesudah, aktor, alasan, serta waktu.
- Status pembayaran transaksi berubah kembali menjadi `belum_dibayar`; status laundry tidak berubah.
- Koreksi ini bukan pembatalan transaksi dan tidak mengembalikan uang secara otomatis.
- Kondisi `sudah_diambil` + `belum_dibayar` dapat muncul setelah koreksi; halaman detail memberi peringatan khusus.

### 7.4 Risiko idempotensi pembayaran
Pada `PembayaranController::simpan`, bila UUID sudah ditemukan dalam transaksi database yang sama, source mengembalikan payment record tersebut sebelum membandingkan `nomor_urutan_transaksi` payment dengan transaksi request. Pemeriksaan relasi tersedia pada helper untuk jalur duplikasi/hasil belum pasti, tetapi bukan pada early-return utama. Ini merupakan celah yang perlu diperbaiki dan diuji; jangan mengasumsikan kunci aman dipakai lintas transaksi.

## 8. Nota, histori, dan cetak

1. Route pratinjau membaca status pembayaran transaksi saat ini untuk menentukan `jenis_nota`.
2. Nilai valid saat terbit adalah `belum_dibayar` atau `lunas`; controller memastikan status tidak berubah antara preview dan penerbitan.
3. Nota `lunas` memerlukan payment record sah dan menampilkan identitas penerima uang, uang diterima, serta kembalian.
4. Nota `belum_dibayar` menampilkan status belum dibayar dan tidak mempunyai data pembayaran.
5. Snapshot penerbitan pertama untuk setiap jenis nota disimpan ke `penerbitan_nota.data_nota_pada_saat_penerbitan`. Penerbitan ulang untuk jenis yang sama menggunakan snapshot pertama jenis tersebut, nomor terbitan bertambah, dan penanda salinan menjadi benar. Urutan/penanda terbitan dihitung terpisah untuk jenis `belum_dibayar` dan `lunas`.
6. Snapshot mencakup identitas pelanggan, informasi transaksi, rincian layanan, total, estimasi, Kasir pembuat, jenis nota, dan pembayaran bila lunas.
7. Alamat pelanggan tidak dicetak.
8. CSS nota menetapkan lebar 80 mm dan memanggil `window.print()` setelah penerbitan. Ini tetap menggunakan fasilitas cetak browser; printer fisik belum dianggap teruji.
9. Penerbitan nota pertama mengisi `estimasi_dikunci_pada` bila belum ada nilai, termasuk saat jenis nota Belum Dibayar.
10. Admin dapat menerbitkan nota untuk semua transaksi. Kasir harus pembuat transaksi yang belum diambil atau memiliki penugasan aktif. Owner tidak dapat menerbitkan nota baru, tetapi dapat melihat histori/snapshot nota yang sudah ada. Karena urutan penerbitan terpisah menurut jenis, transaksi dapat mempunyai nota asli Belum Dibayar dan nota asli Lunas pada waktu yang berbeda.

## 9. Status, penugasan, dan estimasi

### 9.1 Perubahan status
- Status yang diterima controller hanya `diproses`, `siap_diambil`, dan `sudah_diambil`.
- Urutan normal adalah `diproses → siap_diambil → sudah_diambil`.
- Source mengizinkan perpindahan status lain, namun perpindahan mundur atau melompati lebih dari satu langkah membutuhkan alasan.
- Transaksi tidak dapat menjadi `sudah_diambil` jika belum `lunas`.
- Perubahan disimpan ke `riwayat_perubahan_status_laundry` berikut status lama/baru, aktor, waktu, dan alasan bila diisi.
- Endpoint Kasir mengizinkan pembuat transaksi atau Kasir dengan penugasan aktif; predicate tersebut tidak mensyaratkan status transaksi belum diambil. Dengan demikian, request PATCH dari pembuat dapat diterima pada transaksi `sudah_diambil` bila validasi status/alasan/pembayaran terpenuhi, walaupun detail transaksi Kasir umumnya tidak dapat dibuka setelah selesai.
- Saat status berubah ke `sudah_diambil`, `waktu_pengambilan` diisi dengan waktu UTC. Saat status mundur, source yang diperiksa tidak secara eksplisit mengosongkan waktu tersebut; risiko timestamp dicatat di Bagian 11.

### 9.2 Penugasan Kasir
- Admin memilih Kasir aktif; server memvalidasi role Kasir dan status aktif ketika membuat penugasan.
- Penugasan sebelumnya ditandai digantikan/dicabut dengan waktu, aktor Admin, dan alasan perubahan bila tersedia.
- Penugasan baru masuk ke `riwayat_penugasan_transaksi` sebagai aktif dan nomor Kasir penanggung jawab transaksi diperbarui.
- Pencabutan mengubah status penugasan menjadi dicabut dan mengosongkan penanggung jawab aktif. Riwayat lama tidak dihapus.

### 9.3 Estimasi
- Estimasi awal menggunakan durasi terlama dari rincian layanan dan hari kalender.
- Admin dapat mengubah estimasi dengan alasan wajib.
- Kasir pembuat dapat mengubah estimasi tanpa alasan wajib selama `estimasi_dikunci_pada` masih NULL.
- Kasir yang hanya menerima penugasan aktif tidak memperoleh hak ubah estimasi dari controller saat ini.
- Controller tidak menambahkan guard status selesai untuk perubahan estimasi Kasir; selama pengguna adalah pembuat dan estimasi belum terkunci, endpoint masih menerima perubahan meskipun transaksi telah diambil. Ini merupakan ketidaksesuaian hak baca/tulis yang perlu diputuskan.
- Setiap perubahan estimasi ditulis ke `riwayat_perubahan_estimasi`.
- Penerbitan nota pertama mengunci estimasi.

## 10. Dashboard dan laporan

### 10.1 Dashboard Kasir
- `cakupan()` dipakai untuk pekerjaan operasional: transaksi yang dibuat Kasir dan belum diambil, atau penugasan aktif.
- `cakupanKasirSemua()` mencakup transaksi yang dibuat Kasir atau pernah ditugaskan kepadanya, termasuk penugasan nonaktif.
- Kartu pekerjaan aktif dan ringkasan dasar pada dashboard memakai cakupan operasional.
- Kartu transaksi selesai, ringkasan keseluruhan riwayat, dan tabel transaksi selesai memakai cakupan riwayat pribadi.
- Transaksi selesai dihitung jika status laundry `sudah_diambil` dan pembayaran `lunas`.
- Ringkasan selesai mingguan/bulanan memakai waktu perubahan status ke `sudah_diambil` dalam histori status.
- Ringkasan hari/bulan transaksi memakai `waktu_transaksi`; nominal pembayaran memakai `waktu_penerimaan_uang` pada payment record sah efektif. Filter rentang hari/bulan dibentuk dalam waktu Asia/Jakarta dan dikonversi ke UTC.
- View dashboard menampilkan hingga delapan transaksi selesai dan menyediakan tautan detail. Otorisasi detail tidak selalu mencakup seluruh transaksi dari tabel tersebut; tautan dapat menghasilkan 403 bagi Kasir tertentu.

### 10.2 Dashboard Admin/Owner
- Menggunakan cakupan global semua transaksi.
- Owner membaca tampilan yang sama tanpa akses route perubahan.
- Ringkasan transaksi dihitung pada tingkat transaksi, bukan digandakan karena beberapa rincian.
- Nominal pembayaran dihitung dari payment record dengan status sah dan penanda transaksi efektif yang tidak NULL.

### 10.3 Laporan global
- Route hanya Admin/Owner.
- Filter transaksi: tanggal mulai/selesai, status laundry, status pembayaran, dan layanan.
- Tanggal transaksi menggunakan waktu transaksi yang dikonversi ke tanggal lokal Asia/Jakarta.
- Kartu ringkasan: jumlah transaksi unik, total tagihan transaksi, pembayaran sah efektif.
- Tabel membedakan jumlah rincian, subtotal rincian layanan terpilih, dan total tagihan transaksi penuh.
- CSV menggunakan filter sama, memuat nomor/tanggal transaksi, nama pelanggan, Kasir pembuat/penanggung jawab, jumlah rincian, subtotal layanan terpilih, total tagihan, status, dan estimasi.
- CSV menggunakan UTF-8 BOM serta sanitasi teks untuk mengurangi formula injection; nomor telepon tidak disertakan.
- Tidak ada metrik pembatalan/refund, dan laporan tidak menghitung laba bersih.

## 11. Gap, risiko, dan ketidaksesuaian source yang harus diketahui

| ID | Temuan | Lokasi/alur | Dampak |
|---|---|---|---|
| GAP-01 | Dashboard menampilkan transaksi selesai dari transaksi buatan/pernah ditugaskan, sedangkan detail Kasir umumnya memerlukan transaksi belum diambil atau penugasan aktif. | `DashboardController::querySelesai`, `OperasionalTransaksiController::pastikanBolehMelihat`, dashboard Blade. | Link riwayat selesai dapat 403. |
| GAP-02 | Early-return idempotensi pembayaran tidak memastikan payment record milik transaksi yang sedang diminta. | `PembayaranController::simpan`. | Kunci yang dipakai ulang lintas transaksi berpotensi diarahkan ke payment yang salah. |
| GAP-03 | Rekonsiliasi memvalidasi penerima uang hanya dengan `exists:pengguna`, bukan role Kasir aktif di backend. | `PembayaranController::rekonsiliasi`; form dropdown hanya memfilter tampilan. | Request manipulatif dapat menyertakan ID role lain/nonaktif. |
| GAP-04 | Form rekonsiliasi tidak meminta waktu penerimaan historis; pembayaran susulan dan waktu sebenarnya diset menggunakan waktu saat dicatat. | `PembayaranController::rekonsiliasi`, Blade rekonsiliasi. | Timestamp tidak selalu mencerminkan peristiwa uang diterima. |
| GAP-05 | Ketika status mundur dari `sudah_diambil`, timestamp `waktu_pengambilan` tidak secara eksplisit dikosongkan. | `OperasionalTransaksiController::ubahStatus`. | Data status dan timestamp dapat berbeda makna. |
| GAP-06 | Detail pelanggan dibuat baru untuk setiap transaksi; UI pencarian/edit profil tidak ada. | `TransaksiController::simpan`, transaksi Blade. | Data pelanggan berulang; fitur profil pelanggan belum tersedia. |
| GAP-07 | Tabel catatan operasional dan histori perubahan data pelanggan ada pada schema contract, tetapi tidak ditemukan alur UI/controller untuk menggunakannya. | Route/controller/view dan schema contract. | Catatan kendala dan edit pelanggan belum berfungsi melalui website. |
| GAP-08 | Catatan aktivitas pengguna digunakan untuk penerbitan kode pemulihan; tidak ada viewer audit log umum. | `AdminPenggunaController`, `catatan_aktivitas_pengguna`. | Audit keseluruhan aksi belum tersedia dalam satu tampilan. |
| GAP-09 | Tidak ada route/alur pembatalan, refund tunai, atau koreksi umum data komersial transaksi. | `routes/web.php` dan controller terkait. | Fitur ini belum dapat dipakai atau diklaim. |
| GAP-10 | Koreksi pembayaran G1-D3 dapat mengubah status pembayaran menjadi belum dibayar tanpa mengubah status laundry. | `PembayaranController::koreksi`, detail transaksi Blade. | Bisa muncul kombinasi sudah diambil/belum dibayar; merupakan pengecualian koreksi, bukan alur normal. |
| GAP-11 | Endpoint perubahan status Kasir memeriksa pembuat atau penugasan aktif tanpa menolak status `sudah_diambil`; endpoint estimasi Kasir memeriksa pembuat dan status kunci estimasi tetapi tidak status selesai. Detail transaksi dapat menolak akses Kasir setelah pengambilan, sehingga hak baca dan tulis tidak konsisten. | `OperasionalTransaksiController::ubahStatus`, `ubahEstimasi`, `kasirBerhak`, `pastikanBolehMelihat`. | Request langsung dapat mengubah data operasional transaksi selesai; kebijakan dan regression test perlu ditetapkan. |

Temuan ini perlu ditangani melalui issue dan test terarah sebelum dinyatakan selesai. Penulisan dokumen tidak mengubah perilaku source.

## 12. Database yang dipakai source

- Kontrak schema aplikasi berada pada `app/Support/Database/AzharilaundrySchemaContract.php`.
- Kontrak mendeskripsikan 17 tabel domain dan relasi foreign key, beserta kolom, primary key, index unik, serta index pelanggan non-unique.
- Tabel `migrations` adalah repository migration framework dan tidak termasuk hitungan 17 tabel domain.
- Penanda `azharilaundry_baseline_pending` bersifat sementara selama adopsi baseline dan dihapus setelah kontrak schema terverifikasi.
- Engine yang disyaratkan oleh schema contract adalah MySQL/InnoDB.
- Nama tabel domain: `bantuan_penggantian_kata_sandi_kasir`, `catatan_aktivitas_pengguna`, `catatan_operasional`, `catatan_rekonsiliasi_pembayaran`, `layanan`, `pelanggan`, `pembayaran`, `penerbitan_nota`, `pengguna`, `penghitung_nomor_transaksi`, `rincian_transaksi`, `riwayat_koreksi_pembayaran`, `riwayat_penugasan_transaksi`, `riwayat_perubahan_data_pelanggan`, `riwayat_perubahan_estimasi`, `riwayat_perubahan_status_laundry`, dan `transaksi`.
- Satu rancangan rekonstruksi database yang hanya memiliki 11 tabel domain tidak identik dengan kontrak website ini. Jangan mengganti database atau menganggap kandidat tersebut kompatibel sebelum seluruh 17 tabel/kolom/FK/index dan perilaku Laravel direkonsiliasi.
- Source contract bukan pengganti inspeksi database operasional aktual. Cocokkan hasil `INFORMATION_SCHEMA`, data, dan migration ledger pada database target sebelum perubahan.

### 12.1 Jalur migration yang tercatat pada bootstrap
Migration resmi yang diwajibkan `/ready` dan tercantum pada jalur custom migration:
1. `2026_11_22_000000_adopt_existing_azharilaundry_schema`
2. `2026_11_23_000001_add_description_and_active_status_to_layanan_table`
3. `2026_11_26_000001_make_transaksi_customer_index_non_unique`
4. `2026_12_05_000001_drop_token_reset_kata_sandi_table`

Migration legacy `add_wajib_ganti_kata_sandi` bukan bagian allowlist resmi dan tidak boleh dijalankan hanya karena filenya ada. Migration cleanup token reset menolak tabel yang masih berisi data atau memiliki FK terkait dan bersifat irreversible. Command khusus `azharilaundry:migrate` memiliki pemeriksaan target; jangan menggantinya dengan `migrate:fresh` atau operasi destruktif ke database operasional.

## 13. Batas pengujian dan bukti

- `phpunit.xml` mengatur Unit dan Feature Test dengan `DB_CONNECTION=sqlite` dan `DB_DATABASE=:memory:`.
- Test SQLite memakai data/skema sintetis untuk isolasi. Hasil tersebut tidak otomatis membuktikan semantik MySQL 8.0.30, locking, konkurensi, generated columns, atau migration pada database operasional.
- Vite memiliki script `build` dan `dev`; `package.json` tidak mendefinisikan script test JavaScript.
- Browser DOM harness, bila digunakan, berbeda dari pengujian Chrome nyata.
- Printer browser 80 mm perlu uji dengan printer/driver dan pengaturan halaman nyata.
- Pengujian lengkap tidak dijalankan dalam evaluasi dokumentasi ini. Status test lama 123/693 assertion adalah laporan historis per 23 November 2026, bukan status terkini.

## 14. Prinsip pemeliharaan dokumen dan desain

1. Deskripsikan alur yang memiliki bukti route/controller/view pada source.
2. Pisahkan role access di tingkat route dan otorisasi object-level di controller.
3. Jangan menggambar fitur yang tidak ada sebagai sistem yang sudah berjalan.
4. Setiap perubahan database harus memeriksa kontrak schema, migration, data existing, model, query, dan test.
5. Jangan menjalankan DDL/DML, seeder, migration, atau perintah destruktif pada database utama tanpa persetujuan eksplisit.
6. Untuk perubahan perilaku, buat regression test pada kasus terkait; sebutkan apakah pengujian memakai SQLite, MySQL, atau browser nyata.
7. Gunakan RAD dalam dokumentasi akademik dan hanya laporkan tahapan yang benar-benar dilakukan.
