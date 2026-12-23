<?php

namespace App\Http\Controllers;

use App\Enums\AssetType;
use App\Enums\BookingStatus;
use App\Models\Asset;
use App\Models\Booking;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CalendarController extends Controller
{
    /** Waktu dikirim tanpa offset supaya jam yang tampil selalu jam kantor. */
    private const LOCAL = 'Y-m-d\TH:i:s';

    private const MAX_RANGE_DAYS = 62;

    public function index(): View
    {
        return view('calendar', ['assets' => Asset::active()->orderBy('type')->orderBy('name')->get()]);
    }

    public function events(Request $request): JsonResponse
    {
        $data = $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after:start'],
            'type' => ['nullable', Rule::enum(AssetType::class)],
            'asset_id' => ['nullable', 'integer'],
        ]);
        $from = $this->local($data['start']);
        $to = $this->local($data['end']);
        if ($from->diffInDays($to) > self::MAX_RANGE_DAYS) {
            throw ValidationException::withMessages(['end' => 'Rentang terlalu panjang.']);
        }

        $bookings = Booking::with(['asset', 'user'])
            ->whereIn('status', [...BookingStatus::blocking(), BookingStatus::Completed])
            ->where(fn ($q) => $q->between($from, $to)
                // Yang belum kembali tetap memakai aset sampai saat ini.
                ->orWhere(fn ($q) => $q->where('status', BookingStatus::CheckedOut)
                    ->where('ends_at', '<=', $from)->whereRaw('? < ?', [$from->format(self::LOCAL), now()->format(self::LOCAL)])))
            ->when($data['asset_id'] ?? null, fn ($q, $id) => $q->where('asset_id', $id))
            ->when($data['type'] ?? null, fn ($q, $type) => $q->whereRelation('asset', 'type', $type))
            ->orderBy('starts_at')
            ->get();

        return response()->json($bookings->map(fn (Booking $b) => array_filter([
            'id' => (string) $b->id,
            'title' => $b->asset->name,
            'start' => $b->starts_at->format(self::LOCAL),
            'end' => ($b->isOverdue() ? now() : $b->ends_at)->format(self::LOCAL),
            // Hanya yang berhak membuka detail yang mendapat tautan.
            'url' => $request->user()->can('view', $b) ? route('bookings.show', $b) : null,
            'extendedProps' => [
                'purpose' => $b->purpose,
                'requester' => $b->user->name,
                'type' => $b->asset->type->value,
                'status' => $b->status->value,
                'statusLabel' => $b->isOverdue() ? 'Terlambat kembali' : $b->status->label(),
                'overdue' => $b->isOverdue(),
            ],
        ], fn ($value) => $value !== null)));
    }

    public function availability(Request $request, AvailabilityService $availability): JsonResponse
    {
        $data = $request->validate([
            'asset_id' => ['required', Rule::exists('assets', 'id')],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);
        $asset = Asset::findOrFail($data['asset_id']);
        $from = $this->local($data['starts_at']);
        $to = $this->local($data['ends_at']);

        return response()->json([
            'available' => $asset->is_active ? $availability->available($asset, $from, $to) : 0,
            'total' => $asset->quantity,
            'buffer' => $asset->buffer_minutes,
            'conflicts' => $availability->conflicts($asset, $from, $to)->load('user')->map(fn (Booking $b) => [
                'from' => $b->starts_at->format(self::LOCAL),
                'to' => $b->ends_at->format(self::LOCAL),
                'purpose' => $b->purpose,
                'requester' => $b->user->name,
                'quantity' => $b->quantity,
                'overdue' => $b->isOverdue(),
            ]),
        ]);
    }

    /** Memakai jam dinding apa adanya; offset dari peramban diabaikan. */
    private function local(string $value): CarbonImmutable
    {
        return CarbonImmutable::parse(CarbonImmutable::parse($value)->format(self::LOCAL));
    }
}
