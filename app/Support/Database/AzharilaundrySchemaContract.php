<?php

namespace App\Support\Database;

use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use RuntimeException;

final class AzharilaundrySchemaContract
{
    private const MARKER_TABLE = 'azharilaundry_baseline_pending';

    /**
     * Exact column contracts per domain table:
     * [column_name => [column_type, is_nullable, auto_increment, generated_expression_tokens|null]]
     *
     * @var array<string, array<string, array{0: string, 1: 'YES'|'NO', 2: bool, 3: list<string>|null}>>
     */
    private const DOMAIN_COLUMNS = [
        'pengguna' => [
            'nomor_pengguna' => ['bigint unsigned', 'NO', true, null],
            'nama_lengkap' => ['varchar(150)', 'NO', false, null],
            'nama_pengguna' => ['varchar(80)', 'NO', false, null],
            'alamat_surel' => ['varchar(100)', 'YES', false, null],
            'alamat_surel_terverifikasi_pada' => ['datetime', 'YES', false, null],
            'nilai_hash_kata_sandi' => ['varchar(100)', 'NO', false, null],
            'peran_pengguna' => ['varchar(10)', 'NO', false, null],
            'status_akun_aktif' => ['tinyint(1)', 'NO', false, null],
            'wajib_ganti_kata_sandi' => ['tinyint(1)', 'NO', false, null],
            'token_pengingat_sesi' => ['varchar(100)', 'YES', false, null],
            'dibuat_pada' => ['datetime', 'NO', false, null],
            'diperbarui_pada' => ['datetime', 'YES', false, null],
        ],
        'bantuan_penggantian_kata_sandi_kasir' => [
            'nomor_bantuan_penggantian_kata_sandi' => ['bigint unsigned', 'NO', true, null],
            'nomor_pengguna_kasir' => ['bigint unsigned', 'NO', false, null],
            'nomor_pengguna_admin_penerbit' => ['bigint unsigned', 'NO', false, null],
            'nilai_hash_kode_penggantian' => ['varchar(100)', 'NO', false, null],
            'berlaku_sampai' => ['datetime', 'NO', false, null],
            'digunakan_pada' => ['datetime', 'YES', false, null],
            'dibatalkan_pada' => ['datetime', 'YES', false, null],
            'jumlah_percobaan_gagal' => ['smallint unsigned', 'NO', false, null],
            'dibuat_pada' => ['datetime', 'NO', false, null],
            'diperbarui_pada' => ['datetime', 'YES', false, null],
        ],
        'layanan' => [
            'nomor_layanan' => ['bigint unsigned', 'NO', true, null],
            'nama_layanan' => ['varchar(120)', 'NO', false, null],
            'deskripsi_layanan' => ['text', 'YES', false, null],
            'satuan_perhitungan' => ['varchar(10)', 'NO', false, null],
            'tarif_per_satuan_rupiah' => ['bigint unsigned', 'NO', false, null],
            'lama_pengerjaan_hari' => ['smallint unsigned', 'NO', false, null],
            'status_layanan_aktif' => ['tinyint(1)', 'NO', false, null],
            'dibuat_pada' => ['datetime', 'NO', false, null],
            'diperbarui_pada' => ['datetime', 'YES', false, null],
        ],
        'transaksi' => [
            'nomor_urutan_transaksi' => ['bigint unsigned', 'NO', true, null],
            'kode_transaksi' => ['varchar(24)', 'NO', false, null],
            'nomor_pelanggan_asal' => ['bigint unsigned', 'YES', false, null],
            'kode_pelanggan' => ['char(32)', 'NO', false, null],
            'nama_pelanggan' => ['varchar(150)', 'NO', false, null],
            'nomor_telepon_pelanggan' => ['varchar(30)', 'NO', false, null],
            'alamat_pelanggan' => ['text', 'NO', false, null],
            'nomor_pengguna_pembuat_pelanggan' => ['bigint unsigned', 'YES', false, null],
            'pelanggan_dibuat_pada' => ['datetime', 'YES', false, null],
            'pelanggan_diperbarui_pada' => ['datetime', 'YES', false, null],
            'nama_pelanggan_saat_transaksi' => ['varchar(150)', 'NO', false, null],
            'nomor_telepon_pelanggan_saat_transaksi' => ['varchar(30)', 'NO', false, null],
            'alamat_pelanggan_saat_transaksi' => ['text', 'NO', false, null],
            'nomor_pengguna_pembuat' => ['bigint unsigned', 'NO', false, null],
            'nomor_pengguna_kasir_penanggung_jawab' => ['bigint unsigned', 'YES', false, null],
            'nomor_pengguna_pencatat' => ['bigint unsigned', 'YES', false, null],
            'waktu_transaksi' => ['datetime', 'NO', false, null],
            'tanggal_estimasi_selesai' => ['date', 'NO', false, null],
            'estimasi_dikunci_pada' => ['datetime', 'YES', false, null],
            'status_laundry' => ['varchar(16)', 'NO', false, null],
            'status_pembayaran' => ['varchar(16)', 'NO', false, null],
            'total_tagihan_rupiah' => ['bigint unsigned', 'NO', false, null],
            'waktu_pengambilan' => ['datetime', 'YES', false, null],
            'kunci_pencegah_pengiriman_transaksi_ganda' => ['char(36)', 'NO', false, null],
            'dibuat_pada' => ['datetime', 'NO', false, null],
            'diperbarui_pada' => ['datetime', 'YES', false, null],
        ],
        'rincian_transaksi' => [
            'nomor_rincian_transaksi' => ['bigint unsigned', 'NO', true, null],
            'nomor_urutan_transaksi' => ['bigint unsigned', 'NO', false, null],
            'nomor_layanan' => ['bigint unsigned', 'NO', false, null],
            'nama_layanan_saat_transaksi' => ['varchar(120)', 'NO', false, null],
            'satuan_saat_transaksi' => ['varchar(10)', 'NO', false, null],
            'jumlah_layanan' => ['int unsigned', 'NO', false, null],
            'tarif_satuan_saat_transaksi_rupiah' => ['bigint unsigned', 'NO', false, null],
            'lama_pengerjaan_saat_transaksi_hari' => ['smallint unsigned', 'NO', false, null],
            'subtotal_rupiah' => ['bigint unsigned', 'NO', false, null],
            'dibuat_pada' => ['datetime', 'NO', false, null],
        ],
        'penghitung_nomor_transaksi' => [
            'tanggal_operasional' => ['date', 'NO', false, null],
            'nomor_terakhir_digunakan' => ['int unsigned', 'NO', false, null],
            'diperbarui_pada' => ['datetime', 'NO', false, null],
        ],
        'pembayaran' => [
            'nomor_pembayaran' => ['bigint unsigned', 'NO', true, null],
            'nomor_urutan_transaksi' => ['bigint unsigned', 'NO', false, null],
            'jumlah_tagihan_dibayar_rupiah' => ['bigint unsigned', 'NO', false, null],
            'uang_diterima_rupiah' => ['bigint unsigned', 'NO', false, null],
            'uang_kembalian_rupiah' => ['bigint unsigned', 'YES', false, ['uang_diterima_rupiah', '-', 'jumlah_tagihan_dibayar_rupiah']],
            'metode_pembayaran' => ['varchar(10)', 'NO', false, null],
            'nomor_pengguna_penerima_uang' => ['bigint unsigned', 'NO', false, null],
            'nomor_pengguna_pencatat_pembayaran' => ['bigint unsigned', 'NO', false, null],
            'waktu_penerimaan_uang' => ['datetime', 'NO', false, null],
            'status_catatan_pembayaran' => ['varchar(10)', 'NO', false, null],
            'kunci_pencegah_pencatatan_pembayaran_ganda' => ['char(36)', 'NO', false, null],
            'nomor_transaksi_pembayaran_efektif' => ['bigint unsigned', 'YES', false, ['status_catatan_pembayaran', "'sah'", 'nomor_urutan_transaksi', 'elsenull']],
            'dibuat_pada' => ['datetime', 'NO', false, null],
            'diperbarui_pada' => ['datetime', 'YES', false, null],
        ],
        'penerbitan_nota' => [
            'nomor_penerbitan_nota' => ['bigint unsigned', 'NO', true, null],
            'nomor_urutan_transaksi' => ['bigint unsigned', 'NO', false, null],
            'jenis_nota' => ['varchar(16)', 'NO', false, null],
            'nomor_terbitan' => ['int unsigned', 'NO', false, null],
            'penanda_nota_salinan' => ['tinyint(1)', 'YES', false, ['nomor_terbitan', '>1']],
            'nomor_pengguna_peminta' => ['bigint unsigned', 'NO', false, null],
            'waktu_permintaan_cetak' => ['datetime', 'NO', false, null],
            'ukuran_kertas' => ['varchar(10)', 'NO', false, null],
            'data_nota_pada_saat_penerbitan' => ['json', 'NO', false, null],
        ],
        'riwayat_transaksi' => [
            'nomor_riwayat_transaksi' => ['bigint unsigned', 'NO', true, null],
            'nomor_urutan_transaksi' => ['bigint unsigned', 'NO', false, null],
            'jenis_peristiwa' => ['varchar(16)', 'NO', false, null],
            'status_sebelumnya' => ['varchar(16)', 'YES', false, null],
            'status_sesudahnya' => ['varchar(16)', 'YES', false, null],
            'estimasi_sebelumnya' => ['date', 'YES', false, null],
            'estimasi_sesudahnya' => ['date', 'YES', false, null],
            'alasan_perubahan' => ['text', 'YES', false, null],
            'nomor_pengguna_pengubah' => ['bigint unsigned', 'NO', false, null],
            'waktu_perubahan' => ['datetime', 'NO', false, null],
        ],
        'penugasan_transaksi' => [
            'nomor_penugasan_transaksi' => ['bigint unsigned', 'NO', true, null],
            'nomor_urutan_transaksi' => ['bigint unsigned', 'NO', false, null],
            'nomor_pengguna_kasir' => ['bigint unsigned', 'NO', false, null],
            'sumber_penugasan' => ['varchar(24)', 'NO', false, null],
            'nomor_pengguna_admin_pemberi' => ['bigint unsigned', 'YES', false, null],
            'waktu_penugasan' => ['datetime', 'NO', false, null],
            'status_penugasan' => ['varchar(10)', 'NO', false, null],
            'nomor_pengguna_admin_pencabut' => ['bigint unsigned', 'YES', false, null],
            'waktu_pencabutan' => ['datetime', 'YES', false, null],
            'alasan_pencabutan' => ['text', 'YES', false, null],
            'nomor_transaksi_penugasan_aktif' => ['bigint unsigned', 'YES', false, ['status_penugasan', "'aktif'", 'nomor_urutan_transaksi', 'elsenull']],
            'dibuat_pada' => ['datetime', 'NO', false, null],
            'diperbarui_pada' => ['datetime', 'YES', false, null],
        ],
        'catatan_aktivitas_pengguna' => [
            'nomor_catatan_aktivitas' => ['bigint unsigned', 'NO', true, null],
            'nomor_pengguna_pelaku' => ['bigint unsigned', 'YES', false, null],
            'nama_tindakan' => ['varchar(100)', 'NO', false, null],
            'jenis_data_sasaran' => ['varchar(100)', 'NO', false, null],
            'nomor_data_sasaran' => ['bigint unsigned', 'YES', false, null],
            'nomor_urutan_transaksi_terkait' => ['bigint unsigned', 'YES', false, null],
            'nomor_pembayaran_terkait' => ['bigint unsigned', 'YES', false, null],
            'nomor_pengguna_kasir_penerima_uang' => ['bigint unsigned', 'YES', false, null],
            'jumlah_uang_diterima_rupiah' => ['bigint unsigned', 'YES', false, null],
            'waktu_penerimaan_sebenarnya' => ['datetime', 'YES', false, null],
            'referensi_catatan_insiden' => ['varchar(100)', 'YES', false, null],
            'hasil_pemeriksaan' => ['text', 'YES', false, null],
            'status_pembayaran_sebelumnya' => ['varchar(16)', 'YES', false, null],
            'status_pembayaran_sesudahnya' => ['varchar(16)', 'YES', false, null],
            'jumlah_rupiah_sebelumnya' => ['bigint unsigned', 'YES', false, null],
            'jumlah_rupiah_sesudahnya' => ['bigint unsigned', 'YES', false, null],
            'kode_pengecualian_koreksi' => ['varchar(30)', 'YES', false, null],
            'data_sebelumnya' => ['json', 'YES', false, null],
            'data_sesudahnya' => ['json', 'YES', false, null],
            'alasan_tindakan' => ['text', 'YES', false, null],
            'nomor_permintaan' => ['varchar(100)', 'YES', false, null],
            'waktu_aktivitas' => ['datetime', 'NO', false, null],
        ],
    ];

