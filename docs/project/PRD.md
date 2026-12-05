# PRD — Product Requirements Document
## Azharilaundry

**Versi:** 1.3  
**Tanggal pembaruan:** 23 November 2026  
**Status:** baseline kebutuhan produk terbaru; implementasi harus tetap diverifikasi terhadap source code, database, dan hasil pengujian aktual.

> Dokumen ini memperbarui PRD v1.2. Keputusan pengguna terbaru mengungguli ketentuan lama yang bertentangan. Kebutuhan produk tidak otomatis menjadi bukti bahwa seluruh fiturnya sudah selesai diimplementasikan.

## 1. Ringkasan produk

Azharilaundry adalah aplikasi web internal untuk operasional satu outlet laundry. Sistem mengelola data pelanggan, transaksi dengan beberapa rincian layanan, pembayaran tunai penuh, proses dan status laundry, estimasi selesai, struk, pembatalan/koreksi yang dapat diaudit, dashboard, dan laporan.

Proyek ini dibuat untuk mata kuliah Rekayasa Perangkat Lunak (RPL) dengan metode Rapid Application Development (RAD). Pelanggan tidak memiliki akun login. Pengguna aplikasi hanya terdiri dari tiga role: **Kasir/Karyawan, Admin, dan Owner**.

## 2. Tujuan dan indikator keberhasilan

1. Kasir dapat membuat transaksi yang berisi satu atau beberapa rincian layanan tanpa menghitung total secara manual.
2. Harga, satuan, subtotal, dan total ditentukan ulang oleh server berdasarkan master layanan dan snapshot transaksi.
3. Pembayaran tunai penuh tercatat satu kali, dengan uang diterima dan kembalian yang benar.
4. Struk hanya dapat diterbitkan setelah pembayaran benar-benar tersimpan dan berstatus Lunas.
5. Status, estimasi, catatan kendala, aktor, dan waktu perubahan dapat ditelusuri.
6. Transaksi yang selesai tetap dapat ditemukan pada riwayat yang sesuai; transaksi tidak hilang hanya karena keluar dari daftar pekerjaan aktif.
7. Admin dapat mengelola master layanan, akun Kasir, seluruh transaksi, koreksi, pembatalan, dan laporan.
8. Owner dapat memantau informasi global secara read-only.
9. Alur penting dapat diuji dan dijelaskan dalam presentasi, termasuk alasan pemilihan validasi, middleware, query, transaksi database, dan pengujian.

## 3. Pengguna dan kebutuhan

### 3.1 Kasir/Karyawan

Kasir membutuhkan:
- Login dengan username atau email (email hanya tersedia bila diisi).
- Mencari/membuat data pelanggan dan membuat transaksi.
- Memasukkan beberapa rincian layanan dalam satu transaksi.
- Melihat ringkasan pesanan dan mengonfirmasi sebelum penyimpanan final.
- Mencatat pembayaran tunai penuh, melihat kembalian, serta mencetak atau mencetak ulang struk.
- Mengubah status laundry, catatan kendala, dan estimasi untuk transaksi yang memang berada dalam tanggung jawabnya.
- Melihat pekerjaan aktif yang menjadi kewenangannya.
- Melihat ringkasan dan riwayat transaksi yang dibuat sendiri atau pernah ditugaskan kepadanya, termasuk pekerjaan yang sudah selesai. Riwayat selesai bersifat read-only.
- Melihat ringkasan aktivitas pribadi mingguan/bulanan. Kasir **tidak** mendapatkan laporan keuangan global outlet atau ekspor laporan Admin/Owner.
- Mengganti password sendiri melalui pengaturan akun.

### 3.2 Admin

Admin membutuhkan:
- Melihat seluruh transaksi, dashboard global, laporan, dan audit log secara read-only untuk audit.
- Mengelola layanan dan tarif.
- Membuat, mengubah, mengaktifkan/menonaktifkan, serta mengelola/reset akun Kasir.
- Menerbitkan kode pemulihan Kasir setelah memverifikasi identitas dan mengisi alasan wajib; penerbitan dicatat ke audit.
- Saat membuat akun Kasir, Admin mengisi data dan menentukan password sendiri.
- Melakukan koreksi administratif dan pembatalan dengan alasan wajib serta jejak audit.
- Melakukan pencatatan susulan pembayaran hanya setelah memeriksa bahwa pembayaran belum tercatat.
- Tidak mengubah Owner melalui formulir manajemen akun Kasir.

