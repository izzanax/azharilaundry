@extends('layouts.app')

@section('title', 'Master Layanan')
@section('breadcrumb', 'Layanan & harga')

@section('content')
    <div class="page-heading">
        <div><h1>Master layanan</h1><p>Daftar layanan dan tarif yang digunakan saat mencatat pesanan.</p></div>
        @if(auth()->user()->peran_pengguna === \App\Models\Pengguna::PERAN_ADMIN)<a class="button" href="#form-layanan">Tambah layanan</a>@endif
    </div>

    @if(auth()->user()->peran_pengguna === \App\Models\Pengguna::PERAN_ADMIN)
        <section id="form-layanan" class="panel">
            <div class="panel-heading"><div><h2>Tambah layanan</h2><p>Harga dan estimasi divalidasi kembali oleh server.</p></div></div>
            <form class="form-grid" method="post" action="{{ route('layanan.admin.simpan') }}">
                @csrf
                <div class="form-field"><label for="nama_layanan">Nama layanan</label><input id="nama_layanan" name="nama_layanan" maxlength="120" value="{{ old('nama_layanan') }}" required></div>
                <div class="form-field"><label for="tarif_per_satuan_rupiah">Tarif (Rupiah)</label><input id="tarif_per_satuan_rupiah" name="tarif_per_satuan_rupiah" type="number" min="1" step="1" value="{{ old('tarif_per_satuan_rupiah') }}" required></div>
                <div class="form-field"><label for="satuan_perhitungan">Satuan</label><select id="satuan_perhitungan" name="satuan_perhitungan" required><option value="kg" @selected(old('satuan_perhitungan', 'kg') === 'kg')>Kilogram (kg)</option><option value="pasang" @selected(old('satuan_perhitungan') === 'pasang')>Pasang</option></select></div>
                <div class="form-field"><label for="lama_pengerjaan_hari">Estimasi (hari kalender)</label><input id="lama_pengerjaan_hari" name="lama_pengerjaan_hari" type="number" min="1" max="65535" step="1" value="{{ old('lama_pengerjaan_hari') }}" required></div>
                <div class="form-actions span-full"><button class="button" type="submit">Simpan layanan</button></div>
            </form>
        </section>
    @endif

    @if($layanan->isEmpty())
        <div class="empty-state"><h2>Belum ada layanan</h2><p>Data layanan akan tampil di sini.</p></div>
    @else
        <section class="stats-grid" aria-label="Daftar layanan">
            @foreach($layanan as $item)
                <article class="card">
                    <div class="panel-heading"><div><h2>{{ $item->nama_layanan }}</h2><p>{{ $item->satuan_perhitungan === 'kg' ? 'Dihitung berdasarkan berat cucian.' : 'Dihitung per pasang.' }}</p></div><span class="status-badge">{{ $item->satuan_perhitungan }}</span></div>
                    <dl class="form-grid"><div><dt class="field-hint">Tarif</dt><dd class="cell-main">Rp{{ number_format($item->tarif_per_satuan_rupiah, 0, ',', '.') }} / {{ $item->satuan_perhitungan }}</dd></div><div><dt class="field-hint">Estimasi standar</dt><dd class="cell-main">{{ $item->lama_pengerjaan_hari }} hari kalender</dd></div></dl>
                    @if(auth()->user()->peran_pengguna === \App\Models\Pengguna::PERAN_ADMIN)
                        <details class="panel-edit"><summary>Ubah layanan</summary>
                            <form class="form-grid" method="post" action="{{ route('layanan.admin.ubah', $item) }}">
                                @csrf @method('PUT')
                                <div class="form-field span-full"><label for="nama-{{ $item->getKey() }}">Nama layanan</label><input id="nama-{{ $item->getKey() }}" name="nama_layanan" maxlength="120" value="{{ $item->nama_layanan }}" required></div>
                                <div class="form-field"><label for="tarif-{{ $item->getKey() }}">Tarif (Rupiah)</label><input id="tarif-{{ $item->getKey() }}" type="number" name="tarif_per_satuan_rupiah" min="1" step="1" value="{{ $item->tarif_per_satuan_rupiah }}" required></div>
                                <div class="form-field"><label for="satuan-{{ $item->getKey() }}">Satuan</label><select id="satuan-{{ $item->getKey() }}" name="satuan_perhitungan"><option value="kg" @selected($item->satuan_perhitungan === 'kg')>kg</option><option value="pasang" @selected($item->satuan_perhitungan === 'pasang')>pasang</option></select></div>
                                <div class="form-field"><label for="durasi-{{ $item->getKey() }}">Estimasi hari</label><input id="durasi-{{ $item->getKey() }}" type="number" name="lama_pengerjaan_hari" min="1" max="65535" step="1" value="{{ $item->lama_pengerjaan_hari }}" required></div>
                                <div class="form-actions span-full"><button class="button button-secondary" type="submit">Simpan perubahan</button></div>
                            </form>
                        </details>
                    @endif
                </article>
            @endforeach
        </section>
    @endif
@endsection