    /**
     * @var array<string, list<string>>
     */
    private const PRIMARY_KEYS = [
        'pengguna' => ['nomor_pengguna'],
        'bantuan_penggantian_kata_sandi_kasir' => ['nomor_bantuan_penggantian_kata_sandi'],
        'layanan' => ['nomor_layanan'],
        'transaksi' => ['nomor_urutan_transaksi'],
        'rincian_transaksi' => ['nomor_rincian_transaksi'],
        'penghitung_nomor_transaksi' => ['tanggal_operasional'],
        'pembayaran' => ['nomor_pembayaran'],
        'penerbitan_nota' => ['nomor_penerbitan_nota'],
        'riwayat_transaksi' => ['nomor_riwayat_transaksi'],
        'penugasan_transaksi' => ['nomor_penugasan_transaksi'],
        'catatan_aktivitas_pengguna' => ['nomor_catatan_aktivitas'],
        'migrations' => ['id'],
    ];

    /**
     * Exact 13 unique indexes on domain tables: table => [index_name => list<col|expr_tokens>]
     *
     * @var array<string, array<string, list<string>>>
     */
    private const UNIQUE_INDEXES = [
        'pengguna' => [
            'uq_pengguna_nama_pengguna' => ['nama_pengguna'],
            'uq_pengguna_alamat_surel' => ['alamat_surel'],
        ],
        'layanan' => [
            'uq_layanan_nama' => ['nama_layanan'],
        ],
        'transaksi' => [
            'uq_transaksi_kode' => ['kode_transaksi'],
            'uq_transaksi_idempotensi' => ['kunci_pencegah_pengiriman_transaksi_ganda'],
            'uq_transaksi_nomor_total' => ['nomor_urutan_transaksi', 'total_tagihan_rupiah'],
        ],
        'pembayaran' => [
            'uq_pembayaran_kunci_idempotensi' => ['kunci_pencegah_pencatatan_pembayaran_ganda'],
            'uq_pembayaran_id_transaksi' => ['nomor_pembayaran', 'nomor_urutan_transaksi'],
            'uq_pembayaran_satu_catatan_efektif' => ['nomor_transaksi_pembayaran_efektif'],
        ],
        'penerbitan_nota' => [
            'uq_penerbitan_nota_urutan_jenis' => ['nomor_urutan_transaksi', 'jenis_nota', 'nomor_terbitan'],
        ],
        'riwayat_transaksi' => [
            'uq_riwayat_transaksi_satu_awal' => ['nomor_urutan_transaksi', 'jenis_peristiwa', 'expr:status_sebelumnya|estimasi_sebelumnya'],
        ],
        'penugasan_transaksi' => [
            'uq_penugasan_transaksi_satu_aktif' => ['nomor_transaksi_penugasan_aktif'],
        ],
        'catatan_aktivitas_pengguna' => [
            'uq_catatan_aktivitas_referensi_insiden' => ['referensi_catatan_insiden'],
        ],
    ];

