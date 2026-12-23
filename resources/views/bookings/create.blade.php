@extends('layouts.app')
@section('title', 'Pinjam')
@push('scripts')
    @vite('resources/js/booking-form.js')
@endpush

@section('content')
<h1 class="text-3xl sm:text-4xl">Pinjam apa?</h1>
<form method="post" action="{{ route('bookings.store') }}" class="mt-6 grid gap-8 lg:grid-cols-[1fr_22rem]" id="booking-form" data-busy data-availability="{{ route('availability') }}">
    @csrf
    <div class="panel space-y-6 p-5 sm:p-7">
        <x-field name="asset_id" label="Aset">
            <select id="asset_id" name="asset_id" class="input" required @error('asset_id') aria-invalid="true" aria-describedby="asset_id-error" @enderror>
                <option value="">Pilih aset</option>
                @foreach ($assets->groupBy(fn ($a) => $a->type->label()) as $group => $items)
                    <optgroup label="{{ $group }}">
                        @foreach ($items as $asset)
                            <option value="{{ $asset->id }}" data-type="{{ $asset->type->value }}" data-quantity="{{ $asset->quantity }}" data-capacity="{{ $asset->capacity }}" data-approval="{{ (int) $asset->requires_approval }}" data-max="{{ $asset->max_duration_hours }}"
                                @selected(old('asset_id', $prefill['asset_id'] ?? null) == $asset->id)>{{ $asset->name }} ({{ $asset->code }})</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </x-field>
        <div class="grid gap-6 sm:grid-cols-2">
            <x-field name="starts_at" label="Mulai" type="datetime-local" :value="$prefill['starts_at'] ?? null" required />
            <x-field name="ends_at" label="Selesai" type="datetime-local" :value="$prefill['ends_at'] ?? null" required />
        </div>
        <x-field name="purpose" label="Keperluan" hint="Terlihat oleh semua orang di jadwal." maxlength="255" required />
        <div data-only="vehicle"><x-field name="destination" label="Tujuan" hint="Wajib untuk kendaraan." maxlength="255" /></div>
        <div data-only="room vehicle"><x-field name="attendees" label="Jumlah orang" type="number" min="1" inputmode="numeric" optional /></div>
        <div data-only="tool"><x-field name="quantity" label="Jumlah unit" type="number" min="1" inputmode="numeric" :value="1" hint="Hanya untuk alat." /></div>
        <x-field name="notes" label="Catatan" hint="Hanya terlihat olehmu, penyetuju, dan admin." optional>
            <textarea id="notes" name="notes" rows="3" maxlength="2000" class="input" aria-describedby="notes-hint">{{ old('notes') }}</textarea>
        </x-field>
        <button class="btn btn-primary w-full sm:w-auto">Kirim pengajuan</button>
    </div>

    <aside class="h-fit lg:sticky lg:top-6" aria-labelledby="cek">
        <h2 id="cek" class="text-2xl">Ketersediaan</h2>
        <div class="panel mt-3 p-5" id="availability" data-type="room">
            <div class="relative h-16 rounded-md bg-page" id="strip" aria-hidden="true" hidden>
                <div id="strip-busy"></div>
                <div id="strip-mine" class="absolute inset-y-1 rounded-md border-2 border-brand bg-brand/25"></div>
            </div>
            <div class="mt-1 flex justify-between text-sm text-muted" id="strip-scale" aria-hidden="true" hidden><span></span><span></span></div>
            <p class="mt-3 text-lg font-semibold first:mt-0" id="availability-title" role="status">Pilih aset dan waktu untuk mengecek jadwal.</p>
            <ul class="mt-2 space-y-1 text-muted" id="availability-list"></ul>
        </div>
    </aside>
</form>
@endsection
