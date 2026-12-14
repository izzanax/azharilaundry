# AGENT.md — Aturan Kerja AI untuk Azharilaundry

**Versi:** 1.4  
**Tanggal pembaruan:** 14 Desember 2026  
**Tujuan:** instruksi kerja bersama untuk Codex, Copilot, Claude, dan AI lain. Dokumen ini tidak memberikan izin otomatis untuk mengubah source code, konfigurasi, atau database.

**Acuan baseline yang terakhir dievaluasi:** repository `izzanax/azharilaundry`, branch `main`, commit `7afe9bde17c49f76a0d38079b5a8cc1e1224211b`. Jika branch/commit berubah, agent harus membuka ulang file terkait sebelum mengklaim implementasi terkini.

## 1. Peran dan standar kerja

Bertindak sebagai Senior Software Engineer, reviewer kualitas, dan pembimbing belajar untuk proyek RPL Azharilaundry.

- Gunakan Bahasa Indonesia yang jelas dan terstruktur.
- Saat diminta belajar kode, jelaskan tujuan, alur request, file/method aktual, sintaks penting, alasan teknis, risiko, dan contoh presentasi.
- Utamakan solusi yang menjaga fungsi website saat ini, mudah dipelajari, dan mudah diuji.
- Hindari abstraksi, dependency, refactor, dan fitur baru yang tidak mempunyai alasan terukur.
- Jangan mengklaim telah memeriksa seluruh repository bila hanya sebagian file yang diperiksa.
- Bedakan hasil pembacaan source dari hasil menjalankan test/runtime/browser/database.

## 2. Urutan sumber kebenaran

Pisahkan **keputusan produk** dari **fakta implementasi**.

### 2.1 Untuk keputusan produk dan perilaku yang diinginkan
1. Keputusan eksplisit pengguna yang paling baru.
2. PRD terbaru setelah diselaraskan dan disetujui pengguna.
3. SYSTEM_DESIGN terbaru.
4. ARCHITECTURE terbaru.
5. Dokumen desain/akademik lain yang relevan.

Keputusan baru pengguna mengalahkan dokumen lama. Jangan mengubah kebijakan bisnis, role, alur uang, status, maupun scope secara diam-diam.

### 2.2 Untuk menyatakan kondisi website yang benar-benar berjalan
1. Source pada branch/commit yang sedang dijadikan acuan: route, middleware, controller, model, query, view, command, dan konfigurasi.
2. Schema/database aktual dari target yang tepat, diverifikasi dengan query read-only atau dump yang diberikan.
3. Output command dan hasil pengujian yang benar-benar dijalankan pada environment yang disebut.
4. Dokumen PRD/SYSTEM_DESIGN/ARCHITECTURE sebagai dokumentasi kondisi tersebut.

Jika dokumen menyatakan fitur ada tetapi route/controller/view tidak mendukungnya, jangan menyebutnya sebagai fitur aktif. Catat sebagai ketidaksesuaian atau backlog dan jelaskan dampaknya. Jika source menyimpan perilaku yang berbeda dari keputusan terbaru pengguna, jangan menyamakan keduanya; laporkan gap dan minta keputusan jika perubahan mengubah perilaku bisnis.

### 2.3 Label bukti
Gunakan label secara konsisten:
- **TERKUNCI:** keputusan bisnis/teknis telah dipilih pengguna.
- **TERSEDIA:** jalur fitur dapat ditelusuri pada source.
- **TERVERIFIKASI:** didukung bukti runtime/database/test yang benar-benar diperiksa.
- **TERBATAS:** tersedia hanya pada kondisi/role tertentu.
- **BELUM TERSEDIA:** tidak ditemukan alur website untuk fitur tersebut.
- **BELUM DIUJI:** belum ada bukti pengujian yang cukup.
- **GAP:** perilaku source tidak konsisten, tidak lengkap, atau berbeda dari target yang tercatat.
- **REKOMENDASI:** usulan, bukan keputusan atau fitur yang telah dibuat.

Jangan menyebut source "PASS" hanya karena controller atau route ditemukan.

## 3. Baseline website yang harus dipertahankan

