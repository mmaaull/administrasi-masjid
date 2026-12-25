<?php

namespace Database\Factories;

use App\Models\Transaction;
use App\Models\WeeklyReportItem;
use App\Models\WeeklyReportVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WeeklyReportItem> */
class WeeklyReportItemFactory extends Factory
{
    public function definition(): array
    {
        return ['weekly_report_version_id' => WeeklyReportVersion::factory(), 'transaction_id' => Transaction::factory(), 'transaction_at' => '2030-01-02 00:00:00', 'transaction_type' => 'income', 'category_name' => 'Contoh', 'report_group' => 'other_income', 'title' => 'Transaksi sintetis', 'amount' => '100.00'];
    }
}
