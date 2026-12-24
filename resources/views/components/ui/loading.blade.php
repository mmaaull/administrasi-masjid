<div {{ $attributes->class('loading-state') }} role="status">
    <span class="spinner" aria-hidden="true"></span>
    {{ $slot->isEmpty() ? 'Memuat…' : $slot }}
</div>
