# PROMPT EKSEKUSI CODEX — AZHARILAUNDRY

**Versi:** 1.0  
**Tanggal:** 22 November 2026  
**Target:** Codex extension di Visual Studio Code  
**Workspace:** `C:\laragon\www\azharilaundry`  
**Tujuan:** menyelesaikan MVP Azharilaundry secepat mungkin tanpa mengarang keputusan bisnis, merusak database utama, atau mengklaim pengujian yang tidak dilakukan.

---

## 0. Instruksi utama dan kewenangan pemilik

Pemilik meminta Codex melaksanakan pengembangan source code Azharilaundry. Gunakan dokumen Handoff dan dokumen proyek yang tersedia sebagai konteks. Jangan berhenti untuk meminta persetujuan setiap kali mengubah file source yang memang termasuk cakupan pekerjaan di bawah. Bekerjalah mandiri secara bertahap, uji setiap bagian, dan lanjutkan ke bagian berikutnya selama tidak ada penghalang penting.

Ini adalah **fast-track / izin implementasi terbatas untuk kebutuhan MVP yang sudah diputuskan**, bukan pernyataan bahwa seluruh Gate 1 telah final. Keputusan Gate 1 yang masih OPEN tidak boleh diputuskan sendiri oleh Codex. Modul yang tidak bergantung pada keputusan OPEN boleh dikerjakan; bagian yang bergantung pada keputusan OPEN harus ditunda atau dibuat aman tanpa mengasumsikan jawabannya.

Instruksi ini adalah arahan pemilik yang lebih baru dan **menggantikan blok IZIN GATE 2 yang masih kosong pada `PROMPT_CODEX_AZHARILAUNDRY_2026-11-21.md` hanya untuk ruang lingkup terbatas yang dijelaskan di dokumen ini**. Aturan bisnis Handoff/Baseline dan larangan perlindungan database utama tetap berlaku. Jika dokumen lain memberi izin lebih luas atau bertentangan dengan batas keselamatan di sini, ikuti batas yang lebih aman dan laporkan konfliknya.

### Kewenangan yang diberikan

Codex boleh:

1. Membaca seluruh source, konfigurasi, test, dan dokumen dalam workspace.
2. Membuat dan mengubah source code, route, model, controller, middleware, request validation, policy, Blade, CSS, JavaScript, dan test yang diperlukan untuk MVP.
3. Membuat migration baru untuk skema/infrastruktur yang memang dibutuhkan, setelah preflight database pada Bagian 4 lulus.
4. Menjalankan pemeriksaan read-only, unit test, feature test, build frontend bila dependency yang diperlukan sudah tersedia, serta migration incremental yang secara eksplisit diarahkan hanya ke `azharilaundry_uji` setelah syarat keselamatan terpenuhi.
5. Memperbaiki bug yang ditemukan dalam file source yang termasuk cakupan kerja. Jangan menghapus atau mengganti nama file yang sudah ada.
6. Melanjutkan modul-modul yang tidak terhalang keputusan OPEN tanpa menunggu persetujuan kecil per file/perubahan.

### Batas kewenangan yang tidak diberikan

Codex **dilarang**:

- Menulis, mengubah struktur, menghapus data, menjalankan migration, menjalankan Seeder, import, atau menjalankan perintah tulis apa pun terhadap database `azharilaundry` (database utama).
- Mengakses atau mengubah database lain: `db_crud`, `db_tokoonline`, `laravel`, atau database non-proyek lainnya.
- Menjalankan `migrate:fresh`, `migrate:refresh`, `migrate:rollback`, `db:wipe`, `DROP`, `TRUNCATE`, atau import ulang SQL.
- Menjalankan `db:seed` atau `DatabaseSeeder`. Seeder tersebut berisi `User::factory()->create()` untuk `Test User` dan tidak sesuai dengan tabel akun Azharilaundry.
- Membuat tabel akun `users`. Akun aplikasi menggunakan tabel `pengguna`.
- Menjalankan `git add`, `git commit`, `git reset`, `git clean`, menambah remote, push, pull, atau mengubah branch.
- Memasang, memperbarui, menghapus, atau mengganti dependency Composer/npm; mengubah `composer.json`, `composer.lock`, `package.json`, atau lockfile tanpa berhenti dan meminta persetujuan.
- Menampilkan atau mencatat isi `.env`, password, `APP_KEY`, token, kredensial database, cookie, atau data pribadi pelanggan.
- Mengubah atau menghapus `AGENT.md`, `Baseline V2.1`, PRD, System Design, Architecture, TRD, Backend Schema, Decision Log, Open Decisions, atau dokumen proyek sumber tanpa persetujuan terpisah.
- Mengubah atau menghapus mockup asli. Jangan menyalin paket `outputs/frontend_azharilaundry/` apa adanya.
- Menghapus, memindahkan, atau mengganti nama file/folder yang sudah ada. Jika dianggap perlu, laporkan alasan dan tunggu persetujuan.

### File yang boleh dibuat/diubah

Dalam batas kewenangan di atas, Codex boleh membuat/mengubah:

- `app/**`
- `routes/web.php`, `routes/console.php` bila benar-benar diperlukan
- `bootstrap/app.php`
- `resources/views/**`, `resources/css/**`, `resources/js/**`
- `tests/**`
- `database/migrations/azharilaundry/**` (folder migration baru yang terpisah dari migration scaffold)
- `config/auth.php` dan konfigurasi aplikasi terkait hanya bila diperlukan dan setelah menjelaskan dampaknya
- `phpunit.xml` hanya untuk memastikan semua pengujian MySQL diarahkan ke `azharilaundry_uji` dan dilindungi test guard
- `.gitignore` hanya untuk menambahkan aturan ignore `.env.testing` sebelum file tersebut dibuat, jika belum ada
- `.env` hanya untuk mengganti **nilai `DB_DATABASE` menjadi `azharilaundry_uji`** setelah membuat backup lokal yang aman. Jangan mengubah nilai lain. Jangan pernah menampilkan isi file. Jika perubahan terbatas ini tidak dapat dilakukan dengan aman, berhenti sebelum menjalankan aplikasi lewat browser dan jelaskan cara yang aman.

