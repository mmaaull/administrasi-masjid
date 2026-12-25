<?php

namespace Database\Factories;

use App\Models\FundAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FundAccount> */
class FundAccountFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->unique()->words(2, true), 'type' => 'cash', 'is_active' => true];
    }
}
