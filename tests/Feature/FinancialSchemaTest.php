<?php

namespace Tests\Feature;

use App\Models\CashCount;
use App\Models\CashDenomination;
use App\Models\ExpenseAllocation;
use App\Models\FundAccount;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Models\WeeklyReport;
use App\Models\WeeklyReportVersion;
use App\Services\WeeklyReportPeriodService;
use Database\Seeders\FinancialMasterSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FinancialSchemaTest extends TestCase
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

    public function test_domain_schema_and_relationships_exist(): void
    {
        foreach ([
            'users', 'transaction_categories', 'fund_accounts', 'payment_methods', 'transactions',
            'opening_balances', 'cash_denominations', 'weekly_reports', 'weekly_report_versions',
            'weekly_report_items', 'cash_counts', 'bank_counts', 'bank_adjustments', 'settings', 'audit_logs',
            'expense_allocations',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }

        $transaction = Transaction::factory()->create();
        $this->assertSame($transaction->category_id, $transaction->category->id);
        $this->assertSame($transaction->destination_account_id, $transaction->destinationAccount->id);
        $this->assertSame($transaction->created_by, $transaction->creator->id);
        $this->assertCount(1, $transaction->creator->transactions);
        $this->assertSame('100.00', $transaction->amount);
        $this->assertSame('100.00', $transaction->fresh()->amount);

        $version = WeeklyReportVersion::factory()->create();
        $this->assertSame($version->weekly_report_id, $version->report->id);
        $this->assertCount(1, $version->creator->reportVersions);
        $this->assertNull($version->actual_balance);
    }

    public function test_master_seeder_is_idempotent_and_avoids_financial_defaults(): void
    {
        $this->seed(FinancialMasterSeeder::class);
        $counts = [
            TransactionCategory::count(), FundAccount::count(), PaymentMethod::count(), CashDenomination::count(),
        ];
        $this->seed(FinancialMasterSeeder::class);
        $this->assertSame($counts, [
            TransactionCategory::count(), FundAccount::count(), PaymentMethod::count(), CashDenomination::count(),
        ]);
        $this->assertSame([8, 2, 3, 3], $counts);
        $this->assertSame('Infaq Jumat Cash', TransactionCategory::where('code', 'IN-01')->value('name'));
        $this->assertSame('Infaq Jumat QRIS', TransactionCategory::where('code', 'IN-03')->value('name'));
        $this->assertSame('Lainnya', TransactionCategory::where('code', 'IN-06')->value('name'));
        $this->assertSame(['Bisyarah', 'Operasional Masjid', 'Lainnya'],
            TransactionCategory::where('type', 'expense')->orderBy('code')->pluck('name')->all());
        $this->assertTrue(TransactionCategory::where('code', 'IN-03')->firstOrFail()->is_active);
        $this->assertFalse(TransactionCategory::where('code', 'IN-04')->firstOrFail()->is_active);
        $this->assertSame('activity', TransactionCategory::where('code', 'IN-04')->firstOrFail()->report_group);
        $this->assertSame(0, User::count());
        $this->assertSame(0, Transaction::count());
        $this->assertSame(0, WeeklyReport::count());
        $this->assertSame(0, DB::table('opening_balances')->count());
        $this->assertSame(0, DB::table('settings')->count());
        $this->assertNull(FundAccount::where('type', 'bank')->firstOrFail()->account_number);
    }

    public function test_unique_child_and_restricted_history_constraints(): void
    {
        $version = WeeklyReportVersion::factory()->create();
        $denomination = CashDenomination::factory()->create();
        CashCount::factory()->create([
            'weekly_report_version_id' => $version->id, 'cash_denomination_id' => $denomination->id,
        ]);
        $this->expectException(QueryException::class);
        CashCount::factory()->create([
            'weekly_report_version_id' => $version->id, 'cash_denomination_id' => $denomination->id,
        ]);
    }

    public function test_referenced_master_cannot_be_removed(): void
    {
        $transaction = Transaction::factory()->create();
        $this->expectException(QueryException::class);
        $transaction->category->delete();
    }

    public function test_expense_allocation_relations_and_snapshot_are_available(): void
    {
        $allocation = ExpenseAllocation::factory()->create();
        $this->assertSame('100.00', $allocation->amount);
        $this->assertSame($allocation->transaction_id, $allocation->transaction->id);
        $this->assertSame($allocation->fund_account_id, $allocation->fundAccount->id);
        $this->assertCount(1, $allocation->transaction->expenseAllocations);
        $this->assertCount(1, $allocation->fundAccount->expenseAllocations);
        $this->assertTrue(Schema::hasColumn('weekly_report_items', 'source_allocations_snapshot'));
    }

    public function test_expense_allocation_rejects_duplicate_account(): void
    {
        $allocation = ExpenseAllocation::factory()->create();
        $this->expectException(QueryException::class);
        ExpenseAllocation::factory()->create([
            'transaction_id' => $allocation->transaction_id,
            'fund_account_id' => $allocation->fund_account_id,
        ]);
    }

    public function test_period_service_prevents_overlap_and_accepts_touching_boundaries(): void
    {
        $service = app(WeeklyReportPeriodService::class);
        $service->create('WK-01', '2030-01-04', '2030-01-01 00:00:00', '2030-01-04 00:00:00');
        $service->create('WK-02', '2030-01-11', '2030-01-04 00:00:00', '2030-01-11 00:00:00');
        try {
            $service->create('WK-03', '2030-01-18', '2030-01-03 00:00:00', '2030-01-05 00:00:00');
            $this->fail('Overlapping period was stored.');
        } catch (ValidationException $exception) {
            $this->assertSame(2, WeeklyReport::count());
        }
    }
}
