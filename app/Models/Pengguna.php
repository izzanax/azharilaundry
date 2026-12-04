<?php

namespace App\Models;

use Illuminate\Auth\Passwords\CanResetPassword as CanResetPasswordTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Pengguna extends Authenticatable
{
    use CanResetPasswordTrait, HasFactory, Notifiable;

    public const PERAN_KASIR = 'kasir';

    public const PERAN_ADMIN = 'admin';

    public const PERAN_OWNER = 'owner';

    public const DAFTAR_PERAN = [
        self::PERAN_KASIR,
        self::PERAN_ADMIN,
        self::PERAN_OWNER,
    ];

    protected $table = 'pengguna';

    protected $primaryKey = 'nomor_pengguna';

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'nama_lengkap',
        'nama_pengguna',
        'alamat_surel',
        'nilai_hash_kata_sandi',
        'peran_pengguna',
        'status_akun_aktif',
    ];

    protected $hidden = [
        'nilai_hash_kata_sandi',
        'token_pengingat_sesi',
    ];

    protected function casts(): array
    {
        return [
            'status_akun_aktif' => 'boolean',
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function getAuthPassword(): string
    {
        return (string) $this->nilai_hash_kata_sandi;
    }

    public function getAuthPasswordName(): string
    {
        return 'nilai_hash_kata_sandi';
    }

    public function getRememberTokenName(): string
    {
        return 'token_pengingat_sesi';
    }

    public function getEmailForPasswordReset(): string
    {
        return (string) $this->alamat_surel;
    }

    public function routeNotificationForMail($notification = null): ?string
    {
        return $this->alamat_surel;
    }

    public function punyaPeran(string ...$peran): bool
    {
        return $this->status_akun_aktif
            && in_array($this->peran_pengguna, $peran, true);
    }
}
