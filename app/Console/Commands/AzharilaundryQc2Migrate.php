<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AzharilaundryQc2Migrate extends Command
{
    protected $signature = 'azharilaundry:qc2-migrate {source : Nama database sumber, staging/clone saja} {target : Nama database target dengan prefix azl_uji_qc2_}';

    protected $description = 'Migrasikan data lama ke skema Azharilaundry QC-2 pada database sementara';

    public function handle(): int
    {
        $source = (string) $this->argument('source');
        $target = (string) $this->argument('target');
        $protected = ['azharilaundry', 'azharilaundry_stage_qc1', 'db_crud', 'db_tokoonline', 'laravel', 'information_schema', 'mysql', 'performance_schema', 'sys'];
        if (in_array(strtolower($source), $protected, true) || in_array(strtolower($target), $protected, true)) {
            throw new RuntimeException('Source atau target adalah database terlindungi; migrator QC-2 dibatalkan.');
        }
        if (! str_starts_with(strtolower($target), 'azl_uji_qc2_')) {
            throw new RuntimeException('Target wajib memakai prefix azl_uji_qc2_.');
        }
        if (! str_starts_with(strtolower($source), 'azl_uji_qc2_') && $source !== 'azharilaundry_stage_qc1') {
            throw new RuntimeException('Source migrator QC-2 hanya boleh clone azl_uji_qc2_* atau staging read-only.');
        }

        $this->connectionFor($source, 'qc2_source');
        $this->connectionFor($target, 'qc2_target');
        $sourceDb = DB::connection('qc2_source');
        $targetDb = DB::connection('qc2_target');

        foreach (['catatan_operasional', 'riwayat_perubahan_data_pelanggan'] as $table) {
            if ($sourceDb->getSchemaBuilder()->hasTable($table) && (int) $sourceDb->table($table)->count() !== 0) {
                throw new RuntimeException("Tabel sumber {$table} berisi data tanpa pemetaan QC-2; migrasi dibatalkan.");
            }
        }

        $sourceDb->statement('SET @azl_source_guard = 1');
        $targetDb->statement('SET @azl_target_guard = 1');

        $countBefore = [];
        foreach (['pengguna','bantuan_penggantian_kata_sandi_kasir','layanan','pelanggan','transaksi','rincian_transaksi','penghitung_nomor_transaksi','pembayaran','penerbitan_nota','riwayat_perubahan_status_laundry','riwayat_perubahan_estimasi','riwayat_penugasan_transaksi','catatan_aktivitas_pengguna','catatan_rekonsiliasi_pembayaran','riwayat_koreksi_pembayaran','migrations'] as $table) {
            if ($sourceDb->getSchemaBuilder()->hasTable($table)) {
                $countBefore[$table] = (int) $sourceDb->table($table)->count();
            }
        }

        $targetDb->transaction(function () use ($sourceDb, $targetDb): void {
            $this->copyPengguna($sourceDb, $targetDb);
            $this->copyBantuan($sourceDb, $targetDb);
            $this->copyLayanan($sourceDb, $targetDb);
            $this->copyTransaksi($sourceDb, $targetDb);
            $this->copyRincian($sourceDb, $targetDb);
            $this->copyPenghitung($sourceDb, $targetDb);
            $this->copyPembayaran($sourceDb, $targetDb);
            $this->copyNota($sourceDb, $targetDb);
            $this->copyRiwayat($sourceDb, $targetDb);
            $this->copyPenugasan($sourceDb, $targetDb);
            $this->copyAktivitas($sourceDb, $targetDb);
            $this->copyMigrations($sourceDb, $targetDb);
        });

        $this->verify($sourceDb, $targetDb);
        $this->info('Migrasi QC-2 selesai pada database sementara; verifikasi row count dan invariant lulus.');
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
    }

    private function copyPengguna($source, $target): void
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

    private function copyBantuan($source, $target): void
    {
        foreach ($source->table('bantuan_penggantian_kata_sandi_kasir')->orderBy('nomor_bantuan_penggantian_kata_sandi')->get() as $row) {
            $target->table('bantuan_penggantian_kata_sandi_kasir')->insert((array) $row);
        }
    }

    private function copyLayanan($source, $target): void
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

    private function copyTransaksi($source, $target): void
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

    private function copyRincian($source, $target): void
    {
        foreach ($source->table('rincian_transaksi')->orderBy('nomor_rincian_transaksi')->get() as $row) {
            $target->table('rincian_transaksi')->insert((array) $row);
        }
    }

    private function copyPenghitung($source, $target): void
    {
        foreach ($source->table('penghitung_nomor_transaksi')->orderBy('tanggal_operasional')->get() as $row) {
            $target->table('penghitung_nomor_transaksi')->insert((array) $row);
        }
    }

    private function copyPembayaran($source, $target): void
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

    private function copyNota($source, $target): void
    {
        foreach ($source->table('penerbitan_nota')->orderBy('nomor_penerbitan_nota')->get() as $row) {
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

    private function copyRiwayat($source, $target): void
    {
        foreach ($source->table('riwayat_perubahan_status_laundry')->orderBy('waktu_perubahan')->orderBy('nomor_riwayat_status_laundry')->get() as $row) {
            $target->table('riwayat_transaksi')->insert([
                'nomor_urutan_transaksi' => $row->nomor_urutan_transaksi,
                'jenis_peristiwa' => 'status_laundry',
                'status_sebelumnya' => $row->status_sebelumnya,
                'status_sesudahnya' => $row->status_sesudahnya,
                'alasan_perubahan' => $row->alasan_perubahan,
                'nomor_pengguna_pengubah' => $row->nomor_pengguna_pengubah,
                'waktu_perubahan' => $row->waktu_perubahan,
            ]);
        }
        foreach ($source->table('riwayat_perubahan_estimasi')->orderBy('waktu_perubahan')->orderBy('nomor_riwayat_estimasi')->get() as $row) {
            $target->table('riwayat_transaksi')->insert([
                'nomor_urutan_transaksi' => $row->nomor_urutan_transaksi,
                'jenis_peristiwa' => 'estimasi',
                'estimasi_sebelumnya' => $row->tanggal_estimasi_sebelumnya,
                'estimasi_sesudahnya' => $row->tanggal_estimasi_baru,
                'alasan_perubahan' => $row->alasan_perubahan,
                'nomor_pengguna_pengubah' => $row->nomor_pengguna_pengubah,
                'waktu_perubahan' => $row->waktu_perubahan,
            ]);
        }
    }

    private function copyPenugasan($source, $target): void
    {
        foreach ($source->table('riwayat_penugasan_transaksi')->orderBy('waktu_penugasan')->get() as $row) {
            $target->table('penugasan_transaksi')->insert([
                'nomor_urutan_transaksi' => $row->nomor_urutan_transaksi,
                'nomor_pengguna_kasir' => $row->nomor_pengguna_kasir_yang_ditugaskan,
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

    private function copyAktivitas($source, $target): void
    {
        foreach ($source->table('catatan_aktivitas_pengguna')->orderBy('nomor_catatan_aktivitas')->get() as $row) {
            $target->table('catatan_aktivitas_pengguna')->insert([
                'nomor_catatan_aktivitas' => $row->nomor_catatan_aktivitas,
                'nomor_pengguna_pelaku' => $row->nomor_pengguna_pelaku,
                'nama_tindakan' => $row->nama_tindakan,
                'jenis_data_sasaran' => $row->jenis_data_sasaran,
                'nomor_data_sasaran' => $row->nomor_data_sasaran,
                'data_sebelumnya' => $row->data_sebelumnya,
                'data_sesudahnya' => $row->data_sesudahnya,
                'alasan_tindakan' => $row->alasan_tindakan,
                'nomor_permintaan' => $row->nomor_permintaan,
                'waktu_aktivitas' => $row->waktu_aktivitas,
            ]);
        }

        if ($source->getSchemaBuilder()->hasTable('riwayat_koreksi_pembayaran')) {
            foreach ($source->table('riwayat_koreksi_pembayaran')->get() as $row) {
                $pembayaran = $source->table('pembayaran')->where('nomor_pembayaran', $row->nomor_pembayaran)->first();
                if (! $pembayaran) {
                    throw new RuntimeException('Koreksi pembayaran memiliki nomor pembayaran tanpa record sumber.');
                }
                $target->table('catatan_aktivitas_pengguna')->insert([
                    'nomor_pengguna_pelaku' => $row->nomor_pengguna_pengoreksi,
                    'nama_tindakan' => 'pembayaran_dikoreksi',
                    'jenis_data_sasaran' => 'pembayaran',
                    'nomor_data_sasaran' => $row->nomor_pembayaran,
                    'nomor_pembayaran_terkait' => $row->nomor_pembayaran,
                    'nomor_urutan_transaksi_terkait' => $pembayaran->nomor_urutan_transaksi,
                    'status_pembayaran_sebelumnya' => $row->status_pembayaran_sebelumnya,
                    'status_pembayaran_sesudahnya' => $row->status_pembayaran_sesudahnya,
                    'jumlah_rupiah_sebelumnya' => $row->jumlah_rupiah_sebelumnya,
                    'jumlah_rupiah_sesudahnya' => $row->jumlah_rupiah_sesudahnya,
                    'kode_pengecualian_koreksi' => $row->kode_pengecualian_koreksi,
                    'alasan_tindakan' => $row->alasan_koreksi,
                    'waktu_aktivitas' => $row->waktu_koreksi,
                ]);
            }
        }

        if ($source->getSchemaBuilder()->hasTable('catatan_rekonsiliasi_pembayaran')) {
            foreach ($source->table('catatan_rekonsiliasi_pembayaran')->get() as $row) {
                $target->table('catatan_aktivitas_pengguna')->insert([
                    'nomor_pengguna_pelaku' => $row->nomor_pengguna_admin_pemeriksa,
                    'nama_tindakan' => 'pembayaran_direkonsiliasi',
                    'jenis_data_sasaran' => 'pembayaran',
                    'nomor_data_sasaran' => $row->nomor_pembayaran,
                    'nomor_urutan_transaksi_terkait' => $row->nomor_urutan_transaksi,
                    'nomor_pembayaran_terkait' => $row->nomor_pembayaran,
                    'nomor_pengguna_kasir_penerima_uang' => $row->nomor_pengguna_kasir_penerima_uang,
                    'jumlah_uang_diterima_rupiah' => $row->jumlah_uang_diterima_rupiah,
                    'waktu_penerimaan_sebenarnya' => $row->waktu_penerimaan_sebenarnya,
                    'referensi_catatan_insiden' => $row->referensi_catatan_insiden,
                    'hasil_pemeriksaan' => $row->hasil_pemeriksaan,
                    'alasan_tindakan' => $row->alasan_pemeriksaan,
                    'waktu_aktivitas' => $row->dicatat_pada,
                ]);
            }
        }
    }

    private function copyMigrations($source, $target): void
    {
        foreach ($source->table('migrations')->orderBy('id')->get(['migration','batch']) as $row) {
            if ((int) $target->table('migrations')->where('migration', $row->migration)->count() === 0) {
                $target->table('migrations')->insert(['migration' => $row->migration, 'batch' => $row->batch]);
            }
        }
    }

    private function verify($source, $target): void
    {
        $pairs = [
            'pengguna' => 'pengguna',
            'bantuan_penggantian_kata_sandi_kasir' => 'bantuan_penggantian_kata_sandi_kasir',
            'layanan' => 'layanan',
            'pelanggan' => null,
            'transaksi' => 'transaksi',
            'rincian_transaksi' => 'rincian_transaksi',
            'penghitung_nomor_transaksi' => 'penghitung_nomor_transaksi',
            'pembayaran' => 'pembayaran',
            'penerbitan_nota' => 'penerbitan_nota',
            'migrations' => 'migrations',
        ];
        foreach ($pairs as $sourceTable => $targetTable) {
            if ($targetTable === null) {
                continue;
            }
            $sourceCount = (int) $source->table($sourceTable)->count();
            $targetCount = (int) $target->table($targetTable)->count();
            if ($sourceTable === 'migrations') {
                $targetCount = (int) $target->table($targetTable)->whereIn('migration', $source->table('migrations')->pluck('migration'))->count();
            }
            if ($sourceCount !== $targetCount) {
                throw new RuntimeException("Verifikasi row count gagal: {$sourceTable}={$sourceCount}, {$targetTable}={$targetCount}.");
            }
        }

        $missingTotalRow = $target->selectOne(
            'SELECT COUNT(*) AS n FROM (SELECT t.nomor_urutan_transaksi FROM transaksi t LEFT JOIN rincian_transaksi r ON r.nomor_urutan_transaksi=t.nomor_urutan_transaksi GROUP BY t.nomor_urutan_transaksi HAVING COUNT(r.nomor_rincian_transaksi)=0) q'
        );
        $missingTotal = (int) ($missingTotalRow->n ?? 0);
        if ($missingTotal !== 0) {
            throw new RuntimeException('Verifikasi gagal: ada transaksi tanpa rincian.');
        }
    }
}
