# ARCHITECTURE — Arsitektur Teknis Aktual Azharilaundry
## Dokumentasi kondisi source website yang sedang digunakan

**Versi:** 1.4  
**Tanggal evaluasi:** 14 Desember 2026  
**Status:** arsitektur *as-built* berdasarkan source branch `main`, bukan rancangan fitur yang belum tersedia.

**Acuan source:** repository `izzanax/azharilaundry`, branch `main`, commit `7afe9bde17c49f76a0d38079b5a8cc1e1224211b`. Pemeriksaan meliputi route, controller, model, Blade view, schema contract, migration, bootstrap, composer/npm configuration dan PHPUnit configuration.

> Versi environment di bawah menggabungkan source configuration dengan output terminal yang sebelumnya diberikan pengguna. Versi tersebut tidak dieksekusi ulang pada sesi evaluasi ini. Untuk laporan pengujian aktual, ambil ulang output command dari mesin tempat website dijalankan.

## 1. Arsitektur aplikasi

Aplikasi menggunakan pola **Laravel monolith**:
- Backend: PHP dan Laravel.
- Routing dan middleware: `routes/web.php`, middleware Laravel, serta middleware khusus role/status akun/sesi.
- UI: Blade server-rendered, HTML, CSS, JavaScript.
- Asset build: Vite dan Tailwind CSS 4.
- Database aplikasi: MySQL 8 dengan engine InnoDB sesuai schema contract.
- Pengembangan lokal: Laragon pada Windows.
- Testing otomatis: PHPUnit/Laravel Unit dan Feature Test dengan SQLite `:memory:`.
- Version control: GitHub repository `izzanax/azharilaundry`.

Alur request utama:

`Browser → routes/web.php → auth/session/account/role middleware → controller → validasi dan otorisasi → Eloquent/Query Builder → MySQL → Blade/response`

Tidak ditemukan penggunaan API frontend terpisah, SPA framework, microservice, atau customer-facing portal pada jalur web yang diperiksa. Jangan menambahkan komponen arsitektur tersebut pada diagram tanpa bukti source.

## 2. Versi environment lokal yang dilaporkan

| Komponen | Nilai yang dilaporkan pengguna | Catatan verifikasi |
|---|---|---|
| OS | Windows 11 Pro 26H2, build 26300.10248 (64-bit) | Output sistem yang sebelumnya dibagikan. |
| Perangkat | Axioo laptop | Informasi perangkat yang dilaporkan. |
| CPU | AMD Ryzen 5 7430U with Radeon Graphics, 2.30 GHz | GPU terintegrasi AMD Radeon. |
| RAM | 8 GB (7,40 GB usable) | Output sistem yang sebelumnya dibagikan. |
| Penyimpanan | NVMe SSD, kapasitas sekitar 238 GB | Informasi perangkat yang dilaporkan. |
| Laragon | Laragon Full 6.0 | Environment pengembangan lokal. |
| PHP | 8.3.16 | Versi CLI yang dilaporkan. |
| Laravel | 13.45.0 | Output `php artisan --version` yang dikonfirmasi pengguna; menggantikan informasi lama 13.38.0. |
| MySQL | 8.0.30 Community Server - GPL | Output `SELECT VERSION()`/CLI yang dilaporkan. |
| Composer | 2.10.1 | Versi yang dilaporkan. |
| Node.js | 22.22.3 | Versi yang dilaporkan. |
| npm | 10.9.8 | Versi yang dilaporkan. |
| Vite | 8.3.8 | Versi build yang pernah dilaporkan. |
| Browser | Google Chrome 158.0.8127.109, Official Build, 64-bit | Versi browser yang dikonfirmasi pengguna. |
| Apache | 2.4.54 adalah versi lama yang diketahui | Paket Apache 2.4.69 pernah diunduh/diekstrak, tetapi integrasi ke Laragon belum dikonfirmasi. Jangan laporkan 2.4.69 sebagai versi aktif tanpa pemeriksaan. |

### 2.1 Batasan konfigurasi dependency

- `composer.json` mensyaratkan PHP `^8.3`, `ext-pdo_mysql`, dan `laravel/framework ^13.17`. Constraint Composer adalah rentang kompatibilitas, bukan pernyataan bahwa versi lokal hanya 13.17.
- Versi Laravel yang terakhir pengguna konfirmasi pada mesin lokal adalah 13.45.0.
- `package.json` mendefinisikan script `build` dan `dev`, Tailwind CSS `^4`, Laravel Vite Plugin `^3.1`, dan Vite `^8`.
- `package.json` yang diperiksa tidak memiliki script test JavaScript.
- `phpunit.xml` mengatur dua test suite: Unit dan Feature.

