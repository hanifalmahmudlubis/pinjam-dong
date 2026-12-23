<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Asset;
use App\Models\Booking;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingServiceTest extends TestCase
{
    use RefreshDatabase;

    private BookingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-04 08:00:00');
        $this->service = app(BookingService::class);
    }

    private function submit(Asset $asset, array $data = [], ?User $user = null): Booking
    {
        return $this->service->submit($user ?? User::factory()->create(), $asset, $data + [
            'purpose' => 'Rapat anggaran',
            'starts_at' => '2027-01-05 09:00',
            'ends_at' => '2027-01-05 11:00',
        ]);
    }

    /** Memastikan aksi ditolak pada kolom tertentu dan mengembalikan pesannya. */
    private function assertRefused(string $field, callable $action): string
    {
        try {
            $action();
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());

            return $e->errors()[$field][0];
        }
        $this->fail("Seharusnya ditolak pada kolom $field.");
    }

    public function test_pengajuan_menunggu_persetujuan_dan_tercatat(): void
    {
        $user = User::factory()->create();
        $booking = $this->submit(Asset::factory()->create(), user: $user)->fresh();

        $this->assertSame(BookingStatus::Pending, $booking->status);
        $this->assertSame('2027-01-05 09:00:00', $booking->starts_at->toDateTimeString());
        $this->assertSame($user->id, $booking->logs()->sole()->user_id);
    }

    public function test_aset_tanpa_persetujuan_langsung_disetujui(): void
    {
        $booking = $this->submit(Asset::factory()->withoutApproval()->create());

        $this->assertSame(BookingStatus::Approved, $booking->status);
    }

    public function test_bentrok_ditolak_dan_menyebut_jadwal_penyebabnya(): void
    {
        $asset = Asset::factory()->create();
        $this->submit($asset);

        $message = $this->assertRefused('starts_at', fn () => $this->submit($asset, [
            'starts_at' => '2027-01-05 10:00', 'ends_at' => '2027-01-05 12:00',
        ]));

        $this->assertStringContainsString('09.00', $message);
        $this->assertStringContainsString('11.00', $message);
        $this->assertSame(1, Booking::count());
    }

    public function test_alat_ditolak_bila_melebihi_sisa_stok(): void
    {
        $asset = Asset::factory()->tool(5)->create();
        $this->submit($asset, ['quantity' => 3]);

        $message = $this->assertRefused('quantity', fn () => $this->submit($asset, ['quantity' => 3]));
        $this->assertStringContainsString('2 unit', $message);

        $this->assertSame(2, $this->submit($asset, ['quantity' => 2])->quantity);
    }

    public function test_aset_nonaktif_tidak_bisa_dipinjam(): void
    {
        $this->assertRefused('asset_id', fn () => $this->submit(Asset::factory()->create(['is_active' => false])));
    }

    public function test_batas_waktu_pengajuan(): void
    {
        $asset = Asset::factory()->create(['max_duration_hours' => 4]);

        $this->assertRefused('starts_at', fn () => $this->submit($asset, ['starts_at' => '2027-01-04 07:59', 'ends_at' => '2027-01-04 09:00']));
        $this->assertRefused('starts_at', fn () => $this->submit($asset, ['starts_at' => '2027-04-05 08:00', 'ends_at' => '2027-04-05 09:00']));
        $this->assertRefused('ends_at', fn () => $this->submit($asset, ['ends_at' => '2027-01-05 09:14']));
        $this->assertRefused('ends_at', fn () => $this->submit($asset, ['ends_at' => '2027-01-05 08:00']));
        $this->assertRefused('ends_at', fn () => $this->submit($asset, ['ends_at' => '2027-01-05 13:01']));

        $this->assertTrue($this->submit($asset, ['ends_at' => '2027-01-05 13:00'])->exists);
    }

    public function test_kapasitas_dan_tujuan(): void
    {
        $room = Asset::factory()->create(['capacity' => 10]);
        $this->assertRefused('attendees', fn () => $this->submit($room, ['attendees' => 11]));
        $this->assertSame(10, $this->submit($room, ['attendees' => 10])->attendees);

        $car = Asset::factory()->vehicle()->create();
        $this->assertRefused('destination', fn () => $this->submit($car));
        $this->assertSame('Bandung', $this->submit($car, ['destination' => 'Bandung'])->destination);
    }

    public function test_menyetujui_mencatat_penyetuju(): void
    {
        $booking = $this->submit(Asset::factory()->create());
        $approver = User::factory()->approver()->create();

        $this->service->approve($booking, $approver);

        $booking->refresh();
        $this->assertSame(BookingStatus::Approved, $booking->status);
        $this->assertSame($approver->id, $booking->decided_by);
        $this->assertSame(2, $booking->logs()->count());
    }

    public function test_menolak_membebaskan_jadwal(): void
    {
        $asset = Asset::factory()->create();
        $booking = $this->submit($asset);

        $this->service->reject($booking, User::factory()->approver()->create(), 'Dipakai pimpinan');

        $this->assertSame('Dipakai pimpinan', $booking->fresh()->decision_note);
        $this->assertTrue($this->submit($asset)->exists);
    }

    public function test_keputusan_kedua_dari_salinan_lama_ditolak(): void
    {
        $booking = $this->submit(Asset::factory()->create());
        $stale = Booking::find($booking->id);
        $approver = User::factory()->approver()->create();
        $this->service->reject($booking, $approver, 'Tidak bisa');

        $this->assertRefused('status', fn () => $this->service->approve($stale, $approver));
        $this->assertSame(BookingStatus::Rejected, $booking->fresh()->status);
    }

    public function test_pengajuan_yang_jam_mulainya_lewat_tidak_bisa_disetujui(): void
    {
        $booking = $this->submit(Asset::factory()->create());
        $this->travelTo('2027-01-05 09:01:00');

        $this->assertRefused('status', fn () => $this->service->approve($booking, User::factory()->approver()->create()));
    }

    public function test_serah_terima_kendaraan(): void
    {
        $car = Asset::factory()->vehicle()->withoutApproval()->create();
        $booking = $this->submit($car, ['destination' => 'Bogor']);
        $admin = User::factory()->admin()->create();

        $this->assertRefused('status', fn () => $this->service->receive($booking, $admin));

        $this->travelTo('2027-01-05 09:05:00');
        $this->service->checkOut($booking, $admin);
        $this->assertSame(BookingStatus::CheckedOut, $booking->fresh()->status);

        $this->travelTo('2027-01-05 10:00:00');
        $this->service->receive($booking, $admin, 'Bensin penuh');
        $booking->refresh();
        $this->assertSame(BookingStatus::Completed, $booking->status);
        $this->assertSame('2027-01-05 10:00:00', $booking->returned_at->toDateTimeString());
    }

    public function test_penyerahan_paling_cepat_satu_jam_sebelum_mulai(): void
    {
        $booking = $this->submit(Asset::factory()->vehicle()->withoutApproval()->create(), ['destination' => 'Bogor']);
        $admin = User::factory()->admin()->create();

        $this->travelTo('2027-01-05 07:59:00');
        $this->assertRefused('status', fn () => $this->service->checkOut($booking, $admin));

        $this->travelTo('2027-01-05 08:00:00');
        $this->service->checkOut($booking, $admin);
        $this->assertSame(BookingStatus::CheckedOut, $booking->fresh()->status);
    }

    public function test_tidak_bisa_diserahkan_bila_unitnya_belum_kembali(): void
    {
        $car = Asset::factory()->vehicle()->create();
        Booking::factory()->for($car)->slot('2027-01-05 07:00', '2027-01-05 09:00')
            ->status(BookingStatus::CheckedOut)->create();
        $next = Booking::factory()->for($car)->slot('2027-01-05 09:00', '2027-01-05 11:00')->create();
        $this->travelTo('2027-01-05 09:10:00');

        $this->assertRefused('status', fn () => $this->service->checkOut($next, User::factory()->admin()->create()));
    }

    public function test_ruang_tidak_perlu_diserahkan(): void
    {
        $booking = $this->submit(Asset::factory()->withoutApproval()->create());
        $this->travelTo('2027-01-05 09:05:00');

        $this->assertRefused('status', fn () => $this->service->checkOut($booking, User::factory()->admin()->create()));
    }

    public function test_sapuan_menutup_pinjaman_yang_lewat_waktu(): void
    {
        $slot = ['2027-01-05 09:00', '2027-01-05 11:00'];
        $pending = Booking::factory()->slot(...$slot)->status(BookingStatus::Pending)->create();
        $room = Booking::factory()->slot(...$slot)->create();
        $car = Booking::factory()->for(Asset::factory()->vehicle())->slot(...$slot)->create();
        $future = Booking::factory()->slot('2027-01-05 12:00', '2027-01-05 13:00')->status(BookingStatus::Pending)->create();

        $this->travelTo('2027-01-05 09:00:00');
        $this->service->sweep();
        $this->assertSame(BookingStatus::Expired, $pending->fresh()->status);
        $this->assertSame(BookingStatus::Approved, $room->fresh()->status);

        $this->travelTo('2027-01-05 11:00:00');
        $this->service->sweep();
        $this->assertSame(BookingStatus::Completed, $room->fresh()->status);
        $this->assertSame(BookingStatus::Expired, $car->fresh()->status);
        $this->assertSame(BookingStatus::Pending, $future->fresh()->status);
        $this->assertNull($room->logs()->latest('id')->first()->user_id);
    }

    public function test_sapuan_mengingatkan_keterlambatan_satu_kali(): void
    {
        $booking = Booking::factory()->for(Asset::factory()->vehicle())
            ->slot('2027-01-05 09:00', '2027-01-05 11:00')->status(BookingStatus::CheckedOut)->create();
        $admin = User::factory()->admin()->create();
        $this->travelTo('2027-01-05 11:05:00');

        $this->service->sweep();
        $this->service->sweep();

        $this->assertSame(1, $booking->user->notifications()->count());
        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame(BookingStatus::CheckedOut, $booking->fresh()->status);
    }

    public function test_pengajuan_memberi_tahu_penanggung_jawab_saja(): void
    {
        $manager = User::factory()->approver()->create();
        $other = User::factory()->approver()->create();

        $this->submit(Asset::factory()->create(['manager_id' => $manager->id]));

        $this->assertSame(1, $manager->notifications()->count());
        $this->assertSame(0, $other->notifications()->count());
    }

    public function test_penanggung_jawab_yang_meminjam_sendiri_dialihkan_ke_admin(): void
    {
        $manager = User::factory()->approver()->create();
        $admin = User::factory()->admin()->create();

        $this->submit(Asset::factory()->create(['manager_id' => $manager->id]), user: $manager);

        $this->assertSame(0, $manager->notifications()->count());
        $this->assertSame(1, $admin->notifications()->count());
    }

    public function test_keputusan_memberi_tahu_pemohon(): void
    {
        $booking = $this->submit(Asset::factory()->create());
        $this->service->approve($booking, User::factory()->approver()->create());

        $this->assertStringContainsString('disetujui', $booking->user->notifications()->sole()->data['title']);
    }
}
