@extends('layouts.base')
@section('title', 'Masuk')
@push('scripts')
    @vite('resources/js/login.js')
@endpush

@section('body')
<div class="grid min-h-dvh lg:grid-cols-[1.25fr_1fr]">
    <section class="flex flex-col justify-center gap-8 bg-brand px-6 py-10 text-white sm:px-12 lg:px-16" aria-labelledby="janji">
        <div class="max-w-2xl">
            <h1 id="janji" class="text-4xl leading-[1.05] sm:text-5xl xl:text-6xl">Kalau sudah kamu pesan, ruangnya milikmu.</h1>
            <p class="mt-4 max-w-lg text-lg text-white/85">Ruang rapat, kendaraan dinas, dan alat kantor dalam satu jadwal yang menolak bentrok.</p>
        </div>

        {{-- Peragaan: tiga pinjaman masuk, yang ketiga bentrok lalu pindah ke slot kosong. --}}
        <div class="max-w-2xl" data-demo>
            <div class="rounded-xl bg-white p-4 text-ink" aria-hidden="true">
                <div class="ml-24 grid grid-cols-5 text-sm text-muted sm:ml-32">
                    @foreach (['08', '10', '12', '14', '16'] as $hour)<span>{{ $hour }}.00</span>@endforeach
                </div>
                @foreach ([
                    ['room', 'R-201', [['Rapat anggaran', 0, 38], ['Wawancara', 44, 24]]],
                    ['vehicle', 'D 1042 B', [['Survei lapangan', 20, 55]]],
                    ['tool', 'PRJ-03', [['Pelatihan', 5, 30]]],
                ] as [$type, $code, $bars])
                    <div class="mt-2 flex h-12 items-center border-t border-line pt-2" data-type="{{ $type }}">
                        <div class="w-24 shrink-0 sm:w-32"><span class="code" data-type="{{ $type }}">{{ $code }}</span></div>
                        <div class="relative h-9 flex-1">
                            @foreach ($bars as [$label, $left, $width])
                                <div class="bar absolute inset-y-0 flex items-center px-2" data-demo-bar style="left: {{ $left }}%; width: {{ $width }}%"><span class="truncate">{{ $label }}</span></div>
                            @endforeach
                            @if ($type === 'room')
                                <div class="bar absolute inset-y-0 flex items-center px-2" data-demo-late style="left: 72%; width: 28%"><span class="truncate">Rapat tim</span></div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-3 flex min-h-11 items-center justify-between gap-4">
                <p class="text-white/85" data-demo-caption>Rapat tim pindah ke 14.00 karena jam 10.00 sudah terisi.</p>
                <button type="button" class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-lg px-3 font-semibold hover:bg-white/15 focus-visible:outline-white" data-demo-replay hidden><x-icon name="replay" /> Putar ulang</button>
            </div>
        </div>
    </section>

    <main class="flex flex-col justify-center px-6 py-10 sm:px-12 max-lg:order-first">
        <div class="mx-auto w-full max-w-sm">
            <x-logo class="text-2xl" />
            <h2 class="mt-8 text-3xl">Masuk</h2>
            <form method="post" action="{{ route('login') }}" class="mt-6 space-y-5" data-busy>
                @csrf
                <x-field name="email" label="Email" type="email" autocomplete="username" required autofocus />
                <x-field name="password" label="Kata sandi" type="password" autocomplete="current-password" required />
                <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="remember" value="1" class="size-5 accent-brand"> Tetap masuk di perangkat ini</label>
                <button class="btn btn-primary w-full">Masuk</button>
            </form>
            <p class="hint mt-6">Belum punya akun atau lupa kata sandi? Hubungi admin kantormu.</p>
        </div>
    </main>
</div>
@endsection
