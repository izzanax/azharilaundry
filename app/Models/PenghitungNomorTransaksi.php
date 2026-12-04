<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenghitungNomorTransaksi extends Model
{
    public $timestamps = false;

    protected $table = 'penghitung_nomor_transaksi';

    protected $primaryKey = 'tanggal_operasional';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['tanggal_operasional', 'nomor_terakhir_digunakan', 'diperbarui_pada'];
}
