<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\BankAdjustment;
use App\Models\BankCount;
use App\Models\CashCount;
use App\Models\CashDenomination;
use App\Models\FundAccount;
use App\Models\WeeklyReport;
use App\Models\WeeklyReportVersion;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FridayDraftService
{
    public function __construct(
        private readonly PeriodService $periods,
        private readonly WeeklyReportPeriodService $reports,
        private readonly FinancialService $financial,
        private readonly ReconciliationService $reconciliation,
    ) {}

    public function preview(array $input): array
    {
        $data = $this->validated($input);
        $period = $this->periods->friday($data['report_date'], $data['cutoff']);
        $book = $this->financial->previewPeriod($period['period_start_at'], $period['period_end_at']);
        $result = ['period' => $period, 'book' => $book, 'actual' => null];

        $groups = $this->cashGroups();
        $standardIds = array_map(fn ($group) => (string) $group->id, $groups);
        foreach ($data['cash'] as $groupId => $value) {
            if ($value !== '' && ! in_array((string) $groupId, $standardIds, true)) {
                throw ValidationException::withMessages(['cash' => 'Kelompok pecahan di luar besar, sedang dan kecil belum memiliki aturan perhitungan.']);
            }
        }
        $cash = [];
        foreach ($groups as $key => $group) {
            $value = $data['cash'][(string) $group->id] ?? '';
            if ($value === '') {
                return $result;
            }
            $cash[$key] = Money::nonNegative($value);
        }
        if (count($groups) !== 3 || $data['outside_cash'] === '' || $data['counted_at'] === '') {
            return $result;
        }
        $cash['outside'] = Money::nonNegative($data['outside_cash']);
        $banks = [];
        foreach ($data['banks'] as $bank) {
            if ($bank['recorded_balance'] === '') {
                return $result;
            }
            $banks[] = ['recorded_balance' => $bank['recorded_balance'], 'adjustments' => $bank['adjustments']];
        }
        $result['actual'] = $this->reconciliation->calculate(['cash' => $cash, 'banks' => $banks, 'book' => $book]);

        return $result;
    }

    public function save(array $input, int $actorId, ?int $versionId = null): WeeklyReportVersion
    {
        $data = $this->validated($input);
        $preview = $this->preview($data);
        $period = $preview['period'];

        return DB::transaction(function () use ($data, $preview, $period, $actorId, $versionId) {
            if ($versionId) {
                $version = WeeklyReportVersion::query()->with('report')->lockForUpdate()->findOrFail($versionId);
                abort_unless($version->status === 'draft', 403);
                $report = WeeklyReport::query()->lockForUpdate()->findOrFail($version->weekly_report_id);
                if ($report->currentFinal()->exists()) {
                    throw ValidationException::withMessages(['report_date' => 'Periode memiliki versi final. Revisi menunggu tahap berikutnya.']);
                }
                if ($report->report_date->format('Y-m-d') !== $data['report_date']
                    || $report->period_start_at->format('Y-m-d H:i:s') !== $period['period_start_at']
                    || $report->period_end_at->format('Y-m-d H:i:s') !== $period['period_end_at']) {
                    throw ValidationException::withMessages(['report_date' => 'Periode draft tidak dapat diubah. Buat draft lain.']);
                }
            } else {
                $report = WeeklyReport::query()->whereDate('report_date', $data['report_date'])->lockForUpdate()->first();
                if ($report) {
                    if ($report->period_start_at->format('Y-m-d H:i:s') !== $period['period_start_at']
                        || $report->period_end_at->format('Y-m-d H:i:s') !== $period['period_end_at']) {
                        throw ValidationException::withMessages(['cutoff' => 'Periode sudah ada dengan cutoff berbeda.']);
                    }
                    if ($report->currentFinal()->exists()) {
                        throw ValidationException::withMessages(['report_date' => 'Periode memiliki versi final. Revisi menunggu tahap berikutnya.']);
                    }
                    $version = $report->versions()->where('status', 'draft')->lockForUpdate()->first();
                } else {
                    $report = $this->reports->create('FJ-'.$data['report_date'], $data['report_date'], $period['period_start_at'], $period['period_end_at']);
                    $version = null;
                }
                $version ??= new WeeklyReportVersion;
            }
            $before = $version->exists ? $this->auditSnapshot($version) : null;
            $version->weekly_report_id = $report->id;
            $version->version_number = $version->exists ? $version->version_number : ((int) $report->versions()->max('version_number') + 1);
            $version->status = 'draft';
            $version->created_by = $version->exists ? $version->created_by : $actorId;
            $version->counted_at = $data['counted_at'] === '' ? null : CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $data['counted_at'], 'Asia/Jakarta')->utc()->format('Y-m-d H:i:s');
            $version->discrepancy_notes = $data['discrepancy_notes'] ?: null;
            foreach (['opening_book_balance', 'friday_income', 'activity_income', 'qris_income', 'other_income', 'total_infaq', 'total_income', 'total_expense', 'closing_book_balance'] as $field) {
                $version->{$field} = $preview['book'][$field];
            }
            foreach (['outside_cash', 'total_cash', 'total_bank_balance', 'actual_balance', 'difference'] as $field) {
                $version->{$field} = $preview['actual'][$field] ?? ($field === 'outside_cash' && $data['outside_cash'] !== '' ? Money::nonNegative($data['outside_cash']) : null);
            }
            $version->save();

            // Only mutable draft children may be replaced. A final version is never reached here.
            foreach ($version->bankCounts as $oldBank) {
                $oldBank->adjustments()->delete();
            }
            $version->bankCounts()->delete();
            $version->cashCounts()->delete();
            foreach (CashDenomination::query()->whereKey(array_keys($data['cash']))->get() as $group) {
                $value = $data['cash'][(string) $group->id];
                if ($value === '') {
                    continue;
                }
                $count = new CashCount;
                $count->weekly_report_version_id = $version->id;
                $count->cash_denomination_id = $group->id;
                $count->denomination_name = $group->name;
                $count->denominations_snapshot = $group->denominations;
                $count->amount = Money::nonNegative($value);
                $count->save();
            }
            foreach ($data['banks'] as $bank) {
                $account = FundAccount::query()->findOrFail($bank['fund_account_id']);
                $adjusted = $bank['recorded_balance'] === '' ? null : Money::nonNegative($bank['recorded_balance']);
                foreach ($bank['adjustments'] as $adjustment) {
                    if ($adjusted !== null) {
                        $adjusted = $adjustment['type'] === 'addition'
                            ? Money::add($adjusted, $adjustment['amount']) : Money::subtract($adjusted, $adjustment['amount']);
                    }
                }
                $count = new BankCount;
                $count->weekly_report_version_id = $version->id;
                $count->fund_account_id = $account->id;
                $count->account_name = $account->name;
                $count->recorded_balance = $bank['recorded_balance'] === '' ? null : Money::nonNegative($bank['recorded_balance']);
                $count->adjusted_balance = $adjusted;
                $count->save();
                foreach ($bank['adjustments'] as $adjustment) {
                    $row = new BankAdjustment;
                    $row->bank_count_id = $count->id;
                    $row->type = $adjustment['type'];
                    $row->amount = $adjustment['amount'];
                    $row->description = $adjustment['description'];
                    $row->save();
                }
            }
            $after = $this->auditSnapshot($version->fresh());
            $audit = new AuditLog;
            $audit->user_id = $actorId;
            $audit->action = $before ? 'update' : 'create';
            $audit->auditable_type = 'weekly_report_version';
            $audit->auditable_id = $version->id;
            $audit->old_values = $before;
            $audit->new_values = $after;
            $audit->description = 'Draft uji perhitungan Jumat';
            $audit->save();

            return $version->fresh(['report', 'cashCounts', 'bankCounts.adjustments']);
        });
    }

    private function validated(array $input): array
    {
        $data = Validator::make($input, [
            'report_date' => ['required', 'date_format:Y-m-d'],
            'cutoff' => ['required', 'date_format:H:i'],
            'counted_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'outside_cash' => ['nullable', 'regex:/\A(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?\z/'],
            'discrepancy_notes' => ['nullable', 'string', 'max:5000'],
            'cash' => ['required', 'array'],
            'cash.*' => ['nullable', 'regex:/\A(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?\z/'],
            'banks' => ['required', 'array', 'max:20'],
            'banks.*.fund_account_id' => ['required', 'integer', 'distinct', 'exists:fund_accounts,id'],
            'banks.*.recorded_balance' => ['nullable', 'regex:/\A(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?\z/'],
            'banks.*.adjustments' => ['required', 'array', 'max:30'],
            'banks.*.adjustments.*.type' => ['required', 'in:addition,deduction'],
            'banks.*.adjustments.*.amount' => ['required', 'regex:/\A(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?\z/'],
            'banks.*.adjustments.*.description' => ['required', 'string', 'max:1000'],
        ])->validate();
        $data['counted_at'] ??= '';
        $data['outside_cash'] ??= '';
        $data['discrepancy_notes'] ??= '';
        $data['cash'] = array_map(fn ($value) => $value ?? '', $data['cash']);
        $data['banks'] = array_map(function ($bank) {
            $bank['recorded_balance'] ??= '';
            $bank['adjustments'] ??= [];

            return $bank;
        }, $data['banks']);
        $validGroups = CashDenomination::query()->whereIn('id', array_keys($data['cash']))->pluck('id')->map(fn ($id) => (string) $id)->all();
        if (count($validGroups) !== count($data['cash'])) {
            throw ValidationException::withMessages(['cash' => 'Kelompok uang tidak dikenal.']);
        }
        foreach ($data['banks'] as $index => $bank) {
            $account = FundAccount::query()->find($bank['fund_account_id']);
            if ($account?->type !== 'bank') {
                throw ValidationException::withMessages(["banks.$index.fund_account_id" => 'Akun harus berupa rekening bank.']);
            }
            foreach ($bank['adjustments'] as $adjustmentIndex => $adjustment) {
                Money::positive($adjustment['amount']);
            }
        }

        return $data;
    }

    private function cashGroups(): array
    {
        $groups = [];
        $expected = ['large' => [50000, 100000], 'medium' => [5000, 10000, 20000], 'small' => [1000, 2000]];
        foreach (CashDenomination::query()->get() as $group) {
            $values = array_map('intval', $group->denominations ?? []);
            sort($values);
            foreach ($expected as $key => $denominations) {
                if ($values === $denominations) {
                    $groups[$key] = $group;
                }
            }
        }

        return $groups;
    }

    private function auditSnapshot(WeeklyReportVersion $version): array
    {
        $version->load('cashCounts', 'bankCounts.adjustments');

        return [
            'report_id' => $version->weekly_report_id, 'status' => $version->status,
            'counted_at' => $version->counted_at, 'outside_cash' => $version->outside_cash,
            'actual_balance' => $version->actual_balance, 'closing_book_balance' => $version->closing_book_balance,
            'difference' => $version->difference, 'discrepancy_notes' => $version->discrepancy_notes,
            'cash' => $version->cashCounts->map->only(['cash_denomination_id', 'amount'])->all(),
            'banks' => $version->bankCounts->map(fn ($bank) => [
                'fund_account_id' => $bank->fund_account_id, 'recorded_balance' => $bank->recorded_balance,
                'adjustments' => $bank->adjustments->map->only(['type', 'amount', 'description'])->all(),
            ])->all(),
        ];
    }
}
