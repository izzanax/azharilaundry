# Peta Migrasi Data dan Gerbang Pengujian — Azharilaundry

## 1. Snapshot sumber yang diketahui

Backup pengguna dibuat pada 14 Desember 2026:
- File lokal yang dicatat: azharilaundry_before_qc1_20261214.sql
- SHA-256: 3579de18ea92655ec1680fce969ff8ed20bdd692ac8e347c5e8bb47c9eb94d02
- Telah direstore oleh pengguna menjadi azharilaundry_stage_qc1.
- COUNT(*) sumber dan staging dilaporkan cocok pada 18/18 tabel pada saat pemeriksaan.

Jumlah baris historis yang dicatat pada backup tersebut:

| Tabel sumber | Baris |
|---|---:|
| bantuan_penggantian_kata_sandi_kasir | 8 |
| catatan_aktivitas_pengguna | 7 |
| catatan_operasional | 0 |
| catatan_rekonsiliasi_pembayaran | 0 |
| layanan | 8 |
| migrations | 4 |
| pelanggan | 20 |
| pembayaran | 17 |
| penerbitan_nota | 6 |
| pengguna | 4 |
| penghitung_nomor_transaksi | 7 |
| rincian_transaksi | 33 |
| riwayat_koreksi_pembayaran | 0 |
| riwayat_penugasan_transaksi | 0 |
| riwayat_perubahan_data_pelanggan | 0 |
| riwayat_perubahan_estimasi | 4 |
| riwayat_perubahan_status_laundry | 14 |
| transaksi | 20 |

**Batas:** angka ini hanya baseline ketika backup dibuat. Angka tersebut bukan kondisi staging saat ini dan bukan bukti kesamaan per kolom. Claude harus meminta/menunggu artefak yang benar-benar tersedia untuk tahap migrasi data; jangan membuat angka baru.

Snapshot lebih lama, 10 Desember, berbeda: 18 tabel, 168 kolom, 138 baris. Jangan campur jumlah baris dua snapshot tersebut.

## 2. Peta 18 tabel sumber ke rancangan target

Ini peta konsep awal. Claude wajib membaca dump/DDL sumber, foreign key, model, controller, dan kebutuhan sebelum menetapkan mapping kolom atau ID.

| Tabel sumber lama | Arah kandidat | Perlakuan yang wajib dibuktikan |
|---|---|---|
| pengguna | pengguna | Pertahankan semua akun, ID/mapping, role, username, email opsional, status, hash tanpa pernah menampilkan hash |
| bantuan_penggantian_kata_sandi_kasir | bantuan_penggantian_kata_sandi_kasir | Pertahankan histori/masa berlaku/status; rahasia jangan ditampilkan pada laporan |
| layanan | layanan | Pertahankan layanan aktif/nonaktif, harga, unit, deskripsi, durasi; jangan overwrite master hanya karena berbeda baseline |
| pelanggan | pelanggan | Pertahankan sebagai profil reusable terpisah. Jangan pindahkan semua atribut profil hanya ke transaksi |
| transaksi | transaksi | Mapping ID eksplisit; pertahankan nomor, customer FK, snapshot pelanggan, status, pembayaran, creator, assignee, tanggal, estimasi, total, idempotency |
| rincian_transaksi | rincian_transaksi | Pertahankan relasi dan snapshot semua detail; verifikasi subtotal/total |
| penghitung_nomor_transaksi | penghitung_nomor_transaksi | Pertahankan counter harian; verifikasi tanggal operasional dan nilai berikutnya |
| pembayaran | pembayaran | Pertahankan seluruh payment, status efektif, nominal tunai, kembalian, actor, waktu, idempotency |
| penerbitan_nota | penerbitan_nota | Pertahankan snapshot JSON, nomor urut, tipe historis, dan metadata salinan |
| riwayat_perubahan_status_laundry | riwayat_transaksi | Map tiap event sebagai status event; pertahankan actor, before/after, reason, waktu dan urutan |
| riwayat_perubahan_estimasi | riwayat_transaksi | Map sebagai estimate event; pertahankan waktu, actor, before/after dan reason |
| riwayat_penugasan_transaksi | riwayat_transaksi atau struktur terpisah | Pertahankan assignment lifecycle. Snapshot 14 Desember berisi 0 baris, tetapi struktur/fiturnya tetap harus didukung |
| catatan_operasional | riwayat_transaksi atau struktur terpisah | Snapshot 14 Desember 0 baris; jangan menyatakan fitur telah aktif hanya karena tabel ada |
| riwayat_perubahan_data_pelanggan | catatan_aktivitas_pengguna atau struktur terpisah | Snapshot 14 Desember 0 baris; perlu audit source dan rancangan perubahan profil |
| riwayat_koreksi_pembayaran | catatan_aktivitas_pengguna atau struktur terpisah | Snapshot 14 Desember 0 baris; jangan samakan koreksi dengan refund |
| catatan_rekonsiliasi_pembayaran | catatan_aktivitas_pengguna atau struktur terpisah | Snapshot 14 Desember 0 baris; pertahankan pasangan payment/transaksi dan data rekonsiliasi bila ada |
| catatan_aktivitas_pengguna | catatan_aktivitas_pengguna | Salin semua event existing, pertahankan ID/mapping, actor, target, payload, timestamp, correlation key |
| migrations | migrations | Pertahankan/rekonsiliasi empat row ledger sesuai definisi migration yang benar. Jangan mengulang legacy migration pada baseline baru |

