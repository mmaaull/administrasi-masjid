<?php

namespace Tests\Integration;

use App\Models\ExpenseAllocation;
use App\Models\FundAccount;
use App\Models\OpeningBalance;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\FinancialService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Run explicitly against the existing isolated Stage 03 MySQL test schema. */
class FinancialMysqlTest extends TestCase
{
    public function test_mysql_ledger_precision_cutoff_and_split_once(): void
    {
        $this->assertTrue(app()->environment('testing'));
        config(['database.connections.stage09_test' => array_replace(config('database.connections.mysql'), [
            'database' => 'administrasi_masjid_stage03_test', 'url' => null,
        ])]);
        DB::purge('stage09_test');
        DB::setDefaultConnection('stage09_test');
        $db = DB::connection();
        $this->assertSame('mysql', $db->getDriverName());
        $this->assertSame('administrasi_masjid_stage03_test', $db->selectOne('SELECT DATABASE() AS name')->name);
        foreach (['transactions', 'opening_balances', 'expense_allocations'] as $table) {
            $this->assertTrue($db->getSchemaBuilder()->hasTable($table));
        }
        $this->assertSame(0, OpeningBalance::count(), 'Schema uji harus belum memiliki saldo awal.');
        $db->beginTransaction();
        try {
            OpeningBalance::factory()->create(['effective_at' => '2030-01-01 00:00:00', 'amount' => '1000.00']);
            $actor = User::factory()->create();
            $cash = FundAccount::factory()->create(['type' => 'cash']);
            $bank = FundAccount::factory()->create(['type' => 'bank']);
            $incomeCategory = TransactionCategory::factory()->create(['type' => 'income', 'report_group' => 'other_income']);
            $expenseCategory = TransactionCategory::factory()->create(['type' => 'expense', 'report_group' => 'expense']);
            Transaction::factory()->create(['created_by' => $actor->id, 'category_id' => $incomeCategory->id,
                'destination_account_id' => $cash->id, 'report_group' => 'other_income',
                'transaction_at' => '2030-01-01 00:00:00', 'amount' => '0.01']);
            Transaction::factory()->create(['created_by' => $actor->id, 'category_id' => $incomeCategory->id,
                'destination_account_id' => $cash->id, 'report_group' => 'other_income',
                'transaction_at' => '2030-01-01 12:00:00', 'amount' => '999.00', 'status' => 'cancelled']);
            $expense = Transaction::factory()->create(['created_by' => $actor->id, 'type' => 'expense',
                'category_id' => $expenseCategory->id, 'report_group' => 'expense',
                'source_account_id' => null, 'destination_account_id' => null,
                'transaction_at' => '2030-01-02 00:00:00', 'amount' => '0.02']);
            foreach ([$cash->id, $bank->id] as $accountId) {
                $allocation = new ExpenseAllocation;
                $allocation->transaction_id = $expense->id;
                $allocation->fund_account_id = $accountId;
                $allocation->amount = '0.01';
                $allocation->save();
            }
            $service = app(FinancialService::class);
            $this->assertSame('1000.01', $service->previewPeriod('2030-01-01 00:00:00', '2030-01-02 00:00:00')['closing_book_balance']);
            $second = $service->previewPeriod('2030-01-02 00:00:00', '2030-01-03 00:00:00');
            $this->assertSame('1000.01', $second['opening_book_balance']);
            $this->assertSame('0.02', $second['total_expense']);
            $this->assertSame('999.99', $second['closing_book_balance']);
            $this->assertSame('1000.01', $service->balanceBefore('2030-01-02 00:00:00'));
        } finally {
            $db->rollBack();
            DB::setDefaultConnection('sqlite');
            DB::purge('stage09_test');
        }
    }
}
