# Azharilaundry QC-2 — status kandidat database

Tanggal kerja: 14 Desember 2026  
Acuan source: `izzanax/azharilaundry`, `main` pada commit `088ef3eea0b158c499f97c8119961a7b3269d880`  
Acuan baseline aplikasi: commit induk `7afe9bde17c49f76a0d38079b5a8cc1e1224211b`  

## Status jujur

Ini adalah **kandidat skema QC-2 dan paket uji awal**, belum database final. DDL telah dibuat dan divalidasi secara statis di lingkungan penyusunan. Belum dieksekusi pada MySQL 8.0.30, belum dimigrasikan dengan dump terbaru 14 Desember, dan belum diintegrasikan ke source Laravel. Jangan dipakai untuk cutover atau database utama.

Akses GitHub yang digunakan hanya membaca source pada commit acuan di atas. Tidak ada branch, file, atau commit GitHub yang diubah.

## Hitungan tabel yang dipakai

Sesuai keputusan proyek yang sudah tersimpan: **12 tabel fisik total = 11 tabel domain + 1 tabel `migrations` Laravel**. `migrations` termasuk dalam angka 12.

Tabel domain:
1. `pengguna`
2. `bantuan_penggantian_kata_sandi_kasir`
3. `layanan`
4. `transaksi`
5. `rincian_transaksi`
6. `penghitung_nomor_transaksi`
7. `pembayaran`
8. `penerbitan_nota`
9. `riwayat_transaksi`
10. `penugasan_transaksi`
11. `catatan_aktivitas_pengguna`

Tabel ke-12: `migrations`.

Hitungan struktural statis kandidat saat ini: **12 tabel, 23 foreign key, 31 CHECK, 13 unique key, dan 4 generated columns**. Ini hitungan dari file DDL, belum dari MySQL `INFORMATION_SCHEMA`.

## Hal utama yang diperbaiki dibanding QC-1

1. **Kolom pengguna yang masih diperlukan source tidak dihilangkan:** kandidat mempertahankan `alamat_surel_terverifikasi_pada` dan menambahkan `wajib_ganti_kata_sandi` sesuai migration yang ada pada repository.
2. **Data pelanggan lama tidak dibuang diam-diam:** tabel pelanggan dikonsolidasikan ke `transaksi`, tetapi kandidat menyimpan ID sumber, kode, atribut profil lama, pembuat dan timestamp, sekaligus snapshot identitas saat transaksi. Ini sengaja redundant untuk menjaga dua keadaan historis yang mungkin berbeda.
3. **Pembayaran tunai tetap memiliki `metode_pembayaran`:** nilainya dibatasi ke `tunai` agar kompatibel dengan kontrak bisnis/source.
4. **Kolom nota `ukuran_kertas` dipertahankan** dan dibatasi ke `80mm`.
5. **Kolom `nomor_permintaan` pada audit dipertahankan.** QC-1 menghapusnya karena kosong pada sampel yang diaudit; kandidat tidak menghapus metadata korelasi yang sudah menjadi bagian schema lama.
6. **Koreksi dan rekonsiliasi berulang:** tidak ditempatkan sebagai satu kelompok kolom nullable pada `pembayaran`. Masing-masing kejadian direkam sebagai event di `catatan_aktivitas_pengguna`, dengan FK langsung ke pembayaran dan transaksi, ID pelaku, alasan, waktu, serta JSON sebelum/sesudah. Dengan demikian satu pembayaran dapat mempunyai lebih dari satu catatan rekonsiliasi, dan beberapa catatan koreksi sepanjang rangkaian pembayaran transaksi.
7. **FK audit komposit** memastikan `nomor_pembayaran_terkait` benar-benar milik `nomor_urutan_transaksi_terkait` yang dicatat.
8. Kolom hasil hitung `uang_kembalian_rupiah` dan `penanda_nota_salinan` tetap generated. Laravel harus berhenti mengirim nilainya pada INSERT/UPDATE.

## Sumber data dan batas pemindahan

Backup terbaru milik pengguna dibuat 14 Desember 2026 (`azharilaundry_before_qc1_20261214.sql`, SHA-256 `3579de18ea92655ec1680fce969ff8ed20bdd692ac8e347c5e8bb47c9eb94d02`) dan telah direstore ke `azharilaundry_stage_qc1`. Row count 18 tabel cocok, tetapi itu baru bukti jumlah baris, bukan kesamaan seluruh nilai kolom.

Dump `azharilaundry_lengkap.sql` yang saat ini tersedia di Library berasal dari pemeriksaan terdahulu, bukan backup terbaru 14 Desember. Karena itu, ia tidak dipakai sebagai bukti bahwa pemindahan data terbaru telah diverifikasi. Migrasi data nyata harus menunggu hasil inspeksi read-only dari `azharilaundry_stage_qc1` dan pemetaan seluruh field.

## Larangan operasional

- Jangan jalankan DDL/DML kandidat ini pada `azharilaundry` atau `azharilaundry_stage_qc1`.
- Jangan gunakan `migrate:fresh`, `db:wipe`, atau perintah yang menghapus schema/data.
- Uji hanya dengan database sementara berawalan `azl_uji_qc2_`.
- Jangan menyebut final/lulus sebelum semua uji MySQL, migrasi data, Laravel Feature Test, dan pengujian web selesai.
