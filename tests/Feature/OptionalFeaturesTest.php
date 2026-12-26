<?php

namespace Tests\Feature;

use App\Livewire\DifferenceHistory;
use App\Models\AuditLog;
use App\Models\FundAccount;
use App\Models\LegacyReconciliation;
use App\Models\OpeningBalance;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Models\WeeklyReport;
use App\Models\WeeklyReportVersion;
use App\Services\DifferenceHistoryService;
use App\Services\OptionalAutomationService;
use App\Services\TransactionService;
use Carbon\CarbonImmutable;
use Database\Seeders\FinancialMasterSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class OptionalFeaturesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $db = DB::connection();
        if (! app()->environment('testing') || $db->getDriverName() !== 'sqlite'
            || $db->getDatabaseName() !== ':memory:' || $db->selectOne('PRAGMA database_list')->file !== '') {
            throw new RuntimeException('Database test harus SQLite dalam memori.');
        }
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $this->seed(FinancialMasterSeeder::class);
        $this->withoutVite();
    }

    private function admin(): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $this->actingAs($user);

        return $user;
    }

    private function income(): Transaction
    {
        return app(TransactionService::class)->saveIncome([
            'token' => (string) str()->uuid(), 'transaction_at' => '2030-01-04T08:00',
            'category_id' => TransactionCategory::where('code', 'IN-01')->value('id'),
            'destination_account_id' => FundAccount::where('type', 'cash')->value('id'),
            'payment_method_id' => PaymentMethod::where('name', 'Cash')->value('id'),
            'title' => 'Penerimaan uji', 'amount' => '10.01',
        ], auth()->id());
    }

    public function test_attachment_is_private_validated_and_bound_to_transaction(): void
    {
        Storage::fake('local');
        $this->get('/transaksi/1/bukti')->assertRedirect(route('login'));
        $this->admin();
        $transaction = $this->income();
        $url = route('attachments.index', $transaction);
        $this->get($url)->assertOk()->assertSee('Belum ada bukti');
        $this->post(route('attachments.store', $transaction), ['file' => UploadedFile::fake()->createWithContent('evil.php', '<?php echo 1;')])
            ->assertSessionHasErrors('file');
        $this->post(route('attachments.store', $transaction), ['file' => UploadedFile::fake()->createWithContent('evil.php', "%PDF-1.4\n%%EOF")])
            ->assertSessionHasErrors('file');
        $this->assertSame(0, $transaction->attachments()->count());
        $this->post(route('attachments.store', $transaction), ['file' => UploadedFile::fake()->createWithContent('bukti.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF")])
            ->assertRedirect()->assertSessionHas('status');
        $attachment = $transaction->attachments()->firstOrFail();
        $this->assertSame('application/pdf', $attachment->mime_type);
        $this->assertStringStartsWith('transaction-evidence/'.$transaction->id.'/', $attachment->file_path);
        Storage::disk('local')->assertExists($attachment->file_path);
        $this->get(route('attachments.download', [$transaction, $attachment]))->assertOk()->assertDownload('bukti.pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('attachments.download', [$this->income(), $attachment]))->assertNotFound();
        $attachmentLog = AuditLog::query()->where('action', 'attachment_uploaded')->firstOrFail();
        $this->assertStringNotContainsString('%PDF', json_encode($attachmentLog->new_values));
        auth()->logout();
        $this->get(route('attachments.download', [$transaction, $attachment]))->assertRedirect(route('login'));
    }

    public function test_transaction_csv_preview_confirmation_and_idempotency(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->get(route('imports.index'))->assertRedirect(route('login'));
        $this->admin();
        $category = TransactionCategory::where('code', 'IN-01')->firstOrFail();
        $account = FundAccount::where('type', 'cash')->firstOrFail();
        $method = PaymentMethod::where('name', 'Cash')->firstOrFail();
        $csv = "source_id,type,transaction_at,category_code,account_id,payment_method_id,title,amount,description\n"
            ."ledger-1,income,2030-01-04T09:00,{$category->code},{$account->id},{$method->id},Data lama,12.34,Catatan lama\n";
        $upload = fn () => UploadedFile::fake()->createWithContent('old.csv', $csv);
        $this->get(route('imports.template', 'transactions'))->assertOk()->assertSee('source_id,type,transaction_at');
        $this->post(route('imports.commit'), ['mode' => 'transactions', 'file' => $upload(), 'confirmation' => 'IMPOR DATA'])
            ->assertSessionHasErrors('file');
        $this->post(route('imports.preview'), ['mode' => 'transactions', 'file' => $upload()])
            ->assertOk()->assertSee('1 baris baru, 0 duplikat, 0 kesalahan');
        $this->assertSame(0, Transaction::query()->count());
        $changed = UploadedFile::fake()->createWithContent('old.csv', str_replace('12.34', '12.35', $csv));
        $this->post(route('imports.commit'), ['mode' => 'transactions', 'file' => $changed, 'confirmation' => 'IMPOR DATA'])
            ->assertSessionHasErrors('file');
        $this->post(route('imports.commit'), ['mode' => 'transactions', 'file' => $upload(), 'confirmation' => 'SALAH'])
            ->assertSessionHasErrors('confirmation');
        $this->post(route('imports.commit'), ['mode' => 'transactions', 'file' => $upload(), 'confirmation' => 'IMPOR DATA'])
            ->assertRedirect(route('imports.index'))->assertSessionHas('status');
        $this->assertSame(1, Transaction::query()->count());
        $this->assertSame('12.34', Transaction::query()->first()->amount);
        $this->post(route('imports.preview'), ['mode' => 'transactions', 'file' => $upload()])
            ->assertOk()->assertSee('0 baris baru, 1 duplikat, 0 kesalahan');
        $this->post(route('imports.commit'), ['mode' => 'transactions', 'file' => $upload(), 'confirmation' => 'IMPOR DATA'])
            ->assertRedirect(route('imports.index'));
        $this->assertSame(1, Transaction::query()->count());
        $this->assertSame(['transactions_imported', 'transactions_imported'], AuditLog::query()->where('action', 'transactions_imported')->pluck('action')->all());
    }

    public function test_invalid_import_rows_do_not_write_partial_transactions(): void
    {
        $this->admin();
        $category = TransactionCategory::where('code', 'IN-01')->firstOrFail();
        $account = FundAccount::where('type', 'cash')->firstOrFail();
        $method = PaymentMethod::where('name', 'Cash')->firstOrFail();
        $csv = "source_id,type,transaction_at,category_code,account_id,payment_method_id,title,amount,description\n"
            ."old-1,income,2030-01-04T09:00,{$category->code},{$account->id},{$method->id},A,10.00,\n"
            ."old-2,income,2030-01-04T09:01,{$category->code},{$account->id},{$method->id},B,-1.00,\n";
        $file = fn () => UploadedFile::fake()->createWithContent('old.csv', $csv);
        $this->post(route('imports.preview'), ['mode' => 'transactions', 'file' => $file()])
            ->assertOk()->assertSee('1 baris baru, 0 duplikat, 1 kesalahan');
        $this->post(route('imports.commit'), ['mode' => 'transactions', 'file' => $file(), 'confirmation' => 'IMPOR DATA'])
            ->assertSessionHasErrors('file');
        $this->assertSame(0, Transaction::query()->count());
    }

    public function test_legacy_csv_preserves_partial_history_and_excludes_final_same_date(): void
    {
        $this->admin();
        $bad = "report_date,difference,notes\n2026-07-23,-0.99,Perlu verifikasi\n";
        $this->post(route('imports.preview'), ['mode' => 'differences', 'file' => UploadedFile::fake()->createWithContent('old.csv', $bad)])
            ->assertOk()->assertSee('Tanggal bukan Jumat')->assertDontSee('Konfirmasi dan impor');
        $csv = "report_date,difference,notes\n2030-01-04,-0.99,Catatan saja\n";
        $upload = fn () => UploadedFile::fake()->createWithContent('old.csv', $csv);
        $this->post(route('imports.preview'), ['mode' => 'differences', 'file' => $upload()])->assertOk();
        $this->post(route('imports.commit'), ['mode' => 'differences', 'file' => $upload(), 'confirmation' => 'IMPOR DATA'])
            ->assertRedirect(route('imports.index'));
        $this->assertSame('-0.99', LegacyReconciliation::query()->firstOrFail()->difference);
        $this->assertSame(0, Transaction::query()->count());
        $this->assertTrue(app(DifferenceHistoryService::class)->combinedChart(app(DifferenceHistoryService::class)->query())[0]['legacy']);
        Livewire::test(DifferenceHistory::class)->assertSee('Historis parsial')->assertSee('Catatan saja');
        $report = WeeklyReport::factory()->create(['report_date' => '2030-01-04']);
        WeeklyReportVersion::factory()->create(['weekly_report_id' => $report->id, 'status' => 'final', 'difference' => '1.01']);
        $this->assertCount(0, app(DifferenceHistoryService::class)->legacyQuery()->get());
        $this->assertCount(1, app(DifferenceHistoryService::class)->combinedChart(app(DifferenceHistoryService::class)->query()));
        Livewire::test(DifferenceHistory::class)->assertDontSee('Catatan saja')->assertSee('+Rp1,01');
    }

    public function test_automation_is_disabled_until_approved_and_reminder_is_internal_and_idempotent(): void
    {
        $service = app(OptionalAutomationService::class);
        $this->assertFalse(config('optional_automation.backup_approved'));
        $this->assertFalse(config('optional_automation.reminder_approved'));
        try {
            $service->reminder();
            $this->fail('Pengingat tanpa jadwal disetujui harus ditolak.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Jadwal pengingat Jumat belum disetujui.', $exception->getMessage());
        }
        $friday = CarbonImmutable::parse('2030-01-04 09:00:00', 'Asia/Jakarta');
        config(['optional_automation.reminder_approved' => true, 'optional_automation.reminder_time_wib' => '08:00']);
        $this->assertFalse($service->reminder($friday));
        OpeningBalance::factory()->create(['effective_at' => '2029-12-31 00:00:00']);
        DB::table('settings')->insert([
            ['key' => 'opening_balance_approved', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'report_day', 'value' => 'friday', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'period_cutoff_time', 'value' => '12:00', 'created_at' => now(), 'updated_at' => now()],
        ]);
        $this->assertTrue($service->reminder($friday));
        $this->assertFalse($service->reminder($friday));
        $this->assertTrue($service->reminderVisible($friday));
        $this->assertSame(1, DB::table('automation_runs')->where('kind', 'friday_reminder')->count());
        $this->assertSame(0, Transaction::query()->count());
    }
}