### 3.3 Owner

Owner melihat seluruh transaksi, dashboard, laporan, dan audit log secara read-only. Pengecualian terbatas: Owner dapat menerbitkan kode pemulihan untuk Kasir aktif melalui halaman khusus. Ini bukan akses umum untuk melihat atau mengelola akun Kasir. Pembaruan ini tidak mengubah role, status, email, password, atau hak akses Owner lainnya.

## 4. Ruang lingkup MVP

### 4.1 Termasuk

- Login/logout dan autentikasi role-based untuk Kasir, Admin, dan Owner.
- Tidak ada registrasi publik dan tidak ada akun pelanggan.
- Manajemen akun Kasir oleh Admin.
- Pemulihan Kasir dengan kode sekali pakai yang diterbitkan Admin/Owner setelah verifikasi langsung; tidak ada reset password melalui email.
- Pemulihan darurat Admin/Owner melalui perintah Artisan interaktif pada terminal server.
- Pengelolaan data pelanggan.
- Master enam layanan dan tarif.
- Transaksi dengan satu atau beberapa rincian layanan, nomor otomatis unik, snapshot harga/satuan/durasi, dan total server-side.
- Confirmation Dialog sebelum transaksi final disimpan.
- Status laundry dan estimasi selesai berdasarkan hari kalender.
- Pembayaran tunai penuh, perhitungan kembalian, pencegahan duplikasi pembayaran, dan penanganan hasil penyimpanan yang tidak pasti.
- Struk browser dan cetak ulang berlabel `SALINAN`.
- Catatan kendala dan perubahan estimasi dengan histori.
- Pembatalan dengan alasan dan audit; refund tunai dicatat terpisah hanya jika uang benar-benar dikembalikan.
- Dashboard Kasir untuk pekerjaan aktif, ringkasan pribadi, dan riwayat selesai.
- Dashboard dan laporan global Admin/Owner, filter tanggal, print dan ekspor sesuai implementasi yang tersedia.
- Automated tests dan pemeriksaan UI/browser sesuai ketersediaan environment.
- Dokumentasi teknis dan buku panduan setelah fitur/UI stabil.

### 4.2 Tidak termasuk pada MVP

- Portal atau login pelanggan.
- Pembayaran DP/parsial.
- Transfer, QRIS, payment gateway, integrasi bank, atau e-money.
- Inventaris, pemasok, biaya operasional, penggajian, atau laporan laba bersih.
- Multi-outlet dan aplikasi mobile native.
- WhatsApp/SMS otomatis.
- Integrasi printer melalui SDK; cetak dilakukan melalui browser.

## 5. Layanan, tarif awal, satuan, dan durasi

| Layanan | Tarif awal | Satuan | Estimasi awal |
|---|---:|---|---:|
| Cuci Reguler | Rp7.000 | kg | 2 hari kalender |
| Cuci Express | Rp12.000 | kg | 1 hari kalender |
| Setrika | Rp5.000 | kg | 1 hari kalender |
| Dry Cleaning | Rp25.000 | kg | 2 hari kalender |
| Cuci Sepatu | Rp35.000 | pasang | 1 hari kalender |
| Cuci Jemur | Rp10.000 | kg | 2 hari kalender |

Ketentuan:
- Tarif di atas adalah tarif awal yang disepakati. Admin dapat mengubah master tarif dengan hak akses yang sesuai.
- Kuantitas wajib bilangan bulat positif. Berat pecahan tidak diterima dan tidak dibulatkan otomatis.
- Satuan mengikuti layanan: kg atau pasang. `kg` bukan nama layanan dan tidak boleh tampil sebagai pilihan layanan.
- Satu transaksi dapat memiliki beberapa baris/rincian layanan. Setiap rincian menyimpan layanan, kuantitas, satuan, snapshot tarif, durasi, dan subtotal.
- Satu transaksi dapat memuat beberapa pasang pada rincian Cuci Sepatu.
- Perubahan master tarif tidak mengubah snapshot transaksi yang sudah dibuat.
- Harga, satuan, subtotal, dan total final ditetapkan/validasi ulang oleh server; data preview browser hanya membantu pengguna.

## 6. Persyaratan fungsional

### 6.1 Akun dan autentikasi

