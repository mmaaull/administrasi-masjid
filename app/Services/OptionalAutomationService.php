<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class OptionalAutomationService
{
    public function backup(BackupService $backups): string
    {
        if (! config('optional_automation.backup_approved') || ! $this->validTime(config('optional_automation.backup_time_wib'))) {
            throw new RuntimeException('Jadwal backup otomatis belum disetujui.');
        }
        if (! Schema::hasTable('automation_runs')) {
            throw new RuntimeException('Migration log otomasi belum diterapkan.');
        }
        try {
            $result = $backups->create();
            $this->record('backup', 'success', $result['id']);

            return $result['id'];
        } catch (\Throwable $exception) {
            $this->record('backup', 'failed');
            throw new RuntimeException('Backup otomatis gagal. Periksa penyimpanan privat dan tool MySQL.', 0, $exception);
        }
    }

    public function reminder(?CarbonImmutable $now = null): bool
    {
        $time = config('optional_automation.reminder_time_wib');
        if (! config('optional_automation.reminder_approved') || ! $this->validTime($time)) {
            throw new RuntimeException('Jadwal pengingat Jumat belum disetujui.');
        }
        if (! Schema::hasTable('automation_runs')) {
            throw new RuntimeException('Migration log otomasi belum diterapkan.');
        }
        $now ??= CarbonImmutable::now('Asia/Jakarta');
        $now = $now->setTimezone('Asia/Jakarta');
        $cutoff = Setting::query()->where('key', 'period_cutoff_time')->value('value');
        $official = app(MosqueSettingsService::class)->readyForOfficialReports()
            && Setting::query()->where('key', 'report_day')->where('value', 'friday')->exists();
        if (! $official || ! $this->validTime($cutoff) || $time >= $cutoff
            || $now->dayOfWeekIso !== 5 || $now->format('H:i') < $time || $now->format('H:i') >= $cutoff) {
            return false;
        }
        $date = $now->format('Y-m-d');
        if (! Cache::add('masjid:friday-reminder:'.$date, true, $now->addDay())) {
            return false;
        }
        $this->record('friday_reminder', 'success');

        return true;
    }

    public function reminderVisible(?CarbonImmutable $now = null): bool
    {
        $now ??= CarbonImmutable::now('Asia/Jakarta');
        $now = $now->setTimezone('Asia/Jakarta');

        return config('optional_automation.reminder_approved')
            && app(MosqueSettingsService::class)->readyForOfficialReports()
            && $now->dayOfWeekIso === 5
            && Cache::get('masjid:friday-reminder:'.$now->format('Y-m-d')) === true;
    }

    public function validTime(mixed $time): bool
    {
        return is_string($time) && (bool) preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/', $time);
    }

    private function record(string $kind, string $status, ?string $archiveId = null): void
    {
        DB::table('automation_runs')->insert(['kind' => $kind, 'status' => $status,
            'archive_id' => $archiveId, 'created_at' => now()]);
    }
}
