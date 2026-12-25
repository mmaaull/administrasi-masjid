<?php

namespace Tests\Integration;

use App\Models\User;
use App\Models\WeeklyReport;
use App\Models\WeeklyReportVersion;
use App\Services\LedgerReportLock;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Run explicitly against the isolated Stage 03 MySQL test schema. */
class ReportLockMysqlTest extends TestCase
{
    public function test_shared_ledger_lock_and_one_active_final_constraint(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $config = array_replace(config('database.connections.mysql'), [
            'database' => 'administrasi_masjid_stage03_test', 'url' => null,
        ]);
        config(['database.connections.stage11_a' => $config, 'database.connections.stage11_b' => $config]);
        DB::purge('stage11_a');
        DB::purge('stage11_b');
        DB::setDefaultConnection('stage11_a');
        $a = DB::connection('stage11_a');
        $b = DB::connection('stage11_b');
        $this->assertSame('mysql', $a->getDriverName());
        $this->assertSame('administrasi_masjid_stage03_test', $a->selectOne('SELECT DATABASE() AS name')->name);
        $this->assertSame('administrasi_masjid_stage03_test', $b->selectOne('SELECT DATABASE() AS name')->name);
        foreach (['weekly_reports', 'weekly_report_versions'] as $table) {
            $this->assertTrue($a->getSchemaBuilder()->hasTable($table));
        }
        $this->assertSame(0, WeeklyReport::count(), 'Schema uji harus belum memiliki laporan.');

        try {
            app(LedgerReportLock::class)->run(function () use ($b) {
                $this->assertSame(0, (int) $b->selectOne('SELECT GET_LOCK(?, 0) AS acquired', [LedgerReportLock::NAME])->acquired);
            });
            $this->assertSame(1, (int) $b->selectOne('SELECT GET_LOCK(?, 0) AS acquired', [LedgerReportLock::NAME])->acquired);
            $this->assertSame(1, (int) $b->selectOne('SELECT RELEASE_LOCK(?) AS released', [LedgerReportLock::NAME])->released);

            $a->beginTransaction();
            try {
                $actor = User::factory()->create();
                $report = WeeklyReport::factory()->create();
                WeeklyReportVersion::factory()->create(['weekly_report_id' => $report->id, 'created_by' => $actor->id, 'status' => 'final']);
                try {
                    WeeklyReportVersion::factory()->create(['weekly_report_id' => $report->id, 'created_by' => $actor->id,
                        'version_number' => 2, 'status' => 'final']);
                    $this->fail('Dua versi final aktif diterima MySQL.');
                } catch (QueryException $exception) {
                    $this->assertSame('23000', (string) $exception->getCode());
                }
                $this->assertSame(1, $report->currentFinal()->count());
            } finally {
                $a->rollBack();
            }
        } finally {
            DB::setDefaultConnection('sqlite');
            DB::purge('stage11_a');
            DB::purge('stage11_b');
        }
    }
}
