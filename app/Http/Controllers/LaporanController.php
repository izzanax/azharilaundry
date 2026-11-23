<?php

namespace App\Http\Controllers;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function indeks(Request $request): View
    {
        $filter = $this->validasiFilter($request);
        $query = $this->queryLaporan($filter);
        $ringkasan = $this->queryTransaksiTerfilter($filter)
            ->selectRaw('COUNT(*) as jumlah_transaksi, COALESCE(SUM(t.total_tagihan_rupiah), 0) as total_tagihan_rupiah')
            ->first();
        $nominalPembayaranSah = $this->nominalPembayaranSah(clone $query);

        return view('laporan.index', [
            'baris' => $query->orderByDesc('t.waktu_transaksi')->orderByDesc('t.nomor_urutan_transaksi')->paginate(25)->withQueryString(),
            'layanan' => DB::table('layanan')->orderBy('nama_layanan')->get(['nomor_layanan', 'nama_layanan']),
            'filter' => $filter,
            'ringkasan' => $ringkasan,
            'nominalPembayaranSah' => $nominalPembayaranSah,
        ]);
    }

    public function csv(Request $request): StreamedResponse
    {
        $filter = $this->validasiFilter($request);
        $filename = 'laporan-transaksi-'.now('Asia/Jakarta')->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filter): void {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, [
                'Nomor Transaksi', 'Tanggal Transaksi', 'Nama Pelanggan', 'Kasir Pembuat', 'Kasir Penanggung Jawab',
                'Jumlah Rincian Layanan', 'Subtotal Layanan Sesuai Filter (Rp)', 'Total Tagihan Transaksi (Rp)',
                'Status Laundry', 'Status Pembayaran', 'Tanggal Estimasi Selesai',
            ], ',', '"', '', "\r\n");

            foreach ($this->queryLaporan($filter)->orderByDesc('t.waktu_transaksi')->orderByDesc('t.nomor_urutan_transaksi')->cursor() as $baris) {
                fputcsv($stream, [
                    $this->amankanTeksCsv($baris->kode_transaksi),
                    $this->tanggalJakarta($baris->waktu_transaksi),
                    $this->amankanTeksCsv($baris->nama_pelanggan_saat_transaksi),
                    $this->amankanTeksCsv($baris->nama_pembuat),
                    $this->amankanTeksCsv((string) ($baris->nama_penanggung_jawab ?? '')),
                    (int) $baris->jumlah_rincian_layanan,
                    (int) $baris->subtotal_layanan_terpilih,
                    (int) $baris->total_tagihan_rupiah,
                    $this->amankanTeksCsv($this->labelStatus($baris->status_laundry)),
                    $this->amankanTeksCsv($this->labelStatus($baris->status_pembayaran)),
                    Carbon::parse($baris->tanggal_estimasi_selesai)->format('Y-m-d'),
                ], ',', '"', '', "\r\n");
            }
            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validasiFilter(Request $request): array
    {
        $filter = $request->validate(
            [
                'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
                'tanggal_selesai' => [
                    'nullable',
                    'date_format:Y-m-d',
                    'after_or_equal:tanggal_mulai',
                ],
                'status_laundry' => [
                    'nullable',
                    Rule::in(['diproses', 'siap_diambil', 'sudah_diambil']),
                ],
                'status_pembayaran' => [
                    'nullable',
                    Rule::in(['belum_dibayar', 'lunas']),
                ],
                'nomor_layanan' => [
                    'nullable',
                    'integer',
                    'min:1',
                    'exists:layanan,nomor_layanan',
                ],
            ],
            [
                'tanggal_mulai.date_format' => 'Tanggal mulai harus menggunakan format yang benar.',
                'tanggal_selesai.date_format' => 'Tanggal selesai harus menggunakan format yang benar.',
                'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus pada atau setelah tanggal mulai.',
                'status_laundry.in' => 'Status laundry yang dipilih tidak valid.',
                'status_pembayaran.in' => 'Status pembayaran yang dipilih tidak valid.',
                'nomor_layanan.integer' => 'Layanan yang dipilih tidak valid.',
                'nomor_layanan.min' => 'Layanan yang dipilih tidak valid.',
                'nomor_layanan.exists' => 'Layanan yang dipilih tidak ditemukan.',
            ],
            [
                'tanggal_mulai' => 'tanggal mulai',
                'tanggal_selesai' => 'tanggal selesai',
                'status_laundry' => 'status laundry',
                'status_pembayaran' => 'status pembayaran',
                'nomor_layanan' => 'layanan',
            ]
        );

        if (! empty($filter['tanggal_mulai']) && empty($filter['tanggal_selesai'])) {
            $filter['tanggal_selesai'] = $filter['tanggal_mulai'];
        }

        return $filter;
    }

    private function queryLaporan(array $filter): Builder
    {
        $rincian = DB::table('rincian_transaksi')->select('nomor_urutan_transaksi')
            ->selectRaw('COUNT(*) as jumlah_rincian_layanan')->selectRaw('SUM(subtotal_rupiah) as subtotal_layanan_terpilih')
            ->groupBy('nomor_urutan_transaksi');
        if (! empty($filter['nomor_layanan'])) {
            $rincian->where('nomor_layanan', $filter['nomor_layanan']);
        }

        $query = DB::table('transaksi as t')
            ->join('pengguna as pembuat', 'pembuat.nomor_pengguna', '=', 't.nomor_pengguna_pembuat')
            ->leftJoin('pengguna as penanggung_jawab', 'penanggung_jawab.nomor_pengguna', '=', 't.nomor_pengguna_kasir_penanggung_jawab')
            ->leftJoinSub($rincian, 'r', 'r.nomor_urutan_transaksi', '=', 't.nomor_urutan_transaksi')
            ->select([
                't.nomor_urutan_transaksi', 't.kode_transaksi', 't.waktu_transaksi', 't.nama_pelanggan_saat_transaksi',
                't.total_tagihan_rupiah', 't.status_laundry', 't.status_pembayaran', 't.tanggal_estimasi_selesai',
                'pembuat.nama_lengkap as nama_pembuat', 'penanggung_jawab.nama_lengkap as nama_penanggung_jawab',
            ])->selectRaw('COALESCE(r.jumlah_rincian_layanan, 0) as jumlah_rincian_layanan')
            ->selectRaw('COALESCE(r.subtotal_layanan_terpilih, 0) as subtotal_layanan_terpilih');

        return $this->terapkanFilter($query, $filter);
    }

    private function queryTransaksiTerfilter(array $filter): Builder
    {
        return $this->terapkanFilter(DB::table('transaksi as t'), $filter);
    }

    private function terapkanFilter(Builder $query, array $filter): Builder
    {
        if (! empty($filter['tanggal_mulai'])) {
            $awal = Carbon::createFromFormat('!Y-m-d', $filter['tanggal_mulai'], 'Asia/Jakarta')->startOfDay()->setTimezone('UTC')->format('Y-m-d H:i:s');
            $query->where('t.waktu_transaksi', '>=', $awal);
        }
        if (! empty($filter['tanggal_selesai'])) {
            $akhir = Carbon::createFromFormat('!Y-m-d', $filter['tanggal_selesai'], 'Asia/Jakarta')->addDay()->startOfDay()->setTimezone('UTC')->format('Y-m-d H:i:s');
            $query->where('t.waktu_transaksi', '<', $akhir);
        }
        if (! empty($filter['status_laundry'])) {
            $query->where('t.status_laundry', $filter['status_laundry']);
        }
        if (! empty($filter['status_pembayaran'])) {
            $query->where('t.status_pembayaran', $filter['status_pembayaran']);
        }
        if (! empty($filter['nomor_layanan'])) {
            $query->whereExists(function (Builder $sub) use ($filter): void {
                $sub->selectRaw('1')->from('rincian_transaksi as rf')
                    ->whereColumn('rf.nomor_urutan_transaksi', 't.nomor_urutan_transaksi')
                    ->where('rf.nomor_layanan', $filter['nomor_layanan']);
            });
        }

        return $query;
    }

    private function nominalPembayaranSah(Builder $transaksi): int
    {
        return (int) DB::table('pembayaran')->where('status_catatan_pembayaran', 'sah')
            ->whereNotNull('nomor_transaksi_pembayaran_efektif')
            ->whereIn('nomor_urutan_transaksi', $transaksi->select('t.nomor_urutan_transaksi'))
            ->sum('jumlah_tagihan_dibayar_rupiah');
    }

    private function tanggalJakarta(string $utcNaive): string
    {
        return Carbon::parse($utcNaive, 'UTC')->setTimezone('Asia/Jakarta')->format('Y-m-d');
    }

    private function amankanTeksCsv(string $nilai): string
    {
        return preg_match('/^[\x00-\x20]*[=+\-@]/u', $nilai) === 1 ? "'".$nilai : $nilai;
    }

    private function labelStatus(string $status): string
    {
        return match ($status) {
            'diproses' => 'Diproses',
            'siap_diambil' => 'Siap Diambil',
            'sudah_diambil' => 'Sudah Diambil',
            'belum_dibayar' => 'Belum Dibayar',
            'lunas' => 'Lunas',
            default => $status,
        };
    }
}
