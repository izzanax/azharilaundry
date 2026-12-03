<?php

namespace App\Support\Database;

use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use RuntimeException;

final class AzharilaundrySchemaContract
{
    private const MARKER_TABLE = 'azharilaundry_baseline_pending';

    /**
     * @var array<string, list<string>>
     */
    private const TABLE_COLUMNS = [
        'bantuan_penggantian_kata_sandi_kasir' => [
            'nomor_bantuan_penggantian_kata_sandi', 'nomor_pengguna_kasir',
            'nomor_pengguna_admin_penerbit', 'nilai_hash_kode_penggantian',
            'berlaku_sampai', 'digunakan_pada', 'dibatalkan_pada',
            'jumlah_percobaan_gagal', 'dibuat_pada', 'diperbarui_pada',
        ],
        'catatan_aktivitas_pengguna' => [
            'nomor_catatan_aktivitas', 'nomor_pengguna_pelaku', 'nama_tindakan',
            'jenis_data_sasaran', 'nomor_data_sasaran', 'data_sebelumnya',
            'data_sesudahnya', 'alasan_tindakan', 'nomor_permintaan', 'waktu_aktivitas',
        ],
        'catatan_operasional' => [
            'nomor_catatan_operasional', 'nomor_urutan_transaksi',
            'nomor_pengguna_pencatat', 'jenis_catatan', 'isi_catatan',
            'waktu_pencatatan',
        ],
        'catatan_rekonsiliasi_pembayaran' => [
            'nomor_catatan_rekonsiliasi', 'nomor_urutan_transaksi',
            'nomor_pembayaran', 'nomor_pengguna_kasir_penerima_uang',
            'nomor_pengguna_admin_pemeriksa', 'jumlah_uang_diterima_rupiah',
            'waktu_penerimaan_sebenarnya', 'referensi_catatan_insiden',
            'alasan_pemeriksaan', 'hasil_pemeriksaan', 'dicatat_pada',
        ],
        'layanan' => [
            'nomor_layanan', 'nama_layanan', 'satuan_perhitungan',
            'tarif_per_satuan_rupiah', 'lama_pengerjaan_hari', 'dibuat_pada',
            'diperbarui_pada', 'deskripsi_layanan', 'status_layanan_aktif',
        ],
        'pelanggan' => [
            'nomor_pelanggan', 'kode_pelanggan', 'nama_pelanggan',
            'nomor_telepon', 'alamat_lengkap', 'nomor_pengguna_pembuat',
            'dibuat_pada', 'diperbarui_pada',
        ],
        'pembayaran' => [
            'nomor_pembayaran', 'nomor_urutan_transaksi',
            'jumlah_tagihan_dibayar_rupiah', 'uang_diterima_rupiah',
            'uang_kembalian_rupiah', 'metode_pembayaran',
            'nomor_pengguna_penerima_uang', 'nomor_pengguna_pencatat_pembayaran',
            'waktu_penerimaan_uang', 'status_catatan_pembayaran',
            'kunci_pencegah_pencatatan_pembayaran_ganda',
            'nomor_transaksi_pembayaran_efektif', 'dibuat_pada', 'diperbarui_pada',
        ],
        'penerbitan_nota' => [
            'nomor_penerbitan_nota', 'nomor_urutan_transaksi', 'jenis_nota',
            'nomor_terbitan', 'penanda_nota_salinan', 'nomor_pengguna_peminta',
            'waktu_permintaan_cetak', 'ukuran_kertas',
            'data_nota_pada_saat_penerbitan',
        ],
        'pengguna' => [
            'nomor_pengguna', 'nama_lengkap', 'nama_pengguna', 'alamat_surel',
            'nilai_hash_kata_sandi', 'peran_pengguna', 'status_akun_aktif',
            'alamat_surel_terverifikasi_pada', 'token_pengingat_sesi',
            'dibuat_pada', 'diperbarui_pada',
        ],
        'penghitung_nomor_transaksi' => [
            'tanggal_operasional', 'nomor_terakhir_digunakan', 'diperbarui_pada',
        ],
        'rincian_transaksi' => [
            'nomor_rincian_transaksi', 'nomor_urutan_transaksi', 'nomor_layanan',
            'nama_layanan_saat_transaksi', 'satuan_saat_transaksi', 'jumlah_layanan',
            'tarif_satuan_saat_transaksi_rupiah',
            'lama_pengerjaan_saat_transaksi_hari', 'subtotal_rupiah', 'dibuat_pada',
        ],
        'riwayat_koreksi_pembayaran' => [
            'nomor_riwayat_koreksi_pembayaran', 'nomor_pembayaran',
            'status_pembayaran_sebelumnya', 'status_pembayaran_sesudahnya',
            'jumlah_rupiah_sebelumnya', 'jumlah_rupiah_sesudahnya',
            'alasan_koreksi', 'kode_pengecualian_koreksi',
            'nomor_pengguna_pengoreksi', 'waktu_koreksi',
        ],
        'riwayat_penugasan_transaksi' => [
            'nomor_riwayat_penugasan', 'nomor_urutan_transaksi',
            'nomor_pengguna_kasir_yang_ditugaskan', 'sumber_penugasan',
            'nomor_pengguna_admin_pemberi_penugasan', 'waktu_penugasan',
            'nomor_pengguna_admin_pencabut_penugasan', 'waktu_pencabutan_penugasan',
            'alasan_perubahan_penugasan', 'status_penugasan',
            'nomor_transaksi_penugasan_aktif', 'dibuat_pada', 'diperbarui_pada',
        ],
        'riwayat_perubahan_data_pelanggan' => [
            'nomor_riwayat_perubahan_pelanggan', 'nomor_pelanggan',
            'nama_data_yang_diubah', 'nilai_sebelumnya', 'nilai_sesudahnya',
            'alasan_perubahan', 'nomor_pengguna_pengubah', 'waktu_perubahan',
        ],
        'riwayat_perubahan_estimasi' => [
            'nomor_riwayat_estimasi', 'nomor_urutan_transaksi',
            'tanggal_estimasi_sebelumnya', 'tanggal_estimasi_baru',
            'alasan_perubahan', 'nomor_pengguna_pengubah', 'waktu_perubahan',
        ],
        'riwayat_perubahan_status_laundry' => [
            'nomor_riwayat_status_laundry', 'nomor_urutan_transaksi',
            'status_sebelumnya', 'status_sesudahnya', 'nomor_pengguna_pengubah',
            'alasan_perubahan', 'waktu_perubahan',
        ],
        'transaksi' => [
            'nomor_urutan_transaksi', 'kode_transaksi', 'nomor_pelanggan',
            'nomor_pengguna_pembuat', 'nomor_pengguna_kasir_penanggung_jawab',
            'nomor_pengguna_pencatat', 'waktu_transaksi',
            'tanggal_estimasi_selesai', 'estimasi_dikunci_pada', 'status_laundry',
            'status_pembayaran', 'total_tagihan_rupiah',
            'kunci_pencegah_pengiriman_transaksi_ganda', 'waktu_pengambilan',
            'nama_pelanggan_saat_transaksi',
            'nomor_telepon_pelanggan_saat_transaksi',
            'alamat_pelanggan_saat_transaksi', 'dibuat_pada', 'diperbarui_pada',
        ],
    ];

