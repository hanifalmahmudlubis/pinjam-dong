<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Asset;
use App\Models\Booking;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Kasus tepi yang ditemukan saat tinjauan kode. */
class ReviewFindingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-05 09:05:00');
    }

    private function loan(Asset $asset, string $from, string $to, array $extra = []): Booking
    {
        return Booking::factory()->for($asset)->slot("2027-01-05 $from", "2027-01-05 $to")->create($extra);
    }

    public function test_penyerahan_lebih_awal_tidak_mengambil_jatah_peminjam_yang_sedang_berjalan(): void
    {
        $car = Asset::factory()->vehicle()->create();
        $current = $this->loan($car, '09:00', '10:00');
        $next = $this->loan($car, '10:00', '12:00');
        $admin = User::factory()->admin()->create();
        $service = app(BookingService::class);

        try {
            $service->checkOut($next, $admin);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException) {
            $this->assertSame(BookingStatus::Approved, $next->fresh()->status);
        }
        $this->assertSame(BookingStatus::CheckedOut, $service->checkOut($current, $admin)->status);
    }

    public function test_unit_yang_diambil_lebih_awal_langsung_dihitung_terpakai(): void
    {
        $car = Asset::factory()->vehicle()->create();
        $this->loan($car, '10:00', '12:00', ['status' => BookingStatus::CheckedOut, 'checked_out_at' => now()]);

        $this->assertSame(0, app(AvailabilityService::class)->available($car, now()->addMinutes(5), now()->addMinutes(45)));
    }

    public function test_sapuan_mengingatkan_beberapa_keterlambatan_sekaligus(): void
    {
        $loans = collect([1, 2, 3])->map(fn () => $this->loan(
            Asset::factory()->vehicle()->create(), '07:00', '08:00', ['status' => BookingStatus::CheckedOut]
        ));

        app(BookingService::class)->sweep();

        $loans->each(fn (Booking $loan) => $this->assertSame(1, $loan->user->notifications()->count()));
    }

    public function test_pinjaman_tanpa_batas_aset_tetap_dibatasi_30_hari(): void
    {
        $room = Asset::factory()->withoutApproval()->create();
        $this->actingAs(User::factory()->create());
        $form = ['asset_id' => $room->id, 'purpose' => 'Lama', 'starts_at' => '2027-01-06T09:00'];

        $this->post('/pinjaman', $form + ['ends_at' => '2027-02-05T09:01'])->assertSessionHasErrors('ends_at');
        $this->post('/pinjaman', $form + ['ends_at' => '2027-02-05T09:00'])->assertSessionHasNoErrors();
    }

    public function test_kalender_menampilkan_yang_belum_kembali_sampai_sekarang(): void
    {
        $car = Asset::factory()->vehicle()->create();
        Booking::factory()->for($car)->slot('2027-01-04 08:00', '2027-01-04 10:00')
            ->status(BookingStatus::CheckedOut)->create();
        $this->actingAs(User::factory()->create());

        $this->getJson('/kalender/data?start=2027-01-05&end=2027-01-06')
            ->assertJsonCount(1)
            ->assertJsonPath('0.end', '2027-01-05T09:05:00')
            ->assertJsonPath('0.extendedProps.overdue', true);
        $this->getJson('/kalender/data?start=2027-01-06&end=2027-01-07')->assertJsonCount(0);
        $this->getJson("/ketersediaan?asset_id={$car->id}&starts_at=2027-01-05T09:00&ends_at=2027-01-05T11:00")
            ->assertJsonPath('conflicts.0.overdue', true);
    }

    public function test_admin_mengganti_sandinya_lewat_formulir_pengguna_tetap_masuk(): void
    {
        $admin = User::factory()->admin()->create();
        $this->post('/masuk', ['email' => $admin->email, 'password' => 'password']);
        $this->get('/')->assertOk();

        $this->put("/pengguna/{$admin->id}", [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'admin', 'is_active' => '1', 'password' => 'sandi-baru-1',
        ])->assertRedirect('/pengguna');
        $this->app['auth']->forgetGuards();

        $this->get('/')->assertOk();
    }

    public function test_sandi_yang_diganti_di_perangkat_lain_memutus_sesi_ini(): void
    {
        $user = User::factory()->create();
        $this->post('/masuk', ['email' => $user->email, 'password' => 'password']);
        $this->get('/')->assertOk();

        $user->update(['password' => Hash::make('sandi-baru-1')]);
        $this->app['auth']->forgetGuards();

        $this->get('/')->assertRedirect('/masuk');
    }

    public function test_penolakan_tanpa_alasan_hanya_membuka_formulir_yang_bersangkutan(): void
    {
        $loans = collect([1, 2])->map(fn () => $this->loan(
            Asset::factory()->create(), '13:00', '14:00', ['status' => BookingStatus::Pending]
        ));
        $this->actingAs(User::factory()->approver()->create())->from('/persetujuan')
            ->post("/pinjaman/{$loans[0]->id}/tolak", ['note' => '']);

        $html = $this->get('/persetujuan')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'Tulis alasannya'));
        $this->assertSame(1, substr_count($html, 'data-collapsed'));
    }

    public function test_penanggung_jawab_yang_turun_peran_tidak_hilang_diam_diam(): void
    {
        $manager = User::factory()->approver()->create();
        $asset = Asset::factory()->create(['manager_id' => $manager->id]);
        $manager->update(['role' => 'employee']);
        $this->actingAs(User::factory()->admin()->create());

        $this->get("/aset/{$asset->id}/ubah")->assertSee('tidak bisa menyetujui lagi');
        $this->put("/aset/{$asset->id}", [
            'type' => 'room', 'code' => $asset->code, 'name' => 'X', 'manager_id' => $manager->id,
        ])->assertSessionHasErrors('manager_id');
    }

    public function test_stok_tidak_bisa_turun_di_bawah_unit_yang_masih_di_luar(): void
    {
        $tool = Asset::factory()->tool(5)->create();
        $this->loan($tool, '07:00', '08:00', ['status' => BookingStatus::CheckedOut, 'quantity' => 4]);
        $this->actingAs(User::factory()->admin()->create());

        $this->put("/aset/{$tool->id}", ['type' => 'tool', 'code' => $tool->code, 'name' => 'X', 'quantity' => 3])
            ->assertSessionHasErrors('quantity');
    }

    public function test_pegawai_bisa_membuka_profil_dari_ponsel(): void
    {
        $html = $this->actingAs(User::factory()->create())->get('/')->getContent();

        // Bilah samping hanya tampil di layar lebar, jadi tautan di kepala halaman wajib ada.
        $header = substr($html, strpos($html, '<header'), strpos($html, '</header>') - strpos($html, '<header'));
        $this->assertStringContainsString('/profil"', $header);
    }
}
