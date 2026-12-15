<?php

namespace Database\Factories;

use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Pengguna>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_lengkap' => fake()->name(),
            'nama_pengguna' => fake()->unique()->userName(),
            'alamat_surel' => fake()->unique()->safeEmail(),
            'nilai_hash_kata_sandi' => static::$password ??= Hash::make('password'),
            'peran_pengguna' => 'kasir',
            'status_akun_aktif' => true,
            'wajib_ganti_kata_sandi' => false,
            'token_pengingat_sesi' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'alamat_surel_terverifikasi_pada' => null,
        ]);
    }
}