    /**
     * @var array<string, string>
     */
    private const PRIMARY_KEYS = [
        'bantuan_penggantian_kata_sandi_kasir' => 'nomor_bantuan_penggantian_kata_sandi',
        'catatan_aktivitas_pengguna' => 'nomor_catatan_aktivitas',
        'catatan_operasional' => 'nomor_catatan_operasional',
        'catatan_rekonsiliasi_pembayaran' => 'nomor_catatan_rekonsiliasi',
        'layanan' => 'nomor_layanan',
        'pelanggan' => 'nomor_pelanggan',
        'pembayaran' => 'nomor_pembayaran',
        'penerbitan_nota' => 'nomor_penerbitan_nota',
        'pengguna' => 'nomor_pengguna',
        'penghitung_nomor_transaksi' => 'tanggal_operasional',
        'rincian_transaksi' => 'nomor_rincian_transaksi',
        'riwayat_koreksi_pembayaran' => 'nomor_riwayat_koreksi_pembayaran',
        'riwayat_penugasan_transaksi' => 'nomor_riwayat_penugasan',
        'riwayat_perubahan_data_pelanggan' => 'nomor_riwayat_perubahan_pelanggan',
        'riwayat_perubahan_estimasi' => 'nomor_riwayat_estimasi',
        'riwayat_perubahan_status_laundry' => 'nomor_riwayat_status_laundry',
        'transaksi' => 'nomor_urutan_transaksi',
    ];

