<?php

namespace App\Services;

use App\Support\Money;
use InvalidArgumentException;

class ReconciliationService
{
    public function bookTotals(array $book): array
    {
        $opening = Money::normalize($this->requiredString($book, 'opening_book_balance'));
        $friday = Money::nonNegative($this->requiredString($book, 'friday_income'));
        $activity = Money::nonNegative($this->requiredString($book, 'activity_income'));
        $qris = Money::nonNegative($this->requiredString($book, 'qris_income'));
        $other = Money::nonNegative($this->requiredString($book, 'other_income'));
        $expense = Money::nonNegative($this->requiredString($book, 'total_expense'));
        $infaq = Money::sum([$friday, $activity, $qris]);
        $income = Money::add($infaq, $other);

        return [
            'opening_book_balance' => $opening,
            'friday_income' => $friday,
            'activity_income' => $activity,
            'qris_income' => $qris,
            'other_income' => $other,
            'total_infaq' => $infaq,
            'total_income' => $income,
            'total_expense' => $expense,
            'closing_book_balance' => Money::subtract(Money::add($opening, $income), $expense),
        ];
    }

    public function calculate(array $input): array
    {
        if (! isset($input['cash']) || ! is_array($input['cash'])
            || ! array_key_exists('banks', $input) || ! is_array($input['banks'])
            || ! isset($input['book']) || ! is_array($input['book'])) {
            throw new InvalidArgumentException('Cash, rekening dan pembukuan harus diberikan secara lengkap.');
        }
        $large = Money::nonNegative($this->requiredString($input['cash'], 'large'));
        $medium = Money::nonNegative($this->requiredString($input['cash'], 'medium'));
        $small = Money::nonNegative($this->requiredString($input['cash'], 'small'));
        $outside = Money::nonNegative($this->requiredString($input['cash'], 'outside'));
        $cashTotal = Money::sum([$large, $medium, $small, $outside]);

        $bankTotals = [];
        foreach ($input['banks'] as $bank) {
            if (! is_array($bank) || ! array_key_exists('adjustments', $bank) || ! is_array($bank['adjustments'])) {
                throw new InvalidArgumentException('Setiap rekening membutuhkan daftar penyesuaian eksplisit.');
            }
            $adjusted = Money::nonNegative($this->requiredString($bank, 'recorded_balance'));
            foreach ($bank['adjustments'] as $adjustment) {
                if (! is_array($adjustment) || ! in_array($adjustment['type'] ?? null, ['addition', 'deduction'], true)) {
                    throw new InvalidArgumentException('Jenis penyesuaian rekening tidak valid.');
                }
                $amount = Money::positive($this->requiredString($adjustment, 'amount'));
                $adjusted = $adjustment['type'] === 'addition'
                    ? Money::add($adjusted, $amount) : Money::subtract($adjusted, $amount);
            }
            $bankTotals[] = $adjusted;
        }
        $bankTotal = Money::sum($bankTotals);
        $actual = Money::add($cashTotal, $bankTotal);
        $book = $this->bookTotals($input['book']);

        return array_merge($book, [
            'cash_large' => $large, 'cash_medium' => $medium, 'cash_small' => $small,
            'outside_cash' => $outside, 'total_cash' => $cashTotal,
            'adjusted_banks' => $bankTotals, 'total_bank_balance' => $bankTotal,
            'actual_balance' => $actual,
            'difference' => Money::subtract($actual, $book['closing_book_balance']),
        ]);
    }

    private function requiredString(array $input, string $key): string
    {
        if (! array_key_exists($key, $input) || ! is_string($input[$key]) || $input[$key] === '') {
            throw new InvalidArgumentException("Nilai {$key} harus diisi sebagai string desimal; nol harus ditulis eksplisit.");
        }

        return $input[$key];
    }
}
