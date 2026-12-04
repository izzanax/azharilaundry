<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pelanggan extends Model
{
    protected $table = 'pelanggan';

    protected $primaryKey = 'nomor_pelanggan';

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'kode_pelanggan', 'nama_pelanggan', 'nomor_telepon', 'alamat_lengkap', 'nomor_pengguna_pembuat',
    ];
}
