-- ============================================================================
-- Azharilaundry QC-2: kandidat struktur database 12 tabel fisik (MySQL 8.0.30)
-- Kandidat struktur kosong untuk pengujian; tidak memuat data pelanggan/akun. Jangan diimpor ke database operasional.
-- Jalankan hanya ke schema uji KOSONG yang sengaja dibuat; gunakan runner uji QC-2 untuk mencegah salah sasaran.
-- Semua DATETIME disimpan sebagai UTC. Nilai bawaan waktu memakai UTC_TIMESTAMP(),
-- sehingga tidak bergantung pada zona waktu server atau koneksi.
--
-- REVISI QC-2: desain kandidat berdasarkan audit source Laravel main @ 088ef3e dan temuan QC-1.
-- Target tepat 12 tabel fisik (11 domain + migrations). Hitungan statis saat disiapkan: 23 FK, 36 CHECK, 13 UNIQUE, 4 generated columns.
-- Ini BELUM FINAL sampai uji MySQL 8.0.30, migrasi dump asli, dan adaptasi Laravel lulus.
-- Yang berubah hanya: NULL/NOT NULL, CHECK, index, dan constraint. Ringkasan:
--   * Nilai enum pada VARCHAR dibandingkan dengan collation utf8mb4_0900_bin (NO PAD, peka huruf besar/kecil
--     dan aksen). Collation kolom (utf8mb4_0900_ai_ci) membuat 'KASIR' = 'kasir' = 'kasír', padahal Laravel
--     membandingkan string secara persis.
--   * Batas nominal rupiah = 2^53-1 = 9007199254740991 (aman bagi int PHP, float PHP, Number JavaScript, JSON).
--     Disebut MAKS_RUPIAH di komentar. Kolom BIGINT UNSIGNED sendiri menerima sampai 1,8e19.
--   * Semua CHECK ditulis aman-NULL: CHECK MySQL LOLOS bila hasilnya NULL, jadi setiap operan yang dapat NULL
--     diberi pelindung IS NOT NULL.
--   * CHECK hanya menjamin satu baris. Jaminan lintas tabel hanya dari FK/UNIQUE (lihat INVARIAN_LARAVEL.md).
-- DDL MySQL tidak dapat di-ROLLBACK. Terapkan hanya pada database kosong yang sengaja dibuat untuk uji.
-- ============================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1. pengguna --------------------------------------------------------------
CREATE TABLE `pengguna` (
  `nomor_pengguna`        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_lengkap`          VARCHAR(150) NOT NULL,
  `nama_pengguna`         VARCHAR(80)  NOT NULL,
  `alamat_surel`          VARCHAR(100) NULL,
  `alamat_surel_terverifikasi_pada` DATETIME NULL,
  `nilai_hash_kata_sandi` VARCHAR(100) NOT NULL,
  `peran_pengguna`        VARCHAR(10)  NOT NULL,
  `status_akun_aktif`     TINYINT(1)   NOT NULL DEFAULT 1,
  `wajib_ganti_kata_sandi` TINYINT(1) NOT NULL DEFAULT 0,
  `token_pengingat_sesi`  VARCHAR(100) NULL,
  `dibuat_pada`           DATETIME     NOT NULL DEFAULT (UTC_TIMESTAMP()),
  `diperbarui_pada`       DATETIME     NULL,
  PRIMARY KEY (`nomor_pengguna`),
  UNIQUE KEY `uq_pengguna_nama_pengguna` (`nama_pengguna`),
  UNIQUE KEY `uq_pengguna_alamat_surel` (`alamat_surel`),
  CONSTRAINT `chk_pengguna_peran` CHECK (`peran_pengguna` COLLATE utf8mb4_0900_bin IN ('kasir','admin','owner')),
  CONSTRAINT `chk_pengguna_status_aktif` CHECK (`status_akun_aktif` IN (0,1)),
  CONSTRAINT `chk_pengguna_wajib_ganti` CHECK (`wajib_ganti_kata_sandi` IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 2. kode pemulihan kata sandi Kasir ----------------------------------------
CREATE TABLE `bantuan_penggantian_kata_sandi_kasir` (
  `nomor_bantuan_penggantian_kata_sandi` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor_pengguna_kasir`          BIGINT UNSIGNED NOT NULL,
  `nomor_pengguna_admin_penerbit` BIGINT UNSIGNED NOT NULL,
  `nilai_hash_kode_penggantian`   VARCHAR(100) NOT NULL,
  `berlaku_sampai`                DATETIME NOT NULL,
  `digunakan_pada`                DATETIME NULL,
  `dibatalkan_pada`               DATETIME NULL,
  `jumlah_percobaan_gagal`        SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `dibuat_pada`                   DATETIME NOT NULL DEFAULT (UTC_TIMESTAMP()),
  `diperbarui_pada`               DATETIME NULL,
  PRIMARY KEY (`nomor_bantuan_penggantian_kata_sandi`),
  KEY `ix_bantuan_kata_sandi_kasir_aktif` (`nomor_pengguna_kasir`,`digunakan_pada`,`dibatalkan_pada`,`berlaku_sampai`),
  KEY `fk_bantuan_kata_sandi_admin` (`nomor_pengguna_admin_penerbit`),
  CONSTRAINT `fk_bantuan_kata_sandi_kasir` FOREIGN KEY (`nomor_pengguna_kasir`) REFERENCES `pengguna` (`nomor_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_bantuan_kata_sandi_admin` FOREIGN KEY (`nomor_pengguna_admin_penerbit`) REFERENCES `pengguna` (`nomor_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 3. layanan ------------------------------------------------------------------
CREATE TABLE `layanan` (
  `nomor_layanan`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_layanan`            VARCHAR(120) NOT NULL,
  `deskripsi_layanan`       TEXT NULL,
  `satuan_perhitungan`      VARCHAR(10)  NOT NULL,
  `tarif_per_satuan_rupiah` BIGINT UNSIGNED NOT NULL,
  `lama_pengerjaan_hari`    SMALLINT UNSIGNED NOT NULL,
  `status_layanan_aktif`    TINYINT(1) NOT NULL DEFAULT 1,
  `dibuat_pada`             DATETIME NOT NULL DEFAULT (UTC_TIMESTAMP()),
  `diperbarui_pada`         DATETIME NULL,
  PRIMARY KEY (`nomor_layanan`),
  UNIQUE KEY `uq_layanan_nama` (`nama_layanan`),
  CONSTRAINT `chk_layanan_satuan` CHECK (`satuan_perhitungan` COLLATE utf8mb4_0900_bin IN ('kg','pasang')),
  CONSTRAINT `chk_layanan_durasi` CHECK (`lama_pengerjaan_hari` > 0),
  -- MAKS_RUPIAH = 9007199254740991 (2^53-1). Tarif nol ditolak.
  CONSTRAINT `chk_layanan_tarif` CHECK (`tarif_per_satuan_rupiah` BETWEEN 1 AND 9007199254740991),
  CONSTRAINT `chk_layanan_status_aktif` CHECK (`status_layanan_aktif` IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 4. transaksi: profil pelanggan asal + snapshot saat transaksi -------------------------
-- Tabel pelanggan terpisah dikonsolidasikan di sini. Kolom *_asal mempertahankan identitas
-- dan atribut tabel pelanggan lama; kolom *_saat_transaksi mempertahankan snapshot transaksi.
-- nomor_pelanggan_asal hanya referensi ID lama (bukan FK ke tabel yang sudah dikonsolidasikan).
CREATE TABLE `transaksi` (
  `nomor_urutan_transaksi` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_transaksi` VARCHAR(24) NOT NULL,
  `nomor_pelanggan_asal` BIGINT UNSIGNED NULL,
  `kode_pelanggan` CHAR(32) NOT NULL,
  `nama_pelanggan` VARCHAR(150) NOT NULL,
  `nomor_telepon_pelanggan` VARCHAR(30) NOT NULL,
  `alamat_pelanggan` TEXT NOT NULL,
  `nomor_pengguna_pembuat_pelanggan` BIGINT UNSIGNED NULL,
  `pelanggan_dibuat_pada` DATETIME NULL,
  `pelanggan_diperbarui_pada` DATETIME NULL,
  `nama_pelanggan_saat_transaksi` VARCHAR(150) NOT NULL,
  `nomor_telepon_pelanggan_saat_transaksi` VARCHAR(30) NOT NULL,
  `alamat_pelanggan_saat_transaksi` TEXT NOT NULL,
  `nomor_pengguna_pembuat` BIGINT UNSIGNED NOT NULL,
  `nomor_pengguna_kasir_penanggung_jawab` BIGINT UNSIGNED NULL,
  `nomor_pengguna_pencatat` BIGINT UNSIGNED NULL,
  `waktu_transaksi` DATETIME NOT NULL,
  `tanggal_estimasi_selesai` DATE NOT NULL,
  `estimasi_dikunci_pada` DATETIME NULL,
  `status_laundry` VARCHAR(16) NOT NULL DEFAULT 'diproses',
  `status_pembayaran` VARCHAR(16) NOT NULL DEFAULT 'belum_dibayar',
  `total_tagihan_rupiah` BIGINT UNSIGNED NOT NULL,
  `waktu_pengambilan` DATETIME NULL,
  `kunci_pencegah_pengiriman_transaksi_ganda` CHAR(36) NOT NULL,
  `dibuat_pada` DATETIME NOT NULL DEFAULT (UTC_TIMESTAMP()),
  `diperbarui_pada` DATETIME NULL,
  PRIMARY KEY (`nomor_urutan_transaksi`),
  UNIQUE KEY `uq_transaksi_kode` (`kode_transaksi`),
  UNIQUE KEY `uq_transaksi_idempotensi` (`kunci_pencegah_pengiriman_transaksi_ganda`),
  UNIQUE KEY `uq_transaksi_nomor_total` (`nomor_urutan_transaksi`,`total_tagihan_rupiah`),
  KEY `ix_transaksi_pelanggan_asal` (`nomor_pelanggan_asal`),
  KEY `ix_transaksi_pembuat_waktu` (`nomor_pengguna_pembuat`,`waktu_transaksi`),
  KEY `ix_transaksi_penanggung_jawab_status` (`nomor_pengguna_kasir_penanggung_jawab`,`status_laundry`,`status_pembayaran`),
  KEY `ix_transaksi_waktu` (`waktu_transaksi`),
  KEY `ix_transaksi_estimasi` (`tanggal_estimasi_selesai`),
  CONSTRAINT `fk_transaksi_pengguna_pembuat` FOREIGN KEY (`nomor_pengguna_pembuat`) REFERENCES `pengguna` (`nomor_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_transaksi_pengguna_penanggung_jawab` FOREIGN KEY (`nomor_pengguna_kasir_penanggung_jawab`) REFERENCES `pengguna` (`nomor_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_transaksi_pengguna_pencatat` FOREIGN KEY (`nomor_pengguna_pencatat`) REFERENCES `pengguna` (`nomor_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_transaksi_pengguna_pembuat_pelanggan` FOREIGN KEY (`nomor_pengguna_pembuat_pelanggan`) REFERENCES `pengguna` (`nomor_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `chk_transaksi_status_laundry` CHECK (`status_laundry` COLLATE utf8mb4_0900_bin IN ('diproses','siap_diambil','sudah_diambil')),
  CONSTRAINT `chk_transaksi_status_pembayaran` CHECK (`status_pembayaran` COLLATE utf8mb4_0900_bin IN ('belum_dibayar','lunas')),
  CONSTRAINT `chk_transaksi_total` CHECK (`total_tagihan_rupiah` BETWEEN 1 AND 9007199254740991),
  CONSTRAINT `chk_transaksi_kode_format` CHECK (REGEXP_LIKE(`kode_transaksi`, '^[^-]+-[0-9]{8}-[0-9]{4}$', 'c') AND RIGHT(`kode_transaksi`, 4) <> '0000'),
  CONSTRAINT `chk_transaksi_pengambilan` CHECK ((`status_laundry` COLLATE utf8mb4_0900_bin = 'sudah_diambil') = (`waktu_pengambilan` IS NOT NULL)),
  CONSTRAINT `chk_transaksi_waktu_pengambilan` CHECK (`waktu_pengambilan` IS NULL OR `waktu_pengambilan` >= `waktu_transaksi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;


-- 5. rincian layanan per transaksi ----------------------------------------------
CREATE TABLE `rincian_transaksi` (
  `nomor_rincian_transaksi` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor_urutan_transaksi`  BIGINT UNSIGNED NOT NULL,
  `nomor_layanan`           BIGINT UNSIGNED NOT NULL,
  `nama_layanan_saat_transaksi` VARCHAR(120) NOT NULL,
  `satuan_saat_transaksi`   VARCHAR(10) NOT NULL,
  `jumlah_layanan`          INT UNSIGNED NOT NULL,
  `tarif_satuan_saat_transaksi_rupiah` BIGINT UNSIGNED NOT NULL,
  `lama_pengerjaan_saat_transaksi_hari` SMALLINT UNSIGNED NOT NULL,
  `subtotal_rupiah`         BIGINT UNSIGNED NOT NULL,
  `dibuat_pada`             DATETIME NOT NULL DEFAULT (UTC_TIMESTAMP()),
  PRIMARY KEY (`nomor_rincian_transaksi`),
  KEY `ix_rincian_transaksi_induk` (`nomor_urutan_transaksi`),
  KEY `ix_rincian_layanan` (`nomor_layanan`),
  CONSTRAINT `fk_rincian_transaksi_induk` FOREIGN KEY (`nomor_urutan_transaksi`) REFERENCES `transaksi` (`nomor_urutan_transaksi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_rincian_layanan` FOREIGN KEY (`nomor_layanan`) REFERENCES `layanan` (`nomor_layanan`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `chk_rincian_satuan`   CHECK (`satuan_saat_transaksi` COLLATE utf8mb4_0900_bin IN ('kg','pasang')),
  CONSTRAINT `chk_rincian_jumlah`   CHECK (`jumlah_layanan` > 0),
  CONSTRAINT `chk_rincian_durasi`   CHECK (`lama_pengerjaan_saat_transaksi_hari` > 0),
  CONSTRAINT `chk_rincian_nominal`  CHECK (`tarif_satuan_saat_transaksi_rupiah` BETWEEN 1 AND 9007199254740991
                                       AND `subtotal_rupiah` BETWEEN 1 AND 9007199254740991),
  -- Perkalian dilakukan dalam DECIMAL agar hasil kali yang meluap BIGINT tidak memicu error 1690, melainkan ditolak oleh CHECK ini.
  CONSTRAINT `chk_rincian_subtotal` CHECK (CAST(`subtotal_rupiah` AS DECIMAL(30,0))
                                       = CAST(`jumlah_layanan` AS DECIMAL(30,0)) * CAST(`tarif_satuan_saat_transaksi_rupiah` AS DECIMAL(30,0)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 6. penghitung nomor transaksi harian ---------------------------------------------
CREATE TABLE `penghitung_nomor_transaksi` (
  `tanggal_operasional`      DATE NOT NULL,
  `nomor_terakhir_digunakan` INT UNSIGNED NOT NULL DEFAULT 0,
  `diperbarui_pada`          DATETIME NOT NULL DEFAULT (UTC_TIMESTAMP()),
  PRIMARY KEY (`tanggal_operasional`),
  -- Batas bisnis, bukan batas tipe: maksimal 9.999 transaksi per hari. Kenaikan ke 10000 ditolak (error 3819) dan membatalkan transaksi DB pemanggil.
  CONSTRAINT `chk_penghitung_nomor_harian` CHECK (`nomor_terakhir_digunakan` BETWEEN 0 AND 9999)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 7. pembayaran: catatan pembayaran tunai + satu catatan efektif per transaksi --------
-- Koreksi dan rekonsiliasi berulang disimpan sebagai event terstruktur di catatan_aktivitas_pengguna.
-- Setiap catatan audit memiliki FK langsung ke pembayaran dan transaksi, bukan disimpan sebagai
-- satu set kolom yang membatasi hanya satu koreksi/rekonsiliasi seumur hidup.
CREATE TABLE `pembayaran` (
  `nomor_pembayaran` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor_urutan_transaksi` BIGINT UNSIGNED NOT NULL,
  `jumlah_tagihan_dibayar_rupiah` BIGINT UNSIGNED NOT NULL,
  `uang_diterima_rupiah` BIGINT UNSIGNED NOT NULL,
  `uang_kembalian_rupiah` BIGINT UNSIGNED GENERATED ALWAYS AS (`uang_diterima_rupiah` - `jumlah_tagihan_dibayar_rupiah`) STORED,
  `metode_pembayaran` VARCHAR(10) NOT NULL DEFAULT 'tunai',
  `nomor_pengguna_penerima_uang` BIGINT UNSIGNED NOT NULL,
  `nomor_pengguna_pencatat_pembayaran` BIGINT UNSIGNED NOT NULL,
  `waktu_penerimaan_uang` DATETIME NOT NULL,
  `status_catatan_pembayaran` VARCHAR(10) NOT NULL DEFAULT 'sah',
  `kunci_pencegah_pencatatan_pembayaran_ganda` CHAR(36) NOT NULL,
  `nomor_transaksi_pembayaran_efektif` BIGINT UNSIGNED GENERATED ALWAYS AS
      (CASE WHEN `status_catatan_pembayaran` = 'sah' THEN `nomor_urutan_transaksi` ELSE NULL END) STORED,
  `dibuat_pada` DATETIME NOT NULL DEFAULT (UTC_TIMESTAMP()),
  `diperbarui_pada` DATETIME NULL,
  PRIMARY KEY (`nomor_pembayaran`),
  UNIQUE KEY `uq_pembayaran_kunci_idempotensi` (`kunci_pencegah_pencatatan_pembayaran_ganda`),
  UNIQUE KEY `uq_pembayaran_id_transaksi` (`nomor_pembayaran`,`nomor_urutan_transaksi`),
  UNIQUE KEY `uq_pembayaran_satu_catatan_efektif` (`nomor_transaksi_pembayaran_efektif`),
  KEY `ix_pembayaran_transaksi_jumlah` (`nomor_urutan_transaksi`,`jumlah_tagihan_dibayar_rupiah`),
  KEY `ix_pembayaran_waktu_penerimaan` (`waktu_penerimaan_uang`),
  KEY `ix_pembayaran_pengguna_penerima` (`nomor_pengguna_penerima_uang`),
  KEY `ix_pembayaran_pengguna_pencatat` (`nomor_pengguna_pencatat_pembayaran`),
  CONSTRAINT `fk_pembayaran_transaksi_total` FOREIGN KEY (`nomor_urutan_transaksi`,`jumlah_tagihan_dibayar_rupiah`) REFERENCES `transaksi` (`nomor_urutan_transaksi`,`total_tagihan_rupiah`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_pembayaran_pengguna_penerima` FOREIGN KEY (`nomor_pengguna_penerima_uang`) REFERENCES `pengguna` (`nomor_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_pembayaran_pengguna_pencatat` FOREIGN KEY (`nomor_pengguna_pencatat_pembayaran`) REFERENCES `pengguna` (`nomor_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `chk_pembayaran_status_catatan` CHECK (`status_catatan_pembayaran` COLLATE utf8mb4_0900_bin IN ('sah','dikoreksi')),
  CONSTRAINT `chk_pembayaran_metode` CHECK (`metode_pembayaran` COLLATE utf8mb4_0900_bin = 'tunai'),
  CONSTRAINT `chk_pembayaran_nominal` CHECK (`jumlah_tagihan_dibayar_rupiah` BETWEEN 1 AND 9007199254740991
      AND `uang_diterima_rupiah` BETWEEN `jumlah_tagihan_dibayar_rupiah` AND 9007199254740991)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;


-- 8. penerbitan nota (snapshot per cetak; lebar 80 mm) ------------------------------
CREATE TABLE `penerbitan_nota` (
  `nomor_penerbitan_nota` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor_urutan_transaksi` BIGINT UNSIGNED NOT NULL,
  `jenis_nota` VARCHAR(16) NOT NULL,
  `nomor_terbitan` INT UNSIGNED NOT NULL,
  `penanda_nota_salinan` TINYINT(1) GENERATED ALWAYS AS (`nomor_terbitan` > 1) STORED,
  `nomor_pengguna_peminta` BIGINT UNSIGNED NOT NULL,
  `waktu_permintaan_cetak` DATETIME NOT NULL,
  `ukuran_kertas` VARCHAR(10) NOT NULL DEFAULT '80mm',
  `data_nota_pada_saat_penerbitan` JSON NOT NULL,
  PRIMARY KEY (`nomor_penerbitan_nota`),
  UNIQUE KEY `uq_penerbitan_nota_urutan_jenis` (`nomor_urutan_transaksi`,`jenis_nota`,`nomor_terbitan`),
  KEY `ix_penerbitan_nota_peminta_waktu` (`nomor_pengguna_peminta`,`waktu_permintaan_cetak`),
  CONSTRAINT `fk_penerbitan_nota_transaksi` FOREIGN KEY (`nomor_urutan_transaksi`) REFERENCES `transaksi` (`nomor_urutan_transaksi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_penerbitan_nota_pengguna` FOREIGN KEY (`nomor_pengguna_peminta`) REFERENCES `pengguna` (`nomor_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `chk_penerbitan_nota_jenis` CHECK (`jenis_nota` COLLATE utf8mb4_0900_bin IN ('belum_dibayar','lunas')),
  CONSTRAINT `chk_penerbitan_nota_urutan` CHECK (`nomor_terbitan` > 0),
  CONSTRAINT `chk_penerbitan_nota_kertas` CHECK (`ukuran_kertas` COLLATE utf8mb4_0900_bin = '80mm'),
  CONSTRAINT `chk_penerbitan_nota_snapshot` CHECK (JSON_TYPE(`data_nota_pada_saat_penerbitan`) = 'OBJECT')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;


-- 9. riwayat transaksi: perubahan status laundry dan perubahan estimasi ----------------------
CREATE TABLE `riwayat_transaksi` (
  `nomor_riwayat_transaksi` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor_urutan_transaksi`  BIGINT UNSIGNED NOT NULL,
  `jenis_peristiwa`         VARCHAR(16) NOT NULL,
  `status_sebelumnya`       VARCHAR(16) NULL,
  `status_sesudahnya`       VARCHAR(16) NULL,
  `estimasi_sebelumnya`     DATE NULL,
  `estimasi_sesudahnya`     DATE NULL,
  `alasan_perubahan`        TEXT NULL,
  `nomor_pengguna_pengubah` BIGINT UNSIGNED NOT NULL,
  `waktu_perubahan`         DATETIME NOT NULL,
  PRIMARY KEY (`nomor_riwayat_transaksi`),
  KEY `ix_riwayat_transaksi_waktu` (`nomor_urutan_transaksi`,`waktu_perubahan`),
  KEY `ix_riwayat_transaksi_selesai` (`status_sesudahnya`,`nomor_urutan_transaksi`,`waktu_perubahan`),
  KEY `fk_riwayat_transaksi_pengubah` (`nomor_pengguna_pengubah`),
  -- Event AWAL (status_sebelumnya NULL / estimasi_sebelumnya NULL) paling banyak satu per transaksi per jenis.
  -- Indeks fungsional: kolom tersembunyi milik indeks, bukan kolom tabel. Baris dengan ekspresi NULL tidak dibatasi.
  UNIQUE KEY `uq_riwayat_transaksi_satu_awal` (`nomor_urutan_transaksi`,`jenis_peristiwa`,
      ((CASE WHEN `status_sebelumnya` IS NULL AND `estimasi_sebelumnya` IS NULL THEN 1 END))),
  CONSTRAINT `fk_riwayat_transaksi_transaksi` FOREIGN KEY (`nomor_urutan_transaksi`) REFERENCES `transaksi` (`nomor_urutan_transaksi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_riwayat_transaksi_pengubah` FOREIGN KEY (`nomor_pengguna_pengubah`) REFERENCES `pengguna` (`nomor_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  -- Bentuk baris, ditulis aman-NULL (cabang status: status_sesudahnya WAJIB terisi; sebelumnya boleh NULL hanya untuk event awal).
  CONSTRAINT `chk_riwayat_transaksi_bentuk` CHECK (
      (`jenis_peristiwa` COLLATE utf8mb4_0900_bin = 'status_laundry'
         AND `status_sesudahnya` IS NOT NULL
         AND `status_sesudahnya` COLLATE utf8mb4_0900_bin IN ('diproses','siap_diambil','sudah_diambil')
         AND (`status_sebelumnya` IS NULL OR `status_sebelumnya` COLLATE utf8mb4_0900_bin IN ('diproses','siap_diambil','sudah_diambil'))
         AND `estimasi_sebelumnya` IS NULL AND `estimasi_sesudahnya` IS NULL)
   OR (`jenis_peristiwa` COLLATE utf8mb4_0900_bin = 'estimasi'
         AND `estimasi_sesudahnya` IS NOT NULL
         AND `status_sebelumnya` IS NULL AND `status_sesudahnya` IS NULL
         AND (`estimasi_sebelumnya` IS NULL OR `estimasi_sebelumnya` <> `estimasi_sesudahnya`))),
  -- Event awal status = pencatatan keadaan 'diproses'. Event lanjutan wajib punya status_sebelumnya dan benar-benar berubah.
  CONSTRAINT `chk_riwayat_transaksi_status_awal_lanjutan` CHECK (
      `jenis_peristiwa` COLLATE utf8mb4_0900_bin <> 'status_laundry'
   OR (`status_sebelumnya` IS NULL AND `status_sesudahnya` COLLATE utf8mb4_0900_bin = 'diproses')
   OR (`status_sebelumnya` IS NOT NULL AND `status_sesudahnya` IS NOT NULL
       AND `status_sebelumnya` COLLATE utf8mb4_0900_bin <> `status_sesudahnya` COLLATE utf8mb4_0900_bin)),
  -- Rollback (peringkat turun: diproses < siap_diambil < sudah_diambil) wajib beralasan.
  CONSTRAINT `chk_riwayat_transaksi_rollback_beralasan` CHECK (
      `jenis_peristiwa` COLLATE utf8mb4_0900_bin <> 'status_laundry'
   OR `status_sebelumnya` IS NULL
   OR FIELD(`status_sebelumnya`, 'diproses','siap_diambil','sudah_diambil') <= FIELD(`status_sesudahnya`, 'diproses','siap_diambil','sudah_diambil')
   OR (`alasan_perubahan` IS NOT NULL AND CHAR_LENGTH(TRIM(`alasan_perubahan`)) > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 10. penugasan Kasir pada transaksi ------------------------------------------------------
CREATE TABLE `penugasan_transaksi` (
  `nomor_penugasan_transaksi` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor_urutan_transaksi`    BIGINT UNSIGNED NOT NULL,
  `nomor_pengguna_kasir`      BIGINT UNSIGNED NOT NULL,
  `sumber_penugasan`          VARCHAR(24) NOT NULL,
  `nomor_pengguna_admin_pemberi` BIGINT UNSIGNED NULL,
  `waktu_penugasan`           DATETIME NOT NULL,
  `status_penugasan`          VARCHAR(10) NOT NULL DEFAULT 'aktif',
  `nomor_pengguna_admin_pencabut` BIGINT UNSIGNED NULL,
  `waktu_pencabutan`          DATETIME NULL,
  `alasan_pencabutan`         TEXT NULL,
  `nomor_transaksi_penugasan_aktif` BIGINT UNSIGNED GENERATED ALWAYS AS
      (CASE WHEN `status_penugasan` = 'aktif' THEN `nomor_urutan_transaksi` ELSE NULL END) STORED,
  `dibuat_pada`               DATETIME NOT NULL DEFAULT (UTC_TIMESTAMP()),
  `diperbarui_pada`           DATETIME NULL,
  PRIMARY KEY (`nomor_penugasan_transaksi`),
  UNIQUE KEY `uq_penugasan_transaksi_satu_aktif` (`nomor_transaksi_penugasan_aktif`),
  KEY `ix_penugasan_transaksi_kasir_status` (`nomor_pengguna_kasir`,`status_penugasan`),
  KEY `ix_penugasan_transaksi_riwayat` (`nomor_urutan_transaksi`,`waktu_penugasan`),
  KEY `fk_penugasan_transaksi_pemberi` (`nomor_pengguna_admin_pemberi`),
  KEY `fk_penugasan_transaksi_pencabut` (`nomor_pengguna_admin_pencabut`),
  CONSTRAINT `fk_penugasan_transaksi_transaksi` FOREIGN KEY (`nomor_urutan_transaksi`) REFERENCES `transaksi` (`nomor_urutan_transaksi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_penugasan_transaksi_kasir` FOREIGN KEY (`nomor_pengguna_kasir`) REFERENCES `pengguna` (`nomor_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_penugasan_transaksi_pemberi` FOREIGN KEY (`nomor_pengguna_admin_pemberi`) REFERENCES `pengguna` (`nomor_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_penugasan_transaksi_pencabut` FOREIGN KEY (`nomor_pengguna_admin_pencabut`) REFERENCES `pengguna` (`nomor_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `chk_penugasan_transaksi_sumber` CHECK (`sumber_penugasan` COLLATE utf8mb4_0900_bin IN ('otomatis_saat_dibuat','admin')),
  CONSTRAINT `chk_penugasan_transaksi_pemberi_sumber` CHECK (
      (`sumber_penugasan` COLLATE utf8mb4_0900_bin = 'otomatis_saat_dibuat' AND `nomor_pengguna_admin_pemberi` IS NULL)
      OR (`sumber_penugasan` COLLATE utf8mb4_0900_bin = 'admin' AND `nomor_pengguna_admin_pemberi` IS NOT NULL)),
  CONSTRAINT `chk_penugasan_transaksi_status` CHECK (`status_penugasan` COLLATE utf8mb4_0900_bin IN ('aktif','digantikan','dicabut')),
  CONSTRAINT `chk_penugasan_transaksi_urutan_waktu` CHECK (`waktu_pencabutan` IS NULL OR `waktu_pencabutan` >= `waktu_penugasan`),
  CONSTRAINT `chk_penugasan_transaksi_pencabutan_lengkap` CHECK (
      (`status_penugasan` = 'aktif') = (`waktu_pencabutan` IS NULL)
      AND (`waktu_pencabutan` IS NULL) = (`nomor_pengguna_admin_pencabut` IS NULL)
      AND (`waktu_pencabutan` IS NOT NULL OR `alasan_pencabutan` IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 11. catatan aktivitas pengguna: audit umum + event koreksi/rekonsiliasi berulang --------
-- Metadata peristiwa pembayaran penting disimpan dalam kolom typed; JSON tetap menjadi snapshot
-- before/after generik. Ini menjaga filter, FK, CHECK, dan audit tanpa menambah tabel ke-12.
-- Jangan masukkan kata sandi, hash kata sandi, token, atau kode pemulihan ke payload audit.
CREATE TABLE `catatan_aktivitas_pengguna` (
  `nomor_catatan_aktivitas` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor_pengguna_pelaku` BIGINT UNSIGNED NULL,
  `nama_tindakan` VARCHAR(100) NOT NULL,
  `jenis_data_sasaran` VARCHAR(100) NOT NULL,
  `nomor_data_sasaran` BIGINT UNSIGNED NULL,
  `nomor_urutan_transaksi_terkait` BIGINT UNSIGNED NULL,
  `nomor_pembayaran_terkait` BIGINT UNSIGNED NULL,
  `nomor_pengguna_kasir_penerima_uang` BIGINT UNSIGNED NULL,
  `jumlah_uang_diterima_rupiah` BIGINT UNSIGNED NULL,
  `waktu_penerimaan_sebenarnya` DATETIME NULL,
  `referensi_catatan_insiden` VARCHAR(100) NULL,
  `hasil_pemeriksaan` TEXT NULL,
  `status_pembayaran_sebelumnya` VARCHAR(16) NULL,
  `status_pembayaran_sesudahnya` VARCHAR(16) NULL,
  `jumlah_rupiah_sebelumnya` BIGINT UNSIGNED NULL,
  `jumlah_rupiah_sesudahnya` BIGINT UNSIGNED NULL,
  `kode_pengecualian_koreksi` VARCHAR(30) NULL,
  `data_sebelumnya` JSON NULL,
  `data_sesudahnya` JSON NULL,
  `alasan_tindakan` TEXT NULL,
  `nomor_permintaan` VARCHAR(100) NULL,
  `waktu_aktivitas` DATETIME NOT NULL,
  PRIMARY KEY (`nomor_catatan_aktivitas`),
  KEY `ix_catatan_aktivitas_pengguna_waktu` (`nomor_pengguna_pelaku`,`waktu_aktivitas`),
  KEY `ix_catatan_aktivitas_sasaran` (`jenis_data_sasaran`,`nomor_data_sasaran`),
  KEY `ix_catatan_aktivitas_transaksi_waktu` (`nomor_urutan_transaksi_terkait`,`waktu_aktivitas`),
  KEY `ix_catatan_aktivitas_pembayaran_waktu` (`nomor_pembayaran_terkait`,`waktu_aktivitas`),
  KEY `ix_catatan_aktivitas_kasir_penerima` (`nomor_pengguna_kasir_penerima_uang`,`waktu_penerimaan_sebenarnya`),
  KEY `ix_catatan_aktivitas_permintaan` (`nomor_permintaan`),
  UNIQUE KEY `uq_catatan_aktivitas_referensi_insiden` (`referensi_catatan_insiden`),
  CONSTRAINT `fk_catatan_aktivitas_pengguna` FOREIGN KEY (`nomor_pengguna_pelaku`) REFERENCES `pengguna` (`nomor_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_catatan_aktivitas_kasir_penerima` FOREIGN KEY (`nomor_pengguna_kasir_penerima_uang`) REFERENCES `pengguna` (`nomor_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_catatan_aktivitas_transaksi` FOREIGN KEY (`nomor_urutan_transaksi_terkait`) REFERENCES `transaksi` (`nomor_urutan_transaksi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_catatan_aktivitas_pembayaran_transaksi` FOREIGN KEY (`nomor_pembayaran_terkait`,`nomor_urutan_transaksi_terkait`) REFERENCES `pembayaran` (`nomor_pembayaran`,`nomor_urutan_transaksi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `chk_catatan_aktivitas_pembayaran_context` CHECK (
    (`nomor_pembayaran_terkait` IS NULL AND `nomor_urutan_transaksi_terkait` IS NULL)
    OR (`nomor_pembayaran_terkait` IS NOT NULL AND `nomor_urutan_transaksi_terkait` IS NOT NULL)
  ),
  CONSTRAINT `chk_catatan_aktivitas_koreksi_pembayaran` CHECK (
    (`nama_tindakan` COLLATE utf8mb4_0900_bin = 'pembayaran_dikoreksi'
      AND `jenis_data_sasaran` COLLATE utf8mb4_0900_bin = 'pembayaran'
      AND `nomor_pengguna_pelaku` IS NOT NULL
      AND `nomor_pembayaran_terkait` IS NOT NULL AND `nomor_urutan_transaksi_terkait` IS NOT NULL
      AND `status_pembayaran_sebelumnya` IS NOT NULL AND `status_pembayaran_sebelumnya` COLLATE utf8mb4_0900_bin = 'lunas'
      AND `status_pembayaran_sesudahnya` IS NOT NULL AND `status_pembayaran_sesudahnya` COLLATE utf8mb4_0900_bin = 'belum_dibayar'
      AND `jumlah_rupiah_sebelumnya` IS NOT NULL AND `jumlah_rupiah_sebelumnya` BETWEEN 1 AND 9007199254740991
      AND `jumlah_rupiah_sesudahnya` IS NOT NULL AND `jumlah_rupiah_sesudahnya` = 0
      AND `kode_pengecualian_koreksi` IS NOT NULL AND `kode_pengecualian_koreksi` COLLATE utf8mb4_0900_bin = 'G1-D3'
      AND `alasan_tindakan` IS NOT NULL AND CHAR_LENGTH(TRIM(`alasan_tindakan`)) > 0
      AND `nomor_pengguna_kasir_penerima_uang` IS NULL
      AND `jumlah_uang_diterima_rupiah` IS NULL AND `waktu_penerimaan_sebenarnya` IS NULL
      AND `referensi_catatan_insiden` IS NULL AND `hasil_pemeriksaan` IS NULL)
    OR (`nama_tindakan` COLLATE utf8mb4_0900_bin = 'pembayaran_direkonsiliasi'
      AND `jenis_data_sasaran` COLLATE utf8mb4_0900_bin = 'pembayaran'
      AND `nomor_pengguna_pelaku` IS NOT NULL
      AND `nomor_pembayaran_terkait` IS NOT NULL AND `nomor_urutan_transaksi_terkait` IS NOT NULL
      AND `nomor_pengguna_kasir_penerima_uang` IS NOT NULL
      AND `jumlah_uang_diterima_rupiah` IS NOT NULL AND `jumlah_uang_diterima_rupiah` BETWEEN 1 AND 9007199254740991
      AND `waktu_penerimaan_sebenarnya` IS NOT NULL
      AND `referensi_catatan_insiden` IS NOT NULL AND CHAR_LENGTH(TRIM(`referensi_catatan_insiden`)) > 0
      AND `hasil_pemeriksaan` IS NOT NULL AND CHAR_LENGTH(TRIM(`hasil_pemeriksaan`)) > 0
      AND `alasan_tindakan` IS NOT NULL AND CHAR_LENGTH(TRIM(`alasan_tindakan`)) > 0
      AND `status_pembayaran_sebelumnya` IS NULL AND `status_pembayaran_sesudahnya` IS NULL
      AND `jumlah_rupiah_sebelumnya` IS NULL AND `jumlah_rupiah_sesudahnya` IS NULL
      AND `kode_pengecualian_koreksi` IS NULL)
    OR (`nama_tindakan` COLLATE utf8mb4_0900_bin NOT IN ('pembayaran_dikoreksi','pembayaran_direkonsiliasi')
      AND `nomor_pengguna_kasir_penerima_uang` IS NULL
      AND `jumlah_uang_diterima_rupiah` IS NULL AND `waktu_penerimaan_sebenarnya` IS NULL
      AND `referensi_catatan_insiden` IS NULL AND `hasil_pemeriksaan` IS NULL
      AND `status_pembayaran_sebelumnya` IS NULL AND `status_pembayaran_sesudahnya` IS NULL
      AND `jumlah_rupiah_sebelumnya` IS NULL AND `jumlah_rupiah_sesudahnya` IS NULL
      AND `kode_pengecualian_koreksi` IS NULL)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;


-- 12. catatan migrasi milik Laravel (isi diatur oleh `php artisan migrate`) ------------------
CREATE TABLE `migrations` (
  `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration` VARCHAR(100) NOT NULL,
  `batch`     INT NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
