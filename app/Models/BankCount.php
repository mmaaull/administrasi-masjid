<?php

namespace App\Models;

use App\Models\Concerns\ProtectsReportChild;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankCount extends Model
{
    use HasFactory;
    use ProtectsReportChild;

    protected function casts(): array
    {
        return [
            'recorded_balance' => 'decimal:2',
            'adjusted_balance' => 'decimal:2',
        ];
    }

    public function version()
    {
        return $this->belongsTo(WeeklyReportVersion::class, 'weekly_report_version_id');
    }

    public function fundAccount()
    {
        return $this->belongsTo(FundAccount::class);
    }

    public function adjustments()
    {
        return $this->hasMany(BankAdjustment::class);
    }
}
