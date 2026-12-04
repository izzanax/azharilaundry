<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RincianTransaksi extends Model
{
    public $timestamps = false;

    protected $table = 'rincian_transaksi';

    protected $primaryKey = 'nomor_rincian_transaksi';

    protected $fillable = [
        'nomor_urutan_transaksi', 'nomor_layanan', 'nama_layanan_saat_transaksi', 'satuan_saat_transaksi',
        'jumlah_layanan', 'tarif_satuan_saat_transaksi_rupiah', 'lama_pengerjaan_saat_transaksi_hari', 'subtotal_rupiah',
    ];
}
