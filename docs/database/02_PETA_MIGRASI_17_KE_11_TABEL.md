# Peta migrasi sumber lama ke kandidat QC-2

Pemetaan ini adalah kontrak awal. Setiap baris wajib diverifikasi terhadap dump terbaru dan query Laravel sebelum migrator dipakai. Ketidaksesuaian atau record yang tidak dapat dipetakan harus menghentikan proses; jangan memperbaiki atau membuangnya otomatis.

## Matriks tabel

| Sumber lama (17 domain) | Target | Aturan |
|---|---|---|
| `pengguna` | `pengguna` | Salin ID, nama, username, email, hash, role, status, token remember, timestamps. Pertahankan email verification jika ada. Tambah `wajib_ganti_kata_sandi` default 0 bila tidak ada pada sumber. |
| `bantuan_penggantian_kata_sandi_kasir` | sama | Salin seluruh data, termasuk status digunakan/dibatalkan, jumlah percobaan, hash kode dan timestamps. Jangan tulis hash ke log. |
| `layanan` | sama | Salin semua atribut, deskripsi, status aktif, harga dan durasi apa adanya. Tolak data yang gagal aturan nominal/satuan/durasi target. |
| `pelanggan` + `transaksi` | `transaksi` | Join hanya lewat `transaksi.nomor_pelanggan = pelanggan.nomor_pelanggan`. Simpan `nomor_pelanggan` sumber menjadi `nomor_pelanggan_asal`; salin kolom profil pelanggan lama ke kolom profil pada target; salin nama/telepon/alamat snapshot transaksi secara terpisah. Tidak boleh menyamakan nomor ID pelanggan dengan ID transaksi. |
| `rincian_transaksi` | sama | Salin PK, FK transaksi/layanan, snapshot nama/satuan/jumlah/tarif/durasi/subtotal dan waktu. Validasi subtotal = jumlah × tarif dengan DECIMAL. |
| `penghitung_nomor_transaksi` | sama | Salin tanggal dan penghitung. Pastikan penghitung tidak lebih kecil dari nomor terakhir transaksi pada tanggal operasional yang sama. |
| `pembayaran` | `pembayaran` | Salin ID dan nominal. `metode_pembayaran` target harus `tunai`; bila sumber memiliki nilai lain, hentikan dan laporkan. Kembalian dihitung kembali oleh generated column lalu dibandingkan dengan nilai sumber. Status efektif dipertahankan. |
| `riwayat_koreksi_pembayaran` | `catatan_aktivitas_pengguna` | Satu baris audit per koreksi. Action `pembayaran_dikoreksi`, sasaran `pembayaran`, FK pembayaran/transaksi, actor, reason, time; status/nominal sebelum-sesudah dan kode `G1-D3` disimpan pada kolom typed, JSON before/after tetap menjadi snapshot. Tidak menggabungkan atau menimpa koreksi berulang. |
| `catatan_rekonsiliasi_pembayaran` | `catatan_aktivitas_pengguna` | Satu baris audit per rekonsiliasi. Action `pembayaran_direkonsiliasi`; FK pembayaran/transaksi; kolom typed menyimpan Kasir penerima, nominal diterima, waktu penerimaan sebenarnya, referensi insiden dan hasil; Admin pemeriksa = actor, alasan = `alasan_tindakan`, waktu pencatatan = `waktu_aktivitas`. JSON before/after tetap disimpan sebagai snapshot. Jangan mengganti waktu penerimaan sebenarnya dengan waktu proses migrasi. |
| `penerbitan_nota` | sama | Salin semua snapshot JSON, ID, tipe dan nomor terbitan, peminta, waktu; ukuran kertas wajib cocok 80 mm. `penanda_nota_salinan` dihitung target. |
| `riwayat_perubahan_status_laundry` + `riwayat_perubahan_estimasi` | `riwayat_transaksi` | UNION ALL dengan `jenis_peristiwa`. ID target eksplisit dan tercatat pada CSV mapping. Urutan deterministik: waktu, jenis peristiwa, ID sumber. Jangan menyimpulkan event awal tanpa membaca nilai lama. |
| `riwayat_penugasan_transaksi` | `penugasan_transaksi` | Salin seluruh riwayat, bukan hanya yang aktif. Pastikan setiap transaksi paling banyak memiliki satu assignment aktif dan aktor sesuai role. |
| `catatan_aktivitas_pengguna` | sama | Salin isi lama apa adanya, termasuk `nomor_permintaan`. Log migrasi teknis disimpan sebagai file terpisah, bukan sebagai aktivitas pengguna. |
| `catatan_operasional` | tidak dibuat | Saat snapshot terakhir diketahui kosong dan belum ditemukan UI aktif. Migrator wajib memastikan 0 baris; jika ada isi, hentikan dan minta keputusan. |
| `riwayat_perubahan_data_pelanggan` | tidak dibuat | Saat snapshot terakhir diketahui kosong dan belum ditemukan workflow UI aktif. Migrator wajib memastikan 0 baris; jika ada isi, hentikan. |
| `migrations` | `migrations` | Pertahankan seluruh baris sumber. Susun baseline adoption agar migration lama tidak dieksekusi ulang dan migration yang belum diterapkan tidak dianggap selesai. Jangan kosongkan ledger tanpa rencana transisi yang tervalidasi. |

