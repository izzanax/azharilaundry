@extends('layouts.app')

@section('title', 'Profil Kasir')
@section('breadcrumb', 'Akun / Profil saya')

@section('content')
    <div class="page-heading"><div><h1>Profil saya</h1><p>Kelola alamat surel dan kata sandi akun Anda.</p></div></div>
    <section class="panel">
        <div class="panel-heading"><div><h2>Informasi akun</h2><p>Nama dan username dikelola oleh Admin.</p></div></div>
        <dl class="summary-grid">
            <div><dt>Nama lengkap</dt><dd>{{ $pengguna->nama_lengkap }}</dd></div>
            <div><dt>Nama pengguna</dt><dd>{{ $pengguna->nama_pengguna }}</dd></div>
        </dl>
        <form class="form-grid" method="post" action="{{ route('kasir.profil.surel') }}">
            @csrf @method('PUT')
            <div class="form-field span-full"><label for="alamat_surel">Alamat surel (opsional)</label><input id="alamat_surel" type="email" name="alamat_surel" maxlength="100" value="{{ old('alamat_surel', $pengguna->alamat_surel) }}" autocomplete="email"><span class="field-hint">Alamat surel bersifat opsional dan dapat digunakan sebagai identitas login.</span></div>
            <div class="form-actions span-full"><button class="button button-secondary" type="submit">Simpan alamat surel</button></div>
        </form>
    </section>

    <section class="panel">
        <div class="panel-heading"><div><h2>Ubah kata sandi</h2><p>Kata sandi lama diperlukan untuk melindungi perubahan ini.</p></div></div>
        <form class="form-grid" method="post" action="{{ route('kasir.profil.kata-sandi') }}">
            @csrf @method('PUT')
            <div class="form-field span-full"><label for="kata_sandi_lama">Kata sandi lama</label><input id="kata_sandi_lama" type="password" name="kata_sandi_lama" autocomplete="current-password" required></div>
            <div class="form-field"><label for="kata_sandi_baru">Kata sandi baru (minimal 12 karakter)</label><input id="kata_sandi_baru" type="password" name="kata_sandi_baru" minlength="12" autocomplete="new-password" required></div>
            <div class="form-field"><label for="kata_sandi_baru_confirmation">Konfirmasi kata sandi baru</label><input id="kata_sandi_baru_confirmation" type="password" name="kata_sandi_baru_confirmation" minlength="12" autocomplete="new-password" required></div>
            <div class="form-actions span-full"><button class="button" type="submit">Ubah kata sandi</button></div>
        </form>
        <p class="field-hint">Perlindungan Bcrypt memiliki batas teknis sementara 72 byte.</p>
    </section>
@endsection
