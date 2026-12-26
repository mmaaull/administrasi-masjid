<?php

namespace App\Services;

use App\Models\LegacyReconciliation;
use App\Models\WeeklyReport;
use App\Models\WeeklyReportVersion;
use App\Support\Money;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class DifferenceHistoryService
{
    public function query(string $from = '', string $until = ''): Builder
    {
        Validator::make(['from' => $from, 'until' => $until], [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'until' => ['nullable', 'date_format:Y-m-d'],
        ])->validate();
        if ($from !== '' && $until !== '' && $from > $until) {
            throw ValidationException::withMessages(['until' => 'Tanggal akhir harus sama atau setelah tanggal awal.']);
        }

        return WeeklyReportVersion::query()
            ->join('weekly_reports', 'weekly_reports.id', '=', 'weekly_report_versions.weekly_report_id')
            ->select('weekly_report_versions.*')
            ->with('report')
            ->where('weekly_report_versions.status', 'final')
            ->when($from !== '', fn (Builder $query) => $query->whereDate('weekly_reports.report_date', '>=', $from))
            ->when($until !== '', fn (Builder $query) => $query->whereDate('weekly_reports.report_date', '<=', $until));
    }

    /** At most 24 dated final versions, in chronological display order. */
    public function chart(Builder $base): array
    {
        $versions = (clone $base)->whereNotNull('weekly_report_versions.difference')
            ->orderByDesc('weekly_reports.report_date')->orderByDesc('weekly_report_versions.id')
            ->limit(24)->get()->reverse()->values();
        $maximum = '0.00';
        foreach ($versions as $version) {
            $absolute = $this->absolute($version->difference);
            if (bccomp($absolute, $maximum, 2) > 0) {
                $maximum = $absolute;
            }
        }

        return $versions->map(function (WeeklyReportVersion $version) use ($maximum) {
            $value = $version->difference;
            $absolute = $this->absolute($value);
            $width = bccomp($maximum, '0.00', 2) === 0 ? 0
                : (int) bcdiv(bcmul($absolute, '100', 2), $maximum, 0);
            if (bccomp($absolute, '0.00', 2) > 0) {
                $width = max(2, $width);
            }

            return [
                'version_id' => $version->id,
                'amount' => $value,
                'date' => $version->report->report_date->format('d-m-Y'),
                'date_iso' => $version->report->report_date->format('Y-m-d'),
                'direction' => $this->direction($value),
                'formatted' => $this->formatted($value),
                'width' => $width,
                'needs_revision' => $version->report->needs_revision,
            ];
        })->all();
    }

    public function legacyQuery(string $from = '', string $until = '')
    {
        return LegacyReconciliation::query()
            ->whereNotIn('report_date', WeeklyReport::query()->whereHas('currentFinal')->select('report_date'))
            ->when($from !== '', fn ($query) => $query->whereDate('report_date', '>=', $from))
            ->when($until !== '', fn ($query) => $query->whereDate('report_date', '<=', $until));
    }

    public function combinedChart(Builder $finalQuery, string $from = '', string $until = ''): array
    {
        $points = $this->chart($finalQuery);
        $legacyRows = Schema::hasTable('legacy_reconciliations')
            ? $this->legacyQuery($from, $until)->orderByDesc('report_date')->limit(24)->get() : collect();
        foreach ($legacyRows as $legacy) {
            $points[] = [
                'version_id' => 'legacy-'.$legacy->id,
                'amount' => $legacy->difference,
                'date' => $legacy->report_date->format('d-m-Y'),
                'date_iso' => $legacy->report_date->format('Y-m-d'),
                'direction' => $this->direction($legacy->difference),
                'formatted' => $this->formatted($legacy->difference),
                'needs_revision' => false,
                'legacy' => true,
            ];
        }
        usort($points, fn ($a, $b) => strcmp($a['date_iso'], $b['date_iso']));
        $points = array_slice($points, -24);
        $maximum = '0.00';
        foreach ($points as $point) {
            $absolute = $this->absolute($point['amount']);
            if (bccomp($absolute, $maximum, 2) > 0) {
                $maximum = $absolute;
            }
        }
        foreach ($points as &$point) {
            $absolute = $this->absolute($point['amount']);
            $point['width'] = bccomp($maximum, '0.00', 2) === 0 ? 0
                : max(2, (int) bcdiv(bcmul($absolute, '100', 2), $maximum, 0));
        }
        unset($point);

        return $points;
    }

    public function direction(string $amount): string
    {
        return match (bccomp(Money::normalize($amount), '0.00', 2)) {
            1 => 'plus', -1 => 'minus', default => 'balance',
        };
    }

    public function formatted(?string $amount): string
    {
        if ($amount === null) {
            return 'Belum tersedia';
        }

        return match ($this->direction($amount)) {
            'plus' => '+'.Rupiah::format($amount),
            'minus' => '−'.Rupiah::format($this->absolute($amount)),
            default => Rupiah::format('0.00'),
        };
    }

    private function absolute(string $amount): string
    {
        return Money::normalize(str_starts_with($amount, '-') ? substr($amount, 1) : $amount);
    }
}
