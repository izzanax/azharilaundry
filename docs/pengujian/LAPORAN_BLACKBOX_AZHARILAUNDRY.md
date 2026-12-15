# Laporan Pengujian Black Box - Azharilaundry

## A. Identitas Pengujian

| Item | Nilai |
|---|---|
| Nama sistem | Azharilaundry |
| Versi/commit yang diuji | `7afe9bd 2026-12-05 11:25:15 +07:00` - Harden customer index migration |
| Branch | `main` |
| Tanggal pengujian | 8 Desember 2026 |
| Penguji | Copilot / AI QA |
| Lingkungan pengujian | Laragon, Windows, PHP 8.3.16 |
| Browser | Electron/Chromium 150 melalui VS Code/Copilot, Windows 10/11 64-bit |
| URL website | `http://azharilaundry.test` |
| Database aktif yang tercatat saat pengujian awal | MySQL `azharilaundry`; tidak diubah dalam audit ini |

## B. Tujuan Pengujian

Menilai kesesuaian fungsi Azharilaundry terhadap kebutuhan yang terdokumentasi dan mengidentifikasi kesalahan melalui pengujian otomatis pendukung serta pengujian Black Box melalui antarmuka, bila lingkungan aman tersedia.

## C. Ruang Lingkup

Modul yang dipetakan: autentikasi dan sesi, hak akses, layanan, pelanggan dan transaksi, pembayaran tunai, status laundry dan penugasan, nota, dashboard dan laporan, profil kata sandi, serta pemulihan kata sandi Kasir. Status eksekusi tetap mengikuti catatan pengujian sebelumnya. Audit screenshot hanya menilai kekuatan bukti visual dan tidak menjalankan ulang test case. Empat test case UI tetap tercatat berhasil berdasarkan catatan tersebut, tetapi screenshot yang tersedia belum cukup untuk membuktikan seluruh langkah dan hasil pengujian secara independen.

Materi dosen ditemukan pada [`referensi/405_P12.pdf`](referensi/405_P12.pdf) dan digunakan untuk menyelaraskan istilah serta format dokumentasi. Catatan pengujian awal menyebut database aktif MySQL `azharilaundry`; karena tidak tersedia database uji terisolasi dan akun uji berotorisasi, tindakan yang dapat mengubah data operasional tidak dilakukan.

## D. Metode Pengujian

- **Black Box Testing** (disebut juga pengujian perilaku dalam materi): menilai fungsi dari kondisi input dan hasil yang tampak, bukan mengklaim pemeriksaan struktur internal.
- **Equivalence Partitioning (Partisi Kesetaraan/EP):** mengelompokkan input ke kelas valid dan tidak valid.
- **Boundary Value Analysis (Analisis Nilai Batas/BVA):** melengkapi EP dengan nilai pada dan di sekitar batas input.
- **Metode Pengujian Berbasis Grafik (GT):** memodelkan objek dan hubungan/alur antarobjek.
- **Orthogonal Array Testing (Pengujian Larik Ortogonal/OAT):** materi menyebut teknik ini untuk domain input yang relatif kecil tetapi terlalu besar untuk diuji lengkap. Teknik ini dipelajari sebagai acuan, tetapi tidak diklaim diterapkan pada test case karena matriks ini tidak menetapkan faktor, level, dan susunan array ortogonal secara eksplisit.

Istilah dan prinsip di atas berasal dari PDF. Hasil suite PHP/JavaScript dan build Vite dicatat terpisah sebagai pemeriksaan otomatis pendukung, bukan sebagai hasil Black Box UI dan bukan sebagai teknik yang diklaim berasal dari PDF.

### Contoh Penerapan Graph-Based Testing pada Alur Status Laundry

Metode Pengujian Berbasis Grafik (Graph-Based Testing) digunakan untuk memetakan hubungan antarstatus dan alur perubahan status laundry. Mengacu pada materi pengujian perangkat lunak, objek direpresentasikan sebagai node berbentuk lingkaran, sedangkan hubungan antarobjek direpresentasikan menggunakan anak panah.

