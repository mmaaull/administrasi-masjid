<?php

namespace App\Models;

use App\Models\Concerns\ProtectsReportChild;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WeeklyReportItem extends Model
{
    use HasFactory;
    use ProtectsReportChild;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'transaction_at' => 'immutable_datetime',
            'amount' => 'decimal:2',
            'source_allocations_snapshot' => 'array',
        ];
    }

    public function version()
    {
        return $this->belongsTo(WeeklyReportVersion::class, 'weekly_report_version_id');
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }
}
