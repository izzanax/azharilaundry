<?php

namespace App\Console\Commands;

use App\Models\Pengguna;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ResetKataSandiAdminOwner extends Command
{
    protected $signature = 'azharilaundry:reset-kata-sandi';

    protected $description = 'Memulihkan kata sandi akun Admin atau Owner melalui terminal interaktif';

    public function handle(): int
    {
        if (! app()->runningInConsole() || ! $this->input->isInteractive()) {
            $this->error('Perintah hanya dapat dijalankan melalui terminal interaktif.');

            return self::FAILURE;
        }

        $namaPengguna = trim((string) $this->ask('Nama pengguna Admin atau Owner'));
        if ($namaPengguna === '') {
            $this->error('Nama pengguna wajib diisi.');

            return self::FAILURE;
        }

        $pengguna = Pengguna::query()->where('nama_pengguna', $namaPengguna)->first();
        if (! $pengguna) {
            $this->error('Akun tidak ditemukan.');

            return self::FAILURE;
        }

        if (! in_array($pengguna->peran_pengguna, [Pengguna::PERAN_ADMIN, Pengguna::PERAN_OWNER], true)) {
            $this->error('Perintah ini hanya dapat memulihkan akun Admin atau Owner.');

            return self::FAILURE;
        }

        if (! $pengguna->status_akun_aktif) {
            $this->warn('Akun berstatus nonaktif. Kata sandi dapat diperbarui, tetapi status akun tidak akan diaktifkan.');
        }

        $kataSandi = $this->secret('Kata sandi baru (minimal 12 karakter)');
        $konfirmasi = $this->secret('Ulangi kata sandi baru');
        if (! is_string($kataSandi) || mb_strlen($kataSandi) < 12) {
            $this->error('Kata sandi baru minimal 12 karakter.');

            return self::FAILURE;
        }
        if (strlen($kataSandi) > 72) {
            $this->error('Kata sandi melebihi batas 72 byte untuk Bcrypt.');

            return self::FAILURE;
        }
        if (! is_string($konfirmasi) || ! hash_equals($kataSandi, $konfirmasi)) {
            $this->error('Konfirmasi kata sandi tidak cocok.');

            return self::FAILURE;
        }

        $hashKataSandi = Hash::make($kataSandi);
        unset($kataSandi, $konfirmasi);

        $statusAkunAktif = DB::transaction(function () use ($pengguna, $namaPengguna, $hashKataSandi): ?bool {
            $akunTerkunci = Pengguna::query()
                ->whereKey($pengguna->getKey())
                ->where('nama_pengguna', $namaPengguna)
                ->lockForUpdate()
                ->first();

            if (! $akunTerkunci
                || ! in_array($akunTerkunci->peran_pengguna, [Pengguna::PERAN_ADMIN, Pengguna::PERAN_OWNER], true)) {
                return null;
            }

            $akunTerkunci->forceFill(['nilai_hash_kata_sandi' => $hashKataSandi])->save();

            return (bool) $akunTerkunci->status_akun_aktif;
        });
        if ($statusAkunAktif === null) {
            $this->error('Akun berubah atau tidak lagi ber-role Admin/Owner. Tidak ada perubahan dilakukan.');

            return self::FAILURE;
        }

        $this->info('Kata sandi akun berhasil diperbarui.');
        if (! $statusAkunAktif) {
            $this->warn('Akun tetap nonaktif dan tidak dapat login sampai statusnya diaktifkan melalui prosedur berwenang.');
        }

        return self::SUCCESS;
    }
}
