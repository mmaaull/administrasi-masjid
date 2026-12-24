@props(['name', 'label', 'id' => null, 'error' => null, 'type' => 'text'])
@php
    $id ??= $name;
    $error ??= isset($errors) ? $errors->first($name) : null;
    $description = trim($attributes->get('aria-describedby', '').' '.($error ? $id.'-error' : ''));
@endphp
<div class="form-field">
    <label for="{{ $id }}">{{ $label }}</label>
    <input {{ $attributes->except('aria-describedby')->class('form-input') }} id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
        @if($description !== '') aria-describedby="{{ $description }}" @endif
        @if($error) aria-invalid="true" @endif>
    <x-ui.error :id="$id.'-error'" :message="$error" />
</div>