    /**
     * @var array<string, list<list<string>>>
     */
    private const UNIQUE_INDEXES = [
        'layanan' => [['nama_layanan']],
        'pelanggan' => [['kode_pelanggan']],
        'pembayaran' => [
            ['kunci_pencegah_pencatatan_pembayaran_ganda'],
            ['nomor_transaksi_pembayaran_efektif'],
        ],
        'penerbitan_nota' => [['nomor_urutan_transaksi', 'jenis_nota', 'nomor_terbitan']],
        'pengguna' => [['nama_pengguna'], ['alamat_surel']],
        'riwayat_penugasan_transaksi' => [['nomor_transaksi_penugasan_aktif']],
        'transaksi' => [['kode_transaksi'], ['kunci_pencegah_pengiriman_transaksi_ganda']],
    ];

    /**
     * @var list<array{0: string, 1: string, 2: string, 3: string}>
     */
    private const FOREIGN_KEYS = [
        ['bantuan_penggantian_kata_sandi_kasir', 'nomor_pengguna_kasir', 'pengguna', 'nomor_pengguna'],
        ['bantuan_penggantian_kata_sandi_kasir', 'nomor_pengguna_admin_penerbit', 'pengguna', 'nomor_pengguna'],
        ['catatan_aktivitas_pengguna', 'nomor_pengguna_pelaku', 'pengguna', 'nomor_pengguna'],
        ['catatan_operasional', 'nomor_pengguna_pencatat', 'pengguna', 'nomor_pengguna'],
        ['catatan_operasional', 'nomor_urutan_transaksi', 'transaksi', 'nomor_urutan_transaksi'],
        ['catatan_rekonsiliasi_pembayaran', 'nomor_pengguna_admin_pemeriksa', 'pengguna', 'nomor_pengguna'],
        ['catatan_rekonsiliasi_pembayaran', 'nomor_pengguna_kasir_penerima_uang', 'pengguna', 'nomor_pengguna'],
        ['catatan_rekonsiliasi_pembayaran', 'nomor_pembayaran', 'pembayaran', 'nomor_pembayaran'],
        ['catatan_rekonsiliasi_pembayaran', 'nomor_urutan_transaksi', 'transaksi', 'nomor_urutan_transaksi'],
        ['pelanggan', 'nomor_pengguna_pembuat', 'pengguna', 'nomor_pengguna'],
        ['pembayaran', 'nomor_pengguna_pencatat_pembayaran', 'pengguna', 'nomor_pengguna'],
        ['pembayaran', 'nomor_pengguna_penerima_uang', 'pengguna', 'nomor_pengguna'],
        ['pembayaran', 'nomor_urutan_transaksi', 'transaksi', 'nomor_urutan_transaksi'],
        ['penerbitan_nota', 'nomor_pengguna_peminta', 'pengguna', 'nomor_pengguna'],
        ['penerbitan_nota', 'nomor_urutan_transaksi', 'transaksi', 'nomor_urutan_transaksi'],
        ['rincian_transaksi', 'nomor_layanan', 'layanan', 'nomor_layanan'],
        ['rincian_transaksi', 'nomor_urutan_transaksi', 'transaksi', 'nomor_urutan_transaksi'],
        ['riwayat_koreksi_pembayaran', 'nomor_pembayaran', 'pembayaran', 'nomor_pembayaran'],
        ['riwayat_koreksi_pembayaran', 'nomor_pengguna_pengoreksi', 'pengguna', 'nomor_pengguna'],
        ['riwayat_penugasan_transaksi', 'nomor_pengguna_admin_pemberi_penugasan', 'pengguna', 'nomor_pengguna'],
        ['riwayat_penugasan_transaksi', 'nomor_pengguna_admin_pencabut_penugasan', 'pengguna', 'nomor_pengguna'],
        ['riwayat_penugasan_transaksi', 'nomor_pengguna_kasir_yang_ditugaskan', 'pengguna', 'nomor_pengguna'],
        ['riwayat_penugasan_transaksi', 'nomor_urutan_transaksi', 'transaksi', 'nomor_urutan_transaksi'],
        ['riwayat_perubahan_data_pelanggan', 'nomor_pelanggan', 'pelanggan', 'nomor_pelanggan'],
        ['riwayat_perubahan_data_pelanggan', 'nomor_pengguna_pengubah', 'pengguna', 'nomor_pengguna'],
        ['riwayat_perubahan_estimasi', 'nomor_pengguna_pengubah', 'pengguna', 'nomor_pengguna'],
        ['riwayat_perubahan_estimasi', 'nomor_urutan_transaksi', 'transaksi', 'nomor_urutan_transaksi'],
        ['riwayat_perubahan_status_laundry', 'nomor_pengguna_pengubah', 'pengguna', 'nomor_pengguna'],
        ['riwayat_perubahan_status_laundry', 'nomor_urutan_transaksi', 'transaksi', 'nomor_urutan_transaksi'],
        ['transaksi', 'nomor_pelanggan', 'pelanggan', 'nomor_pelanggan'],
        ['transaksi', 'nomor_pengguna_pembuat', 'pengguna', 'nomor_pengguna'],
        ['transaksi', 'nomor_pengguna_kasir_penanggung_jawab', 'pengguna', 'nomor_pengguna'],
        ['transaksi', 'nomor_pengguna_pencatat', 'pengguna', 'nomor_pengguna'],
    ];

