# SYSTEM_DESIGN — Alur dan Perilaku Sistem
## Azharilaundry

**Versi:** 1.3  
**Tanggal pembaruan:** 23 November 2026  
**Status:** acuan perilaku sistem berdasarkan keputusan terbaru; detail implementasi harus dicocokkan dengan route, controller, model, view, database, dan test aktual.

## 1. Konsep sistem

Azharilaundry adalah aplikasi web internal satu outlet. Semua pengguna aplikasi harus melewati autentikasi dan otorisasi backend. Pelanggan adalah pihak yang dilayani, bukan pengguna login. Tiga role internal adalah Kasir/Karyawan, Admin, dan Owner.

Pemisahan penting:
- **Status laundry:** `diproses`, `siap_diambil`, `sudah_diambil`.
- **Status pembayaran:** `belum_dibayar`, `lunas`.
- **Pembatalan:** tindakan Admin terpisah, bukan status laundry dan bukan penghapusan fisik.

## 2. Matriks kewenangan

| Aktivitas | Kasir/Karyawan | Admin | Owner |
|---|---|---|---|
| Login/logout | Ya | Ya | Ya |
| Melihat/mengelola pelanggan | Untuk operasional | Ya | Read-only |
| Membuat transaksi multi-rincian | Ya | Bukan alur normal | Tidak |
| Mencatat pembayaran tunai normal | Ya | Bukan tugas normal; pencatatan susulan hanya setelah verifikasi | Tidak |
| Mengubah status transaksi | Sesuai cakupan tugas | Ya, sesuai prosedur/koreksi | Tidak |
| Mengubah catatan kendala/estimasi | Transaksi dalam tanggung jawabnya | Ya | Read-only |
| Melihat transaksi aktif | Buatan sendiri yang belum selesai atau penugasan aktif | Semua | Semua, read-only |
| Melihat riwayat selesai pribadi | Transaksi dibuat sendiri atau pernah ditugaskan; read-only | Semua | Semua, read-only |
| Melihat laporan keuangan global | Tidak | Ya | Ya, read-only |
| Melihat ringkasan pribadi operasional | Ya, dalam cakupan sendiri | Global | Global |
| Mengelola layanan/harga | Tidak | Ya | Tidak |
| Membuat/mengelola akun Kasir | Tidak | Ya | Tidak melalui alur normal |
| Menerbitkan kode pemulihan Kasir aktif dengan alasan/audit | Tidak | Ya | Ya, hanya melalui halaman pemulihan khusus |
| Mengubah akun Owner melalui form Kasir | Tidak | Tidak | Tidak melalui form tersebut |
| Pembatalan dan koreksi komersial setelah lunas | Tidak | Ya, alasan/audit | Tidak |
| Melihat audit log | Tidak | Ya, read-only | Ya, read-only |

Owner tetap read-only untuk transaksi dan manajemen akun umum. Pengecualian yang terbatas adalah penerbitan kode pemulihan Kasir aktif melalui halaman khusus; tindakan ini tidak memberi Owner akses CRUD akun. Kebijakan role, status, email, dan password Owner tidak berubah.

## 3. Akun, login, dan password

### 3.1 Pembuatan akun Kasir

1. Admin membuka manajemen akun Kasir.
2. Admin mengisi nama lengkap, username, email bila tersedia, status akun, dan password yang dipilih Admin.
3. Username wajib unik. Email opsional; jika diisi, format dan keunikannya divalidasi.
4. Password minimal 12 karakter dan harus memenuhi batas byte hashing yang digunakan.
5. Backend menyimpan password menggunakan hash Laravel, bukan teks biasa.
6. Akun dibuat aktif sesuai kebijakan yang dipilih.
7. Tidak ada registrasi mandiri dan tidak ada kewajiban mengganti password saat login pertama.
8. Kasir dapat mengubah password sendiri melalui pengaturan akun.

Admin tidak dapat membaca password Kasir setelah password di-hash. Reset mandiri melalui email tidak tersedia. Jika Kasir lupa password, ia menghubungi Admin; Admin memverifikasi identitas, mengisi alasan, lalu menerbitkan kode satu kali. Owner dapat menerbitkan kode yang sama hanya melalui halaman pemulihan khusus.

Kode acak disimpan sebagai hash, berlaku 15 menit, hanya untuk akun Kasir aktif, dan kode baru membatalkan kode sebelumnya. Maksimal lima percobaan salah; percobaan kelima membatalkan kode. Endpoint pemakaian dan penerbitan memakai rate limit. Catatan audit menyimpan aktor, target, waktu, dan alasan tanpa kode/hash kode/password. Pemulihan Admin/Owner hanya melalui `php artisan azharilaundry:reset-kata-sandi` pada terminal server interaktif: username diminta, password tersembunyi dan dikonfirmasi, minimal 12 karakter dan maksimal 72 byte untuk bcrypt. Command hanya mengubah hash dan tidak mengaktifkan akun nonaktif.