    /**
     * Exact non-unique indexes from DDL: table => [index_name => list<string>]
     *
     * @var array<string, array<string, list<string>>>
     */
    private const NON_UNIQUE_INDEXES = [
        'bantuan_penggantian_kata_sandi_kasir' => [
            'ix_bantuan_kata_sandi_kasir_aktif' => ['nomor_pengguna_kasir', 'digunakan_pada', 'dibatalkan_pada', 'berlaku_sampai'],
            'fk_bantuan_kata_sandi_admin' => ['nomor_pengguna_admin_penerbit'],
        ],
        'transaksi' => [
            'ix_transaksi_pelanggan_asal' => ['nomor_pelanggan_asal'],
            'ix_transaksi_pembuat_waktu' => ['nomor_pengguna_pembuat', 'waktu_transaksi'],
            'ix_transaksi_penanggung_jawab_status' => ['nomor_pengguna_kasir_penanggung_jawab', 'status_laundry', 'status_pembayaran'],
            'ix_transaksi_waktu' => ['waktu_transaksi'],
            'ix_transaksi_estimasi' => ['tanggal_estimasi_selesai'],
            'fk_transaksi_pengguna_pencatat' => ['nomor_pengguna_pencatat'],
            'fk_transaksi_pengguna_pembuat_pelanggan' => ['nomor_pengguna_pembuat_pelanggan'],
        ],
        'rincian_transaksi' => [
            'ix_rincian_transaksi_induk' => ['nomor_urutan_transaksi'],
            'ix_rincian_layanan' => ['nomor_layanan'],
        ],
        'pembayaran' => [
            'ix_pembayaran_transaksi_jumlah' => ['nomor_urutan_transaksi', 'jumlah_tagihan_dibayar_rupiah'],
            'ix_pembayaran_waktu_penerimaan' => ['waktu_penerimaan_uang'],
            'ix_pembayaran_pengguna_penerima' => ['nomor_pengguna_penerima_uang'],
            'ix_pembayaran_pengguna_pencatat' => ['nomor_pengguna_pencatat_pembayaran'],
        ],
        'penerbitan_nota' => [
            'ix_penerbitan_nota_peminta_waktu' => ['nomor_pengguna_peminta', 'waktu_permintaan_cetak'],
        ],
        'riwayat_transaksi' => [
            'ix_riwayat_transaksi_waktu' => ['nomor_urutan_transaksi', 'waktu_perubahan'],
            'ix_riwayat_transaksi_selesai' => ['status_sesudahnya', 'nomor_urutan_transaksi', 'waktu_perubahan'],
            'fk_riwayat_transaksi_pengubah' => ['nomor_pengguna_pengubah'],
        ],
        'penugasan_transaksi' => [
            'ix_penugasan_transaksi_kasir_status' => ['nomor_pengguna_kasir', 'status_penugasan'],
            'ix_penugasan_transaksi_riwayat' => ['nomor_urutan_transaksi', 'waktu_penugasan'],
            'fk_penugasan_transaksi_pemberi' => ['nomor_pengguna_admin_pemberi'],
            'fk_penugasan_transaksi_pencabut' => ['nomor_pengguna_admin_pencabut'],
        ],
        'catatan_aktivitas_pengguna' => [
            'ix_catatan_aktivitas_pengguna_waktu' => ['nomor_pengguna_pelaku', 'waktu_aktivitas'],
            'ix_catatan_aktivitas_sasaran' => ['jenis_data_sasaran', 'nomor_data_sasaran'],
            'ix_catatan_aktivitas_transaksi_waktu' => ['nomor_urutan_transaksi_terkait', 'waktu_aktivitas'],
            'ix_catatan_aktivitas_pembayaran_waktu' => ['nomor_pembayaran_terkait', 'waktu_aktivitas'],
            'ix_catatan_aktivitas_kasir_penerima' => ['nomor_pengguna_kasir_penerima_uang', 'waktu_penerimaan_sebenarnya'],
            'ix_catatan_aktivitas_permintaan' => ['nomor_permintaan'],
            'fk_catatan_aktivitas_pembayaran_transaksi' => ['nomor_pembayaran_terkait', 'nomor_urutan_transaksi_terkait'],
        ],
    ];

