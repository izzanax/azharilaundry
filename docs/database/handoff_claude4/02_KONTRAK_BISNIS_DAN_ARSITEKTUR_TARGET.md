# Kontrak Kebutuhan dan Arsitektur Target Database Azharilaundry

## 1. Arsitektur aplikasi yang menjadi konteks database

Azharilaundry adalah aplikasi internal satu outlet berbasis Laravel monolith:
- UI: Blade, HTML, CSS, JavaScript/Bootstrap sesuai source aktual.
- Backend: PHP + Laravel.
- Database target: MySQL Community Server 8.0.30.
- Development: Windows 11 Pro, Laragon.
- Versi lingkungan terakhir yang dilaporkan: PHP 8.3.16, Laravel 13.45.0, Composer 2.10.1, Node.js 22.22.3, npm 10.9.8.
- Verifikasi akhir wajib berasal dari repository dan komputer saat pekerjaan dilakukan.

Alur lapisan:
Browser → Routes → Middleware/Authorization → Form Request/Controller → business logic/DB transaction → Eloquent Model → MySQL.

Tidak perlu microservices atau database per modul. Perubahan arsitektur hanya dilakukan bila dibutuhkan dan harus dijelaskan.

## 2. Role dan batas akses

| Role | Cakupan |
|---|---|
| Kasir/Karyawan | Kelola profil pelanggan, buat transaksi, layanan dan pembayaran sesuai tanggung jawab, update status/estimasi/catatan untuk transaksi dalam kewenangannya, baca histori yang berhak diakses |
| Admin | Lihat seluruh transaksi; kelola layanan/harga dan akun Kasir; atur penugasan; lakukan koreksi administratif, pembatalan, rekonsiliasi, serta akses audit sesuai requirement |
| Owner | Baca seluruh transaksi, dashboard, laporan, dan audit secara read-only |

Tidak ada role pelanggan, customer login, atau registrasi publik. Jangan membuat tabel users baru yang menduplikasi tabel pengguna domain.

Email internal opsional dan unik bila diisi sesuai keputusan yang lebih baru. Username wajib dan unik. Jangan membuat CHECK yang mewajibkan email untuk Admin/Owner tanpa keputusan bisnis baru.

## 3. Aturan master layanan

Enam layanan dasar:
| Layanan | Harga awal | Satuan | Durasi default |
|---|---:|---|---:|
| Cuci Reguler | Rp7.000 | kg | 2 hari |
| Cuci Express | Rp12.000 | kg | 1 hari |
| Setrika | Rp5.000 | kg | 1 hari |
| Dry Cleaning | Rp25.000 | kg | 2 hari |
| Cuci Sepatu | Rp35.000 | pasang | 1 hari |
| Cuci Jemur | Rp10.000 | kg | 2 hari |

Angka master wajib diverifikasi terhadap PRD/source dan data aktual. Audit pernah menemukan 8 baris layanan (sebagian nonaktif/ekstra); jangan menghapus atau menimpa layanan existing hanya karena tidak tercantum di daftar baseline awal.

Kebijakan:
- Admin mengelola katalog, tarif, satuan, durasi, aktif/nonaktif.
- Kasir tidak mengubah master harga.
- Tarif integer Rupiah positif (minimal Rp1 sesuai validasi yang pernah diaudit).
- Riwayat transaksi tidak boleh berubah ketika harga master berubah.
- Jangan hard-delete master layanan yang sudah dipakai transaksi; gunakan inactive/soft deactivation sesuai source dan requirement.
- Satuan awal adalah kg atau pasang; kuantitas bilangan bulat positif.

## 4. Aturan profil pelanggan dan transaksi

### Profil pelanggan (kebutuhan terbaru yang wajib dipenuhi)
1. Profil pelanggan menjadi entitas independen dengan primary key sendiri.
2. Kasir dapat mencari profil sebelumnya dan memilih profil untuk transaksi baru.
3. Kasir dapat membuat profil baru dan memperbarui profil.
4. Nomor telepon tidak unique. Nomor sama atau nama sama tidak boleh memicu auto-merge.
5. Jika nomor telepon sama, sistem dapat memberikan peringatan. Bila pengguna tetap membuat profil berbeda, alasan/override dicatat sesuai requirement.
6. Setiap transaksi menyimpan foreign key ke profil pelanggan yang digunakan.
7. Setiap transaksi menyimpan snapshot nama, telepon, dan alamat pelanggan pada saat transaksi.
8. Perubahan profil pelanggan tidak boleh mengubah snapshot transaksi lama.
9. Audit perubahan profil harus bisa ditelusuri; jangan menganggap riwayat perubahan data pelanggan lama telah terisi bila snapshot sumber menunjukkan 0 baris.

