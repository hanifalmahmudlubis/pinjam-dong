# Desain

Acuan awal diambil dari skill **ui-ux-pro-max** (profil layanan pemerintah: kontras tinggi, fokus terlihat, target sentuh 44 px; pola *stagger* GSAP) dan prinsip **frontend-design**. Palet dan huruf bawaannya tidak dipakai mentah: warnanya diganti supaya berasal dari dunia peminjaman aset kantor.

## Gagasan

Kantor sudah punya bahasa visualnya sendiri: **pelat merah** mobil dinas, **papan nama** di pintu ruang, **stiker inventaris** di badan proyektor, dan **stempel** di atas slip. Pinjam Dong memakai benda-benda itu sebagai penanda, bukan hiasan.

- Kode aset tampil sebagai benda aslinya: pelat merah untuk kendaraan, papan nama untuk ruang, stiker untuk alat.
- Status keputusan di halaman pinjaman tampil sebagai stempel.
- Halaman pertama bukan kumpulan kartu angka, melainkan **papan jadwal** hari itu.

## Warna

| Token | Nilai | Dipakai untuk |
|---|---|---|
| `ink` | `#16203A` | Teks utama |
| `muted` | `#4A5672` | Teks pendamping |
| `page` | `#EDF1F8` | Latar halaman |
| `surface` | `#FFFFFF` | Bidang isi |
| `line` | `#D3DAE8` | Garis pemisah |
| `brand` | `#2B3FD6` | Aksi utama, menu aktif (tinta karbon) |
| `room` | `#0B7A75` | Ruang |
| `vehicle` | `#C3272F` | Kendaraan (pelat merah) |
| `tool` | `#9A5B00` | Alat |
| `ok` / `bad` | `#15733C` / `#B3202A` | Hasil keputusan |

Warna menandai **jenis aset**. Status ditandai **pola dan teks**: menunggu bergaris putus dengan arsir, disetujui penuh, selesai pudar. Dengan begitu tidak ada informasi yang hanya bergantung pada warna.

## Huruf

**Barlow** untuk isi dan **Barlow Semi Condensed** untuk judul, jam, dan kode. Bentuk huruf ini diturunkan dari pelat nomor dan rambu jalan, jadi cocok dengan penandanya. Berkas huruf disimpan sendiri, tidak memanggil CDN.

## Tata letak

```
Desktop                                   Ponsel
+----------+---------------------------+  +--------------------+
| Logo     |  Rabu, 23 Desember        |  | Logo        lonceng|
| Papan  * |  [papan jadwal 07 .. 18 ] |  | papan (geser ->)   |
| Kalender |   Garuda   ====   =====   |  | pinjamanmu         |
| Pinjaman |   B 1234 PD    =====|==   |  |                    |
| Aset     |                     | kini|  +--------------------+
| ...      |  Pinjamanmu berikutnya    |  | Papan Kal + Pin Ast|
+----------+---------------------------+  +--------------------+
```

## Gerak

Gerak dipakai untuk menjelaskan apa yang terjadi. Dibuat dengan GSAP dan CSS View Transitions.

| Momen | Gerak | Menjelaskan |
|---|---|---|
| Halaman masuk | Balok booking masuk ke papan; yang bentrok terpental lalu pindah ke slot kosong. Sekali putar, bisa diulang | Janji produk |
| Papan Hari Ini | Balok tumbuh sesuai urutan jam, garis "kini" menyapu dari pagi | Urutan hari |
| Formulir | Balok usulan bergeser mengikuti jam; bergetar bila bentrok | Ketersediaan |
| Setelah memutuskan | Stempel jatuh di atas slip | Keputusan tercatat |
| Antrean persetujuan | Baris yang sudah diputuskan menghilang, sisanya naik | Antrean berkurang |
| Pindah halaman | Penanda menu meluncur ke menu baru | Posisi |

Aturan:

1. Bila perangkat meminta `prefers-reduced-motion`, semua gerak dilewati dan keadaan akhir langsung tampil.
2. Animasi masuk hanya dipasang oleh JavaScript, sehingga konten tetap terlihat bila skrip gagal dimuat.
3. Hanya `transform` dan `opacity` yang dianimasikan.
4. Tidak ada animasi berulang tanpa henti.

## Bahasa

Sapaan "kamu", kalimat aktif, tombol menyebut hasilnya: "Kirim pengajuan", "Setujui", "Catat pengembalian". Pesan gagal menjelaskan sebab dan langkah berikutnya: "Ruang Garuda sudah dipakai 5 Jan pukul 09.00–11.00. Pilih waktu lain."
