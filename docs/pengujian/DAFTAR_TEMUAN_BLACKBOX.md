# Daftar Temuan Pengujian Black Box - Azharilaundry

Daftar ini memuat hambatan pengujian dan ketidaksesuaian dokumentasi yang terverifikasi. Hambatan lingkungan/kredensial bukan bug aplikasi. Tidak ada kegagalan fungsional UI yang terbukti dari empat kasus UI yang tercatat dijalankan.

## FND-001 - Database uji terisolasi tidak tersedia

- **Kategori:** Hambatan lingkungan
- **Cakupan:** Test case yang memerlukan perubahan transaksi, akun, layanan, pembayaran, status, atau nota.
- **Kondisi tercatat:** Catatan pengujian awal menyebut aplikasi terhubung ke MySQL `azharilaundry`; tidak ada database uji terisolasi yang dibuktikan untuk pengujian UI.
- **Dampak:** Tindakan yang dapat mengubah data operasional tidak aman untuk dilakukan dalam kondisi tersebut. Tidak ada perubahan data dilakukan dalam audit dokumentasi ini.
- **Status:** Belum terselesaikan; siapkan database uji terpisah sebelum pengujian tulis.
- **Bukan bug aplikasi.**

## FND-002 - Pernyataan ketersediaan materi PDF keliru

- **Kategori:** Ketidaksesuaian dokumentasi
- **Dokumen terdampak:** Laporan pengujian sebelumnya.
- **Kondisi tercatat sebelumnya:** Materi `405_P12.pdf` disebut belum tersedia; file belum tersedia di workspace ketika pengujian awal dilakukan.
- **Hasil audit:** File kini ditemukan di [`referensi/405_P12.pdf`](referensi/405_P12.pdf) dan telah digunakan untuk menyelaraskan istilah Black Box Testing, EP, BVA, Orthogonal Array Testing, serta format tabel.
- **Dampak:** Acuan metodologi pada laporan lama tidak sesuai keadaan saat audit dokumentasi.
- **Status:** Diperbaiki dalam laporan dan matriks.

## FND-003 - Kredensial uji role tidak tersedia

- **Kategori:** Hambatan kredensial/persetujuan
- **Cakupan:** Login valid Kasir/Admin/Owner dan operasi yang membutuhkan sesi role.
- **Kondisi tercatat:** Akun/kredensial uji yang sah untuk ketiga role tidak tersedia pada pengujian awal. Login valid dengan email dan penerbitan kode pemulihan juga membutuhkan persetujuan khusus.
- **Dampak:** Kasus tersebut tidak dijalankan; statusnya tetap “Terhalang Lingkungan” atau “Memerlukan Persetujuan”, bukan gagal.
- **Status:** Belum terselesaikan; minta akun uji dan persetujuan sesuai kewenangan.
- **Bukan bug aplikasi.**

## FND-004 - Rekapitulasi awal menyatakan tidak ada kasus belum diuji

- **Kategori:** Ketidaksesuaian dokumentasi
- **Kondisi sebelumnya:** Laporan menulis “Belum diuji: 0” meskipun catatan eksekusi menyebut 4 dari 60 dijalankan, 54 terhalang, dan 2 memerlukan persetujuan.
- **Koreksi:** Baseline 60 kasus memiliki 56 kasus belum dijalankan (54 terhalang + 2 persetujuan). Audit memisahkan tiga skenario yang semula tumpang tindih/berbeda tujuan; total akhir menjadi 63, dengan 4 berhasil, 0 gagal, dan 59 belum dijalankan (57 terhalang + 2 persetujuan).
- **Status:** Diperbaiki pada laporan dan matriks; tidak ada UI test yang dijalankan ulang.

## FND-005 - Bukti screenshot tidak seluruhnya membuktikan ID/aksi

- **Kategori:** Ketidaksesuaian/kelengkapan dokumentasi
- **Kondisi:** Ditemukan enam file PNG. `BB-AUTH-001-masuk.png` dan `BB-ROLE-001-rute-layanan-guest.png` merupakan duplikat byte-identik berdasarkan SHA-256 `1C19190A10AFD821F6316CA204C269FCB877BD3B2BB58D3378DFEE865286DCF0`. `BB-AUTH-002-kredensial-invalid.png` menampilkan username dummy `BB_TIDAK_ADA` dan pesan penolakan sehingga lebih relevan dengan BB-AUTH-007 daripada BB-AUTH-002. Kolom password tampak kosong; screenshot tidak membuktikan apakah password pernah dikirim, nilai password, atau keseluruhan proses submit. `BB-AUTH-001-desktop.png` hanya menampilkan hero/halaman awal, bukan form login atau hasil autentikasi.
- **Dampak:** Beberapa screenshot hanya menunjukkan tampilan halaman, bukan hasil tindakan. Bukti visual untuk BB-AUTH-003, BB-AUTH-007, BB-ROLE-001, dan BB-ROLE-003 terbatas atau tidak lengkap: hasil submit form kosong tidak terekam; pesan penolakan tidak membuktikan seluruh input/submit; URL asal `/layanan` dan redirect tidak tampak; dan tidak ada screenshot khusus untuk jalur BB-ROLE-003.
- **Kondisi sensitivitas:** Tidak terlihat password, kode pemulihan, atau data pelanggan; username yang terlihat adalah placeholder `BB_TIDAK_ADA`.
- **Dampak terhadap status eksekusi:** Tidak ada. Catatan sebelumnya tetap menyatakan empat test case UI berhasil; kekurangan screenshot tidak membuktikan test case gagal.
- **Status:** Keterbatasan dan duplikasi dicatat dalam inventaris laporan. File bukti tidak diubah, diganti nama, atau dihapus.

## Kesimpulan Temuan

Tidak ada kegagalan aplikasi yang dapat disimpulkan dari bukti UI yang tersedia. Tiga kategori masalah yang tersisa adalah lingkungan pengujian belum terisolasi, kredensial/persetujuan belum tersedia, dan kelengkapan bukti screenshot terbatas. FND-002 dan FND-004 adalah kesalahan dokumentasi dan sudah diperbaiki.
