@extends('layouts.app')
@section('title', 'Notifikasi')

@section('content')
<div class="flex flex-wrap items-end justify-between gap-4">
    <h1 class="text-3xl sm:text-4xl">Notifikasi</h1>
    @if ($unreadCount ?? auth()->user()->unreadNotifications()->exists())
        <form method="post" action="{{ route('notifications.read-all') }}" data-busy>@csrf<button class="btn btn-plain">Tandai semua terbaca</button></form>
    @endif
</div>
<div class="mt-6 max-w-3xl space-y-2.5">
    @forelse ($notifications as $item)
        <a href="{{ route('notifications.open', $item->id) }}" class="panel block border-l-4 px-5 py-4 hover:ring-2 hover:ring-brand {{ $item->read_at ? 'border-transparent' : 'border-brand' }}" data-row>
            <span class="flex flex-wrap justify-between gap-x-4"><span class="{{ $item->read_at ? '' : 'font-semibold' }}">{{ $item->data['title'] }}@unless ($item->read_at)<span class="sr-only"> (belum dibaca)</span>@endunless</span><span class="text-sm text-muted">{{ $item->created_at->diffForHumans() }}</span></span>
            <span class="mt-0.5 block text-muted">{{ $item->data['body'] }}</span>
        </a>
    @empty
        <x-empty>Belum ada notifikasi. Kabar tentang pinjamanmu akan muncul di sini.</x-empty>
    @endforelse
</div>
<x-pager :items="$notifications" />
@endsection
