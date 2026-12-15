<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaksi extends Model
{
    protected $table = 'transaksi';

    protected $primaryKey = 'nomor_urutan_transaksi';

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'kode_transaksi', 'nomor_pelanggan_asal', 'kode_pelanggan', 'nama_pelanggan',
        'nomor_telepon_pelanggan', 'alamat_pelanggan', 'nomor_pengguna_pembuat_pelanggan',
        'pelanggan_dibuat_pada', 'pelanggan_diperbarui_pada', 'nomor_pengguna_pembuat', 'waktu_transaksi',
        'tanggal_estimasi_selesai', 'status_laundry', 'status_pembayaran', 'total_tagihan_rupiah',
        'kunci_pencegah_pengiriman_transaksi_ganda', 'nama_pelanggan_saat_transaksi',
        'nomor_telepon_pelanggan_saat_transaksi', 'alamat_pelanggan_saat_transaksi',
    ];

    protected function casts(): array
    {
        return [
            'waktu_transaksi' => 'datetime',
            'tanggal_estimasi_selesai' => 'date',
            'estimasi_dikunci_pada' => 'datetime',
            'waktu_pengambilan' => 'datetime',
            'pelanggan_dibuat_pada' => 'datetime',
            'pelanggan_diperbarui_pada' => 'datetime',
            'total_tagihan_rupiah' => 'integer',
        ];
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'nomor_pengguna_pembuat', 'nomor_pengguna');
    }
}
