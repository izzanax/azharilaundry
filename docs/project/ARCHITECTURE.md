# ARCHITECTURE — Arsitektur Teknis
## Azharilaundry

**Versi:** 1.3  
**Tanggal pembaruan:** 23 November 2026  
**Status:** deskripsi arsitektur dan kondisi teknis yang diketahui. Struktur aktual source code menjadi acuan implementasi; dokumen ini bukan bukti bahwa setiap skenario telah diuji di production.

## 1. Keputusan arsitektur

Azharilaundry menggunakan pendekatan **Laravel monolith** untuk satu outlet:
- Backend: PHP dan Laravel.
- Server-rendered UI: Blade.
- Frontend: HTML, CSS, JavaScript dan Vite sesuai stack project.
- Database operasional: MySQL.
- Environment lokal: Laragon pada Windows.
- Testing: PHPUnit/Laravel Feature Tests, SQLite `:memory:` untuk isolasi, serta uji browser/manual saat tersedia.
- Version control: Git; repository tetap privat selama pengembangan.

Jangan menambah service layer, package, framework frontend, atau abstraksi hanya karena terlihat lebih modern. Gunakan struktur Laravel yang ada dan tempatkan logika uang, status, idempotency, dan otorisasi di bagian server yang dapat diuji.

## 2. Versi environment yang tercatat

| Komponen | Kondisi terbaru yang diketahui | Catatan |
|---|---|---|
| OS | Windows | Project berada di Laragon lokal. |
| Laragon | Laragon Full 6.0 | Versi yang digunakan pada pekerjaan proyek. |
| PHP | 8.3.16 | Versi CLI yang pernah diperiksa. |
| Laravel | 13.38.0 | Versi yang dilaporkan dari project; lebih baru dari rancangan awal 13.15.0. |
| MySQL | 8.0.30 | Database utama `azharilaundry`; runtime Laravel ke DB ini dikonfirmasi oleh audit read-only. |
| Composer | 2.10.1 | Versi yang tercatat pada pemeriksaan environment. |
| Node.js | 22.22.3 | Versi yang tercatat pada pemeriksaan environment. |
| npm | 10.9.8 | `npm install` dan `npm run build` pernah berhasil. |
| Vite | 8.3.8 | Build menghasilkan `public/build/manifest.json`; terdapat peringatan fontaine opsional, bukan build failure. |
| Apache | 2.4.54 lama; paket 2.4.69 VS18 pernah diunduh/diekstrak | Status integrasi Apache baru ke Laragon belum dikonfirmasi. Aplikasi pernah dijalankan melalui `php artisan serve`. |

**Batas verifikasi:** tabel di atas merangkum informasi yang dilaporkan dari mesin proyek pada percakapan. Periksa ulang `php -v`, `php artisan about`, `composer -V`, `node -v`, `npm -v`, koneksi MySQL, konfigurasi `.env`, dan server aktif sebelum mengambil keputusan environment. Jangan menyatakan Apache 2.4.69 sudah terpasang tanpa bukti.

## 3. Database dan aturan pengembangan

### 3.1 Database utama

- Database operasional yang sedang digunakan: `azharilaundry` pada MySQL 8.0.30.
- Runtime Laravel terverifikasi terhubung ke database tersebut saat audit SELECT tanggal 23 November 2026.
- Database `azharilaundry_uji` pernah terlihat di phpMyAdmin, tetapi pengguna menetapkan `azharilaundry` sebagai database yang digunakan; jangan beralih ke database lain tanpa persetujuan.
- Test otomatis menggunakan SQLite `:memory:` dan skema/data sintetis. Lulus di SQLite tidak membuktikan perilaku MySQL concurrency, locking, generated column, atau perbedaan SQL engine.
- Jangan menjalankan seeder ke database utama.
- Perubahan schema atau data pada database utama memerlukan persetujuan eksplisit pengguna. Tidak boleh menjalankan `migrate:fresh`, `db:wipe`, SQL destructive, atau migration umum tanpa instruksi yang jelas dan terbatas.

### 3.2 Temuan struktur tabel pengguna

Audit read-only terhadap tabel `pengguna` di MySQL `azharilaundry` mencatat:

