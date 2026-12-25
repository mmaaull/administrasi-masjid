<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class WibDateFilter
{
    public static function apply(Builder $query, string $column, string $from, string $until): void
    {
        foreach (['from' => ['value' => $from, 'operator' => '>='], 'until' => ['value' => $until, 'operator' => '<']] as $field => $rule) {
            $date = $rule['value'];
            if (! preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date)) {
                continue;
            }
            try {
                $day = CarbonImmutable::createFromFormat('!Y-m-d', $date, 'Asia/Jakarta');
                if ($day && $day->format('Y-m-d') === $date) {
                    $boundary = $field === 'until' ? $day->addDay() : $day;
                    $query->where($column, $rule['operator'], $boundary->utc()->format('Y-m-d H:i:s'));
                }
            } catch (\Throwable) {
                // Ignore an incomplete date while a filter is being entered.
            }
        }
    }
}