Pada Azharilaundry, node terdiri dari tiga status utama: Diproses, Siap Diambil, dan Sudah Diambil. Hubungan normal antarstatus mengikuti urutan proses laundry, yaitu Diproses menuju Siap Diambil, kemudian Siap Diambil menuju Sudah Diambil.

Pengujian juga memperhatikan hubungan khusus berupa perpindahan yang melompati urutan atau kembali ke status sebelumnya. Perpindahan tersebut harus memenuhi ketentuan alasan dan kewenangan yang berlaku. Perubahan menuju Sudah Diambil juga harus memperhatikan kondisi pembayaran: transaksi harus berstatus Lunas.

Pemetaan grafik ini menjadi dasar penyusunan skenario BB-STATUS-001 sampai BB-STATUS-008, yang mencakup perpindahan status normal dan khusus, validasi pembayaran, penugasan, estimasi, serta pembatasan hak akses berdasarkan peran pengguna.

Penerapan metode ini pada laporan merupakan pemetaan alur dan dasar perancangan test case. Pemetaan tersebut tidak berarti seluruh hubungan dan skenario telah berhasil diuji secara langsung melalui antarmuka aplikasi.

## E. Data dan Skenario Uji

Pengujian harus menggunakan akun fiktif untuk Kasir, Admin, dan Owner, serta data pelanggan/transaksi sintetis pada database pengujian terpisah. Password dan kode rahasia tidak dicatat pada laporan. Kondisi aman yang belum terpenuhi: `DB_DATABASE` harus `azharilaundry_uji` atau database pengujian lain yang disiapkan secara eksplisit.

## F. Tabel Hasil Pengujian

Format tabel hasil mengikuti materi dan diseragamkan sesuai kolom yang diminta: `No. | Test Case | Hasil yang Diharapkan | Hasil yang Diperoleh | Ket`. Isi hasil yang diperoleh hanya menyatakan perilaku yang tercatat; kasus yang tidak dijalankan dinyatakan belum memiliki hasil UI.

### Autentikasi dan Hak Akses

| No. | Test Case | Hasil yang Diharapkan | Hasil yang Diperoleh | Ket |
|---|---|---|---|---|
| BB-AUTH-001 | Login username valid/password valid. | Sesi dibuat, regenerasi sesi, redirect ke dashboard sesuai role. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-AUTH-002 | Login email valid/password valid. | Login berhasil untuk akun dengan email yang unik. | Tidak dijalankan karena kredensial akun email utama tidak tersedia. | Memerlukan Persetujuan |
| BB-AUTH-003 | Username atau password kosong. | Validasi ditampilkan dan tidak ada login. | Tombol ditekan pada form kosong; browser mempertahankan halaman dan mencegah navigasi. | Berhasil |
| BB-AUTH-007 | Kredensial identitas tidak terdaftar/password palsu. | Ditolak dengan pesan profesional tanpa mengungkap akun. | Catatan eksekusi menyebut pesan "Nama pengguna atau kata sandi tidak sesuai." terlihat setelah identitas dummy dikirim. Screenshot menampilkan username `BB_TIDAK_ADA`, pesan penolakan, dan kolom kata sandi yang tampak kosong; gambar tidak membuktikan apakah password pernah dikirim, nilai password, atau keseluruhan proses submit. | Berhasil |
| BB-AUTH-004 | Akun nonaktif. | Ditolak dan tidak masuk ke halaman terlindungi. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-AUTH-005 | Identitas/username ambigu. | Permintaan login ditolak tanpa membocorkan akun. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-AUTH-006 | Lima percobaan login salah. | Batas percobaan/throttle aktif dan percobaan selanjutnya ditolak sementara. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-ROLE-001 | Guest mengakses `/layanan`. | Rute terlindungi dialihkan ke login. | Browser dialihkan dari `/layanan` ke `/masuk`; data tidak ditampilkan. | Berhasil |
| BB-ROLE-002 | Kasir mengakses rute khusus Admin. | Permintaan ditolak oleh pemeriksaan role dan data/aksi Admin tidak terbuka. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-ROLE-003 | Guest mengakses rute terlindungi `/transaksi`, `/laporan`, dan `/admin/pengguna`. | Ketiga rute dialihkan ke login tanpa menampilkan data terlindungi. | Catatan UI menyebut `/transaksi`, `/laporan`, dan `/admin/pengguna` dialihkan ke `/masuk`. | Berhasil |
| BB-ROLE-004 | Owner membaca laporan global. | Laporan dapat dibaca; Owner tidak memiliki aksi perubahan data laporan. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-ROLE-005 | Logout/perubahan kata sandi dan sesi lama. | Sesi lama tidak dapat mengakses halaman terlindungi setelah logout atau perubahan kata sandi yang mencabut sesi. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-ROLE-006 | Owner mencoba perubahan data umum. | Perubahan transaksi, layanan, atau akun umum ditolak; pengecualian penerbitan kode pemulihan Kasir khusus tidak termasuk skenario ini. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-ROLE-007 | Admin mencoba menetapkan role Owner melalui form akun Kasir. | Validasi menolak role selain Kasir dan tidak membuat/mengubah akun menjadi Owner. | Tidak diamati melalui UI. | Terhalang Lingkungan |

