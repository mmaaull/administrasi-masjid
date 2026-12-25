<div>
    <header class="page-banner"><div><h1>Perhitungan Jumat</h1><p>Draft uji sementara. Cutoff, saldo dasar dan pengakuan pendapatan belum disahkan untuk laporan resmi.</p></div></header>
    @if (session()->has('status')) <x-ui.flash :message="session('status')" /> @endif
    <section class="balance-card page-section" aria-labelledby="friday-title">
        <h2 id="friday-title">{{ $versionId ? 'Ubah draft uji #'.$versionId : 'Buat draft uji' }}</h2>
        <p>Isi tanggal Jumat dan cutoff WIB secara eksplisit. Semua angka pembukuan diambil dari transaksi aktif. Koreksi transaksi dilakukan pada <a href="{{ route('transactions.history') }}">riwayat transaksi</a>.</p>
        <form wire:submit="save" class="account-form">
            <div class="friday-grid">
                <x-ui.input name="form.report_date" label="Tanggal Jumat (WIB)" type="date" wire:model="form.report_date" required :disabled="$versionId !== null" />
                <x-ui.input name="form.cutoff" label="Cutoff uji (WIB)" type="time" wire:model="form.cutoff" required :disabled="$versionId !== null" />
                <x-ui.input name="form.counted_at" label="Waktu pemeriksaan aktual (WIB)" type="datetime-local" wire:model="form.counted_at" />
            </div>
            <fieldset class="friday-fieldset"><legend>Uang cash yang diperiksa</legend>
                <div class="friday-grid">
                    @forelse ($groups as $group)
                        <x-ui.input :name="'form.cash.'.$group->id" :label="$group->name.' ('.implode(', ', $group->denominations ?? []).') — Rupiah'" wire:model="form.cash.{{ $group->id }}" inputmode="decimal" placeholder="Kosong jika belum dihitung; isi 0 bila nihil" />
                    @empty <p>Kelompok pecahan belum tersedia. Atur master pecahan dahulu.</p> @endforelse
                    <x-ui.input name="form.outside_cash" label="Uang luar (Rupiah)" wire:model="form.outside_cash" inputmode="decimal" placeholder="Kosong jika belum dihitung; isi 0 bila nihil" />
                </div>
                <x-ui.error :message="$errors->first('form.cash')" />
            </fieldset>
            <fieldset class="friday-fieldset"><legend>Rekening yang diperiksa</legend>
                @forelse ($form['banks'] as $bankIndex => $bank)
                    <div class="friday-bank" wire:key="bank-{{ $bankIndex }}">
                        <div class="friday-grid">
                            <div class="form-field"><label for="bank-{{ $bankIndex }}">Rekening {{ $bankIndex + 1 }}</label><select id="bank-{{ $bankIndex }}" class="form-input" wire:model="form.banks.{{ $bankIndex }}.fund_account_id" required><option value="">Pilih rekening</option>@foreach ($accounts as $account)<option value="{{ $account->id }}">{{ $account->name }}{{ $account->is_active ? '' : ' (nonaktif)' }}</option>@endforeach</select><x-ui.error :message="$errors->first('form.banks.'.$bankIndex.'.fund_account_id')" /></div>
                            <x-ui.input :name="'form.banks.'.$bankIndex.'.recorded_balance'" label="Saldo diperiksa (Rupiah)" wire:model="form.banks.{{ $bankIndex }}.recorded_balance" inputmode="decimal" placeholder="Kosong jika belum diperiksa; isi 0 bila nihil" />
                        </div>
                        @foreach ($bank['adjustments'] as $adjustmentIndex => $adjustment)
                            <div class="friday-grid" wire:key="adjustment-{{ $bankIndex }}-{{ $adjustmentIndex }}">
                                <div class="form-field"><label for="adjustment-type-{{ $bankIndex }}-{{ $adjustmentIndex }}">Jenis penyesuaian</label><select id="adjustment-type-{{ $bankIndex }}-{{ $adjustmentIndex }}" class="form-input" wire:model="form.banks.{{ $bankIndex }}.adjustments.{{ $adjustmentIndex }}.type"><option value="addition">Penambahan</option><option value="deduction">Pengurangan</option></select></div>
                                <x-ui.input :name="'form.banks.'.$bankIndex.'.adjustments.'.$adjustmentIndex.'.amount'" label="Nominal penyesuaian" wire:model="form.banks.{{ $bankIndex }}.adjustments.{{ $adjustmentIndex }}.amount" inputmode="decimal" required />
                                <x-ui.input :name="'form.banks.'.$bankIndex.'.adjustments.'.$adjustmentIndex.'.description'" label="Alasan penyesuaian" wire:model="form.banks.{{ $bankIndex }}.adjustments.{{ $adjustmentIndex }}.description" required />
                                <button type="button" class="ui-button secondary" wire:click="removeAdjustment({{ $bankIndex }}, {{ $adjustmentIndex }})">Hapus penyesuaian</button>
                            </div>
                        @endforeach
                        <div class="form-actions"><button type="button" class="ui-button secondary" wire:click="addAdjustment({{ $bankIndex }})">Tambah penyesuaian</button><button type="button" class="ui-button secondary" wire:click="removeBank({{ $bankIndex }})">Hapus rekening</button></div>
                    </div>
                @empty <p>Belum ada rekening dipilih. Tambahkan rekening bila ada saldo bank yang diperiksa.</p> @endforelse
                <button type="button" class="ui-button secondary" wire:click="addBank">Tambah rekening</button>
                <x-ui.error :message="$errors->first('form.banks')" />
            </fieldset>
            <div class="form-field"><label for="friday-notes">Catatan selisih (opsional)</label><textarea id="friday-notes" class="form-input" wire:model="form.discrepancy_notes" maxlength="5000"></textarea><x-ui.error :message="$errors->first('form.discrepancy_notes')" /></div>
            @error('form') <x-ui.error :message="$message" /> @enderror
            <div class="form-actions"><button type="button" class="ui-button secondary" wire:click="refreshPreview">Perbarui preview</button><x-ui.button type="submit">Simpan draft uji</x-ui.button><button type="button" class="ui-button secondary" wire:click="resetForm">Form baru</button><span wire:loading wire:target="save,refreshPreview" role="status">Memproses…</span></div>
        </form>
    </section>
    <section class="balance-card page-section" aria-labelledby="friday-preview-title">
        <h2 id="friday-preview-title">Preview server · sementara</h2>
        @if ($previewError) <p class="field-error" role="alert">{{ $previewError }}</p> @endif
        @if ($preview)
            <p>Periode UTC [{{ $preview['period']['period_start_at'] }}, {{ $preview['period']['period_end_at'] }}) · data pembukuan aktif saat preview dibuat.</p>
            <dl class="friday-totals">
                @foreach (['opening_book_balance' => 'Saldo tulis awal', 'friday_income' => 'Infaq Jumat', 'activity_income' => 'Infaq kegiatan', 'qris_income' => 'Infaq QRIS', 'total_infaq' => 'Infaq tulis', 'other_income' => 'Pemasukan lain', 'total_income' => 'Total pemasukan', 'total_expense' => 'Total pengeluaran', 'closing_book_balance' => 'Saldo tulis akhir'] as $key => $label)
                    <div><dt>{{ $label }}</dt><dd>{{ $key === 'total_expense' ? '−' : '' }}{{ \App\Support\Rupiah::format($preview['book'][$key]) }}</dd></div>
                @endforeach
                @if ($preview['actual'])
                    @foreach ($preview['actual']['adjusted_banks'] as $bankIndex => $adjusted)
                        <div><dt>Rekening {{ $bankIndex + 1 }} setelah penyesuaian</dt><dd>{{ \App\Support\Rupiah::format($adjusted) }}</dd></div>
                    @endforeach
                    @foreach (['total_cash' => 'Cash diperiksa', 'total_bank_balance' => 'Rekening disesuaikan', 'actual_balance' => 'Saldo aktual diperiksa', 'difference' => 'Selisih aktual − tulis'] as $key => $label)
                        <div><dt>{{ $label }}</dt><dd>{{ \App\Support\Rupiah::format($preview['actual'][$key]) }}</dd></div>
                    @endforeach
                @else <p>Saldo aktual dan selisih belum dihitung. Isi waktu pemeriksaan, semua kelompok cash termasuk nol eksplisit, uang luar, dan saldo setiap rekening yang dipilih.</p> @endif
            </dl>
        @else <p>Isi tanggal Jumat, cutoff, dan saldo dasar efektif untuk melihat pembukuan. Klik Perbarui preview setelah mengubah input.</p> @endif
    </section>
    <section class="ledger-panel page-section" aria-labelledby="friday-list-title"><h2 id="friday-list-title">Daftar versi laporan</h2><div class="table-scroll"><table class="data-table"><thead><tr><th>Tanggal Jumat</th><th>Versi</th><th>Status</th><th>Waktu pemeriksaan</th><th>Aksi</th></tr></thead><tbody>
        @forelse ($reports as $reportVersion)<tr><td>{{ $reportVersion->report->report_date->format('d-m-Y') }}</td><td>{{ $reportVersion->version_number }}</td><td>{{ $reportVersion->status === 'draft' ? 'Draft uji' : ($reportVersion->status === 'final' ? 'Final historis' : 'Digantikan') }}</td><td>{{ $reportVersion->counted_at?->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') ?? 'Belum diisi' }}{{ $reportVersion->counted_at ? ' WIB' : '' }}</td><td>@if ($reportVersion->status === 'draft') <button type="button" class="ui-button secondary" wire:click="open({{ $reportVersion->id }})">Buka draft</button> @else <span aria-label="Versi baca saja">Baca saja</span> @endif</td></tr>
        @empty <tr><td colspan="5" class="empty-state">Belum ada versi laporan Jumat.</td></tr> @endforelse
    </tbody></table></div>{{ $reports->links() }}</section>
</div>