### Larangan mapping
- Jangan menyamakan ID pelanggan dengan ID transaksi.
- Jangan menganggap ID lama dan ID baru selalu identik.
- Jangan menggabungkan profil berdasarkan nama/telepon.
- Jangan menghapus histori karena jumlah baris 0 pada snapshot.
- Jangan menyisipkan technical migration log ke audit aktivitas pengguna.
- Jangan mengubah nota lama atau payment historis untuk membuat data lama cocok dengan aturan baru.

## 3. Pemetaan ID dan verifikasi balik

Migrator final harus:
1. Membuat run ID dan manifest artefak/versi.
2. Memastikan sumber adalah staging yang dilindungi dan tujuan database baru benar-benar kosong.
3. Memvalidasi semua tabel/kolom source yang akan dibaca sebelum menulis.
4. Membuat mapping table/file ID sumber → ID target untuk setiap primary key/FK yang berubah.
5. Memindahkan data dengan daftar kolom eksplisit dan urutan FK yang benar.
6. Menjalankan copy dalam transaksi DML; kegagalan harus rollback seluruh DML.
7. Tidak memperbaiki atau menormalkan data sumber secara diam-diam. Bila ditemukan data tidak lolos pagar, hentikan dan laporkan record ID tanpa mengekspos PII.
8. Memverifikasi balik semua baris dan nilai tiap kolom secara NULL-safe; row count saja tidak cukup.
9. Memverifikasi relasi, orphan, total, snapshot, pembayaran, counter, event history, nota, audit dan migration ledger.
10. Menyimpan log teknis di luar catatan audit pengguna; jangan log password/hash/token/PII.
11. Menyediakan restore/rollback ke backup dan melakukan restore drill.
12. Menghasilkan checksum manifest dari file final (bukan menggunakan hash gabungan ambigu sebagai satu-satunya bukti parity).

DDL MySQL dapat menyebabkan implicit commit. Pisahkan pembuatan schema (DDL) dari pemindahan data (DML); jangan mengklaim seluruh operasi DDL dapat di-rollback sebagai satu transaksi.

## 4. Gerbang desain dan implementasi

| Gate | Kriteria lulus | Status yang tersedia |
|---|---|---|
| G0 — Kebutuhan | Role, alur bisnis, data, snapshot, hak akses, dan fitur terpetakan | Baseline diketahui; source dan dokumen tetap harus direview |
| G1 — Audit source | Semua route/model/controller/migration/query/test menyentuh tabel lama terinventaris | Audit sebelumnya parsial; Claude harus ulang pada HEAD |
| G2 — Desain | ERD/LRS/constraint/mapping cocok kebutuhan dan source; customer reusable terakomodasi | Belum disetujui |
| G3 — SQL | DDL tepat, MySQL 8.0.30 menerima; manifest exact seluruh objek | QC2 hanya lulus statis; runtime belum terbukti |
| G4 — Laravel | Model/controller/schema contract/migrator/migration/tests cocok skema target | QC2 checkpoint memiliki kesenjangan yang harus direview |
| G5 — Synthetic migration | Skenario valid, invalid, rollback, ID berbeda, mapping, null-safe parity lulus | Belum terbukti penuh |
| G6 — Real staging migration | Seluruh data staging dipindah dan parity tiap kolom/relasi lulus | Belum terbukti; staging harus dilindungi |
| G7 — Regression | Feature/integration tests pada MySQL 8.0.30 lulus | Belum terbukti |
| G8 — Browser acceptance | Login 3 role, transaksi, pelanggan, pembayaran, nota, status, penugasan, laporan dan akses diuji | Dokumen black-box lama hanya sebagian bukti; ulang pada build final |
| G9 — Cutover | Backup, restore drill, persetujuan, smoke test dan rollback siap | DILARANG sampai semua gate sebelumnya lulus |

