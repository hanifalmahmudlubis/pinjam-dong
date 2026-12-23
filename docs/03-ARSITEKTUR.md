# Arsitektur

Nama di kode memakai bahasa Inggris, tampilan dan URL memakai bahasa Indonesia.

## Gambaran

```mermaid
flowchart LR
    B[Browser<br/>Blade, FullCalendar, GSAP] --> R[Route + middleware<br/>auth, akun aktif, admin]
    R --> C[Controller + Form Request]
    C --> P[Policy]
    C --> S[BookingService]
    S --> A[AvailabilityService]
    S --> D[(MySQL / SQLite)]
    A --> D
    S --> N[Notification]
    J[Penjadwal tiap 5 menit] --> S
```

## Tanggung jawab

| Bagian | Tugas |
|---|---|
| `AvailabilityService` | Menghitung pemakaian puncak dan mencari pinjaman yang bentrok. Tidak pernah menulis data |
| `BookingService` | Satu-satunya tempat status pinjaman berubah: ajukan, setujui, tolak, batalkan, serahkan, terima, dan sapuan otomatis |
| `BookingPolicy` | Siapa boleh melakukan apa. Tidak memeriksa jadwal |
| Form Request | Bentuk data: wajib, tipe, batas panjang |
| Controller | Menerjemahkan HTTP; tidak memuat aturan bisnis |

## Menjamin tidak bentrok

1. Buka transaksi dan kunci baris aset dengan `lockForUpdate()`. Ini harus menjadi kueri **pertama**: di MySQL (`REPEATABLE READ`) snapshot baru dibuat pada pembacaan biasa pertama, sehingga pembacaan sesudah kunci pasti melihat data terbaru.
2. Hitung pemakaian puncak pada rentang yang diminta.
3. Simpan bila cukup; bila tidak, batalkan transaksi dan kembalikan pesan bentrok.

SQLite tidak mengenal kunci baris, jadi transaksinya dimulai dalam mode `IMMEDIATE`: penulis kedua menunggu penulis pertama.

Perubahan status mengunci baris pinjaman lalu memeriksa ulang statusnya, sehingga dua penyetuju tidak bisa memutuskan pengajuan yang sama.

## Menghitung pemakaian puncak

Pemakaian hanya naik tepat di awal sebuah pinjaman. Jadi cukup periksa awal rentang yang diminta dan awal setiap pinjaman di dalamnya, lalu ambil jumlah unit terbesar.

## Keputusan penting

| Keputusan | Alasan |
|---|---|
| Model bernama `Asset`, bukan `Resource` | Laravel sudah memakai kata "resource" untuk API dan controller |
| Status sebagai enum PHP yang disimpan sebagai string | Terbaca di database dan mudah ditambah |
| Notifikasi aplikasi ditulis langsung, email lewat antrean | Lonceng tetap berfungsi tanpa worker, dan server email yang mati tidak menggagalkan pengajuan |
| Papan Hari Ini dibuat sendiri | Linimasa per aset di FullCalendar berlisensi premium |
| Waktu ke kalender dikirim tanpa offset | Jam yang tampil selalu jam kantor, apa pun zona waktu perangkat |