- **FR-AUTH-01:** Pengguna login menggunakan username atau email dan password. Username selalu wajib; email boleh kosong.
- **FR-AUTH-02:** Kredensial salah menghasilkan pesan profesional yang tidak membocorkan informasi akun dan tanpa emoji.
- **FR-AUTH-03:** Tidak tersedia registrasi mandiri/public registration.
- **FR-AUTH-04:** Admin membuat akun Kasir dan menentukan password pada formulir pembuatan akun.
- **FR-AUTH-05:** Password minimal 12 karakter. Validasi panjang juga harus kompatibel dengan bcrypt; input di atas 72 byte ditolak secara aman jika bcrypt digunakan.
- **FR-AUTH-06:** Password hanya disimpan dalam bentuk hash Laravel. Password baru yang dibuat Kasir tidak dapat dibaca kembali oleh Admin.
- **FR-AUTH-07:** Kasir dapat mengganti password sendiri melalui pengaturan akun dan tidak wajib menggantinya pada login pertama.
- **FR-AUTH-08:** Tidak tersedia tautan atau alur reset password mandiri melalui email. Login melalui email yang tersimpan tetap didukung.
- **FR-AUTH-09:** Email opsional, formatnya divalidasi saat diisi, dan tidak memerlukan verifikasi email untuk pembuatan akun atau login.
- **FR-AUTH-10:** Admin dapat mengelola akun Kasir (edit/status aktif/reset). Penghapusan permanen hanya boleh bila tidak ada relasi operasional/riwayat yang harus dipertahankan; jika ada, nonaktifkan.
- **FR-AUTH-11:** Kebijakan pengelolaan akun Owner tidak diubah oleh pembaruan ini. Form manajemen Kasir tidak boleh mengubah role menjadi Owner.
- **FR-AUTH-12:** Role dan otorisasi diperiksa di server pada setiap aksi sensitif; username unik dan role wajib berupa nilai yang sah.
- **FR-AUTH-13:** Kasir meminta bantuan Admin secara langsung. Admin, atau Owner melalui halaman pemulihan khusus, dapat menerbitkan kode hanya setelah verifikasi identitas dan mengisi alasan wajib. Owner tidak mendapat akses manajemen akun umum.
- **FR-AUTH-14:** Kode pemulihan berlaku 15 menit, disimpan sebagai hash, hanya berlaku satu kali untuk Kasir aktif, dan kode baru membatalkan kode sebelumnya. Maksimal lima kode salah; percobaan kelima membatalkan kode. Endpoint diberi rate limit dan pesan gagal tidak membocorkan keberadaan akun.
- **FR-AUTH-15:** Catatan penerbitan menyimpan aktor, target, waktu, dan alasan; tidak menyimpan kode, hash kode, atau password. Pemulihan Admin/Owner hanya tersedia melalui command Artisan interaktif terminal, dengan prompt password tersembunyi, konfirmasi, validasi 12 karakter dan maksimum 72 byte bcrypt. Command hanya mengubah hash password.

### 6.2 Pelanggan

- **FR-CUS-01:** Kasir dapat mencari, membuat, dan memperbarui data pelanggan sesuai hak akses.
- **FR-CUS-02:** ID pelanggan dibuat otomatis dan unik.
- **FR-CUS-03:** Nama, nomor telepon, dan alamat wajib untuk transaksi.
- **FR-CUS-04:** Nomor telepon yang sama pada profil berbeda memunculkan peringatan. Jika pengguna melanjutkan, alasan wajib dicatat sesuai mekanisme audit yang tersedia.
- **FR-CUS-05:** Sistem tidak menggabungkan profil pelanggan otomatis hanya karena nama atau nomor telepon sama.
- **FR-CUS-06:** Satu pelanggan boleh memiliki beberapa transaksi yang tetap disimpan sebagai transaksi terpisah.

### 6.3 Transaksi

