@props(['title', 'icon' => null])
<div {{ $attributes->class('empty-state') }}>
    @if ($icon)<span class="empty-icon"><x-ui.icon :name="$icon" /></span>@endif
    <p class="empty-title">{{ $title }}</p>
    @if ($slot->isNotEmpty())<p>{{ $slot }}</p>@endif
</div>