### Transaksi
- Format nomor unik: AZH-YYYYMMDD-0001.
- Generator nomor harian aman untuk request paralel, dengan transaksi database dan locking/unique constraint.
- Satu transaksi dapat memiliki beberapa rincian layanan.
- Semua harga dan total dihitung di server.
- Rincian menyimpan snapshot nama layanan, satuan, harga, durasi, kuantitas dan subtotal pada waktu transaksi.
- Total adalah jumlah rincian; jangan mempercayai nominal dari browser.
- Setiap request pembuatan transaksi harus punya perlindungan duplikasi/idempotency yang scope-nya jelas.
- Creator transaksi dan Kasir yang bertanggung jawab adalah konsep berbeda: Kasir pembuat otomatis menjadi penanggung jawab awal.
- Penugasan awal harus tercatat dengan sumber otomatis_saat_dibuat.
- Admin boleh menetapkan ulang Kasir dengan aktor, waktu, alasan, nilai sebelumnya, nilai sesudahnya.
- Status laundry awal diproses.

## 5. Pembayaran, nota dan operasi

### Pembayaran
- MVP cash-only dan pembayaran penuh. Tidak ada DP, pembayaran parsial, transfer, QRIS, atau gateway.
- Status pembayaran hanya belum_dibayar atau lunas.
- Uang diterima harus >= tagihan; kembalian dihitung server/database.
- Payment harus tersimpan/berhasil diverifikasi sebelum status transaksi menjadi lunas.
- Gunakan transaksi database, row locking/strategi konkurensi dan idempotency.
- Pembayaran sah/efektif dibedakan dari catatan gagal/koreksi/reconciliation sesuai model yang dipilih.
- Jangan menghapus atau menimpa payment historis.

### Nota
- Nota baru diterbitkan hanya setelah Lunas.
- Nota menyimpan snapshot JSON/object data saat penerbitan.
- Cetak ulang harus memakai snapshot nota awal dan mempunyai urutan/penanda salinan.
- Tanda cetak ulang: SALINAN.
- Snapshot nota historis Belum Dibayar dari dump lama tidak boleh dihapus atau ditulis ulang hanya karena kebijakan baru lebih ketat.

### Status pengerjaan
- diproses → siap_diambil → sudah_diambil.
- Penyerahan tidak boleh sebelum Lunas.
- waktu_pengambilan terisi hanya untuk status sudah_diambil.
- Status dan waktu pengambilan berubah dalam satu transaksi database.
- Rollback status (jika diizinkan) harus membersihkan timestamp pengambilan dan mencatat alasan/aktor.
- Perubahan status, estimasi, penugasan, dan catatan kendala perlu histori dengan aktor/waktu/alasan.

### Pembatalan dan refund
- Pembatalan adalah aksi administratif terpisah dari status laundry.
- Admin membatalkan dengan alasan wajib.
- Transaksi batal tetap tersimpan; jangan hard-delete transaksi, rincian, atau pembayaran.
- Refund tunai dicatat sebagai peristiwa terpisah hanya saat uang benar-benar diberikan kembali.
- Pembatalan tidak otomatis berarti refund sudah terjadi.
- Koreksi pembayaran dan rekonsiliasi bukan hal yang sama dengan refund.

## 6. Audit trail dan keamanan

Catat aktor, waktu, entitas, jenis event, alasan, dan data before/after yang diperlukan. Cakupan minimal yang harus dievaluasi:
- perubahan profil pelanggan;
- pembuatan/perubahan status akun;
- perubahan layanan/tarif;
- perubahan operasional transaksi;
- penugasan dan pencabutan penugasan;
- koreksi pembayaran;
- rekonsiliasi pembayaran;
- pembatalan dan refund;
- penerbitan nota atau tindakan sensitif terkait transaksi.

Audit log tidak boleh memuat password plaintext, hash password, token pemulihan, APP_KEY, DB_PASSWORD, atau kredensial. Log audit tidak boleh dapat dihapus melalui UI biasa. Admin/Owner dapat membaca sesuai requirement; Owner read-only.

## 7. Arsitektur database target — hipotesis untuk diuji, bukan DDL final

Target pengguna: tepat 12 tabel fisik total, termasuk tabel Laravel migrations. Sasaran konseptual 11 domain + migrations adalah:

| No. | Tabel kandidat | Fungsi inti |
|---:|---|---|
| 1 | pengguna | Akun Kasir, Admin, Owner |
| 2 | bantuan_penggantian_kata_sandi_kasir | Pemulihan akun Kasir |
| 3 | layanan | Katalog layanan, tarif, satuan, durasi, status aktif |
| 4 | pelanggan | Profil reusable pelanggan |
| 5 | transaksi | Header transaksi, pelanggan FK dan snapshot, creator, Kasir penanggung jawab saat ini, nomor, status dan total |
| 6 | rincian_transaksi | Multi-item dan snapshot layanan/harga/kuantitas |
| 7 | penghitung_nomor_transaksi | Counter tanggal operasional dan nomor berurutan |
| 8 | pembayaran | Catatan pembayaran tunai, idempotency, nominal dan pelaku |
| 9 | penerbitan_nota | Snapshot nota, nomor penerbitan dan salinan |
| 10 | riwayat_transaksi | Histori event status, estimasi, penugasan, catatan kendala; event awal hanya bila benar-benar terjadi |
| 11 | catatan_aktivitas_pengguna | Audit lintas entitas termasuk perubahan pelanggan, koreksi, rekonsiliasi, pembatalan dan refund |
| 12 | migrations | Laravel migration ledger |

Hipotesis ini mengembalikan tabel pelanggan ke domain. Untuk menjaga 12 tabel, kandidat menggabungkan beberapa histori yang sebelumnya terpisah. Claude wajib membuktikan apakah penggabungan ini aman:

- Riwayat status, estimasi, penugasan, dan catatan operasional dapat dijadikan event bertipe pada riwayat_transaksi bila setiap event memiliki tipe, waktu, aktor, reason, data typed/validated, dan FK yang tepat.
- Status/penugasan aktif harus bisa dibaca efisien. Pertimbangkan field current assignee pada transaksi + immutable assignment events pada riwayat_transaksi, atau rancangan lain yang lebih kuat.
- Koreksi, rekonsiliasi, pembatalan, refund, serta perubahan pelanggan adalah audit/financial events berbeda. Jangan menyatukannya menjadi JSON generik tanpa kolom dan constraint bertipe yang dapat diuji.
- Tabel catatan_aktivitas_pengguna harus tetap memiliki relasi yang aman ke entitas terkait. Hindari polymorphic entity_id tanpa FK jika itu merusak integritas.
- Jangan menulis histori palsu untuk record lama yang tidak mempunyai event awal dalam sumber.
- Jika penggabungan menurunkan integritas atau membuat query/report sulit diverifikasi, ajukan alternatif 13+ tabel dan jelaskan trade-off; jangan memaksakan 12 tabel.

## 8. Aturan SQL yang wajib dievaluasi

- Engine InnoDB.
- UTF-8/utf8mb4 dan collation eksplisit.
- PK dan FK memakai tipe kompatibel; pertahankan BIGINT UNSIGNED untuk ID domain jika tidak ada alasan migrasi kuat.
- Nominal Rupiah integer/bigint, bukan FLOAT/DOUBLE; tetapkan batas aman lintas MySQL/PHP/JavaScript.
- CHECK benar-benar ENFORCED pada MySQL 8.0.30 dan setiap ekspresi aman terhadap NULL.
- Role/status/unit menggunakan domain value yang konsisten dengan source dan collation/case-sensitivity yang sengaja ditentukan.
- Username dan kode transaksi unique. Kode pelanggan unique. Nomor telepon tidak unique.
- Snapshot transaksi immutable dari perubahan master.
- FK dan composite FK menjaga relasi ke transaksi/pembayaran yang benar.
- ON DELETE RESTRICT untuk histori/keuangan; jangan cascade-delete data penting.
- Index harus mendukung where/join/order yang nyata di Laravel. Ukur dengan EXPLAIN, jangan menambah index secara spekulatif.
- Generated column hanya bila benar-benar diperlukan dan Eloquent tidak mengisi kolom tersebut.
- Semua waktu/tanggal harus memiliki semantik yang tegas. Pertimbangkan penyimpanan UTC dan konversi Asia/Jakarta untuk laporan/nomor operasional.
- Periksa konfigurasi Laravel session/cache/queue. Driver database dapat memerlukan tabel framework lain; 12 tabel total hanya sah jika konfigurasi final tidak diam-diam memerlukan tabel fisik tambahan atau target tabel disesuaikan secara eksplisit.
- Tabel migrations harus cocok dengan Laravel dan custom migrator. Jangan hanya mengubah DDL atau hanya mengubah kontrak; selaraskan keduanya dan uji fresh bootstrap serta baseline adoption.

## 9. Output rancangan

Buat arsitektur, ERD, LRS/schema lengkap, mapping sumber-target, daftar invariant lintas tabel, spesifikasi migration, dan test plan. Beri label tiap item:
- TERKUNCI (keputusan pengguna);
- FAKTA SOURCE (perilaku kode aktual);
- FAKTA DUMP (struktur/nilai pada snapshot tertentu);
- HASIL TEST (hanya jika benar-benar dijalankan);
- REKOMENDASI;
- ASUMSI;
- BELUM DIUJI / BLOCKED.

Jangan mencampur business requirement dengan keadaan implementasi.
