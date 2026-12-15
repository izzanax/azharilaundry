<?php

namespace App\Console\Commands;

use App\Support\Database\AzharilaundrySchemaContract;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AzharilaundryQc2Migrate extends Command
{
    protected $signature = 'azharilaundry:qc2-migrate {source : Nama database sumber, staging/clone saja} {target : Nama database target dengan prefix azl_uji_qc2_}';

    protected $description = 'Migrasikan data lama ke skema Azharilaundry QC-2 pada database sementara';

    private const REQUIRED_SOURCE_TABLES = [
        'pengguna',
        'bantuan_penggantian_kata_sandi_kasir',
        'layanan',
        'pelanggan',
        'transaksi',
        'rincian_transaksi',
        'penghitung_nomor_transaksi',
        'pembayaran',
        'penerbitan_nota',
        'riwayat_perubahan_status_laundry',
        'riwayat_perubahan_estimasi',
        'riwayat_penugasan_transaksi',
        'catatan_aktivitas_pengguna',
        'catatan_rekonsiliasi_pembayaran',
        'riwayat_koreksi_pembayaran',
        'migrations',
    ];

    public function handle(): int
    {
        $source = (string) $this->argument('source');
        $target = (string) $this->argument('target');
        $protected = ['azharilaundry', 'azharilaundry_stage_qc1', 'db_crud', 'db_tokoonline', 'laravel', 'information_schema', 'mysql', 'performance_schema', 'sys'];

        if (strtolower($source) === strtolower($target)) {
            throw new RuntimeException('Database source dan target tidak boleh sama; migrator QC-2 dibatalkan.');
        }
        if (in_array(strtolower($source), $protected, true) || in_array(strtolower($target), $protected, true)) {
            throw new RuntimeException('Source atau target adalah database terlindungi; migrator QC-2 dibatalkan.');
        }
        if (! str_starts_with(strtolower($target), 'azl_uji_qc2_')) {
            throw new RuntimeException('Target wajib memakai prefix azl_uji_qc2_.');
        }
        if (! str_starts_with(strtolower($source), 'azl_uji_qc2_')) {
            throw new RuntimeException('Source migrator QC-2 hanya boleh database uji/clone berawalan azl_uji_qc2_*.');
        }

        $this->connectionFor($source, 'qc2_source');
        $this->connectionFor($target, 'qc2_target');
        $sourceDb = DB::connection('qc2_source');
        $targetDb = DB::connection('qc2_target');

        $this->assertMysqlVersion($sourceDb, 'source');
        $this->assertMysqlVersion($targetDb, 'target');
        AzharilaundrySchemaContract::assertExistingSchema($targetDb);
        $this->assertTargetEmpty($targetDb);
        $this->assertSourceReady($sourceDb);

        $targetDb->transaction(function () use ($sourceDb, $targetDb): void {
            $this->copyPengguna($sourceDb, $targetDb);
            $this->copyBantuan($sourceDb, $targetDb);
            $this->copyLayanan($sourceDb, $targetDb);
            $this->copyTransaksi($sourceDb, $targetDb);
            $this->copyRincian($sourceDb, $targetDb);
            $this->copyPenghitung($sourceDb, $targetDb);
            $this->copyPembayaran($sourceDb, $targetDb);
            $this->copyNota($sourceDb, $targetDb);
            $riwayatMap = $this->copyRiwayat($sourceDb, $targetDb);
            $this->copyPenugasan($sourceDb, $targetDb);
            $aktivitasMap = $this->copyAktivitas($sourceDb, $targetDb);
            $this->copyMigrations($sourceDb, $targetDb);

            $this->verify($sourceDb, $targetDb, $riwayatMap, $aktivitasMap);
        });

        $this->info('Migrasi QC-2 selesai pada database sementara; verifikasi row count, kolom, dan seluruh invariant lulus sebelum commit.');

        return self::SUCCESS;
    }

    private function connectionFor(string $database, string $name): void
    {
        config()->set("database.connections.{$name}", [
            'driver' => 'mysql',
            'host' => config('database.connections.mysql.host'),
            'port' => config('database.connections.mysql.port'),
            'database' => $database,
            'username' => config('database.connections.mysql.username'),
            'password' => config('database.connections.mysql.password'),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_0900_ai_ci',
            'prefix' => '',
            'strict' => true,
            'engine' => 'InnoDB',
        ]);
        DB::purge($name);
    }

    private function assertMysqlVersion(Connection $connection, string $label): void
    {
        $row = $connection->selectOne('SELECT DATABASE() AS db, VERSION() AS ver');
        if (! $row || ! $row->db || ! preg_match('/^8\./', (string) $row->ver)) {
            throw new RuntimeException("Koneksi {$label} bukan MySQL 8 yang valid.");
        }
    }

    private function assertTargetEmpty(Connection $targetDb): void
    {
        foreach ([...AzharilaundrySchemaContract::tableNames(), 'migrations'] as $table) {
            $count = (int) $targetDb->table($table)->count();
            if ($count !== 0) {
                throw new RuntimeException("Target tabel {$table} tidak kosong ({$count} baris); migrasi QC-2 dibatalkan.");
            }
        }
    }

    private function assertSourceReady(Connection $sourceDb): void
    {
        $schema = $sourceDb->getSchemaBuilder();
        $missing = [];
        foreach (self::REQUIRED_SOURCE_TABLES as $table) {
            if (! $schema->hasTable($table)) {
                $missing[] = $table;
            }
        }
        if ($missing !== []) {
            throw new RuntimeException('Tabel sumber wajib tidak lengkap: '.implode(', ', $missing).'.');
        }

        foreach (['catatan_operasional', 'riwayat_perubahan_data_pelanggan'] as $table) {
            if ($schema->hasTable($table) && (int) $sourceDb->table($table)->count() !== 0) {
                throw new RuntimeException("Tabel sumber {$table} berisi data tanpa pemetaan QC-2; migrasi dibatalkan.");
            }
        }

        $orphanTransaksi = $sourceDb->table('transaksi as t')
            ->leftJoin('pelanggan as p', 'p.nomor_pelanggan', '=', 't.nomor_pelanggan')
            ->whereNull('p.nomor_pelanggan')
            ->pluck('t.nomor_urutan_transaksi')
            ->all();
        if ($orphanTransaksi !== []) {
            throw new RuntimeException('Orphan transaksi tanpa pelanggan ditemukan: '.implode(', ', $orphanTransaksi).'.');
        }

        $unlinkedPelanggan = $sourceDb->table('pelanggan as p')
            ->leftJoin('transaksi as t', 't.nomor_pelanggan', '=', 'p.nomor_pelanggan')
            ->whereNull('t.nomor_urutan_transaksi')
            ->pluck('p.nomor_pelanggan')
            ->all();
        if ($unlinkedPelanggan !== []) {
            throw new RuntimeException('Pelanggan yatim tanpa transaksi ditemukan: '.implode(', ', $unlinkedPelanggan).'.');
        }

        $transaksiTanpaRincian = $sourceDb->table('transaksi as t')
            ->leftJoin('rincian_transaksi as r', 'r.nomor_urutan_transaksi', '=', 't.nomor_urutan_transaksi')
            ->whereNull('r.nomor_rincian_transaksi')
            ->pluck('t.nomor_urutan_transaksi')
            ->all();
        if ($transaksiTanpaRincian !== []) {
            throw new RuntimeException('Transaksi tanpa rincian layanan ditemukan: '.implode(', ', $transaksiTanpaRincian).'.');
        }

        $orphanRincian = $sourceDb->table('rincian_transaksi as r')
            ->leftJoin('transaksi as t', 't.nomor_urutan_transaksi', '=', 'r.nomor_urutan_transaksi')
            ->leftJoin('layanan as l', 'l.nomor_layanan', '=', 'r.nomor_layanan')
            ->where(function ($q): void {
                $q->whereNull('t.nomor_urutan_transaksi')->orWhereNull('l.nomor_layanan');
            })
            ->pluck('r.nomor_rincian_transaksi')
            ->all();
        if ($orphanRincian !== []) {
            throw new RuntimeException('Orphan rincian_transaksi ditemukan: '.implode(', ', $orphanRincian).'.');
        }

        $orphanPembayaran = $sourceDb->table('pembayaran as pb')
            ->leftJoin('transaksi as t', 't.nomor_urutan_transaksi', '=', 'pb.nomor_urutan_transaksi')
            ->whereNull('t.nomor_urutan_transaksi')
            ->pluck('pb.nomor_pembayaran')
            ->all();
        if ($orphanPembayaran !== []) {
            throw new RuntimeException('Orphan pembayaran ditemukan: '.implode(', ', $orphanPembayaran).'.');
        }

        $invalidMetode = $sourceDb->table('pembayaran')->whereRaw("BINARY metode_pembayaran <> 'tunai'")->pluck('nomor_pembayaran')->all();
        if ($invalidMetode !== []) {
            throw new RuntimeException('Pembayaran dengan metode non-tunai tidak dapat dipetakan: '.implode(', ', $invalidMetode).'.');
        }
    }

    private function copyPengguna(Connection $source, Connection $target): void
    {
        foreach ($source->table('pengguna')->orderBy('nomor_pengguna')->get() as $row) {
            $target->table('pengguna')->insert([
                'nomor_pengguna' => $row->nomor_pengguna,
                'nama_lengkap' => $row->nama_lengkap,
                'nama_pengguna' => $row->nama_pengguna,
                'alamat_surel' => $row->alamat_surel,
                'alamat_surel_terverifikasi_pada' => $row->alamat_surel_terverifikasi_pada ?? null,
                'nilai_hash_kata_sandi' => $row->nilai_hash_kata_sandi,
                'peran_pengguna' => $row->peran_pengguna,
                'status_akun_aktif' => $row->status_akun_aktif,
                'wajib_ganti_kata_sandi' => property_exists($row, 'wajib_ganti_kata_sandi') ? (int) $row->wajib_ganti_kata_sandi : 0,
                'token_pengingat_sesi' => $row->token_pengingat_sesi ?? null,
                'dibuat_pada' => $row->dibuat_pada,
                'diperbarui_pada' => $row->diperbarui_pada,
            ]);
        }
    }

    private function copyBantuan(Connection $source, Connection $target): void
    {
        foreach ($source->table('bantuan_penggantian_kata_sandi_kasir')->orderBy('nomor_bantuan_penggantian_kata_sandi')->get() as $row) {
            $target->table('bantuan_penggantian_kata_sandi_kasir')->insert((array) $row);
        }
    }

    private function copyLayanan(Connection $source, Connection $target): void
    {
        foreach ($source->table('layanan')->orderBy('nomor_layanan')->get() as $row) {
            $target->table('layanan')->insert([
                'nomor_layanan' => $row->nomor_layanan,
                'nama_layanan' => $row->nama_layanan,
                'deskripsi_layanan' => $row->deskripsi_layanan ?? null,
                'satuan_perhitungan' => $row->satuan_perhitungan,
                'tarif_per_satuan_rupiah' => $row->tarif_per_satuan_rupiah,
                'lama_pengerjaan_hari' => $row->lama_pengerjaan_hari,
                'status_layanan_aktif' => $row->status_layanan_aktif,
                'dibuat_pada' => $row->dibuat_pada,
                'diperbarui_pada' => $row->diperbarui_pada,
            ]);
        }
    }

    private function copyTransaksi(Connection $source, Connection $target): void
    {
        foreach ($source->table('transaksi')->leftJoin('pelanggan', 'pelanggan.nomor_pelanggan', '=', 'transaksi.nomor_pelanggan')
            ->orderBy('transaksi.nomor_urutan_transaksi')->get([
                'transaksi.*',
                'pelanggan.kode_pelanggan',
                'pelanggan.nama_pelanggan',
                'pelanggan.nomor_telepon',
                'pelanggan.alamat_lengkap',
                'pelanggan.nomor_pengguna_pembuat as pelanggan_pembuat',
                'pelanggan.dibuat_pada as pelanggan_dibuat',
                'pelanggan.diperbarui_pada as pelanggan_diperbarui',
            ]) as $row) {
            if (! $row->kode_pelanggan) {
                throw new RuntimeException('Orphan/row pelanggan tidak dapat dipetakan untuk transaksi '.$row->nomor_urutan_transaksi.'.');
            }
            $target->table('transaksi')->insert([
                'nomor_urutan_transaksi' => $row->nomor_urutan_transaksi,
                'kode_transaksi' => $row->kode_transaksi,
                'nomor_pelanggan_asal' => $row->nomor_pelanggan,
                'kode_pelanggan' => $row->kode_pelanggan,
                'nama_pelanggan' => $row->nama_pelanggan,
                'nomor_telepon_pelanggan' => $row->nomor_telepon,
                'alamat_pelanggan' => $row->alamat_lengkap,
                'nomor_pengguna_pembuat_pelanggan' => $row->pelanggan_pembuat,
                'pelanggan_dibuat_pada' => $row->pelanggan_dibuat,
                'pelanggan_diperbarui_pada' => $row->pelanggan_diperbarui,
                'nama_pelanggan_saat_transaksi' => $row->nama_pelanggan_saat_transaksi,
                'nomor_telepon_pelanggan_saat_transaksi' => $row->nomor_telepon_pelanggan_saat_transaksi,
                'alamat_pelanggan_saat_transaksi' => $row->alamat_pelanggan_saat_transaksi,
                'nomor_pengguna_pembuat' => $row->nomor_pengguna_pembuat,
                'nomor_pengguna_kasir_penanggung_jawab' => $row->nomor_pengguna_kasir_penanggung_jawab,
                'nomor_pengguna_pencatat' => $row->nomor_pengguna_pencatat,
                'waktu_transaksi' => $row->waktu_transaksi,
                'tanggal_estimasi_selesai' => $row->tanggal_estimasi_selesai,
                'estimasi_dikunci_pada' => $row->estimasi_dikunci_pada,
                'status_laundry' => $row->status_laundry,
                'status_pembayaran' => $row->status_pembayaran,
                'total_tagihan_rupiah' => $row->total_tagihan_rupiah,
                'waktu_pengambilan' => $row->waktu_pengambilan,
                'kunci_pencegah_pengiriman_transaksi_ganda' => $row->kunci_pencegah_pengiriman_transaksi_ganda,
                'dibuat_pada' => $row->dibuat_pada,
                'diperbarui_pada' => $row->diperbarui_pada,
            ]);
        }
    }

    private function copyRincian(Connection $source, Connection $target): void
    {
        foreach ($source->table('rincian_transaksi')->orderBy('nomor_rincian_transaksi')->get() as $row) {
            $target->table('rincian_transaksi')->insert((array) $row);
        }
    }

    private function copyPenghitung(Connection $source, Connection $target): void
    {
        foreach ($source->table('penghitung_nomor_transaksi')->orderBy('tanggal_operasional')->get() as $row) {
            $target->table('penghitung_nomor_transaksi')->insert((array) $row);
        }
    }

    private function copyPembayaran(Connection $source, Connection $target): void
    {
        foreach ($source->table('pembayaran')->orderBy('nomor_pembayaran')->get() as $row) {
            $target->table('pembayaran')->insert([
                'nomor_pembayaran' => $row->nomor_pembayaran,
                'nomor_urutan_transaksi' => $row->nomor_urutan_transaksi,
                'jumlah_tagihan_dibayar_rupiah' => $row->jumlah_tagihan_dibayar_rupiah,
                'uang_diterima_rupiah' => $row->uang_diterima_rupiah,
                'metode_pembayaran' => $row->metode_pembayaran,
                'nomor_pengguna_penerima_uang' => $row->nomor_pengguna_penerima_uang,
                'nomor_pengguna_pencatat_pembayaran' => $row->nomor_pengguna_pencatat_pembayaran,
                'waktu_penerimaan_uang' => $row->waktu_penerimaan_uang,
                'status_catatan_pembayaran' => $row->status_catatan_pembayaran,
                'kunci_pencegah_pencatatan_pembayaran_ganda' => $row->kunci_pencegah_pencatatan_pembayaran_ganda,
                'dibuat_pada' => $row->dibuat_pada,
                'diperbarui_pada' => $row->diperbarui_pada,
            ]);
        }
    }

    private function copyNota(Connection $source, Connection $target): void
    {
        foreach ($source->table('penerbitan_nota')->orderBy('nomor_penerbitan_nota')->get() as $row) {
            if ($row->ukuran_kertas !== '80mm') {
                throw new RuntimeException("Nota {$row->nomor_penerbitan_nota} memiliki ukuran_kertas '{$row->ukuran_kertas}', bukan 80mm.");
            }
            $target->table('penerbitan_nota')->insert([
                'nomor_penerbitan_nota' => $row->nomor_penerbitan_nota,
                'nomor_urutan_transaksi' => $row->nomor_urutan_transaksi,
                'jenis_nota' => $row->jenis_nota,
                'nomor_terbitan' => $row->nomor_terbitan,
                'nomor_pengguna_peminta' => $row->nomor_pengguna_peminta,
                'waktu_permintaan_cetak' => $row->waktu_permintaan_cetak,
                'ukuran_kertas' => $row->ukuran_kertas,
                'data_nota_pada_saat_penerbitan' => $row->data_nota_pada_saat_penerbitan,
            ]);
        }
    }

    /**
     * @return list<array{source_table: string, source_id: int, target_id: int, payload: array<string, mixed>}>
     */
    private function copyRiwayat(Connection $source, Connection $target): array
    {
        $events = [];
        foreach ($source->table('riwayat_perubahan_status_laundry')->get() as $row) {
            $events[] = [
                'sort' => [$row->waktu_perubahan, 'status_laundry', (int) $row->nomor_riwayat_status_laundry],
                'source_table' => 'riwayat_perubahan_status_laundry',
                'source_id' => (int) $row->nomor_riwayat_status_laundry,
                'payload' => [
                    'nomor_urutan_transaksi' => (int) $row->nomor_urutan_transaksi,
                    'jenis_peristiwa' => 'status_laundry',
                    'status_sebelumnya' => $row->status_sebelumnya,
                    'status_sesudahnya' => $row->status_sesudahnya,
                    'estimasi_sebelumnya' => null,
                    'estimasi_sesudahnya' => null,
                    'alasan_perubahan' => $row->alasan_perubahan,
                    'nomor_pengguna_pengubah' => (int) $row->nomor_pengguna_pengubah,
                    'waktu_perubahan' => $row->waktu_perubahan,
                ],
            ];
        }
        foreach ($source->table('riwayat_perubahan_estimasi')->get() as $row) {
            $events[] = [
                'sort' => [$row->waktu_perubahan, 'estimasi', (int) $row->nomor_riwayat_estimasi],
                'source_table' => 'riwayat_perubahan_estimasi',
                'source_id' => (int) $row->nomor_riwayat_estimasi,
                'payload' => [
                    'nomor_urutan_transaksi' => (int) $row->nomor_urutan_transaksi,
                    'jenis_peristiwa' => 'estimasi',
                    'status_sebelumnya' => null,
                    'status_sesudahnya' => null,
                    'estimasi_sebelumnya' => $row->tanggal_estimasi_sebelumnya,
                    'estimasi_sesudahnya' => $row->tanggal_estimasi_baru,
                    'alasan_perubahan' => $row->alasan_perubahan,
                    'nomor_pengguna_pengubah' => (int) $row->nomor_pengguna_pengubah,
                    'waktu_perubahan' => $row->waktu_perubahan,
                ],
            ];
        }

        usort($events, static fn (array $a, array $b): int => $a['sort'] <=> $b['sort']);

        $mapping = [];
        $targetId = 1;
        foreach ($events as $event) {
            $payload = ['nomor_riwayat_transaksi' => $targetId] + $event['payload'];
            $target->table('riwayat_transaksi')->insert($payload);
            $mapping[] = [
                'source_table' => $event['source_table'],
                'source_id' => $event['source_id'],
                'target_id' => $targetId,
                'payload' => $payload,
            ];
            $targetId++;
        }

        return $mapping;
    }

    private function copyPenugasan(Connection $source, Connection $target): void
    {
        foreach ($source->table('riwayat_penugasan_transaksi')->orderBy('nomor_riwayat_penugasan')->get() as $row) {
            $sumber = $this->mapSumberPenugasan($row);
            $target->table('penugasan_transaksi')->insert([
                'nomor_penugasan_transaksi' => $row->nomor_riwayat_penugasan,
                'nomor_urutan_transaksi' => $row->nomor_urutan_transaksi,
                'nomor_pengguna_kasir' => $row->nomor_pengguna_kasir_yang_ditugaskan,
                'sumber_penugasan' => $sumber,
                'nomor_pengguna_admin_pemberi' => $row->nomor_pengguna_admin_pemberi_penugasan,
                'waktu_penugasan' => $row->waktu_penugasan,
                'status_penugasan' => $row->status_penugasan,
                'nomor_pengguna_admin_pencabut' => $row->nomor_pengguna_admin_pencabut_penugasan,
                'waktu_pencabutan' => $row->waktu_pencabutan_penugasan,
                'alasan_pencabutan' => $row->alasan_perubahan_penugasan,
                'dibuat_pada' => $row->dibuat_pada,
                'diperbarui_pada' => $row->diperbarui_pada,
            ]);
        }
    }

    private function mapSumberPenugasan(object $row): string
    {
        $raw = (string) ($row->sumber_penugasan ?? '');
        if ($raw === 'otomatis_saat_dibuat' || $raw === 'otomatis') {
            if ($row->nomor_pengguna_admin_pemberi_penugasan !== null) {
                throw new RuntimeException("Penugasan otomatis #{$row->nomor_riwayat_penugasan} tidak boleh memiliki admin pemberi.");
            }

            return 'otomatis_saat_dibuat';
        }

        if ($raw === 'admin') {
            if ($row->nomor_pengguna_admin_pemberi_penugasan === null) {
                throw new RuntimeException("Penugasan admin #{$row->nomor_riwayat_penugasan} wajib memiliki admin pemberi.");
            }

            return 'admin';
        }

        throw new RuntimeException("Sumber penugasan '{$raw}' pada riwayat #{$row->nomor_riwayat_penugasan} tidak dapat dipetakan ke QC-2.");
    }

    /**
     * @return list<array{source_table: string, source_id: int, target_id: int, payload: array<string, mixed>}>
     */
    private function copyAktivitas(Connection $source, Connection $target): array
    {
        $mapping = [];
        $maxId = 0;

        foreach ($source->table('catatan_aktivitas_pengguna')->orderBy('nomor_catatan_aktivitas')->get() as $row) {
            $id = (int) $row->nomor_catatan_aktivitas;
            $maxId = max($maxId, $id);
            $payload = [
                'nomor_catatan_aktivitas' => $id,
                'nomor_pengguna_pelaku' => $row->nomor_pengguna_pelaku,
                'nama_tindakan' => $row->nama_tindakan,
                'jenis_data_sasaran' => $row->jenis_data_sasaran,
                'nomor_data_sasaran' => $row->nomor_data_sasaran,
                'nomor_urutan_transaksi_terkait' => null,
                'nomor_pembayaran_terkait' => null,
                'nomor_pengguna_kasir_penerima_uang' => null,
                'jumlah_uang_diterima_rupiah' => null,
                'waktu_penerimaan_sebenarnya' => null,
                'referensi_catatan_insiden' => null,
                'hasil_pemeriksaan' => null,
                'status_pembayaran_sebelumnya' => null,
                'status_pembayaran_sesudahnya' => null,
                'jumlah_rupiah_sebelumnya' => null,
                'jumlah_rupiah_sesudahnya' => null,
                'kode_pengecualian_koreksi' => null,
                'data_sebelumnya' => $row->data_sebelumnya,
                'data_sesudahnya' => $row->data_sesudahnya,
                'alasan_tindakan' => $row->alasan_tindakan,
                'nomor_permintaan' => $row->nomor_permintaan,
                'waktu_aktivitas' => $row->waktu_aktivitas,
            ];
            $target->table('catatan_aktivitas_pengguna')->insert($payload);
            $mapping[] = [
                'source_table' => 'catatan_aktivitas_pengguna',
                'source_id' => $id,
                'target_id' => $id,
                'payload' => $payload,
            ];
        }

        $nextId = $maxId + 1;

        foreach ($source->table('riwayat_koreksi_pembayaran')->orderBy('waktu_koreksi')->orderBy('nomor_riwayat_koreksi_pembayaran')->get() as $row) {
            $pembayaran = $source->table('pembayaran')->where('nomor_pembayaran', $row->nomor_pembayaran)->first();
            if (! $pembayaran) {
                throw new RuntimeException("Koreksi pembayaran #{$row->nomor_riwayat_koreksi_pembayaran} tidak memiliki record pembayaran sumber.");
            }
            if (trim((string) $row->alasan_koreksi) === '') {
                throw new RuntimeException("Koreksi pembayaran #{$row->nomor_riwayat_koreksi_pembayaran} tidak memiliki alasan.");
            }

            $payload = [
                'nomor_catatan_aktivitas' => $nextId,
                'nomor_pengguna_pelaku' => (int) $row->nomor_pengguna_pengoreksi,
                'nama_tindakan' => 'pembayaran_dikoreksi',
                'jenis_data_sasaran' => 'pembayaran',
                'nomor_data_sasaran' => (int) $row->nomor_pembayaran,
                'nomor_urutan_transaksi_terkait' => (int) $pembayaran->nomor_urutan_transaksi,
                'nomor_pembayaran_terkait' => (int) $row->nomor_pembayaran,
                'nomor_pengguna_kasir_penerima_uang' => null,
                'jumlah_uang_diterima_rupiah' => null,
                'waktu_penerimaan_sebenarnya' => null,
                'referensi_catatan_insiden' => null,
                'hasil_pemeriksaan' => null,
                'status_pembayaran_sebelumnya' => $row->status_pembayaran_sebelumnya,
                'status_pembayaran_sesudahnya' => $row->status_pembayaran_sesudahnya,
                'jumlah_rupiah_sebelumnya' => (int) $row->jumlah_rupiah_sebelumnya,
                'jumlah_rupiah_sesudahnya' => (int) $row->jumlah_rupiah_sesudahnya,
                'kode_pengecualian_koreksi' => $row->kode_pengecualian_koreksi,
                'data_sebelumnya' => json_encode([
                    'status_pembayaran_sebelumnya' => $row->status_pembayaran_sebelumnya,
                    'jumlah_rupiah_sebelumnya' => (int) $row->jumlah_rupiah_sebelumnya,
                ], JSON_THROW_ON_ERROR),
                'data_sesudahnya' => json_encode([
                    'status_pembayaran_sesudahnya' => $row->status_pembayaran_sesudahnya,
                    'jumlah_rupiah_sesudahnya' => (int) $row->jumlah_rupiah_sesudahnya,
                    'kode_pengecualian_koreksi' => $row->kode_pengecualian_koreksi,
                ], JSON_THROW_ON_ERROR),
                'alasan_tindakan' => $row->alasan_koreksi,
                'nomor_permintaan' => null,
                'waktu_aktivitas' => $row->waktu_koreksi,
            ];
            $target->table('catatan_aktivitas_pengguna')->insert($payload);
            $mapping[] = [
                'source_table' => 'riwayat_koreksi_pembayaran',
                'source_id' => (int) $row->nomor_riwayat_koreksi_pembayaran,
                'target_id' => $nextId,
                'payload' => $payload,
            ];
            $nextId++;
        }

        foreach ($source->table('catatan_rekonsiliasi_pembayaran')->orderBy('dicatat_pada')->orderBy('nomor_catatan_rekonsiliasi')->get() as $row) {
            if ($row->nomor_pembayaran === null || $row->nomor_urutan_transaksi === null) {
                throw new RuntimeException("Catatan rekonsiliasi #{$row->nomor_catatan_rekonsiliasi} tidak memiliki relasi pembayaran/transaksi yang lengkap.");
            }
            $pembayaran = $source->table('pembayaran')
                ->where('nomor_pembayaran', $row->nomor_pembayaran)
                ->where('nomor_urutan_transaksi', $row->nomor_urutan_transaksi)
                ->first();
            if (! $pembayaran) {
                throw new RuntimeException("Catatan rekonsiliasi #{$row->nomor_catatan_rekonsiliasi} tidak cocok dengan pasangan pembayaran/transaksi sumber.");
            }

            $payload = [
                'nomor_catatan_aktivitas' => $nextId,
                'nomor_pengguna_pelaku' => (int) $row->nomor_pengguna_admin_pemeriksa,
                'nama_tindakan' => 'pembayaran_direkonsiliasi',
                'jenis_data_sasaran' => 'pembayaran',
                'nomor_data_sasaran' => (int) $row->nomor_pembayaran,
                'nomor_urutan_transaksi_terkait' => (int) $row->nomor_urutan_transaksi,
                'nomor_pembayaran_terkait' => (int) $row->nomor_pembayaran,
                'nomor_pengguna_kasir_penerima_uang' => (int) $row->nomor_pengguna_kasir_penerima_uang,
                'jumlah_uang_diterima_rupiah' => (int) $row->jumlah_uang_diterima_rupiah,
                'waktu_penerimaan_sebenarnya' => $row->waktu_penerimaan_sebenarnya,
                'referensi_catatan_insiden' => $row->referensi_catatan_insiden,
                'hasil_pemeriksaan' => $row->hasil_pemeriksaan,
                'status_pembayaran_sebelumnya' => null,
                'status_pembayaran_sesudahnya' => null,
                'jumlah_rupiah_sebelumnya' => null,
                'jumlah_rupiah_sesudahnya' => null,
                'kode_pengecualian_koreksi' => null,
                'data_sebelumnya' => null,
                'data_sesudahnya' => json_encode([
                    'nomor_pengguna_kasir_penerima_uang' => (int) $row->nomor_pengguna_kasir_penerima_uang,
                    'jumlah_uang_diterima_rupiah' => (int) $row->jumlah_uang_diterima_rupiah,
                    'waktu_penerimaan_sebenarnya' => $row->waktu_penerimaan_sebenarnya,
                    'referensi_catatan_insiden' => $row->referensi_catatan_insiden,
                    'hasil_pemeriksaan' => $row->hasil_pemeriksaan,
                ], JSON_THROW_ON_ERROR),
                'alasan_tindakan' => $row->alasan_pemeriksaan,
                'nomor_permintaan' => null,
                'waktu_aktivitas' => $row->dicatat_pada,
            ];
            $target->table('catatan_aktivitas_pengguna')->insert($payload);
            $mapping[] = [
                'source_table' => 'catatan_rekonsiliasi_pembayaran',
                'source_id' => (int) $row->nomor_catatan_rekonsiliasi,
                'target_id' => $nextId,
                'payload' => $payload,
            ];
            $nextId++;
        }

        return $mapping;
    }

    private function copyMigrations(Connection $source, Connection $target): void
    {
        foreach ($source->table('migrations')->orderBy('id')->get(['id', 'migration', 'batch']) as $row) {
            if ((int) $target->table('migrations')->where('migration', $row->migration)->count() === 0) {
                $target->table('migrations')->insert([
                    'id' => $row->id,
                    'migration' => $row->migration,
                    'batch' => $row->batch,
                ]);
            }
        }
    }

    /**
     * @param  list<array{source_table: string, source_id: int, target_id: int, payload: array<string, mixed>}>  $riwayatMap
     * @param  list<array{source_table: string, source_id: int, target_id: int, payload: array<string, mixed>}>  $aktivitasMap
     */
    private function verify(Connection $source, Connection $target, array $riwayatMap, array $aktivitasMap): void
    {
        AzharilaundrySchemaContract::assertExistingSchema($target);

        $exactCountPairs = [
            'pengguna' => 'pengguna',
            'bantuan_penggantian_kata_sandi_kasir' => 'bantuan_penggantian_kata_sandi_kasir',
            'layanan' => 'layanan',
            'transaksi' => 'transaksi',
            'rincian_transaksi' => 'rincian_transaksi',
            'penghitung_nomor_transaksi' => 'penghitung_nomor_transaksi',
            'pembayaran' => 'pembayaran',
            'penerbitan_nota' => 'penerbitan_nota',
            'riwayat_penugasan_transaksi' => 'penugasan_transaksi',
            'migrations' => 'migrations',
        ];
        foreach ($exactCountPairs as $sourceTable => $targetTable) {
            $sourceCount = (int) $source->table($sourceTable)->count();
            $targetCount = (int) $target->table($targetTable)->count();
            if ($sourceCount !== $targetCount) {
                throw new RuntimeException("Verifikasi row count gagal: {$sourceTable}={$sourceCount}, {$targetTable}={$targetCount}.");
            }
        }

        $expectedRiwayat = (int) $source->table('riwayat_perubahan_status_laundry')->count()
            + (int) $source->table('riwayat_perubahan_estimasi')->count();
        $actualRiwayat = (int) $target->table('riwayat_transaksi')->count();
        if ($expectedRiwayat !== $actualRiwayat) {
            throw new RuntimeException("Verifikasi row count riwayat_transaksi gagal: expected={$expectedRiwayat}, actual={$actualRiwayat}.");
        }

        $expectedAktivitas = (int) $source->table('catatan_aktivitas_pengguna')->count()
            + (int) $source->table('riwayat_koreksi_pembayaran')->count()
            + (int) $source->table('catatan_rekonsiliasi_pembayaran')->count();
        $actualAktivitas = (int) $target->table('catatan_aktivitas_pengguna')->count();
        if ($expectedAktivitas !== $actualAktivitas) {
            throw new RuntimeException("Verifikasi row count catatan_aktivitas_pengguna gagal: expected={$expectedAktivitas}, actual={$actualAktivitas}.");
        }

        $this->verifyColumnsPengguna($source, $target);
        $this->verifyColumnsBantuan($source, $target);
        $this->verifyColumnsLayanan($source, $target);
        $this->verifyColumnsTransaksi($source, $target);
        $this->verifyColumnsRincian($source, $target);
        $this->verifyColumnsPenghitung($source, $target);
        $this->verifyColumnsPembayaran($source, $target);
        $this->verifyColumnsNota($source, $target);
        $this->verifyColumnsRiwayat($target, $riwayatMap);
        $this->verifyColumnsPenugasan($source, $target);
        $this->verifyColumnsAktivitas($target, $aktivitasMap);
        $this->verifyColumnsMigrations($source, $target);
        $this->verifyInvariants($target);
    }

    private function verifyColumnsPengguna(Connection $source, Connection $target): void
    {
        $srcRows = $source->table('pengguna')->orderBy('nomor_pengguna')->get()->keyBy('nomor_pengguna');
        $dstRows = $target->table('pengguna')->orderBy('nomor_pengguna')->get()->keyBy('nomor_pengguna');
        foreach ($srcRows as $id => $src) {
            $dst = $dstRows->get($id);
            if (! $dst
                || $dst->nama_lengkap !== $src->nama_lengkap
                || $dst->nama_pengguna !== $src->nama_pengguna
                || $dst->alamat_surel !== $src->alamat_surel
                || $dst->alamat_surel_terverifikasi_pada !== ($src->alamat_surel_terverifikasi_pada ?? null)
                || $dst->nilai_hash_kata_sandi !== $src->nilai_hash_kata_sandi
                || $dst->peran_pengguna !== $src->peran_pengguna
                || (int) $dst->status_akun_aktif !== (int) $src->status_akun_aktif
                || (int) $dst->wajib_ganti_kata_sandi !== (property_exists($src, 'wajib_ganti_kata_sandi') ? (int) $src->wajib_ganti_kata_sandi : 0)
                || $dst->token_pengingat_sesi !== ($src->token_pengingat_sesi ?? null)
                || $dst->dibuat_pada !== $src->dibuat_pada
                || $dst->diperbarui_pada !== $src->diperbarui_pada) {
                throw new RuntimeException("Verifikasi kolom pengguna gagal pada ID {$id}.");
            }
        }
    }

    private function verifyColumnsBantuan(Connection $source, Connection $target): void
    {
        $srcRows = $source->table('bantuan_penggantian_kata_sandi_kasir')->get()->keyBy('nomor_bantuan_penggantian_kata_sandi');
        $dstRows = $target->table('bantuan_penggantian_kata_sandi_kasir')->get()->keyBy('nomor_bantuan_penggantian_kata_sandi');
        foreach ($srcRows as $id => $src) {
            $dst = $dstRows->get($id);
            if (! $dst || (array) $src != (array) $dst) {
                throw new RuntimeException("Verifikasi kolom bantuan_penggantian_kata_sandi_kasir gagal pada ID {$id}.");
            }
        }
    }

    private function verifyColumnsLayanan(Connection $source, Connection $target): void
    {
        $srcRows = $source->table('layanan')->get()->keyBy('nomor_layanan');
        $dstRows = $target->table('layanan')->get()->keyBy('nomor_layanan');
        foreach ($srcRows as $id => $src) {
            $dst = $dstRows->get($id);
            if (! $dst
                || $dst->nama_layanan !== $src->nama_layanan
                || $dst->deskripsi_layanan !== ($src->deskripsi_layanan ?? null)
                || $dst->satuan_perhitungan !== $src->satuan_perhitungan
                || (int) $dst->tarif_per_satuan_rupiah !== (int) $src->tarif_per_satuan_rupiah
                || (int) $dst->lama_pengerjaan_hari !== (int) $src->lama_pengerjaan_hari
                || (int) $dst->status_layanan_aktif !== (int) $src->status_layanan_aktif
                || $dst->dibuat_pada !== $src->dibuat_pada
                || $dst->diperbarui_pada !== $src->diperbarui_pada) {
                throw new RuntimeException("Verifikasi kolom layanan gagal pada ID {$id}.");
            }
        }
    }

    private function verifyColumnsTransaksi(Connection $source, Connection $target): void
    {
        $srcRows = $source->table('transaksi as t')
            ->join('pelanggan as p', 'p.nomor_pelanggan', '=', 't.nomor_pelanggan')
            ->get([
                't.*',
                'p.kode_pelanggan',
                'p.nama_pelanggan',
                'p.nomor_telepon',
                'p.alamat_lengkap',
                'p.nomor_pengguna_pembuat as pelanggan_pembuat',
                'p.dibuat_pada as pelanggan_dibuat',
                'p.diperbarui_pada as pelanggan_diperbarui',
            ])->keyBy('nomor_urutan_transaksi');
        $dstRows = $target->table('transaksi')->get()->keyBy('nomor_urutan_transaksi');
        foreach ($srcRows as $id => $src) {
            $dst = $dstRows->get($id);
            if (! $dst
                || $dst->kode_transaksi !== $src->kode_transaksi
                || (int) $dst->nomor_pelanggan_asal !== (int) $src->nomor_pelanggan
                || $dst->kode_pelanggan !== $src->kode_pelanggan
                || $dst->nama_pelanggan !== $src->nama_pelanggan
                || $dst->nomor_telepon_pelanggan !== $src->nomor_telepon
                || $dst->alamat_pelanggan !== $src->alamat_lengkap
                || $this->sameNullableInt($dst->nomor_pengguna_pembuat_pelanggan, $src->pelanggan_pembuat) === false
                || $dst->pelanggan_dibuat_pada !== $src->pelanggan_dibuat
                || $dst->pelanggan_diperbarui_pada !== $src->pelanggan_diperbarui
                || $dst->nama_pelanggan_saat_transaksi !== $src->nama_pelanggan_saat_transaksi
                || $dst->nomor_telepon_pelanggan_saat_transaksi !== $src->nomor_telepon_pelanggan_saat_transaksi
                || $dst->alamat_pelanggan_saat_transaksi !== $src->alamat_pelanggan_saat_transaksi
                || (int) $dst->nomor_pengguna_pembuat !== (int) $src->nomor_pengguna_pembuat
                || $this->sameNullableInt($dst->nomor_pengguna_kasir_penanggung_jawab, $src->nomor_pengguna_kasir_penanggung_jawab) === false
                || $this->sameNullableInt($dst->nomor_pengguna_pencatat, $src->nomor_pengguna_pencatat) === false
                || $dst->waktu_transaksi !== $src->waktu_transaksi
                || $dst->tanggal_estimasi_selesai !== $src->tanggal_estimasi_selesai
                || $dst->estimasi_dikunci_pada !== $src->estimasi_dikunci_pada
                || $dst->status_laundry !== $src->status_laundry
                || $dst->status_pembayaran !== $src->status_pembayaran
                || (int) $dst->total_tagihan_rupiah !== (int) $src->total_tagihan_rupiah
                || $dst->waktu_pengambilan !== $src->waktu_pengambilan
                || $dst->kunci_pencegah_pengiriman_transaksi_ganda !== $src->kunci_pencegah_pengiriman_transaksi_ganda
                || $dst->dibuat_pada !== $src->dibuat_pada
                || $dst->diperbarui_pada !== $src->diperbarui_pada) {
                throw new RuntimeException("Verifikasi kolom transaksi gagal pada ID {$id}.");
            }
        }
    }

    private function verifyColumnsRincian(Connection $source, Connection $target): void
    {
        $srcRows = $source->table('rincian_transaksi')->get()->keyBy('nomor_rincian_transaksi');
        $dstRows = $target->table('rincian_transaksi')->get()->keyBy('nomor_rincian_transaksi');
        foreach ($srcRows as $id => $src) {
            $dst = $dstRows->get($id);
            if (! $dst || (array) $src != (array) $dst) {
                throw new RuntimeException("Verifikasi kolom rincian_transaksi gagal pada ID {$id}.");
            }
        }
    }

    private function verifyColumnsPenghitung(Connection $source, Connection $target): void
    {
        $srcRows = $source->table('penghitung_nomor_transaksi')->get()->keyBy('tanggal_operasional');
        $dstRows = $target->table('penghitung_nomor_transaksi')->get()->keyBy('tanggal_operasional');
        foreach ($srcRows as $tanggal => $src) {
            $dst = $dstRows->get($tanggal);
            if (! $dst
                || (int) $dst->nomor_terakhir_digunakan !== (int) $src->nomor_terakhir_digunakan
                || $dst->diperbarui_pada !== $src->diperbarui_pada) {
                throw new RuntimeException("Verifikasi kolom penghitung_nomor_transaksi gagal pada tanggal {$tanggal}.");
            }
        }
    }

    private function verifyColumnsPembayaran(Connection $source, Connection $target): void
    {
        $srcRows = $source->table('pembayaran')->get()->keyBy('nomor_pembayaran');
        $dstRows = $target->table('pembayaran')->get()->keyBy('nomor_pembayaran');
        foreach ($srcRows as $id => $src) {
            $dst = $dstRows->get($id);
            $expectedEfektif = $src->status_catatan_pembayaran === 'sah' ? (int) $src->nomor_urutan_transaksi : null;
            if (! $dst
                || (int) $dst->nomor_urutan_transaksi !== (int) $src->nomor_urutan_transaksi
                || (int) $dst->jumlah_tagihan_dibayar_rupiah !== (int) $src->jumlah_tagihan_dibayar_rupiah
                || (int) $dst->uang_diterima_rupiah !== (int) $src->uang_diterima_rupiah
                || (int) $dst->uang_kembalian_rupiah !== (int) $src->uang_kembalian_rupiah
                || $dst->metode_pembayaran !== $src->metode_pembayaran
                || (int) $dst->nomor_pengguna_penerima_uang !== (int) $src->nomor_pengguna_penerima_uang
                || (int) $dst->nomor_pengguna_pencatat_pembayaran !== (int) $src->nomor_pengguna_pencatat_pembayaran
                || $dst->waktu_penerimaan_uang !== $src->waktu_penerimaan_uang
                || $dst->status_catatan_pembayaran !== $src->status_catatan_pembayaran
                || $dst->kunci_pencegah_pencatatan_pembayaran_ganda !== $src->kunci_pencegah_pencatatan_pembayaran_ganda
                || $this->sameNullableInt($dst->nomor_transaksi_pembayaran_efektif, $expectedEfektif) === false
                || $dst->dibuat_pada !== $src->dibuat_pada
                || $dst->diperbarui_pada !== $src->diperbarui_pada) {
                throw new RuntimeException("Verifikasi kolom pembayaran gagal pada ID {$id}.");
            }
        }
    }

    private function verifyColumnsNota(Connection $source, Connection $target): void
    {
        $srcRows = $source->table('penerbitan_nota')->get()->keyBy('nomor_penerbitan_nota');
        $dstRows = $target->table('penerbitan_nota')->get()->keyBy('nomor_penerbitan_nota');
        foreach ($srcRows as $id => $src) {
            $dst = $dstRows->get($id);
            if (! $dst
                || (int) $dst->nomor_urutan_transaksi !== (int) $src->nomor_urutan_transaksi
                || $dst->jenis_nota !== $src->jenis_nota
                || (int) $dst->nomor_terbitan !== (int) $src->nomor_terbitan
                || (int) $dst->penanda_nota_salinan !== ((int) $src->nomor_terbitan > 1 ? 1 : 0)
                || (int) $dst->nomor_pengguna_peminta !== (int) $src->nomor_pengguna_peminta
                || $dst->waktu_permintaan_cetak !== $src->waktu_permintaan_cetak
                || $dst->ukuran_kertas !== $src->ukuran_kertas
                || ! $this->sameJson($src->data_nota_pada_saat_penerbitan, $dst->data_nota_pada_saat_penerbitan)) {
                throw new RuntimeException("Verifikasi kolom penerbitan_nota gagal pada ID {$id}.");
            }
        }
    }

    /**
     * @param  list<array{source_table: string, source_id: int, target_id: int, payload: array<string, mixed>}>  $riwayatMap
     */
    private function verifyColumnsRiwayat(Connection $target, array $riwayatMap): void
    {
        $dstRows = $target->table('riwayat_transaksi')->get()->keyBy('nomor_riwayat_transaksi');
        foreach ($riwayatMap as $entry) {
            $dst = $dstRows->get($entry['target_id']);
            $exp = $entry['payload'];
            if (! $dst
                || (int) $dst->nomor_urutan_transaksi !== (int) $exp['nomor_urutan_transaksi']
                || $dst->jenis_peristiwa !== $exp['jenis_peristiwa']
                || $dst->status_sebelumnya !== $exp['status_sebelumnya']
                || $dst->status_sesudahnya !== $exp['status_sesudahnya']
                || $dst->estimasi_sebelumnya !== $exp['estimasi_sebelumnya']
                || $dst->estimasi_sesudahnya !== $exp['estimasi_sesudahnya']
                || $dst->alasan_perubahan !== $exp['alasan_perubahan']
                || (int) $dst->nomor_pengguna_pengubah !== (int) $exp['nomor_pengguna_pengubah']
                || $dst->waktu_perubahan !== $exp['waktu_perubahan']) {
                throw new RuntimeException("Verifikasi riwayat_transaksi gagal pada target ID {$entry['target_id']}.");
            }
        }
    }

    private function verifyColumnsPenugasan(Connection $source, Connection $target): void
    {
        $srcRows = $source->table('riwayat_penugasan_transaksi')->get()->keyBy('nomor_riwayat_penugasan');
        $dstRows = $target->table('penugasan_transaksi')->get()->keyBy('nomor_penugasan_transaksi');
        foreach ($srcRows as $id => $src) {
            $dst = $dstRows->get($id);
            $expectedSumber = $this->mapSumberPenugasan($src);
            $expectedAktif = $src->status_penugasan === 'aktif' ? (int) $src->nomor_urutan_transaksi : null;
            if (! $dst
                || (int) $dst->nomor_urutan_transaksi !== (int) $src->nomor_urutan_transaksi
                || (int) $dst->nomor_pengguna_kasir !== (int) $src->nomor_pengguna_kasir_yang_ditugaskan
                || $dst->sumber_penugasan !== $expectedSumber
                || $this->sameNullableInt($dst->nomor_pengguna_admin_pemberi, $src->nomor_pengguna_admin_pemberi_penugasan) === false
                || $dst->waktu_penugasan !== $src->waktu_penugasan
                || $dst->status_penugasan !== $src->status_penugasan
                || $this->sameNullableInt($dst->nomor_pengguna_admin_pencabut, $src->nomor_pengguna_admin_pencabut_penugasan) === false
                || $dst->waktu_pencabutan !== $src->waktu_pencabutan_penugasan
                || $dst->alasan_pencabutan !== $src->alasan_perubahan_penugasan
                || $this->sameNullableInt($dst->nomor_transaksi_penugasan_aktif, $expectedAktif) === false
                || $dst->dibuat_pada !== $src->dibuat_pada
                || $dst->diperbarui_pada !== $src->diperbarui_pada) {
                throw new RuntimeException("Verifikasi kolom penugasan_transaksi gagal pada ID {$id}.");
            }
        }
    }

    /**
     * @param  list<array{source_table: string, source_id: int, target_id: int, payload: array<string, mixed>}>  $aktivitasMap
     */
    private function verifyColumnsAktivitas(Connection $target, array $aktivitasMap): void
    {
        $dstRows = $target->table('catatan_aktivitas_pengguna')->get()->keyBy('nomor_catatan_aktivitas');
        foreach ($aktivitasMap as $entry) {
            $dst = $dstRows->get($entry['target_id']);
            $exp = $entry['payload'];
            if (! $dst
                || $this->sameNullableInt($dst->nomor_pengguna_pelaku, $exp['nomor_pengguna_pelaku']) === false
                || $dst->nama_tindakan !== $exp['nama_tindakan']
                || $dst->jenis_data_sasaran !== $exp['jenis_data_sasaran']
                || $this->sameNullableInt($dst->nomor_data_sasaran, $exp['nomor_data_sasaran']) === false
                || $this->sameNullableInt($dst->nomor_urutan_transaksi_terkait, $exp['nomor_urutan_transaksi_terkait']) === false
                || $this->sameNullableInt($dst->nomor_pembayaran_terkait, $exp['nomor_pembayaran_terkait']) === false
                || $this->sameNullableInt($dst->nomor_pengguna_kasir_penerima_uang, $exp['nomor_pengguna_kasir_penerima_uang']) === false
                || $this->sameNullableInt($dst->jumlah_uang_diterima_rupiah, $exp['jumlah_uang_diterima_rupiah']) === false
                || $dst->waktu_penerimaan_sebenarnya !== $exp['waktu_penerimaan_sebenarnya']
                || $dst->referensi_catatan_insiden !== $exp['referensi_catatan_insiden']
                || $dst->hasil_pemeriksaan !== $exp['hasil_pemeriksaan']
                || $dst->status_pembayaran_sebelumnya !== $exp['status_pembayaran_sebelumnya']
                || $dst->status_pembayaran_sesudahnya !== $exp['status_pembayaran_sesudahnya']
                || $this->sameNullableInt($dst->jumlah_rupiah_sebelumnya, $exp['jumlah_rupiah_sebelumnya']) === false
                || $this->sameNullableInt($dst->jumlah_rupiah_sesudahnya, $exp['jumlah_rupiah_sesudahnya']) === false
                || $dst->kode_pengecualian_koreksi !== $exp['kode_pengecualian_koreksi']
                || ! $this->sameJson($exp['data_sebelumnya'], $dst->data_sebelumnya)
                || ! $this->sameJson($exp['data_sesudahnya'], $dst->data_sesudahnya)
                || $dst->alasan_tindakan !== $exp['alasan_tindakan']
                || $dst->nomor_permintaan !== $exp['nomor_permintaan']
                || $dst->waktu_aktivitas !== $exp['waktu_aktivitas']) {
                throw new RuntimeException("Verifikasi catatan_aktivitas_pengguna gagal pada target ID {$entry['target_id']}.");
            }
        }
    }

    private function verifyColumnsMigrations(Connection $source, Connection $target): void
    {
        $srcRows = $source->table('migrations')->orderBy('id')->get(['id', 'migration', 'batch']);
        $dstRows = $target->table('migrations')->orderBy('id')->get(['id', 'migration', 'batch'])->keyBy('migration');
        foreach ($srcRows as $src) {
            $dst = $dstRows->get($src->migration);
            if (! $dst || (int) $dst->id !== (int) $src->id || (int) $dst->batch !== (int) $src->batch) {
                throw new RuntimeException("Verifikasi ledger migrations gagal pada '{$src->migration}'.");
            }
        }
    }

    private function verifyInvariants(Connection $target): void
    {
        $missingRincian = $target->selectOne(
            'SELECT COUNT(*) AS n FROM (
                SELECT t.nomor_urutan_transaksi
                FROM transaksi t
                LEFT JOIN rincian_transaksi r ON r.nomor_urutan_transaksi = t.nomor_urutan_transaksi
                GROUP BY t.nomor_urutan_transaksi
                HAVING COUNT(r.nomor_rincian_transaksi) = 0
            ) q'
        );
        if ((int) ($missingRincian->n ?? 0) !== 0) {
            throw new RuntimeException('Verifikasi gagal: ada transaksi tanpa rincian.');
        }

        $totalMismatch = $target->selectOne(
            'SELECT COUNT(*) AS n FROM (
                SELECT t.nomor_urutan_transaksi
                FROM transaksi t
                INNER JOIN rincian_transaksi r ON r.nomor_urutan_transaksi = t.nomor_urutan_transaksi
                GROUP BY t.nomor_urutan_transaksi, t.total_tagihan_rupiah
                HAVING CAST(t.total_tagihan_rupiah AS DECIMAL(30,0)) <> COALESCE(SUM(CAST(r.subtotal_rupiah AS DECIMAL(30,0))), 0)
            ) q'
        );
        if ((int) ($totalMismatch->n ?? 0) !== 0) {
            throw new RuntimeException('Verifikasi gagal: total_tagihan_rupiah transaksi berbeda dari jumlah subtotal rincian.');
        }

        $subtotalMismatch = $target->selectOne(
            'SELECT COUNT(*) AS n FROM rincian_transaksi
             WHERE CAST(subtotal_rupiah AS DECIMAL(30,0)) <> CAST(jumlah_layanan AS DECIMAL(30,0)) * CAST(tarif_satuan_saat_transaksi_rupiah AS DECIMAL(30,0))'
        );
        if ((int) ($subtotalMismatch->n ?? 0) !== 0) {
            throw new RuntimeException('Verifikasi gagal: ada rincian_transaksi dengan subtotal tidak sama dengan jumlah x tarif.');
        }

        $kembalianMismatch = $target->selectOne(
            'SELECT COUNT(*) AS n FROM pembayaran
             WHERE uang_kembalian_rupiah <> (uang_diterima_rupiah - jumlah_tagihan_dibayar_rupiah)'
        );
        if ((int) ($kembalianMismatch->n ?? 0) !== 0) {
            throw new RuntimeException('Verifikasi gagal: uang_kembalian_rupiah tidak sesuai selisih pembayaran.');
        }

        $lunasMismatch = $target->selectOne(
            "SELECT COUNT(*) AS n FROM (
                SELECT t.nomor_urutan_transaksi, t.status_pembayaran,
                       COALESCE(SUM(CASE WHEN p.status_catatan_pembayaran = 'sah' THEN 1 ELSE 0 END), 0) AS sah_count
                FROM transaksi t
                LEFT JOIN pembayaran p ON p.nomor_urutan_transaksi = t.nomor_urutan_transaksi
                GROUP BY t.nomor_urutan_transaksi, t.status_pembayaran
                HAVING (t.status_pembayaran = 'lunas' AND sah_count <> 1)
                    OR (t.status_pembayaran = 'belum_dibayar' AND sah_count <> 0)
            ) q"
        );
        if ((int) ($lunasMismatch->n ?? 0) !== 0) {
            throw new RuntimeException('Verifikasi gagal: status_pembayaran transaksi tidak sinkron dengan jumlah pembayaran sah.');
        }

        $pengambilanMismatch = $target->selectOne(
            "SELECT COUNT(*) AS n FROM transaksi
             WHERE ((status_laundry = 'sudah_diambil') <> (waktu_pengambilan IS NOT NULL))
                OR (waktu_pengambilan IS NOT NULL AND waktu_pengambilan < waktu_transaksi)"
        );
        if ((int) ($pengambilanMismatch->n ?? 0) !== 0) {
            throw new RuntimeException('Verifikasi gagal: status_laundry dan waktu_pengambilan tidak konsisten.');
        }

        $assignmentMismatch = $target->selectOne(
            "SELECT COUNT(*) AS n FROM (
                SELECT t.nomor_urutan_transaksi, t.nomor_pengguna_kasir_penanggung_jawab,
                       COUNT(p.nomor_penugasan_transaksi) AS aktif_count,
                       MAX(p.nomor_pengguna_kasir) AS aktif_kasir
                FROM transaksi t
                LEFT JOIN penugasan_transaksi p
                  ON p.nomor_urutan_transaksi = t.nomor_urutan_transaksi
                 AND p.status_penugasan = 'aktif'
                GROUP BY t.nomor_urutan_transaksi, t.nomor_pengguna_kasir_penanggung_jawab
                HAVING aktif_count > 1
                    OR (aktif_count = 1 AND NOT (t.nomor_pengguna_kasir_penanggung_jawab <=> aktif_kasir))
                    OR (aktif_count = 0 AND t.nomor_pengguna_kasir_penanggung_jawab IS NOT NULL)
            ) q"
        );
        if ((int) ($assignmentMismatch->n ?? 0) !== 0) {
            throw new RuntimeException('Verifikasi gagal: assignment aktif pada penugasan_transaksi tidak konsisten dengan transaksi.');
        }

        $dailyMax = [];
        foreach ($target->table('transaksi')->get(['kode_transaksi', 'waktu_transaksi']) as $row) {
            $tanggal = Carbon::parse($row->waktu_transaksi, 'UTC')->timezone('Asia/Jakarta')->toDateString();
            $seq = (int) substr((string) $row->kode_transaksi, -4);
            $dailyMax[$tanggal] = max($dailyMax[$tanggal] ?? 0, $seq);
        }
        $counters = $target->table('penghitung_nomor_transaksi')->pluck('nomor_terakhir_digunakan', 'tanggal_operasional');
        foreach ($dailyMax as $tanggal => $maxSeq) {
            if (! $counters->has($tanggal) || (int) $counters->get($tanggal) < $maxSeq) {
                throw new RuntimeException("Verifikasi gagal: penghitung_nomor_transaksi untuk tanggal {$tanggal} hilang atau di bawah urutan maksimum ({$maxSeq}).");
            }
        }
    }

    private function sameNullableInt(mixed $a, mixed $b): bool
    {
        if ($a === null && $b === null) {
            return true;
        }
        if ($a === null || $b === null) {
            return false;
        }

        return (int) $a === (int) $b;
    }

    private function sameJson(mixed $a, mixed $b): bool
    {
        if ($a === null && $b === null) {
            return true;
        }
        if ($a === null || $b === null) {
            return false;
        }

        return json_decode((string) $a, true, flags: JSON_THROW_ON_ERROR) === json_decode((string) $b, true, flags: JSON_THROW_ON_ERROR);
    }
}
