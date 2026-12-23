@extends('layouts.app')
@section('title', 'Pengguna')

@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <h1 class="text-3xl sm:text-4xl">Pengguna</h1>
    <a class="btn btn-plain" href="{{ route('users.create') }}"><x-icon name="plus" /> Tambah pengguna</a>
</div>
<form method="get" class="mt-5 flex flex-wrap gap-3">
    <label class="min-w-56 flex-1 sm:max-w-sm"><span class="sr-only">Cari pengguna</span><input class="input" type="search" name="cari" value="{{ $search }}" placeholder="Cari nama, email, atau unit"></label>
    <button class="btn btn-plain">Cari</button>
</form>
<div class="panel mt-6 overflow-x-auto">
    <table class="w-full min-w-[620px] text-left">
        <thead><tr class="border-b border-line text-muted"><th class="px-5 py-3 font-semibold">Nama</th><th class="px-3 py-3 font-semibold">Unit kerja</th><th class="px-3 py-3 font-semibold">Peran</th><th class="px-3 py-3 font-semibold">Akun</th><th class="px-5 py-3"><span class="sr-only">Aksi</span></th></tr></thead>
        <tbody>
            @forelse ($users as $user)
                <tr class="border-b border-line/70 last:border-0">
                    <td class="px-5 py-3"><span class="block font-semibold">{{ $user->name }}</span><span class="text-sm text-muted">{{ $user->email }}</span></td>
                    <td class="px-3 py-3">{{ $user->unit }}</td>
                    <td class="px-3 py-3">{{ $user->role->label() }}</td>
                    <td class="px-3 py-3">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                    <td class="px-5 py-3 text-right"><a class="link inline-flex min-h-11 items-center" href="{{ route('users.edit', $user) }}">Ubah<span class="sr-only"> {{ $user->name }}</span></a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-10 text-center text-muted">Tidak ada pengguna yang cocok.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<x-pager :items="$users" />
@endsection
