<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AutentikasiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);
        config(['session.driver' => 'array', 'cache.default' => 'array']);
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
        Schema::create('bantuan_penggantian_kata_sandi_kasir', function ($tabel): void {
            $tabel->bigIncrements('nomor_bantuan_penggantian_kata_sandi');
            $tabel->unsignedBigInteger('nomor_pengguna_kasir');
            $tabel->unsignedBigInteger('nomor_pengguna_admin_penerbit');
            $tabel->string('nilai_hash_kode_penggantian', 100);
            $tabel->dateTime('berlaku_sampai');
            $tabel->dateTime('digunakan_pada')->nullable();
            $tabel->dateTime('dibatalkan_pada')->nullable();
            $tabel->unsignedSmallInteger('jumlah_percobaan_gagal')->default(0);
            $tabel->dateTime('dibuat_pada')->useCurrent();
            $tabel->dateTime('diperbarui_pada')->nullable();
        });
        Schema::create('catatan_aktivitas_pengguna', function ($tabel): void {
            $tabel->bigIncrements('nomor_catatan_aktivitas');
            $tabel->unsignedBigInteger('nomor_pengguna_pelaku')->nullable();
            $tabel->string('nama_tindakan', 100);
            $tabel->string('jenis_data_sasaran', 100);
            $tabel->unsignedBigInteger('nomor_data_sasaran')->nullable();
            $tabel->json('data_sebelumnya')->nullable();
            $tabel->json('data_sesudahnya')->nullable();
            $tabel->text('alasan_tindakan')->nullable();
            $tabel->string('nomor_permintaan', 100)->nullable();
            $tabel->dateTime('waktu_aktivitas');
        });
        Route::middleware(['web', 'auth', 'auth.session', 'peran:kasir,admin,owner'])->get('/uji-peran', fn () => 'OK');
        Route::middleware(['web', 'auth', 'auth.session', 'peran:admin'])->get('/uji-admin', fn () => 'OK');
    }

    public function test_masuk_username_dan_regenerasi_sesi(): void
    {
        $pengguna = $this->buatPengguna();
        $sesiLama = session()->getId();
        $this->post(route('masuk.proses'), ['pengenal' => $pengguna->nama_pengguna, 'kata_sandi' => 'kata-sandi-rahasia-123'])
            ->assertRedirect(route('beranda'));
        $this->assertAuthenticatedAs($pengguna);
        $this->assertNotSame($sesiLama, session()->getId());
    }

    public function test_masuk_alamat_surel(): void
    {
        $pengguna = $this->buatPengguna();
        $this->post(route('masuk.proses'), ['pengenal' => $pengguna->alamat_surel, 'kata_sandi' => 'kata-sandi-rahasia-123'])
            ->assertRedirect(route('beranda'));
        $this->assertAuthenticatedAs($pengguna);
    }

    public function test_password_salah_ditolak(): void
    {
        $pengguna = $this->buatPengguna();
        $this->post(route('masuk.proses'), ['pengenal' => $pengguna->nama_pengguna, 'kata_sandi' => 'salah'])
            ->assertSessionHasErrors('pengenal');
        $this->assertGuest();
    }

    public function test_login_rate_limit_membatasi_identitas_dan_ip(): void
    {
        $pengguna = $this->buatPengguna();

        for ($percobaan = 1; $percobaan <= 5; $percobaan++) {
            $this->post(route('masuk.proses'), [
                'pengenal' => $pengguna->nama_pengguna,
                'kata_sandi' => 'kata-sandi-salah',
            ])->assertSessionHasErrors('pengenal');
        }

        $this->post(route('masuk.proses'), [
            'pengenal' => $pengguna->nama_pengguna,
            'kata_sandi' => 'kata-sandi-salah',
        ])->assertStatus(429);
    }

    public function test_password_dan_kode_tidak_diflash_ke_session(): void
    {
        $pengguna = $this->buatPengguna();
        $this->post(route('masuk.proses'), [
            'pengenal' => $pengguna->nama_pengguna,
            'kata_sandi' => 'password-rahasia-login',
        ])->assertSessionHasErrors('pengenal');
        $this->assertArrayNotHasKey('kata_sandi', session('_old_input', []));

        $this->post(route('kasir.reset'), [
            'nama_pengguna' => $pengguna->nama_pengguna,
            'kode' => str_repeat('x', 64),
            'kata_sandi' => 'password-rahasia-reset',
            'kata_sandi_confirmation' => 'password-rahasia-reset',
        ])->assertSessionHasErrors('kode');
        $inputLama = session('_old_input', []);
        $this->assertArrayNotHasKey('kode', $inputLama);
        $this->assertArrayNotHasKey('kata_sandi', $inputLama);
        $this->assertArrayNotHasKey('kata_sandi_confirmation', $inputLama);
    }

    public function test_session_lama_dibatalkan_setelah_password_berubah(): void
    {
        $pengguna = $this->buatPengguna();
        $this->post(route('masuk.proses'), [
            'pengenal' => $pengguna->nama_pengguna,
            'kata_sandi' => 'kata-sandi-rahasia-123',
        ])->assertRedirect(route('beranda'));
        $this->get('/uji-peran')->assertOk();
        $this->assertNotEmpty(session('password_hash_web'));

        $pengguna->forceFill([
            'nilai_hash_kata_sandi' => Hash::make('kata-sandi-baru-setelah-reset'),
        ])->save();
        auth()->forgetGuards();

        $this->get('/uji-peran')->assertRedirect(route('masuk'));
        $this->assertGuest();
    }

    public function test_akun_tidak_aktif_ditolak(): void
    {
        $pengguna = $this->buatPengguna(['status_akun_aktif' => false]);
        $this->post(route('masuk.proses'), ['pengenal' => $pengguna->nama_pengguna, 'kata_sandi' => 'kata-sandi-rahasia-123'])
            ->assertSessionHasErrors('pengenal');
        $this->assertGuest();
    }

    public function test_pengenal_ambigu_ditolak(): void
    {
        $this->buatPengguna(['nama_pengguna' => 'kasir@laundry.test']);
        $this->buatPengguna(['nama_pengguna' => 'admin', 'alamat_surel' => 'kasir@laundry.test']);
        $this->post(route('masuk.proses'), ['pengenal' => 'kasir@laundry.test', 'kata_sandi' => 'kata-sandi-rahasia-123'])
            ->assertSessionHasErrors('pengenal');
        $this->assertGuest();
    }

    public function test_logout(): void
    {
        $this->actingAs($this->buatPengguna());
        $this->post(route('keluar'))->assertRedirect(route('masuk'));
        $this->assertGuest();
    }

    public function test_semua_role_dapat_mengakses_rute_yang_diizinkan(): void
    {
        foreach (Pengguna::DAFTAR_PERAN as $peran) {
            $this->actingAs($this->buatPengguna(['peran_pengguna' => $peran]));
            $this->get('/uji-peran')->assertOk();
            auth()->logout();
            auth()->forgetGuards();
            session()->flush();
        }
    }

    public function test_kasir_ditolak_dari_rute_admin(): void
    {
        $this->actingAs($this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_KASIR]));
        $this->get('/uji-admin')->assertForbidden();
    }

    public function test_password_lebih_dari_72_byte_ditolak(): void
    {
        $pengguna = $this->buatPengguna();
        $this->post(route('masuk.proses'), ['pengenal' => $pengguna->nama_pengguna, 'kata_sandi' => str_repeat('a', 73)])
            ->assertSessionHasErrors('pengenal');
        $this->assertGuest();
    }

    public function test_route_dan_link_reset_email_tidak_tersedia(): void
    {
        $this->get(route('masuk'))->assertOk()
            ->assertDontSee('Lupa kata sandi?')
            ->assertSee('Pemulihan akun Kasir');

        $this->get('/lupa-kata-sandi')->assertNotFound();
        $this->post('/lupa-kata-sandi')->assertNotFound();
        $this->get('/reset-kata-sandi/token-uji')->assertNotFound();
        $this->post('/reset-kata-sandi')->assertNotFound();
    }

    public function test_kode_pemulihan_kasir_hanya_berlaku_satu_kali(): void
    {
        $admin = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_ADMIN]);
        $kasir = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_KASIR, 'alamat_surel' => null]);
        $this->actingAs($admin)->post(route('admin.pengguna.kode', $kasir), ['alasan' => 'Verifikasi identitas langsung'])
            ->assertSessionHas('kode_pemulihan_sekali');
        $kode = session('kode_pemulihan_sekali');
        auth()->logout();
        $payload = ['nama_pengguna' => $kasir->nama_pengguna, 'kode' => $kode,
            'kata_sandi' => 'kata-sandi-baru-123', 'kata_sandi_confirmation' => 'kata-sandi-baru-123'];
        $this->post(route('kasir.reset'), $payload)->assertRedirect(route('masuk'));
        $this->assertTrue(Hash::check('kata-sandi-baru-123', $kasir->fresh()->nilai_hash_kata_sandi));
        $this->assertStringStartsWith('$2y$', DB::table('bantuan_penggantian_kata_sandi_kasir')->value('nilai_hash_kode_penggantian'));
        $this->assertNotNull(DB::table('bantuan_penggantian_kata_sandi_kasir')->value('digunakan_pada'));
        $this->post(route('kasir.reset'), $payload)->assertSessionHasErrors('kode');
    }

    public function test_admin_dapat_menerbitkan_kode_pemulihan_dengan_audit_tanpa_secret(): void
    {
        $admin = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_ADMIN]);
        $kasir = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_KASIR]);
        $this->actingAs($admin)->get(route('admin.pengguna.show', $kasir))->assertOk()->assertDontSee($kasir->nilai_hash_kata_sandi);
        $alasan = 'Verifikasi identitas secara langsung';
        $this->post(route('admin.pengguna.kode', $kasir), ['alasan' => $alasan])
            ->assertRedirect()->assertSessionHas('kode_pemulihan_sekali');
        $kode = session('kode_pemulihan_sekali');
        $this->get(route('admin.pengguna.index'))->assertOk()
            ->assertSee('Kode pemulihan hanya ditampilkan sekali')
            ->assertDontSee($kasir->nilai_hash_kata_sandi);

        $catatan = DB::table('catatan_aktivitas_pengguna')->first();
        $hashKode = DB::table('bantuan_penggantian_kata_sandi_kasir')->value('nilai_hash_kode_penggantian');
        $this->assertSame($admin->getKey(), (int) $catatan->nomor_pengguna_pelaku);
        $this->assertSame($kasir->getKey(), (int) $catatan->nomor_data_sasaran);
        $this->assertSame('kode_pemulihan_kasir_diterbitkan', $catatan->nama_tindakan);
        $this->assertSame('pengguna', $catatan->jenis_data_sasaran);
        $this->assertSame($alasan, $catatan->alasan_tindakan);
        $this->assertNotEmpty($catatan->waktu_aktivitas);
        $this->assertNotSame($kode, $hashKode);
        $this->assertStringNotContainsString($kode, json_encode($catatan));
        $this->assertStringNotContainsString($hashKode, json_encode($catatan));
        $this->assertStringNotContainsString('kata-sandi-baru-123', json_encode($catatan));
    }

    public function test_alasan_penerbitan_kode_tidak_boleh_hanya_spasi(): void
    {
        $admin = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_ADMIN]);
        $kasir = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_KASIR]);

        $this->actingAs($admin)
            ->post(route('admin.pengguna.kode', $kasir), ['alasan' => '   '])
            ->assertSessionHasErrors('alasan');

        $this->assertDatabaseCount('bantuan_penggantian_kata_sandi_kasir', 0);
        $this->assertDatabaseCount('catatan_aktivitas_pengguna', 0);
    }

    public function test_admin_tidak_dapat_menerbitkan_kode_untuk_kasir_nonaktif(): void
    {
        $admin = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_ADMIN]);
        $kasirNonaktif = $this->buatPengguna([
            'peran_pengguna' => Pengguna::PERAN_KASIR,
            'status_akun_aktif' => false,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.pengguna.kode', $kasirNonaktif), ['alasan' => 'Verifikasi identitas'])
            ->assertNotFound();

        $this->assertDatabaseCount('bantuan_penggantian_kata_sandi_kasir', 0);
        $this->assertDatabaseCount('catatan_aktivitas_pengguna', 0);
    }

    public function test_kode_kasir_kedaluwarsa_setelah_15_menit(): void
    {
        $admin = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_ADMIN]);
        $kasir = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_KASIR, 'alamat_surel' => null]);
        $this->actingAs($admin)->post(route('admin.pengguna.kode', $kasir), ['alasan' => 'Verifikasi identitas langsung']);
        $kode = session('kode_pemulihan_sekali');
        auth()->logout();
        $this->travel(16)->minutes();
        $this->post(route('kasir.reset'), [
            'nama_pengguna' => $kasir->nama_pengguna, 'kode' => $kode,
            'kata_sandi' => 'kata-sandi-baru-123', 'kata_sandi_confirmation' => 'kata-sandi-baru-123',
        ])->assertSessionHasErrors('kode');
    }

    public function test_kode_lama_dibatalkan_setelah_admin_menerbitkan_kode_baru(): void
    {
        $admin = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_ADMIN]);
        $kasir = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_KASIR]);
        $this->actingAs($admin)->post(route('admin.pengguna.kode', $kasir), ['alasan' => 'Verifikasi pertama']);
        $kodeLama = session('kode_pemulihan_sekali');
        $hashKodeLama = DB::table('bantuan_penggantian_kata_sandi_kasir')->value('nilai_hash_kode_penggantian');
        $this->post(route('admin.pengguna.kode', $kasir), ['alasan' => 'Verifikasi ulang']);
        $kodeBaru = session('kode_pemulihan_sekali');

        $this->assertNotSame($kodeLama, $kodeBaru);
        $this->assertNotNull(DB::table('bantuan_penggantian_kata_sandi_kasir')
            ->where('nilai_hash_kode_penggantian', $hashKodeLama)
            ->value('dibatalkan_pada'));
        $this->assertSame(1, DB::table('bantuan_penggantian_kata_sandi_kasir')
            ->whereNotNull('dibatalkan_pada')->count());

        auth()->logout();
        $payload = [
            'nama_pengguna' => $kasir->nama_pengguna,
            'kata_sandi' => 'kata-sandi-baru-123',
            'kata_sandi_confirmation' => 'kata-sandi-baru-123',
        ];
        $this->post(route('kasir.reset'), $payload + ['kode' => $kodeLama])->assertSessionHasErrors('kode');
        $this->post(route('kasir.reset'), $payload + ['kode' => $kodeBaru])->assertRedirect(route('masuk'));
        $this->assertTrue(Hash::check('kata-sandi-baru-123', $kasir->fresh()->nilai_hash_kata_sandi));
    }

    public function test_percobaan_kode_salah_kelima_membatalkan_kode_dan_rate_limit_membatasi_request(): void
    {
        $admin = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_ADMIN]);
        $kasir = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_KASIR]);
        $this->actingAs($admin)->post(route('admin.pengguna.kode', $kasir), ['alasan' => 'Verifikasi identitas']);
        auth()->logout();

        $payload = [
            'nama_pengguna' => $kasir->nama_pengguna,
            'kode' => str_repeat('x', 64),
            'kata_sandi' => 'kata-sandi-baru-123',
            'kata_sandi_confirmation' => 'kata-sandi-baru-123',
        ];
        for ($percobaan = 1; $percobaan <= 5; $percobaan++) {
            $this->post(route('kasir.reset'), $payload)->assertSessionHasErrors('kode');
        }

        $bantuan = DB::table('bantuan_penggantian_kata_sandi_kasir')->first();
        $this->assertSame(5, (int) $bantuan->jumlah_percobaan_gagal);
        $this->assertNotNull($bantuan->dibatalkan_pada);
        $this->assertFalse(Hash::check('kata-sandi-baru-123', $kasir->fresh()->nilai_hash_kata_sandi));
        $this->post(route('kasir.reset'), $payload)->assertStatus(429);
        $this->assertSame(5, (int) DB::table('bantuan_penggantian_kata_sandi_kasir')->value('jumlah_percobaan_gagal'));
    }

    public function test_owner_dapat_menerbitkan_kode_dari_halaman_terbatas_tanpa_hak_manajemen_akun(): void
    {
        $owner = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_OWNER]);
        $kasir = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_KASIR]);

        $this->actingAs($owner)->get(route('owner.pemulihan-kasir.index'))
            ->assertOk()->assertSee($kasir->nama_pengguna)->assertDontSee('name="password"', false);
        $this->post(route('owner.pemulihan-kasir.kode', $kasir), ['alasan' => 'Verifikasi oleh Owner'])
            ->assertRedirect()->assertSessionHas('kode_pemulihan_sekali');

        $catatan = DB::table('catatan_aktivitas_pengguna')->first();
        $this->assertSame($owner->getKey(), (int) $catatan->nomor_pengguna_pelaku);
        $this->assertSame($kasir->getKey(), (int) $catatan->nomor_data_sasaran);
        $this->get(route('admin.pengguna.index'))->assertForbidden();
    }

    public function test_admin_tidak_dapat_membuat_atau_mengubah_owner_dari_ui(): void
    {
        $admin = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_ADMIN]);
        $this->actingAs($admin)->post(route('admin.pengguna.simpan'), [
            'nama_lengkap' => 'Owner Baru', 'nama_pengguna' => 'owner-baru',
            'alamat_surel' => 'owner-baru@laundry.test', 'peran_pengguna' => Pengguna::PERAN_OWNER,
            'password' => 'password-pilihan-123', 'password_confirmation' => 'password-pilihan-123',
        ])->assertSessionHasErrors('peran_pengguna');
        $this->assertDatabaseMissing('pengguna', ['nama_pengguna' => 'owner-baru']);
    }

    public function test_admin_membuat_kasir_aktif_dengan_password_pilihan_yang_dihash(): void
    {
        $admin = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_ADMIN]);
        $this->actingAs($admin)->get(route('admin.pengguna.index'))->assertOk()->assertSee('name="password"', false);
        $password = 'password-admin-pilihan-123';
        $this->post(route('admin.pengguna.simpan'), [
            'nama_lengkap' => 'Kasir Satu', 'nama_pengguna' => 'kasir-satu', 'alamat_surel' => '',
            'password' => $password, 'password_confirmation' => $password,
            'peran_pengguna' => Pengguna::PERAN_KASIR, 'status_akun_aktif' => false,
        ])->assertRedirect(route('admin.pengguna.index'));
        $this->assertDatabaseHas('pengguna', [
            'nama_pengguna' => 'kasir-satu', 'peran_pengguna' => Pengguna::PERAN_KASIR,
            'status_akun_aktif' => true, 'alamat_surel' => null,
        ]);
        $akun = Pengguna::query()->where('nama_pengguna', 'kasir-satu')->firstOrFail();
        $this->assertTrue(Hash::check($password, $akun->nilai_hash_kata_sandi));
        $this->assertNotSame($password, $akun->nilai_hash_kata_sandi);
        $this->get(route('admin.pengguna.index'))->assertOk()->assertDontSee($password);
        auth()->logout();
        $this->post(route('masuk.proses'), ['pengenal' => 'kasir-satu', 'kata_sandi' => $password])->assertRedirect(route('beranda'));
        $this->assertAuthenticatedAs($akun);
    }

    public function test_email_kasir_boleh_kosong(): void
    {
        $admin = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_ADMIN]);
        $password = 'password-kasir-kosong-123';
        $this->actingAs($admin)->post(route('admin.pengguna.simpan'), [
            'nama_lengkap' => 'Kasir Tanpa Surel', 'nama_pengguna' => 'kasir-tanpa-surel',
            'password' => $password, 'password_confirmation' => $password, 'peran_pengguna' => Pengguna::PERAN_KASIR,
        ])->assertRedirect();
        $this->assertDatabaseHas('pengguna', ['nama_pengguna' => 'kasir-tanpa-surel', 'alamat_surel' => null]);
    }

    public function test_username_duplikat_ditolak_dalam_form_admin(): void
    {
        $admin = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_ADMIN]);
        $this->buatPengguna(['nama_pengguna' => 'sudah-dipakai']);
        $this->actingAs($admin)->post(route('admin.pengguna.simpan'), ['nama_lengkap' => 'Kasir Baru', 'nama_pengguna' => 'sudah-dipakai'])
            ->assertSessionHasErrors('nama_pengguna');
        $this->assertDatabaseMissing('pengguna', ['nama_lengkap' => 'Kasir Baru']);
    }

    public function test_password_tidak_diflash_kembali_ketika_identitas_akun_bentrok(): void
    {
        $admin = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_ADMIN]);
        $this->buatPengguna(['alamat_surel' => 'identitas@laundry.test']);
        $this->actingAs($admin)->post(route('admin.pengguna.simpan'), [
            'nama_lengkap' => 'Kasir Bentrok', 'nama_pengguna' => 'identitas@laundry.test',
            'peran_pengguna' => Pengguna::PERAN_KASIR,
            'password' => 'password-pilihan-123', 'password_confirmation' => 'password-pilihan-123',
        ])->assertSessionHasErrors('nama_pengguna');

        $inputLama = session('_old_input', []);
        $this->assertArrayNotHasKey('password', $inputLama);
        $this->assertArrayNotHasKey('password_confirmation', $inputLama);
    }

    public function test_password_kasir_saat_dibuat_mengikuti_validasi_minimum_maksimum_dan_konfirmasi(): void
    {
        $admin = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_ADMIN]);
        $data = ['nama_lengkap' => 'Kasir Validasi', 'nama_pengguna' => 'kasir-validasi'];
        $payload = $data + ['peran_pengguna' => Pengguna::PERAN_KASIR];
        $this->actingAs($admin)->post(route('admin.pengguna.simpan'), $payload + ['password' => 'pendek', 'password_confirmation' => 'pendek'])
            ->assertSessionHasErrors('password');
        $panjang = str_repeat('a', 73);
        $this->post(route('admin.pengguna.simpan'), $payload + ['password' => $panjang, 'password_confirmation' => $panjang])
            ->assertSessionHasErrors('password');
        $this->post(route('admin.pengguna.simpan'), $payload + ['password' => 'password-pilihan-123', 'password_confirmation' => 'tidak-sama-123'])
            ->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('pengguna', ['nama_pengguna' => 'kasir-validasi']);

        $password72 = str_repeat('b', 72);
        $this->post(route('admin.pengguna.simpan'), ['nama_lengkap' => 'Kasir Batas', 'nama_pengguna' => 'kasir-batas']
            + ['peran_pengguna' => Pengguna::PERAN_KASIR, 'password' => $password72, 'password_confirmation' => $password72])->assertRedirect();
        $kasirBatas = Pengguna::query()->where('nama_pengguna', 'kasir-batas')->firstOrFail();
        $this->assertTrue(Hash::check($password72, $kasirBatas->nilai_hash_kata_sandi));
    }

    public function test_kasir_dapat_mengelola_email_dan_password_sendiri_tetapi_tidak_role_atau_status(): void
    {
        $kasir = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_KASIR, 'alamat_surel' => null]);
        $this->actingAs($kasir)->get(route('kasir.profil'))->assertOk()->assertSee($kasir->nama_pengguna);
        $this->put(route('kasir.profil.surel'), [
            'alamat_surel' => 'kasir-pribadi@laundry.test', 'peran_pengguna' => Pengguna::PERAN_OWNER, 'status_akun_aktif' => false,
        ])->assertRedirect();
        $this->assertDatabaseHas('pengguna', [
            'nomor_pengguna' => $kasir->getKey(), 'alamat_surel' => 'kasir-pribadi@laundry.test',
            'peran_pengguna' => Pengguna::PERAN_KASIR, 'status_akun_aktif' => true,
        ]);
        $this->put(route('kasir.profil.surel'), ['alamat_surel' => 'kasir-pribadi-baru@laundry.test'])->assertRedirect();
        $this->assertDatabaseHas('pengguna', ['nomor_pengguna' => $kasir->getKey(), 'alamat_surel' => 'kasir-pribadi-baru@laundry.test']);
        $this->put(route('kasir.profil.kata-sandi'), [
            'kata_sandi_lama' => 'password-yang-salah', 'kata_sandi_baru' => 'kata-sandi-pribadi-456',
            'kata_sandi_baru_confirmation' => 'kata-sandi-pribadi-456',
        ])->assertSessionHasErrors('kata_sandi_lama');
        $this->put(route('kasir.profil.kata-sandi'), [
            'kata_sandi_lama' => 'kata-sandi-rahasia-123', 'kata_sandi_baru' => str_repeat('a', 73),
            'kata_sandi_baru_confirmation' => str_repeat('a', 73),
        ])->assertSessionHasErrors('kata_sandi_baru');
        $this->put(route('kasir.profil.kata-sandi'), [
            'kata_sandi_lama' => 'kata-sandi-rahasia-123', 'kata_sandi_baru' => 'kata-sandi-pribadi-456',
            'kata_sandi_baru_confirmation' => 'kata-sandi-pribadi-456',
        ])->assertRedirect();
        $this->assertTrue(Hash::check('kata-sandi-pribadi-456', $kasir->fresh()->nilai_hash_kata_sandi));
    }

    public function test_admin_dapat_edit_aktifkan_dan_nonaktifkan_kasir_dan_akun_nonaktif_gagal_login(): void
    {
        $admin = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_ADMIN]);
        $kasir = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_KASIR]);
        $this->actingAs($admin)->get(route('admin.pengguna.edit', $kasir))->assertOk();
        $this->put(route('admin.pengguna.ubah', $kasir), [
            'nama_lengkap' => 'Nama Kasir Diperbarui', 'nama_pengguna' => $kasir->nama_pengguna,
        ])->assertRedirect();
        $this->patch(route('admin.pengguna.status', $kasir), ['status_akun_aktif' => 0])->assertRedirect();
        $this->assertDatabaseHas('pengguna', ['nomor_pengguna' => $kasir->getKey(), 'status_akun_aktif' => false]);
        auth()->logout();
        $this->post(route('masuk.proses'), ['pengenal' => $kasir->nama_pengguna, 'kata_sandi' => 'kata-sandi-rahasia-123'])->assertSessionHasErrors('pengenal');
        $this->actingAs($admin)->patch(route('admin.pengguna.status', $kasir), ['status_akun_aktif' => 1])->assertRedirect();
        $this->assertDatabaseHas('pengguna', ['nomor_pengguna' => $kasir->getKey(), 'status_akun_aktif' => true]);
    }

    public function test_kasir_tidak_dapat_mengelola_akun_dan_owner_tetap_read_only(): void
    {
        $kasir = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_KASIR]);
        $admin = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_ADMIN]);
        $this->actingAs($kasir)->get(route('admin.pengguna.index'))->assertForbidden();
        $this->post(route('admin.pengguna.simpan'), ['nama_lengkap' => 'Ditolak', 'nama_pengguna' => 'ditolak'])->assertForbidden();
        $this->put(route('admin.pengguna.ubah', $admin), ['nama_lengkap' => 'Diubah', 'nama_pengguna' => $admin->nama_pengguna])->assertForbidden();
        auth()->logout();
        session()->flush();
        $owner = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_OWNER]);
        $this->actingAs($owner)->get(route('admin.pengguna.index'))->assertForbidden();
        $this->patch(route('admin.pengguna.status', $kasir), ['status_akun_aktif' => 0])->assertForbidden();
        auth()->logout();
        auth()->forgetGuards();
        session()->flush();
        $admin = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_ADMIN]);
        $this->actingAs($admin)->get(route('admin.pengguna.edit', $owner))->assertNotFound();
        $this->put(route('admin.pengguna.ubah', $owner), ['nama_lengkap' => 'Owner', 'nama_pengguna' => $owner->nama_pengguna])->assertNotFound();
        $this->patch(route('admin.pengguna.status', $owner), ['status_akun_aktif' => 0])->assertNotFound();
        $this->delete(route('admin.pengguna.hapus', $owner))->assertNotFound();
    }

    public function test_akun_kasir_tanpa_riwayat_dapat_dihapus_dan_akun_yang_memiliki_transaksi_ditolak(): void
    {
        Schema::create('transaksi', function ($tabel): void {
            $tabel->bigIncrements('nomor_urutan_transaksi');
            $tabel->unsignedBigInteger('nomor_pengguna_pembuat');
        });
        $admin = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_ADMIN]);
        $tanpaRiwayat = $this->buatPengguna();
        $denganRiwayat = $this->buatPengguna();
        DB::table('transaksi')->insert(['nomor_pengguna_pembuat' => $denganRiwayat->getKey()]);
        $this->actingAs($admin)->delete(route('admin.pengguna.hapus', $tanpaRiwayat))->assertRedirect();
        $this->assertDatabaseMissing('pengguna', ['nomor_pengguna' => $tanpaRiwayat->getKey()]);
        $this->delete(route('admin.pengguna.hapus', $denganRiwayat))->assertRedirect()->assertSessionHasErrors('akun');
        $this->assertDatabaseHas('pengguna', ['nomor_pengguna' => $denganRiwayat->getKey()]);
    }

    public function test_daftar_tidak_menampilkan_email_dan_menyediakan_pemulihan_admin(): void
    {
        $admin = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_ADMIN]);
        $this->buatPengguna(['nama_pengguna' => 'kasir-dengan-email', 'alamat_surel' => 'rahasia@laundry.test']);
        $this->buatPengguna(['nama_pengguna' => 'kasir-tanpa-email', 'alamat_surel' => null]);
        $this->actingAs($admin)->get(route('admin.pengguna.index'))->assertOk()
            ->assertSee('Buat kode pemulihan')->assertDontSee('rahasia@laundry.test');
    }

    public function test_perintah_akun_awal_melaporkan_username_yang_sudah_digunakan(): void
    {
        $this->buatPengguna(['nama_pengguna' => 'izza']);

        $this->artisan('azharilaundry:buat-akun-awal admin')
            ->expectsQuestion('Nama lengkap', 'Izza')
            ->expectsQuestion('Nama pengguna', 'izza')
            ->expectsOutputToContain('Nama pengguna sudah digunakan.')
            ->assertExitCode(1);

        $this->assertDatabaseCount('pengguna', 1);
    }

    public function test_perintah_akun_awal_melaporkan_email_yang_sudah_digunakan(): void
    {
        $this->buatPengguna(['alamat_surel' => 'izzaadian03@gmail.com']);

        $this->artisan('azharilaundry:buat-akun-awal admin')
            ->expectsQuestion('Nama lengkap', 'Izza')
            ->expectsQuestion('Nama pengguna', 'izza-baru')
            ->expectsQuestion('Alamat surel (opsional)', 'izzaadian03@gmail.com')
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', 'kata-sandi-uji-123')
            ->expectsQuestion('Ulangi kata sandi', 'kata-sandi-uji-123')
            ->expectsOutputToContain('Alamat surel sudah digunakan.')
            ->assertExitCode(1);

        $this->assertDatabaseCount('pengguna', 1);
    }

    public function test_perintah_akun_awal_membedakan_password_pendek_dan_konfirmasi_tidak_cocok(): void
    {
        $this->artisan('azharilaundry:buat-akun-awal admin')
            ->expectsQuestion('Nama lengkap', 'Izza')
            ->expectsQuestion('Nama pengguna', 'izza-pendek')
            ->expectsQuestion('Alamat surel (opsional)', 'izza-pendek@example.test')
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', 'pendek')
            ->expectsQuestion('Ulangi kata sandi', 'pendek')
            ->expectsOutputToContain('Kata sandi minimal 12 karakter.')
            ->assertExitCode(1);

        $this->artisan('azharilaundry:buat-akun-awal admin')
            ->expectsQuestion('Nama lengkap', 'Izza')
            ->expectsQuestion('Nama pengguna', 'izza-konfirmasi')
            ->expectsQuestion('Alamat surel (opsional)', 'izza-konfirmasi@example.test')
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', 'kata-sandi-uji-123')
            ->expectsQuestion('Ulangi kata sandi', 'kata-sandi-berbeda-123')
            ->expectsOutputToContain('Konfirmasi kata sandi tidak cocok.')
            ->assertExitCode(1);

        $this->assertDatabaseCount('pengguna', 0);
    }

    public function test_perintah_akun_awal_menolak_password_di_atas_72_byte_bcrypt(): void
    {
        $kataSandiPanjang = str_repeat('a', 73);

        $this->artisan('azharilaundry:buat-akun-awal admin')
            ->expectsQuestion('Nama lengkap', 'Izza')
            ->expectsQuestion('Nama pengguna', 'izza-panjang')
            ->expectsQuestion('Alamat surel (opsional)', 'izza-panjang@example.test')
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', $kataSandiPanjang)
            ->expectsQuestion('Ulangi kata sandi', $kataSandiPanjang)
            ->expectsOutputToContain('72 byte untuk Bcrypt.')
            ->assertExitCode(1);

        $this->assertDatabaseCount('pengguna', 0);
    }

    public function test_perintah_akun_awal_menerima_email_kosong(): void
    {
        $this->artisan('azharilaundry:buat-akun-awal admin')
            ->expectsQuestion('Nama lengkap', 'Admin Demo')
            ->expectsQuestion('Nama pengguna', 'admin-demo')
            ->expectsQuestion('Alamat surel (opsional)', '')
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', 'kata-sandi-uji-123')
            ->expectsQuestion('Ulangi kata sandi', 'kata-sandi-uji-123')
            ->expectsConfirmation('Buat akun admin untuk admin-demo?', 'yes')
            ->expectsOutputToContain('Akun berhasil dibuat.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('pengguna', [
            'nama_pengguna' => 'admin-demo',
            'alamat_surel' => null,
            'peran_pengguna' => Pengguna::PERAN_ADMIN,
        ]);
        $this->assertNotSame(
            'kata-sandi-uji-123',
            Pengguna::query()->where('nama_pengguna', 'admin-demo')->value('nilai_hash_kata_sandi'),
        );
    }

    public function test_perintah_akun_awal_idempotent_untuk_username_dan_role_yang_sama(): void
    {
        $admin = $this->buatPengguna([
            'nama_pengguna' => 'admin-utama',
            'peran_pengguna' => Pengguna::PERAN_ADMIN,
        ]);

        $this->artisan('azharilaundry:buat-akun-awal admin')
            ->expectsQuestion('Nama lengkap', $admin->nama_lengkap)
            ->expectsQuestion('Nama pengguna', $admin->nama_pengguna)
            ->expectsOutputToContain('Akun awal sudah tersedia; tidak ada perubahan.')
            ->assertExitCode(0);

        $this->assertDatabaseCount('pengguna', 1);
    }

    public function test_command_reset_hanya_memulihkan_admin_atau_owner_dan_mempertahankan_status(): void
    {
        foreach ([Pengguna::PERAN_ADMIN, Pengguna::PERAN_OWNER] as $peran) {
            $akun = $this->buatPengguna([
                'nama_pengguna' => 'akun-'.$peran,
                'peran_pengguna' => $peran,
                'status_akun_aktif' => false,
                'alamat_surel' => $peran.'@laundry.test',
            ]);
            $passwordBaru = 'password-pemulihan-'.$peran;

            $this->artisan('azharilaundry:reset-kata-sandi')
                ->expectsQuestion('Nama pengguna Admin atau Owner', $akun->nama_pengguna)
                ->expectsQuestion('Kata sandi baru (minimal 12 karakter)', $passwordBaru)
                ->expectsQuestion('Ulangi kata sandi baru', $passwordBaru)
                ->expectsOutputToContain('Akun tetap nonaktif')
                ->expectsOutputToContain('Kata sandi akun berhasil diperbarui.')
                ->doesntExpectOutputToContain($passwordBaru)
                ->assertExitCode(0);

            $akunSegar = $akun->fresh();
            $this->assertTrue(Hash::check($passwordBaru, $akunSegar->nilai_hash_kata_sandi));
            $this->assertSame($peran, $akunSegar->peran_pengguna);
            $this->assertSame($akun->alamat_surel, $akunSegar->alamat_surel);
            $this->assertFalse($akunSegar->status_akun_aktif);
        }
    }

    public function test_command_reset_menolak_kasir_dan_mode_non_interaktif(): void
    {
        $kasir = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_KASIR]);
        $this->artisan('azharilaundry:reset-kata-sandi')
            ->expectsQuestion('Nama pengguna Admin atau Owner', $kasir->nama_pengguna)
            ->expectsOutputToContain('hanya dapat memulihkan akun Admin atau Owner')
            ->assertExitCode(1);
        $this->assertTrue(Hash::check('kata-sandi-rahasia-123', $kasir->fresh()->nilai_hash_kata_sandi));

        $this->artisan('azharilaundry:reset-kata-sandi', ['--no-interaction' => true])
            ->expectsOutputToContain('terminal interaktif')
            ->assertExitCode(1);
    }

    public function test_command_reset_memvalidasi_minimum_konfirmasi_dan_batas_72_byte(): void
    {
        $admin = $this->buatPengguna(['peran_pengguna' => Pengguna::PERAN_ADMIN]);
        $hashSemula = $admin->nilai_hash_kata_sandi;

        $this->artisan('azharilaundry:reset-kata-sandi')
            ->expectsQuestion('Nama pengguna Admin atau Owner', $admin->nama_pengguna)
            ->expectsQuestion('Kata sandi baru (minimal 12 karakter)', '12345678901')
            ->expectsQuestion('Ulangi kata sandi baru', '12345678901')
            ->expectsOutputToContain('minimal 12 karakter')
            ->assertExitCode(1);

        $passwordTerlaluPanjang = str_repeat('a', 73);
        $this->artisan('azharilaundry:reset-kata-sandi')
            ->expectsQuestion('Nama pengguna Admin atau Owner', $admin->nama_pengguna)
            ->expectsQuestion('Kata sandi baru (minimal 12 karakter)', $passwordTerlaluPanjang)
            ->expectsQuestion('Ulangi kata sandi baru', $passwordTerlaluPanjang)
            ->expectsOutputToContain('72 byte untuk Bcrypt')
            ->assertExitCode(1);

        $this->artisan('azharilaundry:reset-kata-sandi')
            ->expectsQuestion('Nama pengguna Admin atau Owner', $admin->nama_pengguna)
            ->expectsQuestion('Kata sandi baru (minimal 12 karakter)', 'password-baru-aman')
            ->expectsQuestion('Ulangi kata sandi baru', 'password-berbeda-aman')
            ->expectsOutputToContain('Konfirmasi kata sandi tidak cocok')
            ->assertExitCode(1);

        $this->assertSame($hashSemula, $admin->fresh()->nilai_hash_kata_sandi);
    }

    private function buatPengguna(array $atribut = []): Pengguna
    {
        static $nomor = 0;
        $nomor++;

        return Pengguna::query()->create(array_merge([
            'nama_lengkap' => 'Pengguna Uji',
            'nama_pengguna' => 'pengguna'.$nomor,
            'alamat_surel' => 'pengguna'.$nomor.'@laundry.test',
            'nilai_hash_kata_sandi' => Hash::make('kata-sandi-rahasia-123'),
            'peran_pengguna' => Pengguna::PERAN_KASIR,
            'status_akun_aktif' => true,
        ], $atribut));
    }
}