| Kolom aktual | Struktur/fungsi |
|---|---|
| `nomor_pengguna` | Primary key pengguna. |
| `nama_pengguna` | `VARCHAR(80) NOT NULL`, unique index `uq_pengguna_nama_pengguna`. Dipakai sebagai username. |
| `nilai_hash_kata_sandi` | `VARCHAR(100) NOT NULL`; kompatibel dengan bcrypt yang diuji (hash `$2y$`, 60 karakter). |
| `alamat_surel` | `VARCHAR(100) NULL`, unique index; beberapa NULL diperbolehkan MySQL. Email opsional. |
| `peran_pengguna` | `VARCHAR(20) NULL`; aplikasi wajib memvalidasi hanya role sah. |
| `status_akun_aktif` | `TINYINT(1) NOT NULL DEFAULT 1`. |
| `alamat_surel_terverifikasi_pada` | Timestamp nullable; bukan prasyarat verifikasi dalam kebijakan terbaru. |

Nama kolom di source berbeda dari istilah umum `username`, `password`, `email`, dan `role`. Jangan mengarang nama field atau migration; periksa model `Pengguna`, migration, dan schema aktual.

Migration `2026_11_22_000002_add_wajib_ganti_kata_sandi_to_pengguna_table` pernah ditemukan di source tetapi belum tercatat di tabel `migrations` pada audit. Kolom `wajib_ganti_kata_sandi` tidak ada di DB aktual dan tidak diperlukan oleh kebijakan akun terbaru. Jangan menjalankan migration tersebut. Hapus/bersihkan ketergantungan kode lama setelah audit dan tanpa mengubah database.

### 3.3 Tabel domain yang teridentifikasi

Audit dan source code yang pernah diperiksa menggunakan nama tabel domain antara lain:
- `pengguna`
- `layanan`
- `transaksi`
- `rincian_transaksi`
- `pembayaran`
- `riwayat_perubahan_status_laundry`
- `riwayat_penugasan_transaksi`

Jangan menganggap semua kolom/foreign key tabel lain lengkap hanya dari daftar ini. Periksa schema aktual dan migration terkait sebelum mengubah query atau model.

## 4. Struktur aplikasi dan tanggung jawab komponen

Pertahankan struktur Laravel yang benar-benar ada. Kelompok komponen yang relevan:

```text
app/
  Http/Controllers/       # menerima request, otorisasi alur, koordinasi proses
  Http/Requests/          # validasi request jika digunakan
  Http/Middleware/        # autentikasi dan pembatasan role
  Models/                 # model domain/pengguna
  Policies/               # object-level authorization bila digunakan
  Services/ atau Actions/ # hanya jika sudah ada/terbukti menyederhanakan logika
routes/
  web.php                 # deklarasi URL, middleware, nama route
resources/views/
  layouts/                # layout aplikasi
  ...                     # Blade per fitur
resources/css/
resources/js/
database/migrations/
tests/Feature/
tests/Unit/
tests/JavaScript/
docs/
```

Daftar ini adalah peta konseptual, bukan perintah membuat semua folder. Jangan membuat struktur duplikat hanya agar sama dengan contoh.

### 4.1 Alur request umum

`Browser → routes/web.php → middleware auth/role → controller → validasi/authorization → model/query/service → MySQL → response/Blade`

Pada setiap perubahan, telusuri alur aktual dan sebutkan file/method yang benar-benar terlibat. Jangan hanya menjelaskan pola Laravel secara umum.

## 5. Modul domain

### 5.1 Authentication dan account

- Model pengguna: `Pengguna`.
- Role aplikasi: Kasir/Karyawan, Admin, Owner.
- Username unik dan wajib; email opsional dan unik bila diisi.
- Password dari formulir Admin untuk akun Kasir; minimum 12 karakter dan di-hash menggunakan Laravel.
- Kasir dapat mengganti password sendiri; tidak ada kewajiban mengganti saat login pertama.
- Email verification tidak diwajibkan.
- Reset password mandiri melalui email tidak tersedia. Username dan email tersimpan tetap dapat dipakai untuk login.
- Pemulihan Kasir menggunakan kode satu kali yang di-hash, berlaku 15 menit untuk akun aktif, dibatasi lima percobaan salah, dan dicatat dengan aktor/target/waktu/alasan tanpa menyimpan secret. Admin menerbitkan melalui pengelolaan akun; Owner hanya melalui halaman pemulihan khusus dan tidak mendapat CRUD akun.
- Pemulihan Admin/Owner dilakukan melalui command `azharilaundry:reset-kata-sandi` pada terminal interaktif server; password tersembunyi, dikonfirmasi, minimal 12 karakter/maksimal 72 byte bcrypt, dan hanya hash yang diperbarui.
- Password Broker dan route/view reset email tidak digunakan pada `main`. File dan catatan migration historis tetap dipertahankan; allowlist tidak lagi menjalankan migration pembuat tabel, dan forward migration resmi menghapus tabel legacy.
- Kolom legacy `nomor_pengguna_admin_penerbit` pada tabel bantuan menyimpan ID penerbit (Admin atau Owner) dan tetap mengacu ke `pengguna`; rename/schema change tidak termasuk lingkup ini.
- Form manajemen Kasir tidak boleh mengubah Owner.
- Password lama/bentuk plaintext tidak boleh dapat dibaca dari database/log.