File dan catatan migration historis `token_reset_kata_sandi` tetap dipertahankan. Tidak ada route, Password Broker, atau alur aktif `main` yang menggunakannya; forward migration resmi menghapus tabel legacy.

### 3.2 Akses dan keamanan

- Login memakai username atau email (email hanya dapat digunakan jika terisi).
- Backend memeriksa password, status aktif, rate limit, dan role.
- Session ID diregenerasi setelah login.
- Role tidak boleh dipercaya dari input browser.
- Pesan gagal login tidak membocorkan apakah username/email terdaftar.
- Jangan membuat alur registrasi publik.
- Jangan menambah kolom `wajib_ganti_kata_sandi` hanya untuk kebijakan lama. Kolom itu tidak ada di database aktual saat audit dan tidak dibutuhkan pada kebijakan saat ini.
- Email verification tidak diwajibkan. Kolom nullable untuk timestamp verifikasi yang mungkin sudah ada dapat tetap disimpan, tetapi tidak menjadi prasyarat login/pembuatan akun.
- SMTP saat ini belum terverifikasi siap pakai. Email tetap dapat menjadi identitas login opsional, tetapi tidak digunakan untuk pemulihan password.

## 4. Data pelanggan

1. Kasir mencari pelanggan menggunakan ID, nama, atau nomor telepon.
2. Jika pelanggan baru, nama, telepon, dan alamat wajib diisi.
3. Sistem menghasilkan ID pelanggan unik.
4. Jika nomor telepon sama ditemukan pada profil lain, tampilkan peringatan; alasan diperlukan jika tetap melanjutkan sesuai aturan aplikasi.
5. Jangan menggabungkan pelanggan otomatis berdasarkan nama/nomor telepon.
6. Nama dan nomor yang sama dapat muncul pada beberapa transaksi; masing-masing transaksi harus tetap memiliki ID dan rincian sendiri.
7. Snapshot pelanggan saat transaksi dibuat dipertahankan agar histori transaksi tidak berubah ketika profil pelanggan diedit.

## 5. Alur transaksi baru dan multi-rincian

1. Kasir memilih pelanggan atau membuat data pelanggan.
2. Kasir menambahkan satu atau beberapa baris layanan.
3. Untuk setiap baris, Kasir memilih **nama layanan**, lalu mengisi jumlah bilangan bulat positif.
4. Satuan diambil dari master layanan (`kg` atau `pasang`) dan ditampilkan sebagai informasi, bukan sebagai opsi layanan.
5. Harga satuan, subtotal, dan total preview dihitung untuk membantu pengguna; backend mengambil ulang harga/satuan layanan dan menghitung total final.
6. Server memvalidasi bahwa layanan aktif, unit/kuantitas valid, dan harga snapshot benar.
7. Satu transaksi menyimpan beberapa detail layanan (`rincian_transaksi`) yang terkait dengan satu nomor transaksi. Total transaksi adalah jumlah subtotal seluruh detail.
8. Server membuat nomor unik seperti `AZH-YYYYMMDD-0001`, menyimpan snapshot layanan/tarif/satuan/durasi, menetapkan status awal `diproses`, pembayaran `belum_dibayar`, waktu transaksi, pembuat, dan estimasi.
9. Estimasi awal mengikuti durasi layanan terlama dan hari kalender sesuai aturan yang diterapkan.
10. Sebelum menyimpan final, halaman ringkasan pesanan memberi kesempatan memeriksa pelanggan, rincian, jumlah, satuan, harga, subtotal, total, dan estimasi.
11. Ketika tombol Simpan Transaksi ditekan, tampilkan Confirmation Dialog (Kembali/Periksa lagi atau Konfirmasi & Simpan). Konfirmasi yang dibatalkan tidak boleh menyimpan data.
12. Server memakai mekanisme idempotency agar pengiriman ulang/klik ganda tidak membuat transaksi duplikat.
13. Setelah penyimpanan sukses, tampilkan notifikasi dan arahkan pengguna ke halaman detail/daftar yang sesuai.

## 6. Alur pembayaran tunai

