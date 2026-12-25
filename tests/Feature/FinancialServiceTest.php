<?php

namespace Tests\Feature;

use App\Models\ExpenseAllocation;
use App\Models\FundAccount;
use App\Models\OpeningBalance;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Services\FinancialService;
use App\Services\PeriodService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinancialServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $db = DB::connection();
        if (! app()->environment('testing') || $db->getDriverName() !== 'sqlite'
            || $db->getDatabaseName() !== ':memory:' || $db->selectOne('PRAGMA database_list')->file !== '') {
            throw new \RuntimeException('Database test harus SQLite dalam memori.');
        }
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
    }

    private function transaction(string $type, string $group, string $time, string $amount, string $status = 'active'): Transaction
    {
        $category = TransactionCategory::factory()->create(['type' => $type, 'report_group' => $group]);

        return Transaction::factory()->create([
            'type' => $type, 'report_group' => $group, 'category_id' => $category->id,
            'transaction_at' => $time, 'amount' => $amount, 'status' => $status,
            'source_account_id' => $type === 'expense' ? FundAccount::factory()->create()->id : null,
            'destination_account_id' => $type === 'income' ? FundAccount::factory()->create()->id : null,
        ]);
    }

    public function test_baseline_period_groups_cancelled_and_split_are_counted_once(): void
    {
        OpeningBalance::factory()->create(['effective_at' => '2030-01-01 00:00:00', 'amount' => '1000.00']);
        $this->transaction('income', 'friday', '2029-12-31 23:59:59', '999.00');
        $this->transaction('income', 'friday', '2030-01-01 00:00:00', '100.00');
        $this->transaction('expense', 'expense', '2030-01-01 12:00:00', '20.00');
        $this->transaction('income', 'activity', '2030-01-02 00:00:00', '5.00');
        $this->transaction('income', 'qris', '2030-01-02 12:00:00', '2.00');
        $other = $this->transaction('income', 'other_income', '2030-01-02 13:00:00', '3.00');
        $split = $this->transaction('expense', 'expense', '2030-01-02 14:00:00', '4.00');
        $split->source_account_id = null;
        $split->save();
        foreach (['1.50', '2.50'] as $amount) {
            $child = new ExpenseAllocation;
            $child->transaction_id = $split->id;
            $child->fund_account_id = FundAccount::factory()->create()->id;
            $child->amount = $amount;
            $child->save();
        }
        $this->transaction('income', 'friday', '2030-01-02 15:00:00', '99.00', 'cancelled');
        $this->transaction('income', 'friday', '2030-01-03 00:00:00', '500.00');
        $service = app(FinancialService::class);
        $this->assertSame('1080.00', $service->balanceBefore('2030-01-02 00:00:00'));
        $period = $service->previewPeriod('2030-01-02 00:00:00', '2030-01-03 00:00:00');
        $this->assertSame('preview_provisional', $period['mode']);
        foreach (['opening_book_balance' => '1080.00', 'friday_income' => '0.00', 'activity_income' => '5.00',
            'qris_income' => '2.00', 'other_income' => '3.00', 'total_infaq' => '7.00',
            'total_income' => '10.00', 'total_expense' => '4.00', 'closing_book_balance' => '1086.00'] as $key => $expected) {
            $this->assertSame($expected, $period[$key], $key);
        }
        $this->assertSame('1086.00', $service->balanceBefore('2030-01-03 00:00:00'));
        $this->assertSame('1586.00', $service->previewPeriod('2030-01-03 00:00:00', '2030-01-04 00:00:00')['closing_book_balance']);
        $other->category->report_group = 'friday';
        $other->category->save();
        $this->assertSame('3.00', $service->previewPeriod('2030-01-02 00:00:00', '2030-01-03 00:00:00')['other_income']);
    }

    public function test_empty_period_correction_and_precise_cutoff_across_year(): void
    {
        OpeningBalance::factory()->create(['effective_at' => '2030-12-01 00:00:00', 'amount' => '20309129.00']);
        $periods = app(PeriodService::class);
        $first = $periods->friday('2030-12-27', '00:00');
        $second = $periods->friday('2031-01-03', '00:00');
        $this->assertSame($first['period_end_at'], $second['period_start_at']);
        $this->transaction('income', 'friday', '2030-12-26 16:59:59', '2041500.00');
        $this->transaction('expense', 'expense', '2030-12-26 16:59:59', '2003000.00');
        $service = app(FinancialService::class);
        $this->assertSame('20347629.00', $service->balanceBefore($first['period_end_at']));
        $this->assertSame('20347629.00', $service->previewPeriod($second['period_start_at'], $second['period_end_at'])['closing_book_balance']);
        $correction = $this->transaction('expense', 'expense', '2030-12-26 16:59:59', '100000.00');
        $this->assertSame('20247629.00', $service->previewPeriod($second['period_start_at'], $second['period_end_at'])['opening_book_balance']);
        $correction->status = 'cancelled';
        $correction->save();
        $this->assertSame('20347629.00', $service->balanceBefore($second['period_start_at']));
        $atCutoff = $this->transaction('income', 'activity', $second['period_start_at'], '0.01');
        $this->assertSame('20347629.01', $service->previewPeriod($second['period_start_at'], $second['period_end_at'])['closing_book_balance']);
        $this->assertSame('20347629.00', $service->balanceBefore($second['period_start_at']));
        $atCutoff->status = 'cancelled';
        $atCutoff->save();
        $this->assertSame('20347629.00', $service->previewPeriod($second['period_start_at'], $second['period_end_at'])['closing_book_balance']);
    }

    public function test_missing_or_invalid_configuration_blocks_ledger_and_official_mode(): void
    {
        $service = app(FinancialService::class);
        try {
            $service->previewPeriod('2030-01-01 00:00:00', '2030-01-02 00:00:00');
            $this->fail('Saldo awal kosong diterima.');
        } catch (\DomainException) {
            $this->assertSame(0, Transaction::count());
        }
        OpeningBalance::factory()->create(['effective_at' => '2030-01-02 00:00:00']);
        foreach ([['2030-01-01 00:00:00', '2030-01-03 00:00:00'], ['2030-01-03 00:00:00', '2030-01-03 00:00:00']] as [$start, $end]) {
            try {
                $service->previewPeriod($start, $end);
                $this->fail('Periode tidak valid diterima.');
            } catch (\DomainException|\InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
        $this->expectException(\DomainException::class);
        $service->officialPeriod('2030-01-02 00:00:00', '2030-01-03 00:00:00');
    }
}
