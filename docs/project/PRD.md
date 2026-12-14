# PRD — Product Baseline Azharilaundry
## Acuan kebutuhan berdasarkan website yang saat ini berada di branch `main`

**Versi:** 1.4  
**Tanggal evaluasi:** 14 Desember 2026  
**Status:** baseline *as-built* hasil peninjauan source code. Dokumen ini menjelaskan apa yang benar-benar tersedia pada website saat evaluasi, bukan daftar fitur ideal atau janji implementasi.

**Acuan source:** repository `izzanax/azharilaundry`, branch `main`, commit `7afe9bde17c49f76a0d38079b5a8cc1e1224211b`. Pemeriksaan mencakup route, controller, model, view, schema contract, migration, dan konfigurasi test yang relevan. Source code bukan bukti bahwa seluruh alur telah lulus pengujian runtime/browser pada tanggal evaluasi.

> Aturan membaca dokumen: istilah **TERSEDIA** berarti jalurnya ditemukan pada source website; **TERBATAS** berarti tersedia dengan batas izin/alur; **BELUM TERSEDIA** berarti tidak ditemukan jalur website untuk melakukannya; **BELUM DIUJI** berarti perilaku runtime belum dibuktikan dalam evaluasi ini. Jangan mengubah status menjadi PASS hanya berdasarkan pembacaan kode.

## 1. Ringkasan produk

Azharilaundry adalah aplikasi web internal untuk operasional satu outlet laundry. Website menggunakan tiga role internal: **Kasir/Karyawan**, **Admin**, dan **Owner**. Pelanggan tidak memiliki akun dan tidak login.

Website saat ini menangani:
- autentikasi dan pembatasan akses berdasarkan role;
- master layanan dan tarif;
- pencatatan transaksi dengan satu atau beberapa rincian layanan;
- penyimpanan snapshot data pelanggan dan layanan pada transaksi;
- status laundry, estimasi selesai, dan penugasan Kasir;
- pembayaran tunai penuh, rekonsiliasi pencatatan pembayaran, dan koreksi catatan pembayaran;
- penerbitan nota untuk status Belum Dibayar maupun Lunas;
- dashboard, laporan global, dan ekspor CSV untuk Admin/Owner.

Dokumen ini membedakan alur yang sudah tersedia dari fitur yang masih berupa kebutuhan lama, ide, atau pekerjaan lanjutan. Fitur yang belum mempunyai route/controller/view tidak boleh dijelaskan dalam makalah sebagai fitur website yang telah berjalan.

## 2. Tujuan dan pengguna

### 2.1 Kasir/Karyawan
Kasir menggunakan website untuk masuk, membuat transaksi, menerima pembayaran tunai, melihat pekerjaan dalam kewenangannya, memperbarui status laundry dan estimasi sesuai aturan, serta menerbitkan nota untuk transaksi yang boleh ditanganinya.

Batasan saat ini:
- Kasir hanya dapat membuat transaksi melalui halaman transaksi baru.
- Kasir hanya mencatat pembayaran normal untuk transaksi yang menjadi kewenangannya.
- Kasir tidak mengelola master layanan, akun pengguna lain, laporan global, atau ekspor laporan.
- Kasir dapat mengubah email dan kata sandi miliknya sendiri.
- Kasir tidak memiliki halaman buku pelanggan, pencarian profil pelanggan, atau pengubahan profil pelanggan.
- Kasir tidak mempunyai halaman catatan kendala terpisah.
- Akses detail transaksi selesai tidak sepenuhnya konsisten dengan daftar riwayat selesai di dashboard; lihat daftar gap pada Bagian 10.

### 2.2 Admin
Admin dapat melihat transaksi global, dashboard dan laporan; mengelola master layanan dan akun Kasir; menugaskan/mencabut penugasan Kasir; mengubah status dan estimasi; melakukan rekonsiliasi pembayaran dan koreksi catatan pembayaran; serta menerbitkan nota.

Batasan saat ini:
- Form pengelolaan akun hanya mengelola role Kasir, bukan membuat atau mengubah akun Owner.
- Koreksi yang tersedia adalah koreksi catatan pembayaran dengan kode pengecualian G1-D3; belum ada editor umum untuk rincian komersial transaksi.
- Tidak tersedia workflow pembatalan transaksi dan refund tunai.
- Tidak tersedia halaman audit log terpadu meskipun tabel dan beberapa histori sudah ada.

