<?php

namespace Database\Factories;

use App\Models\BankAdjustment;
use App\Models\BankCount;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BankAdjustment> */
class BankAdjustmentFactory extends Factory
{
    public function definition(): array
    {
        return ['bank_count_id' => BankCount::factory(), 'type' => 'addition', 'amount' => '100.00', 'description' => 'Penyesuaian sintetis'];
    }
}
