<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Administrasi Masjid</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <main class="auth-card">
        <x-admin.brand />
        <h1>Masuk administrator</h1>
        <p>Gunakan akun administrasi masjid Anda.</p>
        <x-ui.flash :message="session('status')" />
        <form method="post" action="{{ route('login.store') }}" class="account-form">
            @csrf
            <x-ui.input name="email" label="Email" type="email" :value="old('email')" required maxlength="255" autocomplete="username" autofocus />
            <x-ui.input name="password" label="Password" type="password" required maxlength="72" autocomplete="current-password" />
            <x-ui.button type="submit">Masuk</x-ui.button>
        </form>
    </main>
</body>
</html>
