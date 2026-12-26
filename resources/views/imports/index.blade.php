<x-admin.layout title="Impor Data Lama">
    <header class="page-banner"><div><h1>Impor data lama</h1><p>Pratinjau CSV dahulu; tidak ada data ditulis sebelum konfirmasi.</p></div></header>
    <section class="balance-card page-section">
        <h2>Siapkan file</h2>
        <p>Unduh <a href="{{ route('imports.template', 'transactions') }}">template transaksi CSV</a> atau <a href="{{ route('imports.template', 'differences') }}">template selisih CSV</a>. Gunakan UTF-8, maksimal 2 MB dan 500 baris. Nominal memakai titik desimal tanpa simbol Rupiah. Waktu transaksi memakai WIB <code>YYYY-MM-DDTHH:MM</code>. Kolom <code>source_id</code> harus stabil dari sumber lama untuk mencegah duplikasi.</p>
        <p>Impor transaksi menggunakan kategori dan akun yang sudah aktif; transaksi akan memengaruhi ledger hidup dan mengikuti validasi transaksi yang berlaku. Data selisih lama bersifat historis parsial dan tidak mengubah saldo atau membuat transaksi. Tanggal non-Jumat, termasuk 23 Juli 2026, memerlukan verifikasi sumber; tanggal tidak dikoreksi otomatis.</p>
        @unless($legacyReady) <p role="status">Migration riwayat historis belum diterapkan; impor selisih belum tersedia pada database ini.</p> @endunless
        <form action="{{ route('imports.preview') }}" method="post" enctype="multipart/form-data" class="account-form">@csrf
            <div class="form-field"><label for="import-mode">Jenis data</label><select id="import-mode" name="mode" class="form-input" required><option value="transactions">Transaksi lama</option><option value="differences" @disabled(! $legacyReady)>Riwayat plus/minus lama</option></select></div>
            <x-ui.input name="file" type="file" label="File CSV sumber" accept=".csv,text/csv" required />
            <button class="ui-button" type="submit">Periksa pratinjau</button>
        </form>
    </section>
    <section class="balance-card page-section">
        <h2>Referensi mapping transaksi aktif</h2>
        <p>Kategori: @forelse($categories as $category)<code>{{ $category->code }}</code> {{ $category->name }} ({{ $category->type }}){{ ! $loop->last ? '; ' : '' }}@empty Belum ada kategori aktif. @endforelse</p>
        <p>Akun: @forelse($accounts as $account)<code>{{ $account->id }}</code> {{ $account->name }} ({{ $account->type }}){{ ! $loop->last ? '; ' : '' }}@empty Belum ada akun aktif. @endforelse</p>
        <p>Metode: @forelse($methods as $method)<code>{{ $method->id }}</code> {{ $method->name }}{{ ! $loop->last ? '; ' : '' }}@empty Belum ada metode aktif. @endforelse</p>
    </section>
    @if($preview)
        <section class="balance-card page-section" aria-labelledby="import-preview-title">
            <h2 id="import-preview-title">Pratinjau {{ $preview['mode'] === 'transactions' ? 'transaksi' : 'selisih' }}</h2>
            <p>{{ $preview['new'] }} baris baru, {{ $preview['duplicate'] }} duplikat, {{ count($preview['errors']) }} kesalahan. SHA-256 file: <code>{{ $preview['digest'] }}</code></p>
            @if($preview['errors'] !== []) <ul role="alert">@foreach($preview['errors'] as $error)<li>{{ $error }}</li>@endforeach</ul> @endif
            @if($preview['rows'] !== []) <div class="table-scroll"><table class="data-table"><thead><tr><th>Baris</th><th>Isi ringkas</th><th>Status</th></tr></thead><tbody>@foreach($preview['rows'] as $row)<tr><td>{{ $row['line'] }}</td><td>{{ $row['label'] }}</td><td>{{ $row['state'] === 'duplicate' ? 'Sudah ada, dilewati' : 'Baru' }}</td></tr>@endforeach</tbody></table></div> @endif
            @if($preview['errors'] === [] && $preview['rows'] !== [])
                <p>Untuk menyimpan, pilih ulang file CSV yang sama. Server memeriksa hash dan seluruh baris sekali lagi. Pratinjau berlaku 15 menit.</p>
                <form action="{{ route('imports.commit') }}" method="post" enctype="multipart/form-data" class="account-form">@csrf
                    <input type="hidden" name="mode" value="{{ $preview['mode'] }}">
                    <x-ui.input name="file" type="file" label="Pilih ulang file CSV yang sama" accept=".csv,text/csv" required />
                    <x-ui.input name="confirmation" label="Ketik IMPOR DATA" autocomplete="off" required />
                    <button class="ui-button" type="submit">Konfirmasi dan impor</button>
                </form>
            @endif
        </section>
    @endif
</x-admin.layout>
