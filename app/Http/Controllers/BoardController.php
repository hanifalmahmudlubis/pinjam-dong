<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Booking;
use App\Services\DayBoard;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BoardController extends Controller
{
    public function __invoke(Request $request, DayBoard $board): View
    {
        $data = $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d']]);
        $day = isset($data['tanggal']) ? CarbonImmutable::parse($data['tanggal']) : CarbonImmutable::today();

        return view('board', $board->for($day) + [
            'day' => $day,
            'upcoming' => $request->user()->bookings()->blocking()->with('asset')
                ->where('ends_at', '>', now())->orderBy('starts_at')->limit(4)->get(),
            'overdue' => Booking::where('status', 'checked_out')->where('ends_at', '<', now())
                ->whereIn('asset_id', Asset::managedBy($request->user())->select('id'))->count(),
        ]);
    }
}
