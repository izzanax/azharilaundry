<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardLaporanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array']);
        $this->withoutVite();
        $this->skemaUji();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_dashboard_kasir_hanya_meringkas_transaksi_pembuat_belum_selesai_atau_penugasan_aktif(): void
    {
        $kasirA = $this->pengguna('kasir', 'Kasir A');
        $kasirB = $this->pengguna('kasir', 'Kasir B');
        $milik = $this->transaksi($kasirA, ['kode_transaksi' => 'AZH-MILIK']);
        $ditugaskan = $this->transaksi($kasirB, ['kode_transaksi' => 'AZH-TUGAS', 'status_laundry' => 'siap_diambil']);
        $luarCakupan = $this->transaksi($kasirB, ['kode_transaksi' => 'AZH-RAHASIA']);
        $selesaiMilik = $this->transaksi($kasirA, ['kode_transaksi' => 'AZH-SELESAI', 'status_laundry' => 'sudah_diambil', 'status_pembayaran' => 'lunas']);
        $selesaiDitugaskan = $this->transaksi($kasirB, ['kode_transaksi' => 'AZH-SELESAI-TUGAS', 'status_laundry' => 'sudah_diambil', 'status_pembayaran' => 'lunas']);
        $this->penugasan($ditugaskan, $kasirA);
        $this->penugasan($selesaiDitugaskan, $kasirA);

        $this->actingAs($kasirA)->get(route('beranda'))->assertOk()
            ->assertSee('AZH-MILIK')->assertSee('AZH-TUGAS')
            ->assertDontSee('AZH-RAHASIA')->assertDontSee('AZH-SELESAI</a>');
        $this->assertSame(3, (int) DB::table('transaksi')->whereIn('kode_transaksi', ['AZH-MILIK', 'AZH-TUGAS', 'AZH-SELESAI-TUGAS'])->count());
        $this->assertGreaterThan(0, (int) $luarCakupan->nomor_urutan_transaksi);
    }

    public function test_dashboard_admin_dan_owner_melihat_ringkasan_seluruh_transaksi_unik_dan_owner_hanya_baca(): void
    {
        $kasir = $this->pengguna('kasir');
        $this->transaksi($kasir, ['kode_transaksi' => 'AZH-ADMIN-1']);
        $this->transaksi($kasir, ['kode_transaksi' => 'AZH-ADMIN-2', 'status_laundry' => 'siap_diambil']);
        $admin = $this->pengguna('admin');
        $owner = $this->pengguna('owner');

        $this->actingAs($admin)->get(route('beranda'))->assertOk()->assertSee('Total transaksi')->assertSee('AZH-ADMIN-1')->assertSee('Penugasan aktif');
        $this->actingAs($owner)->get(route('beranda'))->assertOk()->assertSee('Total transaksi')->assertSee('AZH-ADMIN-2');
        $this->get(route('laporan.index'))->assertOk();
        $this->post(route('laporan.index'))->assertMethodNotAllowed();
        $this->delete(route('laporan.index'))->assertMethodNotAllowed();
        $this->assertSame(2, DB::table('transaksi')->count());
    }

    public function test_guest_dan_akun_nonaktif_ditolak_dari_dashboard_dan_laporan(): void
    {
        $this->get(route('beranda'))->assertRedirect(route('masuk'));
        $this->get(route('laporan.index'))->assertRedirect(route('masuk'));
        $nonaktif = $this->pengguna('admin', 'Nonaktif', false);
        $this->actingAs($nonaktif)->get(route('beranda'))->assertRedirect(route('masuk'));
        $this->get(route('laporan.index'))->assertRedirect(route('masuk'));
    }

    public function test_dashboard_menampilkan_empty_state_tanpa_transaksi(): void
    {
        $this->actingAs($this->pengguna('admin'))->get(route('beranda'))->assertOk()->assertSee('Belum ada pekerjaan pada cakupan ini.');
        $this->get(route('laporan.index'))->assertOk()->assertSee('Tidak ada transaksi yang sesuai filter.');
    }

    public function test_dashboard_kasir_menjelaskan_transaksi_selesai_tidak_dihitung_sebagai_pekerjaan_aktif(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksiSelesai = $this->transaksi($kasir, [
            'kode_transaksi' => 'AZH-KASIR-SELESAI',
            'status_laundry' => 'sudah_diambil',
            'status_pembayaran' => 'lunas',
        ]);

        $this->actingAs($kasir)->get(route('beranda'))->assertOk()
            ->assertSee('Tidak ada transaksi aktif dalam cakupan Anda.')
            ->assertSee('Transaksi yang sudah diambil tetap tersimpan')
            ->assertDontSee('AZH-KASIR-SELESAI');
        $this->assertSame(1, DB::table('transaksi')->where('nomor_urutan_transaksi', $transaksiSelesai->nomor_urutan_transaksi)->count());
    }

    public function test_dashboard_kasir_menampilkan_riwayat_selesai_tetapi_periode_mengikuti_tanggal_pesanan(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-23 10:00:00', 'Asia/Jakarta'));
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir, [
            'kode_transaksi' => 'AZH-SELESAI-RIWAYAT',
            'waktu_transaksi' => '2026-10-01 04:00:00',
            'status_laundry' => 'sudah_diambil',
            'status_pembayaran' => 'lunas',
            'total_tagihan_rupiah' => 27000,
        ]);
        $this->pembayaran($transaksi, $kasir, 27000, 30000, 3000, 'sah');
        DB::table('riwayat_perubahan_status_laundry')->insert([
            'nomor_urutan_transaksi' => $transaksi->nomor_urutan_transaksi,
            'status_sebelumnya' => 'siap_diambil', 'status_sesudahnya' => 'sudah_diambil',
            'nomor_pengguna_pengubah' => $kasir->getKey(), 'waktu_perubahan' => '2026-11-22 04:00:00',
        ]);

        $this->actingAs($kasir)->get(route('beranda'))->assertOk()
            ->assertSee('Ringkasan transaksi selesai')->assertSee('AZH-SELESAI-RIWAYAT')
            ->assertSee('Selesai · pesanan minggu ini')
            ->assertViewHas('selesaiMingguIni', fn ($ringkasan) => (int) $ringkasan->jumlah_transaksi === 0)
            ->assertViewHas('selesaiBulanIni', fn ($ringkasan) => (int) $ringkasan->jumlah_transaksi === 0);
        Carbon::setTestNow();
    }

    public function test_ringkasan_periode_kasir_admin_dan_owner_memakai_tanggal_pesanan_dan_cakupan_role(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-23 10:00:00', 'Asia/Jakarta'));
        $kasirA = $this->pengguna('kasir', 'Kasir A');
        $kasirB = $this->pengguna('kasir', 'Kasir B');

        $catatSelesai = function (object $transaksi, Pengguna $kasir, string $waktu): void {
            DB::table('riwayat_perubahan_status_laundry')->insert([
                'nomor_urutan_transaksi' => $transaksi->nomor_urutan_transaksi,
                'status_sebelumnya' => 'siap_diambil',
                'status_sesudahnya' => 'sudah_diambil',
                'nomor_pengguna_pengubah' => $kasir->getKey(),
                'waktu_perubahan' => $waktu,
            ]);
        };

        // Pesanan lama yang baru diambil minggu ini: tidak masuk periode pesanan November.
        $pesananOktober = $this->transaksi($kasirA, [
            'kode_transaksi' => 'AZH-PERIODE-OKTOBER',
            'waktu_transaksi' => '2026-10-01 04:00:00',
            'status_laundry' => 'sudah_diambil',
            'status_pembayaran' => 'lunas',
        ]);
        $this->pembayaran($pesananOktober, $kasirA, 10000, 10000, 0, 'sah', '2026-11-22 04:00:00');
        $catatSelesai($pesananOktober, $kasirA, '2026-11-22 04:00:00');

        $pesananMingguKasirA = $this->transaksi($kasirA, [
            'kode_transaksi' => 'AZH-PERIODE-MINGGU-A',
            'waktu_transaksi' => '2026-11-23 02:00:00',
            'status_laundry' => 'sudah_diambil',
            'status_pembayaran' => 'lunas',
        ]);
        $this->pembayaran($pesananMingguKasirA, $kasirA, 18000, 20000, 2000, 'sah', '2026-11-23 04:00:00');
        $catatSelesai($pesananMingguKasirA, $kasirA, '2026-11-23 04:00:00');

        $pesananBulanKasirA = $this->transaksi($kasirA, [
            'kode_transaksi' => 'AZH-PERIODE-BULAN-A',
            'waktu_transaksi' => '2026-11-10 04:00:00',
            'status_laundry' => 'sudah_diambil',
            'status_pembayaran' => 'lunas',
        ]);
        $this->pembayaran($pesananBulanKasirA, $kasirA, 15000, 15000, 0, 'sah', '2026-11-11 04:00:00');
        $catatSelesai($pesananBulanKasirA, $kasirA, '2026-11-11 05:00:00');

        $pesananMingguKasirB = $this->transaksi($kasirB, [
            'kode_transaksi' => 'AZH-PERIODE-MINGGU-B',
            'waktu_transaksi' => '2026-11-23 03:00:00',
            'status_laundry' => 'sudah_diambil',
            'status_pembayaran' => 'lunas',
        ]);
        $this->pembayaran($pesananMingguKasirB, $kasirB, 12000, 12000, 0, 'sah', '2026-11-23 05:00:00');
        $catatSelesai($pesananMingguKasirB, $kasirB, '2026-11-23 05:00:00');

        $pesananAktifKasirA = $this->transaksi($kasirA, [
            'kode_transaksi' => 'AZH-PERIODE-AKTIF-A',
            'waktu_transaksi' => '2026-11-23 06:00:00',
            'status_laundry' => 'diproses',
            'status_pembayaran' => 'belum_dibayar',
        ]);

        $kasirResponse = $this->actingAs($kasirA)->get(route('beranda'))->assertOk()
            ->assertViewHas('ringkasanMingguIni', fn ($nilai) => (int) $nilai->total_transaksi === 2)
            ->assertViewHas('ringkasanBulanIni', fn ($nilai) => (int) $nilai->total_transaksi === 3)
            ->assertViewHas('selesaiMingguIni', fn ($nilai) => (int) $nilai->jumlah_transaksi === 1)
            ->assertViewHas('selesaiBulanIni', fn ($nilai) => (int) $nilai->jumlah_transaksi === 2);
        $kasirResponse->assertSee('Minggu ini');

        $admin = $this->pengguna('admin', 'Admin');
        $this->actingAs($admin)->get(route('beranda'))->assertOk()
            ->assertViewHas('ringkasanMingguIni', fn ($nilai) => (int) $nilai->total_transaksi === 3)
            ->assertViewHas('ringkasanBulanIni', fn ($nilai) => (int) $nilai->total_transaksi === 4)
            ->assertSee('Minggu ini');

        $owner = $this->pengguna('owner', 'Owner');
        $this->actingAs($owner)->get(route('beranda'))->assertOk()
            ->assertViewHas('ringkasanMingguIni', fn ($nilai) => (int) $nilai->total_transaksi === 3)
            ->assertViewHas('ringkasanBulanIni', fn ($nilai) => (int) $nilai->total_transaksi === 4)
            ->assertSee('Minggu ini');

        $this->assertSame(1, DB::table('transaksi')->where('nomor_urutan_transaksi', $pesananAktifKasirA->nomor_urutan_transaksi)->count());
        Carbon::setTestNow();
    }

    public function test_laporan_filter_tanggal_jakarta_status_dan_transaksi_harian_bulan(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-22 10:00:00', 'Asia/Jakarta'));
        $kasir = $this->pengguna('kasir');
        $dalam = $this->transaksi($kasir, ['kode_transaksi' => 'AZH-BATAS-MULAI', 'waktu_transaksi' => '2026-11-21 17:00:00', 'status_laundry' => 'siap_diambil', 'status_pembayaran' => 'lunas']);
        $this->rincian($dalam, 1, 20000);
        $luar = $this->transaksi($kasir, ['kode_transaksi' => 'AZH-SEBELUM', 'waktu_transaksi' => '2026-11-21 16:59:59']);
        $this->rincian($luar, 1, 10000);

        $this->actingAs($this->pengguna('admin'))->get(route('laporan.index', [
            'tanggal_mulai' => '2026-11-22', 'tanggal_selesai' => '2026-11-22', 'status_laundry' => 'siap_diambil', 'status_pembayaran' => 'lunas',
        ]))->assertOk()->assertSee('AZH-BATAS-MULAI')->assertDontSee('AZH-SEBELUM');
        $this->get(route('laporan.index', ['tanggal_mulai' => '2026-11-22', 'tanggal_selesai' => '2026-11-22', 'status_laundry' => 'diproses']))
            ->assertOk()->assertSee('Tidak ada transaksi yang sesuai filter.');
        $this->actingAs($kasir)->get(route('beranda'))->assertSee('Bulan ini')->assertSee('Hari ini');
    }

    public function test_filter_layanan_multi_rincian_tetap_satu_transaksi_dan_pisahkan_subtotal_dari_total(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir, ['kode_transaksi' => 'AZH-MULTI', 'total_tagihan_rupiah' => 70000, 'status_pembayaran' => 'lunas']);
        $cuci = $this->layanan('Cuci Reguler');
        $setrika = $this->layanan('Setrika');
        $sepatu = $this->layanan('Cuci Sepatu');
        $this->rincian($transaksi, $cuci, 20000);
        $this->rincian($transaksi, $setrika, 15000);
        $this->rincian($transaksi, $sepatu, 35000);
        $this->pembayaran($transaksi, $kasir, 70000, 100000, 30000, 'sah');
        $hasil = $this->actingAs($this->pengguna('admin'))->get(route('laporan.index', ['nomor_layanan' => $cuci]));
        $hasil->assertOk()->assertSee('AZH-MULTI')->assertSee('Cuci Reguler')->assertSee('Rp20.000')->assertSee('Rp70.000')->assertSee('Transaksi cocok')
            ->assertSee('Pembayaran sah efektif')->assertDontSee('Rp100.000');
        preg_match('/<article class="stat-card"><div class="stat-top">Transaksi cocok<\\/div><div class="stat-value">(\\d+)<\\/div>/', $hasil->getContent(), $cocok);
        $this->assertSame('1', $cocok[1] ?? null);
        preg_match('/<article class="stat-card"><div class="stat-top">Total tagihan transaksi<\\/div><div class="stat-value">(.*?)<\\/div>/', $hasil->getContent(), $totalTagihan);
        $this->assertSame('Rp70.000', $totalTagihan[1] ?? null);
        $query = DB::table('transaksi as t')->join('rincian_transaksi as r', 'r.nomor_urutan_transaksi', '=', 't.nomor_urutan_transaksi')->where('t.kode_transaksi', 'AZH-MULTI');
        $this->assertSame(3, $query->count());
        $this->assertSame(1, DB::table('transaksi')->where('kode_transaksi', 'AZH-MULTI')->count());
        $this->assertSame(20000, (int) DB::table('rincian_transaksi')->where('nomor_urutan_transaksi', $transaksi->nomor_urutan_transaksi)->where('nomor_layanan', $cuci)->sum('subtotal_rupiah'));
        $this->assertSame(70000, (int) DB::table('transaksi')->where('nomor_urutan_transaksi', $transaksi->nomor_urutan_transaksi)->value('total_tagihan_rupiah'));
    }

    public function test_filter_invalid_tanggal_status_dan_layanan_ditolak(): void
    {
        $this->actingAs($this->pengguna('admin'));
        $this->get(route('laporan.index', ['tanggal_mulai' => '22/11/2026']))->assertSessionHasErrors('tanggal_mulai');
        $this->get(route('laporan.index', ['tanggal_mulai' => '2026-11-23', 'tanggal_selesai' => '2026-11-22']))->assertSessionHasErrors('tanggal_selesai');
        $this->get(route('laporan.index', ['status_laundry' => 'sembunyikan']))->assertSessionHasErrors('status_laundry');
        $this->get(route('laporan.index', ['status_pembayaran' => 'refund']))->assertSessionHasErrors('status_pembayaran');
        $this->get(route('laporan.index', ['nomor_layanan' => 999]))->assertSessionHasErrors('nomor_layanan');
    }

    public function test_pembayaran_sah_dihitung_sekali_dikoreksi_dan_kembalian_tidak_dihitung(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir, ['kode_transaksi' => 'AZH-PAID', 'status_pembayaran' => 'lunas', 'total_tagihan_rupiah' => 20000]);
        $this->rincian($transaksi, 1, 20000);
        $this->pembayaran($transaksi, $kasir, 20000, 50000, 30000, 'sah');
        $transaksiKoreksi = $this->transaksi($kasir, ['kode_transaksi' => 'AZH-CORRECTED', 'status_pembayaran' => 'belum_dibayar', 'total_tagihan_rupiah' => 5000]);
        $this->rincian($transaksiKoreksi, 1, 5000);
        $this->pembayaran($transaksiKoreksi, $kasir, 5000, 5000, 0, 'dikoreksi');

        $this->actingAs($this->pengguna('owner'))->get(route('laporan.index'))->assertOk()->assertSee('Rp20.000')->assertDontSee('Rp50.000');
        $this->assertSame(1, DB::table('pembayaran')->where('nomor_urutan_transaksi', $transaksi->nomor_urutan_transaksi)->where('nomor_transaksi_pembayaran_efektif', $transaksi->nomor_urutan_transaksi)->count());
        try {
            $this->pembayaran($transaksi, $kasir, 20000, 20000, 0, 'sah');
            $this->fail('Unique effective payment harus mencegah pencatatan pembayaran sah kedua.');
        } catch (QueryException) {
            $this->assertSame(1, DB::table('pembayaran')->where('nomor_urutan_transaksi', $transaksi->nomor_urutan_transaksi)->whereNotNull('nomor_transaksi_pembayaran_efektif')->count());
        }
    }

    public function test_rekap_pembayaran_harian_menggunakan_waktu_penerimaan_dalam_jakarta(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-22 10:00:00', 'Asia/Jakarta'));
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir, ['kode_transaksi' => 'AZH-LAMA-PEMBAYARAN-HARI-INI', 'waktu_transaksi' => '2026-11-20 04:00:00', 'status_pembayaran' => 'lunas']);
        $this->pembayaran($transaksi, $kasir, 16000, 20000, 4000, 'sah', '2026-11-21 17:15:00');

        $this->actingAs($this->pengguna('admin'))->get(route('beranda'))->assertOk()
            ->assertSee('Transaksi dibuat · total tagihan Rp0')
            ->assertSee('Pembayaran sah efektif: Rp16.000');
    }

    public function test_csv_bom_header_indonesia_tanggal_iso_nominal_integer_formula_injection_dan_tanpa_telepon(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir, [
            'kode_transaksi' => 'AZH-CSV', 'nama_pelanggan_saat_transaksi' => '=SUM(1,2)',
            'nomor_telepon_pelanggan_saat_transaksi' => '08123456789', 'waktu_transaksi' => '2026-11-22 00:30:00',
        ]);
        $this->rincian($transaksi, 1, 12345);
        foreach (['+2+3', '-2+3', '@SUM(1,2)'] as $indeks => $formula) {
            $barisFormula = $this->transaksi($kasir, ['kode_transaksi' => 'AZH-FORMULA-'.$indeks, 'nama_pelanggan_saat_transaksi' => $formula]);
            $this->rincian($barisFormula, 1, 1);
        }
        $admin = $this->pengguna('admin');
        $this->actingAs($admin)->get(route('laporan.csv', ['status_laundry' => 'diproses']))->assertOk();
        $csv = $this->get(route('laporan.csv', ['status_laundry' => 'diproses']))->streamedContent();

        $this->assertTrue(str_starts_with($csv, "\xEF\xBB\xBF"));
        $this->assertStringContainsString("\r\n", $csv);
        $this->assertStringContainsString('Nomor Transaksi', $csv);
        foreach (["'=SUM(1,2)", "'+2+3", "'-2+3", "'@SUM(1,2)"] as $formulaAman) {
            $this->assertStringContainsString($formulaAman, $csv);
        }
        $this->assertStringContainsString('2026-11-22', $csv);
        $this->assertStringContainsString(',12345,10000,', $csv);
        $this->assertStringNotContainsString('08123456789', $csv);
        $this->assertStringNotContainsString('Nomor Telepon', $csv);

        $kasirCsv = $this->actingAs($kasir)->get(route('laporan.csv'));
        $kasirCsv->assertForbidden();
    }

    public function test_csv_owner_dapat_mengunduh_dan_filter_yang_dipilih_diterapkan(): void
    {
        $kasir = $this->pengguna('kasir');
        $cocok = $this->transaksi($kasir, ['kode_transaksi' => 'AZH-CSV-COCOK']);
        $layanan = $this->layanan('Layanan Filter');
        $this->rincian($cocok, $layanan, 8000);
        $lain = $this->transaksi($kasir, ['kode_transaksi' => 'AZH-CSV-LAIN']);
        $this->rincian($lain, $this->layanan('Layanan Lain'), 9000);
        $owner = $this->pengguna('owner');
        $csv = $this->actingAs($owner)->get(route('laporan.csv', ['nomor_layanan' => $layanan]))->streamedContent();
        $this->assertStringContainsString('AZH-CSV-COCOK', $csv);
        $this->assertStringNotContainsString('AZH-CSV-LAIN', $csv);
        $this->assertStringContainsString(',8000,10000,', $csv);
    }

    public function test_rute_laporan_hanya_get_dan_hanya_admin_owner(): void
    {
        $kasir = $this->pengguna('kasir');
        $this->actingAs($kasir)->get(route('laporan.index'))->assertForbidden();
        $this->get(route('laporan.csv'))->assertForbidden();
        $admin = $this->pengguna('admin');
        $this->actingAs($admin)->get(route('laporan.index'))->assertOk();
        $this->get(route('laporan.csv'))->assertOk();
    }

    private function skemaUji(): void
    {
        Schema::create('pengguna', function ($table): void {
            $table->bigIncrements('nomor_pengguna');
            $table->string('nama_lengkap', 150);
            $table->string('nama_pengguna', 80)->unique();
            $table->string('alamat_surel', 100)->nullable()->unique();
            $table->string('nilai_hash_kata_sandi', 100);
            $table->string('peran_pengguna', 20)->nullable();
            $table->boolean('status_akun_aktif')->default(true);
            $table->dateTime('alamat_surel_terverifikasi_pada')->nullable();
            $table->string('token_pengingat_sesi', 100)->nullable();
            $table->dateTime('dibuat_pada')->useCurrent();
            $table->dateTime('diperbarui_pada')->nullable();
        });
        Schema::create('layanan', function ($table): void {
            $table->bigIncrements('nomor_layanan');
            $table->string('nama_layanan', 120)->unique();
            $table->string('satuan_perhitungan', 10);
            $table->unsignedBigInteger('tarif_per_satuan_rupiah');
            $table->unsignedSmallInteger('lama_pengerjaan_hari');
            $table->dateTime('dibuat_pada')->useCurrent();
            $table->dateTime('diperbarui_pada')->nullable();
        });
        Schema::create('transaksi', function ($table): void {
            $table->bigIncrements('nomor_urutan_transaksi');
            $table->string('kode_transaksi', 40)->unique();
            $table->unsignedBigInteger('nomor_pelanggan')->unique();
            $table->unsignedBigInteger('nomor_pengguna_pembuat');
            $table->unsignedBigInteger('nomor_pengguna_kasir_penanggung_jawab')->nullable();
            $table->unsignedBigInteger('nomor_pengguna_pencatat')->nullable();
            $table->dateTime('waktu_transaksi');
            $table->date('tanggal_estimasi_selesai');
            $table->dateTime('estimasi_dikunci_pada')->nullable();
            $table->string('status_laundry', 30);
            $table->string('status_pembayaran', 20);
            $table->unsignedBigInteger('total_tagihan_rupiah');
            $table->string('kunci_pencegah_pengiriman_transaksi_ganda', 100)->unique();
            $table->dateTime('waktu_pengambilan')->nullable();
            $table->string('nama_pelanggan_saat_transaksi', 150);
            $table->string('nomor_telepon_pelanggan_saat_transaksi', 30);
            $table->text('alamat_pelanggan_saat_transaksi');
            $table->dateTime('dibuat_pada')->useCurrent();
            $table->dateTime('diperbarui_pada')->nullable();
        });
        Schema::create('riwayat_perubahan_status_laundry', function ($table): void {
            $table->bigIncrements('nomor_riwayat_status_laundry');
            $table->unsignedBigInteger('nomor_urutan_transaksi');
            $table->string('status_sebelumnya', 30)->nullable();
            $table->string('status_sesudahnya', 30);
            $table->unsignedBigInteger('nomor_pengguna_pengubah');
            $table->dateTime('waktu_perubahan');
        });
        Schema::create('rincian_transaksi', function ($table): void {
            $table->bigIncrements('nomor_rincian_transaksi');
            $table->unsignedBigInteger('nomor_urutan_transaksi');
            $table->unsignedBigInteger('nomor_layanan');
            $table->string('nama_layanan_saat_transaksi', 120);
            $table->string('satuan_saat_transaksi', 10);
            $table->unsignedInteger('jumlah_layanan');
            $table->unsignedBigInteger('tarif_satuan_saat_transaksi_rupiah');
            $table->unsignedSmallInteger('lama_pengerjaan_saat_transaksi_hari');
            $table->unsignedBigInteger('subtotal_rupiah');
            $table->dateTime('dibuat_pada')->useCurrent();
        });
        Schema::create('riwayat_penugasan_transaksi', function ($table): void {
            $table->bigIncrements('nomor_riwayat_penugasan');
            $table->unsignedBigInteger('nomor_urutan_transaksi');
            $table->unsignedBigInteger('nomor_pengguna_kasir_yang_ditugaskan');
            $table->string('sumber_penugasan', 30);
            $table->unsignedBigInteger('nomor_pengguna_admin_pemberi_penugasan')->nullable();
            $table->dateTime('waktu_penugasan');
            $table->unsignedBigInteger('nomor_pengguna_admin_pencabut_penugasan')->nullable();
            $table->dateTime('waktu_pencabutan_penugasan')->nullable();
            $table->text('alasan_perubahan_penugasan')->nullable();
            $table->string('status_penugasan', 20);
            $table->unsignedBigInteger('nomor_transaksi_penugasan_aktif')->nullable()->storedAs("CASE WHEN status_penugasan = 'aktif' THEN nomor_urutan_transaksi ELSE NULL END");
            $table->dateTime('dibuat_pada')->useCurrent();
            $table->dateTime('diperbarui_pada')->nullable();
            $table->unique('nomor_transaksi_penugasan_aktif', 'uq_satu_penugasan_aktif_per_transaksi');
        });
        DB::statement("CREATE TABLE pembayaran (nomor_pembayaran INTEGER PRIMARY KEY AUTOINCREMENT, nomor_urutan_transaksi INTEGER NOT NULL, jumlah_tagihan_dibayar_rupiah INTEGER NOT NULL, uang_diterima_rupiah INTEGER NOT NULL, uang_kembalian_rupiah INTEGER NOT NULL, metode_pembayaran VARCHAR(12) NOT NULL, nomor_pengguna_penerima_uang INTEGER NOT NULL, nomor_pengguna_pencatat_pembayaran INTEGER NOT NULL, waktu_penerimaan_uang DATETIME NOT NULL, status_catatan_pembayaran VARCHAR(20) NOT NULL, kunci_pencegah_pencatatan_pembayaran_ganda VARCHAR(100), nomor_transaksi_pembayaran_efektif INTEGER GENERATED ALWAYS AS (CASE WHEN status_catatan_pembayaran = 'sah' THEN nomor_urutan_transaksi ELSE NULL END) STORED UNIQUE, dibuat_pada DATETIME DEFAULT CURRENT_TIMESTAMP, diperbarui_pada DATETIME)");
    }

    private function pengguna(string $peran, ?string $nama = null, bool $aktif = true): Pengguna
    {
        static $nomor = 0;
        $nomor++;

        return Pengguna::query()->create([
            'nama_lengkap' => $nama ?? ucfirst($peran).' Uji '.$nomor,
            'nama_pengguna' => 'm7akun'.$nomor,
            'alamat_surel' => null,
            'nilai_hash_kata_sandi' => Hash::make('m7-password-test-123'),
            'peran_pengguna' => $peran,
            'status_akun_aktif' => $aktif,
        ]);
    }

    private function transaksi(Pengguna $pembuat, array $opsi = []): object
    {
        static $nomor = 0;
        $nomor++;
        $waktu = $opsi['waktu_transaksi'] ?? '2026-11-22 04:00:00';

        return (object) ['nomor_urutan_transaksi' => DB::table('transaksi')->insertGetId([
            'kode_transaksi' => $opsi['kode_transaksi'] ?? 'AZH-M7-'.str_pad((string) $nomor, 4, '0', STR_PAD_LEFT),
            'nomor_pelanggan' => $nomor,
            'nomor_pengguna_pembuat' => $pembuat->getKey(),
            'nomor_pengguna_kasir_penanggung_jawab' => null,
            'nomor_pengguna_pencatat' => null,
            'waktu_transaksi' => $waktu,
            'tanggal_estimasi_selesai' => '2026-11-25',
            'estimasi_dikunci_pada' => null,
            'status_laundry' => $opsi['status_laundry'] ?? 'diproses',
            'status_pembayaran' => $opsi['status_pembayaran'] ?? 'belum_dibayar',
            'total_tagihan_rupiah' => $opsi['total_tagihan_rupiah'] ?? 10000,
            'kunci_pencegah_pengiriman_transaksi_ganda' => 'kunci-m7-'.$nomor,
            'waktu_pengambilan' => null,
            'nama_pelanggan_saat_transaksi' => $opsi['nama_pelanggan_saat_transaksi'] ?? 'Pelanggan '.$nomor,
            'nomor_telepon_pelanggan_saat_transaksi' => $opsi['nomor_telepon_pelanggan_saat_transaksi'] ?? '08123456789',
            'alamat_pelanggan_saat_transaksi' => 'Alamat privat '.$nomor,
            'dibuat_pada' => $waktu,
            'diperbarui_pada' => null,
        ])];
    }

    private function layanan(string $nama): int
    {
        return (int) DB::table('layanan')->insertGetId([
            'nama_layanan' => $nama, 'satuan_perhitungan' => 'kg', 'tarif_per_satuan_rupiah' => 1000,
            'lama_pengerjaan_hari' => 1, 'dibuat_pada' => now('UTC'),
        ]);
    }

    private function rincian(object $transaksi, int $layanan, int $subtotal): void
    {
        DB::table('rincian_transaksi')->insert([
            'nomor_urutan_transaksi' => $transaksi->nomor_urutan_transaksi, 'nomor_layanan' => $layanan,
            'nama_layanan_saat_transaksi' => 'Snapshot layanan '.$layanan, 'satuan_saat_transaksi' => 'kg',
            'jumlah_layanan' => 1, 'tarif_satuan_saat_transaksi_rupiah' => $subtotal,
            'lama_pengerjaan_saat_transaksi_hari' => 1, 'subtotal_rupiah' => $subtotal,
        ]);
    }

    private function pembayaran(object $transaksi, Pengguna $kasir, int $tagihan, int $diterima, int $kembalian, string $status, string $waktu = '2026-11-22 04:00:00'): void
    {
        DB::table('pembayaran')->insert([
            'nomor_urutan_transaksi' => $transaksi->nomor_urutan_transaksi,
            'jumlah_tagihan_dibayar_rupiah' => $tagihan, 'uang_diterima_rupiah' => $diterima, 'uang_kembalian_rupiah' => $kembalian,
            'metode_pembayaran' => 'tunai', 'nomor_pengguna_penerima_uang' => $kasir->getKey(),
            'nomor_pengguna_pencatat_pembayaran' => $kasir->getKey(), 'waktu_penerimaan_uang' => $waktu,
            'status_catatan_pembayaran' => $status, 'kunci_pencegah_pencatatan_pembayaran_ganda' => 'bayar-m7-'.uniqid('', true),
            'dibuat_pada' => now('UTC'),
        ]);
    }

    private function penugasan(object $transaksi, Pengguna $kasir): void
    {
        DB::table('riwayat_penugasan_transaksi')->insert([
            'nomor_urutan_transaksi' => $transaksi->nomor_urutan_transaksi,
            'nomor_pengguna_kasir_yang_ditugaskan' => $kasir->getKey(), 'sumber_penugasan' => 'admin',
            'waktu_penugasan' => now('UTC'), 'status_penugasan' => 'aktif',
        ]);
    }
}