### 2.3 Owner
Owner dapat melihat dashboard global, transaksi, master layanan, laporan, dan arsip penerbitan nota secara baca-saja. Owner tidak mempunyai route untuk operasi transaksi, pembayaran, perubahan status, perubahan layanan, atau CRUD akun Kasir.

Pengecualian terbatas: Owner dapat menerbitkan kode pemulihan untuk Kasir aktif dari halaman khusus pemulihan. Ini bukan akses manajemen akun umum.

## 3. Lingkup website saat ini

### 3.1 Tersedia pada source website

1. Login dengan username atau email serta kata sandi; tidak ada registrasi publik atau login pelanggan.
2. Pengelolaan akun Kasir oleh Admin: pembuatan, edit, status aktif/nonaktif, detail, penghapusan terbatas, dan penerbitan kode pemulihan.
3. Pemulihan Kasir dengan kode sekali pakai; pemulihan Admin/Owner melalui command terminal interaktif.
4. Profil Kasir untuk mengubah email dan kata sandi sendiri.
5. Master layanan: daftar/detail; Admin dapat tambah, ubah, aktif/nonaktifkan, serta menghapus layanan yang belum dipakai.
6. Transaksi multi-rincian dengan hitung ulang server, snapshot nama/satuan/tarif/durasi layanan, nomor otomatis, dan idempotency key.
7. Data pelanggan wajib diisi pada transaksi; source saat ini membuat satu record pelanggan baru untuk setiap transaksi.
8. Status laundry, estimasi, histori status, dan penugasan Kasir oleh Admin.
9. Pembayaran tunai penuh, penyimpanan catatan pembayaran, dan status lunas dalam transaksi database.
10. Rekonsiliasi pembayaran oleh Admin dan koreksi catatan pembayaran oleh Admin.
11. Pratinjau, penerbitan, riwayat, dan snapshot nota; jenis nota mengikuti status pembayaran Belum Dibayar atau Lunas.
12. Dashboard sesuai role; laporan global dengan filter tanggal/status/layanan serta ekspor CSV bagi Admin dan Owner.
13. Endpoint kesiapan aplikasi `/ready` dan command migration khusus Azharilaundry.

### 3.2 Tidak termasuk pada website saat evaluasi

Hal-hal berikut **tidak boleh dianggap sebagai fitur website aktif**:
- pencarian/pemilihan ulang profil pelanggan berdasarkan ID, nama, atau nomor telepon;
- edit profil pelanggan dari website;
- peringatan nomor telepon duplikat dengan alasan untuk melanjutkan;
- catatan kendala/operasional yang dapat ditambahkan dan dilihat melalui UI;
- halaman audit log terpadu untuk Admin/Owner;
- koreksi umum nama pelanggan, alamat, rincian layanan, kuantitas, tarif, atau total transaksi;
- pembatalan transaksi terpisah;
- pencatatan refund tunai;
- metrik pembatalan dan refund pada laporan;
- halaman riwayat selesai Kasir yang seluruh tautannya dijamin dapat dibuka;
- integrasi printer khusus/SDK, pembayaran elektronik, portal pelanggan, atau notifikasi WhatsApp/SMS otomatis.

Tabel database untuk sebagian konsep tersebut memang ada, tetapi keberadaan tabel saja tidak menjadikan sebuah fitur tersedia di website.

## 4. Master layanan awal

Nilai berikut adalah data inisialisasi awal yang tertulis di command `azharilaundry:inisialisasi-layanan`. Command bersifat interaktif, meminta konfirmasi, dan tidak menimpa layanan bernama sama yang telah ada.

| Layanan | Tarif awal | Satuan | Durasi awal |
|---|---:|---|---:|
| Cuci Reguler | Rp7.000 | kg | 2 hari kalender |
| Cuci Express | Rp12.000 | kg | 1 hari kalender |
| Setrika | Rp5.000 | kg | 1 hari kalender |
| Dry Cleaning | Rp25.000 | kg | 2 hari kalender |
| Cuci Sepatu | Rp35.000 | pasang | 1 hari kalender |
| Cuci Jemur | Rp10.000 | kg | 2 hari kalender |

