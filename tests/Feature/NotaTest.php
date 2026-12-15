<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Transaksi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->buatSchemaQc2();
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_preview_tidak_membuat_penerbitan_menaikkan_nomor_atau_mengunci_estimasi(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir);
        $this->actingAs($kasir)->get(route('nota.preview', $transaksi->kode_transaksi))
            ->assertOk()->assertSee('PRATINJAU')->assertSee('ASLI')->assertSee('80mm');
        $this->assertSame(0, DB::table('penerbitan_nota')->count());
        $this->assertNull($transaksi->fresh()->estimasi_dikunci_pada);
        $this->assertSame('belum_dibayar', $transaksi->fresh()->status_pembayaran);
    }

    public function test_penerbitan_awal_nota_belum_dibayar_adalah_asli_dan_mengunci_estimasi_global(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-22 09:15:00', 'UTC'));
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir);
        $this->actingAs($kasir)->post(route('nota.terbitkan', $transaksi->kode_transaksi), ['jenis_nota' => 'belum_dibayar'])
            ->assertOk()->assertSee('ASLI')->assertSee('NOTA BELUM DIBAYAR')->assertDontSee('Uang diterima')->assertDontSee('Alamat tidak dicetak');
        $penerbitan = DB::table('penerbitan_nota')->first();
        $this->assertSame(1, (int) $penerbitan->nomor_terbitan);
        $this->assertSame(0, (int) $penerbitan->penanda_nota_salinan);
        $this->assertSame('80mm', $penerbitan->ukuran_kertas);
        $this->assertNotNull($transaksi->fresh()->estimasi_dikunci_pada);
        $this->assertSame('2026-11-22 09:15:00', $transaksi->fresh()->estimasi_dikunci_pada->format('Y-m-d H:i:s'));
        $this->assertSame('belum_dibayar', $transaksi->fresh()->status_pembayaran);
        $this->assertSame('diproses', $transaksi->fresh()->status_laundry);
    }

    public function test_penerbitan_kedua_nota_belum_dibayar_menjadi_salinan_dengan_snapshot_asli(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir);
        $this->actingAs($kasir)->post(route('nota.terbitkan', $transaksi->kode_transaksi), ['jenis_nota' => 'belum_dibayar']);
        $snapshotAsli = DB::table('penerbitan_nota')->value('data_nota_pada_saat_penerbitan');
        DB::table('transaksi')->where('nomor_urutan_transaksi', $transaksi->getKey())->update([
            'nama_pelanggan_saat_transaksi' => 'Nama Setelah Penerbitan',
            'tanggal_estimasi_selesai' => '2026-12-20',
        ]);
        DB::table('pelanggan')->where('nomor_pelanggan', $transaksi->nomor_pelanggan)->update(['nama_pelanggan' => 'Data Pelanggan Baru']);
        DB::table('rincian_transaksi')->where('nomor_urutan_transaksi', $transaksi->getKey())->update([
            'nama_layanan_saat_transaksi' => 'Layanan Setelah Penerbitan',
            'tarif_satuan_saat_transaksi_rupiah' => 99000,
            'subtotal_rupiah' => 99000,
        ]);
        DB::table('layanan')->where('nomor_layanan', 1)->update(['tarif_per_satuan_rupiah' => 99000]);

        $this->get(route('nota.preview', $transaksi->kode_transaksi))->assertOk()
            ->assertSee('PRATINJAU · SALINAN')->assertSee('Nama Pelanggan Asli')->assertDontSee('Nama Setelah Penerbitan');
        $this->assertSame(1, DB::table('penerbitan_nota')->count());
        $this->post(route('nota.terbitkan', $transaksi->kode_transaksi), ['jenis_nota' => 'belum_dibayar'])
            ->assertOk()->assertSee('SALINAN')->assertSee('Nama Pelanggan Asli')->assertDontSee('Nama Setelah Penerbitan')
            ->assertSee('Cuci Reguler')->assertDontSee('Layanan Setelah Penerbitan')->assertSee('2026-11-25');
        $baris = DB::table('penerbitan_nota')->orderBy('nomor_terbitan')->get();
        $this->assertCount(2, $baris);
        $this->assertSame(2, (int) $baris[1]->nomor_terbitan);
        $this->assertSame(1, (int) $baris[1]->penanda_nota_salinan);
        $this->assertSame($snapshotAsli, $baris[1]->data_nota_pada_saat_penerbitan);
        $this->assertSame($snapshotAsli, $baris[0]->data_nota_pada_saat_penerbitan);
    }

    public function test_nota_lunas_memuat_snapshot_penerima_uang_nominal_dan_kembalian(): void
    {
        $kasir = $this->pengguna('kasir');
        $penerima = $this->pengguna('kasir', true, 'Kasir Penerima Uji');
        $transaksi = $this->transaksi($kasir, 'lunas');
        $this->pembayaran($transaksi, $penerima);
        $this->actingAs($kasir)->get(route('nota.preview', $transaksi->kode_transaksi))
            ->assertOk()->assertSee('NOTA LUNAS')->assertSee('Kasir Penerima Uji')->assertSee('Uang diterima')->assertSee('Uang kembalian');
        $this->assertNull($transaksi->fresh()->estimasi_dikunci_pada);
        $this->post(route('nota.terbitkan', $transaksi->kode_transaksi), ['jenis_nota' => 'lunas'])
            ->assertOk()->assertSee('ASLI')->assertSee('Kasir Penerima Uji')->assertSee('Rp15.000')->assertSee('Rp3.000');
        $this->assertNotNull($transaksi->fresh()->estimasi_dikunci_pada);
        $data = json_decode(DB::table('penerbitan_nota')->value('data_nota_pada_saat_penerbitan'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('Kasir Penerima Uji', $data['pembayaran']['nama_kasir_penerima_uang']);
        $this->assertSame(15000, $data['pembayaran']['uang_diterima_rupiah']);
        $this->assertSame(3000, $data['pembayaran']['uang_kembalian_rupiah']);
    }

    public function test_penghitung_belum_dibayar_dan_lunas_terpisah_dan_salina_terbitan_ulang_memakai_asli(): void
    {
        $kasir = $this->pengguna('kasir');
        $penerima = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir);
        $this->actingAs($kasir)->post(route('nota.terbitkan', $transaksi->kode_transaksi), ['jenis_nota' => 'belum_dibayar']);
        $waktuKunciEstimasi = $transaksi->fresh()->estimasi_dikunci_pada->format('Y-m-d H:i:s');
        DB::table('transaksi')->where('nomor_urutan_transaksi', $transaksi->getKey())->update(['status_pembayaran' => 'lunas']);
        $this->pembayaran($transaksi, $penerima);
        $this->post(route('nota.terbitkan', $transaksi->kode_transaksi), ['jenis_nota' => 'lunas'])->assertSee('ASLI');
        $this->post(route('nota.terbitkan', $transaksi->kode_transaksi), ['jenis_nota' => 'lunas'])->assertSee('SALINAN');
        $this->assertSame($waktuKunciEstimasi, $transaksi->fresh()->estimasi_dikunci_pada->format('Y-m-d H:i:s'));

        $nomor = DB::table('penerbitan_nota')->orderBy('jenis_nota')->orderBy('nomor_terbitan')->get();
        $this->assertSame(['belum_dibayar:1:0', 'lunas:1:0', 'lunas:2:1'], $nomor->map(fn ($row): string => $row->jenis_nota.':'.$row->nomor_terbitan.':'.$row->penanda_nota_salinan)->all());
        $this->assertSame('belum_dibayar', json_decode($nomor[0]->data_nota_pada_saat_penerbitan, true)['jenis_nota']);
        $this->assertSame('lunas', json_decode($nomor[2]->data_nota_pada_saat_penerbitan, true)['jenis_nota']);
    }

    public function test_jenis_nota_yang_tidak_cocok_dengan_status_pembayaran_ditolak(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir);
        $this->actingAs($kasir)->post(route('nota.terbitkan', $transaksi->kode_transaksi), ['jenis_nota' => 'lunas'])->assertSessionHasErrors('jenis_nota');
        $this->post(route('nota.terbitkan', $transaksi->kode_transaksi), ['jenis_nota' => 'nota_khusus'])->assertSessionHasErrors('jenis_nota');
        $this->assertSame(0, DB::table('penerbitan_nota')->count());
        $this->assertNull($transaksi->fresh()->estimasi_dikunci_pada);

        $transaksiLunas = $this->transaksi($kasir, 'lunas');
        $this->pembayaran($transaksiLunas, $kasir);
        $this->post(route('nota.terbitkan', $transaksiLunas->kode_transaksi), ['jenis_nota' => 'belum_dibayar'])->assertSessionHasErrors('jenis_nota');
        $this->assertSame(0, DB::table('penerbitan_nota')->count());
    }

    public function test_lunas_tanpa_catatan_pembayaran_sah_tidak_menerbitkan_snapshot(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir, 'lunas');
        $this->actingAs($kasir)->post(route('nota.terbitkan', $transaksi->kode_transaksi), ['jenis_nota' => 'lunas'])->assertStatus(409);
        $this->assertSame(0, DB::table('penerbitan_nota')->count());
        $this->assertNull($transaksi->fresh()->estimasi_dikunci_pada);
    }

    public function test_status_berubah_sejak_pratinjau_maka_jenis_lama_tidak_dapat_diterbitkan(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir);
        $this->actingAs($kasir)->get(route('nota.preview', $transaksi->kode_transaksi))->assertOk();
        DB::table('transaksi')->where('nomor_urutan_transaksi', $transaksi->getKey())->update(['status_pembayaran' => 'lunas']);
        $this->pembayaran($transaksi, $kasir);

        $this->post(route('nota.terbitkan', $transaksi->kode_transaksi), ['jenis_nota' => 'belum_dibayar'])->assertSessionHasErrors('jenis_nota');
        $this->assertSame(0, DB::table('penerbitan_nota')->count());
        $this->assertNull($transaksi->fresh()->estimasi_dikunci_pada);
    }

    public function test_snapshot_historis_tidak_membangun_ulang_data_dan_owner_hanya_membaca(): void
    {
        $kasir = $this->pengguna('kasir');
        $owner = $this->pengguna('owner');
        $transaksi = $this->transaksi($kasir);
        $this->actingAs($kasir)->post(route('nota.terbitkan', $transaksi->kode_transaksi), ['jenis_nota' => 'belum_dibayar']);
        $penerbitan = DB::table('penerbitan_nota')->first();
        $snapshot = $penerbitan->data_nota_pada_saat_penerbitan;
        DB::table('transaksi')->where('nomor_urutan_transaksi', $transaksi->getKey())->update(['nama_pelanggan_saat_transaksi' => 'Data Berubah']);

        auth()->logout();
        auth()->forgetGuards();
        session()->flush();
        $this->actingAs($owner)->get(route('nota.riwayat', $transaksi->kode_transaksi))->assertOk()->assertSee('ASLI');
        $this->get(route('nota.snapshot', [$transaksi->kode_transaksi, $penerbitan->nomor_penerbitan_nota]))
            ->assertOk()->assertSee('Nama Pelanggan Asli')->assertDontSee('Data Berubah')->assertSee('Arsip baca saja')->assertDontSee('Terbitkan dan cetak');
        $this->get(route('nota.preview', $transaksi->kode_transaksi))->assertForbidden();
        $this->post(route('nota.terbitkan', $transaksi->kode_transaksi), ['jenis_nota' => 'belum_dibayar'])->assertForbidden();
        $this->assertSame(1, DB::table('penerbitan_nota')->count());
        $this->assertSame($snapshot, DB::table('penerbitan_nota')->value('data_nota_pada_saat_penerbitan'));
    }

    public function test_kasir_yang_tidak_dibuat_atau_ditugaskan_ditolak_dan_penugasan_aktif_diizinkan(): void
    {
        $pembuat = $this->pengguna('kasir');
        $kasirLain = $this->pengguna('kasir');
        $transaksi = $this->transaksi($pembuat);
        $this->actingAs($kasirLain)->get(route('nota.preview', $transaksi->kode_transaksi))->assertForbidden();
        $this->get(route('nota.riwayat', $transaksi->kode_transaksi))->assertForbidden();
        $this->post(route('nota.terbitkan', $transaksi->kode_transaksi), ['jenis_nota' => 'belum_dibayar'])->assertForbidden();

        DB::table('riwayat_penugasan_transaksi')->insert([
            'nomor_urutan_transaksi' => $transaksi->getKey(),
            'nomor_pengguna_kasir_yang_ditugaskan' => $kasirLain->getKey(),
            'sumber_penugasan' => 'admin',
            'waktu_penugasan' => now('UTC'),
            'status_penugasan' => 'aktif',
        ]);
        $this->get(route('nota.preview', $transaksi->kode_transaksi))->assertOk();
        $this->actingAs($kasirLain)->post(route('nota.terbitkan', $transaksi->kode_transaksi), ['jenis_nota' => 'belum_dibayar'])->assertOk();
    }

    public function test_admin_dapat_menerbitkan_nota_transaksi_dalam_kewenangan_pengawasan(): void
    {
        $pembuat = $this->pengguna('kasir');
        $admin = $this->pengguna('admin');
        $transaksi = $this->transaksi($pembuat);
        $this->actingAs($admin)->get(route('nota.preview', $transaksi->kode_transaksi))->assertOk();
        $this->post(route('nota.terbitkan', $transaksi->kode_transaksi), ['jenis_nota' => 'belum_dibayar'])->assertOk();
        $this->assertSame($admin->getKey(), DB::table('penerbitan_nota')->value('nomor_pengguna_peminta'));
        $this->assertSame($pembuat->getKey(), $transaksi->fresh()->nomor_pengguna_pembuat);
    }

    public function test_guest_dan_akun_nonaktif_ditolak(): void
    {
        $transaksi = $this->transaksi($this->pengguna('kasir'));
        $this->get(route('nota.preview', $transaksi->kode_transaksi))->assertRedirect(route('masuk'));
        $nonaktif = $this->pengguna('kasir', false);
        $this->actingAs($nonaktif)->get(route('nota.preview', $transaksi->kode_transaksi))->assertRedirect(route('masuk'));
    }

    public function test_gagal_menyimpan_snapshot_membatalkan_record_dan_penguncian(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir);
        DB::listen(function ($query): void {
            if (str_starts_with(strtolower(ltrim($query->sql)), 'insert into "penerbitan_nota"')) {
                throw new \RuntimeException('Simulasi kegagalan snapshot');
            }
        });
        $this->actingAs($kasir)->withoutExceptionHandling();
        try {
            $this->post(route('nota.terbitkan', $transaksi->kode_transaksi), ['jenis_nota' => 'belum_dibayar']);
            $this->fail('Kegagalan snapshot harus dilemparkan.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulasi kegagalan snapshot', $exception->getMessage());
        }
        $this->assertSame(0, DB::table('penerbitan_nota')->count());
        $this->assertNull($transaksi->fresh()->estimasi_dikunci_pada);
    }

    public function test_permintaan_cetak_kedua_tercatat_sebagai_salinan_dan_tidak_ada_endpoint_penghapusan(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir);
        $this->actingAs($kasir)->post(route('nota.terbitkan', $transaksi->kode_transaksi), ['jenis_nota' => 'belum_dibayar'])->assertOk();
        $this->assertSame(1, DB::table('penerbitan_nota')->count());
        // Pembatalan dialog printer adalah tindakan browser; tidak ada request rollback dari halaman.
        $this->assertSame(1, DB::table('penerbitan_nota')->count());
        $this->post(route('nota.terbitkan', $transaksi->kode_transaksi), ['jenis_nota' => 'belum_dibayar'])->assertOk()->assertSee('SALINAN');
        $this->assertSame(1, DB::table('penerbitan_nota')->where('nomor_terbitan', 1)->where('penanda_nota_salinan', false)->count());
        $this->assertSame(1, DB::table('penerbitan_nota')->where('nomor_terbitan', 2)->where('penanda_nota_salinan', true)->count());
        $this->assertSame(405, $this->delete('/transaksi/nomor/'.$transaksi->kode_transaksi.'/nota')->getStatusCode());
    }

    private function pengguna(string $peran, bool $aktif = true, ?string $nama = null): Pengguna
    {
        static $nomor = 0;
        $nomor++;
        $nama ??= ucfirst($peran).' Uji '.$nomor;

        return Pengguna::query()->create([
            'nama_lengkap' => $nama,
            'nama_pengguna' => 'akun'.$nomor,
            'alamat_surel' => null,
            'nilai_hash_kata_sandi' => Hash::make('password-uji-12345'),
            'peran_pengguna' => $peran,
            'status_akun_aktif' => $aktif,
        ]);
    }

    private function transaksi(Pengguna $pembuat, string $statusPembayaran = 'belum_dibayar'): Transaksi
    {
        $n = DB::table('transaksi')->count() + 1;
        $pelanggan = DB::table('pelanggan')->insertGetId([
            'kode_pelanggan' => 'PLG'.str_pad((string) $n, 6, '0', STR_PAD_LEFT),
            'nama_pelanggan' => 'Nama Pelanggan Asli',
            'nomor_telepon' => '08123456789',
            'alamat_lengkap' => 'Alamat tidak dicetak',
            'nomor_pengguna_pembuat' => $pembuat->getKey(),
        ]);
        $id = DB::table('transaksi')->insertGetId([
            'kode_transaksi' => 'AZH-20261122-'.str_pad((string) $n, 4, '0', STR_PAD_LEFT),
            'nomor_pelanggan' => $pelanggan,
            'nomor_pengguna_pembuat' => $pembuat->getKey(),
            'waktu_transaksi' => now('UTC'),
            'tanggal_estimasi_selesai' => '2026-11-25',
            'status_laundry' => 'diproses',
            'status_pembayaran' => $statusPembayaran,
            'total_tagihan_rupiah' => 12000,
            'kunci_pencegah_pengiriman_transaksi_ganda' => (string) Str::uuid(),
            'nama_pelanggan_saat_transaksi' => 'Nama Pelanggan Asli',
            'nomor_telepon_pelanggan_saat_transaksi' => '08123456789',
            'alamat_pelanggan_saat_transaksi' => 'Alamat transaksi tidak dicetak',
        ]);
        DB::table('layanan')->updateOrInsert(['nomor_layanan' => 1], ['nama_layanan' => 'Cuci Reguler', 'tarif_per_satuan_rupiah' => 9000]);
        DB::table('rincian_transaksi')->insert([
            'nomor_urutan_transaksi' => $id,
            'nomor_layanan' => 1,
            'nama_layanan_saat_transaksi' => 'Cuci Reguler',
            'satuan_saat_transaksi' => 'kg',
            'jumlah_layanan' => 2,
            'tarif_satuan_saat_transaksi_rupiah' => 6000,
            'lama_pengerjaan_saat_transaksi_hari' => 2,
            'subtotal_rupiah' => 12000,
        ]);

        return Transaksi::query()->findOrFail($id);
    }

    private function pembayaran(Transaksi $transaksi, Pengguna $penerima): void
    {
        DB::table('pembayaran')->insert([
            'nomor_urutan_transaksi' => $transaksi->getKey(),
            'jumlah_tagihan_dibayar_rupiah' => 12000,
            'uang_diterima_rupiah' => 15000,
            'uang_kembalian_rupiah' => 3000,
            'metode_pembayaran' => 'tunai',
            'nomor_pengguna_penerima_uang' => $penerima->getKey(),
            'nomor_pengguna_pencatat_pembayaran' => $penerima->getKey(),
            'waktu_penerimaan_uang' => now('UTC'),
            'status_catatan_pembayaran' => 'sah',
            'kunci_pencegah_pencatatan_pembayaran_ganda' => (string) Str::uuid(),
        ]);
    }
}
