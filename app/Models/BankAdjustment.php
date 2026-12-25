<?php

namespace App\Models;

use App\Models\Concerns\ProtectsReportChild;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankAdjustment extends Model
{
    use HasFactory;
    use ProtectsReportChild;

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function bankCount()
    {
        return $this->belongsTo(BankCount::class);
    }
}
