# Audit Mandiri Azharilaundry QC-2

**Tanggal:** 14 Desember 2026  
**Status:** PARTIAL — kandidat belum layak menggantikan database utama  
**Target keputusan pengguna:** tepat 12 tabel fisik (11 domain + `migrations`)  
**Repository acuan:** `izzanax/azharilaundry`, `main` pada `088ef3eea0b158c499f97c8119961a7b3269d880`; commit aplikasi induk `7afe9bde17c49f76a0d38079b5a8cc1e1224211b`.

## 1. Ringkasan eksekutif

Saya memeriksa secara langsung artefak yang tersedia di percakapan/Library: kandidat QC-2, skrip inspeksi, paket uji QC-2, paket QC-1, laporan QC-1, dump SQL lama `azharilaundry_lengkap.sql` (snapshot 10 Desember 2026), hasil diagnostik PHP 8.3.16, serta source GitHub utama pada commit acuan.

**Kesimpulan utama:** rancangan QC-2 sudah memenuhi hitungan target tabel dan secara statis lulus pemeriksaan internal, tetapi belum menjadi migrasi database yang bisa dijalankan untuk cutover. Ada ketidakcocokan DDL dengan kontrak migration Laravel, aturan email yang bertentangan dengan dokumen proyek, source controller/model masih memakai struktur 17 tabel domain lama, serta belum ada migrator data asli dan uji integrasi Laravel.

Saya tidak memiliki jalur koneksi dari sesi ini ke MySQL Laragon atau database `azharilaundry_stage_qc1` milik komputer pengguna. Backup SQL terbaru 14 Desember juga belum dilampirkan di percakapan. Karena itu saya **tidak mengklaim** telah memeriksa isi live staging atau memvalidasi pemindahan data 14 Desember per kolom.

## 2. Sumber dan cakupan yang benar-benar diperiksa

| Sumber | Status pemeriksaan | Batas |
|---|---|---|
| GitHub `main` commit `088ef3ee...` | Dibaca langsung | Commit teratas yang ditemukan; perubahan commit tersebut dokumentasi. Source aplikasi yang menjadi parent adalah `7afe9bde...`. |
| `composer.json`, routes, schema contract, baseline, custom migrator, controller transaksi/pembayaran/nota/operasional, models, dan dokumen proyek | Dibaca langsung pada source | Ini audit source, bukan eksekusi aplikasi. |
| `01_schema_12_tabel.sql` QC-2 | Dibaca dan dianalisis statis | Belum dieksekusi pada MySQL lokal. |
| `06_UJI_STATIS.py` QC-2 | Dijalankan di lingkungan analisis | PASS statis; bukan runtime MySQL. |
| `04_uji_mysql_qc2.php` dan `05_VERIFIKASI_INVARIAN.sql` | Ditelaah kode dan cakupan | Belum dieksekusi pada MySQL 8.0.30. |
| `azharilaundry_lengkap.sql` | Diparsing | Snapshot lama 10 Desember 2026, bukan backup terbaru 14 Desember. |
| `azharilaundry_before_qc1_20261214.sql` | Belum dapat diperiksa | File berada di komputer pengguna dan tidak dilampirkan di percakapan. |
| `azharilaundry_stage_qc1` | Belum dapat diakses langsung | MySQL Laragon bersifat lokal pada komputer pengguna. |
| `HASIL_DIAGNOSTIK_PHP_LANJUTAN.txt` | Dibaca | Membuktikan PHP/PDO driver aktif, bukan koneksi ke MySQL. |

## 3. Hasil terverifikasi

### 3.1 Runtime PHP

Hasil diagnostik pengguna membuktikan:
- PHP CLI 8.3.16 ditemukan.
- `PDO_EXTENSION=ACTIVE`.
- `PDO_MYSQL_EXTENSION=ACTIVE`.
- `PDO_DRIVERS=mysql,sqlite`.
- Exit code probe 0.

Hambatan `pdo_mysql` yang muncul pada runner inspeksi sebelumnya tidak mencerminkan kondisi PHP aktual. Tidak ada alasan untuk memasang ulang PHP atau mengubah `php.ini` berdasarkan bukti ini.

### 3.2 Dump lama 10 Desember 2026

