<?php

namespace Tests\Feature;

use App\Models\FundAccount;
use App\Models\OpeningBalance;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Models\WeeklyReport;
use App\Models\WeeklyReportVersion;
use App\Services\DashboardService;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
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
        CarbonImmutable::setTestNow('2030-02-15 12:00:00 UTC');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function transaction(string $type, string $time, string $amount, string $status = 'active'): Transaction
    {
        $category = TransactionCategory::factory()->create(['type' => $type, 'report_group' => $type === 'income' ? 'friday' : 'expense']);
        $account = FundAccount::factory()->create(['type' => 'cash']);

        return Transaction::factory()->create([
            'type' => $type, 'report_group' => $category->report_group, 'category_id' => $category->id,
            'transaction_at' => $time, 'amount' => $amount, 'status' => $status,
            'source_account_id' => $type === 'expense' ? $account->id : null,
            'destination_account_id' => $type === 'income' ? $account->id : null,
        ]);
    }

    public function test_empty_state_and_authorization(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_active' => true]));
        $this->get(route('dashboard'))->assertOk()->assertSee('Belum diperiksa')
            ->assertSee('Belum dijadwalkan')->assertSee('Belum ada transaksi aktif.')
            ->assertSee('Saldo awal efektif tunggal belum tersedia.');
        $this->get(route('dashboard', ['month' => 13, 'year' => 2030]))->assertSessionHasErrors('month');
    }

    public function test_dashboard_matches_ledger_report_and_inspection_status(): void
    {
        $this->actingAs(User::factory()->create(['is_active' => true]));
        OpeningBalance::factory()->create(['effective_at' => '2029-12-01 00:00:00', 'amount' => '1000.00']);
        $this->transaction('income', '2030-01-31 16:59:59', '10.01');
        $this->transaction('income', '2030-01-31 17:00:00', '100.02');
        $this->transaction('expense', '2030-02-01 00:00:00', '20.01');
        $this->transaction('income', '2030-02-02 00:00:00', '999.00', 'cancelled');
        $report = WeeklyReport::factory()->create(['report_date' => '2030-02-08', 'needs_revision' => true]);
        WeeklyReportVersion::factory()->create([
            'weekly_report_id' => $report->id, 'status' => 'final', 'version_number' => 1,
            'counted_at' => '2030-02-08 08:00:00', 'actual_balance' => '1080.02',
            'difference' => '-0.99', 'closing_book_balance' => '1081.01',
        ]);
        $dashboard = app(DashboardService::class)->summary(2030, 2);
        $reportSummary = app(ReportService::class)->month(2030, 2);
        $this->assertSame($reportSummary['total_income'], $dashboard['period']['total_income']);
        $this->assertSame($reportSummary['total_expense'], $dashboard['period']['total_expense']);
        $this->assertSame('1090.02', $dashboard['book']);
        $this->assertSame('100.02', $dashboard['flow']['rows'][1]['income']);
        $this->assertSame('20.01', $dashboard['flow']['rows'][1]['expense']);
        $this->assertSame('expense', $dashboard['recent']->first()->type);
        $this->assertCount(1, $dashboard['difference_chart']);
        $response = $this->get(route('dashboard', ['year' => 2030, 'month' => 2]))->assertOk()
            ->assertSee('Rp1.090,02')->assertSee('Rp1.080,02')->assertSee('−Rp0,99')
            ->assertSee('Perlu revisi')->assertSee('Draft tidak masuk grafik')
            ->assertSee('Rp100,02')->assertSee('Rp20,01');
        $this->assertSame(1, substr_count($response->getContent(), 'aria-label="Grafik arus masuk dan keluar"'));
        $this->assertSame(1, substr_count($response->getContent(), 'aria-label="Grafik selisih final"'));
    }

    public function test_draft_is_labeled_and_unapproved_cutoff_does_not_create_schedule(): void
    {
        $this->actingAs(User::factory()->create(['is_active' => true]));
        OpeningBalance::factory()->create(['effective_at' => '2029-12-01 00:00:00', 'amount' => '0.00']);
        $setting = new Setting;
        $setting->key = 'proposed_friday_boundary';
        $setting->value = '23:59';
        $setting->save();
        $report = WeeklyReport::factory()->create(['report_date' => '2030-02-08']);
        WeeklyReportVersion::factory()->create([
            'weekly_report_id' => $report->id, 'status' => 'draft',
            'counted_at' => '2030-02-08 08:00:00', 'actual_balance' => '0.00', 'difference' => '0.00',
        ]);
        $this->get(route('dashboard', ['year' => 2030, 'month' => 2]))->assertOk()
            ->assertSee('Draft uji')->assertSee('Snapshot, bukan saldo real-time')
            ->assertSee('Belum dijadwalkan')->assertSee('Belum ada selisih dari versi final')
            ->assertSee('Rp0,00');
    }
}