## 3. Struktur source utama

Struktur komponen yang benar-benar dipakai pada source yang diperiksa:

| Lokasi | Tanggung jawab aktual |
|---|---|
| `routes/web.php` | Route login, dashboard, layanan, transaksi, pembayaran, nota, laporan, profil Kasir, pengelolaan akun, penugasan, pemulihan. |
| `app/Http/Controllers/MasukController.php` | Proses login/logout. |
| `app/Http/Controllers/PemulihanKataSandiController.php` | Penggunaan kode pemulihan Kasir. |
| `app/Http/Controllers/ProfilKasirController.php` | Ubah email dan kata sandi sendiri oleh Kasir. |
| `app/Http/Controllers/AdminPenggunaController.php` | Pengelolaan akun Kasir, kode pemulihan Admin, dan halaman pilihan pemulihan Owner. |
| `app/Http/Controllers/LayananController.php` | Daftar/detail, tambah/ubah, aktif/nonaktif, dan hapus layanan. |
| `app/Http/Controllers/TransaksiController.php` | Form serta penyimpanan transaksi baru. |
| `app/Http/Controllers/OperasionalTransaksiController.php` | Daftar/detail transaksi, status, estimasi, dan penugasan Kasir. |
| `app/Http/Controllers/PembayaranController.php` | Pembayaran normal, rekonsiliasi, dan koreksi pembayaran. |
| `app/Http/Controllers/NotaController.php` | Preview, penerbitan, snapshot, dan riwayat nota. |
| `app/Http/Controllers/DashboardController.php` | Dashboard sesuai cakupan role, ringkasan, dan riwayat selesai. |
| `app/Http/Controllers/LaporanController.php` | Laporan global dan ekspor CSV. |
| `app/Models/Pengguna.php` | Model autentikasi dengan primary key `nomor_pengguna`. |
| `app/Models/Layanan.php` | Model master layanan. |
| `app/Models/Pelanggan.php` | Model data pelanggan yang dibuat pada alur transaksi. |
| `app/Models/Transaksi.php` | Model transaksi dan snapshot pelanggan. |
| `app/Models/RincianTransaksi.php` | Model rincian layanan pada transaksi. |
| `app/Models/Pembayaran.php` | Model catatan pembayaran. |
| `app/Models/PenerbitanNota.php` | Model histori penerbitan/snapshot nota. |
| `app/Support/Database/AzharilaundrySchemaContract.php` | Kontrak struktur database: tabel, kolom, PK, FK, dan index yang diwajibkan. |
| `app/Support/Database/AzharilaundryBaselineSchema.php` | Definisi baseline schema untuk proses adopsi baseline. |
| `app/Console/Commands/AzharilaundryMigrate.php` | Command migration khusus dengan pemeriksaan identitas dan integritas schema. |
| `app/Console/Commands/InisialisasiLayananAwal.php` | Inisialisasi layanan awal secara interaktif tanpa menimpa data layanan existing. |
| `app/Console/Commands/ResetKataSandiAdminOwner.php` | Pemulihan password Admin/Owner melalui terminal interaktif. |
| `bootstrap/app.php` | Pendaftaran routing, middleware, command, dan endpoint `/ready`. |
| `resources/views/` | Antarmuka Blade aktual. |
| `resources/css/`, `resources/js/` | Asset CSS/JavaScript yang diproses Vite. |
| `database/migrations/` | Migration baseline dan perubahan terbatas yang masuk allowlist. |
| `tests/Feature/`, `tests/Unit/` | Test Laravel; konfigurasi PHPUnit memakai SQLite in-memory. |

Tidak ditemukan controller/route untuk customer profile CRUD, catatan operasional UI, audit log viewer, pembatalan/refund, atau koreksi umum rincian transaksi. Tabel database yang belum dipakai UI tidak boleh digambarkan sebagai modul aplikasi aktif.

## 4. Autentikasi dan keamanan role

### 4.1 Role
Nilai role pada model `Pengguna`:
- `kasir`
- `admin`
- `owner`

Metode `punyaPeran()` juga mensyaratkan akun aktif. Middleware `PastikanAkunAktif`, `PastikanPeran`, dan `PastikanSesiAktif` diterapkan melalui bootstrap dan route.

