<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Transaksi;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperasionalTransaksiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array']);
        $this->withoutVite();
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
        Schema::create('transaksi', function ($table): void {
            $table->bigIncrements('nomor_urutan_transaksi');
            $table->string('kode_transaksi', 40)->unique();
            $table->unsignedBigInteger('nomor_pelanggan')->index('ix_transaksi_nomor_pelanggan');
            $table->unsignedBigInteger('nomor_pengguna_pembuat');
            $table->unsignedBigInteger('nomor_pengguna_kasir_penanggung_jawab')->nullable();
            $table->unsignedBigInteger('nomor_pengguna_pencatat')->nullable();
            $table->dateTime('waktu_transaksi');
            $table->date('tanggal_estimasi_selesai');
            $table->dateTime('estimasi_dikunci_pada')->nullable();
            $table->string('status_laundry', 30)->default('diproses');
            $table->string('status_pembayaran', 20)->default('belum_dibayar');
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
            $table->text('alasan_perubahan')->nullable();
            $table->dateTime('waktu_perubahan');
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
            $table->string('status_penugasan', 20)->default('aktif');
            $table->unsignedBigInteger('nomor_transaksi_penugasan_aktif')->nullable()
                ->storedAs("CASE WHEN status_penugasan = 'aktif' THEN nomor_urutan_transaksi ELSE NULL END");
            $table->dateTime('dibuat_pada')->useCurrent();
            $table->dateTime('diperbarui_pada')->nullable();
            $table->unique('nomor_transaksi_penugasan_aktif', 'uq_satu_penugasan_aktif_per_transaksi');
        });
        Schema::create('riwayat_perubahan_estimasi', function ($table): void {
            $table->bigIncrements('nomor_riwayat_estimasi');
            $table->unsignedBigInteger('nomor_urutan_transaksi');
            $table->date('tanggal_estimasi_sebelumnya')->nullable();
            $table->date('tanggal_estimasi_baru');
            $table->text('alasan_perubahan')->nullable();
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
        Schema::create('pembayaran', function ($table): void {
            $table->bigIncrements('nomor_pembayaran');
            $table->unsignedBigInteger('nomor_urutan_transaksi');
            $table->unsignedBigInteger('jumlah_tagihan_dibayar_rupiah');
            $table->unsignedBigInteger('uang_diterima_rupiah');
            $table->unsignedBigInteger('uang_kembalian_rupiah');
            $table->string('metode_pembayaran', 12)->default('tunai');
            $table->unsignedBigInteger('nomor_pengguna_penerima_uang');
            $table->unsignedBigInteger('nomor_pengguna_pencatat_pembayaran');
            $table->dateTime('waktu_penerimaan_uang');
            $table->string('status_catatan_pembayaran', 20)->default('sah');
            $table->string('kunci_pencegah_pencatatan_pembayaran_ganda', 100)->nullable()->unique();
            $table->unsignedBigInteger('nomor_transaksi_pembayaran_efektif')->nullable()->unique();
            $table->dateTime('dibuat_pada')->useCurrent();
            $table->dateTime('diperbarui_pada')->nullable();
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_perubahan_status_satu_langkah_dan_pengambilan_lunas_mencatat_audit(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir);
        $this->actingAs($kasir)->patch(route('transaksi.status', $transaksi), ['status_laundry' => 'siap_diambil'])
            ->assertRedirect(route('transaksi.index'))->assertSessionHas('status', 'Status laundry berhasil diperbarui.');
        $this->assertSame('siap_diambil', $transaksi->fresh()->status_laundry);
        $this->assertSame('diproses', DB::table('riwayat_perubahan_status_laundry')->value('status_sebelumnya'));
        $this->assertNull(DB::table('riwayat_perubahan_status_laundry')->value('alasan_perubahan'));
        $this->assertSame($kasir->getKey(), DB::table('riwayat_perubahan_status_laundry')->value('nomor_pengguna_pengubah'));

        $this->post(route('pembayaran.simpan', $transaksi), [
            'uang_diterima_rupiah' => 12000,
            'kunci_pencegah_pencatatan_pembayaran_ganda' => (string) Str::uuid(),
        ])->assertRedirect();
        $this->assertSame('lunas', $transaksi->fresh()->status_pembayaran);

        $this->patch(route('transaksi.status', $transaksi), ['status_laundry' => 'sudah_diambil'])
            ->assertRedirect(route('transaksi.index'))->assertSessionHas('status', 'Status laundry berhasil diperbarui.');
        $this->assertSame('sudah_diambil', $transaksi->fresh()->status_laundry);
        $this->assertNotNull($transaksi->fresh()->waktu_pengambilan);
        $this->assertSame(2, DB::table('riwayat_perubahan_status_laundry')->count());
        $this->get(route('transaksi.index'))->assertOk()->assertSee('Status laundry berhasil diperbarui.')->assertDontSee($transaksi->kode_transaksi);
        $this->get(route('transaksi.selesai', $transaksi))->assertForbidden();
    }

    public function test_tombol_aksi_biru_detail_kasir_memiliki_class_terarah_tanpa_mengubah_tombol_lain(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir, 'siap_diambil', 'belum_dibayar');

        $response = $this->actingAs($kasir)
            ->get(route('transaksi.detail', $transaksi->kode_transaksi))
            ->assertOk()
            ->assertSee('Catat pembayaran tunai')
            ->assertSee('Pratinjau nota')
            ->assertSee('Riwayat nota')
            ->assertSee('Simpan status');

        $html = $response->getContent();
        $this->assertSame(2, substr_count($html, 'class="transaksi-detail-primary-action'));
        $this->assertStringContainsString(
            '<button class="rounded bg-blue-700 px-4 py-2 font-semibold text-white" type="submit">Simpan status</button>',
            $html,
        );
        $this->assertStringContainsString(
            'class="rounded-lg border border-blue-700 px-4 py-2.5 font-semibold text-blue-800"',
            $html,
        );
    }

    public function test_perubahan_status_mengabaikan_kolom_sensitive_yang_dimanipulasi(): void
    {
        $kasir = $this->pengguna('kasir');
        $penyerang = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir);
        $this->actingAs($kasir)->patch(route('transaksi.status', $transaksi), [
            'status_laundry' => 'siap_diambil',
            'nomor_pengguna_pembuat' => $penyerang->getKey(),
            'nomor_pengguna_kasir_penanggung_jawab' => $penyerang->getKey(),
            'total_tagihan_rupiah' => 1,
            'status_pembayaran' => 'lunas',
            'nama_pelanggan_saat_transaksi' => 'Nama dimanipulasi',
        ])->assertSessionHas('status');

        $this->assertSame($kasir->getKey(), $transaksi->fresh()->nomor_pengguna_pembuat);
        $this->assertNull($transaksi->fresh()->nomor_pengguna_kasir_penanggung_jawab);
        $this->assertSame(12000, $transaksi->fresh()->total_tagihan_rupiah);
        $this->assertSame('belum_dibayar', $transaksi->fresh()->status_pembayaran);
        $this->assertSame('Pelanggan 1', $transaksi->fresh()->nama_pelanggan_saat_transaksi);
    }

    public function test_pengambilan_belum_lunas_ditolak_tanpa_mengubah_status_atau_membuat_audit(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir, 'siap_diambil', 'belum_dibayar');
        $this->actingAs($kasir)->patch(route('transaksi.status', $transaksi), ['status_laundry' => 'sudah_diambil'])->assertSessionHasErrors('status_laundry');
        $this->assertSame('siap_diambil', $transaksi->fresh()->status_laundry);
        $this->assertSame(0, DB::table('riwayat_perubahan_status_laundry')->count());
    }

    public function test_lompatan_dan_perubahan_mundur_wajib_alasan(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir, 'diproses', 'lunas');
        $this->actingAs($kasir)->patch(route('transaksi.status', $transaksi), ['status_laundry' => 'sudah_diambil'])->assertSessionHasErrors('alasan_perubahan');
        $this->assertSame('diproses', $transaksi->fresh()->status_laundry);
        $this->patch(route('transaksi.status', $transaksi), ['status_laundry' => 'sudah_diambil', 'alasan_perubahan' => 'Permintaan operasional yang diverifikasi'])->assertSessionHas('status');
        $this->patch(route('transaksi.status', $transaksi), ['status_laundry' => 'siap_diambil'])->assertSessionHasErrors('alasan_perubahan');
        $this->patch(route('transaksi.status', $transaksi), ['status_laundry' => 'siap_diambil', 'alasan_perubahan' => 'Koreksi status setelah pemeriksaan'])->assertSessionHas('status');
        $this->assertSame('Koreksi status setelah pemeriksaan', DB::table('riwayat_perubahan_status_laundry')->orderByDesc('nomor_riwayat_status_laundry')->value('alasan_perubahan'));
        $this->patch(route('transaksi.status', $transaksi), ['status_laundry' => 'siap_diambil'])->assertSessionHasErrors('status_laundry');
        $this->assertSame(2, DB::table('riwayat_perubahan_status_laundry')->count());
    }

    public function test_audit_status_gagal_membatalkan_perubahan_transaksi(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir);
        DB::listen(function ($query): void {
            if (str_starts_with(strtolower(ltrim($query->sql)), 'insert into "riwayat_perubahan_status_laundry"')) {
                throw new \RuntimeException('Kegagalan audit sintetis');
            }
        });
        $this->actingAs($kasir)->withoutExceptionHandling();
        try {
            $this->patch(route('transaksi.status', $transaksi), ['status_laundry' => 'siap_diambil']);
            $this->fail('Kegagalan audit seharusnya dilemparkan.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Kegagalan audit sintetis', $exception->getMessage());
        }
        $this->assertSame('diproses', $transaksi->fresh()->status_laundry);
        $this->assertSame(0, DB::table('riwayat_perubahan_status_laundry')->count());
    }

    public function test_owner_dan_kasir_tanpa_hak_tidak_dapat_mengubah_status(): void
    {
        $pembuat = $this->pengguna('kasir');
        $transaksi = $this->transaksi($pembuat);
        $this->actingAs($this->pengguna('owner'))->patch(route('transaksi.status', $transaksi), ['status_laundry' => 'siap_diambil'])->assertForbidden();
        auth()->logout();
        auth()->forgetGuards();
        session()->flush();
        $this->actingAs($this->pengguna('kasir'))->patch(route('transaksi.status', $transaksi), ['status_laundry' => 'siap_diambil'])->assertForbidden();
        $this->assertSame(0, DB::table('riwayat_perubahan_status_laundry')->count());
    }

    public function test_admin_dapat_mengawasi_status_dan_status_lain_ditolak(): void
    {
        $admin = $this->pengguna('admin');
        $transaksi = $this->transaksi($this->pengguna('kasir'));
        $this->actingAs($admin)->patch(route('transaksi.status', $transaksi), ['status_laundry' => 'siap_diambil'])
            ->assertRedirect(route('transaksi.index'))->assertSessionHas('status');
        $this->patch(route('transaksi.status', $transaksi), ['status_laundry' => 'dibatalkan'])->assertSessionHasErrors('status_laundry');
        $this->assertSame('siap_diambil', $transaksi->fresh()->status_laundry);
        $this->assertSame('belum_dibayar', $transaksi->fresh()->status_pembayaran);
        $this->assertSame(1, DB::table('riwayat_perubahan_status_laundry')->count());
    }

    public function test_admin_dapat_menetapkan_mengganti_dan_mencabut_kasir_dengan_riwayat(): void
    {
        $pembuat = $this->pengguna('kasir');
        $admin = $this->pengguna('admin');
        $kasirPertama = $this->pengguna('kasir');
        $kasirKedua = $this->pengguna('kasir');
        $transaksi = $this->transaksi($pembuat);
        $this->actingAs($admin)->put(route('admin.transaksi.penugasan.tetapkan', $transaksi), [
            'nomor_pengguna_kasir' => $kasirPertama->getKey(),
            'nomor_pengguna_pembuat' => $kasirPertama->getKey(),
            'nomor_pengguna_admin_pemberi_penugasan' => $kasirPertama->getKey(),
            'status_penugasan' => 'dicabut',
        ])->assertSessionHas('status');
        $this->assertSame(1, DB::table('riwayat_penugasan_transaksi')->where('status_penugasan', 'aktif')->count());
        $this->assertSame($admin->getKey(), DB::table('riwayat_penugasan_transaksi')->value('nomor_pengguna_admin_pemberi_penugasan'));
        $this->assertSame($pembuat->getKey(), $transaksi->fresh()->nomor_pengguna_pembuat);
        $this->assertSame($kasirPertama->getKey(), $transaksi->fresh()->nomor_pengguna_kasir_penanggung_jawab);

        $this->put(route('admin.transaksi.penugasan.tetapkan', $transaksi), ['nomor_pengguna_kasir' => $kasirKedua->getKey(), 'alasan_perubahan_penugasan' => 'Penjadwalan ulang'])->assertSessionHas('status');
        $this->assertSame('digantikan', DB::table('riwayat_penugasan_transaksi')->where('nomor_pengguna_kasir_yang_ditugaskan', $kasirPertama->getKey())->value('status_penugasan'));
        $this->assertSame(1, DB::table('riwayat_penugasan_transaksi')->where('status_penugasan', 'aktif')->count());
        $this->assertSame(2, DB::table('riwayat_penugasan_transaksi')->count());
        $this->assertSame('admin', DB::table('riwayat_penugasan_transaksi')->value('sumber_penugasan'));

        $this->delete(route('admin.transaksi.penugasan.cabut', $transaksi), ['alasan_perubahan_penugasan' => 'Tugas selesai'])->assertSessionHas('status');
        $this->assertSame('dicabut', DB::table('riwayat_penugasan_transaksi')->where('nomor_pengguna_kasir_yang_ditugaskan', $kasirKedua->getKey())->value('status_penugasan'));
        $this->assertNull($transaksi->fresh()->nomor_pengguna_kasir_penanggung_jawab);
        $this->assertSame(2, DB::table('riwayat_penugasan_transaksi')->count());
    }

    public function test_kegagalan_pembuatan_riwayat_penugasan_membatalkan_penggantian(): void
    {
        $pembuat = $this->pengguna('kasir');
        $admin = $this->pengguna('admin');
        $pertama = $this->pengguna('kasir');
        $kedua = $this->pengguna('kasir');
        $transaksi = $this->transaksi($pembuat);
        $this->actingAs($admin)->put(route('admin.transaksi.penugasan.tetapkan', $transaksi), ['nomor_pengguna_kasir' => $pertama->getKey()]);
        DB::listen(function ($query): void {
            if (str_starts_with(strtolower(ltrim($query->sql)), 'insert into "riwayat_penugasan_transaksi"')) {
                throw new \RuntimeException('Kegagalan penyimpanan riwayat penugasan');
            }
        });
        $this->withoutExceptionHandling();
        try {
            $this->put(route('admin.transaksi.penugasan.tetapkan', $transaksi), ['nomor_pengguna_kasir' => $kedua->getKey()]);
            $this->fail('Kegagalan riwayat seharusnya membatalkan penggantian.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Kegagalan penyimpanan riwayat penugasan', $exception->getMessage());
        }
        $this->assertSame(1, DB::table('riwayat_penugasan_transaksi')->count());
        $this->assertSame('aktif', DB::table('riwayat_penugasan_transaksi')->value('status_penugasan'));
        $this->assertSame($pertama->getKey(), $transaksi->fresh()->nomor_pengguna_kasir_penanggung_jawab);
    }

    public function test_penugasan_ulang_yang_sama_idempoten_dan_unique_index_menolak_dua_aktif(): void
    {
        $pembuat = $this->pengguna('kasir');
        $admin = $this->pengguna('admin');
        $ditugaskan = $this->pengguna('kasir');
        $transaksi = $this->transaksi($pembuat);
        $payload = ['nomor_pengguna_kasir' => $ditugaskan->getKey()];
        $this->actingAs($admin)->put(route('admin.transaksi.penugasan.tetapkan', $transaksi), $payload);
        $this->put(route('admin.transaksi.penugasan.tetapkan', $transaksi), $payload);
        $this->assertSame(1, DB::table('riwayat_penugasan_transaksi')->count());

        $this->expectException(QueryException::class);
        DB::table('riwayat_penugasan_transaksi')->insert(['nomor_urutan_transaksi' => $transaksi->getKey(), 'nomor_pengguna_kasir_yang_ditugaskan' => $ditugaskan->getKey(), 'sumber_penugasan' => 'admin', 'waktu_penugasan' => now(), 'status_penugasan' => 'aktif']);
    }

    public function test_admin_tidak_dapat_menetapkan_kasir_nonaktif_atau_role_lain(): void
    {
        $transaksi = $this->transaksi($this->pengguna('kasir'));
        $admin = $this->pengguna('admin');
        $nonaktif = $this->pengguna('kasir', false);
        $owner = $this->pengguna('owner');
        $this->actingAs($admin)->put(route('admin.transaksi.penugasan.tetapkan', $transaksi), ['nomor_pengguna_kasir' => $nonaktif->getKey()])->assertSessionHasErrors('nomor_pengguna_kasir');
        $this->put(route('admin.transaksi.penugasan.tetapkan', $transaksi), ['nomor_pengguna_kasir' => $owner->getKey()])->assertSessionHasErrors('nomor_pengguna_kasir');
        $this->put(route('admin.transaksi.penugasan.tetapkan', $transaksi), ['nomor_pengguna_kasir' => $admin->getKey()])->assertSessionHasErrors('nomor_pengguna_kasir');
        $this->assertSame(0, DB::table('riwayat_penugasan_transaksi')->count());
    }

    public function test_kasir_dan_owner_tidak_dapat_mengubah_penugasan(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir);
        $payload = ['nomor_pengguna_kasir' => $kasir->getKey()];
        $this->actingAs($kasir)->put(route('admin.transaksi.penugasan.tetapkan', $transaksi), $payload)->assertForbidden();
        auth()->logout();
        auth()->forgetGuards();
        session()->flush();
        $this->actingAs($this->pengguna('owner'))->delete(route('admin.transaksi.penugasan.cabut', $transaksi))->assertForbidden();
        $this->assertSame(0, DB::table('riwayat_penugasan_transaksi')->count());
    }

    public function test_pencarian_kasir_terbatas_nomor_lengkap_lima_hari_dan_status(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-22 00:30:00', 'Asia/Jakarta'));
        $pembuat = $this->pengguna('kasir');
        $kasirLain = $this->pengguna('kasir');
        $baru = $this->transaksi($pembuat, 'diproses', 'belum_dibayar', Carbon::parse('2026-11-20 12:00:00', 'Asia/Jakarta')->utc());
        $batasLimaHari = $this->transaksi($pembuat, 'diproses', 'belum_dibayar', Carbon::parse('2026-11-18 00:00:00', 'Asia/Jakarta')->utc());
        $dalam120JamTapiDiLuarTanggal = $this->transaksi($pembuat, 'diproses', 'belum_dibayar', Carbon::parse('2026-11-17 01:00:00', 'Asia/Jakarta')->utc());
        $lama = $this->transaksi($pembuat, 'diproses', 'belum_dibayar', now('UTC')->subDays(8));
        $sudahDiambil = $this->transaksi($pembuat, 'sudah_diambil', 'lunas', now('UTC')->subDays(1));

        $this->get(route('transaksi.index'))->assertRedirect(route('masuk'));
        $this->actingAs($kasirLain)->get(route('transaksi.index', ['nomor_transaksi' => $baru->kode_transaksi]))
            ->assertOk()->assertSee($baru->kode_transaksi)->assertDontSee($lama->kode_transaksi)->assertDontSee($sudahDiambil->kode_transaksi);
        $this->get(route('transaksi.index', ['nomor_transaksi' => $batasLimaHari->kode_transaksi]))->assertOk()->assertSee($batasLimaHari->kode_transaksi);
        $this->get(route('transaksi.detail', $dalam120JamTapiDiLuarTanggal->kode_transaksi))->assertForbidden();
        $this->get(route('transaksi.index', ['nomor_transaksi' => substr($baru->kode_transaksi, 0, -1)]))->assertOk()->assertDontSee($baru->kode_transaksi);
        $this->get(route('transaksi.index', ['nomor_telepon' => '08123456789']))->assertStatus(422);
        $this->get(route('transaksi.index', ['nama_pelanggan' => 'Pelanggan']))->assertStatus(422);
        $this->get(route('transaksi.detail', $baru->kode_transaksi))->assertOk();
        $this->get(route('transaksi.detail', $lama->kode_transaksi))->assertForbidden();
        $this->get(route('transaksi.detail', $sudahDiambil->kode_transaksi))->assertForbidden();
        Carbon::setTestNow();
        $this->get(route('transaksi.selesai', $baru))->assertForbidden();
    }

    public function test_kasir_pembuat_masih_melihat_transaksi_lama_yang_belum_selesai(): void
    {
        $pembuat = $this->pengguna('kasir');
        $lama = $this->transaksi($pembuat, 'siap_diambil', 'belum_dibayar', now('UTC')->subDays(20));
        $this->actingAs($pembuat)->get(route('transaksi.index'))->assertOk()->assertSee($lama->kode_transaksi);
        $this->get(route('transaksi.detail', $lama->kode_transaksi))->assertOk();
    }

    public function test_kasir_yang_ditugaskan_dapat_melihat_status_dan_membayar_tapi_hilang_hak_setelah_dicabut(): void
    {
        $pembuat = $this->pengguna('kasir');
        $kasir = $this->pengguna('kasir');
        $admin = $this->pengguna('admin');
        $transaksi = $this->transaksi($pembuat, 'diproses', 'belum_dibayar', now('UTC')->subDays(20));
        $this->actingAs($admin)->put(route('admin.transaksi.penugasan.tetapkan', $transaksi), ['nomor_pengguna_kasir' => $kasir->getKey()]);
        auth()->logout();
        auth()->forgetGuards();
        session()->flush();
        $this->actingAs($kasir)->get(route('transaksi.detail', $transaksi->kode_transaksi))->assertOk();
        $this->patch(route('transaksi.status', $transaksi), ['status_laundry' => 'siap_diambil'])->assertSessionHas('status');
        $this->post(route('pembayaran.simpan', $transaksi), ['uang_diterima_rupiah' => 12000, 'kunci_pencegah_pencatatan_pembayaran_ganda' => (string) Str::uuid()])->assertRedirect();
        $this->assertSame('lunas', $transaksi->fresh()->status_pembayaran);
        auth()->logout();
        auth()->forgetGuards();
        session()->flush();
        $this->actingAs($admin)->delete(route('admin.transaksi.penugasan.cabut', $transaksi));
        auth()->logout();
        auth()->forgetGuards();
        session()->flush();
        $this->actingAs($kasir)->patch(route('transaksi.status', $transaksi), ['status_laundry' => 'sudah_diambil'])->assertForbidden();
        $this->post(route('pembayaran.simpan', $transaksi), ['uang_diterima_rupiah' => 12000, 'kunci_pencegah_pencatatan_pembayaran_ganda' => (string) Str::uuid()])->assertForbidden();
    }

    public function test_estimasi_pembuat_dan_admin_diperbarui_dengan_audit_tetapi_kasir_tugasan_ditolak(): void
    {
        $pembuat = $this->pengguna('kasir');
        $admin = $this->pengguna('admin');
        $kasirTugas = $this->pengguna('kasir');
        $transaksi = $this->transaksi($pembuat);
        $this->actingAs($pembuat)->patch(route('transaksi.estimasi', $transaksi), ['tanggal_estimasi_selesai' => '2026-12-01'])->assertSessionHas('status');
        $this->assertSame(1, DB::table('riwayat_perubahan_estimasi')->count());
        auth()->logout();
        auth()->forgetGuards();
        session()->flush();
        $this->actingAs($admin)->patch(route('transaksi.estimasi', $transaksi), ['tanggal_estimasi_selesai' => '2026-12-02'])->assertSessionHasErrors('alasan_perubahan');
        $this->patch(route('transaksi.estimasi', $transaksi), ['tanggal_estimasi_selesai' => '2026-12-02', 'alasan_perubahan' => 'Penyesuaian hasil pemeriksaan'])->assertSessionHas('status');
        DB::table('riwayat_penugasan_transaksi')->insert(['nomor_urutan_transaksi' => $transaksi->getKey(), 'nomor_pengguna_kasir_yang_ditugaskan' => $kasirTugas->getKey(), 'sumber_penugasan' => 'admin', 'nomor_pengguna_admin_pemberi_penugasan' => $admin->getKey(), 'waktu_penugasan' => now(), 'status_penugasan' => 'aktif']);
        auth()->logout();
        auth()->forgetGuards();
        session()->flush();
        $this->actingAs($kasirTugas)->patch(route('transaksi.estimasi', $transaksi), ['tanggal_estimasi_selesai' => '2026-12-03'])->assertForbidden();
        $this->assertSame(2, DB::table('riwayat_perubahan_estimasi')->count());
    }

    public function test_estimasi_terkunci_menolak_pembaruan_kasir_pembuat(): void
    {
        $pembuat = $this->pengguna('kasir');
        $transaksi = $this->transaksi($pembuat);
        DB::table('transaksi')->where('nomor_urutan_transaksi', $transaksi->getKey())->update(['estimasi_dikunci_pada' => now('UTC')]);
        $this->actingAs($pembuat)->patch(route('transaksi.estimasi', $transaksi), ['tanggal_estimasi_selesai' => '2026-12-01'])->assertSessionHasErrors('tanggal_estimasi_selesai');
        $this->assertSame(0, DB::table('riwayat_perubahan_estimasi')->count());
    }

    public function test_kartu_riwayat_tidak_tampil_untuk_semua_role_tetapi_fungsi_tetap_tersedia(): void
    {
        $kasir = $this->pengguna('kasir');
        $admin = $this->pengguna('admin');
        $owner = $this->pengguna('owner');
        $transaksi = $this->transaksi($kasir);

        DB::table('riwayat_perubahan_status_laundry')->insert([
            'nomor_urutan_transaksi' => $transaksi->getKey(),
            'status_sebelumnya' => 'diproses',
            'status_sesudahnya' => 'siap_diambil',
            'nomor_pengguna_pengubah' => $kasir->getKey(),
            'waktu_perubahan' => now('UTC'),
        ]);
        DB::table('riwayat_penugasan_transaksi')->insert([
            'nomor_urutan_transaksi' => $transaksi->getKey(),
            'nomor_pengguna_kasir_yang_ditugaskan' => $kasir->getKey(),
            'sumber_penugasan' => 'admin',
            'nomor_pengguna_admin_pemberi_penugasan' => $admin->getKey(),
            'waktu_penugasan' => now('UTC'),
            'status_penugasan' => 'aktif',
        ]);
        DB::table('riwayat_perubahan_estimasi')->insert([
            'nomor_urutan_transaksi' => $transaksi->getKey(),
            'tanggal_estimasi_sebelumnya' => null,
            'tanggal_estimasi_baru' => now('Asia/Jakarta')->addDays(2)->toDateString(),
            'nomor_pengguna_pengubah' => $kasir->getKey(),
            'waktu_perubahan' => now('UTC'),
        ]);

        $this->actingAs($kasir)
            ->get(route('transaksi.detail', $transaksi->kode_transaksi))
            ->assertOk()
            ->assertDontSee('Riwayat status')
            ->assertDontSee('Riwayat penugasan')
            ->assertDontSee('Riwayat estimasi')
            ->assertDontSee('Penugasan Kasir')
            ->assertDontSee('Kasir aktif<select', false)
            ->assertDontSee('Alasan penggantian')
            ->assertDontSee('Tetapkan / ganti Kasir')
            ->assertSee('Perubahan status laundry')
            ->assertSee('Perbarui estimasi selesai')
            ->assertSee('Pratinjau nota')
            ->assertSee('Riwayat nota');

        auth()->logout();
        auth()->forgetGuards();
        session()->flush();

        $this->actingAs($admin)
            ->get(route('transaksi.detail', $transaksi->kode_transaksi))
            ->assertOk()
            ->assertDontSee('Riwayat status')
            ->assertDontSee('Riwayat penugasan')
            ->assertDontSee('Riwayat estimasi')
            ->assertDontSee('Penugasan Kasir')
            ->assertDontSee('Kasir aktif<select', false)
            ->assertDontSee('Alasan penggantian')
            ->assertDontSee('Tetapkan / ganti Kasir')
            ->assertSee('Perubahan status laundry')
            ->assertSee('Perbarui estimasi selesai')
            ->assertSee('Pratinjau nota')
            ->assertSee('Riwayat nota');

        auth()->logout();
        auth()->forgetGuards();
        session()->flush();

        $this->actingAs($owner)
            ->get(route('transaksi.detail', $transaksi->kode_transaksi))
            ->assertOk()
            ->assertDontSee('Riwayat status')
            ->assertDontSee('Riwayat penugasan')
            ->assertDontSee('Riwayat estimasi')
            ->assertDontSee('Penugasan Kasir')
            ->assertDontSee('Kasir aktif<select', false)
            ->assertDontSee('Alasan penggantian')
            ->assertDontSee('Tetapkan / ganti Kasir')
            ->assertDontSee('Perubahan status laundry')
            ->assertDontSee('Perbarui estimasi selesai')
            ->assertSee('Riwayat nota');

        $this->assertDatabaseCount('riwayat_perubahan_status_laundry', 1);
        $this->assertDatabaseCount('riwayat_penugasan_transaksi', 1);
        $this->assertDatabaseCount('riwayat_perubahan_estimasi', 1);
    }

    public function test_owner_boleh_melihat_transaksi_dan_riwayat_tetapi_tidak_mengubah(): void
    {
        $kasir = $this->pengguna('kasir');
        $owner = $this->pengguna('owner');
        $transaksi = $this->transaksi($kasir);
        $hasilKoreksiG1D3 = $this->transaksi($kasir, 'sudah_diambil', 'belum_dibayar');
        $this->actingAs($owner)->get(route('transaksi.index'))->assertOk()->assertSee($transaksi->kode_transaksi);
        $this->get(route('transaksi.index', ['status_laundry' => 'siap_diambil']))->assertOk()->assertDontSee($transaksi->kode_transaksi);
        $this->get(route('transaksi.index', ['status_laundry' => 'dibatalkan']))->assertSessionHasErrors('status_laundry');
        $this->get(route('transaksi.detail', $transaksi->kode_transaksi))->assertOk();
        $this->get(route('transaksi.selesai', $transaksi))->assertForbidden();
        $this->get(route('transaksi.detail', $hasilKoreksiG1D3->kode_transaksi))->assertOk()->assertSee('bukan antrean pengambilan normal');
        $this->assertSame('sudah_diambil', $hasilKoreksiG1D3->fresh()->status_laundry);
        $this->assertSame('belum_dibayar', $hasilKoreksiG1D3->fresh()->status_pembayaran);
        $this->patch(route('transaksi.status', $transaksi), ['status_laundry' => 'siap_diambil'])->assertForbidden();
        $this->patch(route('transaksi.estimasi', $transaksi), ['tanggal_estimasi_selesai' => '2026-12-01'])->assertForbidden();
    }

    private function pengguna(string $peran, bool $aktif = true): Pengguna
    {
        static $nomor = 0;
        $nomor++;

        return Pengguna::query()->create([
            'nama_lengkap' => 'Akun Uji '.$nomor,
            'nama_pengguna' => 'akun'.$nomor,
            'alamat_surel' => null,
            'nilai_hash_kata_sandi' => Hash::make('password-uji-12345'),
            'peran_pengguna' => $peran,
            'status_akun_aktif' => $aktif,
        ]);
    }

    private function transaksi(Pengguna $pembuat, string $status = 'diproses', string $pembayaran = 'belum_dibayar', mixed $waktu = null): Transaksi
    {
        $jumlah = DB::table('transaksi')->count() + 1;
        $id = DB::table('transaksi')->insertGetId([
            'kode_transaksi' => 'AZH-'.now('Asia/Jakarta')->format('Ymd').'-'.str_pad((string) $jumlah, 4, '0', STR_PAD_LEFT),
            'nomor_pelanggan' => $jumlah,
            'nomor_pengguna_pembuat' => $pembuat->getKey(),
            'waktu_transaksi' => $waktu ?? now('UTC'),
            'tanggal_estimasi_selesai' => now('Asia/Jakarta')->addDays(2)->toDateString(),
            'status_laundry' => $status,
            'status_pembayaran' => $pembayaran,
            'total_tagihan_rupiah' => 12000,
            'kunci_pencegah_pengiriman_transaksi_ganda' => (string) Str::uuid(),
            'nama_pelanggan_saat_transaksi' => 'Pelanggan '.$jumlah,
            'nomor_telepon_pelanggan_saat_transaksi' => '08123456789',
            'alamat_pelanggan_saat_transaksi' => 'Alamat uji',
        ]);

        return Transaksi::query()->findOrFail($id);
    }
}
