<?php

namespace App\Http\Controllers;

use App\Models\Layanan;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LayananController extends Controller
{
    public function indeks(Request $request): View
    {
        $query = Layanan::query()->orderBy('nama_layanan');
        if ($request->user()->peran_pengguna === 'kasir') {
            $query->where('status_layanan_aktif', true);
        }

        return view('layanan.index', [
            'layanan' => $query->get(),
        ]);
    }

    public function detail(Layanan $layanan): View
    {
        return view('layanan.detail', ['layanan' => $layanan]);
    }

    public function simpan(Request $request, ?Layanan $layanan = null): RedirectResponse
    {
        $data = $request->validate([
            'nama_layanan' => ['required', 'string', 'max:120', Rule::unique('layanan', 'nama_layanan')->ignore($layanan?->getKey(), 'nomor_layanan')],
            'deskripsi_layanan' => ['nullable', 'string', 'max:5000'],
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
        $data['deskripsi_layanan'] = blank($data['deskripsi_layanan'] ?? null) ? null : $data['deskripsi_layanan'];

        try {
            if ($layanan) {
                $layanan->update($data);
            } else {
                Layanan::query()->create($data + ['status_layanan_aktif' => true]);
            }
        } catch (QueryException $exception) {
            if ($this->merupakanKonflikNamaLayanan($exception)) {
                return back()->withErrors(['nama_layanan' => 'Nama layanan sudah digunakan.'])->withInput();
            }

            throw $exception;
        }

        return redirect()->route('layanan.index')->with('status', $layanan ? 'Layanan berhasil diperbarui.' : 'Layanan berhasil ditambahkan.');
    }

    public function ubahStatus(Request $request, Layanan $layanan): RedirectResponse
    {
        $data = $request->validate(['status_layanan_aktif' => ['required', 'boolean']]);
        $layanan->forceFill(['status_layanan_aktif' => (bool) $data['status_layanan_aktif']])->save();

        return back()->with('status', $layanan->status_layanan_aktif
            ? 'Layanan berhasil diaktifkan.'
            : 'Layanan dinonaktifkan dan tidak tersedia untuk transaksi baru.');
    }

    public function hapus(Layanan $layanan): RedirectResponse
    {
        $dihapus = DB::transaction(function () use ($layanan): bool {
            $terkunci = Layanan::query()->whereKey($layanan->getKey())->lockForUpdate()->firstOrFail();

            if (Schema::hasTable('rincian_transaksi')
                && DB::table('rincian_transaksi')->where('nomor_layanan', $terkunci->getKey())->exists()) {
                return false;
            }

            $terkunci->delete();

            return true;
        });

        if (! $dihapus) {
            return back()->withErrors(['layanan' => 'Layanan sudah digunakan dalam transaksi dan tidak dapat dihapus. Nonaktifkan layanan jika tidak lagi digunakan.']);
        }

        return redirect()->route('layanan.index')->with('status', 'Layanan berhasil dihapus.');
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