### Layanan

| No. | Test Case | Hasil yang Diharapkan | Hasil yang Diperoleh | Ket |
|---|---|---|---|---|
| BB-LAYANAN-001 | Daftar layanan oleh Admin/Kasir/Owner. | Tampilan sesuai hak role dan layanan aktif/nonaktif. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-LAYANAN-002 | Nama layanan kosong/duplikat. | Ditolak dengan pesan jelas. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-LAYANAN-003 | Tarif 0, negatif, dan pecahan. | Dibatasi oleh aturan validasi yang tersedia. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-LAYANAN-004 | Estimasi 0 dan negatif. | Ditolak. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-LAYANAN-005 | Aktivasi/penonaktifan layanan. | Status berubah hanya oleh Admin dan memengaruhi form transaksi. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-LAYANAN-006 | Penghapusan layanan digunakan/tidak digunakan. | Layanan digunakan dalam transaksi tidak dihapus sembarangan. | Tidak diamati melalui UI. | Terhalang Lingkungan |

### Transaksi dan Pelanggan

| No. | Test Case | Hasil yang Diharapkan | Hasil yang Diperoleh | Ket |
|---|---|---|---|---|
| BB-TRANSAKSI-001 | Nama, telepon, atau alamat kosong. | Penyimpanan ditolak dan kolom lain dipertahankan. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-TRANSAKSI-002 | Telepon dengan angka, nol depan, huruf, atau karakter khusus. | Hanya angka ASCII diterima. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-TRANSAKSI-003 | Transaksi tanpa rincian. | Tidak masuk dialog konfirmasi dan tidak tersimpan. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-TRANSAKSI-004 | Kuantitas 0, negatif, pecahan, dan batas minimum/maksimum. | Kuantitas harus integer 1 sampai 4.294.967.295; nilai di luar batas, nol, negatif, atau pecahan ditolak. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-TRANSAKSI-005 | Multi-rincian dan perhitungan total. | Subtotal dan total dihitung ulang di server dan disimpan sebagai snapshot. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-TRANSAKSI-006 | Klik ganda dan submit berulang. | Tetap satu pelanggan dan satu transaksi untuk kunci idempotensi yang sama. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-TRANSAKSI-007 | Dua transaksi dibuat bersamaan. | Nomor transaksi harian unik dan berurutan. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-TRANSAKSI-008 | Pelanggan dengan nama/telepon sama. | Tidak digabung otomatis menjadi satu profil. | Tidak diamati melalui UI. | Terhalang Lingkungan |

### Pembayaran

