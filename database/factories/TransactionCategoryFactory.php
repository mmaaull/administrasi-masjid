<?php

namespace Database\Factories;

use App\Models\TransactionCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TransactionCategory> */
class TransactionCategoryFactory extends Factory
{
    public function definition(): array
    {
        return ['code' => strtoupper(fake()->unique()->bothify('CAT-####')), 'name' => fake()->words(2, true), 'type' => 'income', 'report_group' => 'other_income', 'is_active' => true];
    }
}
