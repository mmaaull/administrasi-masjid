<?php

namespace Database\Factories;

use App\Models\CashDenomination;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CashDenomination> */
class CashDenominationFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->unique()->word(), 'denominations' => [1000], 'sort_order' => 0, 'is_active' => true];
    }
}
