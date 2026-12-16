# Paket Handoff Audit Database Azharilaundry — Claude Keempat

**Tujuan:** memberi konteks audit terpadu dan keputusan proyek agar Claude keempat dapat merancang database baru yang cocok dengan website Azharilaundry, bukan merancang aplikasi laundry generik.

## Status repository saat paket ini dibuat

- Repository: izzanax/azharilaundry
- Branch tujuan: perbaikan/db-qc-2
- HEAD sebelum penambahan handoff: 2b4cf37dbdd106dfe0f5311d9a0f39bf2832e017
- Branch main yang dibandingkan: 088ef3eea0b158c499f97c8119961a7b3269d880
- Branch perbaikan/db-qc-2 sudah berada di atas main dan tidak tertinggal dari main pada saat pemeriksaan.
- Paket ini hanya menambahkan dokumentasi audit/handoff. Tidak mengubah kode aplikasi, DDL kandidat, migration, konfigurasi, atau database.

## Baca dokumen dengan urutan berikut

1. 01_KONSOLIDASI_AUDIT_COPILOT_QC1_QC2_ANTIGRAVITY.md
2. 02_KONTRAK_BISNIS_DAN_ARsitektur_TARGET.md
3. 03_PETA_MIGRASI_DAN_GERBANG_PENGUJIAN.md
4. 04_PROMPT_CLAUDE_KEEMPAT.md

Jika nama dokumen kedua tampil dengan huruf besar/kecil berbeda pada sistem, gunakan nama file yang tercantum pada daftar isi folder ini.

## Dokumen repository lain yang wajib dibaca

### Dokumen kebutuhan dan tata kelola
- docs/project/PRD.md
- docs/project/SYSTEM_DESIGN.md
- docs/project/ARCHITECTURE.md
- docs/project/AGENT.md

### Dokumen database/QC2 yang sudah ada
- docs/database/00_STATUS_DAN_KEPUTUSAN.md
- docs/database/01_schema_12_tabel.sql
- docs/database/02_PETA_MIGRASI_17_KE_11_TABEL.md
- docs/database/03_KESENJANGAN_SOURCE_LARAVEL.md
- docs/database/07_MATRIKS_UJI_RUNTIME.md
- docs/database/08_CATATAN_MIGRATION_LEDGER.md
- docs/database/AUDIT_AZHARILAUNDRY_QC2_14_DESEMBER_2026.md
- docs/database/qc2/01_schema_12_tabel_candidate.sql
- docs/database/qc2/LAPORAN_IMPLEMENTASI_QC2.md

Baca juga kode aktual di branch main dan periksa perubahan di branch perbaikan/db-qc-2. Jangan mengasumsikan laporan ini menggantikan pemeriksaan source code.

## Aturan sumber kebenaran

1. Keputusan produk terbaru yang sudah dikonfirmasi pemilik proyek mengendalikan perilaku bisnis.
2. PRD, SYSTEM_DESIGN, ARCHITECTURE, dan AGENT wajib dibaca. Bila ada konflik, tunjukkan sumber dan dampaknya; jangan memilih diam-diam.
3. Source Laravel menunjukkan perilaku yang benar-benar terimplementasi pada commit yang diperiksa, bukan otomatis requirement final.
4. SQL dump/snapshot menunjukkan struktur dan data pada tanggal export tertentu, bukan kondisi live saat ini.
5. Audit AI/Copilot/Antigravity adalah temuan untuk diverifikasi, bukan kebenaran otomatis.
6. Target 12 tabel adalah sasaran yang sudah disepakati, tetapi tidak boleh dicapai dengan mengorbankan integritas data, fitur, atau histori.
7. Profil pelanggan reusable adalah kebutuhan terbaru yang wajib masuk evaluasi desain. QC2 sebelumnya menghilangkan tabel pelanggan dan karena itu belum memenuhi kebutuhan tersebut.
8. Jangan melakukan perubahan source, migration, database, commit tambahan, atau cutover hanya karena membaca paket ini. Tugas awal Claude keempat adalah audit ulang dan desain, bukan eksekusi destruktif.

## Peringatan keselamatan dan batas bukti

- Database utama azharilaundry tidak boleh dipakai untuk pengujian atau diubah.
- azharilaundry_stage_qc1 adalah sumber staging yang dilindungi; jangan drop, truncate, update, atau menimpanya.
- Pengujian hanya pada database disposable baru yang dibuat khusus dan diberi prefix azl_uji_.
- Jangan meminta atau menampilkan .env, APP_KEY, password, token, hash password, data pribadi pelanggan, atau kredensial.
- Jangan menyatakan migrasi data backup 14 Desember telah diverifikasi per kolom. Bukti yang tersedia sebelumnya adalah kecocokan jumlah baris sumber/staging, bukan parity seluruh nilai.
- Jangan menyatakan DDL QC2 sudah lulus runtime MySQL 8.0.30. Hasil yang disebut lulus pada laporan audit QC2 adalah pemeriksaan statis.
- Bila file sumber/backup atau kemampuan menjalankan MySQL tidak tersedia, gunakan status BELUM TERSEDIA / NOT TESTED / BLOCKED.

## Hasil yang diharapkan dari Claude keempat

Kembalikan:
- hasil audit ulang source dan semua temuan terdahulu;
- rekomendasi arsitektur dan skema konseptual yang konsisten;
- evaluasi apakah target tepat 12 tabel masih aman setelah tabel pelanggan dipulihkan;
- seluruh atribut, PK/FK, indeks, unique, CHECK, default, nullability, dan generated column;
- matriks tabel/kolom sumber ke target;
- penjelasan dampak integrasi Laravel;
- daftar keputusan terbuka;
- DDL kandidat hanya setelah analisis konsistensi selesai.

Jangan mengubah kode atau database dalam tahap pertama. Jangan merge atau deploy.
