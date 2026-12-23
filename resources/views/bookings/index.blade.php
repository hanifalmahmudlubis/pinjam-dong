@extends('layouts.app')
@section('title', 'Pinjaman')

@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <h1 class="text-3xl sm:text-4xl">Pinjamanmu</h1>
    <form method="get" class="flex items-center gap-2">
        <label for="status" class="font-semibold">Status</label>
        <select id="status" name="status" class="input w-44" data-autosubmit>
            <option value="">Semua</option>
            @foreach (App\Enums\BookingStatus::cases() as $case)<option value="{{ $case->value }}" @selected($status === $case->value)>{{ $case->label() }}</option>@endforeach
        </select>
        <noscript><button class="btn btn-plain">Terapkan</button></noscript>
    </form>
</div>
<div class="mt-6 space-y-2.5">
    @forelse ($bookings as $booking)
        <a href="{{ route('bookings.show', $booking) }}" class="panel grid gap-x-5 gap-y-2 px-4 py-4 hover:ring-2 hover:ring-brand sm:grid-cols-[8.5rem_1fr_auto] sm:items-center" data-row>
            <span><x-code :asset="$booking->asset" /></span>
            <span class="min-w-0"><span class="block truncate text-lg font-semibold">{{ $booking->purpose }}</span><span class="text-muted">{{ $booking->asset->name }}, {{ $booking->slotLabel() }}</span></span>
            <span><x-status :booking="$booking" /></span>
        </a>
    @empty
        <x-empty>{{ $status ? 'Tidak ada pinjaman dengan status ini.' : 'Kamu belum pernah meminjam.' }} <a class="link" href="{{ route('bookings.create') }}">Buat pengajuan</a></x-empty>
    @endforelse
</div>
<x-pager :items="$bookings" />
@endsection
