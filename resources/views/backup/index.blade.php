<x-admin.layout title="Backup dan Restore">
    <header class="page-banner"><div><h1>Backup dan Restore</h1><p>Arsip database privat untuk pemulihan terkontrol.</p></div></header>

    <section class="balance-card page-section" aria-labelledby="backup-status"><h2 id="backup-status">Kesiapan backup</h2>
        <p role="status">{{ $readiness['message'] }}</p>
        <p>Direktori backup harus berada di luar project dan tidak tersedia melalui web. Lokasi, retensi, jadwal dan prosedur restore produksi menunggu keputusan T-06/T-08.</p>
        <p><strong>Restore database aplikasi dinonaktifkan.</strong> Pemeriksaan arsip hanya memvalidasi format dan checksum, tidak mengubah data.</p>
    </section>
    <section class="balance-card page-section" aria-labelledby="automation-status"><h2 id="automation-status">Otomasi opsional</h2>
        <p>Backup otomatis: {{ config('optional_automation.backup_approved') && app(\App\Services\OptionalAutomationService::class)->validTime(config('optional_automation.backup_time_wib')) ? 'jadwal konfigurasi '.config('optional_automation.backup_time_wib').' WIB' : 'nonaktif; jadwal dan retensi T-08 belum disetujui' }}.</p>
        <p>Pengingat Jumat internal: {{ config('optional_automation.reminder_approved') && app(\App\Services\OptionalAutomationService::class)->validTime(config('optional_automation.reminder_time_wib')) ? 'jadwal konfigurasi '.config('optional_automation.reminder_time_wib').' WIB, tetap memerlukan cutoff resmi' : 'nonaktif; waktu dan cutoff resmi belum disetujui' }}. Tidak ada pesan eksternal.</p>
    </section>

    <section class="balance-card page-section" aria-labelledby="backup-create"><h2 id="backup-create">Buat backup manual</h2>
        <p>Backup berisi tabel MySQL dan bukti transaksi privat yang tercatat saat proses dijalankan. Jika satu file bukti hilang atau berubah, backup dibatalkan.</p>
        <form action="{{ route('backup.create') }}" method="post" class="account-form">@csrf
            <x-ui.input name="password" type="password" label="Password administrator" autocomplete="current-password" required />
            <x-ui.input name="confirmation" label="Ketik BUAT BACKUP" autocomplete="off" required />
            <button class="ui-button" type="submit" @disabled(! $readiness['ready'])>Buat backup</button>
        </form>
    </section>

    <section class="balance-card page-section" aria-labelledby="backup-list"><h2 id="backup-list">Arsip privat tersedia</h2>
        @if($backups === []) <p class="empty-state">Belum ada arsip di direktori backup yang dikonfigurasi.</p>
        @else <div class="table-scroll"><table class="data-table"><thead><tr><th>Nama arsip</th><th>Ukuran</th><th>Aksi</th></tr></thead><tbody>
            @foreach($backups as $backup)<tr><td>{{ $backup['id'] }}</td><td>{{ number_format($backup['size'], 0, ',', '.') }} byte</td><td>
                <form action="{{ route('backup.verify', $backup['id']) }}" method="post" class="backup-inline-form">@csrf
                    <label>Password <input class="form-input" type="password" name="password" autocomplete="current-password" required></label>
                    <label>Konfirmasi <input class="form-input" name="confirmation" placeholder="PERIKSA ARSIP" required></label>
                    <button class="ui-button secondary" type="submit">Periksa checksum</button>
                </form>
                <form action="{{ route('backup.download', $backup['id']) }}" method="post" class="backup-inline-form">@csrf
                    <label>Password <input class="form-input" type="password" name="password" autocomplete="current-password" required></label>
                    <label>Konfirmasi <input class="form-input" name="confirmation" placeholder="UNDUH BACKUP" required></label>
                    <button class="ui-button secondary" type="submit">Unduh privat</button>
                </form>
            </td></tr>@endforeach
        </tbody></table></div> @endif
    </section>

    <section class="balance-card page-section" aria-labelledby="restore-preflight"><h2 id="restore-preflight">Periksa arsip sebelum pemulihan</h2>
        <p>Arsip ZIP dapat diperiksa tanpa disimpan permanen dan tanpa menjalankan SQL. Pemeriksaan checksum belum membuktikan asal arsip. Restore produksi membutuhkan backup sebelum pemulihan, mode pemeliharaan, target terisolasi, prosedur rollback dan persetujuan T-08.</p>
        <form action="{{ route('backup.preflight') }}" method="post" enctype="multipart/form-data" class="account-form">@csrf
            <x-ui.input name="archive" type="file" label="Arsip ZIP backup (maksimal 100 MB)" accept=".zip,application/zip" required />
            <x-ui.input name="password" type="password" label="Password administrator" autocomplete="current-password" required />
            <x-ui.input name="confirmation" label="Ketik PERIKSA ARSIP" autocomplete="off" required />
            <button class="ui-button secondary" type="submit">Periksa tanpa restore</button>
        </form>
    </section>
</x-admin.layout>
