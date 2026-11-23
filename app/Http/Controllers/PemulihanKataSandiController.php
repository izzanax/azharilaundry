<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PemulihanKataSandiController extends Controller
{
    public function formulirPermintaan(): View
    {
        return view('auth.lupa-kata-sandi');
    }

    public function kirimTautan(Request $request): RedirectResponse
    {
        $data = $request->validate(['alamat_surel' => ['required', 'email', 'max:100']]);
        $pengguna = Pengguna::query()->where('alamat_surel', $data['alamat_surel'])->first();

        if ($pengguna && $pengguna->status_akun_aktif
            && $pengguna->peran_pengguna !== Pengguna::PERAN_KASIR
            && in_array($pengguna->peran_pengguna, Pengguna::DAFTAR_PERAN, true)) {
            Password::broker('pengguna')->sendResetLink(['alamat_surel' => $pengguna->alamat_surel]);
        }

        return back()->with('status', 'Jika alamat surel terdaftar, petunjuk pemulihan telah dikirim.');
    }

    public function formulirReset(Request $request, string $token): View
    {
        return view('auth.reset-kata-sandi', ['token' => $token, 'alamatSurel' => $request->query('alamat_surel')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'alamat_surel' => ['required', 'email', 'max:100'],
            'kata_sandi' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        $this->pastikanPanjangKataSandi($data['kata_sandi']);

        $status = Password::broker('pengguna')->reset([
            'alamat_surel' => $data['alamat_surel'],
            'password' => 'reset-request',
            'token' => $data['token'],
        ], function (Pengguna $pengguna) use ($data): void {
            if ($pengguna->peran_pengguna === Pengguna::PERAN_KASIR) {
                throw ValidationException::withMessages(['alamat_surel' => 'Pemulihan akun Kasir harus dilakukan melalui Admin.']);
            }

            $atribut = ['nilai_hash_kata_sandi' => Hash::make($data['kata_sandi'])];
            $pengguna->forceFill($atribut)->save();
            event(new PasswordReset($pengguna));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['alamat_surel' => 'Tautan pemulihan tidak valid atau sudah kedaluwarsa.']);
        }

        return redirect()->route('masuk')->with('status', 'Kata sandi berhasil diperbarui.');
    }

    public function formulirKasir(): View
    {
        return view('auth.reset-kasir');
    }

    public function resetKasir(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_pengguna' => ['required', 'string', 'max:80'],
            'kode' => ['required', 'string', 'size:64'],
            'kata_sandi' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        $this->pastikanPanjangKataSandi($data['kata_sandi']);

        $pengguna = Pengguna::query()
            ->where('nama_pengguna', $data['nama_pengguna'])
            ->where('peran_pengguna', Pengguna::PERAN_KASIR)
            ->where('status_akun_aktif', true)
            ->first();

        if (! $pengguna) {
            throw ValidationException::withMessages(['kode' => 'Nama pengguna atau kode pemulihan tidak valid.']);
        }

        $berhasil = DB::transaction(function () use ($pengguna, $data): bool {
            $bantuan = DB::table('bantuan_penggantian_kata_sandi_kasir')
                ->where('nomor_pengguna_kasir', $pengguna->getKey())
                ->whereNull('digunakan_pada')->whereNull('dibatalkan_pada')
                ->where('berlaku_sampai', '>', now())
                ->orderByDesc('nomor_bantuan_penggantian_kata_sandi')
                ->lockForUpdate()->first();

            if (! $bantuan || ! Hash::check($data['kode'], $bantuan->nilai_hash_kode_penggantian)) {
                return false;
            }

            $diklaim = DB::table('bantuan_penggantian_kata_sandi_kasir')
                ->where('nomor_bantuan_penggantian_kata_sandi', $bantuan->nomor_bantuan_penggantian_kata_sandi)
                ->whereNull('digunakan_pada')->whereNull('dibatalkan_pada')
                ->where('berlaku_sampai', '>', now())
                ->update(['digunakan_pada' => now()]);
            if ($diklaim !== 1) {
                return false;
            }

            $atribut = ['nilai_hash_kata_sandi' => Hash::make($data['kata_sandi'])];
            $pengguna->forceFill($atribut)->save();

            return true;
        });
        if (! $berhasil) {
            throw ValidationException::withMessages(['kode' => 'Nama pengguna atau kode pemulihan tidak valid.']);
        }

        return redirect()->route('masuk')->with('status', 'Kata sandi berhasil diperbarui.');
    }

    private function pastikanPanjangKataSandi(string $kataSandi): void
    {
        if (strlen($kataSandi) > 72) {
            throw ValidationException::withMessages(['kata_sandi' => 'Kata sandi melebihi batas teknis sementara.']);
        }
    }
}
