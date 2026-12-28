<?php

namespace Tests\Feature;

use App\Models\FundAccount;
use App\Models\OpeningBalance;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\MosqueSettingsService;
use App\Services\PeriodService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MosqueSettingsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $db = DB::connection();
        if (! app()->environment('testing') || $db->getDriverName() !== 'sqlite' || $db->getDatabaseName() !== ':memory:' || $db->selectOne('PRAGMA database_list')->file !== '') {
            throw new \RuntimeException('Pengujian harus menggunakan SQLite dalam memori.');
        }
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $this->withoutVite();
        $this->actingAs(User::factory()->create()->refresh());
    }

    public function test_identity_baseline_and_proposed_cutoff_are_saved_with_audit(): void
    {
        $this->assertFalse(app(MosqueSettingsService::class)->readyForOfficialReports());
        $this->get('/pengaturan')->assertOk();
        $this->post('/pengaturan/identitas', ['mosque_name' => 'Masjid Uji', 'mosque_address' => 'Alamat sintetis'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/pengaturan/periode', ['time' => '00:00'])->assertSessionHasNoErrors();
        $this->post('/pengaturan/saldo-awal', ['amount' => '1000.01', 'effective_at' => '2030-01-01T07:00'])->assertSessionHasNoErrors();
        $this->assertSame('Masjid Uji', Setting::where('key', 'mosque_name')->value('value'));
        $this->assertSame('1000.01', OpeningBalance::sole()->amount);
        $this->assertSame('2030-01-01 00:00:00', OpeningBalance::sole()->effective_at->format('Y-m-d H:i:s'));
        $this->assertSame(1, OpeningBalance::count());
        $this->assertSame(4, DB::table('audit_logs')->count());
        $this->assertFalse(app(MosqueSettingsService::class)->readyForOfficialReports());
    }

    public function test_invalid_balance_and_changes_after_transactions_are_blocked(): void
    {
        $this->post('/pengaturan/saldo-awal', ['amount' => '1.001,234', 'effective_at' => '2030-01-01T07:00'])->assertSessionHasErrors('amount');
        $this->post('/pengaturan/saldo-awal', ['amount' => '100.00', 'effective_at' => 'tidak-valid'])->assertSessionHasErrors('effective_at');
        $this->assertSame(0, OpeningBalance::count());
        $this->post('/pengaturan/saldo-awal', ['amount' => '100.00', 'effective_at' => '2030-01-01T07:00'])->assertSessionHasNoErrors();
        $user = auth()->user();
        $category = TransactionCategory::factory()->create();
        $account = FundAccount::factory()->create();
        Transaction::factory()->create(['created_by' => $user->id, 'category_id' => $category->id, 'destination_account_id' => $account->id]);
        $this->post('/pengaturan/saldo-awal', ['amount' => '200.00', 'effective_at' => '2030-01-01T07:00'])->assertSessionHasErrors('amount');
        $this->post('/pengaturan/periode', ['time' => '01:00'])->assertSessionHasErrors('time');
        $this->assertSame('100.00', OpeningBalance::sole()->amount);
    }

    public function test_opening_balance_accepts_rupiah_grouping_without_changing_the_saved_amount(): void
    {
        $this->get('/pengaturan')->assertSee('12.345.678');
        $this->post('/pengaturan/saldo-awal', ['amount' => '12.345.678', 'effective_at' => '2030-01-01T07:00'])->assertSessionHasNoErrors();
        $this->assertSame('12345678.00', OpeningBalance::sole()->amount);

        $this->post('/pengaturan/saldo-awal', ['amount' => '12.345.678,50', 'effective_at' => '2030-01-01T07:00'])->assertSessionHasNoErrors();
        $this->assertSame('12345678.50', OpeningBalance::sole()->amount);
        $this->assertSame('12345678.50', json_decode(DB::table('audit_logs')->latest('id')->value('new_values'), true)['amount']);

        $this->post('/pengaturan/saldo-awal', ['amount' => '12.345.678.50', 'effective_at' => '2030-01-01T07:00'])->assertSessionHasErrors('amount');
        $this->post('/pengaturan/saldo-awal', ['amount' => '1.000.000.000.000.000.000', 'effective_at' => '2030-01-01T07:00'])->assertSessionHasErrors('amount');
        $this->assertSame('12345678.50', OpeningBalance::sole()->amount);
    }

    public function test_period_boundaries_are_half_open_across_month_and_year(): void
    {
        $periods = app(PeriodService::class);
        $january = $periods->friday('2031-01-03', '00:00');
        $previous = $periods->friday('2030-12-27', '00:00');
        $this->assertSame('2031-01-02 17:00:00', $january['period_end_at']);
        $this->assertSame($previous['period_end_at'], $january['period_start_at']);
        $this->assertSame('2030-12-19 17:00:00', $previous['period_start_at']);
        $this->assertCount(2, $periods->generate('2030-12-27', '2031-01-03', '00:00'));
        $this->assertSame('2030-12-26 17:00:00', $periods->friday('2031-01-03', '00:00')['period_start_at']);
        $this->assertTrue($january['period_start_at'] <= '2030-12-26 17:00:00' && $january['period_end_at'] > '2030-12-26 17:00:00');
        $this->assertFalse($january['period_start_at'] <= '2031-01-02 17:00:00' && $january['period_end_at'] > '2031-01-02 17:00:00');
        $this->expectException(ValidationException::class);
        $periods->friday('2031-01-02', '00:00');
    }
}
