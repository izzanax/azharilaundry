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
        $q = Transaksi::query();
        if ($pengguna->peran_pengguna === Pengguna::PERAN_KASIR) {
            if ($request->query->has('nama_pelanggan') || $request->query->has('nomor_telepon') || $request->query->has('alamat')) {
                abort(422, 'Pencarian transaksi lintas Kasir hanya menerima nomor transaksi lengkap.');
            }
            $nomor = $request->validate(['nomor_transaksi' => ['nullable', 'string', 'max:40']])['nomor_transaksi'] ?? null;
            $q->where(function (Builder $query) use ($pengguna, $nomor): void {
                $query->where(function (Builder $milik) use ($pengguna): void {
                    $milik->where('nomor_pengguna_pembuat', $pengguna->getKey())
                        ->where('status_laundry', '!=', 'sudah_diambil');
                })->orWhereIn('nomor_urutan_transaksi', DB::table('riwayat_penugasan_transaksi')
                    ->select('nomor_urutan_transaksi')
                    ->where('nomor_pengguna_kasir_yang_ditugaskan', $pengguna->getKey())
                    ->where('status_penugasan', 'aktif'));
                if ($nomor !== null && $nomor !== '') {
                    $query->orWhere(function (Builder $lintas) use ($nomor): void {
                        $lintas->where('kode_transaksi', $nomor)
                            ->where('status_laundry', '!=', 'sudah_diambil')
                            ->whereBetween('waktu_transaksi', [$this->awalRentangLimaHariUtc(), now('UTC')]);
                    });
                }
            });
        } else {
            $request->validate(['nomor_transaksi' => ['nullable', 'string', 'max:40']]);
            if (($nomor = $request->query('nomor_transaksi')) !== null && $nomor !== '') {
                $q->where('kode_transaksi', $nomor);
            }
        }
        $status = $request->validate(['status_laundry' => ['nullable', 'in:'.implode(',', self::STATUS)]])['status_laundry'] ?? null;
        if ($status !== null && $status !== '') {
            $q->where('status_laundry', $status);
        }

        return view('transaksi.indeks', ['transaksi' => $q->with('pembuat')->orderByDesc('waktu_transaksi')->paginate(25)->withQueryString()]);
    }

    public function lihatDenganNomor(Request $request, string $kode): View
    {
        $transaksi = Transaksi::query()->where('kode_transaksi', $kode)->firstOrFail();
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
        abort_unless($pengguna->peran_pengguna === Pengguna::PERAN_ADMIN || $this->kasirBerhak($transaksi, $pengguna), 403);

        DB::transaction(function () use ($transaksi, $pengguna, $data): void {
            $terkunci = Transaksi::query()->whereKey($transaksi->getKey())->lockForUpdate()->firstOrFail();
            $lama = $terkunci->status_laundry;
            $baru = $data['status_laundry'];
            if (! in_array($lama, self::STATUS, true)) {
                throw ValidationException::withMessages(['status_laundry' => 'Status transaksi saat ini tidak dikenal.']);
            }
            if ($lama === $baru) {
                throw ValidationException::withMessages(['status_laundry' => 'Status transaksi tidak berubah.']);
            }
            $selisih = array_search($baru, self::STATUS, true) - array_search($lama, self::STATUS, true);
            if (($selisih < 0 || abs($selisih) > 1) && trim((string) ($data['alasan_perubahan'] ?? '')) === '') {
                throw ValidationException::withMessages(['alasan_perubahan' => 'Alasan wajib untuk perubahan mundur atau melompati urutan.']);
            }
            if ($baru === 'sudah_diambil' && $terkunci->status_pembayaran !== 'lunas') {
                throw ValidationException::withMessages(['status_laundry' => 'Pengambilan hanya dapat dicatat jika pembayaran Lunas.']);
            }

            $terkunci->status_laundry = $baru;
            if ($baru === 'sudah_diambil') {
                $terkunci->waktu_pengambilan = now('UTC');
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

        return redirect()->route('transaksi.index')->with('status', 'Status laundry berhasil diperbarui.');
    }

    public function tetapkanKasir(Request $request, Transaksi $transaksi): RedirectResponse
    {
        $data = $request->validate([
            'nomor_pengguna_kasir' => ['required', 'integer', 'exists:pengguna,nomor_pengguna'],
            'alasan_perubahan_penugasan' => ['nullable', 'string'],
        ]);
        $admin = $request->user();
        $kasir = Pengguna::query()->whereKey($data['nomor_pengguna_kasir'])
            ->where('peran_pengguna', Pengguna::PERAN_KASIR)->where('status_akun_aktif', true)->first();
        if (! $kasir) {
            throw ValidationException::withMessages(['nomor_pengguna_kasir' => 'Pilih akun Kasir yang aktif.']);
        }

        $berubah = DB::transaction(function () use ($transaksi, $kasir, $admin, $data): bool {
            $terkunci = Transaksi::query()->whereKey($transaksi->getKey())->lockForUpdate()->firstOrFail();
            $aktif = DB::table('riwayat_penugasan_transaksi')->where('nomor_urutan_transaksi', $terkunci->getKey())
                ->where('status_penugasan', 'aktif')->lockForUpdate()->first();
            if ($aktif && (int) $aktif->nomor_pengguna_kasir_yang_ditugaskan === (int) $kasir->getKey()) {
                return false;
            }
            if ($aktif) {
                DB::table('riwayat_penugasan_transaksi')->where('nomor_riwayat_penugasan', $aktif->nomor_riwayat_penugasan)->update([
                    'status_penugasan' => 'digantikan',
                    'nomor_pengguna_admin_pencabut_penugasan' => $admin->getKey(),
                    'waktu_pencabutan_penugasan' => now('UTC'),
                    'alasan_perubahan_penugasan' => $data['alasan_perubahan_penugasan'] ?? null,
                ]);
            }
            DB::table('riwayat_penugasan_transaksi')->insert([
                'nomor_urutan_transaksi' => $terkunci->getKey(),
                'nomor_pengguna_kasir_yang_ditugaskan' => $kasir->getKey(),
                'sumber_penugasan' => 'admin',
                'nomor_pengguna_admin_pemberi_penugasan' => $admin->getKey(),
                'waktu_penugasan' => now('UTC'),
                'status_penugasan' => 'aktif',
            ]);
            $terkunci->nomor_pengguna_kasir_penanggung_jawab = $kasir->getKey();
            $terkunci->save();

            return true;
        });

        return back()->with('status', $berubah ? 'Penugasan Kasir berhasil disimpan.' : 'Kasir tersebut memang sudah ditugaskan pada transaksi ini.');
    }

    public function cabutKasir(Request $request, Transaksi $transaksi): RedirectResponse
    {
        $data = $request->validate(['alasan_perubahan_penugasan' => ['nullable', 'string']]);
        $admin = $request->user();
        $dicabut = DB::transaction(function () use ($transaksi, $admin, $data): bool {
            $terkunci = Transaksi::query()->whereKey($transaksi->getKey())->lockForUpdate()->firstOrFail();
            $aktif = DB::table('riwayat_penugasan_transaksi')->where('nomor_urutan_transaksi', $terkunci->getKey())
                ->where('status_penugasan', 'aktif')->lockForUpdate()->first();
            if (! $aktif) {
                return false;
            }
            DB::table('riwayat_penugasan_transaksi')->where('nomor_riwayat_penugasan', $aktif->nomor_riwayat_penugasan)->update([
                'status_penugasan' => 'dicabut',
                'nomor_pengguna_admin_pencabut_penugasan' => $admin->getKey(),
                'waktu_pencabutan_penugasan' => now('UTC'),
                'alasan_perubahan_penugasan' => $data['alasan_perubahan_penugasan'] ?? null,
            ]);
            $terkunci->nomor_pengguna_kasir_penanggung_jawab = null;
            $terkunci->save();

            return true;
        });

        return back()->with('status', $dicabut ? 'Penugasan Kasir berhasil dicabut.' : 'Tidak ada penugasan aktif untuk dicabut.');
    }

    public function ubahEstimasi(Request $request, Transaksi $transaksi): RedirectResponse
    {
        $pengguna = $request->user();
        $admin = $pengguna->peran_pengguna === Pengguna::PERAN_ADMIN;
        abort_unless($admin || ($pengguna->peran_pengguna === Pengguna::PERAN_KASIR && (int) $transaksi->nomor_pengguna_pembuat === (int) $pengguna->getKey()), 403);
        $data = $request->validate([
            'tanggal_estimasi_selesai' => ['required', 'date_format:Y-m-d'],
            'alasan_perubahan' => [$admin ? 'required' : 'nullable', 'string'],
        ]);
        $berubah = DB::transaction(function () use ($transaksi, $pengguna, $admin, $data): bool {
            $terkunci = Transaksi::query()->whereKey($transaksi->getKey())->lockForUpdate()->firstOrFail();
            if (! $admin && $terkunci->estimasi_dikunci_pada !== null) {
                throw ValidationException::withMessages(['tanggal_estimasi_selesai' => 'Estimasi sudah dikunci dan tidak dapat diubah oleh Kasir pembuat.']);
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

        return back()->with('status', $berubah ? 'Estimasi selesai berhasil diperbarui.' : 'Tanggal estimasi tidak berubah.');
    }

    private function tampilkan(Transaksi $transaksi, Pengguna $pengguna): View
    {
        $kasirAktif = DB::table('riwayat_penugasan_transaksi')->where('nomor_urutan_transaksi', $transaksi->getKey())
            ->where('status_penugasan', 'aktif')->first();
        $riwayatStatus = DB::table('riwayat_perubahan_status_laundry')->where('nomor_urutan_transaksi', $transaksi->getKey())->orderByDesc('waktu_perubahan')->get();
        $riwayatPenugasan = DB::table('riwayat_penugasan_transaksi')->where('nomor_urutan_transaksi', $transaksi->getKey())->orderByDesc('waktu_penugasan')->get();
        $riwayatEstimasi = DB::table('riwayat_perubahan_estimasi')->where('nomor_urutan_transaksi', $transaksi->getKey())->orderByDesc('waktu_perubahan')->get();
        $nomorPengguna = collect([$transaksi->nomor_pengguna_pembuat])
            ->merge($riwayatStatus->pluck('nomor_pengguna_pengubah'))
            ->merge($riwayatPenugasan->pluck('nomor_pengguna_kasir_yang_ditugaskan'))
            ->merge($riwayatPenugasan->pluck('nomor_pengguna_admin_pemberi_penugasan'))
            ->merge($riwayatPenugasan->pluck('nomor_pengguna_admin_pencabut_penugasan'))
            ->merge($riwayatEstimasi->pluck('nomor_pengguna_pengubah'))->filter()->unique();

        return view('transaksi.selesai', [
            'transaksi' => $transaksi,
            'rincian' => DB::table('rincian_transaksi')->where('nomor_urutan_transaksi', $transaksi->getKey())->get(),
            'pembuat' => Pengguna::query()->find($transaksi->nomor_pengguna_pembuat),
            'kasirAktif' => $kasirAktif,
            'kasirAktifNama' => $kasirAktif ? Pengguna::query()->find($kasirAktif->nomor_pengguna_kasir_yang_ditugaskan)?->nama_lengkap : null,
            'riwayatStatus' => $riwayatStatus,
            'riwayatPenugasan' => $riwayatPenugasan,
            'riwayatEstimasi' => $riwayatEstimasi,
            'namaPenggunaRiwayat' => Pengguna::query()->whereIn('nomor_pengguna', $nomorPengguna)->pluck('nama_lengkap', 'nomor_pengguna'),
            'daftarKasir' => $pengguna->peran_pengguna === Pengguna::PERAN_ADMIN
                ? Pengguna::query()->where('peran_pengguna', Pengguna::PERAN_KASIR)->where('status_akun_aktif', true)->orderBy('nama_lengkap')->get() : collect(),
            'bolehUbahStatus' => $pengguna->peran_pengguna === Pengguna::PERAN_ADMIN || $this->kasirBerhak($transaksi, $pengguna),
            'bolehUbahEstimasi' => $pengguna->peran_pengguna === Pengguna::PERAN_ADMIN
                || ($pengguna->peran_pengguna === Pengguna::PERAN_KASIR && (int) $transaksi->nomor_pengguna_pembuat === (int) $pengguna->getKey() && $transaksi->estimasi_dikunci_pada === null),
            'admin' => $pengguna->peran_pengguna === Pengguna::PERAN_ADMIN,
        ]);
    }

    private function pastikanBolehMelihat(Transaksi $transaksi, Pengguna $pengguna, bool $nomorPersis = false): void
    {
        if ($pengguna->peran_pengguna !== Pengguna::PERAN_KASIR) {
            abort_unless(in_array($pengguna->peran_pengguna, [Pengguna::PERAN_ADMIN, Pengguna::PERAN_OWNER], true), 403);

            return;
        }
        if (((int) $transaksi->nomor_pengguna_pembuat === (int) $pengguna->getKey() && $transaksi->status_laundry !== 'sudah_diambil')
            || $this->kasirDitugaskan($transaksi, $pengguna)) {
            return;
        }
        abort_unless($nomorPersis && $transaksi->status_laundry !== 'sudah_diambil'
            && $transaksi->waktu_transaksi->betweenIncluded($this->awalRentangLimaHariUtc(), Carbon::now('UTC')), 403);
    }

    private function kasirBerhak(Transaksi $transaksi, Pengguna $pengguna): bool
    {
        return (int) $transaksi->nomor_pengguna_pembuat === (int) $pengguna->getKey() || $this->kasirDitugaskan($transaksi, $pengguna);
    }

    private function kasirDitugaskan(Transaksi $transaksi, Pengguna $pengguna): bool
    {
        return DB::table('riwayat_penugasan_transaksi')->where('nomor_urutan_transaksi', $transaksi->getKey())
            ->where('nomor_pengguna_kasir_yang_ditugaskan', $pengguna->getKey())->where('status_penugasan', 'aktif')->exists();
    }

    private function awalRentangLimaHariUtc(): Carbon
    {
        return Carbon::now('Asia/Jakarta')->startOfDay()->subDays(4)->setTimezone('UTC');
    }
}
