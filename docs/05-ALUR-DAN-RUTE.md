# Alur dan rute

## Dari pengajuan sampai kembali

```mermaid
sequenceDiagram
    actor P as Pegawai
    participant S as Pinjam Dong
    actor K as Penyetuju
    P->>S: Pilih aset dan waktu
    S-->>P: Kosong atau bentrok, langsung di formulir
    P->>S: Kirim pengajuan
    S->>S: Kunci aset, hitung pemakaian puncak
    alt Bentrok
        S-->>P: Ditolak, menyebut jadwal penyebabnya
    else Tersedia
        S-->>P: Jadwal terkunci
        S->>K: Notifikasi
        K->>S: Setujui atau tolak dengan alasan
        S-->>P: Notifikasi keputusan
    end
    opt Kendaraan dan alat
        K->>S: Catat penyerahan
        P-->>K: Aset kembali
        K->>S: Catat pengembalian
    end
```

## Halaman

| Rute | Isi | Akses |
|---|---|---|
| `GET /` | Papan jadwal, `?tanggal=YYYY-MM-DD` | Semua |
| `GET /kalender` | Kalender | Semua |
| `GET /pinjaman`, `/pinjaman/baru`, `/pinjaman/{id}` | Daftar sendiri, formulir, detail | Semua; detail untuk pemohon dan pengelola aset |
| `GET /persetujuan` | Antrean, belum kembali, siap diserahkan | Penyetuju, admin |
| `GET /aset` | Daftar aset | Semua; ubah hanya admin |
| `GET /pengguna`, `/laporan`, `/laporan/csv` | Pengelolaan dan laporan | Admin |
| `GET /notifikasi`, `/profil` | Milik sendiri | Semua |

## Aksi pinjaman

Semua `POST /pinjaman/{id}/...` dengan token CSRF.

| Aksi | Siapa | Dari status | Menjadi |
|---|---|---|---|
| `setujui` | Pengelola aset, bukan pemohon | Menunggu, sebelum jam mulai | Disetujui |
| `tolak` (`note` wajib) | Pengelola aset, bukan pemohon | Menunggu | Ditolak |
| `batalkan` | Pemohon sebelum mulai, atau admin | Menunggu, Disetujui | Dibatalkan |
| `serahkan` | Pengelola aset | Disetujui, mulai 1 jam sebelum jadwal | Dipinjam |
| `terima` | Pengelola aset | Dipinjam | Selesai |

"Pengelola aset" berarti penanggung jawabnya, semua penyetuju bila penanggung jawab kosong, atau admin.

## Data JSON

Dipakai halaman sendiri dan memakai sesi masuk yang sama.

`GET /kalender/data?start&end&type&asset_id` mengembalikan daftar acara (rentang paling panjang 62 hari). `url` hanya ada bila pengguna boleh membuka detailnya, dan catatan tidak pernah dikirim.

`GET /ketersediaan?asset_id&starts_at&ends_at`:

```json
{
  "available": 2,
  "total": 5,
  "buffer": 0,
  "conflicts": [
    { "from": "2027-01-05T09:00:00", "to": "2027-01-05T11:00:00", "purpose": "Pelatihan", "requester": "Sari", "quantity": 3, "overdue": false }
  ]
}
```

`overdue` bernilai `true` bila pinjaman itu sudah lewat jam selesai tetapi unitnya belum dikembalikan.

Jawaban ini hanya petunjuk. Kepastian tetap diperiksa ulang saat pengajuan dikirim.