    /**
     * Exact 23 foreign keys (all RESTRICT/RESTRICT), supporting composite FKs.
     *
     * @var array<string, array<string, array{columns: list<string>, ref_table: string, ref_columns: list<string>}>>
     */
    private const FOREIGN_KEYS = [
        'bantuan_penggantian_kata_sandi_kasir' => [
            'fk_bantuan_kata_sandi_kasir' => ['columns' => ['nomor_pengguna_kasir'], 'ref_table' => 'pengguna', 'ref_columns' => ['nomor_pengguna']],
            'fk_bantuan_kata_sandi_admin' => ['columns' => ['nomor_pengguna_admin_penerbit'], 'ref_table' => 'pengguna', 'ref_columns' => ['nomor_pengguna']],
        ],
        'transaksi' => [
            'fk_transaksi_pengguna_pembuat' => ['columns' => ['nomor_pengguna_pembuat'], 'ref_table' => 'pengguna', 'ref_columns' => ['nomor_pengguna']],
            'fk_transaksi_pengguna_penanggung_jawab' => ['columns' => ['nomor_pengguna_kasir_penanggung_jawab'], 'ref_table' => 'pengguna', 'ref_columns' => ['nomor_pengguna']],
            'fk_transaksi_pengguna_pencatat' => ['columns' => ['nomor_pengguna_pencatat'], 'ref_table' => 'pengguna', 'ref_columns' => ['nomor_pengguna']],
            'fk_transaksi_pengguna_pembuat_pelanggan' => ['columns' => ['nomor_pengguna_pembuat_pelanggan'], 'ref_table' => 'pengguna', 'ref_columns' => ['nomor_pengguna']],
        ],
        'rincian_transaksi' => [
            'fk_rincian_transaksi_induk' => ['columns' => ['nomor_urutan_transaksi'], 'ref_table' => 'transaksi', 'ref_columns' => ['nomor_urutan_transaksi']],
            'fk_rincian_layanan' => ['columns' => ['nomor_layanan'], 'ref_table' => 'layanan', 'ref_columns' => ['nomor_layanan']],
        ],
        'pembayaran' => [
            'fk_pembayaran_transaksi_total' => [
                'columns' => ['nomor_urutan_transaksi', 'jumlah_tagihan_dibayar_rupiah'],
                'ref_table' => 'transaksi',
                'ref_columns' => ['nomor_urutan_transaksi', 'total_tagihan_rupiah'],
            ],
            'fk_pembayaran_pengguna_penerima' => ['columns' => ['nomor_pengguna_penerima_uang'], 'ref_table' => 'pengguna', 'ref_columns' => ['nomor_pengguna']],
            'fk_pembayaran_pengguna_pencatat' => ['columns' => ['nomor_pengguna_pencatat_pembayaran'], 'ref_table' => 'pengguna', 'ref_columns' => ['nomor_pengguna']],
        ],
        'penerbitan_nota' => [
            'fk_penerbitan_nota_transaksi' => ['columns' => ['nomor_urutan_transaksi'], 'ref_table' => 'transaksi', 'ref_columns' => ['nomor_urutan_transaksi']],
            'fk_penerbitan_nota_pengguna' => ['columns' => ['nomor_pengguna_peminta'], 'ref_table' => 'pengguna', 'ref_columns' => ['nomor_pengguna']],
        ],
        'riwayat_transaksi' => [
            'fk_riwayat_transaksi_transaksi' => ['columns' => ['nomor_urutan_transaksi'], 'ref_table' => 'transaksi', 'ref_columns' => ['nomor_urutan_transaksi']],
            'fk_riwayat_transaksi_pengubah' => ['columns' => ['nomor_pengguna_pengubah'], 'ref_table' => 'pengguna', 'ref_columns' => ['nomor_pengguna']],
        ],
        'penugasan_transaksi' => [
            'fk_penugasan_transaksi_transaksi' => ['columns' => ['nomor_urutan_transaksi'], 'ref_table' => 'transaksi', 'ref_columns' => ['nomor_urutan_transaksi']],
            'fk_penugasan_transaksi_kasir' => ['columns' => ['nomor_pengguna_kasir'], 'ref_table' => 'pengguna', 'ref_columns' => ['nomor_pengguna']],
            'fk_penugasan_transaksi_pemberi' => ['columns' => ['nomor_pengguna_admin_pemberi'], 'ref_table' => 'pengguna', 'ref_columns' => ['nomor_pengguna']],
            'fk_penugasan_transaksi_pencabut' => ['columns' => ['nomor_pengguna_admin_pencabut'], 'ref_table' => 'pengguna', 'ref_columns' => ['nomor_pengguna']],
        ],
        'catatan_aktivitas_pengguna' => [
            'fk_catatan_aktivitas_pengguna' => ['columns' => ['nomor_pengguna_pelaku'], 'ref_table' => 'pengguna', 'ref_columns' => ['nomor_pengguna']],
            'fk_catatan_aktivitas_kasir_penerima' => ['columns' => ['nomor_pengguna_kasir_penerima_uang'], 'ref_table' => 'pengguna', 'ref_columns' => ['nomor_pengguna']],
            'fk_catatan_aktivitas_transaksi' => ['columns' => ['nomor_urutan_transaksi_terkait'], 'ref_table' => 'transaksi', 'ref_columns' => ['nomor_urutan_transaksi']],
            'fk_catatan_aktivitas_pembayaran_transaksi' => [
                'columns' => ['nomor_pembayaran_terkait', 'nomor_urutan_transaksi_terkait'],
                'ref_table' => 'pembayaran',
                'ref_columns' => ['nomor_pembayaran', 'nomor_urutan_transaksi'],
            ],
        ],
    ];

