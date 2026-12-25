<div>
    <header class="page-banner"><div><h1>Master data</h1><p>Kelola {{ match ($kind) { 'kategori' => 'kategori transaksi', 'akun' => 'sumber dana', 'metode' => 'metode pembayaran', 'pecahan' => 'kelompok pecahan' } }}.</p></div></header>
    <nav class="master-tabs" aria-label="Jenis master data">
        @foreach (['kategori' => 'Kategori', 'akun' => 'Sumber dana', 'metode' => 'Metode', 'pecahan' => 'Pecahan'] as $key => $label)
            <a href="{{ route('master.index', $key) }}" @if($kind === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    @if (session()->has('status')) <x-ui.flash :message="session('status')" /> @endif
    <section class="balance-card page-section" aria-labelledby="form-title">
        <h2 id="form-title">{{ $editingId ? 'Edit' : 'Tambah' }} {{ $kind }}</h2>
        <form wire:submit="save" class="account-form">
            @if ($kind === 'kategori')
                <x-ui.input name="form.code" label="Kode kategori" wire:model="form.code" required maxlength="20" />
                <div class="form-field"><label for="category-type">Jenis</label><select id="category-type" class="form-input" wire:model="form.type" required><option value="">Pilih jenis</option><option value="income">Pemasukan</option><option value="expense">Pengeluaran</option></select>@error('form.type')<x-ui.error :message="$message" />@enderror</div>
                <div class="form-field"><label for="report-group">Kelompok laporan</label><select id="report-group" class="form-input" wire:model="form.report_group" required><option value="">Pilih kelompok</option><option value="friday">Infaq Jumat</option><option value="activity">Infaq kegiatan</option><option value="qris">Infaq QRIS</option><option value="other_income">Pemasukan lain</option><option value="expense">Pengeluaran</option></select>@error('form.report_group')<x-ui.error :message="$message" />@enderror</div>
            @endif
            <x-ui.input name="form.name" label="Nama" wire:model="form.name" required maxlength="100" />
            @if ($kind === 'akun')
                <div class="form-field"><label for="account-type">Jenis akun</label><select id="account-type" class="form-input" wire:model="form.type" required><option value="">Pilih jenis</option><option value="cash">Kas</option><option value="bank">Rekening</option><option value="clearing">Clearing</option><option value="other">Lainnya</option></select>@error('form.type')<x-ui.error :message="$message" />@enderror</div>
                <x-ui.input name="form.bank_name" label="Nama bank (opsional)" wire:model="form.bank_name" maxlength="100" />
                <x-ui.input name="form.account_number" label="Nomor rekening (opsional)" wire:model="form.account_number" maxlength="100" autocomplete="off" />
            @endif
            @if ($kind === 'pecahan')
                <x-ui.input name="form.denominations_input" label="Nominal pecahan, pisahkan dengan koma" wire:model="form.denominations_input" required />
                <x-ui.input name="form.sort_order" label="Urutan" type="number" min="0" max="999" wire:model="form.sort_order" required />
            @endif
            @if ($editingId)
                <x-ui.input name="form.reason" label="Alasan perubahan" wire:model="form.reason" required maxlength="500" />
            @endif
            @error('status')<x-ui.error :message="$message" />@enderror
            <div class="form-actions"><x-ui.button type="submit">Simpan</x-ui.button><button type="button" class="ui-button secondary" wire:click="resetForm">Bersihkan</button><span wire:loading wire:target="save" role="status">Menyimpan…</span></div>
        </form>
    </section>
    <section class="page-section balance-card" aria-labelledby="list-title">
        <h2 id="list-title">Daftar {{ $kind }}</h2>
        <div class="form-field"><label for="status-reason">Alasan mengubah status</label><input id="status-reason" class="form-input" wire:model="statusReason" maxlength="500"><x-ui.error :message="$errors->first('reason')" /></div>
        <div class="master-filters">
            <label for="master-search">Cari nama atau kode</label>
            <input id="master-search" class="form-input" type="search" wire:model.live.debounce.300ms="search">
            <label for="master-filter">Status</label>
            <select id="master-filter" class="form-input" wire:model.live="filter"><option value="">Semua</option><option value="active">Aktif</option><option value="inactive">Nonaktif</option></select>
            @if ($kind === 'kategori')
                <label for="master-type">Jenis</label>
                <select id="master-type" class="form-input" wire:model.live="typeFilter"><option value="">Semua</option><option value="income">Pemasukan</option><option value="expense">Pengeluaran</option></select>
            @elseif ($kind === 'akun')
                <label for="master-type">Jenis akun</label>
                <select id="master-type" class="form-input" wire:model.live="typeFilter"><option value="">Semua</option><option value="cash">Kas</option><option value="bank">Rekening</option><option value="clearing">Clearing</option><option value="other">Lainnya</option></select>
            @endif
        </div>
        @if ($rows->isEmpty())
            <x-ui.empty-state title="Belum ada data">Coba ubah pencarian atau tambahkan master data.</x-ui.empty-state>
        @else
            <div class="table-scroll"><table class="data-table"><caption class="sr-only">Daftar master data</caption><thead><tr><th scope="col">Nama</th><th scope="col">Detail</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr></thead><tbody>
            @foreach ($rows as $row)
                <tr wire:key="master-{{ $kind }}-{{ $row->id }}">
                    <td>{{ $row->name }}</td>
                    <td>
                        @if ($kind === 'kategori') {{ $row->code }} · {{ $row->type }} · {{ $row->report_group }}
                        @elseif ($kind === 'akun') {{ $row->type }} @if($row->account_number) · •••• {{ substr($row->account_number, -4) }} @endif
                        @elseif ($kind === 'pecahan') {{ implode(', ', $row->denominations) }}
                        @endif
                    </td>
                    <td>{{ $row->is_active ? 'Aktif' : 'Nonaktif' }} @if($kind === 'kategori' && in_array($row->code, ['IN-03','IN-04'], true)) · Menunggu keputusan @endif</td>
                    <td><button type="button" wire:click="edit({{ $row->id }})">Edit</button> <button type="button" wire:click="toggle({{ $row->id }})" wire:confirm="Ubah status master data ini?">{{ $row->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></td>
                </tr>
            @endforeach
            </tbody></table></div>
            <x-ui.pagination :paginator="$rows" />
        @endif
    </section>
</div>
