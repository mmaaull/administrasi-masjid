<?php

namespace Tests\Feature;

use App\Models\BankAdjustment;
use App\Models\BankCount;
use App\Models\CashCount;
use App\Models\FundAccount;
use App\Models\OpeningBalance;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Models\WeeklyReport;
use App\Models\WeeklyReportItem;
use App\Models\WeeklyReportVersion;
use App\Services\ExportService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class ExportTest extends TestCase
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

    private function admin(): void
    {
        $this->actingAs(User::factory()->create(['is_active' => true]));
    }

    private function transaction(string $type, string $time, string $amount, string $title, string $status = 'active'): Transaction
    {
        $category = TransactionCategory::factory()->create(['type' => $type, 'report_group' => $type === 'income' ? 'friday' : 'expense']);
        $account = FundAccount::factory()->create(['type' => 'cash']);

        return Transaction::factory()->create([
            'type' => $type, 'report_group' => $category->report_group, 'category_id' => $category->id,
            'transaction_at' => $time, 'amount' => $amount, 'title' => $title, 'status' => $status,
            'source_account_id' => $type === 'expense' ? $account->id : null,
            'destination_account_id' => $type === 'income' ? $account->id : null,
        ]);
    }

    private function openXlsx(TestResponse $response): Spreadsheet
    {
        $path = $response->baseResponse->getFile()->getPathname();
        $spreadsheet = IOFactory::load($path);
        unlink($path); // The HTTP sender normally deletes this private temporary file after delivery.

        return $spreadsheet;
    }

    public function test_guest_is_denied_and_parameters_are_validated(): void
    {
        $this->get(route('reports.export', ['mode' => 'bulanan', 'format' => 'pdf']))->assertRedirect(route('login'));
        $this->get(route('transactions.export', ['format' => 'xlsx']))->assertRedirect(route('login'));
        $this->admin();
        $this->get(route('reports.export', ['mode' => 'mingguan', 'format' => 'preview']))->assertSessionHasErrors('report');
        $this->get(route('reports.export', ['mode' => 'bulanan', 'format' => 'preview', 'month' => 13]))->assertSessionHasErrors('month');
        $this->get(route('transactions.export', ['format' => 'preview', 'from' => '2030-02-20', 'until' => '2030-02-01']))->assertSessionHasErrors();
    }

    public function test_large_export_requires_narrower_filter_before_rendering_file(): void
    {
        $this->admin();
        $this->transaction('income', '2030-02-01 00:00:00', '1.00', 'Baris A');
        $this->transaction('income', '2030-02-02 00:00:00', '2.00', 'Baris B');
        config(['export.max_rows' => 1]);
        $this->get(route('transactions.export', ['format' => 'xlsx']))->assertSessionHasErrors('filter');
        $this->get(route('reports.export', ['mode' => 'bulanan', 'format' => 'pdf', 'year' => 2030, 'month' => 2]))
            ->assertSessionHasErrors('filter');
        $this->get(route('transactions.export', ['format' => 'preview', 'from' => '2030-02-01', 'until' => '2030-02-01']))
            ->assertOk()->assertSee('Baris A')->assertDontSee('Baris B');
    }

    public function test_calendar_preview_pdf_xlsx_and_formula_injection(): void
    {
        $this->admin();
        OpeningBalance::factory()->create(['effective_at' => '2029-12-01 00:00:00', 'amount' => '1000.00']);
        $this->transaction('income', '2030-01-31 16:59:59', '10.00', 'Januari');
        $this->transaction('income', '2030-01-31 17:00:00', '100.01', '=HYPERLINK("evil") <script>Masjid</script> – Wakaf');
        $this->transaction('expense', '2030-02-01 00:00:00', '20.02', 'Biaya listrik');
        $this->transaction('income', '2030-02-02 00:00:00', '999.00', 'Batal', 'cancelled');
        $query = ['year' => 2030, 'month' => 2];
        $data = app(ExportService::class)->report('bulanan', $query);
        $this->assertSame('100.01', $data['income']);
        $this->assertSame('20.02', $data['expense']);
        $this->assertSame('1089.99', $data['book']['closing_book_balance']);

        $preview = $this->get(route('reports.export', ['mode' => 'bulanan', 'format' => 'preview', ...$query]));
        $preview->assertOk()->assertSee('Rp100,01')->assertSee('Rp20,02')->assertSee('Rp1.089,99')
            ->assertSee('data-copy-report')->assertSee('HYPERLINK')
            ->assertDontSee('<script>Masjid</script>', false)
            ->assertDontSee('Batal');
        $this->get(route('reports.export', ['mode' => 'bulanan', 'format' => 'print', ...$query]))
            ->assertOk()->assertSee('data-print-report');
        $pdf = $this->get(route('reports.export', ['mode' => 'bulanan', 'format' => 'pdf', ...$query]));
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('no-store', $pdf->headers->get('Cache-Control'));
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertStringContainsString('%%EOF', $pdf->getContent());

        $xlsx = $this->get(route('reports.export', ['mode' => 'bulanan', 'format' => 'xlsx', ...$query]));
        $xlsx->assertOk()->assertDownload();
        $this->assertStringContainsString('no-store', $xlsx->headers->get('Cache-Control'));
        $spreadsheet = $this->openXlsx($xlsx);
        $sheet = $spreadsheet->getActiveSheet();
        $cells = $sheet->toArray();
        $this->assertTrue(collect($cells)->flatten()->contains('Rp1.089,99'));
        $this->assertTrue(collect($cells)->flatten()->contains('=HYPERLINK("evil") <script>Masjid</script> – Wakaf'));
        foreach ($sheet->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $this->assertNotSame(DataType::TYPE_FORMULA, $cell->getDataType());
            }
        }
        $spreadsheet->disconnectWorksheets();
    }

    public function test_weekly_snapshot_keeps_old_values_and_history_filter_is_preserved(): void
    {
        $this->admin();
        OpeningBalance::factory()->create(['effective_at' => '2029-12-01 00:00:00', 'amount' => '1000.00']);
        $transaction = $this->transaction('income', '2030-02-02 00:00:00', '100.00', 'Pemasukan awal');
        $week = WeeklyReport::factory()->create(['report_date' => '2030-02-08', 'period_start_at' => '2030-02-01 00:00:00',
            'period_end_at' => '2030-02-08 00:00:00', 'needs_revision' => true]);
        $version = WeeklyReportVersion::factory()->create([
            'weekly_report_id' => $week->id, 'version_number' => 1, 'status' => 'draft',
            'counted_at' => '2030-02-08 08:00:00', 'opening_book_balance' => '1000.00',
            'friday_income' => '100.00', 'activity_income' => '0.00', 'qris_income' => '0.00',
            'total_infaq' => '100.00', 'other_income' => '0.00', 'total_income' => '100.00',
            'total_expense' => '0.00', 'closing_book_balance' => '1100.00',
            'outside_cash' => '0.00', 'total_cash' => '100.00', 'total_bank_balance' => '1000.00',
            'actual_balance' => '1100.00', 'difference' => '0.00',
        ]);
        WeeklyReportItem::factory()->create(['weekly_report_version_id' => $version->id,
            'transaction_id' => $transaction->id, 'title' => 'Judul snapshot lama', 'amount' => '100.00']);
        CashCount::factory()->create(['weekly_report_version_id' => $version->id, 'amount' => '100.00']);
        $bank = BankCount::factory()->create(['weekly_report_version_id' => $version->id,
            'recorded_balance' => '900.00', 'adjusted_balance' => '1000.00']);
        BankAdjustment::factory()->create(['bank_count_id' => $bank->id, 'type' => 'addition', 'amount' => '100.00', 'description' => 'Mutasi uji']);
        $version->status = 'final';
        $version->save();
        $transaction->title = 'Judul baru';
        $transaction->amount = '90.00';
        $transaction->save();

        $snapshot = app(ExportService::class)->report('mingguan', ['report' => $week->id, 'version' => $version->id]);
        $this->assertSame('1100.00', $snapshot['book']['closing_book_balance']);
        $this->assertSame('Judul snapshot lama', $snapshot['rows'][0]['title']);
        $this->assertSame('1000.00', $snapshot['banks'][0]['adjusted']);
        $message = app(ExportService::class)->whatsapp($snapshot);
        foreach (['Mutasi uji', 'Infaq Jumat', 'Uang luar', 'Total rekening', 'Riwayat plus/minus'] as $expected) {
            $this->assertStringContainsString($expected, $message);
        }
        $this->get(route('reports.export', ['mode' => 'mingguan', 'format' => 'preview', 'report' => $week->id, 'version' => $version->id]))
            ->assertOk()->assertSee('Perlu revisi')->assertSee('Judul snapshot lama')->assertDontSee('Judul baru');
        $this->get(route('friday.drafts'))->assertOk()->assertSee('Keluaran versi ini');
        $snapshotXlsx = $this->get(route('reports.export', ['mode' => 'mingguan', 'format' => 'xlsx', 'report' => $week->id, 'version' => $version->id]));
        $snapshotXlsx->assertOk()->assertDownload();
        $snapshotSpreadsheet = $this->openXlsx($snapshotXlsx);
        $snapshotSheet = $snapshotSpreadsheet->getActiveSheet()->toArray();
        $this->assertTrue(collect($snapshotSheet)->flatten()->contains('Judul snapshot lama'));
        $this->assertFalse(collect($snapshotSheet)->flatten()->contains('Judul baru'));
        $snapshotSpreadsheet->disconnectWorksheets();
        $this->get(route('reports.export', ['mode' => 'mingguan', 'format' => 'pdf', 'report' => $week->id, 'version' => $version->id]))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('reports.export', ['mode' => 'mingguan', 'format' => 'preview', 'report' => $week->id, 'version' => $version->id + 999]))->assertNotFound();

        $history = $this->get(route('transactions.export', ['format' => 'preview', 'search' => 'Judul baru', 'from' => '2030-02-01', 'until' => '2030-02-28']));
        $history->assertOk()->assertSee('Judul baru')->assertDontSee('Judul snapshot lama');
        $emptyXlsx = $this->get(route('transactions.export', ['format' => 'xlsx', 'search' => 'tidak-ada']))->assertOk()->assertDownload();
        $this->openXlsx($emptyXlsx)->disconnectWorksheets();
        $this->get(route('transactions.export', ['format' => 'pdf', 'search' => 'Judul baru']))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_infaq_breakdown_without_baseline_and_draft_is_not_final_history(): void
    {
        $this->admin();
        $this->transaction('income', '2030-02-02 00:00:00', '12.34', 'Pemasukan');
        $month = app(ExportService::class)->report('bulanan', ['year' => 2030, 'month' => 2]);
        $this->assertNull($month['book']['opening_book_balance']);
        $this->assertSame('12.34', $month['book']['friday_income']);
        $this->assertSame('12.34', $month['book']['total_infaq']);
        $this->get(route('reports.export', ['mode' => 'bulanan', 'format' => 'preview', 'year' => 2030, 'month' => 2]))
            ->assertOk()->assertSee('Rp12,34')->assertSee('Saldo tulis belum tersedia');
        $week = WeeklyReport::factory()->create(['report_date' => '2030-02-08']);
        $draft = WeeklyReportVersion::factory()->create([
            'weekly_report_id' => $week->id, 'status' => 'draft', 'difference' => '-0.99',
            'actual_balance' => '0.00', 'counted_at' => '2030-02-08 08:00:00',
        ]);
        $data = app(ExportService::class)->report('mingguan', ['report' => $week->id, 'version' => $draft->id]);
        $this->assertSame([], $data['differences']);
        $this->assertStringContainsString('Draft uji', $data['status']);
        $this->get(route('reports.export', ['mode' => 'tahunan', 'format' => 'preview', 'year' => 2030]))
            ->assertOk()->assertSee('Laporan Tahunan')->assertSee('Rp12,34');
        $annualXlsx = $this->get(route('reports.export', ['mode' => 'tahunan', 'format' => 'xlsx', 'year' => 2030]))
            ->assertOk()->assertDownload();
        $this->openXlsx($annualXlsx)->disconnectWorksheets();
        $this->get(route('reports.export', ['mode' => 'tahunan', 'format' => 'pdf', 'year' => 2030]))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
