<?php

namespace Database\Factories;

use App\Models\WeeklyReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WeeklyReport> */
class WeeklyReportFactory extends Factory
{
    public function definition(): array
    {
        return ['report_code' => fake()->unique()->bothify('WK-########'), 'report_date' => '2030-01-04', 'period_start_at' => '2030-01-01 00:00:00', 'period_end_at' => '2030-01-04 00:00:00'];
    }
}