- **FR-TXN-01:** Kasir membuat transaksi untuk satu pelanggan dengan satu atau beberapa rincian layanan.
- **FR-TXN-02:** Nomor transaksi unik; contoh format `AZH-YYYYMMDD-0001`.
- **FR-TXN-03:** Total final dihitung server-side berdasarkan seluruh rincian dan snapshot tarif.
- **FR-TXN-04:** Setiap rincian memvalidasi layanan aktif, satuan, kuantitas bilangan bulat positif, tarif snapshot, dan subtotal.
- **FR-TXN-05:** Status laundry awal `diproses`; status utama hanya `diproses`, `siap_diambil`, dan `sudah_diambil`.
- **FR-TXN-06:** Estimasi awal ditetapkan dari durasi layanan terlama dan hari kalender, sesuai aturan implementasi yang telah diuji.
- **FR-TXN-07:** Kasir dapat mencatat kendala dan perubahan estimasi pada transaksi yang boleh ditanganinya; aktor, waktu, dan perubahan perlu dapat ditelusuri.
- **FR-TXN-08:** Sebelum disimpan, pengguna mendapat ringkasan pesanan dan Confirmation Dialog untuk kembali memeriksa atau mengonfirmasi penyimpanan.
- **FR-TXN-09:** Pengiriman form berulang/klik ganda tidak boleh membuat transaksi duplikat; mekanisme idempotency/kunci pengiriman digunakan di server.
- **FR-TXN-10:** Admin dapat melihat seluruh transaksi; Owner dapat melihat seluruh transaksi secara read-only.

### 6.4 Pembayaran dan struk

- **FR-PAY-01:** Pembayaran MVP hanya tunai dan harus melunasi seluruh tagihan; tidak ada DP atau pembayaran parsial.
- **FR-PAY-02:** Status pembayaran hanya `belum_dibayar` atau `lunas`.
- **FR-PAY-03:** Uang diterima harus sama dengan atau lebih besar dari tagihan; kembalian dihitung server.
- **FR-PAY-04:** Payment record dan perubahan status pembayaran disimpan atomik dan terlindungi dari duplikasi.
- **FR-PAY-05:** Status `lunas` hanya ditampilkan setelah backend mengonfirmasi penyimpanan berhasil.
- **FR-PAY-06:** Transaksi tidak boleh berubah menjadi `sudah_diambil` sebelum berstatus `lunas`.
- **FR-PAY-07:** Pembayaran dapat dilakukan saat penyerahan awal atau ketika laundry selesai/diambil, sesuai alur operasional.
- **FR-REC-01:** Struk dapat diterbitkan hanya setelah pembayaran berhasil tercatat dan transaksi `lunas`.
- **FR-REC-02:** Struk berisi ID/nama/telepon pelanggan, nomor dan tanggal transaksi, seluruh rincian layanan, kuantitas/satuan, tarif, total, nama Kasir, uang diterima, dan kembalian.
- **FR-REC-03:** Alamat pelanggan tidak dicetak.
- **FR-REC-04:** Layout cetak browser menargetkan thermal 80 mm; dukungan format lain tetap perlu diperiksa pada template dan printer aktual.
- **FR-REC-05:** Cetak ulang diberi label `SALINAN`.

### 6.5 Status laundry, koreksi, pembatalan, dan audit

- **FR-OPS-01:** Alur normal: `diproses` → `siap_diambil` → `sudah_diambil`.
- **FR-OPS-02:** Perubahan status menyimpan status sebelumnya/sesudahnya, pengguna pengubah, waktu, dan alasan/catatan jika diwajibkan.
- **FR-OPS-03:** Owner read-only dan tidak boleh mengubah status atau data operasional.
- **FR-OPS-04:** Kasir hanya boleh mengubah status/estimasi/catatan sesuai transaksi dalam kewenangan tugasnya.
- **FR-OPS-05:** Setelah lunas, Kasir tidak boleh mengubah data komersial atau riwayat pembayaran. Koreksi komersial transaksi lunas hanya oleh Admin dengan alasan dan audit.
- **FR-CAN-01:** Pembatalan adalah tindakan Admin terpisah dari tiga status laundry; bukan status utama dan bukan hard-delete.
- **FR-CAN-02:** Pembatalan mensyaratkan alasan dan menyimpan jejak audit.
- **FR-CAN-03:** Payment record historis tidak dihapus saat pembatalan.
- **FR-CAN-04:** Refund tunai dicatat sebagai kejadian terpisah hanya jika uang benar-benar dikembalikan.
- **FR-CAN-05:** Pembatalan normal tidak dilakukan setelah `sudah_diambil`; penanganan pengecualian harus menjadi koreksi khusus yang diaudit.
- **FR-AUD-01:** Admin dan Owner dapat melihat audit log secara read-only; Kasir tidak memiliki akses ke audit log administratif.

