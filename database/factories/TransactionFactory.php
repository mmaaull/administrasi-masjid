<?php

namespace Database\Factories;

use App\Models\FundAccount;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Transaction> */
class TransactionFactory extends Factory
{
    public function definition(): array
    {
        return ['transaction_code' => fake()->unique()->bothify('TX-########'), 'transaction_at' => '2030-01-02 00:00:00', 'type' => 'income', 'category_id' => TransactionCategory::factory(), 'report_group' => 'other_income', 'destination_account_id' => FundAccount::factory(), 'title' => 'Transaksi sintetis', 'amount' => '100.00', 'status' => 'active', 'created_by' => User::factory()];
    }
}
