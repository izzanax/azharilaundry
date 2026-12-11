# Evaluasi dan Gabungan Dua Rekonstruksi Database Azharilaundry

Tanggal evaluasi: 11 Desember 2026

Repository acuan: izzanax/azharilaundry  
Branch acuan: main  
Commit acuan: 7afe9bde17c49f76a0d38079b5a8cc1e1224211b  
Dokumen kebutuhan utama: docs/project/PRD.md v1.3, docs/project/SYSTEM_DESIGN.md, docs/project/ARCHITECTURE.md, docs/project/AGENT.md

## 1. Keputusan eksekutif

**Jangan mengganti database aktif dengan salah satu hasil ZIP secara langsung. Jangan menggabungkan kedua SQL mentah-mentah.**

Kedua hasil merupakan rancangan alternatif yang mengubah cukup banyak aturan bisnis Azharilaundry. Keduanya menambahkan DP, berat pecahan, lima status pengerjaan, diskon, dan kewajiban mengganti kata sandi yang tidak sesuai dengan baseline PRD v1.3 di repository main.

Kesimpulan gabungan yang disarankan:

1. Gunakan struktur folder Laravel, pendekatan Model, properti $casts, konfigurasi Auth, dan pemisahan Services dari hasil Claude kedua sebagai pola implementasi.
2. Gunakan pemisahan koreksi pembayaran dan rekonsiliasi pembayaran dari hasil Claude pertama sebagai arah desain domain.
3. Ambil hubungan nota-ke-pembayaran dari hasil Claude kedua, tetapi perbaiki integritas relasinya dan cara migrasi nota historis.
4. Pertahankan aturan bisnis PRD v1.3: pembayaran tunai penuh, tanpa DP, tanpa diskon, jumlah/berat bilangan bulat, dan tiga status laundry.
5. Pertahankan pembatalan sebagai tindakan Admin terpisah. Refund harus menjadi kejadian tersendiri dan hanya dicatat ketika uang benar-benar dikembalikan.
6. Pertahankan pelanggan sebagai master yang dapat digunakan kembali, tanpa penggabungan otomatis hanya karena telepon sama.
7. Jangan hapus tabel atau kolom lama sebelum seluruh referensi source code, migration, schema contract, readiness check, laporan, dan test telah dipetakan.

Rekomendasi saya adalah **hybrid re-engineering berbasis kebutuhan produk**, bukan memilih Claude pertama atau kedua secara utuh.

## 2. Cakupan dan inventaris dua ZIP

### ZIP 1 — Claude pertama

Nama unggahan: azharilaundry_rekonstruksi claude pertama.zip

Isi yang terinventarisasi:
- 58 file: 45 PHP, 9 Markdown, 3 SQL, 1 TXT.
- Berisi 18 file migration, 18 Model, tiga contoh Controller, satu Middleware, satu Seeder, tiga berkas SQL, serta laporan audit, desain, ERD, data dictionary, migrasi, test, dan QC.
- Tidak ditemukan file gambar di dalam ZIP.

Berkas SQL utama: azharilaundry_rebuilt.sql  
Berkas pemindahan data: migrasi_data_lama.sql  
Berkas verifikasi data: verifikasi_migrasi.sql

### ZIP 2 — Claude kedua

Nama unggahan: azharilaundry_rekonstruksi.zip

Isi yang terinventarisasi:
- 70 file: 57 PHP, 10 Markdown, 2 SQL, 1 XML.
- Berisi potongan aplikasi Laravel di folder kode/, 13 migration domain ditambah migration infrastruktur Laravel, 14 Model, Services, satu Controller transaksi, Middleware, Seeder layanan awal, enam Feature Test, skrip konkurensi, serta laporan audit, analisis, desain, ERD, data dictionary, perbandingan, migrasi, test, dan QC.
- Tidak ditemukan file gambar di dalam ZIP.

Berkas SQL utama: azharilaundry_rebuilt.sql  
Berkas pemindahan data: kode/scripts/pindahkan_data_lama.sql

**Batas visual:** tidak ada screenshot atau gambar UI pada kedua ZIP. Karena itu, evaluasi ini membandingkan skema, migration, Model, Services, Controller, skrip migrasi, dan test; bukan hasil visual halaman website.

## 3. Baseline GitHub yang digunakan

Kedua laporan menyebut repository yang sama, branch main, dan commit 7afe9bd. Pemeriksaan ulang repository main mengonfirmasi bahwa head main masih berada pada commit:

7afe9bde17c49f76a0d38079b5a8cc1e1224211b

Commit tersebut bertanggal 5 Desember 2026 dan berjudul Harden customer index migration.

Dokumen PRD yang saat ini terdapat pada main adalah versi 1.3, diperbarui 23 November 2026. PRD secara eksplisit menyatakan bahwa keputusan pengguna terbaru mengungguli ketentuan lama yang bertentangan dan bahwa kebutuhan produk tidak otomatis menjadi bukti implementasi selesai.

Dengan demikian, konflik fitur dalam dua ZIP harus dinilai terhadap PRD main ini, bukan hanya terhadap isi laporan audit Claude.

## 4. Aturan produk yang harus mengendalikan database gabungan

Hal-hal berikut adalah baseline produk dari docs/project/PRD.md v1.3:

