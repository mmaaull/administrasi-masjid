<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExpenseAllocation extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function fundAccount()
    {
        return $this->belongsTo(FundAccount::class);
    }
}
