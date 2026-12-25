<?php

namespace Tests\Feature;

use App\Livewire\DifferenceHistory;
use App\Models\User;
use App\Models\WeeklyReport;
use App\Models\WeeklyReportVersion;
use App\Services\DifferenceHistoryService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class DifferenceHistoryTest extends TestCase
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
        $this->actingAs(User::factory()->create()->refresh());
    }

    private function report(string $date, ?string $difference, bool $needsRevision = false): array
    {
        $report = WeeklyReport::factory()->create([
            'report_date' => $date,
            'period_start_at' => CarbonImmutable::parse($date, 'UTC')->subWeek()->format('Y-m-d H:i:s'),
            'period_end_at' => CarbonImmutable::parse($date, 'UTC')->format('Y-m-d H:i:s'),
            'needs_revision' => $needsRevision,
        ]);
        $version = WeeklyReportVersion::factory()->create([
            'weekly_report_id' => $report->id, 'status' => 'final', 'difference' => $difference,
            'counted_at' => $date.' 08:00:00', 'discrepancy_notes' => 'Catatan sintetis',
        ]);

        return [$report, $version];
    }

    public function test_only_current_final_per_friday_is_listed_and_old_version_is_in_detail(): void
    {
        [$first, $firstFinal] = $this->report('2030-01-04', '100.01');
        $old = WeeklyReportVersion::factory()->create([
            'weekly_report_id' => $first->id, 'version_number' => 2, 'status' => 'superseded',
            'difference' => '999.99', 'discrepancy_notes' => 'Catatan versi lama',
        ]);
        $this->report('2030-01-11', '-0.99', true);
        $this->report('2030-01-18', '0.00');
        $draftReport = WeeklyReport::factory()->create(['report_date' => '2030-01-25']);
        WeeklyReportVersion::factory()->create(['weekly_report_id' => $draftReport->id, 'difference' => '777.00']);

        $service = app(DifferenceHistoryService::class);
        $query = $service->query();
        $this->assertSame(3, (clone $query)->count());
        $chart = $service->chart($query);
        $this->assertSame(['plus', 'minus', 'balance'], array_column($chart, 'direction'));
        $this->assertSame(['+Rp100,01', '−Rp0,99', 'Rp0,00'], array_column($chart, 'formatted'));
        $this->assertSame([100, 2, 0], array_column($chart, 'width'));
        $this->assertTrue($chart[1]['needs_revision']);

        Livewire::test(DifferenceHistory::class)
            ->assertSee('+Rp100,01')->assertSee('−Rp0,99')->assertSee('Rp0,00')
            ->assertSee('Perlu revisi')->assertDontSee('Rp999,99')->assertDontSee('Rp777,00')
            ->call('detail', $first->id)->assertSee('Catatan versi lama')->assertSee('Rp999,99')
            ->assertSee(route('friday.drafts', ['inspect' => $old->id]));
        $this->assertSame('100.01', $firstFinal->fresh()->difference);
    }

    public function test_date_filter_pagination_missing_difference_and_empty_state(): void
    {
        $this->report('2030-01-04', null);
        for ($i = 1; $i <= 12; $i++) {
            $date = CarbonImmutable::parse('2030-01-04')->addWeeks($i)->format('Y-m-d');
            $this->report($date, $i % 2 === 0 ? '-1.01' : '2.00');
        }
        $service = app(DifferenceHistoryService::class);
        $this->assertSame(13, $service->query()->count());
        $this->assertCount(12, $service->chart($service->query()));
        $this->assertSame('2030-01-11', WeeklyReport::query()->orderBy('report_date')->skip(1)->firstOrFail()->report_date->format('Y-m-d'));
        $this->assertSame(1, $service->query('2030-01-11', '2030-01-11')->count());
        Livewire::test(DifferenceHistory::class)->assertSee('Halaman 1')
            ->set('from', '2030-01-11')->set('until', '2030-01-11')
            ->assertSee('11-01-2030')->assertDontSee('18-01-2030');
        Livewire::test(DifferenceHistory::class)->set('from', '2031-01-01')
            ->assertSee('Belum ada laporan final')->assertDontSee('Rp0,00');
        Livewire::test(DifferenceHistory::class)->set('from', '2030-02-01')->set('until', '2030-01-01')
            ->assertSee('Tanggal akhir harus sama atau setelah tanggal awal');
    }

    public function test_guest_and_empty_database_do_not_show_fake_zero(): void
    {
        Livewire::test(DifferenceHistory::class)->assertSee('Belum ada laporan final')
            ->assertDontSee('Rp0,00');
        auth()->logout();
        $this->get(route('difference.history'))->assertRedirect(route('login'));
    }
}