### 4.2 Field pengguna
Model `Pengguna` menggunakan:
- tabel `pengguna`;
- primary key `nomor_pengguna`;
- username `nama_pengguna`;
- email `alamat_surel`;
- hash password `nilai_hash_kata_sandi`;
- role `peran_pengguna`;
- status aktif `status_akun_aktif`;
- token sesi `token_pengingat_sesi`.

Jangan mengganti nama kolom dengan nama generik `username`, `email`, `password`, atau `role` dalam query, ERD, atau LRS tanpa perubahan schema yang disetujui.

### 4.3 Kebijakan password
- Username wajib; email opsional dan unik ketika diisi.
- Login menerima username atau email.
- Password di-hash dan disembunyikan pada serialisasi model.
- Minimum password 12 karakter; beberapa jalur memeriksa batas 72 byte Bcrypt.
- Kasir dapat mengubah password sendiri setelah mengisi password lama.
- Pemulihan Kasir menggunakan kode sekali pakai yang di-hash, masa berlaku 15 menit, maksimum lima percobaan gagal, dan rate limit.
- Admin mengeluarkan kode melalui manajemen akun. Owner hanya melalui halaman pemulihan khusus.
- Pemulihan Admin/Owner menggunakan command terminal interaktif `azharilaundry:reset-kata-sandi`.
- Tidak ada route Password Broker/reset email aktif.

## 5. Modul database dan kontrak schema

### 5.1 Jumlah dan nama tabel domain
`AzharilaundrySchemaContract` mendefinisikan **17 tabel domain** berikut:

1. `bantuan_penggantian_kata_sandi_kasir`
2. `catatan_aktivitas_pengguna`
3. `catatan_operasional`
4. `catatan_rekonsiliasi_pembayaran`
5. `layanan`
6. `pelanggan`
7. `pembayaran`
8. `penerbitan_nota`
9. `pengguna`
10. `penghitung_nomor_transaksi`
11. `rincian_transaksi`
12. `riwayat_koreksi_pembayaran`
13. `riwayat_penugasan_transaksi`
14. `riwayat_perubahan_data_pelanggan`
15. `riwayat_perubahan_estimasi`
16. `riwayat_perubahan_status_laundry`
17. `transaksi`

Tabel `migrations` adalah ledger migration Laravel dan **tidak termasuk** 17 tabel domain. Tabel `azharilaundry_baseline_pending` adalah penanda sementara pada proses adopsi baseline, bukan tabel domain permanen.

### 5.2 Kontrak yang diperiksa oleh source
Kontrak schema:
- menolak driver selain MySQL pada pemeriksaan baseline;
- memeriksa keberadaan 17 tabel, kolom yang diwajibkan, primary key, engine InnoDB, dan foreign key;
- memeriksa index unik penting dan index pelanggan non-unique;
- memeriksa relasi yang dinyatakan pada konstanta kontrak;
- memvalidasi ulang schema setelah jalur baseline/migration selesai.

Kontrak mendeklarasikan **33 foreign key**. Nama dan kolom aktual tiap relasi harus diambil dari source contract serta dibandingkan dengan `INFORMATION_SCHEMA` pada database target sebelum rekonstruksi atau perubahan.

### 5.3 Ringkasan fungsi tabel
| Kelompok tabel | Tabel | Fungsi yang teridentifikasi |
|---|---|---|
| Akun | `pengguna`, `bantuan_penggantian_kata_sandi_kasir` | Akun internal serta kode pemulihan Kasir. |
| Pelanggan | `pelanggan`, `riwayat_perubahan_data_pelanggan` | Record pelanggan dan struktur histori perubahan profil. UI untuk mencari/mengedit profil belum tersedia. |
| Master layanan | `layanan` | Nama layanan, satuan, tarif, durasi, deskripsi, status aktif. |
| Transaksi | `transaksi`, `rincian_transaksi`, `penghitung_nomor_transaksi` | Header transaksi, rincian snapshot, dan urutan kode harian. |
| Pembayaran | `pembayaran`, `riwayat_koreksi_pembayaran`, `catatan_rekonsiliasi_pembayaran` | Payment record, histori koreksi, serta dokumentasi rekonsiliasi. |
| Nota | `penerbitan_nota` | Versi penerbitan dan snapshot nota. |
| Operasional | `riwayat_perubahan_status_laundry`, `riwayat_perubahan_estimasi`, `riwayat_penugasan_transaksi`, `catatan_operasional` | Histori status, estimasi, penugasan, dan struktur catatan operasional. Catatan operasional belum mempunyai alur UI yang ditemukan. |
| Audit umum | `catatan_aktivitas_pengguna` | Log aktivitas umum; pemakaian saat ini ditemukan untuk penerbitan kode pemulihan. Belum ada viewer audit terpadu. |

