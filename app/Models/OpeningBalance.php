<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OpeningBalance extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'effective_at' => 'immutable_datetime',
            'amount' => 'decimal:2',
        ];
    }
}