| Area | Ketentuan proyek | Dampak terhadap rekonstruksi |
|---|---|---|
| Pengguna | Kasir/Karyawan, Admin, Owner | Tiga role saja |
| Pendaftaran | Tidak ada registrasi publik | Akun hanya dibuat melalui mekanisme internal |
| Password | Admin menentukan password awal Kasir; tidak wajib ganti pada login pertama | Jangan menambahkan kolom paksa ganti password |
| Pelanggan | Bisa mencari, membuat, dan memperbarui; telepon sama menimbulkan peringatan dan alasan wajib jika diteruskan | Master pelanggan harus dapat dipakai ulang; jangan auto-merge |
| Transaksi | Satu transaksi dapat mempunyai satu atau beberapa rincian layanan | Pertahankan relasi header-detail |
| Kuantitas | Bilangan bulat positif; berat pecahan tidak diterima | Jangan gunakan DECIMAL untuk kuantitas MVP |
| Pembayaran | Tunai penuh saja | Satu pembayaran efektif per transaksi |
| Status pembayaran | belum_dibayar atau lunas | Jangan menambahkan dp |
| Metode pembayaran | Tunai | Jangan membuat transfer/QRIS/gateway |
| Status laundry | diproses, siap_diambil, sudah_diambil | Jangan mengubah menjadi lima status |
| Diskon | Tidak termasuk ketentuan MVP | Jangan menambahkan diskon tanpa keputusan produk baru |
| Nota | Hanya setelah pembayaran tersimpan dan Lunas | Nota tidak boleh diterbitkan untuk belum bayar atau DP |
| Pembatalan | Aksi Admin terpisah, alasan dan audit wajib | Jangan jadikan status laundry utama atau hard-delete |
| Refund | Dicatat terpisah hanya jika uang benar-benar dikembalikan | Pisahkan catatan pembatalan dan kejadian pengembalian uang |
| Laporan | Tagihan, pembayaran, pembatalan, dan refund harus dibedakan | Jangan menyamakan omzet, uang masuk, dan laba |

Perbedaan di atas bukan preferensi teknis. Ini adalah aturan produk eksplisit yang menjadi sumber kebenaran untuk skema MVP.

## 5. Perbandingan teknis dua hasil

| Aspek | Claude pertama | Claude kedua | Keputusan gabungan |
|---|---|---|---|
| Jumlah tabel SQL | 18 | 21 termasuk tabel sistem Laravel | Jumlah tabel ditentukan oleh kebutuhan, bukan target angka |
| Folder Laravel | models/, controllers/, migrations/ di root paket | kode/app/Models, kode/database/migrations, kode/app/Services | Ambil struktur Laravel standar dari Claude kedua |
| Model | 18 file | 14 file | Kurasi sesuai tabel aktual |
| Properti casting | Menggunakan method casts() | Menggunakan properti protected $casts | Gunakan properti $casts sesuai instruksi proyek |
| Relasi | Foreign key dan owner/local key ditulis eksplisit | Foreign key dan owner/local key ditulis eksplisit | Pertahankan eksplisit pada semua relasi |
| Laravel Auth | Tabel users | Tabel users dan config provider ke Pengguna | Pertahankan Auth provider yang jelas dan diuji |
| Tabel sistem | Tidak menyertakan sessions/cache/jobs | Menyertakan sessions, cache, cache_locks, jobs, job_batches, failed_jobs, migrations pada SQL | Samakan tabel sistem dengan driver .env dan migration resmi |
| Koreksi pembayaran | Tabel terpisah | Kolom koreksi digabung ke bayar_tagihan | Pertahankan riwayat koreksi terpisah |
| Rekonsiliasi | Tabel terpisah | Kolom rekonsiliasi digabung ke bayar_tagihan | Pertahankan catatan rekonsiliasi terpisah |
| Nota | Tidak punya FK pembayaran | Memiliki bayar_tagihan_id | Ambil hubungan pembayaran, lalu tambahkan composite integrity |
| Pembatalan | Tidak ada | Ada batalkan_cucian | Tambahkan sesuai PRD |
| Refund | Tidak ada | Digabung ke baris pembatalan | Pisahkan sebagai kejadian refund |
| Audit | Audit umum dan catat harga/pelanggan khusus | Audit umum berbasis model | Gabungkan audit umum dan histori domain yang memang dibutuhkan |
| Status laundry | Lima status | Lima status | Tolak; gunakan tiga status PRD |
| DP | Schema mendukung, konfigurasi aplikasi menonaktifkan secara default | DP aktif pada service dan test | Tolak untuk MVP |
| Diskon | Ada | Ada | Tolak untuk MVP |
| Berat | DECIMAL | DECIMAL(8,2) | Tolak pecahan untuk MVP |
| Password wajib ganti | Ada | Ada | Tolak karena berlawanan dengan PRD |
| Skrip migrasi data | Ada | Ada | Keduanya perlu diperbaiki sebelum dianggap aman |

### 5.1 Kekuatan Claude pertama

