<?php

namespace App\Services;

use App\Models\OpeningBalance;
use App\Models\Transaction;
use App\Models\WeeklyReportVersion;
use App\Support\Money;
use DomainException;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class WeeklyReportService
{
    public function __construct(
        private readonly FinancialService $financial,
        private readonly ReconciliationService $reconciliation,
    ) {}

    /** Read-only review of saved facts and the current ledger. No policy is inferred here. */
    public function review(int $versionId): array
    {
        $version = WeeklyReportVersion::query()->with([
            'report', 'cashCounts', 'bankCounts.adjustments', 'items',
        ])->findOrFail($versionId);
        $report = $version->report;
        $start = $report->period_start_at->format('Y-m-d H:i:s');
        $end = $report->period_end_at->format('Y-m-d H:i:s');
        $book = null;
        $bookError = null;
        try {
            $book = $this->financial->previewPeriod($start, $end);
        } catch (DomainException|InvalidArgumentException $exception) {
            $bookError = $exception->getMessage();
        }

        $missing = [];
        if (! $version->counted_at) {
            $missing[] = 'Waktu pemeriksaan aktual belum diisi.';
        }
        if ($version->outside_cash === null) {
            $missing[] = 'Uang luar belum diisi; nol harus ditulis eksplisit.';
        }
        $expectedGroups = ['large' => [50000, 100000], 'medium' => [5000, 10000, 20000], 'small' => [1000, 2000]];
        $cash = [];
        foreach ($version->cashCounts as $count) {
            $values = array_map('intval', $count->denominations_snapshot ?? []);
            sort($values);
            foreach ($expectedGroups as $key => $denominations) {
                if ($values === $denominations) {
                    if (isset($cash[$key])) {
                        $missing[] = 'Kelompok cash '.$key.' tercatat lebih dari sekali.';
                    }
                    $cash[$key] = $count->amount;
                }
            }
        }
        foreach (array_keys($expectedGroups) as $key) {
            if (! isset($cash[$key])) {
                $missing[] = 'Kelompok cash '.$key.' belum diisi.';
            }
        }
        if ($version->bankCounts->isEmpty()) {
            $missing[] = 'Belum ada rekening yang diperiksa.';
        }
        $banks = [];
        foreach ($version->bankCounts as $count) {
            if ($count->recorded_balance === null) {
                $missing[] = 'Saldo rekening '.$count->account_name.' belum diisi.';

                continue;
            }
            $banks[] = [
                'recorded_balance' => $count->recorded_balance,
                'adjustments' => $count->adjustments->map(fn ($row) => [
                    'type' => $row->type, 'amount' => $row->amount,
                ])->all(),
            ];
        }
        $current = null;
        if ($book === null) {
            $missing[] = $bookError;
        } elseif ($missing === []) {
            $current = $this->reconciliation->calculate([
                'cash' => $cash + ['outside' => $version->outside_cash],
                'banks' => $banks, 'book' => $book,
            ]);
            if ($version->status === 'draft') {
                foreach (['opening_book_balance', 'friday_income', 'activity_income', 'qris_income', 'other_income',
                    'total_infaq', 'total_income', 'total_expense', 'closing_book_balance', 'outside_cash',
                    'total_cash', 'total_bank_balance', 'actual_balance', 'difference'] as $field) {
                    if ($version->{$field} === null || bccomp($version->{$field}, $current[$field], 2) !== 0) {
                        $missing[] = 'Draft berbeda dari perhitungan hidup. Perbarui dan simpan ulang sebelum ditinjau.';
                        break;
                    }
                }
            }
        }

        $ledgerRows = $this->ledgerRows($start, $end);
        $fingerprint = hash('sha256', json_encode([
            'report' => [$report->id, $start, $end, $report->needs_revision],
            'version' => [$version->id, $version->version_number, $version->status,
                $version->counted_at?->format('Y-m-d H:i:s'), $version->outside_cash,
                $version->opening_book_balance, $version->friday_income, $version->activity_income,
                $version->qris_income, $version->other_income, $version->total_infaq,
                $version->total_income, $version->total_expense, $version->total_cash,
                $version->total_bank_balance, $version->actual_balance, $version->closing_book_balance,
                $version->difference, $version->discrepancy_notes, $version->revision_reason],
            'baseline' => OpeningBalance::query()->orderBy('id')->get(['id', 'effective_at', 'amount'])->map(fn ($row) => [$row->id, $row->effective_at->format('Y-m-d H:i:s'), $row->amount])->all(),
            'ledger' => $this->fingerprintLedger($end),
            'cash' => $version->cashCounts->sortBy('id')->map(fn ($row) => [$row->id, $row->cash_denomination_id, $row->denominations_snapshot, $row->amount, $row->updated_at?->format('Y-m-d H:i:s.u')])->values()->all(),
            'banks' => $version->bankCounts->sortBy('id')->map(fn ($row) => [$row->id, $row->fund_account_id, $row->recorded_balance, $row->adjusted_balance,
                $row->adjustments->sortBy('id')->map(fn ($adjustment) => [$adjustment->id, $adjustment->type, $adjustment->amount, $adjustment->description])->values()->all(),
            ])->values()->all(),
        ], JSON_THROW_ON_ERROR));

        return [
            'version' => $version, 'book' => $book, 'book_error' => $bookError,
            'current' => $current, 'missing' => array_values(array_unique($missing)),
            'fingerprint' => $fingerprint, 'ledger_rows' => $ledgerRows,
            'live_difference' => $book && $version->actual_balance !== null
                ? Money::subtract($version->actual_balance, $book['closing_book_balance']) : null,
        ];
    }

    public function assertFresh(int $versionId, string $fingerprint): array
    {
        $review = $this->review($versionId);
        if (! hash_equals($review['fingerprint'], $fingerprint)) {
            throw ValidationException::withMessages(['review' => 'Data berubah sejak preview. Tinjau ulang laporan.']);
        }

        return $review;
    }

    /** Kept closed until the business decisions and approved baseline are recorded. */
    public function finalize(int $versionId, string $fingerprint, int $actorId): never
    {
        throw new DomainException('Finalisasi resmi menunggu persetujuan Q-01–10, cutoff eksklusif dan saldo awal efektif.');
    }

    private function ledgerRows(string $start, string $end): array
    {
        return Transaction::query()->with(['category', 'sourceAccount', 'destinationAccount', 'paymentMethod', 'expenseAllocations.fundAccount'])
            ->where('status', 'active')->where('transaction_at', '>=', $start)->where('transaction_at', '<', $end)
            ->orderBy('transaction_at')->orderBy('id')->get()->map(fn ($row) => [
                'transaction_id' => $row->id,
                'transaction_at' => $row->transaction_at->format('Y-m-d H:i:s'),
                'transaction_type' => $row->type,
                'category_name' => $row->category?->name,
                'report_group' => $row->report_group,
                'title' => $row->title,
                'amount' => $row->amount,
                'source_account_name' => $row->sourceAccount?->name,
                'destination_account_name' => $row->destinationAccount?->name,
                'payment_method_name' => $row->paymentMethod?->name,
                'description' => $row->description,
                'source_allocations_snapshot' => $row->expenseAllocations->map(fn ($allocation) => [
                    'fund_account_id' => $allocation->fund_account_id,
                    'account_name' => $allocation->fundAccount?->name,
                    'amount' => $allocation->amount,
                ])->all(),
            ])->all();
    }

    private function fingerprintLedger(string $end): array
    {
        return Transaction::query()->with(['category', 'sourceAccount', 'destinationAccount', 'paymentMethod', 'expenseAllocations.fundAccount'])
            ->where('status', 'active')->where('transaction_at', '<', $end)
            ->orderBy('transaction_at')->orderBy('id')->get()->map(fn ($row) => [
                $row->id, $row->transaction_at->format('Y-m-d H:i:s'), $row->type, $row->report_group,
                $row->amount, $row->title, $row->description,
                $row->category?->name, $row->sourceAccount?->name, $row->destinationAccount?->name,
                $row->paymentMethod?->name,
                $row->expenseAllocations->map(fn ($allocation) => [$allocation->fund_account_id, $allocation->fundAccount?->name, $allocation->amount])->all(),
            ])->all();
    }
}
