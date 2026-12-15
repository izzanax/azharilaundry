<?php

namespace Tests\Feature;

use App\Http\Controllers\PembayaranController;
use App\Models\Pengguna;
use App\Models\Transaksi;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class PembayaranTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array']);
        $this->withoutVite();
        Schema::create('pengguna', function ($t): void {
            $t->bigIncrements('nomor_pengguna');
            $t->string('nama_lengkap', 150);
            $t->string('nama_pengguna', 80);
            $t->string('alamat_surel', 100)->nullable();
            $t->string('nilai_hash_kata_sandi', 100);
            $t->string('peran_pengguna', 20)->nullable();
            $t->boolean('status_akun_aktif')->default(true);
            $t->dateTime('dibuat_pada')->useCurrent();
            $t->dateTime('diperbarui_pada')->nullable();
        });
        Schema::create('transaksi', function ($t): void {
            $t->bigIncrements('nomor_urutan_transaksi');
            $t->string('kode_transaksi', 40);
            $t->unsignedBigInteger('nomor_pelanggan');
            $t->unsignedBigInteger('nomor_pengguna_pembuat');
            $t->unsignedBigInteger('nomor_pengguna_kasir_penanggung_jawab')->nullable();
            $t->unsignedBigInteger('nomor_pengguna_pencatat')->nullable();
            $t->dateTime('waktu_transaksi');
            $t->date('tanggal_estimasi_selesai');
            $t->dateTime('estimasi_dikunci_pada')->nullable();
            $t->string('status_laundry', 30);
            $t->string('status_pembayaran', 20);
            $t->unsignedBigInteger('total_tagihan_rupiah');
            $t->string('kunci_pencegah_pengiriman_transaksi_ganda', 100);
            $t->dateTime('waktu_pengambilan')->nullable();
            $t->string('nama_pelanggan_saat_transaksi', 150);
            $t->string('nomor_telepon_pelanggan_saat_transaksi', 30);
            $t->text('alamat_pelanggan_saat_transaksi');
            $t->dateTime('dibuat_pada')->useCurrent();
            $t->dateTime('diperbarui_pada')->nullable();
        });
        Schema::create('pembayaran', function ($t): void {
            $t->bigIncrements('nomor_pembayaran');
            $t->unsignedBigInteger('nomor_urutan_transaksi');
            $t->unsignedBigInteger('jumlah_tagihan_dibayar_rupiah');
            $t->unsignedBigInteger('uang_diterima_rupiah');
            $t->unsignedBigInteger('uang_kembalian_rupiah')->nullable();
            $t->string('metode_pembayaran', 12)->default('tunai');
            $t->unsignedBigInteger('nomor_pengguna_penerima_uang');
            $t->unsignedBigInteger('nomor_pengguna_pencatat_pembayaran');
            $t->dateTime('waktu_penerimaan_uang');
            $t->string('status_catatan_pembayaran', 20)->default('sah');
            $t->string('kunci_pencegah_pencatatan_pembayaran_ganda', 100)->nullable()->unique();
            $t->unsignedBigInteger('nomor_transaksi_pembayaran_efektif')->nullable()->unique();
            $t->dateTime('dibuat_pada')->useCurrent();
            $t->dateTime('diperbarui_pada')->nullable();
        });
        Schema::create('penugasan_transaksi', function ($t): void {
            $t->bigIncrements('nomor_penugasan_transaksi');
            $t->unsignedBigInteger('nomor_urutan_transaksi');
            $t->unsignedBigInteger('nomor_pengguna_kasir');
            $t->unsignedBigInteger('nomor_pengguna_admin_pemberi');
            $t->dateTime('waktu_penugasan');
            $t->unsignedBigInteger('nomor_pengguna_admin_pencabut')->nullable();
            $t->dateTime('waktu_pencabutan')->nullable();
            $t->text('alasan_pencabutan')->nullable();
            $t->string('status_penugasan', 20)->default('aktif');
            $t->unsignedBigInteger('nomor_transaksi_penugasan_aktif')->nullable()->unique();
            $t->dateTime('dibuat_pada')->useCurrent();
            $t->dateTime('diperbarui_pada')->nullable();
        });
        Schema::create('catatan_aktivitas_pengguna', function ($t): void {
            $t->bigIncrements('nomor_catatan_aktivitas');
            $t->unsignedBigInteger('nomor_pengguna_pelaku')->nullable();
            $t->string('nama_tindakan', 100);
            $t->string('jenis_data_sasaran', 100);
            $t->unsignedBigInteger('nomor_data_sasaran')->nullable();
            $t->unsignedBigInteger('nomor_urutan_transaksi_terkait')->nullable();
            $t->unsignedBigInteger('nomor_pembayaran_terkait')->nullable();
            $t->unsignedBigInteger('nomor_pengguna_kasir_penerima_uang')->nullable();
            $t->unsignedBigInteger('jumlah_uang_diterima_rupiah')->nullable();
            $t->dateTime('waktu_penerimaan_sebenarnya')->nullable();
            $t->string('referensi_catatan_insiden', 100)->nullable();
            $t->text('hasil_pemeriksaan')->nullable();
            $t->string('status_pembayaran_sebelumnya', 16)->nullable();
            $t->string('status_pembayaran_sesudahnya', 16)->nullable();
            $t->unsignedBigInteger('jumlah_rupiah_sebelumnya')->nullable();
            $t->unsignedBigInteger('jumlah_rupiah_sesudahnya')->nullable();
            $t->string('kode_pengecualian_koreksi', 30)->nullable();
            $t->text('alasan_tindakan')->nullable();
            $t->json('data_sebelumnya')->nullable();
            $t->json('data_sesudahnya')->nullable();
            $t->string('nomor_permintaan', 100)->nullable();
            $t->dateTime('waktu_aktivitas');
        });
        Schema::create('riwayat_koreksi_pembayaran', function ($t): void {
            $t->bigIncrements('nomor_riwayat_koreksi_pembayaran');
            $t->unsignedBigInteger('nomor_pembayaran');
            $t->string('status_pembayaran_sebelumnya', 20)->nullable();
            $t->string('status_pembayaran_sesudahnya', 20)->nullable();
            $t->unsignedBigInteger('jumlah_rupiah_sebelumnya')->nullable();
            $t->unsignedBigInteger('jumlah_rupiah_sesudahnya')->nullable();
            $t->text('alasan_koreksi');
            $t->string('kode_pengecualian_koreksi', 20)->nullable();
            $t->unsignedBigInteger('nomor_pengguna_pengoreksi');
            $t->dateTime('waktu_koreksi');
        });
        Schema::create('catatan_rekonsiliasi_pembayaran', function ($t): void {
            $t->bigIncrements('nomor_catatan_rekonsiliasi');
            $t->unsignedBigInteger('nomor_urutan_transaksi')->nullable();
            $t->unsignedBigInteger('nomor_pembayaran')->nullable();
            $t->unsignedBigInteger('nomor_pengguna_kasir_penerima_uang');
            $t->unsignedBigInteger('nomor_pengguna_admin_pemeriksa');
            $t->unsignedBigInteger('jumlah_uang_diterima_rupiah');
            $t->dateTime('waktu_penerimaan_sebenarnya');
            $t->string('referensi_catatan_insiden', 100)->nullable();
            $t->text('alasan_pemeriksaan');
            $t->text('hasil_pemeriksaan');
            $t->dateTime('dicatat_pada')->useCurrent();
        });
    }

    public function test_pembayaran_pas_dan_kembalian_mencatat_penerima_pencatat_dan_status(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir);
        $this->actingAs($kasir)->post(route('pembayaran.simpan', $transaksi), ['uang_diterima_rupiah' => 12000, 'kunci_pencegah_pencatatan_pembayaran_ganda' => (string) Str::uuid()])->assertRedirect();
        $p = DB::table('pembayaran')->first();
        $this->assertSame(12000, (int) $p->uang_diterima_rupiah);
        $this->assertSame(0, (int) $p->uang_kembalian_rupiah);
        $this->assertSame($kasir->getKey(), $p->nomor_pengguna_penerima_uang);
        $this->assertSame($kasir->getKey(), $p->nomor_pengguna_pencatat_pembayaran);
        $this->assertSame('lunas', DB::table('transaksi')->value('status_pembayaran'));
    }

    public function test_uang_lebih_menghitung_kembalian_dan_total_browser_diabaikan(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir);
        $this->actingAs($kasir)->post(route('pembayaran.simpan', $transaksi), ['uang_diterima_rupiah' => 15000, 'total_tagihan_rupiah' => 1, 'kunci_pencegah_pencatatan_pembayaran_ganda' => (string) Str::uuid()]);
        $this->assertSame(3000, (int) DB::table('pembayaran')->value('uang_kembalian_rupiah'));
        $this->assertSame(12000, (int) DB::table('pembayaran')->value('jumlah_tagihan_dibayar_rupiah'));
    }

    public function test_nominal_invalid_ditolak(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir);
        $this->actingAs($kasir);
        foreach ([0, -1, '1.5', 11999] as $uang) {
            $this->post(route('pembayaran.simpan', $transaksi), ['uang_diterima_rupiah' => $uang, 'kunci_pencegah_pencatatan_pembayaran_ganda' => (string) Str::uuid()])->assertSessionHasErrors();
        }
        $this->assertSame('belum_dibayar', DB::table('transaksi')->value('status_pembayaran'));
        $this->assertSame(0, DB::table('pembayaran')->count());
    }

    public function test_retry_idempotent_dan_pembayaran_lunas_tidak_dibayar_kedua_kali(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir);
        $key = (string) Str::uuid();
        $this->actingAs($kasir);
        $payload = ['uang_diterima_rupiah' => 12000, 'kunci_pencegah_pencatatan_pembayaran_ganda' => $key];
        $this->post(route('pembayaran.simpan', $transaksi), $payload)->assertRedirect();
        $this->post(route('pembayaran.simpan', $transaksi), $payload)->assertRedirect();
        $this->assertSame(1, DB::table('pembayaran')->count());
        $this->post(route('pembayaran.simpan', $transaksi), ['uang_diterima_rupiah' => 12000, 'kunci_pencegah_pencatatan_pembayaran_ganda' => (string) Str::uuid()])->assertSessionHasErrors('pembayaran');
    }

    public function test_kegagalan_simpan_membuat_status_tetap_belum_dibayar(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir);
        $this->actingAs($kasir);
        DB::listen(function ($query): void {
            if (str_contains(strtolower($query->sql), 'insert into "pembayaran"')) {
                throw new \RuntimeException('Gagal simpan sintetis');
            }
        });
        $this->withoutExceptionHandling();
        $this->expectException(\RuntimeException::class);
        try {
            $this->post(route('pembayaran.simpan', $transaksi), ['uang_diterima_rupiah' => 12000, 'kunci_pencegah_pencatatan_pembayaran_ganda' => (string) Str::uuid()]);
        } finally {
            $this->assertSame('belum_dibayar', DB::table('transaksi')->value('status_pembayaran'));
            $this->assertSame(0, DB::table('pembayaran')->count());
        }
    }

    public function test_koreksi_pembayaran_wajib_alasan(): void
    {
        $kasir = $this->pengguna('kasir');
        $admin = $this->pengguna('admin');
        $transaksi = $this->transaksi($kasir, 'sudah_diambil', 'lunas');
        $this->bayarLangsung($transaksi, $kasir);
        $this->actingAs($admin)->post(route('admin.pembayaran.koreksi', $transaksi), ['alasan_koreksi' => ''])->assertSessionHasErrors('alasan_koreksi');
        $this->assertSame('sudah_diambil', DB::table('transaksi')->value('status_laundry'));
        $this->assertSame('lunas', DB::table('transaksi')->value('status_pembayaran'));
    }

    public function test_error_lain_bukan_duplicate_idempotency(): void
    {
        $foreignKey = $this->exception('mysql', ['23000', 1452, 'foreign key fails']);
        $uniqueLain = $this->exception('mysql', ['23000', 1062, "Duplicate entry 'x' for key 'uq_pembayaran_satu_catatan_efektif'"]);
        $this->assertFalse($this->klasifikasi($foreignKey));
        $this->assertFalse($this->klasifikasi($uniqueLain));
    }

    public function test_gangguan_koneksi_menghasilkan_peringatan_tanpa_minta_bayar_ulang(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir);
        $key = (string) Str::uuid();
        $this->actingAs($kasir);
        DB::listen(function ($query): void {
            if (str_contains(strtolower($query->sql), 'insert into "pembayaran"')) {
                $pdo = new \PDOException('Lost connection to MySQL server during query', 2013);
                $pdo->errorInfo = ['HY000', 2013, 'Lost connection to MySQL server during query'];
                throw new QueryException('sqlite', 'insert into pembayaran', [], $pdo);
            }
        });

        $this->post(route('pembayaran.simpan', $transaksi), [
            'uang_diterima_rupiah' => 12000,
            'kunci_pencegah_pencatatan_pembayaran_ganda' => $key,
        ])->assertSessionHas('hasil_pembayaran_belum_pasti')
            ->assertSessionHas('_old_input.kunci_pencegah_pencatatan_pembayaran_ganda', $key);
        $this->get(route('pembayaran.form', $transaksi))->assertSee('Hasil pencatatan belum dapat dipastikan')
            ->assertSee('Jangan meminta atau menerima pembayaran ulang')->assertSee($key);
        $this->assertSame('belum_dibayar', DB::table('transaksi')->value('status_pembayaran'));
    }

    public function test_integrity_error_non_koneksi_dilemparkan_bukan_disebut_gagal_atau_duplicate(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir);
        $this->actingAs($kasir);
        DB::listen(function ($query): void {
            if (str_contains(strtolower($query->sql), 'insert into "pembayaran"')) {
                $pdo = new \PDOException('SQL syntax error', 1064);
                $pdo->errorInfo = ['42000', 1064, 'SQL syntax error'];
                throw new QueryException('sqlite', 'insert into pembayaran', [], $pdo);
            }
        });
        $this->withoutExceptionHandling();
        $this->expectException(QueryException::class);
        $this->post(route('pembayaran.simpan', $transaksi), [
            'uang_diterima_rupiah' => 12000,
            'kunci_pencegah_pencatatan_pembayaran_ganda' => (string) Str::uuid(),
        ]);
    }

    public function test_retry_dengan_key_yang_sudah_tersimpan_tidak_membuat_pembayaran_kedua(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = $this->transaksi($kasir);
        $key = (string) Str::uuid();
        $this->actingAs($kasir);
        $payload = ['uang_diterima_rupiah' => 12000, 'kunci_pencegah_pencatatan_pembayaran_ganda' => $key];
        $this->post(route('pembayaran.simpan', $transaksi), $payload)->assertRedirect();
        $this->post(route('pembayaran.simpan', $transaksi), $payload)->assertRedirect();
        $this->assertSame(1, DB::table('pembayaran')->count());
    }

    public function test_pengguna_tak_berhak_owner_dan_guest_ditolak(): void
    {
        $pemilik = $this->pengguna('kasir');
        $lain = $this->pengguna('kasir');
        $transaksi = $this->transaksi($pemilik);
        $this->get(route('pembayaran.form', $transaksi))->assertRedirect(route('masuk'));
        $this->actingAs($lain)->post(route('pembayaran.simpan', $transaksi), ['uang_diterima_rupiah' => 12000, 'kunci_pencegah_pencatatan_pembayaran_ganda' => (string) Str::uuid()])->assertForbidden();
        auth()->logout();
        auth()->forgetGuards();
        session()->flush();
        $this->actingAs($this->pengguna('owner'))->post(route('pembayaran.simpan', $transaksi), ['uang_diterima_rupiah' => 12000, 'kunci_pencegah_pencatatan_pembayaran_ganda' => (string) Str::uuid()])->assertForbidden();
    }

    public function test_admin_rekonsiliasi_memisahkan_kasir_penerima_dan_admin_pemeriksa(): void
    {
        $kasir = $this->pengguna('kasir');
        $admin = $this->pengguna('admin');
        $transaksi = $this->transaksi($kasir);
        $key = (string) Str::uuid();
        $this->actingAs($admin)->post(route('admin.pembayaran.rekonsiliasi', $transaksi), ['nomor_pengguna_kasir_penerima_uang' => $kasir->getKey(), 'jumlah_uang_diterima_rupiah' => 12000, 'kunci_pencegah_pencatatan_pembayaran_ganda' => $key, 'alasan_pemeriksaan' => 'Catatan belum tersimpan', 'hasil_pemeriksaan' => 'Uang diterima terkonfirmasi'])->assertRedirect();
        $catatan = DB::table('catatan_aktivitas_pengguna')->where('nama_tindakan', 'pembayaran_direkonsiliasi')->first();
        $this->assertSame($kasir->getKey(), $catatan->nomor_pengguna_kasir_penerima_uang);
        $this->assertSame($admin->getKey(), $catatan->nomor_pengguna_pelaku);
        $this->assertSame('lunas', DB::table('transaksi')->value('status_pembayaran'));
        $pembayaran = DB::table('pembayaran')->first();
        $this->assertSame($kasir->getKey(), $pembayaran->nomor_pengguna_penerima_uang);
        $this->assertSame($admin->getKey(), $pembayaran->nomor_pengguna_pencatat_pembayaran);
        $this->assertSame($pembayaran->nomor_pembayaran, $catatan->nomor_pembayaran_terkait);
        $this->assertSame($key, $catatan->referensi_catatan_insiden);
    }

    public function test_admin_dapat_merekonsiliasi_catatan_yang_sudah_lunas_setelah_respons_hilang(): void
    {
        $kasir = $this->pengguna('kasir');
        $admin = $this->pengguna('admin');
        $transaksi = $this->transaksi($kasir, 'diproses', 'lunas');
        $nomorPembayaran = $this->bayarLangsung($transaksi, $kasir);
        $key = (string) Str::uuid();
        DB::table('pembayaran')->where('nomor_pembayaran', $nomorPembayaran)
            ->update(['kunci_pencegah_pencatatan_pembayaran_ganda' => $key]);

        $this->actingAs($admin)->get(route('admin.pembayaran.rekonsiliasi.form', $transaksi))->assertOk();
        $this->post(route('admin.pembayaran.rekonsiliasi', $transaksi), [
            'nomor_pengguna_kasir_penerima_uang' => $kasir->getKey(),
            'jumlah_uang_diterima_rupiah' => 12000,
            'kunci_pencegah_pencatatan_pembayaran_ganda' => $key,
            'alasan_pemeriksaan' => 'Kasir menyatakan uang sudah diterima',
            'hasil_pemeriksaan' => 'Pembayaran tersimpan ditemukan dengan kunci yang sama',
        ])->assertSessionHas('status', 'Rekonsiliasi berhasil dikaitkan dengan catatan pembayaran yang tersimpan.');

        $catatan = DB::table('catatan_aktivitas_pengguna')->where('nama_tindakan', 'pembayaran_direkonsiliasi')->first();
        $this->assertSame($nomorPembayaran, $catatan->nomor_pembayaran_terkait);
        $this->assertSame($kasir->getKey(), $catatan->nomor_pengguna_kasir_penerima_uang);
        $this->assertSame($admin->getKey(), $catatan->nomor_pengguna_pelaku);
        $this->assertSame(1, DB::table('pembayaran')->count());
        $this->assertSame('lunas', DB::table('transaksi')->value('status_pembayaran'));
    }

    public function test_koreksi_g1d3_mempertahankan_status_laundry_dan_mencatat_alasan(): void
    {
        $kasir = $this->pengguna('kasir');
        $admin = $this->pengguna('admin');
        $transaksi = $this->transaksi($kasir, 'sudah_diambil', 'lunas');
        $p = $this->bayarLangsung($transaksi, $kasir);
        $this->actingAs($admin)->post(route('admin.pembayaran.koreksi', $transaksi), ['alasan_koreksi' => 'Salah catat, uang tidak diterima'])->assertRedirect();
        $this->assertSame('sudah_diambil', DB::table('transaksi')->value('status_laundry'));
        $this->assertSame('belum_dibayar', DB::table('transaksi')->value('status_pembayaran'));
        $this->assertSame('dikoreksi', DB::table('pembayaran')->where('nomor_pembayaran', $p)->value('status_catatan_pembayaran'));
        $this->assertSame('G1-D3', DB::table('catatan_aktivitas_pengguna')->where('nama_tindakan', 'pembayaran_dikoreksi')->value('kode_pengecualian_koreksi'));
        $this->post(route('admin.pembayaran.koreksi', $transaksi), ['alasan_koreksi' => ''])->assertSessionHasErrors('alasan_koreksi');
    }

    private function pengguna(string $peran): Pengguna
    {
        static $i = 0;
        $i++;

        return Pengguna::query()->create(['nama_lengkap' => 'Uji', 'nama_pengguna' => 'u'.$i, 'nilai_hash_kata_sandi' => Hash::make('password-uji-12345'), 'peran_pengguna' => $peran, 'status_akun_aktif' => true]);
    }

    private function transaksi(Pengguna $kasir, string $statusLaundry = 'diproses', string $statusBayar = 'belum_dibayar'): Transaksi
    {
        $id = DB::table('transaksi')->insertGetId(['kode_transaksi' => 'AZH-20261122-'.str_pad((string) (DB::table('transaksi')->count() + 1), 4, '0', STR_PAD_LEFT), 'nomor_pelanggan' => DB::table('transaksi')->count() + 1, 'nomor_pengguna_pembuat' => $kasir->getKey(), 'waktu_transaksi' => now(), 'tanggal_estimasi_selesai' => now()->toDateString(), 'status_laundry' => $statusLaundry, 'status_pembayaran' => $statusBayar, 'total_tagihan_rupiah' => 12000, 'kunci_pencegah_pengiriman_transaksi_ganda' => (string) Str::uuid(), 'nama_pelanggan_saat_transaksi' => 'Pelanggan', 'nomor_telepon_pelanggan_saat_transaksi' => '081', 'alamat_pelanggan_saat_transaksi' => 'Alamat']);

        return Transaksi::query()->findOrFail($id);
    }

    private function bayarLangsung(object $transaksi, Pengguna $kasir): int
    {
        return DB::table('pembayaran')->insertGetId(['nomor_urutan_transaksi' => $transaksi->nomor_urutan_transaksi, 'jumlah_tagihan_dibayar_rupiah' => 12000, 'uang_diterima_rupiah' => 12000, 'uang_kembalian_rupiah' => 0, 'metode_pembayaran' => 'tunai', 'nomor_pengguna_penerima_uang' => $kasir->getKey(), 'nomor_pengguna_pencatat_pembayaran' => $kasir->getKey(), 'waktu_penerimaan_uang' => now(), 'status_catatan_pembayaran' => 'sah', 'kunci_pencegah_pencatatan_pembayaran_ganda' => (string) Str::uuid(), 'nomor_transaksi_pembayaran_efektif' => $transaksi->nomor_urutan_transaksi]);
    }

    private function exception(string $koneksi, array $info): QueryException
    {
        $pdo = new \PDOException($info[2], $info[1]);
        $pdo->errorInfo = $info;

        return new QueryException($koneksi, 'insert into pembayaran', [], $pdo);
    }

    private function klasifikasi(QueryException $exception): bool
    {
        $metode = new \ReflectionMethod(PembayaranController::class, 'duplikatKunci');

        return $metode->invoke(new PembayaranController, $exception);
    }
}
