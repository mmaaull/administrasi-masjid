<?php

namespace Database\Factories;

use App\Models\OpeningBalance;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OpeningBalance> */
class OpeningBalanceFactory extends Factory
{
    public function definition(): array
    {
        return ['effective_at' => '2030-01-01 00:00:00', 'amount' => '1000.00'];
    }
}