    /**
     * Exact CHECK constraints per table with required normalized clause tokens.
     *
     * @var array<string, array<string, list<string>>>
     */
    private const CHECK_CONSTRAINTS = [
        'pengguna' => [
            'chk_pengguna_peran' => ['peran_pengguna', 'utf8mb4_0900_bin', "'kasir'", "'admin'", "'owner'"],
            'chk_pengguna_status_aktif' => ['status_akun_aktif', '0', '1'],
            'chk_pengguna_wajib_ganti' => ['wajib_ganti_kata_sandi', '0', '1'],
        ],
        'layanan' => [
            'chk_layanan_satuan' => ['satuan_perhitungan', 'utf8mb4_0900_bin', "'kg'", "'pasang'"],
            'chk_layanan_durasi' => ['lama_pengerjaan_hari', '>0'],
            'chk_layanan_tarif' => ['tarif_per_satuan_rupiah', '1', '9007199254740991'],
            'chk_layanan_status_aktif' => ['status_layanan_aktif', '0', '1'],
        ],
        'transaksi' => [
            'chk_transaksi_status_laundry' => ['status_laundry', 'utf8mb4_0900_bin', "'diproses'", "'siap_diambil'", "'sudah_diambil'"],
            'chk_transaksi_status_pembayaran' => ['status_pembayaran', 'utf8mb4_0900_bin', "'belum_dibayar'", "'lunas'"],
            'chk_transaksi_total' => ['total_tagihan_rupiah', '1', '9007199254740991'],
            'chk_transaksi_kode_format' => ['regexp_like', 'kode_transaksi', 'right'],
            'chk_transaksi_pengambilan' => ['status_laundry', "'sudah_diambil'", 'waktu_pengambilan', 'isnotnull'],
            'chk_transaksi_waktu_pengambilan' => ['waktu_pengambilan', 'isnull', 'waktu_transaksi'],
        ],
        'rincian_transaksi' => [
            'chk_rincian_satuan' => ['satuan_saat_transaksi', 'utf8mb4_0900_bin', "'kg'", "'pasang'"],
            'chk_rincian_jumlah' => ['jumlah_layanan', '>0'],
            'chk_rincian_durasi' => ['lama_pengerjaan_saat_transaksi_hari', '>0'],
            'chk_rincian_nominal' => ['tarif_satuan_saat_transaksi_rupiah', 'subtotal_rupiah', '9007199254740991'],
            'chk_rincian_subtotal' => ['subtotal_rupiah', 'decimal(30,0)', 'jumlah_layanan', 'tarif_satuan_saat_transaksi_rupiah'],
        ],
        'penghitung_nomor_transaksi' => [
            'chk_penghitung_nomor_harian' => ['nomor_terakhir_digunakan', '0', '9999'],
        ],
        'pembayaran' => [
            'chk_pembayaran_status_catatan' => ['status_catatan_pembayaran', 'utf8mb4_0900_bin', "'sah'", "'dikoreksi'"],
            'chk_pembayaran_metode' => ['metode_pembayaran', 'utf8mb4_0900_bin', "'tunai'"],
            'chk_pembayaran_nominal' => ['jumlah_tagihan_dibayar_rupiah', 'uang_diterima_rupiah', '9007199254740991'],
        ],
        'penerbitan_nota' => [
            'chk_penerbitan_nota_jenis' => ['jenis_nota', 'utf8mb4_0900_bin', "'belum_dibayar'", "'lunas'"],
            'chk_penerbitan_nota_urutan' => ['nomor_terbitan', '>0'],
            'chk_penerbitan_nota_kertas' => ['ukuran_kertas', 'utf8mb4_0900_bin', "'80mm'"],
            'chk_penerbitan_nota_snapshot' => ['json_type', 'data_nota_pada_saat_penerbitan', "'object'"],
        ],
        'riwayat_transaksi' => [
            'chk_riwayat_transaksi_bentuk' => ['jenis_peristiwa', "'status_laundry'", "'estimasi'", 'estimasi_sesudahnya'],
            'chk_riwayat_transaksi_status_awal_lanjutan' => ['jenis_peristiwa', "'status_laundry'", 'status_sebelumnya', 'status_sesudahnya', "'diproses'"],
            'chk_riwayat_transaksi_rollback_beralasan' => ['field', 'status_sebelumnya', 'status_sesudahnya', 'alasan_perubahan'],
        ],
        'penugasan_transaksi' => [
            'chk_penugasan_transaksi_sumber' => ['sumber_penugasan', 'utf8mb4_0900_bin', "'otomatis_saat_dibuat'", "'admin'"],
            'chk_penugasan_transaksi_pemberi_sumber' => ['sumber_penugasan', "'otomatis_saat_dibuat'", "'admin'", 'nomor_pengguna_admin_pemberi', 'isnull', 'isnotnull'],
            'chk_penugasan_transaksi_status' => ['status_penugasan', 'utf8mb4_0900_bin', "'aktif'", "'digantikan'", "'dicabut'"],
            'chk_penugasan_transaksi_urutan_waktu' => ['waktu_pencabutan', 'waktu_penugasan'],
            'chk_penugasan_transaksi_pencabutan_lengkap' => ['status_penugasan', "'aktif'", 'waktu_pencabutan', 'nomor_pengguna_admin_pencabut', 'alasan_pencabutan'],
        ],
        'catatan_aktivitas_pengguna' => [
            'chk_catatan_aktivitas_pembayaran_context' => ['nomor_pembayaran_terkait', 'nomor_urutan_transaksi_terkait'],
            'chk_catatan_aktivitas_koreksi_pembayaran' => ["'pembayaran_dikoreksi'", "'pembayaran_direkonsiliasi'", "'g1-d3'", 'referensi_catatan_insiden'],
        ],
    ];

    /**
     * @return list<string>
     */
    public static function tableNames(): array
    {
        return array_keys(self::DOMAIN_COLUMNS);
    }

    /**
     * @param  list<string>  $tableNames
     */
    public static function assertExistingTables(Connection $connection, array $tableNames): void
    {
        if ($connection->getDriverName() !== 'mysql') {
            throw new RuntimeException('QC-2 Azharilaundry hanya mendukung MySQL 8.0.30.');
        }

        $database = $connection->getDatabaseName();
        $errors = [];

        foreach ($tableNames as $table) {
            if (! array_key_exists($table, self::DOMAIN_COLUMNS)) {
                $errors[] = "tabel {$table} bukan bagian dari manifest QC-2";

                continue;
            }

            $tableRow = $connection->selectOne(
                'SELECT ENGINE FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND TABLE_TYPE = ?',
                [$database, $table, 'BASE TABLE'],
            );
            if (! $tableRow) {
                $errors[] = "tabel target {$table} tidak ditemukan";

                continue;
            }

            if (strtoupper((string) $tableRow->ENGINE) !== 'INNODB') {
                $errors[] = "tabel {$table} menggunakan engine {$tableRow->ENGINE}, bukan InnoDB";
            }

            self::assertTableColumns($connection, $database, $table, self::DOMAIN_COLUMNS[$table], $errors);
            self::assertPrimaryKey($connection, $database, $table, self::PRIMARY_KEYS[$table], $errors);
        }

        if ($errors !== []) {
            throw new RuntimeException("Struktur tabel QC-2 tidak sesuai:\n- ".implode("\n- ", $errors));
        }
    }

    public static function assertExistingSchema(Connection $connection): void
    {
        if ($connection->getDriverName() !== 'mysql') {
            throw new RuntimeException('QC-2 Azharilaundry hanya mendukung MySQL 8.0.30.');
        }

        $database = $connection->getDatabaseName();
        $tableRows = $connection->select(
            "SELECT TABLE_NAME, ENGINE, TABLE_COLLATION
             FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'",
            [$database],
        );

        $actualTables = [];
        foreach ($tableRows as $row) {
            $actualTables[$row->TABLE_NAME] = $row;
        }

        $expectedTables = [...array_keys(self::DOMAIN_COLUMNS), 'migrations'];
        $actualNames = array_keys($actualTables);
        $missing = array_values(array_diff($expectedTables, $actualNames));
        $unexpected = array_values(array_diff($actualNames, $expectedTables));
        if ($missing !== [] || $unexpected !== [] || count($actualNames) !== 12) {
            throw new RuntimeException(
                'Manifest tepat 12 tabel fisik QC-2 tidak terpenuhi. Hilang: '
                .implode(', ', $missing)
                .'; tak dikenal: '.implode(', ', $unexpected).'.'
            );
        }

        $errors = [];
        foreach (self::DOMAIN_COLUMNS as $table => $columnSpecs) {
            $tableMeta = $actualTables[$table];
            if (strtoupper((string) $tableMeta->ENGINE) !== 'INNODB') {
                $errors[] = "tabel {$table} menggunakan engine {$tableMeta->ENGINE}, bukan InnoDB";
            }

            self::assertTableColumns($connection, $database, $table, $columnSpecs, $errors);
            self::assertPrimaryKey($connection, $database, $table, self::PRIMARY_KEYS[$table], $errors);
        }

        self::assertMigrationsTable($connection, $database, $actualTables['migrations'], $errors);
        self::assertUniqueIndexes($connection, $database, $errors);
        self::assertNonUniqueIndexes($connection, $database, $errors);
        self::assertForeignKeys($connection, $database, $errors);
        self::assertCheckConstraints($connection, $database, $errors);

        if ($errors !== []) {
            throw new RuntimeException("Schema QC-2 tidak sesuai kontrak DDL:\n- ".implode("\n- ", $errors));
        }
    }

