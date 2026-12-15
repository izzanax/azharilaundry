<?php

namespace App\Support\Database;

use Illuminate\Database\Connection;
use RuntimeException;

final class AzharilaundrySchemaContract
{
    private const MARKER_TABLE = 'azharilaundry_baseline_pending';

    private const TABLE_COLUMNS = [
        'pengguna' => ['nomor_pengguna','nama_lengkap','nama_pengguna','alamat_surel','alamat_surel_terverifikasi_pada','nilai_hash_kata_sandi','peran_pengguna','status_akun_aktif','wajib_ganti_kata_sandi','token_pengingat_sesi','dibuat_pada','diperbarui_pada'],
        'bantuan_penggantian_kata_sandi_kasir' => ['nomor_bantuan_penggantian_kata_sandi','nomor_pengguna_kasir','nomor_pengguna_admin_penerbit','nilai_hash_kode_penggantian','berlaku_sampai','digunakan_pada','dibatalkan_pada','jumlah_percobaan_gagal','dibuat_pada','diperbarui_pada'],
        'layanan' => ['nomor_layanan','nama_layanan','deskripsi_layanan','satuan_perhitungan','tarif_per_satuan_rupiah','lama_pengerjaan_hari','status_layanan_aktif','dibuat_pada','diperbarui_pada'],
        'transaksi' => ['nomor_urutan_transaksi','kode_transaksi','nomor_pelanggan_asal','kode_pelanggan','nama_pelanggan','nomor_telepon_pelanggan','alamat_pelanggan','nomor_pengguna_pembuat_pelanggan','pelanggan_dibuat_pada','pelanggan_diperbarui_pada','nama_pelanggan_saat_transaksi','nomor_telepon_pelanggan_saat_transaksi','alamat_pelanggan_saat_transaksi','nomor_pengguna_pembuat','nomor_pengguna_kasir_penanggung_jawab','nomor_pengguna_pencatat','waktu_transaksi','tanggal_estimasi_selesai','estimasi_dikunci_pada','status_laundry','status_pembayaran','total_tagihan_rupiah','waktu_pengambilan','kunci_pencegah_pengiriman_transaksi_ganda','dibuat_pada','diperbarui_pada'],
        'rincian_transaksi' => ['nomor_rincian_transaksi','nomor_urutan_transaksi','nomor_layanan','nama_layanan_saat_transaksi','satuan_saat_transaksi','jumlah_layanan','tarif_satuan_saat_transaksi_rupiah','lama_pengerjaan_saat_transaksi_hari','subtotal_rupiah','dibuat_pada'],
        'penghitung_nomor_transaksi' => ['tanggal_operasional','nomor_terakhir_digunakan','diperbarui_pada'],
        'pembayaran' => ['nomor_pembayaran','nomor_urutan_transaksi','jumlah_tagihan_dibayar_rupiah','uang_diterima_rupiah','uang_kembalian_rupiah','metode_pembayaran','nomor_pengguna_penerima_uang','nomor_pengguna_pencatat_pembayaran','waktu_penerimaan_uang','status_catatan_pembayaran','kunci_pencegah_pencatatan_pembayaran_ganda','nomor_transaksi_pembayaran_efektif','dibuat_pada','diperbarui_pada'],
        'penerbitan_nota' => ['nomor_penerbitan_nota','nomor_urutan_transaksi','jenis_nota','nomor_terbitan','penanda_nota_salinan','nomor_pengguna_peminta','waktu_permintaan_cetak','ukuran_kertas','data_nota_pada_saat_penerbitan'],
        'riwayat_transaksi' => ['nomor_riwayat_transaksi','nomor_urutan_transaksi','jenis_peristiwa','status_sebelumnya','status_sesudahnya','estimasi_sebelumnya','estimasi_sesudahnya','alasan_perubahan','nomor_pengguna_pengubah','waktu_perubahan'],
        'penugasan_transaksi' => ['nomor_penugasan_transaksi','nomor_urutan_transaksi','nomor_pengguna_kasir','nomor_pengguna_admin_pemberi','waktu_penugasan','status_penugasan','nomor_pengguna_admin_pencabut','waktu_pencabutan','alasan_pencabutan','nomor_transaksi_penugasan_aktif','dibuat_pada','diperbarui_pada'],
        'catatan_aktivitas_pengguna' => ['nomor_catatan_aktivitas','nomor_pengguna_pelaku','nama_tindakan','jenis_data_sasaran','nomor_data_sasaran','nomor_urutan_transaksi_terkait','nomor_pembayaran_terkait','nomor_pengguna_kasir_penerima_uang','jumlah_uang_diterima_rupiah','waktu_penerimaan_sebenarnya','referensi_catatan_insiden','hasil_pemeriksaan','status_pembayaran_sebelumnya','status_pembayaran_sesudahnya','jumlah_rupiah_sebelumnya','jumlah_rupiah_sesudahnya','kode_pengecualian_koreksi','data_sebelumnya','data_sesudahnya','alasan_tindakan','nomor_permintaan','waktu_aktivitas'],
    ];

