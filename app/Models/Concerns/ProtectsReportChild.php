<?php

namespace App\Models\Concerns;

use App\Models\BankAdjustment;
use App\Models\BankCount;
use App\Models\WeeklyReportVersion;
use DomainException;

trait ProtectsReportChild
{
    protected static function bootProtectsReportChild(): void
    {
        static::saving(fn ($child) => $child->assertMutableReport());
        static::deleting(fn ($child) => $child->assertMutableReport());
    }

    private function assertMutableReport(): void
    {
        $versionIds = [$this->weekly_report_version_id ?? null];
        if ($this->exists) {
            $versionIds[] = $this->getRawOriginal('weekly_report_version_id');
        }
        if ($this instanceof BankAdjustment) {
            $versionIds = [BankCount::query()->whereKey($this->bank_count_id)->value('weekly_report_version_id')];
            if ($this->exists) {
                $versionIds[] = BankCount::query()->whereKey($this->getRawOriginal('bank_count_id'))->value('weekly_report_version_id');
            }
        }
        foreach (array_unique(array_filter($versionIds)) as $versionId) {
            if (WeeklyReportVersion::query()->whereKey($versionId)->value('status') !== 'draft') {
                throw new DomainException('Rincian versi final atau digantikan tidak dapat diubah.');
            }
        }
    }
}