Tarif dan durasi pada database dapat berubah melalui Admin. Nilai di atas bukan jaminan bahwa nilai database operasional saat ini masih identik; periksa master layanan aktual sebelum menyusun laporan transaksi atau screenshot.

Ketentuan pada alur transaksi:
- kuantitas harus bilangan bulat positif;
- satu transaksi dapat memiliki beberapa rincian layanan;
- server mengambil ulang layanan aktif dan menentukan harga, satuan, durasi, subtotal, serta total;
- snapshot rincian menyimpan nama layanan, satuan, jumlah, tarif, durasi, dan subtotal pada saat transaksi.

## 5. Persyaratan fungsional berdasarkan perilaku aktual

### 5.1 Akun dan autentikasi
- Role aplikasi adalah `kasir`, `admin`, dan `owner`.
- Username wajib dan unik; email boleh kosong dan harus unik jika diisi.
- Login dapat menggunakan username atau email.
- Registrasi publik dan akun login pelanggan tidak tersedia.
- Admin membuat akun Kasir dan memasukkan kata sandi awal. Kata sandi di-hash, minimum 12 karakter, dengan batas 72 byte untuk Bcrypt pada alur yang memeriksanya.
- Kasir dapat mengubah kata sandi dan email sendiri melalui profil.
- Tidak ada reset kata sandi melalui email/Password Broker.
- Kode pemulihan Kasir disimpan sebagai hash, berlaku 15 menit, maksimal lima percobaan salah, dan kode baru membatalkan kode lama. Penerbitan dibatasi rate limit dan mencatat kejadian penerbitan.
- Owner hanya dapat menerbitkan kode pemulihan melalui halaman khusus.
- Pemulihan Admin/Owner dilakukan melalui `php artisan azharilaundry:reset-kata-sandi` pada terminal interaktif; password dimasukkan melalui prompt tersembunyi dan konfirmasi.

### 5.2 Pelanggan
- Nama, nomor telepon, dan alamat wajib diisi ketika Kasir membuat transaksi.
- Nomor telepon pada formulir hanya menerima angka 0–9.
- Source transaksi saat ini membuat record baru di tabel `pelanggan` untuk setiap transaksi dan menyimpan snapshot nama, telepon, serta alamat di tabel `transaksi`.
- Tidak ada UI untuk mencari, memilih kembali, atau memperbarui profil pelanggan yang sudah dibuat.
- Nomor telepon yang sama dapat muncul pada beberapa record pelanggan; website belum memberi peringatan duplikasi.
- Relasi database `transaksi.nomor_pelanggan` menggunakan index non-unique agar secara struktur satu pelanggan dapat berelasi dengan lebih dari satu transaksi. Perilaku UI saat ini belum memanfaatkan pemakaian ulang profil.

### 5.3 Transaksi
- Transaksi dibuat oleh Kasir.
- Satu transaksi memuat satu pelanggan dan satu atau beberapa rincian layanan.
- Format nomor transaksi: `AZH-YYYYMMDD-0001`, tanggal operasional mengikuti Asia/Jakarta.
- Nomor urutan harian ditangani oleh `penghitung_nomor_transaksi` dan source membatasi urutan sampai 9999 per tanggal.
- Status awal laundry adalah `diproses`; status awal pembayaran `belum_dibayar`.
- Estimasi awal mengambil durasi layanan terlama dari seluruh rincian dan menambahkannya sebagai hari kalender.
- Confirmation Dialog tersedia untuk memeriksa data pelanggan, rincian, jumlah, dan estimasi sebelum submit.
- Server memvalidasi layanan aktif, menghitung ulang tarif dan total, serta memakai kunci idempotensi untuk mengurangi transaksi duplikat.
- Harga master yang berubah tidak mengubah snapshot rincian transaksi lama.
- Daftar transaksi Admin/Owner bersifat global. Kasir melihat transaksi yang dibuat sendiri dan belum diambil atau transaksi yang sedang ditugaskan kepadanya. Pencarian lintas Kasir terbatas pada nomor transaksi lengkap, lima hari kalender Asia/Jakarta terakhir, serta tidak mencakup transaksi yang sudah diambil.

