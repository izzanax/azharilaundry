<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Models\Transaksi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OperasionalTransaksiController extends Controller
{
    private const STATUS = ['diproses', 'siap_diambil', 'sudah_diambil'];

    public function indeks(Request $request): View
    {
        $pengguna = $request->user();
        $query = Transaksi::query();

        if ($pengguna->peran_pengguna === Pengguna::PERAN_KASIR) {
            if ($request->query->has('nama_pelanggan')
                || $request->query->has('nomor_telepon')
                || $request->query->has('alamat')) {
                abort(422, 'Pencarian transaksi lintas Kasir hanya menerima nomor transaksi lengkap.');
            }

            $nomor = trim((string) ($request->validate([
                'nomor_transaksi' => ['nullable', 'string', 'max:40'],
            ])['nomor_transaksi'] ?? ''));

            $query->where(function (Builder $scope) use ($pengguna, $nomor): void {
                $scope->where(function (Builder $milik) use ($pengguna): void {
                    $milik->where('nomor_pengguna_pembuat', $pengguna->getKey())
                        ->where('status_laundry', '!=', 'sudah_diambil');
                });

                if ($nomor !== '') {
                    $scope->orWhere(function (Builder $lintas) use ($pengguna, $nomor): void {
                        $lintas->where('kode_transaksi', $nomor)
                            ->where('nomor_pengguna_pembuat', '<>', $pengguna->getKey())
                            ->where('status_laundry', '!=', 'sudah_diambil')
                            ->where('waktu_transaksi', '>=', $this->awalRentangLimaHariUtc())
                            ->where('waktu_transaksi', '<=', Carbon::now('UTC'));
                    });
                }
            });
        } else {
            $data = $request->validate([
                'nomor_transaksi' => ['nullable', 'string', 'max:40'],
            ]);
            if (! empty($data['nomor_transaksi'])) {
                $query->where('kode_transaksi', $data['nomor_transaksi']);
            }
        }

        $status = $request->validate([
            'status_laundry' => ['nullable', 'in:'.implode(',', self::STATUS)],
        ])['status_laundry'] ?? null;
        if ($status !== null && $status !== '') {
            $query->where('status_laundry', $status);
        }

        return view('transaksi.indeks', [
            'transaksi' => $query->with('pembuat')
                ->orderByDesc('waktu_transaksi')
                ->paginate(25)
                ->withQueryString(),
        ]);
    }

    public function lihatDenganNomor(Request $request, string $kode): View
    {
        $transaksi = Transaksi::query()
            ->where('kode_transaksi', $kode)
            ->firstOrFail();

        $this->pastikanBolehMelihat($transaksi, $request->user(), true);

        return $this->tampilkan($transaksi, $request->user());
    }

    public function selesai(Request $request, Transaksi $transaksi): View
    {
        $this->pastikanBolehMelihat($transaksi, $request->user());

        return $this->tampilkan($transaksi, $request->user());
    }

    public function ubahStatus(Request $request, Transaksi $transaksi): RedirectResponse
    {
        $data = $request->validate([
            'status_laundry' => ['required', 'in:'.implode(',', self::STATUS)],
            'alasan_perubahan' => ['nullable', 'string'],
        ]);
        $pengguna = $request->user();

        abort_unless(
            $pengguna->peran_pengguna === Pengguna::PERAN_ADMIN
                || $this->kasirBerhak($transaksi, $pengguna),
            403
        );

        DB::transaction(function () use ($transaksi, $pengguna, $data): void {
            $terkunci = Transaksi::query()
                ->whereKey($transaksi->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lama = $terkunci->status_laundry;
            $baru = $data['status_laundry'];

            if (! in_array($lama, self::STATUS, true)) {
                throw ValidationException::withMessages([
                    'status_laundry' => 'Status transaksi saat ini tidak dikenal.',
                ]);
            }
            if ($lama === $baru) {
                throw ValidationException::withMessages([
                    'status_laundry' => 'Status transaksi tidak berubah.',
                ]);
            }

            $selisih = array_search($baru, self::STATUS, true)
                - array_search($lama, self::STATUS, true);
            if (($selisih < 0 || abs($selisih) > 1)
                && trim((string) ($data['alasan_perubahan'] ?? '')) === '') {
                throw ValidationException::withMessages([
                    'alasan_perubahan' => 'Alasan wajib untuk perubahan mundur atau melompati urutan.',
                ]);
            }

            if ($baru === 'sudah_diambil' && $terkunci->status_pembayaran !== 'lunas') {
                throw ValidationException::withMessages([
                    'status_laundry' => 'Pengambilan hanya dapat dicatat jika pembayaran Lunas.',
                ]);
            }

            $terkunci->status_laundry = $baru;
            if ($baru === 'sudah_diambil') {
                $terkunci->waktu_pengambilan = now('UTC');
            } elseif ($lama === 'sudah_diambil') {
                $terkunci->waktu_pengambilan = null;
            }
            $terkunci->save();

            DB::table('riwayat_perubahan_status_laundry')->insert([
                'nomor_urutan_transaksi' => $terkunci->getKey(),
                'status_sebelumnya' => $lama,
                'status_sesudahnya' => $baru,
                'nomor_pengguna_pengubah' => $pengguna->getKey(),
                'alasan_perubahan' => trim((string) ($data['alasan_perubahan'] ?? '')) ?: null,
                'waktu_perubahan' => now('UTC'),
            ]);
        });

        return redirect()->route('transaksi.index')
            ->with('status', 'Status laundry berhasil diperbarui.');
    }

    public function ubahEstimasi(Request $request, Transaksi $transaksi): RedirectResponse
    {
        $pengguna = $request->user();
        $admin = $pengguna->peran_pengguna === Pengguna::PERAN_ADMIN;
        $pembuat = (int) $transaksi->nomor_pengguna_pembuat === (int) $pengguna->getKey();

        abort_unless(
            $admin || ($pengguna->peran_pengguna === Pengguna::PERAN_KASIR && $pembuat),
            403
        );

        $data = $request->validate([
            'tanggal_estimasi_selesai' => ['required', 'date_format:Y-m-d'],
            'alasan_perubahan' => [$admin ? 'required' : 'nullable', 'string'],
        ]);

        $berubah = DB::transaction(function () use ($transaksi, $pengguna, $admin, $data): bool {
            $terkunci = Transaksi::query()
                ->whereKey($transaksi->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $admin && $terkunci->estimasi_dikunci_pada !== null) {
                throw ValidationException::withMessages([
                    'tanggal_estimasi_selesai' => 'Estimasi sudah dikunci dan tidak dapat diubah oleh Kasir pembuat.',
                ]);
            }

            $lama = $terkunci->tanggal_estimasi_selesai->toDateString();
            if ($lama === $data['tanggal_estimasi_selesai']) {
                return false;
            }

            $terkunci->tanggal_estimasi_selesai = $data['tanggal_estimasi_selesai'];
            $terkunci->save();

            DB::table('riwayat_perubahan_estimasi')->insert([
                'nomor_urutan_transaksi' => $terkunci->getKey(),
                'tanggal_estimasi_sebelumnya' => $lama,
                'tanggal_estimasi_baru' => $data['tanggal_estimasi_selesai'],
                'alasan_perubahan' => $data['alasan_perubahan'] ?? null,
                'nomor_pengguna_pengubah' => $pengguna->getKey(),
                'waktu_perubahan' => now('UTC'),
            ]);

            return true;
        });

        return back()->with(
            'status',
            $berubah ? 'Estimasi selesai berhasil diperbarui.' : 'Tanggal estimasi tidak berubah.'
        );
    }

    private function tampilkan(Transaksi $transaksi, Pengguna $pengguna): View
    {
        $riwayatStatus = DB::table('riwayat_perubahan_status_laundry')
            ->where('nomor_urutan_transaksi', $transaksi->getKey())
            ->orderByDesc('waktu_perubahan')
            ->get();
        $riwayatEstimasi = DB::table('riwayat_perubahan_estimasi')
            ->where('nomor_urutan_transaksi', $transaksi->getKey())
            ->orderByDesc('waktu_perubahan')
            ->get();

        $nomorPengguna = collect([$transaksi->nomor_pengguna_pembuat])
            ->merge($riwayatStatus->pluck('nomor_pengguna_pengubah'))
            ->merge($riwayatEstimasi->pluck('nomor_pengguna_pengubah'))
            ->filter()
            ->unique();

        $admin = $pengguna->peran_pengguna === Pengguna::PERAN_ADMIN;
        $kasirBerhak = $this->kasirBerhak($transaksi, $pengguna);

        return view('transaksi.selesai', [
            'transaksi' => $transaksi,
            'rincian' => DB::table('rincian_transaksi')
                ->where('nomor_urutan_transaksi', $transaksi->getKey())
                ->get(),
            'pembuat' => Pengguna::query()->find($transaksi->nomor_pengguna_pembuat),
            'riwayatStatus' => $riwayatStatus,
            'riwayatEstimasi' => $riwayatEstimasi,
            'namaPenggunaRiwayat' => Pengguna::query()
                ->whereIn('nomor_pengguna', $nomorPengguna)
                ->pluck('nama_lengkap', 'nomor_pengguna'),
            'bolehUbahStatus' => $admin || $kasirBerhak,
            'bolehUbahEstimasi' => $admin || (
                $pengguna->peran_pengguna === Pengguna::PERAN_KASIR
                && $kasirBerhak
                && $transaksi->estimasi_dikunci_pada === null
            ),
            'admin' => $admin,
            'aksesLihatSaja' => $pengguna->peran_pengguna === Pengguna::PERAN_KASIR && ! $kasirBerhak,
        ]);
    }

    private function pastikanBolehMelihat(
        Transaksi $transaksi,
        Pengguna $pengguna,
        bool $pencarianNomorPersis = false
    ): void {
        if (in_array(
            $pengguna->peran_pengguna,
            [Pengguna::PERAN_ADMIN, Pengguna::PERAN_OWNER],
            true
        )) {
            return;
        }

        abort_unless($pengguna->peran_pengguna === Pengguna::PERAN_KASIR, 403);
        if ($this->kasirBerhak($transaksi, $pengguna)) {
            return;
        }

        $waktu = $transaksi->waktu_transaksi;
        $dalamLimaHari = $waktu !== null
            && $waktu->betweenIncluded(
                $this->awalRentangLimaHariUtc(),
                Carbon::now('UTC')
            );

        abort_unless(
            $pencarianNomorPersis
                && $transaksi->status_laundry !== 'sudah_diambil'
                && $dalamLimaHari,
            403
        );
    }

    private function kasirBerhak(Transaksi $transaksi, Pengguna $pengguna): bool
    {
        return $pengguna->peran_pengguna === Pengguna::PERAN_KASIR
            && (int) $transaksi->nomor_pengguna_pembuat === (int) $pengguna->getKey();
    }

    private function awalRentangLimaHariUtc(): Carbon
    {
        return Carbon::now('Asia/Jakarta')
            ->startOfDay()
            ->subDays(4)
            ->setTimezone('UTC');
    }
}
