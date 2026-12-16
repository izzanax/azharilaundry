# Prompt Claude Keempat — Audit dan Rancang Database Final Azharilaundry

Bertindak sebagai Principal Database Architect MySQL 8.0, Senior Laravel Architect, Data Migration Engineer, dan Database QA Engineer.

Saya meminta audit independen dan rancangan database baru yang benar-benar sesuai dengan website Azharilaundry yang ada. Ini bukan proyek laundry generik. Website adalah aplikasi kasir internal satu outlet menggunakan Laravel monolith dan MySQL.

## Wajib dibaca sebelum menyimpulkan

Baca semua file di folder docs/database/handoff_claude4/ dengan urutan 00, 01, 02, 03, lalu dokumen:
- docs/project/PRD.md
- docs/project/SYSTEM_DESIGN.md
- docs/project/ARCHITECTURE.md
- docs/project/AGENT.md
- seluruh dokumen docs/database QC2 terkait.

Periksa repository langsung:
- main pada SHA yang benar-benar terbaru saat audit;
- perbaikan/db-qc-2 pada SHA yang benar-benar terbaru saat audit.

Catat SHA. Audit routes, middleware, controllers, models, migrations, schema contract, baseline, custom migration command, factory, seeder, views, query dashboard/laporan, database config dan semua test relevan. Jangan hanya membaca SQL kandidat.

## Tujuan

Rancang skema final yang kompatibel dengan source website dan requirement yang disetujui, mempertahankan semua data/riwayat, serta menjelaskan perubahan minimum Laravel yang diperlukan.

Target yang sudah disepakati pengguna adalah tepat 12 tabel fisik termasuk tabel migrations Laravel (11 domain + migrations). Namun QC2 sebelumnya menghilangkan tabel pelanggan. Kebutuhan terbaru mengharuskan pelanggan sebagai profil independen reusable dengan FK ke transaksi dan snapshot pelanggan pada setiap transaksi. Karena itu, evaluasi ulang struktur 12 tabel secara jujur.

Hipotesis 11 tabel domain yang harus dievaluasi:
1. pengguna
2. bantuan_penggantian_kata_sandi_kasir
3. layanan
4. pelanggan
5. transaksi
6. rincian_transaksi
7. penghitung_nomor_transaksi
8. pembayaran
9. penerbitan_nota
10. riwayat_transaksi
11. catatan_aktivitas_pengguna

Tabel ke-12: migrations.

Ini hipotesis, bukan perintah memaksakan penggabungan. Evaluasi penggabungan status/estimasi/assignment/catatan operasional ke riwayat_transaksi dan audit/koreksi/rekonsiliasi/cancel/refund ke catatan_aktivitas_pengguna. Semua event harus terstruktur, beraktor, berwaktu, beralasan, dapat di-query, dan menjaga FK/integritas keuangan. Jangan mengganti struktur relasional dengan JSON generik tanpa constraint. Bila 12 tabel tidak cukup, jelaskan alternatif 13+ tabel dan alasan; jangan mengorbankan integritas hanya demi angka tabel.

## Keputusan bisnis yang tidak boleh diubah diam-diam

- Tiga role: Kasir/Karyawan, Admin, Owner. Pelanggan bukan aktor dan tidak punya login.
- Username wajib dan unik. Email opsional dan unik bila diisi.
- Profil pelanggan dapat dicari, dipakai kembali, dibuat, dan diperbarui. Jangan auto-merge nama/nomor sama. Nomor telepon bukan unique. Perubahan profil tidak boleh mengubah snapshot transaksi lama.
- Satu transaksi dapat memiliki beberapa rincian layanan.
- Semua harga/total dari server dan disimpan snapshot; transaksi lama tidak berubah jika master tarif berubah.
- Nomor transaksi AZH-YYYYMMDD-0001, unik dan aman terhadap request bersamaan.
- Layanan/harga dasar: Cuci Reguler 7.000/kg, Express 12.000/kg, Setrika 5.000/kg, Dry Cleaning 25.000/kg, Sepatu 35.000/pasang, Jemur 10.000/kg. Verifikasi durasi dan data tambahan pada source.
- Kuantitas bilangan bulat positif.
- Pembayaran MVP tunai penuh, tanpa DP/transfer/QRIS/parsial. Status belum_dibayar/lunas.
- Payment tersimpan dahulu baru transaksi Lunas; idempotency harus terikat ke transaksi.
- Status laundry diproses, siap_diambil, sudah_diambil. Sudah diambil hanya setelah Lunas.
- Nota baru hanya setelah Lunas; cetak ulang dari snapshot dan beri SALINAN. Nota historis unpaid tidak dihapus/ditulis ulang.
- Pembatalan Admin dengan alasan adalah proses terpisah, bukan delete. Refund tunai hanya dicatat jika uang benar-benar dikembalikan.
- Kasir pembuat otomatis menjadi penanggung jawab awal; sumber otomatis_saat_dibuat. Reassignment Admin menyimpan actor/waktu/alasan.
- Owner read-only.
- Audit log tidak boleh memuat password/hash/token/secret.

## Evaluasi audit sebelumnya

Verifikasi ulang semua temuan di:
- 01_KONSOLIDASI_AUDIT_COPILOT_QC1_QC2_ANTIGRAVITY.md;
- docs/database/AUDIT_AZHARILAUNDRY_QC2_14_DESEMBER_2026.md;
- docs/database/qc2/LAPORAN_IMPLEMENTASI_QC2.md;
- code checkpoint Antigravity.

