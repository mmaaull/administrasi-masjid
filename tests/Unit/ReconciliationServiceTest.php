<?php

namespace Tests\Unit;

use App\Services\ReconciliationService;
use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ReconciliationServiceTest extends TestCase
{
    private function fixture(string $date): array
    {
        return match ($date) {
            '2026-12-11' => [
                'cash' => ['large' => '2100000.00', 'medium' => '1100000.00', 'small' => '280000.00', 'outside' => '242000.00'],
                'banks' => [['recorded_balance' => '19125487.00', 'adjustments' => [
                    ['type' => 'deduction', 'amount' => '220572.00'], ['type' => 'addition', 'amount' => '222000.00'],
                ]]],
                'book' => ['opening_book_balance' => '20309129.00', 'friday_income' => '1328000.00',
                    'activity_income' => '0.00', 'qris_income' => '713500.00', 'other_income' => '0.00', 'total_expense' => '2003000.00'],
            ],
            '2026-12-18' => [
                'cash' => ['large' => '2550000.00', 'medium' => '2050000.00', 'small' => '440000.00', 'outside' => '109000.00'],
                'banks' => [['recorded_balance' => '14033854.00', 'adjustments' => [
                    ['type' => 'deduction', 'amount' => '152375.00'],
                ]]],
                'book' => ['opening_book_balance' => '20347629.00', 'friday_income' => '2029500.00',
                    'activity_income' => '150000.00', 'qris_income' => '577372.00', 'other_income' => '0.00', 'total_expense' => '6493800.00'],
            ],
        };
    }

    public function test_manual_fixtures_match_all_expected_results(): void
    {
        $service = new ReconciliationService;
        $first = $service->calculate($this->fixture('2026-12-11'));
        $second = $service->calculate($this->fixture('2026-12-18'));
        foreach ([
            'total_cash' => ['3722000.00', '5149000.00'],
            'total_bank_balance' => ['19126915.00', '13881479.00'],
            'actual_balance' => ['22848915.00', '19030479.00'],
            'total_infaq' => ['2041500.00', '2756872.00'],
            'total_income' => ['2041500.00', '2756872.00'],
            'closing_book_balance' => ['20347629.00', '16610701.00'],
            'difference' => ['2501286.00', '2419778.00'],
        ] as $key => [$expectedFirst, $expectedSecond]) {
            $this->assertSame($expectedFirst, $first[$key], $key.' 11 Desember');
            $this->assertSame($expectedSecond, $second[$key], $key.' 18 Desember');
        }
        $this->assertSame($first['closing_book_balance'], $second['opening_book_balance']);
        $this->assertSame(['19126915.00'], $first['adjusted_banks']);
    }

    public function test_zero_negative_and_fractional_difference_without_floats(): void
    {
        $service = new ReconciliationService;
        $input = [
            'cash' => ['large' => '0', 'medium' => '0', 'small' => '0', 'outside' => '0'],
            'banks' => [],
            'book' => ['opening_book_balance' => '0', 'friday_income' => '0', 'activity_income' => '0',
                'qris_income' => '0', 'other_income' => '0', 'total_expense' => '0'],
        ];
        $zero = $service->calculate($input);
        $this->assertSame('0.00', $zero['actual_balance']);
        $this->assertSame('0.00', $zero['difference']);
        $input['banks'] = [['recorded_balance' => '1000.01', 'adjustments' => []]];
        $input['book']['opening_book_balance'] = '1001.00';
        $this->assertSame('-0.99', $service->calculate($input)['difference']);
        $input['banks'][0]['recorded_balance'] = '1000000.00';
        $input['book']['opening_book_balance'] = '1250000.00';
        $this->assertSame('-250000.00', $service->calculate($input)['difference']);
        $input['book']['opening_book_balance'] = '1000000.00';
        $this->assertSame('0.00', $service->calculate($input)['difference']);
    }

    public function test_other_income_and_multiple_bank_adjustments_are_counted_once(): void
    {
        $service = new ReconciliationService;
        $fixture = $this->fixture('2026-12-11');
        $fixture['book']['other_income'] = '100000.00';
        $fixture['banks'][] = ['recorded_balance' => '10.01', 'adjustments' => [
            ['type' => 'addition', 'amount' => '1.02'], ['type' => 'deduction', 'amount' => '0.03'],
        ]];
        $result = $service->calculate($fixture);
        $this->assertSame('2041500.00', $result['total_infaq']);
        $this->assertSame('2141500.00', $result['total_income']);
        $this->assertSame(['19126915.00', '11.00'], $result['adjusted_banks']);
        $this->assertSame('19126926.00', $result['total_bank_balance']);
    }

    public function test_blank_invalid_and_overflow_are_rejected(): void
    {
        $this->assertSame('0.00', Money::normalize('-0.00'));
        $this->assertSame('0.01', Money::add('0.00', '0.01'));
        foreach (['', '1.001', '1e3', '10000000000000000.00', '1,000.00'] as $value) {
            try {
                Money::normalize($value);
                $this->fail('Nominal tidak valid diterima: '.$value);
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
        $this->expectException(InvalidArgumentException::class);
        Money::add('9999999999999999.99', '0.01');
    }

    public function test_empty_input_is_different_from_explicit_zero(): void
    {
        $input = $this->fixture('2026-12-11');
        $input['cash']['small'] = '';
        $this->expectException(InvalidArgumentException::class);
        (new ReconciliationService)->calculate($input);
    }

    public function test_negative_cash_and_zero_bank_adjustment_are_rejected(): void
    {
        $service = new ReconciliationService;
        $input = $this->fixture('2026-12-11');
        $input['cash']['large'] = '-0.01';
        try {
            $service->calculate($input);
            $this->fail('Cash negatif diterima.');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }
        $input = $this->fixture('2026-12-11');
        $input['banks'][0]['adjustments'][0]['amount'] = '0.00';
        $this->expectException(InvalidArgumentException::class);
        $service->calculate($input);
    }
}
