<?php

namespace App\Http\Controllers;

use App\Models\Layanan;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LayananController extends Controller
{
    public function indeks(): View
    {
        return view('layanan.index', [
            'layanan' => Layanan::query()->orderBy('nama_layanan')->get(),
        ]);
    }

    public function simpan(Request $request, ?Layanan $layanan = null): RedirectResponse
    {
        $data = $request->validate([
            'nama_layanan' => ['required', 'string', 'max:120', Rule::unique('layanan', 'nama_layanan')->ignore($layanan?->getKey(), 'nomor_layanan')],
            'satuan_perhitungan' => ['required', Rule::in(['kg', 'pasang'])],
            'tarif_per_satuan_rupiah' => ['required', 'integer', 'min:1', function (string $attribute, mixed $value, \Closure $fail): void {
                $nilai = (string) $value;
                $maksimum = '18446744073709551615';
                if (strlen($nilai) > strlen($maksimum) || (strlen($nilai) === strlen($maksimum) && strcmp($nilai, $maksimum) > 0)) {
                    $fail('Tarif melebihi batas kolom database.');
                }
            }],
            'lama_pengerjaan_hari' => ['required', 'integer', 'min:1', 'max:65535'],
        ]);

        try {
            $layanan?->update($data) ?? Layanan::query()->create($data);
        } catch (QueryException $exception) {
            if ($this->merupakanKonflikNamaLayanan($exception)) {
                return back()->withErrors(['nama_layanan' => 'Nama layanan sudah digunakan.'])->withInput();
            }

            throw $exception;
        }

        return redirect()->route('layanan.index')->with('status', $layanan ? 'Layanan berhasil diperbarui.' : 'Layanan berhasil ditambahkan.');
    }

    private function merupakanKonflikNamaLayanan(QueryException $exception): bool
    {
        if (($exception->errorInfo[0] ?? null) !== '23000') {
            return false;
        }

        $pesan = (string) ($exception->errorInfo[2] ?? $exception->getMessage());

        if ($exception->connectionName === 'mysql') {
            return (int) ($exception->errorInfo[1] ?? 0) === 1062
                && str_contains($pesan, 'Duplicate entry')
                && preg_match("/for key ['`][^'`]*uq_layanan_nama['`]/i", $pesan) === 1;
        }

        if ($exception->connectionName === 'sqlite') {
            return (int) ($exception->errorInfo[1] ?? 0) === 19
                && trim($pesan) === 'UNIQUE constraint failed: layanan.nama_layanan';
        }

        return false;
    }
}
