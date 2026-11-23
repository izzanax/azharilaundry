<?php

namespace Tests\Feature;

use App\Http\Controllers\TransaksiController;
use App\Models\Layanan;
use App\Models\Pengguna;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class TransaksiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array']);
        $this->withoutVite();
        Schema::create('pengguna', function ($t): void {
            $t->bigIncrements('nomor_pengguna');
            $t->string('nama_lengkap', 150);
            $t->string('nama_pengguna', 80)->unique();
            $t->string('alamat_surel', 100)->nullable()->unique();
            $t->string('nilai_hash_kata_sandi', 100);
            $t->string('peran_pengguna', 20)->nullable();
            $t->boolean('status_akun_aktif')->default(true);
            $t->dateTime('alamat_surel_terverifikasi_pada')->nullable();
            $t->string('token_pengingat_sesi', 100)->nullable();
            $t->dateTime('dibuat_pada')->useCurrent();
            $t->dateTime('diperbarui_pada')->nullable();
        });
        Schema::create('layanan', function ($t): void {
            $t->bigIncrements('nomor_layanan');
            $t->string('nama_layanan', 120)->unique();
            $t->string('satuan_perhitungan', 10);
            $t->unsignedBigInteger('tarif_per_satuan_rupiah');
            $t->unsignedSmallInteger('lama_pengerjaan_hari');
            $t->dateTime('dibuat_pada')->useCurrent();
            $t->dateTime('diperbarui_pada')->nullable();
        });
        Schema::create('pelanggan', function ($t): void {
            $t->bigIncrements('nomor_pelanggan');
            $t->string('kode_pelanggan', 32)->unique();
            $t->string('nama_pelanggan', 150);
            $t->string('nomor_telepon', 30);
            $t->text('alamat_lengkap');
            $t->unsignedBigInteger('nomor_pengguna_pembuat');
            $t->dateTime('dibuat_pada')->useCurrent();
            $t->dateTime('diperbarui_pada')->nullable();
        });
        Schema::create('penghitung_nomor_transaksi', function ($t): void {
            $t->date('tanggal_operasional')->primary();
            $t->unsignedInteger('nomor_terakhir_digunakan')->default(0);
            $t->dateTime('diperbarui_pada')->useCurrent();
        });
        Schema::create('transaksi', function ($t): void {
            $t->bigIncrements('nomor_urutan_transaksi');
            $t->string('kode_transaksi', 40)->unique();
            $t->unsignedBigInteger('nomor_pelanggan')->unique();
            $t->unsignedBigInteger('nomor_pengguna_pembuat');
            $t->unsignedBigInteger('nomor_pengguna_kasir_penanggung_jawab')->nullable();
            $t->unsignedBigInteger('nomor_pengguna_pencatat')->nullable();
            $t->dateTime('waktu_transaksi');
            $t->date('tanggal_estimasi_selesai');
            $t->dateTime('estimasi_dikunci_pada')->nullable();
            $t->string('status_laundry', 30);
            $t->string('status_pembayaran', 20);
            $t->unsignedBigInteger('total_tagihan_rupiah');
            $t->string('kunci_pencegah_pengiriman_transaksi_ganda', 100)->unique();
            $t->dateTime('waktu_pengambilan')->nullable();
            $t->string('nama_pelanggan_saat_transaksi', 150);
            $t->string('nomor_telepon_pelanggan_saat_transaksi', 30);
            $t->text('alamat_pelanggan_saat_transaksi');
            $t->dateTime('dibuat_pada')->useCurrent();
            $t->dateTime('diperbarui_pada')->nullable();
        });
        Schema::create('rincian_transaksi', function ($t): void {
            $t->bigIncrements('nomor_rincian_transaksi');
            $t->unsignedBigInteger('nomor_urutan_transaksi');
            $t->unsignedBigInteger('nomor_layanan');
            $t->string('nama_layanan_saat_transaksi', 120);
            $t->string('satuan_saat_transaksi', 10);
            $t->unsignedInteger('jumlah_layanan');
            $t->unsignedBigInteger('tarif_satuan_saat_transaksi_rupiah');
            $t->unsignedSmallInteger('lama_pengerjaan_saat_transaksi_hari');
            $t->unsignedBigInteger('subtotal_rupiah');
            $t->dateTime('dibuat_pada')->useCurrent();
        });
        Layanan::query()->create(['nama_layanan' => 'Cuci Reguler', 'satuan_perhitungan' => 'kg', 'tarif_per_satuan_rupiah' => 7000, 'lama_pengerjaan_hari' => 2]);
        Layanan::query()->create(['nama_layanan' => 'Cuci Sepatu', 'satuan_perhitungan' => 'pasang', 'tarif_per_satuan_rupiah' => 35000, 'lama_pengerjaan_hari' => 1]);
    }

    public function test_kasir_membuat_transaksi_multi_layanan_snapshot_dan_nomor(): void
    {
        $kasir = $this->buatKasir();
        $this->actingAs($kasir);
        $this->post(route('transaksi.simpan'), $this->payload())->assertRedirect();
        $transaksi = DB::table('transaksi')->first();
        $this->assertSame('AZH-'.now('Asia/Jakarta')->format('Ymd').'-0001', $transaksi->kode_transaksi);
        $this->assertSame(77000, (int) $transaksi->total_tagihan_rupiah);
        $this->assertSame('diproses', $transaksi->status_laundry);
        $this->assertSame('belum_dibayar', $transaksi->status_pembayaran);
        $this->assertSame('Nama Uji', $transaksi->nama_pelanggan_saat_transaksi);
        $this->assertSame(2, DB::table('rincian_transaksi')->count());
        $this->assertSame(7000, (int) DB::table('rincian_transaksi')->where('nama_layanan_saat_transaksi', 'Cuci Reguler')->value('tarif_satuan_saat_transaksi_rupiah'));
    }

    public function test_estimasi_awal_menggunakan_durasi_terlama_dan_hari_kalender_jakarta(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-22 17:30:00', 'UTC'));
        try {
            $this->actingAs($this->buatKasir())->post(route('transaksi.simpan'), $this->payload())->assertRedirect();
            $transaksi = DB::table('transaksi')->first();
            $this->assertSame('2026-11-23', Carbon::parse($transaksi->waktu_transaksi, 'UTC')->timezone('Asia/Jakarta')->toDateString());
            $this->assertSame('2026-11-25', Carbon::parse($transaksi->tanggal_estimasi_selesai)->toDateString());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_idempotensi_mencegah_pelanggan_dan_transaksi_ganda(): void
    {
        $this->actingAs($this->buatKasir());
        $payload = $this->payload();
        $this->post(route('transaksi.simpan'), $payload)->assertRedirect();
        $this->post(route('transaksi.simpan'), $payload)->assertRedirect();
        $this->assertSame(1, DB::table('transaksi')->count());
        $this->assertSame(1, DB::table('pelanggan')->count());
    }

    public function test_counter_tanggal_yang_sudah_ada_dilanjutkan(): void
    {
        DB::table('penghitung_nomor_transaksi')->insert(['tanggal_operasional' => now('Asia/Jakarta')->toDateString(), 'nomor_terakhir_digunakan' => 7]);
        $this->actingAs($this->buatKasir())->post(route('transaksi.simpan'), $this->payload());
        $this->assertSame('AZH-'.now('Asia/Jakarta')->format('Ymd').'-0008', DB::table('transaksi')->value('kode_transaksi'));
    }

    public function test_duplicate_idempotency_key_mysql_diklasifikasikan_spesifik(): void
    {
        $exception = $this->buatQueryException('mysql', ['23000', 1062, "Duplicate entry 'abc' for key 'transaksi.uq_transaksi_kunci_idempotensi'"]);
        $this->assertTrue($this->klasifikasikanIdempotensi($exception));
    }

    public function test_error_integritas_lain_bukan_duplicate_idempotency(): void
    {
        $foreignKey = $this->buatQueryException('mysql', ['23000', 1452, 'Cannot add or update a child row']);
        $uniqueLain = $this->buatQueryException('mysql', ['23000', 1062, "Duplicate entry 'x' for key 'transaksi.uq_transaksi_kode'"]);
        $namaIndeksMirip = $this->buatQueryException('mysql', ['23000', 1062, "Duplicate entry 'x' for key 'transaksi.uq_transaksi_kunci_idempotensi_lain'"]);
        $this->assertFalse($this->klasifikasikanIdempotensi($foreignKey));
        $this->assertFalse($this->klasifikasikanIdempotensi($uniqueLain));
        $this->assertFalse($this->klasifikasikanIdempotensi($namaIndeksMirip));
    }

    public function test_duplicate_idempotency_sqlite_diklasifikasikan_spesifik(): void
    {
        $exception = $this->buatQueryException('sqlite', ['23000', 19, 'UNIQUE constraint failed: transaksi.kunci_pencegah_pengiriman_transaksi_ganda']);
        $foreignKey = $this->buatQueryException('sqlite', ['23000', 19, 'FOREIGN KEY constraint failed']);
        $this->assertTrue($this->klasifikasikanIdempotensi($exception));
        $this->assertFalse($this->klasifikasikanIdempotensi($foreignKey));
    }

    public function test_kasir_dapat_membuat_transaksi_satu_layanan_dan_guest_ditolak(): void
    {
        $this->get(route('transaksi.buat'))->assertRedirect(route('masuk'));
        $this->actingAs($this->buatKasir())->get(route('transaksi.buat'))->assertOk();
        $payload = $this->payload();
        $payload['rincian'] = [['nomor_layanan' => 1, 'jumlah_layanan' => 2]];
        $this->post(route('transaksi.simpan'), $payload)->assertRedirect();
        $this->assertSame(14000, (int) DB::table('transaksi')->value('total_tagihan_rupiah'));
    }

    public function test_formulir_layanan_menampilkan_nama_dan_memisahkan_metadata_dari_nilai_tampilan(): void
    {
        $response = $this->actingAs($this->buatKasir())->get(route('transaksi.buat'))->assertOk();
        $html = $response->getContent();

        $this->assertSame(1, preg_match('/<option value="1" data-harga="7000" data-satuan="kg"\s*>Cuci Reguler<\/option>/', $html));
        $this->assertSame(1, preg_match('/<option value="2" data-harga="35000" data-satuan="pasang"\s*>Cuci Sepatu<\/option>/', $html));
        $this->assertStringNotContainsString('>kg</option>', $html);
        $this->assertStringNotContainsString('>pasang</option>', $html);
        $this->assertStringContainsString('data-role="satuan"', $html);
        $this->assertStringContainsString('data-role="harga"', $html);
        $this->assertStringContainsString('data-role="subtotal"', $html);
        $this->assertStringContainsString('baris.querySelector(\'[data-role="harga"]\')', $html);
        $this->assertStringContainsString('baris.querySelector(\'[data-role="satuan"]\')', $html);
    }

    public function test_nama_telepon_dan_setiap_rincian_wajib(): void
    {
        $this->actingAs($this->buatKasir());
        foreach (['nama_pelanggan', 'nomor_telepon', 'alamat_lengkap'] as $kolom) {
            $payload = $this->payload();
            $payload[$kolom] = '';
            $this->post(route('transaksi.simpan'), $payload)->assertSessionHasErrors($kolom);
        }
        $payload = $this->payload();
        $payload['rincian'] = [];
        $this->post(route('transaksi.simpan'), $payload)->assertSessionHasErrors('rincian');
    }

    public function test_telepon_duplikat_membuat_pelanggan_baru(): void
    {
        $this->actingAs($this->buatKasir());
        $payload = $this->payload();
        $this->post(route('transaksi.simpan'), $payload);
        $payload['kunci_pencegah_pengiriman_transaksi_ganda'] = (string) Str::uuid();
        $this->post(route('transaksi.simpan'), $payload);
        $this->assertSame(2, DB::table('pelanggan')->where('nomor_telepon', '08123456789')->count());
    }

    public function test_nilai_layanan_dari_browser_diabaikan_dan_harga_db_dipakai(): void
    {
        $this->actingAs($this->buatKasir());
        $payload = $this->payload();
        $payload['rincian'][0]['harga'] = 1;
        $payload['rincian'][0]['nomor_layanan'] = 1;
        $this->post(route('transaksi.simpan'), $payload);
        $this->assertSame(77000, (int) DB::table('transaksi')->value('total_tagihan_rupiah'));
    }

    public function test_data_pelanggan_wajib_dan_kuantitas_valid(): void
    {
        $this->actingAs($this->buatKasir());
        foreach ([0, -1, '1.5'] as $jumlah) {
            $payload = $this->payload();
            $payload['rincian'][0]['jumlah_layanan'] = $jumlah;
            $this->post(route('transaksi.simpan'), $payload)->assertSessionHasErrors('rincian.0.jumlah_layanan');
        }
        $payload = $this->payload();
        $payload['alamat_lengkap'] = '';
        $this->post(route('transaksi.simpan'), $payload)->assertSessionHasErrors('alamat_lengkap');
        $this->assertSame(0, DB::table('transaksi')->count());
    }

    public function test_layanan_invalid_ditolak_dan_owner_tidak_dapat_membuat(): void
    {
        $payload = $this->payload();
        $payload['rincian'][0]['nomor_layanan'] = 999;
        $this->actingAs($this->buatKasir())->post(route('transaksi.simpan'), $payload)->assertSessionHasErrors('rincian');
        $this->actingAs($this->buatKasir(Pengguna::PERAN_OWNER))->post(route('transaksi.simpan'), $this->payload())->assertForbidden();
    }

    public function test_gagal_simpan_rincian_rollback_seluruh_transaksi(): void
    {
        $this->actingAs($this->buatKasir());
        DB::listen(function ($query): void {
            if (str_starts_with(strtolower(ltrim($query->sql)), 'insert into "rincian_transaksi"')) {
                throw new \RuntimeException('Simulasi kegagalan simpan rincian');
            }
        });
        $this->withoutExceptionHandling();
        $this->expectException(\RuntimeException::class);
        try {
            $this->post(route('transaksi.simpan'), $this->payload());
        } finally {
            $this->assertSame(0, DB::table('pelanggan')->count());
            $this->assertSame(0, DB::table('transaksi')->count());
        }
    }

    private function buatKasir(string $peran = Pengguna::PERAN_KASIR): Pengguna
    {
        static $nomor = 0;
        $nomor++;

        return Pengguna::query()->create(['nama_lengkap' => 'Kasir Uji', 'nama_pengguna' => 'kasir'.$nomor, 'alamat_surel' => null,
            'nilai_hash_kata_sandi' => Hash::make('password-uji-12345'), 'peran_pengguna' => $peran, 'status_akun_aktif' => true]);
    }

    private function payload(): array
    {
        return ['kunci_pencegah_pengiriman_transaksi_ganda' => (string) Str::uuid(), 'nama_pelanggan' => 'Nama Uji', 'nomor_telepon' => '08123456789',
            'alamat_lengkap' => 'Alamat Uji', 'rincian' => [['nomor_layanan' => 1, 'jumlah_layanan' => 6], ['nomor_layanan' => 2, 'jumlah_layanan' => 1]]];
    }

    private function buatQueryException(string $koneksi, array $info): QueryException
    {
        $pdo = new \PDOException($info[2], $info[1]);
        $pdo->errorInfo = $info;

        return new QueryException($koneksi, 'insert into transaksi', [], $pdo);
    }

    private function klasifikasikanIdempotensi(QueryException $exception): bool
    {
        $metode = new \ReflectionMethod(TransaksiController::class, 'merupakanKonflikIdempotensi');

        return $metode->invoke(new TransaksiController, $exception);
    }
}
