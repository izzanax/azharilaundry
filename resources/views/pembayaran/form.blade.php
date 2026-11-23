@extends('layouts.app')

@section('title', 'Pembayaran tunai')
@section('breadcrumb', 'Transaksi / Pembayaran')

@section('content')
    <div class="page-heading">
        <div><h1>Catat pembayaran tunai</h1><p>Pastikan uang sudah diterima sebelum mencatat pembayaran.</p></div>
        <a class="button button-secondary" href="{{ route('transaksi.selesai', $transaksi->getKey()) }}">Kembali ke transaksi</a>
    </div>
    <div class="form-layout payment-layout">
        <section class="panel">
            <div class="panel-heading"><div><h2>Informasi transaksi</h2><p>Periksa kembali tagihan sebelum menyimpan.</p></div></div>
            <dl class="summary-grid">
                <div><dt>Nomor transaksi</dt><dd>{{ $transaksi->kode_transaksi }}</dd></div>
                <div><dt>Pelanggan</dt><dd>{{ $transaksi->nama_pelanggan_saat_transaksi }}</dd></div>
                <div class="summary-total"><dt>Total tagihan</dt><dd>Rp{{ number_format($transaksi->total_tagihan_rupiah, 0, ',', '.') }}</dd></div>
            </dl>
            @if(session('hasil_pembayaran_belum_pasti'))
                <div class="alert alert-warning" role="alert"><span class="alert-mark">!</span><div>
                    <strong>Hasil pencatatan belum dapat dipastikan.</strong>
                    <p>Jangan meminta atau menerima pembayaran ulang. Pertahankan kunci pencatatan ini dan hubungi Admin untuk rekonsiliasi. Jika mencoba kembali, gunakan kunci yang sama.</p>
                    <p>Sampaikan nomor transaksi dan kunci pencatatan ini kepada Admin untuk pemeriksaan.</p>
                    <code class="mono break-all">{{ old('kunci_pencegah_pencatatan_pembayaran_ganda', $kunci) }}</code>
                </div></div>
            @endif
            <form class="payment-form" method="post" action="{{ route('pembayaran.simpan', $transaksi->getKey()) }}">
                @csrf
                <input type="hidden" name="kunci_pencegah_pencatatan_pembayaran_ganda" value="{{ old('kunci_pencegah_pencatatan_pembayaran_ganda', $kunci) }}">
                <div class="form-field"><label for="uang_diterima_rupiah">Uang tunai diterima (Rupiah)</label><input class="form-control" autofocus type="number" min="1" step="1" name="uang_diterima_rupiah" id="uang_diterima_rupiah" value="{{ old('uang_diterima_rupiah') }}" required></div>
                <p id="kembalian" class="field-hint" aria-live="polite">Kembalian akan dihitung setelah nominal dimasukkan. Nilai final dihitung server.</p>
                <button class="button" type="submit">Konfirmasi pembayaran tunai</button>
            </form>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        const masukanPembayaran = document.querySelector('#uang_diterima_rupiah');
        const tagihanPembayaran = {{ (int) $transaksi->total_tagihan_rupiah }};
        masukanPembayaran?.addEventListener('input', () => {
            const nominal = Number(masukanPembayaran.value);
            document.querySelector('#kembalian').textContent = nominal >= tagihanPembayaran
                ? 'Perkiraan kembalian: Rp' + new Intl.NumberFormat('id-ID').format(nominal - tagihanPembayaran)
                : 'Uang yang diterima belum mencukupi tagihan.';
        });
    </script>
@endpush