    /**
     * @param  list<string>  $ran
     */
    public static function prepareBaseline(Connection $connection, array $ran): bool
    {
        if ($connection->getDriverName() !== 'mysql') {
            throw new RuntimeException('QC-2 Azharilaundry hanya mendukung MySQL 8.0.30.');
        }

        $database = $connection->getDatabaseName();
        $tableRows = $connection->select(
            'SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = ?',
            [$database, 'BASE TABLE'],
        );
        $actualTables = array_map(static fn (object $row): string => $row->TABLE_NAME, $tableRows);
        $existing = array_values(array_intersect(self::tableNames(), $actualTables));
        $markerExists = in_array(self::MARKER_TABLE, $actualTables, true);

        if ($markerExists) {
            self::assertValidMarkerStructure($connection);
            $markerRows = $connection->table(self::MARKER_TABLE)->get(['id', 'state']);
            if ($markerRows->isEmpty() && $existing === [] && $ran === []) {
                self::insertMarkerState($connection);
                $markerRows = $connection->table(self::MARKER_TABLE)->get(['id', 'state']);
            }

            if ($markerRows->count() !== 1
                || (int) $markerRows[0]->id !== 1
                || $markerRows[0]->state !== 'baseline_pending') {
                throw new RuntimeException('Penanda baseline ada tetapi struktur/integritasnya tidak dapat diverifikasi.');
            }
        }

        if (count($existing) === count(self::DOMAIN_COLUMNS) && ! $markerExists) {
            self::assertExistingSchema($connection);

            return true;
        }

        if ($existing === []) {
            if ($markerExists) {
                return false;
            }
            if ($ran !== []) {
                throw new RuntimeException('Database berisi riwayat migration tetapi belum memiliki schema domain; baseline fresh ditolak.');
            }

            self::createMarker($connection);

            return false;
        }

        if (! $markerExists) {
            $missing = array_values(array_diff(self::tableNames(), $existing));
            throw new RuntimeException(
                'Schema existing parsial ditolak; tidak membuat tabel domain yang hilang. Tabel yang belum ada: '.implode(', ', $missing)
            );
        }

        self::assertExistingTables($connection, $existing);

        return false;
    }

    public static function hasBaselineMarker(Connection $connection): bool
    {
        return $connection->getSchemaBuilder()->hasTable(self::MARKER_TABLE);
    }

    public static function finishBaseline(Connection $connection): void
    {
        if (! self::hasBaselineMarker($connection)) {
            return;
        }

        self::assertValidMarker($connection);
        $connection->getSchemaBuilder()->drop(self::MARKER_TABLE);
        self::assertExistingSchema($connection);
    }

    public static function assertTokenResetSchema(Connection $connection): void
    {
        if (! $connection->getSchemaBuilder()->hasTable('bantuan_penggantian_kata_sandi_kasir')) {
            throw new RuntimeException('Schema bantuan pemulihan Kasir tidak tersedia.');
        }
    }

    /**
     * @param  array<string, array{0: string, 1: 'YES'|'NO', 2: bool, 3: list<string>|null}>  $expectedColumns
     * @param  list<string>  $errors
     */
    private static function assertTableColumns(
        Connection $connection,
        string $database,
        string $table,
        array $expectedColumns,
        array &$errors,
    ): void {
        $rows = $connection->select(
            'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, EXTRA, GENERATION_EXPRESSION
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?
             ORDER BY ORDINAL_POSITION',
            [$database, $table],
        );

        $actual = [];
        foreach ($rows as $row) {
            $actual[$row->COLUMN_NAME] = $row;
        }

        $missing = array_values(array_diff(array_keys($expectedColumns), array_keys($actual)));
        $unexpected = array_values(array_diff(array_keys($actual), array_keys($expectedColumns)));
        if ($missing !== []) {
            $errors[] = "tabel {$table} kehilangan kolom: ".implode(', ', $missing);
        }
        if ($unexpected !== []) {
            $errors[] = "tabel {$table} memiliki kolom tak dikenal: ".implode(', ', $unexpected);
        }

        foreach ($expectedColumns as $name => [$expectedType, $expectedNull, $expectedAutoInc, $expectedGenTokens]) {
            if (! isset($actual[$name])) {
                continue;
            }
            $col = $actual[$name];
            $actualType = strtolower((string) $col->COLUMN_TYPE);
            $actualNull = strtoupper((string) $col->IS_NULLABLE);
            $actualExtra = strtolower((string) $col->EXTRA);

            if ($actualType !== $expectedType) {
                $errors[] = "{$table}.{$name} bertipe {$actualType}, seharusnya {$expectedType}";
            }
            if ($actualNull !== $expectedNull) {
                $errors[] = "{$table}.{$name} nullable={$actualNull}, seharusnya {$expectedNull}";
            }
            if ($expectedAutoInc && ! str_contains($actualExtra, 'auto_increment')) {
                $errors[] = "{$table}.{$name} wajib AUTO_INCREMENT";
            }
            if (! $expectedAutoInc && str_contains($actualExtra, 'auto_increment')) {
                $errors[] = "{$table}.{$name} tidak boleh AUTO_INCREMENT";
            }

            if ($expectedGenTokens !== null) {
                if (! str_contains($actualExtra, 'stored generated')) {
                    $errors[] = "{$table}.{$name} wajib STORED GENERATED";

                    continue;
                }
                $normalized = self::normalizeExpression((string) $col->GENERATION_EXPRESSION);
                foreach ($expectedGenTokens as $token) {
                    if (! str_contains($normalized, $token)) {
                        $errors[] = "{$table}.{$name} memiliki ekspresi generated tidak sesuai ({$col->GENERATION_EXPRESSION})";
                        break;
                    }
                }
            } elseif (str_contains($actualExtra, 'generated')) {
                $errors[] = "{$table}.{$name} tidak boleh kolom generated";
            }
        }
    }

    /**
     * @param  list<string>  $expectedColumns
     * @param  list<string>  $errors
     */
    private static function assertPrimaryKey(
        Connection $connection,
        string $database,
        string $table,
        array $expectedColumns,
        array &$errors,
    ): void {
        $rows = $connection->select(
            'SELECT COLUMN_NAME
             FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?
             ORDER BY ORDINAL_POSITION',
            [$database, $table, 'PRIMARY'],
        );
        $actual = array_map(static fn (object $row): string => $row->COLUMN_NAME, $rows);
        if ($actual !== $expectedColumns) {
            $errors[] = "primary key tabel {$table} adalah ".json_encode($actual).', seharusnya '.json_encode($expectedColumns);
        }
    }

