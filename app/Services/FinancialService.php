<?php

namespace App\Services;

use App\Models\OpeningBalance;
use App\Models\Transaction;
use App\Support\Money;
use Carbon\CarbonImmutable;
use DomainException;
use InvalidArgumentException;

class FinancialService
{
    public function __construct(private readonly ReconciliationService $reconciliation) {}

    public function balanceBefore(string $boundaryUtc): string
    {
        $boundary = $this->validUtc($boundaryUtc);
        $baseline = $this->baseline($boundary);

        return $this->balanceFromBaseline($baseline, $boundary);
    }

    public function previewPeriod(string $startUtc, string $endUtc): array
    {
        $start = $this->validUtc($startUtc);
        $end = $this->validUtc($endUtc);
        if ($start >= $end) {
            throw new InvalidArgumentException('Akhir periode harus setelah awal periode.');
        }
        $baseline = $this->baseline($start);
        $amounts = [
            'opening_book_balance' => $this->balanceFromBaseline($baseline, $start),
            'friday_income' => '0.00', 'activity_income' => '0.00',
            'qris_income' => '0.00', 'other_income' => '0.00', 'total_expense' => '0.00',
        ];
        foreach ($this->activeTransactions($start, $end) as $transaction) {
            $amount = Money::positive($transaction->amount);
            if ($transaction->type === 'expense') {
                if ($transaction->report_group !== 'expense') {
                    throw new DomainException('Kelompok pengeluaran historis tidak valid.');
                }
                $amounts['total_expense'] = Money::add($amounts['total_expense'], $amount);
            } else {
                $key = match ($transaction->report_group) {
                    'friday' => 'friday_income',
                    'activity' => 'activity_income',
                    'qris' => 'qris_income',
                    'other_income' => 'other_income',
                    default => throw new DomainException('Kelompok pemasukan historis tidak valid.'),
                };
                $amounts[$key] = Money::add($amounts[$key], $amount);
            }
        }

        return array_merge([
            'mode' => 'preview_provisional',
            'period_start_at' => $start,
            'period_end_at' => $end,
        ], $this->reconciliation->bookTotals($amounts));
    }

    public function officialPeriod(string $startUtc, string $endUtc): never
    {
        throw new DomainException('Perhitungan resmi menunggu persetujuan cutoff, baseline, QRIS dan pemetaan pendapatan.');
    }

    private function balanceFromBaseline(OpeningBalance $baseline, string $boundary): string
    {
        $balance = Money::normalize($baseline->amount);
        $effective = $baseline->effective_at->format('Y-m-d H:i:s');
        foreach ($this->activeTransactions($effective, $boundary) as $transaction) {
            $amount = Money::positive($transaction->amount);
            $balance = $transaction->type === 'income'
                ? Money::add($balance, $amount) : Money::subtract($balance, $amount);
        }

        return $balance;
    }

    private function activeTransactions(string $start, string $end): iterable
    {
        return Transaction::query()->where('status', 'active')
            ->whereIn('type', ['income', 'expense'])
            ->where('transaction_at', '>=', $start)->where('transaction_at', '<', $end)
            ->orderBy('transaction_at')->orderBy('id')
            ->select(['id', 'type', 'report_group', 'amount'])->cursor();
    }

    private function baseline(string $boundary): OpeningBalance
    {
        $balances = OpeningBalance::query()->limit(2)->get();
        if ($balances->count() !== 1) {
            throw new DomainException('Saldo awal efektif tunggal belum tersedia.');
        }
        $baseline = $balances->first();
        if ($baseline->effective_at->format('Y-m-d H:i:s') > $boundary) {
            throw new DomainException('Periode mendahului waktu efektif saldo awal.');
        }

        return $baseline;
    }

    private function validUtc(string $value): string
    {
        if (! preg_match('/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\z/', $value)) {
            throw new InvalidArgumentException('Batas periode harus UTC dengan format YYYY-MM-DD HH:MM:SS.');
        }
        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d H:i:s', $value, 'UTC');
        } catch (\Throwable) {
            $date = false;
        }
        if (! $date || $date->format('Y-m-d H:i:s') !== $value) {
            throw new InvalidArgumentException('Batas periode UTC tidak valid.');
        }

        return $value;
    }
}
