<?php

namespace App\Models;

use App\Models\Concerns\ProtectsReportChild;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashCount extends Model
{
    use HasFactory;
    use ProtectsReportChild;

    protected function casts(): array
    {
        return [
            'denominations_snapshot' => 'array',
            'amount' => 'decimal:2',
        ];
    }

    public function version()
    {
        return $this->belongsTo(WeeklyReportVersion::class, 'weekly_report_version_id');
    }

    public function denomination()
    {
        return $this->belongsTo(CashDenomination::class, 'cash_denomination_id');
    }
}