1. Koreksi dan rekonsiliasi disimpan sebagai entitas histori terpisah. Makna bisnisnya berbeda dan dapat mempunyai constraint serta query sendiri.
2. Ada tabel catat_harga_layanan untuk histori perubahan harga/durasi layanan. Ini berguna jika pengguna perlu melihat riwayat tarif per layanan.
3. Ada tabel ubah_data_pelanggan untuk histori perubahan data pelanggan.
4. Konfigurasi izinkan_dp dimatikan secara default. Ini lebih aman daripada membiarkan partial payment aktif tanpa toggle.
5. Skrip migrasi membuat penugasan awal untuk transaksi lama yang belum mempunyai baris penugasan. Langkah ini dapat membantu akses transaksi lama, tetapi identitas penanggung jawab harus diverifikasi sebelum dipakai.
6. Laporan test menyebut 18 migration dijalankan pada MySQL 8.0.46, 35 CHECK, 31 FK, serta 24 test baru dengan 127 assertion.

### 5.2 Kelemahan Claude pertama

1. Model diletakkan pada folder models/ dan migration pada folder migrations/, bukan lokasi standar app/Models dan database/migrations. Folder tersebut perlu dipindahkan atau dimuat melalui mekanisme khusus sebelum php artisan migrate dapat menemukannya secara normal.
2. Seluruh Model memakai method casts(), bukan properti protected $casts yang diminta secara eksplisit.
3. Tabel terbit_nota tidak mempunyai bayar_tagihan_id. Karena itu, temuan kritis nota lama setelah koreksi belum diselesaikan pada tingkat relasi database.
4. Tidak ada pembatalan dan refund, padahal PRD v1.3 memasukkan keduanya.
5. Konfigurasi DP false tidak membuat database menolak DP. Skema tetap menerima nilai dp dan beberapa pembayaran efektif. Jika aplikasi salah konfigurasi atau ada penulisan langsung, model pembayaran bertahap tetap tersedia.
6. Idempotency pada contoh Controller tidak mengikat kunci pada aktor dan fingerprint payload secara kuat. Request dengan kunci sama langsung mengambil transaksi lama tanpa pemeriksaan lengkap kepemilikan dan isi request.
7. Contoh Controller menggunakan float untuk sebagian pemeriksaan kuantitas pasang melalui floor((float) ...). Untuk validasi kuantitas, lebih baik gunakan integer/decimal string tanpa konversi float.
8. Belum ada implementasi pembatalan/refund, UI audit log, Controller rekonsiliasi lengkap, tampilan nota, dashboard, dan laporan pada paket baru.

### 5.3 Kekuatan Claude kedua

1. Struktur paket lebih dekat dengan struktur Laravel: app/Models, app/Services, app/Http/Controllers, database/migrations, routes, config, dan tests.
2. Semua Model memakai protected $table, protected $fillable, dan protected $casts. Relasi menuliskan foreign key dan local/owner key.
3. Tabel sistem Laravel disertakan pada SQL dan migration; migration users juga membuat sessions.
4. Ada service terpisah untuk alur cucian, pembayaran, nota, laporan, dan hak akses.
5. cetak_nota mempunyai bayar_tagihan_id dan hash isi nota. Ini arah perbaikan yang benar untuk membedakan snapshot pembayaran baru dengan salinan lama.
6. Ada layanan pembatalan, laporan yang memisahkan tagihan, uang masuk, dan refund, serta test untuk koreksi, rekonsiliasi, nota, dan pembatalan.
7. Ada skrip uji konkurensi menggunakan beberapa proses PHP. Ini tambahan yang bernilai jika benar-benar dijalankan pada MySQL terisolasi.
8. Laporan test menyebut 31 test dan 300 assertion, termasuk uji skema, service, serta kasus nota setelah koreksi.

### 5.4 Kelemahan Claude kedua