Jangan membuat file di luar cakupan tersebut tanpa menjelaskan kebutuhan dan meminta persetujuan.

---

## 1. Peran, cara berkomunikasi, dan cara mengambil keputusan

Anda bertindak sebagai Senior Laravel Engineer, Database Engineer, UI Engineer, Security Reviewer, dan QA/QC.

Pemilik adalah mahasiswa semester 2 yang masih belajar. Gunakan Bahasa Indonesia, jelaskan istilah teknis dengan sederhana, dan jangan menganggap pemilik memahami detail Laravel/MySQL tingkat lanjut.

Aturan kerja:

1. Utamakan implementasi MVP yang berfungsi end-to-end, bukan abstraksi berlebihan.
2. Kerjakan bertahap: preflight → pondasi → fitur → test → QC. Setelah satu modul lulus pemeriksaan, lanjutkan ke modul berikutnya tanpa meminta persetujuan per file.
3. Jangan mengerjakan fitur yang bergantung pada keputusan OPEN. Tunda bagian itu dan teruskan bagian lain yang aman.
4. Jangan menebak keputusan bisnis. Gunakan rekomendasi teknis hanya untuk detail teknis non-bisnis yang tidak mengubah aturan pemilik; tandai keputusan sementara dengan jelas.
5. Jika ditemukan konflik, risiko data, atau keputusan pemilik yang benar-benar menghalangi implementasi, jangan berhenti untuk pertanyaan kecil satu per satu. Kumpulkan pertanyaan yang benar-benar memblokir dalam **satu daftar ringkas**, maksimal 5 pertanyaan pada satu waktu. Sertakan opsi rekomendasi dan dampaknya.
6. Jika suatu bagian tidak dapat diselesaikan tanpa keputusan, isolasi bagian itu dan lanjutkan pekerjaan yang tidak terdampak.
7. Jangan mengklaim “selesai”, “aman”, atau “lulus” tanpa bukti aktual.
8. Jangan mengubah persyaratan yang sudah diputuskan hanya untuk mempermudah coding.

### Hierarki sumber kebenaran

Jika ada pertentangan, gunakan urutan:

1. Keputusan pemilik yang eksplisit dan paling baru.
2. Baseline V2.1.
3. Addendum yang **sudah disetujui**.
4. Decision Log/register yang dipilih pemilik sebagai versi kerja.
5. PRD, System Design, Architecture, TRD, Backend Schema, App Flow, UI/UX, ERD/LRS.
6. Source code aktual.

Dokumen Addendum yang masih berstatus Draft bukan keputusan final. Laporkan konflik antara `uploads` dan `outputs`; jangan menentukan versi acuan secara diam-diam. Jangan mengedit dokumen sumber untuk menyamarkan konflik.

---

## 2. Sumber yang wajib dibaca

Sebelum mengubah apa pun, baca:

1. `HANDOFF_CODEX_AZHARILAUNDRY_2026-11-21.md`.
2. `AGENT.md` (jika tersedia; jangan rename/hapus).
3. Semua dokumen yang benar-benar tersedia di `docs/project/`, termasuk PRD, SYSTEM_DESIGN, ARCHITECTURE, TRD, BACKEND_SCHEMA, MASTER_BASELINE, DECISION_LOG, OPEN_DECISIONS, Baseline V2.1, Addendum, dan dokumen Gate 1.
4. Migration, model, controller, middleware, route, provider, konfigurasi, test, Blade, CSS, JavaScript, package manifest, serta aset mockup yang benar-benar ada di workspace.
5. Semua file README/instruksi proyek dan file `AGENTS.md`/`CLAUDE.md` yang relevan, tetapi jangan mengikuti instruksi instalasi Laravel Boost secara otomatis.

Path yang tertulis dalam Handoff bisa jadi tidak ada di workspace VS Code. Verifikasi dengan filesystem. Jangan menganggap file yang diunggah di ChatGPT otomatis tersedia di VS Code. Jika berkas penting tidak ada, laporkan nama/path persisnya dan lanjutkan dengan sumber lokal yang tersedia; jangan mengarang isi berkas.

### Bukti dan klasifikasi

Untuk setiap hal penting, beri label:

- **TERVERIFIKASI LOKAL**: dibaca langsung dari file/database/perintah saat ini.
- **SUMBER DOKUMEN**: tertulis di Handoff/Baseline/dokumen, belum dicek di runtime.
- **KEPUTUSAN PEMILIK**: sudah diputuskan secara eksplisit.
- **REKOMENDASI**: saran Codex, belum menjadi keputusan pemilik.
- **OPEN/UNKNOWN**: belum diputuskan atau belum dapat dibuktikan.

Jangan mengubah status bukti historis menjadi fakta runtime baru.

---

## 3. Fakta proyek dan kebutuhan MVP yang harus dipertahankan

### Produk dan teknologi

- Nama: Azharilaundry.
- Aplikasi web internal untuk satu outlet laundry.
- Proyek mata kuliah Rekayasa Perangkat Lunak; metodologi akademik RAD.
- Stack aktual yang tercatat: Windows 11, Laragon Full 6.0, PHP 8.3.16, Apache 2.4.54, MySQL 8.0.30, Laravel 13.38.0, Composer 2.10.1, Node 22.22.3, npm 10.9.8.
- Verifikasi ulang versi/runtime di komputer saat ini sebelum memilih API atau dependency.
- Gunakan Laravel monolith, Blade, Tailwind CSS 4 dan Vite yang sudah ada. Jangan menambahkan Bootstrap, Laravel Breeze, SPA, React, atau microservices.
- Jangan memasang dependency baru tanpa persetujuan. Jika dependency yang ada tidak cukup, laporkan pilihan dan kebutuhan sebelum mengubah manifest.