    /**
     * @param  list<string>  $errors
     */
    private static function assertMigrationsTable(
        Connection $connection,
        string $database,
        object $tableMeta,
        array &$errors,
    ): void {
        if (strtoupper((string) $tableMeta->ENGINE) !== 'INNODB') {
            $errors[] = "tabel migrations menggunakan engine {$tableMeta->ENGINE}, bukan InnoDB";
        }
        if (strtolower((string) $tableMeta->TABLE_COLLATION) !== 'utf8mb4_unicode_ci') {
            $errors[] = "tabel migrations menggunakan collation {$tableMeta->TABLE_COLLATION}, seharusnya utf8mb4_unicode_ci";
        }

        $rows = $connection->select(
            'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, CHARACTER_SET_NAME, COLLATION_NAME, EXTRA
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?
             ORDER BY ORDINAL_POSITION',
            [$database, 'migrations'],
        );
        $byName = [];
        foreach ($rows as $row) {
            $byName[$row->COLUMN_NAME] = $row;
        }

        $names = array_keys($byName);
        sort($names);
        if ($names !== ['batch', 'id', 'migration']) {
            $errors[] = 'daftar kolom tabel migrations tidak persis [id, migration, batch]';

            return;
        }

        $id = $byName['id'];
        $migration = $byName['migration'];
        $batch = $byName['batch'];

        if (strtolower((string) $id->COLUMN_TYPE) !== 'int unsigned'
            || $id->IS_NULLABLE !== 'NO'
            || ! str_contains(strtolower((string) $id->EXTRA), 'auto_increment')) {
            $errors[] = 'kolom migrations.id harus INT UNSIGNED NOT NULL AUTO_INCREMENT';
        }
        if (strtolower((string) $migration->COLUMN_TYPE) !== 'varchar(100)'
            || $migration->IS_NULLABLE !== 'NO'
            || strtolower((string) $migration->CHARACTER_SET_NAME) !== 'utf8mb4'
            || strtolower((string) $migration->COLLATION_NAME) !== 'utf8mb4_unicode_ci') {
            $errors[] = 'kolom migrations.migration harus VARCHAR(100) NOT NULL utf8mb4_unicode_ci';
        }
        if (strtolower((string) $batch->COLUMN_TYPE) !== 'int'
            || $batch->IS_NULLABLE !== 'NO') {
            $errors[] = 'kolom migrations.batch harus INT NOT NULL';
        }

        self::assertPrimaryKey($connection, $database, 'migrations', ['id'], $errors);
    }

    /**
     * @param  list<string>  $errors
     */
    private static function assertUniqueIndexes(Connection $connection, string $database, array &$errors): void
    {
        $rows = $connection->select(
            'SELECT TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX, COLUMN_NAME, EXPRESSION
             FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = ? AND NON_UNIQUE = 0 AND INDEX_NAME <> ?
             ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX',
            [$database, 'PRIMARY'],
        );

        $actual = [];
        $count = 0;
        foreach ($rows as $row) {
            if (! isset($actual[$row->TABLE_NAME][$row->INDEX_NAME])) {
                $count++;
            }
            $actual[$row->TABLE_NAME][$row->INDEX_NAME][] = $row->COLUMN_NAME !== null
                ? $row->COLUMN_NAME
                : 'expr:'.self::normalizeExpression((string) $row->EXPRESSION);
        }

        if ($count !== 13) {
            $errors[] = "jumlah unique key harus tepat 13, ditemukan {$count}";
        }

        foreach (self::UNIQUE_INDEXES as $table => $expectedMap) {
            $actualMap = $actual[$table] ?? [];
            foreach ($expectedMap as $indexName => $expectedParts) {
                if (! isset($actualMap[$indexName])) {
                    $errors[] = "unique key {$table}.{$indexName} tidak ditemukan";

                    continue;
                }
                $actualParts = $actualMap[$indexName];
                if (count($actualParts) !== count($expectedParts)) {
                    $errors[] = "unique key {$table}.{$indexName} memiliki jumlah kolom berbeda";

                    continue;
                }
                foreach ($expectedParts as $i => $expectedPart) {
                    if (str_starts_with($expectedPart, 'expr:')) {
                        $tokens = explode('|', substr($expectedPart, 5));
                        $actualPart = $actualParts[$i];
                        if (! str_starts_with($actualPart, 'expr:')) {
                            $errors[] = "unique key {$table}.{$indexName} bagian ke-{$i} harus functional expression";
                            break;
                        }
                        foreach ($tokens as $token) {
                            if (! str_contains($actualPart, $token)) {
                                $errors[] = "unique key {$table}.{$indexName} ekspresi fungsional tidak sesuai";
                                break 2;
                            }
                        }
                    } elseif ($actualParts[$i] !== $expectedPart) {
                        $errors[] = "unique key {$table}.{$indexName} tidak sesuai (aktual ".json_encode($actualParts).')';
                        break;
                    }
                }
            }

            foreach (array_keys($actualMap) as $actualIndex) {
                if (! isset($expectedMap[$actualIndex])) {
                    $errors[] = "unique key tak dikenal {$table}.{$actualIndex}";
                }
            }
        }

        foreach (array_keys($actual) as $actualTable) {
            if (! isset(self::UNIQUE_INDEXES[$actualTable])) {
                $errors[] = "tabel {$actualTable} tidak seharusnya memiliki unique key non-primary";
            }
        }
    }

    /**
     * @param  list<string>  $errors
     */
    private static function assertNonUniqueIndexes(Connection $connection, string $database, array &$errors): void
    {
        $rows = $connection->select(
            'SELECT TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX, COLUMN_NAME
             FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = ? AND NON_UNIQUE = 1
             ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX',
            [$database],
        );

        $actual = [];
        foreach ($rows as $row) {
            $actual[$row->TABLE_NAME][$row->INDEX_NAME][] = $row->COLUMN_NAME;
        }

        foreach (self::NON_UNIQUE_INDEXES as $table => $expectedMap) {
            $actualMap = $actual[$table] ?? [];
            foreach ($expectedMap as $indexName => $expectedCols) {
                if (! isset($actualMap[$indexName])) {
                    $errors[] = "indeks {$table}.{$indexName} tidak ditemukan";
                } elseif ($actualMap[$indexName] !== $expectedCols) {
                    $errors[] = "indeks {$table}.{$indexName} kolomnya ".json_encode($actualMap[$indexName]).', seharusnya '.json_encode($expectedCols);
                }
            }
        }
    }