### 5.4 Pelanggan: index database vs perilaku aplikasi
- Migration `2026_11_26_000001_make_transaksi_customer_index_non_unique` memastikan `transaksi.nomor_pelanggan` menggunakan index non-unique dengan FK yang tetap merujuk `pelanggan.nomor_pelanggan`.
- Secara struktur database, satu pelanggan dapat mempunyai lebih dari satu transaksi.
- Namun `TransaksiController::simpan()` saat ini selalu membuat record baru pada `pelanggan` untuk setiap transaksi. Website tidak memiliki alur pemilihan ulang/pemakaian profil yang sudah ada.
- Jangan menyimpulkan penggunaan ulang pelanggan dari index non-unique saja.

### 5.5 Kandidat rekonstruksi database
Kandidat SQL rekonstruksi yang hanya memiliki 11 tabel domain **tidak setara** dengan kontrak source website yang memerlukan 17 tabel domain dan relasi pendukungnya. Kandidat tidak boleh dipakai menggantikan schema aktif sebelum:
1. nama, kolom, tipe data, nullability, primary key, unique index, index biasa, FK, dan constraint dibandingkan satu per satu;
2. seluruh model, controller, query, middleware, command, dan test diselaraskan;
3. data lama dan ID relasional dipetakan serta diverifikasi;
4. prosedur migrasi/recovery diuji pada database disposable;
5. pengguna memberi persetujuan eksplisit untuk target database dan waktu cutover.

Tidak ada database operasional yang diubah dalam pekerjaan dokumentasi ini. Pemeriksaan source contract tidak membuktikan isi database lokal saat ini.

## 6. Migration dan command database

### 6.1 Jalur migration khusus
Source mendaftarkan command `azharilaundry:migrate`. Daftar migration utama yang diwajibkan endpoint `/ready` dan jalur custom:
- `2026_11_22_000000_adopt_existing_azharilaundry_schema`
- `2026_11_23_000001_add_description_and_active_status_to_layanan_table`
- `2026_11_26_000001_make_transaksi_customer_index_non_unique`
- `2026_12_05_000001_drop_token_reset_kata_sandi_table`

Migration cache/jobs hanya ditambahkan bila konfigurasi cache/queue database memerlukannya.

### 6.2 Migration legacy dan batas aman
- Migration `add_wajib_ganti_kata_sandi` bukan bagian allowlist jalur resmi dan kebijakan website saat ini tidak menggunakannya.
- Migration cleanup `token_reset_kata_sandi` menolak penghapusan jika tabel berisi record atau memiliki foreign key terkait. Migration ini irreversible.
- Command custom memeriksa identitas target database, struktur migration repository, kontrak schema, dan perubahan yang diizinkan.
- Command khusus `azharilaundry:inisialisasi-layanan` bersifat interaktif dan meminta konfirmasi; ia menambah layanan awal yang belum tersedia tanpa menimpa layanan existing.
- Command pemulihan password Admin/Owner juga mensyaratkan terminal interaktif.
- Jangan menjalankan `migrate:fresh`, `db:wipe`, `DROP`, `TRUNCATE`, seeder, atau DDL/DML ke database utama tanpa persetujuan eksplisit yang menyebut target dan tindakan.

## 7. Alur domain utama dan komponen

### 7.1 Transaksi
`routes/web.php → TransaksiController::buat/simpan → Layanan/Pelanggan/Transaksi/RincianTransaksi/PenghitungNomorTransaksi → MySQL → transaksi.buat/selesai Blade`

Controller mengambil ulang layanan aktif, menghitung ulang nilai uang, memakai lock untuk penghitung nomor, menghasilkan kode berbasis Asia/Jakarta, menyimpan snapshot pelanggan dan layanan, serta menangani kunci idempotensi.

### 7.2 Operasional
`routes/web.php → OperasionalTransaksiController → Transaksi + riwayat_perubahan_status_laundry + riwayat_perubahan_estimasi + riwayat_penugasan_transaksi`

