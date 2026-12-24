@php
    $groups = [
        'Keuangan' => ['Pemasukan', 'Pengeluaran', 'Riwayat Transaksi'],
        'Perhitungan' => ['Perhitungan Jumat', 'Riwayat Plus/Minus'],
        'Laporan' => ['Rekap Mingguan', 'Rekap Bulanan', 'Rekap Tahunan'],
        'Sistem' => ['Master Data', 'Pengaturan', 'Backup', 'Riwayat Aktivitas'],
    ];
@endphp
<nav class="navigation" aria-label="Menu utama">
    <a class="dashboard-link" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
        <x-ui.icon name="grid" /> Dashboard
    </a>
    @foreach ($groups as $group => $items)
        <details class="menu-group" @if($loop->first || $group === 'Perhitungan') open @endif>
            <summary>{{ $group }} <x-ui.icon name="chevron" /></summary>
            <ul>
                @foreach ($items as $item)
                    <li><span aria-disabled="true">{{ $item }}<span class="sr-only"> (belum tersedia)</span></span></li>
                @endforeach
            </ul>
        </details>
    @endforeach
    <a class="dashboard-link" href="{{ route('profile.edit') }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif>Profil dan password</a>
    <form method="post" action="{{ route('logout') }}">
        @csrf
        <x-ui.button type="submit">Keluar</x-ui.button>
    </form>
</nav>