| No. | Test Case | Hasil yang Diharapkan | Hasil yang Diperoleh | Ket |
|---|---|---|---|---|
| BB-BAYAR-001 | Uang pas. | Status lunas, kembalian nol, penerima/pencatat tercatat. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-BAYAR-002 | Uang lebih. | Kembalian dihitung server. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-BAYAR-003 | Uang kurang. | Ditolak dan status tetap belum dibayar. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-BAYAR-004 | Nol, negatif, kosong, atau bukan angka. | Ditolak tanpa membuat catatan pembayaran. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-BAYAR-005 | Submit pembayaran berulang. | Tidak ada pembayaran ganda. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-BAYAR-006 | Rekonsiliasi pembayaran susulan oleh Admin. | Data penerima, nominal, referensi insiden, alasan, dan hasil pemeriksaan wajib; nominal tidak kurang dari tagihan; pencatatan/pengaitan pembayaran dan audit rekonsiliasi konsisten. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-BAYAR-007 | Akses pembayaran oleh role selain Kasir. | Owner, Admin, dan Guest ditolak sesuai rute. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-BAYAR-008 | Gangguan koneksi pada commit. | Hasil tidak pasti ditangani dan pelanggan tidak diminta bayar dua kali. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-BAYAR-009 | Koreksi pembayaran oleh Admin pada transaksi sudah diambil. | Alasan wajib; catatan pembayaran ditandai dikoreksi, status pembayaran kembali belum dibayar, audit alasan tersimpan, dan status laundry tetap sudah diambil. | Tidak diamati melalui UI. | Terhalang Lingkungan |

### Status dan Penugasan

| No. | Test Case | Hasil yang Diharapkan | Hasil yang Diperoleh | Ket |
|---|---|---|---|---|
| BB-STATUS-001 | Maju satu tahap. | Status berubah tanpa alasan. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-STATUS-002 | Melompati atau mundur. | Alasan wajib dan perubahan tercatat. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-STATUS-003 | Pengambilan belum lunas. | Ditolak. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-STATUS-004 | Pengambilan lunas. | Berstatus sudah diambil dan waktu pengambilan tercatat. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-STATUS-005 | Kasir tanpa/di luar penugasan mengubah status. | Ditolak. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-STATUS-006 | Admin menugaskan, mengganti, dan mencabut penugasan. | Satu penugasan aktif dan histori tercatat. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-STATUS-007 | Perubahan estimasi berdasarkan role dan kunci. | Kasir pembuat boleh mengubah sebelum terkunci dan ditolak setelah terkunci; Admin boleh mengubah dengan alasan wajib termasuk setelah terkunci; Kasir yang hanya ditugaskan tetapi bukan pembuat ditolak. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-STATUS-008 | Owner mengubah status atau estimasi. | Ditolak sebagai akses read-only. | Tidak diamati melalui UI. | Terhalang Lingkungan |

### Nota

| No. | Test Case | Hasil yang Diharapkan | Hasil yang Diperoleh | Ket |
|---|---|---|---|---|
| BB-NOTA-001 | Pratinjau nota. | Tidak membuat penerbitan, counter, atau mengunci estimasi. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-NOTA-002 | Penerbitan asli belum dibayar. | Original, snapshot, counter, dan kunci estimasi terbentuk. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-NOTA-003 | Penerbitan ulang. | Diberi label salinan dan historis tetap konsisten. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-NOTA-004 | Nota lunas/belum lunas. | Isi pembayaran sesuai status dan alamat tidak dicetak. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-NOTA-005 | Akses nota lintas role. | Sesuai kewenangan transaksi dan role. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-NOTA-006 | Penerbitan nota 80 mm lalu dialog cetak dibatalkan. | Penerbitan, snapshot, nomor/counter, dan penguncian estimasi yang sudah tersimpan tidak dibatalkan oleh cancel pada dialog cetak browser. | Tidak diamati melalui UI. | Terhalang Lingkungan |

### Dashboard dan Laporan

| No. | Test Case | Hasil yang Diharapkan | Hasil yang Diperoleh | Ket |
|---|---|---|---|---|
| BB-LAPORAN-001 | Dashboard tanpa transaksi. | Empty state jelas dan tidak ada pembagian nol yang menyesatkan. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-LAPORAN-002 | Filter tanggal valid dan invalid. | Jakarta dipakai untuk transaksi; batas tanggal tervalidasi. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-LAPORAN-003 | Filter status dan layanan tunggal. | Hanya data sesuai filter ditampilkan. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-LAPORAN-004 | Filter beberapa layanan. | Transaksi unik dihitung sekali; subtotal detail terpisah dari total transaksi. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-LAPORAN-005 | Ekspor CSV. | UTF-8 BOM, header Indonesia, format tanggal/nominal aman. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-LAPORAN-006 | Dashboard Kasir untuk cakupan pribadi. | Hanya transaksi pembuat atau pernah ditugaskan ditampilkan. | Tidak diamati melalui UI. | Terhalang Lingkungan |