Controller menangani listing/detail, perubahan status/estimasi, penugasan dan pencabutan. Otorisasi detail Kasir berbeda dari cakupan tabel riwayat selesai dashboard.

### 7.3 Pembayaran
`routes/web.php → PembayaranController → Transaksi + Pembayaran + catatan_rekonsiliasi_pembayaran + riwayat_koreksi_pembayaran`

Pembayaran normal dikunci pada transaksi dan disimpan bersama perubahan status Lunas. Admin memiliki endpoint rekonsiliasi dan koreksi.

### 7.4 Nota
`routes/web.php → NotaController → Transaksi + RincianTransaksi + Pembayaran + PenerbitanNota → resources/views/nota/cetak.blade.php`

Controller mengunci transaksi saat penerbitan, memverifikasi jenis nota terhadap status pembayaran, dan menyimpan snapshot per jenis nota. Nomor terbitan serta penanda `SALINAN` dihitung per jenis; cetak ulang jenis yang sama memakai snapshot pertama jenis tersebut.

### 7.5 Dashboard dan laporan
`DashboardController` membuat cakupan kerja aktif dan cakupan riwayat Kasir secara terpisah. `LaporanController` membentuk query global untuk Admin/Owner dan ekspor CSV. Filter layanan bekerja pada rincian, sedangkan total transaksi dan pembayaran dihitung pada level transaksi/payment agar tidak terduplikasi.

## 8. Perilaku UI penting

- Halaman transaksi baru meminta nama, nomor telepon, alamat, dan beberapa rincian layanan; menampilkan satuan/tarif/subtotal serta Confirmation Dialog.
- Halaman daftar transaksi Kasir menyediakan pencarian nomor transaksi penuh; bukan pencarian nama atau telepon pelanggan.
- Halaman detail transaksi memuat snapshot pelanggan, snapshot rincian, status, estimasi, Kasir pembuat/penanggung jawab, dan histori status/penugasan/estimasi.
- Nota memakai CSS cetak 80 mm, tombol terbitkan/cetak, dan `window.print()`.
- Halaman laporan menyediakan filter dan unduh CSV; CSV tidak menyertakan nomor telepon.
- Halaman akun Kasir memuat penerbitan kode pemulihan dengan alasan; kode ditampilkan satu kali.
- Tidak ditemukan halaman untuk mencari/mengelola profil pelanggan, catatan kendala, audit log umum, pembatalan, refund, atau koreksi umum data komersial.
- Tidak ada bukti integrasi printer melalui SDK atau device bridge. Cetak menggunakan browser.

## 9. Pengujian dan batas environment

### 9.1 PHPUnit
`phpunit.xml`:
- suite `Unit` pada `tests/Unit`;
- suite `Feature` pada `tests/Feature`;
- `APP_ENV=testing`;
- `DB_CONNECTION=sqlite`;
- `DB_DATABASE=:memory:`;
- mail menggunakan array, session/cache diset untuk test.

Karena environment test ini SQLite, PASS pada SQLite tidak membuktikan locking/konkurensi, generated column, collation, dan perilaku SQL MySQL 8.0.30.

### 9.2 Browser dan frontend
- `package.json` menyediakan `npm run build` dan `npm run dev`; tidak ada script JavaScript test pada package yang diperiksa.
- Pengujian DOM harness tidak sama dengan Chrome end-to-end.
- Browser yang digunakan pengguna terakhir dilaporkan Google Chrome 158.0.8127.109 64-bit.
- Pengujian print perlu dilakukan melalui Chrome serta printer/driver nyata untuk memastikan ukuran, margin, pemotongan, dan keterbacaan.

### 9.3 Status pemeriksaan 14 Desember 2026
- Source files dan konfigurasi: ditinjau pada GitHub branch `main`.
- PHPUnit: tidak dijalankan pada evaluasi dokumentasi ini.
- Browser nyata/console: tidak diuji pada evaluasi dokumentasi ini.
- MySQL lokal: tidak di-query pada evaluasi dokumentasi ini.
- Printer fisik: tidak diuji.
- Catatan `123 test / 693 assertion` pada dokumen lama adalah informasi historis dari 23 November 2026; bukan hasil test terkini.

## 10. Temuan teknis terbuka

