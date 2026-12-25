<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WeeklyReport;
use App\Models\WeeklyReportVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WeeklyReportVersion> */
class WeeklyReportVersionFactory extends Factory
{
    public function definition(): array
    {
        return ['weekly_report_id' => WeeklyReport::factory(), 'version_number' => 1, 'status' => 'draft', 'created_by' => User::factory()];
    }
}