### 6.6 Dashboard dan laporan

- **FR-DASH-01:** Dashboard menampilkan informasi sesuai role dan cakupan kewenangan.
- **FR-DASH-02:** Kasir memiliki pemisahan pekerjaan aktif dan riwayat selesai; pekerjaan selesai tidak boleh terlihat seperti data hilang.
- **FR-DASH-03:** Cakupan riwayat pribadi Kasir meliputi transaksi yang dibuat sendiri atau pernah ditugaskan kepadanya. Riwayat selesai bersifat read-only.
- **FR-DASH-04:** Pesanan selesai pada ringkasan kinerja Kasir berarti transaksi berstatus `sudah_diambil` dan `lunas`.
- **FR-DASH-05:** Periode mingguan/bulanan pesanan selesai mengikuti waktu perubahan status menjadi `sudah_diambil` pada riwayat status, ditampilkan menurut zona waktu Asia/Jakarta.
- **FR-DASH-06:** Ringkasan hari/bulan transaksi dibuat menggunakan waktu transaksi; ringkasan pembayaran menggunakan waktu penerimaan uang. Label pada UI harus membedakan kedua basis tanggal tersebut.
- **FR-DASH-07:** Ringkasan Kasir hanya dalam cakupan transaksi yang dibuat atau pernah ditugaskan kepadanya; tidak membuka laporan global outlet.
- **FR-REP-01:** Admin dan Owner melihat laporan global dengan filter tanggal/status/layanan sesuai fitur yang tersedia.
- **FR-REP-02:** Laporan memisahkan total tagihan, pembayaran sah efektif, pembatalan, dan refund. Kembalian tidak dihitung sebagai pendapatan/pembayaran efektif.
- **FR-REP-03:** Transaksi tidak boleh terhitung ganda hanya karena memiliki beberapa rincian layanan.
- **FR-REP-04:** Laporan dapat dicetak dan diekspor sesuai implementasi serta hak akses.
- **FR-REP-05:** Angka penerimaan/tagihan tidak boleh disebut laba bersih karena MVP tidak mencatat biaya operasional.

## 7. Persyaratan nonfungsional

- **NFR-SEC-01:** Validasi dan otorisasi server-side pada seluruh aksi sensitif.
- **NFR-SEC-02:** Password di-hash; password, token, dan secret tidak dicatat sebagai teks biasa.
- **NFR-SEC-03:** Gunakan perlindungan CSRF, escaping output, rate limit, session regeneration, dan validasi sesuai mekanisme Laravel.
- **NFR-DATA-01:** Nominal Rupiah disimpan sebagai integer; snapshot transaksi historis dipertahankan.
- **NFR-DATA-02:** Pembayaran, perubahan status, pembatalan, dan koreksi menggunakan transaksi/constraint database yang sesuai.
- **NFR-UX-01:** Antarmuka profesional putih-biru, responsif, kontras jelas, dan berbahasa Indonesia konsisten.
- **NFR-UX-02:** Loading, success, error, disabled, empty state, dan konfirmasi harus jelas; UI tidak menggunakan emoji.
- **NFR-UX-03:** Form dapat digunakan dengan keyboard dan mendukung `prefers-reduced-motion`.
- **NFR-MAINT-01:** Kode mudah dibaca dan dijelaskan dalam presentasi; hindari abstraksi/dependency tanpa manfaat terukur.
- **NFR-TEST-01:** Role, multi-rincian, pembayaran, idempotency, status, laporan, dan riwayat perlu diuji.

## 8. Kriteria penerimaan utama

