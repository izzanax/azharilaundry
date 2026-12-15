# Kesenjangan integrasi Laravel yang wajib diselesaikan

Source acuan: `main` @ `088ef3eea0b158c499f97c8119961a7b3269d880`. Ini daftar awal dari pembacaan source, bukan patch yang sudah selesai.

| File/area | Kesenjangan | Perubahan yang diperlukan |
|---|---|---|
| `app/Models/Pelanggan.php` | Target tidak lagi memiliki tabel `pelanggan`. | Hapus dependensi runtime model/relasi setelah seluruh pemanggil dipindahkan; jangan menghapus riwayat proyek atau file lain tanpa pemeriksaan dependensi. |
| `TransaksiController.php` | Membuat baris `pelanggan` lalu mengisi `transaksi.nomor_pelanggan`. | Buat satu baris `transaksi` dengan profil dan snapshot pelanggan langsung. Buat `kode_pelanggan` baru, `nomor_pelanggan_asal = NULL` untuk transaksi baru. Kalkulasi nominal tetap di server. |
| `Transaksi.php` | Fillable/relasi lama `nomor_pelanggan`. | Ganti mapping ke kolom snapshot/profil pada transaksi. Pastikan query list, search, detail, ekspor tetap bekerja. |
| `NotaController.php` | Membaca data `pelanggan` terpisah dan menulis `penanda_nota_salinan` generated. | Ambil kode/profil dari `transaksi`; jangan kirim kolom generated; pertahankan `ukuran_kertas = 80mm` dan snapshot immutable. |
| `PembayaranController.php` | Mengirim `uang_kembalian_rupiah` generated dan menulis ke dua tabel histori yang tidak ada. | Hilangkan kolom generated dari INSERT. Tulis koreksi/rekonsiliasi sebagai event pada `catatan_aktivitas_pengguna`; isi kolom terstruktur event (penerima Kasir, nominal, waktu penerimaan, referensi insiden, hasil pemeriksaan, status/nominal sebelum-sesudah, kode pengecualian), FK pembayaran/transaksi, serta snapshot JSON sebelum/sesudah. Validasi role penerima sebagai Kasir aktif di server. Perbaiki pemakaian idempotency key agar tidak dapat dipakai ulang untuk transaksi lain. |
| `Pembayaran.php` | Fillable mencantumkan kolom generated. | Jangan fillable kolom generated. Tambahkan cast/relasi bila diperlukan. |
| `OperasionalTransaksiController.php` | Membaca/menulis tabel riwayat status, estimasi, penugasan lama. | Alihkan status/estimasi ke `riwayat_transaksi` dengan `jenis_peristiwa`; penugasan ke `penugasan_transaksi`. Atur update `waktu_pengambilan` secara atomik dengan status. |
| `DashboardController.php`, `LaporanController.php` | Query dapat memakai tabel nama lama. | Audit dan ubah setiap query join/filter/count/CSV; bandingkan angka laporan lama vs baru. |
| `AzharilaundrySchemaContract.php` | Kontrak sekarang mengharapkan 17 tabel lama. | Ganti manifest menjadi 12 tabel kandidat, daftar kolom lengkap, PK, FK komposit, unique/check/generated/index. Uji tepat, bukan hanya memastikan kolom minimal. |
| `AzharilaundryBaselineSchema.php`, `AzharilaundryMigrate.php` | Baseline dan migrasi dirancang untuk schema lama. | Buat mekanisme adoption target 12 tabel yang idempotent, tolak schema parsial, tidak menjatuhkan tabel, dan tidak menjalankan ulang migration. |
| Migration customer index `2026_11_26_000001...` | Mengasumsikan `transaksi.nomor_pelanggan` FK ke `pelanggan`. | Jangan jalankan migration legacy ini pada target baru. Rekonsiliasi ledger dan baseline adoption harus eksplisit, diuji pada database kosong serta baseline existing. |
| Migration `wajib_ganti_kata_sandi` | Source memiliki migration untuk kolom itu; QC-1 tidak memasukkannya. | Kolom tersedia pada kandidat. Ledger adoption harus mencegah migration lama mencoba menambahkannya lagi; uji migrasi ulang. |

