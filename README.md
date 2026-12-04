# Azharilaundry

Aplikasi web internal untuk membantu operasional satu outlet laundry: pelanggan, transaksi multi-layanan, pembayaran tunai, status laundry, serta laporan berbasis peran.

## Teknologi

- PHP 8.3 dan Laravel 13
- MySQL 8.0
- Composer
- Node.js, npm, dan Vite

## Pengembangan lokal

1. Pasang dependency PHP dengan `composer install` dan frontend dengan `npm ci`.
2. Salin `.env.example` menjadi `.env`, lalu isi konfigurasi untuk database pengembangan tersendiri. Jangan arahkan setup atau test ke database operasional.
3. Buat key lokal dengan `php artisan key:generate`.
4. Jalankan `php artisan azharilaundry:migrate` hanya setelah memastikan target adalah database MySQL pengembangan yang memang disiapkan untuk aplikasi.
5. Jalankan `npm run build` untuk membuat asset frontend.
6. Jalankan test terisolasi dengan `php artisan test`.

Jangan gunakan `migrate:fresh`, `db:wipe`, atau seeder untuk menyiapkan database operasional. Command migration resmi memeriksa target dan schema sebelum melanjutkan.

## Deployment demo

Panduan deployment GitHub ke Railway, termasuk database baru, variables, pre-deploy, healthcheck, akun awal, dan acceptance test, ada di [docs/DEPLOY_RAILWAY_DEMO.md](docs/DEPLOY_RAILWAY_DEMO.md).

Jangan masukkan `.env`, key, password, SQL dump, atau data pelanggan/transaksi ke repository.
