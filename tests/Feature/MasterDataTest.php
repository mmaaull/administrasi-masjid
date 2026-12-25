<?php

namespace Tests\Feature;

use App\Livewire\MasterData;
use App\Models\AuditLog;
use App\Models\CashDenomination;
use App\Models\FundAccount;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use Database\Seeders\FinancialMasterSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class MasterDataTest extends TestCase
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
        $this->seed(FinancialMasterSeeder::class);
        $admin = User::factory()->create();
        $this->actingAs($admin->refresh());
    }

    public function test_routes_are_protected_and_master_pages_render(): void
    {
        foreach (['kategori', 'akun', 'metode', 'pecahan'] as $kind) {
            $this->get(route('master.index', $kind))->assertOk()->assertSee('Master data');
        }
        $this->get('/master/unknown')->assertNotFound();
        auth()->logout();
        $this->get('/master/kategori')->assertRedirect('/login');
    }

    public function test_category_creation_validation_audit_and_used_mapping_lock(): void
    {
        Livewire::test(MasterData::class, ['kind' => 'kategori'])
            ->set('form.code', 'IN-77')
            ->set('form.name', 'Pemasukan uji')
            ->set('form.type', 'income')
            ->set('form.report_group', 'expense')
            ->call('save')->assertHasErrors('form.report_group');
        $this->assertDatabaseMissing('transaction_categories', ['code' => 'IN-77']);

        Livewire::test(MasterData::class, ['kind' => 'kategori'])
            ->set('form.code', 'IN-77')
            ->set('form.name', 'Pemasukan uji')
            ->set('form.type', 'income')
            ->set('form.report_group', 'other_income')
            ->call('save')->assertHasNoErrors();
        $category = TransactionCategory::where('code', 'IN-77')->firstOrFail();
        $this->assertSame('created', AuditLog::where('auditable_id', $category->id)->firstOrFail()->action);

        Transaction::factory()->create(['category_id' => $category->id]);
        Livewire::test(MasterData::class, ['kind' => 'kategori'])
            ->call('edit', $category->id)
            ->set('form.reason', 'Perubahan klasifikasi sintetis')
            ->set('form.report_group', 'friday')
            ->call('save')->assertHasErrors('form.type');
        $this->assertSame('other_income', $category->fresh()->report_group);
    }

    public function test_provisional_categories_cannot_be_activated(): void
    {
        $category = TransactionCategory::where('code', 'IN-03')->firstOrFail();
        Livewire::test(MasterData::class, ['kind' => 'kategori'])
            ->set('statusReason', 'Uji kategori belum disetujui')
            ->call('toggle', $category->id)->assertHasErrors('status');
        $this->assertFalse($category->fresh()->is_active);
    }

    public function test_account_number_is_masked_and_excluded_from_audit(): void
    {
        Livewire::test(MasterData::class, ['kind' => 'akun'])
            ->set('form.name', 'Rekening uji')
            ->set('form.type', 'bank')
            ->set('form.account_number', '123456789012')
            ->call('save')->assertHasNoErrors();
        $account = FundAccount::where('name', 'Rekening uji')->firstOrFail();
        $this->get(route('master.index', 'akun'))->assertSee('9012')->assertDontSee('123456789012');
        $audit = AuditLog::where('auditable_type', FundAccount::class)->where('auditable_id', $account->id)->firstOrFail();
        $this->assertArrayNotHasKey('account_number', $audit->new_values);
    }

    public function test_denominations_cannot_overlap_and_status_toggle_is_audited(): void
    {
        Livewire::test(MasterData::class, ['kind' => 'pecahan'])
            ->set('form.name', 'Tumpang tindih')
            ->set('form.denominations_input', '1000, 50000')
            ->set('form.sort_order', 4)
            ->call('save')->assertHasErrors('form.denominations_input');
        $this->assertSame(3, CashDenomination::count());

        $method = PaymentMethod::where('name', 'Cash')->firstOrFail();
        Livewire::test(MasterData::class, ['kind' => 'metode'])
            ->set('statusReason', 'Pengujian penonaktifan')
            ->call('toggle', $method->id)->assertHasNoErrors();
        $this->assertFalse($method->fresh()->is_active);
        $this->assertSame('status_changed', AuditLog::where('auditable_type', PaymentMethod::class)->firstOrFail()->action);
    }
}