1. Kasir membuka transaksi `belum_dibayar`.
2. Backend memuat total final yang tersimpan, bukan nominal dari browser.
3. Kasir memasukkan jumlah uang tunai yang benar-benar diterima.
4. Jika uang kurang dari total, pembayaran ditolak dan tidak ada pelunasan.
5. Jika uang cukup, backend menyimpan payment record sah (tagihan dibayar, uang diterima, kembalian, pelaku, waktu) dan mengubah status menjadi `lunas` secara atomik.
6. Backend memeriksa status terbaru dan melindungi request bersamaan/klik ganda.
7. Hanya setelah commit sukses dan hasil penyimpanan terkonfirmasi, UI menyatakan pembayaran berhasil.
8. Kembalian bukan pendapatan dan tidak dijumlahkan sebagai pembayaran efektif.
9. Jika commit gagal atau hasilnya tidak pasti setelah uang diterima, jangan menampilkan sukses dan jangan meminta pembayaran ulang otomatis. Admin memeriksa database/payment record sebelum pencatatan susulan.
10. Tidak ada pembayaran parsial, transfer, QRIS, atau payment gateway dalam MVP.

## 7. Struk dan cetak

Struk hanya tersedia setelah transaksi `lunas` dan payment record sah tersimpan. Informasi minimal:
- ID, nama, dan telepon pelanggan;
- nomor dan tanggal transaksi;
- seluruh rincian layanan, jumlah, satuan, harga per satuan, subtotal dan total;
- nama Kasir;
- uang diterima dan kembalian.

Alamat pelanggan tidak dicetak. Cetak menggunakan dialog print browser. Target layout utama yang pernah disepakati adalah thermal 80 mm; ukuran lain perlu dikonfirmasi/diuji pada template dan perangkat aktual. Cetak ulang ditandai `SALINAN`. Printer fisik belum dianggap teruji hanya dari unit/feature test.

## 8. Status laundry dan estimasi

Alur normal:

`diproses` → `siap_diambil` → `sudah_diambil`

- `diproses`: laundry sedang dikerjakan.
- `siap_diambil`: pengerjaan selesai dan pesanan dapat diambil pelanggan.
- `sudah_diambil`: barang telah diserahkan; backend menolak transisi bila belum `lunas`.
- Setiap perubahan status mencatat status sebelumnya, status setelahnya, pengguna pengubah, waktu, dan alasan/catatan sesuai aturan.
- Estimasi awal dihitung menurut durasi layanan terlama dan kalender. Perubahan estimasi harus dapat ditelusuri.
- Owner tidak melakukan perubahan status.
- Setelah transaksi selesai, Kasir tidak memiliki akses untuk mengubah data komersial; akses riwayat bersifat read-only.

## 9. Cakupan dashboard dan riwayat Kasir

Dashboard Kasir harus memisahkan **pekerjaan aktif** dari **riwayat selesai**.

### 9.1 Pekerjaan aktif

Cakupan operasional memuat transaksi yang dibuat Kasir tersebut dan belum `sudah_diambil`, atau transaksi dengan penugasan aktif kepadanya. Transaksi `sudah_diambil` dan `lunas` dikeluarkan dari daftar pekerjaan aktif agar daftar fokus pada pekerjaan yang perlu ditangani.

### 9.2 Riwayat dan ringkasan selesai

- Cakupan riwayat pribadi meliputi transaksi yang dibuat Kasir atau pernah ditugaskan kepadanya (riwayat penugasan, bukan hanya penugasan yang sedang aktif).
- Pesanan yang dihitung selesai harus `sudah_diambil` dan `lunas`.
- Ringkasan mingguan/bulanan selesai menggunakan waktu perubahan pada `riwayat_perubahan_status_laundry` ketika `status_sesudahnya = sudah_diambil`, dibatasi dengan rentang waktu lokal Asia/Jakarta yang dikonversi ke UTC bila kolom disimpan dalam UTC.
- Riwayat ringkas di dashboard menampilkan transaksi selesai terbaru; detail dibuka melalui route detail yang diizinkan.
- Ringkasan ini adalah kinerja/aktivitas transaksi dalam cakupan Kasir, bukan laporan keuangan global outlet.

### 9.3 Periode transaksi dan pembayaran

- Ringkasan transaksi harian/bulanan berdasarkan `waktu_transaksi`.
- Ringkasan pembayaran harian/bulanan berdasarkan `waktu_penerimaan_uang` dari payment record sah efektif.
- Label harus menyatakan basis waktu yang digunakan agar pengguna tidak menyamakan tanggal transaksi dengan tanggal uang diterima.
- Untuk Kasir, kedua ringkasan harus memakai cakupan pribadi yang konsisten (dibuat sendiri atau pernah ditugaskan) bila dimaksudkan sebagai ringkasan seluruh tanggung jawabnya. Jangan gunakan filter pekerjaan aktif untuk metrik historis.
- Admin dan Owner memakai cakupan global.

### 9.4 Status pemeriksaan kode terakhir