### 5.2 Customer

Pelanggan tidak memiliki login. Data pelanggan ditautkan ke transaksi. Nomor telepon dapat sama pada beberapa profil dengan peringatan/alasan sesuai kebijakan; sistem tidak boleh otomatis menggabungkan transaksi.

### 5.3 Service Catalog

Enam layanan dan tarif awal ditetapkan dalam PRD. `layanan` menyimpan master layanan; `rincian_transaksi` menyimpan snapshot nama, satuan, tarif, durasi, jumlah, dan subtotal pada saat transaksi. Admin mengelola master layanan/harga; Kasir dan Owner tidak.

### 5.4 Transaction

- Satu record `transaksi` dapat mempunyai beberapa record `rincian_transaksi`.
- Nomor transaksi dihasilkan server dan harus unik.
- Satuan dan harga diambil dari master dan disimpan sebagai snapshot.
- Kuantitas integer positif.
- Total final server-side adalah agregasi subtotal semua detail.
- Pengiriman berulang harus aman/idempotent.

### 5.5 Cash Payment

- MVP cash-only, full payment.
- `pembayaran` mencatat tagihan yang dibayar, uang tunai diterima, kembalian, penerima/pencatat, waktu, status record, dan kunci idempotency sesuai schema aktual.
- Hanya payment record sah/efektif dihitung sebagai pembayaran.
- Transaksi dan status `lunas` dikunci/disimpan atomik sesuai strategi engine MySQL.

### 5.6 Status dan history

- Status laundry: `diproses`, `siap_diambil`, `sudah_diambil`.
- Status pembayaran: `belum_dibayar`, `lunas`.
- `riwayat_perubahan_status_laundry` digunakan untuk merekam perubahan, aktor, dan `waktu_perubahan`.
- `riwayat_penugasan_transaksi` digunakan untuk cakupan tanggung jawab Kasir; bedakan penugasan aktif dari riwayat penugasan terdahulu.
- Pembatalan tidak dijadikan status laundry baru dan tidak hard-delete transaksi.

### 5.7 Receipt

Struk dirender melalui browser/Blade dengan CSS print. Status lunas wajib diverifikasi server-side. Cetak ulang harus diberi tanda `SALINAN`. Ukuran printer aktual belum diverifikasi fisik.

### 5.8 Dashboard dan reporting

- Kasir: daftar pekerjaan aktif, ringkasan pribadi, riwayat selesai.
- Admin/Owner: ringkasan global dan laporan global. Owner read-only.
- Laporan menggunakan query transaksi dan pembayaran terpisah agar join ke beberapa detail tidak menggandakan agregasi.
- Jumlah transaksi dihitung per transaksi unik; subtotal filter layanan dibedakan dari total tagihan transaksi.
- CSV yang sudah diuji memiliki BOM dan perlindungan formula injection; jangan menghapus sanitasi atau memasukkan nomor telepon pelanggan dalam export bila tidak diizinkan.

## 6. UI/UX dan frontend

- Identitas visual putih-biru, navy/blue, latar abu terang, permukaan putih, kontras dan spacing konsisten. Prototipe `Azharilaundry_Prototipe_UIUX.html` adalah rujukan visual, bukan sumber logika aplikasi; jangan menyalin data/demo/fake-login JavaScript ke Laravel.
- Form transaksi harus mendukung multi-rincian. Nama layanan, satuan, harga, subtotal harus memiliki selector/elemen yang terpisah secara eksplisit; metadata `<option>` tidak boleh tertukar dengan elemen tampilan.
- Confirmation Dialog sebelum penyimpanan transaksi harus jelas, keyboard accessible, dan mencegah submit ganda.
- Dashboard Kasir memisahkan daftar aktif dan riwayat selesai.
- Success/validation/error/empty state profesional dan tanpa emoji.
- Motion singkat, bermakna, dan menghormati `prefers-reduced-motion`.
- Hindari dependency UI/motion baru tanpa kebutuhan dan persetujuan.