1. Pembayaran DP benar-benar aktif di BayarCucian dan test. Tidak ada pemeriksaan konfigurasi izinkan_dp di service tersebut. Ini tidak sesuai MVP.
2. TerimaCucianController menerima jumlah pecahan, membuat subtotal DECIMAL, serta mengizinkan diskon. Ini tidak sesuai PRD.
3. Alur status lima tahap tidak sesuai tiga status utama.
4. CetakStruk::terbitkan tidak memaksa transaksi Lunas. Test juga secara eksplisit menerbitkan nota belum_bayar. Ini bertentangan dengan FR-REC-01.
5. users.mewajibkan_ganti_sandi bertentangan dengan keputusan bahwa Kasir tidak wajib mengganti password pada login pertama.
6. bayar_tagihan menggabungkan field koreksi dan rekonsiliasi. Ini mengurangi pemisahan histori domain dan membuat beberapa kejadian rekonsiliasi/koreksi tidak bisa direpresentasikan dengan baik.
7. batalkan_cucian menampung jumlah refund, waktu refund, dan penyerah refund pada satu baris pembatalan. Waktu refund otomatis diisi saat aksi pembatalan. Ini tidak cukup untuk membedakan pembatalan pada satu waktu dengan refund yang benar-benar dilakukan pada waktu lain.
8. Refund tidak menunjuk ke pembayaran sumber secara spesifik dan dibatasi hanya satu catatan per transaksi. Ini lemah untuk pelacakan keuangan.
9. Foreign key cetak_nota ke bayar_tagihan tidak memastikan bahwa pembayaran tersebut milik transaksi yang sama. Tanpa composite FK atau validasi transaksi yang sepadan, nota transaksi A dapat secara struktural menunjuk ke pembayaran transaksi B.
10. Rekonsiliasi hanya memeriksa peran penerima sebagai kasir, bukan memastikan akun penerima masih aktif.
11. Peringatan telepon pelanggan yang sama hanya menggunakan boolean konfirmasi; tidak ada alasan wajib yang benar-benar tercatat seperti yang diminta FR-CUS-04.
12. Audit melalui event updated pada Model belum membuktikan semua aksi sensitif tercatat. Event created/deleted, penerbitan kode pemulihan, login gagal, dan seluruh jalur reset perlu dipetakan satu per satu.
13. Skrip migrasi menggabungkan baris koreksi dan rekonsiliasi ke pembayaran dengan LEFT JOIN. Jika ada lebih dari satu catatan pada salah satu relasi, hasil join dapat menggandakan baris pembayaran. Skrip perlu preflight yang membuktikan kardinalitas ini aman.
14. Skrip migrasi mengaitkan nota Lunas lama ke MAX(nomor_pembayaran) yang masih sah. Ini dugaan berdasarkan pembayaran terbaru, bukan bukti pembayaran yang benar-benar menghasilkan snapshot nota lama.
15. Skrip menggunakan ROW_NUMBER() untuk menomori ulang penerbitan nota lama. Nomor terbitan historis sebaiknya tidak diubah secara diam-diam.
16. Paket kode kedua adalah bundle parsial, bukan aplikasi lengkap. Migration plan sendiri menyatakan controller, route, views, login, pemulihan sandi, layanan, akun, dashboard, laporan, dan CSV belum seluruhnya dibuat. Jangan menyalin folder kode/ secara utuh ke repository aktif.
17. bootstrap/app.php dan AppServiceProvider yang disertakan minimal. Menggantikannya dengan file paket dapat menghilangkan alias middleware, pemeriksaan sesi, akun aktif, endpoint /ready, serta pelindung migration khusus yang sudah ada pada main.
18. Model Pengguna memasukkan role, status akun, dan password ke fillable. Ini harus diimbangi validasi/DTO/forceFill yang tegas; jangan pernah mass-assign seluruh request pengguna.

## 6. Temuan penting pada SQL, migration, dan integritas

### 6.1 Nota harus terhubung ke transaksi dan pembayaran yang sama

Claude pertama tidak menyimpan relasi nota-ke-pembayaran.

Claude kedua menyimpan bayar_tagihan_id, tetapi FK biasa hanya memastikan payment ada; tidak memastikan payment tersebut milik terima_cucian_id pada nota.

Rancangan gabungan:
- cetak_nota harus mempunyai terima_cucian_id dan bayar_tagihan_id yang wajib untuk nota Lunas.
- Buat unique key pada pasangan (bayar_tagihan.id, bayar_tagihan.terima_cucian_id).
- Buat composite foreign key dari (cetak_nota.bayar_tagihan_id, cetak_nota.terima_cucian_id) ke pasangan tersebut.
- Snapshot nota menyimpan identitas pembayaran, waktu penerimaan uang, nominal pembayaran, uang diterima, kembalian, rincian layanan, total, identitas pelanggan, dan aktor.
- Cetak ulang atas nota yang sama menggunakan snapshot asli. Pembayaran pengganti setelah koreksi menghasilkan snapshot baru.
- Jangan mengaitkan nota lama ke pembayaran terbaru menggunakan MAX(id) kecuali dapat dibuktikan dari isi snapshot.

### 6.2 Pembayaran MVP

Untuk MVP, pertahankan satu pembayaran penuh tunai yang efektif per transaksi.

Struktur pembayaran perlu menjaga:
- unique idempotency key;
- nominal yang dibayar;
- uang yang diterima;
- kembalian;
- penerima uang (Kasir);
- pencatat;
- waktu penerimaan aktual;
- status catatan sah/dikoreksi;
- satu pembayaran efektif per transaksi.

Generated column + UNIQUE untuk pembayaran efektif adalah pola baik dari database lama dan perlu dipertahankan apabila model pembayaran tetap satu kali lunas.

Koreksi tidak menghapus baris pembayaran lama. Pembayaran yang salah ditandai dikoreksi, tindakan koreksi dicatat terpisah, dan pembayaran pengganti menjadi baris baru. Riwayat lama harus tetap dapat ditelusuri.

### 6.3 Koreksi dan rekonsiliasi tidak boleh asal digabung

Koreksi memperbaiki pencatatan pembayaran yang salah. Rekonsiliasi mencatat atau memeriksa penerimaan uang yang sebenarnya sudah terjadi tetapi belum tercatat dengan benar.

Pertahankan:
- koreksi_pembayaran sebagai histori tindakan koreksi yang menunjuk ke pembayaran sumber;
- rekonsiliasi_pembayaran sebagai catatan pemeriksaan/pencatatan susulan yang mencatat Kasir penerima aktual, Admin pemeriksa, nominal, waktu penerimaan sebenarnya, referensi insiden, alasan, hasil, dan waktu pencatatan.

Jangan menyimpan waktu penerimaan sebenarnya sama dengan waktu admin mencatat jika keduanya berbeda. Jangan menaruh UUID idempotensi pada kolom nomor insiden.

### 6.4 Pembatalan dan refund