Parser terhadap `azharilaundry_lengkap.sql` menemukan:
- 18 tabel fisik: 17 domain + `migrations`.
- 33 foreign keys.
- 27 CHECK constraints.
- 2 generated columns.
- Jumlah baris berdasarkan tuple INSERT pada dump lama:
  - `bantuan_penggantian_kata_sandi_kasir`: 8
  - `catatan_aktivitas_pengguna`: 7
  - `catatan_operasional`: 0
  - `catatan_rekonsiliasi_pembayaran`: 0
  - `layanan`: 8
  - `migrations`: 4
  - `pelanggan`: 18
  - `pembayaran`: 15
  - `penerbitan_nota`: 6
  - `pengguna`: 3
  - `penghitung_nomor_transaksi`: 6
  - `rincian_transaksi`: 29
  - `riwayat_koreksi_pembayaran`: 0
  - `riwayat_penugasan_transaksi`: 0
  - `riwayat_perubahan_data_pelanggan`: 0
  - `riwayat_perubahan_estimasi`: 3
  - `riwayat_perubahan_status_laundry`: 13
  - `transaksi`: 18

Angka ini hanya berlaku untuk snapshot 10 Desember. Angka tersebut **tidak boleh digunakan** sebagai bukti isi backup 14 Desember, yang dilaporkan memiliki jumlah baris berbeda.

### 3.3 Kandidat DDL QC-2

`06_UJI_STATIS.py` dijalankan dan menghasilkan:
- PASS: 12 tabel fisik (11 domain + `migrations`).
- PASS: 23 foreign keys.
- PASS: 31 CHECK constraints.
- PASS: 13 UNIQUE keys.
- PASS: 4 generated columns.
- PASS: kolom kompatibilitas yang diperiksa tersedia.
- PASS: tabel yang dilarang dari target tidak dibuat.

Parser kolom pada DDL kandidat menghitung **140 kolom** termasuk tiga kolom tabel `migrations`.

Hasil tersebut adalah validasi statis DDL, bukan bukti MySQL 8.0.30 menerima DDL, bukan bukti data bisa dipindahkan, dan bukan bukti Laravel bisa berjalan.

## 4. Temuan yang menghalangi finalisasi

### F-01 — BLOCKER: tipe kolom `migrations` tidak sesuai kontrak custom migrator

DDL QC-2 mendefinisikan `migrations.migration` sebagai `VARCHAR(255)`. Source `app/Console/Commands/AzharilaundryMigrate.php` saat ini secara eksplisit memeriksa `COLUMN_TYPE = varchar(100)`, tabel `migrations` dengan collation `utf8mb4_unicode_ci`, serta struktur persis `id`, `migration`, `batch`.

Akibatnya, database yang dibuat persis dari DDL QC-2 saat ini akan gagal pada validasi `assertMigrationRepository()` bila custom migrator saat ini dijalankan. Paket uji QC-2 hanya memeriksa keberadaan tabel `migrations`, sehingga tidak menangkap mismatch ini.

**Perbaikan wajib:** selaraskan DDL dan kontrak Laravel; bila tetap memakai migrator saat ini, `migration` harus `VARCHAR(100)` dengan collation yang diharapkan, lalu tambahkan pengujian kontrak yang memeriksa tipe/nullability/collation/PK secara persis.

### F-02 — BLOCKER: source Laravel belum diadaptasi ke 11 tabel domain target

Source pada main masih mengacu pada skema lama. Contoh yang dibaca langsung:
- `TransaksiController` masih memakai alur dan field pelanggan yang diasosiasikan dengan model/tabel `pelanggan`.
- `PembayaranController::simpan()` mengirim `uang_kembalian_rupiah` secara eksplisit, sedangkan DDL QC-2 mendefinisikannya sebagai generated column.
- `NotaController::terbitkan()` mengirim `penanda_nota_salinan`, sedangkan kolom QC-2 itu generated.
- `PembayaranController` masih menulis `catatan_rekonsiliasi_pembayaran` dan `riwayat_koreksi_pembayaran`.
- `OperasionalTransaksiController` masih mengacu pada tabel riwayat status, estimasi, dan penugasan lama.
- `AzharilaundrySchemaContract` dan `AzharilaundryBaselineSchema` masih mengharapkan kontrak schema lama.

