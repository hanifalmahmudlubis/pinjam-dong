@extends('layouts.base')

@php($menu = array_filter([
    ['board', 'Papan', 'board', 'board'],
    ['calendar', 'Kalender', 'calendar', 'calendar'],
    ['bookings.index', 'Pinjaman', 'booking', 'bookings.*'],
    ['assets.index', 'Aset', 'asset', 'assets.*'],
    auth()->user()->isStaff() ? ['approvals', 'Persetujuan', 'approve', 'approvals'] : null,
    auth()->user()->isAdmin() ? ['reports', 'Laporan', 'report', 'reports'] : null,
    auth()->user()->isAdmin() ? ['users.index', 'Pengguna', 'user', 'users.*'] : null,
]))

@section('body')
    <a href="#isi" class="btn btn-primary sr-only z-50 focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Langsung ke isi</a>

    <div class="mx-auto flex max-w-[1500px]">
        <aside class="sticky top-0 hidden h-dvh w-60 shrink-0 flex-col p-5 lg:flex">
            <a href="{{ route('board') }}" class="rounded-lg"><x-logo /></a>
            <nav class="mt-8 space-y-1" aria-label="Menu utama">
                @foreach ($menu as [$route, $label, $icon, $pattern])
                    <a href="{{ route($route) }}" class="nav-link" @if (request()->routeIs($pattern)) aria-current="page" @endif>
                        <x-icon :name="$icon" /> {{ $label }}
                        @if ($route === 'approvals' && $pendingCount)
                            <span class="ml-auto rounded-full bg-vehicle px-2 text-sm font-semibold text-white">{{ $pendingCount }}<span class="sr-only"> menunggu</span></span>
                        @endif
                    </a>
                @endforeach
            </nav>
            <div class="mt-auto border-t border-line pt-4">
                <a href="{{ route('profile') }}" class="block rounded-lg px-3 py-1.5 hover:bg-surface">
                    <span class="block truncate font-semibold">{{ auth()->user()->name }}</span>
                    <span class="block truncate text-sm text-muted">{{ auth()->user()->unit ?? auth()->user()->role->label() }}</span>
                </a>
                <form method="post" action="{{ route('logout') }}">@csrf
                    <button class="nav-link w-full"><x-icon name="logout" /> Keluar</button>
                </form>
            </div>
        </aside>

        <div class="min-w-0 flex-1 px-4 pb-28 sm:px-6 lg:pr-8 lg:pb-12">
            <header class="flex min-h-16 items-center gap-3 pt-3">
                <a href="{{ route('board') }}" class="rounded-lg lg:hidden"><x-logo /></a>
                <div class="ml-auto flex items-center gap-2">
                    <a href="{{ route('notifications.index') }}" class="relative grid size-11 place-items-center rounded-lg hover:bg-surface" aria-label="Notifikasi{{ $unreadCount ? ", $unreadCount belum dibaca" : '' }}">
                        <x-icon name="bell" class="size-6" />
                        @if ($unreadCount)<span class="absolute top-1.5 right-1 min-w-5 rounded-full bg-vehicle px-1 text-center text-xs leading-5 font-semibold text-white" data-pop>{{ min($unreadCount, 99) }}</span>@endif
                    </a>
                    <a href="{{ route('profile') }}" class="grid size-11 place-items-center rounded-lg hover:bg-surface lg:hidden" aria-label="Profil dan keluar"><x-icon name="user" class="size-6" /></a>
                    <a href="{{ route('bookings.create') }}" class="btn btn-primary max-sm:hidden"><x-icon name="plus" /> Pinjam</a>
                </div>
            </header>

            <main id="isi" tabindex="-1" class="outline-none">
                @if (session('success'))<div class="toast fixed bottom-24 left-1/2 z-40 w-max max-w-[92vw] -translate-x-1/2 rounded-lg bg-ink px-5 py-3 font-medium text-white shadow-xl lg:bottom-8" role="status" data-toast>{{ session('success') }}</div>@endif
                @error('status')<p class="mb-4 rounded-lg bg-bad-soft px-4 py-3 font-medium text-bad" role="alert">{{ $message }}</p>@enderror
                @yield('content')
            </main>
        </div>
    </div>

    <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-line bg-surface pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Menu utama">
        @php($mobile = auth()->user()->isStaff() ? [$menu[0], $menu[1], null, $menu[4], null] : [$menu[0], $menu[1], null, $menu[2], $menu[3]])
        @foreach ($mobile as $i => $item)
            @if ($item)
                <a href="{{ route($item[0]) }}" class="flex min-h-16 flex-col items-center justify-center gap-1 text-xs {{ request()->routeIs($item[3]) ? 'font-semibold text-brand' : 'text-muted' }}" @if (request()->routeIs($item[3])) aria-current="page" @endif><x-icon :name="$item[2]" class="size-6" /> {{ $item[1] }}</a>
            @elseif ($i === 2)
                <a href="{{ route('bookings.create') }}" class="flex min-h-16 flex-col items-center justify-center gap-1 text-xs font-semibold text-brand"><span class="grid size-9 place-items-center rounded-full bg-brand text-white"><x-icon name="plus" /></span><span class="sr-only">Pinjam</span></a>
            @else
                <button type="button" popovertarget="menu-lain" class="flex min-h-16 flex-col items-center justify-center gap-1 text-xs text-muted"><x-icon name="more" class="size-6" /> Lainnya</button>
            @endif
        @endforeach
    </nav>
    <div id="menu-lain" popover class="fixed inset-x-4 top-auto bottom-20 m-0 w-auto rounded-xl bg-surface p-3 shadow-2xl">
        @foreach (array_slice($menu, 2) as [$route, $label, $icon, $pattern])
            <a href="{{ route($route) }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-medium hover:bg-page"><x-icon :name="$icon" /> {{ $label }}</a>
        @endforeach
        <a href="{{ route('profile') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-medium hover:bg-page"><x-icon name="user" /> Profil dan keluar</a>
    </div>
@endsection
