<?php

namespace Tests\Performance;

use App\Models\FundAccount;
use App\Models\PaymentMethod;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\FinancialService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Explicit benchmark only; never included in the default PHPUnit suites. */
class FinanceBenchmarkMysqlTest extends TestCase
{
    public function test_1000_synthetic_transactions_on_isolated_mysql(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $name = 'administrasi_masjid_stage17_test';
        config(['database.connections.benchmark_mysql' => array_replace(config('database.connections.mysql'), [
            'database' => $name, 'url' => null,
        ])]);
        DB::setDefaultConnection('benchmark_mysql');
        $db = DB::connection();
        $this->assertSame('mysql', $db->getDriverName());
        $this->assertSame($name, $db->selectOne('SELECT DATABASE() AS name')->name);
        $this->assertSame(0, DB::table('opening_balances')->count(), 'Benchmark memakai database uji tanpa saldo awal.');
        $categoryId = TransactionCategory::query()->where('code', 'IN-01')->value('id');
        $accountId = FundAccount::query()->where('type', 'cash')->value('id');
        $methodId = PaymentMethod::query()->where('name', 'Cash')->value('id');
        $this->assertNotNull($categoryId);
        $this->assertNotNull($accountId);
        $this->assertNotNull($methodId);
        $prefix = 'PERF'.strtoupper(bin2hex(random_bytes(6)));
        $user = null;
        $openingId = null;
        $originalNow = CarbonImmutable::getTestNow();
        try {
            $user = User::factory()->create(['is_active' => true]);
            $openingId = DB::table('opening_balances')->insertGetId([
                'effective_at' => '2029-12-31 00:00:00', 'amount' => '0.00',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $rows = [];
            for ($i = 1; $i <= 1000; $i++) {
                $rows[] = [
                    'transaction_code' => $prefix.sprintf('%05d', $i),
                    'transaction_at' => '2030-01-15 00:00:00', 'type' => 'income',
                    'category_id' => $categoryId, 'report_group' => 'friday',
                    'source_account_id' => null, 'destination_account_id' => $accountId,
                    'payment_method_id' => $methodId, 'title' => 'Transaksi performa sintetis',
                    'amount' => '1.01', 'description' => null, 'status' => 'active',
                    'created_by' => $user->id, 'cancelled_at' => null, 'cancellation_reason' => null,
                    'created_at' => now(), 'updated_at' => now(),
                ];
                if (count($rows) === 100) {
                    DB::table('transactions')->insert($rows);
                    $rows = [];
                }
            }
            CarbonImmutable::setTestNow('2030-02-01 00:00:00 UTC');
            $begin = hrtime(true);
            $result = app(FinancialService::class)->previewPeriod('2030-01-01 00:00:00', '2030-02-01 00:00:00');
            $calculationMs = round((hrtime(true) - $begin) / 1_000_000, 2);
            $this->assertSame('1010.00', $result['total_income']);
            $this->withoutVite()->actingAs($user);
            $begin = hrtime(true);
            $this->get('/?year=2030&month=1')->assertOk();
            $dashboardMs = round((hrtime(true) - $begin) / 1_000_000, 2);
            fwrite(STDERR, "\nBENCHMARK stage18: 1000 transaksi sintetis, MySQL uji, financial={$calculationMs} ms, dashboard={$dashboardMs} ms; waktu server-side CLI saja.\n");
        } finally {
            CarbonImmutable::setTestNow($originalNow);
            DB::table('transactions')->where('transaction_code', 'like', $prefix.'%')->delete();
            if ($openingId !== null) {
                DB::table('opening_balances')->where('id', $openingId)->delete();
            }
            if ($user !== null) {
                DB::table('users')->where('id', $user->id)->delete();
            }
            DB::setDefaultConnection('sqlite');
            DB::purge('benchmark_mysql');
        }
    }
}
