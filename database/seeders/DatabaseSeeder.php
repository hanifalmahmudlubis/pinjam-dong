<?php

namespace Database\Seeders;

use App\Enums\BookingStatus as Status;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Data contoh untuk pengembangan. Kata sandi semua akun: "password". */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Data contoh tidak untuk produksi. Pakai: php artisan pinjam:admin');
        }

        $users = collect([
            'admin' => ['Ratna Wulandari', UserRole::Admin, 'Bagian Umum'],
            'penyetuju' => ['Bambang Sutrisno', UserRole::Approver, 'Rumah Tangga'],
            'kendaraan' => ['Dedi Kurniawan', UserRole::Approver, 'Pool Kendaraan'],
            'pegawai' => ['Sari Anggraini', UserRole::Employee, 'Perencanaan'],
            'yusuf' => ['Yusuf Hidayat', UserRole::Employee, 'Keuangan'],
            'maria' => ['Maria Simanjuntak', UserRole::Employee, 'Kepegawaian'],
        ])->map(fn (array $u, string $key) => User::create([
            'name' => $u[0], 'email' => "$key@pinjamdong.test", 'role' => $u[1], 'unit' => $u[2], 'password' => 'password',
        ]));

        $pool = $users['kendaraan']->id;
        $assets = collect([
            'garuda' => ['room', 'R-201', 'Ruang Garuda', 'Gedung A, lantai 2', 30, 1, 'Proyektor, papan tulis, dan konferensi video.', null, true, 15],
            'merak' => ['room', 'R-105', 'Ruang Merak', 'Gedung A, lantai 1', 12, 1, 'Meja bundar dan layar TV.', null, true, 0],
            'diskusi' => ['room', 'R-301', 'Ruang Diskusi', 'Gedung B, lantai 3', 6, 1, null, null, false, 0],
            'innova' => ['vehicle', 'D 1042 B', 'Toyota Innova', 'Parkir belakang', 7, 1, 'Bensin diisi penuh sebelum kembali.', $pool, true, 30],
            'hiace' => ['vehicle', 'D 7015 B', 'Toyota HiAce', 'Parkir belakang', 14, 1, null, $pool, true, 60],
            'proyektor' => ['tool', 'PRJ-03', 'Proyektor portabel', 'Gudang lantai 1', null, 4, 'Termasuk kabel HDMI dan layar lipat.', null, true, 0],
            'kursi' => ['tool', 'KRS-11', 'Kursi lipat', 'Gudang lantai 1', null, 60, null, null, false, 0],
        ])->map(fn (array $a) => Asset::create([
            'type' => $a[0], 'code' => $a[1], 'name' => $a[2], 'location' => $a[3], 'capacity' => $a[4], 'quantity' => $a[5],
            'description' => $a[6], 'manager_id' => $a[7], 'requires_approval' => $a[8], 'buffer_minutes' => $a[9],
        ]));

        // [aset, pemohon, keperluan, hari ke-, mulai, selesai, status, tambahan]
        foreach ([
            ['garuda', 'pegawai', 'Rapat anggaran triwulan', 0, '08:30', '11:00', Status::Approved, ['attendees' => 18]],
            ['garuda', 'maria', 'Wawancara calon pegawai', 0, '13:00', '16:00', Status::Approved, ['attendees' => 9]],
            ['merak', 'yusuf', 'Rekonsiliasi keuangan', 0, '09:00', '12:00', Status::Approved, []],
            ['diskusi', 'pegawai', 'Bahas usulan kegiatan', 0, '14:00', '15:30', Status::Approved, []],
            ['innova', 'yusuf', 'Antar berkas ke kas daerah', 0, '07:30', '12:00', Status::CheckedOut, ['destination' => 'Kantor Kas Daerah']],
            ['proyektor', 'maria', 'Pelatihan aplikasi absensi', 0, '08:00', '15:00', Status::CheckedOut, ['quantity' => 2]],
            ['proyektor', 'pegawai', 'Presentasi rencana kerja', 0, '13:00', '16:00', Status::Approved, ['quantity' => 1]],
            ['kursi', 'maria', 'Upacara pelantikan', 0, '07:00', '10:00', Status::Completed, ['quantity' => 40]],
            ['garuda', 'yusuf', 'Sosialisasi perjalanan dinas', 1, '09:00', '12:00', Status::Pending, ['attendees' => 25]],
            ['hiace', 'pegawai', 'Survei lokasi Lembang', 1, '07:00', '17:00', Status::Pending, ['destination' => 'Lembang', 'attendees' => 11]],
            ['innova', 'maria', 'Jemput narasumber', 1, '10:00', '13:00', Status::Pending, ['destination' => 'Stasiun Bandung']],
            ['proyektor', 'yusuf', 'Rapat evaluasi', 2, '09:00', '11:00', Status::Pending, ['quantity' => 1]],
            ['merak', 'pegawai', 'Rapat koordinasi mingguan', 2, '09:00', '10:30', Status::Approved, []],
            ['garuda', 'pegawai', 'Paparan konsultan', -1, '10:00', '12:00', Status::Completed, ['attendees' => 20]],
            ['hiace', 'maria', 'Kunjungan kerja Garut', -2, '06:00', '18:00', Status::Completed, ['destination' => 'Garut']],
            ['merak', 'pegawai', 'Rapat tim kecil', -1, '13:00', '14:00', Status::Rejected, ['decision_note' => 'Ruang dipakai pimpinan. Silakan pakai Ruang Diskusi.']],
        ] as [$asset, $user, $purpose, $day, $from, $to, $status, $extra]) {
            $approver = $users[in_array($asset, ['innova', 'hiace']) ? 'kendaraan' : 'penyetuju'];
            $decided = $status !== Status::Pending && $assets[$asset]->requires_approval;
            $booking = Booking::create($extra + [
                'asset_id' => $assets[$asset]->id, 'user_id' => $users[$user]->id, 'purpose' => $purpose,
                'starts_at' => today()->addDays($day)->setTimeFromTimeString($from),
                'ends_at' => today()->addDays($day)->setTimeFromTimeString($to),
                'status' => $status,
                'decided_by' => $decided ? $approver->id : null,
                'decided_at' => $decided ? now()->subDays(3) : null,
            ]);
            $booking->logs()->create(['user_id' => $booking->user_id, 'status' => Status::Pending]);
            if ($decided) {
                $booking->logs()->create(['user_id' => $approver->id, 'status' => $status === Status::Rejected ? $status : Status::Approved, 'note' => $booking->decision_note]);
            }
            if (in_array($status, [Status::CheckedOut, Status::Completed])) {
                $booking->logs()->create(['user_id' => $approver->id, 'status' => $status]);
            }
        }
    }
}
