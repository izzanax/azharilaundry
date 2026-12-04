<?php

namespace App\Console\Commands;

use App\Models\Pengguna;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class BuatAkunAwal extends Command
{
    protected $signature = 'azharilaundry:buat-akun-awal {peran : admin atau owner}';

    protected $description = 'Membuat akun Admin atau Owner awal secara terkendali';

    public function handle(): int
    {
        if (! app()->runningInConsole() || ! $this->input->isInteractive()) {
            $this->error('Perintah hanya dapat dijalankan secara interaktif.');

            return self::FAILURE;
        }

        $peran = (string) $this->argument('peran');
        if (! in_array($peran, [Pengguna::PERAN_ADMIN, Pengguna::PERAN_OWNER], true)) {
            $this->error('Peran harus admin atau owner.');

            return self::FAILURE;
        }

        $namaLengkap = $this->ask('Nama lengkap');
        $namaPengguna = $this->ask('Nama pengguna');
        $existingUser = Pengguna::query()->where('nama_pengguna', $namaPengguna)->first();
        if ($existingUser !== null) {
            if ($existingUser->peran_pengguna === $peran) {
                $this->info('Akun awal sudah tersedia; tidak ada perubahan.');

                return self::SUCCESS;
            }

            $this->error('Nama pengguna sudah digunakan.');

            return self::FAILURE;
        }

        $alamatSurel = $this->ask('Alamat surel (opsional)');
        if ($alamatSurel === '') {
            $alamatSurel = null;
        }
        $kataSandi = $this->secret('Kata sandi (minimal 12 karakter)');
        $konfirmasi = $this->secret('Ulangi kata sandi');

        $validator = Validator::make([
            'nama_lengkap' => $namaLengkap,
            'nama_pengguna' => $namaPengguna,
            'alamat_surel' => $alamatSurel,
            'kata_sandi' => $kataSandi,
        ], [
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'nama_pengguna' => ['required', 'string', 'max:80', 'unique:pengguna,nama_pengguna'],
            'alamat_surel' => ['nullable', 'email', 'max:100', 'unique:pengguna,alamat_surel'],
            'kata_sandi' => ['required', 'string', 'min:12'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.max' => 'Nama lengkap maksimal 150 karakter.',
            'nama_pengguna.required' => 'Nama pengguna wajib diisi.',
            'nama_pengguna.max' => 'Nama pengguna maksimal 80 karakter.',
            'nama_pengguna.unique' => 'Nama pengguna sudah digunakan.',
            'alamat_surel.email' => 'Alamat surel tidak valid.',
            'alamat_surel.max' => 'Alamat surel maksimal 100 karakter.',
            'alamat_surel.unique' => 'Alamat surel sudah digunakan.',
            'kata_sandi.required' => 'Kata sandi wajib diisi.',
            'kata_sandi.min' => 'Kata sandi minimal 12 karakter.',
        ]);

        $masalah = $validator->errors()->all();
        if (is_string($kataSandi) && strlen($kataSandi) > 72) {
            $masalah[] = 'Kata sandi melebihi batas teknis sementara 72 byte untuk Bcrypt.';
        }
        if ($kataSandi !== $konfirmasi) {
            $masalah[] = 'Konfirmasi kata sandi tidak cocok.';
        }

        if (is_string($namaPengguna) && Pengguna::query()->where('alamat_surel', $namaPengguna)->exists()) {
            $masalah[] = 'Nama pengguna bertabrakan dengan alamat surel akun lain.';
        }
        if (is_string($alamatSurel)
            && Pengguna::query()->where('nama_pengguna', $alamatSurel)->exists()) {
            $masalah[] = 'Alamat surel bertabrakan dengan nama pengguna akun lain.';
        }

        if ($masalah !== []) {
            $this->error('Akun belum dibuat. Perbaiki masalah berikut:');
            foreach (array_unique($masalah) as $pesan) {
                $this->line('- '.$pesan);
            }

            return self::FAILURE;
        }

        if (! $this->confirm("Buat akun {$peran} untuk {$namaPengguna}?")) {
            return self::FAILURE;
        }

        Pengguna::query()->create([
            'nama_lengkap' => $namaLengkap,
            'nama_pengguna' => $namaPengguna,
            'alamat_surel' => $alamatSurel,
            'nilai_hash_kata_sandi' => Hash::make($kataSandi, ['rounds' => 12]),
            'peran_pengguna' => $peran,
            'status_akun_aktif' => true,
        ]);

        $this->info('Akun berhasil dibuat.');

        return self::SUCCESS;
    }
}
