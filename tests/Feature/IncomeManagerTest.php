<?php

namespace Tests\Feature;

use App\Livewire\IncomeManager;
use App\Models\AuditLog;
use App\Models\FundAccount;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Models\WeeklyReport;
use App\Models\WeeklyReportVersion;
use App\Services\TransactionService;
use Database\Seeders\FinancialMasterSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class IncomeManagerTest extends TestCase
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
        $this->seed(FinancialMasterSeeder::class);
        $this->actingAs(User::factory()->create()->refresh());
        $this->withoutVite();
    }

    private function input(): array
    {
        return [
            'token' => (string) str()->uuid(), 'transaction_at' => '2030-01-02T07:00',
            'category_id' => TransactionCategory::where('code', 'IN-01')->value('id'),
            'destination_account_id' => FundAccount::where('type', 'cash')->value('id'),
            'payment_method_id' => PaymentMethod::where('name', 'Cash')->value('id'),
            'title' => 'Infaq uji', 'amount' => '1000.01', 'description' => 'Data sintetis',
        ];
    }

    public function test_create_retry_edit_cancel_audit_and_report_impact(): void
    {
        $service = app(TransactionService::class);
        $input = $this->input();
        $actor = auth()->id();
        $report = WeeklyReport::factory()->create(['period_start_at' => '2030-01-01 00:00:00', 'period_end_at' => '2030-01-05 00:00:00']);
        WeeklyReportVersion::factory()->create(['weekly_report_id' => $report->id, 'status' => 'final', 'created_by' => $actor]);
        $transaction = $service->saveIncome($input, $actor);
        $this->assertSame($transaction->id, $service->saveIncome($input, $actor)->id);
        try {
            $service->saveIncome(array_replace($input, ['amount' => '7.00']), $actor);
            $this->fail('Token yang sama dengan isi berbeda diterima.');
        } catch (ValidationException) {
            $this->assertSame(1, Transaction::count());
        }
        $this->assertSame(1, Transaction::count());
        $this->assertSame('2030-01-02 00:00:00', $transaction->transaction_at->format('Y-m-d H:i:s'));
        $this->assertNull($transaction->source_account_id);
        $this->assertTrue($report->fresh()->needs_revision);
        $this->assertSame(1, AuditLog::where('auditable_type', Transaction::class)->count());
        $edited = $service->saveIncome(array_replace($input, ['title' => 'Koreksi uji', 'amount' => '2000.02', 'reason' => 'Koreksi sintetis']), $actor, $transaction->id);
        $this->assertSame('2000.02', $edited->amount);
        $this->assertSame('1000.01', AuditLog::where('action', 'updated')->firstOrFail()->old_values['amount']);
        $service->cancelIncome($transaction->id, 'Duplikasi sintetis', $actor);
        $this->assertSame('cancelled', $transaction->fresh()->status);
        $this->assertSame(3, AuditLog::where('auditable_type', Transaction::class)->count());
        $this->assertSame('Duplikasi sintetis', AuditLog::where('action', 'cancelled')->firstOrFail()->description);
    }

    public function test_validation_provisional_categories_and_rollback(): void
    {
        $service = app(TransactionService::class);
        $actor = auth()->id();
        foreach (['0', '-1', '1.001', '10000000000000000.00'] as $amount) {
            try {
                $service->saveIncome(array_replace($this->input(), ['amount' => $amount]), $actor);
                $this->fail('Nominal tidak valid diterima.');
            } catch (ValidationException) {
                $this->assertSame(0, Transaction::count());
            }
        }
        foreach (['IN-03', 'IN-04'] as $code) {
            $category = TransactionCategory::where('code', $code)->firstOrFail();
            $category->is_active = true;
            $category->save();
            $this->expectValidationFailure(array_replace($this->input(), ['category_id' => $category->id]), $actor);
        }
        $this->expectValidationFailure(array_replace($this->input(), ['category_id' => TransactionCategory::where('code', 'EX-01')->value('id')]), $actor);
        $this->expectValidationFailure(array_replace($this->input(), ['payment_method_id' => PaymentMethod::where('name', 'QRIS')->value('id')]), $actor);
        $this->expectValidationFailure(array_replace($this->input(), ['destination_account_id' => FundAccount::factory()->create(['is_active' => false])->id]), $actor);
        $this->expectValidationFailure(array_replace($this->input(), ['transaction_at' => 'tidak-valid']), $actor);
        $this->assertSame(0, Transaction::count());

        DB::statement("CREATE TRIGGER fail_income_audit BEFORE INSERT ON audit_logs BEGIN SELECT RAISE(ABORT, 'synthetic audit failure'); END");
        try {
            $service->saveIncome($this->input(), $actor);
            $this->fail('Audit gagal tetapi transaksi tersimpan.');
        } catch (QueryException) {
            $this->assertSame(0, Transaction::count());
        }
    }

    private function expectValidationFailure(array $input, int $actor): void
    {
        try {
            app(TransactionService::class)->saveIncome($input, $actor);
            $this->fail('Validasi seharusnya menolak data.');
        } catch (ValidationException) {
            $this->assertSame(0, Transaction::count());
        }
    }

    public function test_livewire_list_filters_total_and_guest_access(): void
    {
        $this->get('/pemasukan')->assertOk()->assertSee('Pemasukan');
        $service = app(TransactionService::class);
        $first = $service->saveIncome($this->input(), auth()->id());
        $second = $service->saveIncome(array_replace($this->input(), ['token' => (string) str()->uuid(), 'title' => 'Lainnya uji', 'amount' => '2.02', 'transaction_at' => '2030-01-03T07:00']), auth()->id());
        Livewire::test(IncomeManager::class)->assertSee('Rp1.002,03')
            ->set('search', 'Lainnya')->assertSee('Rp2,02')->assertDontSee('Rp1.000,01');
        $service->cancelIncome($first->id, 'Uji batal', auth()->id());
        Livewire::test(IncomeManager::class)->assertSee('Rp2,02')->set('statusFilter', 'cancelled')->assertSee('Rp0,00');
        $this->assertSame(2, Transaction::count());
        auth()->logout();
        $this->get('/pemasukan')->assertRedirect('/login');
        Livewire::test(IncomeManager::class)->assertForbidden();
    }

    public function test_livewire_form_edit_detail_cancel_and_date_category_filters(): void
    {
        $input = $this->input();
        $component = Livewire::test(IncomeManager::class)
            ->set('form.transaction_at', $input['transaction_at'])
            ->set('form.category_id', (string) $input['category_id'])
            ->set('form.destination_account_id', (string) $input['destination_account_id'])
            ->set('form.payment_method_id', (string) $input['payment_method_id'])
            ->set('form.title', $input['title'])
            ->set('form.amount', $input['amount'])
            ->call('save')->assertHasNoErrors();
        $transaction = Transaction::sole();
        $component->call('detail', $transaction->id)->assertSee('Detail '.$transaction->transaction_code)
            ->call('edit', $transaction->id)
            ->set('form.amount', '3000.03')
            ->set('form.reason', 'Perbaikan nominal uji')
            ->call('save')->assertHasNoErrors();
        $this->assertSame('3000.03', $transaction->fresh()->amount);
        $component->call('detail', $transaction->id)
            ->set('cancelReason', 'Salah catat uji')
            ->call('cancel')->assertHasNoErrors();
        $this->assertSame('cancelled', $transaction->fresh()->status);
        Livewire::test(IncomeManager::class)->set('statusFilter', 'all')
            ->set('from', '2030-01-02')->set('until', '2030-01-02')
            ->set('categoryFilter', (string) $input['category_id'])
            ->assertSee($transaction->transaction_code);
        Livewire::test(IncomeManager::class)->set('statusFilter', 'all')
            ->set('from', '2030-01-03')->assertDontSee($transaction->transaction_code);
    }
}
