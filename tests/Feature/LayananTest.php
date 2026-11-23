<?php

namespace Tests\Feature;

use App\Http\Controllers\LayananController;
use App\Models\Layanan;
use App\Models\Pengguna;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LayananTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);
        config(['session.driver' => 'array', 'cache.default' => 'array']);
        $this->withoutVite();
        Schema::create('pengguna', function ($tabel): void {
            $tabel->bigIncrements('nomor_pengguna');
            $tabel->string('nama_lengkap', 150);
            $tabel->string('nama_pengguna', 80)->unique();
            $tabel->string('alamat_surel', 100)->nullable()->unique();
            $tabel->string('nilai_hash_kata_sandi', 100);
            $tabel->string('peran_pengguna', 20)->nullable();
            $tabel->boolean('status_akun_aktif')->default(true);
            $tabel->dateTime('alamat_surel_terverifikasi_pada')->nullable();
            $tabel->string('token_pengingat_sesi', 100)->nullable();
            $tabel->dateTime('dibuat_pada')->useCurrent();
            $tabel->dateTime('diperbarui_pada')->nullable();
        });
        Schema::create('layanan', function ($tabel): void {
            $tabel->bigIncrements('nomor_layanan');
            $tabel->string('nama_layanan', 120)->unique();
            $tabel->string('satuan_perhitungan', 10);
            $tabel->unsignedBigInteger('tarif_per_satuan_rupiah');
            $tabel->unsignedSmallInteger('lama_pengerjaan_hari');
            $tabel->dateTime('dibuat_pada')->useCurrent();
            $tabel->dateTime('diperbarui_pada')->nullable();
        });
    }

    public function test_admin_dapat_melihat_menambah_dan_mengubah_layanan(): void
    {
        $admin = $this->buatPengguna(Pengguna::PERAN_ADMIN);
        $this->actingAs($admin)->get(route('layanan.index'))->assertOk();
        $this->post(route('layanan.admin.simpan'), $this->dataLayanan())->assertRedirect(route('layanan.index'));
        $layanan = Layanan::query()->firstOrFail();
        $this->assertSame(9500, $layanan->tarif_per_satuan_rupiah);
        $this->put(route('layanan.admin.ubah', $layanan), $this->dataLayanan(['tarif_per_satuan_rupiah' => 10500]))
            ->assertRedirect(route('layanan.index'));
        $this->assertSame(10500, $layanan->fresh()->tarif_per_satuan_rupiah);
        $this->put(route('layanan.admin.ubah', $layanan), $this->dataLayanan())->assertRedirect(route('layanan.index'));
        $this->assertSame('Layanan Uji', $layanan->fresh()->nama_layanan);
    }

    public function test_nama_layanan_duplikat_ditolak_dan_edit_sendiri_diizinkan(): void
    {
        $pertama = Layanan::query()->create($this->dataLayanan());
        $kedua = Layanan::query()->create($this->dataLayanan(['nama_layanan' => 'Layanan Kedua']));
        $this->actingAs($this->buatPengguna(Pengguna::PERAN_ADMIN));
        $this->put(route('layanan.admin.ubah', $pertama), $this->dataLayanan())->assertRedirect(route('layanan.index'));
        $this->put(route('layanan.admin.ubah', $kedua), $this->dataLayanan())->assertSessionHasErrors('nama_layanan');
        $this->assertDatabaseCount('layanan', 2);
    }

    public function test_mysql_duplicate_index_nama_layanan_diklasifikasikan(): void
    {
        $exception = $this->buatQueryException('mysql', ['23000', 1062, "Duplicate entry 'Layanan Uji' for key 'layanan.uq_layanan_nama'"]);
        $this->assertTrue($this->klasifikasikanKonflikNama($exception));
    }

    public function test_mysql_foreign_key_bukan_konflik_nama(): void
    {
        $exception = $this->buatQueryException('mysql', ['23000', 1452, 'Cannot add or update a child row: a foreign key constraint fails']);
        $this->assertFalse($this->klasifikasikanKonflikNama($exception));
    }

    public function test_mysql_duplicate_index_lain_bukan_konflik_nama(): void
    {
        $exception = $this->buatQueryException('mysql', ['23000', 1062, "Duplicate entry '1' for key 'layanan.PRIMARY'"]);
        $this->assertFalse($this->klasifikasikanKonflikNama($exception));
    }

    public function test_mysql_integrity_error_lain_bukan_konflik_nama(): void
    {
        $exception = $this->buatQueryException('mysql', ['23000', 3819, 'Check constraint is violated']);
        $this->assertFalse($this->klasifikasikanKonflikNama($exception));
    }

    public function test_sqlite_duplicate_kolom_nama_diklasifikasikan(): void
    {
        $exception = $this->buatQueryException('sqlite', ['23000', 19, 'UNIQUE constraint failed: layanan.nama_layanan']);
        $this->assertTrue($this->klasifikasikanKonflikNama($exception));
    }

    public function test_sqlite_foreign_key_bukan_konflik_nama(): void
    {
        $exception = $this->buatQueryException('sqlite', ['23000', 19, 'FOREIGN KEY constraint failed']);
        $this->assertFalse($this->klasifikasikanKonflikNama($exception));
    }

    public function test_sqlite_unique_tabel_atau_kolom_lain_bukan_konflik_nama(): void
    {
        $exception = $this->buatQueryException('sqlite', ['23000', 19, 'UNIQUE constraint failed: layanan.nomor_layanan']);
        $this->assertFalse($this->klasifikasikanKonflikNama($exception));
    }

    public function test_mysql_error_code_benar_tetapi_indeks_salah_bukan_konflik_nama(): void
    {
        $exception = $this->buatQueryException('mysql', ['23000', 1062, "Duplicate entry 'x' for key 'uq_layanan_nama_tandingan'"]);
        $this->assertFalse($this->klasifikasikanKonflikNama($exception));
    }

    private function buatQueryException(string $koneksi, array $info): QueryException
    {
        $pdo = new \PDOException($info[2], $info[1]);
        $pdo->errorInfo = $info;

        return new QueryException($koneksi, 'insert into layanan', [], $pdo);
    }

    private function klasifikasikanKonflikNama(QueryException $exception): bool
    {
        $pengendali = new \ReflectionMethod(LayananController::class, 'merupakanKonflikNamaLayanan');
        $pengendali->setAccessible(true);

        return $pengendali->invoke(new LayananController, $exception);
    }

    public function test_kasir_dan_owner_dapat_melihat_layanan(): void
    {
        Layanan::query()->create($this->dataLayanan());
        foreach ([Pengguna::PERAN_KASIR, Pengguna::PERAN_OWNER] as $peran) {
            $this->actingAs($this->buatPengguna($peran))->get(route('layanan.index'))->assertOk();
            auth()->logout();
        }
    }

    public function test_kasir_dan_owner_ditolak_mengubah_layanan(): void
    {
        $layanan = Layanan::query()->create($this->dataLayanan());
        foreach ([Pengguna::PERAN_KASIR, Pengguna::PERAN_OWNER] as $peran) {
            $this->actingAs($this->buatPengguna($peran))
                ->put(route('layanan.admin.ubah', $layanan), $this->dataLayanan(['tarif_per_satuan_rupiah' => 1]))
                ->assertForbidden();
            $this->post(route('layanan.admin.simpan'), $this->dataLayanan())->assertForbidden();
            $this->call('PATCH', route('layanan.admin.ubah', $layanan), $this->dataLayanan())->assertMethodNotAllowed();
            auth()->logout();
        }
        $this->assertSame(9500, $layanan->fresh()->tarif_per_satuan_rupiah);
    }

    public function test_pengunjung_tidak_dapat_mengakses_daftar_layanan(): void
    {
        $this->get(route('layanan.index'))->assertRedirect(route('masuk'));
    }

    public function test_endpoint_penghapusan_tidak_terdaftar(): void
    {
        $this->assertFalse(collect(Route::getRoutes())->contains(fn ($route) => in_array('DELETE', $route->methods(), true) && str_contains($route->uri(), 'layanan')));
    }

    public function test_tarif_harus_bilangan_bulat_positif(): void
    {
        $this->actingAs($this->buatPengguna(Pengguna::PERAN_ADMIN));
        foreach (['12.5', '-1', '0', '18446744073709551616'] as $tarif) {
            $this->post(route('layanan.admin.simpan'), $this->dataLayanan(['tarif_per_satuan_rupiah' => $tarif]))
                ->assertSessionHasErrors('tarif_per_satuan_rupiah');
        }
        $this->assertDatabaseCount('layanan', 0);
    }

    public function test_estimasi_harus_bilangan_bulat_hari_positif(): void
    {
        $this->actingAs($this->buatPengguna(Pengguna::PERAN_ADMIN));
        foreach (['1.5', '-1', '0', '65536'] as $hari) {
            $this->post(route('layanan.admin.simpan'), $this->dataLayanan(['lama_pengerjaan_hari' => $hari]))
                ->assertSessionHasErrors('lama_pengerjaan_hari');
        }
        $this->assertDatabaseCount('layanan', 0);
    }

    public function test_nama_dan_satuan_tidak_boleh_melebihi_panjang_kolom(): void
    {
        $this->actingAs($this->buatPengguna(Pengguna::PERAN_ADMIN));
        $this->post(route('layanan.admin.simpan'), $this->dataLayanan(['nama_layanan' => str_repeat('a', 121)]))
            ->assertSessionHasErrors('nama_layanan');
        $this->post(route('layanan.admin.simpan'), $this->dataLayanan(['satuan_perhitungan' => str_repeat('k', 11)]))
            ->assertSessionHasErrors('satuan_perhitungan');
        $this->post(route('layanan.admin.simpan'), $this->dataLayanan(['satuan_perhitungan' => 'lainnya']))
            ->assertSessionHasErrors('satuan_perhitungan');
    }

    public function test_validasi_gagal_tidak_menghapus_layanan_ada(): void
    {
        $layanan = Layanan::query()->create($this->dataLayanan());
        $this->actingAs($this->buatPengguna(Pengguna::PERAN_ADMIN))
            ->put(route('layanan.admin.ubah', $layanan), $this->dataLayanan(['tarif_per_satuan_rupiah' => '-2']))
            ->assertSessionHasErrors('tarif_per_satuan_rupiah');
        $this->assertDatabaseCount('layanan', 1);
        $this->assertSame(9500, $layanan->fresh()->tarif_per_satuan_rupiah);
    }

    private function buatPengguna(string $peran): Pengguna
    {
        static $nomor = 0;
        $nomor++;

        return Pengguna::query()->create([
            'nama_lengkap' => 'Pengguna Uji', 'nama_pengguna' => 'pengguna'.$nomor,
            'alamat_surel' => 'pengguna'.$nomor.'@uji.test', 'nilai_hash_kata_sandi' => Hash::make('password-test-12345'),
            'peran_pengguna' => $peran, 'status_akun_aktif' => true,
        ]);
    }

    private function dataLayanan(array $ubah = []): array
    {
        return array_merge([
            'nama_layanan' => 'Layanan Uji', 'satuan_perhitungan' => 'kg',
            'tarif_per_satuan_rupiah' => 9500, 'lama_pengerjaan_hari' => 2,
        ], $ubah);
    }
}
