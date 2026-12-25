<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WeeklyReport extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'report_date' => 'immutable_date',
            'period_start_at' => 'immutable_datetime',
            'period_end_at' => 'immutable_datetime',
            'needs_revision' => 'boolean',
        ];
    }

    public function versions()
    {
        return $this->hasMany(WeeklyReportVersion::class);
    }

    public function currentFinal()
    {
        return $this->hasOne(WeeklyReportVersion::class)->where('status', 'final');
    }
}
