<div>
    <header class="page-banner"><div><h1>Riwayat transaksi</h1><p>Data pembukuan hidup. Transaksi batal tetap terlihat dan tidak masuk total aktif.</p></div></header>
    <section class="balance-card page-section" aria-labelledby="history-filter-title">
        <h2 id="history-filter-title">Cari dan filter</h2>
        <div class="master-filters">
            <div class="form-field"><label for="history-search">Judul atau kode</label><input id="history-search" class="form-input" type="search" wire:model.live.debounce.300ms="search"></div>
            <div class="form-field"><label for="history-type">Jenis</label><select id="history-type" class="form-input" wire:model.live="typeFilter"><option value="all">Semua</option><option value="income">Pemasukan</option><option value="expense">Pengeluaran</option></select></div>
            <div class="form-field"><label for="history-category">Kategori</label><select id="history-category" class="form-input" wire:model.live="categoryFilter"><option value="">Semua</option>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></div>
            <div class="form-field"><label for="history-account">Akun sumber/tujuan</label><select id="history-account" class="form-input" wire:model.live="accountFilter"><option value="">Semua</option>@foreach ($accounts as $account)<option value="{{ $account->id }}">{{ $account->name }}</option>@endforeach</select></div>
            <div class="form-field"><label for="history-from">Dari tanggal WIB</label><input id="history-from" class="form-input" type="date" wire:model.live="from"></div>
            <div class="form-field"><label for="history-until">Sampai tanggal WIB</label><input id="history-until" class="form-input" type="date" wire:model.live="until"></div>
            <div class="form-field"><label for="history-status">Status</label><select id="history-status" class="form-input" wire:model.live="statusFilter"><option value="all">Semua</option><option value="active">Aktif</option><option value="cancelled">Dibatalkan</option></select></div>
        </div>
        <p><strong>Total masuk aktif: +{{ \App\Support\Rupiah::format($incomeTotal) }}</strong></p>
        <p><strong>Total keluar aktif: −{{ \App\Support\Rupiah::format($expenseTotal) }}</strong></p>
        @php $exportFilters = ['search' => $search, 'type' => $typeFilter, 'status' => $statusFilter, 'category' => $categoryFilter, 'account' => $accountFilter, 'from' => $from, 'until' => $until]; @endphp
        <div class="form-actions">
            <a class="ui-button secondary" href="{{ route('transactions.export', ['format' => 'preview', ...$exportFilters]) }}">Pratinjau unduhan sesuai filter</a>
            <a class="ui-button secondary" href="{{ route('transactions.export', ['format' => 'xlsx', ...$exportFilters]) }}">Unduh Excel sesuai filter</a>
            <a class="ui-button secondary" href="{{ route('transactions.export', ['format' => 'pdf', ...$exportFilters]) }}">Unduh PDF sesuai filter</a>
        </div>
    </section>
    @if ($detail)
        <section class="balance-card page-section" aria-labelledby="history-detail-title">
            <h2 id="history-detail-title">Detail {{ $detail->transaction_code }}</h2>
            <dl class="history-detail"><dt>Jenis</dt><dd>{{ $detail->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}</dd><dt>Status</dt><dd>{{ $detail->status === 'active' ? 'Aktif' : 'Dibatalkan' }}</dd><dt>Waktu WIB</dt><dd>{{ $detail->transaction_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }}</dd><dt>Kategori</dt><dd>{{ $detail->category?->name }}</dd><dt>Kelompok laporan saat dicatat</dt><dd>{{ $detail->report_group }}</dd><dt>Judul</dt><dd>{{ $detail->title }}</dd><dt>Nominal</dt><dd>{{ $detail->type === 'income' ? '+' : '−' }}{{ \App\Support\Rupiah::format($detail->amount) }}</dd>
            @if ($detail->type === 'income')<dt>Tujuan</dt><dd>{{ $detail->destinationAccount?->name }}</dd>
            @elseif ($detail->expenseAllocations->isNotEmpty())<dt>Alokasi sumber</dt><dd><ul>@foreach ($detail->expenseAllocations as $allocation)<li>{{ $allocation->fundAccount?->name }}: {{ \App\Support\Rupiah::format($allocation->amount) }}</li>@endforeach</ul></dd>
            @else<dt>Sumber</dt><dd>{{ $detail->sourceAccount?->name }}</dd>@endif
            <dt>Metode</dt><dd>{{ $detail->paymentMethod?->name ?: 'Tidak ada metode tunggal' }}</dd><dt>Keterangan</dt><dd>{{ $detail->description ?: '—' }}</dd>@if ($detail->status === 'cancelled')<dt>Alasan batal</dt><dd>{{ $detail->cancellation_reason }}</dd>@endif</dl>
            @if(\Illuminate\Support\Facades\Schema::hasTable('transaction_attachments')) <a class="ui-button secondary" href="{{ route('attachments.index', $detail) }}">Bukti transaksi ({{ $detail->attachments()->count() }})</a> @endif
            @if ($detail->status === 'active' && ($detail->type === 'income' || $detail->expenseAllocations->isEmpty())) <a class="ui-button secondary" href="{{ route($detail->type === 'income' ? 'income.index' : 'expense.index', ['edit' => $detail->id]) }}">Edit transaksi</a> @endif
        </section>
    @endif
    <section class="balance-card page-section" aria-labelledby="history-list-title">
        <h2 id="history-list-title">Daftar transaksi</h2>
        @if ($rows->isEmpty()) <p>Belum ada transaksi untuk filter ini.</p> @else
            <div class="table-scroll"><table class="data-table"><thead><tr><th>Waktu WIB</th><th>Kode</th><th>Jenis</th><th>Judul</th><th>Kategori</th><th>Akun</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
                @foreach ($rows as $row)<tr wire:key="history-{{ $row->id }}"><td>{{ $row->transaction_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }}</td><td>{{ $row->transaction_code }}</td><td>{{ $row->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}</td><td>{{ $row->title }}</td><td>{{ $row->category?->name }}</td><td>{{ $row->type === 'income' ? $row->destinationAccount?->name : ($row->expenseAllocations->isNotEmpty() ? $row->expenseAllocations->count().' sumber' : $row->sourceAccount?->name) }}</td><td>{{ $row->type === 'income' ? '+' : '−' }}{{ \App\Support\Rupiah::format($row->amount) }}</td><td>{{ $row->status === 'active' ? 'Aktif' : 'Dibatalkan' }}</td><td><button class="ui-button secondary" type="button" wire:click="detail({{ $row->id }})">Detail</button></td></tr>@endforeach
            </tbody></table></div><x-ui.pagination :paginator="$rows" />
        @endif
    </section>
</div>

