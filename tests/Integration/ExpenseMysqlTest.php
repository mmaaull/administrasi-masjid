<?php

namespace Tests\Integration;

use App\Models\AuditLog;
use App\Models\ExpenseAllocation;
use App\Models\FundAccount;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Run explicitly against the pre-existing, isolated Stage 03 MySQL test schema. */
class ExpenseMysqlTest extends TestCase
{
    public function test_mysql_split_precision_constraints_and_rollback(): void
    {
        $this->assertTrue(app()->environment('testing'));
        config(['database.connections.stage07_test' => array_replace(config('database.connections.mysql'), [
            'database' => 'administrasi_masjid_stage03_test', 'url' => null,
        ])]);
        DB::purge('stage07_test');
        DB::setDefaultConnection('stage07_test');
        $db = DB::connection();
        $this->assertSame('mysql', $db->getDriverName());
        $this->assertSame('administrasi_masjid_stage03_test', $db->selectOne('SELECT DATABASE() AS name')->name);
        foreach (['transactions', 'expense_allocations', 'audit_logs'] as $table) {
            $this->assertTrue($db->getSchemaBuilder()->hasTable($table));
        }
        $db->beginTransaction();
        try {
            $actor = User::factory()->create();
            $category = TransactionCategory::factory()->create(['type' => 'expense', 'report_group' => 'expense']);
            $cash = FundAccount::factory()->create(['type' => 'cash']);
            $bank = FundAccount::factory()->create(['type' => 'bank']);
            $input = [
                'token' => (string) str()->uuid(), 'transaction_at' => '2031-01-03T07:00',
                'category_id' => $category->id, 'title' => 'MySQL pengeluaran uji',
                'amount' => '1000.01', 'description' => 'Sintetis', 'funding_mode' => 'split',
                'source_account_id' => null, 'payment_method_id' => null,
                'allocations' => [
                    ['fund_account_id' => $cash->id, 'amount' => '600.01'],
                    ['fund_account_id' => $bank->id, 'amount' => '400.00'],
                ],
            ];
            $service = app(TransactionService::class);
            $expense = $service->saveExpense($input, $actor->id);
            $this->assertSame($expense->id, $service->saveExpense($input, $actor->id)->id);
            $this->assertSame('1000.01', $expense->fresh()->amount);
            $this->assertSame('1000.01', $expense->expenseAllocations->reduce(fn ($sum, $row) => bcadd($sum, $row->amount, 2), '0.00'));
            $this->assertSame(1, Transaction::where('transaction_code', $expense->transaction_code)->count());
            $this->assertSame(1, AuditLog::where('auditable_type', Transaction::class)->where('auditable_id', $expense->id)->count());
            try {
                DB::transaction(function () use ($expense, $cash) {
                    $row = new ExpenseAllocation;
                    $row->transaction_id = $expense->id;
                    $row->fund_account_id = $cash->id;
                    $row->amount = '1.00';
                    $row->save();
                });
                $this->fail('MySQL menerima duplikasi akun alokasi.');
            } catch (QueryException) {
                $this->assertSame(2, ExpenseAllocation::where('transaction_id', $expense->id)->count());
            }
            try {
                DB::transaction(function () use ($expense) {
                    $row = new ExpenseAllocation;
                    $row->transaction_id = $expense->id;
                    $row->fund_account_id = FundAccount::factory()->create(['type' => 'cash'])->id;
                    $row->amount = '-1.00';
                    $row->save();
                });
                $this->fail('MySQL menerima alokasi negatif.');
            } catch (QueryException) {
                $this->assertSame(2, ExpenseAllocation::where('transaction_id', $expense->id)->count());
            }
        } finally {
            $db->rollBack();
            DB::setDefaultConnection('sqlite');
            DB::purge('stage07_test');
        }
    }
}
