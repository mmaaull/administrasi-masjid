@props(['type' => 'button'])
<button type="{{ $type }}" {{ $attributes->class('ui-button') }}>{{ $slot }}</button>
