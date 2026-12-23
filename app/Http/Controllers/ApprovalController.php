<?php

namespace App\Http\Controllers;

use App\Enums\AssetType;
use App\Enums\BookingStatus;
use App\Models\Asset;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function __invoke(Request $request): View
    {
        $managed = fn () => Booking::with(['asset', 'user'])
            ->whereIn('asset_id', Asset::managedBy($request->user())->select('id'));

        return view('approvals', [
            'pending' => $managed()->where('status', BookingStatus::Pending)->where('starts_at', '>', now())
                ->orderBy('starts_at')->paginate(20),
            'handovers' => $managed()->where('status', BookingStatus::Approved)
                ->whereRelation('asset', 'type', '!=', AssetType::Room)
                ->where('starts_at', '<=', now()->addDay())->where('ends_at', '>', now())
                ->orderBy('starts_at')->get(),
            'out' => $managed()->where('status', BookingStatus::CheckedOut)->orderBy('ends_at')->get(),
        ]);
    }
}
