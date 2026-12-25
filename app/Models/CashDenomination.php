<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashDenomination extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'denominations' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function cashCounts()
    {
        return $this->hasMany(CashCount::class);
    }
}
