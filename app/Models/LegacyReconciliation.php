<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegacyReconciliation extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['report_date' => 'immutable_date', 'difference' => 'decimal:2'];
    }
}