## 5. Daftar test wajib

### Struktur SQL
- Tepat seluruh tabel yang disetujui; cocokkan object manifest, bukan hanya COUNT(*).
- Semua kolom: tipe, unsigned, nullability, default, extra, generated expression, charset, collation.
- Seluruh PK/FK/unique/index/CHECK; CHECK harus ENFORCED.
- Uji constraint valid diterima dan mutasi invalid ditolak oleh constraint yang diharapkan.
- Uji semua FK dengan fixture parent valid; lakukan negatif untuk nilai yang tidak ada.
- Periksa SQL_MODE, timezone, engine, collation, dan migration table.

### Domain
- Customer search, reuse, create, update, duplicate phone warning/override, tidak auto-merge.
- Customer FK dan snapshot transaksi tidak berubah setelah update profil.
- Multi-service transaction, snapshot tarif/satuan/durasi, total sama dengan jumlah detail.
- Nomor transaksi counter harian, batas sequence, konkurensi dua request, idempotency.
- Pembayaran cash full, uang kurang, uang pas/lebih, generated change, status lunas atomic, duplicate clicks dan cross-transaction idempotency.
- Rekonsiliasi: penerima harus Kasir aktif, actor/verifier sah, payment/transaksi berpasangan.
- Koreksi: before/after, reason, actor, histori append-only.
- Status: transisi sah, penyerahan hanya Lunas, rollback timestamp atomik.
- Estimasi: perhitungan layanan terlama, perubahan dan histori.
- Penugasan: auto assignment, reassignment admin, revoke, satu current assignee, historical visibility.
- Nota: unpaid issue ditolak; lunas issue, snapshot object, sequence dan reprint SALINAN.
- Pembatalan dan refund dipisah; no hard-delete; refund hanya pada uang benar-benar dikembalikan.
- Audit log: aktor/target/waktu/reason/before-after; secret tidak tertulis; Admin/Owner read-only sesuai kebijakan.
- Dashboard/laporan: timezone Asia/Jakarta, agregasi benar per transaksi, filter, CSV safety dan role.
- Migration: fresh bootstrap, adoption baseline idempotent, migrasi versi berikutnya, tidak mengulang migration legacy.

### Pengujian lingkungan
- Target MySQL 8.0.30.
- PHP CLI 8.3.16 dipilih eksplisit; jangan percaya PATH bila memilih PHP 8.1.10.
- Periksa pdo_mysql. Jika proses anak dibutuhkan, periksa proc_open sebelum menjalankan suite.
- Jangan mewajibkan shell_exec bila dapat dihindari.
- SQLite hanya tes tambahan; bukan bukti final untuk CHECK, collation, generated column, functional index, dan concurrency.
- Setiap tes diberi PASS / FAIL / NOT TESTED / BLOCKED. Tidak boleh mengubah NOT TESTED menjadi PASS.

## 6. Perlindungan database

Database yang dilindungi:
- azharilaundry — database utama; dilarang DDL/DML/test.
- azharilaundry_stage_qc1 — staging sumber; read-only; dilarang DROP/TRUNCATE/UPDATE/DELETE/test destruktif.

Database test:
- Hanya schema disposable yang dibuat oleh run saat ini dengan prefix azl_uji_.
- Jangan menghapus schema test yang tidak terbukti dibuat oleh run yang sama.
- Migrasi data sumber, bila kelak disetujui, hanya staging read-only → database tujuan baru kosong bernama unik.
- Tidak ada cutover, deployment, merge ke main, atau pengubahan .env dalam tahap desain.