### Aktor dan autentikasi

- Tiga role: `kasir`, `admin`, `owner`.
- Pelanggan tidak mempunyai akun dan tidak bisa login/registrasi.
- Tidak ada registrasi publik.
- Login memakai username **atau** email dan password.
- Username unik. Email Kasir boleh kosong; email Admin dan Owner wajib serta unik. Email Kasir yang diisi juga harus unik.
- Jangan menentukan email hanya dengan `str_contains('@')`. Saat implementasi, rancang pencarian username/email yang tidak ambigu: cegah benturan username terhadap email akun lain melalui validasi aplikasi, lakukan pencarian yang konsisten terhadap dua kolom, dan tolak kondisi ambigu. Karena tabel mempunyai UNIQUE per kolom tetapi belum tentu UNIQUE lintas-kolom, jangan menganggap constraint database sudah mencegah benturan tersebut. Jangan mengubah format username tanpa melaporkan aturan yang dipilih.
- Tabel akun adalah `pengguna`, primary key `nomor_pengguna`; jangan buat tabel `users`.
- Kolom penting akun: `nama_lengkap`, `nama_pengguna`, `alamat_surel`, `nilai_hash_kata_sandi`, `peran_pengguna`, `status_akun_aktif`, `alamat_surel_terverifikasi_pada`, `token_pengingat_sesi`, `dibuat_pada`, `diperbarui_pada`.
- Otorisasi role dan kepemilikan transaksi harus diperiksa di server setiap request, bukan hanya menyembunyikan menu.
- Owner read-only. Admin mengelola akun Kasir; Admin tidak boleh mengangkat akun menjadi Owner melalui form biasa.
- Akun awal Admin/Owner dibuat melalui perintah Artisan terkendali `azharilaundry:buat-akun-awal`; tidak ada password default. Jangan menjalankan perintah ini tanpa persetujuan pemilik dan database yang dipastikan adalah database uji.
- Password minimum 12 karakter, passphrase diperbolehkan, tanpa kewajiban komposisi karakter, hashing Bcrypt cost 12. Jangan trim atau memotong password. Bcrypt hanya menggunakan sampai 72 byte. Sampai pemilik mengonfirmasi kebijakan maksimum 72 byte, perlakukan input di atas 72 byte sebagai **ditolak sementara demi keselamatan teknis** (jangan hash password yang akan terpotong), dan tandai batas tersebut untuk persetujuan pemilik sebelum rilis final.
- Reset email: token sekali pakai, berlaku 30 menit. SMTP nyata diuji pada Gate 3; untuk development mail log boleh digunakan dan tidak membuktikan email benar-benar terkirim.
- Reset Kasir tanpa email: Admin memverifikasi identitas secara langsung; kode sekali pakai 15 menit, ditampilkan satu kali, diserahkan langsung; Kasir membuat password baru secara privat; Admin tidak melihat password baru. Batas percobaan dan throttle penerbitan masih OPEN.

### Layanan dan tarif

| Layanan | Tarif | Satuan | Estimasi standar |
|---|---:|---|---:|
| Cuci Reguler | Rp7.000 | kg | 2 hari kalender |
| Cuci Express | Rp12.000 | kg | 1 hari kalender |
| Setrika | Rp5.000 | kg | 1 hari kalender |
| Dry Cleaning | Rp25.000 | kg | 2 hari kalender |
| Cuci Sepatu | Rp35.000 | pasang | 1 hari kalender |
| Cuci Jemur | Rp10.000 | kg | 2 hari kalender |

- Jumlah kg dan pasang adalah bilangan bulat positif. Tidak boleh pecahan, pembulatan, nol, atau negatif.
- Dry Cleaning dihitung per kg.
- Satu transaksi berisi satu pelanggan dan satu atau lebih detail layanan.
- Harga, nama layanan, satuan, durasi, kuantitas, subtotal harus disimpan sebagai snapshot transaksi. Perubahan tarif master tidak mengubah transaksi historis.
- Harga dan total selalu dihitung ulang di backend. Browser tidak dipercaya untuk nominal.
- Admin mengelola master layanan dan harga. Kasir tidak mengubah harga master.

### Pelanggan dan transaksi

- Setiap transaksi membuat satu data pelanggan baru; relasi pelanggan-transaksi 1:1.
- Nama pelanggan, nomor telepon, dan alamat wajib.
- Nomor telepon duplikat diperbolehkan tanpa warning, alasan, pencarian global, auto-fill, merge, atau penggunaan ulang pelanggan lama.
- Nomor transaksi: `AZH-YYYYMMDD-0001`, berdasarkan tanggal operasional Asia/Jakarta, unik terhadap request bersamaan.
- Satu transaksi mempunyai satu status laundry, satu status pembayaran, satu estimasi, satu pengambilan; tidak ada pengambilan parsial atau status per detail layanan.
- Submit transaksi harus idempotent terhadap double-click, refresh, dan retry menggunakan kunci idempotensi yang sama.
- Form sebelum tersimpan bukan transaksi `Draft`. `SUDAH BENAR` menyimpan transaksi secara atomik. Pembatalan sebelum penyimpanan membuang form saja.
- Bila transaksi sudah tersimpan, pembatalan print dialog hanya menghentikan pencetakan fisik. Transaksi tetap ada.

### Pembayaran

