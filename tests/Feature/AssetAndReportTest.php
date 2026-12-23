<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Asset;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetAndReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-04 08:00:00');
        $this->actingAs(User::factory()->admin()->create());
    }

    private function form(array $data = []): array
    {
        return $data + [
            'type' => 'tool', 'code' => 'ALT-01', 'name' => 'Kursi lipat', 'quantity' => 40,
            'buffer_minutes' => 0, 'requires_approval' => '1', 'is_active' => '1',
        ];
    }

    public function test_menambah_aset(): void
    {
        $this->post('/aset', $this->form())->assertRedirect('/aset');
        $this->assertSame(40, Asset::sole()->quantity);

        $this->post('/aset', $this->form(['name' => 'Lain']))->assertSessionHasErrors('code');
    }

    public function test_ruang_dan_kendaraan_selalu_satu_unit(): void
    {
        $this->post('/aset', $this->form(['type' => 'room', 'quantity' => 5]));

        $this->assertSame(1, Asset::sole()->quantity);
    }

    public function test_penanggung_jawab_harus_penyetuju_atau_admin(): void
    {
        $this->post('/aset', $this->form(['manager_id' => User::factory()->create()->id]))->assertSessionHasErrors('manager_id');
        $this->post('/aset', $this->form(['manager_id' => User::factory()->approver()->create()->id]))->assertSessionHasNoErrors();
    }

    public function test_jumlah_unit_tidak_bisa_di_bawah_yang_sudah_dijadwalkan(): void
    {
        $asset = Asset::factory()->tool(5)->create(['code' => 'ALT-01']);
        foreach ([2, 2] as $quantity) {
            Booking::factory()->for($asset)->slot('2027-01-10 09:00', '2027-01-10 11:00')->create(['quantity' => $quantity]);
        }

        $this->put("/aset/{$asset->id}", $this->form(['quantity' => 3]))->assertSessionHasErrors('quantity');
        $this->assertSame(5, $asset->fresh()->quantity);
        $this->put("/aset/{$asset->id}", $this->form(['quantity' => 4]))->assertSessionHasNoErrors();
        $this->assertSame(4, $asset->fresh()->quantity);
    }

    public function test_jenis_aset_yang_sudah_pernah_dipinjam_tidak_bisa_diubah(): void
    {
        $asset = Asset::factory()->tool(1)->create(['code' => 'ALT-01']);
        Booking::factory()->for($asset)->create();

        $this->put("/aset/{$asset->id}", $this->form(['type' => 'room', 'quantity' => 1]))->assertSessionHasErrors('type');
    }

    public function test_laporan_menghitung_jam_di_dalam_rentang_saja(): void
    {
        $asset = Asset::factory()->create(['name' => 'Ruang Garuda']);
        Booking::factory()->for($asset)->slot('2027-01-02 09:00', '2027-01-02 11:30')->status(BookingStatus::Completed)->create();
        // Hanya 2 jam (22.00-24.00) yang masuk rentang.
        Booking::factory()->for($asset)->slot('2027-01-03 22:00', '2027-01-04 06:00')->status(BookingStatus::Completed)->create();
        Booking::factory()->for($asset)->slot('2027-01-02 13:00', '2027-01-02 15:00')->status(BookingStatus::Cancelled)->create();

        $csv = $this->get('/laporan/csv?dari=2027-01-01&sampai=2027-01-03')->assertOk()->streamedContent();

        $row = collect(explode("\n", $csv))->first(fn ($line) => str_contains($line, 'Ruang Garuda'));
        $this->assertSame([$asset->code, 'Ruang Garuda', 'Ruang', '2', '4.5'], str_getcsv(trim($row), ',', '"', ''));
    }

    public function test_csv_menetralkan_rumus(): void
    {
        Asset::factory()->create(['name' => '=HYPERLINK("http://jahat")']);

        $csv = $this->get('/laporan/csv')->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',"=HYPERLINK', $csv);
    }
}
