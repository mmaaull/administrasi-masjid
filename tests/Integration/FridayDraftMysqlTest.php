<?php

namespace Tests\Integration;

use App\Models\CashDenomination;
use App\Models\FundAccount;
use App\Models\OpeningBalance;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WeeklyReport;
use App\Services\FridayDraftService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Run explicitly against the isolated Stage 03 MySQL test schema. */
class FridayDraftMysqlTest extends TestCase
{
    public function test_draft_children_decimal_and_reload_on_mysql_with_rollback(): void
    {
        $this->assertTrue(app()->environment('testing'));
        config(['database.connections.stage10_test' => array_replace(config('database.connections.mysql'), [
            'database' => 'administrasi_masjid_stage03_test', 'url' => null,
        ])]);
        DB::purge('stage10_test');
        DB::setDefaultConnection('stage10_test');
        $db = DB::connection();
        $this->assertSame('mysql', $db->getDriverName());
        $this->assertSame('administrasi_masjid_stage03_test', $db->selectOne('SELECT DATABASE() AS name')->name);
        foreach (['weekly_reports', 'weekly_report_versions', 'cash_counts', 'bank_counts', 'bank_adjustments'] as $table) {
            $this->assertTrue($db->getSchemaBuilder()->hasTable($table));
        }
        $this->assertSame(0, OpeningBalance::count(), 'Schema uji harus belum memiliki saldo awal.');
        $this->assertSame(0, WeeklyReport::count(), 'Schema uji harus belum memiliki laporan.');
        $db->beginTransaction();
        try {
            $actor = User::factory()->create();
            OpeningBalance::factory()->create(['effective_at' => '2029-12-01 00:00:00', 'amount' => '1000.00']);
            $cash = [];
            foreach (['Besar' => [50000, 100000], 'Sedang' => [5000, 10000, 20000], 'Kecil' => [1000, 2000]] as $name => $values) {
                $group = CashDenomination::query()->where('name', $name)->first()
                    ?? CashDenomination::factory()->create(['name' => $name, 'denominations' => $values]);
                $this->assertSame($values, $group->denominations);
                $cash[(string) $group->id] = $name === 'Besar' ? '0' : '0.01';
            }
            $bank = FundAccount::factory()->create(['type' => 'bank']);
            $form = [
                'report_date' => '2030-01-04', 'cutoff' => '00:00', 'counted_at' => '2030-01-04T08:00',
                'cash' => $cash, 'outside_cash' => '0', 'discrepancy_notes' => 'Data sintetis',
                'banks' => [[
                    'fund_account_id' => (string) $bank->id, 'recorded_balance' => '999.98',
                    'adjustments' => [
                        ['type' => 'addition', 'amount' => '0.02', 'description' => 'Uji tambah'],
                        ['type' => 'deduction', 'amount' => '0.01', 'description' => 'Uji kurang'],
                    ],
                ]],
            ];
            $service = app(FridayDraftService::class);
            $version = $service->save($form, $actor->id);
            $this->assertSame('1000.01', $version->actual_balance);
            $this->assertSame('0.01', $version->difference);
            $this->assertSame(3, $version->cashCounts()->count());
            $this->assertSame(2, $version->bankCounts()->first()->adjustments()->count());
            $this->assertSame(0, Transaction::count());
            $form['banks'][0]['recorded_balance'] = '';
            $version = $service->save($form, $actor->id, $version->id);
            $this->assertNull($version->actual_balance);
            $this->assertNull($version->bankCounts()->first()->recorded_balance);
            $this->assertSame(1, WeeklyReport::count());
        } finally {
            $db->rollBack();
            DB::setDefaultConnection('sqlite');
            DB::purge('stage10_test');
        }
    }
}
