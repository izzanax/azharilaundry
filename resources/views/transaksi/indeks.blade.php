@extends('layouts.app')

@section('title', 'Transaksi')
@section('breadcrumb', auth()->user()->peran_pengguna === \App\Models\Pengguna::PERAN_KASIR ? 'Transaksi saya' : 'Semua transaksi')

@section('content')
    <div class="page-heading">
        <div><h1>{{ auth()->user()->peran_pengguna === \App\Models\Pengguna::PERAN_KASIR ? 'Transaksi saya' : 'Semua transaksi' }}</h1><p>Status laundry dan pembayaran ditampilkan secara terpisah.</p></div>
        @if(auth()->user()->peran_pengguna === \App\Models\Pengguna::PERAN_KASIR)<a class="button" href="{{ route('transaksi.buat') }}"><x-ui.icon name="plus" /> Transaksi baru</a>@endif
    </div>

    <form class="panel table-tools" method="get" action="{{ route('transaksi.index') }}" aria-label="Filter transaksi">
        @if(auth()->user()->peran_pengguna === \App\Models\Pengguna::PERAN_KASIR)
            <div class="form-field search-control"><label for="nomor_transaksi">Cari transaksi dengan nomor lengkap</label><input id="nomor_transaksi" name="nomor_transaksi" value="{{ request('nomor_transaksi') }}" maxlength="40" autocomplete="off" aria-describedby="bantuan-cari"></div>
            <p id="bantuan-cari" class="field-hint">Pencarian lintas Kasir berlaku lima hari kalender Asia/Jakarta dan tidak mencakup transaksi yang sudah diambil.</p>
        @endif
        <div class="form-field"><label for="status_laundry">Status laundry</label><select id="status_laundry" name="status_laundry"><option value="">Semua status laundry</option><option value="diproses" @selected(request('status_laundry') === 'diproses')>Diproses</option><option value="siap_diambil" @selected(request('status_laundry') === 'siap_diambil')>Siap Diambil</option><option value="sudah_diambil" @selected(request('status_laundry') === 'sudah_diambil')>Sudah Diambil</option></select></div>
        <button class="button button-secondary" type="submit">Terapkan filter</button>
    </form>

    <section class="panel">
        <div class="panel-heading"><div><h2>Daftar transaksi</h2><p>{{ $transaksi->total() }} transaksi dapat ditampilkan sesuai kewenangan.</p></div></div>
        @if($transaksi->isEmpty())
            <div class="empty-state">Tidak ada transaksi yang dapat ditampilkan.</div>
        @else
            <div class="table-wrap"><table class="data-table">
                <thead><tr><th>Nomor</th><th>Pelanggan</th><th>Kasir pembuat</th><th>Tanggal transaksi</th><th>Status laundry</th><th>Pembayaran</th><th>Tindakan</th></tr></thead>
                <tbody>
                @foreach($transaksi as $item)
                    <tr>
                        <td><a class="cell-main mono" href="{{ route('transaksi.detail', $item->kode_transaksi) }}">{{ $item->kode_transaksi }}</a></td>
                        <td>{{ $item->nama_pelanggan_saat_transaksi }}</td>
                        <td>{{ $item->pembuat?->nama_lengkap ?? '—' }}</td>
                        <td>{{ $item->waktu_transaksi->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</td>
                        <td><span class="status-badge">{{ str_replace('_', ' ', ucfirst($item->status_laundry)) }}</span></td>
                        <td><span @class(['status-badge', 'status-paid' => $item->status_pembayaran === 'lunas', 'status-unpaid' => $item->status_pembayaran === 'belum_dibayar'])>{{ str_replace('_', ' ', ucfirst($item->status_pembayaran)) }}</span></td>
                        <td><a class="button button-secondary button-small" href="{{ route('transaksi.detail', $item->kode_transaksi) }}">Lihat detail</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            <div class="pagination">{{ $transaksi->links() }}</div>
        @endif
    </section>
@endsection
