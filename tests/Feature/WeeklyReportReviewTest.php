<?php

namespace Tests\Feature;

use App\Livewire\FridayDraft;
use App\Models\BankAdjustment;
use App\Models\BankCount;
use App\Models\CashCount;
use App\Models\CashDenomination;
use App\Models\FundAccount;
use App\Models\OpeningBalance;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Models\WeeklyReport;
use App\Models\WeeklyReportItem;
use App\Models\WeeklyReportVersion;
use App\Services\FridayDraftService;
use App\Services\TransactionService;
use App\Services\WeeklyReportService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class WeeklyReportReviewTest extends TestCase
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

    private function draft(): array
    {
        $actor = User::factory()->create()->refresh();
        OpeningBalance::factory()->create(['effective_at' => '2029-12-01 00:00:00', 'amount' => '1000.00']);
        $cash = [];
        foreach (['Besar' => [50000, 100000], 'Sedang' => [5000, 10000, 20000], 'Kecil' => [1000, 2000]] as $name => $values) {
            $group = CashDenomination::factory()->create(['name' => $name, 'denominations' => $values]);
            $cash[(string) $group->id] = '0';
        }
        $bank = FundAccount::factory()->create(['type' => 'bank']);
        $form = [
            'report_date' => '2030-01-04', 'cutoff' => '00:00', 'counted_at' => '2030-01-04T08:00',
            'cash' => $cash, 'outside_cash' => '0', 'discrepancy_notes' => '',
            'banks' => [['fund_account_id' => (string) $bank->id, 'recorded_balance' => '1000', 'adjustments' => []]],
        ];

        return [$actor, $bank, $form];
    }

    public function test_review_fingerprint_changes_with_ledger_and_snapshot_remains(): void
    {
        [$actor, $bank, $form] = $this->draft();
        $version = app(FridayDraftService::class)->save($form, $actor->id);
        $service = app(WeeklyReportService::class);
        $before = $service->review($version->id);
        $this->assertSame([], $before['missing']);
        $this->assertSame('1000.00', $before['book']['closing_book_balance']);
        $this->assertSame('0.00', $before['live_difference']);
        $this->assertSame($before['fingerprint'], $service->assertFresh($version->id, $before['fingerprint'])['fingerprint']);
        $version->discrepancy_notes = 'Catatan berubah pada detik yang sama';
        $version->save();
        $this->assertNotSame($before['fingerprint'], $service->review($version->id)['fingerprint']);
        $before = $service->review($version->id);

        $category = TransactionCategory::factory()->create(['type' => 'expense', 'report_group' => 'expense']);
        Transaction::factory()->create(['created_by' => $actor->id, 'type' => 'expense', 'report_group' => 'expense',
            'category_id' => $category->id, 'source_account_id' => $bank->id,
            'transaction_at' => '2030-01-03 12:00:00', 'amount' => '100.00']);
        $after = $service->review($version->id);
        $this->assertSame('900.00', $after['book']['closing_book_balance']);
        $this->assertSame('100.00', $after['live_difference']);
        $this->assertSame('1000.00', $version->fresh()->closing_book_balance);
        $this->assertNotEmpty($after['missing']);
        $this->expectException(ValidationException::class);
        $service->assertFresh($version->id, $before['fingerprint']);
    }

    public function test_incomplete_review_and_finalization_guard(): void
    {
        [$actor, $bank, $form] = $this->draft();
        $form['cash'][array_key_first($form['cash'])] = '';
        $form['counted_at'] = '';
        $version = app(FridayDraftService::class)->save($form, $actor->id);
        $review = app(WeeklyReportService::class)->review($version->id);
        $this->assertCount(2, $review['missing']);
        $this->assertNull($review['current']);
        $this->expectException(DomainException::class);
        app(WeeklyReportService::class)->finalize($version->id, $review['fingerprint'], $actor->id);
    }

    public function test_correction_move_and_cancel_mark_later_final_reports_without_changing_snapshot(): void
    {
        [$actor, $bank] = $this->draft();
        $category = TransactionCategory::factory()->create(['type' => 'income', 'report_group' => 'friday', 'is_active' => true]);
        $method = PaymentMethod::factory()->create(['name' => 'Transfer uji']);
        $first = WeeklyReport::factory()->create(['report_date' => '2030-01-04', 'period_start_at' => '2029-12-27 17:00:00', 'period_end_at' => '2030-01-03 17:00:00']);
        $second = WeeklyReport::factory()->create(['report_date' => '2030-01-11', 'period_start_at' => '2030-01-03 17:00:00', 'period_end_at' => '2030-01-10 17:00:00']);
        $old = WeeklyReportVersion::factory()->create(['weekly_report_id' => $first->id, 'created_by' => $actor->id, 'status' => 'draft', 'closing_book_balance' => '1100.00']);
        WeeklyReportVersion::factory()->create(['weekly_report_id' => $second->id, 'created_by' => $actor->id, 'status' => 'final', 'opening_book_balance' => '1100.00']);
        $income = Transaction::factory()->create(['created_by' => $actor->id, 'type' => 'income', 'report_group' => 'friday',
            'category_id' => $category->id, 'destination_account_id' => $bank->id,
            'payment_method_id' => $method->id, 'transaction_at' => '2030-01-02 12:00:00', 'amount' => '100.00']);
        $item = new WeeklyReportItem;
        $item->weekly_report_version_id = $old->id;
        $item->transaction_id = $income->id;
        $item->transaction_at = $income->transaction_at;
        $item->transaction_type = 'income';
        $item->category_name = 'Nama historis';
        $item->report_group = 'friday';
        $item->title = 'Penerimaan historis';
        $item->amount = '100.00';
        $item->save();
        $old->status = 'final';
        $old->save();

        $service = app(TransactionService::class);
        $service->saveIncome([
            'transaction_at' => '2030-01-05T19:00', 'category_id' => $category->id, 'title' => 'Pindah periode',
            'amount' => '100.00', 'destination_account_id' => $bank->id,
            'payment_method_id' => $method->id, 'description' => '', 'reason' => 'Koreksi tanggal uji',
        ], $actor->id, $income->id);
        $this->assertTrue($first->fresh()->needs_revision);
        $this->assertTrue($second->fresh()->needs_revision);
        $this->assertSame('1100.00', $old->fresh()->closing_book_balance);
        $this->assertSame('Penerimaan historis', $item->fresh()->title);
        $this->assertSame('100.00', $item->fresh()->amount);
        try {
            $item->amount = '200.00';
            $item->save();
            $this->fail('Rincian final dapat ditimpa.');
        } catch (DomainException) {
            $this->assertSame('100.00', $item->fresh()->amount);
        }
        try {
            $old->closing_book_balance = '1200.00';
            $old->save();
            $this->fail('Header final dapat ditimpa.');
        } catch (DomainException) {
            $this->assertSame('1100.00', $old->fresh()->closing_book_balance);
        }
        $service->cancelIncome($income->id, 'Pembatalan uji', $actor->id);
        $this->assertSame('cancelled', $income->fresh()->status);
        $this->assertSame('100.00', $item->fresh()->amount);
        $this->actingAs($actor);
        Livewire::test(FridayDraft::class)->call('inspect', $old->id)->assertSee('Perlu revisi')->assertSee('Penerimaan historis');
    }

    public function test_final_cash_bank_adjustment_and_header_are_immutable_through_models(): void
    {
        $version = WeeklyReportVersion::factory()->create();
        $cash = CashCount::factory()->create(['weekly_report_version_id' => $version->id]);
        $bank = BankCount::factory()->create(['weekly_report_version_id' => $version->id]);
        $adjustment = BankAdjustment::factory()->create(['bank_count_id' => $bank->id]);
        $version->status = 'final';
        $version->save();
        foreach ([$cash, $bank, $adjustment] as $child) {
            try {
                if ($child instanceof BankCount) {
                    $child->recorded_balance = '999.00';
                } else {
                    $child->amount = '999.00';
                }
                $child->save();
                $this->fail('Rincian final dapat ditimpa.');
            } catch (DomainException) {
                $this->assertNotSame('999.00', $child instanceof BankCount ? $child->fresh()->recorded_balance : $child->fresh()->amount);
            }
            try {
                $child->delete();
                $this->fail('Rincian final dapat dihapus.');
            } catch (DomainException) {
                $this->assertTrue($child->fresh()->exists);
            }
        }
        $version->status = 'superseded';
        $version->save();
        $this->assertSame('superseded', $version->fresh()->status);
        try {
            $version->difference = '1.00';
            $version->save();
            $this->fail('Versi digantikan dapat ditimpa.');
        } catch (DomainException) {
            $this->assertNull($version->fresh()->difference);
        }
    }
}
