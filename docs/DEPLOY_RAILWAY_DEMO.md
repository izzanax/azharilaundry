# Deploy Demo Azharilaundry ke Railway

Panduan ini memakai branch GitHub `railway-demo`, Railpack, dan service MySQL Railway khusus demo. Database Laragon dan data pelanggan/transaksi nyata tidak digunakan. Jangan import SQL dump: inisialisasi dilakukan oleh command migration resmi.

## 1. Arsitektur

- Satu service aplikasi Laravel di-build oleh Railpack dan menggunakan document root `public`.
- Satu service MySQL Railway terpisah menjadi database operasional demo; hubungkan melalui private networking.
- Data transaksi disimpan di MySQL. Session dan cache memakai file lokal sementara, queue synchronous, email memakai log.
- Pre-deploy menjalankan validasi schema dan command migration resmi sebelum deployment baru aktif.
- Jangan menambahkan Dockerfile, server web kustom, Railway Volume, atau service worker untuk demo satu outlet tanpa kebutuhan terverifikasi.

Source diperiksa terhadap [Railway Laravel guide](https://railway.com/guides/laravel), [Railpack PHP guide](https://railpack.com/languages/php), [Railway MySQL guide](https://docs.railway.com/databases/mysql), [pre-deploy docs](https://docs.railway.com/deployments/pre-deploy-command), dan [healthcheck docs](https://docs.railway.com/deployments/healthchecks).

## 2. Buat service di Dashboard

1. Buat project dan environment demo baru.
2. Tambahkan service **MySQL**. Pastikan database baru dan kosong, menggunakan MySQL 8.x (bukan MariaDB). Versi yang diuji pada skema referensi adalah MySQL 8.0.30; versi MySQL 8.x lain belum diuji di project ini.
3. Pertahankan MySQL pada private networking. Jangan aktifkan TCP Proxy/public access untuk database.
4. Tambahkan service dari GitHub repository `izzanax/azharilaundry`, branch `railway-demo`.
5. Pilih Railpack. Biarkan build dan start settings otomatis. Jangan set Dockerfile, custom start command, atau `railway.json`.
6. Tambahkan variable aplikasi dari tabel berikut. Ganti namespace `MySQL` dengan nama service database aktual di Railway.

Railpack mengenali PHP dari `composer.json`, versi PHP dari constraint proyek, `pdo_mysql` dari `ext-pdo_mysql`, Laravel dari file `artisan`, dan frontend dari `package.json`. Railpack menyiapkan FrankenPHP, document root Laravel, permission storage, dan optimasi cache. Karena Railpack menjalankan migration standar saat startup secara default, `RAILPACK_SKIP_MIGRATIONS=true` wajib dipasang.

## 3. Variables

Isi di service aplikasi, bukan di repository. Jangan pernah mengirim nilai rahasia ke chat atau commit ke Git.

| Variable | Value |
| --- | --- |
| `APP_NAME` | `Azharilaundry` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | Secret baru, khusus Railway; generate secara lokal dengan `php artisan key:generate --show` |
| `APP_URL` | `https://<domain-Railway>` setelah domain dibuat |
| `LOG_CHANNEL` | `stderr` |
| `LOG_LEVEL` | `info` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | `${{MySQL.MYSQLHOST}}` |
| `DB_PORT` | `${{MySQL.MYSQLPORT}}` |
| `DB_DATABASE` | `${{MySQL.MYSQLDATABASE}}` |
| `DB_USERNAME` | `${{MySQL.MYSQLUSER}}` |
| `DB_PASSWORD` | `${{MySQL.MYSQLPASSWORD}}` (secret reference Railway) |
| `DB_COLLATION` | `utf8mb4_0900_ai_ci` |
| `SESSION_DRIVER` | `file` |
| `SESSION_SECURE_COOKIE` | `true` |
| `SESSION_HTTP_ONLY` | `true` |
| `SESSION_SAME_SITE` | `lax` |
| `CACHE_STORE` | `file` |
| `QUEUE_CONNECTION` | `sync` |
| `MAIL_MAILER` | `log` |
| `RAILPACK_SKIP_MIGRATIONS` | `true` |

`APP_TIMEZONE` tidak perlu ditambahkan: `config/app.php` menetapkan UTC dan kode operasional mengonversi waktu bisnis secara eksplisit ke Asia/Jakarta. `FILESYSTEM_DISK` juga tidak perlu diubah untuk alur demo yang ada. `SESSION_DRIVER=file` dan `CACHE_STORE=file` cocok untuk satu replica; restart dapat menghapus session/cache. Pemulihan password tidak memakai email; `MAIL_MAILER=log` bukan bagian dari autentikasi. Jangan mengaktifkan replica tambahan sebelum session bersama dikonfigurasi.

Railway menyediakan `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, dan `MYSQLPASSWORD` pada service database. Reference `${{MySQL.*}}` memakai private address; jangan memakai `MYSQL_PUBLIC_URL` untuk koneksi aplikasi.

**Security gate:** reachable `origin/main` history contains a committed `.env` with a non-empty `APP_KEY`. Treat that historical key as compromised: never reuse it, and rotate it anywhere it may have been used. Generate a fresh Railway-only key, verify it is not the historical key, set it only as a Railway secret variable, and do not put the historical key in `APP_PREVIOUS_KEYS`. Removing `.env` from the current tree does not remove it from Git history; do not rewrite the shared history without explicit approval.

## 4. Build, pre-deploy, dan start

- **Builder:** Railpack auto-detect; jangan override build command.
- **Start command:** default Railpack/FrankenPHP; biarkan Railpack memakai `PORT` yang diinjeksi Railway.
- **Pre-deploy Command:** masukkan tepat:

  ```text
  php artisan azharilaundry:migrate
  ```

Pre-deploy berjalan setelah build, pada private network, dengan variables aplikasi dan tanpa filesystem/volume bersama dengan container aplikasi. Command hanya mengandalkan koneksi database untuk schema; bila gagal atau keluar non-zero, deployment tidak dilanjutkan. Atur pre-deploy timeout yang cukup (misalnya 300 detik) agar advisory lock/preflight tidak tertahan tanpa batas.

Command resmi:

- Memastikan koneksi target adalah MySQL 8.x dan memeriksa identitas database.
- Memperoleh MySQL advisory lock, memeriksa repository migration, riwayat, baseline, dan schema, lalu menjalankan allowlist migration.
- Menjalankan forward migration yang menghapus tabel legacy `token_reset_kata_sandi`; file dan catatan migration historisnya tetap dipertahankan.
- Membuat baseline hanya untuk database kosong yang memenuhi preflight; schema existing harus cocok dan tidak dibuat ulang.
- Memvalidasi ulang schema dan membersihkan marker hanya setelah berhasil.
- Menghitung batch dari riwayat melalui Laravel Migrator, bukan nilai batch hard-coded.

`php artisan azharilaundry:migrate --disposable` hanya untuk pengujian pada nama database berprefix `azharilaundry_disposable`. Jangan menggunakannya sebagai command deployment. Migration `2026_11_22_000002_add_wajib_ganti_kata_sandi_to_pengguna_table.php` tidak masuk allowlist.

## 5. Healthcheck dan domain publik

- Laravel `/up` menunjukkan aplikasi berhasil boot dan tidak bergantung pada database/session.
- `/ready` melakukan query ringan `SELECT 1`, memeriksa migration repository, migration wajib, dan marker baseline. Endpoint ini tidak memakai autentikasi atau middleware session; responsnya hanya `ready` atau HTTP 503 tanpa detail internal.
- Set Railway healthcheck path ke `/ready` agar deployment baru tidak aktif bila database/repository belum siap. Healthcheck Railway dipakai saat aktivasi deployment, bukan pemantauan berkelanjutan.
- Setelah build dan pre-deploy sukses, pada **Settings > Networking** service aplikasi saja pilih **Generate Domain**. Simpan domain HTTPS pada `APP_URL`, lalu redeploy.
- Verifikasi `/up` dan `/ready` menghasilkan HTTP 2xx setelah deployment, halaman `/masuk` tampil, dan MySQL tetap tidak memiliki public networking.

Readiness memverifikasi konektivitas dan status migration/baseline dengan query ringan. Pemeriksaan kontrak penuh schema dijalankan oleh pre-deploy; perubahan DDL manual setelah deploy tidak dipindai ulang pada setiap request.

## 6. Buat akun awal dan data demo

1. Setelah deployment aktif, gunakan Railway SSH pada service aplikasi.
2. Jalankan command interaktif:

   ```text
   php artisan azharilaundry:buat-akun-awal admin
   ```

3. Masukkan nama, username, email bila ada, dan password melalui prompt tersembunyi. Password minimal 12 karakter, dibatasi 72 byte untuk bcrypt, dan di-hash. Command idempotent untuk username dan role yang sama; jika akun itu sudah ada, tidak membuat duplikat. Jangan masukkan password sebagai argumen, variable build, atau command non-interaktif.
4. Setelah akun Admin dibuat, login dan buat akun Kasir melalui UI. Gunakan hanya data sintetis yang tidak merujuk orang nyata.
5. Jangan jalankan `DatabaseSeeder`; ia membuat Laravel `users` Test User, bukan akun Azharilaundry. Jangan jalankan `db:seed`.

### Pemulihan akun

- Kasir yang lupa password menghubungi Admin. Admin memverifikasi identitas, mengisi alasan wajib, lalu menerbitkan kode sekali pakai melalui pengelolaan akun Kasir. Owner dapat melakukan tindakan yang sama hanya pada halaman khusus pemulihan Kasir; Owner tidak mendapat akses umum untuk mengelola akun.
- Kode berlaku 15 menit, hanya untuk Kasir aktif, tersimpan sebagai hash, memiliki maksimal lima percobaan salah, dan kode baru membatalkan kode sebelumnya. Berikan kode langsung melalui komunikasi pribadi; kode hanya ditampilkan sekali.
- Untuk pemulihan Admin/Owner, gunakan Railway SSH pada service aplikasi lalu jalankan `php artisan azharilaundry:reset-kata-sandi`. Command meminta username dan password melalui prompt tersembunyi dengan konfirmasi; password tidak boleh menjadi argumen command, Railway variable, atau log. Command menolak akun Kasir dan tidak mengubah role, email, maupun status akun.
- Email tidak dipakai untuk reset password pada versi `main`. Migration pembuat tabel `token_reset_kata_sandi` tetap sebagai sejarah, tetapi allowlist menjalankan forward migration untuk menghapus tabel. Jangan menghapus tabel secara manual.
- Versi lama `railway-demo` yang masih memakai Password Broker untuk reset email tidak kompatibel dengan database setelah forward migration tersebut. Jangan berbagi database antara versi lama dan `main`; isolasi database atau hentikan versi lama sebelum deployment migration.

## 7. Verifikasi koneksi dan log

- Di Railway **Variables**, pastikan setiap `DB_*` reference berasal dari service MySQL yang sama dan private.
- Di **Deployments**, buka build logs untuk hasil deteksi PHP/Node, Composer, npm, Vite, dan asset manifest.
- Buka deployment/pre-deploy logs untuk exit code `azharilaundry:migrate`; success hanya jika command menyatakan schema terverifikasi dan exit code 0.
- Di service aplikasi, `php artisan about` dapat dipakai untuk memeriksa runtime setelah deploy. Jangan menyalin output yang mungkin berisi informasi environment ke issue/chat publik.
- Uji `/up`, `/ready`, login Admin, pembuatan Kasir, layanan, pelanggan, dan transaksi sintetis. Pastikan transaksi tetap di MySQL setelah redeploy.

## 8. Redeploy, rollback, dan troubleshooting

### Redeploy

Push commit yang telah disetujui ke branch `railway-demo`, lalu lihat build, pre-deploy, dan deployment logs. Pre-deploy resmi berjalan lagi dan harus aman untuk deployment ulang. Jangan memicu ulang migration melalui start command standar.

### Rollback aplikasi

Pilih deployment aplikasi sebelumnya yang berhasil melalui Railway **Deployments**. Jangan rollback migration, hapus service/database, jalankan `migrate:rollback`, atau menghapus volume/data. Rollback kode tidak otomatis membatalkan perubahan schema; pastikan kode lama kompatibel dengan schema terbaru.

### Troubleshooting

| Gejala | Pemeriksaan |
| --- | --- |
| Build gagal mendeteksi driver MySQL | Pastikan `ext-pdo_mysql` ada di `composer.json` dan build logs memasang extension. |
| `Access denied` atau host tidak dikenal | Periksa reference `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD`, service namespace, dan private networking. Jangan gunakan public URL. |
| Versi DB ditolak | Command menerima MySQL 8.x, bukan MariaDB. Periksa versi server pada log pre-deploy. |
| Repository `migrations` tidak sesuai | Hentikan deploy. Jangan menjalankan `migrate:install` atau memperbaiki tabel secara otomatis; verifikasi DB target dan schema terlebih dahulu. |
| Schema mismatch / advisory lock timeout | Jangan ulangi dengan command migrasi standar. Periksa deployment logs dan kondisi database; perbaiki penyebab sebelum pre-deploy ulang. |
| Readiness HTTP 503 | Periksa apakah MySQL dapat diakses, migration repository lengkap, dan marker baseline sudah dibersihkan. Jangan menampilkan detail koneksi pada endpoint publik. |
| Halaman tanpa style/script | Periksa log Vite dan file `public/build/manifest.json` dari build Railpack. |
| User logout setelah restart | Session memakai file lokal sementara; login ulang. Jangan menambah replica tanpa session store bersama. |

## 9. Acceptance checklist

Catat status setiap item sebagai **PASS**, **FAIL**, **BLOCKED**, atau **NOT TESTED** berdasarkan bukti deployment aktual.

- [ ] Branch `railway-demo` ada di GitHub dan tidak mengubah `main`.
- [ ] Snapshot tidak melacak `.env`, SQL dump, atau data operasional; paparan `.env` historis ditangani dengan persetujuan eksplisit pemilik.
- [ ] Railway memakai `APP_KEY` baru yang berbeda dari key historis yang terkompromi; key lama sudah dirotasi pada setiap lingkungan yang pernah menggunakannya.
- [ ] Railpack membangun Laravel dan asset Vite; PHP serta `pdo_mysql` tersedia.
- [ ] Service aplikasi tersambung ke MySQL Railway melalui private networking.
- [ ] Database kosong berhasil diinisialisasi oleh `azharilaundry:migrate`.
- [ ] Migration standar Railpack dilewati; pre-deploy resmi sukses dan aman saat deploy ulang.
- [ ] Tabel, generated columns, foreign keys, dan index sesuai kontrak; transaksi pelanggan one-to-many.
- [ ] Akun Admin dibuat melalui prompt tersembunyi; tidak ada password default/registrasi publik.
- [ ] `/up`, `/ready`, HTTPS domain, login, otorisasi role, dan alur transaksi berhasil diuji.
- [ ] Data transaksi sintetis bertahan setelah redeploy.

## 10. Kondisi yang belum dapat dibuktikan dari repository

Repository tidak dapat membuktikan bahwa service Railway telah dibuat, variables valid, database benar-benar kosong, domain publik aktif, atau acceptance test UI/transaksi berhasil. Jalankan dan catat checklist di atas dari Railway Dashboard setelah akses dan service tersedia. Jangan menyebut deployment sukses sebelum log dan respons endpoint aktual diperiksa.