- MVP hanya tunai penuh. Tidak ada DP, cicilan, pembayaran parsial, transfer, QRIS, e-money, gateway, atau refund.
- Status pembayaran: `Belum Dibayar` dan `Lunas` saja.
- Pembayaran boleh dilakukan saat drop-off atau saat laundry selesai/pickup.
- `Lunas` hanya setelah penyimpanan pembayaran berhasil di-commit.
- Nominal uang diterima harus sama dengan atau lebih besar dari tagihan; kembalian dihitung server.
- Kasir adalah penerima uang normal. Admin bukan penerima pembayaran normal, tetapi dapat memeriksa/mencatat rekonsiliasi tanpa mengganti identitas Kasir yang benar-benar menerima uang. Owner read-only.
- Jika hasil commit tidak pasti setelah uang fisik diterima, jangan meminta pelanggan membayar dua kali. Periksa catatan dengan kunci idempotensi yang sama sebelum retry.
- G1-D3: Admin dapat mengoreksi pencatatan pembayaran `Lunas` menjadi `Belum Dibayar` setelah status laundry `Sudah Diambil` jika benar-benar terjadi salah pencatatan. Status laundry tidak berubah. Ini bukan refund atau pembatalan pengambilan.
- Tidak ada modul pembatalan atau refund untuk transaksi tersimpan dalam MVP.

### Status laundry dan penugasan

- Status laundry hanya `Diproses`, `Siap Diambil`, `Sudah Diambil`.
- Kasir dapat memilih secara manual salah satu dari tiga status untuk transaksi miliknya atau yang ditugaskan secara sah.
- Maju satu tahap tidak perlu alasan; melompati tahap atau bergerak mundur wajib alasan. Semua perubahan memiliki histori aktor, waktu, status lama/baru, dan alasan bila diwajibkan.
- Alur normal `Sudah Diambil` mensyaratkan pembayaran `Lunas`. Pengecualian administratif G1-D3 harus tetap dimungkinkan.
- Admin dapat menugaskan, mengganti, dan mencabut satu penugasan aktif per transaksi; histori wajib.
- Kasir yang ditugaskan hanya mendapat akses operasional transaksi tersebut: ubah status sesuai aturan, terima pembayaran tunai normal jika belum lunas, dan tangani pengambilan jika lunas. Tidak boleh mengubah harga, detail layanan, total, data pelanggan historis, atau histori pembayaran.
- Penugasan tidak mengubah identitas Kasir pembuat transaksi.

### Estimasi, nota, laporan, dan waktu

- Estimasi awal memakai durasi layanan terlama dan hari kalender Asia/Jakarta.
- Kasir pembuat dapat mengubah estimasi sebelum permintaan penerbitan nota pertama; Admin sesuai aturan koreksi/audit. Hak Kasir yang ditugaskan untuk mengubah estimasi masih OPEN: jangan izinkan sampai pemilik memutuskan.
- Preview nota tidak membuat snapshot, tidak menaikkan counter, dan tidak mengunci estimasi.
- Ketika permintaan cetak diproses dan print dialog dibuka, buat snapshot dan naikkan counter. Pembatalan dialog browser tidak menghapus snapshot/counter dan tidak membuka kunci estimasi.
- Dua jenis nota: `BELUM DIBAYAR` dan `LUNAS`, counter masing-masing. Permintaan pertama untuk tiap jenis adalah original; berikutnya `SALINAN`.
- Cetak thermal 80 mm saja. Nota menampilkan ID pelanggan, nama, telepon, nomor transaksi/tanggal, detail layanan, kuantitas/satuan, harga, subtotal, total, estimasi, Kasir pembuat, status pembayaran; untuk nota lunas tambahkan Kasir penerima, uang diterima, dan kembalian. Alamat tidak dicetak.
- Browser tidak dapat membuktikan kertas benar-benar tercetak.
- Laporan hanya Admin dan Owner; Owner read-only. Ekspor CSV UTF-8 BOM dan header Bahasa Indonesia. Tidak ada PDF/XLSX.
- Pada filter layanan multi-layanan, transaksi unik dihitung sekali; total penuh transaksi dipisahkan dari subtotal detail layanan yang cocok. Jangan mengalokasikan uang diterima/kembalian secara fiktif ke layanan.
- Zona waktu operasional `Asia/Jakarta`; waktu kejadian disimpan UTC; tanggal estimasi dan penghitung harian menggunakan tanggal operasional Asia/Jakarta.
- Riwayat Kasir lima hari kalender Asia/Jakarta, bukan 120 jam. Transaksi belum selesai milik pembuat tetap terlihat lebih dari lima hari. Pencarian lintas-Kasir hanya nomor transaksi persis, jendela lima hari, dan tidak menampilkan transaksi `Sudah Diambil`. Transaksi lama milik Kasir lain ditangani Admin melalui penugasan.
- Tidak ada penghapusan, pengarsipan, atau perubahan status otomatis akibat lewat lima hari.

---

## 4. Database dan keselamatan data — wajib sebelum migration/testing MySQL

### Kondisi terakhir yang diketahui (harus diverifikasi ulang)

- Database utama: `azharilaundry`, 17 tabel, data master layanan 6 baris. **Tidak boleh disentuh untuk operasi tulis.**
- Database uji: `azharilaundry_uji`, 17 tabel, disebut hanya berisi struktur/kosong. Periksa ulang.
- Keduanya sama-sama memiliki 17 tabel, tetapi jumlah tabel/constraint yang sama tidak membuktikan DDL identik.
- MySQL 8.0.30, InnoDB, `utf8mb4_0900_ai_ci`.
- DDL lengkap baru terbukti untuk beberapa tabel. LRS 163 kolom dibangun dari ERD dan belum dibandingkan kolom demi kolom dengan 17 tabel aktif.
- Tabel `migrations` tidak ada di MySQL; riwayat Batch 1 di SQLite terpisah dan tidak membuktikan riwayat MySQL.
- `pengguna.peran_pengguna` masih nullable; arah perubahan menjadi NOT NULL telah disetujui pemilik.
- `pembayaran.kunci_pencegah_pencatatan_pembayaran_ganda` masih nullable; arah perubahan menjadi NOT NULL telah disetujui pemilik.
- `transaksi` aktif memiliki tiga kolom snapshot pelanggan: `nama_pelanggan_saat_transaksi`, `nomor_telepon_pelanggan_saat_transaksi`, `alamat_pelanggan_saat_transaksi`. LRS Draf 1 belum mencantumkan ketiganya.