    public static function assertExistingSchema(Connection $connection): void
    {
        if ($connection->getDriverName() !== 'mysql') {
            throw new RuntimeException('Baseline Azharilaundry hanya mendukung MySQL.');
        }

        $database = $connection->getDatabaseName();
        self::assertExistingTables($connection, array_keys(self::TABLE_COLUMNS));
        $tableRows = $connection->select(
            'SELECT TABLE_NAME, ENGINE FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = ?',
            [$database, 'BASE TABLE'],
        );
        $tables = [];
        foreach ($tableRows as $row) {
            $tables[$row->TABLE_NAME] = $row->ENGINE;
        }

        $errors = [];
        foreach (self::TABLE_COLUMNS as $table => $expectedColumns) {
            if (! array_key_exists($table, $tables)) {
                $errors[] = "tabel {$table} tidak ditemukan";

                continue;
            }

            if (strtoupper((string) $tables[$table]) !== 'INNODB') {
                $errors[] = "tabel {$table} menggunakan engine {$tables[$table]}, bukan InnoDB";
            }

            $actualColumns = $connection->select(
                'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION',
                [$database, $table],
            );
            $actualNames = array_map(static fn (object $row): string => $row->COLUMN_NAME, $actualColumns);
            $missing = array_values(array_diff($expectedColumns, $actualNames));

            if ($missing !== []) {
                $errors[] = "tabel {$table} kehilangan kolom: ".implode(', ', $missing);
            }

            $primaryKey = $connection->select(
                'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? ORDER BY ORDINAL_POSITION',
                [$database, $table, 'PRIMARY'],
            );
            $actualPrimary = array_map(static fn (object $row): string => $row->COLUMN_NAME, $primaryKey);
            $expectedPrimary = [self::PRIMARY_KEYS[$table]];

            if ($actualPrimary !== $expectedPrimary) {
                $errors[] = "tabel {$table} memiliki primary key ".json_encode($actualPrimary).', seharusnya '.json_encode($expectedPrimary);
            }
        }

        self::assertCriticalColumns($connection, $database, $errors);
        self::assertForeignKeys($connection, $database, $errors);
        self::assertCustomerIndex($connection, $database, $errors);
        self::assertUniqueIndexes($connection, $database, $errors);

        if ($errors !== []) {
            throw new RuntimeException("Schema Azharilaundry tidak cocok:\n- ".implode("\n- ", $errors));
        }
    }

