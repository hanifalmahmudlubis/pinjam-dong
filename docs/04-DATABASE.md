# Database

```mermaid
erDiagram
    users ||--o{ bookings : mengajukan
    users ||--o{ assets : "penanggung jawab"
    users ||--o{ booking_logs : mencatat
    assets ||--o{ bookings : dipinjam
    bookings ||--|{ booking_logs : riwayat

    users {
        bigint id PK
        string name
        string email UK
        string role "employee, approver, admin"
        string unit "unit kerja"
        boolean is_active
    }
    assets {
        bigint id PK
        string type "room, vehicle, tool"
        string code UK "nomor ruang, polisi, inventaris"
        string name
        int capacity "orang"
        int quantity "unit, selalu 1 selain alat"
        bigint manager_id FK "kosong = semua penyetuju"
        boolean requires_approval
        int buffer_minutes
        int max_duration_hours
        boolean is_active
    }
    bookings {
        bigint id PK
        bigint asset_id FK
        bigint user_id FK
        string purpose "terlihat semua orang"
        text notes "terbatas"
        string destination "kendaraan"
        int attendees "ruang, kendaraan"
        int quantity
        datetime starts_at
        datetime ends_at
        string status
        bigint decided_by FK
        datetime decided_at
        string decision_note
        datetime checked_out_at
        datetime returned_at
        datetime overdue_notified_at
    }
    booking_logs {
        bigint id PK
        bigint booking_id FK
        bigint user_id FK "kosong = sistem"
        string status
        string note
        datetime created_at
    }
```

Tabel bawaan Laravel (`notifications`, `sessions`, `cache`, `jobs`) tidak digambar.

## Status pinjaman

| Nilai | Tampilan | Memblokir jadwal |
|---|---|---|
| `pending` | Menunggu | Ya |
| `approved` | Disetujui | Ya |
| `checked_out` | Dipinjam | Ya, sampai dikembalikan |
| `completed` | Selesai | Hanya selama jeda |
| `rejected`, `cancelled`, `expired` | Ditolak, Dibatalkan, Kedaluwarsa | Tidak |

## Catatan

- **Waktu** disimpan sebagai jam kantor (`APP_TIMEZONE`) dalam kolom `DATETIME`. Jangan mengganti zona waktu setelah ada data.
- **Penghapusan.** Aset dan pengguna tidak dihapus, hanya dinonaktifkan. Foreign key `RESTRICT` menjaga riwayat pinjaman.
- **Indeks** `(asset_id, status, starts_at)` melayani pemeriksaan bentrok, `(status, starts_at)` melayani antrean dan penjadwal, `(user_id, starts_at)` melayani daftar pinjaman pribadi.
