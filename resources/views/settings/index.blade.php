<x-admin.layout title="Pengaturan">
    <header class="page-banner"><h1>Pengaturan masjid</h1></header>
    <section class="page-section balance-card">
        <h2>Identitas masjid</h2>
        <form method="post" action="{{ route('settings.identity') }}" class="account-form">
            @csrf
            <x-ui.input name="mosque_name" label="Nama masjid" :value="old('mosque_name', $values['mosque_name'] ?? '')" required maxlength="100" />
            <x-ui.input name="mosque_address" label="Alamat" :value="old('mosque_address', $values['mosque_address'] ?? '')" maxlength="500" />
            <x-ui.button type="submit">Simpan identitas</x-ui.button>
        </form>
    </section>
    <section class="page-section balance-card">
        <h2>Saldo awal pembukuan</h2>
        <p>Isi saldo dasar satu kali dengan waktu mulai yang diketahui. Nilai ini belum menjadi dasar laporan resmi sampai aturan bisnis disetujui.</p>
        <form method="post" action="{{ route('settings.baseline') }}" class="account-form">
            @csrf
            <x-ui.input name="amount" label="Nominal saldo awal dalam Rupiah" :value="old('amount', $baseline?->amount ?? '')" inputmode="decimal" aria-describedby="opening-amount-help" required />
            <p id="opening-amount-help">Contoh: 12.345.678 atau 12345678.00. Untuk pecahan dengan pemisah ribuan, gunakan koma: 12.345.678,50.</p>
            <x-ui.input name="effective_at" label="Waktu efektif WIB" type="datetime-local" :value="old('effective_at', $baseline?->effective_at?->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i') ?? '')" required />
            <x-ui.button type="submit">Simpan saldo awal</x-ui.button>
        </form>
    </section>
    <section class="page-section balance-card">
        <h2>Usulan batas periode Jumat</h2>
        <p>Masukkan jam batas eksklusif pada hari Jumat WIB untuk pengujian. Batas resmi belum ditetapkan.</p>
        <form method="post" action="{{ route('settings.cutoff') }}" class="account-form">
            @csrf
            <x-ui.input name="time" label="Jam batas WIB" type="time" :value="old('time', $values['proposed_friday_boundary'] ?? '')" required />
            <x-ui.button type="submit">Simpan usulan</x-ui.button>
        </form>
    </section>
</x-admin.layout>