    /**
     * @return list<string>
     */
    public static function tableNames(): array
    {
        return array_keys(self::TABLE_COLUMNS);
    }

    public static function assertTokenResetSchema(Connection $connection): void
    {
        if ($connection->getDriverName() !== 'mysql') {
            throw new RuntimeException('Schema token reset Azharilaundry hanya mendukung MySQL.');
        }

        $database = $connection->getDatabaseName();
        $table = $connection->selectOne(
            'SELECT ENGINE, TABLE_COLLATION FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
            [$database, 'token_reset_kata_sandi'],
        );
        $columns = $connection->select(
            'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, CHARACTER_SET_NAME, COLLATION_NAME
             FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION',
            [$database, 'token_reset_kata_sandi'],
        );
        $primary = $connection->select(
            'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? ORDER BY ORDINAL_POSITION',
            [$database, 'token_reset_kata_sandi', 'PRIMARY'],
        );
        $actualColumns = array_map(
            static fn (object $column): array => [
                $column->COLUMN_NAME,
                strtolower($column->COLUMN_TYPE),
                $column->IS_NULLABLE,
                $column->CHARACTER_SET_NAME,
                $column->COLLATION_NAME,
            ],
            $columns,
        );

        if (! $table
            || strtoupper((string) $table->ENGINE) !== 'INNODB'
            || $table->TABLE_COLLATION !== 'utf8mb4_unicode_ci'
            || $actualColumns !== [
                ['email', 'varchar(100)', 'NO', 'utf8mb4', 'utf8mb4_unicode_ci'],
                ['token', 'varchar(100)', 'NO', 'utf8mb4', 'utf8mb4_unicode_ci'],
                ['created_at', 'timestamp', 'YES', null, null],
            ]
            || array_map(static fn (object $row): string => $row->COLUMN_NAME, $primary) !== ['email']) {
            throw new RuntimeException('Schema token_reset_kata_sandi tidak sesuai kontrak InnoDB/utf8mb4_unicode_ci.');
        }
    }

    /**
     * @param  list<string>  $ran
     */
    public static function prepareBaseline(Connection $connection, array $ran): bool
    {
        $database = $connection->getDatabaseName();
        $tableRows = $connection->select(
            'SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = ?',
            [$database, 'BASE TABLE'],
        );
        $actualTables = array_map(static fn (object $row): string => $row->TABLE_NAME, $tableRows);
        $existing = array_values(array_intersect(self::tableNames(), $actualTables));
        $markerExists = in_array(self::MARKER_TABLE, $actualTables, true);

        if ($markerExists) {
            self::assertValidMarkerStructure($connection);
            $markerRows = $connection->table(self::MARKER_TABLE)->get(['id', 'state']);
            if ($markerRows->isEmpty() && $existing === [] && $ran === []) {
                self::insertMarkerState($connection);
                $markerRows = $connection->table(self::MARKER_TABLE)->get(['id', 'state']);
            }

            if ($markerRows->count() !== 1
                || (int) $markerRows[0]->id !== 1
                || $markerRows[0]->state !== 'baseline_pending') {
                throw new RuntimeException('Penanda baseline ada tetapi struktur/integritasnya tidak dapat diverifikasi.');
            }
        }

        if (count($existing) === count(self::TABLE_COLUMNS)) {
            self::assertExistingSchema($connection);

            return true;
        }

        if ($existing === []) {
            if ($markerExists) {
                return false;
            }
            if ($ran !== []) {
                throw new RuntimeException('Database berisi riwayat migration tetapi belum memiliki schema domain; baseline fresh ditolak.');
            }

            self::createMarker($connection);

            return false;
        }

        if (! $markerExists) {
            $missing = array_values(array_diff(self::tableNames(), $existing));
            throw new RuntimeException(
                'Schema existing parsial ditolak; tidak membuat tabel domain yang hilang. Tabel yang belum ada: '.implode(', ', $missing)
            );
        }

        self::assertExistingTables($connection, $existing);

        return false;
    }