    private const PRIMARY_KEYS = [
        'pengguna' => 'nomor_pengguna',
        'bantuan_penggantian_kata_sandi_kasir' => 'nomor_bantuan_penggantian_kata_sandi',
        'layanan' => 'nomor_layanan',
        'transaksi' => 'nomor_urutan_transaksi',
        'rincian_transaksi' => 'nomor_rincian_transaksi',
        'penghitung_nomor_transaksi' => 'tanggal_operasional',
        'pembayaran' => 'nomor_pembayaran',
        'penerbitan_nota' => 'nomor_penerbitan_nota',
        'riwayat_transaksi' => 'nomor_riwayat_transaksi',
        'penugasan_transaksi' => 'nomor_penugasan_transaksi',
        'catatan_aktivitas_pengguna' => 'nomor_catatan_aktivitas',
    ];

    public static function tableNames(): array
    {
        return array_keys(self::TABLE_COLUMNS);
    }

    public static function assertExistingTables(Connection $connection, array $tableNames): void
    {
        $schema = $connection->getSchemaBuilder();
        foreach ($tableNames as $table) {
            if (! isset(self::TABLE_COLUMNS[$table])) {
                throw new RuntimeException("Tabel {$table} bukan bagian dari manifest QC-2.");
            }
            if (! $schema->hasTable($table)) {
                throw new RuntimeException("Tabel target {$table} tidak ditemukan.");
            }
        }
    }

    public static function assertExistingSchema(Connection $connection): void
    {
        if ($connection->getDriverName() !== 'mysql') {
            throw new RuntimeException('QC-2 Azharilaundry hanya mendukung MySQL 8.0.30.');
        }
        $database = $connection->getDatabaseName();
        $tables = $connection->select(
            "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'",
            [$database],
        );
        $names = array_map(static fn (object $row): string => $row->TABLE_NAME, $tables);
        $unexpected = array_values(array_diff($names, [...array_keys(self::TABLE_COLUMNS), 'migrations', self::MARKER_TABLE]));
        $missing = array_values(array_diff([...array_keys(self::TABLE_COLUMNS), 'migrations'], $names));
        if ($unexpected !== [] || $missing !== []) {
            throw new RuntimeException('Manifest tabel QC-2 tidak tepat. Hilang: '.implode(', ', $missing).'; tak dikenal: '.implode(', ', $unexpected).'.');
        }

        foreach (self::TABLE_COLUMNS as $table => $expected) {
            $columns = $connection->select(
                'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
                [$database, $table],
            );
            $actual = array_map(static fn (object $row): string => $row->COLUMN_NAME, $columns);
            $lost = array_values(array_diff($expected, $actual));
            if ($lost !== []) {
                throw new RuntimeException("Tabel {$table} kehilangan kolom: ".implode(', ', $lost).'.');
            }
        }

        $migration = $connection->select(
            'SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,CHARACTER_SET_NAME,COLLATION_NAME,EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
            [$database, 'migrations'],
        );
        $byName = [];
        foreach ($migration as $row) {
            $byName[$row->COLUMN_NAME] = $row;
        }
        if (! isset($byName['id'], $byName['migration'], $byName['batch'])
            || strtolower($byName['migration']->COLUMN_TYPE) !== 'varchar(100)'
            || strtolower($byName['migration']->COLLATION_NAME) !== 'utf8mb4_unicode_ci'
            || strtolower($byName['batch']->COLUMN_TYPE) !== 'int'
            || strtolower($byName['id']->COLUMN_TYPE) !== 'int unsigned') {
            throw new RuntimeException('Kontrak tabel migrations tidak sesuai MySQL Laravel.');
        }
    }

    public static function prepareBaseline(Connection $connection, array $ran): bool
    {
        $schema = $connection->getSchemaBuilder();
        $existing = array_filter(array_keys(self::TABLE_COLUMNS), $schema->hasTable(...));
        if (count($existing) === count(self::TABLE_COLUMNS) && $schema->hasTable('migrations')) {
            self::assertExistingSchema($connection);
            return true;
        }
        return false;
    }

    public static function hasBaselineMarker(Connection $connection): bool
    {
        return $connection->getSchemaBuilder()->hasTable(self::MARKER_TABLE);
    }

    public static function finishBaseline(Connection $connection): void
    {
        if (self::hasBaselineMarker($connection)) {
            $connection->getSchemaBuilder()->drop(self::MARKER_TABLE);
        }
    }

    public static function assertTokenResetSchema(Connection $connection): void
    {
        if (! $connection->getSchemaBuilder()->hasTable('bantuan_penggantian_kata_sandi_kasir')) {
            throw new RuntimeException('Schema bantuan pemulihan Kasir tidak tersedia.');
        }
    }
}
