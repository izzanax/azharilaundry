# Matriks Test Case Black Box - Azharilaundry

Kolom teknik: EP (Equivalence Partitioning/Partisi Kesetaraan), BVA (Boundary Value Analysis/Analisis Nilai Batas), dan GT (Metode Pengujian Berbasis Grafik). Istilah tersebut terdapat dalam `referensi/405_P12.pdf`. EP membagi input menjadi kelas valid/tidak valid; BVA melengkapi EP dengan pengujian nilai batas. PDF juga menjelaskan Orthogonal Array Testing/Pengujian Larik Ortogonal untuk domain input relatif kecil yang terlalu besar untuk pengujian lengkap. OAT dicatat sebagai acuan, tetapi tidak diklaim diterapkan pada baris matriks karena faktor, level, dan susunan array belum dirinci. Teknik pada kolom merupakan rancangan, bukan bukti kasus sudah dieksekusi.

| ID | Modul | Aktor | Fungsi | Aturan Bisnis | Kondisi Masukan | Teknik | Skenario | Hasil Diharapkan | Status |
|---|---|---|---|---|---|---|---|---|---|
| BB-AUTH-001 | Autentikasi | Kasir | Login username | Kredensial valid | Username valid, password valid | EP | Buka login lalu kirim kombinasi valid | Beranda Kasir dan sesi diregenerasi | Terhalang Lingkungan |
| BB-AUTH-002 | Autentikasi | Kasir/Admin/Owner | Login email | Email opsional/unik | Email valid | EP | Login memakai email akun | Berhasil sesuai role | Memerlukan Persetujuan |
| BB-AUTH-003 | Autentikasi | Guest | Login | Wajib | Identitas/password kosong | EP/BVA | Tekan masuk pada form kosong | Form terjaga dan submit tidak dinavigasikan | Berhasil |
| BB-AUTH-007 | Autentikasi | Guest | Login invalid | Kredensial harus benar | Identitas dummy/password dummy | EP | Kirim satu kombinasi tidak terdaftar | Pesan umum ditampilkan dan sesi tetap guest | Berhasil |
| BB-AUTH-004 | Autentikasi | Akun nonaktif | Login | Akun harus aktif | Identitas valid, password valid | EP/OAT | Login | Ditolak | Terhalang Lingkungan |
| BB-AUTH-005 | Autentikasi | Guest | Login | Tidak ambigu lintas kolom | Benturan username/email | EP | Masukkan identitas ambigu | Ditolak aman | Terhalang Lingkungan |
| BB-ROLE-001 | Hak Akses | Guest | Akses rute layanan | Autentikasi wajib | Guest mengakses `/layanan` | GT | Akses langsung URL | Redirect ke login dan tanpa data | Berhasil |
| BB-ROLE-002 | Hak Akses | Kasir | Akses rute khusus Admin | Role selain Admin ditolak | Kasir aktif membuka `/admin/pengguna` | GT | Akses langsung URL Admin | Permintaan ditolak; data/aksi Admin tidak terbuka | Terhalang Lingkungan |
| BB-ROLE-003 | Hak Akses | Guest | Rute terlindungi | Autentikasi wajib | Tanpa sesi | GT | Buka `/transaksi`, `/laporan`, dan `/admin/pengguna` | Semua dialihkan ke login | Berhasil |
| BB-ROLE-004 | Hak Akses | Owner | Baca laporan global | Owner read-only; laporan global boleh dibaca | Owner aktif membuka laporan/CSV | GT | Buka laporan dan ekspor baca | Data dapat dibaca; tidak ada aksi perubahan data | Terhalang Lingkungan |
| BB-ROLE-005 | Sesi | Semua role | Logout/perubahan kata sandi | Sesi lama dicabut sesuai aturan | Sesi lama setelah logout/perubahan kata sandi | GT | Gunakan sesi lama untuk membuka halaman terlindungi | Sesi lama ditolak | Terhalang Lingkungan |
| BB-ROLE-006 | Hak Akses | Owner | Perubahan data umum | Owner read-only; kode pemulihan Kasir khusus merupakan pengecualian | Owner mencoba perubahan transaksi/layanan/akun umum | GT | Kirim perubahan langsung ke aksi sensitif non-pengecualian | Ditolak tanpa perubahan data | Terhalang Lingkungan |
| BB-ROLE-007 | Hak Akses | Admin | Manajemen akun Kasir | Form Admin hanya menerima role Kasir | Admin mengirim role Owner | EP | Buat/ubah akun dengan role Owner | Validasi menolak; akun tidak dibuat/diubah menjadi Owner | Terhalang Lingkungan |
| BB-LAYANAN-001 | Layanan | Ketiga role | Daftar/detail | Hak baca sesuai role | Data aktif/nonaktif | EP | Buka daftar/detail | Tampilan sesuai kewenangan | Terhalang Lingkungan |
| BB-LAYANAN-002 | Layanan | Admin | Tambah layanan | Nama unik/wajib | Kosong, unik, duplikat | EP/BVA | Kirim beberapa nama | Duplikat/kosong ditolak | Terhalang Lingkungan |
| BB-LAYANAN-003 | Layanan | Admin | Tarif | Tarif valid positif | 0, -1, 9500.5, 9500 | EP/BVA | Uji batas tarif | Hanya tarif valid diterima | Terhalang Lingkungan |
| BB-LAYANAN-004 | Layanan | Admin | Durasi | Hari positif | 0, -1, 1, pecahan | EP/BVA | Uji durasi | Nol/negatif/pecahan ditolak | Terhalang Lingkungan |
| BB-LAYANAN-005 | Layanan | Admin | Status layanan | Admin mengubah status | Aktif, nonaktif | EP/GT | Aktifkan/nonaktifkan | Status dan akses form sesuai | Terhalang Lingkungan |
| BB-TRANSAKSI-001 | Pelanggan | Kasir | Buat pelanggan | Nama/telepon/alamat wajib | Kosong, valid | EP/BVA | Kosongkan satu kolom per kasus | Tidak tersimpan; data dipertahankan | Terhalang Lingkungan |
| BB-TRANSAKSI-002 | Pelanggan | Kasir | Nomor telepon | Hanya angka ASCII | Angka, nol depan, huruf, simbol | EP | Uji semua kelas | Angka diterima, huruf/simbol ditolak | Terhalang Lingkungan |
| BB-TRANSAKSI-003 | Transaksi | Kasir | Konfirmasi | Minimal satu rincian | Nol rincian | EP/BVA | Klik simpan dengan daftar kosong | Dialog tidak terbuka dan tidak tersimpan | Terhalang Lingkungan |
| BB-TRANSAKSI-004 | Transaksi | Kasir | Kuantitas | Integer dari 1 sampai `4294967295` | 0, 1, -1, 1.5, `4294967295`, `4294967296` | EP/BVA | Uji kelas input dan batas min/max, termasuk tepat di luar batas | Nilai 1 sampai `4294967295` diterima bila perhitungan total tidak overflow; nol, negatif, pecahan, dan nilai di atas maksimum ditolak | Terhalang Lingkungan |
| BB-TRANSAKSI-005 | Transaksi | Kasir | Multi-rincian | Server menghitung harga/total | Dua layanan, tarif berbeda | GT | Buat transaksi multi-layanan | Subtotal/total/snapshot benar | Terhalang Lingkungan |
| BB-TRANSAKSI-006 | Transaksi | Kasir | Idempotensi | Kunci pengiriman sama | Klik ganda/refresh/retry | GT | Kirim kunci yang sama berulang | Satu pelanggan/transaksi | Terhalang Lingkungan |
| BB-BAYAR-001 | Pembayaran | Kasir | Bayar tunai pas | Tunai penuh | Uang = tagihan | EP/BVA | Bayar tepat tagihan | Lunas, kembalian 0 | Terhalang Lingkungan |
| BB-BAYAR-002 | Pembayaran | Kasir | Bayar tunai lebih | Uang >= tagihan | Uang > tagihan | EP/BVA | Bayar lebih, uji kembalian | Lunas dan kembalian benar | Terhalang Lingkungan |
| BB-BAYAR-003 | Pembayaran | Kasir | Bayar tunai kurang | Uang >= tagihan | Uang = tagihan-1 | EP/BVA | Bayar di bawah tagihan | Ditolak, tetap belum dibayar | Terhalang Lingkungan |
| BB-BAYAR-004 | Pembayaran | Kasir | Validasi nominal | Nominal valid | 0, negatif, kosong, teks, pecahan | EP/BVA | Uji setiap kelas | Tidak ada record lunas | Terhalang Lingkungan |
| BB-BAYAR-005 | Pembayaran | Kasir | Duplikasi | Idempotensi | Dua submit/kunci sama | GT | Kirim dua kali | Satu record, satu status lunas | Terhalang Lingkungan |
| BB-BAYAR-006 | Pembayaran | Admin | Rekonsiliasi pembayaran susulan | Penerima, nominal, referensi insiden, alasan, dan hasil pemeriksaan wajib; nominal minimal sebesar tagihan | Transaksi belum lunas; nominal kurang/sama/lebih dari tagihan; alasan kosong/terisi | EP/BVA | Rekonsiliasi transaksi yang sudah diverifikasi; periksa audit dan idempotensi referensi | Input wajib divalidasi; nominal kurang ditolak; pembayaran yang dicatat/dikaitkan dan audit rekonsiliasi tetap konsisten | Terhalang Lingkungan |
| BB-STATUS-001 | Status Laundry | Kasir | Maju status | Satu tahap tanpa alasan | diproses -> siap_diambil | GT | Ubah satu tahap | Berhasil | Terhalang Lingkungan |
| BB-STATUS-002 | Status Laundry | Kasir | Lompat/mundur | Butuh alasan | Lompat atau mundur | GT | Uji dengan alasan kosong/valid | Kosong ditolak; valid dicatat | Terhalang Lingkungan |
| BB-STATUS-003 | Status Laundry | Kasir | Pengambilan | Hanya lunas | Sudah diambil saat belum lunas | GT | Pilih sudah_diambil | Ditolak | Terhalang Lingkungan |
| BB-STATUS-004 | Status Laundry | Kasir | Pengambilan | Sudah lunas | Sudah diambil saat lunas | GT | Pilih sudah_diambil | Berhasil dan waktu tercatat | Terhalang Lingkungan |
| BB-STATUS-005 | Status Laundry | Kasir | Kewenangan | Pembuat/penugasan sah | Kasir tanpa tugasan | GT | Akses transaksi milik Kasir lain | Ditolak | Terhalang Lingkungan |
| BB-STATUS-006 | Penugasan | Admin | Tetapkan/cabut | Satu aktif/transaksi | Kasir aktif, nonaktif, penugasan ulang | EP | Tetapkan/ganti/cabut | Aktif tunggal dan histori | Terhalang Lingkungan |
| BB-NOTA-001 | Nota | Kasir | Pratinjau | Tidak mengunci | Preview | GT | Buka preview | Tidak membuat penerbitan/counter | Terhalang Lingkungan |
| BB-NOTA-002 | Nota | Kasir | Penerbitan pertama | Counter jenis nota | Belum dibayar/lunas | EP/GT | Terbitkan pertama kali | ASLI dan snapshot | Terhalang Lingkungan |
| BB-NOTA-003 | Nota | Kasir | Penerbitan ulang | Counter lanjutan | Nota pernah diterbitkan | GT | Terbitkan ulang | SALINAN; historis tetap | Terhalang Lingkungan |
| BB-NOTA-004 | Nota | Kasir/Admin/Owner | Isi nota | Data snapshot 80mm | Status lunas/belum lunas | EP | Cetak/lihat kedua jenis | Isi, uang/kembalian, tanpa alamat sesuai jenis | Terhalang Lingkungan |
| BB-NOTA-005 | Nota | Ketiga role | Kewenangan | Sesuai transaksi/role | Kasir luar cakupan | GT | Akses URL nota langsung | Sesuai role/cakupan | Terhalang Lingkungan |
| BB-LAPORAN-001 | Dashboard | Semua role | Empty state | Tanpa transaksi | Dataset kosong | EP | Buka dashboard/laporan | Pesan kosong | Terhalang Lingkungan |
| BB-LAPORAN-002 | Laporan | Admin/Owner | Filter tanggal | Asia/Jakarta | Valid, format salah, rentang mundur | EP/BVA/GT | Uji batas tanggal | Valid diproses; invalid ditolak | Terhalang Lingkungan |
| BB-LAPORAN-003 | Laporan | Admin/Owner | Filter status | Status sah | Semua kombinasi status | EP | Filter laundry/pembayaran | Hanya baris cocok | Terhalang Lingkungan |
| BB-LAPORAN-004 | Laporan | Admin/Owner | Filter multi-layanan | Transaksi unik | Dua layanan cocok satu transaksi | GT | Uji multi-rincian | Transaksi dihitung sekali | Terhalang Lingkungan |
| BB-LAPORAN-005 | Laporan | Admin/Owner | Ekspor CSV | UTF-8 BOM/header Indonesia | Data normal dan berisi karakter formula | EP | Ekspor CSV | Header/nominal benar; formula diinjeksi dicegah | Terhalang Lingkungan |
| BB-PROFIL-001 | Profil | Kasir | Ubah surel | Format/unik opsional | Kosong, salah, valid, duplikat | EP | Ubah beberapa email | Hanya valid/unik diterima | Terhalang Lingkungan |
| BB-PROFIL-002 | Profil | Kasir | Ubah password | Min 12, <=72 byte | Lama salah/benar, baru pendek/valid | EP/BVA | Uji panjang dan bytes | Lama benar dan baru aman diterima | Terhalang Lingkungan |
| BB-PROFIL-003 | Profil | Kasir | Konfirmasi password | Harus sama | Baru dan konfirmasi berbeda/sama | EP | Uji dua payload | Beda ditolak; sama berhasil | Terhalang Lingkungan |
| BB-RESET-001 | Pemulihan | Admin/Owner | Terbitkan kode | Kode aktif 15 menit | Alasan kosong/valid | EP/BVA | Terbitkan untuk Kasir aktif | Kode sekali tampil, audit tanpa rahasia | Memerlukan Persetujuan |
| BB-RESET-002 | Pemulihan | Kasir | Reset kode | Maks lima percobaan | Salah, kedaluwarsa | EP/BVA | Uji percobaan dan waktu | Kelima/kedaluwarsa membatalkan | Terhalang Lingkungan |
| BB-RESET-003 | Pemulihan | Kasir | Reset kode | Satu kali/penerbitan baru | Kode lama/baru/digunakan | GT | Terapkan urutan kode | Kode lama/usang ditolak | Terhalang Lingkungan |
| BB-AUTH-006 | Autentikasi | Guest | 5 percobaan login | Throttle login | 5 password salah kemudian retry dari identitas/IP yang sama | BVA | Kirim berulang dari identitas/IP | Throttle aktif dan percobaan berikutnya ditolak sementara | Terhalang Lingkungan |
| BB-LAYANAN-006 | Layanan | Admin | Hapus layanan | Tidak boleh jika dipakai transaksi | Digunakan/tidak digunakan | GT | Coba hapus dua jenis layanan | Digunakan ditolak; terisolasi sesuai aturan | Terhalang Lingkungan |
| BB-TRANSAKSI-007 | Transaksi | Kasir | Nomor transaksi | Unik harian | Dua request bersamaan | GT | Simpan dua transaksi | Nomor AZH...unik berurutan | Terhalang Lingkungan |
| BB-TRANSAKSI-008 | Transaksi | Kasir | Pelanggan sama | Tidak auto-merge | Nama/telepon sama | EP | Buat dua transaksi berbeda | Tetap dua record terpisah | Terhalang Lingkungan |
| BB-BAYAR-007 | Pembayaran | Semua | Akses bayar | Kasir normal | Owner/Admin/Guest | GT | Akses URL langsung | Owner/Admin/Guest ditolak | Terhalang Lingkungan |
| BB-BAYAR-008 | Pembayaran | Kasir | Gangguan koneksi | Hasil tidak pasti | Commit tidak terkonfirmasi | GT | Simulasi hasil tidak pasti pada transaksi uji | Tidak meminta bayar ulang | Terhalang Lingkungan |
| BB-BAYAR-009 | Pembayaran | Admin | Koreksi pembayaran pada transaksi sudah diambil | Alasan wajib; status laundry tidak diubah oleh koreksi pembayaran | Pembayaran sah dan transaksi `sudah_diambil`; alasan kosong/valid | EP | Koreksi dengan alasan valid, lalu periksa pembayaran, audit, dan status laundry | Catatan pembayaran menjadi dikoreksi, status pembayaran kembali `belum_dibayar`, alasan/audit tersimpan, status laundry tetap `sudah_diambil`; alasan kosong ditolak | Terhalang Lingkungan |
| BB-STATUS-007 | Estimasi | Kasir pembuat/Admin; Kasir penugasan bukan pembuat sebagai kontrol negatif | Ubah estimasi | Kasir pembuat hanya sebelum kunci; Admin dapat mengubah dengan alasan wajib; Kasir non-pembuat tidak berhak | Estimasi terkunci/tidak terkunci; tanggal valid/invalid; alasan Admin kosong/terisi | EP/GT | Uji hak Kasir pembuat sebelum/sesudah kunci, Admin pada kondisi terkunci, dan Kasir yang hanya ditugaskan | Kasir pembuat boleh sebelum kunci dan ditolak setelah kunci; Admin boleh setelah kunci dengan alasan; Kasir penugasan non-pembuat ditolak | Terhalang Lingkungan |
| BB-STATUS-008 | Status | Owner | Perubahan status | Read-only | Kirim patch estimasi/status | GT | Akses rute langsung | Ditolak | Terhalang Lingkungan |
| BB-NOTA-006 | Nota | Kasir | Penerbitan nota 80 mm dan cancel dialog cetak | Penerbitan tersimpan terpisah dari tindakan browser mencetak | Dialog print dibuka lalu dibatalkan | GT | Terbitkan nota, lalu batalkan dialog cetak browser | Snapshot, nomor/counter penerbitan, dan kunci estimasi yang sudah tersimpan tetap ada setelah dialog dibatalkan | Terhalang Lingkungan |
| BB-LAPORAN-006 | Dashboard | Kasir | Cakupan pribadi | Pembuat/penugasan historis | Transaksi milik sendiri/lain | GT/OAT | Buka dashboard Kasir | Hanya cakupan pribadi | Terhalang Lingkungan |

## Rekap Status Test Case

| Status | Jumlah |
|---|---:|
| Test case awal | 60 |
| Tambahan hasil pemisahan skenario | 3 |
| Total setelah audit | 63 |
| Benar-benar dijalankan | 4 |
| Berhasil | 4 |
| Gagal | 0 |
| Belum dijalankan (total) | 59 |
| Terhalang lingkungan/kredensial (bagian dari belum dijalankan) | 57 |
| Memerlukan persetujuan khusus (bagian dari belum dijalankan) | 2 |

Baseline awal tetap 60 kasus: 4 dijalankan dan 56 belum dijalankan (54 terhalang, 2 memerlukan persetujuan). Tiga skenario terpisah ditambahkan dalam audit ini; tidak ada pengujian UI yang dijalankan ulang.
