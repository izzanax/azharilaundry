# Matriks penerimaan runtime QC-2

Runner `04_uji_mysql_qc2.php` membuat satu schema sementara acak dengan prefix `azl_uji_qc2_`, menjalankan DDL dan menguji perilaku utama. Runner membersihkan hanya schema yang dibuat olehnya. Tidak ada operasi terhadap `azharilaundry` atau `azharilaundry_stage_qc1`.

| Kelompok | Skenario | Hasil yang diharapkan |
|---|---|---|
| Engine/DDL | Jalankan seluruh `CREATE TABLE` pada MySQL 8.0.30 | Semua sukses, InnoDB, tepat 12 tabel |
| Manifest | Cek daftar tabel | 11 domain + `migrations`, tanpa tabel lama yang dikonsolidasikan |
| Relasi | Cek FK termasuk FK komposit audit-pembayaran-transaksi | Seluruh FK aktif; referensi lintas transaksi ditolak |
| Role | `kasir/admin/owner` valid; `KASIR` invalid | Nilai persis; tidak tergantung collation non-sensitif |
| Nominal | Tarif 0, nominal di luar 2^53−1, cash diterima kurang dari tagihan | Ditolak oleh CHECK/FK yang sesuai |
| Detail | Jumlah × tarif = subtotal | Data valid diterima; subtotal salah ditolak |
| Total | Jumlah rincian harus sama dengan total transaksi | Diperiksa sebagai invarian lintas baris setelah migrasi |
| Pembayaran | Tagihan pembayaran sama dengan total transaksi | FK majemuk menolak selisih |
| Idempotensi | Kunci pembayaran duplicate | Unique key menolak duplicate |
| Pembayaran efektif | Dua pembayaran `sah` untuk transaksi sama | Unique generated key menolak catatan efektif kedua |
| Koreksi | Koreksi pembayaran disimpan sebagai event audit | Histori pembayaran lama tetap ada; setiap tindakan punya event tersendiri |
| Rekonsiliasi | Banyak catatan rekonsiliasi untuk satu pembayaran | Seluruh event tersimpan; FK memastikan payment dan transaksi sama |
| Nota | Nota 80mm dengan JSON object | Diterima; 58mm atau JSON scalar/array ditolak |
| Histori | Event status setelah NULL | Ditolak; event awal hanya `diproses` |
| Rollback | Penurunan status tanpa alasan | Ditolak |
| Pengambilan | `sudah_diambil` tanpa timestamp | Ditolak; rollback harus mengosongkan waktu pada UPDATE yang sama |
| Penugasan | Dua assignment aktif pada transaksi yang sama | Unique generated key menolak assignment kedua |
| Counter | Lebih dari 9999 nomor harian | Ditolak |
| Migrasi data | Mapping semua PK, FK, pelanggan, histori, koreksi, rekonsiliasi dan migration ledger | Belum dijalankan; perlu hasil inspeksi DB staging terbaru |
| Laravel | Models, controllers, policies, views, migration, schema contract, dashboard, report | Belum terintegrasi; wajib Feature Test/HTTP regression |

## Status pengujian pada saat paket dibuat

- `06_UJI_STATIS.py`: dapat dijalankan secara lokal oleh penyusun.
- PHP syntax lint pada file runner: PASS di PHP CLI penyusun.
- MySQL 8.0.30 DDL/runtime: NOT TESTED dari lingkungan penyusun (tidak tersedia MySQL server di lingkungan ini).
- Migrasi dump asli terbaru: NOT TESTED.
- Laravel Feature Test/browser end-to-end: NOT TESTED.
- Restore dari backup baru: NOT TESTED.

Jangan mengubah status NOT TESTED menjadi PASS tanpa log hasil aktual.
