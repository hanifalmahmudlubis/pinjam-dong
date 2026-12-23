<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Asset;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Papan Hari Ini: seluruh aset aktif dalam satu linimasa. */
class DayBoard
{
    private const FIRST_HOUR = 7;

    private const LAST_HOUR = 18;

    /** @return array{from: int, to: int, rows: Collection<int, array<string, mixed>>, nowPercent: ?float} */
    public function for(CarbonImmutable $day): array
    {
        $start = $day->startOfDay();
        $end = $start->addDay();
        $assets = Asset::active()->orderBy('type')->orderBy('name')
            ->with(['bookings' => fn ($q) => $q
                ->whereIn('status', [...BookingStatus::blocking(), BookingStatus::Completed])
                ->where('starts_at', '<', $end)
                ->where(fn ($q) => $q->where('ends_at', '>', $start)
                    // Yang belum kembali tetap tampil sampai hari ini.
                    ->when(! $start->isFuture(), fn ($q) => $q->orWhere('status', BookingStatus::CheckedOut)))
                ->with('user')->orderBy('starts_at')])
            ->get();

        // Hak akses tiap balok memeriksa asetnya; relasinya sudah ada di tangan.
        $assets->each(fn (Asset $asset) => $asset->bookings->each->setRelation('asset', $asset));

        // Jendela melebar bila ada pinjaman di luar jam kantor.
        $all = $assets->flatMap->bookings;
        $hourOf = fn ($time) => max(0, min(24, $start->diffInMinutes($time) / 60));
        $from = (int) min(self::FIRST_HOUR, floor($all->min(fn (Booking $b) => $hourOf($b->starts_at)) ?? 24));
        $to = (int) max(self::LAST_HOUR, ceil($all->max(fn (Booking $b) => $hourOf($this->endOf($b))) ?? 0));
        $percent = fn ($time) => max(0, min(100, ($hourOf($time) - $from) / ($to - $from) * 100));

        $rows = $assets->map(function (Asset $asset) use ($percent) {
            $laneEnds = [];
            $bars = $asset->bookings->map(function (Booking $booking) use (&$laneEnds, $percent) {
                // Pinjaman alat yang bersamaan ditumpuk di jalur berbeda.
                $lane = 0;
                while (isset($laneEnds[$lane]) && $laneEnds[$lane] > $booking->starts_at) {
                    $lane++;
                }
                $laneEnds[$lane] = $this->endOf($booking);
                $left = $percent($booking->starts_at);

                return ['booking' => $booking, 'lane' => $lane, 'left' => $left, 'width' => $percent($this->endOf($booking)) - $left];
            });
            $used = $asset->bookings
                ->filter(fn (Booking $b) => $b->status === BookingStatus::CheckedOut
                    || ($b->status !== BookingStatus::Completed && $b->starts_at->isPast() && $b->ends_at->isFuture()))
                ->sum('quantity');

            return [
                'asset' => $asset,
                'bars' => $bars,
                'lanes' => max(1, count($laneEnds)),
                'freeNow' => max(0, $asset->quantity - $used),
            ];
        });
        $showNow = $start->isToday() && now()->hour >= $from && now()->hour < $to;

        return ['from' => $from, 'to' => $to, 'rows' => $rows, 'nowPercent' => $showNow ? $percent(now()) : null];
    }

    /** Pinjaman yang terlambat masih memakai aset sampai saat ini. */
    private function endOf(Booking $booking): CarbonInterface
    {
        return $booking->isOverdue() ? now() : $booking->ends_at;
    }
}
