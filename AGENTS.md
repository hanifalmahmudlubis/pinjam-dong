# Panduan untuk agen dan pengembang

Pinjam Dong: booking ruang, kendaraan, dan alat. Laravel 13, Blade, Tailwind 4, FullCalendar 7, GSAP.

## Perintah

| Tujuan | Perintah |
|---|---|
| Test | `php artisan test` |
| Rapikan kode PHP | `vendor/bin/pint` |
| Bangun aset | `npm run build` |
| Data contoh | `php artisan migrate:fresh --seed` |

## Aturan yang tidak boleh dilanggar

1. Status pinjaman hanya berubah lewat `App\Services\BookingService`. Jangan memanggil `$booking->update(['status' => ...])` di tempat lain.
2. Di dalam `submit()`, kunci baris aset harus tetap menjadi kueri pertama dalam transaksi. Alasannya ada di `docs/03-ARSITEKTUR.md`.
3. Setiap aksi baru pada pinjaman butuh pemeriksaan `BookingPolicy` di controller dan test penolakannya.
4. FullCalendar memakai versi 7 (`fullcalendar/daygrid`, bukan `@fullcalendar/daygrid`). Jangan memasang plugin premium.
5. Animasi baru lewat `motion()` di `resources/js/motion.js` supaya `prefers-reduced-motion` dihormati.

Kode berbahasa Inggris; tampilan, URL, dan nama test berbahasa Indonesia. Teks antarmuka mengikuti `docs/02-DESAIN.md`.