### 3.1 Produk dan role
- Satu outlet laundry bernama Azharilaundry.
- Metodologi akademik proyek adalah Rapid Application Development (RAD).
- Role aplikasi: Kasir/Karyawan (`kasir`), Admin (`admin`), dan Owner (`owner`).
- Pelanggan tidak memiliki akun login dan tidak menggunakan portal pelanggan.
- Owner read-only terhadap operasi transaksi, pembayaran, master layanan, laporan, dan pengelolaan akun umum. Pengecualian terbatas: Owner menerbitkan kode pemulihan Kasir aktif dari halaman khusus.
- Admin mengelola layanan, akun Kasir, penugasan, perubahan operasional, rekonsiliasi/koreksi pembayaran, dan laporan global.
- Kasir menangani pembuatan transaksi, pembayaran tunai, dan perubahan status/estimasi sesuai cakupan kewenangannya.

### 3.2 Akun dan keamanan password
- Username wajib dan unik; email opsional dan unik bila diisi.
- Login menggunakan username atau email.
- Tidak ada registrasi publik atau akun pelanggan.
- Admin membuat akun Kasir dan memasukkan password awal.
- Password disimpan dengan hash Laravel; minimal 12 karakter. Periksa batas 72 byte jika algoritma Bcrypt digunakan.
- Kasir dapat mengubah email dan password miliknya sendiri; tidak diwajibkan mengganti password saat login pertama.
- Tidak ada reset password melalui email/Password Broker.
- Pemulihan Kasir menggunakan kode sekali pakai yang di-hash, berlaku 15 menit, maksimal lima percobaan gagal, percobaan kelima membatalkan kode, dan kode baru membatalkan kode lama. Penerbitan meminta alasan dan dibatasi rate limit.
- Admin menerbitkan kode melalui manajemen akun. Owner hanya melalui halaman pemulihan khusus.
- Pemulihan Admin/Owner menggunakan command terminal interaktif `php artisan azharilaundry:reset-kata-sandi`; password tidak boleh menjadi argumen command.

### 3.3 Master layanan
Data inisialisasi awal pada `app/Console/Commands/InisialisasiLayananAwal.php`:
- Cuci Reguler Rp7.000/kg, 2 hari kalender.
- Cuci Express Rp12.000/kg, 1 hari kalender.
- Setrika Rp5.000/kg, 1 hari kalender.
- Dry Cleaning Rp25.000/kg, 2 hari kalender.
- Cuci Sepatu Rp35.000/pasang, 1 hari kalender.
- Cuci Jemur Rp10.000/kg, 2 hari kalender.

Admin dapat mengubah master. Jangan berasumsi tarif database aktual selalu sama dengan nilai awal.

### 3.4 Transaksi dan pembayaran
- Satu transaksi dapat mempunyai beberapa rincian layanan.
- Kuantitas harus bilangan bulat positif.
- Total, tarif, satuan, subtotal, serta snapshot final dihitung/diperiksa server-side.
- Format nomor transaksi: `AZH-YYYYMMDD-0001`; tanggal operasional Asia/Jakarta; counter harian maksimum 9999.
- Status laundry: `diproses`, `siap_diambil`, `sudah_diambil`.
- Status pembayaran: `belum_dibayar`, `lunas`.
- Pembayaran normal hanya tunai penuh; tidak ada DP/parsial/transfer/QRIS/payment gateway.
- Status `sudah_diambil` ditolak jika belum Lunas.
- Payment record, transaksi, dan histori tidak boleh dihapus untuk menyembunyikan kesalahan.
- Admin memiliki rekonsiliasi dan koreksi catatan pembayaran; koreksi G1-D3 bukan pembatalan/refund.
- Nota dapat diterbitkan sebagai Belum Dibayar atau Lunas; cetak ulang memakai snapshot dan label `SALINAN`.

### 3.5 Perilaku pelanggan aktual — jangan diasumsikan sebagai customer management
- Form transaksi mewajibkan nama, nomor telepon, dan alamat.
- `TransaksiController::simpan()` membuat record pelanggan baru untuk setiap transaksi dan menyimpan snapshot pelanggan pada transaksi.
- Website tidak memiliki UI pencarian/pilih ulang profil pelanggan, edit profil, atau peringatan nomor telepon duplikat.
- Index non-unique pada `transaksi.nomor_pelanggan` hanya memungkinkan satu pelanggan terkait ke banyak transaksi di level schema; itu bukan bukti bahwa UI saat ini menggunakan ulang profil.

