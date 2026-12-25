<div>
    <header class="page-banner"><div><h1>Pengeluaran</h1><p>Catatan pembukuan aktif. Total sesuai filter, bukan saldo aktual yang diperiksa.</p></div></header>
    @if (session()->has('status')) <x-ui.flash :message="session('status')" /> @endif
    <section class="balance-card page-section" aria-labelledby="expense-form-title">
        <h2 id="expense-form-title">{{ $editingId ? 'Edit pengeluaran' : 'Tambah pengeluaran' }}</h2>
        <p>Untuk pembayaran gabungan, isi setiap sumber dan nominalnya. Jumlah seluruh sumber harus tepat sama dengan nominal pengeluaran.</p>
        <form wire:submit="save" class="account-form">
            <x-ui.input name="form.transaction_at" label="Tanggal dan waktu transaksi (WIB)" type="datetime-local" wire:model="form.transaction_at" required />
            <div class="form-field"><label for="expense-category">Kategori pengeluaran</label><select id="expense-category" class="form-input" wire:model="form.category_id" required><option value="">Pilih kategori</option>@foreach ($categories->where('is_active', true) as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select><x-ui.error :message="$errors->first('form.category_id')" /></div>
            <x-ui.input name="form.title" label="Keperluan" wire:model="form.title" required maxlength="255" />
            <x-ui.input name="form.amount" label="Nominal Rupiah (tanpa pemisah ribuan)" wire:model="form.amount" inputmode="decimal" required />
            <div class="form-field"><label for="expense-funding-mode">Sumber pembayaran</label><select id="expense-funding-mode" class="form-input" wire:model.live="form.funding_mode"><option value="single">Satu sumber</option><option value="split">Beberapa sumber</option></select><x-ui.error :message="$errors->first('form.funding_mode')" /></div>
            @if ($form['funding_mode'] === 'single')
                <div class="form-field"><label for="expense-source">Akun sumber</label><select id="expense-source" class="form-input" wire:model="form.source_account_id" required><option value="">Pilih akun</option>@foreach ($accounts as $account)<option value="{{ $account->id }}">{{ $account->name }}</option>@endforeach</select><x-ui.error :message="$errors->first('form.source_account_id')" /></div>
                <div class="form-field"><label for="expense-method">Metode pembayaran</label><select id="expense-method" class="form-input" wire:model="form.payment_method_id" required><option value="">Pilih metode</option>@foreach ($methods as $method)<option value="{{ $method->id }}">{{ $method->name }}</option>@endforeach</select><x-ui.error :message="$errors->first('form.payment_method_id')" /></div>
            @else
                <fieldset class="account-form"><legend>Alokasi sumber dana</legend>
                    @foreach ($form['allocations'] as $index => $allocation)
                        <div class="form-field" wire:key="allocation-{{ $index }}"><label for="expense-source-{{ $index }}">Sumber {{ $index + 1 }}</label><select id="expense-source-{{ $index }}" class="form-input" wire:model="form.allocations.{{ $index }}.fund_account_id" required><option value="">Pilih akun</option>@foreach ($accounts as $account)<option value="{{ $account->id }}">{{ $account->name }}</option>@endforeach</select><x-ui.error :message="$errors->first('form.allocations.'.$index.'.fund_account_id')" />
                        <x-ui.input :name="'form.allocations.'.$index.'.amount'" :label="'Nominal sumber '.($index + 1)" wire:model="form.allocations.{{ $index }}.amount" inputmode="decimal" required />
                        @if (count($form['allocations']) > 2) <button type="button" class="ui-button secondary" wire:click="removeAllocation({{ $index }})">Hapus sumber</button> @endif</div>
                    @endforeach
                    <x-ui.error :message="$errors->first('form.allocations')" />
                    <button type="button" class="ui-button secondary" wire:click="addAllocation">Tambah sumber</button>
                </fieldset>
            @endif
            <div class="form-field"><label for="expense-description">Keterangan (opsional)</label><textarea id="expense-description" class="form-input" wire:model="form.description" maxlength="5000"></textarea><x-ui.error :message="$errors->first('form.description')" /></div>
            @if ($editingId) <x-ui.input name="form.reason" label="Alasan koreksi" wire:model="form.reason" maxlength="500" required /> @endif
            @foreach (['token', 'status'] as $field) @error('form.'.$field)<x-ui.error :message="$message" />@enderror @endforeach
            <div class="form-actions"><x-ui.button type="submit">Simpan pengeluaran</x-ui.button><button class="ui-button secondary" type="button" wire:click="resetForm">Bersihkan</button><span wire:loading wire:target="save" role="status">Menyimpan…</span></div>
        </form>
    </section>
    @if ($detail)
        <section class="balance-card page-section" aria-labelledby="expense-detail-title">
            <h2 id="expense-detail-title">Detail {{ $detail->transaction_code }}</h2>
            <dl><dt>Status</dt><dd>{{ $detail->status === 'active' ? 'Aktif' : 'Dibatalkan' }}</dd><dt>Waktu WIB</dt><dd>{{ $detail->transaction_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }}</dd><dt>Kategori</dt><dd>{{ $detail->category?->name }}</dd><dt>Keperluan</dt><dd>{{ $detail->title }}</dd><dt>Nominal</dt><dd>−{{ \App\Support\Rupiah::format($detail->amount) }}</dd>
            @if ($detail->expenseAllocations->isEmpty())<dt>Sumber</dt><dd>{{ $detail->sourceAccount?->name }}</dd><dt>Metode</dt><dd>{{ $detail->paymentMethod?->name }}</dd>
            @else<dt>Alokasi sumber</dt><dd><ul>@foreach ($detail->expenseAllocations as $allocation)<li>{{ $allocation->fundAccount?->name }}: {{ \App\Support\Rupiah::format($allocation->amount) }}</li>@endforeach</ul></dd>@endif
            <dt>Keterangan</dt><dd>{{ $detail->description ?: '—' }}</dd>@if ($detail->status === 'cancelled')<dt>Alasan batal</dt><dd>{{ $detail->cancellation_reason }}</dd>@endif</dl>
            @if ($detail->status === 'active')
                <button class="ui-button secondary" type="button" wire:click="edit({{ $detail->id }})">Edit</button>
                <form wire:submit="cancel" class="account-form" onsubmit="return confirm('Batalkan pengeluaran ini?')"><x-ui.input name="cancelReason" label="Alasan pembatalan" wire:model="cancelReason" required maxlength="500" /><x-ui.button type="submit">Batalkan pengeluaran</x-ui.button></form>
            @endif
        </section>
    @endif
    <section class="balance-card page-section" aria-labelledby="expense-list-title">
        <h2 id="expense-list-title">Daftar pengeluaran</h2>
        <div class="master-filters">
            <div class="form-field"><label for="expense-search">Cari keperluan atau kode</label><input id="expense-search" class="form-input" type="search" wire:model.live.debounce.300ms="search"></div>
            <div class="form-field"><label for="expense-from">Dari tanggal WIB</label><input id="expense-from" class="form-input" type="date" wire:model.live="from"></div>
            <div class="form-field"><label for="expense-until">Sampai tanggal WIB</label><input id="expense-until" class="form-input" type="date" wire:model.live="until"></div>
            <div class="form-field"><label for="expense-category-filter">Kategori</label><select id="expense-category-filter" class="form-input" wire:model.live="categoryFilter"><option value="">Semua</option>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></div>
            <div class="form-field"><label for="expense-status-filter">Status</label><select id="expense-status-filter" class="form-input" wire:model.live="statusFilter"><option value="active">Aktif</option><option value="cancelled">Dibatalkan</option><option value="all">Semua</option></select></div>
        </div>
        <p><strong>Total pengeluaran aktif sesuai filter: {{ \App\Support\Rupiah::format($total) }}</strong></p>
        @if ($rows->isEmpty()) <p>Belum ada pengeluaran untuk filter ini.</p> @else
            <div class="table-scroll"><table><thead><tr><th>Waktu WIB</th><th>Kode</th><th>Keperluan</th><th>Kategori</th><th>Sumber</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
            @foreach ($rows as $row)<tr wire:key="expense-{{ $row->id }}"><td>{{ $row->transaction_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }}</td><td>{{ $row->transaction_code }}</td><td>{{ $row->title }}</td><td>{{ $row->category?->name }}</td><td>{{ $row->expenseAllocations->isEmpty() ? $row->sourceAccount?->name : $row->expenseAllocations->count().' sumber' }}</td><td>−{{ \App\Support\Rupiah::format($row->amount) }}</td><td>{{ $row->status === 'active' ? 'Aktif' : 'Dibatalkan' }}</td><td><button class="ui-button secondary" type="button" wire:click="detail({{ $row->id }})">Detail</button></td></tr>@endforeach
            </tbody></table></div><x-ui.pagination :paginator="$rows" />
        @endif
    </section>
</div>
