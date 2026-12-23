@extends('layouts.app')
@section('title', 'Kalender')
@push('scripts')
    @vite('resources/js/calendar.js')
@endpush

@section('content')
<h1 class="text-3xl sm:text-4xl">Kalender</h1>
<p class="mt-1 text-muted">Pilih rentang waktu yang kosong untuk mulai meminjam.</p>

<form class="mt-5 flex flex-wrap items-center gap-3" id="calendar-filter">
    <fieldset class="flex flex-wrap gap-2">
        <legend class="sr-only">Jenis aset</legend>
        @foreach (['' => 'Semua', 'room' => 'Ruang', 'vehicle' => 'Kendaraan', 'tool' => 'Alat'] as $value => $label)
            <label class="btn btn-plain has-checked:border-brand has-checked:bg-brand has-checked:text-white has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-brand">
                <input type="radio" name="type" value="{{ $value }}" class="sr-only" @checked($value === '')> {{ $label }}
            </label>
        @endforeach
    </fieldset>
    <label class="min-w-56 flex-1 sm:max-w-xs"><span class="sr-only">Aset</span>
        <select name="asset_id" class="input">
            <option value="">Semua aset</option>
            @foreach ($assets as $asset)<option value="{{ $asset->id }}" data-type="{{ $asset->type->value }}" @selected(request('asset_id') == $asset->id)>{{ $asset->name }} ({{ $asset->code }})</option>@endforeach
        </select>
    </label>
</form>
<p id="calendar-error" class="error mt-3" role="alert" hidden>Jadwal gagal dimuat. Periksa koneksi, lalu muat ulang halaman.</p>
<div class="panel mt-5 p-2 sm:p-4"><div id="calendar" data-events="{{ route('calendar.events') }}" data-create="{{ route('bookings.create') }}" data-now="{{ now()->format('Y-m-d\TH:i:s') }}"></div></div>
<noscript><p class="error mt-3">Kalender butuh JavaScript. Kamu tetap bisa memakai <a class="link" href="{{ route('board') }}">Papan</a>.</p></noscript>
@endsection
