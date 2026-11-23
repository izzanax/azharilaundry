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
                        <div class="form-field"><label for="nomor_telepon">Nomor telepon</label><input id="nomor_telepon" name="nomor_telepon" value="{{ old('nomor_telepon') }}" maxlength="30" autocomplete="tel" required></div>
                        <div class="form-field span-full"><label for="alamat_lengkap">Alamat</label><textarea id="alamat_lengkap" name="alamat_lengkap" required>{{ old('alamat_lengkap') }}</textarea></div>
                    </div>
                </section>
                <section class="panel">
                    <div class="form-section-title"><span class="step-number">02</span><div><h2>Rincian layanan</h2><p>Subtotal preview hanya membantu input; server menghitung ulang nilai final.</p></div></div>
                    <div id="rincian" class="service-lines">
                        <div class="service-line" data-baris>
                            <div class="form-field"><label for="layanan-0">Layanan</label><select id="layanan-0" name="rincian[0][nomor_layanan]" required><option value="">Pilih layanan</option>@foreach($layanan as $item)<option value="{{ $item->nomor_layanan }}" data-harga="{{ $item->tarif_per_satuan_rupiah }}" data-satuan="{{ $item->satuan_perhitungan }}" @selected((string) old('rincian.0.nomor_layanan') === (string) $item->nomor_layanan)>{{ $item->nama_layanan }}</option>@endforeach</select></div>
                            <div class="form-field"><label for="jumlah-0">Jumlah</label><input id="jumlah-0" type="number" min="1" step="1" name="rincian[0][jumlah_layanan]" value="{{ old('rincian.0.jumlah_layanan') }}" required></div>
                            <div class="form-field"><span class="field-label">Satuan</span><span class="service-price" data-role="satuan">—</span></div>
                            <div><span class="field-label">Harga satuan</span><div class="service-price" data-role="harga">Rp0</div></div>
                            <div><span class="field-label">Subtotal</span><div class="service-subtotal" data-role="subtotal">Rp0</div></div>
                            <button class="remove-line" type="button" data-hapus aria-label="Hapus rincian layanan">−</button>
                        </div>
                    </div>
                    <div class="table-tools"><button class="button button-secondary button-small" type="button" id="tambah-rincian"><x-ui.icon name="plus" /> Tambah layanan</button></div>
                    <p class="summary-total text-right" id="total" aria-live="polite">Total: Rp0</p>
                </section>
            </div>
            <aside>
                <section class="panel">
                    <div class="form-section-title"><span class="step-number">03</span><div><h2>Periksa pesanan</h2><p>Harga dan total final ditetapkan server.</p></div></div>
                    <div class="notice"><span class="alert-mark" aria-hidden="true">i</span><span>Estimasi awal mengikuti durasi layanan terlama dan hari kalender.</span></div>
                    <div class="field-hint">Kunci pengiriman unik telah disiapkan untuk melindungi pengiriman ulang formulir.</div>
                    <div class="form-actions"><button class="button" type="submit">Simpan transaksi</button></div>
                </section>
            </aside>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(() => {
    const daftar = document.querySelector('#rincian');
    const format = (nilai) => `Rp${new Intl.NumberFormat('id-ID').format(nilai)}`;
    let urutan = 1;

    const hitung = () => {
        let total = 0;
        daftar.querySelectorAll('[data-baris]').forEach((baris) => {
            const pilih = baris.querySelector('select');
            const opsi = pilih.selectedOptions[0];
            const jumlah = Number(baris.querySelector('input').value || 0);
            const harga = Number(opsi?.dataset.harga || 0);
            const subtotal = harga * jumlah;
            total += subtotal;
            baris.querySelector('[data-role="harga"]').textContent = format(harga);
            baris.querySelector('[data-role="satuan"]').textContent = opsi?.dataset.satuan || '—';
            baris.querySelector('[data-role="subtotal"]').textContent = format(subtotal);
        });
        document.querySelector('#total').textContent = `Total preview: ${format(total)}`;
    };

    const pasang = (baris, indeks) => {
        baris.querySelectorAll('[name]').forEach((elemen) => {
            elemen.name = elemen.name.replace(/rincian\[\d+\]/, `rincian[${indeks}]`);
        });
        baris.querySelectorAll('[id]').forEach((elemen) => {
            elemen.id = elemen.id.replace(/-\d+$/, `-${indeks}`);
        });
        const pilih = baris.querySelector('select');
        const jumlah = baris.querySelector('input');
        pilih.addEventListener('change', hitung);
        jumlah.addEventListener('input', hitung);
        baris.querySelector('[data-hapus]').addEventListener('click', () => {
            if (daftar.querySelectorAll('[data-baris]').length > 1) {
                baris.remove();
                hitung();
            }
        });
    };

    const awal = daftar.querySelector('[data-baris]');
    pasang(awal, 0);
    document.querySelector('#tambah-rincian').addEventListener('click', () => {
        const baris = awal.cloneNode(true);
        baris.querySelector('select').value = '';
        baris.querySelector('input').value = '';
        daftar.append(baris);
        pasang(baris, urutan++);
        hitung();
        baris.querySelector('select').focus();
    });
    hitung();
})();
</script>
@endpush
