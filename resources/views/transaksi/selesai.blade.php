@extends('layouts.app')

@section('title', 'Transaksi ' . $transaksi->kode_transaksi)
@section('breadcrumb', 'Transaksi / ' . $transaksi->kode_transaksi)

@section('content')
    <div class="page-heading"><div><h1>Detail transaksi</h1><p>{{ $transaksi->kode_transaksi }}</p></div>
        <a class="button button-secondary" href="{{ route('transaksi.index') }}">Daftar transaksi</a>
    </div>
    <div class="detail-stack">
        @php($teleponDitampilkan = auth()->user()->peran_pengguna === \App\Models\Pengguna::PERAN_KASIR ? $transaksi->nomor_telepon_pelanggan_saat_transaksi : '••••••••')
        @if(session('status'))<p role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-emerald-900">{{ session('status') }}</p>@endif
        @if($errors->any())<div role="alert" class="rounded-lg border border-red-300 bg-red-50 p-3 text-red-900"><p class="font-semibold">Periksa kembali perubahan.</p><ul class="mt-2 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div><p class="text-sm font-medium uppercase tracking-wide text-slate-500">Detail transaksi</p><h1 class="mt-1 text-2xl font-semibold">{{ $transaksi->kode_transaksi }}</h1></div>
                @if(auth()->user()->peran_pengguna === \App\Models\Pengguna::PERAN_KASIR && $bolehUbahStatus && $transaksi->status_pembayaran === 'belum_dibayar')
                    <a class="transaksi-detail-primary-action rounded-lg bg-blue-700 px-4 py-2.5 font-semibold text-white" href="{{ route('pembayaran.form', $transaksi) }}">Catat pembayaran tunai</a>
                @endif
            </div>
            <dl class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div><dt class="text-sm text-slate-500">Pelanggan</dt><dd class="mt-1 font-medium">{{ $transaksi->nama_pelanggan_saat_transaksi }}</dd></div>
                <div><dt class="text-sm text-slate-500">Nomor telepon</dt><dd class="mt-1">{{ $teleponDitampilkan }}</dd></div>
                <div><dt class="text-sm text-slate-500">Alamat</dt><dd class="mt-1">{{ $transaksi->alamat_pelanggan_saat_transaksi }}</dd></div>
                <div><dt class="text-sm text-slate-500">Waktu transaksi</dt><dd class="mt-1">{{ $transaksi->waktu_transaksi->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</dd></div>
                <div><dt class="text-sm text-slate-500">Status laundry</dt><dd class="mt-1 font-semibold">{{ str_replace('_', ' ', ucfirst($transaksi->status_laundry)) }}</dd></div>
                <div><dt class="text-sm text-slate-500">Status pembayaran</dt><dd class="mt-1 font-semibold">{{ str_replace('_', ' ', ucfirst($transaksi->status_pembayaran)) }}</dd></div>
                <div><dt class="text-sm text-slate-500">Estimasi selesai</dt><dd class="mt-1">{{ $transaksi->tanggal_estimasi_selesai->format('d-m-Y') }}</dd></div>
                <div><dt class="text-sm text-slate-500">Kasir pembuat</dt><dd class="mt-1">{{ $pembuat?->nama_lengkap ?? '—' }}</dd></div>
                <div><dt class="text-sm text-slate-500">Kasir ditugaskan</dt><dd class="mt-1">{{ $kasirAktifNama ?? 'Belum ada penugasan aktif' }}</dd></div>
                <div><dt class="text-sm text-slate-500">Total tagihan</dt><dd class="mt-1 font-semibold">Rp{{ number_format($transaksi->total_tagihan_rupiah, 0, ',', '.') }}</dd></div>
            </dl>
            @if($transaksi->status_laundry === 'sudah_diambil' && $transaksi->status_pembayaran === 'belum_dibayar')
                <p class="mt-5 rounded-lg border border-amber-300 bg-amber-50 p-3 text-amber-950">Status transaksi menunjukkan Sudah Diambil dan Belum Dibayar. Kondisi ini dapat berasal dari koreksi pencatatan G1-D3; transaksi ini bukan antrean pengambilan normal.</p>
            @endif
            <div class="mt-6 border-t pt-5">
                <h2 class="text-lg font-semibold">Rincian layanan</h2>
                <ul class="mt-3 divide-y divide-slate-200">
                    @foreach($rincian as $item)
                        <li class="flex flex-wrap justify-between gap-2 py-3"><span>{{ $item->nama_layanan_saat_transaksi }} · {{ $item->jumlah_layanan }} {{ $item->satuan_saat_transaksi }} × Rp{{ number_format($item->tarif_satuan_saat_transaksi_rupiah, 0, ',', '.') }}</span><strong>Rp{{ number_format($item->subtotal_rupiah, 0, ',', '.') }}</strong></li>
                    @endforeach
                </ul>
            </div>
        </section>

        @if($admin || $bolehUbahStatus || auth()->user()->peran_pengguna === \App\Models\Pengguna::PERAN_OWNER)
            <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold">Nota dan pencetakan</h2>
                <p class="mt-1 text-sm text-slate-600">Pratinjau tidak menyimpan penerbitan atau mengunci estimasi. Permintaan cetak akan menyimpan snapshot lebih dahulu.</p>
                <div class="mt-4 flex flex-wrap gap-3">
                    @if($admin || $bolehUbahStatus)
                        <a class="transaksi-detail-primary-action rounded-lg bg-blue-700 px-4 py-2.5 font-semibold text-white" href="{{ route('nota.preview', $transaksi->kode_transaksi) }}">Pratinjau nota</a>
                    @endif
                    <a class="rounded-lg border border-blue-700 px-4 py-2.5 font-semibold text-blue-800" href="{{ route('nota.riwayat', $transaksi->kode_transaksi) }}">Riwayat nota</a>
                </div>
            </section>
        @endif

        @if($bolehUbahStatus)
            <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold">Perubahan status laundry</h2>
                <p class="mt-1 text-sm text-slate-600">Perubahan satu langkah maju tidak memerlukan alasan. Perubahan mundur atau melompati urutan wajib disertai alasan.</p>
                <form class="mt-4 flex flex-wrap items-end gap-3" method="post" action="{{ route('transaksi.status', $transaksi) }}">
                    @csrf @method('PATCH')
                    <label class="min-w-52 text-sm font-medium">Status baru<select class="mt-1 w-full rounded border border-slate-300 p-2" name="status_laundry" required>@foreach(['diproses' => 'Diproses', 'siap_diambil' => 'Siap Diambil', 'sudah_diambil' => 'Sudah Diambil'] as $value => $label)<option value="{{ $value }}" @selected(old('status_laundry', $transaksi->status_laundry) === $value)>{{ $label }}</option>@endforeach</select></label>
                    <label class="min-w-56 flex-1 text-sm font-medium">Alasan bila diperlukan<input class="mt-1 w-full rounded border border-slate-300 p-2" name="alasan_perubahan" value="{{ old('alasan_perubahan') }}"></label>
                    <button class="rounded bg-blue-700 px-4 py-2 font-semibold text-white" type="submit">Simpan status</button>
                </form>
            </section>
        @endif

        @if($bolehUbahEstimasi)
            <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold">Perbarui estimasi selesai</h2>
                <form class="mt-4 flex flex-wrap items-end gap-3" method="post" action="{{ route('transaksi.estimasi', $transaksi) }}">
                    @csrf @method('PATCH')
                    <label class="text-sm font-medium">Tanggal estimasi baru<input class="mt-1 block rounded border border-slate-300 p-2" type="date" name="tanggal_estimasi_selesai" value="{{ old('tanggal_estimasi_selesai', $transaksi->tanggal_estimasi_selesai->format('Y-m-d')) }}" required></label>
                    @if($admin)<label class="min-w-56 flex-1 text-sm font-medium">Alasan perubahan<input class="mt-1 w-full rounded border border-slate-300 p-2" name="alasan_perubahan" value="{{ old('alasan_perubahan') }}" required></label>@endif
                    <button class="rounded bg-blue-700 px-4 py-2 font-semibold text-white" type="submit">Simpan estimasi</button>
                </form>
            </section>
        @endif

        @if($admin)
            <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold">Penugasan Kasir</h2>
                <p class="mt-1 text-sm text-slate-600">Penugasan tetap aktif sampai Admin mengganti atau mencabutnya. Tidak ada masa kedaluwarsa otomatis.</p>
                <form class="mt-4 flex flex-wrap items-end gap-3" method="post" action="{{ route('admin.transaksi.penugasan.tetapkan', $transaksi) }}">
                    @csrf @method('PUT')
                    <label class="min-w-56 flex-1 text-sm font-medium">Kasir aktif<select class="mt-1 w-full rounded border border-slate-300 p-2" name="nomor_pengguna_kasir" required><option value="">Pilih Kasir</option>@foreach($daftarKasir as $akun)<option value="{{ $akun->getKey() }}" @selected($kasirAktif && (int) $kasirAktif->nomor_pengguna_kasir_yang_ditugaskan === (int) $akun->getKey())>{{ $akun->nama_lengkap }}</option>@endforeach</select></label>
                    <label class="min-w-56 flex-1 text-sm font-medium">Alasan penggantian (opsional)<input class="mt-1 w-full rounded border border-slate-300 p-2" name="alasan_perubahan_penugasan"></label>
                    <button class="rounded bg-blue-700 px-4 py-2 font-semibold text-white" type="submit">Tetapkan / ganti Kasir</button>
                </form>
                @if($kasirAktif)
                    <form class="mt-3" method="post" action="{{ route('admin.transaksi.penugasan.cabut', $transaksi) }}">
                        @csrf @method('DELETE')<label class="mr-3 text-sm">Alasan pencabutan (opsional)<input class="ml-2 rounded border border-slate-300 p-2" name="alasan_perubahan_penugasan"></label><button class="rounded border border-red-300 px-4 py-2 font-semibold text-red-800" type="submit">Cabut penugasan</button>
                    </form>
                @endif
            </section>
        @endif

        <section class="grid gap-6 lg:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm"><h2 class="text-lg font-semibold">Riwayat status</h2><ol class="mt-4 space-y-4">@forelse($riwayatStatus as $item)<li class="border-l-2 border-blue-300 pl-3"><p class="font-medium">{{ $item->status_sebelumnya ? ['diproses' => 'Diproses', 'siap_diambil' => 'Siap Diambil', 'sudah_diambil' => 'Sudah Diambil'][$item->status_sebelumnya] : 'Transaksi dibuat' }} → {{ ['diproses' => 'Diproses', 'siap_diambil' => 'Siap Diambil', 'sudah_diambil' => 'Sudah Diambil'][$item->status_sesudahnya] ?? $item->status_sesudahnya }}</p><p class="text-sm text-slate-600">{{ $namaPenggunaRiwayat[$item->nomor_pengguna_pengubah] ?? 'Pengguna' }} · {{ \Illuminate\Support\Carbon::parse($item->waktu_perubahan, 'UTC')->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</p>@if($item->alasan_perubahan)<p class="mt-1 text-sm">{{ $item->alasan_perubahan }}</p>@endif</li>@empty<li class="text-sm text-slate-600">Belum ada perubahan status.</li>@endforelse</ol></div>
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm"><h2 class="text-lg font-semibold">Riwayat penugasan</h2><ol class="mt-4 space-y-4">@forelse($riwayatPenugasan as $item)<li class="border-l-2 border-violet-300 pl-3"><p class="font-medium">{{ $namaPenggunaRiwayat[$item->nomor_pengguna_kasir_yang_ditugaskan] ?? 'Kasir' }} · {{ ucfirst($item->status_penugasan) }}</p><p class="text-sm text-slate-600">Ditetapkan {{ \Illuminate\Support\Carbon::parse($item->waktu_penugasan, 'UTC')->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB oleh {{ $namaPenggunaRiwayat[$item->nomor_pengguna_admin_pemberi_penugasan] ?? 'Admin' }}</p>@if($item->waktu_pencabutan_penugasan)<p class="text-sm text-slate-600">Ditutup {{ \Illuminate\Support\Carbon::parse($item->waktu_pencabutan_penugasan, 'UTC')->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</p>@endif @if($item->alasan_perubahan_penugasan)<p class="mt-1 text-sm">{{ $item->alasan_perubahan_penugasan }}</p>@endif</li>@empty<li class="text-sm text-slate-600">Belum ada penugasan.</li>@endforelse</ol></div>
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm"><h2 class="text-lg font-semibold">Riwayat estimasi</h2><ol class="mt-4 space-y-4">@forelse($riwayatEstimasi as $item)<li class="border-l-2 border-amber-300 pl-3"><p class="font-medium">{{ $item->tanggal_estimasi_sebelumnya ?? 'Belum ditetapkan' }} → {{ $item->tanggal_estimasi_baru }}</p><p class="text-sm text-slate-600">{{ $namaPenggunaRiwayat[$item->nomor_pengguna_pengubah] ?? 'Pengguna' }} · {{ \Illuminate\Support\Carbon::parse($item->waktu_perubahan, 'UTC')->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</p>@if($item->alasan_perubahan)<p class="mt-1 text-sm">{{ $item->alasan_perubahan }}</p>@endif</li>@empty<li class="text-sm text-slate-600">Belum ada perubahan estimasi.</li>@endforelse</ol></div>
        </section>
        @if(auth()->user()->peran_pengguna === \App\Models\Pengguna::PERAN_KASIR && $transaksi->nomor_pengguna_pembuat !== auth()->id() && ! $kasirAktif)
            <p class="rounded-lg border border-slate-200 bg-white p-4 text-sm text-slate-600">Anda hanya memiliki akses lihat untuk hasil pencarian nomor transaksi ini.</p>
        @endif
    </div>
@endsection
