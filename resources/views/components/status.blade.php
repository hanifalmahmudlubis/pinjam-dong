@props(['booking'])
@if ($booking->isOverdue())
    <span class="status" data-status="overdue">Terlambat kembali</span>
@else
    <span class="status" data-status="{{ $booking->status->value }}">{{ $booking->status->label() }}</span>
@endif
