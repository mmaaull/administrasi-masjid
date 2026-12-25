<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FundAccount extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function outgoingTransactions()
    {
        return $this->hasMany(Transaction::class, 'source_account_id');
    }

    public function incomingTransactions()
    {
        return $this->hasMany(Transaction::class, 'destination_account_id');
    }

    public function bankCounts()
    {
        return $this->hasMany(BankCount::class);
    }

    public function expenseAllocations()
    {
        return $this->hasMany(ExpenseAllocation::class);
    }
}
