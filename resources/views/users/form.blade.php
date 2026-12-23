@extends('layouts.app')
@section('title', $user->exists ? 'Ubah pengguna' : 'Tambah pengguna')

@section('content')
<h1 class="text-3xl sm:text-4xl">{{ $user->exists ? "Ubah {$user->name}" : 'Tambah pengguna' }}</h1>
<form method="post" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="panel mt-6 max-w-3xl space-y-6 p-5 sm:p-7" data-busy>
    @csrf
    @if ($user->exists) @method('PUT') @endif
    <div class="grid gap-6 sm:grid-cols-2">
        <x-field name="name" label="Nama" :value="$user->name" maxlength="255" autocomplete="off" required />
        <x-field name="email" label="Email" type="email" :value="$user->email" maxlength="255" autocomplete="off" required />
        <x-field name="unit" label="Unit kerja" :value="$user->unit" maxlength="255" optional />
        <x-field name="role" label="Peran"><select id="role" name="role" class="input" @error('role') aria-invalid="true" aria-describedby="role-error" @enderror>
            @foreach (App\Enums\UserRole::cases() as $case)<option value="{{ $case->value }}" @selected(old('role', $user->role?->value) === $case->value)>{{ $case->label() }}</option>@endforeach
        </select></x-field>
        <x-field name="password" label="Kata sandi" type="password" autocomplete="new-password" minlength="8" :required="! $user->exists" :hint="$user->exists ? 'Kosongkan bila tidak diganti.' : 'Paling sedikit 8 karakter. Minta pengguna menggantinya setelah masuk.'" />
    </div>
    <x-check name="is_active" label="Akun aktif" hint="Akun nonaktif langsung keluar dan tidak bisa masuk lagi." :checked="$user->is_active" />
    <div class="flex gap-3"><button class="btn btn-primary">{{ $user->exists ? 'Simpan perubahan' : 'Tambah pengguna' }}</button><a class="btn btn-plain" href="{{ route('users.index') }}">Kembali</a></div>
</form>
@endsection
