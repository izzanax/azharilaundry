@extends('layouts.app')

@section('title', 'Transaksi Baru')
@section('breadcrumb', 'Transaksi / Transaksi baru')

@section('content')
    <div class="page-heading"><div><h1>Transaksi baru</h1><p>Masukkan data pelanggan dan pilih satu atau beberapa layanan.</p></div></div>
    <form id="form-transaksi" method="post" action="{{ route('transaksi.simpan') }}">
        @csrf
        <input type="hidden" name="kunci_pencegah_pengiriman_transaksi_ganda" value="{{ $kunciIdempotensi }}">
        <div class="form-layout">
            <div>
                <section class="panel">
                    <div class="form-section-title"><span class="step-number">01</span><div><h2>Informasi pelanggan</h2><p>Data pelanggan diikat ke transaksi ini.</p></div></div>
                    <div class="form-grid">
                        <div class="form-field"><label for="nama_pelanggan">Nama pelanggan</label><input id="nama_pelanggan" name="nama_pelanggan" value="{{ old('nama_pelanggan') }}" maxlength="150" required></div>
                        <div class="form-field"><label for="nomor_telepon">Nomor telepon</label><input id="nomor_telepon" name="nomor_telepon" type="tel" inputmode="numeric" pattern="[0-9]*" title="Nomor telepon hanya boleh berisi angka 0–9." aria-describedby="pesan-nomor-telepon" value="{{ old('nomor_telepon') }}" maxlength="30" autocomplete="tel" required><p class="field-error" id="pesan-nomor-telepon" role="alert" hidden>Nomor telepon hanya boleh berisi angka 0–9.</p></div>
                        <div class="form-field span-full"><label for="alamat_lengkap">Alamat</label><textarea id="alamat_lengkap" name="alamat_lengkap" required>{{ old('alamat_lengkap') }}</textarea></div>
                    </div>
                </section>
                <section class="panel">
                    <div class="form-section-title"><span class="step-number">02</span><div><h2>Rincian layanan</h2><p>Subtotal preview hanya membantu input; server menghitung ulang nilai final.</p></div></div>
                    <div id="rincian" class="service-lines">
                        @php
                            $rincianAwal = old('rincian', []);
                            $rincianAwal = is_array($rincianAwal) && $rincianAwal !== [] ? array_values($rincianAwal) : [[]];
                        @endphp
                        @foreach($rincianAwal as $indeks => $rincianLama)
                            @php
                                $rincianLama = is_array($rincianLama) ? $rincianLama : [];
                                $nomorLayananLama = isset($rincianLama['nomor_layanan']) && is_scalar($rincianLama['nomor_layanan']) ? (string) $rincianLama['nomor_layanan'] : '';
                                $jumlahLama = isset($rincianLama['jumlah_layanan']) && is_scalar($rincianLama['jumlah_layanan']) ? (string) $rincianLama['jumlah_layanan'] : '';
                            @endphp
                            <div class="service-line" data-baris>
                                <div class="form-field"><label for="layanan-{{ $indeks }}">Layanan</label><select id="layanan-{{ $indeks }}" name="rincian[{{ $indeks }}][nomor_layanan]" required><option value="">Pilih layanan</option>
                                    @if($nomorLayananLama !== '' && ! $layanan->contains('nomor_layanan', (int) $nomorLayananLama))
                                        <option value="{{ $nomorLayananLama }}" selected data-harga="0" data-satuan="" data-durasi="0">Layanan tidak aktif atau tidak tersedia</option>
                                    @endif
                                    @foreach($layanan as $item)
                                        <option value="{{ $item->nomor_layanan }}" data-harga="{{ $item->tarif_per_satuan_rupiah }}" data-satuan="{{ $item->satuan_perhitungan }}" data-durasi="{{ $item->lama_pengerjaan_hari }}" @selected($nomorLayananLama === (string) $item->nomor_layanan)>{{ $item->nama_layanan }}</option>
                                    @endforeach
                                </select></div>
                                <div class="form-field"><label for="jumlah-{{ $indeks }}">Jumlah</label><input id="jumlah-{{ $indeks }}" type="number" min="1" step="1" name="rincian[{{ $indeks }}][jumlah_layanan]" value="{{ $jumlahLama }}" required></div>
                                <div class="form-field"><span class="field-label">Satuan</span><span class="service-price" data-role="satuan">—</span></div>
                                <div><span class="field-label">Harga satuan</span><div class="service-price" data-role="harga">Rp0</div></div>
                                <div><span class="field-label">Subtotal</span><div class="service-subtotal" data-role="subtotal">Rp0</div></div>
                                <button class="remove-line" type="button" data-hapus aria-label="Hapus rincian layanan">−</button>
                            </div>
                        @endforeach
                    </div>
                    <div class="table-tools"><button class="button button-secondary button-small" type="button" id="tambah-rincian"><x-ui.icon name="plus" /> Tambah layanan</button></div>
                    <p class="summary-total text-right" id="total" aria-live="polite">Total: Rp0</p>
                    <p class="field-hint" id="pesan-transaksi" role="status" aria-live="polite" hidden></p>
                </section>
            </div>
            <aside>
                <section class="panel">
                    <div class="form-section-title"><span class="step-number">03</span><div><h2>Periksa pesanan</h2><p>Harga dan total final ditetapkan server.</p></div></div>
                    <div class="notice"><span class="alert-mark" aria-hidden="true">i</span><span>Estimasi awal mengikuti durasi layanan terlama dan hari kalender.</span></div>
                    <div class="field-hint">Kunci pengiriman unik telah disiapkan untuk melindungi pengiriman ulang formulir.</div>
                    <div class="form-actions"><button class="button" id="simpan-transaksi" type="submit">Simpan transaksi</button></div>
                </section>
            </aside>
        </div>
    </form>

    <dialog class="confirm-dialog transaction-confirm-dialog" id="dialog-konfirmasi-transaksi" aria-labelledby="judul-konfirmasi-transaksi" aria-describedby="keterangan-konfirmasi-transaksi">
        <h2 id="judul-konfirmasi-transaksi">Konfirmasi simpan transaksi</h2>
        <p id="keterangan-konfirmasi-transaksi">Pastikan data pelanggan, layanan, dan estimasi sudah benar.</p>
        <dl class="summary-grid">
            <div><dt>Nama pelanggan</dt><dd id="ringkasan-nama-pelanggan"></dd></div>
            <div><dt>Nomor telepon</dt><dd id="ringkasan-telepon-pelanggan"></dd></div>
            <div class="span-full"><dt>Alamat</dt><dd id="ringkasan-alamat-pelanggan"></dd></div>
            <div><dt>Estimasi penyelesaian</dt><dd id="ringkasan-estimasi"></dd></div>
        </dl>
        <h3>Rincian layanan</h3>
        <ul class="confirmation-list" id="ringkasan-layanan"></ul>
        <p class="dialog-total">Total keseluruhan: <span id="ringkasan-total"></span></p>
        <div class="modal-actions">
            <button class="button button-secondary" id="kembali-ringkasan-transaksi" type="button">Kembali Periksa</button>
            <button class="button" id="setujui-simpan-transaksi" type="button">Ya, Simpan Transaksi</button>
        </div>
    </dialog>
@endsection
