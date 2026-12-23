<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Asset;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function index(Request $request): View
    {
        $data = $request->validate(['status' => ['nullable', Rule::enum(BookingStatus::class)]]);

        return view('bookings.index', [
            'status' => $data['status'] ?? null,
            'bookings' => $request->user()->bookings()->with('asset')
                ->when($data['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
                ->orderByDesc('starts_at')->orderByDesc('id')
                ->paginate(15)->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('bookings.create', [
            'assets' => Asset::active()->orderBy('type')->orderBy('name')->get(),
            'prefill' => $request->validate([
                'asset_id' => ['nullable', 'integer'],
                'starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
                'ends_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            ]),
        ]);
    }

    public function store(StoreBookingRequest $request): RedirectResponse
    {
        $asset = Asset::findOrFail($request->validated('asset_id'));
        $booking = $this->bookings->submit($request->user(), $asset, $request->validated());

        return redirect()->route('bookings.show', $booking)->with('success', $booking->status === BookingStatus::Approved
            ? 'Pinjaman langsung disetujui.'
            : 'Pengajuan terkirim. Jadwalnya sudah dikunci untukmu sambil menunggu keputusan.');
    }

    public function show(Booking $booking): View
    {
        Gate::authorize('view', $booking);

        return view('bookings.show', ['booking' => $booking->load(['asset.manager', 'user', 'decider', 'logs.user'])]);
    }

    public function approve(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('decide', $booking);
        $this->bookings->approve($booking, $request->user(), $this->note($request));

        return back()->with('success', 'Pengajuan disetujui.')->with('stamped', $booking->id);
    }

    public function reject(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('decide', $booking);
        $this->bookings->reject($booking, $request->user(), $this->reason($request, $booking));

        return back()->with('success', 'Pengajuan ditolak. Jadwalnya terbuka lagi.')->with('stamped', $booking->id);
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('cancel', $booking);
        $this->bookings->cancel($booking, $request->user(), $this->note($request));

        return back()->with('success', 'Pinjaman dibatalkan. Jadwalnya terbuka lagi.');
    }

    public function checkOut(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('handover', $booking);
        $this->bookings->checkOut($booking, $request->user(), $this->note($request));

        return back()->with('success', 'Penyerahan dicatat.');
    }

    public function receive(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('handover', $booking);
        $this->bookings->receive($booking, $request->user(), $this->note($request));

        return back()->with('success', 'Pengembalian dicatat.');
    }

    private function note(Request $request): ?string
    {
        return $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;
    }

    /** Pesan gagal disimpan per pinjaman, karena halaman antrean memuat banyak formulir sekaligus. */
    private function reason(Request $request, Booking $booking): string
    {
        return $request->validateWithBag(
            "tolak-{$booking->id}",
            ['note' => ['required', 'string', 'max:500']],
            ['note.required' => 'Tulis alasannya supaya pemohon tahu.'],
        )['note'];
    }
}
