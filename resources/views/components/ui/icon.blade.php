@props(['name'])
@php
    $paths = [
        'mosque' => 'M3 20h18M5 20V11l-2-2 2-3 2 3-2 2m14 9V11l-2-2 2-3 2 3-2 2M8 20v-7c0-3 4-4 4-7 0 3 4 4 4 7v7m-6 0v-3a2 2 0 0 1 4 0v3',
        'grid' => 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
        'panel' => 'M3 4h18v16H3z M9 4v16',
        'calendar' => 'M4 6h16v15H4z M4 11h16M8 3v5m8-5v5',
        'menu' => 'M3 6h18M3 12h18M3 18h18',
        'chevron' => 'm8 10 4 4 4-4',
        'book' => 'M5 3h13a1 1 0 0 1 1 1v16H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2m-2 15a2 2 0 0 1 2-2h13M8 7h7m-7 4h5',
        'wallet' => 'M4 7V5l12-2v4m-12 0h16v13H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1m16 5h-5v4h5',
        'receipt' => 'M6 3l2 1.5L10 3l2 1.5L14 3l2 1.5L18 3v18l-2-1.5-2 1.5-2-1.5-2 1.5-2-1.5L6 21z M9 9h6m-6 4h6',
    ];
@endphp
<svg {{ $attributes->class('icon') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    <path d="{{ $paths[$name] }}" />
</svg>