Dokumen `03_KESENJANGAN_SOURCE_LARAVEL.md` sendiri mencatat daftar perubahan controller, model, contract, baseline, migration, query laporan/dashboard, dan test yang diperlukan. Paket QC-2 tidak menyertakan patch implementasi untuk file-file tersebut.

**Akibat:** mengganti `.env` ke database kandidat sekarang akan memecahkan query/INSERT dan validasi schema aplikasi. Belum boleh cutover.

### F-03 — HIGH: aturan email pada DDL bertentangan dengan keputusan proyek

DDL QC-2 menambahkan `chk_pengguna_surel_admin_owner` yang mewajibkan email untuk role Admin dan Owner. Namun `docs/project/AGENT.md` pada source saat ini menyatakan username wajib dan email opsional/unik bila diisi.

**Perbaikan wajib:** hilangkan constraint yang tidak sesuai requirement, kecuali ada keputusan produk baru yang eksplisit dan seluruh alur akun/login sudah diubah serta diuji.

### F-04 — BLOCKER: belum ada migrator data asli QC-2

Paket QC-2 memiliki DDL kandidat, peta mapping, runner uji schema kosong, query invariant, dan dokumentasi. Paket ini belum memuat migrator yang memindahkan data dari 17 tabel domain lama ke 11 tabel domain target.

Khususnya belum ada eksekusi/bukti untuk:
- mapping semua primary key dan foreign key;
- menggabungkan `pelanggan` ke `transaksi` tanpa asumsi ID sama;
- menggabungkan histori status dan estimasi menjadi `riwayat_transaksi` dengan urutan deterministik;
- mempertahankan seluruh assignment;
- memindahkan setiap event koreksi/rekonsiliasi ke audit event terstruktur;
- mempertahankan empat baris migration ledger dari backup terbaru dan mencocokkannya dengan file migration source;
- verifikasi balik per baris/kolom dengan penanganan NULL.

**Akibat:** DDL bisa membentuk struktur kosong, tetapi belum bisa menggantikan database operasional yang berisi data.

### F-05 — HIGH: pemeriksaan MySQL QC-2 belum memeriksa kontrak secara cukup ketat

`04_uji_mysql_qc2.php` memeriksa batas minimum `CHECK >= 25`, `FK >= 20`, dan `generated >= 4`, bukan jumlah/nama/definisi persis yang diharapkan. Skrip juga hanya memastikan tabel `migrations` ada, bukan memeriksa struktur tabel ledger. Ia tidak menjalankan `php artisan azharilaundry:migrate`, Laravel Feature Test, atau data migrator.

**Perbaikan wajib:** uji exact manifest 12 tabel; engine/collation; seluruh PK/FK/unique/check/generated columns; kontrak `migrations`; dan integrasi command Laravel pada dua jalur (fresh bootstrap serta baseline adoption).

### F-06 — MEDIUM: query invariant pembayaran melewatkan transaksi Lunas tanpa pembayaran

Pada `05_VERIFIKASI_INVARIAN.sql` bagian 5, query menggunakan `SUM(p.status_catatan_pembayaran = 'sah')` pada LEFT JOIN. Jika transaksi tidak memiliki row pembayaran, `SUM()` mengembalikan NULL; kondisi `NULL <> 1` bukan TRUE sehingga transaksi Lunas tanpa pembayaran bisa tidak terdeteksi.

**Perbaikan:** gunakan `COALESCE(SUM(p.status_catatan_pembayaran = 'sah'), 0)` atau `COUNT(CASE WHEN ... THEN 1 END)` pada HAVING.

### F-07 — MEDIUM: invarian penghitung transaksi belum menangkap baris counter yang hilang

Query bagian 12 dimulai dari `penghitung_nomor_transaksi` lalu LEFT JOIN `transaksi`. Ini dapat mendeteksi counter yang tertinggal, tetapi tidak dapat mendeteksi tanggal transaksi yang tidak memiliki baris counter sama sekali.

**Perbaikan:** tambahkan pemeriksaan arah sebaliknya dari tanggal transaksi ke tabel penghitung.

### F-08 — HIGH: validasi role/akun penerima rekonsiliasi masih membutuhkan perubahan aplikasi

DDL hanya dapat memastikan penerima rekonsiliasi mereferensikan pengguna yang ada melalui FK. Source saat ini memvalidasi keberadaan pengguna, tetapi pilihan dropdown yang menyaring Kasir aktif belum menjadi validasi server-side yang setara.

