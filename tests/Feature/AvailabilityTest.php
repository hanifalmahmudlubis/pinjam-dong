<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Asset;
use App\Models\Booking;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AvailabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-04 08:00:00');
    }

    private function available(Asset $asset, string $from, string $to): int
    {
        return app(AvailabilityService::class)->available(
            $asset, CarbonImmutable::parse("2027-01-04 $from"), CarbonImmutable::parse("2027-01-04 $to")
        );
    }

    private function book(Asset $asset, string $from, string $to, array $extra = []): Booking
    {
        return Booking::factory()->for($asset)
            ->slot("2027-01-04 $from", "2027-01-04 $to")->create($extra);
    }

    /** @return array<string, array{string, string, int, int}> */
    public static function slots(): array
    {
        // Sudah ada pinjaman 10.00-12.00.
        return [
            'berakhir tepat saat mulai' => ['09:00', '10:00', 0, 1],
            'mulai tepat saat selesai' => ['12:00', '13:00', 0, 1],
            'menyentuh satu menit di awal' => ['09:00', '10:01', 0, 0],
            'menyentuh satu menit di akhir' => ['11:59', '13:00', 0, 0],
            'di dalam' => ['10:30', '11:00', 0, 0],
            'membungkus' => ['09:00', '13:00', 0, 0],
            'jeda sesudah dilanggar' => ['12:29', '13:00', 30, 0],
            'jeda sesudah dipenuhi' => ['12:30', '13:00', 30, 1],
            'jeda sebelum dilanggar' => ['09:00', '09:31', 30, 0],
            'jeda sebelum dipenuhi' => ['09:00', '09:30', 30, 1],
        ];
    }

    #[DataProvider('slots')]
    public function test_menghitung_irisan_dan_jeda(string $from, string $to, int $buffer, int $expected): void
    {
        $asset = Asset::factory()->create(['buffer_minutes' => $buffer]);
        $this->book($asset, '10:00', '12:00');

        $this->assertSame($expected, $this->available($asset, $from, $to));
    }

    public function test_stok_memakai_puncak_bukan_jumlah_seluruh_pinjaman(): void
    {
        $asset = Asset::factory()->tool(5)->create();
        $this->book($asset, '09:00', '11:00', ['quantity' => 3]);
        $this->book($asset, '13:00', '15:00', ['quantity' => 3]);

        $this->assertSame(2, $this->available($asset, '08:30', '17:00'));
    }

    public function test_stok_menjumlahkan_pinjaman_yang_berjalan_bersamaan(): void
    {
        $asset = Asset::factory()->tool(5)->create();
        $this->book($asset, '09:00', '12:00', ['quantity' => 2]);
        $this->book($asset, '11:00', '14:00', ['quantity' => 2]);

        $this->assertSame(1, $this->available($asset, '10:00', '13:00'));
    }

    /** @return array<string, array{BookingStatus, int}> */
    public static function statuses(): array
    {
        return [
            'menunggu' => [BookingStatus::Pending, 0],
            'disetujui' => [BookingStatus::Approved, 0],
            'dipinjam' => [BookingStatus::CheckedOut, 0],
            'ditolak' => [BookingStatus::Rejected, 1],
            'dibatalkan' => [BookingStatus::Cancelled, 1],
            'kedaluwarsa' => [BookingStatus::Expired, 1],
        ];
    }

    #[DataProvider('statuses')]
    public function test_hanya_status_aktif_yang_memblokir(BookingStatus $status, int $expected): void
    {
        $asset = Asset::factory()->create();
        $this->book($asset, '10:00', '12:00', ['status' => $status]);

        $this->assertSame($expected, $this->available($asset, '10:00', '12:00'));
    }

    public function test_pinjaman_yang_terlambat_kembali_masih_memblokir_sekarang(): void
    {
        $asset = Asset::factory()->vehicle()->create();
        $this->book($asset, '08:00', '10:00', ['status' => BookingStatus::CheckedOut]);
        $this->travelTo('2027-01-04 11:00:00');

        $this->assertSame(0, $this->available($asset, '10:30', '12:00'));
        $this->assertSame(1, $this->available($asset, '11:00', '12:00'));
    }

    public function test_dikembalikan_lebih_awal_membebaskan_sisa_jadwal(): void
    {
        $asset = Asset::factory()->vehicle()->create();
        $this->book($asset, '08:00', '16:00', [
            'status' => BookingStatus::Completed, 'returned_at' => '2027-01-04 11:00:00',
        ]);

        $this->assertSame(1, $this->available($asset, '11:00', '12:00'));
    }

    public function test_jeda_tetap_berlaku_setelah_pinjaman_selesai(): void
    {
        $asset = Asset::factory()->create(['buffer_minutes' => 30]);
        $this->book($asset, '08:00', '10:00', ['status' => BookingStatus::Completed]);

        $this->assertSame(0, $this->available($asset, '10:15', '11:00'));
        $this->assertSame(1, $this->available($asset, '10:30', '11:00'));
    }

    public function test_aset_lain_tidak_ikut_dihitung(): void
    {
        $this->book(Asset::factory()->create(), '10:00', '12:00');

        $this->assertSame(1, $this->available(Asset::factory()->create(), '10:00', '12:00'));
    }
}
