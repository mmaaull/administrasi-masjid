<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'transaction_at' => 'immutable_datetime',
            'amount' => 'decimal:2',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    public function category()
    {
        return $this->belongsTo(TransactionCategory::class);
    }

    public function sourceAccount()
    {
        return $this->belongsTo(FundAccount::class, 'source_account_id');
    }

    public function destinationAccount()
    {
        return $this->belongsTo(FundAccount::class, 'destination_account_id');
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reportItems()
    {
        return $this->hasMany(WeeklyReportItem::class);
    }

    public function expenseAllocations()
    {
        return $this->hasMany(ExpenseAllocation::class);
    }

    public function attachments()
    {
        return $this->hasMany(TransactionAttachment::class);
    }
}