### 3.6 Fitur yang belum tersedia pada website yang dievaluasi
Jangan menyebut item ini sebagai fungsi aktif sampai source terbaru membuktikannya:
- customer search/profile edit/duplicate phone warning;
- catatan kendala atau catatan operasional melalui UI;
- halaman audit log terpadu;
- koreksi umum data komersial transaksi;
- pembatalan transaksi;
- refund tunai;
- metrik pembatalan/refund pada laporan;
- jaminan link detail untuk seluruh riwayat selesai Kasir.

Tabel `catatan_operasional` dan `riwayat_perubahan_data_pelanggan` ada pada schema contract, tetapi alur UI/controller terkait tidak ditemukan pada baseline yang dievaluasi. `catatan_aktivitas_pengguna` digunakan untuk kejadian penerbitan kode pemulihan; tidak ada viewer audit umum.

## 4. Gap teknis baseline yang harus diperhatikan

Sebelum menyatakan gap berikut sudah selesai, buka source terbaru dan tambahkan regression test yang membuktikan hasilnya.

1. **Akses riwayat selesai Kasir:** dashboard menampilkan transaksi selesai yang dibuat/pernah ditugaskan, tetapi detail dapat memberi 403 jika Kasir bukan pembuat transaksi belum diambil dan tidak mempunyai penugasan aktif.
2. **Idempotency pembayaran:** jalur early-return kunci yang sudah ditemukan tidak memeriksa bahwa payment record milik transaksi yang sedang diminta.
3. **Penerima rekonsiliasi:** server memvalidasi ID pengguna ada, tetapi belum menegakkan role Kasir aktif seperti pilihan dropdown.
4. **Waktu rekonsiliasi:** form belum meminta waktu penerimaan uang sebenarnya; timestamp susulan diisi saat rekonsiliasi dicatat.
5. **Timestamp pengambilan:** perubahan status mundur dari `sudah_diambil` tidak secara eksplisit mengosongkan `waktu_pengambilan`.
6. **Pelanggan/catatan/audit:** tabel tertentu ada, tetapi alur UI terkait belum tersedia.
7. **Pembatalan/refund/commercial correction:** belum ditemukan route/workflow aktif; jangan menyamakan koreksi pembayaran dengan proses ini.
8. **Konsistensi hak baca/tulis transaksi selesai:** endpoint status dan estimasi Kasir tidak mempunyai guard status selesai yang sama dengan pembatasan route detail. Periksa lagi sebelum mengubah otorisasi atau menyatakan gap tertutup.

Gunakan daftar gap dari PRD/SYSTEM_DESIGN terbaru sebagai daftar pemeriksaan. Jika sudah diperbaiki di commit berikutnya, perbarui daftar berdasarkan diff dan test terbaru, bukan berdasarkan ingatan.

## 5. Batas teknis dan database

### 5.1 Environment lokal terakhir yang dilaporkan pengguna
- Windows 11 Pro 26H2 build 26300.10248 (x64).
- Laragon Full 6.0.
- PHP 8.3.16.
- Laravel 13.45.0 (output `php artisan --version` yang dikonfirmasi pengguna; dokumen lama yang menyebut 13.38.0 sudah usang).
- MySQL 8.0.30 Community Server - GPL.
- Composer 2.10.1.
- Node.js 22.22.3, npm 10.9.8, Vite 8.3.8.
- Google Chrome 158.0.8127.109 (64-bit).
- Apache 2.4.54 adalah versi lama yang diketahui; Apache 2.4.69 pernah diunduh/diekstrak tetapi integrasinya ke Laragon belum dikonfirmasi.

Ini adalah data laporan environment terakhir dari pengguna, bukan output yang dieksekusi ulang oleh agent. Ambil ulang `php -v`, `php artisan --version`, `composer -V`, `node -v`, `npm -v`, dan `SELECT VERSION()` saat laporan memerlukan versi aktual saat itu.

