# Konsolidasi Audit Database Azharilaundry
## Copilot/AI Audit, QC1, QC2, dan checkpoint Antigravity

**Dokumen ini adalah sintesis temuan audit yang pernah tersedia dalam percakapan dan Library.** Ini bukan audit koneksi live pada 16 Desember 2026. Setiap angka memiliki tanggal/snapshot dan tingkat bukti tersendiri.

## 1. Referensi pemeriksaan

| Sumber | Referensi | Batas bukti |
|---|---|---|
| Source website pada main | 7afe9bde17c49f76a0d38079b5a8cc1e1224211b | Baseline kode yang dipakai audit terdahulu |
| Pembaruan dokumentasi main | 088ef3eea0b158c499f97c8119961a7b3269d880 | Main yang diverifikasi pada 16 Desember 2026 |
| Branch QC2 Antigravity | 2b4cf37dbdd106dfe0f5311d9a0f39bf2832e017 | Checkpoint Step 2, 15 Desember 2026 |
| Audit SQL dan Laravel mendalam | snapshot SQL 10 Desember 2026 | Audit artefak statis; bukan live database |
| Audit principal 16 poin | dump azharilaundry_lengkap.sql, 10 Desember 2026 | Audit statis struktur/data dan source pada commit baseline |
| QC2 audit mandiri | 14 Desember 2026 | Memeriksa candidate DDL, code paths, dan artefak yang tersedia |
| Backup pengguna | 14 Desember 2026 | SHA-256 dicatat di dokumen status QC2; staging row-count match 18/18 ketika diperiksa oleh pengguna |
| Checkpoint Antigravity | 15 Desember 2026 | Code review terhadap perubahan pada branch QC2; bukan bukti semua tes runtime lulus |

## 2. Temuan awal database lama — snapshot 10 Desember

Dump lama yang diaudit menunjukkan:

| Objek | Jumlah |
|---|---:|
| Tabel fisik | 18 (17 domain + migrations) |
| Kolom | 168 |
| Primary key | 18 |
| Foreign key | 33 |
| CHECK | 27 |
| Secondary index | 45 (10 unique, 35 non-unique) |
| Generated column STORED | 2 |
| Baris data | 138, tersebar pada 13 tabel; 5 tabel kosong |

Hasil audit pada snapshot itu:
- 33 foreign key tidak menunjukkan orphan.
- Semua pasangan tipe kolom FK cocok.
- 18 dari 18 total transaksi sama dengan agregasi subtotal 29 rincian.
- Aritmetika 15 pembayaran sah konsisten.
- Tidak ditemukan trigger, view, stored procedure, function, atau event.
- Struktur dasar relasional dan nominal cukup baik, tetapi kesesuaian terhadap kebutuhan operasional belum lengkap.

**Penting:** angka ini hanya milik dump 10 Desember. Jangan mencampurnya dengan angka backup 14 Desember.

## 3. Temuan Copilot/AI audit — 16 area

Ringkasan temuan utama dari audit 16 poin:

