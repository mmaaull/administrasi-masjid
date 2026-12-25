<?php

namespace Database\Factories;

use App\Models\ExpenseAllocation;
use App\Models\FundAccount;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ExpenseAllocation> */
class ExpenseAllocationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'transaction_id' => Transaction::factory()->state([
                'type' => 'expense',
                'category_id' => TransactionCategory::factory()->state([
                    'type' => 'expense',
                    'report_group' => 'expense',
                ]),
                'report_group' => 'expense',
                'source_account_id' => null,
                'destination_account_id' => null,
            ]),
            'fund_account_id' => FundAccount::factory(),
            'amount' => '100.00',
        ];
    }
}
