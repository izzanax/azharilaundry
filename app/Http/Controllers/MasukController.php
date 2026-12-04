<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MasukController extends Controller
{
    private const BATAS_BYTE_KATA_SANDI = 72;

    public function tampilkan(): View
    {
        return view('auth.masuk');
    }

    public function proses(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pengenal' => ['required', 'string', 'max:100'],
            'kata_sandi' => ['required', 'string'],
        ]);

        if (strlen($data['kata_sandi']) > self::BATAS_BYTE_KATA_SANDI) {
            $this->gagal();
        }

        $cocokNama = Pengguna::query()->where('nama_pengguna', $data['pengenal'])->first();
        $cocokSurel = Pengguna::query()->where('alamat_surel', $data['pengenal'])->first();

        if ($cocokNama && $cocokSurel && $cocokNama->getKey() !== $cocokSurel->getKey()) {
            $this->gagal();
        }

        $pengguna = $cocokNama ?? $cocokSurel;

        if (! $pengguna || ! $pengguna->punyaPeran(...Pengguna::DAFTAR_PERAN)
            || ! Auth::attempt(['nama_pengguna' => $pengguna->nama_pengguna, 'password' => $data['kata_sandi']])) {
            $this->gagal();
        }

        $request->session()->regenerate();

        return redirect()->intended(route('beranda'));
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('masuk');
    }

    private function gagal(): never
    {
        throw ValidationException::withMessages([
            'pengenal' => 'Nama pengguna atau kata sandi tidak sesuai.',
        ]);
    }
}