    public static function hasBaselineMarker(Connection $connection): bool
    {
        return $connection->getSchemaBuilder()->hasTable(self::MARKER_TABLE);
    }

    public static function finishBaseline(Connection $connection): void
    {
        if (! self::hasBaselineMarker($connection)) {
            return;
        }

        self::assertValidMarker($connection);
        self::assertExistingSchema($connection);
        $connection->getSchemaBuilder()->drop(self::MARKER_TABLE);
    }

    /**
     * @param  list<string>  $tableNames
     */
    public static function assertExistingTables(Connection $connection, array $tableNames): void
    {
        if ($connection->getDriverName() !== 'mysql') {
            throw new RuntimeException('Baseline Azharilaundry hanya mendukung MySQL.');
        }

        $database = $connection->getDatabaseName();
        $errors = [];
        foreach ($tableNames as $table) {
            if (! array_key_exists($table, self::TABLE_COLUMNS)) {
                $errors[] = "tabel tak dikenal {$table} terdeteksi dalam pemulihan baseline";

                continue;
            }

            $tableRow = $connection->selectOne(
                'SELECT ENGINE FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
                [$database, $table],
            );
            if (! $tableRow) {
                $errors[] = "tabel {$table} tidak ditemukan";

                continue;
            }
            if (strtoupper((string) $tableRow->ENGINE) !== 'INNODB') {
                $errors[] = "tabel {$table} menggunakan engine {$tableRow->ENGINE}, bukan InnoDB";
            }

            $columns = $connection->select(
                'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
                [$database, $table],
            );
            $actualColumns = array_map(static fn (object $row): string => $row->COLUMN_NAME, $columns);
            $missing = array_values(array_diff(self::TABLE_COLUMNS[$table], $actualColumns));
            if ($missing !== []) {
                $errors[] = "tabel {$table} kehilangan kolom: ".implode(', ', $missing);
            }

            $primary = $connection->select(
                'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? ORDER BY ORDINAL_POSITION',
                [$database, $table, 'PRIMARY'],
            );
            $actualPrimary = array_map(static fn (object $row): string => $row->COLUMN_NAME, $primary);
            if ($actualPrimary !== [self::PRIMARY_KEYS[$table]]) {
                $errors[] = "primary key tabel {$table} tidak sesuai";
            }
        }

        if ($errors !== []) {
            throw new RuntimeException("Struktur tabel baseline tidak dapat dipulihkan:\n- ".implode("\n- ", $errors));
        }
    }