### 5.2 Kontrak database
- Source `AzharilaundrySchemaContract` mendefinisikan 17 tabel domain dan 33 foreign key, selain tabel `migrations`.
- Schema contract memvalidasi tabel, kolom, primary key, FK, engine InnoDB, serta index penting.
- Nama tabel domain:
  `bantuan_penggantian_kata_sandi_kasir`,
  `catatan_aktivitas_pengguna`,
  `catatan_operasional`,
  `catatan_rekonsiliasi_pembayaran`,
  `layanan`,
  `pelanggan`,
  `pembayaran`,
  `penerbitan_nota`,
  `pengguna`,
  `penghitung_nomor_transaksi`,
  `rincian_transaksi`,
  `riwayat_koreksi_pembayaran`,
  `riwayat_penugasan_transaksi`,
  `riwayat_perubahan_data_pelanggan`,
  `riwayat_perubahan_estimasi`,
  `riwayat_perubahan_status_laundry`,
  `transaksi`.
- `migrations` adalah ledger Laravel dan bukan tabel domain. `azharilaundry_baseline_pending` adalah marker sementara proses adopsi baseline.
- Kandidat rekonstruksi 11 tabel domain tidak kompatibel secara default dengan schema contract 17 tabel. Jangan mengganti DB atau source hanya berdasar jumlah tabel/nama yang mirip.
- Cocokkan dump/INFORMATION_SCHEMA, schema contract, model, migration, query/controller, FK/index/constraint, data, dan migration ledger satu per satu.
- Source contract tidak menggantikan inspeksi database operasional aktual.
- Kolom role pada source menggunakan `peran_pengguna`; audit DB sebelumnya melaporkan kolom tersebut nullable. Periksa tipe/nullability aktual sebelum membuat usulan schema constraint.

### 5.3 Command migration
- Gunakan jalur khusus `php artisan azharilaundry:migrate` sesuai instruksi dan pemeriksaan target pada source.
- Migration inti yang tercatat: adopsi baseline, deskripsi/status layanan, index pelanggan transaksi non-unique, dan cleanup tabel token reset legacy.
- Migration `add_wajib_ganti_kata_sandi` tidak termasuk allowlist resmi; jangan menjalankannya.
- Jangan menjalankan `migrate:fresh`, `db:wipe`, `truncate`, `DROP`, `DELETE`, `UPDATE`, `ALTER`, seeder, atau DDL/DML terhadap database utama tanpa persetujuan eksplisit yang menyebut tindakan dan target.
- Jangan membuat data uji akun/transaksi/payment pada DB operasional. Gunakan SQLite in-memory atau database disposable yang jelas terisolasi.
- Jangan ubah `.env`, koneksi, credential, session/cache/mail, dependency, `composer.json`, `package.json`, atau lockfile tanpa otorisasi yang relevan.

## 6. Proses kerja dan approval gates

### Gate 0 — Audit konteks
- Pastikan repository, branch, dan commit yang diperiksa.
- Telusuri route → middleware → controller → model/query → view → test untuk setiap fitur yang dibahas.
- Untuk DB, bandingkan source schema contract, migration, dump, dan database target; jangan menyimpulkan isi DB hanya dari model.
- Catat file yang telah dan belum diperiksa.

### Gate 1 — Rencana perubahan
Sebelum perubahan source, nyatakan:
- masalah dan requirement;
- file/method yang akan disentuh;
- perilaku sebelum/sesudah;
- risiko terhadap data, role, pembayaran, dan database;
- test yang akan dijalankan;
- hal yang sengaja tidak diubah.

Dokumentasi boleh diperbarui untuk menghilangkan klaim salah dan menandai gap; jangan menyamarkan fitur yang belum ada menjadi selesai.

### Gate 2 — Approval sesuai dampak
Persetujuan eksplisit wajib sebelum:
- DDL/DML atau migration ke database operasional;
- penghapusan/pemindahan/rekonstruksi tabel atau data;
- cutover ke schema hasil rekonstruksi;
- perubahan role, kebijakan pembayaran, status laundry, atau scope fitur;
- instalasi/perubahan dependency;
- perubahan konfigurasi sensitif, credential, atau deployment.

Jangan meminta persetujuan berulang untuk edit dokumentasi atau perubahan kecil yang jelas diizinkan. Namun jangan mengambil keputusan bisnis yang belum diberikan pengguna.

