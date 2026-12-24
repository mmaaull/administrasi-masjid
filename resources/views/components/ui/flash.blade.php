@props(['message' => null, 'type' => 'success'])
@if (filled($message))
    <p {{ $attributes->class(['flash', 'is-error' => $type === 'error']) }} role="{{ $type === 'error' ? 'alert' : 'status' }}">
        <strong>{{ $type === 'error' ? 'Gagal' : 'Berhasil' }}</strong> · {{ $message }}
    </p>
@endif
