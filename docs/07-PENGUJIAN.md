# Pengujian

```bash
php artisan test
```

Test memakai SQLite di memori dan layanan sungguhan, tanpa mock.

| Berkas | Yang dijaga |
|---|---|
| `AvailabilityTest` | Batas irisan sampai satu menit, jeda, stok puncak, status yang memblokir, terlambat, kembali lebih awal |
| `BookingServiceTest` | Aturan pengajuan, setiap perpindahan status, sapuan otomatis, penerima notifikasi |
| `BookingHttpTest` | Hak akses tiap aksi, data kalender, ketersediaan |
| `AccessTest` | Halaman per peran, masuk, akun nonaktif, kata sandi |
| `AssetAndReportTest` | Pengelolaan aset, laporan, CSV aman |
| `DayBoardTest` | Letak dan jalur balok di papan |
| `ReviewFindingsTest` | Kasus tepi dari tinjauan kode: diambil lebih awal, terlambat, sesi, stok |
| `ConsoleTest` | Admin pertama dan data contoh |

## Uji pengajuan bersamaan

Test di atas berjalan dalam satu proses, jadi tidak bisa membuktikan penguncian. Itu diuji terpisah pada 23 Desember 2026 dengan 16 proses PHP yang mengirim permintaan pada saat yang sama:

| Skenario | Seharusnya berhasil | MariaDB 10.4 | SQLite |
|---|---|---|---|
| 16 pengajuan untuk satu ruang dan jam | 1 | 1 | 1 |
| 16 pengajuan masing-masing 2 unit, stok 5 | 2 | 2 | 2 |
| 16 penyetuju memutuskan satu pengajuan | 1 | 1 | 1 |
| Satu ruang, penguncian sengaja dicabut | (bukti uji ini peka) | 16 | tidak diuji |

Seluruh test juga dijalankan pada MariaDB 10.4. MySQL 8 belum diuji langsung. Ulangi uji ini bila mengubah `BookingService::submit()` atau `transition()`.

## Pemeriksaan tampilan

Diperiksa di 1440 px dan 375 px: tidak ada halaman yang melebar ke samping, dan target sentuh minimal 44 px. Mode gerak dikurangi baru diperiksa lewat kode, belum di peramban. Belum diuji dengan pembaca layar dan MySQL 8.
