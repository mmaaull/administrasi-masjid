<div>
    <header class="page-banner"><div><h1>Riwayat Plus/Minus</h1><p>Selisih dari satu versi final yang berlaku per Jumat. Angka ini bukan laba atau rugi dan tidak dijumlahkan antarpekan.</p></div></header>
    <section class="balance-card page-section" aria-labelledby="difference-filter-title">
        <h2 id="difference-filter-title">Filter periode</h2>
        <div class="master-filters">
            <div class="form-field"><label for="difference-from">Dari tanggal Jumat (WIB)</label><input id="difference-from" class="form-input" type="date" wire:model.live="from" @if($filterError) aria-invalid="true" @endif></div>
            <div class="form-field"><label for="difference-until">Sampai tanggal Jumat (WIB)</label><input id="difference-until" class="form-input" type="date" wire:model.live="until" @if($filterError) aria-invalid="true" @endif></div>
        </div>
        @if ($filterError) <p class="field-error" role="alert">{{ $filterError }}</p> @endif
        <p>Tanggal tanpa laporan final tidak memiliki nilai selisih. Draft uji dan versi yang telah digantikan tidak dihitung sebagai pekan tambahan.</p>
    </section>
    <section class="balance-card page-section" aria-labelledby="difference-chart-title">
        <h2 id="difference-chart-title">Perkembangan selisih</h2>
        <p>Grafik menampilkan maksimal 24 Jumat terbaru dalam filter. Panjang batang dibandingkan dengan nilai absolut terbesar pada grafik; label Rupiah adalah angka tersimpan.</p>
        @if ($chart === []) <p class="empty-state">Belum ada selisih dari versi final dalam periode ini.</p>
        @else
            <div class="difference-chart" role="list" aria-label="Grafik riwayat selisih final">
                @foreach ($chart as $point)
                    <div class="difference-chart-row" role="listitem" wire:key="difference-point-{{ $point['version_id'] }}">
                        <time datetime="{{ $point['date_iso'] }}">{{ $point['date'] }}</time>
                        <div class="difference-track" aria-hidden="true">
                            <div class="difference-negative">@if ($point['direction'] === 'minus') <span class="difference-bar is-minus" style="width: {{ $point['width'] }}%"></span> @endif</div>
                            <div class="difference-positive">@if ($point['direction'] === 'plus') <span class="difference-bar is-plus" style="width: {{ $point['width'] }}%"></span> @elseif ($point['direction'] === 'balance') <span class="difference-zero"></span> @endif</div>
                        </div>
                        <span class="difference-value is-{{ $point['direction'] }}">{{ $point['formatted'] }}{{ $point['direction'] === 'balance' ? ' · Seimbang' : '' }}{{ $point['needs_revision'] ? ' · Perlu revisi' : '' }}{{ ($point['legacy'] ?? false) ? ' · Historis parsial' : '' }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
    <section class="balance-card page-section" aria-labelledby="legacy-difference-title">
        <h2 id="legacy-difference-title">Riwayat historis parsial</h2>
        <p>Hanya tanggal dan selisih yang tersedia dari sumber lama. Catatan ini tidak mengubah saldo atau transaksi. Tanggal dengan laporan final lengkap ditampilkan melalui laporan final saja.</p>
        @if($legacyRows->isEmpty()) <p class="empty-state">Belum ada riwayat historis parsial untuk filter ini.</p>
        @else <div class="table-scroll"><table class="data-table"><thead><tr><th>Tanggal</th><th>Selisih</th><th>Catatan sumber</th></tr></thead><tbody>
            @foreach($legacyRows as $legacy)<tr><td>{{ $legacy->report_date->format('d-m-Y') }}</td><td>{{ $service->formatted($legacy->difference) }}</td><td>{{ $legacy->notes ?: 'Tidak ada catatan' }}</td></tr>@endforeach
        </tbody></table></div><x-ui.pagination :paginator="$legacyRows" />@endif
    </section>
    <section class="balance-card page-section" aria-labelledby="difference-list-title">
        <h2 id="difference-list-title">Daftar selisih mingguan</h2>
        @if ($rows->isEmpty()) <p class="empty-state">Belum ada laporan final untuk filter ini. Finalisasi resmi masih menunggu persetujuan aturan bisnis.</p>
        @else
            <div class="table-scroll"><table class="data-table"><thead><tr><th>Tanggal Jumat</th><th>Selisih tersimpan</th><th>Status</th><th>Waktu pemeriksaan (WIB)</th><th>Aksi</th></tr></thead><tbody>
                @foreach ($rows as $row)
                    @php $direction = $row->difference === null ? 'unavailable' : $service->direction($row->difference); @endphp
                    <tr wire:key="difference-row-{{ $row->id }}">
                        <td>{{ $row->report->report_date->format('d-m-Y') }}</td>
                        <td class="difference-value is-{{ $direction }}">{{ $service->formatted($row->difference) }}{{ $direction === 'balance' ? ' · Seimbang' : '' }}</td>
                        <td>Final berlaku{{ $row->report->needs_revision ? ' · Perlu revisi' : '' }}</td>
                        <td>{{ $row->counted_at?->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') ?? 'Belum tercatat' }}</td>
                        <td><button type="button" class="ui-button secondary" wire:click="detail({{ $row->weekly_report_id }})">Detail periode</button></td>
                    </tr>
                @endforeach
            </tbody></table></div><x-ui.pagination :paginator="$rows" />
        @endif
    </section>
    @if ($detail)
        <section class="balance-card page-section" aria-labelledby="difference-detail-title">
            <h2 id="difference-detail-title">Versi periode {{ $detail->report_date->format('d-m-Y') }}</h2>
            <p>Setiap versi di bawah merujuk Jumat yang sama. Versi digantikan hanya terlihat di detail, tanpa menambah baris grafik atau daftar.</p>
            @foreach ($detail->versions as $version)
                <article class="difference-version">
                    <h3>Versi {{ $version->version_number }} · {{ $version->status === 'final' ? 'Final berlaku' : 'Digantikan' }}</h3>
                    <dl class="history-detail">
                        <dt>Selisih tersimpan</dt><dd>{{ $service->formatted($version->difference) }}</dd>
                        <dt>Saldo aktual diperiksa</dt><dd>{{ $version->actual_balance !== null ? \App\Support\Rupiah::format($version->actual_balance) : 'Belum tersedia' }}</dd>
                        <dt>Saldo tulis akhir tersimpan</dt><dd>{{ $version->closing_book_balance !== null ? \App\Support\Rupiah::format($version->closing_book_balance) : 'Belum tersedia' }}</dd>
                        <dt>Waktu pemeriksaan (WIB)</dt><dd>{{ $version->counted_at?->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') ?? 'Belum tercatat' }}</dd>
                        <dt>Catatan selisih</dt><dd>{{ $version->discrepancy_notes ?: 'Tidak ada catatan' }}</dd>
                        <dt>Alasan revisi</dt><dd>{{ $version->revision_reason ?: 'Tidak ada alasan revisi' }}</dd>
                    </dl>
                    <a class="ui-button secondary" href="{{ route('friday.drafts', ['inspect' => $version->id]) }}">Tinjau rincian versi</a>
                </article>
            @endforeach
            <p>Catatan versi final bersifat tetap. Penambahan alasan dilakukan melalui draft revisi setelah kebijakan revisi disetujui.</p>
        </section>
    @endif
</div>
