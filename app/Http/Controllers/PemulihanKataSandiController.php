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

        if ($pengguna && $pengguna->status_akun_aktif && in_array($pengguna->peran_pengguna, Pengguna::DAFTAR_PERAN, true)) {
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

        $bantuan = $pengguna ? DB::table('bantuan_penggantian_kata_sandi_kasir')
            ->where('nomor_pengguna_kasir', $pengguna->getKey())
            ->whereNull('digunakan_pada')->whereNull('dibatalkan_pada')
            ->where('berlaku_sampai', '>', now())->orderByDesc('nomor_bantuan_penggantian_kata_sandi')->first() : null;

        if (! $pengguna || ! $bantuan || ! Hash::check($data['kode'], $bantuan->nilai_hash_kode_penggantian)) {
            throw ValidationException::withMessages(['kode' => 'Nama pengguna atau kode pemulihan tidak valid.']);
        }

        DB::transaction(function () use ($pengguna, $bantuan, $data): void {
            DB::table('bantuan_penggantian_kata_sandi_kasir')
                ->where('nomor_bantuan_penggantian_kata_sandi', $bantuan->nomor_bantuan_penggantian_kata_sandi)
                ->whereNull('digunakan_pada')->update(['digunakan_pada' => now()]);
            $atribut = ['nilai_hash_kata_sandi' => Hash::make($data['kata_sandi'])];
            $pengguna->forceFill($atribut)->save();
        });

        return redirect()->route('masuk')->with('status', 'Kata sandi berhasil diperbarui.');
    }

    private function pastikanPanjangKataSandi(string $kataSandi): void
    {
        if (strlen($kataSandi) > 72) {
            throw ValidationException::withMessages(['kata_sandi' => 'Kata sandi melebihi batas teknis sementara.']);
        }
    }
}
