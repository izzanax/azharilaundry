<?php

namespace App\Console\Commands;

use App\Models\Pengguna;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ResetKataSandiAdminOwner extends Command
{
    protected $signature = 'azharilaundry:reset-kata-sandi';

    protected $description = 'Memulihkan kata sandi akun Admin atau Owner melalui terminal interaktif.';

    public function handle(): int
    {
        if (! app()->runningInConsole() || ! $this->input->isInteractive()) {
            $this->error('Perintah hanya dapat dijalankan melalui terminal interaktif.');

            return self::FAILURE;
        }

        $namaPengguna = trim((string) $this->ask('Nama pengguna akun Admin/Owner'));
        if ($namaPengguna === '') {
            $this->error('Nama pengguna wajib diisi.');

            return self::FAILURE;
        }

        $akun = Pengguna::query()->where('nama_pengguna', $namaPengguna)->first();
        if (! $akun || ! in_array($akun->peran_pengguna, [Pengguna::PERAN_ADMIN, Pengguna::PERAN_OWNER], true)) {
            $this->error('Akun Admin/Owner tidak ditemukan.');

            return self::FAILURE;
        }

        $this->line(sprintf(
            'Akun ditemukan: %s (%s), peran %s, status %s.',
            $akun->nama_lengkap,
            $akun->nama_pengguna,
            $akun->peran_pengguna,
            $akun->status_akun_aktif ? 'aktif' : 'nonaktif'
        ));

        if (! $this->confirm('Lanjutkan perubahan kata sandi? Role dan status akun tidak akan diubah.')) {
            $this->info('Pemulihan dibatalkan; tidak ada perubahan.');

            return self::SUCCESS;
        }

        $kataSandi = $this->secret('Kata sandi baru (minimal 12 karakter)');
        $konfirmasi = $this->secret('Ulangi kata sandi baru');

        if (! is_string($kataSandi) || strlen($kataSandi) < 12) {
            $this->error('Kata sandi minimal 12 karakter.');

            return self::FAILURE;
        }

        if (strlen($kataSandi) > 72) {
            $this->error('Kata sandi melebihi batas teknis sementara 72 byte untuk Bcrypt.');

            return self::FAILURE;
        }

        if (! is_string($konfirmasi) || ! hash_equals($kataSandi, $konfirmasi)) {
            $this->error('Konfirmasi kata sandi tidak cocok.');

            return self::FAILURE;
        }

        $berhasil = DB::transaction(function () use ($akun, $kataSandi): bool {
            $akunTerkunci = Pengguna::query()
                ->whereKey($akun->getKey())
                ->lockForUpdate()
                ->first();

            if (! $akunTerkunci
                || ! in_array($akunTerkunci->peran_pengguna, [Pengguna::PERAN_ADMIN, Pengguna::PERAN_OWNER], true)) {
                return false;
            }

            // Hanya hash password yang diubah; role, email, status, dan field lain tetap.
            $akunTerkunci->forceFill([
                'nilai_hash_kata_sandi' => Hash::make($kataSandi),
            ])->save();

            return true;
        });

        if (! $berhasil) {
            $this->error('Akun berubah atau tidak lagi memenuhi syarat; tidak ada perubahan.');

            return self::FAILURE;
        }

        $this->info('Kata sandi akun berhasil diperbarui.');
        if (! $akun->status_akun_aktif) {
            $this->warn('Akun masih nonaktif. Proses ini tidak mengubah status akun.');
        }

        return self::SUCCESS;
    }
}
