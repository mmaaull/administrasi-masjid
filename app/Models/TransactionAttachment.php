<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionAttachment extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['created_at' => 'immutable_datetime'];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }
}