### 5.4 Status dan estimasi
- Status laundry utama: `diproses`, `siap_diambil`, `sudah_diambil`.
- Status pembayaran: `belum_dibayar`, `lunas`.
- Perubahan status dicatat ke `riwayat_perubahan_status_laundry`.
- Perubahan satu langkah ke depan tidak mewajibkan alasan; perubahan mundur atau melompati urutan mewajibkan alasan.
- Status `sudah_diambil` ditolak jika transaksi belum `lunas`.
- Admin dapat mengubah status dan estimasi. Kasir dapat mengubah status jika pembuat atau pemegang penugasan aktif; Kasir pembuat dapat mengubah estimasi selama estimasi belum terkunci. Perubahan estimasi Admin memerlukan alasan; alasan Kasir bersifat opsional.
- Penugasan dan pencabutan Kasir dilakukan Admin serta dicatat pada `riwayat_penugasan_transaksi`.
- Penerbitan nota pertama mengunci estimasi jika sebelumnya belum terkunci.
- Tidak tersedia form catatan kendala/operasional, walaupun tabel `catatan_operasional` terdapat dalam kontrak database.
- Source mengisi `waktu_pengambilan` ketika status menjadi `sudah_diambil`; pada perubahan status mundur source yang diperiksa tidak secara eksplisit mengosongkan timestamp tersebut.

### 5.5 Pembayaran, rekonsiliasi, dan koreksi
- Pembayaran normal hanya tunai dan harus melunasi seluruh tagihan.
- Uang diterima harus sama dengan atau lebih besar dari tagihan; kembalian dihitung server.
- Payment record dan perubahan status menjadi Lunas dilakukan di dalam transaksi database dengan penguncian record dan kunci idempotensi.
- Status berhasil ditampilkan setelah proses backend selesai; bila hasil transaksi database tidak pasti, source mencoba memeriksa payment record sebelum mengarahkan pengguna.
- Admin dapat melakukan rekonsiliasi pencatatan pembayaran setelah pemeriksaan, dengan identitas Kasir penerima, Admin pemeriksa, nominal, alasan, hasil, dan referensi idempotensi.
- Admin dapat mengoreksi catatan pembayaran dengan alasan. Koreksi menandai catatan pembayaran `dikoreksi`, membuat baris `riwayat_koreksi_pembayaran`, dan mengubah status pembayaran transaksi kembali menjadi `belum_dibayar`. Status laundry tidak ikut berubah.
- Koreksi pembayaran G1-D3 bukan pembatalan transaksi dan bukan refund uang tunai.
- Tidak ada pembayaran parsial, DP, transfer, QRIS, atau payment gateway.

### 5.6 Nota
- Nota dapat diterbitkan dalam dua jenis: `belum_dibayar` dan `lunas`, sesuai status pembayaran transaksi ketika preview/terbit.
- Nota Lunas memerlukan payment record sah dan memuat penerima uang, uang diterima, dan kembalian.
- Nota Belum Dibayar tidak memuat rincian pembayaran.
- Nota mencetak nama/ID/telepon pelanggan, nomor dan waktu transaksi, rincian layanan, total, estimasi, dan nama Kasir pembuat. Alamat tidak dicetak.
- Snapshot nota disimpan pada `penerbitan_nota`. Nomor penerbitan dan penanda `SALINAN` dihitung per jenis nota (`belum_dibayar` atau `lunas`); penerbitan ulang untuk jenis yang sama menggunakan snapshot pertama jenis tersebut.
- Layout CSS menargetkan kertas 80 mm dan menggunakan dialog cetak browser.
- Admin dapat menerbitkan nota. Kasir dapat menerbitkan nota jika transaksi dibuat olehnya dan belum diambil atau sedang ditugaskan aktif kepadanya. Owner tidak menerbitkan nota baru; Owner dapat melihat arsip/snapshot nota yang sudah ada sesuai akses transaksi.
- Nota pertama mengunci estimasi selesai. Nota bukan bukti bahwa printer fisik telah diuji.

