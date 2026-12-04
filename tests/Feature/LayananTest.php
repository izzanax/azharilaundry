<?php

namespace Tests\Feature;

use App\Http\Controllers\LayananController;
use App\Models\Layanan;
use App\Models\Pengguna;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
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
            $tabel->text('deskripsi_layanan')->nullable();
            $tabel->string('satuan_perhitungan', 10);
            $tabel->unsignedBigInteger('tarif_per_satuan_rupiah');
            $tabel->unsignedSmallInteger('lama_pengerjaan_hari');
            $tabel->boolean('status_layanan_aktif')->default(true);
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
        $this->assertTrue($layanan->fresh()->status_layanan_aktif);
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
            auth()->forgetGuards();
            session()->flush();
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
            $this->patch(route('layanan.admin.status', $layanan), ['status_layanan_aktif' => '0'])->assertForbidden();
            $this->delete(route('layanan.admin.hapus', $layanan))->assertForbidden();
            auth()->logout();
            auth()->forgetGuards();
            session()->flush();
        }
        $this->assertSame(9500, $layanan->fresh()->tarif_per_satuan_rupiah);
    }

    public function test_pengunjung_tidak_dapat_mengakses_daftar_layanan(): void
    {
        $this->get(route('layanan.index'))->assertRedirect(route('masuk'));
    }

    public function test_kasir_hanya_melihat_layanan_aktif_dan_owner_dapat_melihat_semua(): void
    {
        $aktif = Layanan::query()->create($this->dataLayanan());
        Layanan::query()->create($this->dataLayanan(['nama_layanan' => 'Layanan Nonaktif', 'status_layanan_aktif' => false]));
        $this->actingAs($this->buatPengguna(Pengguna::PERAN_KASIR))
            ->get(route('layanan.index'))->assertOk()->assertSee($aktif->nama_layanan)->assertDontSee('Layanan Nonaktif');
        auth()->logout();
        auth()->forgetGuards();
        session()->flush();
        $this->actingAs($this->buatPengguna(Pengguna::PERAN_OWNER))
            ->get(route('layanan.index'))->assertOk()->assertSee('Layanan Nonaktif');
    }

    public function test_admin_dapat_menonaktifkan_mengaktifkan_dan_menghapus_layanan_tanpa_riwayat(): void
    {
        $layanan = Layanan::query()->create($this->dataLayanan());
        $admin = $this->buatPengguna(Pengguna::PERAN_ADMIN);
        $this->actingAs($admin)
            ->patch(route('layanan.admin.status', $layanan), ['status_layanan_aktif' => '0'])->assertRedirect();
        $this->assertFalse($layanan->fresh()->status_layanan_aktif);
        $this->patch(route('layanan.admin.status', $layanan), ['status_layanan_aktif' => '1'])->assertRedirect();
        $this->assertTrue($layanan->fresh()->status_layanan_aktif);
        $this->delete(route('layanan.admin.hapus', $layanan))->assertRedirect(route('layanan.index'));
        $this->assertDatabaseMissing('layanan', ['nomor_layanan' => $layanan->getKey()]);
    }

    public function test_layanan_yang_digunakan_tidak_dapat_dihapus(): void
    {
        $layanan = Layanan::query()->create($this->dataLayanan());
        Schema::create('rincian_transaksi', function ($tabel): void {
            $tabel->bigIncrements('nomor_rincian_transaksi');
            $tabel->unsignedBigInteger('nomor_layanan');
        });
        \Illuminate\Support\Facades\DB::table('rincian_transaksi')->insert(['nomor_layanan' => $layanan->getKey()]);

        $this->actingAs($this->buatPengguna(Pengguna::PERAN_ADMIN))
            ->delete(route('layanan.admin.hapus', $layanan))->assertSessionHasErrors('layanan');
        $this->assertDatabaseHas('layanan', ['nomor_layanan' => $layanan->getKey()]);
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

    public function test_command_inisialisasi_layanan_menambah_enam_layanan_dan_idempotent(): void
    {
        $this->artisan('azharilaundry:inisialisasi-layanan')
            ->expectsConfirmation('Tambahkan layanan yang belum tersedia?', 'yes')
            ->expectsOutputToContain('Dibuat: Cuci Reguler')
            ->assertExitCode(0);

        $this->assertDatabaseCount('layanan', 6);
        $this->assertDatabaseHas('layanan', [
            'nama_layanan' => 'Cuci Sepatu',
            'tarif_per_satuan_rupiah' => 35000,
            'satuan_perhitungan' => 'pasang',
            'lama_pengerjaan_hari' => 1,
        ]);

        $cuciReguler = Layanan::query()->where('nama_layanan', 'Cuci Reguler')->firstOrFail();
        $cuciReguler->update(['tarif_per_satuan_rupiah' => 12345]);

        $this->artisan('azharilaundry:inisialisasi-layanan')
            ->assertExitCode(0)
            ->expectsOutputToContain('Semua layanan awal sudah tersedia');

        $this->assertDatabaseCount('layanan', 6);
        $this->assertSame(12345, $cuciReguler->fresh()->tarif_per_satuan_rupiah);
    }

    public function test_command_inisialisasi_layanan_menghentikan_konflik_satuan(): void
    {
        Layanan::query()->create([
            'nama_layanan' => 'Cuci Sepatu',
            'satuan_perhitungan' => 'kg',
            'tarif_per_satuan_rupiah' => 35000,
            'lama_pengerjaan_hari' => 1,
            'status_layanan_aktif' => true,
        ]);

        $this->artisan('azharilaundry:inisialisasi-layanan')
            ->expectsOutputToContain('satuan existing kg, dibutuhkan pasang')
            ->assertExitCode(1);

        $this->assertDatabaseCount('layanan', 1);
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
            'nama_layanan' => 'Layanan Uji', 'deskripsi_layanan' => 'Deskripsi layanan uji', 'satuan_perhitungan' => 'kg',
            'tarif_per_satuan_rupiah' => 9500, 'lama_pengerjaan_hari' => 2,
            'status_layanan_aktif' => true,
        ], $ubah);
    }
}
