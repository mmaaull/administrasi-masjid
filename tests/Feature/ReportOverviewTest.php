<?php

namespace Tests\Feature;

use App\Livewire\ReportOverview;
use App\Models\ExpenseAllocation;
use App\Models\FundAccount;
use App\Models\OpeningBalance;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Models\WeeklyReport;
use App\Models\WeeklyReportVersion;
use App\Services\ReportService;
use App\Services\TransactionService;
use Database\Seeders\FinancialMasterSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class ReportOverviewTest extends TestCase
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
        $this->withoutVite();
        $this->actingAs(User::factory()->create()->refresh());
    }

    private function transaction(string $type, string $group, string $time, string $amount, string $status = 'active', ?int $accountId = null): Transaction
    {
        $category = TransactionCategory::factory()->create(['type' => $type, 'report_group' => $group]);
        $accountId ??= FundAccount::factory()->create(['type' => 'cash'])->id;

        return Transaction::factory()->create([
            'created_by' => auth()->id(), 'type' => $type, 'report_group' => $group,
            'category_id' => $category->id, 'transaction_at' => $time,
            'amount' => $amount, 'status' => $status,
            'source_account_id' => $type === 'expense' ? $accountId : null,
            'destination_account_id' => $type === 'income' ? $accountId : null,
        ]);
    }

    public function test_calendar_wib_boundaries_split_expense_and_empty_month(): void
    {
        OpeningBalance::factory()->create(['effective_at' => '2029-12-01 00:00:00', 'amount' => '1000.00']);
        $this->transaction('income', 'friday', '2029-12-31 16:59:59', '10.00');
        $income = $this->transaction('income', 'activity', '2029-12-31 17:00:00', '100.00');
        $expense = $this->transaction('expense', 'expense', '2030-01-31 16:59:59', '40.00');
        $expense->source_account_id = null;
        $expense->save();
        foreach (['10.00', '30.00'] as $amount) {
            $part = new ExpenseAllocation;
            $part->transaction_id = $expense->id;
            $part->fund_account_id = FundAccount::factory()->create(['type' => 'bank'])->id;
            $part->amount = $amount;
            $part->save();
        }
        $this->transaction('income', 'other_income', '2030-01-31 17:00:00', '50.00');
        $this->transaction('income', 'friday', '2030-01-15 00:00:00', '999.00', 'cancelled');

        $service = app(ReportService::class);
        $january = $service->month(2030, 1);
        $this->assertSame('2029-12-31 17:00:00', $january['start_utc']);
        $this->assertSame('2030-01-31 17:00:00', $january['end_utc']);
        $this->assertSame('1010.00', $january['book']['opening_book_balance']);
        $this->assertSame('100.00', $january['total_income']);
        $this->assertSame('40.00', $january['total_expense']);
        $this->assertSame('1070.00', $january['book']['closing_book_balance']);
        $this->assertSame(2, $january['transaction_count']);
        $this->assertSame('40.00', collect($january['categories'])->firstWhere('type', 'expense')['amount']);
        $this->assertSame('40.00', collect($january['accounts'])->where('type', 'expense')->reduce(fn ($sum, $row) => bcadd($sum, $row['amount'], 2), '0.00'));
        $this->assertSame('100.00', collect($january['accounts'])->firstWhere('type', 'income')['amount']);
        $this->assertSame($income->destination_account_id, $income->fresh()->destination_account_id);

        $february = $service->month(2030, 2);
        $this->assertSame('1070.00', $february['book']['opening_book_balance']);
        $this->assertSame('50.00', $february['total_income']);
        $this->assertSame('1120.00', $february['book']['closing_book_balance']);
        $march = $service->month(2030, 3);
        $this->assertSame('1120.00', $march['book']['opening_book_balance']);
        $this->assertSame('1120.00', $march['book']['closing_book_balance']);
        $this->assertSame('0.00', $march['total_income']);
        $this->assertSame(0, $march['transaction_count']);
        $year = $service->year(2030);
        $this->assertSame('1010.00', $year['book']['opening_book_balance']);
        $this->assertSame('150.00', $year['total_income']);
        $this->assertSame('40.00', $year['total_expense']);
        $this->assertSame('1120.00', $year['book']['closing_book_balance']);
        $nextYear = $service->year(2031);
        $this->assertSame('1120.00', $nextYear['book']['opening_book_balance']);
        $this->assertSame('1120.00', $nextYear['book']['closing_book_balance']);
        $this->assertNull($march['last_inspection']);
    }

    public function test_weekly_final_draft_and_live_ledger_are_distinct_after_correction(): void
    {
        OpeningBalance::factory()->create(['effective_at' => '2029-12-01 00:00:00', 'amount' => '1000.00']);
        $report = WeeklyReport::factory()->create([
            'report_date' => '2030-01-04', 'period_start_at' => '2029-12-28 00:00:00',
            'period_end_at' => '2030-01-04 00:00:00', 'needs_revision' => true,
        ]);
        $final = WeeklyReportVersion::factory()->create([
            'weekly_report_id' => $report->id, 'status' => 'final', 'version_number' => 1,
            'closing_book_balance' => '1110.00', 'actual_balance' => '1100.00', 'difference' => '-10.00',
            'counted_at' => '2030-01-04 08:00:00',
        ]);
        $draft = WeeklyReportVersion::factory()->create([
            'weekly_report_id' => $report->id, 'status' => 'draft', 'version_number' => 2,
            'closing_book_balance' => '1010.00', 'actual_balance' => '1100.00', 'difference' => '90.00',
        ]);
        $this->transaction('income', 'friday', '2030-01-02 00:00:00', '10.00');
        $summary = app(ReportService::class)->week($report->id);
        $this->assertSame('1010.00', $summary['book']['closing_book_balance']);
        $this->assertSame('1110.00', $summary['final']->closing_book_balance);
        $this->assertSame($draft->id, $summary['draft']->id);
        $this->assertTrue($summary['report']->needs_revision);
        Livewire::test(ReportOverview::class, ['mode' => 'mingguan'])
            ->set('reportId', (string) $report->id)->call('applyFilters')
            ->assertSee('Final berlaku')->assertSee('Perlu revisi')->assertSee('Draft uji')
            ->assertSee('Rp1.110,00')->assertSee('Rp1.010,00');
        $this->assertSame('1110.00', $final->fresh()->closing_book_balance);
    }

    public function test_latest_inspection_status_filter_validation_and_access(): void
    {
        OpeningBalance::factory()->create(['effective_at' => '2029-12-01 00:00:00', 'amount' => '0.00']);
        $first = WeeklyReport::factory()->create(['report_date' => '2030-01-11']);
        WeeklyReportVersion::factory()->create(['weekly_report_id' => $first->id, 'status' => 'final',
            'counted_at' => '2030-01-11 08:00:00', 'actual_balance' => '10.00', 'difference' => '-0.99']);
        $second = WeeklyReport::factory()->create(['report_date' => '2030-01-18']);
        $draft = WeeklyReportVersion::factory()->create(['weekly_report_id' => $second->id, 'status' => 'draft',
            'counted_at' => '2030-01-18 08:00:00', 'actual_balance' => '20.00', 'difference' => '1.00']);
        $january = app(ReportService::class)->month(2030, 1);
        $this->assertSame($draft->id, $january['last_inspection']->id);
        Livewire::test(ReportOverview::class, ['mode' => 'bulanan'])->set('year', '2030')->set('month', '1')
            ->call('applyFilters')->assertSee('Draft uji')->assertSee('18-01-2030');
        Livewire::test(ReportOverview::class, ['mode' => 'bulanan'])->set('year', '2030')->set('month', '13')
            ->call('applyFilters')->assertSee('Bulan harus 1 sampai 12');
        auth()->logout();
        $this->get(route('reports.index', 'tahunan'))->assertRedirect(route('login'));
    }

    public function test_old_transaction_correction_updates_calendar_live_and_marks_final_without_overwriting_it(): void
    {
        $this->seed(FinancialMasterSeeder::class);
        OpeningBalance::factory()->create(['effective_at' => '2029-12-01 00:00:00', 'amount' => '1000.00']);
        $report = WeeklyReport::factory()->create(['report_date' => '2030-01-04',
            'period_start_at' => '2029-12-28 00:00:00', 'period_end_at' => '2030-01-04 00:00:00']);
        $version = WeeklyReportVersion::factory()->create(['weekly_report_id' => $report->id,
            'status' => 'final', 'closing_book_balance' => '1100.00']);
        $input = [
            'token' => (string) str()->uuid(), 'transaction_at' => '2030-01-02T07:00',
            'category_id' => TransactionCategory::query()->where('code', 'IN-01')->value('id'),
            'destination_account_id' => FundAccount::query()->where('type', 'cash')->value('id'),
            'payment_method_id' => PaymentMethod::query()->where('name', 'Cash')->value('id'),
            'title' => 'Penerimaan uji', 'amount' => '100.00', 'description' => 'Sintetis',
        ];
        $transactions = app(TransactionService::class);
        $transaction = $transactions->saveIncome($input, auth()->id());
        $service = app(ReportService::class);
        $this->assertSame('1100.00', $service->month(2030, 1)['book']['closing_book_balance']);
        $transactions->saveIncome(array_replace($input, ['amount' => '200.00', 'reason' => 'Koreksi sintetis']), auth()->id(), $transaction->id);
        $this->assertSame('1200.00', $service->month(2030, 1)['book']['closing_book_balance']);
        $this->assertSame('1200.00', $service->year(2030)['book']['closing_book_balance']);
        $this->assertSame('1100.00', $version->fresh()->closing_book_balance);
        $this->assertTrue($report->fresh()->needs_revision);
    }

    public function test_no_baseline_shows_flow_with_unavailable_book_balance(): void
    {
        $this->transaction('income', 'friday', '2030-01-02 00:00:00', '7.00');
        $summary = app(ReportService::class)->month(2030, 1);
        $this->assertNull($summary['book']);
        $this->assertSame('7.00', $summary['total_income']);
        Livewire::test(ReportOverview::class, ['mode' => 'bulanan'])->set('year', '2030')->set('month', '1')
            ->call('applyFilters')->assertSee('Saldo tulis belum dapat dihitung')
            ->assertSee('Rp7,00')->assertSee('Belum tersedia');
    }
}
