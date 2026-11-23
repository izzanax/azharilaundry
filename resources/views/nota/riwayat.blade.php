@extends('layouts.app')

@section('title', 'Riwayat nota ' . $transaksi->kode_transaksi)
@section('breadcrumb', 'Transaksi / Riwayat nota')

@section('content')
    <div class="page-heading">
        <div><h1>Riwayat penerbitan nota</h1><p>Nomor transaksi {{ $transaksi->kode_transaksi }}. Snapshot lama tetap tersimpan dan tidak ditimpa.</p></div>
        <a class="button button-secondary" href="{{ route('transaksi.detail', $transaksi->kode_transaksi) }}">Kembali ke transaksi</a>
    </div>
    <section class="panel">
        @if($penerbitan->isEmpty())
            <div class="empty-state">Belum ada nota yang diterbitkan.</div>
        @else
            <div class="table-wrap"><table class="data-table">
                <thead><tr><th>Jenis nota</th><th>Penerbitan</th><th>Tindakan</th></tr></thead>
                <tbody>
                    @foreach($penerbitan as $item)
                        <tr>
                            <td><strong>{{ $item->jenis_nota === 'lunas' ? 'Lunas' : 'Belum dibayar' }}</strong><div class="cell-sub">{{ $item->penanda_nota_salinan ? 'SALINAN' : 'ASLI' }}</div></td>
                            <td>Ke-{{ $item->nomor_terbitan }}<div class="cell-sub">{{ $item->waktu_permintaan_cetak->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</div></td>
                            <td><a class="button button-small" href="{{ route('nota.snapshot', [$transaksi->kode_transaksi, $item->getKey()]) }}">Lihat snapshot</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </section>
@endsection
