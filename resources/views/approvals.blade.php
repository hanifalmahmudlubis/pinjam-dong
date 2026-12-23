@extends('layouts.app')
@section('title', 'Persetujuan')

@section('content')
<h1 class="text-3xl sm:text-4xl">Persetujuan</h1>

<section class="mt-6" aria-labelledby="menunggu">
    <h2 id="menunggu" class="text-2xl">Menunggu keputusan</h2>
    <div class="mt-3 space-y-3">
        @forelse ($pending as $booking)
            <article class="panel p-5" style="view-transition-name: pinjaman-{{ $booking->id }}">
                <div class="flex flex-wrap items-start gap-x-4 gap-y-2">
                    <x-code :asset="$booking->asset" />
                    <div class="min-w-0 flex-1">
                        <h3 class="text-xl break-words"><a class="hover:underline" href="{{ route('bookings.show', $booking) }}">{{ $booking->purpose }}</a></h3>
                        <p class="text-muted">{{ $booking->asset->name }}, {{ $booking->slotLabel() }}</p>
                        <p>{{ $booking->user->name }}@if ($booking->destination), ke {{ $booking->destination }}@endif @if ($booking->asset->quantity > 1), {{ $booking->quantity }} unit @endif</p>
                    </div>
                    <p class="text-sm text-muted">Mulai {{ $booking->starts_at->diffForHumans() }}</p>
                </div>
                @if ($booking->user_id === auth()->id())
                    <p class="hint mt-3">Ini pengajuanmu sendiri, jadi orang lain yang harus memutuskan.</p>
                @endif
                @include('bookings.actions')
            </article>
        @empty
            <x-empty>Tidak ada yang menunggu keputusanmu.</x-empty>
        @endforelse
    </div>
    <x-pager :items="$pending" />
</section>

@foreach ([['Belum kembali', $out, 'Semua kendaraan dan alat sudah kembali.'], ['Siap diserahkan', $handovers, 'Tidak ada yang perlu diserahkan sampai besok.']] as [$title, $items, $empty])
    <section class="mt-10">
        <h2 class="text-2xl">{{ $title }}</h2>
        <div class="mt-3 space-y-3">
            @forelse ($items as $booking)
                <article class="panel p-5" style="view-transition-name: pinjaman-{{ $booking->id }}">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <x-code :asset="$booking->asset" />
                        <div class="min-w-0 flex-1"><h3 class="text-xl"><a class="hover:underline" href="{{ route('bookings.show', $booking) }}">{{ $booking->asset->name }}</a></h3><p class="text-muted">{{ $booking->user->name }}, {{ $booking->slotLabel() }}</p></div>
                        <x-status :booking="$booking" />
                    </div>
                    @include('bookings.actions')
                </article>
            @empty
                <x-empty>{{ $empty }}</x-empty>
            @endforelse
        </div>
    </section>
@endforeach
@endsection
