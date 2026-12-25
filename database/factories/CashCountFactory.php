<?php

namespace Database\Factories;

use App\Models\CashCount;
use App\Models\CashDenomination;
use App\Models\WeeklyReportVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CashCount> */
class CashCountFactory extends Factory
{
    public function definition(): array
    {
        return ['weekly_report_version_id' => WeeklyReportVersion::factory(), 'cash_denomination_id' => CashDenomination::factory(), 'denomination_name' => 'Kelompok uji', 'denominations_snapshot' => [1000], 'amount' => '0.00'];
    }
}