Jangan menggabungkan pembatalan dengan refund sebagai satu event.

Rancangan:
- batalkan_transaksi: satu tindakan pembatalan oleh Admin, transaksi yang dibatalkan, alasan, dan waktu.
- kembalikan_uang: satu atau beberapa kejadian pengembalian uang yang benar-benar dilakukan, terhubung ke pembatalan dan bila mungkin ke pembayaran sumber, dengan nominal, penerima/penyerah uang, pencatat, dan waktu aktual.
- Refund tidak boleh melebihi saldo pembayaran yang belum dikembalikan. Pengecekan agregat lintas baris dilakukan di service dalam DB transaction dengan row lock; CHECK biasa tidak cukup untuk menjumlah lintas tabel.
- Pembatalan tidak menghapus transaksi, rincian, pembayaran, atau nota historis.
- Laporan memisahkan tagihan dibatalkan, uang masuk bruto, refund, dan net cash movement.

### 6.5 Audit umum dan histori domain

Pertahankan tabel histori khusus untuk proses yang membutuhkan urutan dan query domain:
- perubahan status;
- perubahan estimasi;
- penugasan Kasir;
- koreksi pembayaran;
- rekonsiliasi;
- refund.

Tambahkan/aktifkan audit umum untuk perubahan layanan/tarif, akun Kasir, pelanggan, perubahan hak akses, pembatalan, koreksi, rekonsiliasi, dan tindakan keamanan yang disetujui.

Audit umum perlu menyimpan pelaku, tindakan, jenis sasaran, ID sasaran, sebelum/sesudah yang sudah disanitasi, alasan, waktu, dan request/correlation ID bila tersedia. Jangan pernah menyimpan password, password hash, kode pemulihan, token, atau secret.

Admin dan Owner harus mempunyai halaman audit read-only sesuai FR-AUD-01. Kedua paket belum membuktikan halaman audit selesai.

### 6.6 Pelanggan dan layanan

Pelanggan adalah master yang dapat dipakai ulang. Satu pelanggan dapat memiliki banyak transaksi. Setiap transaksi tetap menyimpan snapshot nama, telepon, dan alamat saat transaksi dibuat.

Jangan memberi UNIQUE constraint pada nomor telepon pelanggan karena PRD membolehkan peringatan dan alasan saat nomor yang sama dipakai pada profil lain. Jangan auto-merge pelanggan.

Layanan menggunakan penanda aktif/nonaktif. SoftDeletes pada layanan tidak diperlukan jika lifecycle yang disepakati adalah menonaktifkan layanan. Snapshot rincian transaksi tetap dipertahankan sehingga transaksi lama tidak berubah ketika tarif katalog diubah.

### 6.7 Catatan kendala operasional

PRD memasukkan catatan kendala transaksi. Kedua paket belum menunjukkan implementasi lengkap yang dapat menggantikan kebutuhan tersebut.

Tabel audit umum bukan pengganti catatan kendala operasional. Buat catat_kendala_transaksi atau nama setara yang terhubung ke transaksi dan menyimpan isi catatan, aktor, waktu, serta status tindak lanjut bila dibutuhkan.

### 6.8 Tipe data

Rekomendasi untuk MVP:
- Nominal Rupiah: BIGINT UNSIGNED, karena nilai Rupiah disimpan sebagai integer.
- Berat kg: INT UNSIGNED positif.
- Jumlah pasang: INT UNSIGNED positif.
- Status: VARCHAR + CHECK atau pendekatan enum yang didukung dan diuji; status utama hanya nilai PRD.
- Waktu kejadian: DATETIME UTC.
- Tanggal estimasi: DATE.
- Nomor transaksi: VARCHAR/CHAR + UNIQUE.
- Snapshot: JSON bila struktur memang perlu fleksibel, tetapi tetap uji kompatibilitas dan bentuk data.

Kedua paket memakai DECIMAL(15,2) atau DECIMAL(12,2) untuk nilai uang dan DECIMAL untuk jumlah. Ini tidak selaras dengan PRD integer Rupiah dan kuantitas bilangan bulat.

Tambahan penting: MySQL mendepresiasi atribut UNSIGNED untuk DECIMAL/FLOAT/DOUBLE sejak 8.0.17. Jika kelak aplikasi benar-benar memerlukan nilai pecahan, gunakan DECIMAL bertanda dengan CHECK >= 0, bukan DECIMAL UNSIGNED. Referensi: https://dev.mysql.com/doc/refman/8.0/en/numeric-type-syntax.html

## 7. Struktur tabel gabungan yang direkomendasikan

Ini adalah daftar entitas target konseptual, bukan DDL final. Nama operasional dapat mengikuti kamus penamaan yang disepakati, sementara tabel autentikasi dan kolom standar Laravel tetap dipertahankan.

