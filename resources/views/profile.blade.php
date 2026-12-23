@extends('layouts.app')
@section('title', 'Profil')

@section('content')
<h1 class="text-3xl sm:text-4xl">{{ auth()->user()->name }}</h1>
<p class="mt-1 text-muted">{{ auth()->user()->email }}, {{ auth()->user()->role->label() }}@if (auth()->user()->unit), {{ auth()->user()->unit }}@endif</p>
<form method="post" action="{{ route('profile.password') }}" class="panel mt-6 max-w-lg space-y-5 p-5 sm:p-7" data-busy>
    @csrf @method('PUT')
    <h2 class="text-2xl">Ganti kata sandi</h2>
    <x-field name="current_password" label="Kata sandi saat ini" type="password" autocomplete="current-password" required />
    <x-field name="password" label="Kata sandi baru" type="password" autocomplete="new-password" minlength="8" hint="Paling sedikit 8 karakter." required />
    <x-field name="password_confirmation" label="Ulangi kata sandi baru" type="password" autocomplete="new-password" required />
    <button class="btn btn-primary">Ganti kata sandi</button>
</form>
<form method="post" action="{{ route('logout') }}" class="mt-6 lg:hidden">@csrf<button class="btn btn-plain"><x-icon name="logout" /> Keluar</button></form>
@endsection
