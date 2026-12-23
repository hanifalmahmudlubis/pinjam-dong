@extends('layouts.app')
@section('title', $asset->exists ? 'Ubah aset' : 'Tambah aset')

@section('content')
<h1 class="text-3xl sm:text-4xl">{{ $asset->exists ? "Ubah {$asset->name}" : 'Tambah aset' }}</h1>
<form method="post" action="{{ $asset->exists ? route('assets.update', $asset) : route('assets.store') }}" class="panel mt-6 max-w-3xl space-y-6 p-5 sm:p-7" data-busy>
    @csrf
    @if ($asset->exists) @method('PUT') @endif
    <div class="grid gap-6 sm:grid-cols-2">
        <x-field name="type" label="Jenis"><select id="type" name="type" class="input" data-type-switch @error('type') aria-invalid="true" aria-describedby="type-error" @enderror>
            @foreach (App\Enums\AssetType::cases() as $case)<option value="{{ $case->value }}" @selected(old('type', $asset->type?->value) === $case->value)>{{ $case->label() }}</option>@endforeach
        </select></x-field>
        <x-field name="code" label="Kode" :value="$asset->code" hint="Nomor polisi, nomor ruang, atau nomor inventaris." maxlength="30" required />
        <x-field name="name" label="Nama" :value="$asset->name" maxlength="255" required />
        <x-field name="location" label="Lokasi" :value="$asset->location" maxlength="255" optional />
        <div data-only="room vehicle"><x-field name="capacity" label="Kapasitas orang" type="number" min="1" :value="$asset->capacity" optional /></div>
        <div data-only="tool"><x-field name="quantity" label="Jumlah unit" type="number" min="1" :value="$asset->quantity" hint="Hanya untuk alat." /></div>
    </div>
    <x-field name="description" label="Keterangan" optional><textarea id="description" name="description" rows="3" class="input" maxlength="2000">{{ old('description', $asset->description) }}</textarea></x-field>
    <fieldset class="space-y-5 border-t border-line pt-5">
        <legend class="float-left mb-4 w-full font-display text-xl font-bold">Aturan peminjaman</legend>
        <div class="clear-both grid gap-6 sm:grid-cols-2">
            <x-field name="manager_id" label="Penanggung jawab" hint="Kosongkan bila semua penyetuju boleh memutuskan."><select id="manager_id" name="manager_id" class="input" aria-describedby="manager_id-hint manager_id-error" @error('manager_id') aria-invalid="true" @enderror>
                <option value="">Semua penyetuju</option>
                @foreach ($managers as $manager)<option value="{{ $manager->id }}" @selected(old('manager_id', $asset->manager_id) == $manager->id)>{{ $manager->name }}@unless ($manager->is_active && $manager->isStaff()) (tidak bisa menyetujui lagi)@endunless</option>@endforeach
            </select></x-field>
            <x-field name="max_duration_hours" label="Durasi maksimal (jam)" type="number" min="1" :value="$asset->max_duration_hours" optional />
            <x-field name="buffer_minutes" label="Jeda antar pinjaman (menit)" type="number" min="0" max="1440" :value="$asset->buffer_minutes" hint="Untuk beres-beres atau mengisi bensin." />
        </div>
        <x-check name="requires_approval" label="Perlu persetujuan" hint="Bila tidak dicentang, pengajuan langsung disetujui." :checked="$asset->requires_approval" />
        <x-check name="is_active" label="Bisa dipinjam" hint="Bila tidak dicentang, pengajuan baru ditolak. Jadwal yang sudah ada tetap berlaku." :checked="$asset->is_active" />
    </fieldset>
    <div class="flex gap-3"><button class="btn btn-primary">{{ $asset->exists ? 'Simpan perubahan' : 'Tambah aset' }}</button><a class="btn btn-plain" href="{{ route('assets.index') }}">Kembali</a></div>
</form>
@endsection