### 5.7 Dashboard dan laporan
- Kasir melihat dashboard pekerjaan dalam kewenangannya, ringkasan pribadi, ringkasan selesai mingguan/bulanan, dan daftar hingga delapan transaksi selesai yang dibuat atau pernah ditugaskan kepadanya.
- Definisi transaksi selesai pada ringkasan Kasir adalah status laundry `sudah_diambil` dan pembayaran `lunas`; tanggal selesainya diambil dari histori perubahan status ke `sudah_diambil`.
- Ringkasan harian/bulanan transaksi memakai waktu transaksi; ringkasan pembayaran memakai waktu penerimaan uang pada payment record sah efektif. Batas tanggal lokal dikonversi dari Asia/Jakarta ke UTC.
- Ringkasan pekerjaan aktif, ringkasan keseluruhan riwayat Kasir, dan ringkasan periode menggunakan cakupan yang berbeda sebagaimana diimplementasikan di `DashboardController`. Lihat gap akses detail riwayat di Bagian 10.
- Admin dan Owner melihat dashboard serta laporan global. Owner hanya membaca.
- Laporan dapat difilter berdasarkan tanggal transaksi, status laundry, status pembayaran, dan layanan.
- Ringkasan laporan menampilkan jumlah transaksi unik, total tagihan transaksi, dan pembayaran sah efektif. Kembalian tidak dihitung sebagai pembayaran efektif.
- Filter layanan menampilkan jumlah/subtotal rincian yang cocok secara terpisah dari total tagihan transaksi penuh.
- CSV mengikuti filter, memakai UTF-8 BOM, dan mengamankan nilai teks dari formula injection. Nomor telepon pelanggan tidak disertakan.
- Website tidak menampilkan metrik pembatalan/refund dan tidak menghitung laba bersih.

## 6. Persyaratan nonfungsional yang dapat ditelusuri pada source
- Otorisasi role dan validasi dilakukan di backend; menyembunyikan tombol bukan satu-satunya perlindungan.
- Password disimpan dalam bentuk hash; field sensitif tidak ditampilkan pada output model.
- Route web memakai perlindungan CSRF bawaan Laravel; login, penerbitan/pemakaian kode pemulihan memiliki pembatasan request.
- Nilai transaksi dihitung server-side, snapshot historis dipertahankan, dan proses pembayaran/status memakai transaksi database.
- UI menggunakan Blade, tema putih-biru, Bahasa Indonesia, label input, pesan validasi, confirmation dialog, serta dukungan `prefers-reduced-motion` pada halaman nota.
- Aplikasi menggunakan satu outlet dan tidak memuat fungsi inventory, payroll, pengeluaran, laba bersih, atau multi-outlet.
- Automated test disiapkan dengan environment SQLite `:memory:`; hasil SQLite tidak otomatis membuktikan locking, generated columns, dan konkurensi pada MySQL.

## 7. Kriteria pemeriksaan website

Pemeriksaan berikut menjadi kriteria untuk QA selanjutnya. Statusnya tidak otomatis PASS hanya karena ada route/controller.

| Area | Kriteria perilaku yang diperiksa |
|---|---|
| Autentikasi | Login username/email, akun nonaktif ditolak, role tidak dapat dipalsukan dari browser, reset email tidak tersedia. |
| Akun | Admin hanya mengelola Kasir; Owner hanya recovery khusus; password di-hash. |
| Layanan | Kasir hanya melihat layanan aktif; Admin dapat kelola; layanan terpakai tidak dapat dihapus. |
| Transaksi | Multi-rincian, nomor unik, server-side total, snapshot, idempotensi, Confirmation Dialog. |
| Pembayaran | Hanya tunai penuh; kurang ditolak; kembalian benar; idempotensi lintas transaksi diverifikasi. |
| Status | Status diizinkan, alasan untuk mundur/lompat, pengambilan hanya setelah Lunas. |
| Penugasan | Hanya Admin yang menetapkan/mencabut; histori tetap tersimpan. |
| Nota | Nota belum dibayar dan lunas; pembayaran hanya tampil pada nota lunas; cetak ulang SALINAN; akses tiap role. |
| Laporan | Tanggal Asia/Jakarta, filter status/layanan, transaksi tidak terhitung ganda, CSV konsisten dan aman. |
| Dashboard | Cakupan aktif, histori, ringkasan periode dan link detail selesai konsisten terhadap izin Kasir. |

