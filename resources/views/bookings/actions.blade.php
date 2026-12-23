{{-- Aksi yang tersedia untuk pengguna ini pada status sekarang. --}}
@php($status = $booking->status->value)
@php($canDecide = $status === 'pending' && $booking->starts_at->isFuture() && auth()->user()->can('decide', $booking))
@php($canHandOut = $status === 'approved' && $booking->asset->type->needsHandover() && $booking->ends_at->isFuture() && auth()->user()->can('handover', $booking))
@php($canReceive = $status === 'checked_out' && auth()->user()->can('handover', $booking))
{{-- Yang bisa memutuskan cukup menolak; dua tombol dengan akibat serupa hanya membingungkan. --}}
@php($rejectErrors = $errors->getBag("tolak-{$booking->id}"))
@php($canCancel = ! $canDecide && auth()->user()->can('cancel', $booking))

@if ($canDecide || $canHandOut || $canReceive || $canCancel)
<div class="mt-6 space-y-4 border-t border-line pt-5">
    <div class="flex flex-wrap gap-3">
        @if ($canDecide)
            <form method="post" action="{{ route('bookings.approve', $booking) }}" data-busy>@csrf<button class="btn btn-ok">Setujui</button></form>
            <button type="button" class="btn btn-bad" data-toggle="tolak-{{ $booking->id }}" aria-expanded="{{ $rejectErrors->any() ? 'true' : 'false' }}" aria-controls="tolak-{{ $booking->id }}">Tolak</button>
        @endif
        @if ($canHandOut)
            <form method="post" action="{{ route('bookings.checkout', $booking) }}" data-busy>@csrf<button class="btn btn-primary">Catat penyerahan</button></form>
        @endif
        @if ($canReceive)
            <form method="post" action="{{ route('bookings.receive', $booking) }}" class="flex flex-wrap gap-3" data-busy>@csrf
                <label class="min-w-56 flex-1"><span class="sr-only">Kondisi saat kembali</span><input class="input" name="note" maxlength="500" placeholder="Kondisi saat kembali (boleh kosong)"></label>
                <button class="btn btn-primary">Catat pengembalian</button>
            </form>
        @endif
        @if ($canCancel)
            <form method="post" action="{{ route('bookings.cancel', $booking) }}" data-busy data-confirm="Batalkan pinjaman ini? Jadwalnya akan terbuka untuk orang lain.">@csrf<button class="btn btn-plain">Batalkan</button></form>
        @endif
    </div>
    @if ($canDecide)
        <form method="post" action="{{ route('bookings.reject', $booking) }}" id="tolak-{{ $booking->id }}" class="flex flex-wrap items-end gap-3" @unless ($rejectErrors->any()) data-collapsed @endunless data-busy>@csrf
            <label class="min-w-64 flex-1 space-y-1.5"><span class="block font-semibold">Alasan menolak</span><input class="input" name="note" maxlength="500" required></label>
            <button class="btn btn-bad">Kirim penolakan</button>
            @if ($rejectErrors->any())<p class="error w-full" role="alert">{{ $rejectErrors->first() }}</p>@endif
        </form>
    @endif
</div>
@endif
