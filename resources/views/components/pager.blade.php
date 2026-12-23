@props(['items'])
@if ($items->hasPages())
    <nav class="mt-5 flex items-center justify-between gap-3" aria-label="Halaman">
        @if ($items->previousPageUrl())<a class="btn btn-plain" href="{{ $items->previousPageUrl() }}" rel="prev">Sebelumnya</a>@else<span></span>@endif
        <span class="text-muted">Halaman {{ $items->currentPage() }} dari {{ $items->lastPage() }}</span>
        @if ($items->nextPageUrl())<a class="btn btn-plain" href="{{ $items->nextPageUrl() }}" rel="next">Berikutnya</a>@else<span></span>@endif
    </nav>
@endif
