<div>
    <header class="page-banner"><div><h1>Riwayat aktivitas</h1><p>Catatan perubahan data penting. Halaman ini hanya untuk membaca.</p></div></header>
    <section class="balance-card page-section" aria-labelledby="audit-filter-title"><h2 id="audit-filter-title">Filter audit</h2>
        <div class="master-filters">
            <div class="form-field"><label for="audit-action">Aksi</label><select id="audit-action" class="form-input" wire:model.live="actionFilter"><option value="">Semua</option>@foreach ($actions as $action)<option value="{{ $action }}">{{ \App\Support\AuditLabels::action($action) }}</option>@endforeach</select></div>
            <div class="form-field"><label for="audit-entity">Entitas</label><select id="audit-entity" class="form-input" wire:model.live="entityFilter"><option value="">Semua</option>@foreach ($entities as $entity)<option value="{{ $entity }}">{{ \App\Support\AuditLabels::entity($entity) }}</option>@endforeach</select></div>
            <div class="form-field"><label for="audit-actor">Pelaku</label><select id="audit-actor" class="form-input" wire:model.live="actorFilter"><option value="">Semua</option>@foreach ($actors as $actor)<option value="{{ $actor->id }}">{{ $actor->name }} (#{{ $actor->id }})</option>@endforeach</select></div>
            <div class="form-field"><label for="audit-from">Dari tanggal WIB</label><input id="audit-from" class="form-input" type="date" wire:model.live="from"></div>
            <div class="form-field"><label for="audit-until">Sampai tanggal WIB</label><input id="audit-until" class="form-input" type="date" wire:model.live="until"></div>
        </div>
    </section>
    @if ($detail)
        <section class="balance-card page-section" aria-labelledby="audit-detail-title"><h2 id="audit-detail-title">Detail audit #{{ $detail->id }}</h2>
            <dl class="history-detail"><dt>Waktu WIB</dt><dd>{{ $detail->created_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i:s') }}</dd><dt>Pelaku</dt><dd>{{ $detail->user?->name ?? 'Akun tidak tersedia' }} (#{{ $detail->user_id }})</dd><dt>Aksi</dt><dd>{{ \App\Support\AuditLabels::action($detail->action) }}</dd><dt>Entitas</dt><dd>{{ \App\Support\AuditLabels::entity($detail->auditable_type) }} #{{ $detail->auditable_id }}</dd><dt>Alasan/keterangan</dt><dd>{{ $detail->description ?: '—' }}</dd></dl>
            <h3>Sebelum</h3><pre class="audit-values">{{ $oldValues ?? 'Belum ada nilai sebelumnya.' }}</pre>
            <h3>Sesudah</h3><pre class="audit-values">{{ $newValues ?? 'Belum ada nilai sesudahnya.' }}</pre>
        </section>
    @endif
    <section class="balance-card page-section" aria-labelledby="audit-list-title"><h2 id="audit-list-title">Catatan audit</h2>
        @if ($rows->isEmpty()) <p>Belum ada audit untuk filter ini.</p> @else
            <div class="table-scroll"><table class="data-table"><thead><tr><th>Waktu WIB</th><th>Pelaku</th><th>Aksi</th><th>Entitas</th><th>Alasan/keterangan</th><th>Detail</th></tr></thead><tbody>
                @foreach ($rows as $row)<tr wire:key="audit-{{ $row->id }}"><td>{{ $row->created_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i:s') }}</td><td>{{ $row->user?->name ?? 'Akun tidak tersedia' }} (#{{ $row->user_id }})</td><td>{{ \App\Support\AuditLabels::action($row->action) }}</td><td>{{ \App\Support\AuditLabels::entity($row->auditable_type) }} #{{ $row->auditable_id }}</td><td>{{ $row->description ?: '—' }}</td><td><button class="ui-button secondary" type="button" wire:click="detail({{ $row->id }})">Detail</button></td></tr>@endforeach
            </tbody></table></div><x-ui.pagination :paginator="$rows" />
        @endif
    </section>
</div>

