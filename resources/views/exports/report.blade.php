<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $data['kind'] === 'history' ? 'Riwayat transaksi' : 'Laporan '.ucfirst($data['mode']) }} · {{ $data['period'] }}</title>
    @unless($isPdf) @vite(['resources/css/app.css', 'resources/js/app.js']) @endunless
    <style>
        @page { margin: 20mm 15mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #1b2e28; margin: 0 auto; max-width: 1050px; padding: 18px; font-size: 11px; line-height: 1.5; }
        h1 { font-size: 21px; margin: 0; } h2 { font-size: 14px; margin: 20px 0 5px; }
        p { margin: 4px 0; } .muted { color: #46594f; } .status { padding: 8px; background: #eef4ee; border-left: 4px solid #23694f; }
        table { width: 100%; border-collapse: collapse; margin: 8px 0 18px; }
        th, td { padding: 6px 7px; border-bottom: 1px solid #d7e2db; text-align: left; vertical-align: top; }
        thead th { background: #e8f0e9; } .amount { white-space: nowrap; font-variant-numeric: tabular-nums; }
        .toolbar { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 20px; }
        .toolbar a, .toolbar button { border: 1px solid #23694f; color: #174b38; background: white; border-radius: 5px; padding: 8px 11px; cursor: pointer; text-decoration: none; font: inherit; }
        textarea { display: block; width: 100%; min-height: 250px; padding: 8px; }
        .table-wrap { overflow-x: auto; } .copy-box { margin-top: 20px; }
        @media print { .toolbar, .copy-box { display: none !important; } body { padding: 0; } }
    </style>
</head>
<body>
    @unless($isPdf)
        @php
            $routeName = $data['kind'] === 'history' ? 'transactions.export' : 'reports.export';
            $routeBase = $data['kind'] === 'history' ? [] : ['mode' => $data['mode']];
            $query = request()->query();
        @endphp
        <nav class="toolbar" aria-label="Keluaran laporan">
            <a href="{{ $data['kind'] === 'history' ? route('transactions.history') : route('reports.index', $data['mode']) }}">Kembali ke rekap</a>
            <a href="{{ route($routeName, [...$routeBase, 'format' => 'xlsx', ...$query]) }}">Unduh Excel</a>
            <a href="{{ route($routeName, [...$routeBase, 'format' => 'pdf', ...$query]) }}">Unduh PDF</a>
            <a href="{{ route($routeName, [...$routeBase, 'format' => 'print', ...$query]) }}">Format cetak</a>
            <button type="button" data-print-report>Cetak</button>
            <a href="#teks-whatsapp">Salin teks WhatsApp</a>
        </nav>
    @endunless

    <header>
        <h1>{{ $data['mosque']['name'] }}</h1>
        @if($data['mosque']['address']) <p>{{ $data['mosque']['address'] }}</p> @endif
        <p><strong>{{ $data['kind'] === 'history' ? 'Riwayat transaksi' : 'Laporan '.ucfirst($data['mode']) }}</strong> · {{ $data['period'] }}</p>
        <p class="status">{{ $data['status'] }}{{ $data['version'] !== null ? ' · Versi '.$data['version'] : '' }}. Salinan dibuat {{ $data['generated_at']->format('d-m-Y H:i') }} WIB.</p>
        @if($data['start_utc']) <p class="muted">Batas sumber UTC [{{ $data['start_utc'] }}, {{ $data['end_utc'] }}). Pembukuan hidup dapat berubah setelah file dibuat.</p> @endif
    </header>

    <h2>Ringkasan pembukuan</h2>
    @if($data['book_error']) <p class="status">Saldo tulis belum tersedia: {{ $data['book_error'] }}</p> @endif
    <table><thead><tr><th>Komponen</th><th>Nominal (IDR)</th></tr></thead><tbody>
        @if($data['kind'] === 'report')
            @foreach(['opening_book_balance' => 'Saldo tulis sebelumnya', 'friday_income' => 'Infaq Jumat', 'activity_income' => 'Infaq kegiatan', 'qris_income' => 'Infaq QRIS', 'total_infaq' => 'Infaq tulis', 'other_income' => 'Pemasukan lain'] as $field => $label)
                <tr><th scope="row">{{ $label }}</th><td class="amount">{{ isset($data['book'][$field]) ? \App\Support\Rupiah::format($data['book'][$field]) : 'Belum tersedia' }}</td></tr>
            @endforeach
        @endif
        <tr><th scope="row">Total pemasukan aktif{{ $data['version'] !== null ? ' tersimpan' : '' }}</th><td class="amount">+{{ $data['income'] === null ? 'Belum tersedia' : \App\Support\Rupiah::format($data['income']) }}</td></tr>
        <tr><th scope="row">Total pengeluaran aktif{{ $data['version'] !== null ? ' tersimpan' : '' }}</th><td class="amount">−{{ $data['expense'] === null ? 'Belum tersedia' : \App\Support\Rupiah::format($data['expense']) }}</td></tr>
        @if($data['kind'] === 'report') <tr><th scope="row">Saldo tulis sekarang</th><td class="amount">{{ isset($data['book']['closing_book_balance']) ? \App\Support\Rupiah::format($data['book']['closing_book_balance']) : 'Belum tersedia' }}</td></tr> @endif
    </tbody></table>

    @if($data['kind'] === 'report')
        <h2>Pemeriksaan aktual {{ $data['inspection'] ? 'terakhir' : '' }}</h2>
        @if($data['inspection'])
            <p>Waktu pemeriksaan: {{ $data['inspection']->counted_at ? $data['inspection']->counted_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i').' WIB' : 'Belum tersedia' }}. Nilai ini snapshot, bukan saldo real-time.</p>
        @else <p>Belum ada pemeriksaan aktual lengkap untuk keluaran ini.</p> @endif
        <table><thead><tr><th>Komponen</th><th>Nominal (IDR)</th></tr></thead><tbody>
            @foreach($data['cash'] as $cash)<tr><th scope="row">Cash {{ $cash['name'] }}</th><td class="amount">{{ \App\Support\Rupiah::format($cash['amount']) }}</td></tr>@endforeach
            @foreach(['outside_cash' => 'Uang luar', 'total_cash' => 'Total cash', 'total_bank_balance' => 'Total rekening disesuaikan', 'actual_balance' => 'Saldo aktual', 'difference' => 'Selisih aktual − tulis'] as $field => $label)
                <tr><th scope="row">{{ $label }}</th><td class="amount">{{ $data['inspection']?->{$field} !== null ? \App\Support\Rupiah::format($data['inspection']->{$field}) : 'Belum tersedia' }}</td></tr>
            @endforeach
        </tbody></table>
        @if($data['banks'] !== [])
            <h2>Rekening dan penyesuaian</h2>
            <table><thead><tr><th>Rekening</th><th>Saldo diperiksa</th><th>Penyesuaian</th><th>Disesuaikan</th></tr></thead><tbody>
                @foreach($data['banks'] as $bank)<tr><td>{{ $bank['name'] }}</td><td class="amount">{{ $bank['recorded'] === null ? 'Belum tersedia' : \App\Support\Rupiah::format($bank['recorded']) }}</td><td>@forelse($bank['adjustments'] as $adjustment){{ $adjustment['type'] === 'addition' ? '+' : '−' }}{{ \App\Support\Rupiah::format($adjustment['amount']) }} · {{ $adjustment['reason'] }}<br>@empty Tidak ada @endforelse</td><td class="amount">{{ $bank['adjusted'] === null ? 'Belum tersedia' : \App\Support\Rupiah::format($bank['adjusted']) }}</td></tr>@endforeach
            </tbody></table>
        @endif
        <h2>Riwayat plus/minus final</h2>
        @if($data['differences'] === []) <p>Belum tersedia.</p>
        @else <table><thead><tr><th>Jumat</th><th>Selisih</th><th>Status</th></tr></thead><tbody>@foreach($data['differences'] as $difference)<tr><td>{{ $difference['date'] }}</td><td class="amount">{{ \App\Support\Rupiah::format($difference['amount']) }}</td><td>{{ $difference['status'] }}</td></tr>@endforeach</tbody></table> @endif
    @endif

    <h2>{{ $data['version'] !== null ? 'Rincian transaksi tersimpan' : 'Rincian transaksi' }}</h2>
    @if($data['rows'] === []) <p>Belum ada transaksi untuk keluaran ini.</p>
    @else <div class="table-wrap"><table><thead><tr><th>Waktu WIB</th><th>Kode/ID</th><th>Jenis</th><th>Kategori</th><th>Judul</th><th>Nominal</th><th>Status</th></tr></thead><tbody>
        @foreach($data['rows'] as $row)<tr><td>{{ $row['date'] }}</td><td>{{ $row['code'] }}</td><td>{{ $row['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran' }}</td><td>{{ $row['category'] }}</td><td>{{ $row['title'] }}</td><td class="amount">{{ $row['type'] === 'income' ? '+' : '−' }}{{ \App\Support\Rupiah::format($row['amount']) }}</td><td>{{ $row['status'] }}</td></tr>@endforeach
    </tbody></table></div> @endif

    @unless($isPdf)
        <section class="copy-box" id="teks-whatsapp" aria-labelledby="whatsapp-heading">
            <h2 id="whatsapp-heading">Teks untuk WhatsApp</h2>
            <p>Salin secara manual. Tombol ini tidak mengirim pesan.</p>
            <textarea id="whatsapp-report" readonly aria-label="Teks laporan WhatsApp">{{ $whatsapp }}</textarea>
            <button type="button" data-copy-report="whatsapp-report">Salin teks</button>
            <span id="copy-status" role="status" aria-live="polite"></span>
        </section>
    @endunless
</body>
</html>
