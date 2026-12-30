<?php

namespace Tests\Feature;

use App\Livewire\AuditHistory;
use App\Livewire\TransactionHistory;
use App\Models\AuditLog;
use App\Models\ExpenseAllocation;
use App\Models\FundAccount;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\TransactionService;
use App\Support\AuditRedactor;
use Database\Seeders\FinancialMasterSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class HistoryAndAuditTest extends TestCase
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

    private function income(string $title, string $amount, string $time = '2030-01-02T07:00'): Transaction
    {
        return app(TransactionService::class)->saveIncome([
            'token' => (string) str()->uuid(), 'transaction_at' => $time,
            'category_id' => TransactionCategory::where('code', 'IN-01')->value('id'),
            'destination_account_id' => FundAccount::where('type', 'cash')->value('id'),
            'payment_method_id' => PaymentMethod::where('name', 'Cash')->value('id'),
            'title' => $title, 'amount' => $amount, 'description' => 'Sintetis',
        ], auth()->id());
    }

    private function splitExpense(): Transaction
    {
        $transaction = Transaction::factory()->create([
            'type' => 'expense', 'category_id' => TransactionCategory::where('code', 'EX-03')->value('id'),
            'report_group' => 'expense', 'source_account_id' => null, 'destination_account_id' => null,
            'payment_method_id' => null, 'title' => 'Pengeluaran alokasi uji', 'amount' => '400.01',
            'transaction_at' => '2030-01-03 00:00:00',
        ]);
        ExpenseAllocation::factory()->create(['transaction_id' => $transaction->id,
            'fund_account_id' => FundAccount::where('type', 'cash')->value('id'), 'amount' => '150.01']);
        ExpenseAllocation::factory()->create(['transaction_id' => $transaction->id,
            'fund_account_id' => FundAccount::where('type', 'bank')->value('id'), 'amount' => '250.00']);

        return $transaction;
    }

    public function test_combined_history_filters_totals_cancelled_and_split_account(): void
    {
        $service = app(TransactionService::class);
        $income = $this->income('Penerimaan A', '1000.01');
        $cancelled = $this->income('Penerimaan batal', '5.00');
        $expense = $this->splitExpense();
        $service->cancelIncome($cancelled->id, 'Uji batal', auth()->id());

        $query = $service->filteredQuery(null, ['status' => 'all']);
        $this->assertSame(3, $query->count());
        $this->assertSame('1000.01', $service->activeTotal((clone $query)->where('type', 'income')));
        $this->assertSame('400.01', $service->activeTotal((clone $query)->where('type', 'expense')));
        $bankId = FundAccount::where('type', 'bank')->value('id');
        $this->assertSame([$expense->id], $service->filteredQuery(null, ['account' => (string) $bankId])->pluck('id')->all());
        $this->assertSame([$income->id, $cancelled->id], $service->filteredQuery('income', ['from' => '2030-01-02', 'until' => '2030-01-02'])->pluck('id')->all());
        $this->assertSame(0, $service->filteredQuery(null, ['from' => '2030-01-04'])->count());

        $this->get('/riwayat-transaksi')->assertOk()->assertSee('Total masuk aktif: +Rp1.000,01')->assertSee('Total keluar aktif: −Rp400,01');
        Livewire::test(TransactionHistory::class)->set('typeFilter', 'expense')->assertSee('Pengeluaran alokasi uji')->assertDontSee('Penerimaan A')
            ->set('accountFilter', (string) $bankId)->call('detail', $expense->id)
            ->assertSee('Alokasi sumber')->assertDontSee('Edit transaksi');
        Livewire::test(TransactionHistory::class)->set('statusFilter', 'cancelled')->assertSee('Penerimaan batal')->assertSee('Total masuk aktif: +Rp0,00');
        $this->get(route('expense.index', ['edit' => $expense->id]))->assertOk()->assertSee('Pengeluaran gabungan lama hanya dapat dilihat atau dibatalkan.');
    }

    public function test_audit_is_read_only_filterable_and_redacts_sensitive_keys(): void
    {
        $transaction = $this->income('Untuk audit', '2.00');
        $log = AuditLog::where('auditable_type', Transaction::class)->firstOrFail();
        $this->assertSame(auth()->id(), $log->user_id);
        $this->assertSame('created', $log->action);
        $this->assertSame('2.00', $log->new_values['amount']);
        $this->assertFalse(array_key_exists('token', $log->new_values));
        $this->assertSame(['password' => '[DIRAHASIAKAN]', 'nested' => ['api_key' => '[DIRAHASIAKAN]']], AuditRedactor::redact(['password' => 'sandi-uji', 'nested' => ['api_key' => 'kunci-uji']]));
        DB::table('audit_logs')->insert([
            'user_id' => auth()->id(), 'action' => 'updated', 'auditable_type' => Transaction::class,
            'auditable_id' => $transaction->id, 'old_values' => json_encode(['password' => 'sandi-uji']),
            'new_values' => json_encode(['api_key' => 'kunci-uji']), 'description' => 'Data sintetis',
            'created_at' => '2030-01-01 17:00:00',
        ]);
        $sensitive = AuditLog::where('action', 'updated')->firstOrFail();
        $this->get('/riwayat-aktivitas')->assertOk()->assertSee('Riwayat aktivitas');
        Livewire::test(AuditHistory::class)->set('actionFilter', 'updated')
            ->set('entityFilter', Transaction::class)->set('actorFilter', (string) auth()->id())
            ->set('from', '2030-01-02')->set('until', '2030-01-02')
            ->assertSee('Data sintetis')->call('detail', $sensitive->id)
            ->assertSee('[DIRAHASIAKAN]')->assertDontSee('sandi-uji')->assertDontSee('kunci-uji');
        $this->delete('/riwayat-aktivitas/'.$sensitive->id)->assertNotFound();
        $this->patch('/riwayat-aktivitas/'.$sensitive->id, ['action' => 'removed'])->assertNotFound();
        $this->assertSame(2, AuditLog::count());
    }

    public function test_history_preserves_inactive_master_and_paginates_without_double_count(): void
    {
        $first = $this->income('Entri pertama', '0.01');
        $category = $first->category;
        for ($number = 1; $number <= 10; $number++) {
            $this->income('Entri tambahan '.$number, '0.01');
        }
        $category->is_active = false;
        $category->save();
        $this->assertSame('Entri pertama', $first->fresh()->title);
        $cashId = FundAccount::where('type', 'cash')->value('id');
        $service = app(TransactionService::class);
        $this->assertSame(11, $service->filteredQuery(null, ['account' => (string) $cashId])->count());
        $this->assertSame('0.11', $service->activeTotal($service->filteredQuery(null, ['account' => (string) $cashId])));
        Livewire::test(TransactionHistory::class)->assertSee('Rp0,11')->assertSee('Halaman 1')
            ->set('search', 'Entri pertama')->assertSee('Entri pertama')->assertDontSee('Entri tambahan 10')
            ->set('categoryFilter', (string) $category->id)->call('detail', $first->id)->assertSee($category->name);
    }

    public function test_history_and_audit_require_active_administrator(): void
    {
        auth()->logout();
        $this->get('/riwayat-transaksi')->assertRedirect('/login');
        $this->get('/riwayat-aktivitas')->assertRedirect('/login');
        Livewire::test(TransactionHistory::class)->assertForbidden();
        Livewire::test(AuditHistory::class)->assertForbidden();
    }
}
