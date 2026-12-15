<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected $primaryKey = 'nomor_pembayaran';

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'nomor_urutan_transaksi', 'jumlah_tagihan_dibayar_rupiah', 'uang_diterima_rupiah',
        'metode_pembayaran', 'nomor_pengguna_penerima_uang', 'nomor_pengguna_pencatat_pembayaran',
        'waktu_penerimaan_uang', 'status_catatan_pembayaran', 'kunci_pencegah_pencatatan_pembayaran_ganda',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_tagihan_dibayar_rupiah' => 'integer',
            'uang_diterima_rupiah' => 'integer',
            'uang_kembalian_rupiah' => 'integer',
            'waktu_penerimaan_uang' => 'datetime',
        ];
    }
}
