# Pemasangan

Butuh PHP 8.4+, Composer, Node.js 22+, dan MySQL 8 atau MariaDB 10.4+ untuk produksi.

## Komputer sendiri

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Bawaannya memakai SQLite, jadi tidak perlu server database. Akun contoh ada di [README](../README.md).

Kedaluwarsa dan pengingat keterlambatan dijalankan penjadwal. Di komputer sendiri: `php artisan schedule:work`.

## Produksi

1. Isi `.env`:

   ```ini
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://pinjam.kantormu.go.id
   APP_TIMEZONE=Asia/Jakarta
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_DATABASE=pinjam_dong
   DB_USERNAME=...
   DB_PASSWORD=...
   SESSION_SECURE_COOKIE=true
   ```

   Pakai `Asia/Makassar` untuk WITA atau `Asia/Jayapura` untuk WIT. Tentukan sebelum ada data.

2. Pasang:

   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php artisan key:generate
   php artisan migrate --force
   php artisan optimize
   php artisan pinjam:admin admin@kantormu.go.id "Nama Admin"
   ```

   Jangan memakai `--seed`; data contoh memang menolak berjalan di produksi.

3. Arahkan server web ke folder `public/`.

4. Pasang cron. **Tanpa ini pengajuan tidak kedaluwarsa dan keterlambatan tidak diingatkan.**

   ```cron
   * * * * * cd /var/www/pinjam-dong && php artisan schedule:run >> /dev/null 2>&1
   ```

5. Untuk notifikasi email, setel `PINJAM_EMAIL=true` dan `MAIL_*`, lalu jalankan `php artisan queue:work` lewat Supervisor atau systemd. Notifikasi dalam aplikasi tidak membutuhkannya.

## Memperbarui

```bash
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart
php artisan up
```

Cadangkan database sebelum `migrate`.