    /**
     * @param  list<string>  $errors
     */
    private static function assertForeignKeys(Connection $connection, string $database, array &$errors): void
    {
        $rows = $connection->select(
            'SELECT kcu.TABLE_NAME, kcu.CONSTRAINT_NAME, kcu.COLUMN_NAME, kcu.REFERENCED_TABLE_NAME,
                    kcu.REFERENCED_COLUMN_NAME, rc.DELETE_RULE, rc.UPDATE_RULE
             FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE AS kcu
             INNER JOIN INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS AS rc
                 ON rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA
                 AND rc.TABLE_NAME = kcu.TABLE_NAME
                 AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
             WHERE kcu.CONSTRAINT_SCHEMA = ? AND kcu.REFERENCED_TABLE_NAME IS NOT NULL
             ORDER BY kcu.TABLE_NAME, kcu.CONSTRAINT_NAME, kcu.ORDINAL_POSITION',
            [$database],
        );

        $actual = [];
        foreach ($rows as $row) {
            $table = $row->TABLE_NAME;
            $name = $row->CONSTRAINT_NAME;
            if (! isset($actual[$table][$name])) {
                $actual[$table][$name] = [
                    'columns' => [],
                    'ref_table' => $row->REFERENCED_TABLE_NAME,
                    'ref_columns' => [],
                    'delete_rule' => strtoupper((string) $row->DELETE_RULE),
                    'update_rule' => strtoupper((string) $row->UPDATE_RULE),
                ];
            }
            $actual[$table][$name]['columns'][] = $row->COLUMN_NAME;
            $actual[$table][$name]['ref_columns'][] = $row->REFERENCED_COLUMN_NAME;
        }

        $totalActual = 0;
        foreach ($actual as $tableFks) {
            $totalActual += count($tableFks);
        }
        if ($totalActual !== 23) {
            $errors[] = "jumlah foreign key harus tepat 23, ditemukan {$totalActual}";
        }

        foreach (self::FOREIGN_KEYS as $table => $expectedFks) {
            $actualFks = $actual[$table] ?? [];
            foreach ($expectedFks as $name => $spec) {
                if (! isset($actualFks[$name])) {
                    $errors[] = "foreign key {$table}.{$name} tidak ditemukan";

                    continue;
                }
                $found = $actualFks[$name];
                if ($found['columns'] !== $spec['columns']
                    || $found['ref_table'] !== $spec['ref_table']
                    || $found['ref_columns'] !== $spec['ref_columns']
                    || $found['delete_rule'] !== 'RESTRICT'
                    || $found['update_rule'] !== 'RESTRICT') {
                    $errors[] = "foreign key {$table}.{$name} tidak sesuai spesifikasi RESTRICT/RESTRICT";
                }
            }
            foreach (array_keys($actualFks) as $actualName) {
                if (! isset($expectedFks[$actualName])) {
                    $errors[] = "foreign key tak dikenal {$table}.{$actualName}";
                }
            }
        }

        foreach (array_keys($actual) as $actualTable) {
            if (! isset(self::FOREIGN_KEYS[$actualTable])) {
                $errors[] = "tabel {$actualTable} memiliki foreign key tak terduga";
            }
        }
    }

    /**
     * @param  list<string>  $errors
     */
    private static function assertCheckConstraints(Connection $connection, string $database, array &$errors): void
    {
        $rows = $connection->select(
            "SELECT tc.TABLE_NAME, tc.CONSTRAINT_NAME, cc.CHECK_CLAUSE
             FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS AS tc
             INNER JOIN INFORMATION_SCHEMA.CHECK_CONSTRAINTS AS cc
                 ON cc.CONSTRAINT_SCHEMA = tc.CONSTRAINT_SCHEMA
                 AND cc.CONSTRAINT_NAME = tc.CONSTRAINT_NAME
             WHERE tc.CONSTRAINT_SCHEMA = ? AND tc.CONSTRAINT_TYPE = 'CHECK'
             ORDER BY tc.TABLE_NAME, tc.CONSTRAINT_NAME",
            [$database],
        );

        $actual = [];
        $totalActual = 0;
        foreach ($rows as $row) {
            $actual[$row->TABLE_NAME][$row->CONSTRAINT_NAME] = self::normalizeExpression((string) $row->CHECK_CLAUSE);
            $totalActual++;
        }

        $expectedTotal = 0;
        foreach (self::CHECK_CONSTRAINTS as $constraints) {
            $expectedTotal += count($constraints);
        }

        if ($totalActual !== $expectedTotal) {
            $errors[] = "jumlah CHECK constraint harus tepat {$expectedTotal}, ditemukan {$totalActual}";
        }

        foreach (self::CHECK_CONSTRAINTS as $table => $expectedChecks) {
            $actualChecks = $actual[$table] ?? [];
            foreach ($expectedChecks as $name => $tokens) {
                if (! isset($actualChecks[$name])) {
                    $errors[] = "CHECK constraint {$table}.{$name} tidak ditemukan";

                    continue;
                }
                foreach ($tokens as $token) {
                    if (! str_contains($actualChecks[$name], $token)) {
                        $errors[] = "CHECK constraint {$table}.{$name} tidak memuat klausul yang diharapkan ({$token})";
                        break;
                    }
                }
            }
            foreach (array_keys($actualChecks) as $actualName) {
                if (! isset($expectedChecks[$actualName])) {
                    $errors[] = "CHECK constraint tak dikenal {$table}.{$actualName}";
                }
            }
        }

        foreach (array_keys($actual) as $actualTable) {
            if (! isset(self::CHECK_CONSTRAINTS[$actualTable])) {
                $errors[] = "tabel {$actualTable} memiliki CHECK constraint tak terduga";
            }
        }
    }

    private static function normalizeExpression(string $expression): string
    {
        return strtolower(str_replace(['`', '_utf8mb4', ' ', "\r", "\n", "\t", '\\'], '', $expression));
    }

    private static function createMarker(Connection $connection): void
    {
        $connection->getSchemaBuilder()->create(self::MARKER_TABLE, function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->unsignedTinyInteger('id')->primary();
            $table->string('state', 30);
            $table->dateTime('created_at');
        });
        self::insertMarkerState($connection);
    }

    private static function insertMarkerState(Connection $connection): void
    {
        $connection->table(self::MARKER_TABLE)->insert([
            'id' => 1,
            'state' => 'baseline_pending',
            'created_at' => now('UTC')->format('Y-m-d H:i:s'),
        ]);
    }

    private static function assertValidMarker(Connection $connection): void
    {
        self::assertValidMarkerStructure($connection);
        $rows = $connection->table(self::MARKER_TABLE)->get(['id', 'state']);

        if ($rows->count() !== 1
            || (int) $rows[0]->id !== 1
            || $rows[0]->state !== 'baseline_pending') {
            throw new RuntimeException('Penanda baseline ada tetapi struktur/integritasnya tidak dapat diverifikasi.');
        }
    }

    private static function assertValidMarkerStructure(Connection $connection): void
    {
        $database = $connection->getDatabaseName();
        $table = $connection->selectOne(
            'SELECT ENGINE, TABLE_COLLATION FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
            [$database, self::MARKER_TABLE],
        );
        $columns = $connection->select(
            'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION',
            [$database, self::MARKER_TABLE],
        );
        $columnDefinitions = array_map(
            static fn (object $row): array => [$row->COLUMN_NAME, strtolower((string) $row->COLUMN_TYPE), $row->IS_NULLABLE],
            $columns,
        );
        $primary = $connection->select(
            'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? ORDER BY ORDINAL_POSITION',
            [$database, self::MARKER_TABLE, 'PRIMARY'],
        );

        if (! $table
            || strtoupper((string) $table->ENGINE) !== 'INNODB'
            || $table->TABLE_COLLATION !== 'utf8mb4_unicode_ci'
            || $columnDefinitions !== [
                ['id', 'tinyint unsigned', 'NO'],
                ['state', 'varchar(30)', 'NO'],
                ['created_at', 'datetime', 'NO'],
            ]
            || array_map(static fn (object $row): string => $row->COLUMN_NAME, $primary) !== ['id']) {
            throw new RuntimeException('Struktur penanda baseline rusak; pemulihan otomatis ditolak.');
        }
    }
}
