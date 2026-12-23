@extends('layouts.app')
@section('title', 'Papan')

@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-3xl sm:text-4xl">{{ $day->translatedFormat('l, j F') }}</h1>
        @if ($day->isToday())
            @php($free = $rows->where('freeNow', '>', 0)->count())
            <p class="mt-1 text-muted"><strong class="text-ink" data-count>{{ $free }}</strong> dari {{ $rows->count() }} aset bisa dipinjam sekarang.</p>
        @endif
    </div>
    <div class="flex items-center gap-2">
        <a class="btn btn-plain px-3" href="{{ route('board', ['tanggal' => $day->subDay()->toDateString()]) }}" aria-label="Hari sebelumnya"><x-icon name="left" /></a>
        @unless ($day->isToday())<a class="btn btn-plain" href="{{ route('board') }}">Hari ini</a>@endunless
        <a class="btn btn-plain px-3" href="{{ route('board', ['tanggal' => $day->addDay()->toDateString()]) }}" aria-label="Hari berikutnya"><x-icon name="right" /></a>
    </div>
</div>

@if ($overdue)
    <p class="mt-4 rounded-lg bg-bad-soft px-4 py-3 font-medium text-bad">{{ $overdue }} pinjaman terlambat dikembalikan. <a class="underline underline-offset-4" href="{{ route('approvals') }}">Lihat dan catat pengembaliannya</a></p>
@endif

@if ($rows->isEmpty())
    <x-empty class="mt-6">
        <p class="text-lg font-semibold text-ink">Belum ada aset yang bisa dipinjam.</p>
        @can('admin')<a class="btn btn-primary mt-4" href="{{ route('assets.create') }}">Tambah aset pertama</a>@else<p>Admin perlu mendaftarkan aset dulu.</p>@endcan
    </x-empty>
@else
<div class="panel mt-6 overflow-x-auto" tabindex="0" role="region" aria-label="Papan jadwal, geser ke samping untuk melihat jam lain" data-board>
    <div class="min-w-[820px] pb-3">
        <div class="flex border-b border-line">
            <div class="sticky left-0 z-20 w-36 shrink-0 bg-surface sm:w-60"></div>
            <div class="relative h-10 flex-1" aria-hidden="true">
                @for ($hour = $from; $hour < $to; $hour++)
                    <span class="absolute bottom-1.5 font-display text-sm font-semibold text-muted" style="left: {{ ($hour - $from) / ($to - $from) * 100 }}%">{{ sprintf('%02d', $hour) }}</span>
                @endfor
            </div>
        </div>

        @php($previous = null)
        <div class="relative">
            @foreach ($rows as $row)
                @php($asset = $row['asset'])
                <div class="flex border-b border-line/70 last:border-0 {{ $previous && $previous !== $asset->type ? 'border-t-8 border-t-page' : '' }}" data-type="{{ $asset->type->value }}">
                    <div class="sticky left-0 z-20 flex w-36 shrink-0 flex-col justify-center gap-1.5 bg-surface py-2.5 pr-3 pl-4 sm:w-60">
                        <span class="truncate font-semibold" title="{{ $asset->name }}">{{ $asset->name }}</span>
                        <span class="flex items-center gap-2"><x-code :asset="$asset" />
                            @if ($asset->quantity > 1)<span class="hidden text-sm text-muted sm:inline">{{ $asset->quantity }} unit</span>@endif
                        </span>
                    </div>
                    <div class="relative flex-1" style="min-height: {{ $row['lanes'] * 44 + 20 }}px; background-image: linear-gradient(to right, var(--color-line) 1px, transparent 1px); background-size: {{ 100 / ($to - $from) }}% 100%">
                        @if ($day->endOfDay()->isFuture())
                            <a href="{{ route('bookings.create', ['asset_id' => $asset->id, 'starts_at' => $day->format('Y-m-d').'T'.($day->isToday() ? sprintf('%02d:00', min(23, now()->hour + 1)) : '09:00')]) }}" class="absolute inset-0 hover:bg-brand/5" aria-label="Pinjam {{ $asset->name }}"></a>
                        @endif
                        @foreach ($row['bars'] as $bar)
                            @php($b = $bar['booking'])
                            @php($label = "{$b->purpose}, {$b->user->name}, {$b->slotLabel()}, {$b->status->label()}")
                            @php($tag = auth()->user()->can('view', $b) ? 'a' : 'div')
                            <{{ $tag }} @if ($tag === 'a') href="{{ route('bookings.show', $b) }}" @else tabindex="0" role="note" @endif
                                class="bar absolute z-10 flex h-10 flex-col justify-center px-2" data-bar data-status="{{ $b->status->value }}" @if ($b->isOverdue()) data-overdue @endif
                                style="left: {{ $bar['left'] }}%; width: max({{ $bar['width'] }}%, 6px); top: {{ $bar['lane'] * 44 + 10 }}px" title="{{ $label }}" aria-label="{{ $label }}">
                                <span class="truncate font-semibold">{{ $b->purpose }}</span>
                                <span class="truncate text-xs">{{ $b->starts_at->format('H.i') }} {{ $b->user->name }}</span>
                            </{{ $tag }}>
                        @endforeach
                    </div>
                </div>
                @php($previous = $asset->type)
            @endforeach

            @if ($nowPercent !== null)
                <div class="pointer-events-none absolute inset-y-0 right-0 left-36 z-10 sm:left-60" aria-hidden="true">
                    <div class="absolute inset-y-0 w-0.5 bg-bad" style="left: {{ $nowPercent }}%" data-now><span class="absolute -top-6 left-1/2 -translate-x-1/2 rounded bg-bad px-1.5 text-xs leading-5 font-semibold text-white">{{ now()->format('H.i') }}</span></div>
                </div>
            @endif
        </div>
    </div>
</div>
<ul class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm text-muted" aria-label="Keterangan">
    <li class="flex items-center gap-2" data-type="room"><span class="bar inline-block h-4 w-8" data-status="approved"></span> Disetujui</li>
    <li class="flex items-center gap-2" data-type="room"><span class="bar inline-block h-4 w-8" data-status="pending"></span> Menunggu keputusan, jadwal sudah dikunci</li>
    <li class="flex items-center gap-2" data-type="room"><span class="bar inline-block h-4 w-8" data-status="completed"></span> Selesai</li>
    <li class="flex items-center gap-2"><span class="bar inline-block h-4 w-8" data-overdue></span> Terlambat kembali</li>
</ul>
@endif

<section class="mt-10" aria-labelledby="berikutnya">
    <h2 id="berikutnya" class="text-2xl">Pinjamanmu berikutnya</h2>
    @forelse ($upcoming as $booking)
        <a href="{{ route('bookings.show', $booking) }}" class="panel mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3.5 hover:ring-2 hover:ring-brand" data-row>
            <x-code :asset="$booking->asset" />
            <span class="font-semibold">{{ $booking->purpose }}</span>
            <span class="text-muted">{{ $booking->asset->name }}, {{ $booking->slotLabel() }}</span>
            <span class="sm:ml-auto"><x-status :booking="$booking" /></span>
        </a>
    @empty
        <x-empty class="mt-3">Belum ada pinjaman yang akan datang. <a class="link" href="{{ route('bookings.create') }}">Pinjam sesuatu</a></x-empty>
    @endforelse
</section>
@endsection
