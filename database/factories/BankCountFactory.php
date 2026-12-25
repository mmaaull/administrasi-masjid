<?php

namespace Database\Factories;

use App\Models\BankCount;
use App\Models\FundAccount;
use App\Models\WeeklyReportVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BankCount> */
class BankCountFactory extends Factory
{
    public function definition(): array
    {
        return ['weekly_report_version_id' => WeeklyReportVersion::factory(), 'fund_account_id' => FundAccount::factory()->state(['type' => 'bank']), 'account_name' => 'Rekening uji', 'recorded_balance' => '0.00', 'adjusted_balance' => '0.00'];
    }
}