### Profil dan Pemulihan Kata Sandi

| No. | Test Case | Hasil yang Diharapkan | Hasil yang Diperoleh | Ket |
|---|---|---|---|---|
| BB-PROFIL-001 | Mengubah email format valid/invalid/duplikat. | Hanya format valid dan unik yang diterima. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-PROFIL-002 | Mengubah password. | Password lama benar diperlukan dan password baru memenuhi batas aman. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-PROFIL-003 | Konfirmasi password tidak cocok. | Ditolak dan sesi lama/baru tidak salah perilaku. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-RESET-001 | Admin/Owner menerbitkan kode. | Kode sekali pakai, alasan wajib, target aktif, penerbit tercatat. | Halaman `/reset-kasir` dapat dibuka; penerbitan kode tidak dilakukan tanpa akun uji. | Memerlukan Persetujuan |
| BB-RESET-002 | Kode salah/kelima percobaan/kedaluarsa. | Ditolak dan kode dibatalkan sesuai aturan. | Tidak diamati melalui UI. | Terhalang Lingkungan |
| BB-RESET-003 | Kode lama setelah penerbitan baru/digunakan. | Tidak dapat dipakai ulang. | Tidak diamati melalui UI. | Terhalang Lingkungan |

## G. Rekapitulasi

| Status | Jumlah |
|---|---:|
| Rencana Black Box UI awal | 60 |
|Test case tambahan hasil audit dan perincian cakupan pengujian |3 |
| Total test case setelah audit | 63 |
| Benar-benar dijalankan | 4 |
| Berhasil | 4 |
| Gagal | 0 |
| Belum dijalankan (total) | 59 |
| Terhalang lingkungan/kredensial (bagian dari belum dijalankan) | 57 |
| Memerlukan persetujuan khusus (bagian dari belum dijalankan) | 2 |

Baseline yang dicatat sebelum audit adalah 60 kasus: 4 dijalankan (4 berhasil, 0 gagal) dan 56 belum dijalankan (54 terhalang, 2 memerlukan persetujuan). Audit memisahkan tiga skenario yang sebelumnya tertumpuk/berbeda tujuan; karena itu jumlah akhir menjadi 63, dengan 4 dijalankan dan 59 belum dijalankan (57 terhalang, 2 memerlukan persetujuan). Empat kasus yang dijalankan berhasil; hasil tersebut hanya berlaku untuk empat kasus itu. Tidak ada kegagalan aplikasi yang terbukti dari empat hasil UI yang tercatat.

## H. Daftar Temuan

