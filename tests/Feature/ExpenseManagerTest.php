<?php

namespace Tests\Feature;

use App\Livewire\ExpenseManager;
use App\Models\AuditLog;
use App\Models\BankCount;
use App\Models\ExpenseAllocation;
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

class ExpenseManagerTest extends TestCase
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
            'category_id' => TransactionCategory::where('code', 'EX-01')->value('id'),
            'title' => 'Biaya uji', 'amount' => '1000.01', 'description' => 'Sintetis',
            'funding_mode' => 'single', 'source_account_id' => FundAccount::where('type', 'cash')->value('id'),
            'payment_method_id' => PaymentMethod::where('name', 'Cash')->value('id'), 'allocations' => [],
        ];
    }

    private function splitInput(): array
    {
        $input = $this->input();
        $input['funding_mode'] = 'split';
        $input['source_account_id'] = null;
        $input['payment_method_id'] = null;
        $input['allocations'] = [
            ['fund_account_id' => FundAccount::where('type', 'cash')->value('id'), 'amount' => '600.01'],
            ['fund_account_id' => FundAccount::where('type', 'bank')->value('id'), 'amount' => '400.00'],
        ];

        return $input;
    }

    public function test_single_source_retry_edit_cancel_and_report_impact(): void
    {
        $service = app(TransactionService::class);
        $input = $this->input();
        $actor = auth()->id();
        $report = WeeklyReport::factory()->create(['period_start_at' => '2030-01-01 00:00:00', 'period_end_at' => '2030-01-05 00:00:00']);
        $version = WeeklyReportVersion::factory()->create(['weekly_report_id' => $report->id, 'status' => 'final', 'created_by' => $actor, 'total_expense' => '777.00']);
        $transaction = $service->saveExpense($input, $actor);
        $this->assertSame($transaction->id, $service->saveExpense($input, $actor)->id);
        $this->assertSame(1, Transaction::count());
        $this->assertSame('2030-01-02 00:00:00', $transaction->transaction_at->format('Y-m-d H:i:s'));
        $this->assertNull($transaction->destination_account_id);
        $this->assertSame(0, ExpenseAllocation::count());
        $this->assertTrue($report->fresh()->needs_revision);
        $this->assertSame('777.00', $version->fresh()->total_expense);
        $this->assertSame(0, BankCount::count());
        $edited = $service->saveExpense(array_replace($input, ['amount' => '2000.02', 'reason' => 'Perbaikan sintetis']), $actor, $transaction->id);
        $this->assertSame('2000.02', $edited->amount);
        $this->assertSame('1000.01', AuditLog::where('action', 'updated')->firstOrFail()->old_values['amount']);
        $service->cancelExpense($transaction->id, 'Batal sintetis', $actor);
        $this->assertSame('cancelled', $transaction->fresh()->status);
        $this->assertSame(3, AuditLog::where('auditable_type', Transaction::class)->count());
        $this->assertSame('Batal sintetis', AuditLog::where('action', 'cancelled')->firstOrFail()->description);
    }

    public function test_split_exact_sum_and_switching_representation_are_audited(): void
    {
        $service = app(TransactionService::class);
        $actor = auth()->id();
        $input = $this->splitInput();
        $transaction = $service->saveExpense($input, $actor);
        $this->assertSame($transaction->id, $service->saveExpense($input, $actor)->id);
        $this->assertNull($transaction->source_account_id);
        $this->assertNull($transaction->payment_method_id);
        $this->assertCount(2, $transaction->expenseAllocations);
        $this->assertSame('1000.01', $transaction->expenseAllocations->reduce(fn ($sum, $row) => bcadd($sum, $row->amount, 2), '0.00'));
        $this->assertCount(2, AuditLog::where('action', 'created')->firstOrFail()->new_values['allocations']);
        $single = $this->input();
        $single['reason'] = 'Pindah ke satu sumber';
        $service->saveExpense($single, $actor, $transaction->id);
        $this->assertSame(0, ExpenseAllocation::count());
        $this->assertNotNull($transaction->fresh()->source_account_id);
        $this->assertCount(2, AuditLog::where('action', 'updated')->firstOrFail()->old_values['allocations']);
        $this->assertSame([], AuditLog::where('action', 'updated')->firstOrFail()->new_values['allocations']);
    }

    public function test_validation_and_rollback_on_failed_audit(): void
    {
        $service = app(TransactionService::class);
        $actor = auth()->id();
        foreach (['0', '-1', '1.001', '10000000000000000.00'] as $amount) {
            $this->reject(array_replace($this->input(), ['amount' => $amount]), $actor);
        }
        $this->reject(array_replace($this->input(), ['category_id' => TransactionCategory::where('code', 'IN-01')->value('id')]), $actor);
        $this->reject(array_replace($this->input(), ['source_account_id' => FundAccount::factory()->create(['is_active' => false])->id]), $actor);
        $this->reject(array_replace($this->input(), ['payment_method_id' => PaymentMethod::where('name', 'QRIS')->value('id')]), $actor);
        $this->reject(array_replace($this->input(), ['transaction_at' => 'tidak-valid']), $actor);
        $split = $this->splitInput();
        $this->reject(array_replace($split, ['amount' => '1000.02']), $actor);
        $this->reject(array_replace($split, ['source_account_id' => FundAccount::where('type', 'cash')->value('id')]), $actor);
        $this->reject(array_replace($this->input(), ['allocations' => $split['allocations']]), $actor);
        $duplicate = $split;
        $duplicate['allocations'][1]['fund_account_id'] = $duplicate['allocations'][0]['fund_account_id'];
        $this->reject($duplicate, $actor);
        $inactive = $split;
        $inactive['allocations'][1]['fund_account_id'] = FundAccount::factory()->create(['is_active' => false])->id;
        $this->reject($inactive, $actor);
        $zero = $split;
        $zero['allocations'][0]['amount'] = '0.00';
        $this->reject($zero, $actor);
        $this->assertSame(0, Transaction::count());
        DB::statement("CREATE TRIGGER fail_expense_audit BEFORE INSERT ON audit_logs BEGIN SELECT RAISE(ABORT, 'synthetic audit failure'); END");
        try {
            $service->saveExpense($this->splitInput(), $actor);
            $this->fail('Audit gagal tetapi pengeluaran tersimpan.');
        } catch (QueryException) {
            $this->assertSame(0, Transaction::count());
            $this->assertSame(0, ExpenseAllocation::count());
        }
    }

    private function reject(array $input, int $actor): void
    {
        try {
            app(TransactionService::class)->saveExpense($input, $actor);
            $this->fail('Data tidak valid diterima.');
        } catch (ValidationException) {
            $this->assertSame(0, Transaction::count());
        }
    }

    public function test_livewire_crud_filter_total_and_guest(): void
    {
        $this->get('/pengeluaran')->assertOk()->assertSee('Pengeluaran');
        $input = $this->input();
        $component = Livewire::test(ExpenseManager::class)
            ->set('form.transaction_at', $input['transaction_at'])
            ->set('form.category_id', (string) $input['category_id'])
            ->set('form.title', $input['title'])
            ->set('form.amount', $input['amount'])
            ->set('form.source_account_id', (string) $input['source_account_id'])
            ->set('form.payment_method_id', (string) $input['payment_method_id'])
            ->call('save')->assertHasNoErrors();
        $transaction = Transaction::sole();
        $component->call('detail', $transaction->id)->assertSee('Detail '.$transaction->transaction_code)
            ->call('edit', $transaction->id)->set('form.amount', '2000.02')
            ->set('form.reason', 'Koreksi uji')->call('save')->assertHasNoErrors();
        $this->assertSame('2000.02', $transaction->fresh()->amount);
        Livewire::test(ExpenseManager::class)->assertSee('Rp2.000,02')
            ->set('search', 'tidak ada')->assertSee('Rp0,00');
        Livewire::test(ExpenseManager::class)->set('from', '2030-01-03')->assertDontSee($transaction->transaction_code);
        $component->call('detail', $transaction->id)->set('cancelReason', 'Batal uji')->call('cancel')->assertHasNoErrors();
        Livewire::test(ExpenseManager::class)->assertSee('Rp0,00')->set('statusFilter', 'cancelled')->assertSee($transaction->transaction_code);
        auth()->logout();
        $this->get('/pengeluaran')->assertRedirect('/login');
        Livewire::test(ExpenseManager::class)->assertForbidden();
    }

    public function test_livewire_explicit_split_form(): void
    {
        $input = $this->splitInput();
        Livewire::test(ExpenseManager::class)
            ->set('form.transaction_at', $input['transaction_at'])
            ->set('form.category_id', (string) $input['category_id'])
            ->set('form.title', $input['title'])
            ->set('form.amount', $input['amount'])
            ->set('form.funding_mode', 'split')
            ->set('form.allocations', $input['allocations'])
            ->call('save')->assertHasNoErrors();
        $this->assertSame(1, Transaction::count());
        $this->assertSame(2, ExpenseAllocation::count());
        $this->assertNull(Transaction::sole()->source_account_id);
    }
}