**Perbaikan:** pada service/controller, pastikan penerima adalah role `kasir` dan status aktif pada saat transaksi rekonsiliasi; tambahkan tes HTTP yang mencoba ID Admin/Owner/nonaktif secara langsung.

### F-09 — HIGH: idempotency pembayaran di source masih berpotensi lintas transaksi

Pada `PembayaranController::simpan()`, jalur early-return ketika menemukan payment berdasarkan idempotency key mengembalikan record tersebut tanpa memverifikasi bahwa record itu milik transaksi yang sedang diminta. Ini memungkinkan key yang sama dipakai pada konteks transaksi lain untuk menerima respons/record yang salah.

**Perbaikan:** validasi pasangan `nomor_pembayaran` dan `nomor_urutan_transaksi` pada semua jalur early-return/duplicate, lalu tambahkan regression test lintas transaksi.

### F-10 — HIGH: rollback status membutuhkan update timestamp atomik

DDL QC-2 mengharuskan `waktu_pengambilan` terisi tepat ketika status `sudah_diambil`, dan NULL untuk status lainnya. Source controller yang dibaca belum secara konsisten mengosongkan `waktu_pengambilan` ketika status dikembalikan dari `sudah_diambil`.

**Perbaikan:** status dan timestamp harus diubah bersama dalam transaksi DB; uji seluruh transisi maju dan rollback.

### F-11 — BLOCKER: data aktual backup 14 Desember belum diverifikasi di sini

File backup lokal `azharilaundry_before_qc1_20261214.sql` dan database `azharilaundry_stage_qc1` belum tersedia untuk inspeksi langsung dari sesi ini. Yang tersedia adalah dump lebih lama 10 Desember dan ringkasan row count 14 Desember dalam catatan proyek. Row count yang sama antar database tidak membuktikan isi setiap kolom sama atau seluruh mapping valid.

**Perbaikan wajib:** sebelum migrator final bisa disahkan, gunakan snapshot staging 14 Desember untuk audit aktual dan verifikasi balik. Tanpa bukti itu, saya tidak akan menyatakan migrasi data asli sudah aman.

## 5. Rekomendasi status

| Area | Status saat ini |
|---|---|
| PHP 8.3.16 + PDO MySQL | PASS (berdasarkan hasil diagnostik lokal pengguna) |
| Hitungan target DDL 12 tabel | PASS (statis) |
| Jumlah FK/CHECK/UNIQUE/generated dalam DDL | PASS (statis) |
| Eksekusi DDL pada MySQL 8.0.30 | NOT TESTED |
| Kontrak `migrations` | FAIL (varchar 255 vs source wajib varchar 100) |
| Keselarasan aturan email | FAIL (DDL lebih ketat dari requirement saat ini) |
| Integrasi controller/model/schema contract Laravel | FAIL / belum diimplementasikan |
| Migrasi data backup 14 Desember | NOT TESTED |
| Verifikasi balik seluruh isi data | NOT TESTED |
| Laravel Feature/HTTP test pada MySQL | NOT TESTED |
| Cutover database utama | BLOCKED — jangan dilakukan |

## 6. Keputusan teknis dari audit ini

1. Jangan memakai ZIP QC-2 kandidat saat ini untuk menggantikan database utama.
2. Jangan mengubah atau menghapus `azharilaundry` dan `azharilaundry_stage_qc1`.
3. Pertahankan target 12 tabel fisik: 11 domain + `migrations`.
4. QC-2 memerlukan koreksi DDL (paling tidak `migrations.migration` dan constraint email), patch Laravel lengkap, migrator data asli, serta regression/acceptance test yang memeriksa struktur secara persis.
5. Database final baru boleh disebut siap jika DDL diterima MySQL 8.0.30, data 14 Desember berhasil dipindahkan dan diverifikasi balik, migrator Laravel kompatibel, dan seluruh pengujian penerimaan wajib lulus.

---

**Kesimpulan akhir:** Saya sudah melakukan audit mandiri terhadap semua artefak yang tersedia. Hasilnya bukan PASS final. Kandidat QC-2 punya fondasi struktur yang dapat dilanjutkan, tetapi saat ini masih merupakan rancangan + instrumen uji, bukan pengganti aman untuk database utama.