| Area | Hasil audit | Kesimpulan desain |
|---|---|---|
| Inventaris tabel | 18 tabel; sebagian tabel kosong dan beberapa belum mempunyai alur UI/source | Jangan hapus hanya karena kosong; periksa requirement, code, dan kebutuhan historis |
| Atribut | Ada data telepon yang tidak sesuai validasi source dan beberapa deskripsi layanan kosong | Validasi data lama sebelum memperketat constraint |
| Primary key | Struktur PK konsisten pada snapshot | Pertahankan prinsip tipe PK yang seragam |
| Foreign key | 33 FK cocok; tidak ada orphan pada dump | Pertahankan integritas FK |
| CHECK | 27 CHECK, tetapi beberapa aturan terlalu longgar/tidak cocok requirement | Perbaiki role, tarif, status, dan nota; periksa ENFORCED |
| Index | 45 secondary index; belum ada bukti redundansi jelas | Evaluasi berdasarkan query nyata dan EXPLAIN |
| Generated column | Dua generated STORED berfungsi sesuai perannya | Source Eloquent tidak boleh mengirim nilai ke kolom generated |
| AUTO_INCREMENT | Nilai pada snapshot sesuai max ID + 1 | Pertahankan perilaku penomoran dan jangan mengasumsikan ID sumber sama dengan ID target |
| Migration | Catatan adoption baseline belum sinkron dengan readiness/migration command | Rancang fresh bootstrap dan baseline adoption secara terpisah |
| RBAC | Tiga role ada; sebagian aturan database terkait email bertentangan dengan requirement | Username wajib; email opsional dan unik bila diisi; role tervalidasi |
| Pelanggan | 18 profil pada snapshot; satu profil per transaksi; pencarian/reuse belum ada | Profil pelanggan reusable harus menjadi entitas terpisah; jangan auto-merge |
| Layanan | Data layanan memiliki deskripsi kosong dan tarif CHECK mengizinkan nol sementara Laravel mensyaratkan minimum Rp1 | Samakan batas DB dan validasi Laravel |
| Transaksi | Format nomor valid; counter dan total konsisten pada snapshot | Pertahankan server-side pricing, snapshot, idempotency, dan counter harian |
| Pembayaran | Aritmetika benar, tetapi penerima rekonsiliasi belum dibatasi sebagai Kasir aktif; pasangan payment/transaksi perlu integritas | Validasi role/status pada server dan composite FK bila sesuai |
| Nota | Enam nota; empat historis diterbitkan ketika belum dibayar; source/DB lama mengizinkan nota belum lunas | Kebijakan final hanya Lunas; pertahankan nota lama sebagai histori, jangan rewrite |
| Riwayat/audit | Histori status/estimasi ada; catatan kendala, audit umum, customer history belum lengkap | Desain event/actor/time/reason dan akses read-only Admin/Owner |

Catatan snapshot pelanggan: audit 10 Desember menemukan 18 profil, telepon mentah yang berbeda lebih sedikit daripada jumlah profil, dan ada kelompok nomor berulang. Ini tidak membuktikan bahwa profil-profil itu orang yang sama. Jangan merge otomatis.

## 4. Temuan audit teknis mendalam yang harus tetap diuji

### A. Transaksi dan rincian
- Pembuatan transaksi pada source yang diperiksa sudah melakukan validasi server-side, memakai harga dari master, menyimpan snapshot layanan/pelanggan, membentuk nomor transaksi harian, dan memakai transaksi database/idempotency.
- Total pada snapshot SQL sesuai dengan agregasi rincian.
- Satu transaksi harus tetap mendukung beberapa rincian layanan.
- Pembaruan master layanan tidak boleh mengubah transaksi lama.
- Nomor harus aman terhadap request bersamaan dan unique di database.

### B. Pembayaran
- MVP hanya pembayaran tunai penuh; jangan tambahkan DP, cicilan, transfer, QRIS, atau payment gateway.
- Pembayaran harus tercatat dahulu sebelum transaksi menjadi Lunas.
- Kembalian adalah hasil hitung, bukan nilai terpercaya dari browser.
- Idempotency key harus diperiksa bersama nomor transaksi. Jangan mengembalikan payment record dari transaksi yang berbeda hanya karena key cocok.
- Pembayaran efektif harus memiliki status yang jelas; rekonsiliasi dan koreksi bukan refund.
- FK komposit/constraint harus memastikan payment terkait benar-benar milik transaksi yang dicatat dalam rekonsiliasi.

### C. Rekonsiliasi
- Form dropdown Kasir aktif tidak cukup. POST harus memvalidasi role Kasir dan status aktif di server.
- Early-return ketika duplicate ditemukan harus memeriksa pasangan payment/transaksi.
- Bila event audit berelasi dengan pembayaran dan transaksi, kedua FK harus sama-sama ada atau sama-sama NULL sesuai aturan; jangan melanggar CHECK pasangan.

### D. Status dan waktu pengambilan
- Status: diproses → siap_diambil → sudah_diambil.
- Sudah diambil hanya setelah Lunas.
- Waktu pengambilan harus diisi ketika status sudah_diambil dan dihapus kembali ketika status di-rollback ke status sebelum pengambilan, jika rollback tersebut memang diizinkan.
- Status dan timestamp harus diperbarui atomik di dalam transaksi database.
- Event histori harus mencatat perubahan aktual dan tidak boleh membuat histori palsu untuk data lama.