    private static function createMarker(Connection $connection): void
    {
        $connection->getSchemaBuilder()->create(self::MARKER_TABLE, function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->unsignedTinyInteger('id')->primary();
            $table->string('state', 30);
            $table->dateTime('created_at');
        });
        self::insertMarkerState($connection);
    }

    private static function insertMarkerState(Connection $connection): void
    {
        $connection->table(self::MARKER_TABLE)->insert([
            'id' => 1,
            'state' => 'baseline_pending',
            'created_at' => now('UTC')->format('Y-m-d H:i:s'),
        ]);
    }

    private static function assertValidMarker(Connection $connection): void
    {
        self::assertValidMarkerStructure($connection);
        $rows = $connection->table(self::MARKER_TABLE)->get(['id', 'state']);

        if ($rows->count() !== 1
            || (int) $rows[0]->id !== 1
            || $rows[0]->state !== 'baseline_pending') {
            throw new RuntimeException('Penanda baseline ada tetapi struktur/integritasnya tidak dapat diverifikasi.');
        }
    }

    private static function assertValidMarkerStructure(Connection $connection): void
    {
        $database = $connection->getDatabaseName();
        $table = $connection->selectOne(
            'SELECT ENGINE, TABLE_COLLATION FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
            [$database, self::MARKER_TABLE],
        );
        $columns = $connection->select(
            'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION',
            [$database, self::MARKER_TABLE],
        );
        $columnDefinitions = array_map(
            static fn (object $row): array => [$row->COLUMN_NAME, strtolower($row->COLUMN_TYPE), $row->IS_NULLABLE],
            $columns,
        );
        $primary = $connection->select(
            'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? ORDER BY ORDINAL_POSITION',
            [$database, self::MARKER_TABLE, 'PRIMARY'],
        );

        if (! $table
            || strtoupper((string) $table->ENGINE) !== 'INNODB'
            || $table->TABLE_COLLATION !== 'utf8mb4_unicode_ci'
            || $columnDefinitions !== [
                ['id', 'tinyint unsigned', 'NO'],
                ['state', 'varchar(30)', 'NO'],
                ['created_at', 'datetime', 'NO'],
            ]
            || array_map(static fn (object $row): string => $row->COLUMN_NAME, $primary) !== ['id']) {
            throw new RuntimeException('Penanda baseline ada tetapi struktur/integritasnya tidak dapat diverifikasi.');
        }
    }

    private static function assertCriticalColumns(Connection $connection, string $database, array &$errors): void
    {
        $rows = $connection->select(
            'SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, GENERATION_EXPRESSION
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = ? AND (
                 (TABLE_NAME = ? AND COLUMN_NAME IN (?, ?)) OR
                 (TABLE_NAME = ? AND COLUMN_NAME IN (?, ?)) OR
                 (TABLE_NAME = ? AND COLUMN_NAME IN (?, ?))
             )',
            [
                $database,
                'layanan', 'deskripsi_layanan', 'status_layanan_aktif',
                'pembayaran', 'nomor_transaksi_pembayaran_efektif', 'status_catatan_pembayaran',
                'riwayat_penugasan_transaksi', 'nomor_transaksi_penugasan_aktif', 'status_penugasan',
            ],
        );
        $columns = [];
        foreach ($rows as $row) {
            $columns[$row->TABLE_NAME.'.'.$row->COLUMN_NAME] = $row;
        }

        $description = $columns['layanan.deskripsi_layanan'] ?? null;
        if (! $description || strtolower($description->COLUMN_TYPE) !== 'text' || $description->IS_NULLABLE !== 'YES') {
            $errors[] = 'layanan.deskripsi_layanan harus TEXT NULL';
        }

        $active = $columns['layanan.status_layanan_aktif'] ?? null;
        if (! $active || strtolower($active->COLUMN_TYPE) !== 'tinyint(1)' || $active->IS_NULLABLE !== 'NO' || (string) $active->COLUMN_DEFAULT !== '1') {
            $errors[] = 'layanan.status_layanan_aktif harus TINYINT(1) NOT NULL DEFAULT 1';
        }

        self::assertStoredGeneratedColumn(
            $columns['pembayaran.nomor_transaksi_pembayaran_efektif'] ?? null,
            'status_catatan_pembayaran',
            'sah',
            'nomor_urutan_transaksi',
            'pembayaran.nomor_transaksi_pembayaran_efektif',
            $errors,
        );
        self::assertStoredGeneratedColumn(
            $columns['riwayat_penugasan_transaksi.nomor_transaksi_penugasan_aktif'] ?? null,
            'status_penugasan',
            'aktif',
            'nomor_urutan_transaksi',
            'riwayat_penugasan_transaksi.nomor_transaksi_penugasan_aktif',
            $errors,
        );
    }

    private static function assertStoredGeneratedColumn(
        ?object $column,
        string $conditionColumn,
        string $conditionValue,
        string $sourceColumn,
        string $label,
        array &$errors,
    ): void {
        if (! $column || ! str_contains(strtoupper($column->EXTRA), 'STORED GENERATED')) {
            $errors[] = "{$label} harus tetap menjadi generated stored column";

            return;
        }

        $expression = strtolower(str_replace(['`', '_utf8mb4', ' ', '\\'], '', (string) $column->GENERATION_EXPRESSION));
        if (! str_contains($expression, strtolower($conditionColumn))
            || ! str_contains($expression, "'".strtolower($conditionValue)."'")
            || ! str_contains($expression, strtolower($sourceColumn))
            || ! str_contains($expression, 'elsenull')) {
            $errors[] = "{$label} memiliki generation expression yang tidak sesuai";
        }
    }

    private static function assertForeignKeys(Connection $connection, string $database, array &$errors): void
    {
        $rows = $connection->select(
            'SELECT kcu.TABLE_NAME, kcu.COLUMN_NAME, kcu.REFERENCED_TABLE_NAME, kcu.REFERENCED_COLUMN_NAME,
                    rc.DELETE_RULE, rc.UPDATE_RULE
             FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE AS kcu
             INNER JOIN INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS AS rc
                 ON rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA
                 AND rc.TABLE_NAME = kcu.TABLE_NAME
                 AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
             WHERE kcu.CONSTRAINT_SCHEMA = ? AND kcu.REFERENCED_TABLE_NAME IS NOT NULL',
            [$database],
        );

        $actual = [];
        foreach ($rows as $row) {
            $actual[] = implode('.', [
                $row->TABLE_NAME,
                $row->COLUMN_NAME,
                $row->REFERENCED_TABLE_NAME,
                $row->REFERENCED_COLUMN_NAME,
                strtoupper($row->DELETE_RULE),
                strtoupper($row->UPDATE_RULE),
            ]);
        }

        $expected = array_map(
            static fn (array $key): string => implode('.', [...$key, 'RESTRICT', 'RESTRICT']),
            self::FOREIGN_KEYS,
        );
        sort($actual);
        sort($expected);

        if ($actual !== $expected) {
            $errors[] = 'relasi foreign key atau aturan ON DELETE/ON UPDATE tidak sesuai; expected 33 RESTRICT/RESTRICT foreign keys';
        }
    }

    private static function assertCustomerIndex(Connection $connection, string $database, array &$errors): void
    {
        $rows = $connection->select(
            'SELECT INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, SUB_PART
             FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY INDEX_NAME, SEQ_IN_INDEX',
            [$database, 'transaksi'],
        );

        $indexes = [];
        foreach ($rows as $row) {
            $indexes[$row->INDEX_NAME][] = $row;
        }

        foreach ($indexes as $indexRows) {
            if (count($indexRows) === 1
                && $indexRows[0]->COLUMN_NAME === 'nomor_pelanggan'
                && $indexRows[0]->SUB_PART === null
                && (int) $indexRows[0]->NON_UNIQUE === 1) {
                return;
            }
        }

        $errors[] = 'transaksi.nomor_pelanggan tidak memiliki index biasa satu kolom';
    }

    private static function assertUniqueIndexes(Connection $connection, string $database, array &$errors): void
    {
        $rows = $connection->select(
            'SELECT TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX, COLUMN_NAME
             FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = ? AND NON_UNIQUE = 0 AND INDEX_NAME <> ? ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX',
            [$database, 'PRIMARY'],
        );
        $actual = [];
        foreach ($rows as $row) {
            $actual[$row->TABLE_NAME][$row->INDEX_NAME][] = $row->COLUMN_NAME;
        }

        $errorsFound = [];
        foreach (self::UNIQUE_INDEXES as $table => $expectedIndexes) {
            $actualIndexes = array_values($actual[$table] ?? []);
            foreach ($expectedIndexes as $expectedColumns) {
                $matches = array_filter($actualIndexes, static fn (array $columns): bool => $columns === $expectedColumns);
                if (count($matches) !== 1) {
                    $errorsFound[] = "{$table}(".implode(',', $expectedColumns).')';
                }
            }
        }

        $expectedSignatures = [];
        foreach (self::UNIQUE_INDEXES as $table => $indexes) {
            $expectedSignatures[$table] = array_map('serialize', $indexes);
        }
        foreach ($actual as $table => $indexes) {
            if (! array_key_exists($table, self::UNIQUE_INDEXES)) {
                continue;
            }
            foreach ($indexes as $columns) {
                if (! in_array(serialize($columns), $expectedSignatures[$table] ?? [], true)) {
                    $errorsFound[] = "{$table}(".implode(',', $columns).') unexpected';
                }
            }
        }

        if ($errorsFound !== []) {
            $errors[] = 'unique index penting tidak ditemukan: '.implode(', ', $errorsFound);
        }
    }
}
