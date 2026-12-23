<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Asset;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\DayBoard;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DayBoardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-05 13:00:00');
    }

    private function board(): array
    {
        return app(DayBoard::class)->for(CarbonImmutable::today());
    }

    public function test_balok_terlambat_memanjang_sampai_sekarang(): void
    {
        // Jendela 07-18, jadi satu jam = 100/11 persen.
        Booking::factory()->for(Asset::factory()->vehicle())->slot('2027-01-05 08:00', '2027-01-05 10:00')
            ->status(BookingStatus::CheckedOut)->create();

        $row = $this->board()['rows']->sole();
        $this->assertEqualsWithDelta(500 / 11, $row['bars'][0]['width'], 0.01);
        $this->assertSame(0, $row['freeNow']);
    }

    public function test_pinjaman_kemarin_yang_belum_kembali_tampil_hari_ini(): void
    {
        Booking::factory()->for(Asset::factory()->vehicle())->slot('2027-01-04 08:00', '2027-01-04 10:00')
            ->status(BookingStatus::CheckedOut)->create();

        $this->assertCount(1, $this->board()['rows']->sole()['bars']);
        $this->assertCount(0, app(DayBoard::class)->for(CarbonImmutable::tomorrow())['rows']->sole()['bars']);
    }

    public function test_pinjaman_bersamaan_menempati_jalur_berbeda(): void
    {
        $tool = Asset::factory()->tool(5)->create();
        foreach ([['08:00', '12:00'], ['09:00', '10:00'], ['12:00', '14:00']] as [$from, $to]) {
            Booking::factory()->for($tool)->slot("2027-01-05 $from", "2027-01-05 $to")->create(['quantity' => 2]);
        }

        $row = $this->board()['rows']->sole();
        $this->assertSame([0, 1, 0], $row['bars']->pluck('lane')->all());
        $this->assertSame(3, $row['freeNow']);
    }

    public function test_jendela_melebar_untuk_pinjaman_di_luar_jam_kantor(): void
    {
        Booking::factory()->slot('2027-01-05 05:30', '2027-01-05 21:15')->create();

        $board = $this->board();
        $this->assertSame([5, 22], [$board['from'], $board['to']]);
    }

    public function test_pesan_bentrok_menyebut_aset_yang_belum_kembali(): void
    {
        $car = Asset::factory()->vehicle()->create();
        $late = Booking::factory()->for($car)->slot('2027-01-05 08:00', '2027-01-05 10:00')
            ->status(BookingStatus::CheckedOut)->create();
        $this->travelTo('2027-01-05 13:00:30');

        try {
            app(BookingService::class)->submit($late->user, $car, [
                'purpose' => 'Dinas', 'destination' => 'Bogor',
                'starts_at' => '2027-01-05 13:00', 'ends_at' => '2027-01-05 15:00',
            ]);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('belum dikembalikan', $e->errors()['starts_at'][0]);
        }
    }
}