| Entitas target | Tujuan |
|---|---|
| users | Akun Kasir, Admin, Owner dan autentikasi Laravel |
| pulihkan_sandi_kasir | Kode pemulihan sekali pakai |
| daftar_pelanggan | Master pelanggan yang dapat dipakai ulang |
| pilih_layanan | Katalog layanan, tarif, satuan, durasi, status aktif |
| terima_cucian | Header transaksi, pembuat, pelanggan, nomor, waktu, status, total, idempotency, snapshot pelanggan |
| rinci_cucian | Satu atau beberapa rincian layanan dengan snapshot tarif/satuan/durasi dan kuantitas integer |
| urutkan_nomor_transaksi | Penghitung nomor harian dengan locking |
| bayar_tagihan | Pembayaran tunai penuh dan status sah/dikoreksi |
| koreksi_pembayaran | Histori koreksi pembayaran |
| rekonsiliasi_pembayaran | Histori rekonsiliasi/catatan susulan |
| cetak_nota | Snapshot nota yang terikat transaksi dan pembayaran |
| ubah_status_cucian | Histori tiga status utama |
| ubah_estimasi_cucian | Histori perubahan estimasi |
| tugaskan_kasir | Histori penugasan; satu penugasan aktif bila aturan tersebut tetap dipakai |
| catat_kendala_transaksi | Catatan kendala operasional sesuai PRD |
| batalkan_transaksi | Aksi pembatalan Admin |
| kembalikan_uang | Satu atau lebih kejadian refund yang benar-benar terjadi |
| catat_aktivitas | Audit umum lintas fitur |

Jumlah tabel tidak dijadikan target. Setiap tabel harus mempunyai fungsi, penanggung jawab data, alur penulisan, dan query pemakai yang jelas.

Tabel sistem sessions/cache/jobs/failed_jobs/job_batches hanya perlu ada bila driver yang dipakai memang database. Jika disertakan, pakai nama standar Laravel dan migration resmi. Jangan menyertakan tabel sistem yang tidak cocok dengan konfigurasi runtime, dan jangan menghapusnya jika konfigurasi menggunakannya.

Tabel aturan_ubah_status tidak diperlukan untuk tiga status tetap yang sederhana kecuali transisi status memang harus dapat diubah sebagai konfigurasi bisnis tanpa deployment. Untuk MVP, aturan transisi dapat berada pada service/Policy yang diuji.

Tabel khusus catat_harga_layanan boleh dipilih bila dibutuhkan halaman histori tarif per layanan. Jika hanya perlu audit sebelum/sesudah, audit umum cukup; jangan menggandakan sumber kebenaran tanpa query yang memerlukan tabel khusus.

## 8. Penamaan dan implementasi Laravel

Paket kedua lebih siap dijadikan pola struktur kode, tetapi jangan salin seluruh folder kode/ ke aplikasi utama.

Gunakan:
- app/Models;
- app/Services;
- app/Http/Controllers;
- app/Policies atau Gate;
- database/migrations;
- database/seeders;
- routes/web.php;
- config;
- tests/Feature.

Setiap Model mendefinisikan protected $table, protected $fillable, dan protected $casts. Relasi hasMany/hasOne menggunakan foreign key dan local key secara eksplisit; belongsTo menggunakan foreign key dan owner key. Jangan mengira semua relasi mempunyai parameter bernama owner_key.

Setiap migration menyebut tabel dan kolom tujuan FK secara eksplisit. Migration harus memperbarui seluruh artefak proyek:
- schema baseline;
- schema contract;
- daftar migration resmi;
- readiness /ready;
- command migration khusus;
- seeders;
- tests.

Jangan mengganti bootstrap/app.php atau AppServiceProvider secara utuh dari bundle kedua. File dalam paket itu minimal dan dapat menghilangkan proteksi migration, alias middleware, validasi sesi, akun aktif, dan readiness check dari main.

### Penamaan kata kerja Bahasa Indonesia

Gunakan bentuk operasional Bahasa Indonesia secara konsisten pada tabel domain sebagaimana tujuan prompt rekonstruksi. Namun, jangan mengganti:
- users;
- sessions, cache, jobs dan tabel sistem Laravel yang digunakan;
- id, created_at, updated_at, deleted_at;
- password, email, remember_token dan kolom sistem yang dibutuhkan framework.

Nama field harus tetap mudah dibaca dan tidak menimbulkan ambiguitas. Buat data dictionary dan mapping lama-ke-baru sebelum mengubah nama apa pun. Nama method/controller menggunakan PascalCase/verb phrase yang sesuai PSR-4.

Jangan menggunakan SoftDeletes pada pembayaran, nota historis, histori, audit, atau transaksi. Pengguna dinonaktifkan, layanan dinonaktifkan, dan transaksi keuangan dipertahankan.

## 9. Pemetaan masalah penting yang harus diperbaiki sebelum SQL final

