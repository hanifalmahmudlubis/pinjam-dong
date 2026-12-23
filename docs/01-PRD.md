# PRD: Pinjam Dong

| | |
|---|---|
| Versi | 1.0 |
| Tanggal | 23 Desember 2026 |
| Pengguna sasaran | Perusahaan dan instansi pemerintah (dinas) |
| Teknologi | Laravel, Blade, Tailwind CSS, FullCalendar |

## 1. Ringkasan

Pinjam Dong adalah aplikasi web internal untuk meminjam ruang rapat, kendaraan dinas, dan alat. Sistem menolak jadwal yang bentrok, mengantrekan persetujuan, dan mencatat serah terima.

## 2. Tujuan dan ukuran keberhasilan

| Tujuan | Ukuran |
|---|---|
| Tidak ada bentrok jadwal | 0 pemakaian melebihi stok, termasuk saat pengajuan bersamaan |
| Pengajuan cepat | Pegawai selesai mengajukan dalam kurang dari 1 menit |
| Persetujuan tidak tenggelam | Median waktu keputusan di bawah 4 jam kerja |
| Aset bisa dilacak | 100% kendaraan dan alat keluar punya catatan serah terima |

Ukuran kedua dan ketiga adalah target setelah dipakai, belum diukur.

## 3. Bukan tujuan

Pengadaan dan inventaris (nilai buku, penyusutan), penagihan biaya sewa, persetujuan berjenjang, dan booking berulang.

## 4. Peran

| Peran | Bisa melakukan |
|---|---|
| **Pegawai** | Melihat jadwal, mengajukan, membatalkan pengajuan sendiri |
| **Penyetuju** | Semua hak pegawai, ditambah memutuskan, menyerahkan, dan menerima kembali aset yang menjadi tanggung jawabnya |
| **Admin** | Semua hak penyetuju untuk seluruh aset, mengelola aset dan pengguna, melihat laporan |

## 5. Kebutuhan fungsional

Prioritas: **W** wajib di v1, **S** sebaiknya ada di v1.

### 5.1 Akun

| ID | Kebutuhan | P |
|---|---|---|
| AK-1 | Masuk dengan email dan kata sandi; percobaan gagal dibatasi 5 kali per menit | W |
| AK-2 | Admin membuat, mengubah, dan menonaktifkan pengguna; akun nonaktif langsung kehilangan akses | W |
| AK-3 | Pengguna mengganti kata sandinya sendiri | S |

### 5.2 Aset

| ID | Kebutuhan | P |
|---|---|---|
| AS-1 | Tiga jenis aset: ruang, kendaraan, alat | W |
| AS-2 | Data aset: kode unik, nama, lokasi, kapasitas, jumlah unit, penanggung jawab, keterangan | W |
| AS-3 | Aturan per aset: perlu persetujuan, jeda antar pinjaman (menit), durasi maksimal (jam) | W |
| AS-4 | Aset nonaktif tidak bisa dipinjam, riwayatnya tetap ada | W |
| AS-5 | Jumlah unit tidak bisa diturunkan di bawah pemakaian yang sudah dijadwalkan | W |

### 5.3 Pengajuan

| ID | Kebutuhan | P |
|---|---|---|
| PJ-1 | Mengajukan aset, waktu mulai dan selesai, keperluan, jumlah unit | W |
| PJ-2 | Pengajuan yang bentrok ditolak dengan pesan yang menyebut jadwal penyebabnya | W |
| PJ-3 | Formulir menunjukkan ketersediaan sebelum dikirim | W |
| PJ-4 | Ruang: jumlah peserta tidak boleh melebihi kapasitas. Kendaraan: tujuan wajib diisi, penumpang tidak boleh melebihi kapasitas | W |
| PJ-5 | Waktu mulai tidak boleh lampau dan paling jauh 90 hari ke depan; durasi minimal 15 menit | W |
| PJ-5a | Satu pinjaman paling lama 30 hari, kecuali aset menetapkan batas yang lebih pendek | W |
| PJ-6 | Aset tanpa persetujuan langsung berstatus disetujui | W |
| PJ-7 | Pemohon membatalkan pengajuan sebelum jam mulai | W |

