# Laporan Implementasi Azharilaundry QC-2

## Status

**BELUM SIAP CUTOVER.** Implementasi migrasi uji, DDL, dan jalur migrator sudah dibuat pada branch
`perbaikan/db-qc-2`, tetapi pengujian feature Nota/Operasional masih terhalang fixture lama dan
belum ada bukti penerimaan MySQL HTTP end-to-end yang lengkap.

## Proteksi database

- `azharilaundry`: tidak diubah.
- `azharilaundry_stage_qc1`: tidak diubah.
- Eksperimen menggunakan database baru:
  - `azl_uji_qc2_20261215_0024_source`
  - `azl_uji_qc2_20261215_0024_target`
- Versi runtime terverifikasi: PHP 8.3.16, MySQL 8.0.30, Laravel 13.45.0.

## Hasil terverifikasi

1. DDL QC-2 diterima pada MySQL 8.0.30.
2. Target berisi tepat 12 tabel fisik: 11 domain + `migrations`.
3. Tabel `migrations.migration` terverifikasi `varchar(100)`, collation `utf8mb4_unicode_ci`.
4. Migrator data lulus pada clone staging lama:
   - 20 transaksi;
   - 33 rincian transaksi;
   - 17 pembayaran.
5. Setelah migrasi, seluruh invariant terverifikasi nol kegagalan:
   - transaksi tanpa rincian;
   - total transaksi berbeda dari jumlah subtotal;
   - kembalian berbeda dari uang diterima dikurangi tagihan;
   - timestamp pengambilan tidak konsisten dengan status laundry;
   - dua penugasan aktif pada satu transaksi.
6. Jalur `azharilaundry:migrate --disposable` lulus pada target existing tanpa membuat tabel
   scaffold/legacy atau menjalankan migration customer index lama.
7. Ledger akhir berisi empat baris migration sumber lama dan satu baris adoption QC-2.
8. Pengujian Laravel `AzharilaundryReadinessTest`: 3/3 lulus.
9. Pengujian Laravel `PembayaranTest`: 14/14 lulus setelah fixture dan audit event dipindahkan ke
   `catatan_aktivitas_pengguna`.

## Konflik dan kegagalan terbuka

1. `NotaTest` masih memakai tabel `pelanggan`, kolom generated lama, serta tabel penugasan lama.
   Hasil awal: 10 kegagalan dan 2 passing dari 14 test.
2. `OperasionalTransaksiTest` masih memakai tiga tabel riwayat lama dan dua tabel penugasan lama.
   Hasil awal: 16 kegagalan dan 4 passing dari 20 test.
3. Fixture test lama mengasumsikan kolom/generated lama pada pembayaran dan nota.
4. Belum ada bukti HTTP/MySQL end-to-end untuk seluruh modul pada skema 12 tabel.
5. Migrator hanya diverifikasi pada clone lokal staging; masih memerlukan SHA-256/dump aktual yang
   menjadi sumber cutover dan verifikasi per kolom lebih ketat.

## Perubahan sumber utama

- DDL candidate diperbaiki untuk migration ledger dan constraint email.
- Controller transaksi membuat profil pelanggan langsung pada `transaksi`.
- Controller pembayaran dan koreksi memakai `catatan_aktivitas_pengguna`.
- Kolom generated tidak lagi dikirim sebagai data insert/update.
- Controller nota membaca snapshot dari `transaksi`, bukan tabel `pelanggan`.
- Operasional menggunakan `penugasan_transaksi` dan `riwayat_transaksi`.
- Query dashboard dipindahkan ke tabel target.
- Migrator Artisan khusus QC-2 ditambahkan dengan guard database dan transactional copy.

## Keputusan cutover

Jangan memotong atau mengubah `azharilaundry` atau `azharilaundry_stage_qc1`.
Cutover hanya boleh dipertimbangkan setelah:

- seluruh test Fixture QC-2 diperbarui;
- feature test MySQL 8.0.30 lulus;
- parity seluruh kolom/PK/FK/divergence dibanding backup aktual lulus;
- snapshot row count dan ledger aktual cocok;
- tidak ada kegagalan atau orphan.