### E. Hak akses riwayat Kasir
- Dashboard dapat menyertakan transaksi yang dibuat Kasir atau pernah ditugaskan kepadanya.
- Detail/nota transaksi selesai harus konsisten dengan query dashboard.
- Pisahkan hak baca historis dari hak mengubah transaksi aktif. Hak melihat transaksi selesai tidak berarti berhak mengedit.

### F. Nota
- Aturan target: nota hanya setelah pembayaran Lunas.
- Cetak ulang harus mengambil snapshot nota awal, menambah urutan penerbitan/cetak sesuai desain, dan memberi label SALINAN.
- Empat nota Belum Dibayar dalam snapshot 10 Desember adalah histori lama. Pertahankan tanpa mengubah isi snapshot.
- Pastikan struktur tidak mengizinkan penerbitan baru yang melanggar aturan final.

### G. Pelanggan
- Audit terdahulu menyimpulkan source membuat profil baru setiap transaksi dan belum menyediakan workflow reuse/search/update.
- Kebutuhan terbaru: cari profil lama, pilih untuk transaksi baru, buat profil, perbarui profil.
- Nomor telepon tidak boleh UNIQUE. Nomor sama tidak membuktikan identitas sama.
- Peringatan duplikat boleh digunakan; alasan melanjutkan perlu dicatat sesuai requirement.
- Setiap transaksi memiliki FK ke profil pelanggan dan snapshot nama/telepon/alamat saat transaksi.
- Mengubah master profil tidak boleh mengubah snapshot transaksi.

### H. Operasional dan audit
- Catatan kendala perlu menyimpan transaksi, aktor, waktu, dan isi perubahan.
- Perubahan profil pelanggan perlu dapat ditelusuri.
- Audit aktivitas lintas-entitas tidak sama dengan histori status.
- Koreksi pembayaran, rekonsiliasi, pembatalan, dan refund adalah jenis kejadian yang berbeda.
- Jangan mencatat password, hash, token pemulihan, atau secret dalam audit trail.

## 5. Pelajaran QC1

QC1 tidak boleh disalin mentah-mentah. Catatan yang tersedia menyebut suite migrasi pernah menghasilkan 6 PASS dan 18 FAIL; ada suite lain yang berstatus NOT TESTED karena prasyarat lingkungan. Sebagian runner sempat memilih PHP 8.1.10 dari PATH, bukan PHP proyek 8.3.16.

Pelajaran:
1. Gunakan dump sumber aktual, bukan fixture rekonstruksi dari asumsi.
2. Pakai MySQL 8.0.30 untuk validasi fitur khas MySQL.
3. SQLite hanya tes pendukung, bukan pengganti MySQL integration test.
4. Jangan mengandalkan shell_exec atau git history buatan di dalam ZIP.
5. Runner harus memilih php.exe 8.3.16 secara eksplisit.
6. Jika proc_open atau prasyarat lain tidak tersedia, berhenti dan laporkan NOT TESTED/BLOCKED.
7. Pagar sebelum menulis, pemetaan ID eksplisit, rollback DML, verifikasi balik setiap nilai, dan backup/restore drill wajib.
8. Jangan menyebut FAIL lama terselesaikan tanpa membaca log atau melakukan reproduksi.

## 6. QC2 — hasil statis dan masalah desain

Kandidat QC2 sebelumnya menghitung:
- 12 tabel fisik (11 domain + migrations);
- 140 kolom;
- 23 FK;
- 31 CHECK;
- 13 UNIQUE;
- 4 generated column.

Hitungan ini berasal dari pemeriksaan statis DDL. Ini bukan bukti bahwa DDL berhasil dijalankan di MySQL 8.0.30, data dapat dimigrasi, atau Laravel berjalan.

Daftar domain QC2 awal:
1. pengguna
2. bantuan_penggantian_kata_sandi_kasir
3. layanan
4. transaksi
5. rincian_transaksi
6. penghitung_nomor_transaksi
7. pembayaran
8. penerbitan_nota
9. riwayat_transaksi
10. penugasan_transaksi
11. catatan_aktivitas_pengguna
12. migrations

**Masalah mendasar:** pelanggan dihilangkan sebagai tabel domain dan data profil ditempelkan pada transaksi. Cara ini tidak cocok dengan kebutuhan terbaru profil pelanggan reusable. Rancangan final harus mengevaluasi pemulihan tabel pelanggan dan konsolidasi histori lain secara aman.

