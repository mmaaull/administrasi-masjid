@props(['caption', 'columns'])
<div class="table-scroll" role="region" aria-label="{{ $caption }}" tabindex="0">
    <table {{ $attributes->class('data-table') }}>
        <caption class="sr-only">{{ $caption }}</caption>
        <thead><tr>
            @foreach ($columns as $column)
                <th scope="col">{{ $column }}</th>
            @endforeach
        </tr></thead>
        <tbody>{{ $slot }}</tbody>
    </table>
</div>
