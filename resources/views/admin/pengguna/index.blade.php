@extends('layouts.app')

@section('title', 'Akun Kasir')
@section('breadcrumb', 'Pengelolaan / Akun Kasir')

@section('content')
    <div class="page-heading"><div><h1>Akun Kasir</h1><p>Kelola akses akun operasional. Alamat surel tidak ditampilkan pada daftar.</p></div></div>

    @if(session('kode_pemulihan_sekali'))
        <section class="panel alert-warning" aria-labelledby="kode-pemulihan-title">
            <h2 id="kode-pemulihan-title">Kode pemulihan hanya ditampilkan sekali</h2>
            <p>Sampaikan kode ini secara aman kepada Kasir. Kode berlaku selama 15 menit; penerbit tidak dapat melihat kata sandi baru yang dibuat Kasir.</p>
            <div class="temporary-password-value"><code>{{ session('kode_pemulihan_sekali') }}</code></div>
        </section>
    @endif

    <section class="panel">
        <div class="panel-heading"><div><h2>Buat akun Kasir</h2><p>Tentukan password dan sampaikan langsung kepada pemilik akun.</p></div></div>
        <form class="form-grid" method="post" action="{{ route('admin.pengguna.simpan') }}">
            @csrf
            <div class="form-field"><label for="nama_lengkap">Nama lengkap</label><input id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap') }}" maxlength="150" required></div>
            <div class="form-field"><label for="nama_pengguna">Nama pengguna</label><input id="nama_pengguna" name="nama_pengguna" value="{{ old('nama_pengguna') }}" maxlength="80" autocomplete="username" required></div>
            <input type="hidden" name="peran_pengguna" value="kasir">
            <div class="form-field span-full"><label for="alamat_surel">Alamat surel (opsional)</label><input id="alamat_surel" type="email" name="alamat_surel" value="{{ old('alamat_surel') }}" maxlength="100" autocomplete="email"></div>
            <div class="form-field"><label for="password">Password (minimal 12 karakter)</label><input id="password" type="password" name="password" minlength="12" autocomplete="new-password" required></div>
            <div class="form-field"><label for="password_confirmation">Konfirmasi password</label><input id="password_confirmation" type="password" name="password_confirmation" minlength="12" autocomplete="new-password" required></div>
            <div class="form-actions span-full"><button class="button" type="submit">Buat akun Kasir</button></div>
        </form>
    </section>

    <section class="panel">
        <div class="panel-heading"><div><h2>Daftar akun Kasir</h2><p>Pemulihan kata sandi Kasir dilakukan melalui kode sekali pakai yang diterbitkan Admin atau Owner yang berwenang.</p></div></div>
        @if($pengguna->isEmpty())
            <div class="empty-state">Belum ada akun Kasir untuk ditampilkan.</div>
        @else
            <div class="table-wrap"><table class="data-table">
                <thead><tr><th>Nama</th><th>Username</th><th>Status keaktifan</th><th>Pemulihan</th><th>Tindakan</th></tr></thead>
                <tbody>
                @foreach($pengguna as $akun)
                    @php($memilikiRiwayat = in_array((int) $akun->getKey(), $akunDenganRiwayat, true))
                    <tr>
                        <td class="cell-main">{{ $akun->nama_lengkap }}</td>
                        <td class="mono">{{ $akun->nama_pengguna }}</td>
                        <td>
                            <span @class(['status-badge', 'status-active' => $akun->status_akun_aktif, 'status-inactive' => ! $akun->status_akun_aktif])>{{ $akun->status_akun_aktif ? 'Aktif' : 'Nonaktif' }}</span>
                            <form class="inline-action" method="post" action="{{ route('admin.pengguna.status', $akun) }}" data-confirm data-confirm-title="{{ $akun->status_akun_aktif ? 'Nonaktifkan akun Kasir?' : 'Aktifkan akun Kasir?' }}" data-confirm-message="Anda akan {{ $akun->status_akun_aktif ? 'menonaktifkan' : 'mengaktifkan' }} akun {{ $akun->nama_pengguna }}.">
                                @csrf @method('PATCH')<input type="hidden" name="status_akun_aktif" value="{{ $akun->status_akun_aktif ? '0' : '1' }}">
                                <button class="text-link" type="submit">{{ $akun->status_akun_aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                        </td>
                        <td>
                            @if($akun->status_akun_aktif)
                                <form class="recovery-form" method="post" action="{{ route('admin.pengguna.kode', $akun) }}" data-confirm data-confirm-title="Terbitkan kode pemulihan?" data-confirm-message="Kode sebelumnya akan dibatalkan. Kode baru berlaku 15 menit dan hanya ditampilkan sekali.">
                                    @csrf
                                    <label class="field-hint" for="alasan-{{ $akun->getKey() }}">Alasan verifikasi</label>
                                    <input class="form-control" id="alasan-{{ $akun->getKey() }}" name="alasan" maxlength="2000" required>
                                    <button class="button button-secondary button-small" type="submit">Buat kode pemulihan</button>
                                </form>
                            @else
                                <span class="field-hint">Aktifkan akun sebelum menerbitkan kode pemulihan.</span>
                            @endif
                        </td>
                        <td><div class="account-actions">
                            <a class="button button-secondary button-small" href="{{ route('admin.pengguna.show', $akun) }}">Detail</a>
                            <a class="button button-secondary button-small" href="{{ route('admin.pengguna.edit', $akun) }}">Edit</a>
                            @if($memilikiRiwayat)
                                <span class="field-hint">Tidak dapat dihapus: memiliki riwayat</span>
                            @else
                                <form method="post" action="{{ route('admin.pengguna.hapus', $akun) }}" data-confirm data-confirm-title="Hapus akun Kasir?" data-confirm-message="Akun {{ $akun->nama_pengguna }} hanya dapat dihapus jika tidak memiliki riwayat atau keterkaitan operasional.">
                                    @csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button>
                                </form>
                            @endif
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            <div class="pagination">{{ $pengguna->links() }}</div>
        @endif
    </section>
@endsection