## Temuan source yang tidak boleh dilupakan

- Payment idempotency early-return perlu memverifikasi bahwa key terkait ke transaksi yang diminta.
- Rekonsiliasi harus memvalidasi penerima adalah Kasir aktif di server, bukan hanya dropdown UI.
- Status rollback dari `sudah_diambil` harus mengosongkan `waktu_pengambilan` pada update yang sama.
- Kasir perlu riwayat akses transaksi selesai sesuai kebijakan yang disetujui; sekarang terdapat mismatch link/dashboard dengan izin detail.
- Audit aktivitas belum menyimpan seluruh aksi sensitif dan belum memiliki halaman viewer sesuai FR-AUD-01. Tabel audit tidak otomatis membuat fitur viewer tersedia.
- `migrations` lama memiliki 4 baris pada backup yang diketahui; target tidak boleh mengabaikannya.

Jangan anggap kandidat SQL kompatibel hanya karena nama beberapa kolom disamakan. Integrasi memerlukan perubahan source dan tes regresi penuh.


## File pengujian dan dokumentasi yang ikut terdampak

Selain controller/model di atas, konsolidasi tabel juga menuntut perubahan pada fixture dan assertion test berikut. Daftar ini berasal dari pencarian referensi schema pada commit acuan, bukan klaim bahwa file sudah diperbaiki:

- `tests/Feature/TransaksiTest.php` — fixture/assertion yang saat ini mengharapkan tabel `pelanggan`.
- `tests/Feature/NotaTest.php` — membuat dan mengubah baris `pelanggan`, menyiapkan riwayat nota serta kolom nota generated.
- `tests/Feature/PembayaranTest.php` — fixture pembayaran serta test `riwayat_koreksi_pembayaran`/`catatan_rekonsiliasi_pembayaran`.
- `tests/Feature/OperasionalTransaksiTest.php` — fixture tabel status, estimasi, assignment lama.
- `tests/Feature/DashboardLaporanTest.php` — query selesai menggunakan histori status lama.
- `tests/Feature/AzharilaundryTokenResetMigrationTest.php` — setup skema legacy dan insert contoh tabel lama.
- `tests/Feature/AzharilaundryCustomerIndexMigrationTest.php` — migration index customer yang mengasumsikan FK `transaksi.nomor_pelanggan` → `pelanggan`.
- `tests/Feature/AzharilaundryBaselineRecoveryTest.php` dan `AzharilaundryReadinessTest.php` — readiness/baseline manifest harus mengikuti target baru.
- `app/Support/Database/AzharilaundrySchemaContract.php`, `AzharilaundryBaselineSchema.php`, `app/Console/Commands/AzharilaundryMigrate.php` — kontrak, pembuatan/adopsi baseline dan pemulihan harus dirancang ulang untuk 12 tabel fisik.
- `database/migrations/2026_11_26_000001_make_transaksi_customer_index_non_unique.php` — legacy migration tidak boleh dieksekusi pada target tanpa tabel `pelanggan`; statusnya harus direkonsiliasi melalui ledger.
- `docs/project/PRD.md`, `SYSTEM_DESIGN.md`, `ARCHITECTURE.md`, `AGENT.md` — daftar tabel dan panduan kerja harus diperbarui setelah implementasi dan tes lulus, bukan sebelum.

Views/route yang hanya menampilkan data transaksi mungkin tidak perlu perubahan markup, tetapi semua controller/query pemasok datanya harus diuji melalui HTTP/browser. Jangan menghapus file test lama sebelum fixture dan cakupannya dipindahkan ke test target; histori Git tetap menjadi bukti.