1. Username wajib dan unik; email boleh kosong; tidak ada registrasi publik.
2. Admin membuat akun Kasir dengan password yang diisi Admin; Kasir dapat menggantinya sendiri dan tidak dipaksa mengganti saat login pertama.
3. Password tidak pernah disimpan/ditampilkan ulang dalam bentuk teks biasa. Tidak ada endpoint reset email; file dan catatan migration historis `token_reset_kata_sandi` dipertahankan, tetapi forward migration resmi menghapus tabel yang tidak digunakan oleh alur aktif.
4. Kode Kasir tercatat aman, sekali pakai, maksimal lima percobaan salah, kedaluwarsa setelah 15 menit, dan tidak dapat dipakai untuk akun nonaktif.
5. Dua transaksi untuk pelanggan sama tetap menjadi record terpisah; sistem tidak menggabungkan otomatis.
6. Satu transaksi dapat memiliki lebih dari satu rincian layanan; semua subtotal dan total cocok dengan perhitungan server.
7. Nama layanan tampil di dropdown; satuan dan harga tampil sebagai atribut informasi, bukan sebagai nama pilihan layanan.
8. Confirmation Dialog ditampilkan sebelum penyimpanan final; Cancel tidak menyimpan transaksi, Confirm menyimpan tepat satu transaksi.
9. Request ganda tidak membuat transaksi atau pembayaran ganda.
10. Pembayaran kurang ditolak; uang pas menghasilkan kembalian nol; uang lebih menghasilkan kembalian tepat.
11. Struk tidak dapat dicetak sebelum Lunas dan tersimpan.
12. Status `sudah_diambil` ditolak bila belum Lunas.
13. Pembatalan tidak menghapus transaksi/payment history; refund hanya dicatat jika uang benar-benar kembali.
14. Kasir dapat menemukan pekerjaan aktif dan riwayat selesai dalam cakupan sendiri/penugasan; Owner tetap read-only.
15. Admin dan Owner memperoleh angka laporan global yang konsisten; transaksi multi-rincian tetap dihitung sebagai satu transaksi.
16. Ringkasan periode Kasir mencakup cakupan tanggung jawab yang sama dengan ringkasan pribadi dan riwayat yang dimaksud, dengan basis tanggal yang dijelaskan.

## 9. Status implementasi yang diketahui per 23 November 2026

Status berikut berasal dari laporan pengujian/hasil kerja yang disampaikan dari workspace proyek; belum merupakan audit independen atas seluruh source code.

| Area | Status laporan | Catatan/limitasi |
|---|---|---|
| M1 Autentikasi | PASS pada pengujian terisolasi | Alur pengelolaan akun Kasir terbaru masih perlu diselaraskan dengan kebijakan password yang dipilih Admin; kode lama pernah bergantung pada `wajib_ganti_kata_sandi`. |
| M2 Katalog layanan | PASS | Admin mengubah master layanan; Kasir/Owner hanya melihat. |
| M3 Pelanggan/transaksi | PASS dengan catatan | Multi-rincian, snapshot, nomor transaksi, idempotency diuji di SQLite; konkurensi MySQL belum diuji langsung. |
| M4 Pembayaran | PASS dengan catatan | Cash-only, idempotency, rekonsiliasi diuji di SQLite; skenario commit ambigu/konkurensi MySQL belum diuji langsung. |
| M5 Status/penugasan | PASS dengan catatan | Status, alasan transisi, pembatasan tugas diuji di SQLite; locking MySQL belum diverifikasi. |
| M6 Struk/cetak | PASS dengan catatan | Tes terisolasi lulus; printer fisik dan browser nyata belum diverifikasi menyeluruh. |
| M7 Dashboard/laporan | PASS otomatis dengan catatan | Tes terakhir yang dilaporkan: 123 test, 693 assertion; pemeriksaan terbaru menemukan ketidakkonsistenan cakupan query dashboard Kasir yang masih perlu QC/perbaikan. |
| M8 | Belum dimulai | Jangan menganggap sudah diimplementasikan. |

Bug/risiko yang masih tercatat:
- Pada `DashboardController`, sebagian ringkasan periode Kasir masih memakai cakupan pekerjaan aktif (`$cakupan`), sedangkan riwayat pribadi memakai cakupan semua transaksi yang dibuat/pernah ditugaskan (`$cakupanKasirSemua`). Hal ini dapat membuat transaksi selesai tidak masuk ringkasan hari/bulan dan kartu `Sudah ditangani` tidak konsisten. Perlu perbaikan terarah dan test regresi.
- Pengujian SQLite bukan bukti penuh perilaku locking, generated columns, dan konkurensi MySQL 8.0.30.
- Browser nyata, JavaScript console, serta printer fisik belum seluruhnya diuji; beberapa tes UI memakai DOM harness.
- Pembuatan akun Kasir pernah terblokir oleh ketergantungan pada kolom `wajib_ganti_kata_sandi` yang tidak ada di database. Kebijakan saat ini tidak memerlukan kolom tersebut; kode perlu dibersihkan tanpa menjalankan migration itu.