| ID | Modul | Test Case | Temuan | Tingkat | Bukti |
|---|---|---|---|---|---|
| FND-001 | Lingkungan Pengujian | Kasus yang mengubah data | Catatan pengujian awal menyebut database aktif MySQL `azharilaundry`; tidak ada database uji terisolasi yang dibuktikan untuk pengujian UI. | Hambatan lingkungan, bukan bug aplikasi | Catatan lingkungan pada laporan awal |
| FND-002 | Metode/Referensi | Semua modul | Laporan awal keliru menyatakan `405_P12.pdf` tidak tersedia. File ditemukan pada `referensi/405_P12.pdf` saat audit ini dan materinya telah digunakan. | Ketidaksesuaian dokumentasi; diperbaiki | [`referensi/405_P12.pdf`](referensi/405_P12.pdf) |
| FND-003 | Akun dan Browser | Kasus berrole | Akun/kredensial uji Kasir, Admin, dan Owner tidak tersedia pada catatan pengujian; kasus login berrole belum dijalankan. | Hambatan kredensial, bukan bug aplikasi | Catatan pengujian awal dan status test case |
| FND-004 | Rekapitulasi | Seluruh test case | Laporan awal menulis “Belum diuji: 0” meskipun 56 kasus belum dijalankan; setelah tiga pemisahan skenario, total belum dijalankan menjadi 59. | Ketidaksesuaian dokumentasi; diperbaiki | Rekapitulasi laporan dan matriks yang diperbarui |
| FND-005 | Bukti | BB-AUTH-001/002/003/007, BB-ROLE-001/003, BB-RESET-001 | Enam PNG ditemukan; `BB-AUTH-001-masuk.png` dan `BB-ROLE-001-rute-layanan-guest.png` identik berdasarkan SHA-256 `1C19190A10AFD821F6316CA204C269FCB877BD3B2BB58D3378DFEE865286DCF0`. `BB-AUTH-002-kredensial-invalid.png` lebih relevan dengan BB-AUTH-007, sedangkan `BB-AUTH-001-desktop.png` hanya menampilkan hero. Beberapa gambar hanya menunjukkan halaman, bukan hasil tindakan; bukti visual untuk BB-AUTH-003, BB-AUTH-007, BB-ROLE-001, dan BB-ROLE-003 terbatas/tidak lengkap. | Ketidaksesuaian/kelengkapan dokumentasi; bukan bukti kegagalan test case | Inventaris visual pada bagian J |

## I. Kesimpulan

**Status: PARTIAL.** Empat kasus Black Box UI tercatat berhasil: validasi form login kosong, penolakan kredensial tidak valid, serta dua skenario akses guest. Sebanyak 59 dari 63 kasus belum dijalankan. Hasil otomatis pendukung dilaporkan terpisah. Tidak ada dasar untuk menyimpulkan semua fitur berhasil atau aplikasi bebas bug.

Tindakan aman untuk melanjutkan:

1. Sediakan akun uji resmi untuk Kasir, Admin, dan Owner pada data yang sudah ditetapkan pemilik.
2. Siapkan data pelanggan/transaksi sintetis pada database uji yang terisolasi, bukan database utama.
3. Jalankan test valid login, perubahan status, pembayaran, layanan, penugasan, dan penerbitan nota sesuai persetujuan.
4. Perbarui setiap hasil UI dengan screenshot yang tidak memuat password, kode, atau data pelanggan.
5. Tambahkan temuan hanya setelah reproduksi UI terverifikasi.

## J. Lampiran

### Hasil Test Otomatis Pendukung

| Pemeriksaan | Hasil Aktual |
|---|---|
| `composer test` | 178 test: 151 lulus, 27 dilewati, 888 assertion, 0 kegagalan yang dilaporkan. 27 test yang dilewati tidak dihitung sebagai lulus. |
| `node --test tests/JavaScript/*.test.mjs` | 8 lulus, 0 gagal |
| `npm run build` | Vite build berhasil |

Angka di atas berasal dari hasil otomatis pendukung yang telah dicatat sebelumnya; tidak dijalankan ulang pada audit dokumentasi ini dan tidak menambah jumlah kasus Black Box UI yang dijalankan.

### 27 Test PHP yang Dilewati

Semua test berikut dilewati karena cek lingkungan migration mensyaratkan `AZHARILAUNDRY_MYSQL_DISPOSABLE=1`; mereka tidak dihitung sebagai test berhasil:

1. Empty marker from interrupted creation is repaired for forward recovery
2. Unique saja dibuatkan index biasa sebelum unique dihapus
3. Unique dihapus dan index biasa yang sudah ada dipertahankan
4. Kondisi akhir tidak mengubah index
5. Satu pelanggan dapat direferensikan dua transaksi mysql
6. Unique index komposit yang ambigu menghentikan migration tanpa ddl
7. Foreign key yang salah menghentikan migration tanpa mengubah index
8. Command terbatas hanya menjalankan migration index dan menjaga data relasi
9. Opsi persetujuan harus cocok dengan target database
10. Command tidak menjalankan ulang migration tercatat dengan index valid
11. Both columns are added when neither exists
12. Correct existing columns are left unchanged
13. Partial column state is rejected without adding the missing column
14. Wrong status default is rejected without ddl
15. Wrong description type is rejected without ddl
16. Official migrator drops only the legacy table and preserves history data and schema
17. Normal migration rejects token data without any database changes
18. Cleanup migration rejects token data without changing it
19. Cleanup migration rejects foreign keys involving token table without changes
20. Cleanup migration safely handles a missing target
21. Special cleanup runs only the target migration and preserves other database state
22. Special cleanup handles a missing target without dropping other objects
23. Special cleanup rejects token data without any database changes
24. Special cleanup does not run again when its migration is already recorded
25. Special cleanup rejects foreign keys involving the target without changes
26. Special cleanup refuses an existing baseline marker without changes
27. Cleanup migration explicitly refuses rollback and keeps ledger entry

