@extends('layouts.app')
@section('title', 'Aset')

@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <h1 class="text-3xl sm:text-4xl">Aset</h1>
    @can('admin')<a class="btn btn-plain" href="{{ route('assets.create') }}"><x-icon name="plus" /> Tambah aset</a>@endcan
</div>
<form method="get" class="mt-5 flex flex-wrap gap-3">
    <label class="min-w-56 flex-1 sm:max-w-sm"><span class="sr-only">Cari aset</span><input class="input" type="search" name="cari" value="{{ $search }}" placeholder="Cari nama, kode, atau lokasi"></label>
    <label><span class="sr-only">Jenis</span>
        <select name="jenis" class="input" data-autosubmit><option value="">Semua jenis</option>
            @foreach (App\Enums\AssetType::cases() as $case)<option value="{{ $case->value }}" @selected($type === $case->value)>{{ $case->label() }}</option>@endforeach
        </select></label>
    <button class="btn btn-plain">Cari</button>
</form>

<div class="mt-6 grid gap-3 xl:grid-cols-2">
    @forelse ($assets as $asset)
        <article class="panel flex flex-wrap items-center gap-x-5 gap-y-3 p-5 {{ $asset->is_active ? '' : 'opacity-70' }}" data-row>
            <div class="min-w-0 flex-1 basis-56">
                <x-code :asset="$asset" />
                <h2 class="mt-2.5 text-xl">{{ $asset->name }} @unless ($asset->is_active)<span class="text-base font-semibold text-bad">(nonaktif)</span>@endunless</h2>
                <p class="text-muted">
                    {{ collect([$asset->location, $asset->capacity ? "{$asset->capacity} orang" : null, $asset->quantity > 1 ? "{$asset->quantity} unit" : null])->filter()->join(', ') }}
                </p>
                @if ($asset->description)<p class="mt-1.5">{{ $asset->description }}</p>@endif
                <p class="mt-1.5 text-sm text-muted">{{ $asset->requires_approval ? 'Perlu persetujuan '.($asset->manager?->name ?? 'penyetuju') : 'Langsung disetujui' }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @can('admin')<a class="btn btn-plain" href="{{ route('assets.edit', $asset) }}">Ubah</a>@endcan
                @if ($asset->is_active)
                    <a class="btn btn-plain" href="{{ route('calendar', ['asset_id' => $asset->id]) }}">Jadwal</a>
                    <a class="btn btn-primary" href="{{ route('bookings.create', ['asset_id' => $asset->id]) }}">Pinjam</a>
                @endif
            </div>
        </article>
    @empty
        <x-empty class="xl:col-span-2">{{ $search || $type ? 'Tidak ada aset yang cocok. Coba kata lain atau pilih semua jenis.' : 'Belum ada aset.' }}</x-empty>
    @endforelse
</div>
<x-pager :items="$assets" />
@endsection