Temuan blocker QC2:
- DDL migrations.migration memakai VARCHAR(255), sedangkan custom migrator yang diperiksa mengharapkan VARCHAR(100) dan kontrak collation tertentu.
- CHECK yang mewajibkan email untuk Admin/Owner bertentangan dengan email opsional.
- Source Laravel masih merujuk tabel/kolom domain lama pada controller/model/query.
- PembayaranController mengirim kolom yang pada DDL QC2 merupakan generated column.
- NotaController mengirim flag yang juga generated pada DDL QC2.
- OperasionalTransaksiController masih mempunyai referensi histori lama yang perlu dipetakan.
- Belum ada migrator data asli final dan bukti verifikasi per kolom.
- Runner QC2 sebelumnya memeriksa batas minimum beberapa constraint, bukan manifest persis semua constraint.
- Beberapa query invariant belum mampu menangkap kondisi tertentu seperti transaksi Lunas tanpa payment dan tanggal yang tidak memiliki counter.
- Fixture SQLite belum sepenuhnya paritas dengan MySQL DDL.
- Migration ledger dan fresh bootstrap/baseline adoption belum dibuktikan end-to-end.

## 7. Code review checkpoint Antigravity 15 Desember

Checkpoint branch: 2b4cf37dbdd106dfe0f5311d9a0f39bf2832e017.

Dari review perubahan checkpoint, isu berikut masih perlu dibuktikan/diperbaiki:
1. Jalur fresh migration berpotensi menjalankan migration legacy yang mensyaratkan tabel pelanggan dan transaksi.nomor_pelanggan, padahal DDL QC2 tidak memilikinya.
2. Jalur adopsi baseline perlu idempotent; jangan menambahkan catatan migration berulang pada setiap eksekusi.
3. Test fixture SQLite belum sepenuhnya identik dengan DDL MySQL target (FK, CHECK, kolom assignment, nullable actor, generated expression, dan aturan timestamp).
4. NotaTest dan OperasionalTransaksiTest masih memiliki referensi struktur lama/tabel histori lama.
5. Cabang duplicate/reconciliation perlu memastikan pasangan payment dan transaksi lengkap, serta tidak menyebut pembayaran biasa sebagai hasil rekonsiliasi.
6. Akses read-only atas transaksi selesai untuk Kasir pembuat/pernah ditugaskan perlu konsisten antara dashboard, detail, dan nota.
7. Audit perubahan akun belum mencakup seluruh tindakan create/update/activate/deactivate; pastikan secret tidak masuk log.
8. Schema contract harus memeriksa definisi tipe, nullability, default, collation, generated expression, index, serta CHECK ENFORCED secara tepat, bukan hanya kemiripan nama/token.
9. Migrator QC2 perlu memastikan preflight sumber memeriksa seluruh kolom yang dibutuhkan dan verifikasi balik per tabel/kolom, bukan row count.
10. Jangan menganggap uji lama dari branch main atau test sintetik membuktikan commit QC2 lulus.

Semua poin di atas adalah hasil code review checkpoint dan tetap harus diverifikasi pada HEAD branch terbaru sebelum dianggap masih berlaku.

## 8. Kesimpulan audit terpadu

- Database lama memiliki fondasi relasional dan perhitungan nominal yang cukup baik pada snapshot 10 Desember.
- Masalah pokoknya adalah keselarasan requirement, lifecycle pelanggan, kontrol pembayaran/nota/rekonsiliasi, audit trail, dan kesiapan migrasi.
- QC1 mengajarkan bahwa migrasi/test harus memakai sumber data asli dan MySQL yang benar.
- QC2 memperbaiki beberapa prinsip struktur dan memenuhi target hitungan statis 12 tabel, tetapi menghilangkan entitas pelanggan reusable dan belum membuktikan integrasi/migrasi runtime.
- Checkpoint Antigravity menambah pekerjaan code-level; ia bukan bukti cutover-ready.
- Database baru harus dirancang dari requirement dan source aktual, lalu diuji terhadap MySQL 8.0.30 serta dataset staging yang dilindungi.
- Tidak ada database kandidat yang boleh menggantikan azharilaundry sebelum semua gate penerimaan terpenuhi.