Khusus verifikasi:
- kontrak migrations SQL vs custom migrator;
- email opsional;
- fresh migration dan baseline adoption, termasuk legacy customer-index migration;
- idempotency payment tidak boleh lintas transaksi;
- composite integrity rekonsiliasi;
- generated columns tidak diisi Eloquent;
- rollback status dan waktu_pengambilan atomik;
- Kasir dapat membaca histori selesai sesuai kewenangan tetapi tidak mengubah transaksi selesai;
- audit CRUD akun;
- schema contract harus memeriksa tipe, nullability, default, collation, generated expression, index, FK, CHECK ENFORCED secara tepat;
- fixture SQLite vs DDL MySQL;
- migrator harus validasi source penuh serta parity per kolom.

Klasifikasikan temuan: TERBUKTI, MASIH BERLAKU, SUDAH DIPERBAIKI, BELUM DIUJI, TIDAK RELEVAN. Jangan menganggap masalah selesai hanya karena ada perubahan kode; periksa implementasi dan test.

## Snapshot data

Backup 14 Desember yang dicatat pengguna:
SHA-256 3579de18ea92655ec1680fce969ff8ed20bdd692ac8e347c5e8bb47c9eb94d02.
Telah direstore ke azharilaundry_stage_qc1. Row counts source/staging cocok pada 18/18 tabel ketika diperiksa. Ini bukan bukti parity setiap kolom. Jumlah historis yang tersedia: pengguna 4, pelanggan 20, transaksi 20, rincian_transaksi 33, layanan 8, pembayaran 17, penerbitan_nota 6, penghitung_nomor_transaksi 7, status history 14, estimasi history 4, penugasan history 0, catatan aktivitas 7, bantuan reset Kasir 8, catatan operasional 0, perubahan pelanggan 0, koreksi pembayaran 0, rekonsiliasi pembayaran 0, migrations 4. Periksa freshness jika artefak sumber benar-benar tersedia; jangan mengklaim telah mengakses MySQL lokal.

## Standar teknis

Target MySQL Community 8.0.30, InnoDB, utf8mb4, PHP 8.3.16, Laravel versi aktual hasil verifikasi (terakhir dilaporkan 13.45.0).

Evaluasi:
- PK/FK kompatibel; composite FK bila diperlukan.
- CHECK ENFORCED dan NULL-safe.
- Nominal integer, bukan FLOAT/DOUBLE; batas aman lintas MySQL/PHP/JavaScript/JSON.
- FK RESTRICT untuk data keuangan/histori; no cascading destructive delete.
- Unique nomor transaksi, username, kode pelanggan, dan idempotency sesuai scope.
- Index sesuai query dan EXPLAIN.
- Generated column hanya bila source tidak mengisi.
- UTC untuk storage/timestamp dan Asia/Jakarta untuk tanggal operasional/laporan.
- Counter concurrency.
- Laravel migration fresh bootstrap dan baseline adoption idempotent.
- Periksa SESSION_DRIVER, CACHE_STORE, QUEUE_CONNECTION serta kemungkinan tabel framework tambahan. Jangan mengklaim 12 tabel fisik bila konfigurasi masih memerlukan tabel lain yang tidak dihitung.

## Output wajib

1. FINAL_DATABASE_ARCHITECTURE.md — arsitektur dan keputusan tiap modul.
2. FINAL_DATABASE_SCHEMA.md — seluruh tabel/kolom/tipe/null/default/PK/FK/UNIQUE/CHECK/index/generated/collation.
3. FINAL_DATABASE_ERD.mmd — ERD Crow's Foot yang konsisten.
4. FINAL_DATABASE_LRS.md — LRS lengkap, setiap atribut dan relasi.
5. SOURCE_TO_TARGET_MAPPING.md — seluruh tabel/kolom/ID/riwayat, termasuk nilai kosong dan migration ledger.
6. LARAVEL_DATABASE_GAP_ANALYSIS.md — setiap file/method source yang perlu diselaraskan.
7. DATABASE_INVARIANTS.md — aturan lintas tabel dan kontrol yang tidak bisa dijaga CHECK biasa.
8. MIGRATION_STRATEGY.md — preflight, mapping, data copy, parity, restore, rollback.
9. DATABASE_TEST_PLAN.md — pengujian positif/negatif, MySQL, concurrency, Laravel, dan browser acceptance.
10. OPEN_DECISIONS.md — konflik dan keputusan yang perlu pemilik.

Buat kandidat DDL MySQL hanya setelah analisis desain konsisten. Pisahkan fakta source, fakta dump, hasil tes, asumsi, rekomendasi, dan belum diuji.

## Batas eksekusi

Pada tahap awal ini JANGAN:
- mengubah source code atau migration;
- membuat/menjalankan DDL pada database project;
- mengubah azharilaundry;
- mengubah atau menghapus azharilaundry_stage_qc1;
- melakukan migrasi data asli;
- melakukan cutover, deploy, merge ke main, atau mengubah .env.

Database utama dan staging dilindungi. Semua pengujian hanya pada database disposable baru berawalan azl_uji_ yang dibuat dan dimiliki proses uji yang sama. Jangan menggunakan migrate:fresh atau db:wipe pada database sumber.

Jangan mengklaim PASS bila tes tidak dijalankan. Gunakan PASS/FAIL/NOT TESTED/BLOCKED dengan makna yang benar.

Mulai dari audit dan desain. Prioritaskan kecocokan website dan integritas seluruh data, bukan sekadar jumlah tabel.