### Inventaris Screenshot

Ditemukan **6 file PNG** dan satu file `.gitkeep` (bukan screenshot) di folder [`bukti/`](bukti/). Seluruh enam gambar diperiksa secara visual. Tidak terlihat password, kode pemulihan, atau data pelanggan; satu gambar menampilkan placeholder username `BB_TIDAK_ADA`, bukan kredensial nyata. File `BB-AUTH-001-masuk.png` dan `BB-ROLE-001-rute-layanan-guest.png` adalah duplikat byte-identik dengan SHA-256 `1C19190A10AFD821F6316CA204C269FCB877BD3B2BB58D3378DFEE865286DCF0`.

| File yang ditemukan | Isi yang tampak | Kecocokan dengan test case / keterbatasan |
|---|---|---|
| [`bukti/BB-AUTH-001-desktop.png`](bukti/BB-AUTH-001-desktop.png) | Hero/halaman awal Azharilaundry; form login dan hasil autentikasi tidak tampak. | Tidak dapat digunakan sebagai bukti login valid BB-AUTH-001. |
| [`bukti/BB-AUTH-001-masuk.png`](bukti/BB-AUTH-001-masuk.png) | Form login dengan kolom username/surel dan password kosong. | Hanya membuktikan tampilan antarmuka; tidak membuktikan login berhasil. URL browser tidak terlihat. |
| [`bukti/BB-AUTH-001-mobile.png`](bukti/BB-AUTH-001-mobile.png) | Form login pada gambar berorientasi portrait; kolom input kosong dan tampak utuh. | Mendukung pemeriksaan tampilan responsif; tidak membuktikan login berhasil atau secara independen membuktikan konfigurasi perangkat/viewport mobile. |
| [`bukti/BB-AUTH-002-kredensial-invalid.png`](bukti/BB-AUTH-002-kredensial-invalid.png) | Menampilkan pesan penolakan kredensial dan username dummy `BB_TIDAK_ADA`; kolom password tampak kosong. | Isi lebih relevan dengan BB-AUTH-007 daripada BB-AUTH-002. Gambar tidak membuktikan apakah password pernah dikirim, nilai password, atau keseluruhan proses submit. |
| [`bukti/BB-ROLE-001-rute-layanan-guest.png`](bukti/BB-ROLE-001-rute-layanan-guest.png) | Form login kosong; byte-identik dengan `BB-AUTH-001-masuk.png` berdasarkan SHA-256 di atas. | Tidak membuktikan URL asal `/layanan` maupun proses redirect; hanya menampilkan halaman login. |
| [`bukti/BB-RESET-001-halaman-reset-kasir.png`](bukti/BB-RESET-001-halaman-reset-kasir.png) | Form pemulihan akun Kasir dalam keadaan kosong. | Hanya menunjukkan form; tidak membuktikan penerbitan kode pemulihan. |

Bukti screenshot yang secara langsung memperlihatkan hasil pengujian belum tersedia untuk validasi submit form kosong BB-AUTH-003 dan seluruh akses guest BB-ROLE-003. Bukti BB-AUTH-007 hanya terbatas pada pesan dan username yang terlihat; screenshot BB-ROLE-001 tidak menunjukkan URL asal/redirect; screenshot BB-RESET-001 tidak menunjukkan penerbitan kode. Keterbatasan tersebut tidak mengubah status eksekusi yang tercatat. Nama file yang ada tidak diubah.
