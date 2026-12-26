@php
    $groups = [
        'Perhitungan' => [],
        'Sistem' => [],
    ];
@endphp
<nav class="navigation" aria-label="Menu utama">
    <a class="dashboard-link" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
        <x-ui.icon name="grid" /> Dashboard
    </a>
    <a class="dashboard-link" href="{{ route('income.index') }}" @if(request()->routeIs('income.*')) aria-current="page" @endif>Pemasukan</a>
    <a class="dashboard-link" href="{{ route('expense.index') }}" @if(request()->routeIs('expense.*')) aria-current="page" @endif>Pengeluaran</a>
    <a class="dashboard-link" href="{{ route('transactions.history') }}" @if(request()->routeIs('transactions.history')) aria-current="page" @endif>Riwayat transaksi</a>
    <a class="dashboard-link" href="{{ route('audit.history') }}" @if(request()->routeIs('audit.history')) aria-current="page" @endif>Riwayat aktivitas</a>
    <a class="dashboard-link" href="{{ route('friday.drafts') }}" @if(request()->routeIs('friday.drafts')) aria-current="page" @endif>Perhitungan Jumat</a>
    <a class="dashboard-link" href="{{ route('difference.history') }}" @if(request()->routeIs('difference.history')) aria-current="page" @endif>Riwayat Plus/Minus</a>
    <details class="menu-group" open><summary>Laporan <x-ui.icon name="chevron" /></summary><ul>
        @foreach (['mingguan' => 'Rekap Mingguan', 'bulanan' => 'Rekap Bulanan', 'tahunan' => 'Rekap Tahunan'] as $mode => $label)
            <li><a href="{{ route('reports.index', $mode) }}" @if(request()->routeIs('reports.index') && request()->route('mode') === $mode) aria-current="page" @endif>{{ $label }}</a></li>
        @endforeach
    </ul></details>
    @foreach ($groups as $group => $items)
        @if ($items === []) @continue @endif
        <details class="menu-group" @if($loop->first || $group === 'Perhitungan') open @endif>
            <summary>{{ $group }} <x-ui.icon name="chevron" /></summary>
            <ul>
                @foreach ($items as $item)
                    <li><span aria-disabled="true">{{ $item }}<span class="sr-only"> (belum tersedia)</span></span></li>
                @endforeach
            </ul>
        </details>
    @endforeach
    <details class="menu-group" open><summary>Master data <x-ui.icon name="chevron" /></summary><ul>
        @foreach (['kategori' => 'Kategori', 'akun' => 'Sumber dana', 'metode' => 'Metode pembayaran', 'pecahan' => 'Kelompok pecahan'] as $key => $label)
            <li><a href="{{ route('master.index', $key) }}" @if(request()->routeIs('master.index') && request()->route('kind') === $key) aria-current="page" @endif>{{ $label }}</a></li>
        @endforeach
    </ul></details>
    <a class="dashboard-link" href="{{ route('settings.index') }}" @if(request()->routeIs('settings.*')) aria-current="page" @endif>Pengaturan masjid</a>
    <a class="dashboard-link" href="{{ route('backup.index') }}" @if(request()->routeIs('backup.*')) aria-current="page" @endif>Backup dan Restore</a>
    <a class="dashboard-link" href="{{ route('imports.index') }}" @if(request()->routeIs('imports.*')) aria-current="page" @endif>Impor data lama</a>
    <a class="dashboard-link" href="{{ route('profile.edit') }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif>Profil dan password</a>
    <form method="post" action="{{ route('logout') }}">
        @csrf
        <x-ui.button type="submit">Keluar</x-ui.button>
    </form>
</nav>
