<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Asset;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class UsageReport
{
    /**
     * Pemakaian per aset. Jam di luar rentang tidak dihitung.
     *
     * @return Collection<int, array{asset: Asset, count: int, hours: float}>
     */
    public function between(CarbonImmutable $firstDay, CarbonImmutable $lastDay): Collection
    {
        $from = $firstDay->startOfDay();
        $to = $lastDay->startOfDay()->addDay();

        return Asset::with(['bookings' => fn ($q) => $q
            ->whereIn('status', [BookingStatus::Approved, BookingStatus::CheckedOut, BookingStatus::Completed])
            ->between($from, $to)])
            ->get()
            ->map(fn (Asset $asset) => [
                'asset' => $asset,
                'count' => $asset->bookings->count(),
                'hours' => round($asset->bookings->sum(
                    fn (Booking $b) => $b->starts_at->max($from)->diffInMinutes($b->ends_at->min($to)) / 60
                ), 1),
            ])
            ->sortByDesc('hours')
            ->values();
    }
}
