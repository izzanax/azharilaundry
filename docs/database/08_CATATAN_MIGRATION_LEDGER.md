# Rancangan adopsi Laravel `migrations`

Tabel `migrations` adalah ledger framework. Schema candidate membuat tabel tersebut dengan kolom standar (`id`, `migration`, `batch`), tetapi **DDL tidak mengisi data migration**.

Hal yang diketahui dari dump terdahulu (10 Desember, bukan backup terakhir 14 Desember):

- `2026_11_22_000001_create_token_reset_kata_sandi_table`
- `2026_11_23_000001_add_description_and_active_status_to_layanan_table`
- `2026_12_05_000001_drop_token_reset_kata_sandi_table`
- `2026_11_26_000001_make_transaksi_customer_index_non_unique`

Hasil ini tidak boleh dipakai sebagai pengganti pembacaan ledger terbaru. Backup/staging 14 Desember memiliki 4 baris pada `migrations`, tetapi nama/batch aktual harus dibaca ulang oleh inspeksi staging.

Source pada commit `088ef3e` juga berisi migration baseline `2026_11_22_000000_adopt_existing_azharilaundry_schema` dan migration `2026_11_22_000002_add_wajib_ganti_kata_sandi_to_pengguna_table` di subfolder migration Azharilaundry. QC-2 harus memutuskan secara eksplisit:

1. Apakah baseline adoption perlu dicatat di ledger target karena semua 12 tabel dibuat/dimap sebelum Laravel boot.
2. Apakah migration `wajib_ganti_kata_sandi` sudah terwakili oleh struktur target sehingga tidak boleh dieksekusi lagi.
3. Bagaimana mempertahankan seluruh baris migration sumber tanpa duplikasi, mengubah urutan batch secara tidak sah, atau membuat Laravel mengulang operasi lama.
4. Bagaimana `AzharilaundryMigrate`, `AzharilaundryBaselineSchema`, dan schema contract mengenali baseline target baru.
5. Fresh-install path dan baseline-adoption path diuji terpisah pada MySQL 8.0.30.

Jangan menambah baris migration palsu atau batch sembarang hanya agar `php artisan migrate:status` terlihat hijau. Catatan ledger harus mencerminkan migration yang benar-benar telah direpresentasikan pada schema target.
