<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\WeeklyReport;
use App\Models\WeeklyReportVersion;
use App\Support\Money;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ReportService
{
    public function __construct(private readonly FinancialService $financial) {}

    public function week(int $reportId): array
    {
        $report = WeeklyReport::query()->with([
            'currentFinal',
            'versions' => fn ($query) => $query->where('status', 'draft')->orderByDesc('version_number')->limit(1),
        ])->findOrFail($reportId);
        $summary = $this->build(
            $report->period_start_at->format('Y-m-d H:i:s'),
            $report->period_end_at->format('Y-m-d H:i:s'),
            'week',
        );
        $summary['report'] = $report;
        $summary['final'] = $report->currentFinal;
        $summary['draft'] = $report->versions->first();

        return $summary;
    }

    public function month(int $year, int $month): array
    {
        $this->validYear($year);
        if ($month < 1 || $month > 12) {
            throw ValidationException::withMessages(['month' => 'Bulan harus 1 sampai 12.']);
        }
        $start = CarbonImmutable::create($year, $month, 1, 0, 0, 0, 'Asia/Jakarta');

        return $this->calendar($start, $start->addMonth(), 'month');
    }

    public function year(int $year): array
    {
        $this->validYear($year);
        $start = CarbonImmutable::create($year, 1, 1, 0, 0, 0, 'Asia/Jakarta');

        return $this->calendar($start, $start->addYear(), 'year');
    }

    public function detailQuery(string $startUtc, string $endUtc): Builder
    {
        return Transaction::query()->with(['category', 'sourceAccount', 'destinationAccount', 'expenseAllocations.fundAccount'])
            ->where('status', 'active')->whereIn('type', ['income', 'expense'])
            ->where('transaction_at', '>=', $startUtc)->where('transaction_at', '<', $endUtc);
    }

    private function calendar(CarbonImmutable $start, CarbonImmutable $end, string $scope): array
    {
        $summary = $this->build($start->utc()->format('Y-m-d H:i:s'), $end->utc()->format('Y-m-d H:i:s'), $scope);
        $summary['calendar_start_wib'] = $start->format('Y-m-d');
        $summary['calendar_end_exclusive_wib'] = $end->format('Y-m-d');

        return $summary;
    }

    private function build(string $startUtc, string $endUtc, string $scope): array
    {
        if ($startUtc >= $endUtc) {
            throw new InvalidArgumentException('Akhir periode harus setelah awal periode.');
        }
        $book = null;
        $bookError = null;
        try {
            $book = $this->financial->previewPeriod($startUtc, $endUtc);
        } catch (DomainException|InvalidArgumentException $exception) {
            $bookError = $exception->getMessage();
        }

        $categories = [];
        $accounts = [];
        $income = '0.00';
        $expense = '0.00';
        $count = 0;
        $this->detailQuery($startUtc, $endUtc)->chunkById(200, function ($transactions) use (&$categories, &$accounts, &$income, &$expense, &$count) {
            foreach ($transactions as $transaction) {
                $count++;
                $amount = Money::positive($transaction->amount);
                if ($transaction->type === 'income') {
                    $income = Money::add($income, $amount);
                } else {
                    $expense = Money::add($expense, $amount);
                }
                $categoryKey = $transaction->type.'|'.$transaction->category_id.'|'.$transaction->report_group;
                if (! isset($categories[$categoryKey])) {
                    $categories[$categoryKey] = [
                        'type' => $transaction->type,
                        'name' => $transaction->category?->name ?? 'Kategori tidak tercatat',
                        'report_group' => $transaction->report_group,
                        'amount' => '0.00',
                    ];
                }
                $categories[$categoryKey]['amount'] = Money::add($categories[$categoryKey]['amount'], $amount);

                if ($transaction->type === 'income') {
                    $this->addAccount($accounts, 'income', $transaction->destination_account_id,
                        $transaction->destinationAccount?->name, $amount);
                } elseif ($transaction->expenseAllocations->isNotEmpty()) {
                    foreach ($transaction->expenseAllocations as $allocation) {
                        $this->addAccount($accounts, 'expense', $allocation->fund_account_id,
                            $allocation->fundAccount?->name, Money::positive($allocation->amount));
                    }
                } else {
                    $this->addAccount($accounts, 'expense', $transaction->source_account_id,
                        $transaction->sourceAccount?->name, $amount);
                }
            }
        });
        usort($categories, fn ($a, $b) => [$a['type'], $a['name'], $a['report_group']] <=> [$b['type'], $b['name'], $b['report_group']]);
        usort($accounts, fn ($a, $b) => [$a['type'], $a['name']] <=> [$b['type'], $b['name']]);

        $lastInspection = WeeklyReportVersion::query()->with('report')
            ->whereIn('status', ['final', 'draft'])->whereNotNull('counted_at')
            ->whereNotNull('actual_balance')->whereNotNull('difference')
            ->where('counted_at', '>=', $startUtc)->where('counted_at', '<', $endUtc)
            ->orderByDesc('counted_at')->orderByDesc('id')->first();

        return [
            'scope' => $scope, 'start_utc' => $startUtc, 'end_utc' => $endUtc,
            'book' => $book, 'book_error' => $bookError,
            'total_income' => $income, 'total_expense' => $expense,
            'transaction_count' => $count,
            'categories' => $categories, 'accounts' => $accounts,
            'last_inspection' => $lastInspection,
        ];
    }

    private function addAccount(array &$accounts, string $type, ?int $id, ?string $name, string $amount): void
    {
        $key = $type.'|'.($id ?? 'unknown');
        if (! isset($accounts[$key])) {
            $accounts[$key] = [
                'type' => $type, 'name' => $name ?? 'Akun tidak tercatat', 'amount' => '0.00',
            ];
        }
        $accounts[$key]['amount'] = Money::add($accounts[$key]['amount'], $amount);
    }

    private function validYear(int $year): void
    {
        if ($year < 1900 || $year > 2100) {
            throw ValidationException::withMessages(['year' => 'Tahun harus antara 1900 dan 2100.']);
        }
    }
}
