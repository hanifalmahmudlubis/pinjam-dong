<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Asset;
use App\Models\Booking;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class AvailabilityService
{
    /** Jumlah unit yang masih bisa dipinjam sepanjang rentang waktu. */
    public function available(Asset $asset, CarbonInterface $from, CarbonInterface $to): int
    {
        return max(0, $asset->quantity - $this->peakUsage($asset, $from, $to));
    }

    /**
     * Unit terbanyak yang terpakai pada satu saat di dalam rentang.
     *
     * Pemakaian hanya naik di awal sebuah pinjaman, jadi cukup memeriksa titik-titik awal itu.
     */
    public function peakUsage(Asset $asset, CarbonInterface $from, CarbonInterface $to): int
    {
        $conflicts = $this->conflicts($asset, $from, $to);

        return (int) $conflicts
            ->map(fn (Booking $b) => $b->starts_at->max($from))
            ->map(fn (CarbonInterface $point) => $conflicts
                ->filter(fn (Booking $b) => $b->starts_at <= $point && $this->releasedAt($b, $asset) > $point)
                ->sum('quantity'))
            ->max();
    }

    /**
     * Pinjaman yang memakai aset pada rentang waktu, termasuk jeda antar pinjaman.
     *
     * @return Collection<int, Booking>
     */
    public function conflicts(Asset $asset, CarbonInterface $from, CarbonInterface $to): Collection
    {
        $until = $to->copy()->addMinutes($asset->buffer_minutes);
        $since = $from->copy()->subMinutes($asset->buffer_minutes);

        return $asset->bookings()
            // Pinjaman yang sudah selesai hanya berpengaruh lewat jedanya.
            ->whereIn('status', [...BookingStatus::blocking(), BookingStatus::Completed])
            ->where('starts_at', '<', $until)
            ->where(fn ($q) => $q
                ->where('ends_at', '>', $since)
                ->orWhere('returned_at', '>', $since)
                ->orWhere('status', BookingStatus::CheckedOut))
            ->orderBy('starts_at')
            ->get()
            ->filter(fn (Booking $b) => $this->releasedAt($b, $asset) > $from)
            ->values();
    }

    /** Saat unit benar-benar bebas: memperhitungkan pengembalian, keterlambatan, dan jeda. */
    private function releasedAt(Booking $booking, Asset $asset): CarbonInterface
    {
        $end = match ($booking->status) {
            BookingStatus::Completed => $booking->returned_at ?? $booking->ends_at,
            BookingStatus::CheckedOut => $booking->ends_at->max(now()),
            default => $booking->ends_at,
        };

        return $end->copy()->addMinutes($asset->buffer_minutes);
    }
}