## 8. Batasan klaim akademik

Untuk makalah, presentasi, dan buku panduan:
- Sebutkan website sebagai sistem internal satu outlet dengan tiga role.
- Jangan menyatakan ada customer management/search, catatan kendala, audit log viewer, pembatalan/refund, koreksi komersial umum, atau laporan refund.
- Jangan menyatakan nota hanya tersedia setelah Lunas; source menyediakan nota Belum Dibayar dan Lunas.
- Jangan menyebut penerimaan/tagihan sebagai laba bersih.
- Jangan menyatakan pengujian browser nyata, MySQL concurrency, printer fisik, email/SMTP, atau deployment berhasil tanpa bukti pengujian yang terdokumentasi.
- Diagram harus merepresentasikan source dan schema yang disepakati, bukan fitur backlog.

## 9. Status verifikasi evaluasi 14 Desember 2026

Evaluasi ini adalah inspeksi source di GitHub, bukan sesi menjalankan website atau database pengguna.

| Bukti | Status dalam evaluasi ini |
|---|---|
| Route, controller, model, view yang disebut dalam dokumen | Diperiksa pada source branch `main`. |
| Kontrak 17 tabel domain, kolom, primary key, foreign key, dan indeks yang dinyatakan source | Diperiksa pada `AzharilaundrySchemaContract`; bukan verifikasi ulang isi MySQL lokal saat evaluasi. |
| Nilai inisialisasi awal enam layanan | Diperiksa pada command `azharilaundry:inisialisasi-layanan`; bukan konfirmasi harga database aktif saat ini. |
| Versi environment lokal | Mengacu pada output terminal yang sebelumnya dilaporkan pengguna; tidak dieksekusi ulang pada evaluasi ini. |
| PHPUnit/Feature Test | **BELUM DIJALANKAN** dalam evaluasi ini. |
| Browser nyata/JavaScript console | **BELUM DIUJI** dalam evaluasi ini. |
| MySQL locking/concurrency | **BELUM DIUJI** dalam evaluasi ini. |
| Printer fisik 80 mm | **BELUM DIUJI** dalam evaluasi ini. |

Angka 123 test / 693 assertion yang tercantum pada dokumen versi lama adalah laporan historis per 23 November 2026 dan bukan hasil test terkini. Angka tersebut tidak digunakan sebagai klaim kelulusan versi website yang dievaluasi sekarang.

## 10. Daftar gap dan risiko yang diketahui

Daftar ini adalah keterbatasan/ketidaksesuaian source saat evaluasi; bukan fitur yang diklaim sudah selesai.

