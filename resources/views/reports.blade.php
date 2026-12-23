@extends('layouts.app')
@section('title', 'Laporan')

@section('content')
@php($range = ['dari' => $from->toDateString(), 'sampai' => $to->toDateString()])
@php($max = max(1, $rows->max('hours') ?? 1))
<h1 class="text-3xl sm:text-4xl">Laporan pemakaian</h1>
<form method="get" class="mt-5 flex flex-wrap items-end gap-3">
    <x-field name="dari" label="Dari" type="date" :value="$range['dari']" />
    <x-field name="sampai" label="Sampai" type="date" :value="$range['sampai']" />
    <button class="btn btn-plain">Tampilkan</button>
    <a class="btn btn-plain" href="{{ route('reports.csv', $range) }}">Unduh CSV</a>
</form>
<p class="mt-5 text-muted">Dihitung dari pinjaman yang disetujui, sedang berjalan, dan selesai. Jam di luar rentang tidak ikut.</p>
<div class="panel mt-3 overflow-x-auto">
    <table class="w-full min-w-[640px] text-left">
        <thead><tr class="border-b border-line text-muted"><th class="px-5 py-3 font-semibold">Aset</th><th class="px-3 py-3 text-right font-semibold">Pinjaman</th><th class="w-1/2 px-5 py-3 font-semibold">Total jam</th></tr></thead>
        <tbody>
            @forelse ($rows as $row)
                <tr class="border-b border-line/70 last:border-0" data-type="{{ $row['asset']->type->value }}">
                    <td class="px-5 py-3"><span class="mr-3 inline-block align-middle"><x-code :asset="$row['asset']" /></span><span class="font-semibold">{{ $row['asset']->name }}</span></td>
                    <td class="px-3 py-3 text-right tabular-nums">{{ $row['count'] }}</td>
                    <td class="px-5 py-3"><div class="flex items-center gap-3"><div class="flex-1"><div class="h-3.5 origin-left rounded-r bg-brand" style="width: {{ $row['hours'] / $max * 100 }}%" data-grow></div></div><span class="w-16 text-right font-semibold tabular-nums">{{ number_format($row['hours'], 1, ',', '.') }}</span></div></td>
                </tr>
            @empty
                <tr><td colspan="3" class="px-5 py-10 text-center text-muted">Belum ada aset.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