## 7. Keamanan, integritas, dan batas perubahan

1. Authorization selalu server-side; jangan hanya menyembunyikan tombol.
2. Jangan mempercayai harga, total, role, status final, atau kembalian dari browser.
3. Gunakan validasi, CSRF, hashing password, session management, rate limit, database constraint, transaksi database, dan idempotency sesuai risiko.
4. Jangan mencatat password, token reset, `.env`, atau data pelanggan sensitif dalam log/prompt.
5. Tidak boleh ada delete transaksi/payment/audit secara normal.
6. Jangan menjalankan migration/seeder/DDL/DML ke MySQL utama tanpa izin eksplisit.
7. Tes otomatis diarahkan ke SQLite `:memory:` dengan data sintetis; tes MySQL khusus hanya dilakukan secara terkontrol setelah persetujuan.
8. Jangan instal dependency atau mengubah `composer.json`, `package.json`, lockfile, `.env`, atau konfigurasi tanpa otorisasi yang relevan.

## 8. Testing dan validasi

### 8.1 Pengujian yang tercatat

- Tes fitur Laravel memakai SQLite `:memory:`.
- Laporan terakhir yang diberikan Codex untuk keseluruhan test: 123 lulus, 693 assertion.
- Laravel Pint pada file terkait dilaporkan PASS.
- JavaScript form test dengan DOM harness dilaporkan PASS; bukan pengganti rendering browser nyata.
- Tidak ada bukti bahwa seluruh concurrency/locking database MySQL telah diuji.
- Tidak ada bukti uji printer fisik.

### 8.2 Prioritas QC lanjutan

1. Perbaiki dan uji cakupan ringkasan dashboard Kasir: ringkasan periode dan kartu `Sudah ditangani` harus memakai cakupan pribadi keseluruhan (dibuat sendiri/pernah ditugaskan), bukan hanya cakupan kerja aktif.
2. Buat regression tests untuk transaksi selesai yang dibuat Kasir masuk ringkasan harian/bulanan, dan transaksi yang hanya milik/ditugaskan ke Kasir lain tidak ikut.
3. Verifikasi filter tanggal/waktu Asia/Jakarta terhadap kolom timestamp UTC.
4. Uji role Admin/Kasir/Owner melalui browser nyata bila tersedia.
5. Uji MySQL-specific behavior (generated columns, unique constraints, transaction/locking) pada prosedur terkontrol tanpa operasi destruktif.
6. Uji layar Confirmation Dialog dan transaksi multi-rincian pada browser nyata.

## 9. Status pekerjaan per 23 November 2026

| Milestone | Status yang dilaporkan | Catatan |
|---|---|---|
| M1 Authentication | PASS terisolasi | Kebijakan akun Kasir berubah; ketergantungan pada `wajib_ganti_kata_sandi` harus dibersihkan. |
| M2 Service catalog | PASS | Hak akses master layanan sesuai rancangan. |
| M3 Customer/transactions | PASS dengan catatan | Multi-rincian, snapshot, dan idempotency diuji pada SQLite; MySQL concurrency belum dibuktikan. |
| M4 Payments | PASS dengan catatan | Cash-only dan idempotency diuji; concurrency/ambiguous commit MySQL belum dibuktikan. |
| M5 Status/assignment | PASS dengan catatan | Transisi, assignment, reason, scope diuji pada SQLite; locking MySQL belum dibuktikan. |
| M6 Receipts | PASS dengan catatan | Tes otomatis lulus; printer/browser aktual belum diverifikasi penuh. |
| M7 Dashboard/reports | PASS otomatis dengan catatan | 123 test/693 assertion; audit kode terakhir menemukan ketidakkonsistenan cakupan dashboard Kasir yang menjadi pekerjaan QC terbuka. |
| M8 | Belum dimulai | Tidak boleh diasumsikan selesai. |

## 10. RAD dan konteks akademik

Dokumen dan implementasi harus menggambarkan aktivitas RAD yang benar-benar dilakukan:
1. **Requirement Planning:** identifikasi masalah, pengguna, scope, dan kebutuhan.
2. **User Design/Workshop Design:** model proses, desain layar, diagram, review dan revisi.
3. **Construction:** implementasi bertahap, integrasi, testing dan koreksi.
4. **Cutover:** acceptance testing, manual penggunaan, persiapan penerapan.

Jangan menuliskan suatu tahap sebagai sudah selesai bila hanya direncanakan. Ikuti format dan rubrik dosen jika diberikan.