Pemeriksaan `DashboardController` yang dibagikan pengguna menunjukkan potensi bug cakupan: `$hariIni`, `$bulanIni`, `nominalPembayaranHariIni`, dan `nominalPembayaranBulanIni` berasal dari `$cakupan` (pekerjaan aktif), sementara riwayat pribadi menggunakan `cakupanKasirSemua`. Kartu `Sudah ditangani` juga mengambil `jumlah_sudah_diambil` dari agregat cakupan aktif. Ini tidak konsisten dengan ketentuan 9.2/9.3 dan harus diperbaiki serta diberi regression test. Jangan menyebutnya sudah selesai sebelum diff dan test terbaru diperiksa.

## 10. Laporan Admin dan Owner

1. Route laporan global hanya untuk Admin dan Owner.
2. Admin dan Owner menggunakan data global yang sama; perbedaan hanya pada izin read-only Owner.
3. Filter tanggal transaksi menggunakan waktu transaksi, kecuali filter atau metrik secara eksplisit menggunakan waktu penerimaan/pengubahan status.
4. Pembayaran sah efektif dihitung dari record pembayaran yang sah dan efektif; kembalian dikecualikan.
5. Multi-rincian tidak boleh menggandakan jumlah atau total transaksi.
6. Filter layanan dapat memfilter transaksi yang cocok, tetapi agregasi transaksi tetap satu per nomor transaksi; subtotal layanan harus dipisahkan dari total tagihan transaksi.
7. Ekspor harus menerapkan filter dan otorisasi yang sama dengan laporan layar.
8. Angka tagihan/pembayaran bukan laba bersih karena biaya operasional tidak dicatat.

## 11. Koreksi, pembatalan, refund, dan rekonsiliasi

### 11.1 Koreksi

- Sebelum lunas, Kasir pembuat dapat memperbaiki data komersial sesuai izin.
- Setelah lunas, Kasir hanya mengubah data operasional yang masih diizinkan; data komersial/payment tidak ditimpa.
- Admin mengoreksi data komersial dengan alasan dan before/after audit.
- Owner read-only.

### 11.2 Pembatalan dan refund

1. Admin memilih transaksi yang memenuhi syarat pembatalan normal.
2. Alasan pembatalan wajib.
3. Transaksi, rincian, payment record, dan audit tetap disimpan.
4. Pembatalan bukan otomatis refund.
5. Refund dicatat hanya bila uang tunai benar-benar diberikan kembali, dengan nominal, waktu, pelaku, dan alasan.
6. Pembatalan normal tidak dilakukan setelah status `sudah_diambil`; kasus khusus memerlukan koreksi terkontrol dan audit.
7. Duplikasi request pembatalan/refund harus dicegah.

### 11.3 Rekonsiliasi gangguan pembayaran

1. Jangan meminta pelanggan membayar ulang sebelum status payment record diperiksa.
2. Setelah sistem pulih, Admin memeriksa transaksi dan payment record.
3. Bila pembayaran telah tersimpan, jangan membuat record kedua.
4. Bila tidak tersimpan, Admin dapat mencatat susulan setelah verifikasi, menggunakan waktu uang sebenarnya diterima, identitas Kasir penerima, identitas Admin pencatat, dan alasan.
5. Seluruh tindakan dicatat di audit.

## 12. Kondisi gagal dan keamanan alur

- Login salah/akun nonaktif: tolak dengan pesan aman.
- Password reset email: tidak tersedia. Untuk Kasir, Admin/Owner yang berwenang menerbitkan kode berdasarkan verifikasi langsung; untuk Admin/Owner, pemulihan dilakukan melalui CLI interaktif server.
- Kuantitas nol/negatif/pecahan atau unit tidak sesuai: tolak di server.
- Master harga berubah: transaksi lama tetap memakai snapshot.
- Submit transaksi/pembayaran berulang: idempotency/constraint mencegah duplikasi.
- Uang kurang: tolak pelunasan.
- DB gagal atau commit ambigu: jangan menyatakan sukses; verifikasi sebelum retry/pencatatan susulan.
- Status `sudah_diambil` sebelum lunas: tolak.
- Role tidak berhak: backend menolak, walaupun URL diketik langsung.
- Owner tidak dapat mengubah data.
- Dashboard Kasir kosong harus menjelaskan bahwa tidak ada pekerjaan aktif, bukan memberi kesan transaksi hilang; riwayat selesai tetap tersedia.

## 13. Prinsip UI/UX

- Tema profesional putih-biru, kontras jelas, responsif desktop/tablet/ponsel.
- Form diberi label, validasi dekat dengan input, navigasi keyboard, fokus jelas.
- Confirmation Dialog menjelaskan tindakan dan menyediakan batal/kembali.
- Success hanya ditampilkan setelah backend memastikan operasi tersimpan.
- Empty/loading/error/disabled state dijelaskan dengan bahasa Indonesia.
- Tidak menggunakan emoji.
- Motion singkat dan fungsional; hormati `prefers-reduced-motion`.
- Status tidak boleh dibedakan hanya dengan warna.

