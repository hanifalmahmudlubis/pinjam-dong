# Brainstorming: Pinjam Dong

Tanggal: 23 Desember 2026. Dokumen ini mencatat cara berpikir sebelum kode ditulis: masalahnya apa, pilihan apa yang ada, dan mengapa satu pilihan diambil. Kebutuhan resminya ada di [01-PRD.md](01-PRD.md).

## Titik awal

> "Pinjam dong": booking ruang rapat, kendaraan dinas, dan alat tanpa bentrok jadwal, dengan persetujuan dan kalender. Untuk perusahaan dan dinas. Laravel dan FullCalendar.

## Masalah yang sebenarnya

Peminjaman aset kantor biasanya berjalan lewat grup chat, buku tulis, atau spreadsheet. Yang rusak bukan pencatatannya, melainkan **kepastiannya**:

| Kejadian | Akar masalah |
|---|---|
| Dua rapat datang ke ruang yang sama | Tidak ada satu sumber jadwal yang menolak bentrok |
| Mobil dinas dibawa, tidak ada yang tahu siapa | Serah terima tidak tercatat |
| Proyektor "habis" padahal ada di laci seseorang | Pengembalian tidak ditagih |
| Pengajuan tenggelam di chat | Persetujuan tidak punya antrean |

Jadi janji produknya satu: **kalau sistem menerima pengajuanmu, slot itu milikmu sampai ada keputusan.**

## Pertanyaan yang membentuk desain

### 1. Apakah pengajuan yang belum disetujui sudah mengunci jadwal?

| Opsi | Untung | Rugi |
|---|---|---|
| **A. Mengunci sejak diajukan (dipilih)** | Yang cepat yang dapat; penyetuju tidak perlu memilih pemenang; tidak ada kejutan | Pengajuan iseng bisa menahan slot |
| B. Mengunci setelah disetujui | Penyetuju bisa memprioritaskan | Bentrok baru ketahuan saat persetujuan, persis masalah yang ingin dihapus |

Kelemahan A ditutup dengan pengajuan yang otomatis **kedaluwarsa** bila belum diputuskan saat jam mulai tiba, dan pemohon bisa membatalkan kapan saja sebelum mulai.

### 2. Bagaimana menjamin tidak bentrok saat dua orang menekan "Ajukan" bersamaan?

| Opsi | Penilaian |
|---|---|
| Cek dulu, lalu simpan | Ada celah di antara keduanya; dua permintaan bisa lolos bersama |
| Exclusion constraint PostgreSQL | Paling kuat, tetapi mengikat ke PostgreSQL dan tidak bisa menghitung stok lebih dari 1 |
| Tabel slot per 15 menit dengan unique index | Lintas database, tetapi satu booking menjadi puluhan baris |
| **Kunci baris aset (`SELECT ... FOR UPDATE`) di dalam transaksi (dipilih)** | Semua pengajuan untuk satu aset antre; berlaku di MySQL dan PostgreSQL; mendukung stok |

Pengajuan untuk aset yang berbeda tetap berjalan paralel.

### 3. Alat yang jumlahnya banyak

Mendaftarkan 40 kursi lipat sebagai 40 aset tidak masuk akal. Aset punya **jumlah unit**, dan yang dihitung adalah **pemakaian puncak**, bukan total. Contoh stok 5: pagi dipakai 3, siang dipakai 3, maka pinjaman seharian 2 unit tetap boleh karena puncaknya hanya 3.

### 4. Siapa yang menyetujui?

Persetujuan berjenjang terdengar "dinas banget", tetapi memperlambat 90% kasus. Dipilih **satu tingkat**: tiap aset boleh punya penanggung jawab; bila kosong, semua penyetuju boleh memutuskan. Aset sederhana bisa disetel **tanpa persetujuan**. Tidak seorang pun boleh menyetujui pengajuannya sendiri.

### 5. Tampilan jadwal

Linimasa per aset di FullCalendar (*resource timeline*) adalah fitur premium berbayar. Karena itu FullCalendar versi standar dipakai untuk tampilan bulan, minggu, dan hari, sedangkan **Papan Hari Ini** (baris aset, kolom jam) dibangun sendiri.

### 6. Aplikasi satu halaman atau halaman server?

| Opsi | Penilaian |
|---|---|
| SPA (React/Vue) + API | Dua basis kode untuk aplikasi yang isinya formulir dan tabel |
| Livewire/Filament | Cepat, tetapi tampilannya seragam dan sulit dibuat khas |
| **Blade + JavaScript kecil (dipilih)** | Paling mudah dirawat tim IT kantor; animasi dan kalender tetap bisa |

## Yang sengaja tidak dibuat sekarang

Booking berulang, persetujuan berjenjang, SSO/LDAP, sinkronisasi Google Calendar, aplikasi mobile, dan pencatatan BBM. Alasan dan urutannya ada di [09-ROADMAP.md](09-ROADMAP.md).

## Asumsi yang perlu dikoreksi bila salah

1. Satu instalasi untuk satu instansi, bukan multi-tenant.
2. Akun dibuat admin; tidak ada pendaftaran publik.
3. Satu zona waktu per instalasi (bawaan WIB, bisa diganti lewat `APP_TIMEZONE`).
4. Semua pegawai boleh melihat jadwal, tetapi catatan pengajuan hanya untuk pemohon, penyetuju, dan admin.
