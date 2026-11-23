<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota {{ $dataNota['kode_transaksi'] }} — Azharilaundry</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #eef2f7; color: #111827; font-family: Arial, sans-serif; }
        .screen-tools { display: flex; justify-content: center; gap: .75rem; padding: 1rem; }
        .screen-tools a, .screen-tools button { border: 0; border-radius: .4rem; background: #1d4ed8; color: #fff; cursor: pointer; font: 600 14px Arial, sans-serif; padding: .65rem 1rem; text-decoration: none; }
        .screen-tools .secondary { background: #fff; border: 1px solid #cbd5e1; color: #1e293b; }
        .paper { background: #fff; margin: 0 auto 1.5rem; max-width: calc(100vw - 2rem); padding: 5mm 4mm; width: 80mm; }
        .paper, .paper * { overflow-wrap: anywhere; }
        .center { text-align: center; }
        .business { font-size: 18px; font-weight: 700; letter-spacing: .02em; margin: 0; }
        .subtitle { font-size: 11px; margin: .25rem 0; }
        .rule { border: 0; border-top: 1px dashed #111827; margin: 3mm 0; }
        .title { font-size: 15px; font-weight: 700; margin: 2mm 0; }
        .badge { border: 1px solid #111827; display: inline-block; font-size: 11px; font-weight: 700; letter-spacing: .08em; margin: 1mm 0; padding: 1.5mm 3mm; }
        .meta { display: grid; font-size: 11px; gap: 1mm; grid-template-columns: 1fr auto; }
        .meta strong { text-align: right; }
        table { border-collapse: collapse; font-size: 11px; table-layout: fixed; width: 100%; }
        th, td { padding: 1.5mm 0; vertical-align: top; }
        th { border-bottom: 1px solid #111827; text-align: left; }
        .item-name { font-weight: 700; }
        .numeric { overflow-wrap: anywhere; text-align: right; word-break: break-word; }
        th:first-child, td:first-child { width: 68%; }
        th:last-child, td:last-child { width: 32%; }
        .total { font-size: 14px; font-weight: 700; }
        .payment { font-size: 11px; }
        .footer { font-size: 10px; margin-top: 4mm; }
        @page { size: 80mm auto; margin: 2mm; }
        @media print {
            body { background: #fff; margin: 0; }
            .screen-tools { display: none !important; }
            .paper { margin: 0; max-width: none; padding: 2mm; width: 76mm; }
            * { color: #000 !important; box-shadow: none !important; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
        }
    </style>
</head>
<body>
    <nav class="screen-tools" aria-label="Tindakan nota">
        <a class="secondary" href="{{ route('nota.riwayat', $kodeTransaksi) }}">Riwayat penerbitan</a>
        @if($pratinjau && $bolehMenerbitkan)
            <form method="post" action="{{ route('nota.terbitkan', $kodeTransaksi) }}">
                @csrf
                <input type="hidden" name="jenis_nota" value="{{ $jenis }}">
                <button type="submit">Terbitkan dan cetak {{ $salinan ? 'salinan' : 'nota asli' }}</button>
            </form>
        @elseif($penerbitan && $bolehMenerbitkan)
            <form method="post" action="{{ route('nota.terbitkan', $kodeTransaksi) }}">
                @csrf
                <input type="hidden" name="jenis_nota" value="{{ $jenis }}">
                <button type="submit">Terbitkan dan cetak salinan</button>
            </form>
        @endif
        @if(! $otomatisCetak && ! $pratinjau && ! $bolehMenerbitkan)
            <span class="secondary" aria-label="Snapshot hanya dapat dilihat">Arsip baca saja</span>
        @endif
    </nav>

    <main class="paper" aria-label="{{ $pratinjau ? 'Pratinjau nota' : 'Nota Azharilaundry' }}">
        <header class="center">
            <p class="business">{{ $dataNota['identitas_bisnis'] }}</p>
            <p class="subtitle">Nota layanan laundry</p>
            <p class="badge">{{ $pratinjau ? 'PRATINJAU · ' : '' }}{{ $salinan ? 'SALINAN' : 'ASLI' }}</p>
            <p class="title">NOTA {{ $jenis === 'lunas' ? 'LUNAS' : 'BELUM DIBAYAR' }}</p>
            @if(! $pratinjau)<p class="subtitle">Penerbitan ke-{{ $nomorTerbitan }}</p>@endif
        </header>

        <hr class="rule">
        <section class="meta" aria-label="Informasi transaksi">
            <span>ID pelanggan</span><strong>{{ $dataNota['kode_pelanggan'] }}</strong>
            <span>Nama pelanggan</span><strong>{{ $dataNota['nama_pelanggan'] }}</strong>
            <span>Nomor telepon</span><strong>{{ $dataNota['nomor_telepon_pelanggan'] }}</strong>
            <span>Nomor transaksi</span><strong>{{ $dataNota['kode_transaksi'] }}</strong>
            <span>Tanggal transaksi</span><strong>{{ $dataNota['waktu_transaksi'] }} WIB</strong>
            <span>Kasir</span><strong>{{ $dataNota['nama_kasir_pembuat'] }}</strong>
            <span>Status pembayaran</span><strong>{{ $jenis === 'lunas' ? 'LUNAS' : 'BELUM DIBAYAR' }}</strong>
            <span>Estimasi selesai</span><strong>{{ $dataNota['tanggal_estimasi_selesai'] }}</strong>
        </section>

        <hr class="rule">
        <table aria-label="Rincian layanan">
            <thead><tr><th>Rincian layanan</th><th class="numeric">Subtotal</th></tr></thead>
            <tbody>
                @foreach($dataNota['rincian'] as $item)
                    <tr>
                        <td><span class="item-name">{{ $item['nama_layanan'] }}</span><br>{{ $item['jumlah'] }} {{ $item['satuan'] }} × Rp{{ number_format($item['tarif_per_satuan_rupiah'], 0, ',', '.') }}</td>
                        <td class="numeric">Rp{{ number_format($item['subtotal_rupiah'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <hr class="rule">
        <div class="meta total"><span>Total tagihan</span><strong>Rp{{ number_format($dataNota['total_tagihan_rupiah'], 0, ',', '.') }}</strong></div>

        @if($jenis === 'lunas')
            <hr class="rule">
            <section class="meta payment" aria-label="Rincian pembayaran tunai">
                <span>Penerima uang</span><strong>{{ $dataNota['pembayaran']['nama_kasir_penerima_uang'] }}</strong>
                <span>Uang diterima</span><strong>Rp{{ number_format($dataNota['pembayaran']['uang_diterima_rupiah'], 0, ',', '.') }}</strong>
                <span>Uang kembalian</span><strong>Rp{{ number_format($dataNota['pembayaran']['uang_kembalian_rupiah'], 0, ',', '.') }}</strong>
            </section>
        @endif

        <hr class="rule">
        <footer class="center footer">Terima kasih telah menggunakan layanan Azharilaundry.</footer>
    </main>
    @if($otomatisCetak)
        <script>window.addEventListener('load', function () { window.print(); });</script>
    @endif
</body>
</html>
