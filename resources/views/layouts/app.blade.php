<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>@yield('title', 'Dashboard') — Azharilaundry</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="app-page">
    @php($penggunaAktif = auth()->user())
    <div class="app-shell">
        <aside class="sidebar" id="sidebar" aria-label="Navigasi aplikasi">
            <a class="brand-mark sidebar-brand" href="{{ route('beranda') }}">
                <span class="brand-symbol" aria-hidden="true">AZ</span><span>Azharilaundry</span>
            </a>
            <p class="nav-label">Menu utama</p>
            <nav class="nav-list" aria-label="Menu utama">
                <a href="{{ route('beranda') }}" @class(['nav-item', 'active' => request()->routeIs('beranda')]) @if(request()->routeIs('beranda')) aria-current="page" @endif>
                    <span class="nav-icon"><x-ui.icon name="grid" /></span><span>Dashboard</span>
                </a>
                <a href="{{ route('transaksi.index') }}" @class(['nav-item', 'active' => request()->routeIs('transaksi.index', 'transaksi.detail', 'transaksi.selesai')]) @if(request()->routeIs('transaksi.index', 'transaksi.detail', 'transaksi.selesai')) aria-current="page" @endif>
                    <span class="nav-icon"><x-ui.icon name="list" /></span><span>{{ $penggunaAktif->peran_pengguna === \App\Models\Pengguna::PERAN_KASIR ? 'Transaksi saya' : 'Semua transaksi' }}</span>
                </a>
                @if($penggunaAktif->peran_pengguna === \App\Models\Pengguna::PERAN_KASIR)
                    <a href="{{ route('transaksi.buat') }}" @class(['nav-item', 'active' => request()->routeIs('transaksi.buat')]) @if(request()->routeIs('transaksi.buat')) aria-current="page" @endif>
                        <span class="nav-icon"><x-ui.icon name="plus" /></span><span>Transaksi baru</span>
                    </a>
                    <a href="{{ route('kasir.profil') }}" @class(['nav-item', 'active' => request()->routeIs('kasir.profil*')]) @if(request()->routeIs('kasir.profil*')) aria-current="page" @endif>
                        <span class="nav-icon"><x-ui.icon name="users" /></span><span>Profil saya</span>
                    </a>
                @endif
                <a href="{{ route('layanan.index') }}" @class(['nav-item', 'active' => request()->routeIs('layanan.index')]) @if(request()->routeIs('layanan.index')) aria-current="page" @endif>
                    <span class="nav-icon"><x-ui.icon name="service" /></span><span>Layanan &amp; harga</span>
                </a>
                @if($penggunaAktif->peran_pengguna === \App\Models\Pengguna::PERAN_ADMIN)
                    <a href="{{ route('admin.pengguna.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.pengguna.*')]) @if(request()->routeIs('admin.pengguna.*')) aria-current="page" @endif>
                        <span class="nav-icon"><x-ui.icon name="users" /></span><span>Akun Kasir</span>
                    </a>
                @endif
                @if($penggunaAktif->peran_pengguna === \App\Models\Pengguna::PERAN_OWNER)
                    <a href="{{ route('owner.pemulihan-kasir.index') }}" @class(['nav-item', 'active' => request()->routeIs('owner.pemulihan-kasir.*')]) @if(request()->routeIs('owner.pemulihan-kasir.*')) aria-current="page" @endif>
                        <span class="nav-icon"><x-ui.icon name="users" /></span><span>Pemulihan akun Kasir</span>
                    </a>
                @endif
                @if(in_array($penggunaAktif->peran_pengguna, [\App\Models\Pengguna::PERAN_ADMIN, \App\Models\Pengguna::PERAN_OWNER], true))
                    <a href="{{ route('laporan.index') }}" @class(['nav-item', 'active' => request()->routeIs('laporan.*')]) @if(request()->routeIs('laporan.*')) aria-current="page" @endif>
                        <span class="nav-icon"><x-ui.icon name="report" /></span><span>Laporan</span>
                    </a>
                @endif
            </nav>
            <div class="sidebar-bottom">
                <div class="user-mini">
                    <span class="avatar" aria-hidden="true">{{ strtoupper(\Illuminate\Support\Str::substr($penggunaAktif->nama_lengkap, 0, 1)) }}</span>
                    <span class="user-details"><strong>{{ $penggunaAktif->nama_lengkap }}</strong><span>{{ ucfirst($penggunaAktif->peran_pengguna) }}</span></span>
                </div>
                <p class="sidebar-note">Satu outlet · Operasional internal</p>
                <form method="post" action="{{ route('keluar') }}">@csrf
                    <button class="nav-item nav-logout" type="submit"><span class="nav-icon"><x-ui.icon name="logout" /></span><span>Keluar</span></button>
                </form>
            </div>
        </aside>
        <button class="mobile-overlay" id="mobileOverlay" type="button" aria-label="Tutup menu" tabindex="-1"></button>
        <div class="main-area">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="mobile-menu" id="mobileMenu" type="button" aria-label="Buka menu" aria-controls="sidebar" aria-expanded="false"><x-ui.icon name="menu" /></button>
                    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="{{ route('beranda') }}">Beranda</a><span aria-hidden="true">/</span><span>@yield('breadcrumb', 'Dashboard')</span></nav>
                </div>
                <div class="topbar-right"><time class="today" datetime="{{ now('Asia/Jakarta')->toDateString() }}">{{ now('Asia/Jakarta')->format('d-m-Y') }} WIB</time><span class="role-pill">{{ ucfirst($penggunaAktif->peran_pengguna) }}</span></div>
            </header>
            <main class="page-wrap" id="konten-utama">
                @if(session('status'))<div class="alert alert-success" role="status"><span class="alert-mark" aria-hidden="true">✓</span><span>{{ session('status') }}</span></div>@endif
                @if($errors->any())
                    <div class="alert alert-error" role="alert" tabindex="-1"><span class="alert-mark" aria-hidden="true">!</span><div><strong>Periksa kembali data yang dimasukkan.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
    <dialog class="confirm-dialog" id="confirm-dialog" aria-labelledby="confirm-dialog-title" aria-describedby="confirm-dialog-message">
        <h2 id="confirm-dialog-title">Konfirmasi tindakan</h2>
        <p id="confirm-dialog-message"></p>
        <div class="modal-actions">
            <button class="button button-secondary" type="button" data-confirm-cancel>Kembali</button>
            <button class="button button-danger" type="button" data-confirm-accept>Lanjutkan</button>
        </div>
    </dialog>
    @stack('scripts')
</body>
</html>
