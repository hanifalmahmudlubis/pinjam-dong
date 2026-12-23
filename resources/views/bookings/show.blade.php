@extends('layouts.app')
@section('title', $booking->purpose)

@section('content')
@php($asset = $booking->asset)
@php($user = auth()->user())
<div class="grid gap-8 lg:grid-cols-[1fr_21rem]">
    <article class="panel overflow-hidden" data-type="{{ $asset->type->value }}">
        <div class="h-2" style="background: var(--type)"></div>
        <div class="relative p-5 sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-6">
                <div class="min-w-0">
                    <x-code :asset="$asset" class="text-base" />
                    <h1 class="mt-4 text-3xl break-words sm:text-4xl">{{ $booking->purpose }}</h1>
                    <p class="mt-2 text-lg text-muted">{{ $asset->name }}@if ($asset->location), {{ $asset->location }}@endif</p>
                </div>
                @if (in_array($booking->status->value, ['approved', 'rejected']))
                    <span class="stamp" style="--stamp: var(--color-{{ $booking->status->value === 'approved' ? 'ok' : 'bad' }})" @if (session('stamped') === $booking->id) data-stamp @endif>{{ $booking->status->label() }}</span>
                @else
                    <x-status :booking="$booking" />
                @endif
            </div>

            <dl class="mt-8 grid gap-x-8 gap-y-5 border-t-2 border-dashed border-line pt-6 sm:grid-cols-2">
                <div><dt class="text-muted">Mulai</dt><dd class="font-display text-xl font-semibold">{{ $booking->starts_at->translatedFormat('l, j M Y') }}, {{ $booking->starts_at->format('H.i') }}</dd></div>
                <div><dt class="text-muted">Selesai</dt><dd class="font-display text-xl font-semibold">{{ $booking->ends_at->translatedFormat('l, j M Y') }}, {{ $booking->ends_at->format('H.i') }}</dd></div>
                <div><dt class="text-muted">Pemohon</dt><dd class="font-semibold">{{ $booking->user->name }}@if ($booking->user->unit)<span class="block font-normal text-muted">{{ $booking->user->unit }}</span>@endif</dd></div>
                @if ($booking->destination)<div><dt class="text-muted">Tujuan</dt><dd class="font-semibold">{{ $booking->destination }}</dd></div>@endif
                @if ($booking->attendees)<div><dt class="text-muted">Jumlah orang</dt><dd class="font-semibold">{{ $booking->attendees }}</dd></div>@endif
                @if ($asset->quantity > 1)<div><dt class="text-muted">Jumlah unit</dt><dd class="font-semibold">{{ $booking->quantity }} dari {{ $asset->quantity }}</dd></div>@endif
                <div><dt class="text-muted">Penanggung jawab</dt><dd class="font-semibold">{{ $asset->manager?->name ?? 'Semua penyetuju' }}</dd></div>
                @if ($booking->notes)<div class="sm:col-span-2"><dt class="text-muted">Catatan</dt><dd class="whitespace-pre-line">{{ $booking->notes }}</dd></div>@endif
                @if ($booking->decision_note)<div class="sm:col-span-2"><dt class="text-muted">Pesan dari {{ $booking->decider?->name ?? 'penyetuju' }}</dt><dd class="font-semibold">{{ $booking->decision_note }}</dd></div>@endif
            </dl>

            @include('bookings.actions')
        </div>
    </article>

    <section aria-labelledby="riwayat">
        <h2 id="riwayat" class="text-2xl">Riwayat</h2>
        <ol class="mt-4 space-y-5 border-l-2 border-line pl-5">
            @foreach ($booking->logs as $log)
                <li class="relative before:absolute before:top-1.5 before:-left-[1.72rem] before:size-3 before:rounded-full before:bg-brand" data-row>
                    <p class="font-semibold">{{ $loop->first ? 'Diajukan' : $log->status->label() }}</p>
                    <p class="text-sm text-muted">{{ $log->user?->name ?? 'Otomatis oleh sistem' }}, {{ $log->created_at->translatedFormat('j M') }} {{ $log->created_at->format('H.i') }}</p>
                    @if ($log->note)<p class="mt-1">{{ $log->note }}</p>@endif
                </li>
            @endforeach
        </ol>
    </section>
</div>
@endsection