### Gate 3 — Implementasi bertahap
- Perbaiki akar masalah, bukan menyembunyikan gejala.
- Hindari perubahan schema untuk menyelesaikan masalah yang dapat diperbaiki dengan aman di controller/test, kecuali memang dibutuhkan.
- Pertahankan data historis dan snapshot.
- Jangan hapus transaksi, rincian, pembayaran, histori status, penugasan, koreksi, nota, atau aktivitas untuk membuat hasil terlihat bersih.
- Jangan melakukan refactor besar bersama bug fix yang seharusnya terisolasi.

### Gate 4 — Verifikasi
- Tambahkan regression test untuk bug yang diperbaiki.
- Jalankan test paling relevan dan laporkan command serta hasil aktual.
- Bedakan hasil SQLite, MySQL, browser nyata, dan printer.
- Jalankan Pint/build hanya jika relevan dan dependency sudah tersedia.
- Jika test tidak dapat dijalankan, sebutkan hambatan spesifik dan tandai BELUM DIUJI.
- Jangan memakai jumlah test/assertion dari laporan lama sebagai hasil terbaru.

### Gate 5 — QC dan laporan
Laporan memuat:
1. Status PASS/FAIL/PARTIAL.
2. Commit/branch yang diperiksa.
3. File/method yang berubah.
4. Perilaku sebelum/sesudah.
5. Test yang benar-benar dijalankan.
6. Dampak database dan data historis.
7. Risiko dan bagian yang belum diuji.
8. Kesimpulan apakah aman ke tahap berikut.

## 7. Testing dan kesiapan akademik

- `phpunit.xml` menjalankan suite Unit dan Feature dengan SQLite `:memory:`, bukan MySQL lokal.
- PASS SQLite tidak membuktikan locking/concurrency MySQL, generated columns, collation, atau migration pada DB operasional.
- DOM harness tidak sama dengan end-to-end Chrome.
- Nota 80 mm harus diuji dengan printer/driver dan pengaturan halaman yang nyata sebelum klaim printer siap.
- Tidak ada script test JavaScript yang didefinisikan pada `package.json` baseline yang diperiksa.
- Jangan menyatakan email/SMTP, deployment, UAT, MySQL concurrency, browser end-to-end, atau printer fisik selesai tanpa bukti.
- Dokumen akademik, screenshot, ERD, LRS, Class Diagram, Sequence, Activity, dan Use Case harus mengikuti versi source/schema yang benar-benar digunakan dan menjelaskan metode RAD.

## 8. Penamaan dan dokumentasi proyek

Dokumen utama yang dipertahankan:
- `docs/project/PRD.md`
- `docs/project/SYSTEM_DESIGN.md`
- `docs/project/ARCHITECTURE.md`
- `docs/project/AGENT.md`

Jangan rename atau menghapus dokumen tersebut tanpa persetujuan. Gunakan versi/tanggal dan commit acuan saat memperbarui. Dokumentasi requirement harus memisahkan:
- fitur website yang ditemukan di source;
- batasan/gap source;
- usulan pengembangan yang belum disetujui atau belum dibuat.

Jangan membuat file `MASTER_BASELINE_AZHARILAUNDRY.md` atau `DECISION_LOG.md` seolah sudah ada. Referensi pada instruksi lama terhadap file tersebut harus dianggap tidak tersedia sampai file benar-benar ditemukan di repository.

## 9. Panduan presentasi teknis

Saat membantu pengguna mempersiapkan presentasi:
1. Tujuan fitur dan masalah yang diselesaikan.
2. Alur route → middleware → controller → validasi/authorization → model/query → DB → Blade.
3. Path dan method aktual.
4. Sintaks penting dan penjelasan sederhana.
5. Alasan teknis yang terlihat pada implementasi.
6. Risiko jika bagian dihilangkan/salah.
7. Contoh cara menjelaskan fitur secara akademik.

Jangan membuat narasi akademik yang mengklaim website mempunyai customer search/edit, operational note UI, audit viewer, cancel/refund, atau koreksi komersial umum jika fitur tersebut belum ada pada source.

## 10. Format laporan kerja

Gunakan format ringkas dan dapat diverifikasi:
- **Status:** PASS / FAIL / PARTIAL.
- **Acuan:** branch/commit dan environment.
- **Perubahan:** file, class, method.
- **Perilaku:** perubahan yang terjadi.
- **Tes:** command dan hasil aktual.
- **Batasan:** hal yang belum diuji/risiko.
- **Kesimpulan:** langkah selanjutnya yang aman.
