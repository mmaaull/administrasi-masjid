<x-admin.layout title="Profil">
    <header class="page-banner"><h1>Profil dan password</h1></header>
    <section class="page-section balance-card">
        <h2>Profil administrator</h2>
        <form method="post" action="{{ route('profile.update') }}" class="account-form">
            @csrf @method('patch')
            <x-ui.input name="name" label="Nama" :value="old('name', auth()->user()->name)" required maxlength="100" autocomplete="name" />
            <x-ui.input name="email" label="Email" type="email" :value="old('email', auth()->user()->email)" required maxlength="255" autocomplete="username" />
            <x-ui.input id="profile-password" name="current_password" label="Password saat ini untuk menyimpan profil" type="password" required autocomplete="current-password" />
            <x-ui.button type="submit">Simpan profil</x-ui.button>
        </form>
    </section>
    <section class="page-section balance-card">
        <h2>Ubah password</h2>
        <p>Password baru terdiri dari 12–72 karakter.</p>
        <form method="post" action="{{ route('profile.password') }}" class="account-form">
            @csrf @method('put')
            <x-ui.input id="password-current" name="current_password" label="Password saat ini" type="password" required autocomplete="current-password" />
            <x-ui.input name="password" label="Password baru" type="password" required minlength="12" maxlength="72" autocomplete="new-password" />
            <x-ui.input name="password_confirmation" label="Konfirmasi password baru" type="password" required minlength="12" maxlength="72" autocomplete="new-password" />
            <x-ui.button type="submit">Simpan password</x-ui.button>
        </form>
    </section>
</x-admin.layout>
