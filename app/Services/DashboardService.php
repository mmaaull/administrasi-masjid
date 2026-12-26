<?php

namespace App\Services;

use App\Models\OpeningBalance;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\WeeklyReportVersion;
use App\Support\Money;
use Carbon\CarbonImmutable;
use DomainException;

class DashboardService
{
    public function __construct(
        private readonly FinancialService $financial,
        private readonly ReportService $reports,
        private readonly DifferenceHistoryService $differences,
        private readonly MosqueSettingsService $settings,
    ) {}

    public function summary(int $year, int $month): array
    {
        $now = CarbonImmutable::now('Asia/Jakarta');
        $period = $this->reports->month($year, $month);
        $book = null;
        $bookError = null;
        try {
            $book = $this->financial->balanceBefore($now->utc()->format('Y-m-d H:i:s'));
        } catch (DomainException $exception) {
            $bookError = $exception->getMessage();
        }

        $inspection = WeeklyReportVersion::query()->with('report')
            ->whereIn('status', ['final', 'draft'])->whereNotNull('counted_at')
            ->whereNotNull('actual_balance')->whereNotNull('difference')
            ->where('counted_at', '<=', $now->utc()->format('Y-m-d H:i:s'))
            ->orderByDesc('counted_at')->orderByDesc('id')->first();

        $recent = Transaction::query()->with('category:id,name')
            ->whereIn('type', ['income', 'expense'])->where('status', 'active')
            ->where('transaction_at', '<=', $now->utc()->format('Y-m-d H:i:s'))
            ->orderByDesc('transaction_at')->orderByDesc('id')->limit(5)->get();

        return [
            'period' => $period,
            'book' => $book,
            'book_error' => $bookError,
            'book_at' => $now,
            'book_since' => $book === null ? null : OpeningBalance::query()->first()?->effective_at->setTimezone('Asia/Jakarta'),
            'inspection' => $inspection,
            'recent' => $recent,
            'flow' => $this->monthlyFlow($year),
            'difference_chart' => $this->differences->chart($this->differences->query("$year-01-01", "$year-12-31")),
            'next_friday' => $this->nextFriday($now),
            'friday_reminder' => app(OptionalAutomationService::class)->reminderVisible($now),
        ];
    }

    private function monthlyFlow(int $year): array
    {
        $start = CarbonImmutable::create($year, 1, 1, 0, 0, 0, 'Asia/Jakarta');
        $end = $start->addYear();
        $rows = [];
        for ($month = 1; $month <= 12; $month++) {
            $rows[$month] = ['label' => $start->setMonth($month)->locale('id')->translatedFormat('M'), 'income' => '0.00', 'expense' => '0.00'];
        }
        $maximum = '0.00';
        // The indexed UTC range is scanned once; money stays decimal throughout.
        foreach (Transaction::query()->where('status', 'active')->whereIn('type', ['income', 'expense'])
            ->where('transaction_at', '>=', $start->utc()->format('Y-m-d H:i:s'))
            ->where('transaction_at', '<', $end->utc()->format('Y-m-d H:i:s'))
            ->select(['id', 'transaction_at', 'type', 'amount'])->cursor() as $transaction) {
            $month = (int) $transaction->transaction_at->setTimezone('Asia/Jakarta')->format('n');
            $rows[$month][$transaction->type] = Money::add($rows[$month][$transaction->type], Money::positive($transaction->amount));
        }
        foreach ($rows as $row) {
            foreach (['income', 'expense'] as $type) {
                if (bccomp($row[$type], $maximum, 2) > 0) {
                    $maximum = $row[$type];
                }
            }
        }
        foreach ($rows as &$row) {
            foreach (['income', 'expense'] as $type) {
                $row[$type.'_width'] = bccomp($maximum, '0.00', 2) === 0 ? 0
                    : (int) bcdiv(bcmul($row[$type], '100', 2), $maximum, 0);
            }
        }

        return ['rows' => array_values($rows), 'has_data' => bccomp($maximum, '0.00', 2) > 0];
    }

    private function nextFriday(CarbonImmutable $now): ?CarbonImmutable
    {
        if (! $this->settings->readyForOfficialReports()) {
            return null;
        }
        $values = Setting::query()->whereIn('key', ['report_day', 'period_cutoff_time'])->pluck('value', 'key');
        if (($values['report_day'] ?? null) !== 'friday' || ! preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/', $values['period_cutoff_time'] ?? '')) {
            return null;
        }

        $friday = $now->next(CarbonImmutable::FRIDAY)->startOfDay();

        return $friday->setTimeFromTimeString($values['period_cutoff_time']);
    }
}