| ID | Prioritas | Temuan pada website saat evaluasi | Dampak |
|---|---|---|---|
| GAP-01 | Tinggi | Dashboard Kasir menampilkan link untuk transaksi selesai yang dibuat/pernah ditugaskan. Namun detail membatasi Kasir pada transaksi buatan sendiri yang belum diambil atau penugasan aktif; transaksi selesai yang hanya dibuat/dulu pernah ditugaskan dapat menghasilkan 403. | Riwayat tampak tersedia tetapi detailnya tidak dapat dibuka. |
| GAP-02 | Tinggi | Pada pembayaran normal, pencarian idempotency key yang sudah ada di dalam transaksi langsung mengembalikan payment record tanpa terlebih dahulu memastikan record itu milik transaksi yang sedang diminta. Validasi relasi transaksi tersedia pada jalur hasil belum pasti/duplikasi, bukan pada early-return tersebut. | Kunci yang dipakai ulang lintas transaksi berpotensi diarahkan ke halaman pembayaran transaksi lain; perlu pengujian dan perbaikan terarah. |
| GAP-03 | Tinggi | Endpoint rekonsiliasi memvalidasi ID penerima uang hanya dengan aturan `exists:pengguna`; tidak memvalidasi ulang bahwa target adalah Kasir aktif. Dropdown membatasi pilihan pada Kasir aktif, tetapi request browser dapat dimanipulasi. | Integritas identitas penerima uang belum ditegakkan sepenuhnya di server. |
| GAP-04 | Sedang | Form rekonsiliasi tidak meminta waktu uang sebenarnya diterima. Pada pembuatan pembayaran susulan, source mengisi waktu penerimaan dan waktu penerimaan sebenarnya dengan waktu saat rekonsiliasi dibuat. | Waktu historis penerimaan uang dapat berbeda dari waktu nyata uang diterima. |
| GAP-05 | Sedang | Perubahan status mundur dari `sudah_diambil` tidak secara eksplisit mengosongkan `waktu_pengambilan`. | Timestamp pengambilan dapat tidak selaras dengan status terbaru. |
| GAP-06 | Sedang | Setiap transaksi baru membuat record pelanggan baru. Tidak ada customer search/edit/duplicate phone warning di website. | Profil pelanggan berulang; perubahan data pelanggan tidak dapat dilakukan dari UI pelanggan. |
| GAP-07 | Sedang | `catatan_operasional` dan `riwayat_perubahan_data_pelanggan` ada dalam kontrak schema, tetapi tidak ditemukan alur website untuk menulis/mengelolanya. | Kebutuhan catatan kendala dan histori edit pelanggan belum berjalan di UI. |
| GAP-08 | Sedang | `catatan_aktivitas_pengguna` ditulis untuk penerbitan kode pemulihan Kasir; tidak ada halaman audit log umum untuk Admin/Owner dan tidak semua aksi operasional dicatat ke satu log terpadu. | Pemantauan audit tidak seluas yang pernah tertulis di dokumen lama. |
| GAP-09 | Sedang | Tidak ditemukan route/controller/view pembatalan transaksi, refund tunai, atau koreksi umum data komersial transaksi. | Operasi tersebut tidak dapat diklaim sebagai fitur website saat ini. |
| GAP-10 | Rendah | Rekonsiliasi/koreksi pembayaran mempunyai histori tersendiri, tetapi bukan audit log terpadu. Koreksi G1-D3 dapat membuat kombinasi `sudah_diambil` dan `belum_dibayar`; UI detail memberi peringatan. | Pengecualian pembayaran bukan alur pengambilan normal. |
| GAP-11 | Tinggi | Pemeriksaan izin pada endpoint perubahan status menggunakan pembuat transaksi atau penugasan aktif tanpa guard khusus yang menolak transaksi yang sudah diambil. Endpoint estimasi untuk Kasir juga memeriksa pembuat dan estimasi terkunci, tetapi tidak status selesai. Detail transaksi Kasir umumnya menolak akses setelah diambil, sehingga hak baca dan hak tulis tidak konsisten. | Request langsung ke endpoint berpotensi mengubah status/estimasi transaksi selesai; perlu keputusan kebijakan dan regression test. |

Sebelum mengubah perilaku pada GAP-01 sampai GAP-05 dan GAP-11, lakukan review source dan test terarah terlebih dahulu. Jangan mengubah schema atau database operasional sebagai bagian dari penulisan dokumentasi ini.

## 11. Pekerjaan lanjutan yang belum menjadi fitur aktif

Fitur berikut hanya boleh masuk scope implementasi setelah keputusan pengguna dan analisis dampak:
- penyempurnaan akses detail riwayat selesai Kasir;
- penguatan idempotency pembayaran dan validasi role penerima rekonsiliasi;
- pencatatan waktu penerimaan sebenarnya pada rekonsiliasi;
- konsistensi timestamp pengambilan saat status dikoreksi;
- pencarian/pemakaian ulang/edit profil pelanggan;
- catatan operasional;
- halaman audit log terpadu;
- pembatalan transaksi, refund tunai, dan metrik laporan terkait;
- koreksi data komersial transaksi melalui workflow Admin.

Daftar ini bukan pernyataan bahwa fitur tersebut sudah disetujui untuk dibuat atau sudah tersedia.

## 12. Metodologi akademik

Metode pengembangan yang digunakan dalam proyek adalah Rapid Application Development (RAD). Tahapan pada makalah harus menjelaskan aktivitas yang benar-benar dilakukan: perencanaan kebutuhan, desain/workshop, konstruksi dan revisi, serta cutover/penerimaan. Jangan menuliskan uji penerimaan, deployment, atau tahap yang belum dilakukan sebagai kegiatan yang telah selesai.
