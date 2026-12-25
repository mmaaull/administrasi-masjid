<?php

namespace Tests\Integration;

use App\Models\User;
use App\Models\WeeklyReport;
use App\Models\WeeklyReportVersion;
use App\Services\DifferenceHistoryService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Run explicitly against the isolated Stage 03 MySQL test schema. */
class DifferenceHistoryMysqlTest extends TestCase
{
    public function test_mysql_history_uses_one_current_final_and_exact_signed_decimal(): void
    {
        $this->assertTrue(app()->environment('testing'));
        config(['database.connections.stage12_test' => array_replace(config('database.connections.mysql'), [
            'database' => 'administrasi_masjid_stage03_test', 'url' => null,
        ])]);
        DB::purge('stage12_test');
        DB::setDefaultConnection('stage12_test');
        $db = DB::connection();
        $this->assertSame('mysql', $db->getDriverName());
        $this->assertSame('administrasi_masjid_stage03_test', $db->selectOne('SELECT DATABASE() AS name')->name);
        foreach (['weekly_reports', 'weekly_report_versions'] as $table) {
            $this->assertTrue($db->getSchemaBuilder()->hasTable($table));
        }
        $this->assertSame(0, WeeklyReport::count(), 'Schema uji harus belum memiliki laporan.');
        $db->beginTransaction();
        try {
            $actor = User::factory()->create();
            $first = WeeklyReport::factory()->create(['report_date' => '2030-01-04']);
            WeeklyReportVersion::factory()->create(['weekly_report_id' => $first->id, 'created_by' => $actor->id,
                'status' => 'superseded', 'difference' => '999.99']);
            WeeklyReportVersion::factory()->create(['weekly_report_id' => $first->id, 'created_by' => $actor->id,
                'version_number' => 2, 'status' => 'final', 'difference' => '-0.99']);
            $second = WeeklyReport::factory()->create(['report_date' => '2030-01-11']);
            WeeklyReportVersion::factory()->create(['weekly_report_id' => $second->id, 'created_by' => $actor->id,
                'status' => 'final', 'difference' => '0.00']);
            $service = app(DifferenceHistoryService::class);
            $this->assertSame(2, $service->query()->count());
            $this->assertSame(1, $service->query('2030-01-04', '2030-01-04')->count());
            $this->assertSame(['−Rp0,99', 'Rp0,00'], array_column($service->chart($service->query()), 'formatted'));
        } finally {
            $db->rollBack();
            DB::setDefaultConnection('sqlite');
            DB::purge('stage12_test');
        }
    }
}
