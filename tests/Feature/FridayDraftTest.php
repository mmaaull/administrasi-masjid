<?php

namespace Tests\Feature;

use App\Livewire\FridayDraft;
use App\Models\CashDenomination;
use App\Models\FundAccount;
use App\Models\OpeningBalance;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Models\WeeklyReportVersion;
use App\Services\FridayDraftService;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class FridayDraftTest extends TestCase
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
    }

    private function fixture(): array
    {
        $user = User::factory()->create()->refresh();
        OpeningBalance::factory()->create(['effective_at' => '2030-12-01 00:00:00', 'amount' => '20309129.00']);
        $cash = [];
        foreach (['Besar' => [50000, 100000], 'Sedang' => [5000, 10000, 20000], 'Kecil' => [1000, 2000]] as $name => $values) {
            $group = CashDenomination::factory()->create(['name' => $name, 'denominations' => $values]);
            $cash[(string) $group->id] = match ($name) {
                'Besar' => '2100000', 'Sedang' => '1100000', default => '280000'
            };
        }
        $bank = FundAccount::factory()->create(['type' => 'bank']);
        foreach ([['income', 'friday', '1328000'], ['income', 'qris', '713500'], ['expense', 'expense', '2003000']] as [$type, $group, $amount]) {
            $category = TransactionCategory::factory()->create(['type' => $type, 'report_group' => $group]);
            Transaction::factory()->create([
                'type' => $type, 'report_group' => $group, 'category_id' => $category->id,
                'transaction_at' => '2030-12-12 12:00:00', 'amount' => $amount,
                'source_account_id' => $type === 'expense' ? $bank->id : null,
                'destination_account_id' => $type === 'income' ? $bank->id : null,
            ]);
        }

        return [$user, $bank, [
            'report_date' => '2030-12-13', 'cutoff' => '00:00', 'counted_at' => '2030-12-13T09:00',
            'outside_cash' => '242000', 'discrepancy_notes' => 'Uji selisih', 'cash' => $cash,
            'banks' => [[
                'fund_account_id' => (string) $bank->id, 'recorded_balance' => '19125487',
                'adjustments' => [
                    ['type' => 'deduction', 'amount' => '220572', 'description' => 'Koreksi uji A'],
                    ['type' => 'addition', 'amount' => '222000', 'description' => 'Koreksi uji B'],
                ],
            ]],
        ]];
    }

    public function test_fixture_preview_save_reload_and_no_transaction_from_actual(): void
    {
        [$user, $bank, $form] = $this->fixture();
        $service = app(FridayDraftService::class);
        $preview = $service->preview($form);
        $this->assertSame('22848915.00', $preview['actual']['actual_balance']);
        $this->assertSame('20347629.00', $preview['book']['closing_book_balance']);
        $this->assertSame('2501286.00', $preview['actual']['difference']);
        $transactionCount = Transaction::count();
        $version = $service->save($form, $user->id);
        $this->assertSame('draft', $version->status);
        $this->assertSame(3, $version->cashCounts()->count());
        $this->assertSame(2, $version->bankCounts()->first()->adjustments()->count());
        $this->assertSame($transactionCount, Transaction::count());
        $this->assertSame('2501286.00', $version->difference);
        $this->actingAs($user);
        Livewire::test(FridayDraft::class)->assertSee('Perhitungan Jumat')->call('open', $version->id)
            ->assertSet('form.banks.0.recorded_balance', '19125487.00')
            ->assertSet('form.counted_at', '2030-12-13T09:00');
        $form['banks'][0]['recorded_balance'] = '19125488';
        $updated = $service->save($form, $user->id, $version->id);
        $this->assertSame('2501287.00', $updated->difference);
        $this->assertSame(1, WeeklyReportVersion::count());
        $this->assertSame(2, $updated->bankCounts()->first()->adjustments()->count());
    }

    public function test_incomplete_draft_preserves_blank_and_rejects_bad_adjustment(): void
    {
        [$user, $bank, $form] = $this->fixture();
        $first = array_key_first($form['cash']);
        $form['cash'][$first] = '';
        $form['outside_cash'] = '0';
        $form['banks'][0]['recorded_balance'] = '';
        $form['counted_at'] = '';
        $service = app(FridayDraftService::class);
        $this->assertNull($service->preview($form)['actual']);
        $version = $service->save($form, $user->id);
        $this->assertNull($version->actual_balance);
        $this->assertSame('0.00', $version->outside_cash);
        $this->assertSame(2, $version->cashCounts()->count());
        $this->assertNull($version->bankCounts()->first()->recorded_balance);
        $this->actingAs($user);
        Livewire::test(FridayDraft::class)->call('open', $version->id)
            ->assertSet('form.cash.'.$first, '')
            ->assertSet('form.outside_cash', '0.00');
        $form['banks'][0]['adjustments'][0]['amount'] = '0';
        $this->expectException(\InvalidArgumentException::class);
        $service->save($form, $user->id, $version->id);
    }

    public function test_guest_cannot_open_page(): void
    {
        $this->get(route('friday.drafts'))->assertRedirect(route('login'));
    }

    public function test_invalid_period_account_and_required_adjustment_are_rejected_without_writes(): void
    {
        [$user, $bank, $form] = $this->fixture();
        $this->actingAs($user);
        $form['report_date'] = '2030-12-12';
        Livewire::test(FridayDraft::class)->set('form', $form)->call('save')->assertHasErrors(['form.report_date']);
        $this->assertSame(0, WeeklyReportVersion::count());

        $form['report_date'] = '2030-12-13';
        $form['banks'][] = $form['banks'][0];
        Livewire::test(FridayDraft::class)->set('form', $form)->call('save')->assertHasErrors(['form.banks.0.fund_account_id']);
        $this->assertSame(0, WeeklyReportVersion::count());

        array_pop($form['banks']);
        $form['banks'][0]['adjustments'][0]['description'] = '';
        Livewire::test(FridayDraft::class)->set('form', $form)->call('save')->assertHasErrors(['form.banks.0.adjustments.0.description']);
        $this->assertSame(0, WeeklyReportVersion::count());

        $form['banks'][0]['adjustments'][0]['description'] = 'Uji';
        $otherGroup = CashDenomination::factory()->create(['denominations' => [500]]);
        $form['cash'][(string) $otherGroup->id] = '100';
        Livewire::test(FridayDraft::class)->set('form', $form)->call('save')->assertHasErrors(['form.cash']);
        $this->assertSame(0, WeeklyReportVersion::count());
    }
}