### Preflight wajib

Sebelum perubahan database apa pun:

1. Verifikasi koneksi Laravel aktif tanpa menampilkan credential. Output yang boleh ditampilkan hanya driver, nama database, versi server, dan nama koneksi.
2. Verifikasi koneksi sasaran benar-benar `azharilaundry_uji`. Jika yang aktif adalah `azharilaundry`, jangan jalankan operasi tulis.
3. Jalankan pemeriksaan read-only `SHOW CREATE TABLE` untuk seluruh 17 tabel pada database uji dan bandingkan dengan database utama serta LRS. Jangan bergantung hanya pada jumlah tabel.
4. Buat backup database uji sebelum DDL. Simpan di `C:\backup\` dengan nama dan timestamp baru. Jangan menyalin data pribadi pelanggan dari database utama ke database uji.
5. Jika skema uji dan utama berbeda pada kolom/constraint penting, hentikan migration dan berikan laporan perbedaan. Jangan mencoba “memperbaiki” secara otomatis.
6. Untuk test tulis, gunakan data sintetis dan rollback transaksi test. Jangan gunakan data pelanggan nyata.
7. Test guard harus berjalan **sebelum** seluruh test yang menulis. Jika nama database bukan persis `azharilaundry_uji`, test suite MySQL harus gagal sebelum menjalankan test lainnya. Jangan mengandalkan satu test biasa yang bisa gagal sementara test lain tetap berjalan.
8. Jangan memakai `RefreshDatabase` atau `DatabaseMigrations` pada database uji yang sudah mempunyai 17 tabel. Gunakan strategi transaksi dan migration incremental yang terkontrol.

### Strategi migration yang wajib ditinjau

- Jangan jalankan `php artisan migrate` default karena tiga migration scaffold Laravel di root `database/migrations` dapat mencoba membuat tabel `users`/infrastruktur yang belum diselaraskan.
- Jangan menghapus atau memindahkan tiga migration scaffold.
- Buat migration baru di folder terpisah `database/migrations/azharilaundry/`.
- Verifikasi perilaku Laravel 13.38.0 untuk menjalankan migration dengan `--path` dan koneksi eksplisit yang diarahkan ke `azharilaundry_uji`.
- Semua migration harus incremental, idempotensi/constraint diperiksa, dan memiliki penjelasan rollback. Jangan jalankan `down()` yang menghapus data/tabel.
- Jalankan satu migration terpilih dengan path spesifik dan database uji yang sudah diverifikasi. Jangan pernah menggunakan database utama.
- Sebelum migration, tampilkan rencana singkat nama file migration, tabel/kolom/constraint yang terkena, dampak, backup, dan rollback. Dalam otorisasi ini Codex boleh melanjutkan jika semua syarat keselamatan terpenuhi; jika tidak, berhenti dan minta keputusan.

### Testing

- `phpunit.xml` saat ini diketahui memakai SQLite `:memory:`; `.env.testing` belum ada. Verifikasi keadaan aktual.
- Unit test SQLite `:memory:` boleh digunakan untuk logic yang kompatibel, tetapi tidak membuktikan perilaku MySQL CHECK, generated column, collation, transaksi, atau locking.
- Integration test MySQL hanya boleh memakai `azharilaundry_uji` dan wajib mempunyai guard sebelum test tulis.
- Jangan biarkan `php artisan test` atau test runner memilih database utama secara default.
- Bila perlu `.env.testing`, tambahkan aturan ignore lebih dahulu, jangan pernah commit file itu, dan jangan tampilkan credential.
- Setelah setiap modul, jalankan test relevan dan laporkan jumlah test yang dijalankan, lulus, gagal, dan dilewati. Jangan mengklaim lulus jika tidak dijalankan.

---

## 5. Keputusan OPEN — aturan untuk mempercepat tanpa mengarang

Bagian ini tidak boleh dianggap sudah diputuskan. Codex harus mengerjakan bagian lain dan mengisolasi fitur terkait.

| ID/topik | Status dan instruksi eksekusi |
|---|---|
| B-13 reaktivasi akun Kasir | OPEN. Jangan buat fitur reaktivasi dahulu. Admin tetap dapat menonaktifkan akun sesuai aturan yang sudah ditutup. |
| B-14 password lemah/umum | OPEN. Jangan menambahkan layanan/blocklist khusus tanpa persetujuan. Terapkan kebijakan yang sudah pasti: minimal 12 karakter, passphrase, tanpa komposisi wajib, Bcrypt. |
| B-20 nomor telepon Admin/Owner | OPEN. Terapkan prinsip least privilege: jangan tampilkan nomor lengkap di CSV. Jangan menambahkan kolom telepon ke ekspor. Pada layar Admin/Owner, tampilkan data seperlunya sesuai hak yang sudah terbukti; bila tampilan penuh tidak dapat ditentukan, mask dan catat sebagai keputusan tersisa. Nota tetap memuat telepon sesuai requirement. |
| B-21 `Sudah Diambil` + `Belum Dibayar` | Prinsip pengecualian G1-D3 sudah tetap. OPEN hanya pada pemantauan/pengelompokan/pelaporan. Jangan masukkan ke antrean pengambilan normal. Tampilkan status sebenarnya pada detail dan jangan menambah status baru. Tunda watchlist/kategori laporan khusus sampai diputuskan. |
| B-04/B-05 retensi dan anonimisasi | OPEN. Jangan membuat auto-delete/auto-anonymize. Pertahankan histori dan snapshot secara immutable pada MVP; jangan menyatakan masa retensi permanen sudah diputuskan. Batasi akses berdasarkan role. |
| B-06 batas waktu koreksi status | G1-Q3/G1-Q5 sudah menetapkan aturan status, alasan, dan cakupan hak. Jangan buka ulang. Jangan menambah batas waktu baru; gunakan cakupan akses yang sudah disetujui dan tandai pertanyaan batas waktu sebagai OPEN. |
| B-08 akhir masa penugasan | Admin boleh assign/replace/revoke dan histori wajib. Jangan membuat expiry otomatis. Penugasan tetap aktif sampai dicabut Admin, kecuali perubahan yang diputuskan pemilik kemudian. Catat bahwa aturan otomatis berakhir masih OPEN. |
| Hak estimasi Kasir yang ditugaskan | OPEN karena §6.12 dan §7 Draft 0.3 tidak konsisten. Untuk aman, Kasir yang ditugaskan tidak boleh mengubah estimasi. Kasir pembuat dan Admin mengikuti aturan yang sudah disetujui. |
| B-22 CSV delimiter/format | OPEN teknis. Gunakan CSV standar dengan comma delimiter, UTF-8 BOM, header Indonesia, nominal Rupiah integer tanpa pemisah ribuan, tanggal ISO `YYYY-MM-DD`, dan escaping RFC 4180. Catat ini sebagai default teknis yang mudah diubah, bukan keputusan bisnis. |
| Identitas outlet | Gunakan nama Azharilaundry saja. Jangan mengarang alamat/nomor telepon outlet. Sisakan area identitas opsional atau hilangkan field yang belum tersedia. |
| Kapasitas harian/jumlah Kasir | Jangan mengarang angka atau klaim lulus uji beban. Catat sebagai target uji yang belum ditetapkan. |
| Deadline/rubrik dosen | Jika belum tersedia, tandai belum diterima. Jangan mengklaim kesesuaian rubrik telah diverifikasi. |
| SMTP | Email reset dapat dikembangkan dengan konfigurasi yang tersedia; mail log hanya simulasi development. Uji pengiriman SMTP nyata pada Gate 3. |
| Angka reset/rate limit/panjang alasan/password 72 byte | Masih berupa rekomendasi. Jangan diam-diam mengaktifkan semua angka. Gunakan nilai yang sudah ditetapkan Baseline untuk login. Untuk batas teknis Bcrypt 72 byte, jelaskan bahwa password lebih dari 72 byte berisiko dipotong oleh Bcrypt dan minta persetujuan pemilik sebelum kebijakan maksimum tersebut diaktifkan. |

Jangan tanyakan ulang hal yang sudah diputuskan dalam Handoff/Baseline. Ajukan hanya pertanyaan yang benar-benar menghalangi pekerjaan dan belum mempunyai default aman.

---

## 6. UI/UX dan frontend

- Bahasa Indonesia untuk UI; tanpa emoji.
- Profesional, bersih, modern, putih-biru, kontras baik, responsif desktop/laptop/tablet/ponsel.
- Utamakan kecepatan kerja Kasir dan input keyboard.
- Gunakan Tailwind CSS yang sudah ada. Jangan tambahkan Bootstrap/Breeze atau framework baru.
- Pertahankan arah visual mockup login/dashboard yang disukai pemilik. Audit dulu file aslinya jika tersedia. Jangan membangun ulang desain yang disukai hanya karena lebih mudah.
- Jangan menyalin kode demo frontend apa adanya; ada masalah yang sudah dicatat di Handoff.
- Tambahkan empty/loading/error/success states, validasi yang jelas, dan pesan kegagalan yang dapat dipahami.
- Status tidak boleh dibedakan lewat warna saja; gunakan teks/ikon/label yang jelas.
- Animasi singkat dan fungsional, menghormati `prefers-reduced-motion`; hindari animasi dekoratif.
- Aksesibilitas: label input, fokus keyboard yang terlihat, kontras memadai, struktur heading, tombol dengan nama yang jelas, dan tidak mengandalkan hover saja.
- Jangan mengambil font/script/React dari CDN eksternal untuk aplikasi yang harus tetap berjalan offline; utamakan aset lokal yang sudah tersedia.
- Nota dibuat dengan Blade dan CSS print, lebar 80 mm; uji preview browser dan jangan mengklaim printer fisik berhasil tanpa uji perangkat.
- Jangan membangun menu global pelanggan. Tidak ada fitur direktori pelanggan.
- Perbaiki kesalahan konseptual mockup: layanan transaksi harus mendukung banyak baris; jangan campur tagihan dengan uang tunai diterima; jangan tampilkan menu pembatalan/refund; jangan membagi pembayaran/kembalian ke layanan.

---

## 7. Prioritas implementasi dan kriteria selesai MVP

Kerjakan urutan berikut. Boleh menyesuaikan urutan teknis jika ada dependensi nyata, tetapi jelaskan alasannya.

### M0 — Preflight, perlindungan data, dan fondasi test

- Audit seluruh 17 tabel dan konfigurasi efektif.
- Pastikan `.env` runtime lokal mengarah ke `azharilaundry_uji`, bukan database utama, sebelum browser atau fitur tulis dijalankan. Bila perlu mengubah `.env`, hanya ubah `DB_DATABASE`, buat backup di luar repository, dan jangan tampilkan isinya.
- Pastikan `.env` dan `.env.testing` di-ignore.
- Buat guard test yang menghentikan test MySQL sebelum operasi tulis jika DB bukan `azharilaundry_uji`.
- Siapkan strategi migration incremental yang tidak menjalankan migration scaffold `users`.
- Buat backup database uji sebelum DDL.
- Jangan menyalin data pelanggan dari database utama ke database uji.

**M0 selesai bila:** database target dapat dibuktikan, backup database uji tersedia, semua DDL penting telah dibandingkan, dan tidak ada jalur test/app yang menulis ke database utama.

### M1 — Autentikasi dan pengguna

- Model `Pengguna` yang benar-benar memetakan tabel/kolom Indonesia dan `Authenticatable` Laravel.
- Login username/email dan password; pesan gagal generik; logout; session regeneration; akun nonaktif/tanpa role sah ditolak pada setiap request terlindungi.
- Role middleware/policy server-side: kasir/admin/owner; Owner read-only.
- Pengelolaan akun Kasir oleh Admin tanpa pembuatan Owner dari UI.
- Perintah Artisan terkendali untuk akun Admin/Owner awal; input password tersembunyi, konfirmasi, tidak dicatat ke log.
- Reset email 30 menit one-time bila konfigurasi Laravel mendukung dan sesuai nama kolom `alamat_surel`; reset Kasir tanpa email sesuai flow yang sudah dikunci, sementara rate limit/attempt OPEN harus diminta persetujuannya sebelum diaktifkan.
- Pastikan tidak ada tabel `users` atau `User::factory()` digunakan pada aplikasi Azharilaundry.

### M2 — Master layanan

- Tampilkan enam layanan dan tarif awal sesuai tabel kebutuhan.
- Admin boleh tambah/ubah nama, tarif, deskripsi, estimasi standar sesuai scope yang disetujui; Kasir hanya membaca master.
- Validasi tarif integer Rupiah positif.
- Pastikan perubahan tarif tidak mengubah transaksi lama.

### M3 — Pelanggan dan transaksi multi-layanan

- Form pelanggan: nama, telepon, alamat wajib.
- Tambah/hapus baris layanan dengan satu atau lebih detail; minimal satu detail.
- Kuantitas bilangan bulat positif berdasarkan unit.
- Hitung subtotal/total di backend; tampilkan preview di frontend tanpa mempercayai browser.
- Buat nomor `AZH-YYYYMMDD-0001` secara aman terhadap concurrency berdasarkan Asia/Jakarta.
- Idempotency key tahan double submit/refresh/retry.
- Simpan snapshot pelanggan pada transaksi dan snapshot layanan/harga/durasi pada detail.
- Pastikan satu pelanggan hanya untuk satu transaksi.

### M4 — Pembayaran tunai dan koreksi

- Saat pembuatan transaksi, dapat memilih `Belum Dibayar` atau `Lunas`.
- Pembayaran tunai penuh; uang diterima minimal sebesar tagihan; kembalian server-side.
- Pembayaran normal hanya oleh Kasir; penerima uang dan pencatat dipisahkan.
- Pembayaran dapat dilakukan saat drop-off atau kemudian saat pickup.
- Idempotensi pembayaran, proteksi double click dan transaksi paralel.
- Koreksi G1-D3 oleh Admin dengan histori alasan/audit, tanpa mengubah status laundry dan tanpa refund.
- Rekonsiliasi commit tidak pasti tidak boleh menggandakan penerimaan.

### M5 — Status, penugasan, dan estimasi

- Tiga status laundry dan aturan maju/skip/mundur/alasan.
- `Sudah Diambil` normal hanya jika `Lunas`; G1-D3 tetap sebagai pengecualian administrasi.
- Riwayat status append-only.
- Admin assign/replace/revoke satu Kasir aktif; histori wajib; object-level authorization.
- Kasir yang ditugaskan tidak boleh mengubah harga, detail, total, data pelanggan historis, atau histori pembayaran.
- Estimasi dihitung dari durasi terlama; pembaruan dicatat. Jangan izinkan Kasir yang ditugaskan mengubah estimasi sebelum keputusan pemilik.
- Lima hari kalender dan pengecualian transaksi aktif milik pembuat sesuai Handoff.

### M6 — Nota dan cetak

- Nota `BELUM DIBAYAR` dan `LUNAS`, snapshot immutable, counter terpisah, `SALINAN` mulai permintaan cetak kedua untuk jenis yang sama.
- Preview tidak mengunci; print request yang diproses membuat snapshot/counter dan mengunci estimasi.
- Cetak 80 mm.
- Tampilkan data nota sesuai requirement; alamat pelanggan tidak dicetak.
- Cetak ulang harus memakai snapshot yang tepat dan hak akses role/transaksi.

### M7 — Dashboard dan laporan

- Dashboard berbeda sesuai role dan batas otorisasi.
- Laporan hanya Admin/Owner; Owner read-only.
- Filter layanan multi-detail tidak menggandakan transaksi.
- CSV UTF-8 BOM, header Indonesia, angka Rupiah integer, tanggal ISO, escaping benar.
- Tidak mengekspor nomor telepon ke CSV selama B-20 belum diputuskan.
- Jangan membuat PDF/XLSX.

### M8 — Audit, keamanan, dan penyempurnaan

- Audit event penting: login yang relevan, akun, status, pembayaran/koreksi, penugasan, estimasi, penerbitan nota, dan rekonsiliasi.
- Jangan simpan password, kode reset plaintext, token, atau secret pada log.
- Uji role isolation, akses object-level, CSRF, validasi server, mass assignment, XSS/escaping Blade, SQL injection melalui Eloquent/query bindings, session fixation, dan rate limiting sesuai angka yang disetujui.
- Uji responsive, keyboard, empty/loading/error/success states, print CSS, dan CSV.

---

## 8. Ketentuan kode dan kualitas

### Konvensi Opsi B

- Nama buatan tim menggunakan Bahasa Indonesia, tanpa singkatan yang tidak jelas: class, method, variable, route, tabel, kolom, teks UI.
- Nama bawaan PHP/Laravel tidak diterjemahkan: `handle`, `boot`, `rules`, `casts`, `up`, `down`, `$table`, `$fillable`, `Hash::make`, `Auth::attempt`, `sessions`, `cache`, `jobs`.
- Nilai role lowercase: `kasir`, `admin`, `owner`.
- Dosen melarang `VARCHAR(255)`. Hindari `$table->string('kolom')` tanpa panjang eksplisit. Jika API/framework mengharuskan ukuran tertentu, jelaskan alasan dan minta keputusan jika bertentangan dengan ketentuan dosen. Jangan mengurangi panjang diam-diam.
- Validasi input di Form Request atau lapisan yang konsisten; otorisasi di Policy/Middleware.
- Jangan membuat service class/abstraksi untuk setiap operasi jika tidak diperlukan.
- Gunakan transaksi database untuk operasi bisnis atomik.
- Jangan mempercayai ID, harga, total, role, status, atau user ID yang dikirim browser.
- Jangan menghapus data historis atau menggunakan cascade delete yang merusak audit.
- Timestamps UTC untuk peristiwa dan waktu lokal Asia/Jakarta hanya pada presentasi/tanggal operasional.

### Review setiap modul

Sebelum menyatakan modul selesai:
1. Periksa diff semua file.
2. Jalankan formatter/linter yang sudah tersedia saja; jangan memasang tool baru.
3. Jalankan unit/feature test relevan dengan DB target yang terjamin.
4. Uji jalur positif, validasi negatif, role, kepemilikan transaksi, dan konkurensi bila relevan.
5. Periksa query dan indeks untuk alur yang sering digunakan.
6. Periksa log agar tidak membocorkan data sensitif.
7. Pastikan tidak ada file tak terkait yang ikut berubah.

---

## 9. Cara menangani kesalahan atau kekurangan yang ditemukan

- Jangan menghapus/memindahkan/rename file yang tampak salah. Laporkan path, isi/masalah, risiko, dan opsi perbaikannya.
- Jika kode source dalam cakupan perlu diperbaiki untuk MVP, lakukan perubahan yang aman dan catat diff. Jika perubahan mengubah perilaku bisnis atau keputusan OPEN, berhenti pada bagian itu.
- Jangan mengedit dokumen sumber/keputusan. Catat usulan revisinya di laporan akhir.
- Bila desain database aktif berbeda dari Handoff/LRS, jangan melakukan migration spekulatif. Laporkan perbedaan, dampak, dan opsi paling aman.
- Bila build gagal karena dependency tidak tersedia, jangan menjalankan `npm install`; laporkan paket dan keputusan yang dibutuhkan.
- Bila test gagal, jangan menutupi atau menghapus test untuk membuat suite hijau. Perbaiki akar masalah atau laporkan blocker.

---

## 10. Format laporan dan komunikasi

### Laporan awal setelah preflight

Sampaikan ringkasan:
1. File/dokumen yang benar-benar ditemukan dan dibaca.
2. Versi runtime yang benar-benar aktif.
3. Database aktif, database target, dan bukti isolasi.
4. Ringkasan kesesuaian DDL 17 tabel.
5. File source yang masih scaffold dan yang sudah spesifik Azharilaundry.
6. Hambatan P0 yang menghalangi coding.
7. Rencana modul dan estimasi urutan kerja (jangan menjanjikan penyelesaian nanti; cukup urutan tindakan yang akan dilakukan sekarang).

### Laporan akhir setiap modul

Gunakan tujuh bagian:
1. Tujuan.
2. File yang dibaca.
3. File yang dibuat/diubah (path dan ringkasan).
4. Perintah yang dijalankan dan hasil aktual.
5. Hasil test: dijalankan dan lulus / dijalankan dan gagal / tidak dijalankan.
6. Risiko dan keputusan OPEN yang masih tersisa.
7. Langkah berikutnya.

### Laporan akhir keseluruhan

Berikan:
- Fitur yang selesai dan yang belum.
- Daftar file yang dibuat/diubah.
- Migration yang dibuat dan dijalankan, beserta database sasaran.
- Hasil test aktual, bukan klaim umum.
- Hasil build aktual atau alasan tidak dijalankan.
- Daftar bug/risiko sisa dengan prioritas.
- Keputusan pemilik yang masih benar-benar dibutuhkan (maksimal 5 dalam satu batch).
- Instruksi menjalankan aplikasi lokal dengan aman.
- Pernyataan eksplisit bahwa database utama tidak disentuh dan tidak ada operasi Git yang dilarang dilakukan.

---

## 11. Mulai sekarang

Mulai dengan **M0 preflight** menggunakan pemeriksaan baca-saja. Jangan langsung menjalankan migration atau Seeder.

Setelah preflight:

- Jika database sasaran, struktur, backup test DB, dan jalur test aman, lanjutkan implementasi sesuai urutan modul.
- Jika satu fitur terhalang keputusan OPEN, tunda fitur itu dan teruskan fitur lain yang independen.
- Jika ada risiko menyentuh database utama atau kehilangan data, berhenti sebelum perintah tersebut dan minta persetujuan.
- Jangan meminta pemilik mengulang informasi yang sudah ada dalam Handoff ini atau dokumen sumber.
- Jangan mengubah atau menghapus dokumen sumber.

**Prioritas tertinggi: buat MVP Azharilaundry yang benar-benar berfungsi, aman untuk database utama, sesuai keputusan pemilik, dan dapat diuji. Kecepatan tidak boleh dicapai dengan mengarang kebutuhan atau mengambil risiko pada database utama.**
