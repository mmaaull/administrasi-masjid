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
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Run explicitly against the pre-existing, isolated Stage 03 MySQL test schema. */
class ExpenseMysqlTest extends TestCase
{
    public function test_mysql_single_source_precision_and_legacy_allocation_constraints(): void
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
            $category = TransactionCategory::query()->where('code', 'EX-03')->first()
                ?? TransactionCategory::factory()->create(['code' => 'EX-03', 'name' => 'Bisyarah', 'type' => 'expense', 'report_group' => 'expense']);
            $cash = FundAccount::factory()->create(['type' => 'cash']);
            $bank = FundAccount::factory()->create(['type' => 'bank']);
            $input = [
                'token' => (string) str()->uuid(), 'transaction_at' => '2031-01-03T07:00',
                'category_id' => $category->id, 'title' => 'MySQL pengeluaran uji',
                'amount' => '1000.01', 'description' => 'Sintetis', 'source_account_id' => $cash->id,
            ];
            $service = app(TransactionService::class);
            $expense = $service->saveExpense($input, $actor->id);
            $this->assertSame($expense->id, $service->saveExpense($input, $actor->id)->id);
            $this->assertSame('1000.01', $expense->fresh()->amount);
            $this->assertNull($expense->payment_method_id);
            $this->assertSame(0, $expense->expenseAllocations()->count());
            $this->assertSame(1, Transaction::where('transaction_code', $expense->transaction_code)->count());
            $this->assertSame(1, AuditLog::where('auditable_type', Transaction::class)->where('auditable_id', $expense->id)->count());
            try {
                $service->saveExpense(array_replace($input, ['token' => (string) str()->uuid(), 'funding_mode' => 'split']), $actor->id);
                $this->fail('Pembayaran gabungan diterima.');
            } catch (ValidationException) {
                $this->assertSame(1, Transaction::where('title', 'MySQL pengeluaran uji')->count());
            }
            $legacy = Transaction::factory()->create([
                'type' => 'expense', 'category_id' => $category->id, 'report_group' => 'expense',
                'source_account_id' => null, 'destination_account_id' => null, 'created_by' => $actor->id,
            ]);
            ExpenseAllocation::factory()->create(['transaction_id' => $legacy->id, 'fund_account_id' => $cash->id, 'amount' => '600.01']);
            ExpenseAllocation::factory()->create(['transaction_id' => $legacy->id, 'fund_account_id' => $bank->id, 'amount' => '400.00']);
            try {
                DB::transaction(function () use ($legacy, $cash) {
                    $row = new ExpenseAllocation;
                    $row->transaction_id = $legacy->id;
                    $row->fund_account_id = $cash->id;
                    $row->amount = '1.00';
                    $row->save();
                });
                $this->fail('MySQL menerima duplikasi akun alokasi.');
            } catch (QueryException) {
                $this->assertSame(2, ExpenseAllocation::where('transaction_id', $legacy->id)->count());
            }
            try {
                DB::transaction(function () use ($legacy) {
                    $row = new ExpenseAllocation;
                    $row->transaction_id = $legacy->id;
                    $row->fund_account_id = FundAccount::factory()->create(['type' => 'cash'])->id;
                    $row->amount = '-1.00';
                    $row->save();
                });
                $this->fail('MySQL menerima alokasi negatif.');
            } catch (QueryException) {
                $this->assertSame(2, ExpenseAllocation::where('transaction_id', $legacy->id)->count());
            }
        } finally {
            $db->rollBack();
            DB::setDefaultConnection('sqlite');
            DB::purge('stage07_test');
        }
    }
}
