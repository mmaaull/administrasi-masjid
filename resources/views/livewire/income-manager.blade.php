<div>
    <header class="page-banner"><div><h1>Pemasukan</h1><p>Catatan pembukuan aktif. Total di bawah mengikuti filter dan tidak menunjukkan saldo aktual.</p></div></header>
    @if (session()->has('status')) <x-ui.flash :message="session('status')" /> @endif
    <section class="balance-card page-section" aria-labelledby="income-form-title">
        <h2 id="income-form-title">{{ $editingId ? 'Edit pemasukan' : 'Tambah pemasukan' }}</h2>
        <p>QRIS dan peminjaman masjid menunggu penetapan aturan pengakuan. Gunakan satu penerimaan untuk satu transaksi.</p>
        <form wire:submit="save" class="account-form">
            <x-ui.input name="form.transaction_at" label="Tanggal dan waktu transaksi (WIB)" type="datetime-local" wire:model="form.transaction_at" required />
            <div class="form-field"><label for="income-category">Kategori pemasukan</label><select id="income-category" class="form-input" wire:model="form.category_id" required><option value="">Pilih kategori</option>@foreach ($categories->where('is_active', true)->reject(fn ($category) => in_array($category->code, ['IN-03', 'IN-04']) || $category->report_group === 'qris') as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select><x-ui.error :message="$errors->first('form.category_id')" /></div>
            <x-ui.input name="form.title" label="Judul penerimaan" wire:model="form.title" required maxlength="255" />
            <x-ui.input name="form.amount" label="Nominal Rupiah (tanpa pemisah ribuan)" wire:model="form.amount" inputmode="decimal" required />
            <div class="form-field"><label for="income-account">Tujuan dana</label><select id="income-account" class="form-input" wire:model="form.destination_account_id" required><option value="">Pilih akun</option>@foreach ($accounts as $account)<option value="{{ $account->id }}">{{ $account->name }}</option>@endforeach</select><x-ui.error :message="$errors->first('form.destination_account_id')" /></div>
            <div class="form-field"><label for="income-method">Metode pembayaran</label><select id="income-method" class="form-input" wire:model="form.payment_method_id" required><option value="">Pilih metode</option>@foreach ($methods as $method)<option value="{{ $method->id }}">{{ $method->name }}</option>@endforeach</select><x-ui.error :message="$errors->first('form.payment_method_id')" /></div>
            <div class="form-field"><label for="income-description">Keterangan (opsional)</label><textarea id="income-description" class="form-input" wire:model="form.description" maxlength="5000"></textarea><x-ui.error :message="$errors->first('form.description')" /></div>
            @if ($editingId) <x-ui.input name="form.reason" label="Alasan koreksi" wire:model="form.reason" maxlength="500" required /> @endif
            @foreach (['token', 'status'] as $field) @error('form.'.$field)<x-ui.error :message="$message" />@enderror @endforeach
            <div class="form-actions"><x-ui.button type="submit">Simpan pemasukan</x-ui.button><button class="ui-button secondary" type="button" wire:click="resetForm">Bersihkan</button><span wire:loading wire:target="save" role="status">Menyimpan…</span></div>
        </form>
    </section>
    @if ($detail)
        <section class="balance-card page-section" aria-labelledby="income-detail-title">
            <h2 id="income-detail-title">Detail {{ $detail->transaction_code }}</h2>
            <dl><dt>Status</dt><dd>{{ $detail->status === 'active' ? 'Aktif' : 'Dibatalkan' }}</dd><dt>Waktu WIB</dt><dd>{{ $detail->transaction_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }}</dd><dt>Kategori</dt><dd>{{ $detail->category?->name }}</dd><dt>Judul</dt><dd>{{ $detail->title }}</dd><dt>Nominal</dt><dd>+{{ \App\Support\Rupiah::format($detail->amount) }}</dd><dt>Tujuan</dt><dd>{{ $detail->destinationAccount?->name }}</dd><dt>Metode</dt><dd>{{ $detail->paymentMethod?->name }}</dd><dt>Keterangan</dt><dd>{{ $detail->description ?: '—' }}</dd>@if ($detail->status === 'cancelled')<dt>Alasan batal</dt><dd>{{ $detail->cancellation_reason }}</dd>@endif</dl>
            @if ($detail->status === 'active')
                <button class="ui-button secondary" type="button" wire:click="edit({{ $detail->id }})">Edit</button>
                <form wire:submit="cancel" class="account-form" onsubmit="return confirm('Batalkan pemasukan ini?')"><x-ui.input name="cancelReason" label="Alasan pembatalan" wire:model="cancelReason" required maxlength="500" /><x-ui.button type="submit">Batalkan pemasukan</x-ui.button></form>
            @endif
        </section>
    @endif
    <section class="balance-card page-section" aria-labelledby="income-list-title">
        <h2 id="income-list-title">Daftar pemasukan</h2>
        <div class="master-filters">
            <div class="form-field"><label for="income-search">Cari judul atau kode</label><input id="income-search" class="form-input" type="search" wire:model.live.debounce.300ms="search"></div>
            <div class="form-field"><label for="income-from">Dari tanggal WIB</label><input id="income-from" class="form-input" type="date" wire:model.live="from"></div>
            <div class="form-field"><label for="income-until">Sampai tanggal WIB</label><input id="income-until" class="form-input" type="date" wire:model.live="until"></div>
            <div class="form-field"><label for="income-category-filter">Kategori</label><select id="income-category-filter" class="form-input" wire:model.live="categoryFilter"><option value="">Semua</option>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></div>
            <div class="form-field"><label for="income-status-filter">Status</label><select id="income-status-filter" class="form-input" wire:model.live="statusFilter"><option value="active">Aktif</option><option value="cancelled">Dibatalkan</option><option value="all">Semua</option></select></div>
        </div>
        <p><strong>Total pemasukan aktif sesuai filter: {{ \App\Support\Rupiah::format($total) }}</strong></p>
        @if ($rows->isEmpty()) <p>Belum ada pemasukan untuk filter ini.</p> @else
            <div class="table-scroll"><table><thead><tr><th>Waktu WIB</th><th>Kode</th><th>Judul</th><th>Kategori</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
            @foreach ($rows as $row)<tr wire:key="income-{{ $row->id }}"><td>{{ $row->transaction_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }}</td><td>{{ $row->transaction_code }}</td><td>{{ $row->title }}</td><td>{{ $row->category?->name }}</td><td>+{{ \App\Support\Rupiah::format($row->amount) }}</td><td>{{ $row->status === 'active' ? 'Aktif' : 'Dibatalkan' }}</td><td><button class="ui-button secondary" type="button" wire:click="detail({{ $row->id }})">Detail</button></td></tr>@endforeach
            </tbody></table></div><x-ui.pagination :paginator="$rows" />
        @endif
    </section>
</div>
