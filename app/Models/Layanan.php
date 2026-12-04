<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Layanan extends Model
{
    protected $table = 'layanan';

    protected $primaryKey = 'nomor_layanan';

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'nama_layanan',
        'deskripsi_layanan',
        'satuan_perhitungan',
        'tarif_per_satuan_rupiah',
        'lama_pengerjaan_hari',
        'status_layanan_aktif',
    ];

    protected function casts(): array
    {
        return [
            'tarif_per_satuan_rupiah' => 'integer',
            'lama_pengerjaan_hari' => 'integer',
            'status_layanan_aktif' => 'boolean',
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }
}
