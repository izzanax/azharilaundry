<?php

namespace App\Console\Commands;

use App\Models\Layanan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class InisialisasiLayananAwal extends Command
{
    protected $signature = 'azharilaundry:inisialisasi-layanan';

    protected $description = 'Menambahkan master layanan awal Azharilaundry tanpa menimpa data Admin';

    private const DATA_AWAL = [
        ['nama_layanan' => 'Cuci Reguler', 'tarif_per_satuan_rupiah' => 7000, 'satuan_perhitungan' => 'kg', 'lama_pengerjaan_hari' => 2],
        ['nama_layanan' => 'Cuci Express', 'tarif_per_satuan_rupiah' => 12000, 'satuan_perhitungan' => 'kg', 'lama_pengerjaan_hari' => 1],
        ['nama_layanan' => 'Setrika', 'tarif_per_satuan_rupiah' => 5000, 'satuan_perhitungan' => 'kg', 'lama_pengerjaan_hari' => 1],
        ['nama_layanan' => 'Dry Cleaning', 'tarif_per_satuan_rupiah' => 25000, 'satuan_perhitungan' => 'kg', 'lama_pengerjaan_hari' => 2],
        ['nama_layanan' => 'Cuci Sepatu', 'tarif_per_satuan_rupiah' => 35000, 'satuan_perhitungan' => 'pasang', 'lama_pengerjaan_hari' => 1],
        ['nama_layanan' => 'Cuci Jemur', 'tarif_per_satuan_rupiah' => 10000, 'satuan_perhitungan' => 'kg', 'lama_pengerjaan_hari' => 2],
    ];

    public function handle(): int
    {
        if (! app()->runningInConsole() || ! $this->input->isInteractive()) {
            $this->error('Perintah hanya dapat dijalankan secara interaktif.');

            return self::FAILURE;
        }

        $konflik = [];
        $akanDitambah = [];

        foreach (self::DATA_AWAL as $layanan) {
            $existing = Layanan::query()
                ->where('nama_layanan', $layanan['nama_layanan'])
                ->first();

            if ($existing) {
                if ($existing->satuan_perhitungan !== $layanan['satuan_perhitungan']) {
                    $konflik[] = "{$layanan['nama_layanan']}: satuan existing {$existing->satuan_perhitungan}, dibutuhkan {$layanan['satuan_perhitungan']}";
                }
            } else {
                $akanDitambah[] = $layanan;
            }
        }

        $this->line('Ringkasan inisialisasi layanan awal:');
        foreach (self::DATA_AWAL as $layanan) {
            $existing = Layanan::query()->where('nama_layanan', $layanan['nama_layanan'])->first();
            if ($existing) {
                $this->line("- Dilewati: {$layanan['nama_layanan']} (data existing dipertahankan)");
            } else {
                $this->line("- Ditambahkan: {$layanan['nama_layanan']}");
            }
        }

        if ($konflik !== []) {
            $this->error('Proses dihentikan karena terdapat konflik satuan atau identitas:');
            foreach ($konflik as $pesan) {
                $this->line("- {$pesan}");
            }

            return self::FAILURE;
        }

        if ($akanDitambah === []) {
            $this->info('Semua layanan awal sudah tersedia; tidak ada perubahan.');

            return self::SUCCESS;
        }

        if (! $this->confirm('Tambahkan layanan yang belum tersedia?')) {
            $this->warn('Inisialisasi dibatalkan; tidak ada perubahan.');

            return self::FAILURE;
        }

        $dibuat = DB::transaction(function () use ($akanDitambah): array {
            $hasil = [];
            foreach ($akanDitambah as $layanan) {
                $existing = Layanan::query()
                    ->where('nama_layanan', $layanan['nama_layanan'])
                    ->lockForUpdate()
                    ->first();
                if ($existing) {
                    continue;
                }

                Layanan::query()->create($layanan + ['status_layanan_aktif' => true]);
                $hasil[] = $layanan['nama_layanan'];
            }

            return $hasil;
        });

        foreach ($dibuat as $nama) {
            $this->info("Dibuat: {$nama}");
        }

        return self::SUCCESS;
    }
}