| Temuan | Claude pertama | Claude kedua | Tindakan gabungan |
|---|---|---|---|
| Nota setelah pembayaran dikoreksi | Tidak menyimpan payment FK | Payment FK ada, tetapi migrasi nota lama menebak MAX(payment id) | Tambahkan relasi komposit; perbaiki pemetaan histori |
| Migration kehilangan CHECK | Membuat 35 CHECK pada paket baru | Membuat 30 CHECK pada paket baru | Port semua CHECK yang diperlukan ke baseline dan schema contract; verifikasi 8.0.30 |
| Koreksi | Tabel terpisah | Kolom pada payment | Tabel event terpisah |
| Rekonsiliasi | Tabel terpisah | Kolom pada payment | Tabel event terpisah |
| Refund | Tidak ada | Field di pembatalan | Tabel refund terpisah |
| Status | Lima status | Lima status | Tiga status PRD |
| DP | Toggle default false tetapi skema mendukung | DP aktif | Tidak ada DP pada skema MVP |
| Kuantitas | DECIMAL | DECIMAL | Integer positif |
| Diskon | Ada | Ada | Tidak ada pada MVP |
| Password wajib ganti | Ada | Ada | Tidak ada pada baseline saat ini |
| Pelanggan | Master | Master | Master, tanpa auto-merge; alasan telepon sama wajib dicatat |
| Catatan kendala | Tidak terimplementasi | Tidak menjadi domain note yang lengkap | Tambah tabel dan UI catatan kendala |
| Audit log | Audit dan tabel sejarah, tetapi UI tidak lengkap | Audit event Model, tetapi coverage/UI tidak terbukti | Service audit bersama + event domain + halaman baca Admin/Owner |
| Data migration | Mempertahankan sebagian besar snapshot | Menormalkan beberapa data, tetapi mengubah urutan nota dan menebak payment link | Pertahankan ID dan bukti; semua transformasi harus eksplisit dan dapat direkonsiliasi |

## 10. Pemeriksaan test dan bukti

### 10.1 Klaim hasil dari Claude pertama

Laporan test Claude pertama menyatakan:
- 18 migration pada MySQL 8.0.46 berhasil;
- SQL dan migration identik berdasarkan pemeriksaan metadata;
- pemindahan 18 transaksi, 29 rincian, 15 pembayaran, 6 nota, 13 riwayat status, dan akun berhasil;
- 24 test baru dengan 127 assertion lulus pada MySQL;
- beberapa fitur penting seperti login, koreksi, rekonsiliasi, nota, dashboard, laporan, dan test beban nyata belum diuji pada aplikasi baru.

### 10.2 Klaim hasil dari Claude kedua

Laporan test Claude kedua menyatakan:
- migration/rollback/migrate ulang dan SQL-migration comparison lulus;
- 31 test dengan 300 assertion lulus;
- test koreksi, rekonsiliasi, refund, status, nota, dan service laporan lulus;
- konkurensi transaksi, klik ganda, dan pembayaran diuji melalui beberapa proses PHP;
- autentikasi penuh, halaman login, pemulihan kata sandi, seluruh view, dashboard visual/CSV, dan test lama pada database baru belum diuji;
- MySQL 8.0.30 dan Railway belum diuji.

### 10.3 Verifikasi tambahan yang saya lakukan terhadap isi ZIP

- PHP lint pada 45 file PHP di ZIP pertama: tidak ditemukan kesalahan sintaks.
- PHP lint pada 57 file PHP di ZIP kedua: tidak ditemukan kesalahan sintaks.
- Pemeriksaan ini dilakukan menggunakan PHP 8.4.24 dan hanya membuktikan sintaks PHP; bukan runtime Laravel atau kompatibilitas MySQL.
- Lingkungan pemeriksaan ini tidak menyediakan MySQL CLI/Server, sehingga DDL dan data migration tidak saya jalankan ulang pada sesi ini.
- Saya tidak menjalankan ulang 24 atau 31 test yang dilaporkan oleh kedua Claude.
- Saya tidak menyatakan klaim test Claude sebagai hasil pengujian independen saya.

Tes akhir yang diperlukan:
1. Jalankan semua migration pada MySQL 8.0.30 yang sama dengan Laragon.
2. Bandingkan INFORMATION_SCHEMA database hasil migration dengan SQL.
3. Jalankan seluruh test Feature Laravel pada MySQL, bukan hanya SQLite.
4. Uji proses pembayaran, koreksi, dan nota setelah koreksi.
5. Uji pengambilan uang dan refund dengan waktu yang berbeda.
6. Uji dua Kasir bersamaan untuk nomor transaksi dan pembayaran.
7. Uji transaksi multi-rincian serta status yang sudah selesai.
8. Uji hak akses setiap role terhadap detail, nota, laporan, penugasan, dan tindakan Admin.
9. Uji backup/restore dan pemindahan data.
10. Uji UI dengan browser dan cetak nota aktual.

## 11. Rencana data migration yang aman

Tidak boleh langsung menjalankan kedua skrip migrasi terhadap database utama.

Skrip migrasi gabungan harus:
1. Mewajibkan sumber berupa backup database lama yang telah direstore ke database staging.
2. Memastikan database tujuan kosong dan sesuai skema.
3. Mempertahankan ID lama agar FK historis tetap benar.
4. Mempertahankan nomor transaksi dan idempotency key.
5. Mempertahankan seluruh rincian multi-layanan.
6. Mempertahankan status laundry lama tiga nilai, bukan memetakan menjadi lima status.
7. Mempertahankan nominal Rupiah sebagai integer.
8. Memindahkan histori pembayaran, koreksi, rekonsiliasi, nota, status, estimasi, dan penugasan secara terpisah.
9. Tidak menggabungkan pelanggan otomatis.
10. Tidak membuang nomor telepon lama yang tidak valid tanpa jejak. Data lama dapat dipertahankan di staging/quarantine atau disimpan sebagai nilai historis, sementara validasi aplikasi baru menolak input tidak sah.
11. Mempertahankan isi JSON nota lama persis. Jangan mengganti nomor terbitan historis.
12. Tidak menebak relasi nota ke payment hanya dari MAX(id). Jika pembayaran sumber tidak dapat diidentifikasi secara pasti, tandai sebagai relasi historis belum terverifikasi dan simpan snapshot asli.
13. Mengklasifikasikan zona waktu per kolom sebelum melakukan konversi. Jangan menambah atau mengurangi tujuh jam secara massal.
14. Menghasilkan laporan row count, jumlah dan total uang, orphan records, snapshot, status, serta ID yang tidak terpetakan.
15. Menolak commit migrasi jika ada selisih tak terjelaskan.

