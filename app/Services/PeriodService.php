<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class PeriodService
{
    public function generate(string $firstFriday, string $lastFriday, string $fridayBoundary): array
    {
        $first = $this->friday($firstFriday, $fridayBoundary);
        $this->friday($lastFriday, $fridayBoundary);
        $weeks = (int) CarbonImmutable::parse($firstFriday, 'Asia/Jakarta')
            ->diffInWeeks(CarbonImmutable::parse($lastFriday, 'Asia/Jakarta'), false);
        if ($weeks < 0 || $weeks > 520) {
            throw ValidationException::withMessages(['report_date' => 'Rentang periode harus berurutan dan maksimal 521 Jumat.']);
        }
        $periods = [$first];
        for ($week = 1; $week <= $weeks; $week++) {
            $date = CarbonImmutable::parse($firstFriday, 'Asia/Jakarta')->addWeeks($week)->toDateString();
            $periods[] = $this->friday($date, $fridayBoundary);
        }

        return $periods;
    }

    public function friday(string $reportDate, string $fridayBoundary): array
    {
        $date = CarbonImmutable::createFromFormat('!Y-m-d', $reportDate, 'Asia/Jakarta');
        if (! $date || $date->format('Y-m-d') !== $reportDate || $date->dayOfWeekIso !== 5) {
            throw ValidationException::withMessages(['report_date' => 'Tanggal laporan harus hari Jumat WIB.']);
        }
        if (! preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $fridayBoundary)) {
            throw ValidationException::withMessages(['period_cutoff_time' => 'Batas waktu harus berformat JJ:MM WIB.']);
        }
        [$hour, $minute] = array_map('intval', explode(':', $fridayBoundary));
        $end = $date->setTime($hour, $minute);

        return [
            'report_date' => $reportDate,
            'period_start_at' => $end->subWeek()->utc()->format('Y-m-d H:i:s'),
            'period_end_at' => $end->utc()->format('Y-m-d H:i:s'),
        ];
    }
}
