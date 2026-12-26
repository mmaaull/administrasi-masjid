<div>
    <header class="page-banner"><div><h1>Rekap {{ match($mode) { 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan', default => 'Tahunan' } }}</h1><p>Pembukuan hidup dari transaksi aktif. Versi laporan Jumat dan pemeriksaan aktual ditampilkan dengan statusnya masing-masing.</p></div></header>
    <section class="balance-card page-section" aria-labelledby="report-filter-title">
        <h2 id="report-filter-title">Pilih periode</h2>
        <form wire:submit="applyFilters" class="account-form">
            @if ($mode === 'mingguan')
                <div class="form-field"><label for="report-week">Tanggal laporan Jumat (WIB)</label><select id="report-week" class="form-input" wire:model="reportId"><option value="">Pilih periode yang tersimpan</option>@foreach ($weeks as $week)<option value="{{ $week->id }}">{{ $week->report_date->format('d-m-Y') }}</option>@endforeach</select></div>
                @if ($weeks->isEmpty()) <p>Belum ada periode Jumat tersimpan. Draft dapat dibuat dari halaman <a href="{{ route('friday.drafts') }}">Perhitungan Jumat</a>.</p> @endif
            @else
                <div class="report-filters">
                    <x-ui.input name="year" label="Tahun kalender WIB" type="number" min="1900" max="2100" wire:model="year" required />
                    @if ($mode === 'bulanan') <div class="form-field"><label for="report-month">Bulan kalender WIB</label><select id="report-month" class="form-input" wire:model="month">@foreach (range(1, 12) as $number)<option value="{{ $number }}">{{ \Carbon\CarbonImmutable::create(2000, $number, 1)->locale('id')->translatedFormat('F') }}</option>@endforeach</select></div> @endif
                </div>
            @endif
            <div class="form-actions"><x-ui.button type="submit">Tampilkan rekap</x-ui.button><span wire:loading wire:target="applyFilters" role="status">Memuat…</span></div>
        </form>
        @if ($error) <p class="field-error" role="alert">{{ $error }}</p> @endif
    </section>
    @if ($summary)
        @php $exportParams = $mode === 'mingguan' ? ['report' => $summary['report']->id] : ['year' => $year, 'month' => $month]; @endphp
        <section class="balance-card page-section" aria-labelledby="report-export-title">
            <h2 id="report-export-title">Keluaran pembukuan hidup</h2>
            <p>Pratinjau, unduhan dan teks WhatsApp dibuat dari pembukuan hidup saat diminta. Pilih versi tersimpan di bawah untuk keluaran snapshot Jumat.</p>
            <div class="form-actions">
                <a class="ui-button secondary" href="{{ route('reports.export', ['mode' => $mode, 'format' => 'preview', ...$exportParams]) }}">Pratinjau dan salin WhatsApp</a>
                <a class="ui-button secondary" href="{{ route('reports.export', ['mode' => $mode, 'format' => 'xlsx', ...$exportParams]) }}">Unduh Excel</a>
                <a class="ui-button secondary" href="{{ route('reports.export', ['mode' => $mode, 'format' => 'pdf', ...$exportParams]) }}">Unduh PDF</a>
                <a class="ui-button secondary" href="{{ route('reports.export', ['mode' => $mode, 'format' => 'print', ...$exportParams]) }}">Cetak</a>
            </div>
        </section>
        <section class="balance-card page-section" aria-labelledby="report-summary-title">
            <h2 id="report-summary-title">Ringkasan pembukuan hidup</h2>
            <p>Interval UTC [{{ $summary['start_utc'] }}, {{ $summary['end_utc'] }}){{ $mode !== 'mingguan' ? ' · Kalender WIB '.$summary['calendar_start_wib'].' hingga sebelum '.$summary['calendar_end_exclusive_wib'] : ' · Batas draft/laporan Jumat yang tersimpan' }}.</p>
            <p>Jumlah transaksi aktif: {{ $summary['transaction_count'] }}. Transaksi batal dan transfer internal tidak dimasukkan ke arus masuk/keluar.</p>
            @if ($summary['book_error']) <div class="flash is-error" role="status">Saldo tulis belum dapat dihitung: {{ $summary['book_error'] }}. Arus masuk/keluar di bawah tetap berasal dari transaksi aktif dalam periode.</div> @endif
            <div class="table-scroll"><table class="data-table report-table"><thead><tr><th>Komponen</th><th>Nominal</th><th>Sumber</th></tr></thead><tbody>
                <tr><th scope="row">Saldo tulis awal</th><td>{{ $summary['book'] ? \App\Support\Rupiah::format($summary['book']['opening_book_balance']) : 'Belum tersedia' }}</td><td>Saldo dasar + ledger sebelum awal periode</td></tr>
                <tr><th scope="row">Pemasukan aktif</th><td>+{{ \App\Support\Rupiah::format($summary['total_income']) }}</td><td>Transaksi income sekali per transaksi</td></tr>
                <tr><th scope="row">Pengeluaran aktif</th><td>−{{ \App\Support\Rupiah::format($summary['total_expense']) }}</td><td>Nominal induk transaksi sekali, termasuk pembayaran gabungan</td></tr>
                <tr><th scope="row">Saldo tulis akhir</th><td>{{ $summary['book'] ? \App\Support\Rupiah::format($summary['book']['closing_book_balance']) : 'Belum tersedia' }}</td><td>Saldo awal + pemasukan − pengeluaran</td></tr>
            </tbody></table></div>
            <p>Ringkasan ini selalu mengikuti ledger aktif saat halaman dibuka. Koreksi transaksi lama dapat mengubahnya; versi final tersimpan tetap berupa snapshot.</p>
        </section>
        @if ($mode === 'mingguan')
            <section class="balance-card page-section" aria-labelledby="weekly-versions-title">
                <h2 id="weekly-versions-title">Versi Jumat {{ $summary['report']->report_date->format('d-m-Y') }}</h2>
                @if ($summary['final'])
                    @php $final = $summary['final']; @endphp
                    <div class="report-version"><strong>Final berlaku · versi {{ $final->version_number }}{{ $summary['report']->needs_revision ? ' · Perlu revisi' : '' }}</strong><p>Saldo tulis akhir tersimpan: {{ $final->closing_book_balance !== null ? \App\Support\Rupiah::format($final->closing_book_balance) : 'Belum tersedia' }}. Aktual diperiksa: {{ $final->actual_balance !== null ? \App\Support\Rupiah::format($final->actual_balance) : 'Belum tersedia' }}. Selisih: {{ $final->difference !== null ? \App\Support\Rupiah::format($final->difference) : 'Belum tersedia' }}.</p><p>Waktu pemeriksaan: {{ $final->counted_at ? $final->counted_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i').' WIB' : 'Belum tercatat' }}.</p><a href="{{ route('friday.drafts', ['inspect' => $final->id]) }}">Tinjau snapshot final</a> · <a href="{{ route('reports.export', ['mode' => 'mingguan', 'format' => 'preview', 'report' => $summary['report']->id, 'version' => $final->id]) }}">Keluaran versi final</a></div>
                @else <p>Belum ada versi final yang berlaku untuk periode ini.</p> @endif
                @if ($summary['draft'])
                    @php $draft = $summary['draft']; @endphp
                    <div class="report-version"><strong>Draft uji · versi {{ $draft->version_number }} · belum disetujui</strong><p>Saldo tulis tersimpan: {{ $draft->closing_book_balance !== null ? \App\Support\Rupiah::format($draft->closing_book_balance) : 'Belum tersedia' }}. Aktual diperiksa: {{ $draft->actual_balance !== null ? \App\Support\Rupiah::format($draft->actual_balance) : 'Belum tersedia' }}.</p><p>Waktu pemeriksaan: {{ $draft->counted_at ? $draft->counted_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i').' WIB' : 'Belum tercatat' }}.</p><a href="{{ route('friday.drafts', ['inspect' => $draft->id]) }}">Tinjau draft</a> · <a href="{{ route('reports.export', ['mode' => 'mingguan', 'format' => 'preview', 'report' => $summary['report']->id, 'version' => $draft->id]) }}">Keluaran draft</a></div>
                @else <p>Belum ada draft terbuka untuk periode ini.</p> @endif
            </section>
        @else
            <section class="balance-card page-section" aria-labelledby="report-inspection-title">
                <h2 id="report-inspection-title">Pemeriksaan aktual terakhir dalam periode</h2>
                @if ($summary['last_inspection'])
                    @php $inspection = $summary['last_inspection']; @endphp
                    <p>{{ $inspection->status === 'final' ? 'Final berlaku' : 'Draft uji · belum disetujui' }}{{ $inspection->status === 'final' && $inspection->report->needs_revision ? ' · Perlu revisi' : '' }} · Jumat {{ $inspection->report->report_date->format('d-m-Y') }} · diperiksa {{ $inspection->counted_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB.</p>
                    <p>Saldo aktual saat diperiksa: {{ \App\Support\Rupiah::format($inspection->actual_balance) }}. Selisih tersimpan: {{ \App\Support\Rupiah::format($inspection->difference) }}. Ini snapshot pemeriksaan, bukan saldo real-time.</p>
                    <a href="{{ route('friday.drafts', ['inspect' => $inspection->id]) }}">Tinjau versi pemeriksaan</a>
                @else <p>Belum tersedia pemeriksaan lengkap dalam periode kalender ini.</p> @endif
            </section>
        @endif
        <section class="balance-card page-section" aria-labelledby="report-category-title">
            <h2 id="report-category-title">Rincian per kategori</h2>
            @if ($summary['categories'] === []) <p class="empty-state">Tidak ada transaksi aktif dalam periode ini.</p>
            @else <div class="table-scroll"><table class="data-table report-table"><thead><tr><th>Jenis</th><th>Kategori saat ini</th><th>Kelompok saat transaksi</th><th>Nominal</th></tr></thead><tbody>
                @foreach ($summary['categories'] as $category)<tr><td>{{ $category['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran' }}</td><td>{{ $category['name'] }}</td><td>{{ match($category['report_group']) { 'friday' => 'Infaq Jumat', 'activity' => 'Infaq kegiatan', 'qris' => 'Infaq QRIS', 'other_income' => 'Pemasukan lain', 'expense' => 'Pengeluaran', default => $category['report_group'] } }}</td><td>{{ $category['type'] === 'income' ? '+' : '−' }}{{ \App\Support\Rupiah::format($category['amount']) }}</td></tr>@endforeach
            </tbody></table></div> @endif
        </section>
        <section class="balance-card page-section" aria-labelledby="report-account-title">
            <h2 id="report-account-title">Rincian per akun sumber atau tujuan</h2>
            <p>Pengeluaran gabungan dibagi menurut alokasi akun yang diisi; total pengeluaran pembukuan tetap memakai nominal transaksi induk sekali.</p>
            @if ($summary['accounts'] === []) <p class="empty-state">Tidak ada alokasi akun dalam periode ini.</p>
            @else <div class="table-scroll"><table class="data-table report-table"><thead><tr><th>Jenis</th><th>Akun saat ini</th><th>Nominal</th></tr></thead><tbody>
                @foreach ($summary['accounts'] as $account)<tr><td>{{ $account['type'] === 'income' ? 'Tujuan pemasukan' : 'Sumber pengeluaran' }}</td><td>{{ $account['name'] }}</td><td>{{ $account['type'] === 'income' ? '+' : '−' }}{{ \App\Support\Rupiah::format($account['amount']) }}</td></tr>@endforeach
            </tbody></table></div> @endif
        </section>
        <section class="balance-card page-section" aria-labelledby="report-detail-title">
            <h2 id="report-detail-title">Detail transaksi aktif</h2>
            @if ($details->isEmpty()) <p class="empty-state">Belum ada transaksi aktif dalam periode ini.</p>
            @else <div class="table-scroll"><table class="data-table report-table"><thead><tr><th>Waktu WIB</th><th>Jenis</th><th>Kategori</th><th>Judul</th><th>Akun</th><th>Nominal</th></tr></thead><tbody>
                @foreach ($details as $item)<tr><td>{{ $item->transaction_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }}</td><td>{{ $item->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}</td><td>{{ $item->category?->name ?? 'Kategori tidak tercatat' }}</td><td>{{ $item->title }}</td><td>@if ($item->type === 'income'){{ $item->destinationAccount?->name ?? 'Akun tidak tercatat' }}@elseif ($item->expenseAllocations->isNotEmpty()){{ $item->expenseAllocations->map(fn ($part) => ($part->fundAccount?->name ?? 'Akun tidak tercatat').' '.\App\Support\Rupiah::format($part->amount))->join(', ') }}@else{{ $item->sourceAccount?->name ?? 'Akun tidak tercatat' }}@endif</td><td>{{ $item->type === 'income' ? '+' : '−' }}{{ \App\Support\Rupiah::format($item->amount) }}</td></tr>@endforeach
            </tbody></table></div><x-ui.pagination :paginator="$details" /> @endif
        </section>
    @elseif ($mode === 'mingguan' && $weeks->isNotEmpty())
        <section class="balance-card page-section"><p>Pilih periode Jumat yang tersimpan untuk melihat rekap.</p></section>
    @endif
</div>