Skrip pemindahan harus bersifat dapat diaudit, menggunakan transaksi yang sesuai, dan tidak boleh dijalankan dua kali pada tujuan yang sama tanpa prosedur reset yang disengaja.

## 12. Urutan implementasi hybrid

| Tahap | Pekerjaan | Syarat selesai |
|---|---|---|
| 1 | Kunci keputusan produk dari PRD v1.3 | DP, diskon, pecahan, status lima tahap, dan forced password change tidak muncul di schema MVP |
| 2 | Finalisasi ERD dan data dictionary | Seluruh fitur mempunyai sumber data dan relasi jelas |
| 3 | Finalisasi DDL MySQL | CHECK, FK, UNIQUE, index, generated column sesuai MySQL 8.0.30 |
| 4 | Migration Laravel | SQL dan migration menghasilkan skema identik |
| 5 | Model Eloquent | $table, $fillable, $casts, casts, key, relation, soft delete sesuai kebijakan |
| 6 | Rebuild service pembayaran dan nota | K1 fixed; satu pembayaran efektif; nota terhubung payment |
| 7 | Porting fitur dan policy | Route/Controller/View/Policy/report mengacu pada skema baru |
| 8 | Audit, koreksi, rekonsiliasi, pembatalan, refund | Event tersimpan dan dapat dibaca; laporan konsisten |
| 9 | Data migration staging | Seluruh data lama dipetakan tanpa kehilangan historis |
| 10 | MySQL 8.0.30, concurrency, UI, backup/restore QC | Seluruh test wajib lulus sebelum cutover |

## 13. Keputusan akhir atas dua ZIP

**Gunakan Claude kedua sebagai basis struktur Laravel, bukan sebagai basis aturan bisnis dan SQL final.**

Ambil dari Claude kedua:
- lokasi folder standar Laravel;
- properti $casts;
- Model dan relasi eksplisit;
- pemisahan Services;
- pola transaksi database dan penguncian baris;
- awal hubungan nota ke pembayaran;
- pemisahan laporan tagihan dan uang masuk;
- seeder katalog layanan yang dicocokkan dengan enam layanan PRD.

Ambil dari Claude pertama:
- pemisahan tabel koreksi dan rekonsiliasi;
- histori harga layanan jika memang diperlukan oleh alur audit;
- pemisahan histori pelanggan apabila dibutuhkan sebagai timeline khusus;
- pengaman DP tidak aktif sebagai konsep, tetapi lebih baik hilangkan DP dari skema MVP sama sekali;
- penugasan awal hanya setelah identitas Kasir penanggung jawab transaksi lama dipastikan.

Tolak dari keduanya untuk MVP:
- lima status laundry;
- pembayaran DP;
- pembayaran parsial;
- diskon;
- berat pecahan;
- forced password change;
- nota sebelum Lunas;
- struktur data refund yang tidak dapat ditelusuri sebagai kejadian terpisah.

**Jangan langsung merge kode atau SQL dari kedua ZIP ke main.** Kedua hasil adalah rekonstruksi terpisah dan paket kedua sendiri menyatakan integrasi ke aplikasi penuh belum selesai. Perubahan berikutnya harus dibuat dalam branch kerja dan diuji terhadap source code, migration baseline, schema contract, routes, controllers, views, dan seluruh test Azharilaundry.

## 14. Kesimpulan

Dua hasil Claude sama-sama memberikan ide yang bernilai, tetapi keduanya mengembangkan sistem yang lebih luas daripada MVP Azharilaundry yang saat ini ditetapkan.

Claude pertama lebih baik dalam pemisahan histori koreksi dan rekonsiliasi, sementara Claude kedua lebih baik dalam struktur bundel Laravel, eksplisitnya Model, services, dan relasi nota ke pembayaran. Namun kedua hasil mengubah aturan bisnis yang telah ditetapkan dan belum membuktikan integrasi lengkap dengan website yang sekarang.

Database gabungan yang tepat bukan hasil penjumlahan tabel dua ZIP. Ia harus menjadi desain ketiga yang:
- mengikuti PRD main;
- mengambil struktur kode terbaik dari Claude kedua;
- mengambil pemisahan event keuangan dari Claude pertama;
- memperbaiki hubungan nota dan pembayaran;
- memisahkan pembatalan dan refund;
- menambahkan catatan kendala operasional;
- menjaga data historis;
- dan baru dinyatakan siap setelah migration, SQL, aplikasi, MySQL 8.0.30, laporan, dan test cocok.

**Status dokumen ini: rekomendasi desain untuk review. Belum merupakan persetujuan DDL final, belum mengubah source code aplikasi, dan belum mengubah database.**
