# Pinjam Dong

Booking ruang rapat, kendaraan dinas, dan alat tanpa bentrok jadwal, lengkap dengan persetujuan dan kalender. Dibuat untuk perusahaan dan instansi pemerintah.

![Papan jadwal harian](docs/img/papan.jpg)

## Yang bisa dilakukan

- **Jadwal yang menolak bentrok.** Pengajuan mengunci jadwal sejak dikirim, termasuk bila belasan orang menekan tombol pada saat yang sama. Sudah [diuji](docs/07-PENGUJIAN.md#uji-pengajuan-bersamaan).
- **Stok alat.** Empat proyektor bisa dipinjam empat orang; yang kelima ditolak.
- **Persetujuan.** Tiap aset bisa punya penanggung jawab, atau langsung disetujui.
- **Serah terima.** Siapa membawa apa, kapan kembali, dan siapa yang terlambat.
- **Papan harian dan kalender.** Semua aset dalam satu linimasa, ditambah tampilan bulan, minggu, dan hari.
- **Laporan** pemakaian dengan ekspor CSV.

## Mencoba di komputer sendiri

Butuh PHP 8.4+, Composer, dan Node.js 22+.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Buka http://localhost:8000. Akun contoh memakai kata sandi `password` dan hanya dibuat di luar produksi:

| Email | Peran |
|---|---|
| `admin@pinjamdong.test` | Admin |
| `penyetuju@pinjamdong.test` | Penyetuju ruang dan alat |
| `kendaraan@pinjamdong.test` | Penyetuju, penanggung jawab kendaraan |
| `pegawai@pinjamdong.test` | Pegawai |

Untuk server kantor, ikuti [panduan pemasangan](docs/08-PEMASANGAN.md).

## Dokumen

| Dokumen | Isi |
|---|---|
| [Brainstorming](docs/00-BRAINSTORMING.md) | Masalah, pilihan, dan alasan |
| [PRD](docs/01-PRD.md) | Kebutuhan dan aturan bisnis |
| [Desain](docs/02-DESAIN.md) | Warna, huruf, tata letak, gerak |
| [Arsitektur](docs/03-ARSITEKTUR.md) | Bagian sistem dan cara mencegah bentrok |
| [Database](docs/04-DATABASE.md) | Skema dan status |
| [Alur dan rute](docs/05-ALUR-DAN-RUTE.md) | Halaman, aksi, dan data JSON |
| [Rencana implementasi](docs/06-RENCANA-IMPLEMENTASI.md) | Tahapan dan bukti selesai |
| [Pengujian](docs/07-PENGUJIAN.md) | Cakupan test dan uji bersamaan |
| [Pemasangan](docs/08-PEMASANGAN.md) | Lokal dan produksi |
| [Roadmap](docs/09-ROADMAP.md) | Yang belum ada |
| [Panduan pengguna](docs/10-PANDUAN-PENGGUNA.md) | Pegawai, penyetuju, admin |

## Teknologi

Laravel 13, Blade, Tailwind CSS 4, FullCalendar 7, GSAP, MySQL/MariaDB atau SQLite.
