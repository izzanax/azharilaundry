@extends('layouts.app')

@section('title', 'Pemulihan Akun Kasir')
@section('breadcrumb', 'Akun / Pemulihan Kasir')

@section('content')
    <div class="page-heading"><div><h1>Pemulihan akun Kasir</h1><p>Owner hanya dapat menerbitkan kode pemulihan; pengelolaan akun lainnya tetap menjadi kewenangan Admin.</p></div></div>

    @if(session('kode_pemulihan_sekali'))
        <section class="panel alert-warning" aria-labelledby="kode-pemulihan-title">
            <h2 id="kode-pemulihan-title">Kode pemulihan hanya ditampilkan sekali</h2>
            <p>Sampaikan kode ini secara aman kepada Kasir. Kode berlaku selama 15 menit. Password baru ditetapkan oleh Kasir.</p>
            <div class="temporary-password-value"><code>{{ session('kode_pemulihan_sekali') }}</code></div>
        </section>
    @endif

    <section class="panel">
        <div class="panel-heading"><div><h2>Kasir aktif</h2><p>Verifikasi identitas Kasir secara langsung sebelum menerbitkan kode.</p></div></div>
        @if($pengguna->isEmpty())
            <div class="empty-state">Tidak ada akun Kasir aktif.</div>
        @else
            <div class="table-wrap"><table class="data-table">
                <thead><tr><th>Nama</th><th>Username</th><th>Pemulihan</th></tr></thead>
                <tbody>
                @foreach($pengguna as $akun)
                    <tr>
                        <td class="cell-main">{{ $akun->nama_lengkap }}</td>
                        <td class="mono">{{ $akun->nama_pengguna }}</td>
                        <td>
                            <form class="recovery-form" method="post" action="{{ route('owner.pemulihan-kasir.kode', $akun) }}" data-confirm data-confirm-title="Terbitkan kode pemulihan?" data-confirm-message="Kode sebelumnya akan dibatalkan. Kode baru berlaku 15 menit dan hanya ditampilkan sekali.">
                                @csrf
                                <label class="field-hint" for="alasan-{{ $akun->getKey() }}">Alasan verifikasi</label>
                                <input class="form-control" id="alasan-{{ $akun->getKey() }}" name="alasan" maxlength="2000" required>
                                <button class="button button-secondary button-small" type="submit">Buat kode pemulihan</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </section>
@endsection
