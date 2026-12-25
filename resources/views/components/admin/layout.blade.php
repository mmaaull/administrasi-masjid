@props(['title'])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Administrasi Masjid</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="admin-shell">
    <a class="skip-link" href="#konten">Langsung ke konten</a>
    <aside class="sidebar" aria-label="Navigasi desktop">
        <x-admin.brand />
        <x-admin.navigation />
    </aside>

    <div class="workspace">
        <header class="topbar">
            <div class="desktop-location"><x-ui.icon name="panel" /> Ruang kerja <span aria-hidden="true">/</span> <strong>{{ $title }}</strong></div>
            <div class="mobile-brand"><x-admin.brand /></div>
            @php($today = now('Asia/Jakarta')->locale('id'))
            <time class="today" datetime="{{ $today->toDateString() }}">
                <x-ui.icon name="calendar" /> {{ $today->translatedFormat('j F Y') }} <span>WIB</span>
            </time>
        </header>
        <details class="mobile-menu">
            <summary><x-ui.icon name="menu" /> Menu navigasi <x-ui.icon name="chevron" /></summary>
            <x-admin.navigation />
        </details>

        <main id="konten" tabindex="-1" class="page">
            @if (request()->hasSession())
                <x-ui.flash :message="session('status')" />
                <x-ui.flash :message="session('error')" type="error" />
            @endif
            {{ $slot }}
        </main>
    </div>
    @livewireScripts
</body>
</html>
