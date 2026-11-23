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
        'satuan_perhitungan',
        'tarif_per_satuan_rupiah',
        'lama_pengerjaan_hari',
    ];

    protected function casts(): array
    {
        return [
            'tarif_per_satuan_rupiah' => 'integer',
            'lama_pengerjaan_hari' => 'integer',
            'dibuat_pada' => 'datetime',
            'diperbarui_pada' => 'datetime',
        ];
    }
}
