<?php

namespace Tests\Integration;

use App\Models\ExpenseAllocation;
use App\Models\FundAccount;
use App\Models\OpeningBalance;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Run explicitly against the isolated Stage 03 MySQL test schema. */
class ReportOverviewMysqlTest extends TestCase
{
    public function test_mysql_calendar_boundaries_decimal_and_split_account_totals(): void
    {
        $this->assertTrue(app()->environment('testing'));
        config(['database.connections.stage13_test' => array_replace(config('database.connections.mysql'), [
            'database' => 'administrasi_masjid_stage03_test', 'url' => null,
        ])]);
        DB::purge('stage13_test');
        DB::setDefaultConnection('stage13_test');
        $db = DB::connection();
        $this->assertSame('mysql', $db->getDriverName());
        $this->assertSame('administrasi_masjid_stage03_test', $db->selectOne('SELECT DATABASE() AS name')->name);
        foreach (['transactions', 'opening_balances', 'expense_allocations'] as $table) {
            $this->assertTrue($db->getSchemaBuilder()->hasTable($table));
        }
        $this->assertSame(0, OpeningBalance::count(), 'Schema uji harus belum memiliki saldo awal.');
        $db->beginTransaction();
        try {
            $actor = User::factory()->create();
            $bank = FundAccount::factory()->create(['type' => 'bank']);
            $cash = FundAccount::factory()->create(['type' => 'cash']);
            $incomeCategory = TransactionCategory::factory()->create(['type' => 'income', 'report_group' => 'friday']);
            $expenseCategory = TransactionCategory::factory()->create(['type' => 'expense', 'report_group' => 'expense']);
            OpeningBalance::factory()->create(['effective_at' => '2029-12-01 00:00:00', 'amount' => '1000.00']);
            foreach ([['2029-12-31 16:59:59', '0.01'], ['2029-12-31 17:00:00', '0.02'], ['2030-01-31 17:00:00', '0.04']] as [$time, $amount]) {
                Transaction::factory()->create(['created_by' => $actor->id, 'type' => 'income',
                    'category_id' => $incomeCategory->id, 'report_group' => 'friday',
                    'destination_account_id' => $bank->id, 'transaction_at' => $time, 'amount' => $amount]);
            }
            $expense = Transaction::factory()->create(['created_by' => $actor->id, 'type' => 'expense',
                'category_id' => $expenseCategory->id, 'report_group' => 'expense',
                'source_account_id' => null, 'payment_method_id' => null,
                'transaction_at' => '2030-01-31 16:59:59', 'amount' => '0.03']);
            foreach ([[$bank->id, '0.01'], [$cash->id, '0.02']] as [$accountId, $amount]) {
                $allocation = new ExpenseAllocation;
                $allocation->transaction_id = $expense->id;
                $allocation->fund_account_id = $accountId;
                $allocation->amount = $amount;
                $allocation->save();
            }
            $service = app(ReportService::class);
            $jan = $service->month(2030, 1);
            $this->assertSame('1000.01', $jan['book']['opening_book_balance']);
            $this->assertSame('0.02', $jan['total_income']);
            $this->assertSame('0.03', $jan['total_expense']);
            $this->assertSame('1000.00', $jan['book']['closing_book_balance']);
            $this->assertSame(2, $jan['transaction_count']);
            $this->assertSame('0.03', collect($jan['accounts'])->where('type', 'expense')
                ->reduce(fn ($sum, $row) => bcadd($sum, $row['amount'], 2), '0.00'));
            $feb = $service->month(2030, 2);
            $this->assertSame('1000.00', $feb['book']['opening_book_balance']);
            $this->assertSame('0.04', $feb['total_income']);
        } finally {
            $db->rollBack();
            DB::setDefaultConnection('sqlite');
            DB::purge('stage13_test');
        }
    }
}