### 5.4 Persetujuan dan serah terima

| ID | Kebutuhan | P |
|---|---|---|
| PS-1 | Antrean persetujuan diurutkan dari jam mulai terdekat | W |
| PS-2 | Menolak wajib menyertakan alasan | W |
| PS-3 | Tidak ada yang bisa memutuskan pengajuannya sendiri, termasuk admin | W |
| PS-4 | Kendaraan dan alat dicatat saat diserahkan dan saat diterima kembali | W |
| PS-5 | Pengajuan yang belum diputuskan sampai jam mulai menjadi kedaluwarsa | W |
| PS-6 | Aset yang belum kembali setelah jam selesai ditandai terlambat dan terus memblokir jadwal | W |

### 5.5 Jadwal, notifikasi, laporan

| ID | Kebutuhan | P |
|---|---|---|
| JD-1 | Kalender bulan, minggu, dan hari dengan saringan jenis dan aset | W |
| JD-2 | Memilih rentang di kalender membuka formulir dengan waktu terisi | S |
| JD-3 | Papan Hari Ini: seluruh aset dalam satu linimasa | W |
| NT-1 | Notifikasi dalam aplikasi untuk pengajuan baru, keputusan, kedaluwarsa, dan keterlambatan | W |
| NT-2 | Notifikasi email yang bisa dinyalakan lewat konfigurasi | S |
| LP-1 | Laporan pemakaian per aset pada rentang tanggal, dengan ekspor CSV | S |
| LP-2 | Riwayat setiap pengajuan: siapa melakukan apa dan kapan | W |

## 6. Aturan bisnis inti

1. **Bentrok.** Dua pinjaman bertabrakan bila `mulai_A < selesai_B + jeda` dan `mulai_B < selesai_A + jeda`. Pinjaman yang bersambung tepat (10.00 selesai, 10.00 mulai) tidak bentrok bila jeda 0.
2. **Stok.** Pengajuan diterima bila pemakaian puncak yang ada ditambah jumlah yang diminta tidak melebihi jumlah unit.
3. **Status yang memblokir jadwal:** menunggu, disetujui, dan dipinjam.
4. **Dipinjam lewat waktu** dianggap memakai aset sampai saat ini, bukan sampai jam selesai semula.

## 7. Alur status

```mermaid
stateDiagram-v2
    [*] --> Menunggu: diajukan
    [*] --> Disetujui: aset tanpa persetujuan
    Menunggu --> Disetujui: disetujui
    Menunggu --> Ditolak: ditolak + alasan
    Menunggu --> Dibatalkan: dibatalkan
    Menunggu --> Kedaluwarsa: jam mulai lewat
    Disetujui --> Dibatalkan: dibatalkan sebelum mulai
    Disetujui --> Dipinjam: diserahkan
    Disetujui --> Selesai: ruang, jam selesai lewat
    Disetujui --> Kedaluwarsa: tidak diambil sampai selesai
    Dipinjam --> Selesai: diterima kembali
```

## 8. Kebutuhan nonfungsional

| Aspek | Ketentuan |
|---|---|
| Keamanan | Otorisasi di server untuk setiap aksi, CSRF, kata sandi di-hash, CSV aman dari formula injection |
| Aksesibilitas | Target WCAG 2.2 AA: kontras 4,5:1, bisa dengan keyboard, status tidak hanya lewat warna |
| Animasi | Mengikuti `prefers-reduced-motion`; konten tetap terbaca tanpa JavaScript |
| Perangkat | 375 px sampai desktop lebar |
| Database | MySQL/MariaDB untuk produksi; SQLite untuk pengembangan |
| Bahasa | Bahasa Indonesia |

## 9. Risiko

| Risiko | Mitigasi |
|---|---|
| Pegawai menahan slot tanpa memakai | Kedaluwarsa otomatis, pembatalan mudah, laporan pemakaian |
| Penjadwal (cron) mati | Kedaluwarsa tidak jalan otomatis; dicantumkan di panduan pemasangan, dan pengajuan lewat waktu tetap tidak bisa disetujui |
| Penyetuju cuti | Admin bisa memutuskan semua aset; penanggung jawab bisa diganti |