| ID | Tingkat | Masalah | Komponen terkait |
|---|---|---|---|
| ARCH-01 | Tinggi | Detail transaksi selesai yang ditampilkan pada dashboard dapat ditolak 403 bagi Kasir yang hanya pembuat/penugasan historis. | `DashboardController`, `OperasionalTransaksiController`, dashboard view. |
| ARCH-02 | Tinggi | Jalur early-return kunci idempotensi pembayaran tidak mengecek bahwa payment record terkait dengan transaksi request. | `PembayaranController::simpan`. |
| ARCH-03 | Tinggi | Server tidak memastikan penerima uang pada rekonsiliasi adalah Kasir aktif; hanya validasi ID pengguna. | `PembayaranController::rekonsiliasi`. |
| ARCH-04 | Sedang | Form rekonsiliasi tidak mengumpulkan timestamp historis uang benar-benar diterima. | `pembayaran.rekonsiliasi` view/controller. |
| ARCH-05 | Sedang | Timestamp pengambilan tidak direset secara eksplisit ketika status dikembalikan dari `sudah_diambil`. | `OperasionalTransaksiController::ubahStatus`. |
| ARCH-06 | Sedang | Customer profile reuse/edit dan phone duplicate warning tidak ada pada website walau relasi database memungkinkan pelanggan memiliki lebih dari satu transaksi. | `TransaksiController`, route/view transaksi. |
| ARCH-07 | Sedang | `catatan_operasional`, `riwayat_perubahan_data_pelanggan` dan general audit viewer belum dipakai sebagai modul UI aktif. | schema contract dan route/controller/view. |
| ARCH-08 | Sedang | Tidak ada modul pembatalan/refund atau koreksi umum transaksi; koreksi G1-D3 hanya koreksi payment record. | routes dan `PembayaranController`. |
| ARCH-09 | Tinggi | Otorisasi endpoint status Kasir mengizinkan pembuat atau penugasan aktif tanpa guard eksplisit untuk transaksi sudah diambil. Endpoint estimasi Kasir juga tidak memeriksa status selesai selama estimasi belum terkunci. Detail route dapat menolak akses yang sama setelah pengambilan. | `OperasionalTransaksiController::ubahStatus`, `ubahEstimasi`, `kasirBerhak`, `pastikanBolehMelihat`. |

Temuan ini harus diselesaikan atau diterima sebagai batasan sebelum dokumen akademik menyebut alur yang lebih luas. Jangan mencampurkan solusi yang diusulkan dengan gambaran implementasi sekarang.

## 11. Panduan diagram

Untuk ERD, LRS, dan spesifikasi file, gunakan kontrak schema 17 tabel dan verifikasi ulang terhadap dump/database target. Jangan membuat ERD 11 tabel untuk menggambarkan website yang masih menggunakan kontrak 17 tabel.

Untuk Use Case, Activity, Sequence, dan Class Diagram:
- aktor hanya Kasir, Admin, dan Owner (pelanggan bukan aktor login);
- tampilkan pembuatan transaksi multi-rincian, pembayaran tunai, status, estimasi, penugasan, nota, laporan, dan pengelolaan akun/layanan sesuai akses;
- jangan memasukkan customer search/edit, catatan kendala UI, audit viewer, pembatalan/refund, atau commercial correction sebagai fitur aktif;
- bila fitur yang belum tersedia perlu dijelaskan, pisahkan sebagai rekomendasi/pengembangan lanjutan, bukan alur saat ini;
- diagram harus konsisten dengan controller dan route yang ada pada versi source yang digunakan saat pembuatan.

## 12. Aturan perubahan arsitektur

1. Source code, schema contract, migration, dan hasil runtime/test menjadi bukti implementasi. PRD/SYSTEM_DESIGN menjelaskan baseline perilaku yang ada atau gap yang sudah ditandai.
2. Perubahan route/controller harus ditelusuri ke middleware, model, query, view, dan test.
3. Perubahan database harus membuktikan kompatibilitas dengan 17 tabel domain dan data operasional; tidak boleh mengasumsikan kandidat rekonstruksi kompatibel hanya karena nama tabel sebagian sama.
4. Hindari penambahan package/abstraksi tanpa manfaat yang dapat dijelaskan.
5. Jangan menjalankan migration, seeder, DDL/DML, atau operasi destruktif pada DB utama tanpa persetujuan eksplisit.
6. Dokumentasikan perbedaan SQLite-test, MySQL-test, browser-test, dan printer-test secara terpisah.
7. Tetap gunakan metode akademik RAD dan laporkan hanya kegiatan yang benar-benar dilakukan.
