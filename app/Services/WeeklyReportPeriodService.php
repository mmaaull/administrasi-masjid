<?php

namespace App\Services;

use App\Models\WeeklyReport;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class WeeklyReportPeriodService
{
    /**
     * Store explicit UTC boundaries. Cutoff generation belongs to the period configuration stage.
     */
    public function create(string $code, string $reportDate, string $start, string $end): WeeklyReport
    {
        if (Carbon::parse($start)->greaterThanOrEqualTo(Carbon::parse($end))) {
            throw ValidationException::withMessages(['period_end_at' => 'Akhir periode harus setelah awal periode.']);
        }

        $connection = DB::connection();
        $mysql = $connection->getDriverName() === 'mysql';
        if ($mysql && (int) $connection->selectOne("SELECT GET_LOCK('weekly_report_periods', 10) AS acquired")->acquired !== 1) {
            throw new RuntimeException('Penguncian periode gagal. Coba lagi.');
        }

        try {
            return $connection->transaction(function () use ($code, $reportDate, $start, $end) {
                $overlaps = WeeklyReport::query()
                    ->where('period_start_at', '<', $end)
                    ->where('period_end_at', '>', $start)
                    ->lockForUpdate()
                    ->exists();

                if ($overlaps) {
                    throw ValidationException::withMessages(['period_start_at' => 'Periode bertumpang tindih dengan laporan lain.']);
                }

                $report = new WeeklyReport;
                $report->report_code = $code;
                $report->report_date = $reportDate;
                $report->period_start_at = $start;
                $report->period_end_at = $end;
                $report->save();

                return $report;
            });
        } finally {
            if ($mysql) {
                $connection->select("SELECT RELEASE_LOCK('weekly_report_periods')");
            }
        }
    }
}
