<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WeeklyReportVersion extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::updating(function (self $version) {
            if (! in_array($version->getOriginal('status'), ['final', 'superseded'], true)) {
                return;
            }
            $dirty = array_keys($version->getDirty());
            if ($version->getOriginal('status') === 'final' && $version->status === 'superseded'
                && array_diff($dirty, ['status', 'updated_at']) === []) {
                return;
            }
            throw new DomainException('Isi versi final atau digantikan tidak dapat diubah.');
        });
        static::deleting(function (self $version) {
            if (in_array($version->status, ['final', 'superseded'], true)) {
                throw new DomainException('Versi final atau digantikan tidak dapat dihapus.');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'counted_at' => 'immutable_datetime',
            'opening_book_balance' => 'decimal:2',
            'friday_income' => 'decimal:2',
            'activity_income' => 'decimal:2',
            'qris_income' => 'decimal:2',
            'other_income' => 'decimal:2',
            'total_infaq' => 'decimal:2',
            'total_income' => 'decimal:2',
            'total_expense' => 'decimal:2',
            'outside_cash' => 'decimal:2',
            'total_cash' => 'decimal:2',
            'total_bank_balance' => 'decimal:2',
            'actual_balance' => 'decimal:2',
            'closing_book_balance' => 'decimal:2',
            'difference' => 'decimal:2',
        ];
    }

    public function report()
    {
        return $this->belongsTo(WeeklyReport::class, 'weekly_report_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items()
    {
        return $this->hasMany(WeeklyReportItem::class);
    }

    public function cashCounts()
    {
        return $this->hasMany(CashCount::class);
    }

    public function bankCounts()
    {
        return $this->hasMany(BankCount::class);
    }
}
