# Rencana implementasi v1

Urutan mengikuti risiko: bagian yang paling mahal bila salah dikerjakan paling dulu.

| Tahap | Hasil | Bukti selesai | Status |
|---|---|---|---|
| 1. Fondasi | Skema, enum, model, factory | Migrasi jalan di SQLite dan MariaDB | Selesai |
| 2. Ketersediaan | `AvailabilityService` | `AvailabilityTest`: batas waktu, jeda, stok puncak, terlambat | Selesai |
| 3. Alur pinjaman | `BookingService`, notifikasi, sapuan | `BookingServiceTest`; uji 16 proses bersamaan | Selesai |
| 4. Akses | Masuk, peran, kebijakan | `AccessTest`, `BookingHttpTest` | Selesai |
| 5. Antarmuka | Papan, kalender, formulir, antrean, animasi | Dicek di 1440 px dan 375 px | Selesai |
| 6. Pengelolaan | Aset, pengguna, laporan, CSV | `AssetAndReportTest` | Selesai |
| 7. Review | Tinjauan kode terpisah | Temuan diperbaiki dengan test | Selesai |

Langkah berikutnya ada di [09-ROADMAP.md](09-ROADMAP.md).
