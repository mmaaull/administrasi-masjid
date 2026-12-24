@props(['paginator'])
@if ($paginator->hasPages())
    <nav {{ $attributes->class('pagination') }} aria-label="Navigasi halaman">
        @if ($previous = $paginator->previousPageUrl())
            <a href="{{ $previous }}" rel="prev">Sebelumnya</a>
        @else
            <span aria-disabled="true">Sebelumnya</span>
        @endif
        <span aria-current="page">Halaman {{ $paginator->currentPage() }}</span>
        @if ($next = $paginator->nextPageUrl())
            <a href="{{ $next }}" rel="next">Berikutnya</a>
        @else
            <span aria-disabled="true">Berikutnya</span>
        @endif
    </nav>
@endif