## Gerbang wajib sebelum migrasi

1. `catatan_operasional` = 0 baris.
2. `riwayat_perubahan_data_pelanggan` = 0 baris.
3. Setiap `transaksi.nomor_pelanggan` mempunyai pasangan di `pelanggan`; tidak ada orphan.
4. Setiap baris `pelanggan` yang tidak direferensikan transaksi diidentifikasi. Kandidat 12 tabel tidak menyediakan direktori pelanggan terpisah; baris pelanggan yatim tidak boleh dibuang.
5. Satu record pembayaran dapat mempunyai beberapa baris koreksi/rekonsiliasi; semuanya dipindahkan satu-per-satu ke audit event.
6. Semua JSON sumber lolos parse dan tetap identik secara semantik setelah transformasi.
7. Hitung row count per sumber/target dan bandingkan data tiap key dengan NULL-safe comparison, bukan hash CONCAT_WS yang ambigu.
8. Catat mapping ID sumber→target, khususnya ID gabungan riwayat dan pemetaan pelanggan.
9. `migrations` ditinjau dengan daftar migration yang benar-benar ada pada source commit saat migrasi.

## Bentuk event audit untuk pembayaran

### Koreksi

`nama_tindakan = 'pembayaran_dikoreksi'`  
`jenis_data_sasaran = 'pembayaran'`  
`nomor_data_sasaran = nomor_pembayaran`  
`nomor_pembayaran_terkait`, `nomor_urutan_transaksi_terkait`, `nomor_pengguna_pelaku`, `alasan_tindakan`, `waktu_aktivitas` diisi eksplisit.

`data_sebelumnya` minimal memuat `status_pembayaran_sebelumnya`, `jumlah_rupiah_sebelumnya`.  
`data_sesudahnya` minimal memuat `status_pembayaran_sesudahnya`, `jumlah_rupiah_sesudahnya`, `kode_pengecualian_koreksi`.

### Rekonsiliasi

`nama_tindakan = 'pembayaran_direkonsiliasi'`  
`jenis_data_sasaran = 'pembayaran'`  
`nomor_data_sasaran = nomor_pembayaran`  
FK pembayaran/transaksi, Admin pemeriksa sebagai pelaku, waktu rekonsiliasi asli dan alasan disimpan pada kolom typed/umum. Kolom typed wajib: `nomor_pengguna_kasir_penerima_uang`, `jumlah_uang_diterima_rupiah`, `waktu_penerimaan_sebenarnya`, `referensi_catatan_insiden`, dan `hasil_pemeriksaan`. `waktu_aktivitas` mewakili `dicatat_pada`; `data_sebelumnya`/`data_sesudahnya` menjaga snapshot tambahan.

Tidak boleh memasukkan password, hash, token sesi, hash recovery code, atau recovery code ke audit JSON.
