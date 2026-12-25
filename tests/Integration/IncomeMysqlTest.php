<?php

namespace Tests\Integration;

use App\Models\AuditLog;
use App\Models\FundAccount;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Run explicitly against the pre-existing, isolated Stage 03 MySQL test schema. */
class IncomeMysqlTest extends TestCase
{
    public function test_mysql_idempotency_decimal_and_atomic_audit(): void
    {
        $this->assertTrue(app()->environment('testing'));
        config(['database.connections.stage06_test' => array_replace(config('database.connections.mysql'), [
            'database' => 'administrasi_masjid_stage03_test',
            'url' => null,
        ])]);
        DB::purge('stage06_test');
        DB::setDefaultConnection('stage06_test');
        $db = DB::connection();
        $this->assertSame('mysql', $db->getDriverName());
        $this->assertSame('administrasi_masjid_stage03_test', $db->selectOne('SELECT DATABASE() AS name')->name);
        foreach (['users', 'transactions', 'transaction_categories', 'fund_accounts', 'payment_methods', 'audit_logs'] as $table) {
            $this->assertTrue($db->getSchemaBuilder()->hasTable($table));
        }
        $db->beginTransaction();
        try {
            $actor = User::factory()->create();
            $category = TransactionCategory::factory()->create(['type' => 'income', 'report_group' => 'friday']);
            $account = FundAccount::factory()->create(['type' => 'cash']);
            $method = PaymentMethod::factory()->create(['name' => 'Cash sintetis '.str()->random(8)]);
            $input = [
                'token' => (string) str()->uuid(), 'transaction_at' => '2031-01-03T07:00',
                'category_id' => $category->id, 'destination_account_id' => $account->id,
                'payment_method_id' => $method->id, 'title' => 'MySQL uji',
                'amount' => '1000.01', 'description' => 'Sintetis',
            ];
            $service = app(TransactionService::class);
            $first = $service->saveIncome($input, $actor->id);
            $this->assertSame($first->id, $service->saveIncome($input, $actor->id)->id);
            $this->assertSame('1000.01', $first->fresh()->amount);
            $this->assertSame(1, Transaction::where('transaction_code', $first->transaction_code)->count());
            try {
                DB::transaction(fn () => Transaction::factory()->create([
                    'transaction_code' => $first->transaction_code,
                    'category_id' => $category->id,
                    'destination_account_id' => $account->id,
                    'created_by' => $actor->id,
                ]));
                $this->fail('MySQL menerima kode transaksi duplikat.');
            } catch (QueryException) {
                $this->assertSame(1, Transaction::where('transaction_code', $first->transaction_code)->count());
            }
            $this->assertSame(1, AuditLog::where('auditable_type', Transaction::class)->where('auditable_id', $first->id)->count());
        } finally {
            $db->rollBack();
            DB::setDefaultConnection('sqlite');
            DB::purge('stage06_test');
        }
    }
}
