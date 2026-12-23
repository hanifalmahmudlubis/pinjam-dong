<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Asset;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-04 08:00:00');
    }

    private function pending(?User $owner = null, ?Asset $asset = null): Booking
    {
        return Booking::factory()->for($owner ?? User::factory()->create())->for($asset ?? Asset::factory()->create())
            ->slot('2027-01-05 09:00', '2027-01-05 11:00')->status(BookingStatus::Pending)->create();
    }

    public function test_mengajukan_lewat_formulir(): void
    {
        $asset = Asset::factory()->create();
        $this->actingAs($user = User::factory()->create());
        $form = [
            'asset_id' => $asset->id, 'purpose' => 'Rapat anggaran',
            'starts_at' => '2027-01-05T09:00', 'ends_at' => '2027-01-05T11:00',
        ];

        $response = $this->post('/pinjaman', $form);
        $booking = Booking::sole();
        $response->assertRedirect("/pinjaman/{$booking->id}");
        $this->assertSame($user->id, $booking->user_id);

        $this->from('/pinjaman/baru')->post('/pinjaman', $form)
            ->assertRedirect('/pinjaman/baru')->assertSessionHasErrors('starts_at');
        $this->assertSame(1, Booking::count());
    }

    public function test_formulir_tidak_bisa_menyetel_status_atau_pemohon(): void
    {
        $asset = Asset::factory()->create();
        $this->actingAs($user = User::factory()->create())->post('/pinjaman', [
            'asset_id' => $asset->id, 'purpose' => 'Rapat', 'status' => 'approved', 'user_id' => 999,
            'starts_at' => '2027-01-05T09:00', 'ends_at' => '2027-01-05T11:00',
        ]);

        $this->assertSame(BookingStatus::Pending, Booking::sole()->status);
        $this->assertSame($user->id, Booking::sole()->user_id);
    }

    public function test_detail_hanya_untuk_pemohon_dan_pengelola_aset(): void
    {
        $manager = User::factory()->approver()->create();
        $owner = User::factory()->create();
        $url = '/pinjaman/'.$this->pending($owner, Asset::factory()->create(['manager_id' => $manager->id]))->id;

        $this->actingAs($owner)->get($url)->assertOk();
        $this->actingAs($manager)->get($url)->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->approver()->create())->get($url)->assertForbidden();
    }

    /** @return array<string, array{string}> */
    public static function staffActions(): array
    {
        return ['setujui' => ['setujui'], 'tolak' => ['tolak'], 'serahkan' => ['serahkan'], 'terima' => ['terima']];
    }

    #[DataProvider('staffActions')]
    public function test_pegawai_dan_penyetuju_lain_tidak_bisa_memproses(string $action): void
    {
        $asset = Asset::factory()->vehicle()->create(['manager_id' => User::factory()->approver()->create()->id]);
        $booking = $this->pending($owner = User::factory()->create(), $asset);

        $this->actingAs($owner)->post("/pinjaman/{$booking->id}/$action", ['note' => 'x'])->assertForbidden();
        $this->actingAs(User::factory()->approver()->create())->post("/pinjaman/{$booking->id}/$action", ['note' => 'x'])->assertForbidden();
        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);
    }

    public function test_tidak_ada_yang_bisa_menyetujui_pengajuannya_sendiri(): void
    {
        $admin = User::factory()->admin()->create();
        $booking = $this->pending($admin);

        $this->actingAs($admin)->post("/pinjaman/{$booking->id}/setujui")->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post("/pinjaman/{$booking->id}/setujui")->assertRedirect();
        $this->assertSame(BookingStatus::Approved, $booking->fresh()->status);
    }

    public function test_menolak_wajib_beralasan(): void
    {
        $booking = $this->pending();
        $this->actingAs(User::factory()->approver()->create());

        $this->post("/pinjaman/{$booking->id}/tolak", ['note' => ' '])->assertSessionHasErrorsIn("tolak-{$booking->id}", 'note');
        $this->post("/pinjaman/{$booking->id}/tolak", ['note' => 'Ruang direnovasi'])->assertSessionHasNoErrors();
        $this->assertSame(BookingStatus::Rejected, $booking->fresh()->status);
    }

    public function test_pemohon_membatalkan_sebelum_mulai_saja(): void
    {
        $owner = User::factory()->create();
        $first = $this->pending($owner);
        $second = $this->pending($owner);

        $this->actingAs(User::factory()->create())->post("/pinjaman/{$first->id}/batalkan")->assertForbidden();
        $this->actingAs($owner)->post("/pinjaman/{$first->id}/batalkan")->assertRedirect();
        $this->assertSame(BookingStatus::Cancelled, $first->fresh()->status);

        $this->travelTo('2027-01-05 09:00:00');
        $this->post("/pinjaman/{$second->id}/batalkan")->assertForbidden();
    }

    public function test_antrean_hanya_berisi_aset_yang_dikelola(): void
    {
        $me = User::factory()->approver()->create();
        $this->pending(asset: Asset::factory()->create(['name' => 'Ruang Garuda', 'manager_id' => $me->id]));
        $this->pending(asset: Asset::factory()->create(['name' => 'Ruang Bersama']));
        $this->pending(asset: Asset::factory()->create([
            'name' => 'Ruang Rahasia', 'manager_id' => User::factory()->approver()->create()->id,
        ]));

        $this->actingAs($me)->get('/persetujuan')
            ->assertSee('Ruang Garuda')->assertSee('Ruang Bersama')->assertDontSee('Ruang Rahasia');
    }

    public function test_data_kalender_menyaring_dan_menyembunyikan_tautan(): void
    {
        $room = Asset::factory()->create();
        $mine = $this->pending($me = User::factory()->create(), $room);
        $others = Booking::factory()->for($room)->slot('2027-01-06 09:00', '2027-01-06 10:00')->create(['notes' => 'catatan rahasia']);
        Booking::factory()->for($room)->slot('2027-01-06 13:00', '2027-01-06 14:00')->status(BookingStatus::Rejected)->create();
        Booking::factory()->for(Asset::factory()->vehicle())->slot('2027-01-06 09:00', '2027-01-06 10:00')->create();
        Booking::factory()->for($room)->slot('2027-02-06 09:00', '2027-02-06 10:00')->create();

        $response = $this->actingAs($me)->getJson('/kalender/data?start=2027-01-04&end=2027-01-11&type=room')->assertOk();

        $events = collect($response->json())->keyBy('id');
        $this->assertEqualsCanonicalizing([$mine->id, $others->id], $events->keys()->all());
        $this->assertSame('2027-01-05T09:00:00', $events[$mine->id]['start']);
        $this->assertStringEndsWith("/pinjaman/{$mine->id}", $events[$mine->id]['url']);
        $this->assertNull($events[$others->id]['url'] ?? null);
        $response->assertDontSee('catatan rahasia');
    }

    public function test_rentang_kalender_dibatasi(): void
    {
        $this->actingAs(User::factory()->create());
        $this->getJson('/kalender/data?start=2020-01-01&end=2030-01-01')->assertUnprocessable();
        $this->getJson('/kalender/data?start=ngawur&end=2027-01-11')->assertUnprocessable();
    }

    public function test_cek_ketersediaan(): void
    {
        $asset = Asset::factory()->tool(5)->create();
        Booking::factory()->for($asset)->slot('2027-01-05 09:00', '2027-01-05 11:00')->create(['quantity' => 3]);
        $this->actingAs(User::factory()->create());

        $query = http_build_query(['asset_id' => $asset->id, 'starts_at' => '2027-01-05T10:00', 'ends_at' => '2027-01-05T12:00']);
        $this->getJson("/ketersediaan?$query")->assertOk()
            ->assertJson(['available' => 2, 'total' => 5])
            ->assertJsonPath('conflicts.0.from', '2027-01-05T09:00:00');
    }

    public function test_notifikasi_dibuka_menjadi_terbaca_dan_milik_sendiri(): void
    {
        $booking = $this->pending($owner = User::factory()->create());
        $this->actingAs(User::factory()->approver()->create())->post("/pinjaman/{$booking->id}/setujui");
        $id = $owner->notifications()->sole()->id;

        $this->actingAs(User::factory()->create())->get("/notifikasi/$id")->assertNotFound();
        $this->actingAs($owner)->get("/notifikasi/$id")->assertRedirect("/pinjaman/{$booking->id}");
        $this->assertSame(0, $owner->unreadNotifications()->count());
    }
}
