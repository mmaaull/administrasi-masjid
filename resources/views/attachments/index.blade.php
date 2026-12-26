<x-admin.layout title="Bukti Transaksi">
    <header class="page-banner"><div><h1>Bukti transaksi</h1><p>{{ $transaction->transaction_code }} · {{ $transaction->title }}</p></div></header>
    <section class="balance-card page-section">
        <h2>Unggah bukti privat</h2>
        <p>PDF, PNG atau JPEG, maksimal 5 MB. Bukti disimpan di penyimpanan privat dan hanya dapat diunduh oleh administrator aktif. Bukti tidak mengubah pembukuan.</p>
        <form action="{{ route('attachments.store', $transaction) }}" method="post" enctype="multipart/form-data" class="account-form">@csrf
            <x-ui.input name="file" type="file" label="Pilih file bukti" accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg" required />
            <button class="ui-button" type="submit">Unggah bukti</button>
        </form>
    </section>
    <section class="balance-card page-section">
        <h2>Daftar bukti</h2>
        @if($attachments->isEmpty()) <p class="empty-state">Belum ada bukti untuk transaksi ini.</p>
        @else <div class="table-scroll"><table class="data-table"><thead><tr><th>Nama file</th><th>Jenis</th><th>Ukuran</th><th>Waktu</th><th>Aksi</th></tr></thead><tbody>
            @foreach($attachments as $attachment)<tr><td>{{ $attachment->file_name }}</td><td>{{ $attachment->mime_type }}</td><td>{{ number_format($attachment->file_size, 0, ',', '.') }} byte</td><td>{{ $attachment->created_at?->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }}</td><td><a class="ui-button secondary" href="{{ route('attachments.download', [$transaction, $attachment]) }}">Unduh</a></td></tr>@endforeach
        </tbody></table></div> @endif
    </section>
    <p><a href="{{ route('transactions.history') }}">Kembali ke riwayat transaksi</a></p>
</x-admin.layout>
