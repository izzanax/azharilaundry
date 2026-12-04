<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenerbitanNota extends Model
{
    protected $table = 'penerbitan_nota';

    protected $primaryKey = 'nomor_penerbitan_nota';

    public $timestamps = false;

    protected $fillable = [
        'nomor_urutan_transaksi',
        'jenis_nota',
        'nomor_terbitan',
        'penanda_nota_salinan',
        'nomor_pengguna_peminta',
        'waktu_permintaan_cetak',
        'ukuran_kertas',
        'data_nota_pada_saat_penerbitan',
    ];

    protected function casts(): array
    {
        return [
            'nomor_terbitan' => 'integer',
            'penanda_nota_salinan' => 'boolean',
            'waktu_permintaan_cetak' => 'datetime',
            'data_nota_pada_saat_penerbitan' => 'array',
        ];
    }
}
